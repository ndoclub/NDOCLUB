<?php
namespace App\Services;

/**
 * Jornada do paciente, parte 3 (Atualização 13): acompanhamento depois da Entrada.
 *
 *  - MODO BABÁ DE ENTRADA (fase 2): 4 semanas, contato na terça e na sexta (8 contatos). Começa na primeira terça ou sexta
 *    DEPOIS da confirmação de acesso (D+1). Só paciente com Entrada aberta (novo, que voltou ou aberta pela equipe) e plano
 *    que não é o Escalável. Quem renova não passa de novo.
 *  - CHECK-IN: sábado, às 9h, um sábado sim e um não (de 14 em 14 dias). O primeiro é o sábado que cair de 9 a 15 dias depois da
 *    liberação do plano; quem já era paciente segue a grade do sábado de referência (Ajustes). No Escalável o segundo check-in
 *    (a cada 30 dias, de 28 em 28 dias na grade) é a REAVALIAÇÃO COM FOTOS.
 *  - ROTINA (fase 3): depois do Modo Babá, contato na sexta das semanas SEM check-in (nunca os dois na mesma semana).
 *  - ANIVERSÁRIO: tarefa no dia (a mensagem pronta é a mesma da tela Aniversários).
 *  - ESCALONAMENTO: sem resposta há 4 dias (Suporte), 7 dias (às quintas, por quem os Ajustes indicarem; sem nome, a equipe) e 14 dias
 *    (conversa direta, por padrão o Gabriel). O sistema só sabe que o paciente sumiu porque a equipe registra, em cada contato,
 *    "Respondeu" ou "Sem resposta".
 *  - TREINO DOS ATLETAS (13.2): toda segunda alguém coleta os treinos e as provas do fim de semana (at1) e, até a quinta, envia as
 *    orientações de treino da semana ou o plano de prova (at2). É uma rotina à parte: os contatos do Modo Babá, do check-in e da sexta
 *    do atleta seguem o Responsável da ficha (ou o plantão), como os de qualquer paciente. Quem faz vem dos Ajustes; em branco, a equipe.
 *
 * As tarefas recorrentes só nascem numa janela curta (poucos dias à frente) e, passado o prazo, "vencem" sozinhas: o próximo contato
 * já vale. Assim a lista nunca vira uma pilha de contatos de semanas atrás. O que não foi feito fica na linha do tempo.
 * Nenhuma mensagem é enviada: o sistema só lembra e registra. Não mexe no banco (nenhuma coluna ou tabela nova): a resposta do
 * contato fica na observação da tarefa ("Respondeu." ou "Sem resposta.") e a resposta avulsa na linha do tempo (tipo "respondeu").
 *
 * Códigos das tarefas (cabem em journey_tasks.code, 24 letras):
 *   bb1..bb8      Modo Babá, contato N de 8
 *   ck_AAAAMMDD   check-in quinzenal (o dia do sábado da grade)
 *   cm_AAAAMMDD   reavaliação com fotos (Escalável: um sábado sim, outro não, no lugar do check-in)
 *   ct_AAAAMMDD   contato de sexta da rotina
 *   ni_AAAA       mensagem de aniversário do ano
 *   es1_AAAAMMDD, es2_..., es3_...   escalonamento (amarelo, laranja, vermelho); a data é o início do silêncio
 *   at1_AAAAMMDD  atleta, segunda: coletar os treinos e as provas do fim de semana
 *   at2_AAAAMMDD  atleta, quinta: enviar as orientações de treino ou o plano de prova
 */
