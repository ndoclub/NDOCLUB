<?php
$path = strtok(current_path(), '?');
$is = fn(string $prefix) => $path === $prefix || str_starts_with($path, $prefix . '/');
$finBadge = \App\Services\Payments::attentionStats()['count'];
$jrBadge = (int) \App\Services\Journey::attention()['due']; // tarefas da Jornada atrasadas ou para hoje (Atualização 11)
$canBills = \App\Core\Auth::canPayables(); // Contas a pagar (Atualização 14): só quem tem permissão vê o item e o selo
$billBadge = $canBills ? (int) \App\Services\Bills::attention()['badge'] : 0; // contas atrasadas ou que vencem hoje
$athBadge = (int) \App\Services\AthleteWeeks::attention()['badge']; // envios dos atletas atrasados, de hoje ou esperando aprovação (Atualização 15)
$appOn = patient_app_on(); // Atualização 19: o App do paciente só aparece no painel se estiver ligado em Configurações
$appBadge = $appOn ? (int) \App\Services\AppModule::pending()['total'] : 0; // resgates pendentes + denúncias abertas (09.5)
// Menu em módulos (Atualização 20): 7 itens, no estilo de um ERP. Cada módulo abre e mostra as suas telas; só o módulo da página atual fica aberto.
// Cada módulo: [nome, ícone, [telas]]. Cada tela: [endereço, nome, está ativa?, selo (número de pendências)].
$crmAtt = \App\Services\Leads::attention();
$navModules = [
    ['Painel', 'grid', [
        ['/admin', 'Painel', $path === '/admin', 0],
    ]],
    ['CRM', 'filter', [
        [\App\Services\Leads::homeUrl(), 'Funil', $is('/admin/crm') && !$is('/admin/crm/perdidos') && !$is('/admin/crm/base') && !$is('/admin/crm/configurar'), (int) $crmAtt['due']],
        ['/admin/crm/perdidos', 'Perdidos: retomar', $is('/admin/crm/perdidos'), (int) $crmAtt['lost_due']],
        ['/admin/crm/base', 'Base para conversão', $is('/admin/crm/base'), 0],
        ['/admin/crm/configurar', 'Configurar', $is('/admin/crm/configurar'), 0],
    ]],
    ['Pacientes', 'users', [
        ['/admin/pacientes', 'Lista de pacientes', $is('/admin/pacientes') || $is('/admin/importar'), 0],
        ['/admin/aniversarios', 'Aniversários', $is('/admin/aniversarios'), 0],
    ]],
    ['Acompanhamento', 'flag', [
        ['/admin/jornada', 'Jornada', $is('/admin/jornada'), $jrBadge],
        ['/admin/atletas', 'Atletas', $is('/admin/atletas'), $athBadge],
    ]],
    ['Financeiro', 'cash', [
        ['/admin/financeiro', 'Recebimentos', $is('/admin/financeiro'), (int) $finBadge],
        ['/admin/contas', 'Contas a pagar', $is('/admin/contas'), $billBadge],
    ]],
    ['Cadastros', 'tag', [
        ['/admin/planos', 'Planos', $is('/admin/planos'), 0],
        ['/admin/responsaveis', 'Responsáveis', $is('/admin/responsaveis'), 0],
        ['/admin/modalidades', 'Modalidades', $is('/admin/modalidades'), 0],
    ]],
    ['Sistema', 'gear', [
        ['/admin/config', 'Configurações', $is('/admin/config'), 0],
        ['/admin/auditoria', 'Auditoria', $is('/admin/auditoria'), 0],
    ]],
];
if (!$canBills) { // Contas a pagar só para quem tem permissão (Atualização 14)
    foreach ($navModules as &$nm) {
        $nm[2] = array_values(array_filter($nm[2], fn($i) => $i[0] !== '/admin/contas'));
    }
    unset($nm);
}
$navTips = [
    'Funil' => 'Retornos de leads atrasados ou para hoje',
    'Perdidos' => 'Contatos dos Perdidos atrasados ou para hoje',
    'Jornada' => 'Tarefas da Jornada atrasadas ou para hoje',
    'Atletas' => 'Envios dos atletas atrasados, de hoje ou esperando aprovação',
    'Recebimentos' => 'Pix para cobrar ou conferir',
    'Contas a pagar' => 'Contas atrasadas ou que vencem hoje',
    'Financeiro' => 'Pix para cobrar ou conferir',
];
// App do paciente (09.5, 19): só aparece se estiver ligado em Configurações; abre sozinho quando a página é do app.
$appItems = [
    ['/admin/app',         'Visão geral',    $path === '/admin/app'],
    ['/admin/treinos',     'Treinos',        $is('/admin/treinos')],
    ['/admin/ranking',     'Ranking',        $is('/admin/ranking')],
    ['/admin/loja',        'Loja',           $is('/admin/loja')],
    ['/admin/resgates',    'Resgates',       $is('/admin/resgates')],
    ['/admin/pontos',      'Regras de pontos', $is('/admin/pontos')],
    ['/admin/moderacao',   'Moderação',      $is('/admin/moderacao')],
    ['/admin/app/ajustes', 'Ajustes do app', $is('/admin/app/ajustes')],
    ['/feed',              'Ver o feed',     $is('/feed') || $is('/post')],
];
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <?php require ROOT . '/app/Views/partials/head.php'; ?>
</head>
<body class="admin">
<input type="checkbox" id="nav-toggle" class="nav-toggle" aria-hidden="true" tabindex="-1">
<header class="admin-top">
    <label for="nav-toggle" class="burger" aria-label="Abrir menu"><?= icon('menu') ?></label>
    <a class="brand" href="<?= e(url('/admin')) ?>"><img src="<?= e(asset('img/logo-nd-vinho.svg')) ?>" alt="" width="30" height="29"></a>
    <h1><?= e($title) ?></h1>
