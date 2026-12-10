<?php
$sens = fn($c) => (int) $c['restricted'] === 1;
?>
<div class="page-head">
    <h2>Categorias de despesa</h2>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/contas')) ?>">← Contas a pagar</a>
</div>
<p class="muted small">As categorias organizam as contas. <strong>Restrita</strong> esconde a categoria de quem não tiver permissão (hoje só o administrador usa o Contas a pagar, então todos veem; quando a equipe ganhar acesso, as restritas, como "Equipe e PJs", continuam só para quem puder). Categorias não são apagadas: desative para esconder da lista de escolha. As contas antigas continuam normais.</p>

<div class="panel" style="max-width:720px">
    <?php foreach ($categories as $c): ?>
        <form class="bill-cat" method="post" action="<?= e(url('/admin/contas/categorias/' . (int) $c['id'])) ?>">
            <?= csrf_field() ?>
            <input class="input" name="name" maxlength="60" value="<?= e($c['name']) ?>" aria-label="Nome da categoria" required>
            <label class="checkbox"><input type="checkbox" name="restricted" value="1"<?= $sens($c) ? ' checked' : '' ?>><span>Restrita</span></label>
            <label class="checkbox"><input type="checkbox" name="active" value="1"<?= (int) $c['active'] === 1 ? ' checked' : '' ?>><span>Ativa</span></label>
            <span class="small muted"><?= (int) $c['n_bills'] ?> <?= (int) $c['n_bills'] === 1 ? 'conta' : 'contas' ?></span>
            <button class="btn btn-ghost btn-sm" type="submit">Salvar</button>
        </form>
    <?php endforeach; ?>
</div>

<form class="panel" method="post" action="<?= e(url('/admin/contas/categorias')) ?>" style="max-width:720px">
    <?= csrf_field() ?>
    <h3 class="sub">Nova categoria</h3>
    <div class="form-grid">
        <div class="field"><label for="cat-name">Nome</label><input class="input" id="cat-name" name="name" maxlength="60" value="<?= e(old('name')) ?>" placeholder="Ex.: Marketing e anúncios" required></div>
        <div class="field"><label class="checkbox"><input type="checkbox" name="restricted" value="1"<?= !empty(old('restricted')) ? ' checked' : '' ?>><span>Restrita (só quem tem permissão vê)</span></label></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Criar categoria</button></div>
</form>