final class JourneyCare
{
    public const BABA_CONTACTS = 8;
    public const BABA_DAYS = 28;
    /** Terça (2) e sexta (5), no padrão ISO (segunda = 1). */
    public const BABA_DOWS = [2, 5];
    public const CHECKIN_DAYS = 14;
    /** Reavaliação com fotos do Escalável: a cada 2 check-ins (28 dias na grade, o "mês" do Gabriel). */
    public const REAV_DAYS = 28;
    /** Tarefa recorrente só nasce até tantos dias à frente. */
    public const AHEAD = 7;
    /** Dias depois do prazo em que cada tarefa recorrente "vence" sozinha (o próximo já vale). */
    public const EXPIRE = ['bb' => 3, 'ck' => 6, 'cm' => 6, 'ct' => 6, 'ni' => 1, 'at' => 3];
    /** Nível => dias sem resposta. */
    public const LEVELS = [1 => 4, 2 => 7, 3 => 14];
    public const LEVEL_NAMES = [0 => 'Em dia', 1 => 'Amarelo', 2 => 'Laranja', 3 => 'Vermelho'];

    // ------------------------------------------------------------------ datas (sem depender de nada de fora)

    public static function add(string $d, int $n): string
    {
        return (new \DateTimeImmutable(substr($d, 0, 10)))->modify(($n >= 0 ? '+' : '') . $n . ' day')->format('Y-m-d');
    }

    /** Dia da semana no padrão ISO: segunda = 1 ... domingo = 7. */
    public static function dow(string $d): int
    {
        return (int) (new \DateTimeImmutable(substr($d, 0, 10)))->format('N');
    }

    /** Dias entre duas datas (a - b). */
    public static function diff(string $a, string $b): int
    {
        return (int) round((strtotime(substr($a, 0, 10) . ' UTC') - strtotime(substr($b, 0, 10) . ' UTC')) / 86400);
    }

    /** Primeiro dia, a partir de $from (inclusive), que cai no dia da semana pedido. */
    public static function nextDow(string $from, int $dow): string
    {
        $d = substr($from, 0, 10);
        for ($i = 0; $i < 8 && self::dow($d) !== $dow; $i++) {
            $d = self::add($d, 1);
        }
        return $d;
    }

    private static function nodash(string $d): string
    {
        return str_replace('-', '', substr($d, 0, 10));
    }

    private static function dashed(string $ymd): string
    {
        return substr($ymd, 0, 4) . '-' . substr($ymd, 4, 2) . '-' . substr($ymd, 6, 2);
    }

    // ------------------------------------------------------------------ códigos

    /** Tipo da tarefa: bb, ck, cm, ct, ni, es, at (ou null se não é desta parte da Jornada). */
    public static function kind(string $code): ?string
    {
        if (preg_match('/^bb[1-8]$/', $code)) {
            return 'bb';
        }
        if (preg_match('/^(ck|cm|ct)_\d{8}$/', $code, $m)) {
            return $m[1];
        }
        if (preg_match('/^ni_\d{4}$/', $code)) {
            return 'ni';
        }
        if (preg_match('/^es[123]_\d{8}$/', $code)) {
            return 'es';
        }
        if (preg_match('/^at[12]_\d{8}$/', $code)) {
            return 'at';
        }
        return null;
    }

    public static function isCare(string $code): bool
    {
        return self::kind($code) !== null;
    }

    /** Contatos em que a equipe registra se o paciente respondeu (botões "Respondeu" e "Sem resposta"). */
    public static function isReplyCode(string $code): bool
    {
        return in_array(self::kind($code), ['bb', 'ck', 'cm', 'ct'], true);
    }

    /** Dia da grade que está no código (ck_20261205 = 2026-12-05); null para códigos sem dia. */
    public static function codeDate(string $code): ?string
    {
        return preg_match('/^(?:ck|cm|ct|es[123]|at[12])_(\d{8})$/', $code, $m) ? self::dashed($m[1]) : null;
    }

    /** Nível do escalonamento de uma tarefa es1/es2/es3 (1 a 3), ou 0. */
    public static function levelOfCode(string $code): int
    {
        return preg_match('/^es([123])_/', $code, $m) ? (int) $m[1] : 0;
    }

