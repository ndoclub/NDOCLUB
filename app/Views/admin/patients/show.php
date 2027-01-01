<?php
$id = (int) $p['id'];
$athleteOn = $athlete && (int) $athlete['is_athlete'] === 1;
$athleteNames = [];
if ($athleteOn) {
    foreach ($sportChoices as $sc) {
        if (in_array((int) $sc['id'], $athleteSportIds, true)) { $athleteNames[] = $sc['name']; }
    }
}
$daysToEvent = ($athleteOn && $athlete['competes'] && $athlete['event_date']) ? days_until($athlete['event_date']) : null;
$waWelcome = $welcome ? wa_phone_url($p['phone'], $welcome) : null;
$weekdays = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];
$tabsDef = \App\Controllers\Admin\PatientController::abas();
$lateTotal = 0;
foreach ($payments as $pay0) { $lateTotal += (int) $pay0['late_count']; }
// Usados no formulário de renovar (aba Plano e financeiro)
$sugAmount = $suggest['amount'];
$sugCur = $suggest['currency'];
$defMethod = array_key_exists($lastMethod, \App\Services\Payments::methods()) ? $lastMethod : 'pix';
$defDue = $defMethod === 'cartao' ? date('Y-m-d', strtotime('+30 day')) : today();
?>
<div class="page-head">
    <div class="row">
        <?= avatar($p, 56) ?>
        <div>
            <h2 class="u-fs-22"><?= e($p['name']) ?></h2>
            <div class="row wrap u-gap-8 u-mt-6">
                <span class="tag<?= $planStatus['tag'] ? ' ' . e($planStatus['tag']) : '' ?>"><?= e($planStatus['label']) ?></span>
                <?php if ($p['status'] !== 'inactive') { partial('seal', ['renew' => $renew]); } ?>
                <?php foreach ($athleteNames as $sn): ?><span class="sport"><?= e($sn) ?></span><?php endforeach; ?>
                <?php if ($planRow): ?><span class="tag"><?= $consSummary['quota'] !== null ? (int) $consSummary['done'] . ' de ' . (int) $consSummary['quota'] . ' consultas feitas' : (int) $consSummary['done'] . ' consultas feitas' ?></span><?php endif; ?>
                <?php $sinceH = !empty($p['joined_on']) ? (string) $p['joined_on'] : (string) ($p['created_at'] ?? ''); if ($sinceH !== ''): ?><span class="tag" title="Paciente desde">Desde <?= e(fmt_date(substr($sinceH, 0, 10))) ?></span><?php endif; ?>
                <?php if ($respName): ?><span class="tag">Responsável: <?= e($respName) ?></span><?php endif; ?>
                <?php if (!empty($p['instagram'])): ?><a class="tag" href="<?= e(\App\Services\PersonalData::instagramUrl((string) $p['instagram'])) ?>" target="_blank" rel="noopener noreferrer" title="Abrir o Instagram do paciente">@<?= e($p['instagram']) ?></a><?php endif; ?>
                <?php if ($planRow): ?><span class="tag"><?= e($planRow['name']) ?><?= $priceInfo['amount'] !== null ? ' · ' . e(money($priceInfo['amount'], 2, $priceInfo['currency'])) . ($priceInfo['source'] === 'manual' ? ' (combinado)' : ($priceInfo['source'] === 'reajuste' ? ' (mantido até renovar)' : '')) : ' · sem valor' ?></span><?php endif; ?>
            </div>
        </div>
    </div>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/pacientes')) ?>">Voltar à lista</a>
</div>

<?php if ($welcome): ?>
<div class="panel">
    <h3>Mensagem de boas-vindas (aparece só agora)</h3>
    <div class="copy-box" id="welcome"><?= e($welcome) ?></div>
    <div class="form-actions u-mt-0">
        <button class="btn btn-sm" type="button" data-copy="#welcome">Copiar mensagem</button>
        <?php if ($waWelcome): ?><a class="btn btn-ghost btn-sm" href="<?= e($waWelcome) ?>" target="_blank" rel="noopener">Enviar pelo WhatsApp</a><?php endif; ?>
    </div>
    <p class="hint">A senha provisória não fica salva em lugar nenhum e não será mostrada de novo.</p>
</div>
<?php endif; ?>

<nav class="tabs scroll" aria-label="Abas da ficha do paciente">
    <?php foreach ($tabsDef as $tk => $tl): ?>
        <a href="<?= e(url(\App\Controllers\Admin\PatientController::ficha($id, $tk))) ?>"<?= $aba === $tk ? ' aria-current="page"' : '' ?>><?= e($tl) ?><?php if ($tk === 'plano' && $lateTotal > 0): ?> <b class="tab-n" title="Parcelas atrasadas"><?= (int) $lateTotal ?></b><?php endif; ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($aba === 'resumo'):
    $sinceRaw = !empty($p['joined_on']) ? (string) $p['joined_on'] : (string) ($p['created_at'] ?? '');
    $since = $sinceRaw !== '' ? substr($sinceRaw, 0, 10) : null;
    $dash = '<span class="muted">-</span>';
    $addrParts = array_filter([
        trim((string) ($p['addr_street'] ?? '') . ((string) ($p['addr_number'] ?? '') !== '' ? ', ' . $p['addr_number'] : '') . ((string) ($p['addr_complement'] ?? '') !== '' ? ' - ' . $p['addr_complement'] : '')),
        (string) ($p['addr_district'] ?? ''),
        trim((string) ($p['addr_city'] ?? '') . ((string) ($p['addr_state'] ?? '') !== '' ? '/' . $p['addr_state'] : '')),
        \App\Services\PersonalData::fmtZip($p['addr_zip'] ?? ''),
        (string) ($p['addr_country'] ?? ''),
    ], fn($x) => trim((string) $x) !== '');
