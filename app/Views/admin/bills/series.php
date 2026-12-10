<?php
$base = '/admin/contas';
$frase = function (array $s): string {
    $dia = (int) $s['day_of_month'];
    $ate = $s['months'] !== null ? $s['months'] . ' meses' : 'sem fim';
    return 'todo dia ' . $dia . ' · ' . $ate . ' · desde ' . fmt_date($s['start_on']);
};
?>
<div class="page-head">
    <h2><?= $edit ? 'Editar repetição' : 'Contas que repetem' ?></h2>
    <a class="btn btn-ghost btn-sm" href="<?= e(url($edit ? $base . '/repeticoes' : $base)) ?>">← <?= $edit ? 'Contas que repetem' : 'Contas a pagar' ?></a>
</div>

<?php if ($edit): ?>
    <p class="muted small">Muda a descrição, a categoria, quem recebe, o valor e a observação das <strong>contas em aberto que ainda vão vencer</strong> (de hoje em diante). O que já venceu ou já foi pago não muda. O dia do mês e o início não mudam aqui: se precisar, encerre esta repetição e crie outra em "Nova conta".</p>
    <form class="panel" method="post" action="<?= e(url($base . '/repeticoes/' . (int) $edit['id'])) ?>" style="max-width:640px">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field full"><label for="description">O que é</label><input class="input" id="description" name="description" maxlength="120" value="<?= e(old('description', $edit['description'])) ?>" required></div>
            <div class="field"><label for="category_id">Categoria</label>
                <select id="category_id" name="category_id" required>
                    <?php $oc = (int) old('category_id', $edit['category_id']); foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"<?= $oc === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?><?= (int) $c['restricted'] === 1 ? ' (restrita)' : '' ?><?= (int) $c['active'] === 0 ? ' (inativa)' : '' ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label for="payee">Quem recebe (opcional)</label><input class="input" id="payee" name="payee" maxlength="120" value="<?= e(old('payee', $edit['payee'] ?? '')) ?>"></div>
            <div class="field"><label for="amount">Valor (R$)</label><input class="input" id="amount" name="amount" inputmode="decimal" value="<?= e(old('amount', number_format((float) $edit['amount'], 2, ',', ''))) ?>" required></div>
            <div class="field"><label>Quando</label><p class="small muted" style="margin:8px 0 0"><?= e($frase($edit)) ?></p></div>
            <div class="field full"><label for="notes">Observação (opcional)</label><input class="input" id="notes" name="notes" maxlength="300" value="<?= e(old('notes', $edit['notes'] ?? '')) ?>"></div>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Salvar</button>
            <a class="btn btn-ghost" href="<?= e(url($base . '/repeticoes')) ?>">Cancelar</a>
        </div>
    </form>
<?php else: ?>
    <p class="muted small">As contas fixas que se repetem todo mês. O sistema cria sozinho a conta de cada mês (as dos próximos ~2 meses ficam sempre prontas). Para criar uma nova, use <a href="<?= e(url($base . '/nova')) ?>">Nova conta</a> e marque "Repete todo mês".</p>
    <?php if (!$series): ?>
        <div class="empty"><strong>Nenhuma conta repete ainda</strong>Em "Nova conta", marque "Repete todo mês" para aluguel, internet, sistemas, contador...</div>
    <?php else: ?>
        <div class="fin-list">
            <?php foreach ($series as $s): $on = (int) $s['active'] === 1; ?>
                <div class="fin-row">
                    <div class="fin-who">
                        <strong class="fin-name"><?= e($s['description']) ?></strong>
                        <span class="small muted"><?= e($s['category_name']) ?><?= (int) $s['category_restricted'] === 1 ? ' · restrita' : '' ?><?= !empty($s['payee']) ? ' · ' . e($s['payee']) : '' ?></span>
                        <span class="small muted"><?= e($frase($s)) ?></span>
                    </div>
                    <div class="fin-part">
                        <strong class="num"><?= e(money($s['amount'])) ?> <span class="small muted">por mês</span></strong>
                        <span class="small muted"><?= (int) $s['n_made'] ?> <?= (int) $s['n_made'] === 1 ? 'conta criada' : 'contas criadas' ?><?= $on && $s['next_due'] ? ' · próxima: ' . e(fmt_date($s['next_due'])) : '' ?></span>
                        <span><span class="tag<?= $on ? ' ok' : '' ?>"><?= $on ? 'Ativa' : 'Encerrada' ?></span></span>
                    </div>
                    <div class="fin-actions">
                        <?php if ($on): ?>
                            <a class="btn btn-ghost btn-sm" href="<?= e(url($base . '/repeticoes/' . (int) $s['id'])) ?>">Editar</a>
                            <form class="inline-form" method="post" action="<?= e(url($base . '/repeticoes/' . (int) $s['id'] . '/encerrar')) ?>" data-confirm="Encerrar esta repetição? O sistema para de criar as contas dos próximos meses e as que ainda vão vencer (depois de hoje) são canceladas. O que já venceu ou foi pago continua.">
                                <?= csrf_field() ?>
                                <button class="btn btn-ghost btn-sm" type="submit">Encerrar</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