    /** [título, dica, quem faz (chave dos ajustes)] ou null se o código não é desta parte. */
    public static function meta(string $code): ?array
    {
        if (preg_match('/^bb([1-8])$/', $code, $m)) {
            $n = (int) $m[1];
            return [
                'Modo Babá: contato ' . $n . ' de ' . self::BABA_CONTACTS . ' (semana ' . intdiv($n + 1, 2) . ' de 4)',
                'Terça e sexta, nas 4 primeiras semanas. Perguntar: precisa de alguma coisa? Tem dúvida? Está conseguindo seguir o plano? Registre se o paciente respondeu.',
                'cuidador',
            ];
        }
        if (preg_match('/^at1_\d{8}$/', $code)) {
            return ['Atleta: coletar os treinos do fim de semana', 'Segunda-feira: pedir ao atleta como foram os treinos e as provas do fim de semana e o que está programado para a semana.', 'atleta'];
        }
        if (preg_match('/^at2_\d{8}$/', $code)) {
            return ['Atleta: enviar as orientações de treino ou o plano de prova', 'Até quinta-feira: montar e enviar as orientações de treino da semana ou o plano da prova.', 'atleta'];
        }
        switch (self::kind($code)) {
            case 'ck':
                return ['Check-in quinzenal (sábado, 9h)', 'Um sábado sim, um não, às 9h. Conferir as respostas do paciente e ajustar o plano se o check-in pedir. Registre se o paciente respondeu.', 'cuidador'];
            case 'cm':
                return ['Reavaliação com fotos (30 dias)', 'Escalável: a cada 30 dias, no lugar do check-in de sábado. Formulário com fotos e atualização da dieta. Registre se o paciente respondeu.', 'plano'];
            case 'ct':
                return ['Contato da semana (sexta)', 'Nas semanas sem check-in o contato é na sexta: como está indo? Alguma dúvida ou algo a ajustar? Registre se o paciente respondeu.', 'cuidador'];
            case 'ni':
                return ['Mensagem de aniversário', 'Mande no dia. O botão WhatsApp já traz o texto pronto (editável em Configurações).', 'suporte'];
            case 'es':
                $lvl = self::levelOfCode($code);
                if ($lvl === 1) {
                    return ['Sem resposta há ' . self::LEVELS[1] . ' dias: tentar de novo', 'O paciente não respondeu aos contatos. Tente de novo por outro caminho (ligação, áudio, mensagem direta). Some sozinha quando o paciente responde.', 'suporte'];
                }
                if ($lvl === 2) {
                    return ['Sem resposta há ' . self::LEVELS[2] . ' dias: contato da quinta-feira', 'Segundo nível do escalonamento: contato às quintas-feiras, por quem está indicado em Ajustes (sem nome, a equipe). Some sozinha quando o paciente responde.', 'laranja'];
                }
                return ['Sem resposta há ' . self::LEVELS[3] . ' dias: conversa direta', 'Terceiro nível do escalonamento: quem está indicado em Ajustes (por padrão, o Gabriel) fala diretamente com o paciente. Some sozinha quando o paciente responde.', 'vermelho'];
        }
        return null;
    }

    /** Recado quando uma tarefa recorrente deixa de valer. */
    public static function skipNote(string $code): string
    {
        return self::kind($code) === 'es' ? 'O paciente respondeu: não vale mais.' : 'Deixou de valer.';
    }

    // ------------------------------------------------------------------ resposta do contato

    /** Resposta registrada na tarefa concluída: 'yes', 'no' ou null (não registrada). */
    public static function replyOf(array $t): ?string
    {
        if (($t['status'] ?? '') !== 'done' || !self::isReplyCode((string) ($t['code'] ?? ''))) {
            return null;
        }
        $n = (string) ($t['note'] ?? '');
        if (strpos($n, 'Respondeu') === 0) {
            return 'yes';
        }
        if (strpos($n, 'Sem resposta') === 0) {
            return 'no';
        }
        return null;
    }

    /** Texto gravado na tarefa: "Respondeu." ou "Sem resposta." (mais o que a pessoa escreveu). */
    public static function replyNote(string $reply, string $extra = ''): string
    {
        $base = $reply === 'yes' ? 'Respondeu.' : 'Sem resposta.';
        return $extra !== '' ? $base . ' ' . $extra : $base;
    }

