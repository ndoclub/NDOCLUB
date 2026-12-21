<?php
/**
 * "Ver como" do Funil (Atualização 20.1): os MESMOS leads em aberto, de três jeitos.
 * $active: 'board' (Por etapa, o quadro), 'follow' (Follow-up, por prazo do retorno) ou 'leads' (Lista, em tabela).
 * O resto do CRM (Perdidos, Base para conversão e Configurar) é escolhido no menu lateral, em Comercial; por isso não há mais barra de abas repetida.
 */
$active = $active ?? 'board';
$due = (int) (\App\Services\Leads::attention()['due'] ?? 0);
?>
<nav class="seg" aria-label="Ver os leads como">
    <span class="seg-lbl">Ver como</span>
    <a href="<?= e(url('/admin/crm/quadro')) ?>"<?= $active === 'board' ? ' aria-current="page"' : '' ?>>Por etapa</a>
    <a href="<?= e(url('/admin/crm/follow-up')) ?>"<?= $active === 'follow' ? ' aria-current="page"' : '' ?>>Follow-up<?php if ($due > 0): ?> <b class="tab-n" title="<?= $due ?> <?= $due === 1 ? 'retorno atrasado ou para hoje' : 'retornos atrasados ou para hoje' ?>"><?= $due ?></b><?php endif; ?></a>
    <a href="<?= e(url('/admin/crm')) ?>"<?= $active === 'leads' ? ' aria-current="page"' : '' ?>>Lista</a>
</nav>
