<?php
use App\Services\Leads;

/**
 * Quadro Perdidos (Atualização 18): quem Perdeu fica em colunas de 15, 30, 45, 60 e 75 dias. Cada contato registrado passa o cartão para a
 * coluna seguinte (15 dias depois do contato anterior); depois do último os contatos ficam concluídos. Todo lead perdido já está na Base para conversão.
 */
$days = array_column($columns, 'days');
$link = function (array $over = []) use ($f) {
    $m = array_filter(array_merge($f, $over), fn($v) => $v !== '' && $v !== null && $v !== 'lostnew');
    return url('/admin/crm/perdidos') . ($m ? '?' . http_build_query($m) : '');
};
$hasFilters = $f['q'] !== '' || $f['reason'] !== '' || $f['temp'] !== '' || $f['f'] !== '';
$quick = ['' => ['No quadro', $counts['board']], 'late' => ['Contato atrasado', $counts['late']], 'today' => ['Contato para hoje', $counts['today']]];
$backHere = current_path();
$last = count($columns) - 1;
?>
<div class="page-head ppage-head">
    <div>
        <?php ob_start(); ?>Quem Perdeu continua sendo lembrado: contato aos <?= e(implode(', ', array_slice($days, 0, -1))) ?><?= count($days) > 1 ? ' e ' : '' ?><?= (int) end($days) ?> dias. Registre o contato (consegui falar ou não) e o cartão passa para a coluna seguinte. Depois do último, os contatos terminam. Quem Perdeu já está na Base para conversão (lista para campanhas), mesmo antes de terminar os contatos.<?php $intro = ob_get_clean(); ?>
        <h2>Perdidos: retomar contato <?= m_help_html($intro) ?></h2>
        <p class="muted small u-m-4-0-0 m-hide"><?= $intro ?></p>
    </div>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/crm/configurar')) ?>"><?= icon('gear', 18) ?> Prazos: <?= e(implode(', ', $days)) ?> dias</a>
</div>

