<?php
namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Upload;

/**
 * Contas a pagar (Atualização 14): o que o negócio precisa pagar, quando vence e o que já foi pago.
 * Só admin. O paciente nunca vê nada disso (não há tela, rota nem dado dela no app do paciente).
 *
 *  - bills            : cada conta (uma por vencimento).
 *  - bill_series      : "repete todo mês". O sistema cria as contas dos próximos meses sozinho (janela curta).
 *  - expense_categories: tipos de despesa; "sensível" = só quem tem permissão enxerga (ex.: Equipe e PJs).
 *
 * Valores só em reais (R$). Limite por conta: R$ 99.999,99 (o mesmo do Financeiro).
 */
final class Bills
{
    /** Contas que repetem: cria as vencidas há até 35 dias e as dos próximos 62 dias. */
    public const SYNC_PAST_DAYS = 35;
    public const SYNC_AHEAD_DAYS = 62;
    public const MAX_MONTHS = 120;
    private const DUP_CATEGORY = 'Já existe uma categoria com esse nome.';

    // ---------------------------------------------------------------- Banco pronto?

    /**
     * As tabelas do Contas a pagar existem? (Só não existem se o arquivo SQL da Atualização 14 ainda não foi importado.)
     * Assim o resto do painel continua funcionando mesmo se esse passo for esquecido.
     */
    public static function ready(): bool
    {
        static $ready = null;
        if ($ready === null) {
            try {
                DB::val('SELECT COUNT(*) FROM expense_categories');
                DB::val('SELECT COUNT(*) FROM bills');
                DB::val('SELECT COUNT(*) FROM bill_series');
                $ready = true;
            } catch (\Throwable $e) {
                $ready = false;
            }
        }
        return $ready;
    }

    // ---------------------------------------------------------------- Permissão

    /**
     * Quem enxerga as categorias marcadas como sensíveis (ex.: "Equipe e PJs").
     * Hoje só o administrador. A Equipe e os perfis (Atualização 10) mudam apenas esta regra.
     */
    public static function sensitiveVisible(): bool
    {
        return Auth::canPayables();
    }

    /** Trecho de SQL que esconde as categorias sensíveis de quem não pode vê-las ("c" = expense_categories). */
    private static function visSql(): string
    {
        return self::sensitiveVisible() ? '' : ' AND c.restricted = 0';
    }

    // ---------------------------------------------------------------- Categorias

    /** Todas as categorias (para a tela de categorias). */
    public static function categories(bool $includeInactive = true): array
    {
        $sql = 'SELECT c.*, (SELECT COUNT(*) FROM bills b WHERE b.category_id = c.id) AS n_bills
                  FROM expense_categories c WHERE 1 = 1' . self::visSql() . ($includeInactive ? '' : ' AND c.active = 1') . '
                 ORDER BY c.active DESC, c.sort_order ASC, c.name ASC';
        return DB::all($sql);
    }

    /** Categorias para escolher em formulário (ativas; mais a atual, se já estiver inativa). */
    public static function categoryOptions(?int $include = null): array
    {
        return DB::all(
            'SELECT c.* FROM expense_categories c WHERE (c.active = 1 OR c.id = ?)' . self::visSql() . ' ORDER BY c.sort_order ASC, c.name ASC',
            [(int) $include]
        );
    }

    public static function category(int $id): ?array
    {
        return DB::one('SELECT c.* FROM expense_categories c WHERE c.id = ?' . self::visSql(), [$id]);
    }