?>
<div class="cols">
<div>
    <section class="panel" id="dados">
        <div class="row-between"><h3 class="u-m-0">Dados do paciente</h3>
            <a class="btn btn-sm" href="<?= e(url('/admin/pacientes/' . $id . '/editar')) ?>"><?= icon('pencil', 16) ?> Editar dados</a></div>
        <dl class="dl u-mt-14">
            <dt>Nome</dt><dd><?= e($p['name']) ?></dd>
            <dt>E-mail</dt><dd><?= e($p['email']) ?></dd>
            <dt>WhatsApp</dt><dd><?php if (!empty($p['phone'])): $waU = wa_phone_url($p['phone'], ''); ?><?= e($p['phone']) ?><?= $waU ? ' · <a href="' . e($waU) . '" target="_blank" rel="noopener">abrir WhatsApp</a>' : '' ?><?php else: ?><?= $dash ?><?php endif; ?></dd>
            <dt>Nascimento</dt><dd><?= !empty($p['birth_date']) ? e(fmt_date(substr((string) $p['birth_date'], 0, 10))) : $dash ?></dd>
            <dt>Objetivo</dt><dd><?= !empty($p['goal']) ? e($p['goal']) : $dash ?></dd>
            <dt>Sexo</dt><dd><?= !empty($p['sex']) ? e(\App\Services\PersonalData::sexLabel($p['sex'])) : $dash ?></dd>
            <dt>CPF</dt><dd><?= !empty($p['cpf']) ? e(\App\Services\PersonalData::fmtCpf($p['cpf'])) : $dash ?></dd>
            <dt>Instagram</dt><dd><?= !empty($p['instagram']) ? '<a href="' . e(\App\Services\PersonalData::instagramUrl((string) $p['instagram'])) . '" target="_blank" rel="noopener noreferrer">@' . e($p['instagram']) . '</a>' : $dash ?></dd>
            <dt>Endereço</dt><dd><?= $addrParts ? e(implode(' · ', $addrParts)) : $dash ?></dd>
            <dt>Mensagens</dt><dd><?= !empty($p['msg_optin']) ? 'Autorizou receber mensagens' . (!empty($p['msg_optin_at']) ? ' (em ' . e(fmt_date(substr((string) $p['msg_optin_at'], 0, 10))) . ')' : '') : '<span class="muted">Não autorizou</span>' ?></dd>
        </dl>
    </section>
    <section class="panel">
        <h3>Plano e acompanhamento</h3>
        <dl class="dl">
            <dt>Paciente desde</dt><dd><strong><?= $since ? e(fmt_date($since)) : $dash ?></strong><?php if ($since): $mAgo = (int) floor((strtotime(today()) - strtotime($since)) / 86400 / 30.4375); ?> <span class="muted small">(<?= $mAgo < 1 ? 'menos de 1 mês' : ($mAgo === 1 ? '1 mês' : $mAgo . ' meses') ?>)</span><?php endif; ?></dd>
            <dt>Plano</dt><dd><?= $planRow ? e($planRow['name']) . ' <span class="muted small">· ' . (int) $planRow['duration_days'] . ' dias</span>' : $dash ?></dd>
            <dt>Valor</dt><dd><?= $priceInfo['amount'] !== null ? e(money($priceInfo['amount'], 2, $priceInfo['currency'])) . ($priceInfo['source'] === 'manual' ? ' <span class="muted small">(combinado)</span>' : ($priceInfo['source'] === 'reajuste' ? ' <span class="muted small">(mantido até renovar)</span>' : '')) : $dash ?></dd>
            <dt>Vence em</dt><dd><?php if (!empty($p['renewal_date'])): ?><?= e(fmt_date(substr((string) $p['renewal_date'], 0, 10))) ?><?php if ($p['status'] !== 'inactive'): ?> <span class="muted small">(<?= e($renew['label']) ?>)</span><?php endif; ?><?php else: ?><?= $dash ?><?php endif; ?></dd>
            <dt>Responsável</dt><dd><?= $respName ? e($respName) : $dash ?></dd>
            <?php if (patient_app_on()): ?><dt>Acesso ao app</dt><dd><?= $p['status'] === 'active' ? 'Ativo' : 'Desativado (não consegue entrar)' ?></dd><?php endif; ?>
        </dl>
    </section>
