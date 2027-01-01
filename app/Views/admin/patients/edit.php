<?php
$id = (int) $p['id'];
$athleteOn = $athlete && (int) $athlete['is_athlete'] === 1;
$daysToEvent = ($athleteOn && $athlete['competes'] && $athlete['event_date']) ? days_until($athlete['event_date']) : null;
$ficha = url(\App\Controllers\Admin\PatientController::ficha($id));
?>
<div class="page-head">
    <div class="row">
        <?= avatar($p, 56) ?>
        <div>
            <h2 class="u-fs-22">Editar dados</h2>
            <div class="muted small u-mt-4"><?= e($p['name']) ?></div>
        </div>
    </div>
    <a class="btn btn-ghost btn-sm" href="<?= e($ficha) ?>">Voltar à ficha</a>
</div>

<div class="cols">
<div>
    <form class="panel" id="dados" method="post" action="<?= e(url('/admin/pacientes/' . $id)) ?>">
        <?= csrf_field() ?>
        <h3>Dados do paciente</h3>
        <div class="form-grid">
            <div class="field"><label for="name">Nome</label><input class="input" id="name" name="name" maxlength="120" value="<?= e($p['name']) ?>" required></div>
            <div class="field"><label for="email">E-mail</label><input class="input" type="email" id="email" name="email" value="<?= e($p['email']) ?>" required></div>
            <div class="field"><label for="phone">WhatsApp (com DDD)</label><input class="input" id="phone" name="phone" inputmode="tel" value="<?= e($p['phone'] ?? '') ?>" placeholder="(11) 99999-8888"></div>
            <div class="field"><label for="birth_date">Data de nascimento</label><input class="input" type="date" id="birth_date" name="birth_date" min="1900-01-01" max="<?= e(today()) ?>" value="<?= e(substr((string) ($p['birth_date'] ?? ''), 0, 10)) ?>">
                <p class="hint">Opcional. Só o admin vê. Usada no aviso de aniversariantes.</p></div>
            <div class="field"><label for="goal">Objetivo</label><input class="input" id="goal" name="goal" maxlength="120" value="<?= e($p['goal'] ?? '') ?>"></div>
            <?php
            $pdNow = [];
            foreach (\App\Services\PersonalData::COLUMNS as $pdk) {
                $pdNow[$pdk] = (string) ($p[$pdk] ?? '');
            }
            partial('personal-fields', ['v' => $pdNow]);
            ?>
            <div class="field full"><label class="checkbox"><input type="checkbox" name="msg_optin" value="1"<?= !empty($p['msg_optin']) ? ' checked' : '' ?>><span>Autorizou receber mensagens (aniversário e novidades)</span></label>
                <p class="hint"><?= !empty($p['msg_optin']) && !empty($p['msg_optin_at']) ? 'Marcado em ' . e(fmt_date(substr((string) $p['msg_optin_at'], 0, 10))) . '.' : 'Marque só se o paciente disse que aceita. Fica registrado o dia da marcação.' ?></p></div>
            <h3 class="sub full u-m-12-0-12">Plano e acompanhamento</h3>
            <div class="field"><label for="plan_id">Plano</label>
                <select id="plan_id" name="plan_id" data-plan-select data-price-target="#plan_price">
                    <option value="">Sem plano definido</option>
                    <?php foreach ($plans as $pl): ?>
                        <option value="<?= (int) $pl['id'] ?>" data-days="<?= (int) $pl['duration_days'] ?>" data-consults="<?= $pl['consultations_included'] !== null ? (int) $pl['consultations_included'] : '' ?>" data-price="<?= $pl['price'] !== null ? e(number_format((float) $pl['price'], 2, ',', '')) : '' ?>"<?= (int) ($p['plan_id'] ?? 0) === (int) $pl['id'] ? ' selected' : '' ?>><?= e($pl['name']) ?> · <?= (int) $pl['duration_days'] ?> dias<?= !$pl['active'] ? ' (desativado)' : '' ?></option>
                    <?php endforeach; ?>
                </select></div>
            <?php partial('price-field', [
                'value' => $customPrice !== null ? number_format($customPrice, 2, ',', '') : '',
                'currency' => $priceInfo['source'] === 'plan' ? 'BRL' : $priceInfo['currency'],
                'placeholder' => $planRow && $planRow['price'] !== null ? number_format((float) $planRow['price'], 2, ',', '') : 'Igual ao do plano',
                'hint' => $priceInfo['source'] === 'reajuste'
                    ? 'Mantendo o valor antigo até renovar; depois passa para ' . ($priceInfo['planPrice'] !== null ? money($priceInfo['planPrice']) : 'o valor do plano') . '. Só o admin vê. Não muda vendas já registradas.'
                    : 'Em branco = valor do plano' . ($planRow && $planRow['price'] !== null ? ' (' . money((float) $planRow['price']) . ')' : '') . '. Só se for diferente (ou em dólar/euro). Só o admin vê. Vale para a previsão e para a próxima renovação; não muda vendas já registradas (veja em Plano e financeiro > Pagamentos).',
            ]); ?>
            <?php partial('consults-field', ['value' => old('consultations_contracted', $consQuota !== null ? (string) (int) $consQuota : '')]); ?>
            <div class="field"><label for="renewal_date">Vence em</label><input class="input" type="date" id="renewal_date" name="renewal_date" value="<?= e(substr((string) $p['renewal_date'], 0, 10)) ?>"></div>
            <div class="field"><label for="joined_on">Paciente desde</label><input class="input" type="date" id="joined_on" name="joined_on" max="<?= e(today()) ?>" value="<?= e(substr((string) ($p['joined_on'] ?? ''), 0, 10)) ?>">
                <p class="hint">Dia em que começou o acompanhamento (o painel conta novos pacientes por esta data). Vazio = data do cadastro.</p></div>
            <div class="field"><label for="responsible_id">Responsável</label>
                <select id="responsible_id" name="responsible_id">
                    <option value="">Sem responsável</option>
                    <?php foreach ($respChoices as $rc): ?>
                        <option value="<?= (int) $rc['id'] ?>"<?= (int) ($p['responsible_id'] ?? 0) === (int) $rc['id'] ? ' selected' : '' ?>><?= e($rc['name']) ?><?= $rc['active'] ? '' : ' (desativada)' ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="hint">Quem da equipe cuida deste paciente (modo babá). O paciente não vê.</p></div>
            <div class="field"><label for="status">Acesso</label>
                <select id="status" name="status">
                    <option value="active"<?= $p['status'] === 'active' ? ' selected' : '' ?>>Ativo</option>
                    <option value="inactive"<?= $p['status'] === 'inactive' ? ' selected' : '' ?>>Desativado (não consegue entrar)</option>
                </select></div>
        </div>
        <div class="form-actions"><button class="btn btn-sm" type="submit">Salvar dados</button> <a class="btn btn-ghost btn-sm" href="<?= e($ficha) ?>">Cancelar</a></div>
    </form>
