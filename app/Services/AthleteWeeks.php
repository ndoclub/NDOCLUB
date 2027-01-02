<?php
namespace App\Services;

use App\Core\DB;

/**
 * Atletas (Atualização 15): o envio SEMANAL do treino (ou do plano de prova) de cada atleta.
 * É uma rotina da equipe, separada da Jornada do paciente. Só admin; o paciente nunca vê nada disto.
 *
 * Cada atleta (quem tem "É atleta" na ficha) com plano em andamento ganha um registro por semana (segunda a domingo):
 *   pending  = falta montar (coletar os treinos e provas do fim de semana e montar o treino ou o plano de prova)
 *   approval = montado, esperando o aprovador (Gabriel): treino da semana e plano de prova passam por ele
 *   ready    = aprovado (ou sem aprovação): falta enviar ao atleta
 *   sent     = enviado (data e quem enviou ficam guardados)
 *   skipped  = "não precisa esta semana" (viagem, pausa, semana de prova...)
 * O sistema só lembra e registra: NUNCA manda a mensagem. A equipe envia pelo WhatsApp e marca "enviado".
 *
 * Prazo de cada semana = quinta-feira. Passou da quinta sem enviar = "atrasado" (menos quando a lista da semana nasceu depois da quinta).
 */
final class AthleteWeeks
{
    public const KINDS = ['treino' => 'Orientações de treino', 'prova' => 'Plano de prova'];
    public const STATUS = ['pending' => 'Falta montar', 'approval' => 'Aguardando aprovação', 'ready' => 'Falta enviar', 'sent' => 'Enviado', 'skipped' => 'Dispensado'];
    /** Dias depois da segunda-feira em que vence o envio (3 = quinta). */
    public const DUE_AFTER = 3;
    /** Semanas antigas ainda não resolvidas continuam na lista "A fazer" por este tempo (em dias). */
    public const BACKLOG_DAYS = 14;

    // ---------------------------------------------------------------- Banco pronto? Ligado?

    /** A tabela existe? (Só não existe se o SQL da Atualização 15 ainda não foi importado.) */
    public static function ready(): bool
    {
        static $ready = null;
        if ($ready === null) {
            try {
                DB::val('SELECT COUNT(*) FROM athlete_weeks');
                $ready = true;
            } catch (\Throwable $e) {
                $ready = false;
            }
        }
        return $ready;
    }

    public static function enabled(): bool
    {
        return (string) Settings::get('ath_on', '1') !== '0';
    }

    /** O treino da semana ($kind = 'treino') e o plano de prova ($kind = 'prova') passam pela aprovação? Ligado por padrão. */
    public static function needsApproval(string $kind): bool
    {
        return (string) Settings::get('ath_apr_' . $kind, '1') !== '0';
    }

    /** Nome de quem aprova (o mesmo de Jornada > Ajustes > "Quem aprova"; padrão Gabriel). */
    public static function approver(): string
    {
        try {
            $n = trim((string) (Journey::cfg()['who']['aprovar'] ?? ''));
        } catch (\Throwable $e) {
            $n = '';
        }
        return $n !== '' ? $n : 'Gabriel';
    }

    private static function sameName(?string $a, ?string $b): bool
    {
        $a = mb_strtolower(trim((string) $a));
        return $a !== '' && $a === mb_strtolower(trim((string) $b));
    }

    // ---------------------------------------------------------------- Datas

    /** Segunda-feira da semana de $date (padrão: hoje). */
    public static function weekStart(?string $date = null): string
    {
        $ts = strtotime(($date ?: today()) . ' 12:00:00');
        return date('Y-m-d', strtotime('-' . ((int) date('N', $ts) - 1) . ' day', $ts));
    }

    public static function addDays(string $date, int $n): string
    {
        return date('Y-m-d', strtotime($date . ' 12:00:00 ' . ($n >= 0 ? '+' : '') . $n . ' day'));
    }

    /** Prazo do envio da semana que começa em $ws (a quinta-feira). */
    public static function dueOn(string $ws): string
    {
        return self::addDays($ws, self::DUE_AFTER);
    }

    /** "07/12 a 13/12" (ou com o ano, se for outro). */
    public static function weekLabel(string $ws): string
    {
        $we = self::addDays($ws, 6);
        return date('d/m', strtotime($ws)) . ' a ' . date('d/m', strtotime($we)) . (substr($ws, 0, 4) !== date('Y') ? '/' . substr($we, 0, 4) : '');
    }