</div>
<div>
    <section class="panel">
        <h3>Perfil esportivo</h3>
        <?php if ($athleteOn): ?>
            <dl class="dl">
                <dt>Modalidades</dt><dd><?= $athleteNames ? e(implode(', ', $athleteNames)) : $dash ?></dd>
                <dt>Assessoria</dt><dd><?= !empty($athlete['has_coach']) ? e($athlete['coach_name'] ?: 'Sim') : 'Não tem' ?></dd>
                <dt>Provas</dt><dd><?php if (empty($athlete['competes'])): ?>Não compete<?php elseif (!empty($athlete['event_name']) || !empty($athlete['event_date'])): ?><?= e($athlete['event_name'] ?: 'Sem nome') ?><?= !empty($athlete['event_date']) ? ' · ' . e(fmt_date($athlete['event_date'])) . ($daysToEvent !== null && $daysToEvent >= 0 ? ' (em ' . (int) $daysToEvent . ' d)' : ' (já passou)') : '' ?><?php else: ?>Compete, sem prova cadastrada<?php endif; ?></dd>
            </dl>
        <?php else: ?>
            <p class="muted small u-m-0">Não é atleta. Para cadastrar modalidades, assessoria ou provas, use <a href="<?= e(url('/admin/pacientes/' . $id . '/editar')) ?>">Editar dados</a>.</p>
        <?php endif; ?>
    </section>
    <?php if (patient_app_on()): ?>
    <section class="panel">
        <h3>Consentimento</h3>
        <p class="hint u-m-0">Termo de consentimento: <?= $p['consent_at'] ? 'aceito em ' . e(fmt_datetime($p['consent_at'])) . ' (versão ' . e($p['consent_version']) . ')' : 'ainda não aceito' ?>.</p>
    </section>
    <?php endif; ?>
</div>
</div>

