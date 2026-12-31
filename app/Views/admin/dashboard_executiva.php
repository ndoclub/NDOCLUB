<?php
use App\Core\Charts;

/**
 * Visão executiva: "como está o negócio?". Tem valores em R$: só o admin chega nesta tela.
 * Ordem: período (com as datas) > pontos de atenção (faixa curta) > 5 números grandes (com o valor do período anterior) >
 * gráfico principal > carteira (plano, sexo, modalidade, responsável), crescimento (novos x perdidos) e responsáveis.
 * Os números vêm do Insights::build(). Vendido = valor contratado; Recebido = dinheiro que entrou.
 */
$c = $x['cards'];
$fin = $x['finance'];
$al = $x['alerts'];
$link = fn(string $p, string $g) => url('/admin?aba=executiva&p=' . $p . '&g=' . $g);

// R$ inteiro nos cartões; zero vira "—" (igual ao Financeiro)
$brl = fn(float $v, int $dec = 0) => $v > 0 ? money($v, $dec) : '—';
$foreign = fn(array $by) => array_diff_key(array_filter($by, fn($v) => $v > 0), ['BRL' => 1]);
$abroad = function (array $by) use ($foreign): string {
    $f = $foreign($by);
    return $f ? '<span class="xsub">+ ' . e(money_multi($f)) . ' (exterior)</span>' : '';
};
// Comparação com o período anterior + o valor do período anterior (para dar contexto à %). $unit: '%' ou ' pp' (taxa de renovação).
$trend = function (?array $t, string $prev = '', string $unit = '%') {
    if ($t === null) {
        $h = '<span class="trend flat" title="O período anterior não tem valor para comparar">Sem base para comparar</span>';
    } else {
        $arrow = ['up' => '↑', 'down' => '↓', 'flat' => '→'][$t['dir']];
        $sign = ['up' => '+', 'down' => '−', 'flat' => ''][$t['dir']];
        $word = ['up' => 'a mais', 'down' => 'a menos', 'flat' => 'igual'][$t['dir']];
        $h = '<span class="trend ' . e($t['dir']) . '"><span aria-hidden="true">' . $arrow . '</span> ' . $sign . (int) $t['pct'] . $unit . '<span class="sr-only"> ' . $word . '</span> <span class="muted">vs. período anterior</span></span>';
    }
    return $h . ($prev !== '' ? '<span class="xprev">Período anterior: ' . e($prev) . '</span>' : '');
};
$pct = fn(?int $v) => $v === null ? '—' : (int) $v . '%';
$monthLabel = fn(array $m) => $m['label'] . '/' . substr($m['ym'], 0, 4);
$yellow = (int) $x['yellow'];
$d = fn(string $iso) => fmt_date($iso);
$w = $x['window'];
$rrNow = $c['renewal']['rate'];
$rrPrev = $c['renewal']['prev'];
?>

<div class="xbar">
    <div class="chips" role="group" aria-label="Período">
        <?php foreach (\App\Services\Insights::periods() as $k => $lab): ?>
            <a class="chip" href="<?= e($link($k, $graph)) ?>"<?= $period === $k ? ' aria-current="true"' : '' ?>><?= e($lab) ?></a>
        <?php endforeach; ?>
    </div>
    <span class="xrange"><b>Período:</b> <?= e($d($w['from'])) ?> a <?= e($d($w['to'])) ?> <span class="muted">· comparado com <?= e($d($w['pFrom'])) ?> a <?= e($d($w['pTo'])) ?></span></span>
</div>

