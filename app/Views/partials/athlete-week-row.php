<?php
/**
 * Uma linha do envio semanal de um atleta (Atualização 15). Recebe:
 *  $w = linha de AthleteWeeks (com patient, sports, due, late, race_days...)
 *  $team = nomes da equipe (Responsáveis ativos)
 *  $back = caminho interno para voltar depois da ação
 *  $approver = nome de quem aprova
 *  $showWeek = mostra a semana (para o que ficou de semanas anteriores e na aba Enviados)
 */
use App\Controllers\Admin\PatientController;
use App\Services\AthleteWeeks;

$id = (int) $w['id'];
$pid = (int) $w['user_id'];
$st = (string) $w['status'];
$kindLabel = $w['kind'] ? (AthleteWeeks::KINDS[$w['kind']] ?? '') : '';
$showWeek = !empty($showWeek) || !$w['current_week'];
$team = $team ?? [];
$act = fn(string $path) => url('/admin/atletas/' . $id . '/' . $path);
?>
<div class="jr-row<?= $w['late'] ? ' is-late' : ($w['due_today'] ? ' is-today' : '') ?><?= $st === 'skipped' ? ' is-off' : '' ?>">
    <div class="jr-main">
        <div>
            <a class="jr-patient" href="<?= e(url(PatientController::ficha($pid, 'acompanhamento'))) ?>"><?= e($w['patient']) ?></a>
            <?php if (!empty($w['sports'])): ?><span class="small muted">· <?= e(implode(', ', $w['sports'])) ?></span><?php endif; ?>
        </div>
        <strong class="jr-title">
            <?php if ($st === 'pending'): ?>Montar o treino da semana ou o plano de prova
            <?php elseif ($st === 'approval'): ?>Aprovar: <?= e($kindLabel) ?>
            <?php elseif ($st === 'ready'): ?>Enviar: <?= e($kindLabel) ?>
            <?php elseif ($st === 'sent'): ?><?= e($kindLabel) ?>
            <?php else: ?>Dispensado nesta semana<?php endif; ?>
        </strong>
        <?php if ($w['race_days'] !== null && !empty($w['event_name'])): ?>
            <span class="small jr-hint">Próxima prova: <strong><?= e($w['event_name']) ?></strong> · <?= e(fmt_date(substr((string) $w['event_date'], 0, 10))) ?> (<?= $w['race_days'] === 0 ? 'hoje' : ($w['race_days'] === 1 ? 'amanhã' : 'em ' . (int) $w['race_days'] . ' dias') ?>)</span>
        <?php endif; ?>
        <?php if (!empty($w['has_coach'])): ?><span class="small muted jr-hint">Tem assessoria<?= !empty($w['coach_name']) ? ': ' . e($w['coach_name']) : '' ?></span><?php endif; ?>
        <?php if ($st === 'pending' && !empty($w['adjust_note'])): ?><span class="small jr-hint"><span class="tag warn">Ajuste pedido</span> <?= e($w['adjust_note']) ?></span><?php endif; ?>
        <?php if ($st === 'approval'): ?>
            <span class="small muted jr-hint">Montado <?= $w['built_on'] ? 'em ' . e(fmt_date(substr((string) $w['built_on'], 0, 10))) : '' ?><?= !empty($w['built_by']) ? ' por ' . e($w['built_by']) : '' ?>.<?= !empty($w['note']) ? ' Recado: ' . e($w['note']) : '' ?><?= !empty($w['adjust_note']) ? ' Já houve pedido de ajuste: ' . e($w['adjust_note']) : '' ?></span>
        <?php elseif ($st === 'ready'): ?>
            <span class="small muted jr-hint"><?= $w['approved_on'] ? 'Aprovado em ' . e(fmt_date(substr((string) $w['approved_on'], 0, 10))) . '. ' : 'Montado' . (!empty($w['built_by']) ? ' por ' . e($w['built_by']) : '') . ', sem aprovação. ' ?><?= !empty($w['note']) ? 'Recado: ' . e($w['note']) : '' ?></span>
        <?php elseif ($st === 'sent'): ?>
            <span class="small muted jr-hint">Enviado em <?= e(fmt_date(substr((string) $w['sent_on'], 0, 10))) ?><?= !empty($w['sent_by']) ? ' por ' . e($w['sent_by']) : '' ?><?= $w['sent_late'] ? ' (depois do prazo)' : '' ?>.</span>
        <?php elseif ($st === 'skipped' && !empty($w['note'])): ?>
            <span class="small muted jr-hint"><?= e($w['note']) ?></span>
        <?php endif; ?>
    </div>
    <div class="jr-due">
        <?php if ($st === 'sent'): ?><span class="tag ok">Enviado</span>
        <?php elseif ($st === 'skipped'): ?><span class="tag">Dispensado</span>
        <?php elseif ($w['late']): ?><span class="tag bad">Atrasado há <?= (int) $w['late_days'] ?> <?= $w['late_days'] === 1 ? 'dia' : 'dias' ?></span>
        <?php elseif ($w['due_today']): ?><span class="tag warn">Prazo é hoje</span>
        <?php elseif ($w['past_due']): ?><span class="tag warn" title="A lista desta semana só foi criada depois da quinta-feira, por isso não conta como atraso.">Entrou depois da quinta</span>
        <?php else: ?><span class="tag"><?= e(AthleteWeeks::STATUS[$st]) ?></span><?php endif; ?>
        <?php if ((!in_array($st, ['sent', 'skipped'], true) && !$w['past_due']) || $w['late']): ?><span class="small muted">Prazo <?= e(fmt_date($w['due'])) ?> (quinta)</span><?php endif; ?>
        <?php if ($showWeek): ?><span class="small muted">Semana de <?= e(AthleteWeeks::weekLabel($w['week_start'])) ?></span><?php endif; ?>
    </div>
    <div class="jr-who"><?php if (!empty($w['responsible_name'])): ?><span class="tag"><?= e($w['responsible_name']) ?></span><?php else: ?><span class="small muted">Sem responsável</span><?php endif; ?></div>
    <div class="jr-act">
        <?php if ($st === 'pending'): ?>
            <details class="jr-exit">
                <summary class="btn btn-sm">Montei…</summary>
                <form method="post" action="<?= e($act('montei')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                    <label class="sr-only" for="k<?= $id ?>">O que foi montado</label>
                    <select id="k<?= $id ?>" name="kind" required>
                        <option value="">O que foi montado?</option>
                        <?php foreach (AthleteWeeks::KINDS as $kk => $kl): ?><option value="<?= e($kk) ?>"><?= e($kl) ?></option><?php endforeach; ?>
                    </select>
                    <label class="sr-only" for="b<?= $id ?>">Quem montou</label>
                    <select id="b<?= $id ?>" name="by">
                        <option value="">Quem montou? (opcional)</option>
                        <?php foreach ($team as $t): ?><option value="<?= e($t['name']) ?>"><?= e($t['name']) ?></option><?php endforeach; ?>
                    </select>
                    <label class="sr-only" for="n<?= $id ?>">Recado</label>
                    <input class="input" id="n<?= $id ?>" name="note" maxlength="200" placeholder="Recado para quem aprova (opcional)">
                    <button class="btn btn-sm" type="submit">Montado</button>
                </form>
            </details>
        <?php elseif ($st === 'approval'): ?>
            <form method="post" action="<?= e($act('aprovar')) ?>">
                <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                <button class="btn btn-sm" type="submit">Aprovar</button>
            </form>
            <details class="jr-pass">
                <summary class="small">Pedir ajuste…</summary>
                <form method="post" action="<?= e($act('ajuste')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                    <label class="sr-only" for="aj<?= $id ?>">O que precisa ajustar</label>
                    <input class="input" id="aj<?= $id ?>" name="text" maxlength="200" placeholder="O que ajustar?" required>
                    <button class="btn btn-ghost btn-sm" type="submit">Pedir ajuste</button>
                </form>
            </details>
        <?php elseif ($st === 'ready'): ?>
            <details class="jr-exit">
                <summary class="btn btn-sm">Enviei…</summary>
                <form method="post" action="<?= e($act('enviado')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                    <label class="sr-only" for="o<?= $id ?>">Dia do envio</label>
                    <input class="input" type="date" id="o<?= $id ?>" name="on" value="<?= e(today()) ?>" min="<?= e($w['week_start']) ?>" max="<?= e(today()) ?>" required>
                    <label class="sr-only" for="s<?= $id ?>">Quem enviou</label>
                    <select id="s<?= $id ?>" name="by">
                        <option value="">Quem enviou? (opcional)</option>
                        <?php foreach ($team as $t): ?><option value="<?= e($t['name']) ?>"><?= e($t['name']) ?></option><?php endforeach; ?>
                    </select>
                    <button class="btn btn-sm" type="submit">Marcar como enviado</button>
                </form>
            </details>
        <?php elseif ($st === 'sent'): ?>
            <form method="post" action="<?= e($act('desfazer')) ?>" data-confirm="Marcou como enviado por engano? O item volta para &quot;Falta enviar&quot;.">
                <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                <button class="btn btn-ghost btn-sm" type="submit">Desfazer</button>
            </form>
        <?php elseif ($st === 'skipped'): ?>
            <form method="post" action="<?= e($act('reabrir')) ?>">
                <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                <button class="btn btn-ghost btn-sm" type="submit">Reabrir</button>
            </form>
        <?php endif; ?>
        <?php if (in_array($st, ['pending', 'approval', 'ready'], true)): ?>
            <details class="jr-pass">
                <summary class="small">Não precisa esta semana</summary>
                <form method="post" action="<?= e($act('dispensar')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                    <label class="sr-only" for="r<?= $id ?>">Motivo</label>
                    <input class="input" id="r<?= $id ?>" name="reason" maxlength="200" placeholder="Motivo (opcional): viagem, pausa...">
                    <button class="btn btn-ghost btn-sm" type="submit">Dispensar</button>
                </form>
            </details>
        <?php endif; ?>
    </div>
</div>
