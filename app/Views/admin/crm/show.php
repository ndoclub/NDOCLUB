<?php
use App\Services\Leads;

$id = (int) $lead['id'];
$dnc = (int) $lead['do_not_contact'] === 1;
$open = $lead['status'] === 'open';
$kinds = [
    'created' => ['plus', 'Lead cadastrado'], 'contact' => ['chat', 'Contato'], 'stage' => ['flag', 'Mudou de etapa'],
    'temperature' => ['star', 'Temperatura'], 'data' => ['pencil', 'Dados atualizados'], 'consent' => ['check', 'Autorização (antiga)'], 'dnc' => ['x', 'Preferência de contato'],
    'assign' => ['users', 'Responsável'], 'schedule' => ['calendar', 'Follow-up agendado'],
    'lost' => ['x', 'Perdeu'], 'recovery' => ['refresh', 'Perdidos'], 'reopen' => ['refresh', 'Lead reaberto'], 'converted' => ['trophy', 'Ganhou: virou paciente'],
];
$lost = $lead['status'] === 'lost';
$won = $lead['status'] === 'won';
$elig = Leads::recoveryEligible($lead);
$inBase = $lost && ($lead['recovery_status'] ?? '') === 'done'; // contatos do quadro Perdidos concluídos (Atualização 18); o lead segue na Base para conversão (21.1)
$inLostBoard = $lost && $elig && !$inBase;
$canSchedule = $open || $inLostBoard;
$curNext = $lead['next_on'] ?: '';
$nextAct = $lead['next_type'] && isset(Leads::ACTIONS[$lead['next_type']]) ? Leads::ACTIONS[$lead['next_type']] : '';
$suggest = Leads::SUGGEST_DAYS[$lead['temperature']] ?? 3;
$contact = array_filter([$lead['phone'], $lead['email'], $lead['instagram'] ? '@' . $lead['instagram'] : '']);
$waUrl = $dnc ? null : wa_phone_url((string) ($lead['phone'] ?? ''), ''); // Atualização 23: botão do WhatsApp (some em quem pediu para não ser procurado)
$noDdd = !empty($lead['phone']) && !phone_has_ddd((string) $lead['phone']);
?>
<div class="page-head lead-head">
    <div class="lead-title">
        <a class="small back-link" href="<?= e(url(!empty($from) ? $from['to'] : '/admin/crm')) ?>">← Voltar para <?= !empty($from) ? e($from['label']) : 'o Funil' ?></a>
        <h2><?= e($lead['name']) ?></h2>
        <div class="lead-tags">
            <span class="temp temp-<?= e($lead['temperature']) ?>"><?= e(Leads::TEMPS[$lead['temperature']] ?? $lead['temperature']) ?></span>
            <span class="plan-pill"><?= e($lead['stage_name']) ?></span>
            <?php if ($chase): ?><span class="chase<?= $chase['due'] ? ' chase-due' : '' ?>" title="<?= e($chase['hint'] !== '' ? $chase['hint'] : 'Quantas vezes você já cobrou o retorno desta proposta.') ?>"><?= e($chase['text']) ?></span><?php endif; ?>
            <?php if ($dnc): ?><span class="st st-off">Não contatar</span><?php endif; ?>
            <?php if ($lead['source_name']): ?><span class="small muted">Origem: <?= e($lead['source_name']) ?></span><?php endif; ?>
            <span class="small muted">Entrou em <?= e(fmt_date($lead['entered_on'])) ?></span>
        </div>
    </div>
    <div class="row wrap u-gap-8">
        <?php if ($waUrl): ?><a class="btn btn-ghost btn-sm" href="<?= e($waUrl) ?>" target="_blank" rel="noopener" data-wa-lead>WhatsApp</a><?php endif; ?>
        <?php if ($lead['instagram']): ?><a class="btn btn-ghost btn-sm" href="<?= e(\App\Services\PersonalData::instagramUrl($lead['instagram'])) ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/crm/' . $id . '/editar')) ?>"><?= icon('pencil', 18) ?> Editar dados</a>
    </div>
</div>

<?php if ($dnc): ?>
<div class="panel dnc-banner" role="status"><strong>Não contatar.</strong> Este lead pediu para não ser procurado: novos retornos ficam bloqueados. Se ele mesmo escrever, você pode registrar o contato na linha do tempo.</div>
<?php endif; ?>