<form class="pfilters kb-filters m-more-wrap<?= ($f['temp'] !== '' || $f['reason'] !== '') ? ' is-open' : '' ?>" method="get" action="<?= e(url('/admin/crm/perdidos')) ?>">
    <input type="hidden" name="f" value="<?= e($f['f']) ?>">
    <div class="pf-row">
        <div class="pf-search">
            <span class="pf-ico"><?= icon('search', 18) ?></span>
            <label class="sr-only" for="q">Buscar</label>
            <input class="input" type="search" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Nome, WhatsApp, e-mail ou Instagram">
        </div>
        <label class="sr-only" for="temp">Temperatura</label>
        <select id="temp" name="temp" class="m-sec" data-autosubmit>
            <option value="">Temperatura</option>
            <?php foreach (Leads::TEMPS as $k => $label): ?><option value="<?= e($k) ?>"<?= $f['temp'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <label class="sr-only" for="reason">Motivo da perda</label>
        <select id="reason" name="reason" class="m-sec" data-autosubmit>
            <option value="">Motivo da perda</option>
            <?php foreach ($reasons as $rs): ?><option value="<?= (int) $rs['id'] ?>"<?= $f['reason'] === (string) $rs['id'] ? ' selected' : '' ?>><?= e($rs['name']) ?><?= $rs['active'] ? '' : ' (desativado)' ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-sm pf-go" type="submit" aria-label="Buscar" title="Buscar"><?= icon('search', 18) ?><span class="pf-go-t">Buscar</span></button>
    </div>
    <?= m_more_btn('Filtros', 'Menos filtros', $f['temp'] !== '' || $f['reason'] !== '') ?>
</form>

<div class="chips quick" role="group" aria-label="Atalhos">
    <?php foreach ($quick as $k => [$label, $n]): ?>
        <a class="chip" href="<?= e($link(['f' => $k])) ?>"<?= $f['f'] === $k ? ' aria-current="true"' : '' ?>><?= e($label) ?> <span class="chip-n">(<?= (int) $n ?>)</span></a>
    <?php endforeach; ?>
    <?php if ($hasFilters): ?><a class="chip chip-clear" href="<?= e(url('/admin/crm/perdidos')) ?>">Limpar filtros</a><?php endif; ?>
</div>
<div class="kb-bar">
    <p class="kb-sum small muted">
        <strong class="kb-sum-n"><?= (int) $total ?></strong> <?= $total === 1 ? 'lead no quadro' : 'leads no quadro' ?><?= $hasFilters ? ' (com os filtros)' : '' ?>
    </p>
    <div class="kb-nav" data-board-nav hidden>
        <button class="kb-arrow" type="button" data-board-go="-1" aria-label="Ver as colunas anteriores" title="Colunas anteriores">‹</button>
        <button class="kb-arrow" type="button" data-board-go="1" aria-label="Ver as próximas colunas" title="Próximas colunas">›</button>
    </div>
</div>

<div class="kboard kboard-lost" data-board data-lostboard data-csrf="<?= e(csrf_token()) ?>" role="list" aria-label="Leads perdidos por prazo de contato">
    <?php foreach ($columns as $i => $col):
        $step = (int) $col['step'];
        $gap = $i === 0 ? null : $col['days'] - $columns[$i - 1]['days'];
        $nextCol = $columns[$i + 1] ?? null; ?>
    <section class="kcol kcol-lostcol" role="listitem" data-step="<?= $step ?>" data-name="<?= e($col['label']) ?>" aria-labelledby="lh<?= $step ?>">
        <header class="kcol-h">
            <h3 id="lh<?= $step ?>"><?= e($col['label']) ?></h3>
            <span class="kcol-n" data-count-wrap title="<?= (int) $col['total'] ?> <?= (int) $col['total'] === 1 ? 'lead' : 'leads' ?> neste prazo"><span data-count><?= (int) $col['total'] ?></span> <span data-unit><?= (int) $col['total'] === 1 ? 'lead' : 'leads' ?></span></span>
        </header>
        <p class="kcol-sum small"><?= e($col['title']) ?> · <?= $gap === null ? $col['days'] . ' dias depois da perda' : $gap . ' dias depois do contato anterior' ?></p>
        <div class="kcol-body">
            <?php foreach ($col['cards'] as $r): $id = (int) $r['id'];
                $fu = Leads::followUp($r);
                $hint = $nextCol
                    ? 'Depois deste contato, ' . first_name($r['name']) . ' vai para a coluna de ' . $nextCol['days'] . ' dias, com o próximo contato ' . ($nextCol['days'] - $col['days']) . ' dias depois.'
                    : 'Este é o último contato. Depois dele, os contatos de ' . first_name($r['name']) . ' terminam (ele segue na Base para conversão).'; ?>
            <article class="kcard" draggable="true" data-lead="<?= $id ?>" data-name="<?= e($r['name']) ?>" data-attempt="<?= e(url('/admin/crm/' . $id . '/perdido-contato')) ?>" data-hint="<?= e($hint) ?>" data-days="<?= (int) $col['days'] ?>" data-temp="<?= e($r['temperature']) ?>">
                <div class="kc-top">
                    <a class="kc-name" href="<?= e(url('/admin/crm/' . $id)) ?>"><?= e($r['name']) ?></a>
                    <span class="temp temp-<?= e($r['temperature']) ?>"><?= e(Leads::TEMPS[$r['temperature']] ?? $r['temperature']) ?></span>
                </div>
                <p class="kc-meta small muted">Perdeu <?= e(Leads::agoText($r['lost_at'])) ?><?= $r['reason_name'] ? ' · ' . e($r['reason_name']) : '' ?></p>
                <p class="kc-fu">
                    <?php if ($fu['state'] === 'none'): ?><span class="fu fu-none">Sem contato programado</span>
                    <?php else: ?><span class="fu fu-<?= e($fu['state']) ?>"><?= e($fu['state'] === 'late' ? 'Contato ' . $fu['text'] : ($fu['state'] === 'today' ? 'Contato hoje' : 'Contato ' . $fu['text'])) ?></span>
                        <span class="small muted"><?= e(substr(fmt_date($r['next_on']), 0, 5)) ?></span><?php endif; ?>
                </p>
                <?php if ($r['last_result']): ?>
                <p class="kc-lastc small<?= $r['last_result'] === 'talked' ? ' is-talked' : '' ?>"<?= $r['last_note'] ? ' title="' . e($r['last_note']) . '"' : '' ?>>
                    Último contato: <strong><?= $r['last_result'] === 'talked' ? 'consegui falar' : 'não consegui falar' ?></strong><?= $r['last_note'] ? ' · ' . e(mb_strimwidth((string) $r['last_note'], 0, 60, '…')) : '' ?>
                </p>
                <?php endif; ?>
                <div class="kc-acts">
                    <a class="btn btn-sm" href="<?= e(url('/admin/crm/' . $id . '#contato')) ?>" data-attempt-open><?= icon('chat', 16) ?> Registrar contato</a>
                    <form class="u-d-inline" method="post" action="<?= e(url('/admin/crm/' . $id . '/reabrir')) ?>" data-confirm="<?= e(first_name($r['name']) . ' voltou a conversar? O lead sai dos Perdidos e volta para o funil, com retorno para hoje.') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="talking" value="1">
                        <input type="hidden" name="back" value="<?= e($backHere) ?>">
                        <button class="btn btn-ghost btn-sm" type="submit" title="Reabre o lead no funil, em Em Conversa"><?= icon('refresh', 16) ?> Voltou a conversar</button>
                    </form>
                </div>
            </article>
            <?php endforeach; ?>
            <p class="kcol-empty small muted"<?= $col['cards'] ? ' hidden' : '' ?> data-empty>Nenhum lead neste prazo.</p>
            <?php if ($col['more'] > 0): ?><p class="kcol-more small muted">+ <?= (int) $col['more'] ?> <?= $col['more'] === 1 ? 'lead' : 'leads' ?> (use a busca ou os filtros para achar)</p><?php endif; ?>
        </div>
    </section>
    <?php endforeach; ?>
    <section class="kcol kcol-final kcol-base" role="listitem" data-base data-name="Contatos concluídos" aria-labelledby="lhbase">
        <header class="kcol-h">
            <h3 id="lhbase"><?= icon('users', 16) ?> Contatos concluídos</h3>
            <span class="kcol-n"><?= (int) $done ?> <?= $done === 1 ? 'lead' : 'leads' ?></span>
        </header>
        <p class="kcol-sum small">Terminou os contatos de <?= (int) $days[$last] ?> dias. Sai do quadro, mas segue na Base para conversão, para campanhas.</p>
        <div class="kcol-body">
            <a class="kcol-more small" href="<?= e(url('/admin/crm/base?cad=done')) ?>">Ver na Base para conversão</a>
        </div>
    </section>
</div>

<dialog class="dlg" id="attempt-dialog" aria-labelledby="attempt-title">
    <form method="post" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="back" value="<?= e($backHere) ?>">
        <h3 id="attempt-title">Contato com <span data-dlg-name></span></h3>
        <p class="muted small" data-dlg-hint></p>
        <fieldset class="dlg-field">
            <legend>Conseguiu falar com o lead?</legend>
            <label class="checkbox mb"><input type="radio" name="spoke" value="1" required><span>Consegui falar</span></label>
            <label class="checkbox mb"><input type="radio" name="spoke" value="0"><span>Não consegui</span></label>
        </fieldset>
        <label for="a_note">Observação (opcional)</label>
        <textarea class="input u-minh-80 u-mb-8" id="a_note" name="note" maxlength="300" placeholder="Ex.: pediu para falar de novo no mês que vem"></textarea>
        <label for="a_temp">Temperatura (opcional)</label>
        <select class="u-w-100pct" id="a_temp" name="temperature">
            <option value="">Manter como está</option>
            <?php foreach (Leads::TEMPS as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <p class="dlg-err small" data-dlg-error role="alert" hidden></p>
        <div class="dlg-actions">
            <button class="btn btn-ghost btn-sm" type="button" data-dlg-close>Cancelar</button>
            <button class="btn btn-sm" type="submit">Salvar contato</button>
        </div>
    </form>
</dialog>
