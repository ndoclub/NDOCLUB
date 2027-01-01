<?php
use App\Services\Leads;

/**
 * Funil (Kanban) do CRM: os mesmos leads em aberto da Lista, em colunas por etapa (Novo lead → Em Conversa → Proposta enviada/Negociação),
 * e no fim as duas colunas finais, só de consulta: Ganhou (virou paciente) e Perdeu (segue no quadro Perdidos). Atualização 16.
 * Soltar um cartão em Perdeu abre uma janelinha só com o motivo e marca como perdido na hora (Atualização 18).
 */
$link = function (array $over = []) use ($f) {
    $m = array_filter(array_merge($f, $over), fn($v) => $v !== '' && $v !== null);
    return url('/admin/crm/quadro') . ($m ? '?' . http_build_query($m) : '');
};
$hasFilters = $f['q'] !== '' || $f['temp'] !== '' || $f['source'] !== '' || $f['f'] !== '';
$quick = [
    '' => ['Em aberto', $counts['open']], 'late' => ['Retorno atrasado', $counts['late']], 'today' => ['Retorno hoje', $counts['today']],
    'hot' => ['Quentes', $counts['hot']], 'chase' => ['Hora de decidir', $counts['chase']],
];
$backHere = current_path();
?>
<div class="page-head ppage-head">
    <div>
        <?php ob_start(); ?>Quem ainda não é paciente, em colunas por etapa do funil. Arraste o cartão para a etapa em que o lead está agora; no fim, solte em Ganhou (virou paciente) ou em Perdeu (escolha o motivo e pronto: ele vai para o quadro Perdidos). Para ver por prazo de retorno, use o botão Follow-up (Ver como).<?php $intro = ob_get_clean(); ?>
        <h2>Funil <?= m_help_html($intro) ?></h2>
        <p class="muted small u-m-4-0-0 m-hide"><?= $intro ?></p>
    </div>
    <a class="btn btn-sm" href="<?= e(url('/admin/crm/novo')) ?>"><?= icon('plus', 18) ?> Novo lead</a>
</div>
<?php partial('crm-views', ['active' => 'board']); ?>

<form class="pfilters kb-filters m-more-wrap<?= ($f['temp'] !== '' || $f['source'] !== '') ? ' is-open' : '' ?>" method="get" action="<?= e(url('/admin/crm/quadro')) ?>">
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
        <label class="sr-only" for="source">Origem</label>
        <select id="source" name="source" class="m-sec" data-autosubmit>
            <option value="">Origem</option>
            <?php foreach ($sources as $s): ?><option value="<?= (int) $s['id'] ?>"<?= $f['source'] === (string) $s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?><?= $s['active'] ? '' : ' (desativada)' ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-sm pf-go" type="submit" aria-label="Buscar" title="Buscar"><?= icon('search', 18) ?><span class="pf-go-t">Buscar</span></button>
    </div>
    <?= m_more_btn('Filtros', 'Menos filtros', $f['temp'] !== '' || $f['source'] !== '') ?>
</form>

<div class="chips quick" role="group" aria-label="Atalhos">
    <?php foreach ($quick as $k => [$label, $n]): ?>
        <a class="chip" href="<?= e($link(['f' => $k])) ?>"<?= $f['f'] === $k ? ' aria-current="true"' : '' ?>><?= e($label) ?> <span class="chip-n">(<?= (int) $n ?>)</span></a>
    <?php endforeach; ?>
    <?php if ($hasFilters): ?><a class="chip chip-clear" href="<?= e(url('/admin/crm/quadro')) ?>">Limpar filtros</a><?php endif; ?>
</div>
<div class="kb-bar">
    <p class="kb-sum small muted">
        <strong class="kb-sum-n"><?= (int) $total ?></strong> <?= $total === 1 ? 'lead no funil' : 'leads no funil' ?><?= $hasFilters ? ' (com os filtros)' : '' ?>
    </p>
    <?php /* só aparece (via JavaScript) quando as colunas não cabem na tela: evita arrastar a barra de rolagem */ ?>
    <div class="kb-nav" data-board-nav hidden>
        <button class="kb-arrow" type="button" data-board-go="-1" aria-label="Ver as colunas anteriores" title="Colunas anteriores">‹</button>
        <button class="kb-arrow" type="button" data-board-go="1" aria-label="Ver as próximas colunas" title="Próximas colunas">›</button>
    </div>