<?php
// Atualização 24: o último contato foi "Sem interesse agora" e o lead continua na etapa: o sistema sugere marcar como Perdeu (quem decide é a equipe)
$lastContactId = 0; $lastContactResult = null; $lastStageId = 0;
foreach ($events as $ev) {
    if ($ev['kind'] === 'contact' && (int) $ev['id'] > $lastContactId) { $lastContactId = (int) $ev['id']; $lastContactResult = $ev['result']; }
    if (in_array($ev['kind'], ['stage', 'reopen'], true) && (int) $ev['id'] > $lastStageId) { $lastStageId = (int) $ev['id']; }
}
$suggestLost = $open && !empty($chase) && $lastContactResult === 'not_interested' && $lastContactId > $lastStageId;
?>
<?php if ($suggestLost): ?>
<div class="panel chase-banner" role="status">
    <p class="u-m-0"><strong>O último contato foi "Sem interesse agora".</strong> Se o lead não quer mesmo, marque como Perdeu: ele sai do funil e entra nos contatos do quadro Perdidos. Se ele ainda pode voltar, registre um novo contato.</p>
    <p class="u-m-6-0-0"><a class="btn btn-sm" href="<?= e(url('/admin/crm/' . $id . '?perder=1#perder')) ?>">Marcar como Perdeu</a></p>
</div>
<?php endif; ?>

<?php if ($lost): ?>
<div class="panel lost-banner" role="status">
    <p class="u-m-0"><strong>Perdeu</strong> em <?= e(fmt_date($lead['lost_at'])) ?> (<?= e(Leads::agoText($lead['lost_at'])) ?>)<?= $lead['lost_reason_name'] ? ' · motivo: <strong>' . e($lead['lost_reason_name']) . '</strong>' : '' ?><?= $lead['lost_note'] ? ' · ' . e($lead['lost_note']) : '' ?><?= $lead['lost_note'] && preg_match('/[.!?…]\s*$/u', (string) $lead['lost_note']) ? '' : '.' ?> Ele não aparece mais nas oportunidades abertas, já está na Base para conversão e segue no quadro Perdidos: contato aos <?= e(implode(', ', $recDays)) ?> dias.</p>
    <p class="small u-m-6-0-0"><?php
        $stt = $rec['key'];
        if ($stt === 'ready') { echo '<strong>Contato para hoje:</strong> contato dos ' . (int) $rec['days'] . ' dias, previsto para ' . e(fmt_date($lead['next_on'])) . '.'; }
        elseif ($stt === 'waiting') { echo '<strong>Próximo contato:</strong> contato dos ' . (int) $rec['days'] . ' dias, em ' . e(fmt_date($lead['next_on'])) . '.'; }
        elseif ($stt === 'unscheduled') { echo '<strong>Sem contato programado.</strong> Use "Voltar para o quadro Perdidos".'; }
        elseif ($stt === 'done') { echo '<strong>Contatos concluídos.</strong> Já passou por todos os contatos dos Perdidos e segue na Base para conversão. Se quiser voltar a procurar, use "Voltar para o quadro Perdidos".'; }
        else { echo '<strong>Não contatar:</strong> fora do quadro Perdidos e da Base para conversão.'; }
    ?></p>
</div>
<?php elseif ($won): ?>
<div class="panel won-banner" role="status">
    <p class="u-m-0"><strong>Virou paciente</strong> em <?= e(fmt_date($lead['converted_at'])) ?><?php if ($lead['patient_id']): ?> · <a href="<?= e(url(\App\Controllers\Admin\PatientController::ficha((int) $lead['patient_id']))) ?>">Abrir a ficha de <?= e((string) ($lead['patient_name'] ?? $lead['name'])) ?></a><?php endif; ?>.</p>
    <?php if ($conv): ?><p class="small u-m-6-0-0">Plano <strong><?= e((string) $conv['plan_name']) ?></strong> · <?= e(money((float) $conv['contracted_value'], 2, (string) $conv['currency'])) ?><?= $conv['payment_conditions'] ? ' · ' . e($conv['payment_conditions']) : '' ?><?= $conv['mode'] === 'link' ? ' · vinculado a paciente que já existia' : '' ?>. A venda está em Financeiro.</p><?php endif; ?>
</div>
<?php endif; ?>

