<?php
$base = '/admin/contas';
$filters = ['open' => 'Em aberto', 'month' => 'Todas do mês', 'paid' => 'Pagas no mês', 'canceled' => 'Canceladas'];
$qs = fn(array $over = []) => '?' . http_build_query(array_filter(array_merge(['m' => $ym, 'f' => $filter, 'c' => $cat ?: null, 'q' => $q !== '' ? $q : null], $over), fn($v) => $v !== null && $v !== ''));
$back = $base . $qs();
$plural = fn(int $n, string $one, string $many) => $n . ' ' . ($n === 1 ? $one : $many);
$big = fn(float $v) => $v > 0 ? money($v, floor($v) == $v ? 0 : 2) : '—';
$late = $summary['late'];
$week = $summary['week'];
$mOpen = $summary['month_open'];
$mPaid = $summary['month_paid'];
$groupTitles = ['late' => 'Atrasadas', 'today' => 'Vencem hoje', 'week' => 'Próximos 7 dias', 'later' => 'Mais para frente'];
$hasFilter = $cat > 0 || $q !== '';
?>
<div class="page-head">
    <h2>Contas a pagar</h2>
    <div class="month-nav">
        <a class="btn btn-ghost btn-sm" href="<?= e(url($base . $qs(['m' => $prevYm]))) ?>" aria-label="Mês anterior">‹</a>
        <strong><?= e($monthLabel) ?></strong>
        <a class="btn btn-ghost btn-sm" href="<?= e(url($base . $qs(['m' => $nextYm]))) ?>" aria-label="Próximo mês">›</a>
        <?php if (!$isCurrent): ?><a class="btn btn-ghost btn-sm" href="<?= e(url($base . $qs(['m' => date('Y-m')]))) ?>">Hoje</a><?php endif; ?>
    </div>
</div>
<p class="muted small">Tudo o que o negócio precisa pagar: contas fixas, avulsas, equipe e impostos. Marque <strong>Paguei</strong> quando pagar (pode anexar o comprovante). As contas que repetem todo mês aparecem sozinhas. Só o admin vê; o paciente nunca vê nada daqui. Valores em reais.</p>
<p class="bill-links">
    <a class="btn btn-sm" href="<?= e(url($base . '/nova')) ?>"><?= icon('plus', 16) ?> Nova conta</a>
    <a class="btn btn-ghost btn-sm" href="<?= e(url($base . '/repeticoes')) ?>"><?= icon('refresh', 16) ?> Contas que repetem</a>
    <a class="btn btn-ghost btn-sm" href="<?= e(url($base . '/categorias')) ?>"><?= icon('tag', 16) ?> Categorias</a>
</p>

<div class="kpis fin">
    <a class="kpi<?= $late['n'] > 0 ? ' alert' : '' ?>" href="<?= e(url($base . '?f=open')) ?>">
        <span class="big num"><?= e($big($late['t'])) ?></span>
        <span class="lbl">atrasadas<br><span class="muted"><?= $late['n'] > 0 ? e($plural($late['n'], 'conta', 'contas')) : 'nenhuma atrasada' ?></span></span>
    </a>
    <a class="kpi" href="<?= e(url($base . '?f=open')) ?>">
        <span class="big num"><?= e($big($week['t'])) ?></span>
        <span class="lbl">vencem em 7 dias<br><span class="muted"><?= $week['n'] > 0 ? e($plural($week['n'], 'conta', 'contas')) . ' · de hoje a 7 dias' : 'nada nos próximos 7 dias' ?></span></span>
    </a>
    <a class="kpi" href="<?= e(url($base . '?m=' . $ym . '&f=month')) ?>">
        <span class="big num"><?= e($big($mOpen['t'])) ?></span>
        <span class="lbl">a pagar no mês<br><span class="muted"><?= $mOpen['n'] > 0 ? e($plural($mOpen['n'], 'conta em aberto', 'contas em aberto')) : 'nada em aberto no mês' ?></span></span>
    </a>
    <a class="kpi" href="<?= e(url($base . '?m=' . $ym . '&f=paid')) ?>">
        <span class="big num"><?= e($big($mPaid['t'])) ?></span>
        <span class="lbl">pago no mês<br><span class="muted"><?= $mPaid['n'] > 0 ? e($plural($mPaid['n'], 'conta paga', 'contas pagas')) : 'nada pago ainda' ?></span></span>
    </a>
</div>

<div class="chips">
    <?php foreach ($filters as $k => $label): ?>
        <a class="chip" href="<?= e(url($base . $qs(['f' => $k]))) ?>"<?= $filter === $k ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</div>
<p class="muted small"><?php
    echo match ($filter) {
        'open' => 'Tudo o que ainda não foi pago, de qualquer mês, das mais urgentes para as mais distantes.',
        'month' => 'As contas que vencem neste mês (pagas e em aberto; as canceladas ficam de fora).',
        'paid' => 'As contas pagas neste mês (vale o dia em que você pagou, não o vencimento).',
        default => 'As contas canceladas que venciam neste mês. "Reativar" traz de volta.',
    };
?></p>

<form class="bill-filter" method="get" action="<?= e(url($base)) ?>">
    <input type="hidden" name="m" value="<?= e($ym) ?>">
    <input type="hidden" name="f" value="<?= e($filter) ?>">
    <label class="sr-only" for="bf-c">Categoria</label>
    <select id="bf-c" name="c" aria-label="Filtrar por categoria">
        <option value="0">Todas as categorias</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>"<?= $cat === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?><?= (int) $c['active'] === 0 ? ' (inativa)' : '' ?></option>
        <?php endforeach; ?>
    </select>
    <label class="sr-only" for="bf-q">Buscar</label>
    <input class="input" id="bf-q" type="search" name="q" value="<?= e($q) ?>" maxlength="60" placeholder="Buscar conta ou quem recebe">
    <button class="btn btn-ghost btn-sm" type="submit">Filtrar</button>
    <?php if ($hasFilter): ?><a class="btn btn-ghost btn-sm" href="<?= e(url($base . '?m=' . $ym . '&f=' . $filter)) ?>">Limpar</a><?php endif; ?>
</form>

<?php if (!$rows): ?>
    <div class="empty">
        <strong><?= $hasFilter ? 'Nenhuma conta com esse filtro' : ($filter === 'open' ? 'Nenhuma conta em aberto' : 'Nenhuma conta aqui') ?></strong>
        <?= $hasFilter ? 'Tire o filtro para ver todas.' : 'Clique em "Nova conta" para lançar a primeira. Marque "Repete todo mês" nas contas fixas (aluguel, internet, sistemas...) e elas aparecem sozinhas todo mês.' ?>
    </div>
<?php elseif ($groups): ?>
    <?php foreach ($groupTitles as $gk => $gt): if (!$groups[$gk]) { continue; } ?>
        <h3 class="sub fin-sub"><?= e($gt) ?> <span class="tag<?= $gk === 'late' ? ' bad' : ($gk === 'today' ? ' warn' : '') ?>"><?= count($groups[$gk]) ?></span></h3>
        <div class="fin-list">
            <?php foreach ($groups[$gk] as $b): partial('bill-row', ['b' => $b, 'back' => $back]); endforeach; ?>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="fin-list">
        <?php foreach ($rows as $b): partial('bill-row', ['b' => $b, 'back' => $back]); endforeach; ?>
    </div>
<?php endif; ?>