</div>

<?php if (!$columns): ?>
    <div class="empty"><strong>Nenhuma etapa ativa</strong>Ative ou crie as etapas do funil em Configurar.</div>
<?php else: ?>
<div class="kboard" data-board data-csrf="<?= e(csrf_token()) ?>" role="list" aria-label="Funil de leads por etapa">
    <?php foreach ($columns as $col): $st = $col['stage']; $sid = (int) $st['id']; ?>
    <section class="kcol" role="listitem" data-stage="<?= $sid ?>" data-name="<?= e($st['name']) ?>" data-active="<?= (int) $st['active'] ?>"<?= !empty($col['chase']) ? ' data-chase-col' : '' ?> aria-labelledby="kh<?= $sid ?>">
        <header class="kcol-h">
            <h3 id="kh<?= $sid ?>"><?= e($st['name']) ?><?= (int) $st['active'] ? '' : ' <span class="small muted">(desativada)</span>' ?></h3>
            <span class="kcol-n" data-count-wrap title="<?= (int) $col['total'] ?> <?= (int) $col['total'] === 1 ? 'lead' : 'leads' ?> nesta etapa"><span data-count><?= (int) $col['total'] ?></span> <span data-unit><?= (int) $col['total'] === 1 ? 'lead' : 'leads' ?></span></span>
        </header>
        <?php if (!empty($col['chase'])): ?>
            <p class="kcol-sum small">Cada contato "Sem resposta" soma 1 cobrança, até <?= (int) $chaseMax ?>; depois, decida: Ganhou ou Perdeu.</p>
        <?php endif; ?>
        <div class="kcol-body">
            <?php foreach ($col['cards'] as $r): $id = (int) $r['id']; $fu = Leads::followUp($r);
                $ch = !empty($col['chase']) ? Leads::chaseInfo((int) $r['chase_n'], $r['chase_since'] ?? null) : null; ?>
            <article class="kcard" draggable="true" data-lead="<?= $id ?>" data-name="<?= e($r['name']) ?>" data-lose="<?= e(url('/admin/crm/' . $id . '/perder')) ?>">
                <div class="kc-top">
                    <a class="kc-name" href="<?= e(url('/admin/crm/' . $id)) ?>"><?= e($r['name']) ?></a>
                    <span class="temp temp-<?= e($r['temperature']) ?>"><?= e(Leads::TEMPS[$r['temperature']] ?? $r['temperature']) ?></span>
                </div>
                <?php if ($r['source_name']): ?>
                <p class="kc-meta small muted">via <?= e($r['source_name']) ?></p>
                <?php endif; ?>
                <?php if ($ch): ?><p class="kc-chase"><span class="chase<?= $ch['due'] ? ' chase-due' : '' ?>" data-chase title="<?= e($ch['hint'] !== '' ? $ch['hint'] : 'Quantas vezes você já cobrou o retorno desta proposta.') ?>"><?= e($ch['text']) ?></span></p><?php endif; ?>
                <p class="kc-fu">
                    <?php if ($fu['state'] === 'dnc'): ?><span class="fu fu-dnc">Não contatar</span>
                    <?php elseif ($fu['state'] === 'none'): ?><span class="fu fu-none">Sem retorno programado</span>
                    <?php else: ?><span class="fu fu-<?= e($fu['state']) ?>"><?= e($fu['state'] === 'late' ? 'Retorno ' . $fu['text'] : ($fu['state'] === 'today' ? 'Retorno hoje' : 'Retorno ' . $fu['text'])) ?></span>
                        <span class="small muted"><?= e(substr(fmt_date($r['next_on']), 0, 5)) ?></span><?php endif; ?>
                </p>
                <div class="kc-foot">
                    <span class="small muted kc-last"><?= $r['last_contact_at'] ? 'Contato ' . e(Leads::agoText($r['last_contact_at'])) : 'Nunca contatado' ?></span>
                    <?php $kcWa = $fu['state'] === 'dnc' ? null : wa_phone_url((string) ($r['phone'] ?? ''), ''); if ($kcWa): ?><a class="btn btn-ghost btn-sm kc-wa" href="<?= e($kcWa) ?>" target="_blank" rel="noopener" draggable="false" aria-label="Abrir o WhatsApp de <?= e($r['name']) ?>"><?= icon('chat', 16) ?> WhatsApp</a><?php endif; ?>
                </div>
                <form class="kc-move" method="post" action="<?= e(url('/admin/crm/' . $id . '/etapa')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="back" value="<?= e($backHere) ?>">
                    <label class="sr-only" for="mv<?= $id ?>">Mover <?= e($r['name']) ?> para</label>
                    <select id="mv<?= $id ?>" name="stage_id">
                        <option value="">Mover para…</option>
                        <?php foreach ($moveStages as $ms): if ((int) $ms['id'] === $sid) { continue; } ?><option value="<?= (int) $ms['id'] ?>"><?= e($ms['name']) ?></option><?php endforeach; ?>
                        <optgroup label="Finalizar">
                            <option value="won">Ganhou: converter em paciente…</option>
                            <option value="lost">Perdeu: marcar como perdido…</option>
                        </optgroup>
                    </select>
                    <button class="btn btn-ghost btn-sm" type="submit">Mover</button>
                </form>
            </article>
            <?php endforeach; ?>
            <p class="kcol-empty small muted"<?= $col['cards'] ? ' hidden' : '' ?> data-empty>Nenhum lead nesta etapa.<?= $hasFilters ? '' : ' Arraste um cartão para cá.' ?></p>
            <?php if ($col['more'] > 0): ?>
            <a class="kcol-more small" href="<?= e(url('/admin/crm?stage=' . $sid . ($f['q'] !== '' ? '&q=' . urlencode($f['q']) : '') . ($f['temp'] !== '' ? '&temp=' . urlencode($f['temp']) : '') . ($f['source'] !== '' ? '&source=' . urlencode($f['source']) : '') . ($f['f'] !== '' ? '&f=' . urlencode($f['f']) : ''))) ?>">+ <?= (int) $col['more'] ?> <?= $col['more'] === 1 ? 'lead' : 'leads' ?> na Lista</a>
            <?php endif; ?>
        </div>
    </section>
    <?php endforeach; ?>
    <section class="kcol kcol-final kcol-won" role="listitem" data-final-to="won" data-name="Ganhou" aria-labelledby="khwon">
        <header class="kcol-h">
            <h3 id="khwon"><?= icon('trophy', 16) ?> Ganhou</h3>
            <span class="kcol-n" data-count-wrap><span data-count><?= (int) $won['total'] ?></span> <span data-unit><?= (int) $won['total'] === 1 ? 'lead' : 'leads' ?></span></span>
        </header>
        <p class="kcol-sum small">Virou paciente neste mês. Para entrar aqui, solte o cartão e conclua a conversão.</p>
        <div class="kcol-body">
            <?php foreach ($won['cards'] as $r): $id = (int) $r['id']; ?>
            <article class="kcard kcard-final" data-lead="<?= $id ?>" data-name="<?= e($r['name']) ?>">
                <div class="kc-top">
                    <a class="kc-name" href="<?= e(url('/admin/crm/' . $id)) ?>"><?= e($r['name']) ?></a>
                    <span class="temp temp-<?= e($r['temperature']) ?>"><?= e(Leads::TEMPS[$r['temperature']] ?? $r['temperature']) ?></span>
                </div>
                <?php if ($r['source_name']): ?><p class="kc-meta small muted">via <?= e($r['source_name']) ?></p><?php endif; ?>
                <p class="kc-fu"><span class="fu fu-scheduled">Virou paciente em <?= e(substr(fmt_date($r['converted_at']), 0, 5)) ?></span></p>
            </article>
            <?php endforeach; ?>
            <p class="kcol-empty small muted"<?= $won['cards'] ? ' hidden' : '' ?> data-empty>Ninguém virou paciente neste mês ainda.</p>
            <a class="kcol-more small" href="<?= e(url('/admin/crm?f=won')) ?>">Ver todos os que ganhou</a>
        </div>
    </section>
    <section class="kcol kcol-final kcol-lost" role="listitem" data-final-to="lost" data-name="Perdeu" aria-labelledby="khlost">
        <header class="kcol-h">
            <h3 id="khlost"><?= icon('flag', 16) ?> Perdeu</h3>
            <span class="kcol-n" data-count-wrap><span data-count><?= (int) $lost['total'] ?></span> <span data-unit><?= (int) $lost['total'] === 1 ? 'lead' : 'leads' ?></span></span>
        </header>
        <p class="kcol-sum small">Já está na Base para conversão e segue no quadro Perdidos: contato aos <?= e(implode(', ', Leads::recoveryDays())) ?> dias.</p>
        <div class="kcol-body">
            <?php foreach ($lost['cards'] as $r): $id = (int) $r['id']; $rs = Leads::recoveryState($r); ?>
            <article class="kcard kcard-final" data-lead="<?= $id ?>" data-name="<?= e($r['name']) ?>">
                <div class="kc-top">
                    <a class="kc-name" href="<?= e(url('/admin/crm/' . $id)) ?>"><?= e($r['name']) ?></a>
                    <span class="temp temp-<?= e($r['temperature']) ?>"><?= e(Leads::TEMPS[$r['temperature']] ?? $r['temperature']) ?></span>
                </div>
                <p class="kc-meta small muted"><?= e(implode(' · ', array_filter([$r['reason_name'] ? 'motivo: ' . $r['reason_name'] : '', $r['source_name'] ? 'via ' . $r['source_name'] : '']))) ?></p>
                <p class="kc-fu">
                    <?php if ($rs['key'] === 'dnc'): ?><span class="fu fu-dnc">Não contatar</span>
                    <?php elseif ($rs['key'] === 'done'): ?><span class="fu fu-dnc">Contatos concluídos</span>
                    <?php elseif ($r['next_on']): ?><span class="fu fu-<?= $rs['key'] === 'ready' ? 'today' : 'scheduled' ?>">Contato dos <?= (int) $rs['days'] ?> dias · <?= e(substr(fmt_date($r['next_on']), 0, 5)) ?></span>
                    <?php else: ?><span class="fu fu-none">Sem contato programado</span><?php endif; ?>
                </p>
            </article>
            <?php endforeach; ?>
            <p class="kcol-empty small muted"<?= $lost['cards'] ? ' hidden' : '' ?> data-empty>Nenhum lead perdido.</p>
            <a class="kcol-more small" href="<?= e(url('/admin/crm/perdidos')) ?>"><?= $lost['more'] > 0 ? '+ ' . (int) $lost['more'] . ' ' . ($lost['more'] === 1 ? 'lead' : 'leads') . ' nos Perdidos' : 'Abrir os Perdidos' ?></a>
        </div>
    </section>
</div>
<?php endif; ?>

<dialog class="dlg" id="lost-dialog" aria-labelledby="lost-title">
    <form method="post" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="back" value="<?= e($backHere) ?>">
        <h3 id="lost-title">Marcar <span data-dlg-name></span> como Perdeu</h3>
        <p class="muted small">O lead sai do funil e vai para o quadro Perdidos, com o 1º contato daqui a <?= (int) Leads::recoveryDays()[0] ?> dias. Dá para reabrir depois.</p>
        <label for="lost_reason">Motivo da perda</label>
        <select class="u-w-100pct u-mb-8" id="lost_reason" name="reason_id" required>
            <option value="">Escolha o motivo…</option>
            <?php foreach ($reasons as $rs): ?><option value="<?= (int) $rs['id'] ?>"><?= e($rs['name']) ?></option><?php endforeach; ?>
        </select>
        <p class="dlg-err small" data-dlg-error role="alert" hidden></p>
        <div class="dlg-actions">
            <button class="btn btn-ghost btn-sm" type="button" data-dlg-close>Cancelar</button>
            <button class="btn btn-sm" type="submit">Marcar como Perdeu</button>
        </div>
    </form>
</dialog>