<?php if (!$won): ?>
<div class="lead-actions" role="group" aria-label="Ações do lead">
    <a class="btn btn-sm" href="#contato"><?= icon('chat', 18) ?> <?= $lost ? 'Registrar contato' : 'Registrar interação' ?></a>
    <?php if ($canSchedule): ?><a class="btn btn-ghost btn-sm" href="#retorno"><?= icon('calendar', 18) ?> <?= $lost ? 'Remarcar o próximo contato' : 'Agendar follow-up' ?></a><?php endif; ?>
    <?php if ($lost && $elig && in_array($rec['key'], ['unscheduled', 'done'], true)): ?>
        <form class="u-d-inline" method="post" action="<?= e(url('/admin/crm/' . $id . '/reativar')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('refresh', 18) ?> Voltar para o quadro Perdidos</button></form>
    <?php endif; ?>
    <?php if ($inLostBoard): ?>
        <form class="u-d-inline" method="post" action="<?= e(url('/admin/crm/' . $id . '/para-base')) ?>" data-confirm="<?= e('Encerrar os contatos de ' . first_name($lead['name']) . '? Ele sai do quadro Perdidos e não recebe mais lembretes de contato, mas continua na Base para conversão.') ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('users', 18) ?> Encerrar os contatos</button></form>
    <?php endif; ?>
    <?php if ($lost): ?><a class="btn btn-ghost btn-sm" href="#reabrir"><?= icon('refresh', 18) ?> Reabrir lead</a><?php endif; ?>
    <a class="btn btn-sm" href="<?= e(url('/admin/crm/' . $id . '/converter')) ?>"><?= icon('trophy', 18) ?> Converter em paciente</a>
</div>
<?php endif; ?>

