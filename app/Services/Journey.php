<?php
namespace App\Services;

use App\Core\DB;

/**
 * Jornada do paciente: Renovação e Saída (Atualização 11), Entrada do paciente novo (Atualização 12) e,
 * na Atualização 12.1, aprovação do Gabriel, consulta de retorno com prazo ajustável e "Adiar para…" e, na 12.2,
 * aprovações configuráveis do Gabriel (treino, dossiê e valor da renovação, além do plano e da dieta) e, na 13, o acompanhamento
 * depois da Entrada: Modo Babá, check-in, contato da rotina, aniversário e escalonamento (ver JourneyCare).
 *
 * A Jornada é uma lista de TAREFAS que o sistema gera sozinho a partir das datas do paciente
 * (vencimento, plano, consultas) e das respostas que o time registra. Cada tarefa tem gatilho, prazo e
 * responsável; tarefa que passa do prazo aparece como atrasada. O sistema NUNCA manda mensagem:
 * só lembra quem precisa agir.
 *
 * - "Ciclo" é o mesmo das consultas: quantas renovações o paciente já teve. Renovou = ciclo novo = tarefas novas.
 * - journey_tasks.status: pending (a fazer), done (feita), skipped (deixou de valer sozinha), prior (anterior ao sistema).
 * - A linha do tempo (journey_events) nunca é editada nem apagada: correção = nova linha.
 * - Só o admin vê. Nada daqui vai para o app do paciente.
 *
 * Quem recebe cada tarefa (Atualização 12), sem escala fixa:
 *  - tarefa "de função" (grupo, consulta, plano...): o nome definido em Ajustes; em branco, a tarefa fica sem nome e aparece para a
 *    equipe toda (a Atualização 13.2 tirou os nomes fixos: assistentes e estagiários se organizam pelo manual da equipe);
 *  - tarefa "de cuidado" (confirmar acesso e, depois, o Modo Babá): o Responsável da ficha do paciente; sem ele,
 *    o plantão da semana; sem plantão, fica "sem responsável" e aparece para todos (nunca some);
 *  - qualquer pessoa pode passar uma tarefa (ou várias) para outra; a tarefa passada fica "travada" nessa pessoa.
 */
final class Journey
{
    /**
     * Tipos de jornada do plano. Smart é igual ao Premium (o intervalo entre consultas sai de duração ÷ consultas).
     * ATENÇÃO: o código (a chave) é gravado em plans.journey_type, que é VARCHAR(10): no máximo 10 letras.
     * Acima disso o MariaDB corta o texto sem avisar e o tipo vira Premium (foi o que aconteceu com 'treino_avulso').
     */
    public const TYPES = [
        'premium'   => 'Premium (consultas e dossiê)',
        'smart'     => 'Smart (consultas a cada 60 dias)',
        'escalavel' => 'Escalável (sem consultas)',
        'mensal'    => 'Mensal (1 consulta, sem dossiê)',
        'avulso'    => 'Treino avulso (só treino: sem consultas, dieta, dossiê nem Modo Babá)',
    ];

    /** Tipos com consultas de retorno, última consulta e dossiê (o Mensal tem só 1 consulta; Escalável e Treino avulso, nenhuma). */
    public const CONSULT_TYPES = ['premium', 'smart'];

    /** Tipos sem Modo Babá (Escalável até a Etapa 3 do Gabriel; Treino avulso nunca). */
    public const NO_BABA_TYPES = ['escalavel', 'avulso'];

    /** Tipos sem "1ª consulta" na Entrada. */
    public const NO_FIRST_CONSULT_TYPES = ['escalavel', 'avulso'];

    /** O tipo passa pelo Modo Babá na Entrada? */
    public static function hasBaba(string $type): bool
    {
        return !in_array($type, self::NO_BABA_TYPES, true);
    }

    /** O tipo tem "1ª consulta" na Entrada? */
    public static function hasFirstConsult(string $type): bool
    {
        return !in_array($type, self::NO_FIRST_CONSULT_TYPES, true);
    }

    /**
     * A Entrada terminou? Dieta: acesso à dieta confirmado. Treino (Treino avulso ou plano com treino): acesso ao treino confirmado também.
     * $byCode = tarefas da Entrada do ciclo por código. Quem tem a tarefa de montar o treino aberta ou feita precisa fechar a sequência do treino.
     */
    public static function entryFinished(array $byCode, string $type): bool
    {
        $ok = fn(string $c): bool => isset($byCode[$c]) && $byCode[$c]['status'] === 'done';
        if ($type === 'avulso') {
            return $ok('treino_acesso');
        }
        if (!$ok('entrada_acesso')) {
            return false;
        }
        $tr = $byCode['entrada_treino'] ?? null;
        return !($tr && in_array($tr['status'], ['done', 'pending'], true)) || $ok('treino_acesso');
    }

    /** Etapas que o Gabriel confere em cada pedido de aprovação (desde a 25.6 o da Entrada é só da dieta: o treino não passa por aprovação). */
    public static function approvalSteps(string $code, string $type): array
    {
        return self::APPROVALS[$code]['steps'] ?? [];
    }

    /** Resposta dada na última consulta. */
    public const ANSWERS = [
        'renova'         => 'Vai renovar',
        'data_combinada' => 'Data combinada',
        'vai_pensar'     => 'Vai pensar',
        'nao_renova'     => 'Não renova',
    ];

    /** Motivos de saída (quem sai da carteira). */
    public const EXIT_REASONS = [
        'preco'      => 'Preço',
        'tempo'      => 'Falta de tempo',
        'outro_prof' => 'Outro profissional',
        'esfriou'    => 'Esfriou',
        'pausa'      => 'Pausa (volta depois)',
        'outro'      => 'Outro',
    ];

    /** Tarefas: código => [título, dica, quem faz (chave dos ajustes)]. */
    public const TASKS = [
        'dossie'            => ['Dossiê pronto (Gamma)', 'Antes e depois, gordura perdida e evolução no período. Fica pronto antes da última consulta.', 'dossie'],
        'ultima_consulta'   => ['Última consulta: apresentar o dossiê', 'O Gabriel apresenta o dossiê e conversa sobre a renovação. Fecha sozinha quando a consulta é registrada na ficha (aba Acompanhamento, parte Consultas).', 'ultima'],
        'contato_renovacao' => ['Contato de renovação', 'Falar com o paciente sobre a renovação (gerar o link e confirmar o pagamento). Mudou o valor? Envie a proposta para o Gabriel aprovar antes de oferecer (ficha, aba Jornada, "Valor na renovação"). O paciente pediu mais tempo? Use "Adiar para…".', 'contato'],
        'atualizar_plano'   => ['Registrar a renovação (plano, valor e datas)', 'Quando o pagamento cair, use "Renovar" na ficha (aba Plano e financeiro). Esta tarefa fecha sozinha.', 'contato'],
        'sair_grupo'        => ['Remover o paciente do grupo, sair e apagar o grupo', 'O plano venceu sem renovar. O paciente fica em "Vencidos" até o time decidir.', 'suporte'],
        'recontato_pausa'   => ['Recontato da pausa', 'O paciente pediu uma pausa. Ver se quer voltar.', 'contato'],
        'mensal_msg'        => ['Mensagem do Mensal: perguntar se quer entrar em um plano', 'O plano mensal está acabando e o paciente ainda não fechou um plano.', 'contato'],
        // Entrada (paciente novo ou que voltou)
        'entrada_grupo'    => ['Criar o grupo VIP no WhatsApp e mandar as boas-vindas', 'Nome padrão: ACOMPANHAMENTO PREMIUM – Nome do paciente. Membros: paciente, número comercial e número de suporte. Nas boas-vindas: o que acontece até a consulta, como funciona o suporte e o horário de atendimento. Treino avulso: grupo só de treino (nome sugerido: ACOMPANHAMENTO TREINO – Nome do paciente), sem falar de consulta nem de dieta.', 'grupo'],
        'entrada_welts'    => ['Cadastrar no Welts (check-in)', 'Enquanto o check-in não migra para a plataforma. Treino avulso: cadastrar com o modelo próprio de treino.', 'grupo'],
        'entrada_consulta' => ['1ª consulta', 'Avaliação, estratégia e suplementação; o paciente sai com a próxima consulta marcada. O dia já vem da conversão do lead (ou de "Dia da 1ª consulta" na ficha). Fecha sozinha quando a consulta é registrada na ficha (aba Acompanhamento, parte Consultas).', 'consulta'],
        'entrada_plano'    => ['Montar a dieta', 'Quem monta é definido em Ajustes; sem nome fixo, quem da equipe estiver disponível pega (use "Passar…"). Prazo: montar, aprovar e liberar em até 1 dia útil depois da 1ª consulta (fim de semana não conta). Depois de concluir, o Gabriel recebe o pedido de aprovação (aba Aprovação da Jornada).', 'plano'],
        'entrada_treino'   => ['Montar o treino', 'Só o Gabriel monta, e o treino não passa por aprovação. Prazo: montar e liberar em até 2 dias úteis depois da 1ª consulta (no Treino avulso, depois do formulário de treino; fim de semana não conta).', 'treino'],
        'entrada_form'     => ['Formulário do paciente (Escalável e Treino avulso)', 'Enviar o formulário e receber de volta (no Treino avulso, o formulário de treino). Informe o dia em que chegou: a tarefa fecha sozinha.', 'plano'],
        'entrada_dieta'    => ['Montar a dieta', 'Escalável: montar, aprovar e liberar em até 2 dias úteis depois do formulário (fim de semana não conta). Depois de concluir, o Gabriel aprova (aba Aprovação da Jornada).', 'plano'],
        'entrada_aprovar'  => ['Aprovar a dieta', 'O Gabriel confere a dieta montada e aprova, ou pede ajuste. Só depois a dieta é liberada. O prazo é o mesmo da dieta (1 dia útil depois da consulta). Use a aba Aprovação da Jornada.', 'aprovar'],
        'entrada_liberar'  => ['Liberar a dieta e avisar no grupo', 'Liberar no WebDiet e mandar também as orientações de suplementação e os materiais. O dia da liberação calcula a confirmação D+1 (e, depois, o Modo Babá e o 1º check-in).', 'consulta'],
        'aprovar_treino'   => ['Aprovação do Gabriel: treino', 'Pedido antigo: desde a Atualização 25.6 o treino não passa mais por aprovação (só o Gabriel monta).', 'aprovar'],
        'aprovar_dossie'   => ['Aprovação do Gabriel: dossiê', 'O Gabriel confere o dossiê (Gamma) antes da última consulta e aprova, ou pede ajuste. Use a aba Aprovação da Jornada.', 'aprovar'],
        'aprovar_reajuste' => ['Aprovação do Gabriel: valor da renovação', 'O Gabriel confere o valor proposto para a renovação e aprova, ou pede ajuste. Só depois o valor é oferecido ao paciente. Use a aba Aprovação da Jornada.', 'aprovar'],
        'valor_ajustar'    => ['Ajustar o valor da renovação (pedido do Gabriel)', 'O Gabriel pediu ajuste no valor proposto. Abra "Valor na renovação" na ficha (aba Jornada) e envie um valor novo para aprovação.', 'contato'],
        'entrada_acesso'   => ['Confirmar o acesso à dieta (D+1)', 'Perguntar se conseguiu acessar, abrir e ver a dieta e se ficou alguma dúvida. Sem resposta em 24h, novo contato. Não conseguiu acessar: resolver no mesmo dia.', 'cuidador'],
        'treino_liberar'   => ['Liberar o treino e avisar no grupo', 'Liberar o treino para o paciente e avisar no grupo. O dia da liberação calcula a confirmação D+1 do treino. O prazo é o mesmo do treino montado (2 dias úteis).', 'treino'],
        'treino_acesso'    => ['Confirmar o acesso ao treino (D+1)', 'Perguntar se conseguiu acessar e abrir o treino e se ficou alguma dúvida. Sem resposta em 24h, novo contato. Não conseguiu acessar: resolver no mesmo dia.', 'cuidador'],
    ];

    /** As tarefas da Entrada, na ordem em que aparecem no checklist. */
    public const ENTRY_CODES = ['entrada_grupo', 'entrada_welts', 'entrada_consulta', 'entrada_form', 'entrada_plano', 'entrada_dieta', 'entrada_aprovar', 'entrada_liberar', 'entrada_acesso', 'entrada_treino', 'treino_liberar', 'treino_acesso', 'aprovar_treino'];

    /**
     * Aprovações do Gabriel (Atualização 12.2): código da tarefa de aprovação => etapas que ele confere, interruptor dos Ajustes
     * (null = sempre vale) e nome curto do que é aprovado. O pedido nasce quando a etapa é concluída por alguém que não é o próprio aprovador.
     */
    public const APPROVALS = [
        'entrada_aprovar'  => ['steps' => ['entrada_plano', 'entrada_dieta'], 'switch' => null,        'what' => 'dieta'],
        'aprovar_treino'   => ['steps' => ['entrada_treino'],               'switch' => 'treino',    'what' => 'treino'],
        'aprovar_dossie'   => ['steps' => ['dossie'],                       'switch' => 'dossie',    'what' => 'dossiê'],
        'aprovar_reajuste' => ['steps' => [],                               'switch' => 'reajuste',  'what' => 'valor da renovação'],
    ];

    /** A tarefa é um pedido de aprovação do Gabriel? */
    public static function isApproval(string $code): bool
    {
        return isset(self::APPROVALS[$code]);
    }

    /** Tarefas da Entrada que o sistema fecha e reabre sozinho, conforme o dado (dia marcado, consulta registrada). */
    public const ENTRY_AUTO = ['entrada_consulta', 'entrada_form'];

    /** Tarefas que o sistema fecha sozinho (não têm botão "Concluir"). */
    public const AUTO_DONE = ['ultima_consulta', 'atualizar_plano', 'entrada_consulta', 'entrada_form'];

    /** Como a Entrada foi aberta. */
    public const ENTRY_KINDS = ['novo' => 'paciente novo', 'reativado' => 'paciente que voltou', 'manual' => 'aberta pela equipe'];

    /** Só nascem tarefas de prazo próximo (dias à frente), para a lista não encher de coisa distante. */
    public const HORIZON_DAYS = 30;

    /** Versão das regras de geração das tarefas: quando muda, a primeira visita força uma conciliação (tarefas antigas deixam de valer). */
    public const RULES = '13';

    /** Dados de uma tarefa: [título, dica, quem faz]. Aceita as de retorno (retorno_2, retorno_3...) e não quebra com tarefa antiga que não existe mais. */
    public static function meta(string $code): array
    {
        if (isset(self::TASKS[$code])) {
            return self::TASKS[$code];
        }
        if (preg_match('/^retorno_(\d+)$/', $code, $m)) {
            return [
                'Consulta de retorno (consulta ' . (int) $m[1] . ' do plano)',
                'O paciente deve voltar por volta desta data. Fecha sozinha quando a consulta é registrada. O Gabriel esticou o retorno (recesso, viagem)? Use "Adiar para…": o prazo é sugestão, não regra.',
                'contato',
            ];
        }
        if (($care = JourneyCare::meta($code)) !== null) {
            return $care;
        }
        return [$code !== '' ? 'Tarefa antiga (' . $code . ')' : 'Tarefa', '', 'contato'];
    }

    /** A tarefa existe nas regras de hoje (as antigas, como "Agendar a 1ª consulta", não)? */
    public static function known(string $code): bool
    {
        return isset(self::TASKS[$code]) || self::isRetorno($code) || JourneyCare::isCare($code);
    }

    /** Tarefa de consulta de retorno (retorno_2, retorno_3...). */
    public static function isRetorno(string $code): bool
    {
        return (bool) preg_match('/^retorno_\d+$/', $code);
    }

    /** O número da consulta de uma tarefa de retorno (retorno_3 = 3). */
    public static function retornoN(string $code): int
    {
        return preg_match('/^retorno_(\d+)$/', $code, $m) ? (int) $m[1] : 0;
    }

    // ------------------------------------------------------------------ ajustes

