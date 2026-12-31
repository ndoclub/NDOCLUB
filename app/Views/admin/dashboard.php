<?php
/** Painel: cabeçalho + abas. O conteúdo de cada aba fica em dashboard_executiva.php e dashboard_operacao.php. */
$firstName = first_name((string) ($user['name'] ?? 'Admin'));
?>
<div class="page-head">
    <div class="greet">
        <p class="eyebrow">No Days Off Club · Gestão e performance</p>
        <h2>Olá, <?= e($firstName) ?>!</h2>
        <p class="muted small"><?= $aba === 'operacao' ? 'O que precisa de você hoje.' : 'Como está o negócio.' ?></p>
    </div>
    <a class="btn btn-sm" href="<?= e(url('/admin/pacientes/novo')) ?>"><?= icon('plus', 18) ?> Novo paciente</a>
</div>

<h3 class="osec">Painel de gestão <?= help_tip('Objetivo do painel: transformar os dados do dia a dia em informações para decidir melhor, aumentar a produtividade da equipe e acompanhar o crescimento do negócio.', 'Objetivo do painel') ?></h3>
<nav class="ptabs" aria-label="Abas do painel">
    <a class="ptab" href="<?= e(url('/admin')) ?>"<?= $aba === 'operacao' ? ' aria-current="page"' : '' ?>>
        <span class="ptab-ico"><?= icon('clipboard', 22) ?></span>
        <span class="ptab-t">Operação</span>
        <span class="ptab-d">Rotina, pendências, tarefas e acompanhamento.</span>
    </a>
    <a class="ptab" href="<?= e(url('/admin?aba=executiva')) ?>"<?= $aba === 'executiva' ? ' aria-current="page"' : '' ?>>
        <span class="ptab-ico"><?= icon('chart', 22) ?></span>
        <span class="ptab-t">Visão executiva</span>
        <span class="ptab-d">Financeiro, crescimento, retenção e performance.</span>
    </a>
</nav>

<?php require ROOT . '/app/Views/admin/dashboard_' . ($aba === 'operacao' ? 'operacao' : 'executiva') . '.php'; ?>
