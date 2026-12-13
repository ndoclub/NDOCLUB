<?php
use App\Controllers\Admin\AthleteWeekController;
use App\Services\AthleteWeeks;

/**
 * Atletas (Atualização 15): envio semanal do treino e do plano de prova de cada atleta.
 * Quatro abas: A fazer (montar e enviar), Aprovação (o que espera o Gabriel), Enviados (quem já recebeu, semana a semana) e Ajustes.
 * O sistema só lembra e registra; as mensagens são enviadas pelo WhatsApp.
 */
$plural = fn(int $n, string $one, string $many) => $n . ' ' . ($n === 1 ? $one : $many);
$link = fn(array $q) => url('/admin/atletas') . ($q ? '?' . http_build_query($q) : '');
$tabN = ['afazer' => count($todo), 'aprovacao' => count($approvals)];
?>
<div class="page-head ppage-head">
    <div>
        <h2>Atletas</h2>
        <p class="muted small" style="margin:4px 0 0">O treino da semana e o plano de prova de cada atleta: montar, o <?= e($approver) ?> aprovar e enviar. O sistema só lembra; o envio você faz pelo WhatsApp e marca aqui.</p>
    </div>
</div>

<nav class="tabs scroll" aria-label="Atletas">
    <?php foreach (AthleteWeekController::ABAS as $k => $label): ?>
        <a href="<?= e($link($k === 'afazer' ? [] : ['aba' => $k])) ?>"<?= $aba === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if (!empty($tabN[$k])): ?> <b class="<?= $k === 'aprovacao' ? 'tab-n' : 'tab-n tab-n-soft' ?>" title="<?= (int) $tabN[$k] ?>"><?= (int) $tabN[$k] ?></b><?php endif; ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($aba === 'afazer'): ?>
    <p class="muted small" style="margin:0 0 12px">Toda semana cada atleta com plano em andamento aparece aqui. Colete como foram os treinos e as provas do fim de semana, monte o treino (ou o plano de prova), espere a aprovação do <?= e($approver) ?> e então envie. O prazo é a <strong>quinta-feira</strong>.</p>
    <?php if ($approvals): ?>
        <div class="chips quick" role="group" aria-label="Aprovações">
            <a class="chip" href="<?= e($link(['aba' => 'aprovacao'])) ?>"><?= e($plural(count($approvals), 'item aguardando', 'itens aguardando')) ?> a aprovação do <?= e($approver) ?> →</a>
        </div>
    <?php endif; ?>
    <?php
    $groups = ['pending' => ['Falta montar', []], 'ready' => ['Falta enviar', []]];
    foreach ($todo as $r) {
        $groups[$r['status']][1][] = $r;
    }
    ?>
    <?php if (!$todo): ?>
        <div class="panel">
            <p style="margin:0 0 6px"><strong>Nada para montar ou enviar agora.</strong></p>
            <p class="muted small" style="margin:0">Entram aqui os pacientes com a chave <strong>"É atleta"</strong> na ficha (Perfil esportivo) e plano em andamento. Quem acabou de entrar só aparece depois que o plano é liberado na Entrada da Jornada. Para conferir quem já recebeu, use a aba <a href="<?= e($link(['aba' => 'enviados'])) ?>">Enviados</a>.</p>
        </div>
    <?php endif; ?>
    <?php foreach ($groups as $gk => [$gLabel, $gRows]): if (!$gRows) { continue; } ?>
        <div class="panel jr-sec">
            <h3><?= e($gLabel) ?> <span class="tag"><?= count($gRows) ?></span></h3>
            <div class="jr-list">
                <?php foreach ($gRows as $w) { partial('athlete-week-row', ['w' => $w, 'team' => $team, 'back' => $back, 'approver' => $approver]); } ?>
            </div>
        </div>
    <?php endforeach; ?>

<?php elseif ($aba === 'aprovacao'): ?>
    <p class="muted small" style="margin:0 0 12px">O treino da semana e o plano de prova que a equipe montou e estão <strong>esperando o <?= e($approver) ?></strong>. Aprovar libera para enviar ao atleta; Pedir ajuste devolve para quem montou, com o seu recado. Quem aprova muda em Jornada &gt; Ajustes.</p>
    <?php if (!$approvals): ?>
        <div class="panel"><p class="muted" style="margin:0">Nada esperando aprovação agora. O pedido aparece aqui quando alguém clica em "Montei…" em um atleta.</p></div>
    <?php else: ?>
        <div class="panel jr-sec"><div class="jr-list">
            <?php foreach ($approvals as $w) { partial('athlete-week-row', ['w' => $w, 'team' => $team, 'back' => $back, 'approver' => $approver]); } ?>
        </div></div>
    <?php endif; ?>

