<?php
/**
 * Aba "Jornada" da ficha do paciente (Atualização 11: Renovação e Saída; Atualização 12: Entrada; 12.1: aprovação e consultas;
 * 12.2: proposta de valor da renovação com aprovação do Gabriel; 13: Acompanhamento — Modo Babá, check-in, rotina e quem não responde).
 * Recebe: $p (paciente), $j (Journey::forPatient), $id, $planStatus, $renew, $planRow
 * Só o admin vê. Nada daqui vai para o app do paciente.
 */
use App\Controllers\Admin\PatientController;
use App\Services\Journey;

$cfg = $j['cfg'];
$cyc = $j['cyc'];
$R = !empty($p['renewal_date']) ? substr((string) $p['renewal_date'], 0, 10) : null;
$hasPlan = !empty($p['plan_id']);
$active = $p['status'] === 'active';
$exited = $p['status'] === 'inactive' && !empty($p['exit_reason']);
$back = PatientController::ficha($id, 'jornada');
$kindLabel = ['tarefa' => 'Tarefa', 'resposta' => 'Resposta', 'consulta' => 'Consulta', 'saida' => 'Saída', 'volta' => 'Volta', 'renovou' => 'Renovação', 'nota' => 'Observação', 'entrada' => 'Entrada', 'bonus' => 'Mês bônus', 'valor' => 'Valor', 'respondeu' => 'Resposta'];
$en = $j['entry'];
$team = $j['team'];
$next = $j['nextConsult'] ?? null;
// Atualização 19: tarefas pendentes sempre à vista; as já resolvidas ficam recolhidas ("Concluídas (n)").
$taskBlock = function (array $tasks, string $backTo, string $label = 'Concluídas') use ($p, $team) {
    $open = [];
    $closed = [];
    foreach ($tasks as $t0) {
        if ((string) ($t0['status'] ?? '') === 'pending') { $open[] = $t0; } else { $closed[] = $t0; }
    }
    if ($open) {
        echo '<div class="jr-list u-mt-8">';
        foreach ($open as $t) { $t['patient'] = $p['name']; partial('journey-task-row', ['t' => $t, 'back' => $backTo, 'showPatient' => false, 'team' => $team]); }
        echo '</div>';
    } elseif ($closed) {
        echo '<p class="small muted u-m-8-0-0">Nenhuma pendente.</p>';
    }
    if ($closed) {
        echo '<details class="fold-mini"><summary>' . e($label) . ' (' . count($closed) . ')</summary><div class="jr-list">';
        foreach ($closed as $t) { $t['patient'] = $p['name']; partial('journey-task-row', ['t' => $t, 'back' => $backTo, 'showPatient' => false, 'team' => $team]); }
        echo '</div></details>';
    }
};
$enFold = $en['open'] && $en['finished']; // Entrada concluída: o bloco fica recolhido
?>