<?php elseif ($aba === 'plano'): ?>
    <div class="panel">
        <h3>Pagamentos</h3>
        <p class="muted small">Cada pagamento tem as parcelas (recebíveis). Cartão em reais cai sozinho no vencimento; Pix e as outras formas você confere e clica em "Recebi" (dá para anexar o comprovante). Só o admin vê.</p>
        <?php $backHere = \App\Controllers\Admin\PatientController::ficha($id, 'plano'); ?>
        <?php if (!$payments): ?>
            <p class="muted small u-m-0-0-12">Nenhum pagamento registrado ainda.</p>
        <?php endif; ?>
        <?php foreach ($payments as $pay): ?>
            <details class="pay"<?= $pay['late_count'] > 0 ? ' open' : '' ?>>
                <summary>
                    <strong class="num"><?= e(money((float) $pay['total'], 2, $pay['currency'])) ?></strong>
                    <span class="muted small"><?= e(\App\Services\Payments::methodText($pay['method'], (int) $pay['installments'])) ?><?= !empty($pay['card_brand']) ? ' · ' . e(\App\Services\Payments::brandLabel($pay['card_brand'])) : '' ?><?= (float) $pay['fee_pct'] > 0 ? ' · taxa ' . e(rtrim(rtrim(number_format((float) $pay['fee_pct'], 2, ',', ''), '0'), ',')) . '%' : '' ?> · vendido em <?= e(fmt_date($pay['sold_on'])) ?><?= !empty($pay['plan_name']) ? ' · ' . e($pay['plan_name']) : '' ?></span>
                    <span class="tag<?= $pay['received_count'] === (int) $pay['installments'] ? ' ok' : '' ?>"><?= (int) $pay['received_count'] ?>/<?= (int) $pay['installments'] ?> <?= $pay['received_count'] === 1 ? 'recebida' : 'recebidas' ?></span>
                    <?php if ($pay['late_count'] > 0): ?><span class="tag bad"><?= (int) $pay['late_count'] ?> <?= $pay['late_count'] === 1 ? 'atrasada' : 'atrasadas' ?></span><?php endif; ?>
                    <?php if ($pay['canceled_count'] > 0): ?><span class="tag"><?= (int) $pay['canceled_count'] ?> <?= $pay['canceled_count'] === 1 ? 'cancelada' : 'canceladas' ?></span><?php endif; ?>
                </summary>
                <div class="tbl-wrap"><table class="tbl u-minw-0">
                    <thead><tr><th>Parcela</th><th>Vence</th><th class="r">Valor</th><th>Situação</th><th class="r">Ação</th></tr></thead>
                    <tbody>
                    <?php foreach ($pay['items'] as $it): ?>
                        <tr>
                            <td class="num"><?= (int) $it['number'] ?>/<?= (int) $pay['installments'] ?></td>
                            <td><?= e(fmt_date($it['due_on'])) ?></td>
                            <td class="r num"><?= e(money((float) $it['amount'], 2, $it['currency'])) ?><?= $it['fee'] > 0 ? '<br><span class="small muted">líquido ' . e(money((float) $it['net'])) . '</span>' : '' ?></td>
                            <td>
                                <span class="tag<?= $it['st']['tag'] !== '' ? ' ' . e($it['st']['tag']) : '' ?>"><?= e($it['st']['text']) ?></span>
                                <?php if ($it['status'] === 'received' && $it['currency'] !== 'BRL'): ?><br><span class="small muted"><?= $it['received_brl'] !== null ? 'Caiu ' . e(money((float) $it['received_brl'])) : 'falta informar o R$' ?></span><?php endif; ?>
                            </td>
                            <td class="r"><?php partial('installment-actions', ['i' => $it, 'back' => $backHere, 'showCancel' => true]); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            </details>
        <?php endforeach; ?>
    </div>

    <div class="panel" id="renovar">
        <h3>Renovar acompanhamento</h3>
        <p class="muted small">Escolha o plano: os dias vêm dele e são somados ao vencimento atual (ou a hoje, se já venceu). Com valor preenchido, também registra o pagamento e as parcelas em Financeiro. Para dar dias de cortesia sem cobrar, use o <a href="#bonus">mês bônus</a> logo abaixo.</p>
        <?php if (!$plans): ?>
            <p class="muted small">Nenhum plano cadastrado. <a href="<?= e(url('/admin/planos')) ?>">Cadastre os planos</a> para poder renovar.</p>
        <?php else: ?>
        <form method="post" action="<?= e(url('/admin/pacientes/' . $id . '/renovar')) ?>" data-confirm="Confirmar a renovação?" data-pay-form data-fees="<?= e(json_encode($fees ?: new stdClass())) ?>">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field"><label for="renew_plan">Plano da renovação</label>
                    <select id="renew_plan" name="plan_id" data-plan-select data-price-fill="#amount">
                        <?php foreach ($plans as $pl): $isCur = $planRow && (int) $pl['id'] === (int) $planRow['id']; ?>
                            <?php $optPrice = $isCur ? ($sugAmount !== null ? number_format((float) $sugAmount, 2, ',', '') : '') : ($pl['price'] !== null ? number_format((float) $pl['price'], 2, ',', '') : ''); ?>
                            <option value="<?= (int) $pl['id'] ?>" data-days="<?= (int) $pl['duration_days'] ?>" data-consults="<?php $cq = $isCur ? $consSummary['quota'] : $pl['consultations_included']; echo $cq !== null ? (int) $cq : ''; ?>" data-price="<?= e($optPrice) ?>"<?= $isCur || (!$planRow && $pl === $plans[0]) ? ' selected' : '' ?>><?= e($pl['name']) ?> · <?= (int) $pl['duration_days'] ?> dias<?= $isCur ? ' (plano atual)' : '' ?><?= !$pl['active'] ? ' (desativado)' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="hint">Se o paciente subiu ou trocou de plano, escolha o novo: o plano dele muda junto com a renovação.</p></div>
                <?php partial('consults-field', ['id' => 'renew_consults', 'value' => $consSummary['quota'] !== null ? (string) (int) $consSummary['quota'] : '', 'hint' => 'Quantas consultas o paciente contratou neste novo período. Vem preenchido com as consultas atuais (ou com o padrão do plano, se você trocar o plano); mude se o combinado foi outro. Em branco = o padrão do plano.']); ?>
                <?php partial('payment-fields', [
                    'idp' => 'r_', 'amountName' => 'amount', 'amountId' => 'amount', 'amountLabel' => 'Valor total vendido',
                    'amountValue' => $sugAmount !== null ? number_format($sugAmount, 2, ',', '') : '', 'amountPlaceholder' => 'Ex.: 1200,00',
                    'currencyName' => 'currency', 'currency' => $sugCur,
                    'method' => $defMethod, 'allowNone' => false,
                    'installments' => 1, 'due' => $defDue,
                    'paidMode' => 'first', 'paidChecked' => $defMethod !== 'cartao',
                ]); ?>
            </div>
            <div class="form-actions"><button class="btn btn-sm" type="submit">Renovar</button></div>
        </form>
        <p class="hint">Deixe o valor em branco para só somar os dias, sem registrar pagamento. O paciente nunca vê valores.</p>
        <?php endif; ?>

        <div class="bonus-box" id="bonus">
            <h4>Mês bônus</h4>
            <p class="muted small">Dá dias a mais ao paciente <strong>sem renovar</strong>: não lança nada no Financeiro e não começa um ciclo novo (as consultas e a Jornada continuam as mesmas, só os prazos andam).</p>
            <form method="post" action="<?= e(url('/admin/pacientes/' . $id . '/bonus')) ?>" data-confirm="Dar este mês bônus ao paciente?">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="field"><label for="bonus_days">Quantos dias</label><input class="input" type="number" id="bonus_days" name="days" min="1" max="120" value="30" inputmode="numeric" required>
                        <p class="hint">30 = um mês.</p></div>
                    <div class="field"><label for="bonus_note">Motivo (opcional)</label><input class="input" id="bonus_note" name="note" maxlength="160" placeholder="Ex.: cortesia, compensação do recesso"></div>
                </div>
                <div class="form-actions"><button class="btn btn-ghost btn-sm" type="submit">Dar mês bônus</button></div>
            </form>
        </div>

        <?php if ($renewals): ?>
            <h4 class="u-m-18-0-8">Histórico de renovações e bônus</h4>
            <div class="tbl-wrap"><table class="tbl u-minw-0">
                <thead><tr><th>Quando</th><th>De</th><th>Até</th><th class="r">Valor</th></tr></thead>
                <tbody>
                <?php foreach ($renewals as $r): $isBonus = ($r['kind'] ?? '') === 'bonus'; ?>
                    <tr><td><?= e(fmt_date($r['created_at'])) ?></td><td><?= e(fmt_date($r['previous_date'])) ?></td><td><?= e(fmt_date($r['new_date'])) ?> <span class="tag<?= $isBonus ? ' ok' : '' ?>">+<?= (int) $r['days_added'] ?> d</span><?= $isBonus ? ' <span class="tag">Mês bônus</span>' . (!empty($r['note']) ? '<br><span class="small muted">' . e($r['note']) . '</span>' : '') : (!empty($r['plan_name']) ? '<br><span class="small muted">' . e($r['plan_name']) . '</span>' : '') ?></td>
                        <td class="r num"><?= !$isBonus && $r['amount'] !== null ? e(money((float) $r['amount'], 2, (string) ($r['currency'] ?? 'BRL'))) : '-' ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>

