<?php
/**
 * Aba Operação: "o que eu faço hoje?". De cima para baixo:
 *  1) quatro números do dia (cobranças, vencimentos, retornos de leads, tarefas atrasadas), cada um leva para a lista;
 *  2) a Central de ações: por área (CRM, Atletas, Jornada, Contas a pagar) o que está pedindo ação, com prioridade
 *     (Alta = atrasado, Média = para hoje, Baixa = o resto) e o que foi concluído hoje; embaixo, as pendências mais urgentes com responsável e prazo;
 *  3) resumo da carteira, risco de renovação, aniversariantes e provas.
 * Os números vêm dos mesmos serviços de antes; a prioridade é calculada pelo prazo (não é um campo para preencher).
 */
$brlDue = money($due30['total'], floor($due30['total']) == $due30['total'] ? 0 : 2);
$foreignDue = array_diff_key($due30['by'], ['BRL' => 1]);
$plural = fn(int $n, string $one, string $many) => $n . ' ' . ($n === 1 ? $one : $many);
$nPix = (int) $pix['count'];
$nLate = (int) $pix['late'];
$nExp = (int) $stats['expiring'];
$nOld = (int) $stats['expired'];
?>

<?php
$crmDue = (int) $crm['late'] + (int) $crm['today'];
$jLate = (int) ($journey['late'] ?? 0);
$jToday = (int) ($journey['today'] ?? 0);
$jEsc = $journey['esc'] ?? [1 => 0, 2 => 0, 3 => 0];

// Cada item da Central: [prioridade, quantidade, texto no singular, texto no plural, link]. Alta = atrasado; Média = para hoje; Baixa = o resto.
$prioWord = ['alta' => 'Alta', 'media' => 'Média', 'baixa' => 'Baixa'];
$prioRank = ['alta' => 0, 'media' => 1, 'baixa' => 2];
$areas = [];
$addArea = function (string $title, string $ico, string $goText, string $goHref, array $items) use (&$areas, $prioRank) {
    $items = array_values(array_filter($items, fn($i) => (int) $i[1] > 0));
    if (!$items) {
        return;
    }
    usort($items, fn($a, $b) => $prioRank[$a[0]] <=> $prioRank[$b[0]]);
    $areas[] = ['title' => $title, 'ico' => $ico, 'go' => $goText, 'href' => $goHref, 'items' => $items];
};

$addArea('CRM e conversão', 'filter', 'Abrir o Follow-up →', url('/admin/crm/follow-up'), [
    ['alta',  $crm['late'],       'retorno de lead atrasado',            'retornos de leads atrasados',           url('/admin/crm/follow-up')],
    ['media', $crm['today'],      'retorno de lead para hoje',           'retornos de leads para hoje',           url('/admin/crm/follow-up')],
    ['baixa', $crm['none'],       'lead sem retorno programado',         'leads sem retorno programado',          url('/admin/crm?f=none')],
    ['alta',  $crm['lost_late'],  'contato de perdido atrasado',         'contatos de perdidos atrasados',        url('/admin/crm/perdidos?f=late')],
    ['media', $crm['lost_today'], 'contato de perdido para hoje',        'contatos de perdidos para hoje',        url('/admin/crm/perdidos?f=today')],
]);
if (!empty($athletes)) {
    $addArea('Acompanhamento dos atletas', 'dumbbell', 'Abrir os Atletas →', url('/admin/atletas'), [
        ['alta',  $athletes['late'],     'envio atrasado',                 'envios atrasados',                  url('/admin/atletas')],
        ['media', $athletes['approval'], 'item aguardando aprovação',      'itens aguardando aprovação',        url('/admin/atletas?aba=aprovacao')],
        ['media', $athletes['ready'],    'falta enviar',                   'faltam enviar',                     url('/admin/atletas')],
        ['baixa', $athletes['pending'],  'falta montar',                   'faltam montar',                     url('/admin/atletas')],
    ]);
}
$addArea('Jornada do paciente', 'flag', 'Abrir a Jornada →', url('/admin/jornada'), [
    ['alta',  $jLate,       'tarefa atrasada',                              'tarefas atrasadas',                              url('/admin/jornada')],
    ['media', $jToday,      'tarefa para hoje',                             'tarefas para hoje',                              url('/admin/jornada')],
    ['alta',  $jEsc[3],     'paciente sem resposta há 14 dias',             'pacientes sem resposta há 14 dias',              url('/admin/jornada?aba=semresposta')],
    ['alta',  $jEsc[2],     'paciente sem resposta há 7 dias',              'pacientes sem resposta há 7 dias',               url('/admin/jornada?aba=semresposta')],
    ['media', $jEsc[1],     'paciente sem resposta há 4 dias',              'pacientes sem resposta há 4 dias',               url('/admin/jornada?aba=semresposta')],
]);
if (!empty($bills)) {
    $addArea('Contas a pagar', 'card', 'Abrir as Contas a pagar →', url('/admin/contas'), [
        ['alta',  $bills['late'],  'conta atrasada (' . money((float) $bills['late_t']) . ')',            'contas atrasadas (' . money((float) $bills['late_t']) . ')',            url('/admin/contas')],
        ['media', $bills['today'], 'conta vence hoje (' . money((float) $bills['today_t']) . ')',         'contas vencem hoje (' . money((float) $bills['today_t']) . ')',         url('/admin/contas')],
        ['baixa', $bills['week'],  'conta vence em até 7 dias (' . money((float) $bills['week_t']) . ')', 'contas vencem em até 7 dias (' . money((float) $bills['week_t']) . ')', url('/admin/contas')],
    ]);
}
$nDone = (int) $doneToday['journey'] + (int) $doneToday['leads'];
$nAlta = 0;
foreach ($areas as $a) {
    foreach ($a['items'] as $it) {
        $nAlta += $it[0] === 'alta' ? (int) $it[1] : 0;
    }
}
?>