    // ---------------------------------------------------------------- Quem entra

    /** Primeira semana de um paciente que ainda está na Entrada (plano não liberado): fica de fora até liberar o plano. */
    private static function waitingRelease(int $userId): bool
    {
        try {
            $cycle = (int) DB::val('SELECT COUNT(*) FROM renewals WHERE user_id = ?', [$userId]);
            $cyc = DB::one('SELECT entry_on FROM journey_cycles WHERE user_id = ? AND cycle = ?', [$userId, $cycle]);
            if (!$cyc || empty($cyc['entry_on'])) {
                return false;
            }
            return (int) DB::val("SELECT COUNT(*) FROM journey_tasks WHERE user_id = ? AND cycle = ? AND code IN ('entrada_liberar', 'treino_liberar') AND status = 'done'", [$userId, $cycle]) === 0;
        } catch (\Throwable $e) {
            return false; // Jornada não instalada: sem Entrada
        }
    }

    /**
     * Cria o registro da semana atual para cada atleta com plano em andamento que ainda não tem. Uma vez por dia
     * (ou na hora, com $force, quando alguém abre a tela de Atletas). Nunca cria semanas passadas.
     */
    public static function sync(bool $force = false): void
    {
        static $running = false;
        if ($running || !self::ready() || !self::enabled()) {
            return;
        }
        if (!$force && Settings::get('ath_synced_on') === today()) {
            return;
        }
        $running = true;
        try {
            $ws = self::weekStart();
            $we = self::addDays($ws, 6);
            $rows = DB::all(
                "SELECT u.id, u.renewal_date, pl.duration_days AS dur
                   FROM users u
                   JOIN athlete_profiles ap ON ap.user_id = u.id AND ap.is_athlete = 1
                   LEFT JOIN plans pl ON pl.id = u.plan_id
                  WHERE u.role = 'patient' AND u.status = 'active' AND u.plan_id IS NOT NULL AND u.renewal_date IS NOT NULL AND u.renewal_date >= ?
                    AND NOT EXISTS (SELECT 1 FROM athlete_weeks w WHERE w.user_id = u.id AND w.week_start = ?)",
                [today(), $ws]
            );
            foreach ($rows as $r) {
                $start = self::addDays(substr((string) $r['renewal_date'], 0, 10), -(int) ($r['dur'] ?? 0));
                if ($start > $we || self::waitingRelease((int) $r['id'])) {
                    continue; // o plano ainda não começou, ou a Entrada não liberou o plano
                }
                try {
                    DB::run("INSERT INTO athlete_weeks (user_id, week_start, status, created_at) VALUES (?, ?, 'pending', ?)", [(int) $r['id'], $ws, now()]);
                } catch (\PDOException $e) {
                    // outra aba criou na mesma hora: tudo certo
                }
            }
            Settings::set('ath_synced_on', today());
        } finally {
            $running = false;
        }
    }

    // ---------------------------------------------------------------- Listas

    /** Trecho de SQL: o atleta continua valendo (ativo, com plano em andamento). Usa os aliases u e ap. */
    private static function stillSql(): string
    {
        return " AND u.role = 'patient' AND u.status = 'active' AND ap.is_athlete = 1 AND u.renewal_date IS NOT NULL AND u.renewal_date >= '" . today() . "'";
    }

    private static function baseSelect(): string
    {
        return "SELECT w.*, u.name AS patient, u.phone, u.responsible_id, pl.name AS plan_name, ap.event_name, ap.event_date, ap.has_coach, ap.coach_name, r.name AS responsible_name
                  FROM athlete_weeks w
                  JOIN users u ON u.id = w.user_id
                  JOIN athlete_profiles ap ON ap.user_id = u.id
                  LEFT JOIN plans pl ON pl.id = u.plan_id
                  LEFT JOIN responsibles r ON r.id = u.responsible_id";
    }