    /** Ajustes da Jornada (com os valores do Gabriel como padrão). */
    public static function cfg(): array
    {
        $n = fn(string $k, int $d, int $min, int $max): int => max($min, min($max, (int) Settings::get($k, $d)));
        // nome em branco vale: a tarefa fica sem nome e aparece para a equipe toda. Só a aprovação precisa de nome (padrão Gabriel).
        $who = fn(string $k, string $d): string => trim((string) Settings::get($k, $d));
        return [
            'start'    => (string) Settings::get('journey_start_on', today()),
            'd_dossie' => $n('journey_days_dossie', 7, 0, 60),
            'd_contato' => $n('journey_days_contact', 15, 0, 90),
            'd_pausa'  => $n('journey_days_pause', 60, 1, 365),
            'raise_min' => $n('journey_raise_min', 10, 0, 100),
            'raise_max' => $n('journey_raise_max', 25, 0, 100),
            'd_entry'  => $n('journey_days_entry', 1, 0, 7),
            'd_agenda' => $n('journey_days_schedule', 2, 0, 14),
            'duty'     => trim((string) Settings::get('journey_duty', '')),
            'duty_on'  => trim((string) Settings::get('journey_duty_on', '')),
            'who' => [
                // sem nome fixo para assistentes e estagiários (13.2); só o que é do nutricionista (consultas, aprovação e a conversa
                // direta do 14º dia) e o "Suporte" (uma função, não uma pessoa) começam preenchidos
                'dossie'  => $who('journey_who_dossie', ''),
                'ultima'  => $who('journey_who_ultima', 'Gabriel'),
                'contato' => $who('journey_who_contact', ''),
                'suporte' => $who('journey_who_support', 'Suporte'),
                'grupo'   => $who('journey_who_group', ''),
                'aprovar' => $who('journey_who_approve', 'Gabriel') ?: 'Gabriel',
                'consulta' => $who('journey_who_consult', 'Gabriel'),
                'plano'   => $who('journey_who_plan', ''),
                'treino'  => $who('journey_who_training', '') ?: $who('journey_who_consult', 'Gabriel'),
                'laranja' => $who('journey_who_orange', ''),
                'vermelho' => $who('journey_who_red', 'Gabriel'),
            ],
            // aprovações do Gabriel (12.2): ligadas por padrão; "since" = dia em que foram ligadas (não pede aprovação do que já estava pronto)
            'apr' => [
                'treino'   => (string) Settings::get('journey_apr_treino', '1') !== '0',
                'dossie'   => (string) Settings::get('journey_apr_dossie', '1') !== '0',
                'reajuste' => (string) Settings::get('journey_apr_reajuste', '1') !== '0',
            ],
            'apr_since' => trim((string) Settings::get('journey_apr_since', '')),
            // acompanhamento depois da Entrada (13): interruptores (ligados por padrão), sábado de referência do check-in e o dia em que foram ligados
            'care' => [
                'baba'    => (string) Settings::get('journey_baba_on', '1') !== '0',
                'routine' => (string) Settings::get('journey_routine_on', '1') !== '0',
                'niver'   => (string) Settings::get('journey_niver_on', '1') !== '0',
                'esc'     => (string) Settings::get('journey_esc_on', '1') !== '0',
            ],
            'ck_ref'     => trim((string) Settings::get('journey_checkin_ref', '')),
            'care_since' => trim((string) Settings::get('journey_care_since', '')),
        ];
    }

    public static function typeOf($t): string
    {
        return is_string($t) && isset(self::TYPES[$t]) ? $t : 'premium';
    }

    public static function addDays(string $date, int $n): string
    {
        return (new \DateTimeImmutable(substr($date, 0, 10)))->modify(($n >= 0 ? '+' : '') . $n . ' day')->format('Y-m-d');
    }

    /** Soma dias úteis (segunda a sexta; feriado não conta como folga). Com 0 dia, fim de semana vira a próxima segunda. */
    public static function addBusinessDays(string $date, int $n): string
    {
        $d = new \DateTimeImmutable(substr($date, 0, 10));
        for ($left = max(0, $n); $left > 0;) {
            $d = $d->modify('+1 day');
            if ((int) $d->format('N') < 6) {
                $left--;
            }
        }
        while ((int) $d->format('N') >= 6) {
            $d = $d->modify('+1 day');
        }
        return $d->format('Y-m-d');
    }

    /**
     * Quem recebe a tarefa (nome) ou null = sem responsável.
     * Tarefa "de função": nome dos Ajustes. Tarefa "de cuidado": Responsável da ficha, senão o plantão, senão ninguém.
     */
    public static function whoFor(string $code, array $u, array $cfg): ?string
    {
        $key = self::meta($code)[2] ?? 'contato';
        if ($key === 'cuidador') {
            // atleta é paciente como os outros aqui (13.2); o envio semanal do treino fica na área Atletas (Atualização 15)
            $r = trim((string) ($u['resp_name'] ?? ''));
            if ($r !== '') {
                return $r;
            }
            return $cfg['duty'] !== '' ? $cfg['duty'] : null;
        }
        $name = trim((string) ($cfg['who'][$key] ?? ''));
        return $name !== '' ? $name : null; // em branco = sem nome fixo: aparece para a equipe toda
    }

    /** Nome para mostrar em texto corrido ("a equipe" quando não há nome fixo). */
    public static function whoLabel(?string $name): string
    {
        $n = trim((string) $name);
        return $n !== '' ? $n : 'a equipe';
    }

    /** Equipe: quem pode receber tarefa. Responsáveis ativos + nomes dos Ajustes + quem já tem tarefa aberta. */
    public static function team(): array
    {
        $out = [];
        $add = function (string $n) use (&$out): void {
            $n = trim($n);
            if ($n !== '' && !in_array(mb_strtolower($n), array_map('mb_strtolower', $out), true)) {
                $out[] = $n;
            }
        };
        foreach (Responsibles::choices() as $r) {
            if ((int) $r['active'] === 1) {
                $add((string) $r['name']);
            }
        }
        $cfg = self::cfg();
        foreach ($cfg['who'] as $w) {
            $add((string) $w);
        }
        $add($cfg['duty']);
        try {
            foreach (DB::all("SELECT DISTINCT assignee FROM journey_tasks WHERE status = 'pending' AND assignee IS NOT NULL AND assignee <> '' ORDER BY assignee") as $r) {
                $add((string) $r['assignee']);
            }
        } catch (\Throwable $e) {
            // sem a tabela ainda: só os nomes dos Ajustes
        }
        return $out;
    }

    /** Intervalo entre consultas = duração ÷ consultas (Trimestral 90÷2 = 45; Smart 180÷3 = 60). null = plano sem consultas. */
    public static function interval(int $duration, ?int $cota): ?int
    {
        return ($cota !== null && $cota >= 1 && $duration > 0) ? max(1, intdiv($duration, $cota)) : null;
    }

    /** Dia estimado da última consulta: começo do ciclo + (consultas − 1) × intervalo. Trimestral = dia 45; Anual = dia 315. */
    public static function estimateLast(string $renewal, int $duration, int $cota): string
    {
        $start = self::addDays($renewal, -$duration);
        return self::addDays($start, ($cota - 1) * (int) self::interval($duration, $cota));
    }

    /**
     * Data da última consulta do plano atual e de onde ela vem:
     * marcada (alguém registrou o dia), feita (a consulta de número "cota" já foi registrada) ou estimada.
     */
    public static function lastConsult(?array $cyc, ?string $renewal, int $duration, ?int $cota, array $heldDates): array
    {
        if ($cyc && !empty($cyc['last_consult_on'])) {
            return ['date' => substr((string) $cyc['last_consult_on'], 0, 10), 'source' => 'marcada'];
        }
        if ($cota !== null && $cota >= 1) {
            if (count($heldDates) >= $cota) {
                return ['date' => substr((string) $heldDates[$cota - 1], 0, 10), 'source' => 'feita'];
            }
            if ($renewal) {
                return ['date' => self::estimateLast(substr($renewal, 0, 10), $duration, $cota), 'source' => 'estimada'];
            }
        }
        return ['date' => null, 'source' => null];
    }

    // ------------------------------------------------------------------ geração das tarefas

    /**
     * Atualiza as tarefas de todos os pacientes (no máximo a cada 10 minutos, a menos que $force).
     * Nunca derruba a tela: se o SQL da Jornada ainda não foi importado, só não gera tarefa (a página da Jornada avisa).
     */
    public static function sync(bool $force = false): void
    {
        $rulesOld = (string) Settings::get('journey_rules', '') !== self::RULES; // regras novas: concilia já na primeira visita
        if (!$force && !$rulesOld) {
            $last = (int) Settings::get('journey_synced_at', 0);
            if (time() - $last < 600) {
                return;
            }
        }
        try {
            Settings::set('journey_synced_at', (string) time());
            self::reconcile(null);
            if ($rulesOld) {
                Settings::set('journey_rules', self::RULES);
            }
        } catch (\PDOException $e) {
            error_log('[Jornada] sync: ' . $e->getMessage());
        }
    }

    /** Atualiza as tarefas de um paciente (depois de renovar, mudar plano, registrar consulta etc.). */
    public static function syncUser(int $userId): void
    {
        try {
            self::reconcile($userId);
        } catch (\PDOException $e) {
            error_log('[Jornada] syncUser: ' . $e->getMessage());
        }
    }

    /** Lê o que a conciliação precisa: pacientes, ciclos, tarefas e consultas feitas. */
    private static function load(?int $only): array
    {
        $where = "u.role = 'patient'" . ($only ? ' AND u.id = ?' : '');
        $p = $only ? [$only] : [];
        $users = DB::all(
            "SELECT u.id, u.name, u.status, u.renewal_date, u.plan_id, u.exit_reason, u.exited_on, u.recontact_on,
                    u.responsible_id, CASE WHEN rs.active = 1 THEN rs.name ELSE NULL END AS resp_name,
                    pl.name AS plan_name, pl.duration_days AS dur, " . Consultations::quotaSql() . " AS cota, pl.journey_type AS jtype,
                    pl.with_training AS with_training, u.birth_date, u.phone, COALESCE(ap.is_athlete, 0) AS is_athlete,
                    (SELECT COUNT(*) FROM renewals rn WHERE rn.user_id = u.id) AS cyc
               FROM users u LEFT JOIN plans pl ON pl.id = u.plan_id LEFT JOIN responsibles rs ON rs.id = u.responsible_id
               LEFT JOIN athlete_profiles ap ON ap.user_id = u.id
              WHERE $where ORDER BY u.id",
            $p
        );
        $cycles = $tasks = $held = [];
        foreach (DB::all('SELECT * FROM journey_cycles' . ($only ? ' WHERE user_id = ?' : ''), $p) as $r) {
            $cycles[(int) $r['user_id']][(int) $r['cycle']] = $r;
        }
        foreach (DB::all('SELECT * FROM journey_tasks' . ($only ? ' WHERE user_id = ?' : '') . ' ORDER BY id', $p) as $r) {
            $tasks[(int) $r['user_id']][] = $r;
        }
        foreach (DB::all('SELECT user_id, cycle, held_on FROM consultations' . ($only ? ' WHERE user_id = ?' : '') . ' ORDER BY user_id, cycle, held_on, id', $p) as $r) {
            $held[(int) $r['user_id']][(int) $r['cycle']][] = (string) $r['held_on'];
        }
        // quando a equipe registrou "o paciente respondeu" fora de um contato (encerra o silêncio)
        $replies = [];
        foreach (DB::all("SELECT user_id, happened_at FROM journey_events WHERE kind = 'respondeu'" . ($only ? ' AND user_id = ?' : ''), $p) as $r) {
            $replies[(int) $r['user_id']][] = (string) $r['happened_at'];
        }
        return [$users, $cycles, $tasks, $held, $replies];
    }

    /**
     * Sábado de referência do check-in (a grade de quem já era paciente) e o dia em que o acompanhamento começou a valer.
     * Os dois são gravados na primeira conciliação e não mudam sozinhos.
     */
    private static function initCare(array $cfg): array
    {
        if ($cfg['care_since'] === '') {
            $cfg['care_since'] = today();
            Settings::set('journey_care_since', $cfg['care_since']);
        }
        if ($cfg['ck_ref'] === '' || JourneyCare::dow($cfg['ck_ref']) !== 6) {
            $cfg['ck_ref'] = JourneyCare::nextDow(JourneyCare::add(today(), 1), 6);
            Settings::set('journey_checkin_ref', $cfg['ck_ref']);
        }
        return $cfg;
    }

    private static function reconcile(?int $only): void
    {
        $cfg = self::initCare(self::cfg());
        [$users, $cycles, $tasks, $held, $replies] = self::load($only);
        foreach ($users as $u) {
            $id = (int) $u['id'];
            self::reconcileUser($u, $cfg, $tasks[$id] ?? [], $cycles[$id] ?? [], $held[$id] ?? [], $replies[$id] ?? []);
        }
    }

    /** O que cada paciente DEVERIA ter de tarefa agora: código => [prazo, só nasce perto do prazo?]. */
    public static function desired(array $u, array $cfg, ?array $cyc, array $heldInCycle): array
    {
        $out = [];
        $R = !empty($u['renewal_date']) ? substr((string) $u['renewal_date'], 0, 10) : null;
        if (!$R || empty($u['plan_id'])) {
            return $out;
        }
        $type = self::typeOf($u['jtype'] ?? null);
        $dur = (int) $u['dur'];
        $cota = ($u['cota'] === null || $u['cota'] === '') ? null : (int) $u['cota'];
        $answer = $cyc['answer'] ?? null;
        $withConsults = in_array($type, self::CONSULT_TYPES, true) && $cota !== null && $cota >= 1;
        $heldN = count($heldInCycle);

        if ($withConsults && $answer === null && $heldN < $cota) {
            // dossiê e última consulta: só enquanto a última consulta não foi feita (feita = registrada na ficha; aí a tarefa fecha sozinha)
            $lc = self::lastConsult($cyc, $R, $dur, $cota, $heldInCycle)['date'];
            if ($lc) {
                $out['dossie'] = [self::addDays($lc, -$cfg['d_dossie']), true];
                $out['ultima_consulta'] = [$lc, true];
            }
        }
        // Paciente na Entrada que ainda não fez a 1ª consulta: o próximo passo é a "1ª consulta", não o retorno
        $waitingFirst = $cyc && !empty($cyc['entry_on']) && $heldN === 0;
        if ($withConsults && $answer === null && $R >= today() && !$waitingFirst) {
            // Retorno (consulta do meio do plano): o prazo é uma SUGESTÃO (última consulta feita + intervalo) e a equipe pode adiar
            $next = self::nextReturn($u, $heldInCycle);
            if ($next) {
                $out['retorno_' . $next['n']] = [$next['due'], true];
            }
        }
        if ($answer === 'data_combinada' && !empty($cyc['agreed_on'])) {
            $out['contato_renovacao'] = [substr((string) $cyc['agreed_on'], 0, 10), false];
        } elseif ($answer === 'vai_pensar' && !empty($cyc['next_consult_on'])) {
            $out['contato_renovacao'] = [self::addDays(substr((string) $cyc['next_consult_on'], 0, 10), -$cfg['d_contato']), false];
        } elseif ($answer === null) {
            if ($type === 'mensal') {
                $out['mensal_msg'] = [self::addDays($R, -$cfg['d_contato']), true];
            } else {
                // todos os outros planos: contato de renovação 15 dias antes do fim (dá para adiar); quem renova segue o fluxo de sempre
                $out['contato_renovacao'] = [self::addDays($R, -$cfg['d_contato']), true];
            }
        }
        if ($answer === 'renova') {
            $out['atualizar_plano'] = [!empty($cyc['answer_on']) ? substr((string) $cyc['answer_on'], 0, 10) : today(), false];
        }
        if ($R < today()) {
            $out['sair_grupo'] = [self::addDays($R, 1), false];
        }
        return $out;
    }