<h3 class="osec">Resumo do dia</h3>
<div class="otasks otasks-4">
    <div class="otask<?= $nLate > 0 ? ' is-alert' : ($nPix === 0 ? ' is-zero' : '') ?>">
        <a class="otask-main" href="<?= e(url('/admin/financeiro')) ?>">
            <span class="otask-ico"><?= icon('cash', 20) ?></span>
            <span class="big num"><?= (int) $pix['count'] ?></span>
            <span class="lbl">cobranças pendentes</span>
        </a>
        <span class="otask-sub"><?php if ($nPix === 0): ?>Nada para cobrar agora.<?php else: ?><?= $nLate > 0 ? '<b class="bad">' . e($plural($nLate, 'atrasada', 'atrasadas')) . '</b> · ' : '' ?><span class="nowrap"><?= e(money_multi($pix['by'])) ?></span><?php endif; ?></span>
    </div>

    <div class="otask<?= $nExp === 0 && $nOld === 0 ? ' is-zero' : '' ?>">
        <a class="otask-main" href="<?= e(url('/admin/pacientes?f=yellow')) ?>">
            <span class="otask-ico"><?= icon('refresh', 20) ?></span>
            <span class="big num"><?= $nExp ?></span>
            <span class="lbl">vencimentos próximos</span>
        </a>
        <span class="otask-sub">Em até <?= (int) $yellow ?> dias · <?php if ($nOld > 0): ?><a class="bad" href="<?= e(url('/admin/pacientes?f=red')) ?>"><?= $nOld ?> <?= $nOld === 1 ? 'vencido' : 'vencidos' ?></a> <span class="muted">sem renovar</span><?php else: ?>nenhum vencido<?php endif; ?></span>
    </div>

    <div class="otask<?= $crm['late'] > 0 ? ' is-alert' : ($crmDue === 0 ? ' is-zero' : '') ?>">
        <a class="otask-main" href="<?= e(url('/admin/crm/follow-up')) ?>">
            <span class="otask-ico"><?= icon('filter', 20) ?></span>
            <span class="big num"><?= $crmDue ?></span>
            <span class="lbl">follow-ups pendentes</span>
        </a>
        <span class="otask-sub">Leads · <?php if ($crmDue === 0 && $crm['none'] === 0): ?>nenhum retorno pendente<?php else: ?><?= $crm['late'] > 0 ? '<b class="bad">' . e($plural((int) $crm['late'], 'atrasado', 'atrasados')) . '</b>' : 'nenhum atrasado' ?><?= $crm['none'] > 0 ? ' · <a href="' . e(url('/admin/crm?f=none')) . '">' . (int) $crm['none'] . ' sem retorno</a>' : '' ?><?php endif; ?></span>
    </div>

    <div class="otask<?= $jLate > 0 ? ' is-alert' : ($jToday === 0 ? ' is-zero' : '') ?>">
        <a class="otask-main" href="<?= e(url('/admin/jornada')) ?>">
            <span class="otask-ico"><?= icon('flag', 20) ?></span>
            <span class="big num"><?= $jLate ?></span>
            <span class="lbl">tarefas atrasadas</span>
        </a>
        <span class="otask-sub">Jornada · <?= $jToday > 0 ? e($plural($jToday, 'tarefa para hoje', 'tarefas para hoje')) : 'nenhuma para hoje' ?></span>
    </div>
</div>

