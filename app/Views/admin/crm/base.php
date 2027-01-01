<?php
use App\Services\Leads;

/**
 * Base para conversão (Atualização 18; pacientes inativos na 21; todo lead perdido na 21.1): lista para campanhas (desconto, promoção) com
 *  - todos os leads que Perderam, desde o momento da perda (ainda no quadro Perdidos ou com os contatos concluídos);
 *  - pacientes Inativos (entram e saem sozinhos, conforme o status da conta);
 *  - "Não contatar" numa aba à parte, fora da base de campanha.
 */
$cur = $f + ['pp' => $perPage];
$defaults = ['ord' => 'lostnew', 'pp' => 25];
$link = function (array $over = []) use ($cur, $defaults) {
    $m = array_filter(array_merge($cur, $over), fn($v, $k) => $v !== '' && $v !== 0 && $v !== null && !(isset($defaults[$k]) && $defaults[$k] === $v), ARRAY_FILTER_USE_BOTH);
    return url('/admin/crm/base') . ($m ? '?' . http_build_query($m) : '');
};
$dnc = $f['f'] === 'dnc';
$pac = $f['f'] === 'pac';
$hasFilters = $f['q'] !== '' || $f['reason'] !== '' || (!$pac && !$dnc && $f['cad'] !== '') || (!$pac && $f['temp'] !== '');
$cadLabels = ['' => 'Quadro Perdidos', 'board' => 'Ainda no quadro', 'done' => 'Contatos concluídos'];
$from = $total > 0 ? $offset + 1 : 0;
$to = min($total, $offset + $perPage);
$pageLink = fn(int $n) => $link(['pg' => $n]);
$nums = array_values(array_unique(array_filter([1, $page - 1, $page, $page + 1, $pages], fn($n) => $n >= 1 && $n <= $pages)));
sort($nums);
$backHere = current_path();
?>
<div class="page-head ppage-head">
    <div>
        <?php ob_start(); ?>Lista para campanhas (desconto, promoção): todo <strong>lead</strong> que Perdeu entra aqui na hora, mesmo enquanto ainda recebe os contatos do quadro Perdidos, e todo <strong>paciente inativo</strong> (quem saiu e não renovou) entra sozinho e sai quando volta a ser ativo. Quem pediu para não ser contatado (Não contatar) fica fora.<?php $intro = ob_get_clean(); ?>
        <h2>Base para conversão <?= m_help_html($intro) ?></h2>
        <p class="muted small u-m-4-0-0 m-hide"><?= $intro ?></p>
    </div>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/crm/perdidos')) ?>"><?= icon('refresh', 18) ?> Voltar ao quadro Perdidos</a>
</div>

<div class="m-more-wrap">
<div class="pcards lcards" role="list" aria-label="Indicadores da base">
    <a class="pcard" role="listitem" href="<?= e(url('/admin/crm/base')) ?>">
        <span class="pic"><?= icon('users', 22) ?></span>
        <span class="pbig num"><?= (int) $counts['base'] ?></span>
        <span class="plbl">Leads não convertidos</span>
        <span class="trend flat"><?= (int) $counts['done'] ?> com os contatos concluídos</span>
    </a>
    <a class="pcard" role="listitem" href="<?= e(url('/admin/crm/base?f=pac')) ?>">
        <span class="pic"><?= icon('user', 22) ?></span>
        <span class="pbig num"><?= (int) $counts['inactive'] ?></span>
        <span class="plbl">Pacientes inativos</span>
        <span class="trend flat">saíram e não renovaram</span>
    </a>
    <a class="pcard m-sec" role="listitem" href="<?= e(url('/admin/crm/perdidos')) ?>">
        <span class="pic"><?= icon('clock', 22) ?></span>
        <span class="pbig num"><?= (int) $counts['board'] ?></span>
        <span class="plbl">Ainda no quadro Perdidos</span>
        <span class="trend flat">com contato a fazer (já estão na Base)</span>
    </a>
    <div class="pcard m-sec" role="listitem" title="Leads que já foram perdidos e hoje estão em aberto ou viraram paciente">
        <span class="pic"><?= icon('trophy', 22) ?></span>
        <span class="pbig num"><?= (int) $counts['recovered'] ?></span>
        <span class="plbl">Recuperados</span>
        <span class="trend flat">voltaram ao funil ou viraram paciente</span>
    </div>
</div>

