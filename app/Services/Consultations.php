<?php
namespace App\Services;

use App\Core\DB;

/**
 * Consultas realizadas (presenciais ou online). Cada plano tem uma cota padrão (plans.consultations_included); cada paciente tem a sua
 * (users.consultations_contracted, Atualização 25), que nasce igual à do plano e não muda quando o padrão do plano muda.
 * O contador "x de y" vale para o plano atual: cada consulta guarda o "cycle" (quantas renovações o
 * paciente tinha quando ela foi registrada). Ao renovar, o ciclo muda e o contador recomeça do zero;
 * as consultas antigas continuam no histórico. Só o admin vê isso.
 */
final class Consultations
{
    /** Tipos de consulta (Atualização 12.1). */
    public const KINDS = ['presencial' => 'Presencial', 'online' => 'Online'];

    /** Trecho de SQL: consultas do plano atual do paciente (usa o alias "u" para users). */
    public const DONE_SQL = '(SELECT COUNT(*) FROM consultations c WHERE c.user_id = u.id
                               AND c.cycle = (SELECT COUNT(*) FROM renewals rn WHERE rn.user_id = u.id))';

    /** Ciclo atual do paciente = quantas renovações ele já teve. */
    public static function cycle(int $userId): int
    {
        return (int) DB::val('SELECT COUNT(*) FROM renewals WHERE user_id = ?', [$userId]);
    }

    /** Consultas feitas no plano atual. */
    public static function done(int $userId): int
    {
        return (int) DB::val(
            'SELECT COUNT(*) FROM consultations WHERE user_id = ? AND cycle = ?',
            [$userId, self::cycle($userId)]
        );
    }

    // ---------------------------------------------------------------- consultas CONTRATADAS por paciente (Atualização 25)

    private static ?bool $hasContracted = null;

    /** A coluna users.consultations_contracted existe? (sem ela, o sistema usa só a cota do plano e avisa para importar o SQL) */
    public static function hasContracted(): bool
    {
        if (self::$hasContracted === null) {
            try {
                DB::val('SELECT consultations_contracted FROM users LIMIT 1');
                self::$hasContracted = true;
            } catch (\Throwable $e) {
                self::$hasContracted = false;
            }
        }
        return self::$hasContracted;
    }

    /**
     * Trecho de SQL da cota do paciente: as consultas contratadas por ele ou, se não houver, as do plano.
     * Usa os apelidos u (users) e pl (plans). Use SEMPRE este trecho no lugar de pl.consultations_included.
     */
    public static function quotaSql(): string
    {
        return self::hasContracted() ? 'COALESCE(u.consultations_contracted, pl.consultations_included)' : 'pl.consultations_included';
    }

    /** Cota do paciente (contratada ou, se não houver, a do plano); null = não definida. */
    public static function quotaOf(int $userId): ?int
    {
        $q = DB::val('SELECT ' . self::quotaSql() . ' FROM users u LEFT JOIN plans pl ON pl.id = u.plan_id WHERE u.id = ?', [$userId]);
        return ($q === null || $q === false) ? null : (int) $q;
    }

    /** Lê o campo "Consultas contratadas" do formulário: null = em branco (usa o padrão do plano), número de 0 a 60, ou false = inválido. */
    public static function parseInput($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }
        if (!ctype_digit($raw) || (int) $raw > 60) {
            return false;
        }
        return (int) $raw;
    }

    /** O que gravar: o digitado ou, em branco, o padrão que o plano tem agora (null se o plano não define). */
    public static function resolve(?int $typed, ?array $plan): ?int
    {
        if ($typed !== null) {
            return $typed;
        }
        return ($plan && $plan['consultations_included'] !== null && $plan['consultations_included'] !== '') ? (int) $plan['consultations_included'] : null;
    }

    /** Grava as consultas contratadas do paciente. Devolve false se a coluna ainda não existe (SQL da Atualização 25 não importado). */
    public static function setContracted(int $userId, ?int $n): bool
    {
        if (!self::hasContracted()) {
            return false;
        }
        DB::run('UPDATE users SET consultations_contracted = ? WHERE id = ?', [$n, $userId]);
        return true;
    }

    /** Mensagem de erro do campo "Consultas contratadas". */
    public const INPUT_ERROR = 'Consultas contratadas: use um número de 0 a 60 (ou deixe em branco para usar o padrão do plano).';

    /** Aviso para mostrar quando o SQL da Atualização 25 ainda não foi importado. */
    public const MISSING_SQL = 'Para guardar as consultas contratadas de cada paciente, importe o arquivo database/atualizacao_25_consultas_contratadas.sql no phpMyAdmin. Até lá, vale a quantidade do plano.';

    /** Cota do plano (null = não definida). */
    public static function quota(?int $planId): ?int
    {
        if (!$planId) {
            return null;
        }
        $q = DB::val('SELECT consultations_included FROM plans WHERE id = ?', [$planId]);
        return ($q === null || $q === false) ? null : (int) $q;
    }

    /**
     * Resumo para a ficha e a lista: ['done' => 2, 'quota' => 4|null, 'left' => 2|null, 'full' => bool].
     */
    public static function summary(int $done, $quota): array
    {
        $quota = ($quota === null || $quota === '' || $quota === false) ? null : (int) $quota;
        return [
            'done' => $done,
            'quota' => $quota,
            'left' => $quota === null ? null : max(0, $quota - $done),
            'full' => $quota !== null && $done >= $quota,
        ];
    }

    /** Histórico do paciente (mais recentes primeiro). 'current' = é do plano atual. */
    public static function forUser(int $userId, int $limit = 30): array
    {
        $cycle = self::cycle($userId);
        $rows = DB::all(
            'SELECT * FROM consultations WHERE user_id = ?
              ORDER BY held_on DESC, id DESC LIMIT ' . max(1, $limit),
            [$userId]
        );
        foreach ($rows as &$r) {
            $r['current'] = (int) $r['cycle'] === $cycle;
            $r['kind'] = isset(self::KINDS[$r['kind'] ?? '']) ? $r['kind'] : 'presencial';
        }
        return $rows;
    }

    /** Total de consultas já feitas na vida do paciente (todos os planos). */
    public static function total(int $userId): int
    {
        return (int) DB::val('SELECT COUNT(*) FROM consultations WHERE user_id = ?', [$userId]);
    }

    /**
     * Registra $qty consultas (1 a 20) feitas em $heldOn (AAAA-MM-DD, não pode ser futura).
     * Retorna null se deu certo, ou o texto do erro.
     */
    public static function add(int $userId, string $heldOn, string $note, int $qty, ?int $adminId, string $kind = 'presencial'): ?string
    {
        if (!Payments::validDate($heldOn)) {
            return 'Data da consulta inválida.';
        }
        if ($heldOn > today()) {
            return 'A consulta ainda não aconteceu. Registre depois de realizada.';
        }
        if ($qty < 1 || $qty > 20) {
            return 'Quantidade inválida (use de 1 a 20).';
        }
        $note = trim($note);
        if (mb_strlen($note) > 160) {
            return 'A observação pode ter até 160 letras.';
        }
        if (!isset(self::KINDS[$kind])) {
            return 'Escolha se a consulta foi presencial ou online.';
        }
        // Antes de importar o SQL 12.1 a coluna "kind" não existe: grava sem o tipo (vale como presencial).
        $hasKind = true;
        try {
            DB::tx(function () use ($userId, $heldOn, $note, $qty, $adminId, $kind) {
                $cycle = self::cycle($userId);
                for ($i = 0; $i < $qty; $i++) {
                    DB::run(
                        'INSERT INTO consultations (user_id, held_on, kind, cycle, note, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                        [$userId, $heldOn, $kind, $cycle, $note !== '' ? $note : null, $adminId, now()]
                    );
                }
            });
        } catch (\PDOException $e) {
            $hasKind = false;
        }
        if (!$hasKind) {
            DB::tx(function () use ($userId, $heldOn, $note, $qty, $adminId) {
                $cycle = self::cycle($userId);
                for ($i = 0; $i < $qty; $i++) {
                    DB::run(
                        'INSERT INTO consultations (user_id, held_on, cycle, note, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?)',
                        [$userId, $heldOn, $cycle, $note !== '' ? $note : null, $adminId, now()]
                    );
                }
            });
        }
        return null;
    }

    /** Apaga uma consulta (engano de registro). Retorna o paciente dono, ou null se não existe. */
    public static function remove(int $id): ?array
    {
        $row = DB::one('SELECT id, user_id, held_on FROM consultations WHERE id = ?', [$id]);
        if (!$row) {
            return null;
        }
        DB::run('DELETE FROM consultations WHERE id = ?', [$id]);
        return $row;
    }
}
