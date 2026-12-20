<?php
/**
 * Abas do CRM: Funil | Follow-up | Lista | Perdidos | Base | Configurar.
 * $active: 'board' (Funil), 'follow' (Follow-up), 'leads' (Lista), 'lost' (Perdidos), 'base' (Base de não convertidos) ou 'config'.
 * Funil, Follow-up e Lista mostram os mesmos leads em aberto, de três jeitos: por etapa, por prazo do retorno e em tabela.
 * Perdidos (quadro 15, 30, 45, 60 e 75 dias) e Base (lista guardada para campanhas) são de quem Perdeu (Atualização 18).
 */
$active = $active ?? 'leads';
$attn = \App\Services\Leads::attention();
$due = (int) ($attn['due'] ?? 0);
$lostDue = (int) ($attn['lost_due'] ?? 0);
?>
<nav class="tabs scroll" aria-label="CRM">
    <a href="<?= e(url('/admin/crm/quadro')) ?>"<?= $active === 'board' ? ' aria-current="page"' : '' ?>>Funil</a>
    <a href="<?= e(url('/admin/crm/follow-up')) ?>"<?= $active === 'follow' ? ' aria-current="page"' : '' ?>>Follow-up<?php if ($due > 0): ?> <b class="tab-n" title="<?= $due ?> <?= $due === 1 ? 'retorno atrasado ou para hoje' : 'retornos atrasados ou para hoje' ?>"><?= $due ?></b><?php endif; ?></a>
    <a href="<?= e(url('/admin/crm')) ?>"<?= $active === 'leads' ? ' aria-current="page"' : '' ?>>Lista</a>
    <a href="<?= e(url('/admin/crm/perdidos')) ?>"<?= $active === 'lost' ? ' aria-current="page"' : '' ?>>Perdidos<?php if ($lostDue > 0): ?> <b class="tab-n" title="<?= $lostDue ?> <?= $lostDue === 1 ? 'contato atrasado ou para hoje' : 'contatos atrasados ou para hoje' ?>"><?= $lostDue ?></b><?php endif; ?></a>
    <a href="<?= e(url('/admin/crm/base')) ?>"<?= $active === 'base' ? ' aria-current="page"' : '' ?>>Base</a>
    <a href="<?= e(url('/admin/crm/configurar')) ?>"<?= $active === 'config' ? ' aria-current="page"' : '' ?>>Configurar</a>
</nav>