</div>
<div>
    <form class="panel" method="post" action="<?= e(url('/admin/pacientes/' . $id . '/esporte')) ?>">
        <?= csrf_field() ?>
        <h3>Perfil esportivo</h3>
        <?php partial('athlete-fields', ['athlete' => $athlete, 'choices' => $sportChoices, 'selected' => $athleteSportIds]); ?>
        <?php if ($athleteOn): ?>
            <p class="hint">
                <?= $athlete['show_public'] ? 'O paciente mostra as modalidades no perfil da comunidade.' : 'O paciente não mostra as modalidades no perfil da comunidade (escolha dele).' ?>
                <?php if ($daysToEvent !== null && $daysToEvent >= 0): ?> Prova em <?= (int) $daysToEvent ?> <?= $daysToEvent === 1 ? 'dia' : 'dias' ?>.<?php endif; ?>
            </p>
        <?php endif; ?>
        <div class="form-actions"><button class="btn btn-sm" type="submit">Salvar perfil esportivo</button></div>
    </form>

    <div class="panel">
        <h3>Privacidade e exclusão (LGPD)</h3>
        <p class="hint u-mt-0">Consentimento: <?= $p['consent_at'] ? 'aceito em ' . e(fmt_datetime($p['consent_at'])) . ' (versão ' . e($p['consent_version']) . ')' : 'ainda não aceito' ?>.</p>
        <form method="post" action="<?= e(url('/admin/pacientes/' . $id . '/excluir')) ?>" data-confirm="Excluir DEFINITIVAMENTE este paciente e todos os dados dele? Não dá para desfazer.">
            <?= csrf_field() ?>
            <p class="muted small">Exclusão definitiva (pedido de exclusão pela LGPD): apaga cadastro, pontos, publicações, medidas, dieta e fotos.</p>
            <label class="checkbox small mb"><input type="checkbox" name="confirm" value="1" required><span>Entendo que não dá para desfazer.</span></label>
            <button class="btn btn-ghost btn-danger btn-sm" type="submit">Excluir paciente e dados</button>
        </form>
    </div>
</div>
</div>
