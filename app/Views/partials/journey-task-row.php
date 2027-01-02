<?php
/**
 * Uma tarefa da Jornada (painel admin). Recebe:
 *  $t = linha de journey_tasks (na página da Jornada vem com patient, phone e plan_name)
 *  $back = caminho interno para voltar depois da ação
 *  $showPatient = mostra o nome do paciente (página da Jornada) ou não (já está na ficha)
 *  $team = nomes da equipe (para "Passar…"); vazio = sem o botão
 *  $bulk = mostra a caixinha para passar várias tarefas de uma vez (só na página da Jornada)
 */
use App\Services\Journey;
use App\Services\JourneyCare;
use App\Services\Birthdays;

$meta = Journey::meta((string) $t['code']);
$due = $t['due_on'] ? substr((string) $t['due_on'], 0, 10) : null;
$dd = $due ? days_until($due) : null;
$st = (string) $t['status'];
$late = $st === 'pending' && $dd !== null && $dd < 0;
$isToday = $st === 'pending' && $dd === 0;
$pid = (int) $t['user_id'];
$tid = (int) $t['id'];
$showPatient = !empty($showPatient);
$team = $team ?? [];
$bulk = !empty($bulk);
$manual = (int) ($t['assignee_manual'] ?? 0) === 1;
$careKind = JourneyCare::kind((string) $t['code']); // bb, ck, cm, ct, ni, es (Atualização 13) ou null
$wa = (!empty($t['phone']) && (in_array($t['code'], ['contato_renovacao', 'mensal_msg', 'recontato_pausa', 'entrada_acesso', 'treino_acesso', 'entrada_consulta'], true) || Journey::isRetorno((string) $t['code']) || $careKind !== null)) ? wa_phone_url((string) $t['phone'], $careKind === 'ni' && !empty($t['patient']) ? Birthdays::message((string) $t['patient']) : '') : null;
$isReply = JourneyCare::isReplyCode((string) $t['code']);
$canPostpone = $st === 'pending' && $t['code'] !== 'atualizar_plano';
$dueKept = $st === 'pending' && (int) ($t['due_manual'] ?? 0) === 1;
?>
<div class="jr-row<?= $late ? ' is-late' : ($isToday ? ' is-today' : '') ?><?= in_array($st, ['skipped', 'prior'], true) ? ' is-off' : '' ?>">
    <div class="jr-main">
        <?php if ($bulk && $st === 'pending'): ?>
            <label class="jr-pick"><input type="checkbox" name="ids[]" value="<?= $tid ?>" form="jr-bulk"><span class="sr-only">Marcar esta tarefa</span></label>
        <?php endif; ?>
        <?php if ($showPatient): ?><a class="jr-patient" href="<?= e(url(\App\Controllers\Admin\PatientController::ficha($pid, 'jornada'))) ?>"><?= e($t['patient']) ?></a><?php if (!empty($t['plan_name'])): ?> <span class="small muted">· <?= e($t['plan_name']) ?></span><?php endif; ?><?php endif; ?>
        <strong class="jr-title"><?= e($meta[0]) ?></strong>
        <?php if ($st === 'pending'): ?><span class="small muted jr-hint" title="<?= e($meta[1]) ?>"><?= e($meta[1]) ?></span><?php endif; ?>
        <?php if ($careKind === 'ni' && $st === 'pending' && array_key_exists('msg_optin', $t)): ?><span class="small"><?= !empty($t['msg_optin']) ? '<span class="tag ok">autorizou mensagens</span>' : '<span class="muted">autorização de mensagens não registrada</span>' ?></span><?php endif; ?>
        <?php if (!empty($t['note']) && $st !== 'pending'): ?><span class="small muted"><?= e($t['note']) ?></span><?php endif; ?>
    </div>
    <div class="jr-due">
        <?php if ($st === 'done'): ?>
            <span class="tag ok">Concluída<?= $t['done_at'] ? ' em ' . e(fmt_date((string) $t['done_at'])) : '' ?></span>
        <?php elseif ($st === 'skipped'): ?>
            <span class="tag">Deixou de valer</span>
        <?php elseif ($st === 'prior'): ?>
            <span class="tag">Anterior ao sistema</span>
        <?php elseif ($late): ?>
            <span class="tag bad">Atrasada há <?= (int) abs($dd) ?> <?= abs($dd) === 1 ? 'dia' : 'dias' ?></span>
        <?php elseif ($isToday): ?>
            <span class="tag warn">Hoje</span>
        <?php elseif ($dd !== null): ?>
            <span class="tag">Em <?= (int) $dd ?> <?= $dd === 1 ? 'dia' : 'dias' ?></span>
        <?php endif; ?>
        <?php if ($due): ?><span class="small muted">Prazo <?= e(fmt_date($due)) ?><?= $dueKept ? ' <span title="Alguém da equipe adiou este prazo: o sistema não mexe mais nele">(adiado)</span>' : '' ?></span><?php endif; ?>
        <?php if ($canPostpone): ?>
            <details class="jr-pass jr-postpone">
                <summary class="small">Adiar para…</summary>
                <form method="post" action="<?= e(url('/admin/jornada/tarefas/' . $tid . '/adiar')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                    <label class="sr-only" for="pp<?= $tid ?>">Novo prazo</label>
                    <input class="input" type="date" id="pp<?= $tid ?>" name="on" min="<?= e(today()) ?>" required>
                    <button class="btn btn-ghost btn-sm" type="submit">Adiar</button>
                </form>
            </details>
        <?php endif; ?>
    </div>
    <div class="jr-who">
        <?php if (!empty($t['assignee'])): ?><span class="tag"><?= e($t['assignee']) ?></span><?php if ($manual && $st === 'pending'): ?> <span class="small muted" title="Alguém passou esta tarefa para esta pessoa">passada</span><?php endif; ?><?php else: ?><span class="small muted">Sem responsável</span><?php endif; ?>
        <?php if ($st === 'pending' && $team): ?>
            <details class="jr-pass">
                <summary class="small">Passar…</summary>
                <form method="post" action="<?= e(url('/admin/jornada/tarefas/' . $tid . '/responsavel')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                    <label class="sr-only" for="to<?= $tid ?>">Passar a tarefa para</label>
                    <select id="to<?= $tid ?>" name="to" required>
                        <option value="">Passar para…</option>
                        <?php foreach ($team as $n): if (mb_strtolower($n) === mb_strtolower((string) $t['assignee'])) { continue; } ?><option value="<?= e($n) ?>"><?= e($n) ?></option><?php endforeach; ?>
                        <?php if ($manual): ?><option value="__auto">Voltar ao responsável padrão</option><?php endif; ?>
                    </select>
                    <button class="btn btn-ghost btn-sm" type="submit">Passar</button>
                </form>
            </details>
        <?php endif; ?>
    </div>
    <div class="jr-act">
        <?php if ($st === 'pending'): ?>
            <?php if ($t['code'] === 'ultima_consulta'): ?>
                <a class="btn btn-sm" href="<?= e(url(\App\Controllers\Admin\PatientController::ficha($pid, 'acompanhamento', 'consultas'))) ?>">Registrar a consulta</a>
            <?php elseif ($t['code'] === 'atualizar_plano'): ?>
                <a class="btn btn-sm" href="<?= e(url(\App\Controllers\Admin\PatientController::ficha($pid, 'plano', 'renovar'))) ?>">Ir para Renovar</a>
            <?php elseif ($t['code'] === 'entrada_consulta' || Journey::isRetorno((string) $t['code'])): ?>
                <a class="btn btn-sm" href="<?= e(url(\App\Controllers\Admin\PatientController::ficha($pid, 'acompanhamento', 'consultas'))) ?>">Registrar a consulta</a>
                <?php if (Journey::isRetorno((string) $t['code'])): ?>
                <form method="post" action="<?= e(url('/admin/jornada/tarefas/' . $tid . '/concluir')) ?>" data-confirm="Fechar esta consulta de retorno sem registrar a consulta? Use quando o paciente não vai mais voltar ou a consulta foi feita fora do sistema.">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><input type="hidden" name="note" value="Fechada pela equipe">
                    <button class="btn btn-ghost btn-sm" type="submit">Dispensar</button>
                </form>
                <?php endif; ?>
            <?php elseif ($t['code'] === 'entrada_form'): ?>
                <form class="jr-date" method="post" action="<?= e(url('/admin/pacientes/' . $pid . '/jornada/entrada-dia')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><input type="hidden" name="kind" value="form">
                    <label class="sr-only" for="on<?= $tid ?>">Dia em que o formulário chegou</label>
                    <input class="input" type="date" id="on<?= $tid ?>" name="on" required max="<?= e(today()) ?>">
                    <button class="btn btn-sm" type="submit">Formulário chegou</button>
                </form>
            <?php elseif ($t['code'] === 'valor_ajustar'): ?>
                <a class="btn btn-sm" href="<?= e(url(\App\Controllers\Admin\PatientController::ficha($pid, 'jornada', 'valor-renovacao'))) ?>">Abrir a proposta</a>
            <?php elseif (Journey::isApproval((string) $t['code'])): ?>
                <form method="post" action="<?= e(url('/admin/jornada/tarefas/' . $tid . '/aprovar')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                    <button class="btn btn-sm" type="submit">Aprovar</button>
                </form>
                <details class="jr-pass">
                    <summary class="small">Pedir ajuste…</summary>
                    <form method="post" action="<?= e(url('/admin/jornada/tarefas/' . $tid . '/ajuste')) ?>">
                        <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                        <label class="sr-only" for="aj<?= $tid ?>">O que precisa ajustar</label>
                        <input class="input" id="aj<?= $tid ?>" name="text" maxlength="200" placeholder="O que ajustar?" required>
                        <button class="btn btn-ghost btn-sm" type="submit">Pedir ajuste</button>
                    </form>
                </details>
            <?php elseif ($isReply): ?>
                <form class="jr-reply" method="post" action="<?= e(url('/admin/jornada/tarefas/' . $tid . '/concluir')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                    <button class="btn btn-sm" type="submit" name="reply" value="yes">Respondeu</button>
                    <button class="btn btn-ghost btn-sm" type="submit" name="reply" value="no">Sem resposta</button>
                    <details class="jr-pass">
                        <summary class="small">Observação…</summary>
                        <label class="sr-only" for="rn<?= $tid ?>">Observação (opcional)</label>
                        <input class="input" id="rn<?= $tid ?>" name="note" maxlength="200" placeholder="Opcional">
                    </details>
                </form>
            <?php elseif ($careKind === 'es'): ?>
                <form method="post" action="<?= e(url('/admin/pacientes/' . $pid . '/jornada/respondeu')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                    <button class="btn btn-sm" type="submit">Paciente respondeu</button>
                </form>
                <form method="post" action="<?= e(url('/admin/jornada/tarefas/' . $tid . '/concluir')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                    <button class="btn btn-ghost btn-sm" type="submit">Concluir</button>
                </form>
            <?php else: ?>
                <form method="post" action="<?= e(url('/admin/jornada/tarefas/' . $tid . '/concluir')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                    <button class="btn btn-sm" type="submit">Concluir</button>
                </form>
            <?php endif; ?>
            <?php if ($wa): ?><a class="btn btn-ghost btn-sm" href="<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
        <?php elseif ($st === 'done' && !in_array($t['code'], Journey::AUTO_DONE, true)): ?>
            <form method="post" action="<?= e(url('/admin/jornada/tarefas/' . $tid . '/reabrir')) ?>">
                <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                <button class="btn btn-ghost btn-sm" type="submit">Reabrir</button>
            </form>
        <?php endif; ?>
    </div>
</div>
