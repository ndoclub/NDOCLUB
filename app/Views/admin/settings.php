<div class="page-head"><h2>Configurações</h2></div>
<form method="post" action="<?= e(url('/admin/config')) ?>" style="max-width:760px">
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
        <div class="field"><textarea class="input" id="birthday_message" name="birthday_message" maxlength="300" style="min-height:96px" aria-label="Mensagem de aniversário"><?= e($v('birthday_message')) ?></textarea>
            <p class="hint">Use <strong>{nome}</strong> onde quiser o primeiro nome do paciente. Em branco = texto padrão. É o texto do botão "Dar parabéns" (Aniversários e Painel).</p></div>
    </div>

    <div class="panel">
        <h3>Avisos de renovação</h3>
        <div class="form-grid">
            <div class="field"><label for="warn_yellow_days">Selo amarelo a partir de (dias)</label><input class="input" type="number" id="warn_yellow_days" name="warn_yellow_days" min="2" max="90" value="<?= e($v('warn_yellow_days')) ?>"></div>
            <div class="field"><label for="warn_red_days">Selo vermelho a partir de (dias)</label><input class="input" type="number" id="warn_red_days" name="warn_red_days" min="1" max="60" value="<?= e($v('warn_red_days')) ?>"></div>
        </div>
        <p class="hint" style="margin-top:0">Mais que o amarelo = verde. O prazo amarelo também define quem entra em Risco de renovação no Painel.</p>
    </div>

    <div class="form-actions"><button class="btn" type="submit">Salvar configurações</button></div>
</form>