<?php elseif ($aba === 'acompanhamento'): ?>
    <div class="panel" id="consultas">
        <h3>Consultas <?= help_tip('"Feitas" são as consultas já registradas. O dia marcado é só a agenda: a consulta passa a contar quando você clicar em registrar. A data marcada é uma sugestão, não uma regra: recesso, viagem ou retorno esticado? Marque o dia novo e o sistema respeita. Se o paciente não aparecer depois do prazo, a consulta fica sinalizada como atrasada (só para a equipe; o paciente não recebe aviso). Ao renovar o plano, o contador "x de y" recomeça do zero e as consultas antigas continuam no histórico.') ?></h3>
        <?php if (!$planRow): ?>
            <p class="muted small">Escolha o plano do paciente para acompanhar a cota de consultas.</p>
        <?php elseif ($consSummary['quota'] === null): ?>
            <p class="muted small"><strong class="num"><?= (int) $consSummary['done'] ?></strong> no plano atual <span class="tag">sem cota definida</span> <?= help_tip_html('O plano ' . e($planRow['name']) . ' ainda não tem a quantidade de consultas definida: <a href="' . e(url('/admin/planos/' . (int) $planRow['id'])) . '">defina em Planos</a> para ver "x de y".') ?></p>
        <?php else: ?>
            <p class="u-m-0-0-12"><strong class="num u-fs-26"><?= (int) $consSummary['done'] ?> de <?= (int) $consSummary['quota'] ?></strong>
                <span class="muted small">consultas feitas do plano atual (<?= e($planRow['name']) ?>)</span>
                <?= $consSummary['full'] ? '<span class="tag ok">cota completa</span>' : '<span class="tag">restam ' . (int) $consSummary['left'] . '</span>' ?></p>
        <?php endif; ?>
        <?php if ($planRow): $planCons = $planRow['consultations_included'] !== null ? (int) $planRow['consultations_included'] : null; ?>
        <form class="jr-inline u-mb-10" method="post" action="<?= e(url('/admin/pacientes/' . $id . '/consultas-contratadas')) ?>">
            <?= csrf_field() ?>
            <div class="field"><label for="cons-contracted">Consultas contratadas <?= help_tip('Quantas consultas ESTE paciente contratou. Nasce igual ao padrão do plano' . ($planCons !== null ? ' (' . $planCons . ')' : '') . ' e não muda se o padrão do plano mudar depois. Mudou o combinado? Altere aqui: o "x de y" e as datas das consultas seguem o número novo. Em branco = volta ao padrão do plano.') ?></label>
                <input class="input" type="number" id="cons-contracted" name="consultations_contracted" min="0" max="60" inputmode="numeric" value="<?= $consSummary['quota'] !== null ? (int) $consSummary['quota'] : '' ?>" placeholder="Padrão do plano"></div>
            <button class="btn btn-ghost btn-sm" type="submit">Salvar</button>
            <?php if ($consSummary['quota'] !== null && $planCons !== null && $consSummary['quota'] !== $planCons): ?><span class="tag">diferente do padrão do plano (<?= (int) $planCons ?>)</span><?php endif; ?>
        </form>
        <?php endif; ?>
        <?php if (!empty($nextConsult)): $nc = $nextConsult; ?>
        <div class="next-consult<?= $nc['late'] ? ' is-late' : '' ?>">
            <p class="u-m-0-0-8"><strong>Próxima consulta:</strong> <?= e($nc['label']) ?> · <strong class="num"><?= $nc['date'] ? e(fmt_date($nc['date'])) : 'sem data' ?></strong>
                <span class="tag"><?= e($nc['source']) ?></span>
                <?php if ($nc['date'] && $nc['date'] === today()): ?><span class="tag ok">É hoje</span><?php endif; ?>
                <?php if ($nc['late']): ?><span class="tag bad">Consulta atrasada há <?= (int) $nc['days'] ?> <?= $nc['days'] === 1 ? 'dia' : 'dias' ?></span><?php endif; ?></p>
            <?php if ($nc['date'] && $nc['date'] <= today()): ?>
            <form class="jr-inline u-mb-10" method="post" action="<?= e(url('/admin/pacientes/' . $id . '/consultas')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="qty" value="1">
                <div class="field"><label for="nc-held">A consulta aconteceu em</label><input class="input" type="date" id="nc-held" name="held_on" value="<?= e(today()) ?>" max="<?= e(today()) ?>" required></div>
                <div class="field"><label for="nc-kind">Tipo</label>
                    <select id="nc-kind" name="kind">
                        <?php foreach (\App\Services\Consultations::KINDS as $kk => $kl): ?><option value="<?= e($kk) ?>"><?= e($kl) ?></option><?php endforeach; ?>
                    </select></div>
                <button class="btn btn-sm" type="submit">Registrar como realizada</button>
            </form>
            <?php endif; ?>
            <form class="jr-inline" method="post" action="<?= e(url('/admin/pacientes/' . $id . '/jornada/proxima-consulta')) ?>">
                <?= csrf_field() ?>
                <div class="field"><label for="nc-on">Marcar para…</label><input class="input" type="date" id="nc-on" name="on" min="<?= e(today()) ?>" required></div>
                <button class="btn btn-sm" type="submit">Marcar</button>
            </form>
        </div>
        <?php endif; ?>
        <details class="cons-add"<?= empty($nextConsult) ? ' open' : '' ?>>
        <summary class="btn btn-ghost btn-sm">Lançar outra consulta ou consultas antigas</summary>
        <form method="post" action="<?= e(url('/admin/pacientes/' . $id . '/consultas')) ?>">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field"><label for="held_on">Data da consulta</label><input class="input" type="date" id="held_on" name="held_on" value="<?= e(today()) ?>" max="<?= e(today()) ?>" required></div>
                <div class="field"><label for="ckind">Tipo</label>
                    <select id="ckind" name="kind">
                        <?php foreach (\App\Services\Consultations::KINDS as $kk => $kl): ?><option value="<?= e($kk) ?>"><?= e($kl) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="field"><label for="qty">Quantas <?= help_tip('Para lançar consultas antigas de uma vez, aumente o número (todas ficam com a mesma data).') ?></label><input class="input" type="number" id="qty" name="qty" min="1" max="20" value="1" inputmode="numeric"></div>
                <div class="field full"><label for="cnote">Observação (opcional)</label><input class="input" id="cnote" name="note" maxlength="160" placeholder="Ex.: avaliação inicial, retorno, bioimpedância"></div>
            </div>
            <div class="form-actions"><button class="btn btn-sm" type="submit">Registrar consulta</button></div>
        </form>
        </details>
        <?php if ($consultations): ?>
            <div class="tbl-wrap"><table class="tbl u-minw-0">
                <thead><tr><th>Data</th><th>Tipo</th><th>Observação</th><th>Plano</th><th class="r"></th></tr></thead>
                <tbody>
                <?php foreach ($consultations as $c): ?>
                    <tr>
                        <td class="num"><?= e(fmt_date($c['held_on'])) ?></td>
                        <td><span class="tag"><?= e(\App\Services\Consultations::KINDS[$c['kind']]) ?></span></td>
                        <td><?= $c['note'] !== null && $c['note'] !== '' ? e($c['note']) : '<span class="muted">-</span>' ?></td>
                        <td><?= $c['current'] ? '<span class="tag ok">atual</span>' : '<span class="tag">anterior</span>' ?></td>
                        <td class="r"><form method="post" action="<?= e(url('/admin/consultas/' . (int) $c['id'] . '/apagar')) ?>" data-confirm="Apagar esta consulta?"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Apagar</button></form></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <p class="muted small mt"><?= (int) $consTotal ?> <?= $consTotal === 1 ? 'consulta registrada' : 'consultas registradas' ?> no total.</p>
        <?php endif; ?>
    </div>

    <?php if ($athleteWeeks !== null): $awCur = ($athleteWeeks && $athleteWeeks[0]['current_week']) ? $athleteWeeks[0] : null; ?>
    <div class="panel" id="treino-semana">
        <h3>Treino da semana (atleta)</h3>
        <?php if (!$athleteWeeks): ?>
            <p class="muted small u-m-0-0-10">Ainda não há semana criada para este atleta. Ela nasce quando o plano está em andamento (e, em paciente novo, depois que a Entrada libera o plano).</p>
        <?php else: ?>
            <p class="u-m-0-0-10">
                <?php if ($awCur): ?><strong>Esta semana (<?= e(\App\Services\AthleteWeeks::weekLabel($awCur['week_start'])) ?>):</strong>
                    <span class="tag<?= $awCur['status'] === 'sent' ? ' ok' : ($awCur['late'] ? ' bad' : '') ?>"><?= $awCur['late'] ? 'Atrasado há ' . (int) $awCur['late_days'] . ($awCur['late_days'] === 1 ? ' dia' : ' dias') : e(\App\Services\AthleteWeeks::STATUS[$awCur['status']]) ?></span>
                    <?php if ($awCur['kind']): ?><span class="small muted"><?= e(\App\Services\AthleteWeeks::KINDS[$awCur['kind']] ?? '') ?></span><?php endif; ?>
                <?php else: ?><span class="muted small">Ainda não há envio previsto para esta semana.</span><?php endif; ?>
                <a class="small u-ml-8" href="<?= e(url('/admin/atletas')) ?>">Abrir em Atletas →</a>
            </p>
            <div class="tbl-wrap"><table class="tbl u-minw-0">
                <thead><tr><th>Semana</th><th>Situação</th><th>O quê</th></tr></thead>
                <tbody>
                <?php foreach ($athleteWeeks as $aw): ?>
                    <tr>
                        <td class="num"><?= e(\App\Services\AthleteWeeks::weekLabel($aw['week_start'])) ?></td>
                        <td><span class="tag<?= $aw['status'] === 'sent' ? ' ok' : '' ?>"><?= e(\App\Services\AthleteWeeks::STATUS[$aw['status']]) ?></span></td>
                        <td class="small"><?= $aw['kind'] ? e(\App\Services\AthleteWeeks::KINDS[$aw['kind']] ?? '') : '<span class="muted">-</span>' ?><?= $aw['status'] === 'sent' && $aw['sent_on'] ? ' · enviado em ' . e(fmt_date(substr((string) $aw['sent_on'], 0, 10))) : '' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
        <p class="hint">Só o administrador vê. O sistema não manda nada ao atleta: a equipe envia pelo WhatsApp e marca "enviado" na área Atletas.</p>
    </div>
    <?php endif; ?>