</header>
<label for="nav-toggle" class="nav-scrim" aria-hidden="true"></label>
<aside class="admin-nav" aria-label="Menu do painel">
    <a class="admin-logo" href="<?= e(url('/admin')) ?>"><img src="<?= e(asset('img/logo-circular-claro.png')) ?>" alt="<?= e(app_name()) ?>" width="150" height="156"></a>
    <nav>
        <div class="nav-sec" role="group" aria-label="Módulos do painel">
        <?php foreach ($navModules as [$mLabel, $mIco, $mItems]): ?>
            <?php
            $mBadge = 0;
            $mOpen = false;
            foreach ($mItems as $mi) {
                $mBadge += $mi[3];
                $mOpen = $mOpen || $mi[2];
            }
            ?>
            <?php if (count($mItems) === 1): [$href, , $active, $n] = $mItems[0]; ?>
            <a href="<?= e(url($href)) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= icon($mIco, 20) ?><span><?= e($mLabel) ?></span><?php if ($n > 0): ?><b class="nav-badge" title="<?= e($navTips[$mItems[0][1]] ?? '') ?>"><?= $n ?></b><?php endif; ?></a>
            <?php else: ?>
            <details class="nav-fold" name="nav-mod"<?= $mOpen ? ' open' : '' ?>>
                <summary><?= icon($mIco, 20) ?><span><?= e($mLabel) ?></span><?php if ($mBadge > 0): ?><b class="nav-badge nav-badge-sum" title="Tem coisa esperando você aqui dentro"><?= $mBadge ?></b><?php endif; ?><i class="nav-caret" aria-hidden="true"></i></summary>
                <?php foreach ($mItems as [$href, $label, $active, $n]): ?>
                    <a class="nav-sub" href="<?= e(url($href)) ?>"<?= $active ? ' aria-current="page"' : '' ?>><span><?= e($label) ?></span><?php if ($n > 0): ?><b class="nav-badge" title="<?= e($navTips[$label] ?? '') ?>"><?= $n ?></b><?php endif; ?></a>
                <?php endforeach; ?>
            </details>
            <?php endif; ?>
        <?php endforeach; ?>
        </div>
        <?php if ($appOn): $appOpen = false; foreach ($appItems as $ai) { $appOpen = $appOpen || $ai[2]; } ?>
        <details class="nav-sec nav-fold" name="nav-mod"<?= $appOpen ? ' open' : '' ?>>
            <summary><?= icon('trophy', 20) ?><span>App do paciente</span><?php if ($appBadge > 0): ?><b class="nav-badge nav-badge-sum" title="Resgates e denúncias esperando por você"><?= $appBadge ?></b><?php endif; ?><i class="nav-caret" aria-hidden="true"></i></summary>
            <?php foreach ($appItems as [$href, $label, $active]): ?>
                <a class="nav-sub" href="<?= e(url($href)) ?>"<?= $active ? ' aria-current="page"' : '' ?>><span><?= e($label) ?></span><?php if ($appBadge > 0 && ($href === '/admin/resgates' || $href === '/admin/moderacao')): $nb = $href === '/admin/resgates' ? \App\Services\AppModule::pending()['redemptions'] : \App\Services\AppModule::pending()['reports']; if ($nb > 0): ?><b class="nav-badge"><?= (int) $nb ?></b><?php endif; endif; ?></a>
            <?php endforeach; ?>
        </details>
        <?php endif; ?>
    </nav>
    <p class="admin-motto">Constância vence a perfeição porque todo dia conta.</p>
    <div class="admin-user">
        <span><?= e($user['name'] ?? '') ?></span>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="link-btn" type="submit">Sair</button></form>
    </div>
</aside>
<main class="admin-main<?= !empty($wide) ? ' admin-main-wide' : '' ?>" id="main">
    <div class="admin-bar">
        <p class="motto">Constância vence a perfeição<br>porque todo dia conta.</p>
        <details class="user-menu">
            <summary><span class="ini"><?= e(initials((string) ($user['name'] ?? '?'))) ?></span><span class="user-name"><?= e(first_name((string) ($user['name'] ?? ''))) ?></span><span class="caret" aria-hidden="true">▾</span></summary>
            <div class="menu-pop">
                <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('logout', 18) ?> Sair</button></form>
            </div>
        </details>
    </div>
    <?php partial('flash'); ?>
    <?= $content ?>
</main>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