<div class="cols">
<div>
    <?php if ($enFold): ?>
    <details class="panel fold" id="entrada">
        <summary><h3>Entrada <span class="tag ok">concluída</span></h3><span class="small muted"><?= (int) $en['done'] ?> de <?= (int) $en['total'] ?> etapas · aberta em <?= e(fmt_date((string) $en['on'])) ?></span><span class="fold-more">ver</span></summary>
        <div class="fold-body">
    <?php else: ?>
    <div class="panel" id="entrada">
        <h3>Entrada</h3>
    <?php endif; ?>
        <?php if (!$en['open']): ?>
            <p class="small u-m-0-0-10">Este paciente não tem a Entrada aberta. <?= help_tip_html('A Entrada é o checklist do paciente <strong>novo</strong> (ou que voltou): grupo no WhatsApp, Welts, 1ª consulta, plano, liberação e confirmação de acesso. Para quem já estava na carteira não precisa.') ?></p>
            <?php if ($active): ?>
            <form method="post" action="<?= e(url('/admin/pacientes/' . $id . '/jornada/entrada')) ?>" data-confirm="Abrir a Entrada deste paciente? As tarefas de grupo, Welts e 1ª consulta serão criadas agora.">
                <?= csrf_field() ?>
                <?php if (Journey::hasFirstConsult((string) $j['type'])): ?>
                <div class="field u-maxw-260"><label for="fc-open">Dia da 1ª consulta (se já foi combinado)</label><input class="input" type="date" id="fc-open" name="first_consult_on"></div>
                <?php endif; ?>
                <div class="form-actions u-mt-8"><button class="btn btn-sm" type="submit">Abrir a Entrada</button></div>
            </form>
            <?php endif; ?>
        <?php else: ?>
            <p class="u-m-0-0-10">
                <?php if (!$en['finished']): ?><span class="tag warn">Em andamento</span><?php endif; ?>
                <span class="small muted">aberta em <?= e(fmt_date((string) $en['on'])) ?><?= isset(Journey::ENTRY_KINDS[$en['kind']]) ? ' (' . e(Journey::ENTRY_KINDS[$en['kind']]) . ')' : '' ?></span>
                <?php if ($en['total'] > 0): ?> · <span class="small"><?= (int) $en['done'] ?> de <?= (int) $en['total'] ?> etapas</span> <progress class="jr-prog" max="<?= (int) $en['total'] ?>" value="<?= (int) $en['done'] ?>"></progress><?php endif; ?>
            </p>
            <p class="small u-m-0-0-10">
                Quem cuida:
                <?php if ($en['resp']): ?><strong><?= e($en['resp']) ?></strong> <span class="muted">(Responsável da ficha)</span>
                <?php elseif ($cfg['duty'] !== ''): ?><strong><?= e($cfg['duty']) ?></strong> <span class="muted">(plantão)</span>
                <?php else: ?><span class="tag warn">sem responsável</span>
                <?php endif; ?>
                <?= help_tip('A confirmação D+1 vai para o Responsável da ficha. Sem Responsável, vai para o plantão da semana; sem plantão, fica sem dono e aparece para todos. Defina o Responsável na aba Resumo.') ?>
                <?php if ($en['respOff']): ?> <span class="tag warn"><?= e($en['respOff']) ?> está desativado(a)</span><?php endif; ?>
            </p>
            <?php if ($active): ?>
            <form class="jr-inline" method="post" action="<?= e(url('/admin/pacientes/' . $id . '/jornada/entrada-dia')) ?>">
                <?= csrf_field() ?>
                <?php if ($en['escalavel'] || !empty($en['avulso'])): ?>
                    <input type="hidden" name="kind" value="form">
                    <div class="field"><label for="en-on"><?= !empty($en['avulso']) ? 'Formulário de treino recebido em' : 'Formulário recebido em' ?></label><input class="input" type="date" id="en-on" name="on" max="<?= e(today()) ?>" value="<?= e((string) ($en['form_on'] ?? '')) ?>"></div>
                <?php else: ?>
                    <input type="hidden" name="kind" value="consulta">
                    <div class="field"><label for="en-on">Dia da 1ª consulta</label><input class="input" type="date" id="en-on" name="on" value="<?= e((string) ($en['first_consult_on'] ?? '')) ?>"></div>
                <?php endif; ?>
                <button class="btn btn-sm" type="submit">Salvar</button>
                <?= help_tip(!empty($en['avulso'])
                    ? 'Treino avulso: o Gabriel monta e libera o treino em até 2 dias úteis depois do formulário de treino (sem aprovação). Em branco, a tarefa do formulário continua aberta.'
                    : ($en['escalavel']
                    ? 'Escalável: a equipe monta, o Gabriel aprova e a dieta é liberada em até 2 dias úteis depois do formulário. Em branco, a tarefa do formulário continua aberta.'
                    : 'O dia já vem da conversão do lead; mudou? Altere aqui (ou use "Adiar para…" na tarefa). Quando a consulta é registrada (aba Acompanhamento, parte Consultas), a dieta é cobrada em 1 dia útil (montar, aprovar e liberar)' . ($planRow && !empty($planRow['with_training']) ? ' e o treino em 2 dias úteis (montar e liberar, sem aprovação)' : '') . '.')) ?>
            </form>
            <?php endif; ?>
            <?php if ($en['tasks']) { $taskBlock($en['tasks'], PatientController::ficha($id, 'jornada', 'entrada'), 'Etapas concluídas'); } ?>
        <?php endif; ?>
    <?php if ($enFold): ?>
        </div>
    </details>
    <?php else: ?>
    </div>
    <?php endif; ?>

    <?php $ca = $j['care'] ?? null; if ($ca && $active): $bb = $ca['baba']; $ck = $ca['checkin']; $sl = $ca['silence']; $lvlTag = [1 => 'warn', 2 => 'orange', 3 => 'bad']; ?>
    <div class="panel" id="acompanhamento">
        <h3>Acompanhamento</h3>
        <dl class="jr-dl">
            <div class="jr-wide"><dt>Modo Babá</dt><dd>
                <?php if (empty($cfg['care']['baba'])): ?><span class="muted">Desligado nos Ajustes</span>
                <?php elseif ($bb['state'] === 'active'): ?><span class="tag ok">Semana <?= (int) $bb['week'] ?> de 4</span> <span class="small muted"><?= (int) $bb['done'] ?> de <?= (int) $bb['total'] ?> contatos · até <?= e(fmt_date($bb['end'])) ?></span>
                <?php elseif ($bb['state'] === 'soon'): ?><span class="tag">Começa em <?= e(fmt_date($bb['start'])) ?></span> <span class="small muted">até <?= e(fmt_date($bb['end'])) ?></span>
                <?php elseif ($bb['state'] === 'done'): ?><span class="tag ok">Concluído</span> <span class="small muted"><?= (int) $bb['done'] ?> de <?= (int) $bb['total'] ?> contatos feitos</span>
                <?php elseif ($bb['state'] === 'wait'): ?><span class="muted">Aguardando a confirmação do acesso</span>
                <?php else: ?><span class="muted">Não se aplica</span><?php endif; ?>
                <?php if (!empty($cfg['care']['baba']) && $bb['why'] !== ''): ?><br><span class="small muted"><?= e($bb['why']) ?></span><?php endif; ?>
                <?php if (!empty($cfg['care']['baba']) && !empty($bb['contacts'])): partial('care-baba-calendar', ['contacts' => $bb['contacts']]); ?>
                <?php endif; ?>
            </dd></div>
            <div><dt>Check-in quinzenal<?= !empty($ck['escalavel']) ? ' e reavaliação' : '' ?><?php if (!empty($ck['escalavel'])): ?> <?= help_tip('Escalável: um sábado é check-in e o seguinte (30 dias) é a reavaliação com fotos.') ?><?php endif; ?></dt><dd>
                <?php if (empty($cfg['care']['routine'])): ?><span class="muted">Desligado nos Ajustes</span>
                <?php elseif ($ck['next']): ?><?= $ck['reav'] ? '<strong>Reavaliação com fotos</strong> ' : '' ?><?= e(fmt_date($ck['next'])) ?> <span class="small muted">(sábado, 9h)</span>
                <?php else: ?><span class="muted">-</span><?php endif; ?>
                <?php if ($ck['last']): ?><br><span class="small muted">último: <?= e(fmt_date($ck['last'])) ?></span><?php endif; ?>
            </dd></div>
            <?php if ($ck['kind'] === 'bi'): ?>
            <div><dt>Contato da semana (sexta)</dt><dd><?= !empty($cfg['care']['routine']) && $ca['contact']['next'] ? e(fmt_date($ca['contact']['next'])) : '<span class="muted">-</span>' ?><br><span class="small muted">só nas semanas sem check-in<?= empty($ck['escalavel']) ? ' e depois do Modo Babá' : '' ?></span></dd></div>
            <?php endif; ?>
            <div><dt>Resposta</dt><dd>
                <?php if ($sl['since']): ?><span class="tag <?= $sl['level'] > 0 ? e($lvlTag[$sl['level']]) : 'warn' ?>">Sem resposta há <?= (int) $sl['days'] ?> <?= $sl['days'] === 1 ? 'dia' : 'dias' ?></span>
                    <?php if ($sl['who']): ?><br><span class="small muted">Agora com <?= e($sl['who']) ?></span><?php endif; ?>
                <?php else: ?><span class="tag ok">Em dia</span><?php endif; ?>
            </dd></div>
        </dl>
        <?php if ($sl['since']): ?>
        <form class="u-mt-10" method="post" action="<?= e(url('/admin/pacientes/' . $id . '/jornada/respondeu')) ?>">
            <?= csrf_field() ?><input type="hidden" name="back" value="<?= e(PatientController::ficha($id, 'jornada', 'acompanhamento')) ?>">
            <button class="btn btn-sm" type="submit">O paciente respondeu</button>
            <span class="small muted">Encerra o "sem resposta" e o escalonamento.</span>
        </form>
        <?php endif; ?>
        <?php if (!empty($ca['tasks'])): ?>
        <div class="jr-list u-mt-10">
            <?php foreach ($ca['tasks'] as $t): $t['patient'] = $p['name']; $t['phone'] = $p['phone'] ?? null; $t['msg_optin'] = $p['msg_optin'] ?? 0; partial('journey-task-row', ['t' => $t, 'back' => PatientController::ficha($id, 'jornada', 'acompanhamento'), 'showPatient' => false, 'team' => $team]); endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($ca['past'])): ?>
        <details class="u-mt-10">
            <summary class="small muted u-cursor-pointer">Contatos anteriores (<?= count($ca['past']) ?><?= !empty($ca['pastMore']) ? ' mais recentes' : '' ?>)</summary>
            <div class="jr-list u-mt-6">
                <?php foreach ($ca['past'] as $t): $t['patient'] = $p['name']; partial('journey-task-row', ['t' => $t, 'back' => PatientController::ficha($id, 'jornada', 'acompanhamento'), 'showPatient' => false, 'team' => $team]); endforeach; ?>
            </div>
        </details>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="panel">
        <h3>Plano e prazos</h3>
        <?php if (!$hasPlan || !$R): ?>
            <p class="muted small">Escolha o plano e a data de vencimento na aba Resumo para a Jornada gerar as tarefas deste paciente.</p>
        <?php else: ?>
            <dl class="jr-dl">
                <div><dt>Plano</dt><dd><a href="<?= e(url('/admin/planos/' . (int) $p['plan_id'])) ?>"><?= e($planRow['name'] ?? '') ?></a> · <?= e($j['typeLabel']) ?></dd></div>
                <div><dt>Vence em</dt><dd><?= e(fmt_date($R)) ?> <span class="small muted">(<?= e($renew['label']) ?>)</span></dd></div>
                <?php if ($j['cota'] !== null): ?><div><dt>Consultas</dt><dd><?= (int) $j['heldCount'] ?> de <?= (int) $j['cota'] ?> feitas<?= $j['withConsults'] && $j['interval'] ? ' · uma a cada ~' . (int) $j['interval'] . ' dias' : '' ?></dd></div><?php endif; ?>
                <?php if ($next): ?><div><dt>Próxima consulta</dt><dd><?= e($next['label']) ?>: <strong><?= $next['date'] ? e(fmt_date($next['date'])) : '-' ?></strong> <span class="tag"><?= e($next['source']) ?></span><?= $next['late'] ? ' <span class="tag bad">atrasada há ' . (int) $next['days'] . ' ' . ($next['days'] === 1 ? 'dia' : 'dias') . '</span>' : '' ?></dd></div><?php endif; ?>
            </dl>
            <?php if (in_array($j['type'], ['premium', 'smart'], true) && $j['cota'] === null): ?>
                <p class="small u-m-8-0-0"><span class="tag warn">Plano sem consultas incluídas</span> <?= help_tip_html('O plano ainda não tem as consultas incluídas, então a Jornada usa só o contato de renovação ' . (int) $cfg['d_contato'] . ' dias antes do fim. <a href="' . e(url('/admin/planos/' . (int) $p['plan_id'])) . '">Defina em Planos</a> para ter o dossiê e a última consulta.') ?></p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if ($j['withConsults'] && $R): ?>
    <div class="panel" id="ultima-consulta">
        <h3>Última consulta do plano <?= help_tip('A equipe agenda e marca aqui o dia combinado. Em branco, o sistema estima: começo do plano + (consultas − 1) × intervalo. O dossiê é pedido ' . (int) $cfg['d_dossie'] . ' dias antes desse dia. O retorno foi esticado (recesso, viagem)? É só marcar o dia novo: a data é uma sugestão, não uma regra. Depois da consulta, o contato de renovação nasce ' . (int) $cfg['d_contato'] . ' dias antes do fim do plano.') ?></h3>
        <p class="u-m-0-0-10"><strong class="num"><?= e(fmt_date($j['last']['date'])) ?></strong>
            <span class="tag"><?= ['marcada' => 'marcada', 'feita' => 'já feita', 'estimada' => 'estimada'][$j['last']['source']] ?? '' ?></span></p>
        <form class="jr-inline" method="post" action="<?= e(url('/admin/pacientes/' . $id . '/jornada/ultima-consulta')) ?>">
            <?= csrf_field() ?>
            <div class="field"><label for="lc">Marcar o dia da última consulta</label><input class="input" type="date" id="lc" name="last_consult_on" value="<?= e((string) ($cyc['last_consult_on'] ?? '')) ?>"></div>
            <button class="btn btn-sm" type="submit">Salvar</button>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($j['reajuste']): $rj = $j['reajuste']; ?>
    <div class="panel" id="valor-renovacao">
        <h3>Valor na renovação<?php if ($rj['diff'] > 0): ?> <?= help_tip('Quem paga abaixo da tabela sobe de ' . (int) $cfg['raise_min'] . '% a ' . (int) $cfg['raise_max'] . '% na renovação (referência do Gabriel): de ' . money($rj['min']) . ' a ' . money($rj['max']) . '. Quem decide o valor é você, no campo "Valor combinado" do Resumo ou no Renovar.') ?><?php endif; ?></h3>
        <dl class="jr-dl">
            <div><dt>Valor atual</dt><dd class="num"><?= e(money($rj['now'])) ?></dd></div>
            <div><dt>Valor da tabela</dt><dd class="num"><?= e(money($rj['table'])) ?></dd></div>
            <div><dt>Diferença</dt><dd class="num"><?= $rj['diff'] > 0 ? '<span class="tag warn">' . e(money($rj['diff'])) . ' abaixo da tabela</span>' : ($rj['diff'] < 0 ? e(money(abs($rj['diff']))) . ' acima da tabela' : 'Na tabela') ?></dd></div>
        </dl>

        <?php $vv = $j['value']; if ($vv['enabled'] && $active): ?>
        <?php ob_start(); ?>
            <form class="jr-inline" method="post" action="<?= e(url('/admin/pacientes/' . $id . '/jornada/valor')) ?>">
                <?= csrf_field() ?>
                <div class="field"><label for="vp<?= $id ?>">Valor proposto (R$)</label><input class="input" id="vp<?= $id ?>" name="value" inputmode="decimal" placeholder="Ex.: 450,00" required></div>
                <div class="field"><label for="vb<?= $id ?>">Quem propõe</label>
                    <select id="vb<?= $id ?>" name="by"><option value="">-</option><?php foreach ($team as $n): ?><option value="<?= e($n) ?>"><?= e($n) ?></option><?php endforeach; ?></select></div>
                <button class="btn btn-sm" type="submit">Enviar para aprovação</button>
            </form>
        <?php $valueForm = ob_get_clean(); ?>
        <div class="jr-value u-mt-14 u-pt-12 u-bt-1-solid-line">
            <h4 class="u-m-0-0-8 u-fs-p95rem">Aprovação do <?= e($cfg['who']['aprovar']) ?><?php if (!in_array($vv['state'], ['waiting', 'adjust', 'approved'], true)): ?> <?= help_tip('Vai mudar o valor na renovação? Envie o valor proposto para o ' . $cfg['who']['aprovar'] . ' aprovar antes de falar com o paciente. Se continuar o mesmo, não precisa.') ?><?php endif; ?></h4>
            <?php if (!$vv['ready']): ?>
                <p class="hint">Para enviar o valor para aprovação, importe o arquivo <code>database/atualizacao_12_2_aprovacoes.sql</code> no phpMyAdmin.</p>
            <?php elseif ($vv['state'] === 'waiting'): ?>
                <p class="u-m-0-0-8"><span class="tag warn">Esperando aprovação</span> Valor proposto: <strong class="num"><?= e(money((float) $vv['proposed'])) ?></strong>
                    <span class="small muted">enviado em <?= e(fmt_date(substr((string) $vv['asked_on'], 0, 10))) ?><?= $vv['by'] ? ' por ' . e($vv['by']) : '' ?></span></p>
                <p class="small muted u-m-0-0-8">Não ofereça o valor ao paciente antes da aprovação.</p>
                <details class="jr-pass"><summary class="small">Enviar outro valor…</summary><?= $valueForm ?></details>
                <form class="u-mt-6" method="post" action="<?= e(url('/admin/pacientes/' . $id . '/jornada/valor/retirar')) ?>" data-confirm="Retirar a proposta de valor?">
                    <?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Retirar a proposta</button>
                </form>
            <?php elseif ($vv['state'] === 'adjust'): ?>
                <p class="u-m-0-0-8"><span class="tag bad">Ajuste pedido</span> <?= e($cfg['who']['aprovar']) ?> não aprovou <strong class="num"><?= e(money((float) $vv['proposed'])) ?></strong>.</p>
                <?php if (!empty($vv['note'])): ?><p class="small u-m-0-0-8">Recado: <?= e($vv['note']) ?></p><?php endif; ?>
                <?= $valueForm ?>
            <?php elseif ($vv['state'] === 'approved'): ?>
                <p class="u-m-0-0-8"><span class="tag ok">Aprovado</span> Valor da renovação: <strong class="num"><?= e(money((float) $vv['proposed'])) ?></strong>
                    <span class="small muted">aprovado em <?= e(fmt_date(substr((string) $vv['decided_on'], 0, 10))) ?></span></p>
                <p class="small muted u-m-0-0-8">Já é a sugestão do botão Renovar. Pode oferecer ao paciente.</p>
                <details class="jr-pass"><summary class="small">Propor outro valor…</summary><?= $valueForm ?></details>
            <?php else: ?>
                <?= $valueForm ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<div>
    <div class="panel" id="tarefas">
        <h3>Tarefas deste plano <?= help_tip('As tarefas nascem sozinhas a partir do plano, do vencimento e das consultas, perto do prazo (até ' . (int) \App\Services\Journey::HORIZON_DAYS . ' dias antes) ou quando você marca o dia de uma consulta. O sistema só lembra e registra; as mensagens você manda pelo WhatsApp.') ?></h3>
        <?php if (!$j['tasks']): ?>
            <p class="muted small u-m-0">Nenhuma tarefa por enquanto.</p>
        <?php else: ?>
            <?php $taskBlock($j['tasks'], $back); ?>
        <?php endif; ?>
    </div>

    <?php
    $saidaHelp = $exited
        ? 'Se ele renovar pelo botão Renovar, volta sozinho para os ativos e a Entrada abre de novo (grupo novo e Modo Babá). Voltando por aqui, sem renovar, o plano é o mesmo e a Entrada não reabre.'
        : 'Use quando o time decidiu que o paciente saiu (venceu sem renovar, cancelou ou pediu pausa). ' . (patient_app_on() ? 'A conta fica sem acesso ao app e ele vai para a Base para conversão (CRM).' : 'Ele sai da carteira e vai para a Base para conversão (CRM).') . ' Pausa marca o recontato para daqui a ' . (int) $cfg['d_pausa'] . ' dias.';
    ?>
    <div class="panel" id="saida">
        <h3>Saída <?= help_tip($saidaHelp) ?></h3>
        <?php if ($exited): ?>
            <p class="u-m-0-0-8"><span class="tag">Inativo</span> <span class="small muted">desde <?= e(fmt_date((string) $p['exited_on'])) ?></span></p>
            <p class="small u-m-0-0-6">Motivo: <strong><?= e(Journey::EXIT_REASONS[$p['exit_reason']] ?? $p['exit_reason']) ?></strong><?= !empty($p['exit_note']) ? ' · ' . e($p['exit_note']) : '' ?></p>
            <?php if (!empty($p['recontact_on'])): ?><p class="small u-m-0-0-6">Recontato marcado para <strong><?= e(fmt_date((string) $p['recontact_on'])) ?></strong>.</p><?php endif; ?>
            <form method="post" action="<?= e(url('/admin/pacientes/' . $id . '/jornada/reativar')) ?>" data-confirm="Voltar este paciente para os ativos?">
                <?= csrf_field() ?>
                <div class="form-actions u-mt-8"><button class="btn btn-sm" type="submit">Voltar para os ativos</button></div>
            </form>
        <?php else: ?>
            <?php if ($R && $R < today() && $active): ?><p class="small u-m-0-0-10"><span class="tag bad">Vencido</span> O plano venceu e ninguém decidiu ainda: renove ou tire da carteira abaixo. Ele não vira inativo sozinho.</p><?php endif; ?>
            <?php if ($p['status'] === 'inactive'): ?><p class="small muted u-m-0-0-10">Conta desativada, sem motivo de saída registrado.</p><?php endif; ?>
            <details class="jr-exit">
                <summary class="btn btn-ghost btn-danger btn-sm">Tirar da carteira (inativar)</summary>
                <form method="post" action="<?= e(url('/admin/pacientes/' . $id . '/jornada/inativar')) ?>" data-confirm="<?= patient_app_on() ? 'Inativar este paciente? Ele perde o acesso ao app e vai para a Base para conversão (CRM).' : 'Inativar este paciente? Ele sai da carteira e vai para a Base para conversão (CRM).' ?>">
                    <?= csrf_field() ?>
                    <div class="form-grid u-mt-12">
                        <div class="field"><label for="reason">Motivo da saída</label>
                            <select id="reason" name="reason" required>
                                <option value="">Escolha…</option>
                                <?php foreach (Journey::EXIT_REASONS as $k => $lab): ?><option value="<?= e($k) ?>"><?= e($lab) ?></option><?php endforeach; ?>
                            </select></div>
                        <div class="field"><label for="xnote">Observação (opcional)</label><input class="input" id="xnote" name="note" maxlength="255" placeholder="Ex.: cancelou antes do fim"></div>
                    </div>
                    <div class="form-actions"><button class="btn btn-ghost btn-danger btn-sm" type="submit">Inativar com este motivo</button></div>
                </form>
            </details>
        <?php endif; ?>
    </div>

    <div class="panel" id="linha-do-tempo">
        <h3>Linha do tempo <?= help_tip('A linha do tempo nunca é editada nem apagada: se errar, anote a correção. Pode ter dado de saúde; só o admin vê.') ?></h3>
        <form class="jr-inline" method="post" action="<?= e(url('/admin/pacientes/' . $id . '/jornada/nota')) ?>">
            <?= csrf_field() ?>
            <div class="field"><label for="jnote">Anotar uma observação</label><input class="input" id="jnote" name="text" maxlength="240" placeholder="Ex.: pediu para falar só depois do dia 10"></div>
            <button class="btn btn-ghost btn-sm" type="submit">Anotar</button>
        </form>
        <?php if (!$j['events']): ?>
            <p class="muted small">Nada registrado ainda.</p>
        <?php else: ?>
            <?php $evShown = array_slice($j['events'], 0, 5); $evRest = array_slice($j['events'], 5); ?>
            <ul class="jr-tl">
                <?php foreach ($evShown as $ev): ?>
                    <li><span class="small muted"><?= e(fmt_datetime((string) $ev['happened_at'])) ?></span> <span class="tag"><?= e($kindLabel[$ev['kind']] ?? $ev['kind']) ?></span> <?= e($ev['summary']) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($evRest): ?>
            <details class="fold-mini">
                <summary>Ver mais antigas (<?= count($evRest) ?>)</summary>
                <ul class="jr-tl">
                    <?php foreach ($evRest as $ev): ?>
                        <li><span class="small muted"><?= e(fmt_datetime((string) $ev['happened_at'])) ?></span> <span class="tag"><?= e($kindLabel[$ev['kind']] ?? $ev['kind']) ?></span> <?= e($ev['summary']) ?></li>
                    <?php endforeach; ?>
                </ul>
            </details>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
</div>