    /**
     * Próxima consulta de retorno do plano (as do meio; a última é a "Última consulta"), ou null se não há.
     * n = número da consulta (2 em diante); due = consulta anterior feita (ou começo do plano) + intervalo.
     */
    public static function nextReturn(array $u, array $heldDates): ?array
    {
        $type = self::typeOf($u['jtype'] ?? null);
        $cota = ($u['cota'] === null || $u['cota'] === '') ? null : (int) $u['cota'];
        if (!in_array($type, self::CONSULT_TYPES, true) || $cota === null || $cota < 3 || empty($u['renewal_date'])) {
            return null;
        }
        $held = count($heldDates);
        $n = max($held, 1) + 1;
        if ($n > $cota - 1) {
            return null; // o que falta é a última consulta
        }
        $int = (int) self::interval((int) $u['dur'], $cota);
        $base = $held >= 1 ? substr((string) $heldDates[$held - 1], 0, 10) : self::addDays(substr((string) $u['renewal_date'], 0, 10), -(int) $u['dur']);
        return ['n' => $n, 'due' => self::addDays($base, $int), 'cota' => $cota];
    }

    /**
     * Tarefas da Entrada que o paciente deveria ter agora (só se a Entrada foi aberta neste ciclo).
     * Retorna ['want' => código => [prazo, false, true], 'done' => código => nota].
     *  - want: tarefas abertas, com o prazo (24h = 1 dia; consulta, plano e treino em dias úteis);
     *  - done: tarefas que os dados já resolveram (consulta registrada, formulário recebido).
     * $heldDates = dias das consultas feitas neste ciclo (em ordem). $doneOn = código => dia em que a tarefa foi concluída
     * (encadeia: plano ou dieta montado -> aprovação do Gabriel -> liberar no mesmo dia útil -> confirmação D+1).
     */
    public static function entryWant(array $u, array $cfg, array $cyc, array $heldDates, array $doneOn): array
    {
        $want = [];
        $done = [];
        if (empty($cyc['entry_on'])) {
            return ['want' => $want, 'done' => $done];
        }
        $E = substr((string) $cyc['entry_on'], 0, 10);
        $type = self::typeOf($u['jtype'] ?? null);
        $d1 = self::addDays($E, $cfg['d_entry']);
        $add = function (string $code, string $due) use (&$want): void {
            $want[$code] = [$due, false, true];
        };
        $add('entrada_grupo', $d1);
        $add('entrada_welts', $d1);

        // Atualização 25.6: DIETA e TREINO são sequências separadas, cada uma com um prazo só para todas as suas etapas.
        //  Dieta: montar -> o Gabriel aprova -> liberar e avisar no grupo -> confirmar o acesso (D+1). Prazo: 1 dia útil depois da 1ª consulta.
        //  Treino (só o Gabriel monta, sem aprovação): montar -> liberar e avisar no grupo -> confirmar o acesso (D+1). Prazo: 2 dias úteis
        //  depois da 1ª consulta (no Treino avulso, depois do formulário de treino). Escalável: dieta em 2 dias úteis depois do formulário.
        //  Passou do prazo sem liberar: a etapa que está aberta fica atrasada e mostra onde parou.
        $dietDl = null;
        $trainDl = null;
        $dietCode = $type === 'escalavel' ? 'entrada_dieta' : 'entrada_plano';
        $hasTrain = $type === 'avulso';
        if ($type === 'escalavel' || $type === 'avulso') {
            // Escalável: formulário -> dieta. Treino avulso: formulário de treino -> treino (sem consulta, dieta, aprovação nem dossiê).
            // Nos dois, o prazo é de 2 dias úteis depois que o formulário chegou.
            if (!empty($cyc['form_on'])) {
                $f = substr((string) $cyc['form_on'], 0, 10);
                $done['entrada_form'] = 'Formulário recebido em ' . fmt_date($f) . '.';
                if ($type === 'avulso') {
                    $trainDl = self::addBusinessDays($f, 2);
                } else {
                    $dietDl = self::addBusinessDays($f, 2);
                }
            } else {
                $add('entrada_form', self::addDays($E, $cfg['d_agenda']));
            }
        } else {
            $hasTrain = !empty($u['with_training']);
            $first = null;
            foreach ($heldDates as $h) {
                if (substr((string) $h, 0, 10) >= $E) {
                    $first = substr((string) $h, 0, 10);
                    break;
                }
            }
            if ($first !== null) {
                $done['entrada_consulta'] = 'Consulta registrada em ' . fmt_date($first) . '.';
                $dietDl = self::addBusinessDays($first, 1);
                if ($hasTrain) {
                    $trainDl = self::addBusinessDays($first, 2);
                }
            } else {
                // o dia da 1ª consulta já vem da conversão do lead (ou da ficha); sem ele, o prazo é uma sugestão
                $sched = !empty($cyc['first_consult_on']) ? substr((string) $cyc['first_consult_on'], 0, 10) : null;
                $add('entrada_consulta', $sched ?? self::addDays($E, $cfg['d_agenda']));
            }
        }
        if ($type !== 'avulso') {
            if ($dietDl !== null) {
                $add($dietCode, $dietDl);
            }
            if (isset($doneOn[$dietCode])) {
                $dl = $dietDl ?? self::addBusinessDays($doneOn[$dietCode], 0);
                $add('entrada_aprovar', $dl);
                if (isset($doneOn['entrada_aprovar'])) {
                    $add('entrada_liberar', $dl);
                    if (isset($doneOn['entrada_liberar'])) {
                        $add('entrada_acesso', self::addDays($doneOn['entrada_liberar'], 1));
                    }
                }
            }
        }
        if ($hasTrain) {
            if ($trainDl !== null) {
                $add('entrada_treino', $trainDl);
            }
            if (isset($doneOn['entrada_treino'])) {
                $dl = $trainDl ?? self::addBusinessDays($doneOn['entrada_treino'], 0);
                $add('treino_liberar', $dl);
                if (isset($doneOn['treino_liberar'])) {
                    $add('treino_acesso', self::addDays($doneOn['treino_liberar'], 1));
                }
            }
        }
        return ['want' => $want, 'done' => $done];
    }

    /** Dois nomes de equipe são da mesma pessoa? (sem diferenciar maiúsculas) */
    private static function sameName(?string $a, ?string $b): bool
    {
        return mb_strtolower(trim((string) $a)) === mb_strtolower(trim((string) $b));
    }

    /**
     * Pedidos de aprovação que deveriam estar abertos agora (Atualização 12.2): código => [prazo, só nasce perto do prazo?, sem "anterior"].
     *  - dossiê: a etapa foi concluída por alguém que não é o próprio aprovador (o Gabriel não aprova o que ele mesmo fez). O treino não passa mais por aprovação (25.6);
     *  - valor da renovação: há uma proposta esperando ("waiting"); se o Gabriel pediu ajuste, a equipe recebe a tarefa de ajustar.
     * $cur = tarefas do ciclo atual, por código. Interruptores em Jornada > Ajustes.
     */
    public static function approvalWant(array $cfg, ?array $cyc, array $cur, string $type = 'premium'): array
    {
        $out = [];
        $approver = (string) ($cfg['who']['aprovar'] ?? '');
        foreach (['aprovar_treino' => ['entrada_treino', 'treino'], 'aprovar_dossie' => ['dossie', 'dossie']] as $code => [$step, $sw]) {
            if (empty($cfg['apr'][$sw])) {
                continue;
            }
            if ($code === 'aprovar_treino') {
                continue; // Atualização 25.6: o treino não passa por aprovação (só o Gabriel monta); pedidos antigos deixam de valer
            }
            $s = $cur[$step] ?? null;
            if (!$s || $s['status'] !== 'done' || empty($s['done_at'])) {
                continue;
            }
            $on = substr((string) $s['done_at'], 0, 10);
            if (($cfg['apr_since'] ?? '') !== '' && $on < $cfg['apr_since']) {
                continue; // já estava pronto antes de ligar a aprovação
            }
            if (self::sameName((string) ($s['assignee'] ?? ''), $approver)) {
                continue; // quem montou é o próprio aprovador
            }
            $out[$code] = [self::addBusinessDays($on, 0), false, true];
        }
        if (!empty($cfg['apr']['reajuste']) && $cyc) {
            $state = $cyc['value_state'] ?? null;
            if ($state === 'waiting') {
                $out['aprovar_reajuste'] = [self::addBusinessDays(substr((string) ($cyc['value_asked_on'] ?? today()), 0, 10), 0), false, true];
            } elseif ($state === 'adjust') {
                $out['valor_ajustar'] = [self::addBusinessDays(substr((string) ($cyc['value_decided_on'] ?? today()), 0, 10), 0), false, true];
            }
        }
        return $out;
    }

    private static function reconcileUser(array $u, array $cfg, array $mine, array $cycRows, array $heldByCycle, array $replyEvents = []): void
    {
        $uid = (int) $u['id'];
        $cycle = (int) $u['cyc'];
        $today = today();
        $cur = [];
        foreach ($mine as $t) {
            $tc = (int) $t['cycle'];
            if ($tc === $cycle) {
                $cur[$t['code']] = $t;
            } elseif ($t['status'] === 'pending') {
                // ciclo antigo: renovou (a "atualizar o plano" fica feita) ou o ciclo deixou de existir
                if ($tc < $cycle && $t['code'] === 'atualizar_plano') {
                    self::setStatus((int) $t['id'], 'done', 'Renovação registrada.');
                } else {
                    self::setStatus((int) $t['id'], 'skipped', $tc < $cycle ? 'O plano foi renovado: não vale mais.' : 'Deixou de valer.');
                }
            }
        }

        // Paciente inativo: nada pendente, só o recontato da pausa
        if ($u['status'] === 'inactive') {
            foreach ($cur as $code => $t) {
                if ($t['status'] === 'pending' && $code !== 'recontato_pausa') {
                    self::setStatus((int) $t['id'], 'skipped', 'Paciente inativo.');
                }
            }
            $pause = $u['exit_reason'] === 'pausa' && !empty($u['recontact_on']);
            $t = $cur['recontato_pausa'] ?? null;
            if ($pause && !$t) {
                self::insertTask($uid, $cycle, 'recontato_pausa', substr((string) $u['recontact_on'], 0, 10), 'pending', self::whoFor('recontato_pausa', $u, $cfg));
            } elseif ($pause && $t && $t['status'] === 'pending' && substr((string) $t['due_on'], 0, 10) !== substr((string) $u['recontact_on'], 0, 10)) {
                DB::run('UPDATE journey_tasks SET due_on = ?, updated_at = ? WHERE id = ?', [substr((string) $u['recontact_on'], 0, 10), now(), (int) $t['id']]);
            } elseif (!$pause && $t && $t['status'] === 'pending') {
                self::setStatus((int) $t['id'], 'skipped', 'Deixou de valer.');
            }
            return;
        }

        $cyc = $cycRows[$cycle] ?? null;
        $held = $heldByCycle[$cycle] ?? [];
        $want = self::desired($u, $cfg, $cyc, $held);

        // Entrada (só quem teve a Entrada aberta neste ciclo)
        $entryDone = [];
        if ($cyc && !empty($cyc['entry_on'])) {
            $doneOn = [];
            foreach ($cur as $code => $t) {
                if ($t['status'] === 'done' && !empty($t['done_at'])) {
                    $doneOn[$code] = substr((string) $t['done_at'], 0, 10);
                }
            }
            $e = self::entryWant($u, $cfg, $cyc, $held, $doneOn);
            $want = array_merge($want, $e['want']);
            $entryDone = $e['done'];
        }
        // Aprovações do Gabriel (12.2): se a etapa foi refeita depois da aprovação, o pedido volta; depois, o que deve estar aberto agora
        foreach (self::APPROVALS as $acode => $def) {
            $a = $cur[$acode] ?? null;
            if (!$a || $acode === 'entrada_aprovar' || $a['status'] !== 'done' || empty($a['done_at'])) {
                continue;
            }
            foreach ($def['steps'] as $sc) {
                $st = $cur[$sc] ?? null;
                if ($st && $st['status'] === 'done' && !empty($st['done_at']) && (string) $st['done_at'] > (string) $a['done_at']) {
                    DB::run("UPDATE journey_tasks SET status = 'pending', note = NULL, done_at = NULL, done_by = NULL, updated_at = ? WHERE id = ?", [now(), (int) $a['id']]);
                    self::log($uid, $cycle, $acode, 'tarefa', 'Nova aprovação pedida: ' . self::meta($sc)[0] . ' foi refeito depois da aprovação.');
                    $cur[$acode]['status'] = 'pending';
                    break;
                }
            }
        }
        $want = array_merge($want, self::approvalWant($cfg, $cyc, $cur, self::typeOf($u['jtype'] ?? null)));
        // Modo Babá, check-in, contato da rotina, aniversário e escalonamento (13)
        $want = array_merge($want, JourneyCare::wanted($u, $cfg, $cyc, $mine, $cur, $replyEvents, $today));
        $horizon = self::addDays($today, self::HORIZON_DAYS);
        // contato que passou do tempo "vence" sozinho: o próximo já vale (fica na linha do tempo, nunca some em silêncio)
        foreach ($cur as $code => $t) {
            if ($t['status'] === 'pending' && JourneyCare::isCare((string) $code) && JourneyCare::isExpired((string) $code, substr((string) $t['due_on'], 0, 10), $today)) {
                self::setStatus((int) $t['id'], 'skipped', 'Não foi feita no prazo: o próximo contato já vale.');
                self::log($uid, $cycle, (string) $code, 'tarefa', 'Passou do prazo sem registro: ' . self::meta((string) $code)[0] . ' (prazo ' . fmt_date(substr((string) $t['due_on'], 0, 10)) . ').');
                $cur[$code]['status'] = 'skipped';
                unset($want[$code]);
            }
        }

        // Consulta registrada fecha sozinha a última consulta e os retornos
        foreach (self::autoClose($u, $cur, $held) as $code => $note) {
            self::setStatus((int) $cur[$code]['id'], 'done', $note);
            self::log($uid, $cycle, $code, 'tarefa', 'Fechou sozinha: ' . self::meta($code)[0] . ' (' . rtrim($note, '.') . ').');
            $cur[$code]['status'] = 'done';
            $cur[$code]['done_by'] = null;
        }

        foreach ($want as $code => $w) {
            [$due, $gated] = [$w[0], $w[1]];
            $noPrior = !empty($w[2]);
            $who = self::whoFor($code, $u, $cfg);
            $t = $cur[$code] ?? null;
            if (!$t) {
                if ($gated && $due > $horizon) {
                    continue; // ainda longe: nasce mais perto do prazo
                }
                self::insertTask($uid, $cycle, $code, $due, (!$noPrior && $due < $cfg['start']) ? 'prior' : 'pending', $who);
            } elseif ($t['status'] === 'pending' || $t['status'] === 'skipped') {
                // pendente: acompanha mudança de data e de responsável (menos se alguém passou a tarefa para outra pessoa);
                // "deixou de valer" volta se voltou a valer
                $manual = (int) ($t['assignee_manual'] ?? 0) === 1;
                $whoNow = $manual ? (string) $t['assignee'] : (string) $who;
                // prazo "adiado" por alguém da equipe (Adiar para…): o sistema não mexe mais nele
                $dueKept = $t['status'] === 'pending' && (int) ($t['due_manual'] ?? 0) === 1;
                $dueNow = $dueKept ? substr((string) $t['due_on'], 0, 10) : $due;
                $same = substr((string) $t['due_on'], 0, 10) === $dueNow && (string) $t['assignee'] === $whoNow && $t['status'] === 'pending';
                if (!$same) {
                    DB::run(
                        'UPDATE journey_tasks SET due_on = ?, assignee = ?, status = ?, note = ?, updated_at = ? WHERE id = ?',
                        [$dueNow, $whoNow !== '' ? $whoNow : null, 'pending', $t['status'] === 'skipped' ? null : $t['note'], now(), (int) $t['id']]
                    );
                }
                if ($t['status'] === 'skipped' && (int) ($t['due_manual'] ?? 0) === 1) {
                    DB::run('UPDATE journey_tasks SET due_manual = 0 WHERE id = ?', [(int) $t['id']]); // voltou a valer: o prazo volta a ser o do sistema
                }
            } elseif ($t['status'] === 'done' && (in_array($code, self::ENTRY_AUTO, true) || ($code === 'ultima_consulta' && empty($t['done_by']))) && !isset($entryDone[$code])) {
                // fechou sozinha, mas o dado mudou (apagaram o dia marcado ou a consulta): volta a ficar aberta
                DB::run("UPDATE journey_tasks SET status = 'pending', due_on = ?, note = NULL, done_at = NULL, done_by = NULL, updated_at = ? WHERE id = ?", [$due, now(), (int) $t['id']]);
                self::log($uid, $cycle, $code, 'tarefa', 'Reaberta sozinha: ' . (self::meta($code)[0]) . ' (o dado mudou).');
            }
        }
        foreach ($cur as $code => $t) {
            if ($t['status'] === 'pending' && !isset($want[$code]) && !isset($entryDone[$code])) {
                if (JourneyCare::isCare((string) $code) && JourneyCare::kind((string) $code) !== 'at' && (int) ($t['due_manual'] ?? 0) === 1) {
                    continue; // contato adiado pela equipe: vale até o novo prazo (e vence se passar dele)
                }
                self::setStatus((int) $t['id'], 'skipped', JourneyCare::isCare((string) $code) ? JourneyCare::skipNote((string) $code) : 'Deixou de valer.');
            } elseif ($t['status'] === 'done' && empty($t['done_by']) && in_array($code, self::ENTRY_AUTO, true) && !isset($want[$code]) && !isset($entryDone[$code])) {
                // fechou sozinha e o dado que a fechou sumiu (consulta apagada): deixa de valer, e volta se o dado voltar
                self::setStatus((int) $t['id'], 'skipped', 'Deixou de valer.');
                self::log($uid, $cycle, $code, 'tarefa', 'Reaberta sozinha: ' . (self::meta($code)[0]) . ' (o dado mudou).');
            }
        }
        // Tarefas da Entrada que o dado já resolveu: ficam "feitas" sozinhas (aparecem marcadas no checklist)
        foreach ($entryDone as $code => $note) {
            $t = $cur[$code] ?? null;
            if (!$t) {
                $due = $want[$code][0] ?? substr((string) $cyc['entry_on'], 0, 10);
                self::insertTask($uid, $cycle, $code, $due, 'done', self::whoFor($code, $u, $cfg), $note);
            } elseif ($t['status'] === 'pending' || $t['status'] === 'skipped') {
                self::setStatus((int) $t['id'], 'done', $note);
                self::log($uid, $cycle, $code, 'tarefa', 'Fechou sozinha: ' . (self::meta($code)[0]) . ' (' . rtrim($note, '.') . ').');
            }
        }
    }

