<?php
namespace App\Services;

use App\Core\DB;

/**
 * CRM / Leads (Atualização 09.1 e 09.2).
 * Lead = alguém que ainda NÃO é paciente: de onde veio, em que etapa está, quando foi o último contato e o próximo.
 *
 * REGRAS:
 *  - A linha do tempo (lead_events) só ganha linhas novas. O sistema nunca edita nem apaga uma linha antiga
 *    (a única exceção é a exclusão do lead inteiro, pedido de exclusão pela LGPD, que também leva a linha do tempo).
 *  - "Não contatar" bloqueia o botão de WhatsApp e novos retornos agendados.
 *  - 09.2: os indicadores, os responsáveis, o follow-up, a reativação e a conversão usam OS MESMOS registros (leads, lead_events,
 *    lead_stages, lead_conversions). Não existe tabela paralela: tudo o que aparece nos números vem destas tabelas.
 *  - Nada aqui conversa com WhatsApp nem Instagram: toda interação é registrada à mão (source = 'manual').
 *    As colunas source e external_id da linha do tempo ficam prontas para integrações futuras.
 */
final class Leads
{
    public const TEMPS = ['hot' => 'Quente', 'warm' => 'Morno', 'cold' => 'Frio'];

    public const CHANNELS = [
        'whatsapp' => 'WhatsApp',
        'instagram' => 'Instagram (direct)',
        'phone' => 'Telefone',
        'email' => 'E-mail',
        'in_person' => 'Presencial',
        'site' => 'Site / formulário',
        'other' => 'Outro',
    ];

    public const RESULTS = [
        'no_answer' => 'Sem resposta',
        'talked' => 'Conversamos',
        'info_sent' => 'Enviei informações',
        'asked_later' => 'Pediu para retornar depois',
        'not_interested' => 'Sem interesse agora',
    ];

    public const ACTIONS = [
        'followup' => 'Retomar contato',
        'whatsapp' => 'Enviar WhatsApp',
        'call' => 'Ligar',
        'proposal' => 'Enviar proposta',
        'meeting' => 'Marcar conversa',
        'other' => 'Outra ação',
    ];

    /** Sugestão de dias até o próximo retorno, por temperatura (o time pode digitar outro valor). */
    public const SUGGEST_DAYS = ['hot' => 1, 'warm' => 3, 'cold' => 7];

    /**
     * Perdidos (Atualização 18): cadência padrão (dias; o 1º é depois da perda, os seguintes depois do contato anterior) e o mínimo permitido.
     * Depois do último prazo o lead vai para a Base para conversão e o follow-up termina.
     */
    public const RECOVERY_DEFAULT = '15,30,45,60,75';
    public const MIN_RECOVERY_DAYS = 15;
    /** Proposta/Negociação: quantas cobranças sem resposta até a equipe decidir (padrão 3; editável em Configurar). */
    public const CHASE_MAX_DEFAULT = 3;
    /** Proposta/Negociação (Atualização 24): dias, depois da proposta, em que o sistema sugere cada cobrança (1ª, 2ª, 3ª...). Editável em Configurar. */
    public const CHASE_STEPS_DEFAULT = '1,3,7';
    /** Proposta/Negociação (Atualização 24): dias parado na etapa até aparecer "hora de decidir" (padrão 30; editável em Configurar). */
    public const CHASE_DAYS_DEFAULT = 30;
    /** Quadro (Kanban): quantos cartões aparecem por coluna (o resto fica na Lista, com o filtro da etapa). */
    public const BOARD_LIMIT = 30;

    /** Telas iniciais possíveis do CRM (Configurar). */
    public const HOME_VIEWS = ['board' => 'Funil (colunas por etapa)', 'follow' => 'Follow-up (retornos por prazo)', 'list' => 'Lista (tabela)'];

    /** Follow-up (09.4): faixas de prazo do próximo retorno, na ordem das colunas. "Próximos 7 dias" = de 2 a 7 dias (hoje e amanhã têm coluna própria). */
    public const FOLLOW_BUCKETS = [
        'late' => 'Atrasados', 'today' => 'Hoje', 'tomorrow' => 'Amanhã', 'week' => 'Próximos 7 dias', 'later' => 'Depois', 'none' => 'Sem retorno programado',
    ];
    /** Follow-up: quantos cartões de LEADS EM ABERTO aparecem por coluna (as tarefas de reativação aparecem todas; o resto fica na Lista). */
    public const FOLLOW_LIMIT = 40;
    /** Prazos do seletor "Reagendar para…" do cartão (dias a partir de hoje). "Outra data" abre a ficha. */
    public const RESCHEDULE = [0 => 'Hoje', 1 => 'Amanhã', 3 => 'Em 3 dias', 7 => 'Em 7 dias', 15 => 'Em 15 dias', 30 => 'Em 30 dias'];

    /** Quem entra no Follow-up: só leads em aberto. Os perdidos têm o quadro próprio (aba Perdidos, Atualização 18). "Não contatar" nunca entra. */
    private const FU_BASE = "l.do_not_contact = 0 AND l.status = 'open'";

    /**
     * Cobranças na etapa atual (Proposta enviada/Negociação, Atualização 16; regra nova na Atualização 24).
     * Só o resultado "Sem resposta" soma 1 cobrança. A conta volta a zero quando o lead muda de etapa (ou é cadastrado/reaberto) e quando o lead
     * RESPONDE ("Conversamos" ou "Pediu para retornar depois"). "Enviei informações" e "Sem interesse agora" não mexem na conta.
     * A conta vai pelos ids da linha do tempo, então um contato com data retroativa não confunde. O contato que já muda o lead de etapa
     * não conta (ele é a entrada na etapa).
     */
    private const CHASE_RESET = "(SELECT MAX(cs.id) FROM lead_events cs WHERE cs.lead_id = l.id AND (cs.kind IN ('created', 'stage', 'reopen') OR (cs.kind = 'contact' AND cs.result IN ('talked', 'asked_later'))))";
    private const CHASE_COUNT = "(SELECT COUNT(*) FROM lead_events ce WHERE ce.lead_id = l.id AND ce.kind = 'contact' AND ce.result = 'no_answer' AND ce.id > COALESCE(" . self::CHASE_RESET . ", 0))";
    /** Quando o lead entrou na etapa atual (cadastro, mudança de etapa ou reabertura). Base do "30 dias na etapa". */
    private const STAGE_SINCE = "(SELECT MAX(cs.created_at) FROM lead_events cs WHERE cs.lead_id = l.id AND cs.kind IN ('created', 'stage', 'reopen'))";

    /** Quantas cobranças até decidir (Configurar; padrão 3). */
    public static function chaseMax(): int
    {
        $v = (string) Settings::get('lead_chase_max', (string) self::CHASE_MAX_DEFAULT);
        return ctype_digit($v) && (int) $v >= 1 && (int) $v <= 10 ? (int) $v : self::CHASE_MAX_DEFAULT;
    }

    /** Dias parado na etapa até "hora de decidir" (Configurar; padrão 30). */
    public static function chaseDays(): int
    {
        $v = (string) Settings::get('lead_chase_days', (string) self::CHASE_DAYS_DEFAULT);
        return ctype_digit($v) && (int) $v >= 7 && (int) $v <= 180 ? (int) $v : self::CHASE_DAYS_DEFAULT;
    }

    /** Dias, depois da proposta, em que o sistema sugere cada cobrança (Configurar; padrão 1, 3, 7). Lista crescente de 1 a 5 números. */
    public static function chaseSteps(): array
    {
        $raw = (string) Settings::get('lead_chase_steps', self::CHASE_STEPS_DEFAULT);
        $out = [];
        foreach (preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $p) {
            if (!ctype_digit($p) || (int) $p < 1 || (int) $p > 90) {
                $out = [];
                break;
            }
            $out[] = (int) $p;
        }
        $out = array_values(array_unique($out));
        sort($out);
        if (!$out || count($out) > 5) {
            return array_map('intval', explode(',', self::CHASE_STEPS_DEFAULT));
        }
        return $out;
    }

    /** Dias que o lead está na etapa atual (0 se não souber). $since vem do campo chase_since das listagens. */
    public static function daysInStage(?string $since): int
    {
        if (!$since) {
            return 0;
        }
        return max(0, (int) floor((strtotime(today()) - strtotime(substr($since, 0, 10))) / 86400));
    }

    /**
     * Texto e estado do contador de cobranças de um lead em aberto numa etapa com contador.
     * due = hora de decidir: chegou ao limite de "Sem resposta" OU já está há muitos dias na etapa. Nada muda de etapa sozinho.
     */
    public static function chaseInfo(int $n, ?string $since = null): array
    {
        $max = self::chaseMax();
        $limitDays = self::chaseDays();
        $days = self::daysInStage($since);
        $byCount = $n >= $max;
        $byDays = $days >= $limitDays;
        $due = $byCount || $byDays;
        $hint = '';
        if ($byCount) {
            $hint = 'Sem resposta ' . $max . ' ' . ($max === 1 ? 'vez' : 'vezes') . ': hora de decidir (Ganhou ou Perdeu).';
        } elseif ($byDays) {
            $hint = 'Há ' . $days . ' dias nesta etapa: hora de decidir (Ganhou ou Perdeu).';
        }
        return [
            'n' => $n, 'max' => $max, 'due' => $due, 'byCount' => $byCount, 'byDays' => $byDays, 'days' => $days,
            'text' => 'Cobranças: ' . $n . ' de ' . $max,
            'hint' => $hint,
        ];
    }

    /** Contador de cobranças de um lead vindo de find()/listagens (null se a etapa não tem contador ou se o lead não está em aberto). */
    public static function chaseOf(array $lead): ?array
    {
        if (($lead['status'] ?? '') !== 'open' || empty($lead['stage_chase'])) {
            return null;
        }
        return self::chaseInfo((int) ($lead['chase_n'] ?? 0), $lead['chase_since'] ?? null);
    }

    /** SQL do filtro "Hora de decidir": etapa com contador e (limite de "Sem resposta" OU dias demais na etapa). Só números e uma data montados aqui. */
    private static function decideSql(): string
    {
        $cut = date('Y-m-d', strtotime(today() . ' -' . self::chaseDays() . ' days')) . ' 23:59:59';
        return 'l.stage_id IN (SELECT id FROM lead_stages WHERE chase = 1) AND (' . self::CHASE_COUNT . ' >= ' . self::chaseMax() . " OR " . self::STAGE_SINCE . " <= '" . $cut . "')";
    }