<?= m_more_btn('Mais números', 'Menos números') ?>
</div>
<form class="pfilters pf-wide m-more-wrap<?= $hasFilters ? ' is-open' : '' ?>" method="get" action="<?= e(url('/admin/crm/base')) ?>">
    <input type="hidden" name="f" value="<?= e($f['f']) ?>">
    <input type="hidden" name="pp" value="<?= (int) $perPage ?>">
    <div class="pf-row">
        <div class="pf-search">
            <span class="pf-ico"><?= icon('search', 18) ?></span>
            <label class="sr-only" for="q">Buscar</label>
            <input class="input" type="search" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Nome, WhatsApp, e-mail ou Instagram">
        </div>
        <?php if (!$pac): ?>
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
        <?php if (!$dnc): ?>
        <label class="sr-only" for="cad">Quadro Perdidos</label>
        <select id="cad" name="cad" class="m-sec" data-autosubmit>
            <?php foreach ($cadLabels as $k => $label): ?><option value="<?= e($k) ?>"<?= $f['cad'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <?php endif; ?>
        <?php else: ?>
        <label class="sr-only" for="reason">Motivo da saída</label>
        <select id="reason" name="reason" class="m-sec" data-autosubmit>
            <option value="">Motivo da saída</option>
            <?php foreach ($exitReasons as $k => $label): ?><option value="<?= e($k) ?>"<?= $f['reason'] === (string) $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <?php endif; ?>
        <label class="sr-only" for="ord">Ordenar por</label>
        <select id="ord" name="ord" class="m-sec" data-autosubmit>
            <?php foreach (Leads::lostSorts() as $k => $label): if ($pac) { $label = ['lostnew' => 'Saída recente', 'lost' => 'Saída antiga'][$k] ?? $label; } ?><option value="<?= e($k) ?>"<?= $f['ord'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-sm pf-go" type="submit" aria-label="Buscar" title="Buscar"><?= icon('search', 18) ?><span class="pf-go-t">Buscar</span></button>
    </div>
    <?= m_more_btn('Filtros', 'Menos filtros', $hasFilters) ?>
</form>

<div class="chips quick quick-wrap" role="group" aria-label="Atalhos">
    <a class="chip" href="<?= e($link(['f' => '', 'pg' => '', 'reason' => '', 'temp' => '', 'cad' => ''])) ?>"<?= (!$dnc && !$pac) ? ' aria-current="true"' : '' ?> title="Todo lead que perdeu, desde a hora da perda (mesmo os que ainda recebem contatos do quadro Perdidos)">Leads não convertidos <span class="chip-n">(<?= (int) $counts['base'] ?>)</span></a>
    <a class="chip" href="<?= e($link(['f' => 'pac', 'pg' => '', 'reason' => '', 'temp' => '', 'cad' => ''])) ?>"<?= $pac ? ' aria-current="true"' : '' ?> title="Pacientes com a conta inativa (saíram e não renovaram). Entram aqui sozinhos">Pacientes inativos <span class="chip-n">(<?= (int) $counts['inactive'] ?>)</span></a>
    <a class="chip" href="<?= e($link(['f' => 'dnc', 'pg' => '', 'reason' => '', 'temp' => '', 'cad' => ''])) ?>"<?= $dnc ? ' aria-current="true"' : '' ?> title="Perderam e pediram para não ser contatados: ficam fora da base de campanha">Não contatar <span class="chip-n">(<?= (int) $counts['dnc'] ?>)</span></a>
    <?php if ($hasFilters): ?><a class="chip chip-clear" href="<?= e(url('/admin/crm/base' . ($dnc ? '?f=dnc' : ($pac ? '?f=pac' : '')))) ?>">Limpar filtros</a><?php endif; ?>
</div>

<?php if (!$list): ?>
    <div class="empty">
        <?php if ($hasFilters): ?><strong><?= $pac ? 'Nenhum paciente encontrado' : 'Nenhum lead encontrado' ?></strong>Ajuste a busca ou os filtros.
        <?php elseif ($pac): ?><strong>Nenhum paciente inativo</strong>Quando um paciente for inativado (ou a conta for desativada), ele aparece aqui sozinho.
        <?php elseif ($dnc): ?><strong>Ninguém por aqui</strong>Nenhum lead perdido está como "Não contatar".
        <?php else: ?><strong>Nenhum lead perdido ainda</strong>Todo lead que você marcar como perdido aparece aqui na hora, e segue recebendo os contatos do quadro Perdidos (<?= e(implode(', ', Leads::recoveryDays())) ?> dias).<?php endif; ?>
    </div>
<?php elseif ($pac): ?>
<div class="ptable ltable rtable">
    <div class="tbl-wrap">
        <table class="tbl tbl-patients tbl-leads tbl-recovery tbl-base tbl-base-pac">
            <colgroup><col class="r-who"><col class="r-why"><col class="r-lost"><col class="r-state"><col class="r-next"><col class="l-act"></colgroup>
            <thead><tr>
                <th>Paciente</th><th>Motivo da saída</th><th>Saiu em</th><th>Plano</th><th>Recontato e mensagens</th><th class="r">Ações</th>
            </tr></thead>
            <tbody>
            <?php foreach ($list as $r): $id = (int) $r['id'];
                $contact = $r['phone'] ?: $r['email'];
                $wa = wa_phone_url((string) ($r['phone'] ?? ''), '');
                $ficha = \App\Controllers\Admin\PatientController::ficha($id);
                $exitLabel = $r['exit_reason'] ? (\App\Services\Journey::EXIT_REASONS[$r['exit_reason']] ?? $r['exit_reason']) : ''; ?>
                <tr>
                    <td class="c-who">
                        <a class="who" href="<?= e(url($ficha)) ?>"><?= avatar($r, 34) ?>
                            <span><span class="who-name"><?= e($r['name']) ?></span><br><span class="small muted who-mail" title="<?= e($contact) ?>"><?= e($contact) ?></span></span></a>
                    </td>
                    <td data-label="Motivo da saída"><?= $exitLabel !== '' ? e($exitLabel) : '<span class="muted">Sem motivo registrado</span>' ?><?php if ($r['exit_note']): ?><br><span class="small muted" title="<?= e($r['exit_note']) ?>"><?= e(mb_strimwidth((string) $r['exit_note'], 0, 40, '…')) ?></span><?php endif; ?></td>
                    <td data-label="Saiu em"><?php if ($r['exited_on']): ?><?= e(fmt_date($r['exited_on'])) ?><br><span class="small muted"><?= e(Leads::agoText($r['exited_on'])) ?></span><?php else: ?><span class="muted">Data não registrada</span><?php endif; ?></td>
                    <td data-label="Plano"><?= $r['plan_name'] ? e($r['plan_name']) : '<span class="muted">Sem plano</span>' ?><?php if ($r['renewal_date']): ?><br><span class="small muted">até <?= e(fmt_date(substr((string) $r['renewal_date'], 0, 10))) ?></span><?php endif; ?></td>
                    <td data-label="Recontato e mensagens" class="c-fu">
                        <?php if ($r['recontact_on']): ?><span class="small"><strong>Recontato em <?= e(substr(fmt_date($r['recontact_on']), 0, 5)) ?></strong></span><br><?php endif; ?>
                        <span class="small"><?= !empty($r['msg_optin']) ? '<span class="tag ok">autorizou mensagens</span>' : '<span class="muted">autorização não registrada</span>' ?></span>
                    </td>
                    <td class="r c-act">
                        <div class="row-actions">
                            <a class="ra" href="<?= e(url($ficha)) ?>" title="Abrir a ficha do paciente" aria-label="Abrir a ficha de <?= e($r['name']) ?>"><?= icon('eye', 18) ?></a>
                            <?php if ($wa): ?><a class="ra" href="<?= e($wa) ?>" target="_blank" rel="noopener" title="Abrir o WhatsApp" aria-label="Abrir o WhatsApp de <?= e($r['name']) ?>"><?= icon('chat', 18) ?></a><?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php partial('crm-pager', ['total' => $total, 'from' => $from, 'to' => $to, 'page' => $page, 'pages' => $pages, 'nums' => $nums, 'perPage' => $perPage, 'pageLink' => $pageLink, 'cur' => $cur, 'defaults' => $defaults, 'action' => url('/admin/crm/base'), 'one' => 'paciente inativo', 'many' => 'pacientes inativos']); ?>
</div>
<?php else: ?>
<div class="ptable ltable rtable">
    <div class="tbl-wrap">
        <table class="tbl tbl-patients tbl-leads tbl-recovery tbl-base tbl-base-lead">
            <colgroup><col class="r-who"><col class="r-why"><col class="r-lost"><col class="r-state"><col class="r-quad"><col class="r-next"><col class="l-act"></colgroup>
            <thead><tr>
                <th>Lead</th><th>Motivo da perda</th><th>Perdeu em</th><th>Temperatura</th><th>Quadro Perdidos</th><th>Último contato</th><th class="r">Ações</th>
            </tr></thead>
            <tbody>
            <?php foreach ($list as $r): $id = (int) $r['id'];
                $contact = $r['phone'] ?: ($r['email'] ?: ($r['instagram'] ? '@' . $r['instagram'] : '')); ?>
                <tr>
                    <td class="c-who">
                        <a class="who" href="<?= e(url('/admin/crm/' . $id)) ?>"><span class="ini" aria-hidden="true"><?= e(initials($r['name'])) ?></span>
                            <span><span class="who-name"><?= e($r['name']) ?></span><br><span class="small muted who-mail" title="<?= e($contact) ?>"><?= e($contact) ?></span></span></a>
                    </td>
                    <td data-label="Motivo da perda"><?= $r['reason_name'] ? e($r['reason_name']) : '<span class="muted">-</span>' ?><?php if ($r['lost_note']): ?><br><span class="small muted" title="<?= e($r['lost_note']) ?>"><?= e(mb_strimwidth((string) $r['lost_note'], 0, 40, '…')) ?></span><?php endif; ?></td>
                    <td data-label="Perdeu em" class="m-hide"><?= e(fmt_date($r['lost_at'])) ?><br><span class="small muted"><?= e(Leads::agoText($r['lost_at'])) ?></span></td>
                    <td data-label="Temperatura" class="m-hide"><span class="temp temp-<?= e($r['temperature']) ?>"><?= e(Leads::TEMPS[$r['temperature']] ?? $r['temperature']) ?></span></td>
                    <td data-label="Quadro Perdidos"><?php $rs = Leads::recoveryState($r);
                        if ($rs['key'] === 'done'): ?><span class="small"><strong>Contatos concluídos</strong></span>
                        <?php elseif ($rs['key'] === 'dnc'): ?><span class="small muted">Fora do quadro</span>
                        <?php elseif ($rs['key'] === 'unscheduled'): ?><span class="small muted">Sem contato programado</span>
                        <?php else: $late = !empty($r['next_on']) && $r['next_on'] < today(); ?><span class="small<?= $late ? ' is-late' : '' ?>"><strong><?= (int) $rs['attempt'] ?>º contato</strong> · <?= e(substr(fmt_date($r['next_on']), 0, 5)) ?></span><?= $late ? '<br><span class="small muted">atrasado</span>' : ($rs['key'] === 'ready' ? '<br><span class="small muted">para hoje</span>' : '') ?><?php endif; ?></td>
                    <td data-label="Último contato" class="c-fu m-hide"><?php if ($r['last_result']): ?>
                            <span class="small<?= $r['last_result'] === 'talked' ? ' is-talked' : '' ?>"><strong><?= $r['last_result'] === 'talked' ? 'Consegui falar' : 'Não consegui falar' ?></strong></span><?php if ($r['last_contact_at']): ?><span class="small muted"> · <?= e(substr(fmt_date($r['last_contact_at']), 0, 5)) ?></span><?php endif; ?>
                            <?php if ($r['last_note']): ?><br><span class="small muted" title="<?= e($r['last_note']) ?>"><?= e(mb_strimwidth((string) $r['last_note'], 0, 50, '…')) ?></span><?php endif; ?>
                        <?php else: ?><span class="muted">Sem contato registrado</span><?php endif; ?></td>
                    <td class="r c-act">
                        <div class="row-actions">
                            <a class="ra" href="<?= e(url('/admin/crm/' . $id)) ?>" title="Abrir o lead" aria-label="Abrir <?= e($r['name']) ?>"><?= icon('eye', 18) ?></a>
                            <form class="u-d-inline" method="post" action="<?= e(url('/admin/crm/' . $id . '/reabrir')) ?>" data-confirm="<?= e(first_name($r['name']) . ' voltou a conversar? O lead sai da Base para conversão e volta para o funil, com retorno para hoje.') ?>">
                                <?= csrf_field() ?><input type="hidden" name="talking" value="1"><input type="hidden" name="back" value="<?= e($backHere) ?>">
                                <button class="ra" type="submit" title="Voltou a conversar: reabrir no funil" aria-label="Voltou a conversar: <?= e($r['name']) ?>"><?= icon('chat', 18) ?></button>
                            </form>
                            <?php if (!$dnc && $rs['key'] === 'done'): ?>
                            <form class="u-d-inline" method="post" action="<?= e(url('/admin/crm/' . $id . '/reativar')) ?>" data-confirm="<?= e('Colocar ' . first_name($r['name']) . ' de volta no quadro Perdidos? A contagem recomeça: 1º contato em ' . Leads::recoveryDays()[0] . ' dias.') ?>">
                                <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($backHere) ?>">
                                <button class="ra" type="submit" title="Recomeçar os contatos (voltar para o quadro Perdidos)" aria-label="Recomeçar os contatos: <?= e($r['name']) ?>"><?= icon('refresh', 18) ?></button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php partial('crm-pager', ['total' => $total, 'from' => $from, 'to' => $to, 'page' => $page, 'pages' => $pages, 'nums' => $nums, 'perPage' => $perPage, 'pageLink' => $pageLink, 'cur' => $cur, 'defaults' => $defaults, 'action' => url('/admin/crm/base'), 'one' => $dnc ? 'lead (Não contatar)' : 'lead na Base', 'many' => $dnc ? 'leads (Não contatar)' : 'leads na Base']); ?>
</div>
<?php endif; ?>
