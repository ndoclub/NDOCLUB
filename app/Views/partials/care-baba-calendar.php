<?php
/**
 * Calendário do Modo Babá: os 8 contatos (2 por semana, 4 semanas) com a data e a situação de cada um.
 * Recebe $contacts (JourneyCare::panel()['baba']['contacts']). As tarefas só aparecem na lista de Tarefas 7 dias antes de cada contato;
 * aqui a equipe vê todos de uma vez.
 */
$stLabel = [
    'yes' => 'Respondeu', 'no' => 'Sem resposta', 'done' => 'Feito', 'skipped' => 'Passou do prazo', 'late' => 'Atrasado',
    'today' => 'Hoje', 'open' => 'Na lista', 'missed' => 'Sem registro', 'future' => 'Em breve',
];
$stTip = [
    'open' => 'A tarefa já está na lista de Tarefas', 'future' => 'A tarefa aparece na lista de Tarefas 7 dias antes do contato',
    'skipped' => 'Passou do prazo sem registro', 'missed' => 'Não houve registro deste contato',
];
$dowName = [1 => 'seg', 2 => 'ter', 3 => 'qua', 4 => 'qui', 5 => 'sex', 6 => 'sáb', 7 => 'dom'];
$weeks = [];
foreach (($contacts ?? []) as $ct) {
    $weeks[(int) $ct['week']][] = $ct;
}
if (!$weeks) {
    return;
}
?>
<div class="jr-cal" aria-label="Os 8 contatos do Modo Babá">
    <?php foreach ($weeks as $w => $list): ?>
        <span class="jr-cal-wk">Semana <?= (int) $w ?></span>
        <?php foreach ($list as $ct): $st = (string) $ct['state']; ?>
            <span class="jr-ct jr-ct-<?= e($st) ?>" title="Contato <?= (int) $ct['n'] ?> de 8 · <?= e($stTip[$st] ?? ($stLabel[$st] ?? '')) ?>"><strong><?= (int) $ct['n'] ?></strong> <?= e($dowName[\App\Services\JourneyCare::dow((string) $ct['date'])] . ' ' . substr(fmt_date((string) $ct['date']), 0, 5)) ?> <em><?= e($stLabel[$st] ?? '') ?></em></span>
        <?php endforeach; ?>
    <?php endforeach; ?>
</div>