    /** Junta modalidades, prazo, atraso e a próxima prova a cada linha. */
    private static function decorate(array $rows): array
    {
        $sports = Athletes::namesFor(array_map(fn($r) => (int) $r['user_id'], $rows));
        $t = today();
        foreach ($rows as &$r) {
            $ws = substr((string) $r['week_start'], 0, 10);
            $r['week_start'] = $ws;
            $r['due'] = self::dueOn($ws);
            $open = in_array($r['status'], ['pending', 'approval', 'ready'], true);
            $dd = (int) days_until($r['due']);
            // A lista que nasceu DEPOIS da quinta (o primeiro dia de uso do sistema, ou um atleta que entrou na sexta) não nasce atrasada:
            // ninguém teve a chance de ver o item antes do prazo.
            $r['born_late'] = !empty($r['created_at']) && substr((string) $r['created_at'], 0, 10) > $r['due'];
            $r['past_due'] = $open && $dd < 0;
            $r['late'] = $r['past_due'] && !$r['born_late'];
            $r['late_days'] = $r['late'] ? -$dd : 0;
            $r['due_today'] = $open && $dd === 0;
            $r['current_week'] = $ws === self::weekStart();
            $r['sports'] = $sports[(int) $r['user_id']] ?? [];
            $r['race_days'] = (!empty($r['event_date']) && substr((string) $r['event_date'], 0, 10) >= $t) ? (int) days_until(substr((string) $r['event_date'], 0, 10)) : null;
            $r['sent_late'] = $r['status'] === 'sent' && !$r['born_late'] && !empty($r['sent_on']) && substr((string) $r['sent_on'], 0, 10) > $r['due'];
        }
        unset($r);
        return $rows;
    }

    /** "A fazer": falta montar e falta enviar, da semana atual e das semanas recentes que ficaram para trás. */
    public static function todo(): array
    {
        if (!self::ready()) {
            return [];
        }
        $rows = DB::all(
            self::baseSelect() . " WHERE w.status IN ('pending', 'ready') AND w.week_start >= ?" . self::stillSql() . ' ORDER BY w.week_start ASC, u.name ASC',
            [self::addDays(self::weekStart(), -self::BACKLOG_DAYS)]
        );
        return self::decorate($rows);
    }

    /** Aguardando a aprovação do Gabriel (qualquer semana recente). */
    public static function approvals(): array
    {
        if (!self::ready()) {
            return [];
        }
        $rows = DB::all(
            self::baseSelect() . " WHERE w.status = 'approval' AND w.week_start >= ?" . self::stillSql() . ' ORDER BY w.week_start ASC, u.name ASC',
            [self::addDays(self::weekStart(), -self::BACKLOG_DAYS)]
        );
        return self::decorate($rows);
    }

    /** Todos os registros de uma semana, para conferir quem já recebeu. $filter: all | sent | open | skipped. */
    public static function week(string $ws, string $filter = 'all'): array
    {
        if (!self::ready()) {
            return [];
        }
        $cond = ['all' => '', 'sent' => " AND w.status = 'sent'", 'open' => " AND w.status IN ('pending', 'approval', 'ready')", 'skipped' => " AND w.status = 'skipped'"][$filter] ?? '';
        $rows = DB::all(self::baseSelect() . ' WHERE w.week_start = ?' . $cond . ' ORDER BY u.name ASC', [$ws]);
        $order = ['pending' => 0, 'approval' => 1, 'ready' => 2, 'sent' => 3, 'skipped' => 4];
        usort($rows, fn($a, $b) => ($order[$a['status']] <=> $order[$b['status']]) ?: strcasecmp((string) $a['patient'], (string) $b['patient']));
        return self::decorate($rows);
    }

    /** Totais da semana por situação (todas as situações, para os números do topo). */
    public static function weekCounts(string $ws): array
    {
        $out = ['all' => 0, 'sent' => 0, 'open' => 0, 'skipped' => 0];
        if (!self::ready()) {
            return $out;
        }
        foreach (DB::all('SELECT status, COUNT(*) AS n FROM athlete_weeks WHERE week_start = ? GROUP BY status', [$ws]) as $r) {
            $n = (int) $r['n'];
            $out['all'] += $n;
            $k = $r['status'] === 'sent' ? 'sent' : ($r['status'] === 'skipped' ? 'skipped' : 'open');
            $out[$k] += $n;
        }
        return $out;
    }

