<?php
$isEdit = (bool) $bill;
$action = $isEdit ? '/admin/contas/' . (int) $bill['id'] : '/admin/contas';
$val = fn($k, $d = '') => old($k, $bill[$k] ?? $d);
$amount = old('amount', $isEdit ? number_format((float) $bill['amount'], 2, ',', '') : '');
$status = $isEdit ? $bill['status'] : 'pending';
$locked = $status === 'paid'; // conta paga: valor e vencimento travados
$canceled = $status === 'canceled';
$oldCat = (int) old('category_id', $bill['category_id'] ?? 0);
$repeatOn = !empty($GLOBALS['NDO_OLD']) ? !empty(old('repeat')) : false;
?>
<div class="page-head"><h2><?= $isEdit ? 'Editar conta' : 'Nova conta' ?></h2></div>
<?php if ($isEdit && $series): ?>
    <p class="muted small">Esta conta faz parte de uma repetição mensal. Mudar aqui altera <strong>só esta conta</strong>. Para mudar o valor das próximas, use <a href="<?= e(url('/admin/contas/repeticoes/' . (int) $series['id'])) ?>">Contas que repetem</a>.</p>
<?php endif; ?>
<?php if ($canceled): ?>
    <div class="empty"><strong>Conta cancelada</strong>Reative-a (em <a href="<?= e(url('/admin/contas?f=canceled&m=' . date('Y-m', strtotime($bill['due_on'])))) ?>">Canceladas</a>) para poder editar.</div>
<?php else: ?>
<form class="panel" method="post" action="<?= e(url($action)) ?>" style="max-width:640px">
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field full"><label for="description">O que é</label><input class="input" id="description" name="description" maxlength="120" value="<?= e($val('description')) ?>" placeholder="Ex.: Aluguel da sala" required></div>
        <div class="field"><label for="category_id">Categoria</label>
            <select id="category_id" name="category_id" required>
                <option value="">Escolha...</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= $oldCat === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?><?= (int) $c['restricted'] === 1 ? ' (restrita)' : '' ?><?= (int) $c['active'] === 0 ? ' (inativa)' : '' ?></option>
                <?php endforeach; ?>
            </select>
            <p class="hint"><a href="<?= e(url('/admin/contas/categorias')) ?>">Criar ou editar categorias</a></p></div>
        <div class="field"><label for="payee">Quem recebe (opcional)</label><input class="input" id="payee" name="payee" maxlength="120" value="<?= e($val('payee')) ?>" placeholder="Ex.: Imobiliária, contador, nome do PJ"></div>
        <div class="field"><label for="amount">Valor (R$)</label><input class="input" id="amount" name="amount" inputmode="decimal" value="<?= e($amount) ?>" placeholder="Ex.: 1.250,00"<?= $locked ? ' readonly' : '' ?> required>
            <p class="hint"><?= $locked ? 'Conta já paga: o valor fica travado. Para mudar, volte a conta para "em aberto" (botão Desfazer).' : 'Até R$ 99.999,99. Só em reais.' ?></p></div>
        <div class="field"><label for="due_on"><?= $isEdit ? 'Vencimento' : 'Vence em' ?></label><input class="input" type="date" id="due_on" name="due_on" value="<?= e($val('due_on')) ?>"<?= $locked ? ' readonly' : '' ?> required></div>
        <div class="field full"><label for="notes">Observação (opcional)</label><input class="input" id="notes" name="notes" maxlength="300" value="<?= e($val('notes')) ?>" placeholder="Ex.: boleto no e-mail, contrato até dezembro"></div>
        <?php if (!$isEdit): ?>
        <div class="field full">
            <label class="checkbox"><input type="checkbox" name="repeat" value="1" id="repeat"<?= $repeatOn ? ' checked' : '' ?>><span>Repete todo mês (conta fixa)</span></label>
            <p class="hint">O sistema cria a conta de cada mês sozinho, no mesmo dia do vencimento acima (dia 31 vira o último dia dos meses menores). Você só marca "Paguei".</p>
        </div>
        <div class="field" id="months-field"><label for="months">Por quantos meses?</label><input class="input" type="number" id="months" name="months" min="2" max="<?= (int) \App\Services\Bills::MAX_MONTHS ?>" inputmode="numeric" value="<?= e(old('months')) ?>" placeholder="Sem fim">
            <p class="hint">Deixe em branco se não tem data para acabar. Dá para encerrar a qualquer momento em "Contas que repetem".</p></div>
        <?php endif; ?>
    </div>
    <div class="form-actions">
        <button class="btn" type="submit"><?= $isEdit ? 'Salvar' : 'Salvar conta' ?></button>
        <a class="btn btn-ghost" href="<?= e(url('/admin/contas')) ?>">Cancelar</a>
    </div>
</form>
<?php endif; ?>