<section class="panel opanel oact-panel" aria-labelledby="h-act">
    <div class="xp-head">
        <h3 id="h-act">Central de ações</h3>
        <span class="odone<?= $nDone === 0 ? ' is-zero' : '' ?>"><?= icon('check', 16) ?> <?= $nDone === 0 ? 'Nada concluído hoje ainda' : e($plural($nDone, 'concluída hoje', 'concluídas hoje')) ?><?= help_tip('Soma as tarefas da Jornada concluídas hoje (as que fecham sozinhas também contam) e os contatos de leads registrados hoje.') ?></span>
    </div>
    <p class="muted small u-m-0-0-10">Clique em um número para abrir a lista já filtrada. Prioridade: <b>Alta</b> = atrasado, <b>Média</b> = para hoje, <b>Baixa</b> = o resto.</p>

    <?php if (!$areas): ?>
        <div class="empty"><strong>Tudo em dia</strong>Nenhum retorno, envio, tarefa ou conta pedindo ação agora.</div>
    <?php else: ?>
    <ul class="oareas">
        <?php foreach ($areas as $a): ?>
        <li class="oarea">
            <span class="oarea-t"><?= icon($a['ico'], 18) ?> <?= e($a['title']) ?></span>
            <span class="oarea-items">
                <?php foreach ($a['items'] as [$prio, $n, $one, $many, $href]): ?>
                    <a class="oact oact-<?= e($prio) ?>" href="<?= e($href) ?>"><b class="num"><?= (int) $n ?></b> <span><?= e((int) $n === 1 ? $one : $many) ?></span> <i class="prio"><?= e($prioWord[$prio]) ?></i></a>
                <?php endforeach; ?>
            </span>
            <a class="oarea-go" href="<?= e($a['href']) ?>"><?= e($a['go']) ?></a>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <?php $jWho = array_slice($journey['byWho'] ?? [], 0, 4, true); ?>
    <?php if ($jWho): ?>
        <p class="small muted oarea-who">Tarefas atrasadas da Jornada por responsável:
            <?php foreach ($jWho as $jw => $jn): ?><a class="bad" href="<?= e(url('/admin/jornada?r=' . rawurlencode((string) $jw))) ?>"><?= $jw === '__none' ? 'Sem responsável' : e($jw) ?> (<?= (int) $jn ?>)</a><?php endforeach; ?>
        </p>
    <?php endif; ?>

    <?php if ($urgent): ?>
    <h4 class="oup-h">Mais urgentes agora</h4>
    <ul class="ourgent">
        <li class="ou-head" aria-hidden="true"><span>Prioridade</span><span>Pendência</span><span>Responsável</span><span>Prazo</span></li>
        <?php foreach ($urgent as $u): $late = (int) $u['days'] > 0; ?>
        <li class="ou-row">
            <span class="oact-prio <?= $late ? 'is-alta' : 'is-media' ?>"><?= $late ? 'Alta' : 'Média' ?></span>
            <span class="ou-main"><a class="ou-who" href="<?= e($u['href']) ?>"><?= e($u['who']) ?></a><span class="ou-what"><?= e($u['what']) ?> <span class="tag"><?= e($u['area']) ?></span></span></span>
            <span class="ou-resp"><span class="ou-k">Responsável</span><?= $u['resp'] !== '' ? e($u['resp']) : '<span class="muted">Sem responsável</span>' ?></span>
            <span class="ou-due <?= $late ? 'is-late' : 'is-today' ?>"><span class="ou-k">Prazo</span><?= $late ? 'Atrasada há ' . (int) $u['days'] . ($u['days'] === 1 ? ' dia' : ' dias') : 'Hoje' ?> <span class="tiny muted">(<?= e(fmt_date($u['due'])) ?>)</span></span>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>

<div class="ostats" aria-label="Resumo">
    <a href="<?= e(url('/admin/pacientes?st=active')) ?>"><b class="num"><?= (int) $stats['patients'] ?></b><span class="lbl">pacientes em carteira</span></a>
    <a href="<?= e(url('/admin/pacientes?f=athletes')) ?>"><b class="num"><?= (int) $stats['athletes'] ?></b><span class="lbl">atletas</span></a>
</div>