    /** Números para o menu e o Painel (zeros se o SQL ainda não foi importado ou a rotina está desligada). */
    public static function attention(): array
    {
        static $cache = [];
        $key = today();
        if (isset($cache[$key])) {
            return $cache[$key];
        }
        $zero = ['pending' => 0, 'approval' => 0, 'ready' => 0, 'late' => 0, 'today' => 0, 'badge' => 0, 'total' => 0];
        if (!self::ready() || !self::enabled()) {
            return $cache[$key] = $zero;
        }
        self::sync();
        $out = $zero;
        foreach (array_merge(self::todo(), self::approvals()) as $r) {
            $out[$r['status']]++;
            $out['total']++;
            if ($r['late']) {
                $out['late']++;
            } elseif ($r['due_today']) {
                $out['today']++;
            }
            // o selo do menu conta cada item uma vez só: passou do prazo, vence hoje ou espera a aprovação
            if ($r['late'] || $r['due_today'] || $r['status'] === 'approval') {
                $out['badge']++;
            }
        }
        return $cache[$key] = $out;
    }

    public static function find(int $id): ?array
    {
        $r = DB::one(self::baseSelect() . ' WHERE w.id = ?', [$id]);
        return $r ? self::decorate([$r])[0] : null;
    }

    /** O registro da semana atual de um paciente (para a ficha), ou null. */
    public static function currentFor(int $userId): ?array
    {
        if (!self::ready()) {
            return null;
        }
        $r = DB::one(self::baseSelect() . ' WHERE w.user_id = ? AND w.week_start = ?', [$userId, self::weekStart()]);
        return $r ? self::decorate([$r])[0] : null;
    }

    /** Últimas semanas de um paciente (para a ficha). */
    public static function historyFor(int $userId, int $limit = 6): array
    {
        if (!self::ready()) {
            return [];
        }
        return self::decorate(DB::all(self::baseSelect() . ' WHERE w.user_id = ? ORDER BY w.week_start DESC LIMIT ' . (int) $limit, [$userId]));
    }

    // ---------------------------------------------------------------- Ações