    /**
     * Sugestão de retorno para um lead numa etapa com contador (Atualização 24).
     * As cobranças são sugeridas N dias DEPOIS DA PROPOSTA (1, 3 e 7 por padrão). Se o lead respondeu e combinou uma data
     * ("Conversamos" / "Pediu para retornar depois"), a contagem dos dias recomeça nessa data combinada.
     * $idx = qual cobrança vem agora (0 = a 1ª). Retorna null se não houver sugestão (hora de decidir).
     * [base => data de partida, step => dias da cobrança, date => data sugerida, days => dias a partir de hoje (mínimo 1), idx]
     */
    public static function chaseSuggestion(array $lead, ?int $idx = null): ?array
    {
        $steps = self::chaseSteps();
        $n = $idx ?? (int) ($lead['chase_n'] ?? 0);
        if ($n >= self::chaseMax()) {
            return null;
        }
        $step = $steps[min($n, count($steps) - 1)]; // se houver mais cobranças que prazos, vale o último prazo
        $b = self::chaseBase($lead);
        $date = date('Y-m-d', strtotime($b['date'] . ' +' . $step . ' days'));
        $diff = (int) round((strtotime($date) - strtotime(today())) / 86400);
        $days = max(1, $diff);
        return [
            'base' => $b['date'], 'agreed' => $b['agreed'], 'step' => $step, 'planned' => $date, 'idx' => $n,
            'days' => $days, 'date' => date('Y-m-d', strtotime(today() . ' +' . $days . ' days')), // se a data planejada já passou, sugere amanhã
        ];
    }

    /**
     * Data de partida das cobranças: a data combinada com o lead (último "Conversamos"/"Pediu para retornar", agreed = true)
     * ou o dia em que entrou na etapa (agreed = false). Retorna [date, agreed].
     */
    public static function chaseBase(array $lead): array
    {
        $ev = DB::one(
            "SELECT kind, to_value, happened_at, created_at FROM lead_events
              WHERE lead_id = ? AND (kind IN ('created', 'stage', 'reopen') OR (kind = 'contact' AND result IN ('talked', 'asked_later')))
              ORDER BY id DESC LIMIT 1",
            [(int) $lead['id']]
        );
        if (!$ev) {
            return ['date' => today(), 'agreed' => false];
        }
        if ($ev['kind'] === 'contact') {
            // a data combinada fica guardada no campo "to_value" do contato (a linha do tempo não mostra esse campo nos contatos)
            if (!empty($ev['to_value']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $ev['to_value'])) {
                return ['date' => (string) $ev['to_value'], 'agreed' => true];
            }
            return ['date' => substr((string) $ev['happened_at'], 0, 10), 'agreed' => true];
        }
        return ['date' => substr((string) $ev['created_at'], 0, 10), 'agreed' => false];
    }

    /**
     * O que o formulário "Registrar contato" faz com cada Resultado, numa etapa com contador (Atualização 24).
     * Cada item: hint (texto de ajuda), days (sugestão de "em quantos dias"; null = sem sugestão), need (a data do retorno é obrigatória), perdeu (sugere Perdeu).
     */
    public static function chasePlan(array $lead): array
    {
        $n = (int) ($lead['chase_n'] ?? 0);
        $max = self::chaseMax();
        $same = self::chaseSuggestion($lead, $n);            // "Enviei informações": a conta não muda
        $next = self::chaseSuggestion($lead, $n + 1);        // "Sem resposta": já conta +1
        $fmt = fn(?array $x) => $x ? $x['days'] . ($x['days'] === 1 ? ' dia' : ' dias') . ' (' . fmt_date($x['date']) . ')' : '';
        $plan = [
            'no_answer' => [
                'days' => $next['days'] ?? null, 'need' => false, 'perdeu' => false,
                'hint' => $next
                    ? 'Soma 1 cobrança (' . ($n + 1) . ' de ' . $max . '). Próxima cobrança sugerida: ' . $next['step'] . ' ' . ($next['step'] === 1 ? 'dia' : 'dias') . ' depois da ' . ($next['agreed'] ? 'data combinada' : 'proposta') . ', ou seja, em ' . $fmt($next) . '.'
                    : 'Soma 1 cobrança (' . min($n + 1, $max) . ' de ' . $max . '): chegou a hora de decidir (Ganhou ou Perdeu). Não há mais cobrança sugerida.',
            ],
            'talked' => [
                'days' => null, 'need' => true, 'perdeu' => false,
                'hint' => 'Zera a conta de cobranças. Combine com o lead a data do retorno e informe abaixo (obrigatório): a contagem de 1, 3 e 7 dias recomeça nessa data.',
            ],
            'asked_later' => [
                'days' => null, 'need' => true, 'perdeu' => false,
                'hint' => 'Zera a conta de cobranças. Informe abaixo a data que o lead pediu (obrigatório): a contagem de 1, 3 e 7 dias recomeça nessa data.',
            ],
            'info_sent' => [
                'days' => $same['days'] ?? null, 'need' => false, 'perdeu' => false,
                'hint' => 'Não muda a conta de cobranças (continua ' . $n . ' de ' . $max . ').' . ($same ? ' Próxima cobrança sugerida em ' . $fmt($same) . '.' : ''),
            ],
            'not_interested' => [
                'days' => null, 'need' => false, 'perdeu' => true,
                'hint' => 'Não muda a conta. Depois de salvar, o sistema sugere marcar o lead como Perdeu (você decide).',
            ],
        ];
        return $plan;
    }

    // ------------------------------------------------------------------ listas

    /** Origens ativas (mais a atual do lead, se foi desativada). */
    public static function sources(?int $keepId = null): array
    {
        return DB::all('SELECT * FROM lead_sources WHERE active = 1 OR id = ? ORDER BY sort_order ASC, name ASC', [(int) $keepId]);
    }

    public static function allSources(): array
    {
        return DB::all(
            'SELECT s.*, (SELECT COUNT(*) FROM leads l WHERE l.source_id = s.id) AS leads FROM lead_sources s ORDER BY s.active DESC, s.sort_order ASC, s.name ASC'
        );
    }

    /** Etapas ativas. $openOnly = só as etapas "em andamento" (sem Convertido e Perdido). */
    public static function stages(bool $openOnly = false, ?int $keepId = null): array
    {
        return DB::all(
            'SELECT * FROM lead_stages WHERE (active = 1 OR id = ?)' . ($openOnly ? " AND kind = 'open'" : '') . ' ORDER BY sort_order ASC, id ASC',
            [(int) $keepId]
        );
    }

    public static function allStages(): array
    {
        return DB::all(
            "SELECT st.*, (SELECT COUNT(*) FROM leads l WHERE l.stage_id = st.id AND l.status = 'open') AS leads FROM lead_stages st ORDER BY st.sort_order ASC, st.id ASC"
        );
    }

    /** Motivos de perda ativos (mais o atual do lead, se foi desativado). */
    public static function lostReasons(?int $keepId = null): array
    {
        return DB::all('SELECT * FROM lead_lost_reasons WHERE active = 1 OR id = ? ORDER BY sort_order ASC, id ASC', [(int) $keepId]);
    }

    public static function allLostReasons(): array
    {
        return DB::all(
            'SELECT r.*, (SELECT COUNT(*) FROM leads l WHERE l.lost_reason_id = r.id AND l.status = ?) AS leads FROM lead_lost_reasons r ORDER BY r.active DESC, r.sort_order ASC, r.id ASC',
            ['lost']
        );
    }

    public static function firstOpenStageId(): int
    {
        return (int) DB::val("SELECT id FROM lead_stages WHERE kind = 'open' AND active = 1 ORDER BY sort_order ASC, id ASC LIMIT 1");
    }

    public static function stageName(int $id): string
    {
        return (string) DB::val('SELECT name FROM lead_stages WHERE id = ?', [$id]);
    }

    // ------------------------------------------------------------------ contatos e duplicidade