    /**
     * Tarefas abertas que a consulta registrada já resolveu: a última consulta (quando as consultas do plano foram feitas)
     * e as consultas de retorno (retorno_N fecha quando a consulta de número N é registrada). código => nota.
     */
    private static function autoClose(array $u, array $cur, array $heldDates): array
    {
        $out = [];
        $n = count($heldDates);
        $cota = ($u['cota'] === null || $u['cota'] === '') ? null : (int) $u['cota'];
        foreach ($cur as $code => $t) {
            if (!in_array($t['status'], ['pending', 'skipped'], true)) {
                continue;
            }
            if (self::isRetorno((string) $code)) {
                $k = self::retornoN((string) $code);
                if ($k >= 2 && $n >= $k) {
                    $out[$code] = 'Consulta registrada em ' . fmt_date(substr((string) $heldDates[$k - 1], 0, 10)) . '.';
                }
            } elseif ($code === 'ultima_consulta' && $cota !== null && $cota >= 1 && $n >= $cota) {
                $out[$code] = 'Consulta registrada em ' . fmt_date(substr((string) $heldDates[$cota - 1], 0, 10)) . '.';
            }
        }
        return $out;
    }

    private static function insertTask(int $userId, int $cycle, string $code, string $due, string $status, ?string $who, ?string $note = null): void
    {
        $note = $note ?? ($status === 'prior' ? 'Anterior ao sistema.' : null);
        try {
            DB::run(
                'INSERT INTO journey_tasks (user_id, cycle, code, assignee, status, due_on, done_at, note, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$userId, $cycle, $code, $who, $status, $due, $status === 'done' ? now() : null, $note, now(), now()]
            );
        } catch (\Throwable $e) {
            // duas telas gerando ao mesmo tempo: a chave única já garantiu uma só tarefa
        }
    }

    private static function setStatus(int $taskId, string $status, ?string $note, ?int $by = null): void
    {
        DB::run(
            'UPDATE journey_tasks SET status = ?, note = ?, done_at = ?, done_by = ?, updated_at = ? WHERE id = ?',
            [$status, $note, $status === 'done' ? now() : null, $status === 'done' ? $by : null, now(), $taskId]
        );
    }

    // ------------------------------------------------------------------ linha do tempo

    public static function log(int $userId, ?int $cycle, ?string $code, string $kind, string $summary, ?int $by = null): void
    {
        DB::run(
            'INSERT INTO journey_events (user_id, cycle, code, kind, summary, by_user_id, happened_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$userId, $cycle, $code, $kind, mb_substr($summary, 0, 255), $by, now()]
        );
    }

    // ------------------------------------------------------------------ ações do time

    /**
     * Conclui uma tarefa. Retorna ['ok' => texto] ou ['err' => texto].
     * $reply = 'yes' ("Respondeu") ou 'no' ("Sem resposta"): vale para os contatos do Modo Babá, da rotina e os check-ins; o escalonamento conta a partir daí.
     */
    public static function complete(int $taskId, ?int $by, string $note = '', string $reply = ''): array
    {
        $t = DB::one('SELECT t.*, u.name FROM journey_tasks t JOIN users u ON u.id = t.user_id WHERE t.id = ?', [$taskId]);
        if (!$t) {
            return ['err' => 'Tarefa não encontrada.'];
        }
        if ($t['status'] !== 'pending') {
            return ['err' => 'Esta tarefa já não está pendente.'];
        }
        if ($t['code'] === 'ultima_consulta') {
            return ['err' => 'Esta tarefa fecha sozinha quando a última consulta é registrada na ficha (aba Acompanhamento, parte Consultas).'];
        }
        if ($t['code'] === 'atualizar_plano') {
            return ['err' => 'Esta tarefa fecha sozinha quando você usa "Renovar" na ficha do paciente.'];
        }
        if ($t['code'] === 'entrada_form') {
            return ['err' => 'Para fechar, informe o dia em que o formulário chegou (campo na própria tarefa ou na ficha, aba Jornada). Ela fecha sozinha.'];
        }
        if ($t['code'] === 'entrada_consulta') {
            return ['err' => 'Esta tarefa fecha sozinha quando a consulta é registrada na ficha (aba Acompanhamento, parte Consultas).'];
        }
        if ($t['code'] === 'valor_ajustar') {
            return ['err' => 'Esta tarefa fecha sozinha quando você envia o valor novo (ficha, aba Jornada, "Valor na renovação").'];
        }
        $note = mb_substr(trim($note), 0, 255);
        if ($note === '' && self::isApproval((string) $t['code'])) {
            $note = 'Aprovado';
        }
        if (JourneyCare::isReplyCode((string) $t['code']) && in_array($reply, ['yes', 'no'], true)) {
            $note = mb_substr(JourneyCare::replyNote($reply, $note), 0, 255); // "Respondeu." ou "Sem resposta."
        } else {
            $reply = '';
        }
        if ($t['code'] === 'aprovar_reajuste') {
            // aprovar o valor: a proposta passa a "aprovada" (e vira a sugestão do botão Renovar)
            try {
                self::upsertCycle((int) $t['user_id'], (int) $t['cycle'], ['value_state' => 'approved', 'value_decided_on' => today()]);
            } catch (\PDOException $e) {
                error_log('[Jornada] valor: ' . $e->getMessage());
                return ['err' => 'Importe o arquivo database/atualizacao_12_2_aprovacoes.sql no phpMyAdmin e tente de novo.'];
            }
        }
        self::setStatus($taskId, 'done', $note !== '' ? $note : null, $by);
        self::log((int) $t['user_id'], (int) $t['cycle'], $t['code'], 'tarefa', 'Concluída: ' . (self::meta((string) $t['code'])[0]) . ($note !== '' ? ' (' . $note . ')' : ''), $by);
        $extra = '';
        if ($t['code'] === 'entrada_liberar') {
            $extra = ' A confirmação D+1 da dieta foi marcada para ' . fmt_date(self::addDays(today(), 1)) . '.';
        } elseif ($t['code'] === 'treino_liberar') {
            $extra = ' A confirmação D+1 do treino foi marcada para ' . fmt_date(self::addDays(today(), 1)) . '.';
        } elseif ($t['code'] === 'entrada_aprovar') {
            $extra = ' Aprovado: a tarefa de liberar a dieta já foi criada.';
        } elseif ($t['code'] === 'aprovar_reajuste') {
            $ap = self::approvedValue((int) $t['user_id']);
            if ($ap) {
                self::log((int) $t['user_id'], (int) $t['cycle'], 'aprovar_reajuste', 'valor', 'Valor da renovação aprovado: ' . money($ap['amount']) . '.', $by);
                $extra = ' O valor aprovado (' . money($ap['amount']) . ') já aparece como sugestão no botão Renovar.';
            }
        } elseif (self::isApproval((string) $t['code'])) {
            $extra = ' Aprovado.';
        } elseif ($t['code'] === 'entrada_acesso' || $t['code'] === 'treino_acesso') {
            $babaTxt = '';
            $cfg = self::cfg();
            $pu = self::patientRow((int) $t['user_id']);
            $ptype = self::typeOf($pu['jtype'] ?? null);
            if ($t['code'] === 'entrada_acesso' && !empty($cfg['care']['baba']) && $pu && self::hasBaba($ptype)) {
                $s0 = JourneyCare::babaStart(today());
                $babaTxt = ' O Modo Babá começa em ' . fmt_date($s0) . ' (' . (JourneyCare::dow($s0) === 2 ? 'terça' : 'sexta') . '-feira): contatos na terça e na sexta, por 4 semanas.';
            }
            $byCode = [];
            foreach (DB::all('SELECT code, status FROM journey_tasks WHERE user_id = ? AND cycle = ?', [(int) $t['user_id'], (int) $t['cycle']]) as $er) {
                $byCode[$er['code']] = $er;
            }
            if (self::entryFinished($byCode, $ptype)) {
                self::log((int) $t['user_id'], (int) $t['cycle'], null, 'entrada', 'Entrada concluída: acesso confirmado.' . $babaTxt, $by);
                $extra = ' A Entrada deste paciente está completa.' . $babaTxt;
            } else {
                $extra = ' ' . ($t['code'] === 'entrada_acesso' ? 'A dieta está liberada e confirmada; ainda falta a sequência do treino.' : 'O treino está liberado e confirmado; ainda falta a sequência da dieta.') . $babaTxt;
            }
        } elseif ($reply === 'yes') {
            $extra = ' Registrado: o paciente respondeu.';
        } elseif ($reply === 'no') {
            $extra = ' Registrado: sem resposta. O escalonamento conta a partir de hoje (4 dias: ' . self::whoLabel(self::cfg()['who']['suporte']) . '; 7 dias: ' . self::whoLabel(self::cfg()['who']['laranja']) . '; 14 dias: ' . self::whoLabel(self::cfg()['who']['vermelho']) . ').';
        }
        self::syncUser((int) $t['user_id']); // encadeia a próxima etapa da Entrada
        return ['ok' => 'Tarefa concluída: ' . $t['name'] . '.' . $extra, 'user_id' => (int) $t['user_id']];
    }

    /** Observação livre na linha do tempo do paciente (só o admin vê; pode ter dado de saúde). */
    public static function addNote(int $userId, string $text, ?int $by): array
    {
        $u = self::patientRow($userId);
        if (!$u) {
            return ['err' => 'Paciente não encontrado.'];
        }
        $text = trim($text);
        if (mb_strlen($text) < 2) {
            return ['err' => 'Escreva a observação.'];
        }
        self::log($userId, (int) $u['cyc'], null, 'nota', 'Observação: ' . $text, $by);
        return ['ok' => 'Observação registrada na linha do tempo.'];
    }

    /** "O paciente respondeu" fora de um contato (ele escreveu por conta própria): encerra o silêncio e o escalonamento. */
    public static function patientReplied(int $userId, ?int $by): array
    {
        $u = self::patientRow($userId);
        if (!$u) {
            return ['err' => 'Paciente não encontrado.'];
        }
        if ($u['status'] !== 'active') {
            return ['err' => 'Este paciente está inativo.'];
        }
        self::log($userId, (int) $u['cyc'], null, 'respondeu', 'O paciente respondeu (registrado pela equipe).', $by);
        self::syncUser($userId);
        return ['ok' => 'Registrado: ' . $u['name'] . ' respondeu. O escalonamento foi encerrado.', 'user_id' => $userId];
    }

    /** Desfaz uma conclusão (erro de clique). Fica na linha do tempo. */
    public static function reopen(int $taskId, ?int $by): array
    {
        $t = DB::one('SELECT t.*, u.name FROM journey_tasks t JOIN users u ON u.id = t.user_id WHERE t.id = ?', [$taskId]);
        if (!$t || $t['status'] !== 'done') {
            return ['err' => 'Só dá para reabrir uma tarefa concluída.'];
        }
        if (in_array($t['code'], self::AUTO_DONE, true)) {
            return ['err' => 'Esta tarefa se fecha sozinha (resposta registrada ou renovação). Para mudar, registre a resposta de novo na ficha.'];
        }
        if ($t['code'] === 'aprovar_reajuste') {
            try {
                self::upsertCycle((int) $t['user_id'], (int) $t['cycle'], ['value_state' => 'waiting', 'value_decided_on' => null]); // o valor volta a esperar o Gabriel
            } catch (\PDOException $e) {
                error_log('[Jornada] valor: ' . $e->getMessage());
            }
        }
        DB::run("UPDATE journey_tasks SET status = 'pending', note = NULL, done_at = NULL, done_by = NULL, updated_at = ? WHERE id = ?", [now(), $taskId]);
        self::log((int) $t['user_id'], (int) $t['cycle'], $t['code'], 'tarefa', 'Reaberta: ' . (self::meta((string) $t['code'])[0]), $by);
        self::syncUser((int) $t['user_id']);
        return ['ok' => 'Tarefa reaberta.', 'user_id' => (int) $t['user_id']];
    }

    /** Dados do paciente que as ações precisam (só paciente com plano e vencimento). */
    private static function patientRow(int $userId): ?array
    {
        return DB::one(
            "SELECT u.id, u.name, u.status, u.renewal_date, u.plan_id, u.exit_reason, u.responsible_id,
                    pl.duration_days AS dur, " . Consultations::quotaSql() . " AS cota, pl.journey_type AS jtype,
                    (SELECT COUNT(*) FROM renewals rn WHERE rn.user_id = u.id) AS cyc
               FROM users u LEFT JOIN plans pl ON pl.id = u.plan_id WHERE u.id = ? AND u.role = 'patient'",
            [$userId]
        );
    }

    private static function upsertCycle(int $userId, int $cycle, array $fields): void
    {
        $row = DB::one('SELECT id FROM journey_cycles WHERE user_id = ? AND cycle = ?', [$userId, $cycle]);
        if ($row) {
            $set = [];
            $vals = [];
            foreach ($fields as $k => $v) {
                $set[] = $k . ' = ?';
                $vals[] = $v;
            }
            $set[] = 'updated_at = ?';
            $vals[] = now();
            $vals[] = (int) $row['id'];
            DB::run('UPDATE journey_cycles SET ' . implode(', ', $set) . ' WHERE id = ?', $vals);
        } else {
            $cols = array_merge(['user_id', 'cycle'], array_keys($fields), ['updated_at']);
            $vals = array_merge([$userId, $cycle], array_values($fields), [now()]);
            DB::run('INSERT INTO journey_cycles (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')', $vals);
        }
    }