<div class="ocols">
    <div class="ocol-main">
        <section class="panel opanel" aria-labelledby="h-risk">
            <div class="xp-head">
                <h3 id="h-risk">Risco de renovação</h3>
                <a class="tiny muted-link" href="<?= e(url('/admin/pacientes?f=yellow')) ?>">Ver na lista de pacientes →</a>
            </div>
            <p class="muted small u-m-0-0-12">Quem vence em até <?= (int) $yellow ?> dias (ou já venceu).</p>

            <a class="oforecast" href="<?= e(url('/admin/pacientes?f=yellow')) ?>">
                <span class="big num"><?= e($brlDue) ?></span>
                <span class="lbl">a renovar em 30 dias · <?= (int) $due30['count'] ?> <?= $due30['count'] === 1 ? 'paciente' : 'pacientes' ?><?= $due30['missing'] > 0 ? ' · ' . (int) $due30['missing'] . ' sem valor definido' : '' ?><?php if ($foreignDue): ?> · + <?= e(money_multi($foreignDue)) ?> (exterior)<?php endif; ?></span>
            </a>

            <?php if (!$risk): ?>
                <div class="empty"><strong>Ninguém perto de vencer</strong>Quando alguém entrar na janela de <?= (int) $yellow ?> dias, aparece aqui.</div>
            <?php else: ?>
            <div class="tbl-wrap"><table class="tbl rk-tbl">
                <thead><tr><th>Paciente</th><th>Renovação</th><th class="r">Ação</th></tr></thead>
                <tbody>
                <?php foreach ($risk as $r): ?>
                    <tr>
                        <td><a class="who" href="<?= e(url('/admin/pacientes/' . $r['id'])) ?>"><?= avatar($r, 34) ?><span><span class="rk-name"><?= e($r['name']) ?></span>
                            <span class="rk-plan small muted"><?php if ($r['plan_name']): ?><?= e($r['plan_name']) ?> · <?= $r['plan_value'] !== null ? e(money((float) $r['plan_value'], floor((float) $r['plan_value']) == (float) $r['plan_value'] ? 0 : 2, (string) $r['plan_currency'])) : 'sem valor' ?><?php else: ?>sem plano<?php endif; ?></span>
</span></a></td>
                        <td><?php partial('seal', ['renew' => $r['renew']]); ?></td>
                        <td class="r">
                            <div class="row-actions">
                                <?php if ($r['wa']): ?><a class="btn btn-ghost btn-sm" href="<?= e($r['wa']) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
                                <a class="ra" href="<?= e(url('/admin/pacientes/' . $r['id'])) ?>" title="Abrir a ficha" aria-label="Abrir a ficha de <?= e($r['name']) ?>"><?= icon('eye', 18) ?></a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <?php endif; ?>
        </section>
    </div>

    <div class="ocol-side">
        <section class="panel opanel" aria-labelledby="h-bd">
            <div class="xp-head">
                <h3 id="h-bd">Aniversariantes</h3>
                <a class="tiny muted-link" href="<?= e(url('/admin/aniversarios')) ?>">Ver todos →</a>
            </div>
            <p class="muted small u-m-0-0-10">Hoje e nos próximos 7 dias. O botão abre o WhatsApp com a mensagem pronta (você confere e envia).</p>
            <?php if (!$birthdays): ?>
                <div class="empty"><strong>Nenhum aniversário nos próximos 7 dias</strong>Preencha a data de nascimento na ficha dos pacientes para eles aparecerem aqui.</div>
            <?php else: partial('birthday-table', ['rows' => $birthdays]); endif; ?>
        </section>

        <?php if ($events): ?>
        <section class="panel opanel" aria-labelledby="h-ev">
            <div class="xp-head"><h3 id="h-ev">Próximas provas</h3></div>
            <p class="muted small u-m-0-0-10">Atletas que competem, da prova mais perto para a mais longe. É a hora de ajustar a dieta e mandar uma mensagem.</p>
            <ul class="evlist">
                <?php foreach ($events as $ev): $dd = days_until($ev['event_date']); ?>
                    <li>
                        <a class="who" href="<?= e(url('/admin/pacientes/' . $ev['id'])) ?>"><?= avatar($ev, 34) ?>
                            <span><?= e($ev['name']) ?>
                                <span class="small muted"><?= $ev['event_name'] ? e($ev['event_name']) : 'Prova' ?> · <?= $ev['has_coach'] ? e($ev['coach_name'] ?: 'Com assessoria') : 'Sem assessoria' ?></span>
                                <?php if (!empty($eventSports[(int) $ev['id']])): ?><span class="sports"><?php foreach ($eventSports[(int) $ev['id']] as $sn): ?><span class="sport"><?= e($sn) ?></span><?php endforeach; ?></span><?php endif; ?>
                            </span></a>
                        <span class="ev-when"><strong><?= e(fmt_date($ev['event_date'])) ?></strong>
                            <span class="tag<?= $dd <= 14 ? ' warn' : '' ?>"><?= $dd === 0 ? 'hoje' : ($dd === 1 ? 'amanhã' : 'em ' . (int) $dd . ' dias') ?></span></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>
    </div>
</div>
