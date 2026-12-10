<?php
/**
 * Botões de uma conta a pagar (painel admin).
 * - Em aberto: "Paguei" (hoje, valor cheio; "Data/valor" abre os campos para mudar) com clipe do comprovante, "Editar" e "Cancelar".
 * - Paga: "Comprovante" (ou anexar) e "Desfazer".
 * - Cancelada: "Reativar".
 * Recebe: $b (conta), $back (caminho interno para voltar)
 */
$id = (int) $b['id'];
$st = $b['status'];
$hasProof = !empty($b['proof_file']);
$act = fn(string $a) => e(url('/admin/contas/' . $id . '/' . $a));
?>
<?php if ($st === 'canceled'): ?>
    <form class="inline-form" method="post" action="<?= $act('reativar') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <button class="btn btn-ghost btn-sm" type="submit">Reativar</button>
    </form>
<?php elseif ($st === 'pending'): ?>
    <form class="inline-form wrap" method="post" action="<?= $act('pagar') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <details class="bill-more">
            <summary class="btn btn-ghost btn-sm" title="Pagou em outro dia ou um valor diferente?">Data/valor</summary>
            <div class="bill-more-body">
                <label class="small">Pago em<input class="input" type="date" name="paid_on" value="<?= e(today()) ?>" max="<?= e(today()) ?>"></label>
                <label class="small">Valor pago (R$)<input class="input" name="paid_amount" inputmode="decimal" placeholder="<?= e(number_format((float) $b['amount'], 2, ',', '')) ?>"></label>
            </div>
        </details>
        <label class="btn btn-ghost btn-sm file-btn" title="Anexar comprovante (foto ou PDF)"><?= icon('clip', 16) ?><span class="sr-only">Anexar comprovante</span><input type="file" name="proof" accept="image/*,application/pdf" data-file-btn></label>
        <button class="btn btn-sm" type="submit">Paguei</button>
    </form>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/contas/' . $id)) ?>">Editar</a>
    <form class="inline-form" method="post" action="<?= $act('cancelar') ?>" data-confirm="Cancelar esta conta? Ela sai das somas (use quando foi lançada por engano ou não vai mais ser paga).">
        <?= csrf_field() ?>
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <button class="btn btn-ghost btn-sm" type="submit">Cancelar</button>
    </form>
<?php else: ?>
    <?php if ($hasProof): ?>
        <a class="btn btn-ghost btn-sm" href="<?= $act('comprovante') ?>" target="_blank" rel="noopener"><?= icon('clip', 16) ?> Comprovante</a>
    <?php else: ?>
        <form class="inline-form" method="post" action="<?= $act('comprovante') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="back" value="<?= e($back) ?>">
            <label class="btn btn-ghost btn-sm file-btn" title="Anexar comprovante (foto ou PDF)"><?= icon('clip', 16) ?><span class="sr-only">Anexar comprovante</span><input type="file" name="proof" accept="image/*,application/pdf" required data-file-btn></label>
            <button class="btn btn-ghost btn-sm" type="submit">Anexar</button>
        </form>
    <?php endif; ?>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/contas/' . $id)) ?>">Editar</a>
    <form class="inline-form" method="post" action="<?= $act('desfazer') ?>" data-confirm="Voltar esta conta para &quot;em aberto&quot;?">
        <?= csrf_field() ?>
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <button class="btn btn-ghost btn-sm" type="submit">Desfazer</button>
    </form>
<?php endif; ?>