    /** Define (ou limpa) o dia da última consulta do plano. */
    public static function setLastConsult(int $userId, string $date, ?int $by): array
    {
        $u = self::patientRow($userId);
        if (!$u) {
            return ['err' => 'Paciente não encontrado.'];
        }
        if ($date !== '' && (!Payments::validDate($date) || $date < self::addDays(today(), -400) || $date > self::addDays(today(), 800))) {
            return ['err' => 'Data da última consulta inválida.'];
        }
        $cycle = (int) $u['cyc'];
        self::upsertCycle($userId, $cycle, ['last_consult_on' => $date !== '' ? $date : null]);
        self::log($userId, $cycle, null, 'consulta', $date !== '' ? 'Última consulta do plano marcada para ' . fmt_date($date) . '.' : 'Dia da última consulta limpo (volta a ser estimado).', $by);
        self::syncUser($userId);
        return ['ok' => $date !== '' ? 'Última consulta marcada para ' . fmt_date($date) . '.' : 'Dia da última consulta limpo.'];
    }

    /**
     * Registra a resposta do paciente na última consulta e acerta as tarefas:
     * renova -> "registrar a renovação"; data combinada -> contato nesse dia; vai pensar -> contato 15 dias antes da consulta seguinte;
     * não renova -> nenhuma (ele segue no acompanhamento até o fim do plano).
     */
    public static function recordAnswer(int $userId, string $answer, string $agreedOn, string $nextConsult, ?int $by): array
    {
        $u = self::patientRow($userId);
        if (!$u || empty($u['plan_id']) || empty($u['renewal_date'])) {
            return ['err' => 'O paciente precisa de plano e data de vencimento para registrar a resposta.'];
        }
        if ($u['status'] !== 'active') {
            return ['err' => 'Este paciente está inativo.'];
        }
        if (!isset(self::ANSWERS[$answer])) {
            return ['err' => 'Escolha a resposta do paciente.'];
        }
        $cfg = self::cfg();
        $max = self::addDays(today(), 400);
        if ($answer === 'data_combinada') {
            if (!Payments::validDate($agreedOn) || $agreedOn < today() || $agreedOn > $max) {
                return ['err' => 'Informe a data combinada (hoje ou uma data futura).'];
            }
        } else {
            $agreedOn = '';
        }
        if ($answer === 'vai_pensar') {
            if (!Payments::validDate($nextConsult) || $nextConsult < today() || $nextConsult > $max) {
                return ['err' => 'Informe o dia da consulta seguinte (hoje ou uma data futura).'];
            }
        } else {
            $nextConsult = '';
        }
        $cycle = (int) $u['cyc'];
        self::upsertCycle($userId, $cycle, [
            'answer' => $answer, 'answer_on' => today(),
            'agreed_on' => $agreedOn !== '' ? $agreedOn : null, 'next_consult_on' => $nextConsult !== '' ? $nextConsult : null,
        ]);
        // A última consulta cumpriu o papel; o dossiê perdeu o sentido
        $cur = DB::all('SELECT * FROM journey_tasks WHERE user_id = ? AND cycle = ?', [$userId, $cycle]);
        $by_code = [];
        foreach ($cur as $t) {
            $by_code[$t['code']] = $t;
        }
        if (isset($by_code['ultima_consulta']) && in_array($by_code['ultima_consulta']['status'], ['pending', 'prior'], true)) {
            self::setStatus((int) $by_code['ultima_consulta']['id'], 'done', 'Resposta registrada: ' . self::ANSWERS[$answer] . '.', $by);
        }
        // Mudou de ideia? A tarefa de contato (já feita ou não) volta com a data nova; as que não valem mais fecham
        $contact = $by_code['contato_renovacao'] ?? null;
        if (in_array($answer, ['data_combinada', 'vai_pensar'], true)) {
            $due = $answer === 'data_combinada' ? $agreedOn : self::addDays($nextConsult, -$cfg['d_contato']);
            $who = $cfg['who']['contato'] !== '' ? $cfg['who']['contato'] : null;
            if ($contact) {
                if ((int) ($contact['assignee_manual'] ?? 0) === 1) {
                    $who = (string) $contact['assignee']; // alguém passou esta tarefa para outra pessoa: continua com ela
                }
                DB::run("UPDATE journey_tasks SET status = 'pending', due_on = ?, assignee = ?, note = NULL, done_at = NULL, done_by = NULL, updated_at = ? WHERE id = ?", [$due, $who, now(), (int) $contact['id']]);
                if ((int) ($contact['due_manual'] ?? 0) === 1) {
                    DB::run('UPDATE journey_tasks SET due_manual = 0 WHERE id = ?', [(int) $contact['id']]);
                }
            } else {
                self::insertTask($userId, $cycle, 'contato_renovacao', $due, 'pending', $who);
            }
        } elseif ($contact && $contact['status'] === 'pending') {
            self::setStatus((int) $contact['id'], 'skipped', 'Deixou de valer.');
        }
        $label = self::ANSWERS[$answer] . ($agreedOn !== '' ? ' (' . fmt_date($agreedOn) . ')' : '') . ($nextConsult !== '' ? ' (consulta seguinte em ' . fmt_date($nextConsult) . ')' : '');
        self::log($userId, $cycle, 'ultima_consulta', 'resposta', 'Resposta registrada: ' . $label . '.', $by);
        self::syncUser($userId);
        $msg = 'Resposta registrada: ' . $label . '.';
        if ($answer === 'nao_renova') {
            $msg .= ' O paciente segue no acompanhamento até ' . fmt_date(substr((string) $u['renewal_date'], 0, 10)) . '.';
        }
        return ['ok' => $msg];
    }

    /**
     * Tira o paciente da carteira com motivo. A conta fica inativa (não consegue entrar no app) e ele vai para a Base para conversão.
     * Pausa: o sistema cria o recontato para daqui a alguns dias (padrão 60).
     */
    public static function inactivate(int $userId, string $reason, string $note, ?int $by): array
    {
        $u = self::patientRow($userId);
        if (!$u) {
            return ['err' => 'Paciente não encontrado.'];
        }
        if (!isset(self::EXIT_REASONS[$reason])) {
            return ['err' => 'Escolha o motivo da saída.'];
        }
        $cfg = self::cfg();
        $note = mb_substr(trim($note), 0, 255);
        $recontact = $reason === 'pausa' ? self::addDays(today(), $cfg['d_pausa']) : null;
        DB::run(
            "UPDATE users SET status = 'inactive', exit_reason = ?, exited_on = ?, exit_note = ?, recontact_on = ? WHERE id = ?",
            [$reason, today(), $note !== '' ? $note : null, $recontact, $userId]
        );
        $cycle = (int) $u['cyc'];
        self::log($userId, $cycle, null, 'saida', 'Inativado. Motivo: ' . self::EXIT_REASONS[$reason] . ($note !== '' ? ' (' . $note . ')' : '') . ($recontact ? '. Recontato em ' . fmt_date($recontact) . '.' : '.'), $by);
        self::syncUser($userId);
        return ['ok' => $u['name'] . ' foi para os Inativos (motivo: ' . self::EXIT_REASONS[$reason] . ').' . ($recontact ? ' Recontato marcado para ' . fmt_date($recontact) . '.' : '')];
    }

    /** O paciente voltou: conta ativa de novo e motivo de saída limpo. O histórico da saída fica na linha do tempo. */
    public static function reactivate(int $userId, ?int $by, string $why = 'Voltou para a carteira.', bool $statusAlreadyActive = false): array
    {
        $u = self::patientRow($userId);
        if (!$u) {
            return ['err' => 'Paciente não encontrado.'];
        }
        // $statusAlreadyActive: o cadastro acabou de gravar "ativo" e só falta limpar o motivo de saída
        $stillExited = $statusAlreadyActive && !empty($u['exit_reason']);
        if ($u['status'] !== 'inactive' && !$stillExited) {
            return ['err' => 'Este paciente já está ativo.'];
        }
        DB::run("UPDATE users SET status = 'active', exit_reason = NULL, exited_on = NULL, exit_note = NULL, recontact_on = NULL WHERE id = ?", [$userId]);
        $cycle = (int) $u['cyc'];
        $pend = DB::one("SELECT id FROM journey_tasks WHERE user_id = ? AND cycle = ? AND code = 'recontato_pausa' AND status = 'pending'", [$userId, $cycle]);
        if ($pend) {
            self::setStatus((int) $pend['id'], 'done', 'Voltou.', $by);
        }
        self::log($userId, $cycle, null, 'volta', $why, $by);
        self::syncUser($userId);
        return ['ok' => $u['name'] . ' voltou para os pacientes ativos.'];
    }

    /** Chamado logo depois de uma renovação: registra na linha do tempo e reativa quem tinha saído. */
    public static function onRenewed(int $userId, ?int $by, string $newDate): void
    {
        $u = self::patientRow($userId);
        if (!$u) {
            return;
        }
        // o ciclo já é o novo (a renovação já gravou a linha em "renewals")
        self::log($userId, (int) $u['cyc'], null, 'renovou', 'Renovou até ' . fmt_date($newDate) . '. Novo ciclo do plano.', $by);
        if ($u['status'] === 'inactive' && !empty($u['exit_reason'])) {
            self::reactivate($userId, $by, 'Renovou o plano e voltou para a carteira.');
            self::openEntry($userId, $by, 'reativado'); // quem volta faz a entrada de novo (grupo novo)
            return;
        }
        self::syncUser($userId);
    }

    /** Mês bônus: registra na linha do tempo e acerta os prazos (o ciclo continua o mesmo). */
    public static function onBonus(int $userId, ?int $by, int $days, string $newDate, ?string $note): void
    {
        $u = self::patientRow($userId);
        if (!$u) {
            return;
        }
        self::log($userId, (int) $u['cyc'], null, 'bonus', 'Mês bônus: +' . $days . ' dias, plano até ' . fmt_date($newDate) . ($note ? ' (' . $note . ')' : '') . '.', $by);
        self::syncUser($userId);
    }

    // ------------------------------------------------------------------ Entrada

    /** Abre a Entrada do paciente neste ciclo (paciente novo, que voltou, ou aberta pela equipe). Só uma vez por ciclo. */
    public static function openEntry(int $userId, ?int $by, string $kind = 'novo', string $firstConsult = ''): array
    {
        $u = self::patientRow($userId);
        if (!$u) {
            return ['err' => 'Paciente não encontrado.'];
        }
        $kind = isset(self::ENTRY_KINDS[$kind]) ? $kind : 'manual';
        $cycle = (int) $u['cyc'];
        $cyc = DB::one('SELECT * FROM journey_cycles WHERE user_id = ? AND cycle = ?', [$userId, $cycle]);
        if ($cyc && !empty($cyc['entry_on'])) {
            return ['err' => 'A Entrada deste paciente já foi aberta neste plano.'];
        }
        // "Dia da 1ª consulta" (já combinado na conversão do lead ou no cadastro): o Escalável e o Treino avulso não têm consulta
        $firstConsult = trim($firstConsult);
        $fields = ['entry_on' => today(), 'entry_kind' => $kind];
        $warn = '';
        if ($firstConsult !== '' && self::hasFirstConsult(self::typeOf($u['jtype'] ?? null))) {
            if (Payments::validDate($firstConsult) && $firstConsult >= self::addDays(today(), -30) && $firstConsult <= self::addDays(today(), 400)) {
                $fields['first_consult_on'] = $firstConsult;
            } else {
                $warn = ' O dia da 1ª consulta não foi aceito (data inválida): informe de novo na ficha, aba Jornada.';
            }
        }
        try {
            self::upsertCycle($userId, $cycle, $fields);
        } catch (\PDOException $e) {
            error_log('[Jornada] openEntry: ' . $e->getMessage());
            return ['err' => 'Não foi possível abrir a Entrada. Importe o arquivo database/atualizacao_12_entrada.sql no phpMyAdmin e tente de novo.'];
        }
        self::log($userId, $cycle, null, 'entrada', 'Entrada aberta (' . self::ENTRY_KINDS[$kind] . ').' . (isset($fields['first_consult_on']) ? ' 1ª consulta marcada para ' . fmt_date($fields['first_consult_on']) . '.' : ''), $by);
        self::syncUser($userId);
        return ['ok' => 'Entrada aberta: as tarefas de ' . $u['name'] . ' foram criadas (grupo, Welts, 1ª consulta e as etapas seguintes).' . $warn];
    }

    /**
     * Marca (ou limpa) o dia da 1ª consulta ($kind = 'consulta') ou do formulário recebido (Escalável, $kind = 'form').
     * O dia da 1ª consulta é o prazo da tarefa "1ª consulta" (fecha sozinha quando a consulta é registrada).
     */
    public static function setEntryDate(int $userId, string $kind, string $date, ?int $by): array
    {
        $u = self::patientRow($userId);
        if (!$u) {
            return ['err' => 'Paciente não encontrado.'];
        }
        $cycle = (int) $u['cyc'];
        $cyc = DB::one('SELECT * FROM journey_cycles WHERE user_id = ? AND cycle = ?', [$userId, $cycle]);
        if (!$cyc || empty($cyc['entry_on'])) {
            return ['err' => 'A Entrada deste paciente ainda não foi aberta.'];
        }
        if (!in_array($kind, ['consulta', 'form'], true)) {
            return ['err' => 'Escolha o que está marcando.'];
        }
        $E = substr((string) $cyc['entry_on'], 0, 10);
        if ($date !== '') {
            if (!Payments::validDate($date)) {
                return ['err' => 'Data inválida.'];
            }
            if ($kind === 'consulta' && ($date < self::addDays($E, -30) || $date > self::addDays(today(), 400))) {
                return ['err' => 'Informe o dia da consulta (de hoje em diante, ou um dia recente que ainda falta registrar).'];
            }
            if ($kind === 'form' && ($date > today() || $date < self::addDays($E, -30))) {
                return ['err' => 'Informe o dia em que o formulário chegou (hoje ou um dia que já passou).'];
            }
        }
        $col = $kind === 'consulta' ? 'first_consult_on' : 'form_on';
        self::upsertCycle($userId, $cycle, [$col => $date !== '' ? $date : null]);
        $label = $kind === 'consulta' ? '1ª consulta' : 'Formulário recebido';
        self::log($userId, $cycle, null, 'consulta', $date !== '' ? ($kind === 'consulta' ? '1ª consulta marcada para ' . fmt_date($date) . '.' : 'Formulário recebido em ' . fmt_date($date) . '.') : $label . ': dia limpo.', $by);
        self::syncUser($userId);
        return ['ok' => $date !== '' ? ($kind === 'consulta' ? '1ª consulta marcada para ' . fmt_date($date) . '.' : 'Formulário registrado em ' . fmt_date($date) . '.') : $label . ': dia limpo' . ($kind === 'consulta' ? ' (o prazo volta a ser uma sugestão do sistema).' : ', a tarefa voltou a ficar aberta.')];
    }

    // ------------------------------------------------------------------ prazos flexíveis (Atualização 12.1)

    /** Prazo novo digitado: dia válido, de hoje em diante (até 400 dias). */
    private static function validFuture(string $date): bool
    {
        return Payments::validDate($date) && $date >= today() && $date <= self::addDays(today(), 400);
    }

