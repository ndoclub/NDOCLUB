<div class="page-head"><h2>Configurações</h2></div>
<form class="u-maxw-760" method="post" action="<?= e(url('/admin/config')) ?>">
    <?= csrf_field() ?>
    <?php $v = fn($k) => old($k, $s[$k] ?? ''); ?>

    <div class="panel">
        <h3>WhatsApp da renovação</h3>
        <div class="form-grid">
            <div class="field"><label for="whatsapp_number">Número (55 + DDD + número)</label><input class="input" id="whatsapp_number" name="whatsapp_number" inputmode="numeric" value="<?= e($v('whatsapp_number')) ?>" required>
                <p class="hint">Ex.: 5511999998888. É para este número que o botão "Renovar pelo WhatsApp" envia.</p></div>
            <div class="field"><label for="whatsapp_message">Mensagem pronta</label><input class="input" id="whatsapp_message" name="whatsapp_message" maxlength="200" value="<?= e($v('whatsapp_message')) ?>"></div>
        </div>
    </div>

    <div class="panel">
        <h3>Mensagem de aniversário</h3>
        <div class="field"><textarea class="input u-minh-96" id="birthday_message" name="birthday_message" maxlength="300" aria-label="Mensagem de aniversário"><?= e($v('birthday_message')) ?></textarea>
            <p class="hint">Use <strong>{nome}</strong> onde quiser o primeiro nome do paciente. Em branco = texto padrão. É o texto do botão "Dar parabéns" (Aniversários e Painel).</p></div>
    </div>

    <div class="panel">
        <h3>Avisos de renovação</h3>
        <div class="form-grid">
            <div class="field"><label for="warn_yellow_days">Selo amarelo a partir de (dias)</label><input class="input" type="number" id="warn_yellow_days" name="warn_yellow_days" min="2" max="90" value="<?= e($v('warn_yellow_days')) ?>"></div>
            <div class="field"><label for="warn_red_days">Selo vermelho a partir de (dias)</label><input class="input" type="number" id="warn_red_days" name="warn_red_days" min="1" max="60" value="<?= e($v('warn_red_days')) ?>"></div>
        </div>
        <p class="hint u-mt-0">Mais que o amarelo = verde. O prazo amarelo também define quem entra em Risco de renovação no Painel.</p>
    </div>

    <div class="panel">
        <h3>App do paciente no painel <?= help_tip('Desligado: somem o grupo do menu (ranking, loja, treinos, moderação...), a aba da ficha e a senha do cadastro. Nada é apagado e o app dos pacientes continua como estava.') ?></h3>
        <label class="checkbox"><input type="checkbox" name="show_patient_app" value="1"<?= ($v('show_patient_app') === '1') ? ' checked' : '' ?>><span>Mostrar o App do paciente no painel</span></label>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Salvar configurações</button></div>
</form>