<?php elseif ($aba === 'jornada'): ?>
<?php if ($journey === null): ?>
    <div class="panel"><h3>Falta importar uma atualização do banco</h3>
        <p>A aba Jornada precisa das atualizações 11 e 12 do banco. No phpMyAdmin, aba Importar, importe <code>database/atualizacao_11_jornada.sql</code> e depois <code>database/atualizacao_12_entrada.sql</code>, e atualize esta página (Ctrl+F5).</p></div>
<?php else: partial('patient-journey', ['p' => $p, 'j' => $journey, 'id' => $id, 'planStatus' => $planStatus, 'renew' => $renew, 'planRow' => $planRow]); endif; ?>

<?php else: ?>
<?php $noApp = (int) ($p['app_access'] ?? 1) === 0; $awayNow = !$noApp && (empty($p['last_seen_at']) || $p['last_seen_at'] < date('Y-m-d H:i:s', strtotime('-7 day'))); ?>
<p class="muted small u-m-0-0-12">Tudo o que o paciente faz e ganha dentro do app. Nível atual: <?php partial('level', ['level' => $level]); ?>
    <span class="tag<?= $awayNow ? ' warn' : '' ?> u-ml-6" title="Última vez que o paciente abriu o app"><?= $noApp ? 'Sem acesso ao app' : (!empty($p['last_seen_at']) ? 'Visto ' . e(time_ago($p['last_seen_at'])) : 'Nunca entrou no app') ?></span></p>
