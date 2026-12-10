<?php
/**
 * Uma linha da lista do Contas a pagar (painel admin): o que é, quem recebe, o valor, o vencimento, a situação e as ações.
 * Recebe: $b (conta, já com days/is_late), $back (caminho interno para voltar)
 */
$st = $b['status'];
if ($st === 'paid') {
    $tag = ['ok', 'Paga em ' . fmt_date($b['paid_on'])];
} elseif ($st === 'canceled') {
    $tag = ['', 'Cancelada'];
} elseif ($b['days'] < 0) {
    $tag = ['bad', 'Atrasada há ' . (-$b['days']) . ((-$b['days']) === 1 ? ' dia' : ' dias')];
} elseif ($b['days'] === 0) {
    $tag = ['warn', 'Vence hoje'];
} elseif ($b['days'] === 1) {
    $tag = ['warn', 'Vence amanhã'];
} else {
    $tag = ['', 'Vence em ' . $b['days'] . ' dias'];
}
$sub = [];
if (!empty($b['payee'])) {
    $sub[] = e($b['payee']);
}
$sub[] = e($b['category_name']) . (!empty($b['category_restricted']) ? ' · restrita' : '');
if (!empty($b['series_id'])) {
    $sub[] = 'repete todo mês' . ($b['seq'] ? ' (' . (int) $b['seq'] . ($b['series_months'] ? '/' . (int) $b['series_months'] : '') . ')' : '');
}
?>
<div class="fin-row<?= !empty($b['is_late']) ? ' is-late' : '' ?>">
    <div class="fin-who">
        <a class="fin-name" href="<?= e(url('/admin/contas/' . (int) $b['id'])) ?>"><?= e($b['description']) ?></a>
        <span class="small muted"><?= implode(' · ', $sub) ?></span>
        <?php if (!empty($b['notes'])): ?><span class="small muted"><?= e($b['notes']) ?></span><?php endif; ?>
    </div>
    <div class="fin-part">
        <strong class="num"><?= e(money((float) $b['amount'])) ?></strong>
        <?php if ($st === 'paid' && $b['paid_amount'] !== null && abs((float) $b['paid_amount'] - (float) $b['amount']) > 0.004): ?>
            <span class="small muted">pago <?= e(money((float) $b['paid_amount'])) ?></span>
        <?php endif; ?>
        <span class="small muted">vencimento <?= e(fmt_date($b['due_on'])) ?></span>
        <span><span class="tag<?= $tag[0] !== '' ? ' ' . e($tag[0]) : '' ?>"><?= e($tag[1]) ?></span></span>
    </div>
    <div class="fin-actions"><?php partial('bill-actions', ['b' => $b, 'back' => $back]); ?></div>
</div>