    /**
     * Desde quando o paciente está sem responder (dia do primeiro "Sem resposta" depois da última vez que respondeu), ou null se está em dia.
     * $mine = tarefas do paciente (todos os ciclos); $replyEvents = quando a equipe registrou "o paciente respondeu" fora de um contato.
     */
    public static function silenceStart(array $mine, array $replyEvents): ?string
    {
        $pts = [];
        foreach ($mine as $t) {
            $r = self::replyOf($t);
            if ($r !== null && !empty($t['done_at'])) {
                $pts[] = [(string) $t['done_at'], $r === 'yes' ? 1 : 0];
            }
        }
        foreach ($replyEvents as $at) {
            $pts[] = [(string) $at, 1];
        }
        usort($pts, fn($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $start = null;
        foreach ($pts as [$at, $yes]) {
            if ($yes === 1) {
                $start = null;
            } elseif ($start === null) {
                $start = substr($at, 0, 10);
            }
        }
        return $start;
    }

    /** Nível (0 a 3) para um número de dias sem resposta. */
    public static function level(int $days): int
    {
        $lvl = 0;
        foreach (self::LEVELS as $k => $d) {
            if ($days >= $d) {
                $lvl = $k;
            }
        }
        return $lvl;
    }

    // ------------------------------------------------------------------ grades

    /** Primeira terça ou sexta DEPOIS do dia em que o acesso foi confirmado. */
    public static function babaStart(string $accessDay): string
    {
        $d = self::add($accessDay, 1);
        for ($i = 0; $i < 8 && !in_array(self::dow($d), self::BABA_DOWS, true); $i++) {
            $d = self::add($d, 1);
        }
        return $d;
    }

    /** Os 8 dias de contato do Modo Babá (terças e sextas), a partir do primeiro. */
    public static function babaDates(string $start): array
    {
        $out = [];
        $d = substr($start, 0, 10);
        for ($i = 0; $i < 60 && count($out) < self::BABA_CONTACTS; $i++) {
            if (in_array(self::dow($d), self::BABA_DOWS, true)) {
                $out[] = $d;
            }
            $d = self::add($d, 1);
        }
        return $out;
    }

    /** Último dia do Modo Babá (4 semanas contando do primeiro contato). */
    public static function babaEnd(string $start): string
    {
        return self::add($start, self::BABA_DAYS - 1);
    }

    /** Dias da grade ($base + k × $period) entre $lo e $hi. Com $forward, só de $base em diante. */
    public static function gridDates(string $base, int $period, bool $forward, string $lo, string $hi): array
    {
        $out = [];
        $k = (int) ceil(self::diff($lo, $base) / $period);
        if ($forward && $k < 0) {
            $k = 0;
        }
        for ($i = 0; $i < 400; $i++, $k++) {
            $d = self::add($base, $k * $period);
            if ($d > $hi) {
                break;
            }
            if ($d >= $lo) {
                $out[] = $d;
            }
        }
        return $out;
    }

    public static function onGrid(string $base, int $period, string $date, bool $forward): bool
    {
        $n = self::diff($date, $base);
        if ($forward && $n < 0) {
            return false;
        }
        return $n % $period === 0;
    }

    /** Primeiro dia da grade a partir de $from (inclusive). */
    public static function nextOnGrid(string $base, int $period, bool $forward, string $from): string
    {
        $k = (int) ceil(self::diff($from, $base) / $period);
        if ($forward && $k < 0) {
            $k = 0;
        }
        return self::add($base, $k * $period);
    }

    // ------------------------------------------------------------------ contexto de um paciente

    private static function doneDate(?array $t): ?string
    {
        return ($t && ($t['status'] ?? '') === 'done' && !empty($t['done_at'])) ? substr((string) $t['done_at'], 0, 10) : null;
    }

    /** O maior sábado de check-in entre as tarefas (ck ou cm), de todos os ciclos; null se não há nenhum. */
    private static function lastGridDay(array $mine): ?string
    {
        $last = null;
        foreach ($mine as $t) {
            if (in_array(self::kind((string) $t['code']), ['ck', 'cm'], true)) {
                $d = self::codeDate((string) $t['code']);
                if ($d !== null && self::dow($d) === 6 && ($last === null || $d > $last)) {
                    $last = $d;
                }
            }
        }
        return $last;
    }

    /**
     * Escalável: o sábado de uma reavaliação com fotos. As reavaliações caem de 28 em 28 dias (um check-in sim, o seguinte é a reavaliação).
     * Na Entrada, o 2º check-in. Para quem já era paciente (ou renovou), segue a última reavaliação que já existe; sem nenhuma,
     * o 2º check-in da grade contado do começo do plano.
     */
    private static function reavAnchor(array $mine, string $base, bool $entry, ?string $planStart): string
    {
        if ($entry) {
            return self::add($base, self::CHECKIN_DAYS);
        }
        $last = null;
        foreach ($mine as $t) {
            if (self::kind((string) $t['code']) === 'cm') {
                $d = self::codeDate((string) $t['code']);
                if ($d !== null && self::dow($d) === 6 && self::diff($d, $base) % self::CHECKIN_DAYS === 0 && ($last === null || $d > $last)) {
                    $last = $d;
                }
            }
        }
        if ($last !== null) {
            return $last;
        }
        return self::nextOnGrid($base, self::CHECKIN_DAYS, false, self::add($planStart ?? $base, 23));
    }

    /** Este sábado da grade é uma reavaliação com fotos? (só o Escalável) */
    public static function isReav(array $x, string $d): bool
    {
        return !empty($x['reav']) && self::diff($d, (string) $x['reav']) % self::REAV_DAYS === 0;
    }

    private static function codeExists(array $mine, string $code, ?string $status = null): bool
    {
        foreach ($mine as $t) {
            if ($t['code'] === $code && ($status === null || $t['status'] === $status)) {
                return true;
            }
        }
        return false;
    }

    /**
     * O que vale para este paciente agora: plano, Entrada, Modo Babá e a grade de check-in.
     * $cur = tarefas do ciclo atual por código; $mine = todas as tarefas do paciente.
     * Retorna: type, R (vencimento), planStart, entry, acc (dia da confirmação de acesso), rel (dia da liberação), S (1º contato do Modo Babá),
     * mode ('bi' = check-in quinzenal; null = sem check-in), base, forward (a grade só vale daqui para frente),
     * reav (sábado âncora da reavaliação com fotos do Escalável; null nos outros planos).
     */
    public static function context(array $u, array $cfg, ?array $cyc, array $mine, array $cur): array
    {
        $R = !empty($u['renewal_date']) ? substr((string) $u['renewal_date'], 0, 10) : null;
        $plan = !empty($u['plan_id']) && $R !== null;
        $type = Journey::typeOf($u['jtype'] ?? null);
        $planStart = $plan ? self::add($R, -(int) ($u['dur'] ?? 0)) : null;
        $entry = (bool) ($cyc && !empty($cyc['entry_on']));
        $acc = $entry ? self::doneDate($cur['entrada_acesso'] ?? null) : null;
        $rel = $entry ? self::doneDate($cur['entrada_liberar'] ?? null) : null;
        $S = ($entry && $type !== 'escalavel' && $acc !== null) ? self::babaStart($acc) : null;
        $mode = null;
        $base = null;
        $forward = true;
        $reav = null;
        if ($plan) {
            $mode = 'bi';
            if ($entry) {
                // o sábado que cair de 9 a 15 dias depois da liberação do plano
                $base = $rel !== null ? self::nextDow(self::add($rel, 9), 6) : null;
            } elseif (($last = self::lastGridDay($mine)) !== null) {
                $base = $last;
            } elseif (!empty($cfg['ck_ref']) && self::dow((string) $cfg['ck_ref']) === 6) {
                $base = (string) $cfg['ck_ref'];
                $forward = false; // a grade do sábado de referência vale para trás e para frente
            }
            if ($type === 'escalavel' && $base !== null) {
                $reav = self::reavAnchor($mine, $base, $entry, $planStart);
            }
        }
        return [
            'type' => $type, 'R' => $R, 'plan' => $plan, 'planStart' => $planStart, 'entry' => $entry,
            'acc' => $acc, 'rel' => $rel, 'S' => $S, 'mode' => $mode, 'base' => $base, 'forward' => $forward, 'reav' => $reav,
        ];
    }

    /** Sexta-feira de contato da rotina? Regras: dentro do plano, depois do Modo Babá, e sem check-in no sábado da mesma semana. */
    private static function contactDay(array $x, array $cfg, string $d): bool
    {
        if ($x['mode'] !== 'bi' || $x['base'] === null || $x['R'] === null) {
            return false;
        }
        if ($d > $x['R'] || $d < $x['planStart']) {
            return false;
        }
        if ($x['entry']) {
            if ($x['S'] !== null) {
                if ($d < self::add($x['S'], self::BABA_DAYS)) {
                    return false; // ainda no Modo Babá
                }
            } elseif ($x['type'] === 'escalavel') {
                if ($x['rel'] === null || $d <= $x['rel']) {
                    return false; // o Escalável não tem Modo Babá: o contato da sexta vale depois da liberação do plano
                }
            } elseif (!empty($cfg['care']['baba']) || $x['rel'] === null || $d <= $x['rel']) {
                return false; // Modo Babá ligado e ainda sem confirmação de acesso (ou sem liberação)
            }
        }
        return !self::onGrid($x['base'], self::CHECKIN_DAYS, self::add($d, 1), $x['forward']);
    }

    // ------------------------------------------------------------------ o que deve existir agora

    /**
     * Tarefas desta parte da Jornada que o paciente deveria ter agora: código => [prazo, false, false].
     * Só entram os dias da janela (poucos dias para trás e para frente) e a partir do dia em que o recurso foi ligado.
     */
    public static function wanted(array $u, array $cfg, ?array $cyc, array $mine, array $cur, array $replyEvents, string $today): array
    {
        $want = [];
        $c = $cfg['care'] ?? [];
        $since = (string) ($cfg['care_since'] ?? '');
        // primeiro dia da janela de cada tipo: alguns dias para trás, mas nunca antes do dia em que o recurso foi ligado
        $aSince = (string) ($cfg['athlete_since'] ?? '');
        $lo = function (string $kind) use ($today, $since, $aSince): string {
            $d = self::add($today, -self::EXPIRE[$kind]);
            $from = $kind === 'at' ? max($since, $aSince) : $since; // o treino dos atletas tem o próprio "ligado em"
            return ($from !== '' && $from > $d) ? $from : $d;
        };
        $hi = self::add($today, self::AHEAD);
        $put = function (string $code, string $due, bool $noPrior = false) use (&$want): void {
            $want[$code] = [$due, false, $noPrior];
        };

        // Aniversário (qualquer paciente ativo com plano em dia ou sem data de vencimento)
        if (!empty($c['niver']) && !empty($u['birth_date'])) {
            $R = !empty($u['renewal_date']) ? substr((string) $u['renewal_date'], 0, 10) : null;
            if ($R === null || $R >= $today) {
                $birth = substr((string) $u['birth_date'], 0, 10);
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $birth)) {
                    $y0 = (int) substr($today, 0, 4);
                    foreach ([$y0 - 1, $y0, $y0 + 1] as $y) {
                        $occ = Birthdays::occurrence($birth, $y);
                        $code = 'ni_' . $y;
                        if ($occ >= $lo('ni') && $occ <= $hi && !self::codeExists($mine, $code, 'done')) {
                            $put($code, $occ);
                        }
                    }
                }
            }
        }

        // Escalonamento: o paciente não responde aos contatos
        if (!empty($c['esc'])) {
            $E = self::silenceStart($mine, $replyEvents);
            if ($E !== null) {
                foreach (self::LEVELS as $lvl => $days) {
                    $trigger = self::add($E, $days);
                    if ($trigger > $today) {
                        continue;
                    }
                    $code = 'es' . $lvl . '_' . self::nodash($E);
                    if (self::codeExists($mine, $code, 'done')) {
                        continue; // já feito (talvez em outro ciclo)
                    }
                    $put($code, $lvl === 2 ? self::nextDow($trigger, 4) : $trigger, true); // laranja: às quintas
                }
            }
        }

        $x = self::context($u, $cfg, $cyc, $mine, $cur);
        if (!$x['plan']) {
            return $want;
        }
        $R = $x['R'];

        // Treino dos atletas (13.2): segunda coleta os treinos do fim de semana, até a quinta vão as orientações ou o plano de prova.
        // Só para atleta com plano em andamento; na Entrada, só depois da liberação do plano.
        if (!empty($cfg['athlete_on']) && !empty($u['is_athlete'])) {
            for ($d = $lo('at'); $d <= $hi; $d = self::add($d, 1)) {
                $dw = self::dow($d);
                if (($dw !== 1 && $dw !== 4) || $d > $R || $d < $x['planStart']) {
                    continue;
                }
                if ($x['entry'] && ($x['rel'] === null || $d <= $x['rel'])) {
                    continue;
                }
                $put(($dw === 1 ? 'at1_' : 'at2_') . self::nodash($d), $d);
            }
        }

        // Modo Babá de entrada: terça e sexta, 8 contatos
        if (!empty($c['baba']) && $x['S'] !== null) {
            foreach (self::babaDates($x['S']) as $i => $d) {
                if ($d <= $R && $d >= $lo('bb') && $d <= $hi) {
                    $put('bb' . ($i + 1), $d);
                }
            }
        }

        if (!empty($c['routine']) && $x['base'] !== null && $x['mode'] === 'bi') {
            foreach (self::gridDates($x['base'], self::CHECKIN_DAYS, $x['forward'], $lo('ck'), $hi) as $d) {
                if ($d <= $R && $d >= $x['planStart']) {
                    $put((self::isReav($x, $d) ? 'cm_' : 'ck_') . self::nodash($d), $d);
                }
            }
            // contato da rotina: as sextas sem check-in na mesma semana
            for ($d = $lo('ct'); $d <= $hi; $d = self::add($d, 1)) {
                if (self::dow($d) === 5 && self::contactDay($x, $cfg, $d)) {
                    $put('ct_' . self::nodash($d), $d);
                }
            }
        }
        return $want;
    }