<div class="lead-grid m-more-wrap<?= ($lost || isset($_GET['perder'])) ? ' is-open' : '' ?>">
    <div class="lead-main">
        <?php if (!$won): ?>
        <section class="panel m-more-wrap2" id="contato">
            <h3><?= $inLostBoard ? 'Registrar contato (Perdidos)' : 'Registrar contato' ?></h3>
            <?php if ($lost && !$elig): ?><?php ob_start(); ?>Este lead está como "Não contatar": se ele mesmo escreveu, o contato fica registrado, sem novo lembrete.<?php echo m_note(ob_get_clean()); ?><?php endif; ?>
            <?php if ($inBase): ?><?php ob_start(); ?>Os contatos deste lead já terminaram (ele segue na Base para conversão): o contato fica registrado na linha do tempo, sem mudar nada. Para voltar a procurá-lo, use "Voltar para o quadro Perdidos".<?php echo m_note(ob_get_clean()); ?><?php endif; ?>
            <?php if ($inLostBoard): ?>
            <?php ob_start(); ?>Contato dos <strong><?= (int) $rec['days'] ?> dias</strong>. Depois de salvar, o próximo contato fica marcado sozinho para <?= e(isset($recDays[$rec['attempt']]) ? ($recDays[$rec['attempt']] - $recDays[$rec['attempt'] - 1]) . ' dias depois de hoje' : 'nenhuma data: este é o último, e os contatos terminam') ?>.<?php echo m_note(ob_get_clean()); ?>
            <form method="post" action="<?= e(url('/admin/crm/' . $id . '/perdido-contato')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="back" value="<?= e(!empty($from) ? $from['to'] : '/admin/crm/' . $id) ?>">
                <fieldset class="dlg-field">
                    <legend>Conseguiu falar com o lead?</legend>
                    <label class="checkbox mb"><input type="radio" name="spoke" value="1" required><span>Consegui falar</span></label>
                    <label class="checkbox mb"><input type="radio" name="spoke" value="0"><span>Não consegui</span></label>
                </fieldset>
                <div class="form-grid lc-grid">
                    <div class="field full"><label for="p_note">Observação (opcional)</label>
                        <textarea class="input u-minh-80" id="p_note" name="note" maxlength="300" placeholder="Ex.: pediu para falar de novo no mês que vem"></textarea></div>
                    <div class="field"><label for="p_temp">Temperatura (opcional)</label>
                        <select id="p_temp" name="temperature"><option value="">Manter como está (<?= e(mb_strtolower(Leads::TEMPS[$lead['temperature']] ?? '')) ?>)</option>
                            <?php foreach (Leads::TEMPS as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-actions"><button class="btn" type="submit">Salvar contato</button></div>
            </form>
            <?php else: ?>
            <?php if ($chase): ?><?php ob_start(); ?>Nesta etapa o <strong>Resultado</strong> do contato é obrigatório e faz a conta das cobranças: <strong>Sem resposta</strong> soma 1; <strong>Conversamos</strong> e <strong>Pediu para retornar depois</strong> zeram; <strong>Enviei informações</strong> não muda. Agora: <strong><?= e($chase['text']) ?></strong><?= $chase['days'] > 0 ? ' · ' . (int) $chase['days'] . ($chase['days'] === 1 ? ' dia' : ' dias') . ' nesta etapa' : '' ?>.<?= $chase['due'] ? ' <span class="chase-warn">' . e($chase['hint']) . '</span>' : '' ?><?php echo m_note(ob_get_clean()); ?><?php endif; ?>
            <form method="post" action="<?= e(url('/admin/crm/' . $id . '/contato')) ?>"<?= !empty($chasePlan) ? ' data-chase-plan="' . e(json_encode($chasePlan, JSON_UNESCAPED_UNICODE)) . '" data-stage-current="' . (int) $lead['stage_id'] . '"' : '' ?>>
                <?= csrf_field() ?>
                <div class="form-grid lc-grid">
                    <div class="field full m-only"><?= m_more_btn('Outro dia ou hora', 'Esconder dia e hora') ?></div>
                    <div class="field m-sec2"><label for="happened_date">Quando</label>
                        <div class="row u-gap-8"><input class="input" type="date" id="happened_date" name="happened_date" max="<?= e(today()) ?>" value="<?= e(old('happened_date', today())) ?>">
                            <input class="input" type="time" id="happened_time" name="happened_time" aria-label="Hora" value="<?= e(old('happened_time', date('H:i'))) ?>"></div></div>
                    <div class="field"><label for="c_result">Resultado</label>
                        <select id="c_result" name="result"<?= !empty($chasePlan) ? ' required' : '' ?>><option value=""><?= !empty($chasePlan) ? 'Escolha o resultado…' : 'Não informado' ?></option>
                            <?php foreach (Leads::RESULTS as $k => $label): ?><option value="<?= e($k) ?>"<?= old('result') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
                        <?php if (!empty($chasePlan)): ?><p class="hint" data-chase-hint aria-live="polite"></p><?php endif; ?></div>
                    <?php if ($open): ?>
                    <div class="field"><label for="c_stage">Etapa depois deste contato</label>
                        <select id="c_stage" name="stage_id">
                            <?php $sSel = old('stage_id', (string) $lead['stage_id']); foreach ($stages as $st): ?><option value="<?= (int) $st['id'] ?>"<?= $sSel === (string) $st['id'] ? ' selected' : '' ?>><?= e($st['name']) ?></option><?php endforeach; ?></select></div>
                    <?php endif; ?>
                    <div class="field full"><label for="summary">Resumo do contato</label>
                        <textarea class="input u-minh-80" id="summary" name="summary" maxlength="600" placeholder="O que foi conversado ou combinado?" required><?= e(old('summary')) ?></textarea></div>
                </div>
                <?php if ($dnc): ?>
                    <p class="hint">Lead marcado como "Não contatar": não dá para agendar novo retorno.</p>
                <?php elseif ($lost): ?>
                    <p class="hint">Lead perdido com os contatos concluídos: o contato só fica registrado na linha do tempo, sem novo lembrete.</p>
                <?php else: ?>
                <fieldset class="next-box">
                    <legend data-next-legend>Próximo retorno</legend>
                    <div class="form-grid lc-grid">
                        <div class="field"><label for="next_days">Em quantos dias?</label>
                            <input class="input" type="number" id="next_days" name="next_days" min="0" max="365" value="<?= e(old('next_days', !empty($chasePlan) ? (string) ($chaseSug['days'] ?? '') : (string) $suggest)) ?>" inputmode="numeric">
                            <?php if (!empty($chasePlan)): ?>
                            <p class="hint">Sugestão das cobranças: <?= $chaseSug ? (int) $chaseSug['step'] . ' ' . ($chaseSug['step'] === 1 ? 'dia' : 'dias') . ' depois da ' . ($chaseSug['agreed'] ? 'data combinada' : 'proposta') . ' (' . e(fmt_date($chaseSug['date'])) . ')' : 'não há mais cobrança sugerida: é hora de decidir' ?>. Escolher o Resultado ajusta o número. Apague-o para não agendar.</p>
                            <?php else: ?>
                            <p class="hint">Sugestão pela temperatura (<?= e(mb_strtolower(Leads::TEMPS[$lead['temperature']] ?? '')) ?>): <?= (int) $suggest ?> <?= $suggest === 1 ? 'dia' : 'dias' ?>. Apague o número para não agendar.</p>
                            <?php endif; ?></div>
                        <div class="field"><label for="next_date">…ou escolha a data</label><input class="input" type="date" id="next_date" name="next_date" min="<?= e(today()) ?>" value="<?= e(old('next_date')) ?>">
                            <p class="hint">Se preencher a data, ela vale no lugar dos dias.</p></div>
                        <div class="field"><label for="next_type">Tipo de ação</label>
                            <select id="next_type" name="next_type"><?php $ntSel = old('next_type', 'followup'); foreach (Leads::ACTIONS as $k => $label): ?><option value="<?= e($k) ?>"<?= $ntSel === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
                    </div>
                </fieldset>
                <?php endif; ?>
                <div class="form-actions"><button class="btn" type="submit">Salvar contato</button></div>
            </form>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <?php if ($canSchedule): ?>
        <section class="panel" id="retorno">
            <h3><?= $lost ? 'Remarcar o próximo contato' : 'Agendar follow-up' ?></h3>
            <?php if ($dnc): ?>
                <p class="hint">Lead marcado como "Não contatar": não dá para agendar retorno. Libere o contato em "Contato" para voltar a agendar.</p>
                <?php if ($curNext): ?><p class="small muted">Retorno atual: <?= e(fmt_date($curNext)) ?>.</p><?php endif; ?>
            <?php else: ?>
            <?php ob_start(); ?>Marca o próximo retorno <strong>sem registrar um contato</strong>: escolha em quantos dias (ou a data).
                <?php if ($curNext): ?>Retorno atual: <strong><?= e(fmt_date($curNext)) ?></strong><?= $nextAct !== '' ? ' · ' . e($nextAct) : '' ?>.<?php endif; ?><?php echo m_note(ob_get_clean()); ?>
            <form method="post" action="<?= e(url('/admin/crm/' . $id . '/retorno')) ?>">
                <?= csrf_field() ?>
                <div class="form-grid lc-grid">
                    <div class="field"><label for="f_days">Em quantos dias?</label>
                        <input class="input" type="number" id="f_days" name="next_days" min="0" max="365" inputmode="numeric" value="<?= e(old('next_days', $curNext ? '' : (string) (!empty($chaseSug) ? $chaseSug['days'] : $suggest))) ?>">
                        <p class="hint"><?= $curNext ? 'Deixe em branco (e sem data) para manter ' . e(fmt_date($curNext)) . ' e só trocar a ação.' : (!empty($chaseSug) ? 'Sugestão das cobranças: ' . (int) $chaseSug['step'] . ($chaseSug['step'] === 1 ? ' dia' : ' dias') . ' depois da ' . ($chaseSug['agreed'] ? 'data combinada' : 'proposta') . ' (' . e(fmt_date($chaseSug['date'])) . ').' : 'Sugestão pela temperatura: ' . (int) $suggest . ($suggest === 1 ? ' dia' : ' dias') . '.') ?><?= $curNext && !empty($chaseSug) ? ' Próxima cobrança sugerida: ' . e(fmt_date($chaseSug['date'])) . '.' : '' ?></p></div>
                    <div class="field"><label for="f_date">…ou escolha a data</label><input class="input" type="date" id="f_date" name="next_date" min="<?= e(today()) ?>" value="<?= e(old('next_date')) ?>">
                        <p class="hint">Se preencher a data, ela vale no lugar dos dias.</p></div>
                    <div class="field"><label for="f_type">Tipo de ação</label>
                        <select id="f_type" name="next_type"><?php $ftSel = old('next_type', $lead['next_type'] ?: 'followup'); foreach (Leads::ACTIONS as $k => $label): ?><option value="<?= e($k) ?>"<?= $ftSel === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
                    <div class="field full"><label for="f_note">Observação (opcional)</label><input class="input" id="f_note" name="note" maxlength="600" value="<?= e(old('note')) ?>" placeholder="Ex.: pediu para falar depois do treino"></div>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit"><?= $curNext ? 'Salvar retorno' : 'Agendar retorno' ?></button>
                    <?php if ($curNext): ?><button class="btn btn-ghost" type="submit" name="clear" value="1" formnovalidate>Remover retorno</button><?php endif; ?>
                </div>
            </form>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <section class="panel" id="linha-do-tempo">
            <h3>Linha do tempo</h3>
            <?php ob_start(); ?>Tudo o que aconteceu com este lead. Os registros não podem ser editados nem apagados: se algo estiver errado, registre um novo contato corrigindo.<?php echo m_note(ob_get_clean()); ?>
            <ol class="tl">
            <?php foreach ($events as $ei => $e): [$ic, $title] = $kinds[$e['kind']] ?? ['list', 'Registro'];
                if ($e['kind'] === 'contact' && $e['channel'] && isset(Leads::CHANNELS[$e['channel']])) { $title = 'Contato · ' . Leads::CHANNELS[$e['channel']]; } ?>
                <li class="tl-item tl-<?= e($e['kind']) ?><?= $ei >= 3 ? ' m-sec' : '' ?>">
                    <span class="tl-dot" aria-hidden="true"><?= icon($ic, 16) ?></span>
                    <div class="tl-body">
                        <div class="tl-head"><strong><?= e($title) ?></strong>
                            <span class="small muted"><?= e(fmt_datetime($e['happened_at'])) ?><?= $e['by_name'] ? ' · ' . e($e['by_name']) : '' ?><?= $e['source'] !== 'manual' ? ' · ' . e($e['source']) : '' ?></span></div>
                        <?php if ($e['kind'] === 'stage' || $e['kind'] === 'temperature' || $e['kind'] === 'assign'): ?>
                            <p><?= e($e['from_value'] ?? '') ?> <span aria-hidden="true">→</span><span class="sr-only">para</span> <strong><?= e($e['to_value'] ?? '') ?></strong></p>
                        <?php else: ?>
                            <?php if ($e['summary']): ?><p><?= nl2br(e($e['summary'])) ?></p><?php endif; ?>
                        <?php endif; ?>
                        <?php if ($e['kind'] === 'created' && $e['to_value']): ?><p class="small muted">Etapa inicial: <?= e($e['to_value']) ?></p><?php endif; ?>
                        <?php if ($e['result'] && isset(Leads::RESULTS[$e['result']])): ?><span class="tag"><?= e(Leads::RESULTS[$e['result']]) ?></span><?php endif; ?>
                        <?php if ($e['notes']): ?><p class="small muted"><?= nl2br(e($e['notes'])) ?></p><?php endif; ?>
                        <?php if ($e['next_action']): ?><p class="small tl-next">Próxima ação: <strong><?= e($e['next_action']) ?></strong></p><?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
            </ol>
        </section>
    </div>

    <aside class="lead-side">
        <section class="panel">
            <h3>Situação</h3>
            <?php if ($won): ?>
            <p class="lead-next-lbl">Situação</p>
            <p class="lead-fu"><span class="st st-ok">Virou paciente</span></p>
            <p class="small muted u-m-0">Em <?= e(fmt_datetime($lead['converted_at'])) ?>. O acompanhamento agora é feito na ficha do paciente.</p>
            <?php else: ?>
            <p class="lead-next-lbl"><?= $lost ? 'Quadro Perdidos' : 'Follow-up' ?></p>
            <?php $recCls = ['ready' => 'fu-today', 'waiting' => 'fu-scheduled', 'unscheduled' => 'fu-none', 'done' => 'fu-dnc', 'dnc' => 'fu-dnc']; ?>
            <p class="lead-fu"><?php if ($fu['state'] === 'dnc'): ?><span class="st st-off">Não contatar</span><?php elseif ($lost): ?><span class="fu fu-big <?= e($recCls[$rec['key']] ?? 'fu-none') ?>"><?= e($rec['label']) ?></span><?php else: ?><span class="fu fu-big fu-<?= e($fu['state']) ?>"><?= e($fu['label']) ?></span><?php endif; ?></p>
            <?php if ($lost && in_array($rec['key'], ['ready', 'waiting'], true) && $lead['next_on']): ?>
                <p class="lead-fu-line"><strong class="nx nx-<?= e($rec['key'] === 'ready' ? 'today' : $fu['cls']) ?>"><?= e($rec['key'] === 'ready' && $fu['state'] !== 'today' ? 'pronto desde ' . substr(fmt_date($lead['next_on']), 0, 5) : $fu['text']) ?></strong> <span class="muted">· <?= e(fmt_date($lead['next_on'])) ?></span></p>
                <p class="small muted u-m-0">Contato dos <?= (int) $rec['days'] ?> dias</p>
            <?php elseif ($lost): ?>
                <p class="muted small u-m-0"><?= $rec['key'] === 'done' ? 'Este lead já passou por todos os contatos e segue na Base para conversão. Use "Voltar para o quadro Perdidos" se quiser voltar a procurar.' : ($rec['key'] === 'unscheduled' ? 'Ainda não há contato programado. Use "Voltar para o quadro Perdidos".' : 'Está como "Não contatar": fora do quadro Perdidos e da Base para conversão.') ?></p>
            <?php elseif (in_array($fu['state'], ['late', 'today', 'scheduled'], true)): ?>
                <p class="lead-fu-line"><strong class="nx nx-<?= e($fu['cls']) ?>"><?= e($fu['text']) ?></strong> <span class="muted">· <?= e(fmt_date($lead['next_on'])) ?></span></p>
                <p class="small muted u-m-0">Ação: <?= $nextAct !== '' ? e($nextAct) : 'retomar contato' ?></p>
            <?php elseif ($fu['state'] === 'none'): ?>
                <p class="muted small u-m-0">Nenhum retorno marcado. Registre um contato ou use "Agendar follow-up" para definir o próximo.</p>
            <?php else: ?>
                <p class="muted small u-m-0">Novos retornos ficam bloqueados enquanto o lead estiver como "Não contatar".</p>
            <?php endif; ?>
            <?php endif; ?>
            <?php if ($chase): ?>
            <p class="chase-line u-m-8-0-0"><span class="chase<?= $chase['due'] ? ' chase-due' : '' ?>"><?= e($chase['text']) ?></span></p>
            <?php if ($chase['due']): ?><p class="small chase-warn u-m-6-0-0"><?= e($chase['hint']) ?> <a href="<?= e(url('/admin/crm/' . $id . '?perder=1#perder')) ?>">Marcar como Perdeu</a> ou <a href="<?= e(url('/admin/crm/' . $id . '/converter')) ?>">Converter em paciente</a>.</p><?php endif; ?>
            <?php endif; ?>
            <p class="small muted u-m-8-0-0">Último contato: <?= $lead['last_contact_at'] ? e(fmt_datetime($lead['last_contact_at'])) . ' (' . e(Leads::agoText($lead['last_contact_at'])) . ')' : 'nenhum ainda' ?></p>

            <?php if ($open): ?>
            <form class="side-form" method="post" action="<?= e(url('/admin/crm/' . $id . '/etapa')) ?>">
                <?= csrf_field() ?>
                <label for="s_stage">Etapa do funil</label>
                <div class="row u-gap-8">
                    <select id="s_stage" name="stage_id"><?php foreach ($stages as $st): ?><option value="<?= (int) $st['id'] ?>"<?= (int) $st['id'] === (int) $lead['stage_id'] ? ' selected' : '' ?>><?= e($st['name']) ?></option><?php endforeach; ?></select>
                    <button class="btn btn-ghost btn-sm" type="submit">Mover</button>
                </div>
            </form>
            <form class="side-form" method="post" action="<?= e(url('/admin/crm/' . $id . '/temperatura')) ?>">
                <?= csrf_field() ?>
                <label for="s_temp">Temperatura</label>
                <div class="row u-gap-8">
                    <select id="s_temp" name="temperature"><?php foreach (Leads::TEMPS as $k => $label): ?><option value="<?= e($k) ?>"<?= $lead['temperature'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
                    <button class="btn btn-ghost btn-sm" type="submit">Atualizar</button>
                </div>
            </form>
            <?php endif; ?>
        </section>

        <section class="panel m-sec">
            <h3>Dados</h3>
            <dl class="dl">
                <dt>WhatsApp</dt><dd><?= $lead['phone'] ? e($lead['phone']) : '<span class="muted">-</span>' ?><?php if ($noDdd): ?> <span class="st st-warn" title="Sem o DDD o botão do WhatsApp não funciona. Use Editar dados e escreva o número completo.">sem DDD</span><?php endif; ?></dd>
                <dt>E-mail</dt><dd><?= $lead['email'] ? e($lead['email']) : '<span class="muted">-</span>' ?></dd>
                <dt>Instagram</dt><dd><?= $lead['instagram'] ? '<a href="' . e(\App\Services\PersonalData::instagramUrl($lead['instagram'])) . '" target="_blank" rel="noopener">@' . e($lead['instagram']) . '</a>' : '<span class="muted">-</span>' ?></dd>
                <dt>Objetivo</dt><dd><?= $lead['goal'] ? e($lead['goal']) : '<span class="muted">-</span>' ?></dd>
                <dt>Origem</dt><dd><?= $lead['source_name'] ? e($lead['source_name']) : '<span class="muted">-</span>' ?></dd>
                <?php if ($lead['referred_by']): ?><dt>Indicado por</dt><dd><a href="<?= e(url('/admin/pacientes/' . (int) $lead['referred_by'])) ?>"><?= e((string) $lead['referred_name']) ?></a></dd><?php endif; ?>
                <dt>Cadastrado por</dt><dd><?= $lead['created_name'] ? e($lead['created_name']) : '<span class="muted">-</span>' ?></dd>
            </dl>
            <?php if ($lead['notes']): ?><p class="small u-m-10-0-0"><strong>Observações:</strong> <?= nl2br(e($lead['notes'])) ?></p><?php endif; ?>
        </section>

        <?php if (!$won): ?>
        <section class="panel m-sec">
            <h3>Contato</h3>
            <form method="post" action="<?= e(url('/admin/crm/' . $id . '/nao-contatar')) ?>" class="side-form first"<?= $dnc ? '' : ' data-confirm="Marcar como Não contatar? O retorno agendado será cancelado e este lead sai do follow-up."' ?>>
                <?= csrf_field() ?>
                <?php if ($dnc): ?><button class="btn btn-ghost btn-sm" type="submit">Liberar contato novamente</button>
                <?php else: ?><input type="hidden" name="on" value="1"><button class="btn btn-ghost btn-sm" type="submit">Marcar como "Não contatar"</button><?php endif; ?>
            </form>
        </section>
        <?php endif; ?>

        <?php if ($open): ?>
        <section class="panel m-sec" id="perder">
            <h3>Marcar como Perdeu</h3>
            <details class="lead-more"<?= isset($_GET['perder']) ? ' open' : '' ?>>
                <summary>Registrar a perda deste lead</summary>
                <form method="post" action="<?= e(url('/admin/crm/' . $id . '/perder')) ?>" class="side-form first u-pt-8">
                    <?= csrf_field() ?>
                    <p class="muted small u-m-0-0-8">O lead sai das oportunidades abertas e vai para o quadro Perdidos: contato aos <?= e(implode(', ', $recDays)) ?> dias. Ele também já entra na Base para conversão (lista para campanhas). Dá para reabrir depois.</p>
                    <label for="l_reason">Motivo da perda</label>
                    <select class="u-w-100pct u-mb-8" id="l_reason" name="reason_id" required>
                        <option value="">Escolha o motivo…</option>
                        <?php foreach ($reasons as $rs): ?><option value="<?= (int) $rs['id'] ?>"><?= e($rs['name']) ?></option><?php endforeach; ?>
                    </select>
                    <label for="l_note">Observação (opcional)</label>
                    <input class="input u-mb-8" id="l_note" name="note" maxlength="300">
                    <?php if ($dnc): ?><p class="small muted">Está como "Não contatar": não entra no quadro Perdidos.</p><?php endif; ?>
                    <button class="btn btn-ghost btn-sm" type="submit">Marcar como Perdeu</button>
                </form>
            </details>
        </section>
        <?php endif; ?>

        <?php if ($lost): ?>
        <section class="panel m-sec" id="reabrir">
            <h3>Reabrir lead</h3>
            <form method="post" action="<?= e(url('/admin/crm/' . $id . '/reabrir')) ?>" class="side-form first">
                <?= csrf_field() ?>
                <p class="muted small u-m-0-0-8">Ele voltou a se interessar? O lead volta para as oportunidades abertas, na etapa escolhida, com retorno para hoje.</p>
                <label for="r_stage">Voltar na etapa</label>
                <select class="u-w-100pct u-mb-8" id="r_stage" name="stage_id" required>
                    <?php foreach ($openStages as $st): ?><option value="<?= (int) $st['id'] ?>"><?= e($st['name']) ?></option><?php endforeach; ?>
                </select>
                <label for="r_note">Observação (opcional)</label>
                <input class="input u-mb-8" id="r_note" name="note" maxlength="300" placeholder="Ex.: pediu proposta de novo">
                <button class="btn btn-ghost btn-sm" type="submit">Reabrir lead</button>
            </form>
        </section>
        <?php endif; ?>

        <section class="panel m-sec">
            <h3>Privacidade (LGPD)</h3>
            <form method="post" action="<?= e(url('/admin/crm/' . $id . '/excluir')) ?>" data-confirm="Excluir DEFINITIVAMENTE este lead e toda a linha do tempo? Não dá para desfazer.">
                <?= csrf_field() ?>
                <p class="muted small u-mt-0">Pedido de exclusão feito pela própria pessoa: apaga o lead e toda a linha do tempo dele. Fica só o registro na Auditoria.</p>
                <label class="checkbox small mb"><input type="checkbox" name="confirm" value="1" required><span>Entendo que não dá para desfazer.</span></label>
                <button class="btn btn-ghost btn-danger btn-sm" type="submit">Excluir lead e histórico</button>
            </form>
        </section>
    </aside>
    <?= m_more_btn('Mais detalhes do lead', 'Menos detalhes', $lost || isset($_GET['perder'])) ?>
</div>