<?php elseif ($aba === 'enviados'): ?>
    <div class="chips quick" role="group" aria-label="Escolher a semana">
        <a class="chip" href="<?= e($link(['aba' => 'enviados', 'w' => $prevWs, 's' => $filter])) ?>">← Semana anterior</a>
        <span class="chip" aria-current="true">Semana de <?= e(AthleteWeeks::weekLabel($ws)) ?><?= $ws === $cur ? ' (atual)' : '' ?></span>
        <?php if ($nextWs !== null): ?><a class="chip" href="<?= e($link(['aba' => 'enviados', 'w' => $nextWs, 's' => $filter])) ?>">Próxima semana →</a><?php endif; ?>
    </div>
    <div class="kpis">
        <div class="kpi"><span class="big num"><?= (int) $counts['sent'] ?> de <?= (int) ($counts['all'] - $counts['skipped']) ?></span><span class="lbl">enviados na semana</span></div>
        <div class="kpi"><span class="big num"><?= (int) $counts['open'] ?></span><span class="lbl">ainda faltam</span></div>
        <div class="kpi"><span class="big num"><?= (int) $counts['skipped'] ?></span><span class="lbl">dispensados</span></div>
    </div>
    <div class="chips quick" role="group" aria-label="Filtrar">
        <?php foreach (['all' => 'Todos', 'sent' => 'Enviados', 'open' => 'Faltam', 'skipped' => 'Dispensados'] as $k => $lab): ?>
            <a class="chip" href="<?= e($link(['aba' => 'enviados', 'w' => $ws, 's' => $k])) ?>"<?= $filter === $k ? ' aria-current="true"' : '' ?>><?= e($lab) ?> <span class="chip-n">(<?= (int) ($k === 'all' ? $counts['all'] : $counts[$k]) ?>)</span></a>
        <?php endforeach; ?>
    </div>
    <?php if (!$rows): ?>
        <div class="panel"><p class="muted" style="margin:0"><?= $counts['all'] === 0 ? 'Nenhum atleta tinha envio previsto nesta semana (a lista da semana é criada quando alguém abre o sistema).' : 'Nenhum atleta neste filtro.' ?></p></div>
    <?php else: ?>
        <div class="panel jr-sec"><div class="jr-list">
            <?php foreach ($rows as $w) { partial('athlete-week-row', ['w' => $w, 'team' => $team, 'back' => $back, 'approver' => $approver, 'showWeek' => false]); } ?>
        </div></div>
    <?php endif; ?>

<?php else: ?>
    <div class="panel" style="max-width:720px">
        <h3 class="sub">Ajustes dos Atletas</h3>
        <form method="post" action="<?= e(url('/admin/atletas/ajustes')) ?>">
            <?= csrf_field() ?>
            <div class="field"><label class="checkbox"><input type="checkbox" name="on" value="1"<?= $on ? ' checked' : '' ?>><span>Criar a lista semanal dos atletas</span></label>
                <p class="hint">Ligado: toda semana cada atleta com plano em andamento ganha um item para montar e enviar. Desligado: ninguém novo entra (o que já existe continua).</p></div>
            <div class="field"><label class="checkbox"><input type="checkbox" name="apr_treino" value="1"<?= $aprTreino ? ' checked' : '' ?>><span>O treino da semana passa pela aprovação do <?= e($approver) ?></span></label></div>
            <div class="field"><label class="checkbox"><input type="checkbox" name="apr_prova" value="1"<?= $aprProva ? ' checked' : '' ?>><span>O plano de prova passa pela aprovação do <?= e($approver) ?></span></label>
                <p class="hint">Atleta tem longão no sábado, Hyrox e outras cargas que mexem na alimentação: por isso os dois começam ligados. Se quem montou for o próprio <?= e($approver) ?>, o sistema não pede aprovação dele mesmo.</p></div>
            <p class="muted small">Quem aprova é o mesmo de <a href="<?= e(url('/admin/jornada/ajustes')) ?>">Jornada &gt; Ajustes &gt; "Quem aprova"</a>. Só o administrador usa esta área; o paciente não vê nada disto.</p>
            <div class="form-actions"><button class="btn" type="submit">Salvar</button></div>
        </form>
    </div>
<?php endif; ?>