    /** A tarefa recorrente passou do tempo (o próximo contato já vale)? Escalonamento não vence: fica até o paciente responder. */
    public static function isExpired(string $code, string $due, string $today): bool
    {
        $k = self::kind($code);
        return $k !== null && isset(self::EXPIRE[$k]) && $due < self::add($today, -self::EXPIRE[$k]);
    }

    // ------------------------------------------------------------------ o que mostrar

    /**
     * Resumo do acompanhamento de UM paciente (painel da ficha).
     * $cur = tarefas do ciclo atual por código; $mine = todas as tarefas.
     */
    public static function panel(array $u, array $cfg, ?array $cyc, array $mine, array $cur, array $replyEvents, string $today): array
    {
        $x = self::context($u, $cfg, $cyc, $mine, $cur);
        $c = $cfg['care'] ?? [];
        $out = [
            'type' => $x['type'], 'plan' => $x['plan'], 'on' => $c,
            'baba' => ['state' => 'na', 'why' => '', 'start' => null, 'end' => null, 'week' => null, 'done' => 0, 'total' => self::BABA_CONTACTS, 'next' => null, 'contacts' => []],
            'checkin' => ['kind' => $x['mode'], 'next' => null, 'last' => null, 'reav' => false, 'escalavel' => $x['type'] === 'escalavel'],
            'contact' => ['next' => null],
            'silence' => ['since' => null, 'days' => 0, 'level' => 0, 'who' => null],
        ];
        // Modo Babá
        if ($x['type'] === 'escalavel') {
            $out['baba']['why'] = 'O plano Escalável não passa pelo Modo Babá.';
        } elseif (!$x['entry']) {
            $out['baba']['why'] = 'O Modo Babá é da entrada (paciente novo ou que voltou). Quem já era paciente ou renovou segue direto na rotina.';
        } elseif ($x['S'] === null) {
            $out['baba']['state'] = 'wait';
            $out['baba']['why'] = 'Começa na primeira terça ou sexta depois da confirmação do acesso (D+1).';
        } else {
            $S = $x['S'];
            $end = self::babaEnd($S);
            $out['baba']['start'] = $S;
            $out['baba']['end'] = $end;
            $dates = self::babaDates($S);
            $done = 0;
            $next = null;
            $contacts = [];
            foreach ($dates as $i => $d) {
                $t = $cur['bb' . ($i + 1)] ?? null;
                $due = $t ? substr((string) $t['due_on'], 0, 10) : $d;
                if ($t && $t['status'] === 'done') {
                    $done++;
                    $r = self::replyOf($t);
                    $st = $r === 'yes' ? 'yes' : ($r === 'no' ? 'no' : 'done');
                } elseif ($t && $t['status'] === 'skipped') {
                    $st = 'skipped';
                } elseif ($t && $t['status'] === 'pending') {
                    $st = $due < $today ? 'late' : ($due === $today ? 'today' : 'open');
                } else {
                    $st = $d < $today ? 'missed' : 'future';
                }
                if ($next === null && $st !== 'done' && $st !== 'yes' && $st !== 'no' && $d >= $today) {
                    $next = $d;
                }
                // n = número do contato (1 a 8); week = semana (1 a 4); state: yes, no, done, skipped, late, today, open, missed, future
                $contacts[] = ['n' => $i + 1, 'week' => intdiv($i + 2, 2), 'date' => $due, 'state' => $st];
            }
            $out['baba']['done'] = $done;
            $out['baba']['next'] = $next;
            $out['baba']['contacts'] = $contacts;
            if ($today < $S) {
                $out['baba']['state'] = 'soon';
            } elseif ($today <= $end) {
                $out['baba']['state'] = 'active';
                $out['baba']['week'] = intdiv(self::diff($today, $S), 7) + 1;
            } else {
                $out['baba']['state'] = 'done';
            }
        }
        // Check-in e contato
        if ($x['base'] !== null && $x['R'] !== null && $x['R'] >= $today && $x['mode'] === 'bi') {
            $n = self::nextOnGrid($x['base'], self::CHECKIN_DAYS, $x['forward'], $today);
            if ($n <= $x['R']) {
                $out['checkin']['next'] = $n;
                $out['checkin']['reav'] = self::isReav($x, $n);
            }
            for ($i = 0, $d = $today; $i < 60; $i++, $d = self::add($d, 1)) {
                if (self::dow($d) === 5 && self::contactDay($x, $cfg, $d)) {
                    $out['contact']['next'] = $d;
                    break;
                }
            }
        }
        $lastCk = null;
        foreach ($mine as $t) {
            if (in_array(self::kind((string) $t['code']), ['ck', 'cm'], true) && $t['status'] === 'done' && !empty($t['done_at'])) {
                $d = substr((string) $t['done_at'], 0, 10);
                if ($lastCk === null || $d > $lastCk) {
                    $lastCk = $d;
                }
            }
        }
        $out['checkin']['last'] = $lastCk;
        // Silêncio
        $E = self::silenceStart($mine, $replyEvents);
        if ($E !== null) {
            $days = max(0, self::diff($today, $E));
            $lvl = self::level($days);
            $key = [0 => null, 1 => 'suporte', 2 => 'laranja', 3 => 'vermelho'][$lvl];
            $out['silence'] = ['since' => $E, 'days' => $days, 'level' => $lvl, 'who' => $key ? (trim((string) ($cfg['who'][$key] ?? '')) ?: null) : null];
        }
        return $out;
    }
}