<div class="kpis">
    <div class="kpi"><span class="big num"><?= (int) $streak ?></span><span class="lbl">dias seguidos</span></div>
    <div class="kpi"><span class="big num"><?= pts($balance) ?></span><span class="lbl">saldo de pontos</span></div>
    <div class="kpi"><span class="big num"><?= pts($monthPts) ?></span><span class="lbl">pontos no mês</span></div>
    <div class="kpi"><span class="big num"><?= $rank && $rank['pts'] > 0 ? '#' . (int) $rank['pos'] : '-' ?></span><span class="lbl">ranking do mês</span></div>
    <div class="kpi"><span class="big num"><?= (int) $workoutsMonth ?></span><span class="lbl">treinos no mês</span></div>
    <div class="kpi"><span class="big num u-fs-22"><?= $lastCheckin ? e(fmt_date($lastCheckin)) : '-' ?></span><span class="lbl">último check-in</span></div>
</div>

<div class="cols">
<div>
    <div class="panel">
        <h3>Pontos</h3>
        <form method="post" action="<?= e(url('/admin/pacientes/' . $id . '/pontos')) ?>">
            <?= csrf_field() ?>
            <div class="field">
                <label for="ptype">O que lançar</label>
                <select id="ptype" name="type">
                    <option value="manual">Ajuste manual (informe os pontos)</option>
                    <option value="referral">Indicação que virou paciente (valor da regra)</option>
                </select>
            </div>
            <div class="form-grid">
                <div class="field"><label for="ppts">Pontos (use - para tirar)</label><input class="input" type="number" id="ppts" name="points" step="1" min="-5000" max="5000" placeholder="Ex.: 50"></div>
                <div class="field"><label for="pnote">Motivo</label><input class="input" id="pnote" name="note" maxlength="200" placeholder="Ex.: Desafio do mês"></div>
            </div>
            <label class="checkbox small mb"><input type="checkbox" name="counts_ranking" value="1"><span>Contar também no ranking do mês (só vale para ajustes positivos)</span></label>
            <button class="btn btn-sm" type="submit">Lançar no extrato</button>
        </form>
        <?php if ($ledger): ?>
        <div class="tbl-wrap mt"><table class="tbl u-minw-0">
            <thead><tr><th>Quando</th><th>Motivo</th><th class="r">Pontos</th></tr></thead>
            <tbody>
            <?php foreach ($ledger as $l): ?>
                <tr><td><?= e(fmt_date($l['created_at'])) ?></td><td><?= e($l['label']) ?><?= $l['note'] ? '<br><span class="small muted">' . e($l['note']) . '</span>' : '' ?></td>
                    <td class="r num <?= $l['points'] >= 0 ? 'pos' : 'neg' ?>"><?= $l['points'] >= 0 ? '+' : '−' ?><?= pts(abs($l['points'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </div>
</div>
<div>
    <div class="panel">
        <div class="row-between"><h3 class="u-m-0">Treinos deste paciente</h3>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/treinos/novo?user_id=' . $id)) ?>">Novo treino</a></div>
        <?php if ($workouts): ?>
            <div class="tbl-wrap mt"><table class="tbl u-minw-0"><tbody>
                <?php foreach ($workouts as $w): ?>
                    <tr><td><a href="<?= e(url('/admin/treinos/' . $w['id'])) ?>"><?= e($w['title']) ?></a></td>
                        <td><?= $w['weekday'] ? e($weekdays[(int) $w['weekday']]) : '-' ?></td>
                        <td><?= $w['active'] ? '<span class="tag ok">ativo</span>' : '<span class="tag">inativo</span>' ?></td></tr>
                <?php endforeach; ?>
            </tbody></table></div>
        <?php else: ?><p class="muted small mt u-mb-0">Nenhum treino individual. Treinos gerais (para todos) aparecem para ele também.</p><?php endif; ?>
    </div>

    <form class="panel" id="dieta" method="post" action="<?= e(url('/admin/pacientes/' . $id . '/dieta')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <h3>Dieta do app</h3>
        <p class="muted small u-m-0-0-12">Só para o app do paciente: o link do WebDiet (ou PDF) que ele vê na aba Dieta. A dieta em si continua no WebDiet.</p>
        <div class="field"><label for="dtitle">Título</label><input class="input" id="dtitle" name="title" maxlength="120" value="<?= e($diet['title'] ?? 'Plano alimentar') ?>"></div>
        <div class="field"><label for="dlink">Link do WebDiet (ou outro)</label><input class="input" type="url" id="dlink" name="link_url" maxlength="500" value="<?= e($diet['link_url'] ?? '') ?>" placeholder="https://..."></div>
        <div class="field"><label for="dpdf">PDF da dieta</label><input class="input" type="file" id="dpdf" name="pdf" accept="application/pdf">
            <?php if (!empty($diet['pdf_file'])): ?><p class="hint">Já existe um PDF enviado. Enviar outro substitui o atual.</p><?php endif; ?></div>
        <div class="field"><label for="dnotes">Recados para o paciente</label><textarea class="input u-minh-80" id="dnotes" name="notes"><?= e($diet['notes'] ?? '') ?></textarea></div>
        <div class="form-actions">
            <button class="btn btn-sm" type="submit">Salvar dieta</button>
            <?php if (!empty($diet['pdf_file'])): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/media/dieta/' . $diet['pdf_file'])) ?>" target="_blank" rel="noopener">Ver PDF</a>
            <?php endif; ?>
        </div>
    </form>
    <?php if (!empty($diet['pdf_file'])): ?>
        <form class="u-m-n6-0-18" method="post" action="<?= e(url('/admin/pacientes/' . $id . '/dieta/pdf-remover')) ?>" data-confirm="Remover o PDF da dieta?">
            <?= csrf_field() ?><button class="link-btn danger small" type="submit">Remover PDF</button>
        </form>
    <?php endif; ?>

    <div class="panel">
        <h3>Medidas registradas no app</h3>
        <?php if ($measures): ?>
        <div class="tbl-wrap"><table class="tbl u-minw-0">
            <thead><tr><th>Data</th><th class="r">Peso</th><th class="r">Cintura</th></tr></thead>
            <tbody>
            <?php foreach ($measures as $m): ?>
                <tr><td><?= e(fmt_date($m['measured_on'])) ?></td><td class="r num"><?= e(number_format((float) $m['weight_kg'], 1, ',', '.')) ?> kg</td>
                    <td class="r num"><?= $m['waist_cm'] !== null ? e(number_format((float) $m['waist_cm'], 1, ',', '.')) . ' cm' : '-' ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php else: ?>
        <p class="muted small u-m-0">O paciente ainda não registrou peso nem cintura no app.</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h3>Acesso ao app</h3>
        <form method="post" action="<?= e(url('/admin/pacientes/' . $id . '/senha')) ?>" data-confirm="<?= (int) ($p['app_access'] ?? 1) === 0 ? 'Liberar o acesso e gerar a senha provisória?' : 'Gerar uma nova senha provisória? A senha atual deixa de funcionar.' ?>">
            <?= csrf_field() ?>
            <?php if ((int) ($p['app_access'] ?? 1) === 0): ?>
                <p class="muted small"><strong>Este paciente veio de importação e ainda não tem acesso ao app.</strong> Gere a senha provisória para liberar: ele escolhe a senha dele no primeiro acesso.</p>
                <button class="btn btn-sm" type="submit">Liberar acesso e gerar senha provisória</button>
            <?php else: ?>
                <p class="muted small">Esqueceu a senha? Gere uma provisória; o paciente escolhe uma nova ao entrar.</p>
                <button class="btn btn-ghost btn-sm" type="submit">Gerar nova senha provisória</button>
            <?php endif; ?>
        </form>
    </div>
</div>
</div>
<?php endif; ?>