    /** Grava o prazo "adiado" por alguém da equipe (o sistema não mexe mais nele). Sem a coluna nova, avisa para importar o SQL. */
    private static function setManualDue(int $taskId, string $date): bool
    {
        try {
            DB::run('UPDATE journey_tasks SET due_on = ?, due_manual = 1, updated_at = ? WHERE id = ?', [$date, now(), $taskId]);
            return true;
        } catch (\PDOException $e) {
            error_log('[Jornada] due_manual: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Adia UMA tarefa para outro dia ("Adiar para…"). O prazo das consultas é sugestão: recesso, viagem ou conversa com o
     * paciente mudam a data, e o sistema respeita (o prazo não volta sozinho). Consultas e última consulta mexem no dia da consulta.
     */
    public static function postpone(int $taskId, string $date, ?int $by): array
    {
        $t = DB::one('SELECT t.*, u.name FROM journey_tasks t JOIN users u ON u.id = t.user_id WHERE t.id = ?', [$taskId]);
        if (!$t) {
            return ['err' => 'Tarefa não encontrada.'];
        }
        return self::postponeRow($t, trim($date), $by);
    }

    /** Adia VÁRIAS tarefas (caixinhas na lista) para o mesmo dia. */
    public static function postponeMany(array $taskIds, string $date, ?int $by): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $taskIds), fn($i) => $i > 0)));
        if (!$ids) {
            return ['err' => 'Marque as tarefas que quer adiar.'];
        }
        $date = trim($date);
        if (!self::validFuture($date)) {
            return ['err' => 'Informe o novo dia (de hoje em diante).'];
        }
        $rows = DB::all('SELECT t.*, u.name FROM journey_tasks t JOIN users u ON u.id = t.user_id WHERE t.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ") AND t.status = 'pending'", $ids);
        $n = 0;
        $err = null;
        foreach ($rows as $t) {
            $r = self::postponeRow($t, $date, $by, true);
            if (isset($r['err'])) {
                $err = $r['err'];
                continue;
            }
            $n++;
        }
        if ($n === 0) {
            return ['err' => $err ?? 'Nenhuma tarefa pendente para adiar.'];
        }
        return ['ok' => ($n === 1 ? '1 tarefa adiada' : $n . ' tarefas adiadas') . ' para ' . fmt_date($date) . '.', 'n' => $n];
    }

    private static function postponeRow(array $t, string $date, ?int $by, bool $quiet = false): array
    {
        if ($t['status'] !== 'pending') {
            return ['err' => 'Só dá para adiar uma tarefa que ainda está pendente.'];
        }
        if (!self::validFuture($date)) {
            return ['err' => 'Informe o novo dia (de hoje em diante).'];
        }
        $uid = (int) $t['user_id'];
        $code = (string) $t['code'];
        if ($code === 'entrada_consulta') {
            $r = self::setEntryDate($uid, 'consulta', $date, $by); // o prazo é o próprio dia da consulta
            return isset($r['err']) ? $r : ['ok' => ($t['name'] ?? 'Paciente') . ': 1ª consulta adiada para ' . fmt_date($date) . '.'];
        }
        if ($code === 'ultima_consulta') {
            $r = self::setLastConsult($uid, $date, $by); // muda o dia da última consulta (e o dossiê junto)
            return isset($r['err']) ? $r : ['ok' => ($t['name'] ?? 'Paciente') . ': última consulta adiada para ' . fmt_date($date) . '.'];
        }
        $old = substr((string) $t['due_on'], 0, 10);
        if (!self::setManualDue((int) $t['id'], $date)) {
            return ['err' => 'Não foi possível adiar. Importe o arquivo database/atualizacao_12_1_ajustes.sql no phpMyAdmin e tente de novo.'];
        }
        self::log($uid, (int) $t['cycle'], $code, 'tarefa', 'Adiada de ' . fmt_date($old) . ' para ' . fmt_date($date) . ': ' . self::meta($code)[0] . '.', $by);
        return ['ok' => 'Tarefa adiada para ' . fmt_date($date) . '.', 'user_id' => $uid];
    }

    /**
     * Consulta do paciente que ainda vai acontecer (para o painel Consultas da ficha): 1ª consulta da Entrada, retorno ou última.
     * ['kind' => first|retorno|last, 'label', 'date', 'source' => marcada|prevista|estimada, 'late' => bool, 'days' => dias de atraso]
     */
    public static function nextConsult(int $userId): ?array
    {
        $u = DB::one(
            "SELECT u.id, u.status, u.renewal_date, u.plan_id, pl.duration_days AS dur, " . Consultations::quotaSql() . " AS cota, pl.journey_type AS jtype,
                    (SELECT COUNT(*) FROM renewals rn WHERE rn.user_id = u.id) AS cyc
               FROM users u LEFT JOIN plans pl ON pl.id = u.plan_id WHERE u.id = ? AND u.role = 'patient'",
            [$userId]
        );
        if (!$u || $u['status'] !== 'active' || empty($u['plan_id']) || empty($u['renewal_date'])) {
            return null;
        }
        $cycle = (int) $u['cyc'];
        $cyc = DB::one('SELECT * FROM journey_cycles WHERE user_id = ? AND cycle = ?', [$userId, $cycle]);
        $held = array_map(fn($r) => (string) $r['held_on'], DB::all('SELECT held_on FROM consultations WHERE user_id = ? AND cycle = ? ORDER BY held_on, id', [$userId, $cycle]));
        $type = self::typeOf($u['jtype']);
        $cota = ($u['cota'] === null || $u['cota'] === '') ? null : (int) $u['cota'];
        $mk = function (string $kind, string $label, ?string $date, string $source) {
            $days = $date ? (int) days_until($date) : null;
            return ['kind' => $kind, 'label' => $label, 'date' => $date, 'source' => $source, 'late' => $days !== null && $days < 0, 'days' => $days !== null && $days < 0 ? -$days : 0];
        };
        // 1ª consulta da Entrada ainda sem registro
        if ($cyc && !empty($cyc['entry_on']) && self::hasFirstConsult($type)) {
            $E = substr((string) $cyc['entry_on'], 0, 10);
            $firstHeld = false;
            foreach ($held as $h) {
                if (substr($h, 0, 10) >= $E) {
                    $firstHeld = true;
                    break;
                }
            }
            if (!$firstHeld) {
                $sched = !empty($cyc['first_consult_on']) ? substr((string) $cyc['first_consult_on'], 0, 10) : null;
                return $mk('first', '1ª consulta', $sched ?? self::addDays($E, self::cfg()['d_agenda']), $sched ? 'marcada' : 'prevista');
            }
        }
        if (!in_array($type, self::CONSULT_TYPES, true) || $cota === null || $cota < 1 || count($held) >= $cota) {
            return null;
        }
        $nr = self::nextReturn($u, $held);
        if ($nr) {
            $task = DB::one('SELECT * FROM journey_tasks WHERE user_id = ? AND cycle = ? AND code = ?', [$userId, $cycle, 'retorno_' . $nr['n']]);
            $manual = $task && $task['status'] === 'pending' && (int) ($task['due_manual'] ?? 0) === 1;
            $date = $manual ? substr((string) $task['due_on'], 0, 10) : $nr['due'];
            return $mk('retorno', 'Consulta ' . $nr['n'] . ' de ' . $cota . ' (retorno)', $date, $manual ? 'marcada' : 'prevista') + ['code' => 'retorno_' . $nr['n']];
        }
        $R = substr((string) $u['renewal_date'], 0, 10);
        $lc = self::lastConsult($cyc, $R, (int) $u['dur'], $cota, $held);
        return $mk('last', 'Última consulta (' . $cota . ' de ' . $cota . ')', $lc['date'], $lc['source'] === 'marcada' ? 'marcada' : 'estimada');
    }

    /**
     * "Marcar para…": dia da próxima consulta (a 1ª da Entrada, o retorno ou a última). Fica como "marcada" e o prazo
     * não volta sozinho. Pode ser a qualquer momento (não precisa esperar a tarefa nascer).
     */
    public static function scheduleNext(int $userId, string $date, ?int $by): array
    {
        $date = trim($date);
        $n = self::nextConsult($userId);
        if (!$n) {
            return ['err' => 'Este paciente não tem uma próxima consulta para marcar (plano sem consultas, ou todas já foram feitas).'];
        }
        if ($n['kind'] === 'first') {
            return self::setEntryDate($userId, 'consulta', $date, $by);
        }
        if ($n['kind'] === 'last') {
            return self::setLastConsult($userId, $date, $by);
        }
        if (!self::validFuture($date)) {
            return ['err' => 'Informe o dia da consulta (de hoje em diante).'];
        }
        $u = self::patientRow($userId);
        $cycle = (int) $u['cyc'];
        $code = (string) ($n['code'] ?? '');
        if (!self::isRetorno($code)) {
            return ['err' => 'Não achei a consulta de retorno deste plano.'];
        }
        $task = DB::one('SELECT * FROM journey_tasks WHERE user_id = ? AND cycle = ? AND code = ?', [$userId, $cycle, $code]);
        $who = self::whoFor($code, DB::one('SELECT u.*, CASE WHEN rs.active = 1 THEN rs.name ELSE NULL END AS resp_name FROM users u LEFT JOIN responsibles rs ON rs.id = u.responsible_id WHERE u.id = ?', [$userId]) ?: [], self::cfg());
        if (!$task) {
            self::insertTask($userId, $cycle, $code, $date, 'pending', $who);
            $task = DB::one('SELECT * FROM journey_tasks WHERE user_id = ? AND cycle = ? AND code = ?', [$userId, $cycle, $code]);
        } elseif (!in_array($task['status'], ['pending'], true)) {
            DB::run("UPDATE journey_tasks SET status = 'pending', note = NULL, done_at = NULL, done_by = NULL, due_on = ?, updated_at = ? WHERE id = ?", [$date, now(), (int) $task['id']]);
        }
        if (!$task || !self::setManualDue((int) $task['id'], $date)) {
            return ['err' => 'Não foi possível marcar. Importe o arquivo database/atualizacao_12_1_ajustes.sql no phpMyAdmin e tente de novo.'];
        }
        self::log($userId, $cycle, $code, 'consulta', 'Consulta ' . self::retornoN($code) . ' marcada para ' . fmt_date($date) . '.', $by);
        self::syncUser($userId);
        return ['ok' => 'Consulta marcada para ' . fmt_date($date) . '.'];
    }

    /** Pacientes com consulta atrasada (1ª consulta, retorno ou última com o prazo vencido e nada registrado): id => dias de atraso. */
    public static function lateConsults(): array
    {
        $out = [];
        try {
            foreach (DB::all(
                "SELECT t.user_id, MIN(t.due_on) AS due FROM journey_tasks t JOIN users u ON u.id = t.user_id
                  WHERE t.status = 'pending' AND t.due_on < ? AND u.status = 'active'
                    AND (t.code = 'entrada_consulta' OR t.code = 'ultima_consulta' OR t.code LIKE 'retorno%')
                  GROUP BY t.user_id",
                [today()]
            ) as $r) {
                $out[(int) $r['user_id']] = max(1, -1 * (int) days_until(substr((string) $r['due'], 0, 10)));
            }
        } catch (\Throwable $e) {
            // sem as tabelas da Jornada: sem a marca
        }
        return $out;
    }

    // ------------------------------------------------------------------ aprovação do Gabriel (Atualização 12.1)

    /** Pedidos de aprovação em aberto: plano, dieta, treino, dossiê ou valor da renovação esperando o Gabriel. */
    public static function approvals(): array
    {
        $codes = array_keys(self::APPROVALS);
        $in = implode(',', array_fill(0, count($codes), '?'));
        $rows = DB::all(
            "SELECT t.*, u.name AS patient, u.phone, pl.name AS plan_name, pl.journey_type AS jtype
               FROM journey_tasks t JOIN users u ON u.id = t.user_id LEFT JOIN plans pl ON pl.id = u.plan_id
              WHERE t.code IN ($in) AND t.status = 'pending' AND u.role = 'patient' AND u.status = 'active'
              ORDER BY t.due_on ASC, u.name ASC, t.id ASC",
            $codes
        );
        foreach ($rows as &$r) {
            $code = (string) $r['code'];
            $def = self::APPROVALS[$code];
            $r['value'] = null;
            $r['what'] = $def['what'];
            $r['built_on'] = null;
            $r['built_by'] = null;
            $steps = self::approvalSteps($code, self::typeOf($r['jtype'] ?? null));
            if ($steps) {
                $stIn = implode(',', array_fill(0, count($steps), '?'));
                $step = DB::one(
                    "SELECT t.code, t.done_at, t.assignee FROM journey_tasks t WHERE t.user_id = ? AND t.cycle = ? AND t.code IN ($stIn) AND t.status = 'done' ORDER BY t.done_at DESC LIMIT 1",
                    array_merge([(int) $r['user_id'], (int) $r['cycle']], $steps)
                );
                if ($code === 'entrada_aprovar') {
                    $sc = $step['code'] ?? '';
                    $r['what'] = 'dieta'; // desde a 25.6 o pedido da Entrada é sempre da dieta (o treino não passa por aprovação)
                }
                $r['built_on'] = $step['done_at'] ?? null;
                $r['built_by'] = $step['assignee'] ?? null;
            } else {
                $cyc = DB::one('SELECT * FROM journey_cycles WHERE user_id = ? AND cycle = ?', [(int) $r['user_id'], (int) $r['cycle']]);
                $price = Plans::priceInfoFor((int) $r['user_id']);
                $now = $price['amount'];
                $prop = isset($cyc['value_proposed']) && $cyc['value_proposed'] !== null ? (float) $cyc['value_proposed'] : null;
                $r['built_on'] = $cyc['value_asked_on'] ?? null;
                $r['built_by'] = ($cyc['value_by'] ?? '') !== '' ? $cyc['value_by'] : null;
                $r['value'] = [
                    'now' => $now, 'table' => $price['planPrice'], 'proposed' => $prop,
                    'pct' => ($now !== null && $now > 0 && $prop !== null) ? round(($prop / $now - 1) * 100) : null,
                    'min' => (int) self::cfg()['raise_min'], 'max' => (int) self::cfg()['raise_max'],
                ];
            }
            $adj = DB::one("SELECT summary, happened_at FROM journey_events WHERE user_id = ? AND cycle = ? AND code = ? AND summary LIKE 'Ajuste pedido%' ORDER BY happened_at DESC, id DESC LIMIT 1", [(int) $r['user_id'], (int) $r['cycle'], $code]);
            $r['adjusted'] = $adj['summary'] ?? null;
        }
        unset($r);
        return $rows;
    }

    /**
     * "Pedir ajuste": o Gabriel não aprovou. A etapa que foi montada (plano, dieta, treino ou dossiê) volta para a pessoa com o recado
     * e prazo de hoje; quando ela concluir de novo, o pedido de aprovação volta para o Gabriel. No valor da renovação, a proposta
     * volta para a equipe com o recado e uma tarefa para enviar o valor novo.
     */
    public static function requestAdjust(int $taskId, string $text, ?int $by): array
    {
        $t = DB::one('SELECT t.*, u.name FROM journey_tasks t JOIN users u ON u.id = t.user_id WHERE t.id = ?', [$taskId]);
        if (!$t || !self::isApproval((string) $t['code'])) {
            return ['err' => 'Pedido de aprovação não encontrado.'];
        }
        if ($t['status'] !== 'pending') {
            return ['err' => 'Este pedido já não está pendente.'];
        }
        $text = mb_substr(trim($text), 0, 200);
        if (mb_strlen($text) < 3) {
            return ['err' => 'Escreva o que precisa ajustar (a pessoa que montou vai ler).'];
        }
        $uid = (int) $t['user_id'];
        $cycle = (int) $t['cycle'];
        if ($t['code'] === 'aprovar_reajuste') {
            try {
                self::upsertCycle($uid, $cycle, ['value_state' => 'adjust', 'value_note' => $text, 'value_decided_on' => today()]);
            } catch (\PDOException $e) {
                error_log('[Jornada] valor: ' . $e->getMessage());
                return ['err' => 'Importe o arquivo database/atualizacao_12_2_aprovacoes.sql no phpMyAdmin e tente de novo.'];
            }
            self::setStatus($taskId, 'skipped', 'Aguardando o ajuste.');
            self::log($uid, $cycle, 'aprovar_reajuste', 'valor', 'Ajuste pedido: ' . $text . ' (o valor proposto voltou para a equipe).', $by);
            self::syncUser($uid);
            return ['ok' => 'Ajuste pedido: a equipe recebeu a tarefa de enviar um valor novo.', 'user_id' => $uid];
        }
        $pu = self::patientRow($uid);
        $steps = self::approvalSteps((string) $t['code'], self::typeOf($pu['jtype'] ?? null));
        $in = implode(',', array_fill(0, count($steps), '?'));
        $step = DB::one("SELECT * FROM journey_tasks WHERE user_id = ? AND cycle = ? AND code IN ($in) AND status = 'done' ORDER BY done_at DESC, id DESC LIMIT 1", array_merge([$uid, $cycle], $steps));
        if (!$step) {
            return ['err' => 'Não achei a etapa que foi montada (' . self::APPROVALS[$t['code']]['what'] . ') deste paciente.'];
        }
        DB::run("UPDATE journey_tasks SET status = 'pending', due_on = ?, note = ?, done_at = NULL, done_by = NULL, updated_at = ? WHERE id = ?", [today(), 'Ajuste pedido: ' . $text, now(), (int) $step['id']]);
        self::setManualDue((int) $step['id'], today()); // o prazo de hoje não volta para o antigo
        self::setStatus($taskId, 'skipped', 'Aguardando o ajuste.');
        self::log($uid, $cycle, (string) $t['code'], 'tarefa', 'Ajuste pedido: ' . $text . ' (' . self::meta((string) $step['code'])[0] . ' voltou para ' . ($step['assignee'] ?: 'a equipe') . ').', $by);
        self::syncUser($uid);
        return ['ok' => 'Ajuste pedido: ' . ($step['assignee'] ?: 'a equipe') . ' recebeu de volta a tarefa "' . self::meta((string) $step['code'])[0] . '".', 'user_id' => $uid];
    }

    // ------------------------------------------------------------------ valor da renovação com aprovação (Atualização 12.2)

    /** As colunas novas do SQL 12.2 existem? (sem elas, a proposta de valor avisa para importar o arquivo) */
    public static function valueReady(): bool
    {
        static $ok = null;
        if ($ok === null) {
            try {
                DB::one('SELECT value_state FROM journey_cycles LIMIT 1');
                $ok = true;
            } catch (\Throwable $e) {
                $ok = false;
            }
        }
        return $ok;
    }

    /** Valor da renovação já aprovado pelo Gabriel neste ciclo, ou null. Alimenta a sugestão do botão Renovar. */
    public static function approvedValue(int $userId): ?array
    {
        if (!self::valueReady()) {
            return null;
        }
        try {
            $cycle = (int) DB::val('SELECT COUNT(*) FROM renewals WHERE user_id = ?', [$userId]);
            $c = DB::one('SELECT value_proposed, value_state, value_decided_on, value_by FROM journey_cycles WHERE user_id = ? AND cycle = ?', [$userId, $cycle]);
        } catch (\Throwable $e) {
            return null;
        }
        if (!$c || ($c['value_state'] ?? null) !== 'approved' || $c['value_proposed'] === null) {
            return null;
        }
        return ['amount' => (float) $c['value_proposed'], 'on' => $c['value_decided_on'], 'by' => $c['value_by']];
    }

    /**
     * Envia o valor da renovação para o Gabriel aprovar antes de oferecer ao paciente.
     * Vale para pacientes ativos com plano pagando em R$. Uma proposta nova substitui a anterior (e pede aprovação de novo).
     */
    public static function proposeValue(int $userId, string $raw, string $byName, ?int $by): array
    {
        $cfg = self::cfg();
        if (empty($cfg['apr']['reajuste'])) {
            return ['err' => 'A aprovação do valor da renovação está desligada em Jornada > Ajustes.'];
        }
        if (!self::valueReady()) {
            return ['err' => 'Importe o arquivo database/atualizacao_12_2_aprovacoes.sql no phpMyAdmin e tente de novo.'];
        }
        $u = self::patientRow($userId);
        if (!$u || $u['status'] !== 'active' || empty($u['plan_id'])) {
            return ['err' => 'O valor da renovação vale para paciente ativo com plano.'];
        }
        $price = Plans::priceInfoFor($userId);
        if ($price['currency'] !== 'BRL') {
            return ['err' => 'A proposta de valor vale para quem paga em reais.'];
        }
        $amount = parse_money($raw);
        if ($amount === null || $amount === false || $amount <= 0) {
            return ['err' => 'Informe o valor proposto em reais (ex.: 450 ou 450,00).'];
        }
        $byName = trim($byName);
        if ($byName !== '' && !self::validTeamName($byName)) {
            return ['err' => 'Escolha quem está propondo na lista da equipe.'];
        }
        $byName = $byName !== '' ? self::teamName($byName) : '';
        $cycle = (int) $u['cyc'];
        self::upsertCycle($userId, $cycle, ['value_proposed' => $amount, 'value_state' => 'waiting', 'value_note' => null, 'value_by' => $byName !== '' ? $byName : null, 'value_asked_on' => today(), 'value_decided_on' => null]);
        // proposta nova: o pedido volta para o Gabriel (mesmo que o anterior já tivesse sido aprovado) e a tarefa de ajustar sai da lista
        DB::run("UPDATE journey_tasks SET status = 'skipped', note = ?, done_at = NULL, done_by = NULL, updated_at = ? WHERE user_id = ? AND cycle = ? AND code IN ('aprovar_reajuste', 'valor_ajustar') AND status IN ('done', 'pending')", ['Valor novo enviado.', now(), $userId, $cycle]);
        $pct = ($price['amount'] !== null && $price['amount'] > 0) ? ' (' . (round(($amount / $price['amount'] - 1) * 100) >= 0 ? '+' : '') . round(($amount / $price['amount'] - 1) * 100) . '% sobre ' . money($price['amount']) . ')' : '';
        self::log($userId, $cycle, 'aprovar_reajuste', 'valor', 'Valor da renovação proposto: ' . money($amount) . $pct . ', esperando o ' . $cfg['who']['aprovar'] . '.' . ($byName !== '' ? ' Proposto por ' . $byName . '.' : ''), $by);
        self::syncUser($userId);
        return ['ok' => 'Valor enviado para o ' . $cfg['who']['aprovar'] . ' aprovar (aba Aprovação da Jornada).', 'user_id' => $userId];
    }

    /** Retira a proposta de valor (quem propôs desistiu). Fica na linha do tempo. */
    public static function withdrawValue(int $userId, ?int $by): array
    {
        if (!self::valueReady()) {
            return ['err' => 'Importe o arquivo database/atualizacao_12_2_aprovacoes.sql no phpMyAdmin e tente de novo.'];
        }
        $u = self::patientRow($userId);
        if (!$u) {
            return ['err' => 'Paciente não encontrado.'];
        }
        $cycle = (int) $u['cyc'];
        $c = DB::one('SELECT value_state FROM journey_cycles WHERE user_id = ? AND cycle = ?', [$userId, $cycle]);
        if (!$c || !in_array($c['value_state'] ?? null, ['waiting', 'adjust', 'approved'], true)) {
            return ['err' => 'Não há proposta de valor para retirar.'];
        }
        self::upsertCycle($userId, $cycle, ['value_proposed' => null, 'value_state' => null, 'value_note' => null, 'value_by' => null, 'value_asked_on' => null, 'value_decided_on' => null]);
        self::log($userId, $cycle, 'aprovar_reajuste', 'valor', 'Proposta de valor da renovação retirada.', $by);
        self::syncUser($userId);
        return ['ok' => 'Proposta de valor retirada.', 'user_id' => $userId];
    }

    // ------------------------------------------------------------------ troca de responsável

    /** O nome é de alguém da equipe? (evita nome inventado em formulário adulterado) */
    private static function validTeamName(string $name): bool
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 40) {
            return false;
        }
        foreach (self::team() as $n) {
            if (mb_strtolower($n) === mb_strtolower($name)) {
                return true;
            }
        }
        return false;
    }

    /** Nome certo como está na equipe (maiúsculas e acentos do cadastro). */
    private static function teamName(string $name): string
    {
        foreach (self::team() as $n) {
            if (mb_strtolower($n) === mb_strtolower(trim($name))) {
                return $n;
            }
        }
        return trim($name);
    }

    /**
     * Passa tarefas pendentes para outra pessoa. $to = nome da equipe, ou '__auto' (volta ao responsável padrão: o sistema decide de novo).
     * Retorna ['ok' => texto, 'n' => quantas] ou ['err' => texto].
     */
    private static function moveTasks(array $rows, string $to, ?int $by): array
    {
        $auto = $to === '__auto';
        if (!$auto && !self::validTeamName($to)) {
            return ['err' => 'Escolha uma pessoa da equipe.'];
        }
        $to = $auto ? '' : self::teamName($to);
        $n = 0;
        $users = [];
        foreach ($rows as $t) {
            if ($t['status'] !== 'pending') {
                continue;
            }
            $from = trim((string) $t['assignee']);
            if (!$auto && mb_strtolower($from) === mb_strtolower($to) && (int) $t['assignee_manual'] === 1) {
                continue;
            }
            if ($auto) {
                DB::run('UPDATE journey_tasks SET assignee_manual = 0, updated_at = ? WHERE id = ?', [now(), (int) $t['id']]);
            } else {
                DB::run('UPDATE journey_tasks SET assignee = ?, assignee_manual = 1, updated_at = ? WHERE id = ?', [$to, now(), (int) $t['id']]);
                self::log((int) $t['user_id'], (int) $t['cycle'], $t['code'], 'tarefa', 'Passada de ' . ($from !== '' ? $from : 'sem responsável') . ' para ' . $to . ': ' . (self::meta((string) $t['code'])[0]), $by);
            }
            $users[(int) $t['user_id']] = true;
            $n++;
        }
        if ($auto) {
            foreach (array_keys($users) as $uid) {
                self::syncUser($uid); // recalcula o responsável padrão
            }
        }
        if ($n === 0) {
            return ['err' => 'Nenhuma tarefa pendente para passar.'];
        }
        $what = $n === 1 ? '1 tarefa' : $n . ' tarefas';
        return ['ok' => $auto ? $what . ($n === 1 ? ' voltou' : ' voltaram') . ' ao responsável padrão.' : $what . ($n === 1 ? ' passou' : ' passaram') . ' para ' . $to . '.', 'n' => $n];
    }

    /** Passa UMA tarefa para outra pessoa (ou '__auto' = voltar ao responsável padrão). */
    public static function reassign(int $taskId, string $to, ?int $by): array
    {
        $t = DB::one('SELECT * FROM journey_tasks WHERE id = ?', [$taskId]);
        if (!$t) {
            return ['err' => 'Tarefa não encontrada.'];
        }
        if ($t['status'] !== 'pending') {
            return ['err' => 'Só dá para passar uma tarefa que ainda está pendente.'];
        }
        return self::moveTasks([$t], $to, $by);
    }

    /** Passa VÁRIAS tarefas escolhidas (caixinhas na lista) para outra pessoa. */
    public static function reassignMany(array $taskIds, string $to, ?int $by): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $taskIds), fn($i) => $i > 0)));
        if (!$ids) {
            return ['err' => 'Marque as tarefas que quer passar.'];
        }
        $rows = DB::all('SELECT * FROM journey_tasks WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ")  AND status = 'pending'", $ids);
        return self::moveTasks($rows, $to, $by);
    }

    /**
     * "Passar as tarefas de X para Y" (folga, férias, saída): todas as pendentes de X (ou só as atrasadas).
     * $from = nome, ou '__none' para as que estão sem responsável.
     */
    public static function passAll(string $from, string $to, bool $onlyLate, ?int $by): array
    {
        $from = trim($from);
        if ($from !== '__none' && $from === '') {
            return ['err' => 'Escolha de quem são as tarefas.'];
        }
        if ($from !== '__none' && mb_strtolower($from) === mb_strtolower(trim($to))) {
            return ['err' => 'Escolha duas pessoas diferentes.'];
        }
        $sql = "SELECT t.* FROM journey_tasks t JOIN users u ON u.id = t.user_id WHERE t.status = 'pending' AND u.role = 'patient'";
        $p = [];
        if ($from === '__none') {
            $sql .= " AND (t.assignee IS NULL OR t.assignee = '')";
        } else {
            $sql .= ' AND t.assignee = ?';
            $p[] = $from;
        }
        if ($onlyLate) {
            $sql .= ' AND t.due_on < ?';
            $p[] = today();
        }
        return self::moveTasks(DB::all($sql, $p), $to, $by);
    }

    /** Plantão da semana: quem recebe as tarefas "de cuidado" dos pacientes sem Responsável. Vazio = ninguém (tarefa sem responsável). */
    public static function setDuty(string $name, ?int $by): array
    {
        $name = trim($name);
        if ($name !== '' && !self::validTeamName($name)) {
            return ['err' => 'Escolha uma pessoa da equipe para o plantão.'];
        }
        $name = $name !== '' ? self::teamName($name) : '';
        Settings::set('journey_duty', $name);
        Settings::set('journey_duty_on', $name !== '' ? today() : '');
        self::sync(true); // as tarefas de cuidado sem Responsável seguem o plantão
        return ['ok' => $name !== '' ? 'Plantão desta semana: ' . $name . '.' : 'Plantão limpo: as tarefas de cuidado sem Responsável ficam sem dono (visíveis para todos).'];
    }

    /** Responsável renomeado em Cadastros: as tarefas abertas e os Ajustes acompanham o nome novo. */
    public static function renamed(string $old, string $new): void
    {
        $old = trim($old);
        $new = trim($new);
        if ($old === '' || $new === '' || $old === $new) {
            return;
        }
        try {
            DB::run('UPDATE journey_tasks SET assignee = ? WHERE assignee = ?', [$new, $old]);
            foreach (['journey_who_dossie', 'journey_who_ultima', 'journey_who_contact', 'journey_who_support', 'journey_who_group', 'journey_who_athlete', 'journey_who_approve', 'journey_who_consult', 'journey_who_plan', 'journey_who_training', 'journey_who_orange', 'journey_who_red', 'journey_duty'] as $k) {
                if (trim((string) Settings::get($k, '')) === $old) {
                    Settings::set($k, $new);
                }
            }
        } catch (\Throwable $e) {
            error_log('[Jornada] renamed: ' . $e->getMessage());
        }
    }

    // ------------------------------------------------------------------ telas

    /** Números do Painel e do selo do menu: tarefas atrasadas e de hoje. Nunca derruba a tela (tabelas ainda não importadas = zeros). */
    public static function attention(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $cache = ['late' => 0, 'today' => 0, 'due' => 0, 'byWho' => [], 'esc' => [1 => 0, 2 => 0, 3 => 0]];
        try {
            self::sync(false);
            $t = today();
            $r = DB::one(
                "SELECT SUM(CASE WHEN due_on < ? THEN 1 ELSE 0 END) AS late, SUM(CASE WHEN due_on = ? THEN 1 ELSE 0 END) AS today
                   FROM journey_tasks WHERE status = 'pending' AND due_on IS NOT NULL",
                [$t, $t]
            ) ?: [];
            $cache['late'] = (int) ($r['late'] ?? 0);
            $cache['today'] = (int) ($r['today'] ?? 0);
            $cache['due'] = $cache['late'] + $cache['today'];
            foreach (self::workload() as $who => $w) {
                if ($w['late'] > 0) {
                    $cache['byWho'][$who] = $w['late'];
                }
            }
            arsort($cache['byWho']);
            // pacientes sem resposta (escalonamento): tarefas dos níveis amarelo, laranja e vermelho que estão abertas
            foreach (DB::all("SELECT t.code FROM journey_tasks t JOIN users u ON u.id = t.user_id WHERE t.status = 'pending' AND u.role = 'patient' AND t.code LIKE 'es%'") as $r) {
                $lvl = JourneyCare::levelOfCode((string) $r['code']);
                if ($lvl > 0) {
                    $cache['esc'][$lvl]++;
                }
            }
        } catch (\Throwable $e) {
            // sem as tabelas da Jornada (SQL 11 não importado): sem alerta
        }
        return $cache;
    }

    /** Quantas tarefas da Jornada foram concluídas hoje (inclui as que fecham sozinhas). Painel Operação. */
    public static function doneToday(): int
    {
        try {
            return (int) DB::val(
                "SELECT COUNT(*) FROM journey_tasks t JOIN users u ON u.id = t.user_id WHERE t.status = 'done' AND u.role = 'patient' AND SUBSTR(t.done_at, 1, 10) = ?",
                [today()]
            );
        } catch (\Throwable $e) {
            return 0; // sem as tabelas da Jornada (SQL 11 não importado)
        }
    }

    /**
     * As tarefas atrasadas ou de hoje que mais urgem (prazo mais antigo primeiro), para a "Central de ações" do painel Operação.
     * Cada linha: user_id, patient, task (título), assignee (responsável ou ''), due_on e days (dias de atraso; 0 = hoje).
     */
    public static function urgent(int $limit = 6): array
    {
        try {
            $rows = DB::all(
                "SELECT t.user_id, t.code, t.assignee, t.due_on, u.name AS patient
                   FROM journey_tasks t JOIN users u ON u.id = t.user_id
                  WHERE t.status = 'pending' AND u.role = 'patient' AND t.due_on IS NOT NULL AND t.due_on <= ?
                  ORDER BY t.due_on ASC, u.name ASC, t.id ASC LIMIT " . max(1, $limit),
                [today()]
            );
        } catch (\Throwable $e) {
            return [];
        }
        $out = [];
        foreach ($rows as $r) {
            $due = substr((string) $r['due_on'], 0, 10);
            $out[] = [
                'user_id' => (int) $r['user_id'], 'patient' => (string) $r['patient'],
                'task' => (string) ((self::meta((string) $r['code'])[0] ?? null) ?: $r['code']),
                'assignee' => trim((string) $r['assignee']), 'due_on' => $due,
                'days' => max(0, (int) round((strtotime(today()) - strtotime($due)) / 86400)),
            ];
        }
        return $out;
    }

    /** Tarefas pendentes com dados do paciente, na ordem do prazo. $who vazio = de todos. */
    public static function pending(string $who = ''): array
    {
        $sql = "SELECT t.*, u.name AS patient, u.phone, u.msg_optin, pl.name AS plan_name
                  FROM journey_tasks t JOIN users u ON u.id = t.user_id LEFT JOIN plans pl ON pl.id = u.plan_id
                 WHERE t.status = 'pending' AND u.role = 'patient'";
        $p = [];
        if ($who === '__none') {
            $sql .= " AND (t.assignee IS NULL OR t.assignee = '')";
        } elseif ($who !== '') {
            $sql .= ' AND t.assignee = ?';
            $p[] = $who;
        }
        return DB::all($sql . ' ORDER BY t.due_on ASC, u.name ASC, t.id ASC', $p);
    }

    /** Quantas tarefas pendentes cada responsável tem (para os atalhos). */
    public static function pendingByWho(): array
    {
        $out = [];
        foreach (DB::all("SELECT COALESCE(NULLIF(t.assignee, ''), '__none') AS who, COUNT(*) AS n FROM journey_tasks t JOIN users u ON u.id = t.user_id WHERE t.status = 'pending' AND u.role = 'patient' GROUP BY 1 ORDER BY 1") as $r) {
            $out[$r['who']] = (int) $r['n'];
        }
        return $out;
    }

    /** Carga de cada pessoa: [nome ou '__none' => ['n' => pendentes, 'late' => atrasadas]]. Quem esquece fica visível. */
    public static function workload(): array
    {
        $out = [];
        foreach (DB::all(
            "SELECT COALESCE(NULLIF(t.assignee, ''), '__none') AS who, COUNT(*) AS n, SUM(CASE WHEN t.due_on < ? THEN 1 ELSE 0 END) AS late
               FROM journey_tasks t JOIN users u ON u.id = t.user_id
              WHERE t.status = 'pending' AND u.role = 'patient' GROUP BY 1 ORDER BY 1",
            [today()]
        ) as $r) {
            $out[$r['who']] = ['n' => (int) $r['n'], 'late' => (int) $r['late']];
        }
        return $out;
    }

    /**
     * Aba "Entrada": pacientes com a Entrada aberta e ainda não concluída (acesso não confirmado), do mais antigo ao mais novo.
     * Cada linha: progresso (feitas de total), próxima tarefa e se alguma está atrasada.
     */
    public static function entries(): array
    {
        [$users, $cycles, $tasks] = self::load(null);
        $rows = [];
        foreach ($users as $u) {
            if ($u['status'] !== 'active') {
                continue;
            }
            $id = (int) $u['id'];
            $cycle = (int) $u['cyc'];
            $cyc = $cycles[$id][$cycle] ?? null;
            if (!$cyc || empty($cyc['entry_on'])) {
                continue;
            }
            $mine = [];
            foreach ($tasks[$id] ?? [] as $t) {
                if ((int) $t['cycle'] === $cycle && in_array($t['code'], self::ENTRY_CODES, true)) {
                    $mine[$t['code']] = $t;
                }
            }
            if (self::entryFinished($mine, self::typeOf($u['jtype'] ?? null))) {
                continue; // Entrada completa (dieta e, se tem, treino)
            }
            $done = 0;
            $total = 0;
            $next = null;
            $late = 0;
            foreach ($mine as $t) {
                if ($t['status'] === 'done') {
                    $done++;
                    $total++;
                } elseif ($t['status'] === 'pending') {
                    $total++;
                    if (substr((string) $t['due_on'], 0, 10) < today()) {
                        $late++;
                    }
                    if ($next === null || (string) $t['due_on'] < (string) $next['due_on']) {
                        $next = $t;
                    }
                }
            }
            $E = substr((string) $cyc['entry_on'], 0, 10);
            $rows[] = [
                'id' => $id, 'name' => $u['name'], 'plan' => $u['plan_name'], 'since' => $E, 'kind' => $cyc['entry_kind'],
                'days' => max(0, -1 * (int) days_until($E)), 'done' => $done, 'total' => $total, 'next' => $next, 'late' => $late,
                'resp' => $u['resp_name'],
            ];
        }
        usort($rows, fn($a, $b) => [$a['since'], $a['name']] <=> [$b['since'], $b['name']]);
        return $rows;
    }

    /**
     * Aba "Modo Babá": pacientes que estão nas 4 semanas de contato na terça e na sexta (ou começam em breve).
     * Cada linha: semana, contatos feitos, próximo contato, quem cuida e nível de atenção (sem resposta).
     */
    public static function babaList(): array
    {
        $cfg = self::cfg();
        $today = today();
        [$users, $cycles, $tasks, , $replies] = self::load(null);
        $rows = [];
        foreach ($users as $u) {
            if ($u['status'] !== 'active') {
                continue;
            }
            $id = (int) $u['id'];
            $cycle = (int) $u['cyc'];
            $cyc = $cycles[$id][$cycle] ?? null;
            if (!$cyc || empty($cyc['entry_on'])) {
                continue;
            }
            $mine = $tasks[$id] ?? [];
            $cur = [];
            foreach ($mine as $t) {
                if ((int) $t['cycle'] === $cycle) {
                    $cur[$t['code']] = $t;
                }
            }
            $pn = JourneyCare::panel($u, $cfg, $cyc, $mine, $cur, $replies[$id] ?? [], $today);
            if (!in_array($pn['baba']['state'], ['soon', 'active'], true)) {
                continue;
            }
            $nextTask = null;
            foreach ($cur as $code => $t) {
                if (JourneyCare::kind((string) $code) === 'bb' && $t['status'] === 'pending' && ($nextTask === null || (string) $t['due_on'] < (string) $nextTask['due_on'])) {
                    $nextTask = $t;
                }
            }
            $rows[] = [
                'id' => $id, 'name' => $u['name'], 'plan' => $u['plan_name'], 'baba' => $pn['baba'], 'silence' => $pn['silence'],
                'checkin' => $pn['checkin']['next'], 'task' => $nextTask,
                'who' => $nextTask['assignee'] ?? self::whoFor('bb1', $u, $cfg),
            ];
        }
        usort($rows, fn($a, $b) => [$a['baba']['start'], $a['name']] <=> [$b['baba']['start'], $b['name']]);
        return $rows;
    }

    /**
     * Aba "Sem resposta": pacientes cujo último contato registrado foi "Sem resposta" (e ninguém registrou que responderam depois).
     * Nível: amarelo (4 dias), laranja (7) e vermelho (14), contados do primeiro "Sem resposta".
     */
    public static function silentList(): array
    {
        $cfg = self::cfg();
        $today = today();
        [$users, , $tasks, , $replies] = self::load(null);
        $rows = [];
        foreach ($users as $u) {
            if ($u['status'] !== 'active') {
                continue;
            }
            $id = (int) $u['id'];
            $mine = $tasks[$id] ?? [];
            $E = JourneyCare::silenceStart($mine, $replies[$id] ?? []);
            if ($E === null) {
                continue;
            }
            $days = max(0, JourneyCare::diff($today, $E));
            $lvl = JourneyCare::level($days);
            $lastAt = null;
            $open = [];
            foreach ($mine as $t) {
                if (JourneyCare::replyOf($t) !== null && !empty($t['done_at']) && ($lastAt === null || (string) $t['done_at'] > $lastAt)) {
                    $lastAt = (string) $t['done_at'];
                }
                if ($t['status'] === 'pending' && JourneyCare::kind((string) $t['code']) === 'es') {
                    $open[] = $t;
                }
            }
            usort($open, fn($a, $b) => JourneyCare::levelOfCode((string) $b['code']) <=> JourneyCare::levelOfCode((string) $a['code']));
            $key = [0 => null, 1 => 'suporte', 2 => 'laranja', 3 => 'vermelho'][$lvl];
            $rows[] = [
                'id' => $id, 'name' => $u['name'], 'plan' => $u['plan_name'], 'phone' => $u['phone'] ?? null, 'since' => $E, 'days' => $days, 'level' => $lvl,
                'who' => $key ? (trim((string) $cfg['who'][$key]) ?: null) : null, 'resp' => $u['resp_name'], 'last' => $lastAt ? substr($lastAt, 0, 10) : null,
                'open' => $open, 'phoneUrl' => !empty($u['phone']) ? wa_phone_url((string) $u['phone']) : null,
            ];
        }
        usort($rows, fn($a, $b) => [$b['days'], $a['name']] <=> [$a['days'], $b['name']]);
        return $rows;
    }

    /** Tudo da Jornada de UM paciente (aba da ficha). */
    public static function forPatient(int $userId): array
    {
        $u = self::patientRow($userId);
        $cfg = self::cfg();
        $cycle = (int) ($u['cyc'] ?? 0);
        $cyc = DB::one('SELECT * FROM journey_cycles WHERE user_id = ? AND cycle = ?', [$userId, $cycle]);
        $held = array_map(fn($r) => (string) $r['held_on'], DB::all('SELECT held_on FROM consultations WHERE user_id = ? AND cycle = ? ORDER BY held_on, id', [$userId, $cycle]));
        $type = self::typeOf($u['jtype'] ?? null);
        $cota = ($u && $u['cota'] !== null && $u['cota'] !== '') ? (int) $u['cota'] : null;
        $withConsults = in_array($type, self::CONSULT_TYPES, true) && $cota !== null && $cota >= 1;
        $R = $u && !empty($u['renewal_date']) ? substr((string) $u['renewal_date'], 0, 10) : null;
        $lc = ($withConsults && $u) ? self::lastConsult($cyc, $R, (int) $u['dur'], $cota, $held) : ['date' => null, 'source' => null];
        $allTasks = DB::all('SELECT * FROM journey_tasks WHERE user_id = ? AND cycle = ? ORDER BY due_on, id', [$userId, $cycle]);
        $tasks = [];
        $careTasks = [];
        $entryByCode = [];
        foreach ($allTasks as $t) {
            if (!self::known((string) $t['code'])) {
                continue; // tarefa de uma regra antiga (ex.: "Agendar a 1ª consulta"): não aparece mais
            }
            if (JourneyCare::isCare((string) $t['code'])) {
                $careTasks[] = $t; // Modo Babá, check-in, rotina, aniversário e escalonamento ficam no painel Acompanhamento
                continue;
            }
            if (in_array($t['code'], self::ENTRY_CODES, true)) {
                $entryByCode[$t['code']] = $t;
            } else {
                $tasks[] = $t;
            }
        }
        $entryTasks = [];
        foreach (self::ENTRY_CODES as $code) {
            if (isset($entryByCode[$code])) {
                $entryTasks[] = $entryByCode[$code];
            }
        }
        $entryDone = count(array_filter($entryTasks, fn($t) => $t['status'] === 'done'));
        $entryTotal = count(array_filter($entryTasks, fn($t) => in_array($t['status'], ['done', 'pending'], true)));
        $respRow = $u && !empty($u['responsible_id']) ? DB::one('SELECT name, active FROM responsibles WHERE id = ?', [(int) $u['responsible_id']]) : null;
        $done = 0;
        $total = 0;
        foreach ($tasks as $t) {
            if ($t['status'] === 'done') {
                $done++;
                $total++;
            } elseif ($t['status'] === 'pending') {
                $total++;
            }
        }
        $price = Plans::priceInfoFor($userId);
        $reajuste = null;
        if ($price['amount'] !== null && $price['planPrice'] !== null && $price['currency'] === 'BRL') {
            $diff = round((float) $price['planPrice'] - (float) $price['amount'], 2);
            $reajuste = [
                'now' => (float) $price['amount'], 'table' => (float) $price['planPrice'], 'diff' => $diff,
                'min' => round((float) $price['amount'] * (1 + $cfg['raise_min'] / 100), 2),
                'max' => round((float) $price['amount'] * (1 + $cfg['raise_max'] / 100), 2),
            ];
        }
        try {
            $nextConsult = $userId > 0 ? self::nextConsult($userId) : null;
        } catch (\Throwable $e) {
            $nextConsult = null;
        }
        $value = [
            'enabled' => !empty($cfg['apr']['reajuste']), 'ready' => self::valueReady(),
            'state' => $cyc['value_state'] ?? null,
            'proposed' => (isset($cyc['value_proposed']) && $cyc['value_proposed'] !== null) ? (float) $cyc['value_proposed'] : null,
            'by' => $cyc['value_by'] ?? null, 'note' => $cyc['value_note'] ?? null,
            'asked_on' => $cyc['value_asked_on'] ?? null, 'decided_on' => $cyc['value_decided_on'] ?? null,
        ];
        $care = null;
        if ($u) {
            $cur = [];
            foreach ($allTasks as $t) {
                $cur[$t['code']] = $t;
            }
            $mineAll = DB::all('SELECT * FROM journey_tasks WHERE user_id = ?', [$userId]);
            $replyEv = array_map(fn($r) => (string) $r['happened_at'], DB::all("SELECT happened_at FROM journey_events WHERE user_id = ? AND kind = 'respondeu'", [$userId]));
            $cu = $u + ['birth_date' => null, 'is_athlete' => 0];
            $care = JourneyCare::panel($cu, $cfg, $cyc ?: null, $mineAll, $cur, $replyEv, today());
            $pend = array_values(array_filter($careTasks, fn($t) => $t['status'] === 'pending'));
            $past = array_values(array_filter($careTasks, fn($t) => $t['status'] !== 'pending' && $t['status'] !== 'prior'));
            usort($past, fn($a, $b) => strcmp((string) $b['due_on'], (string) $a['due_on']));
            $care['is_athlete'] = (int) DB::val('SELECT COALESCE(MAX(is_athlete), 0) FROM athlete_profiles WHERE user_id = ?', [$userId]) === 1;
            $care['tasks'] = $pend;
            $care['past'] = array_slice($past, 0, 8);
            $care['pastMore'] = max(0, count($past) - 8);
        }
        return [
            'care' => $care,
            'value' => $value,
            'nextConsult' => $nextConsult,
            'u' => $u, 'cfg' => $cfg, 'cycle' => $cycle, 'cyc' => $cyc, 'type' => $type, 'typeLabel' => self::TYPES[$type],
            'withConsults' => $withConsults, 'last' => $lc, 'interval' => $u ? self::interval((int) $u['dur'], $cota) : null,
            'tasks' => $tasks, 'done' => $done, 'total' => $total,
            'events' => DB::all('SELECT * FROM journey_events WHERE user_id = ? ORDER BY happened_at DESC, id DESC LIMIT 40', [$userId]),
            'reajuste' => $reajuste, 'heldCount' => count($held), 'cota' => $cota, 'team' => self::team(),
            'entry' => [
                'open' => !empty($cyc['entry_on']), 'on' => $cyc['entry_on'] ?? null, 'kind' => $cyc['entry_kind'] ?? null,
                'first_consult_on' => $cyc['first_consult_on'] ?? null, 'form_on' => $cyc['form_on'] ?? null,
                'tasks' => $entryTasks, 'done' => $entryDone, 'total' => $entryTotal,
                'finished' => self::entryFinished($entryByCode, $type),
                'escalavel' => $type === 'escalavel', 'avulso' => $type === 'avulso', 'hasFirst' => self::hasFirstConsult($type), 'resp' => ($respRow && (int) $respRow['active'] === 1) ? $respRow['name'] : null,
                'respOff' => ($respRow && (int) $respRow['active'] !== 1) ? $respRow['name'] : null,
            ],
        ];
    }
}