    /** Cria uma categoria. Retorna a mensagem de erro, ou null se deu certo. */
    public static function createCategory(string $name, bool $sensitive, ?int &$newId = null): ?string
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));
        $err = self::checkCategoryName($name, 0);
        if ($err) {
            return $err;
        }
        $order = (int) DB::val('SELECT COALESCE(MAX(sort_order), 0) FROM expense_categories') + 1;
        try {
            $newId = DB::insert(
                'INSERT INTO expense_categories (name, restricted, active, sort_order) VALUES (?, ?, 1, ?)',
                [$name, $sensitive ? 1 : 0, $order]
            );
        } catch (\PDOException $e) {
            return self::DUP_CATEGORY; // o banco também barra nome repetido (o MySQL ignora acento: "Anuncios" = "Anúncios")
        }
        return null;
    }

    /** Renomeia e/ou muda "sensível" e "ativa". As categorias nunca são apagadas (as contas antigas continuam ligadas a elas). */
    public static function updateCategory(int $id, string $name, bool $sensitive, bool $active): ?string
    {
        if (!self::category($id)) {
            return 'Categoria não encontrada.';
        }
        $name = trim(preg_replace('/\s+/', ' ', $name));
        $err = self::checkCategoryName($name, $id);
        if ($err) {
            return $err;
        }
        try {
            DB::run('UPDATE expense_categories SET name = ?, restricted = ?, active = ? WHERE id = ?', [$name, $sensitive ? 1 : 0, $active ? 1 : 0, $id]);
        } catch (\PDOException $e) {
            return self::DUP_CATEGORY;
        }
        return null;
    }

    private static function checkCategoryName(string $name, int $selfId): ?string
    {
        $len = mb_strlen($name);
        if ($len < 2 || $len > 60) {
            return 'Escreva o nome da categoria (de 2 a 60 letras).';
        }
        // Compara em PHP (maiúscula/minúscula não importa, com acento também). São poucas categorias.
        foreach (DB::all('SELECT name FROM expense_categories WHERE id <> ?', [$selfId]) as $r) {
            if (mb_strtolower((string) $r['name'], 'UTF-8') === mb_strtolower($name, 'UTF-8')) {
                return self::DUP_CATEGORY;
            }
        }
        return null;
    }

    // ---------------------------------------------------------------- Validação

    /** "AAAA-MM-DD" válida (ano 2020 a 2100) ou null. */
    public static function validDate(?string $s): ?string
    {
        $s = trim((string) $s);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) {
            return null;
        }
        if ((int) $m[1] < 2020 || (int) $m[1] > 2100 || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }
        return $s;
    }

    /**
     * Confere os campos de uma conta. Retorna [erro|null, dados].
     * $current = a conta já existente (na edição); a categoria atual continua valendo mesmo se estiver inativa.
     */
    public static function validate(array $in, ?array $current = null): array
    {
        $desc = trim(preg_replace('/\s+/', ' ', (string) ($in['description'] ?? '')));
        if (mb_strlen($desc) < 2 || mb_strlen($desc) > 120) {
            return ['Escreva o que é a conta (de 2 a 120 letras). Exemplo: Aluguel da sala.', []];
        }
        $catId = (int) ($in['category_id'] ?? 0);
        $cat = $catId > 0 ? self::category($catId) : null;
        if (!$cat || ((int) $cat['active'] === 0 && (int) ($current['category_id'] ?? 0) !== $catId)) {
            return ['Escolha uma categoria.', []];
        }
        $payee = trim((string) ($in['payee'] ?? ''));
        if (mb_strlen($payee) > 120) {
            return ['O nome de quem recebe tem no máximo 120 letras.', []];
        }
        $amount = parse_money((string) ($in['amount'] ?? ''));
        if ($amount === false || $amount === null || $amount <= 0) {
            return ['Informe o valor da conta em reais, por exemplo 1.250,00 (até R$ 99.999,99).', []];
        }
        $due = self::validDate($in['due_on'] ?? null);
        if (!$due) {
            return ['Informe a data de vencimento.', []];
        }
        $notes = trim((string) ($in['notes'] ?? ''));
        if (mb_strlen($notes) > 300) {
            return ['A observação tem no máximo 300 letras.', []];
        }
        return [null, [
            'description' => $desc,
            'category_id' => $catId,
            'payee' => $payee !== '' ? $payee : null,
            'amount' => $amount,
            'due_on' => $due,
            'notes' => $notes !== '' ? $notes : null,
        ]];
    }

    // ---------------------------------------------------------------- Contas

    private static function selectSql(): string
    {
        return "SELECT b.*, c.name AS category_name, c.restricted AS category_restricted, s.active AS series_active, s.months AS series_months
                  FROM bills b
                  JOIN expense_categories c ON c.id = b.category_id
                  LEFT JOIN bill_series s ON s.id = b.series_id ";
    }

    public static function find(int $id): ?array
    {
        $row = DB::one(self::selectSql() . 'WHERE b.id = ?' . self::visSql(), [$id]);
        return $row ? self::decorate($row) : null;
    }

    /** Acrescenta "dias de atraso" e o texto de situação. */
    private static function decorate(array $b): array
    {
        $b['amount'] = (float) $b['amount'];
        $b['days'] = null; // negativo = atrasada; 0 = hoje; positivo = falta
        if ($b['status'] === 'pending') {
            $b['days'] = (int) round((strtotime($b['due_on']) - strtotime(today())) / 86400);
        }
        $b['is_late'] = $b['status'] === 'pending' && $b['days'] < 0;
        return $b;
    }

    /**
     * Lista de contas.
     *  $filter: open (em aberto, todas as datas) | month (todas do mês, sem as canceladas) | paid (pagas no mês) | canceled (canceladas do mês)
     */
    public static function list(string $ym, string $filter = 'open', int $categoryId = 0, string $q = ''): array
    {
        self::sync();
        $first = $ym . '-01';
        $next = date('Y-m-d', strtotime($first . ' +1 month'));
        $where = '1 = 1';
        $p = [];
        switch ($filter) {
            case 'month':
                $where = "b.status <> 'canceled' AND b.due_on >= ? AND b.due_on < ?";
                $p = [$first, $next];
                break;
            case 'paid':
                $where = "b.status = 'paid' AND b.paid_on >= ? AND b.paid_on < ?";
                $p = [$first, $next];
                break;
            case 'canceled':
                $where = "b.status = 'canceled' AND b.due_on >= ? AND b.due_on < ?";
                $p = [$first, $next];
                break;
            default: // open
                $where = "b.status = 'pending'";
        }
        if ($categoryId > 0) {
            $where .= ' AND b.category_id = ?';
            $p[] = $categoryId;
        }
        $q = trim($q);
        if ($q !== '') {
            // "!" é o caractere de escape do LIKE (funciona igual no MySQL e no SQLite)
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($q, 0, 60)) . '%';
            $where .= " AND (b.description LIKE ? ESCAPE '!' OR b.payee LIKE ? ESCAPE '!')";
            array_push($p, $like, $like);
        }
        $order = $filter === 'paid' ? 'b.paid_on DESC, b.id DESC' : 'b.due_on ASC, b.id ASC';
        $rows = DB::all(self::selectSql() . 'WHERE ' . $where . self::visSql() . ' ORDER BY ' . $order, $p);
        return array_map([self::class, 'decorate'], $rows);
    }

    /** Agrupa as contas em aberto por situação (para a tela "Em aberto"). */
    public static function groupOpen(array $rows): array
    {
        $g = ['late' => [], 'today' => [], 'week' => [], 'later' => []];
        foreach ($rows as $b) {
            if ($b['days'] < 0) {
                $g['late'][] = $b;
            } elseif ($b['days'] === 0) {
                $g['today'][] = $b;
            } elseif ($b['days'] <= 7) {
                $g['week'][] = $b;
            } else {
                $g['later'][] = $b;
            }
        }
        return $g;
    }

    /** Cartões da tela: atrasadas, próximos 7 dias (geral) e o resumo do mês escolhido. */
    public static function summary(string $ym): array
    {
        self::sync();
        $first = $ym . '-01';
        $next = date('Y-m-d', strtotime($first . ' +1 month'));
        $vis = self::visSql();
        $join = 'FROM bills b JOIN expense_categories c ON c.id = b.category_id WHERE ';
        $row = static function (string $cond, array $p) use ($join, $vis): array {
            $r = DB::one('SELECT COUNT(*) AS n, COALESCE(SUM(b.amount), 0) AS t ' . $join . $cond . $vis, $p) ?? ['n' => 0, 't' => 0];
            return ['n' => (int) $r['n'], 't' => (float) $r['t']];
        };
        $paid = DB::one(
            "SELECT COUNT(*) AS n, COALESCE(SUM(b.paid_amount), 0) AS t " . $join . "b.status = 'paid' AND b.paid_on >= ? AND b.paid_on < ?" . $vis,
            [$first, $next]
        ) ?? ['n' => 0, 't' => 0];
        return [
            'late' => $row("b.status = 'pending' AND b.due_on < ?", [today()]),
            'week' => $row("b.status = 'pending' AND b.due_on >= ? AND b.due_on <= ?", [today(), date('Y-m-d', strtotime('+7 days'))]),
            'month_open' => $row("b.status = 'pending' AND b.due_on >= ? AND b.due_on < ?", [$first, $next]),
            'month_paid' => ['n' => (int) $paid['n'], 't' => (float) $paid['t']],
        ];
    }

    /**
     * Para o selo do menu e a faixa do Painel Operação: contas atrasadas, de hoje e dos próximos 7 dias.
     * Guardado em memória durante o pedido (e só considera categorias que a pessoa pode ver).
     */
    public static function attention(): array
    {
        static $cache = [];
        $key = today() . (self::sensitiveVisible() ? ':s' : ':n');
        if (isset($cache[$key])) {
            return $cache[$key];
        }
        if (!self::ready()) {
            return ['late' => 0, 'late_t' => 0.0, 'today' => 0, 'today_t' => 0.0, 'week' => 0, 'week_t' => 0.0, 'badge' => 0];
        }
        self::sync();
        $r = DB::all(
            "SELECT b.due_on, b.amount FROM bills b JOIN expense_categories c ON c.id = b.category_id
              WHERE b.status = 'pending' AND b.due_on <= ?" . self::visSql(),
            [date('Y-m-d', strtotime('+7 days'))]
        );
        $out = ['late' => 0, 'late_t' => 0.0, 'today' => 0, 'today_t' => 0.0, 'week' => 0, 'week_t' => 0.0];
        $t = today();
        foreach ($r as $b) {
            $k = $b['due_on'] < $t ? 'late' : ($b['due_on'] === $t ? 'today' : 'week');
            $out[$k]++;
            $out[$k . '_t'] += (float) $b['amount'];
        }
        $out['badge'] = $out['late'] + $out['today'];
        return $cache[$key] = $out;
    }

    // ---------------------------------------------------------------- Criar, editar, pagar...

    /** Cria uma conta avulsa. Retorna o id. $d vem de validate(). */
    public static function create(array $d, ?int $adminId): int
    {
        return DB::insert(
            'INSERT INTO bills (description, category_id, payee, amount, due_on, status, notes, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, \'pending\', ?, ?, ?)',
            [$d['description'], $d['category_id'], $d['payee'], $d['amount'], $d['due_on'], $d['notes'], $adminId, now()]
        );
    }

    /**
     * Edita uma conta. Em aberto: tudo pode mudar. Paga: valor e vencimento ficam travados (para não bagunçar o que já foi pago;
     * desfaça o pagamento para mudar). Cancelada: não edita (reative antes).
     */
    public static function update(int $id, array $d): ?string
    {
        $b = self::find($id);
        if (!$b) {
            return 'Conta não encontrada.';
        }
        if ($b['status'] === 'canceled') {
            return 'Esta conta está cancelada. Reative-a para poder editar.';
        }
        if ($b['status'] === 'paid') {
            DB::run(
                'UPDATE bills SET description = ?, category_id = ?, payee = ?, notes = ?, updated_at = ? WHERE id = ?',
                [$d['description'], $d['category_id'], $d['payee'], $d['notes'], now(), $id]
            );
            return null;
        }
        DB::run(
            'UPDATE bills SET description = ?, category_id = ?, payee = ?, amount = ?, due_on = ?, notes = ?, updated_at = ? WHERE id = ?',
            [$d['description'], $d['category_id'], $d['payee'], $d['amount'], $d['due_on'], $d['notes'], now(), $id]
        );
        return null;
    }

    /** "Paguei": data (não pode ser no futuro) e valor pago (se vazio, vale o valor da conta). */
    public static function pay(int $id, ?string $paidOn, float|false|null $paidAmount, ?int $adminId): ?string
    {
        $b = self::find($id);
        if (!$b) {
            return 'Conta não encontrada.';
        }
        if ($b['status'] !== 'pending') {
            return $b['status'] === 'paid' ? 'Esta conta já está marcada como paga.' : 'Esta conta está cancelada. Reative-a antes de marcar como paga.';
        }
        $on = $paidOn === null || trim($paidOn) === '' ? today() : self::validDate($paidOn);
        if (!$on) {
            return 'Data do pagamento inválida.';
        }
        if ($on > today()) {
            return 'A data do pagamento não pode ser no futuro. Se ainda vai pagar, deixe a conta em aberto.';
        }
        if ($paidAmount === false || ($paidAmount !== null && $paidAmount <= 0)) {
            return 'Valor pago inválido. Use números, por exemplo 1.250,00.';
        }
        $n = DB::run(
            "UPDATE bills SET status = 'paid', paid_on = ?, paid_amount = ?, paid_by = ?, updated_at = ? WHERE id = ? AND status = 'pending'",
            [$on, $paidAmount ?? $b['amount'], $adminId, now(), $id]
        );
        return $n > 0 ? null : 'Esta conta já foi atualizada por outra pessoa. Recarregue a página.';
    }

    /** Desfaz um "paguei" marcado por engano. O comprovante anexado continua guardado. */
    public static function undo(int $id): ?string
    {
        $b = self::find($id);
        if (!$b) {
            return 'Conta não encontrada.';
        }
        if ($b['status'] !== 'paid') {
            return 'Só dá para desfazer uma conta que está paga.';
        }
        DB::run("UPDATE bills SET status = 'pending', paid_on = NULL, paid_amount = NULL, paid_by = NULL, updated_at = ? WHERE id = ?", [now(), $id]);
        return null;
    }

    /** Cancela uma conta em aberto (não será paga / foi lançada por engano). Conta paga precisa ser desfeita antes. */
    public static function cancel(int $id): ?string
    {
        $b = self::find($id);
        if (!$b) {
            return 'Conta não encontrada.';
        }
        if ($b['status'] === 'paid') {
            return 'Esta conta está paga. Desfaça o pagamento antes de cancelar.';
        }
        if ($b['status'] === 'canceled') {
            return 'Esta conta já está cancelada.';
        }
        DB::run("UPDATE bills SET status = 'canceled', updated_at = ? WHERE id = ?", [now(), $id]);
        return null;
    }

    public static function reactivate(int $id): ?string
    {
        $b = self::find($id);
        if (!$b) {
            return 'Conta não encontrada.';
        }
        if ($b['status'] !== 'canceled') {
            return 'Só dá para reativar uma conta cancelada.';
        }
        DB::run("UPDATE bills SET status = 'pending', updated_at = ? WHERE id = ?", [now(), $id]);
        return null;
    }

    /** Guarda (ou troca) o comprovante. Apaga o arquivo antigo. */
    public static function setProof(int $id, string $file): void
    {
        $old = DB::val('SELECT proof_file FROM bills WHERE id = ?', [$id]);
        DB::run('UPDATE bills SET proof_file = ?, updated_at = ? WHERE id = ?', [$file, now(), $id]);
        if ($old && $old !== $file) {
            Upload::deleteProof((string) $old);
        }
    }

    // ---------------------------------------------------------------- Repetição mensal

    /**
     * Cria uma repetição mensal. A primeira conta vence em $d['due_on']; as demais, no mesmo dia dos meses seguintes
     * (dia 31 vira o último dia do mês quando ele for menor). $months vazio = sem fim.
     * Retorna [id da repetição, quantas contas foram criadas agora].
     */
    public static function createSeries(array $d, ?int $months, ?int $adminId): array
    {
        $sid = DB::insert(
            'INSERT INTO bill_series (description, category_id, payee, amount, day_of_month, start_on, months, active, notes, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)',
            [$d['description'], $d['category_id'], $d['payee'], $d['amount'], (int) date('j', strtotime($d['due_on'])), $d['due_on'], $months, $d['notes'], $adminId, now()]
        );
        $made = self::generate(DB::one('SELECT * FROM bill_series WHERE id = ?', [$sid]));
        return [$sid, $made];
    }

    /** Vencimento da conta de número $k (0 = a primeira) de uma repetição. */
    public static function dueFor(array $series, int $k): string
    {
        $start = strtotime($series['start_on']);
        $y = (int) date('Y', $start);
        $m = (int) date('n', $start) + $k;
        $y += intdiv($m - 1, 12);
        $m = (($m - 1) % 12) + 1;
        $day = min((int) $series['day_of_month'], (int) date('t', strtotime(sprintf('%04d-%02d-01', $y, $m))));
        return sprintf('%04d-%02d-%02d', $y, $m, $day);
    }

    /**
     * Cria as contas que faltam de UMA repetição (só dentro da janela: vencidas há até 35 dias e as dos próximos 62 dias).
     * Pode rodar quantas vezes quiser: não duplica (a conta é identificada pelo número da parcela dentro da repetição).
     * Retorna quantas contas criou.
     */
    public static function generate(array $s): int
    {
        if ((int) $s['active'] !== 1) {
            return 0;
        }
        $from = date('Y-m-d', strtotime('-' . self::SYNC_PAST_DAYS . ' days'));
        $until = date('Y-m-d', strtotime('+' . self::SYNC_AHEAD_DAYS . ' days'));
        $limit = $s['months'] !== null ? (int) $s['months'] : self::MAX_MONTHS * 2;
        $made = 0;
        $finished = false;
        for ($k = 0; ; $k++) {
            if ($k >= $limit) {
                $finished = $s['months'] !== null;
                break;
            }
            $due = self::dueFor($s, $k);
            if ($due > $until) {
                break;
            }
            if ($due < $from) {
                continue;
            }
            $seq = $k + 1;
            $exists = DB::val('SELECT COUNT(*) FROM bills WHERE series_id = ? AND seq = ?', [(int) $s['id'], $seq]);
            if ((int) $exists > 0) {
                continue;
            }
            DB::run(
                'INSERT INTO bills (description, category_id, payee, amount, due_on, status, notes, series_id, seq, created_by, created_at)
                 VALUES (?, ?, ?, ?, ?, \'pending\', ?, ?, ?, ?, ?)',
                [$s['description'], $s['category_id'], $s['payee'], $s['amount'], $due, $s['notes'], (int) $s['id'], $seq, $s['created_by'], now()]
            );
            $made++;
        }
        if ($finished) {
            DB::run('UPDATE bill_series SET active = 0 WHERE id = ?', [(int) $s['id']]); // todas as contas já foram criadas
        }
        return $made;
    }

    /** Cria as contas que faltam de todas as repetições ativas. Roda no máximo uma vez por dia (e logo após mexer numa repetição). */
    public static function sync(bool $force = false): void
    {
        static $running = false;
        if ($running) {
            return;
        }
        if (!$force && Settings::get('bills_synced_on') === today()) {
            return;
        }
        $running = true;
        try {
            foreach (DB::all('SELECT * FROM bill_series WHERE active = 1') as $s) {
                self::generate($s);
            }
            Settings::set('bills_synced_on', today());
        } finally {
            $running = false;
        }
    }

    /** Todas as repetições, com a próxima conta em aberto e quantas já foram criadas. */
    public static function allSeries(): array
    {
        $rows = DB::all(
            "SELECT s.*, c.name AS category_name, c.restricted AS category_restricted,
                    (SELECT COUNT(*) FROM bills b WHERE b.series_id = s.id) AS n_made,
                    (SELECT MIN(b.due_on) FROM bills b WHERE b.series_id = s.id AND b.status = 'pending') AS next_due
               FROM bill_series s JOIN expense_categories c ON c.id = s.category_id
              WHERE 1 = 1" . self::visSql() . '
              ORDER BY s.active DESC, s.description ASC'
        );
        foreach ($rows as &$r) {
            $r['amount'] = (float) $r['amount'];
        }
        unset($r);
        return $rows;
    }

    public static function series(int $id): ?array
    {
        $r = DB::one(
            'SELECT s.*, c.name AS category_name, c.restricted AS category_restricted FROM bill_series s JOIN expense_categories c ON c.id = s.category_id WHERE s.id = ?' . self::visSql(),
            [$id]
        );
        return $r ?: null;
    }

    /**
     * Edita uma repetição: descrição, categoria, quem recebe, valor e observação.
     * A mudança vale para as contas em aberto que vencem de hoje em diante; o que já venceu ou foi pago não muda.
     * (O dia do mês e o início não mudam: para isso, encerre esta repetição e crie outra.)
     */
    public static function updateSeries(int $id, array $d): ?string
    {
        $s = self::series($id);
        if (!$s) {
            return 'Repetição não encontrada.';
        }
        if ((int) $s['active'] !== 1) {
            return 'Esta repetição está encerrada e não pode mais ser editada.';
        }
        DB::run(
            'UPDATE bill_series SET description = ?, category_id = ?, payee = ?, amount = ?, notes = ? WHERE id = ?',
            [$d['description'], $d['category_id'], $d['payee'], $d['amount'], $d['notes'], $id]
        );
        DB::run(
            "UPDATE bills SET description = ?, category_id = ?, payee = ?, amount = ?, notes = ?, updated_at = ?
              WHERE series_id = ? AND status = 'pending' AND due_on >= ?",
            [$d['description'], $d['category_id'], $d['payee'], $d['amount'], $d['notes'], now(), $id, today()]
        );
        return null;
    }

    /** Encerra a repetição: não cria mais contas e cancela as que ainda vão vencer (depois de hoje). Contas pagas ou vencidas ficam. */
    public static function endSeries(int $id): ?array
    {
        $s = self::series($id);
        if (!$s || (int) $s['active'] !== 1) {
            return null;
        }
        $canceled = DB::run(
            "UPDATE bills SET status = 'canceled', updated_at = ? WHERE series_id = ? AND status = 'pending' AND due_on > ?",
            [now(), $id, today()]
        );
        DB::run('UPDATE bill_series SET active = 0 WHERE id = ?', [$id]);
        return ['canceled' => $canceled, 'description' => $s['description']];
    }
}