<!-- 1. Pontos de atenção: só aparece o que tem número; quem quer agir abre a Operação -->
<?php
$items = [
    ['bad',  $al['noresp'],    'paciente sem responsável',       'pacientes sem responsável',       url('/admin/pacientes?st=active&r=none'), 'Pacientes em carteira sem responsável: ninguém está acompanhando'],
    ['bad',  $al['d7'],        'vence em até 7 dias',            'vencem em até 7 dias',            url('/admin/pacientes?v=d7'), 'Pacientes perto do vencimento'],
    ['bad',  $al['expired'],   'plano vencido',                  'planos vencidos',                 url('/admin/pacientes?v=expired'), 'Pacientes com plano vencido'],
    ['bad',  $al['late'],      'parcela em atraso',              'parcelas em atraso',              url('/admin/financeiro?f=late'), 'Parcelas em atraso (inadimplência)'],
    ['info', $al['birthdays'], 'aniversariante hoje',            'aniversariantes hoje',            url('/admin/aniversarios?q=hoje'), 'Aniversariantes de hoje'],
];
$shown = array_values(array_filter($items, fn($i) => (int) $i[1] > 0));
?>
<section class="xstrip" aria-label="Pontos de atenção">
    <div class="xstrip-head">
        <span class="xstrip-t">Pontos de atenção</span>
        <?php if ($shown): ?><a class="xstrip-go" href="<?= e(url('/admin')) ?>">Ver operação →</a><?php endif; ?>
    </div>
    <?php if (!$shown): ?>
        <span class="xstrip-ok"><?= icon('check', 16) ?> Nada pedindo atenção agora.</span>
    <?php else: ?>
        <ul class="xpills">
            <?php foreach ($shown as [$sev, $n, $one, $many, $href, $tip]): ?>
                <li><a class="apill" href="<?= e($href) ?>" title="<?= e($tip) ?>"><i class="dotsev <?= e($sev) ?>"></i><b class="num"><?= (int) $n ?></b><span><?= e((int) $n === 1 ? $one : $many) ?></span></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- 2. Cinco números: carteira, vendido, recebido, inadimplência e renovação (cada um com o valor do período anterior) -->
<?php
$moneyPrev = fn(float $v) => money($v, $v == floor($v) ? 0 : 2);
$late = $c['late'];
$lateBrl = (float) ($late['by']['BRL'] ?? 0);
?>
<div class="xkpis xkpis-5">
    <a class="xcard is-hero" href="<?= e(url('/admin/pacientes?st=active')) ?>">
        <span class="xlbl"><?= icon('users', 18) ?> Pacientes em carteira</span>
        <span class="xbig num"><?= (int) $c['active']['value'] ?></span>
        <?= $trend($c['active']['trend'], (string) (int) $c['active']['prev']) ?>
        <span class="xsub"><?= (int) $c['new']['value'] ?> <?= (int) $c['new']['value'] === 1 ? 'novo paciente' : 'novos pacientes' ?> no período</span>
    </a>
    <a class="xcard" href="<?= e(url('/admin/financeiro')) ?>">
        <span class="xlbl"><?= icon('cash', 18) ?> Vendido no período</span>
        <span class="xbig num"><?= e($brl($c['sold']['brl'])) ?></span>
        <?= $trend($c['sold']['trend'], $moneyPrev((float) $c['sold']['prevBrl'])) ?>
        <span class="xsub">Valor contratado nas vendas</span>
        <?= $abroad($c['sold']['by']) ?>
    </a>
    <a class="xcard" href="<?= e(url('/admin/financeiro?f=received')) ?>">
        <span class="xlbl"><?= icon('check', 18) ?> Recebido no período</span>
        <span class="xbig num"><?= e($brl($c['received']['value'])) ?></span>
        <?= $trend($c['received']['trend'], $moneyPrev((float) $c['received']['prev'])) ?>
        <span class="xsub">Dinheiro que entrou (líquido da taxa)</span>
    </a>
    <a class="xcard<?= $late['count'] > 0 ? ' is-bad' : '' ?>" href="<?= e(url('/admin/financeiro?f=late')) ?>">
        <span class="xlbl"><?= icon('clock', 18) ?> Inadimplência</span>
        <span class="xbig num"><?= e(money($lateBrl, 0)) ?></span>
        <?php if ($late['count'] > 0): ?>
            <span class="trend down"><?= (int) $late['count'] ?> <?= $late['count'] === 1 ? 'parcela' : 'parcelas' ?> · <?= (int) $late['patients'] ?> <?= $late['patients'] === 1 ? 'paciente' : 'pacientes' ?></span>
        <?php else: ?>
            <span class="trend up">Nenhuma parcela em atraso</span>
        <?php endif; ?>
        <span class="xsub">Parcelas vencidas e não pagas, hoje</span>
        <?= $abroad($late['by']) ?>
    </a>
    <div class="xcard">
        <span class="xlbl"><?= icon('chart', 18) ?> Taxa de renovação</span>
        <span class="xrow">
            <?php if ($rrNow['pct'] !== null): ?>
                <span class="xbig num"><?= (int) $rrNow['pct'] ?>%</span>
                <?php if ($rrNow['pct'] > 0): ?><?= Charts::ring($rrNow['pct'], 48) ?><?php endif; ?>
            <?php else: ?>
                <span class="xbig xna">Não aplicável</span>
            <?php endif; ?>
        </span>
        <?php if ($rrNow['due'] > 0): ?>
            <span class="xsub"><?= (int) $rrNow['renewed'] ?> de <?= (int) $rrNow['due'] ?> planos que venceram</span>
            <?= $trend($c['renewal']['trend'], $rrPrev['pct'] !== null ? (int) $rrPrev['pct'] . '% (' . (int) $rrPrev['renewed'] . ' de ' . (int) $rrPrev['due'] . ')' : 'nenhum plano venceu', ' pp') ?>
        <?php else: ?>
            <span class="xsub">Nenhum plano venceu neste período, então não há o que renovar.</span>
            <span class="xprev">Período anterior: <?= $rrPrev['pct'] !== null ? (int) $rrPrev['pct'] . '% (' . (int) $rrPrev['renewed'] . ' de ' . (int) $rrPrev['due'] . ')' : 'não aplicável' ?></span>
        <?php endif; ?>
    </div>