    /** Chave para achar o mesmo telefone escrito de jeitos diferentes: os últimos 8 números (ignora +55, DDD e o 9). */
    public static function phoneKey(?string $phone): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $phone);
        return strlen($d) >= 8 ? substr($d, -8) : null;
    }

    /**
     * Procura quem já está cadastrado com o mesmo e-mail, telefone ou Instagram.
     * Retorna ['email' => lead|null, 'phone' => [leads], 'instagram' => [leads], 'patient' => paciente|null].
     */
    public static function duplicates(string $email, ?string $phone, string $instagram, int $exceptId = 0): array
    {
        $out = ['email' => null, 'phone' => [], 'instagram' => [], 'patient' => null];
        $sel = 'SELECT l.id, l.name, l.phone, l.email, l.status FROM leads l WHERE l.id <> ? AND ';
        if ($email !== '') {
            $out['email'] = DB::one($sel . 'LOWER(l.email) = ? LIMIT 1', [$exceptId, mb_strtolower($email)]);
        }
        $key = self::phoneKey($phone);
        if ($key !== null) {
            $out['phone'] = DB::all($sel . 'l.phone_key = ? LIMIT 3', [$exceptId, $key]);
        }
        if ($instagram !== '') {
            $out['instagram'] = DB::all($sel . 'LOWER(l.instagram) = ? LIMIT 3', [$exceptId, mb_strtolower($instagram)]);
        }
        // Já é paciente? (mesmo e-mail ou mesmo telefone)
        if ($email !== '') {
            $out['patient'] = DB::one("SELECT id, name, email FROM users WHERE role = 'patient' AND LOWER(email) = ? LIMIT 1", [mb_strtolower($email)]);
        }
        if (!$out['patient'] && $key !== null) {
            foreach (DB::all("SELECT id, name, email, phone FROM users WHERE role = 'patient' AND phone IS NOT NULL AND phone <> ''") as $u) {
                if (self::phoneKey($u['phone']) === $key) {
                    $out['patient'] = $u;
                    break;
                }
            }
        }
        return $out;
    }

    // ------------------------------------------------------------------ linha do tempo (só ganha linhas)

    /** Acrescenta uma linha à linha do tempo. Nunca existe método para editar ou apagar. */
    public static function addEvent(int $leadId, string $kind, array $f = [], ?int $by = null): int
    {
        return DB::insert(
            'INSERT INTO lead_events (lead_id, kind, happened_at, by_user_id, channel, summary, result, notes, next_action, from_value, to_value, source, external_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $leadId, $kind, $f['happened_at'] ?? now(), $by,
                $f['channel'] ?? null, self::cut($f['summary'] ?? null, 600), $f['result'] ?? null, self::cut($f['notes'] ?? null, 600),
                self::cut($f['next_action'] ?? null, 160), self::cut($f['from'] ?? null, 80), self::cut($f['to'] ?? null, 80),
                $f['source'] ?? 'manual', $f['external_id'] ?? null, now(),
            ]
        );
    }

    private static function cut(?string $s, int $n): ?string
    {
        return $s === null || $s === '' ? null : mb_substr($s, 0, $n);
    }

    public static function timeline(int $leadId): array
    {
        return DB::all(
            'SELECT e.*, u.name AS by_name FROM lead_events e LEFT JOIN users u ON u.id = e.by_user_id WHERE e.lead_id = ? ORDER BY e.happened_at DESC, e.id DESC',
            [$leadId]
        );
    }

    // ------------------------------------------------------------------ cadastro e mudanças

    /** Cria o lead e a primeira linha da linha do tempo. $d já vem validado pelo controller. */
    public static function create(array $d, int $by): int
    {
        return DB::tx(function () use ($d, $by) {
            $id = DB::insert(
                'INSERT INTO leads (name, phone, phone_key, email, instagram, sport_id, goal, plan_id, source_id, channel, referred_by, responsible_id,
                                    temperature, stage_id, status, entered_on, notes, created_by, updated_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $d['name'], $d['phone'], self::phoneKey($d['phone']), $d['email'], $d['instagram'], $d['sport_id'], $d['goal'], $d['plan_id'],
                    $d['source_id'], $d['channel'], $d['referred_by'], $d['responsible_id'], $d['temperature'], $d['stage_id'], 'open',
                    $d['entered_on'], $d['notes'], $by, $by, now(), now(),
                ]
            );
            $src = (string) DB::val('SELECT name FROM lead_sources WHERE id = ?', [$d['source_id']]);
            self::addEvent($id, 'created', [
                'summary' => 'Lead cadastrado' . ($src !== '' ? ' · origem: ' . $src : ''),
                'channel' => $d['channel'],
                'to' => self::stageName((int) $d['stage_id']),
            ], $by);
            return $id;
        });
    }

    /** Atualiza os dados cadastrais. Registra na linha do tempo QUAIS campos mudaram (não os valores). */
    public static function updateData(array $old, array $d, int $by): void
    {
        $labels = [
            'name' => 'nome', 'phone' => 'telefone', 'email' => 'e-mail', 'instagram' => 'Instagram', 'sport_id' => 'modalidade',
            'goal' => 'objetivo', 'plan_id' => 'plano de interesse', 'source_id' => 'origem', 'channel' => 'canal',
            'referred_by' => 'quem indicou', 'responsible_id' => 'responsável', 'entered_on' => 'data de entrada', 'notes' => 'observações',
        ];
        $changed = [];
        foreach ($labels as $k => $label) {
            if ((string) ($old[$k] ?? '') !== (string) ($d[$k] ?? '')) {
                $changed[] = $label;
            }
        }
        DB::tx(function () use ($old, $d, $by, $changed) {
            DB::run(
                'UPDATE leads SET name = ?, phone = ?, phone_key = ?, email = ?, instagram = ?, sport_id = ?, goal = ?, plan_id = ?, source_id = ?, channel = ?,
                        referred_by = ?, responsible_id = ?, entered_on = ?, notes = ?, updated_by = ?, updated_at = ? WHERE id = ?',
                [
                    $d['name'], $d['phone'], self::phoneKey($d['phone']), $d['email'], $d['instagram'], $d['sport_id'], $d['goal'], $d['plan_id'],
                    $d['source_id'], $d['channel'], $d['referred_by'], $d['responsible_id'], $d['entered_on'], $d['notes'], $by, now(), (int) $old['id'],
                ]
            );
            if ($changed) {
                self::addEvent((int) $old['id'], 'data', ['summary' => 'Dados atualizados: ' . implode(', ', $changed)], $by);
            }
        });
    }

    /**
     * Registra um contato feito com o lead (ligação, mensagem, conversa) e, se pedido, agenda o próximo retorno.
     * $c: happened_at, channel, result, summary, notes, stage_id (0 = não mudar), next_on, next_type, next_responsible_id
     */
    public static function logContact(array $lead, array $c, int $by): void
    {
        DB::tx(function () use ($lead, $c, $by) {
            $id = (int) $lead['id'];
            $nextTxt = null;
            if ($c['next_on']) {
                $nextTxt = (self::ACTIONS[$c['next_type']] ?? 'Retorno') . ' em ' . fmt_date($c['next_on']) . self::taskOwnerText($c['next_responsible_id'] ?? null);
            }
            self::addEvent($id, 'contact', [
                'happened_at' => $c['happened_at'], 'channel' => $c['channel'], 'summary' => $c['summary'], 'result' => $c['result'],
                'notes' => $c['notes'], 'next_action' => $nextTxt,
                // Atualização 24: quando o lead respondeu e combinou uma data, ela fica guardada aqui: é de onde os prazos de cobrança (1, 3 e 7 dias) recomeçam
                'to' => in_array($c['result'] ?? null, ['talked', 'asked_later'], true) && $c['next_on'] ? $c['next_on'] : null,
            ], $by);
            $last = $lead['last_contact_at'] && $lead['last_contact_at'] > $c['happened_at'] ? $lead['last_contact_at'] : $c['happened_at'];
            DB::run(
                'UPDATE leads SET last_contact_at = ?, next_on = ?, next_type = ?, next_responsible_id = ?, updated_by = ?, updated_at = ? WHERE id = ?',
                [$last, $c['next_on'], $c['next_on'] ? $c['next_type'] : null, $c['next_on'] ? $c['next_responsible_id'] : null, $by, now(), $id]
            );
            if ($c['stage_id'] > 0 && $c['stage_id'] !== (int) $lead['stage_id']) {
                self::moveStage($lead, $c['stage_id'], $by);
            }
        });
    }

    /** Muda a etapa (só entre as etapas "em andamento") e registra na linha do tempo. */
    public static function moveStage(array $lead, int $stageId, int $by): bool
    {
        $to = DB::one("SELECT id, name FROM lead_stages WHERE id = ? AND kind = 'open'", [$stageId]);
        if (!$to || (int) $lead['stage_id'] === $stageId) {
            return false;
        }
        DB::run('UPDATE leads SET stage_id = ?, updated_by = ?, updated_at = ? WHERE id = ?', [$stageId, $by, now(), (int) $lead['id']]);
        self::addEvent((int) $lead['id'], 'stage', ['from' => self::stageName((int) $lead['stage_id']), 'to' => $to['name']], $by);
        return true;
    }

    public static function setTemperature(array $lead, string $temp, int $by): bool
    {
        if (!isset(self::TEMPS[$temp]) || $lead['temperature'] === $temp) {
            return false;
        }
        DB::run('UPDATE leads SET temperature = ?, updated_by = ?, updated_at = ? WHERE id = ?', [$temp, $by, now(), (int) $lead['id']]);
        self::addEvent((int) $lead['id'], 'temperature', ['from' => self::TEMPS[$lead['temperature']] ?? $lead['temperature'], 'to' => self::TEMPS[$temp]], $by);
        return true;
    }

    /** "Não contatar": tira o retorno agendado, remove a autorização e passa a bloquear o WhatsApp e novos retornos. */
    public static function setDoNotContact(array $lead, bool $on, int $by): void
    {
        if ((int) $lead['do_not_contact'] === ($on ? 1 : 0)) {
            return;
        }
        DB::tx(function () use ($lead, $on, $by) {
            if ($on) {
                DB::run(
                    'UPDATE leads SET do_not_contact = 1, do_not_contact_at = ?, contact_ok = 0, contact_ok_at = NULL, next_on = NULL, next_type = NULL, next_responsible_id = NULL, updated_by = ?, updated_at = ? WHERE id = ?',
                    [now(), $by, now(), (int) $lead['id']]
                );
            } else {
                DB::run('UPDATE leads SET do_not_contact = 0, do_not_contact_at = NULL, updated_by = ?, updated_at = ? WHERE id = ?', [$by, now(), (int) $lead['id']]);
            }
            self::addEvent((int) $lead['id'], 'dnc', ['summary' => $on ? 'Marcado como "Não contatar": retorno agendado cancelado' : 'Liberado para contato novamente'], $by);
        });
    }

    /** " · tarefa de Gabriel" (ou vazio) para as linhas da linha do tempo. */
    private static function taskOwnerText(?int $respId): string
    {
        if (!$respId) {
            return '';
        }
        $n = (string) DB::val('SELECT name FROM responsibles WHERE id = ?', [$respId]);
        return $n !== '' ? ' · tarefa de ' . $n : '';
    }

    /**
     * Agenda (ou remove) o próximo retorno SEM registrar um contato: só a data, o tipo de ação e quem faz a tarefa.
     * $nextOn = null remove o retorno. Vale para leads em aberto e perdidos (nos perdidos é a tentativa de reativação).
     */
    public static function schedule(array $lead, ?string $nextOn, string $type, ?int $respId, ?string $note, int $by): void
    {
        DB::tx(function () use ($lead, $nextOn, $type, $respId, $note, $by) {
            $id = (int) $lead['id'];
            if ($nextOn === null) {
                DB::run('UPDATE leads SET next_on = NULL, next_type = NULL, next_responsible_id = NULL, updated_by = ?, updated_at = ? WHERE id = ?', [$by, now(), $id]);
                self::addEvent($id, 'schedule', ['summary' => 'Retorno removido: o lead ficou sem retorno programado', 'notes' => $note], $by);
                return;
            }
            $type = isset(self::ACTIONS[$type]) ? $type : 'followup';
            DB::run('UPDATE leads SET next_on = ?, next_type = ?, next_responsible_id = ?, updated_by = ?, updated_at = ? WHERE id = ?', [$nextOn, $type, $respId, $by, now(), $id]);
            self::addEvent($id, 'schedule', [
                'summary' => 'Retorno agendado para ' . fmt_date($nextOn) . self::taskOwnerText($respId),
                'notes' => $note,
                'next_action' => self::ACTIONS[$type] . ' em ' . fmt_date($nextOn),
            ], $by);
        });
    }

    // ------------------------------------------------------------------ perdidos: quadro Perdidos e Base para conversão (Atualização 18)
    //
    // Lead perdido (status = 'lost', "Perdeu") sai das oportunidades abertas e vai para o quadro PERDIDOS: colunas de 15, 30, 45, 60 e 75 dias
    // (Configurar). O 1º contato é marcado para 15 dias depois da perda; cada contato registrado marca o seguinte para 15 dias depois DELE
    // (o intervalo é a diferença entre dois prazos da lista). Depois do último contato (75 dias) os CONTATOS CONCLUEM (recovery_status = 'done')
    // e o follow-up termina. "Não contatar" fica fora de tudo.
    // BASE PARA CONVERSÃO (Atualização 21.1): é a lista para campanhas (desconto, promoção). TODO lead perdido, menos "Não contatar", entra nela
    // no mesmo instante em que perde, esteja ainda no quadro Perdidos ou já com os contatos concluídos. Os pacientes inativos entram na 21.
    // Não existe mais a caixinha de autorização nem o follow-up que nunca termina (decisões de 20/12/2026).
    // recovery_status: 'pending' (no quadro), 'done' (contatos concluídos: terminou a cadência ou a equipe encerrou), 'recovered' (voltou ao funil ou virou paciente).

    /** Perdido no quadro: perdeu, pode ser contatado e os contatos ainda não foram concluídos. */
    private const LOST_ACTIVE = "l.status = 'lost' AND l.do_not_contact = 0 AND (l.recovery_status IS NULL OR l.recovery_status <> 'done')";

    /** Dias da cadência (Configurar). Valores inválidos ou abaixo do mínimo são ignorados. */
    public static function recoveryDays(): array
    {
        $days = [];
        foreach (explode(',', (string) Settings::get('lead_recovery_days', self::RECOVERY_DEFAULT)) as $p) {
            $p = trim($p);
            if (ctype_digit($p) && (int) $p >= self::MIN_RECOVERY_DAYS && (int) $p <= 365) {
                $days[] = (int) $p;
            }
        }
        $days = array_values(array_unique($days));
        sort($days);
        return array_slice($days ?: array_map('intval', explode(',', self::RECOVERY_DEFAULT)), 0, 5);
    }

    /** Colunas do quadro Perdidos: uma por prazo da cadência (step = 0 para o 1º contato). */
    public static function recoveryColumns(): array
    {
        $cols = [];
        foreach (self::recoveryDays() as $i => $d) {
            $cols[] = ['step' => $i, 'days' => $d, 'label' => $d . ' dias', 'title' => ($i + 1) . 'º contato'];
        }
        return $cols;
    }

    /** Perdido e não está como "Não contatar". */
    public static function recoveryEligible(array $lead): bool
    {
        return ($lead['status'] ?? '') === 'lost' && (int) ($lead['do_not_contact'] ?? 0) === 0;
    }

    /**
     * Data (AAAA-MM-DD) do contato de número $step (0 = o primeiro). O primeiro é "dias da cadência" depois da perda; os seguintes são
     * a diferença entre dois prazos da lista (15 dias) depois do contato anterior ($lastAttempt). Passou do fim da lista: null (vai para a Base).
     * Nunca devolve uma data passada.
     */
    public static function recoveryDue(array $lead, int $step, ?string $lastAttempt = null): ?string
    {
        $days = self::recoveryDays();
        if ($step < 0 || $step >= count($days)) {
            return null;
        }
        if ($step === 0 || $lastAttempt === null) {
            $from = substr((string) ($lead['lost_at'] ?: now()), 0, 10);
            $due = date('Y-m-d', strtotime($from . ' +' . $days[$step] . ' days'));
        } else {
            $due = date('Y-m-d', strtotime(substr($lastAttempt, 0, 10) . ' +' . ($days[$step] - $days[$step - 1]) . ' days'));
        }
        return max($due, today());
    }

    /**
     * Situação de um lead perdido. key: dnc (não contatar), done (na Base), ready (contato para hoje ou atrasado), waiting (aguardando a data)
     * ou unscheduled (sem contato programado). Devolve também label, attempt (número do próximo contato, 1 = o primeiro) e days (prazo dele).
     */
    public static function recoveryState(array $lead): array
    {
        $days = self::recoveryDays();
        $step = max(0, min((int) ($lead['recovery_step'] ?? 0), count($days) - 1));
        $base = ['attempt' => $step + 1, 'days' => $days[$step]];
        if ((int) ($lead['do_not_contact'] ?? 0) === 1) {
            return ['key' => 'dnc', 'label' => 'Não contatar'] + $base;
        }
        if (($lead['recovery_status'] ?? '') === 'done') {
            return ['key' => 'done', 'label' => 'Contatos concluídos'] + $base;
        }
        if (!empty($lead['next_on'])) {
            return ($lead['next_on'] <= today()
                ? ['key' => 'ready', 'label' => 'Contato para hoje']
                : ['key' => 'waiting', 'label' => 'Aguardando a data']) + $base;
        }
        return ['key' => 'unscheduled', 'label' => 'Sem contato programado'] + $base;
    }

    /** Marca o lead como perdido (motivo obrigatório) e já programa o 1º contato (15 dias), a menos que esteja como "Não contatar". */
    public static function markLost(array $lead, int $reasonId, ?string $note, int $by): void
    {
        DB::tx(function () use ($lead, $reasonId, $note, $by) {
            $id = (int) $lead['id'];
            $lostStage = (int) DB::val("SELECT id FROM lead_stages WHERE kind = 'lost' ORDER BY sort_order ASC, id ASC LIMIT 1");
            $reason = (string) DB::val('SELECT name FROM lead_lost_reasons WHERE id = ?', [$reasonId]);
            DB::run(
                "UPDATE leads SET status = 'lost', stage_id = ?, lost_reason_id = ?, lost_note = ?, lost_at = ?, next_on = NULL, next_type = NULL, next_responsible_id = NULL,
                        recovery_status = NULL, recovery_step = 0, updated_by = ?, updated_at = ? WHERE id = ?",
                [$lostStage, $reasonId, self::cut($note, 300), now(), $by, now(), $id]
            );
            self::addEvent($id, 'lost', [
                'summary' => 'Motivo: ' . $reason,
                'notes' => $note, 'from' => self::stageName((int) $lead['stage_id']), 'to' => self::stageName($lostStage),
            ], $by);
            $fresh = self::find($id);
            if ($fresh && self::recoveryEligible($fresh)) {
                self::startRecovery($fresh, $by, false);
            }
        });
    }

    /** Programa o 1º contato do quadro Perdidos. $restart = recomeça do zero (por exemplo, a partir da Base), contando os dias a partir de hoje. */
    public static function startRecovery(array $lead, int $by, bool $restart): ?string
    {
        if (!self::recoveryEligible($lead)) {
            return null;
        }
        $id = (int) $lead['id'];
        if ($restart) {
            $lead['lost_at'] = now();
        }
        $due = self::recoveryDue($lead, 0);
        DB::run(
            "UPDATE leads SET recovery_status = 'pending', recovery_step = 0, next_on = ?, next_type = 'followup', next_responsible_id = NULL, updated_by = ?, updated_at = ? WHERE id = ?",
            [$due, $by, now(), $id]
        );
        self::addEvent($id, 'recovery', [
            'summary' => ($restart ? 'Voltou para o quadro Perdidos' : 'Entrou no quadro Perdidos') . ': 1º contato (' . self::recoveryDays()[0] . ' dias) em ' . fmt_date($due),
            'next_action' => 'Retomar contato em ' . fmt_date($due),
        ], $by);
        return $due;
    }

    /**
     * Registra um contato com um lead perdido.
     * $decision: 'cadence' = segue a cadência (marca o próximo contato; se era o último, vai para a Base) · 'stop' = manda o lead para a Base.
     * Lead "Não contatar" ou que já está na Base só ganha o registro do contato, sem mudar nada no calendário.
     * $c: happened_at, channel, result, summary, notes
     */
    public static function logRecoveryAttempt(array $lead, array $c, string $decision, int $by): void
    {
        DB::tx(function () use ($lead, $c, $decision, $by) {
            $id = (int) $lead['id'];
            $status = $lead['recovery_status'];
            $step = (int) $lead['recovery_step'];
            $nextOn = (int) $lead['do_not_contact'] === 1 || $status === 'done' ? ($lead['next_on'] ?? null) : null;
            $summaryNext = null;
            $days = self::recoveryDays();
            if (self::recoveryEligible($lead) && $status !== 'done') {
                if ($decision === 'stop') {
                    $status = 'done';
                    $summaryNext = 'Contatos do quadro Perdidos encerrados (decisão da equipe); segue na Base para conversão';
                } else {
                    $step++;
                    if ($step >= count($days)) {
                        $status = 'done';
                        $summaryNext = 'Último contato do quadro Perdidos: contatos concluídos; segue na Base para conversão';
                    } else {
                        $status = 'pending';
                        $nextOn = self::recoveryDue($lead, $step, $c['happened_at']);
                        $summaryNext = 'Próximo contato (' . $days[$step] . ' dias) em ' . fmt_date($nextOn);
                    }
                }
            }
            self::addEvent($id, 'contact', [
                'happened_at' => $c['happened_at'], 'channel' => $c['channel'] ?? null, 'summary' => $c['summary'], 'result' => $c['result'],
                'notes' => $c['notes'] ?? null, 'next_action' => $summaryNext,
            ], $by);
            $last = $lead['last_contact_at'] && $lead['last_contact_at'] > $c['happened_at'] ? $lead['last_contact_at'] : $c['happened_at'];
            if ($status === 'done' && !($lead['recovery_status'] === 'done')) {
                $nextOn = null;
            }
            DB::run(
                'UPDATE leads SET last_contact_at = ?, recovery_status = ?, recovery_step = ?, next_on = ?, next_type = ?, next_responsible_id = NULL, updated_by = ?, updated_at = ? WHERE id = ?',
                [$last, $status, $step, $nextOn, $nextOn ? 'followup' : null, $by, now(), $id]
            );
        });
    }

    /**
     * Contato do quadro Perdidos: "Consegui falar" ou "Não consegui", observação opcional e temperatura opcional.
     * Devolve o que aconteceu: next_on (próximo contato, ou null), to_base (foi para a Base) e days (prazo do contato que acabou de ser feito).
     */
    public static function logLostContact(array $lead, bool $spoke, ?string $note, ?string $temp, int $by): array
    {
        $days = self::recoveryDays();
        $idx = max(0, min((int) $lead['recovery_step'], count($days) - 1));
        self::logRecoveryAttempt($lead, [
            'happened_at' => now(), 'result' => $spoke ? 'talked' : 'no_answer',
            'summary' => ($spoke ? 'Consegui falar' : 'Não consegui falar') . ' · contato dos ' . $days[$idx] . ' dias',
            'notes' => $note,
        ], 'cadence', $by);
        if ($temp !== null && $temp !== '') {
            self::setTemperature($lead, $temp, $by);
        }
        $fresh = self::find((int) $lead['id']) ?: $lead;
        return ['next_on' => $fresh['next_on'], 'to_base' => ($fresh['recovery_status'] ?? '') === 'done', 'days' => $days[$idx], 'next_days' => $days[(int) $fresh['recovery_step']] ?? null];
    }

    /** Encerra os contatos do quadro Perdidos sem registrar contato (para de aparecer no quadro; continua na Base para conversão). */
    public static function sendToBase(array $lead, int $by): bool
    {
        if (!self::recoveryEligible($lead) || ($lead['recovery_status'] ?? '') === 'done') {
            return false;
        }
        DB::tx(function () use ($lead, $by) {
            $id = (int) $lead['id'];
            DB::run("UPDATE leads SET recovery_status = 'done', next_on = NULL, next_type = NULL, next_responsible_id = NULL, updated_by = ?, updated_at = ? WHERE id = ?", [$by, now(), $id]);
            self::addEvent($id, 'recovery', ['summary' => 'Contatos do quadro Perdidos encerrados (decisão da equipe); segue na Base para conversão'], $by);
        });
        return true;
    }

    /** Etapa em que o lead volta quando a equipe clica em "Voltou a conversar": "Em Conversa" (ou a 2ª etapa ativa, se o nome mudou). */
    public static function reopenStageId(): int
    {
        $rows = DB::all("SELECT id, name FROM lead_stages WHERE kind = 'open' AND active = 1 ORDER BY sort_order ASC, id ASC");
        foreach ($rows as $r) {
            if (mb_strtolower(trim((string) $r['name'])) === 'em conversa') {
                return (int) $r['id'];
            }
        }
        return (int) (($rows[1] ?? $rows[0] ?? ['id' => 0])['id']);
    }

    /** O lead perdido voltou a se interessar: volta para as oportunidades abertas, na etapa escolhida, com retorno para hoje. */
    public static function reopen(array $lead, int $stageId, ?string $note, int $by): bool
    {
        $to = DB::one("SELECT id, name FROM lead_stages WHERE id = ? AND kind = 'open' AND active = 1", [$stageId]);
        if (!$to || ($lead['status'] ?? '') !== 'lost') {
            return false;
        }
        DB::tx(function () use ($lead, $to, $note, $by) {
            $id = (int) $lead['id'];
            $dnc = (int) $lead['do_not_contact'] === 1;
            DB::run(
                "UPDATE leads SET status = 'open', stage_id = ?, lost_reason_id = NULL, lost_note = NULL, lost_at = NULL, recovery_status = 'recovered', recovery_step = 0,
                        cycle = cycle + 1, next_on = ?, next_type = ?, next_responsible_id = NULL, updated_by = ?, updated_at = ? WHERE id = ?",
                [(int) $to['id'], $dnc ? null : today(), $dnc ? null : 'followup', $by, now(), $id]
            );
            self::addEvent($id, 'reopen', [
                'summary' => 'Reaberto: voltou às oportunidades em aberto' . ($dnc ? '' : ' (retorno para hoje)'),
                'notes' => $note, 'from' => self::stageName((int) $lead['stage_id']), 'to' => $to['name'],
            ], $by);
        });
        return true;
    }

    /** Filtros comuns do quadro Perdidos e da Base: busca, motivo e temperatura. */
    private static function lostFilters(array $f, array &$p): array
    {
        $w = [];
        if (($f['q'] ?? '') !== '') {
            $w[] = self::searchClause($f['q'], $p);
        }
        if (($f['reason'] ?? '') !== '') {
            $w[] = 'l.lost_reason_id = ?';
            $p[] = (int) $f['reason'];
        }
        if (isset(self::TEMPS[$f['temp'] ?? ''])) {
            $w[] = 'l.temperature = ?';
            $p[] = $f['temp'];
        }
        return $w;
    }

    /** Último contato registrado do lead (para o cartão): resultado, observação e data. */
    private const LOST_LAST = "(SELECT e.result FROM lead_events e WHERE e.lead_id = l.id AND e.kind = 'contact' ORDER BY e.happened_at DESC, e.id DESC LIMIT 1) AS last_result,
                    (SELECT e.notes FROM lead_events e WHERE e.lead_id = l.id AND e.kind = 'contact' ORDER BY e.happened_at DESC, e.id DESC LIMIT 1) AS last_note";

    /**
     * Quadro Perdidos: uma coluna por prazo (15, 30, 45, 60, 75 dias), com os leads perdidos que ainda têm contato a fazer.
     * Filtros: q (busca), reason, temp e f (late = contato atrasado, today = contato para hoje). Dentro da coluna: o contato mais urgente primeiro.
     * 'done' = quantos já têm os contatos concluídos (com os mesmos filtros de busca, motivo e temperatura).
     */
    public static function lostBoard(array $f): array
    {
        $cols = self::recoveryColumns();
        $n = count($cols);
        $p = [];
        $w = array_merge([self::LOST_ACTIVE], self::lostFilters($f, $p));
        $t = today();
        if (($f['f'] ?? '') === 'late') {
            $w[] = 'l.next_on IS NOT NULL AND l.next_on < ?';
            $p[] = $t;
        } elseif (($f['f'] ?? '') === 'today') {
            $w[] = 'l.next_on = ?';
            $p[] = $t;
        }
        $where = implode(' AND ', $w);
        // lead com passo além da lista (ex.: depois de encurtar a cadência) aparece na última coluna
        $stepExpr = 'CASE WHEN l.recovery_step >= ' . $n . ' THEN ' . ($n - 1) . ' WHEN l.recovery_step < 0 THEN 0 ELSE l.recovery_step END';
        $count = [];
        foreach (DB::all("SELECT $stepExpr AS step, COUNT(*) AS n FROM leads l WHERE $where GROUP BY 1", $p) as $r) {
            $count[(int) $r['step']] = (int) $r['n'];
        }
        $out = [];
        $all = 0;
        foreach ($cols as $c) {
            $step = (int) $c['step']; // número direto no SQL: comparar CASE com parâmetro de texto não casa em todos os bancos
            $cards = DB::all(
                'SELECT l.*, s.name AS source_name, lr.name AS reason_name, ' . self::LOST_LAST . "
                   FROM leads l
                   LEFT JOIN lead_sources s ON s.id = l.source_id
                   LEFT JOIN lead_lost_reasons lr ON lr.id = l.lost_reason_id
                  WHERE $where AND ($stepExpr) = $step
                  ORDER BY (l.next_on IS NULL) ASC, l.next_on ASC, l.id ASC LIMIT " . self::BOARD_LIMIT,
                $p
            );
            $total = $count[$c['step']] ?? 0;
            $all += $total;
            $out[] = $c + ['total' => $total, 'cards' => $cards, 'more' => max(0, $total - count($cards))];
        }
        $pb = [];
        $wb = array_merge(["l.status = 'lost' AND l.do_not_contact = 0 AND l.recovery_status = 'done'"], self::lostFilters($f, $pb));
        $done = (int) DB::val('SELECT COUNT(*) FROM leads l WHERE ' . implode(' AND ', $wb), $pb);
        return ['columns' => $out, 'total' => $all, 'done' => $done];
    }

    public static function lostSorts(): array
    {
        return ['lostnew' => 'Perda recente', 'lost' => 'Perda antiga', 'name' => 'Nome (A a Z)'];
    }

    /**
     * Uma página da Base para conversão (f = ''): todo lead perdido que pode ser contatado, esteja ainda no quadro Perdidos ou com os contatos
     * concluídos; ou dos leads "Não contatar" que perderam (f = 'dnc'). Filtro cad: 'board' (ainda no quadro) ou 'done' (contatos concluídos).
     */
    public static function baseListing(array $f, int $limit, int $offset): array
    {
        $p = [];
        $base = ($f['f'] ?? '') === 'dnc' ? "l.status = 'lost' AND l.do_not_contact = 1" : "l.status = 'lost' AND l.do_not_contact = 0";
        if (($f['f'] ?? '') !== 'dnc') {
            if (($f['cad'] ?? '') === 'done') {
                $base .= " AND l.recovery_status = 'done'";
            } elseif (($f['cad'] ?? '') === 'board') {
                $base .= " AND (l.recovery_status IS NULL OR l.recovery_status <> 'done')";
            }
        }
        $where = implode(' AND ', array_merge([$base], self::lostFilters($f, $p)));
        $order = match ($f['ord'] ?? 'lostnew') {
            'lost' => 'l.lost_at ASC, l.id ASC',
            'name' => 'l.name ASC, l.id DESC',
            default => 'l.lost_at DESC, l.id DESC',
        };
        $total = (int) DB::val('SELECT COUNT(*) FROM leads l WHERE ' . $where, $p);
        $rows = DB::all(
            'SELECT l.*, lr.name AS reason_name, s.name AS source_name, ' . self::LOST_LAST . '
               FROM leads l
               LEFT JOIN lead_lost_reasons lr ON lr.id = l.lost_reason_id
               LEFT JOIN lead_sources s ON s.id = l.source_id
              WHERE ' . $where . ' ORDER BY ' . $order . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $p
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /** Motivos de saída para o filtro dos pacientes inativos: os da Jornada + "sem motivo" (conta desativada sem motivo registrado). */
    public static function inactiveReasons(): array
    {
        return Journey::EXIT_REASONS + ['none' => 'Sem motivo registrado'];
    }

    /**
     * Pacientes inativos que fazem parte da Base para conversão (Atualização 21): todo paciente com a conta inativa,
     * com ou sem motivo de saída. Entram e saem sozinhos: quando o paciente volta a ficar ativo (reativação ou renovação) ele some daqui.
     * Filtros: q (nome, e-mail, WhatsApp ou Instagram), reason (chave do motivo de saída ou "none") e ord.
     */
    public static function inactivePatients(array $f, int $limit, int $offset): array
    {
        $w = ["u.role = 'patient'", "u.status = 'inactive'"];
        $p = [];
        if (($f['q'] ?? '') !== '') {
            // "!" é o caractere de escape do LIKE (funciona igual no MySQL e no SQLite)
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $f['q']) . '%';
            $w[] = "(u.name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!' OR u.phone LIKE ? ESCAPE '!' OR u.instagram LIKE ? ESCAPE '!')";
            array_push($p, $like, $like, $like, $like);
        }
        $reason = (string) ($f['reason'] ?? '');
        if ($reason === 'none') {
            $w[] = "(u.exit_reason IS NULL OR u.exit_reason = '')";
        } elseif (isset(Journey::EXIT_REASONS[$reason])) {
            $w[] = 'u.exit_reason = ?';
            $p[] = $reason;
        }
        $where = implode(' AND ', $w);
        $order = match ($f['ord'] ?? 'lostnew') {
            'lost' => '(u.exited_on IS NULL) ASC, u.exited_on ASC, u.id ASC',
            'name' => 'u.name ASC, u.id DESC',
            default => '(u.exited_on IS NULL) ASC, u.exited_on DESC, u.id DESC',
        };
        $total = (int) DB::val('SELECT COUNT(*) FROM users u WHERE ' . $where, $p);
        $rows = DB::all(
            'SELECT u.id, u.name, u.email, u.phone, u.avatar, u.exit_reason, u.exited_on, u.exit_note, u.recontact_on, u.renewal_date, u.joined_on, u.msg_optin,
                    pl.name AS plan_name
               FROM users u
               LEFT JOIN plans pl ON pl.id = u.plan_id
              WHERE ' . $where . ' ORDER BY ' . $order . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $p
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Números das telas Perdidos e Base: no quadro (board), atrasados, para hoje, leads na Base (todo perdido que pode ser contatado: base),
     * quantos deles já têm os contatos concluídos (done), "Não contatar" que perderam, pacientes inativos e quantos leads já voltaram ao funil.
     */
    public static function lostCounts(): array
    {
        $t = today();
        $r = DB::one(
            'SELECT COUNT(*) AS board, SUM(CASE WHEN l.next_on < ? THEN 1 ELSE 0 END) AS late, SUM(CASE WHEN l.next_on = ? THEN 1 ELSE 0 END) AS today
               FROM leads l WHERE ' . self::LOST_ACTIVE,
            [$t, $t]
        ) ?: [];
        return [
            'board' => (int) ($r['board'] ?? 0), 'late' => (int) ($r['late'] ?? 0), 'today' => (int) ($r['today'] ?? 0),
            'base' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE status = 'lost' AND do_not_contact = 0"),
            'done' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE status = 'lost' AND do_not_contact = 0 AND recovery_status = 'done'"),
            'dnc' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE status = 'lost' AND do_not_contact = 1"),
            'inactive' => (int) DB::val("SELECT COUNT(*) FROM users WHERE role = 'patient' AND status = 'inactive'"),
            'recovered' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE status <> 'lost' AND recovery_status = 'recovered'"),
        ];
    }

    // ------------------------------------------------------------------ lista

    public static function periods(): array
    {
        return ['' => 'Qualquer data de entrada', '7d' => 'Últimos 7 dias', '30d' => 'Últimos 30 dias', 'month' => 'Este mês'];
    }

    public static function sorts(): array
    {
        return [
            'new' => 'Mais recentes primeiro',
            'next' => 'Próximo retorno (mais urgente)',
            'last' => 'Último contato (mais antigo primeiro)',
            'name' => 'Nome (A a Z)',
        ];
    }

    /** Condição da busca por nome, e-mail, Instagram ou telefone (usada na Lista e no Follow-up). */
    private static function searchClause(string $q, array &$p): string
    {
        // "!" é o caractere de escape do LIKE (funciona igual no MySQL e no SQLite)
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
        $parts = ["l.name LIKE ? ESCAPE '!'", "l.email LIKE ? ESCAPE '!'", "l.instagram LIKE ? ESCAPE '!'", "l.phone LIKE ? ESCAPE '!'"];
        array_push($p, $like, $like, $like, $like);
        $key = self::phoneKey($q);
        if ($key !== null && preg_match('/^[\d\s()+.-]+$/', $q)) {
            $parts[] = 'l.phone_key = ?';
            $p[] = $key;
        }
        return '(' . implode(' OR ', $parts) . ')';
    }

    /** Monta o WHERE da lista a partir dos filtros. */
    private static function where(array $f, array &$p): string
    {
        // Convertidos têm a sua própria lista (atalho "Convertidos"); as demais telas só mostram oportunidades em aberto.
        $w = [($f['f'] ?? '') === 'won' ? "l.status = 'won'" : (($f['f'] ?? '') === 'lost' ? "l.status = 'lost'" : "l.status = 'open'")];
        if (($f['q'] ?? '') !== '') {
            $w[] = self::searchClause($f['q'], $p);
        }
        foreach (['temp' => 'l.temperature', 'source' => 'l.source_id', 'stage' => 'l.stage_id'] as $k => $col) {
            if (($f[$k] ?? '') !== '') {
                $w[] = $col . ' = ?';
                $p[] = $f[$k];
            }
        }
        $t = today();
        if (($f['p'] ?? '') === '7d') {
            $w[] = 'l.entered_on >= ?';
            $p[] = date('Y-m-d', strtotime($t . ' -7 days'));
        } elseif (($f['p'] ?? '') === '30d') {
            $w[] = 'l.entered_on >= ?';
            $p[] = date('Y-m-d', strtotime($t . ' -30 days'));
        } elseif (($f['p'] ?? '') === 'month') {
            $w[] = 'l.entered_on >= ?';
            $p[] = substr($t, 0, 8) . '01';
        }
        if (($f['f'] ?? '') === 'late') {
            $w[] = 'l.next_on IS NOT NULL AND l.next_on < ?';
            $p[] = $t;
        } elseif (($f['f'] ?? '') === 'today') {
            $w[] = 'l.next_on = ?';
            $p[] = $t;
        } elseif (($f['f'] ?? '') === 'sched') {
            $w[] = 'l.next_on > ?';
            $p[] = $t;
        } elseif (in_array($f['f'] ?? '', ['tomorrow', 'week', 'later'], true)) {
            // faixas do Follow-up (09.4): o link "+ N na Lista" de uma coluna abre a Lista já nessa faixa
            $w[] = self::dueSql($f['f'], $p);
        } elseif (($f['f'] ?? '') === 'none') {
            $w[] = 'l.next_on IS NULL AND l.do_not_contact = 0';
        } elseif (($f['f'] ?? '') === 'chase') {
            // Proposta/Negociação com as cobranças esgotadas (hora de decidir)
            // o limite entra direto no SQL (é um número inteiro vindo de chaseMax()): assim a comparação é numérica em qualquer banco
            $w[] = self::decideSql();
        } elseif (($f['f'] ?? '') === 'hot') {
            $w[] = "l.temperature = 'hot'";
        } elseif (($f['f'] ?? '') === 'dnc') {
            $w[] = 'l.do_not_contact = 1';
        }
        return implode(' AND ', $w);
    }

    /** Uma página da lista + o total. */
    public static function listing(array $f, int $limit, int $offset): array
    {
        $p = [];
        $where = self::where($f, $p);
        $order = match ($f['ord'] ?? 'new') {
            'next' => '(l.next_on IS NULL) ASC, l.next_on ASC, l.id DESC',
            'last' => '(l.last_contact_at IS NULL) DESC, l.last_contact_at ASC, l.id DESC',
            'name' => 'l.name ASC, l.id DESC',
            default => 'l.entered_on DESC, l.id DESC',
        };
        $total = (int) DB::val('SELECT COUNT(*) FROM leads l WHERE ' . $where, $p);
        $rows = DB::all(
            'SELECT l.*, s.name AS source_name, st.name AS stage_name, st.chase AS stage_chase, ' . self::CHASE_COUNT . ' AS chase_n, ' . self::STAGE_SINCE . ' AS chase_since
               FROM leads l
               JOIN lead_stages st ON st.id = l.stage_id
               LEFT JOIN lead_sources s ON s.id = l.source_id
              WHERE ' . $where . ' ORDER BY ' . $order . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $p
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /** Tela inicial do CRM escolhida em Configurar: 'board' (Funil, padrão), 'follow' (Follow-up) ou 'list' (Lista). */
    public static function homeView(): string
    {
        $v = (string) Settings::get('crm_default_view', 'board');
        return in_array($v, ['list', 'follow'], true) ? $v : 'board';
    }

    /** Caminho (sem o prefixo da instalação) da tela inicial do CRM; é para onde o item "CRM" do menu aponta. */
    public static function homeUrl(): string
    {
        return match (self::homeView()) {
            'list' => '/admin/crm',
            'follow' => '/admin/crm/follow-up',
            default => '/admin/crm/quadro',
        };
    }

    /**
     * Funil (Kanban): os MESMOS leads em aberto da Lista, agrupados por etapa (09.3). Usa o mesmo WHERE da Lista,
     * então busca, temperatura, origem e atalhos valem igual nas duas telas.
     * Uma coluna por etapa em andamento (ativa, ou desativada mas ainda com leads, para ninguém sumir do funil).
     * Dentro da coluna: retorno mais urgente primeiro (atrasados no topo), depois sem retorno. Cada coluna mostra no máximo BOARD_LIMIT cartões;
     * 'total' é sempre o número real de leads da coluna. A etapa com contador (chase) mostra "Cobranças: N de M" em cada cartão.
     * Atualização 16: o Funil termina com duas colunas finais, só de consulta: GANHOU (viraram paciente neste mês) e PERDEU (todos os perdidos,
     * que continuam no follow-up infinito). Arrastar para elas abre o fluxo próprio (converter / marcar como perdido).
     */
    public static function board(array $f): array
    {
        $f['f'] = in_array($f['f'] ?? '', ['late', 'today', 'hot', 'chase'], true) ? $f['f'] : '';
        $p = [];
        $where = self::where($f, $p);
        $cols = [];
        $all = 0;
        foreach (DB::all(
            "SELECT st.*, (SELECT COUNT(*) FROM leads x WHERE x.stage_id = st.id AND x.status = 'open') AS open_leads
               FROM lead_stages st WHERE st.kind = 'open' ORDER BY st.sort_order ASC, st.id ASC"
        ) as $st) {
            if (!(int) $st['active'] && (int) $st['open_leads'] === 0) {
                continue;
            }
            $pp = array_merge($p, [(int) $st['id']]);
            $n = (int) DB::val('SELECT COUNT(*) FROM leads l WHERE ' . $where . ' AND l.stage_id = ?', $pp);
            $cards = DB::all(
                'SELECT l.*, s.name AS source_name, ' . self::CHASE_COUNT . ' AS chase_n, ' . self::STAGE_SINCE . ' AS chase_since
                   FROM leads l
                   LEFT JOIN lead_sources s ON s.id = l.source_id
                  WHERE ' . $where . ' AND l.stage_id = ?
                  ORDER BY (l.next_on IS NULL) ASC, l.next_on ASC, l.id DESC LIMIT ' . self::BOARD_LIMIT,
                $pp
            );
            $all += $n;
            $cols[] = ['stage' => $st, 'total' => $n, 'cards' => $cards, 'more' => max(0, $n - count($cards)), 'chase' => (int) ($st['chase'] ?? 0) === 1];
        }

        // colunas finais (só consulta): usam a mesma busca, temperatura e origem do Funil
        $base = ['q' => $f['q'] ?? '', 'temp' => $f['temp'] ?? '', 'source' => $f['source'] ?? ''];
        $pw = [];
        $wonWhere = self::where($base + ['f' => 'won'], $pw) . ' AND l.converted_at >= ?';
        $pw[] = substr(today(), 0, 8) . '01 00:00:00';
        $wonN = (int) DB::val('SELECT COUNT(*) FROM leads l WHERE ' . $wonWhere, $pw);
        $wonCards = DB::all(
            'SELECT l.*, s.name AS source_name FROM leads l LEFT JOIN lead_sources s ON s.id = l.source_id WHERE ' . $wonWhere . '
              ORDER BY l.converted_at DESC, l.id DESC LIMIT ' . self::BOARD_LIMIT,
            $pw
        );
        $pl = [];
        $lostWhere = self::where($base + ['f' => 'lost'], $pl);
        $lostN = (int) DB::val('SELECT COUNT(*) FROM leads l WHERE ' . $lostWhere, $pl);
        $lostCards = DB::all(
            'SELECT l.*, s.name AS source_name, lr.name AS reason_name
               FROM leads l LEFT JOIN lead_sources s ON s.id = l.source_id LEFT JOIN lead_lost_reasons lr ON lr.id = l.lost_reason_id
              WHERE ' . $lostWhere . ' ORDER BY (l.next_on IS NULL) ASC, l.next_on ASC, l.id DESC LIMIT ' . self::BOARD_LIMIT,
            $pl
        );
        return [
            'columns' => $cols, 'total' => $all,
            'won' => ['total' => $wonN, 'cards' => $wonCards, 'more' => max(0, $wonN - count($wonCards))],
            'lost' => ['total' => $lostN, 'cards' => $lostCards, 'more' => max(0, $lostN - count($lostCards))],
        ];
    }

    // ------------------------------------------------------------------ follow-up (09.4)
    //
    // Segunda visão dos MESMOS leads: em vez de colunas por etapa do funil, colunas por PRAZO do próximo retorno
    // (Atrasados | Hoje | Amanhã | Próximos 7 dias | Depois | Sem retorno programado). Não cria dado novo: ler e reagendar usam leads.next_on.
    // Entram os leads em aberto e as tarefas de reativação (perdido que autorizou novos contatos, com tentativa marcada). "Não contatar" nunca entra.

    /** Resultado do ÚLTIMO contato registrado do lead (subconsulta; 'no_answer' = sem resposta). */
    private const LAST_RESULT = "SELECT e.result FROM lead_events e WHERE e.lead_id = l.id AND e.kind = 'contact' ORDER BY e.happened_at DESC, e.id DESC LIMIT 1";

    /** Atalhos (chips) do Follow-up. */
    public const FOLLOW_CHIPS = [
        '' => 'Todos', 'hot' => 'Quentes', 'noanswer' => 'Sem resposta', 'never' => 'Nunca contatados',
    ];

    /** Faixa de prazo de uma data de retorno: late, today, tomorrow, week (2 a 7 dias), later (8 dias ou mais) ou none. */
    public static function bucketOf(?string $nextOn): string
    {
        $d = days_until($nextOn);
        if ($d === null) {
            return 'none';
        }
        if ($d < 0) {
            return 'late';
        }
        if ($d === 0) {
            return 'today';
        }
        return $d === 1 ? 'tomorrow' : ($d <= 7 ? 'week' : 'later');
    }

    /** Condição SQL de uma faixa de prazo (acrescenta os parâmetros em $p, na ordem dos "?"). */
    private static function dueSql(string $bucket, array &$p): string
    {
        $t = today();
        switch ($bucket) {
            case 'late':
                $p[] = $t;
                return 'l.next_on IS NOT NULL AND l.next_on < ?';
            case 'today':
                $p[] = $t;
                return 'l.next_on = ?';
            case 'tomorrow':
                $p[] = date('Y-m-d', strtotime($t . ' +1 day'));
                return 'l.next_on = ?';
            case 'week':
                $p[] = date('Y-m-d', strtotime($t . ' +2 days'));
                $p[] = date('Y-m-d', strtotime($t . ' +7 days'));
                return 'l.next_on BETWEEN ? AND ?';
            case 'later':
                $p[] = date('Y-m-d', strtotime($t . ' +7 days'));
                return 'l.next_on > ?';
        }
        return 'l.next_on IS NULL';
    }

    /**
     * WHERE do Follow-up. Filtros: q (busca) e c (atalho: open, recovery, hot, noanswer, never).
     */
    private static function followWhere(array $f, array &$p): string
    {
        $w = [self::FU_BASE];
        if (($f['q'] ?? '') !== '') {
            $w[] = self::searchClause($f['q'], $p);
        }
        switch ($f['c'] ?? '') {
            case 'hot':
                $w[] = "l.status = 'open' AND l.temperature = 'hot'";
                break;
            case 'noanswer':
                $w[] = '(' . self::LAST_RESULT . ") = 'no_answer'";
                break;
            case 'never':
                $w[] = "l.status = 'open' AND l.last_contact_at IS NULL";
                break;
        }
        return implode(' AND ', $w);
    }

    /** SELECT dos cartões do Follow-up (lead + nomes do que é exibido). */
    private const FU_SELECT = "SELECT l.*, s.name AS source_name, st.name AS stage_name, st.chase AS stage_chase, lr.name AS lost_reason_name,
                    " . self::CHASE_COUNT . " AS chase_n, " . self::STAGE_SINCE . " AS chase_since,
                    (SELECT e.result FROM lead_events e WHERE e.lead_id = l.id AND e.kind = 'contact' ORDER BY e.happened_at DESC, e.id DESC LIMIT 1) AS last_result
               FROM leads l
               JOIN lead_stages st ON st.id = l.stage_id
               LEFT JOIN lead_sources s ON s.id = l.source_id
               LEFT JOIN lead_lost_reasons lr ON lr.id = l.lost_reason_id";

    /**
     * Colunas do Follow-up. Dentro da coluna: retorno mais antigo primeiro, lead quente antes do morno e do frio, depois o mais recente.
     * Cada coluna mostra no máximo FOLLOW_LIMIT leads em aberto (o restante vira o link "+ N na Lista"); as tarefas de reativação aparecem todas.
     * 'total' é sempre o número real; 'more' = leads em aberto que ficaram de fora.
     */
    public static function followBoard(array $f): array
    {
        $t = today();
        $tm = date('Y-m-d', strtotime($t . ' +1 day'));
        $w7 = date('Y-m-d', strtotime($t . ' +7 days'));
        $p = [];
        $where = self::followWhere($f, $p);
        $n = [];
        foreach (DB::all(
            "SELECT CASE WHEN l.next_on IS NULL THEN 'none' WHEN l.next_on < ? THEN 'late' WHEN l.next_on = ? THEN 'today' WHEN l.next_on = ? THEN 'tomorrow' WHEN l.next_on <= ? THEN 'week' ELSE 'later' END AS bucket,
                    COUNT(*) AS n
               FROM leads l WHERE $where GROUP BY 1",
            array_merge([$t, $t, $tm, $w7], $p)
        ) as $r) {
            $n[$r['bucket']] = (int) $r['n'];
        }
        $order = "(l.next_on IS NULL) ASC, l.next_on ASC, CASE l.temperature WHEN 'hot' THEN 0 WHEN 'warm' THEN 1 ELSE 2 END ASC, l.id DESC";
        $cols = [];
        $all = 0;
        foreach (self::FOLLOW_BUCKETS as $key => $label) {
            $total = $n[$key] ?? 0;
            $cards = [];
            if ($total > 0) {
                $pp = $p;
                $due = self::dueSql($key, $pp);
                $cards = DB::all(self::FU_SELECT . " WHERE $where AND $due ORDER BY $order LIMIT " . self::FOLLOW_LIMIT, $pp);
            }
            $all += $total;
            $cols[] = ['key' => $key, 'label' => $label, 'total' => $total, 'cards' => $cards, 'more' => max(0, $total - count($cards))];
        }
        return ['columns' => $cols, 'total' => $all];
    }

    /** Números dos atalhos (chips) do Follow-up, respeitando a busca escolhida (mas não o atalho em si). */
    public static function followChipCounts(array $f): array
    {
        $f['c'] = '';
        $p = [];
        $where = self::followWhere($f, $p);
        $r = DB::one(
            "SELECT COUNT(*) AS n,
                    SUM(CASE WHEN l.temperature = 'hot' THEN 1 ELSE 0 END) AS hot_n,
                    SUM(CASE WHEN (" . self::LAST_RESULT . ") = 'no_answer' THEN 1 ELSE 0 END) AS noanswer_n,
                    SUM(CASE WHEN l.status = 'open' AND l.last_contact_at IS NULL THEN 1 ELSE 0 END) AS never_n
               FROM leads l WHERE $where",
            $p
        ) ?: [];
        return [
            '' => (int) ($r['n'] ?? 0),
            'hot' => (int) ($r['hot_n'] ?? 0), 'noanswer' => (int) ($r['noanswer_n'] ?? 0), 'never' => (int) ($r['never_n'] ?? 0),
        ];
    }

    /**
     * Alertas do Painel e do selo do menu (09.4): retornos atrasados e de hoje dos leads em aberto (late, today, due), contatos atrasados e de hoje
     * do quadro Perdidos (lost_late, lost_today, lost_due), a soma dos dois (badge) e leads em aberto sem retorno programado (none).
     * Nunca derruba a tela: se a tabela de leads ainda não existe (SQL do CRM não importado), devolve zeros.
     */
    public static function attention(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $cache = ['late' => 0, 'today' => 0, 'none' => 0, 'due' => 0, 'lost_late' => 0, 'lost_today' => 0, 'lost_due' => 0, 'badge' => 0];
        try {
            $t = today();
            $r = DB::one(
                'SELECT SUM(CASE WHEN l.next_on < ? THEN 1 ELSE 0 END) AS late, SUM(CASE WHEN l.next_on = ? THEN 1 ELSE 0 END) AS today
                   FROM leads l WHERE ' . self::FU_BASE . ' AND l.next_on IS NOT NULL',
                [$t, $t]
            ) ?: [];
            $cache['late'] = (int) ($r['late'] ?? 0);
            $cache['today'] = (int) ($r['today'] ?? 0);
            $cache['none'] = (int) DB::val("SELECT COUNT(*) FROM leads WHERE status = 'open' AND next_on IS NULL AND do_not_contact = 0");
            $cache['due'] = $cache['late'] + $cache['today'];
            $lc = self::lostCounts();
            $cache['lost_late'] = $lc['late'];
            $cache['lost_today'] = $lc['today'];
            $cache['lost_due'] = $lc['late'] + $lc['today'];
            $cache['badge'] = $cache['due'] + $cache['lost_due'];
        } catch (\Throwable $e) {
            // sem a tabela de leads: o CRM simplesmente não mostra alerta
        }
        return $cache;
    }

    /** Contatos de lead registrados hoje na linha do tempo (conta o dia do registro, não o dia informado). Painel Operação, "concluídas hoje". */
    public static function contactsToday(): int
    {
        try {
            return (int) DB::val("SELECT COUNT(*) FROM lead_events WHERE kind = 'contact' AND SUBSTR(created_at, 1, 10) = ?", [today()]);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Os retornos de lead atrasados ou de hoje (o mais antigo primeiro), para a "Central de ações" do painel Operação.
     * Cada linha: id, name, next_on, who (responsável pelo retorno ou '') e days (dias de atraso; 0 = hoje).
     */
    public static function urgentFollowUps(int $limit = 6): array
    {
        try {
            $rows = DB::all(
                'SELECT l.id, l.name, l.next_on, r.name AS who
                   FROM leads l LEFT JOIN responsibles r ON r.id = COALESCE(l.next_responsible_id, l.responsible_id)
                  WHERE ' . self::FU_BASE . ' AND l.next_on IS NOT NULL AND l.next_on <= ?
                  ORDER BY l.next_on ASC, l.id ASC LIMIT ' . max(1, $limit),
                [today()]
            );
        } catch (\Throwable $e) {
            return [];
        }
        foreach ($rows as &$r) {
            $due = substr((string) $r['next_on'], 0, 10);
            $r['next_on'] = $due;
            $r['who'] = trim((string) ($r['who'] ?? ''));
            $r['days'] = max(0, (int) round((strtotime(today()) - strtotime($due)) / 86400));
        }
        unset($r);
        return $rows;
    }

    /** Números dos atalhos e do topo da lista (só oportunidades em aberto, mais os convertidos). */
    public static function counts(): array
    {
        $t = today();
        $open = "status = 'open'";
        $due = function (string $bucket): int {
            $p = [];
            $c = self::dueSql($bucket, $p);
            return (int) DB::val("SELECT COUNT(*) FROM leads l WHERE l.status = 'open' AND " . $c, $p);
        };
        return [
            'tomorrow' => $due('tomorrow'), 'week' => $due('week'), 'later' => $due('later'),
            'open' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE $open"),
            'new_month' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE entered_on >= ?", [substr($t, 0, 8) . '01']),
            'hot' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE $open AND temperature = 'hot'"),
            'late' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE $open AND next_on IS NOT NULL AND next_on < ?", [$t]),
            'today' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE $open AND next_on = ?", [$t]),
            'sched' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE $open AND next_on > ?", [$t]),
            'none' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE $open AND next_on IS NULL AND do_not_contact = 0"),
            'chase' => (int) DB::val("SELECT COUNT(*) FROM leads l WHERE l.status = 'open' AND " . self::decideSql()),
            'dnc' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE $open AND do_not_contact = 1"),
            'won' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE status = 'won'"),
        ];
    }

    /**
     * Indicadores comerciais do mês (09.2). Tudo calculado na hora a partir de leads, lead_stages, plans e lead_conversions.
     *  - converted:  leads que viraram paciente neste mês (pela data da conversão).
     *  - rate:       taxa de conversão = dos leads que ENTRARAM neste mês, quantos já viraram paciente (null se ninguém entrou).
     *  - contracted: soma do valor contratado nas conversões do mês, separado por moeda (sem converter câmbio).
     */
    public static function indicators(): array
    {
        $m0 = substr(today(), 0, 8) . '01';
        $entered = (int) DB::val('SELECT COUNT(*) FROM leads WHERE entered_on >= ?', [$m0]);
        $cohortWon = (int) DB::val("SELECT COUNT(*) FROM leads WHERE entered_on >= ? AND status = 'won'", [$m0]);
        $byCur = [];
        $contracts = 0;
        foreach (DB::all('SELECT currency, SUM(contracted_value) AS total, COUNT(*) AS n FROM lead_conversions WHERE contracted_on >= ? GROUP BY currency', [$m0]) as $r) {
            $byCur[currency_or_brl($r['currency'])] = (float) $r['total'];
            $contracts += (int) $r['n'];
        }
        return [
            'converted' => (int) DB::val("SELECT COUNT(*) FROM leads WHERE status = 'won' AND converted_at >= ?", [$m0 . ' 00:00:00']),
            'entered' => $entered,
            'cohort_won' => $cohortWon,
            'rate' => $entered > 0 ? round($cohortWon * 100 / $entered, 1) : null,
            'contracted' => $byCur,
            'contracts' => $contracts,
        ];
    }

    public static function find(int $id): ?array
    {
        return DB::one(
            'SELECT l.*, s.name AS source_name, s.kind AS source_kind, st.name AS stage_name, st.kind AS stage_kind, st.chase AS stage_chase, ' . self::CHASE_COUNT . ' AS chase_n, ' . self::STAGE_SINCE . ' AS chase_since,
                    r.name AS responsible_name, nr.name AS next_responsible_name, sp.name AS sport_name, pl.name AS plan_name,
                    ub.name AS referred_name, cb.name AS created_name, lr.name AS lost_reason_name, pt.name AS patient_name
               FROM leads l
               JOIN lead_stages st ON st.id = l.stage_id
               LEFT JOIN lead_sources s ON s.id = l.source_id
               LEFT JOIN responsibles r ON r.id = l.responsible_id
               LEFT JOIN responsibles nr ON nr.id = l.next_responsible_id
               LEFT JOIN sports sp ON sp.id = l.sport_id
               LEFT JOIN plans pl ON pl.id = l.plan_id
               LEFT JOIN users ub ON ub.id = l.referred_by
               LEFT JOIN users cb ON cb.id = l.created_by
               LEFT JOIN lead_lost_reasons lr ON lr.id = l.lost_reason_id
               LEFT JOIN users pt ON pt.id = l.patient_id
              WHERE l.id = ?',
            [$id]
        );
    }

    // ------------------------------------------------------------------ apresentação

    /** "hoje", "ontem" ou "há N dias" (por dia do calendário, não por 24 horas) para um dia/hora já passado. */
    public static function agoText(?string $dt): string
    {
        $d = $dt ? days_until(substr($dt, 0, 10)) : null;
        if ($d === null) {
            return '';
        }
        $n = -$d;
        if ($n <= 0) {
            return 'hoje';
        }
        return $n === 1 ? 'ontem' : 'há ' . $n . ' dias';
    }

    /** Texto e cor do "próximo retorno". cls: late (vermelho), today (vinho), soon (neutro) ou '' (sem retorno). */
    public static function nextInfo(?string $date): array
    {
        $d = days_until($date);
        if ($d === null) {
            return ['text' => 'sem retorno agendado', 'cls' => '', 'days' => null];
        }
        if ($d < 0) {
            return ['text' => 'atrasado ' . abs($d) . ($d === -1 ? ' dia' : ' dias'), 'cls' => 'late', 'days' => $d];
        }
        if ($d === 0) {
            return ['text' => 'hoje', 'cls' => 'today', 'days' => 0];
        }
        return ['text' => $d === 1 ? 'amanhã' : 'em ' . $d . ' dias', 'cls' => 'soon', 'days' => $d];
    }

    /**
     * Estado visual do follow-up de um lead: late (atrasado), today (hoje), scheduled (agendado), none (sem retorno programado)
     * ou dnc (não contatar). Devolve também o texto de nextInfo() (text, cls, days).
     */
    public static function followUp(array $lead): array
    {
        if ((int) ($lead['do_not_contact'] ?? 0) === 1) {
            return ['state' => 'dnc', 'label' => 'Não contatar', 'text' => '', 'cls' => '', 'days' => null];
        }
        $nx = self::nextInfo($lead['next_on'] ?? null);
        $state = $nx['days'] === null ? 'none' : ($nx['days'] < 0 ? 'late' : ($nx['days'] === 0 ? 'today' : 'scheduled'));
        $labels = ['none' => 'Sem retorno programado', 'late' => 'Retorno atrasado', 'today' => 'Retorno hoje', 'scheduled' => 'Próximo retorno agendado'];
        return ['state' => $state, 'label' => $labels[$state]] + $nx;
    }
}
