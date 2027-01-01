<?php
/**
 * Campo "Consultas contratadas" (Atualização 25): quantas consultas ESTE paciente contratou.
 * Recebe: $id (id do campo, padrão consultations_contracted), $value (valor atual), $hint (texto do "?").
 * Ao trocar o plano, o app.js preenche o campo com o padrão do plano escolhido (data-consults na opção),
 * a menos que a pessoa já tenha digitado. Em branco = vale o padrão do plano na hora de salvar.
 * Mudar o padrão em Planos NÃO muda quem já está cadastrado.
 */
$id = $id ?? 'consultations_contracted';
?>
<div class="field"><label for="<?= e($id) ?>">Consultas contratadas <?= help_tip($hint ?? 'Quantas consultas este paciente contratou. Ao escolher o plano, o campo vem com a quantidade padrão dele; mude aqui só se o combinado foi outro. Vale para este paciente: se a quantidade padrão do plano mudar depois em Planos, quem já está cadastrado continua com o que contratou. Em branco = o padrão do plano.') ?></label>
    <input class="input" type="number" id="<?= e($id) ?>" name="consultations_contracted" min="0" max="60" inputmode="numeric" data-consults-field value="<?= e((string) ($value ?? '')) ?>" placeholder="Padrão do plano"></div>