</div>

<div class="xgrid">

    <!-- 3. Gráfico principal -->
    <section class="panel xp xp-7" aria-labelledby="h-fin">
        <div class="xp-head">
            <h3 id="h-fin">Evolução financeira</h3>
            <div class="chips seg" role="group" aria-label="Meses no gráfico">
                <?php foreach (\App\Services\Insights::graphs() as $k => $lab): ?>
                    <a class="chip" href="<?= e($link($period, $k)) ?>"<?= $graph === (string) $k ? ' aria-current="true"' : '' ?>><?= e($lab) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <p class="tiny muted u-m-n6-0-8"><b>Vendido</b> = valor contratado nas vendas do mês. <b>Recebido</b> = dinheiro que entrou no mês, já sem a taxa do cartão.</p>
        <dl class="xnums">
            <div><dt>Vendido no ano</dt><dd class="num"><?= e($brl((float) ($fin['yearSold']['BRL'] ?? 0), 2)) ?></dd><?= $abroad($fin['yearSold']) ?></div>
            <div><dt>A receber <span class="tiny muted">(parcelas a vencer)</span></dt><dd class="num"><?= e($brl((float) ($fin['open']['by']['BRL'] ?? 0), 2)) ?></dd><?= $abroad($fin['open']['by']) ?></div>
        </dl>
        <div class="xlegend"><span><i class="lgd ch-s1"></i> Vendido</span><span><i class="lgd ch-s2"></i> Recebido</span></div>
        <?php
        $svg = Charts::lines(
            array_column($x['chart'], 'label'),
            [
                ['name' => 'Vendido', 'cls' => 'ch-s1', 'values' => array_column($x['chart'], 'sold')],
                ['name' => 'Recebido', 'cls' => 'ch-s2', 'values' => array_column($x['chart'], 'received')],
            ],
            560,
            430
        );
        ?>
        <?php if ($svg !== ''): ?>
            <?= $svg ?>
        <?php else: ?>
            <div class="empty"><strong>Ainda sem vendas em reais nesses meses</strong>Quando houver vendas ou parcelas recebidas, o gráfico aparece aqui.</div>
        <?php endif; ?>
        <details class="xtable">
            <summary>Ver em tabela</summary>
            <div class="tbl-wrap"><table class="tbl">
                <thead><tr><th>Mês</th><th class="r">Vendido</th><th class="r">Recebido</th></tr></thead>
                <tbody>
                <?php foreach ($x['chart'] as $m): ?>
                    <tr><td><?= e($monthLabel($m)) ?><?= $m['partial'] ? ' <span class="tag">em andamento</span>' : '' ?></td><td class="r num"><?= e(money($m['sold'], 2)) ?></td><td class="r num"><?= e(money($m['received'], 2)) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </details>
        <p class="tiny muted xfoot">Valores em reais (R$). Dólar e euro não entram na soma. A inadimplência (parcelas vencidas e não pagas) está nos cinco números do topo. O mês atual ainda está em andamento.</p>
    </section>

    <div class="xcol">
    <!-- 4. Carteira: um gráfico por vez -->
    <section class="panel" aria-labelledby="h-cart">
        <div class="xp-head"><h3 id="h-cart">Distribuição da carteira</h3><span class="tiny muted">hoje</span></div>
        <?php
        $plans = $x['plans'];
        $ranked = array_values(array_filter($plans, fn($p) => !$p['none']));
        $noPlan = array_values(array_filter($plans, fn($p) => $p['none']));
        $extra = [];
        if (count($ranked) > 4) {
            $extra = array_slice($ranked, 3);
            $ranked = array_slice($ranked, 0, 3);
        }
        $ramp = [1 => [1], 2 => [1, 3], 3 => [1, 2, 3], 4 => [1, 2, 3, 4]][count($ranked)] ?? [];
        $segs = [];
        foreach ($ranked as $i => $p) {
            $segs[] = ['label' => $p['name'], 'value' => $p['count'], 'cls' => 'dn-' . $ramp[$i], 'pct' => $p['pct']];
        }
        if ($extra) {
            $segs[] = ['label' => 'Outros planos', 'value' => array_sum(array_column($extra, 'count')), 'cls' => 'dn-x', 'pct' => array_sum(array_column($extra, 'pct'))];
        }
        if ($noPlan) {
            $segs[] = ['label' => 'Sem plano', 'value' => $noPlan[0]['count'], 'cls' => 'dn-0', 'pct' => $noPlan[0]['pct']];
        }
        ?>
        <div class="segtabs" data-segtabs>
            <div class="segtabs-bar" role="tablist" aria-label="Ver a carteira por" hidden>
                <button type="button" role="tab" id="ct-plano" aria-controls="cp-plano" aria-selected="true" data-seg="plano">Plano</button>
                <button type="button" role="tab" id="ct-sexo" aria-controls="cp-sexo" aria-selected="false" data-seg="sexo" tabindex="-1">Sexo</button>
                <button type="button" role="tab" id="ct-modal" aria-controls="cp-modal" aria-selected="false" data-seg="modal" tabindex="-1">Modalidade</button>
                <button type="button" role="tab" id="ct-resp" aria-controls="cp-resp" aria-selected="false" data-seg="resp" tabindex="-1">Responsável</button>
            </div>

            <div class="segtabs-panel" role="tabpanel" id="cp-plano" aria-labelledby="ct-plano" data-seg-panel="plano">
                <?php if (!$segs): ?>
                    <div class="empty"><strong>Nenhum paciente em carteira</strong>Cadastre pacientes com plano para ver a distribuição.</div>
                <?php else: ?>
                    <div class="xcart">
                        <?= Charts::donut($segs, (string) (int) $x['activeTotal'], $x['activeTotal'] === 1 ? 'paciente' : 'pacientes') ?>
                        <ul class="xlist">
                            <?php foreach ($segs as $s): ?>
                                <li><i class="lgd <?= e($s['cls']) ?>"></i><span class="nm"><?= e($s['label']) ?></span><b class="num"><?= (int) $s['pct'] ?>%</b><span class="muted num">(<?= (int) $s['value'] ?>)</span></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <div class="segtabs-panel" role="tabpanel" id="cp-sexo" aria-labelledby="ct-sexo" data-seg-panel="sexo">
                <h4 class="xsubh">Por sexo <span class="tiny muted">(% de quem tem o sexo informado)</span></h4>
                <?php if (!$x['sex']['known']): ?>
                    <p class="muted small">Ainda não há sexo informado. Preencha na ficha de cada paciente (ou na planilha de importação) para este gráfico aparecer.</p>
                <?php else: ?>
                    <ul class="mbars has-n">
                        <?php foreach ($x['sex']['list'] as $s): ?>
                            <li><span class="nm"><?= e($s['name']) ?></span><span class="mb" aria-hidden="true"><i class="<?= pct_class($s['pct']) ?>"></i></span><b class="num"><?= (int) $s['pct'] ?>%</b><span class="muted num">(<?= (int) $s['count'] ?>)</span></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($x['sex']['unknown'] > 0): ?><p class="tiny muted u-m-6-0-0"><?= (int) $x['sex']['unknown'] ?> <?= $x['sex']['unknown'] === 1 ? 'paciente' : 'pacientes' ?> em carteira sem sexo informado (fora da conta).</p><?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="segtabs-panel" role="tabpanel" id="cp-resp" aria-labelledby="ct-resp" data-seg-panel="resp">
                <h4 class="xsubh">Por responsável <span class="tiny muted">(% dos pacientes em carteira)</span></h4>
                <?php if (!$x['byResp']): ?>
                    <p class="muted small">Nenhum paciente em carteira com responsável. Atribua na ficha de cada paciente.</p>
                <?php else: ?>
                    <ul class="mbars has-n">
                        <?php foreach ($x['byResp'] as $r): ?>
                            <li<?= $r['none'] ? ' class="is-none"' : '' ?>><span class="nm"><a href="<?= e(url('/admin/pacientes?st=active&r=' . ($r['none'] ? 'none' : (int) $r['id']))) ?>"><?= e($r['name']) ?></a></span><span class="mb" aria-hidden="true"><i class="<?= pct_class($r['pct']) ?>"></i></span><b class="num"><?= (int) $r['pct'] ?>%</b><span class="muted num">(<?= (int) $r['count'] ?>)</span></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($x['team']['noResponsible'] > 0): ?><p class="tiny u-m-6-0-0"><b class="bad"><?= (int) $x['team']['noResponsible'] ?> <?= $x['team']['noResponsible'] === 1 ? 'paciente sem responsável' : 'pacientes sem responsável' ?></b>: ninguém está acompanhando. <a href="<?= e(url('/admin/pacientes?st=active&r=none')) ?>">Ver quem são →</a></p><?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="segtabs-panel" role="tabpanel" id="cp-modal" aria-labelledby="ct-modal" data-seg-panel="modal">
                <h4 class="xsubh">Por modalidade <span class="tiny muted">(% dos atletas; um paciente pode ter mais de uma)</span></h4>
                <?php if (!$x['sports']['list']): ?>
                    <p class="muted small">Ainda não há atletas com modalidade cadastrada.</p>
                <?php else: ?>
                    <ul class="mbars">
                        <?php foreach (array_slice($x['sports']['list'], 0, 6) as $s): ?>
                            <li><span class="nm"><?= e($s['name']) ?></span><span class="mb" aria-hidden="true"><i class="<?= pct_class($s['pct']) ?>"></i></span><b class="num"><?= (int) $s['pct'] ?>%</b></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if (count($x['sports']['list']) > 6): ?><p class="tiny muted u-m-6-0-0">+ <?= count($x['sports']['list']) - 6 ?> outras modalidades (veja em Pacientes, filtro por modalidade).</p><?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 5. Crescimento -->
    <section class="panel" aria-labelledby="h-cres">
        <div class="xp-head">
            <h3 id="h-cres">Crescimento da carteira</h3>
            <?php $gp = $x['growth']['pct']; ?>
            <?php if ($gp === null): ?>
                <span class="xdelta flat" title="Ainda não há 6 meses de histórico para comparar">—</span>
            <?php else: ?>
                <span class="xdelta <?= $gp < 0 ? 'down' : ($gp > 0 ? 'up' : 'flat') ?>"><b class="num"><?= $gp > 0 ? '+' : ($gp < 0 ? '−' : '') ?><?= abs((int) $gp) ?>%</b> em 6 meses</span>
            <?php endif; ?>
        </div>
        <p class="tiny muted u-m-n6-0-8">pacientes em carteira no fim de cada mês</p>
        <?php $lo = $c['lost']; $netCls = $lo['net'] > 0 ? 'up' : ($lo['net'] < 0 ? 'down' : 'flat'); ?>
        <dl class="xnums xnet" aria-label="Novos e perdidos no período">
            <div><dt>Novos</dt><dd class="num"><?= (int) $c['new']['value'] ?></dd><span class="xprev">antes: <?= (int) $c['new']['prev'] ?></span></div>
            <div><dt>Perdidos</dt><dd class="num"><?= (int) $lo['value'] ?></dd><span class="xprev">antes: <?= (int) $lo['prev'] ?></span></div>
            <div><dt>Crescimento líquido</dt><dd class="num xdelta <?= $netCls ?>"><b><?= $lo['net'] > 0 ? '+' : ($lo['net'] < 0 ? '−' : '') ?><?= abs((int) $lo['net']) ?></b></dd><span class="xprev">antes: <?= $lo['netPrev'] > 0 ? '+' : ($lo['netPrev'] < 0 ? '−' : '') ?><?= abs((int) $lo['netPrev']) ?></span></div>
        </dl>
        <?= Charts::columns(array_column($x['growth']['months'], 'label'), array_column($x['growth']['months'], 'active')) ?>
        <details class="xtable">
            <summary>Ver em tabela</summary>
            <div class="tbl-wrap xmonths"><table class="tbl">
                <thead><tr><th>Mês</th><th class="r">Novos</th><th class="r">Perdidos</th><th class="r">Líquido</th><th class="r">Em carteira</th></tr></thead>
                <tbody>
                <?php foreach (array_reverse($x['growth']['months']) as $m): ?>
                    <tr><td><?= e($monthLabel($m)) ?><?= $m['partial'] ? ' <span class="tag">em andamento</span>' : '' ?></td><td class="r num"><?= (int) $m['new'] ?></td><td class="r num"><?= (int) $m['lost'] ?></td><td class="r num"><?= (int) $m['new'] - (int) $m['lost'] > 0 ? '+' : '' ?><?= (int) $m['new'] - (int) $m['lost'] ?></td><td class="r num"><?= (int) $m['active'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </details>
        <p class="tiny muted xfoot">Novos = começaram no período. Perdidos = saíram (Inativos com data de saída). Líquido = novos menos perdidos. Plano vencido sem decisão do time ainda não conta como perdido.</p>
    </section>

    </div>

    <!-- 6. Responsáveis: produtividade e resultado -->
    <section class="panel xp" aria-labelledby="h-eq">
        <div class="xp-head"><h3 id="h-eq">Desempenho dos responsáveis</h3><span class="tiny muted">novos, renovação e vendido: <?= e($d($w['from'])) ?> a <?= e($d($w['to'])) ?></span></div>
        <?php $team = $x['team']; $tn = $team['none']; ?>
        <?php if (!$team['rows'] && $team['noResponsible'] === 0): ?>
            <div class="empty"><strong>Nenhum responsável cadastrado</strong>Cadastre em Admin &gt; Responsáveis e atribua os pacientes (Gabriel e as estagiárias).</div>
        <?php else: ?>
            <div class="tbl-wrap"><table class="tbl xteam">
                <thead><tr><th>Responsável</th><th class="r">Pacientes ativos</th><th class="r">Novos</th><th class="r">Consultas</th><th class="r">Renovação</th><th class="r">Vendido</th></tr></thead>
                <tbody>
                <?php foreach ($team['rows'] as $r): ?>
                    <tr>
                        <td><a class="who" href="<?= e(url('/admin/pacientes?st=active&r=' . (int) $r['id'])) ?>"><span class="ini"><?= e(initials($r['name'])) ?></span><?= e($r['name']) ?><?= $r['active'] ? '' : ' <span class="tag">desativada</span>' ?></a></td>
                        <td class="r num" data-l="Ativos"><?= (int) $r['patients'] ?></td>
                        <td class="r num" data-l="Novos"><?= (int) $r['new'] ?></td>
                        <td class="r num" data-l="Consultas"><?= e($pct($r['cons'])) ?></td>
                        <td class="r num" data-l="Renovação"><?= $r['renewal'] === null ? '<span class="muted">N/A</span>' : e($pct($r['renewal'])) ?><?= $r['due'] > 0 ? ' <span class="tiny muted">(' . (int) $r['due'] . ')</span>' : '' ?></td>
                        <td class="r num" data-l="Vendido"><?= e($r['sold'] > 0 ? money((float) $r['sold'], 0) : '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="<?= $team['noResponsible'] > 0 ? 'xnoresp' : '' ?>">
                    <td><a class="who" href="<?= e(url('/admin/pacientes?st=active&r=none')) ?>"><span class="ini">?</span><span>Sem responsável<span class="tiny muted u-d-block">ninguém acompanhando</span></span></a></td>
                    <td class="r num" data-l="Ativos"><b><?= (int) $tn['patients'] ?></b></td><td class="r num" data-l="Novos"><?= (int) $tn['new'] ?></td><td class="r muted" data-l="Consultas">—</td><td class="r muted" data-l="Renovação">—</td><td class="r num" data-l="Vendido"><?= e($tn['sold'] > 0 ? money((float) $tn['sold'], 0) : '—') ?></td>
                </tr>
                </tbody>
            </table></div>
        <?php endif; ?>
        <p class="tiny muted xfoot">Pacientes ativos = em carteira hoje. Novos = pacientes que começaram no período. Consultas = consultas feitas sobre a cota dos planos (só planos com cota definida). Renovação = planos que venceram no período e renovaram (entre parênteses, quantos venceram; N/A = nenhum venceu). Vendido = valor contratado em reais nas vendas do período, dos pacientes de cada um. Tudo conta para o responsável ATUAL do paciente. Só o admin vê.</p>
    </section>
</div>