    private static function clean(string $s, int $max): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', $s)), 0, $max);
    }

    private static function touch(int $id, array $set): void
    {
        $cols = [];
        $vals = [];
        foreach ($set as $k => $v) {
            $cols[] = $k . ' = ?';
            $vals[] = $v;
        }
        $cols[] = 'updated_at = ?';
        $vals[] = now();
        $vals[] = $id;
        DB::run('UPDATE athlete_weeks SET ' . implode(', ', $cols) . ' WHERE id = ?', $vals);
    }

    /** "Montei": escolhe o que foi (treino da semana ou plano de prova). Vai para a aprovação, ou direto para "falta enviar". */
    public static function build(int $id, string $kind, string $by, string $note): array
    {
        $w = self::find($id);
        if (!$w) {
            return ['err' => 'Registro não encontrado.'];
        }
        if ($w['status'] !== 'pending') {
            return ['err' => 'Este item já foi montado.'];
        }
        if (!isset(self::KINDS[$kind])) {
            return ['err' => 'Escolha o que foi montado: orientações de treino ou plano de prova.'];
        }
        $by = self::clean($by, 80);
        $note = self::clean($note, 200);
        $direct = !self::needsApproval($kind) || self::sameName($by, self::approver());
        self::touch($id, ['kind' => $kind, 'status' => $direct ? 'ready' : 'approval', 'built_on' => today(), 'built_by' => $by !== '' ? $by : null, 'note' => $note !== '' ? $note : null, 'approved_on' => null, 'approved_by' => null]);
        $what = mb_strtolower(self::KINDS[$kind]);
        if ($direct) {
            return ['ok' => ucfirst($what) . ' montado. Já pode enviar ao atleta.' . (self::needsApproval($kind) ? ' (Como foi ' . self::approver() . ' quem montou, não precisa de aprovação.)' : ''), 'detail' => $what . ' montado, sem aprovação', 'user_id' => (int) $w['user_id'], 'status' => 'ready'];
        }
        return ['ok' => ucfirst($what) . ' enviado para ' . self::approver() . ' aprovar (aba Aprovação).', 'detail' => $what . ' montado, esperando ' . self::approver(), 'user_id' => (int) $w['user_id'], 'status' => 'approval'];
    }

    public static function approve(int $id, ?int $adminId): array
    {
        $w = self::find($id);
        if (!$w || $w['status'] !== 'approval') {
            return ['err' => 'Este item não está esperando aprovação.'];
        }
        self::touch($id, ['status' => 'ready', 'approved_on' => today(), 'approved_by' => $adminId]);
        return ['ok' => 'Aprovado. Já pode enviar ao atleta.', 'detail' => mb_strtolower(self::KINDS[$w['kind']] ?? 'item') . ' aprovado', 'user_id' => (int) $w['user_id']];
    }

    /** Devolve para quem montou, com o recado (o texto é obrigatório). */
    public static function requestAdjust(int $id, string $text): array
    {
        $w = self::find($id);
        if (!$w || $w['status'] !== 'approval') {
            return ['err' => 'Este item não está esperando aprovação.'];
        }
        $text = self::clean($text, 200);
        if ($text === '') {
            return ['err' => 'Escreva o que precisa ajustar.'];
        }
        self::touch($id, ['status' => 'pending', 'adjust_note' => $text, 'approved_on' => null, 'approved_by' => null]);
        return ['ok' => 'Pedido de ajuste enviado. O item voltou para "Falta montar".', 'detail' => 'ajuste pedido: ' . $text, 'user_id' => (int) $w['user_id']];
    }

    /** "Enviei": a data não pode ser futura nem anterior à semana. */
    public static function send(int $id, string $date, string $by): array
    {
        $w = self::find($id);
        if (!$w || $w['status'] !== 'ready') {
            return ['err' => 'Este item ainda não está pronto para enviar (monte e, se for o caso, espere a aprovação).'];
        }
        $date = trim($date) !== '' ? trim($date) : today();
        if (!Payments::validDate($date) || $date > today() || $date < $w['week_start']) {
            return ['err' => 'Informe o dia em que enviou (de ' . fmt_date($w['week_start']) . ' até hoje).'];
        }
        $by = self::clean($by, 80);
        self::touch($id, ['status' => 'sent', 'sent_on' => $date, 'sent_by' => $by !== '' ? $by : null]);
        return ['ok' => 'Marcado como enviado em ' . fmt_date($date) . '.', 'detail' => mb_strtolower(self::KINDS[$w['kind']] ?? 'item') . ' enviado em ' . fmt_date($date), 'user_id' => (int) $w['user_id']];
    }

    /** Marcou "enviado" por engano: volta para "falta enviar". */
    public static function unsend(int $id): array
    {
        $w = self::find($id);
        if (!$w || $w['status'] !== 'sent') {
            return ['err' => 'Este item não está marcado como enviado.'];
        }
        self::touch($id, ['status' => 'ready', 'sent_on' => null, 'sent_by' => null]);
        return ['ok' => 'Voltou para "Falta enviar".', 'detail' => 'envio desfeito', 'user_id' => (int) $w['user_id']];
    }

    /** "Não precisa esta semana" (viagem, pausa...). O motivo é opcional. */
    public static function skip(int $id, string $reason): array
    {
        $w = self::find($id);
        if (!$w || !in_array($w['status'], ['pending', 'approval', 'ready'], true)) {
            return ['err' => 'Este item não pode ser dispensado agora.'];
        }
        $reason = self::clean($reason, 200);
        self::touch($id, ['status' => 'skipped', 'note' => $reason !== '' ? $reason : $w['note']]);
        return ['ok' => 'Dispensado nesta semana.', 'detail' => 'dispensado' . ($reason !== '' ? ': ' . $reason : ''), 'user_id' => (int) $w['user_id']];
    }

    public static function reopen(int $id): array
    {
        $w = self::find($id);
        if (!$w || $w['status'] !== 'skipped') {
            return ['err' => 'Este item não está dispensado.'];
        }
        self::touch($id, ['status' => 'pending']);
        return ['ok' => 'Voltou para "Falta montar".', 'detail' => 'reaberto', 'user_id' => (int) $w['user_id']];
    }

    /** Ajustes: liga/desliga a rotina e a aprovação de cada tipo. */
    public static function saveSettings(bool $on, bool $aprTreino, bool $aprProva): void
    {
        Settings::set('ath_on', $on ? '1' : '0');
        Settings::set('ath_apr_treino', $aprTreino ? '1' : '0');
        Settings::set('ath_apr_prova', $aprProva ? '1' : '0');
    }
}
