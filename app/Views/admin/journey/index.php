<?php
use App\Controllers\Admin\JourneyController;
use App\Controllers\Admin\PatientController;
use App\Services\Journey;

/**
 * Jornada do paciente (Atualização 11: Renovação e Saída; Atualização 12: Entrada e troca de responsável;
 * Atualização 12.1: Aprovação do Gabriel e "Adiar para…"; 12.2: aprovações de treino, dossiê e valor da renovação;
 * Atualização 13: Modo Babá e Sem resposta).
 * Sete abas: Tarefas (o que fazer, por prazo), Entrada (pacientes novos em andamento), Modo Babá (as 4 semanas de contato),
 * Sem resposta (quem não responde aos contatos), Aprovação (plano, dieta, treino, dossiê
 * ou valor da renovação esperando o Gabriel), Renovações (quem está perto de vencer e em que ponto está) e Vencidos (plano venceu e ninguém decidiu).
 * O sistema só lembra e registra; nunca manda mensagem.
 */
$plural = fn(int $n, string $one, string $many) => $n . ' ' . ($n === 1 ? $one : $many);
$nLate = count($groups['late']);
$nToday = count($groups['today']);
$tabN = ['tarefas' => $nLate + $nToday, 'entrada' => count($entries), 'baba' => $nBaba, 'semresposta' => count($silent), 'aprovacao' => count($approvals), 'renovacoes' => count($renewals), 'vencidos' => count($expired)];
$link = fn(array $q) => url('/admin/jornada') . ($q ? '?' . http_build_query($q) : '');
$sections = [
    'late' => ['Atrasadas', 'bad'],
    'today' => ['Para hoje', 'warn'],
    'week' => ['Próximos 7 dias', ''],
    'later' => ['Mais adiante', ''],
];
$lvlName = \App\Services\JourneyCare::LEVEL_NAMES;
$lvlTag = [1 => 'warn', 2 => 'orange', 3 => 'bad'];
$typeShort = ['premium' => 'Premium', 'smart' => 'Smart', 'escalavel' => 'Escalável', 'mensal' => 'Mensal'];
$srcLabel = ['marcada' => 'marcada', 'feita' => 'já feita', 'estimada' => 'estimada'];
?>
<div class="page-head ppage-head">
    <div>
        <h2>Jornada do paciente</h2>
        <p class="muted small" style="margin:4px 0 0">Entrada, renovação e saída: o que cada pessoa da equipe precisa fazer, no prazo. O sistema só lembra; as mensagens você manda pelo WhatsApp.</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/jornada/ajustes')) ?>"><?= icon('gear', 18) ?> Ajustes</a>
</div>

<nav class="tabs scroll" aria-label="Jornada do paciente">
    <?php foreach (JourneyController::ABAS as $k => $label): ?>
        <a href="<?= e($link($k === 'tarefas' ? [] : ['aba' => $k])) ?>"<?= $aba === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if ($tabN[$k] > 0): ?> <b class="<?= $k === 'tarefas' ? 'tab-n' : 'tab-n tab-n-soft' ?>" title="<?= (int) $tabN[$k] ?>"><?= (int) $tabN[$k] ?></b><?php endif; ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($aba === 'tarefas'): ?>
    <div class="chips quick" role="group" aria-label="Filtrar por responsável">
        <?php $all = array_sum($byWho); ?>
        <?php $tq = $tipo !== '' ? ['t' => $tipo] : []; ?>
        <a class="chip" href="<?= e($link($tq)) ?>"<?= $who === '' ? ' aria-current="true"' : '' ?>>Todos <span class="chip-n">(<?= (int) $all ?>)</span></a>
        <?php foreach ($byWho as $name => $n): $lateN = (int) ($work[$name]['late'] ?? 0); ?>
            <a class="chip" href="<?= e($link(['r' => $name] + $tq)) ?>"<?= $who === $name ? ' aria-current="true"' : '' ?>><?= $name === '__none' ? 'Sem responsável' : e($name) ?> <span class="chip-n">(<?= (int) $n ?>)</span><?php if ($lateN > 0): ?> <span class="chip-late"><?= (int) $lateN ?> <?= $lateN === 1 ? 'atrasada' : 'atrasadas' ?></span><?php endif; ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($byTipo || $tipo !== ''): $rq = $who !== '' ? ['r' => $who] : []; ?>
    <div class="chips quick" role="group" aria-label="Filtrar por tipo de tarefa">
        <a class="chip" href="<?= e($link($rq)) ?>"<?= $tipo === '' ? ' aria-current="true"' : '' ?>>Todos os tipos</a>
        <?php foreach (\App\Controllers\Admin\JourneyController::TIPOS as $k => $lab): if (empty($byTipo[$k]) && $tipo !== $k) { continue; } ?>
            <a class="chip" href="<?= e($link($rq + ['t' => $k])) ?>"<?= $tipo === $k ? ' aria-current="true"' : '' ?>><?= e($lab) ?> <span class="chip-n">(<?= (int) ($byTipo[$k] ?? 0) ?>)</span></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <section class="panel jr-team" aria-label="Equipe e plantão">
        <form class="jr-inline" method="post" action="<?= e(url('/admin/jornada/plantao')) ?>">
            <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
            <div class="field"><label for="duty">Plantão desta semana</label>
                <select id="duty" name="name">
                    <option value="">Ninguém (tarefas de cuidado sem Responsável ficam sem dono)</option>
                    <?php foreach ($team as $n): ?><option value="<?= e($n) ?>"<?= mb_strtolower($n) === mb_strtolower($cfg['duty']) ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?>
                </select></div>
            <button class="btn btn-sm" type="submit">Salvar plantão</button>
        </form>
        <?php $dutyAge = $cfg['duty'] !== '' && $cfg['duty_on'] !== '' ? -1 * (int) days_until($cfg['duty_on']) : null; ?>
        <p class="hint" style="margin:8px 0 0">
            <?php if ($cfg['duty'] === ''): ?>Sem plantão definido. Opcional: quem estiver de plantão recebe a confirmação D+1 (e, depois, os contatos do Modo Babá) dos pacientes que não têm Responsável na ficha.
            <?php else: ?>Plantão: <strong><?= e($cfg['duty']) ?></strong><?= $cfg['duty_on'] !== '' ? ' desde ' . e(fmt_date($cfg['duty_on'])) : '' ?>.<?= ($dutyAge !== null && $dutyAge > 7) ? ' <span class="tag warn">Há mais de 7 dias: confirme se ainda vale</span>' : '' ?>
            <?php endif; ?>
        </p>
        <details class="jr-exit jr-passall">
            <summary class="btn btn-ghost btn-sm">Passar as tarefas de uma pessoa para outra…</summary>
            <form method="post" action="<?= e(url('/admin/jornada/passar')) ?>" data-confirm="Passar essas tarefas para a outra pessoa?">
                <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                <label class="sr-only" for="pass-from">De quem</label>
                <select id="pass-from" name="from" required>
                    <option value="">De quem são as tarefas…</option>
                    <?php foreach ($byWho as $name => $n): ?><option value="<?= e($name) ?>"><?= $name === '__none' ? 'Sem responsável' : e($name) ?> (<?= (int) $n ?>)</option><?php endforeach; ?>
                </select>
                <label class="sr-only" for="pass-to">Para quem</label>
                <select id="pass-to" name="to" required>
                    <option value="">Passar para…</option>
                    <?php foreach ($team as $n): ?><option value="<?= e($n) ?>"><?= e($n) ?></option><?php endforeach; ?>
                </select>
                <label class="checkbox"><input type="checkbox" name="only_late" value="1"><span>Só as atrasadas</span></label>
                <button class="btn btn-sm" type="submit">Passar as tarefas</button>
            </form>
            <p class="hint">Para folga, férias ou saída de alguém. As tarefas que nascerem depois seguem a regra de sempre; passe de novo se precisar.</p>
        </details>
    </section>
    <p class="kb-sum small muted" style="margin:0 0 14px">
        <strong><?= (int) $total ?></strong> <?= $total === 1 ? 'tarefa pendente' : 'tarefas pendentes' ?><?= $who !== '' ? ' (com o filtro)' : '' ?>
        <?php if ($nLate > 0): ?> · <strong class="jr-late"><?= e($plural($nLate, 'atrasada', 'atrasadas')) ?></strong><?php endif; ?>
    </p>
    <?php if ($total === 0): ?>
        <div class="panel"><p class="muted" style="margin:0">Nenhuma tarefa pendente agora. As tarefas aparecem sozinhas perto do prazo de cada paciente.</p></div>
    <?php endif; ?>
    <?php foreach ($sections as $key => [$label, $tag]): if (!$groups[$key]) { continue; } ?>
        <section class="panel jr-sec" aria-label="<?= e($label) ?>">
            <h3><?= e($label) ?> <span class="tag<?= $tag !== '' ? ' ' . e($tag) : '' ?>"><?= count($groups[$key]) ?></span></h3>
            <div class="jr-list">
                <?php foreach ($groups[$key] as $t): partial('journey-task-row', ['t' => $t, 'back' => $back, 'showPatient' => true, 'team' => $team, 'bulk' => true]); endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
    <?php if ($total > 0): ?>
        <form id="jr-bulk" class="jr-bulkbar" method="post" action="<?= e(url('/admin/jornada/passar-marcadas')) ?>">
            <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
            <span class="small muted">Marque as tarefas na lista e passe todas de uma vez:</span>
            <label class="sr-only" for="bulk-to">Passar as marcadas para</label>
            <select id="bulk-to" name="to">
                <option value="">Passar para…</option>
                <?php foreach ($team as $n): ?><option value="<?= e($n) ?>"><?= e($n) ?></option><?php endforeach; ?>
                <option value="__auto">Voltar ao responsável padrão</option>
            </select>
            <button class="btn btn-sm" type="submit">Passar as marcadas</button>
            <span class="small muted jr-or">ou adie todas para o mesmo dia (ex.: retornos do recesso):</span>
            <label class="sr-only" for="bulk-on">Adiar as marcadas para o dia</label>
            <input class="input" type="date" id="bulk-on" name="on" min="<?= e(today()) ?>">
            <button class="btn btn-sm btn-ghost" type="submit" formaction="<?= e(url('/admin/jornada/adiar-marcadas')) ?>" formnovalidate>Adiar as marcadas</button>
        </form>
    <?php endif; ?>
    <p class="hint">O que venceu antes de <strong><?= e(fmt_date($cfg['start'])) ?></strong> (início da Jornada) aparece na ficha como "anterior ao sistema" e não conta como atraso. Dá para mudar em Ajustes.</p>

<?php elseif ($aba === 'entrada'): ?>
    <p class="muted small" style="margin:0 0 12px">Pacientes <strong>novos</strong> (ou que voltaram) com a Entrada em andamento: do pagamento até a liberação do plano e a confirmação de acesso. Quem já estava na carteira não aparece aqui. Mais antigo primeiro.</p>
    <?php if (!$entries): ?>
        <div class="panel"><p class="muted" style="margin:0">Nenhuma Entrada em andamento. Ela abre sozinha quando você cadastra um paciente novo ou converte um lead (ou na ficha, aba Jornada).</p></div>
    <?php else: ?>
        <div class="tbl-wrap jr-tbl"><table class="tbl">
            <thead><tr><th>Paciente</th><th>Plano</th><th>Desde</th><th>Andamento</th><th>Próximo passo</th></tr></thead>
            <tbody>
            <?php foreach ($entries as $r): $nx = $r['next']; $nxMeta = $nx ? Journey::meta((string) $nx['code']) : null; $nxLate = $nx && substr((string) $nx['due_on'], 0, 10) < today(); ?>
                <tr>
                    <td data-label="Paciente"><a href="<?= e(url(PatientController::ficha((int) $r['id'], 'jornada', 'entrada'))) ?>"><strong><?= e($r['name']) ?></strong></a><?php if ($r['kind'] === 'reativado'): ?> <span class="tag">voltou</span><?php endif; ?></td>
                    <td data-label="Plano"><?= e($r['plan'] ?? '-') ?></td>
                    <td class="num" data-label="Desde"><?= e(fmt_date($r['since'])) ?><br><span class="small muted"><?= $r['days'] === 0 ? 'hoje' : 'há ' . (int) $r['days'] . ' ' . ($r['days'] === 1 ? 'dia' : 'dias') ?></span></td>
                    <td data-label="Andamento"><progress class="jr-prog" max="<?= max(1, (int) $r['total']) ?>" value="<?= (int) $r['done'] ?>"></progress> <span class="small"><?= (int) $r['done'] ?> de <?= (int) $r['total'] ?></span><?php if ($r['late'] > 0): ?><br><span class="tag bad"><?= e($plural((int) $r['late'], 'atrasada', 'atrasadas')) ?></span><?php endif; ?></td>
                    <td class="small" data-label="Próximo passo"><?php if ($nx): ?><?= e($nxMeta[0]) ?><br><span class="muted"><?= e($nx['assignee'] ?: 'Sem responsável') ?> · <?= $nxLate ? '<span class="jr-late">prazo ' . e(fmt_date(substr((string) $nx['due_on'], 0, 10))) . '</span>' : e(fmt_date(substr((string) $nx['due_on'], 0, 10))) ?></span><?php else: ?><span class="muted">Aguardando</span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>

<?php elseif ($aba === 'baba'): ?>
    <p class="muted small" style="margin:0 0 12px">Pacientes nas <strong>4 semanas do Modo Babá</strong> (ou que começam em breve): 8 contatos, na terça e na sexta, a partir da primeira terça ou sexta depois da confirmação do acesso. Em cada contato, registre se o paciente <strong>respondeu</strong> ou não. Quem renova e quem é do Escalável não entra aqui. A lista de <strong>Tarefas</strong> mostra cada contato só <strong>7 dias antes</strong> ("Em breve" aqui); o calendário mostra os 8 de uma vez.</p>
    <?php if (!$cfg['care']['baba']): ?>
        <div class="panel"><p class="muted" style="margin:0">O Modo Babá está desligado. Para ligar: <a href="<?= e(url('/admin/jornada/ajustes#acompanhamento')) ?>">Ajustes da Jornada</a>.</p></div>
    <?php elseif (!$baba): ?>
        <div class="panel"><p class="muted" style="margin:0">Ninguém no Modo Babá agora. Ele começa sozinho depois que o acesso do paciente novo é confirmado (a tarefa D+1 da Entrada).</p></div>
    <?php else: ?>
        <div class="tbl-wrap jr-tbl"><table class="tbl">
            <thead><tr><th>Paciente</th><th>Onde está</th><th>Contatos</th><th>Próximo contato</th><th>Resposta</th><th>1º check-in</th></tr></thead>
            <tbody>
            <?php foreach ($baba as $r): $b = $r['baba']; $nt = $r['task']; $ntDue = $nt ? substr((string) $nt['due_on'], 0, 10) : $b['next']; $sl = $r['silence']; ?>
                <tr>
                    <td data-label="Paciente"><a href="<?= e(url(PatientController::ficha((int) $r['id'], 'jornada', 'acompanhamento'))) ?>"><strong><?= e($r['name']) ?></strong></a><br><span class="small muted"><?= e($r['plan'] ?? '-') ?></span></td>
                    <td data-label="Onde está"><?php if ($b['state'] === 'soon'): ?><span class="tag">Começa em <?= e(fmt_date($b['start'])) ?></span><?php else: ?><span class="tag ok">Semana <?= (int) $b['week'] ?> de 4</span><?php endif; ?><br><span class="small muted">até <?= e(fmt_date($b['end'])) ?></span></td>
                    <td class="jr-cal-cell" data-label="Contatos"><progress class="jr-prog" max="<?= (int) $b['total'] ?>" value="<?= (int) $b['done'] ?>"></progress> <span class="small"><?= (int) $b['done'] ?> de <?= (int) $b['total'] ?></span><?php partial('care-baba-calendar', ['contacts' => $b['contacts']]); ?></td>
                    <td class="small" data-label="Próximo contato"><?php if ($ntDue): $late = $ntDue < today(); ?><?= $late ? '<span class="jr-late">' : '' ?><?= e(fmt_date($ntDue)) ?><?= $late ? '</span>' : '' ?><br><span class="muted"><?= e($r['who'] ?: 'Sem responsável') ?></span><?php else: ?><span class="muted">-</span><?php endif; ?></td>
                    <td data-label="Resposta"><?php if ($sl['level'] > 0): ?><span class="tag <?= e($lvlTag[$sl['level']]) ?>">Sem resposta há <?= (int) $sl['days'] ?> dias</span><?php elseif ($sl['since']): ?><span class="tag warn">Sem resposta</span><?php else: ?><span class="muted small">Em dia</span><?php endif; ?></td>
                    <td class="small" data-label="1º check-in"><?= $r['checkin'] ? e(fmt_date($r['checkin'])) : '<span class="muted">-</span>' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>

<?php elseif ($aba === 'semresposta'): ?>
    <p class="muted small" style="margin:0 0 12px">Pacientes cujo último contato ficou <strong>sem resposta</strong>. A conta começa no primeiro "Sem resposta" e termina quando alguém registra que o paciente respondeu: <strong>4 dias</strong> (<?= e($cfg['who']['suporte']) ?>), <strong>7 dias</strong> (<?= e($cfg['who']['laranja']) ?>, às quintas-feiras) e <strong>14 dias</strong> (<?= e($cfg['who']['vermelho']) ?>).</p>
    <?php if (!$cfg['care']['esc']): ?>
        <div class="panel"><p class="muted" style="margin:0 0 6px">O escalonamento está desligado: a lista abaixo continua valendo, mas não nascem tarefas. Para ligar: <a href="<?= e(url('/admin/jornada/ajustes#acompanhamento')) ?>">Ajustes da Jornada</a>.</p></div>
    <?php endif; ?>
    <?php if (!$silent): ?>
        <div class="panel"><p class="muted" style="margin:0">Ninguém sem resposta agora.</p></div>
    <?php else: ?>
        <div class="tbl-wrap jr-tbl"><table class="tbl">
            <thead><tr><th>Paciente</th><th>Sem resposta</th><th>Nível</th><th>Quem cuida agora</th><th>Último contato</th><th>O que fazer</th></tr></thead>
            <tbody>
            <?php foreach ($silent as $r): $id = (int) $r['id']; ?>
                <tr>
                    <td data-label="Paciente"><a href="<?= e(url(PatientController::ficha($id, 'jornada', 'acompanhamento'))) ?>"><strong><?= e($r['name']) ?></strong></a><br><span class="small muted"><?= e($r['plan'] ?? '-') ?><?= $r['resp'] ? ' · Resp.: ' . e($r['resp']) : '' ?></span></td>
                    <td class="num" data-label="Sem resposta">há <?= (int) $r['days'] ?> <?= $r['days'] === 1 ? 'dia' : 'dias' ?><br><span class="small muted">desde <?= e(fmt_date($r['since'])) ?></span></td>
                    <td data-label="Nível"><span class="tag <?= $r['level'] > 0 ? e($lvlTag[$r['level']]) : '' ?>" title="<?= $r['level'] > 0 ? '' : 'Menos de 4 dias: ainda não vira tarefa' ?>"><?= $r['level'] > 0 ? e($lvlName[$r['level']]) : 'Recente' ?></span></td>
                    <td class="small" data-label="Quem cuida agora"><?= $r['who'] ? e($r['who']) : '<span class="muted">Quem fez o contato</span>' ?></td>
                    <td class="small" data-label="Último contato"><?= $r['last'] ? e(fmt_date($r['last'])) : '<span class="muted">-</span>' ?></td>
                    <td data-label="O que fazer">
                        <div class="jr-act">
                            <form method="post" action="<?= e(url('/admin/pacientes/' . $id . '/jornada/respondeu')) ?>">
                                <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                                <button class="btn btn-sm" type="submit">Paciente respondeu</button>
                            </form>
                            <?php if ($r['phoneUrl']): ?><a class="btn btn-ghost btn-sm" href="<?= e($r['phoneUrl']) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>

<?php elseif ($aba === 'aprovacao'): ?>
    <p class="muted small" style="margin:0 0 12px">O que a equipe preparou e está <strong>esperando o <?= e($cfg['who']['aprovar']) ?></strong>: plano e dieta (sempre), treino, dossiê e valor da renovação (liga e desliga em Ajustes). Aprovar libera; Pedir ajuste devolve para quem fez, com o seu recado.</p>
    <?php if (!$approvals): ?>
        <div class="panel"><p class="muted" style="margin:0">Nada esperando aprovação agora. O pedido aparece aqui quando alguém conclui "Plano montado", "Dieta montada", "Treino montado" ou "Dossiê pronto", ou envia um valor de renovação.</p></div>
    <?php else: ?>
        <div class="jr-list">
        <?php foreach ($approvals as $r): $pid = (int) $r['user_id']; $tid = (int) $r['id']; $dd = days_until(substr((string) $r['due_on'], 0, 10)); ?>
            <div class="jr-row<?= $dd < 0 ? ' is-late' : ($dd === 0 ? ' is-today' : '') ?>">
                <div class="jr-main">
                    <a class="jr-patient" href="<?= e(url(PatientController::ficha($pid, 'jornada', 'entrada'))) ?>"><?= e($r['patient']) ?></a> <span class="small muted">· <?= e($r['plan_name'] ?? '-') ?></span>
                    <strong class="jr-title">Aprovar <?= ['plano' => 'o plano', 'dieta' => 'a dieta', 'treino' => 'o treino', 'dossiê' => 'o dossiê', 'valor da renovação' => 'o valor da renovação'][$r['what']] ?? e($r['what']) ?></strong>
                    <?php if ($r['value']): $vv = $r['value']; ?>
                        <span class="small jr-hint">Proposto: <strong class="num"><?= $vv['proposed'] !== null ? e(money($vv['proposed'])) : '-' ?></strong>
                            <?php if ($vv['now'] !== null): ?> · atual <?= e(money($vv['now'])) ?><?= $vv['pct'] !== null ? ' (' . ($vv['pct'] > 0 ? '+' : '') . (int) $vv['pct'] . '%)' : '' ?><?php endif; ?>
                            <?php if ($vv['table'] !== null): ?> · tabela <?= e(money($vv['table'])) ?><?php endif; ?>
                            · referência do Gabriel <?= (int) $vv['min'] ?>% a <?= (int) $vv['max'] ?>%
                        </span>
                        <span class="small muted jr-hint"><?= $r['built_on'] ? 'Enviado em ' . e(fmt_date(substr((string) $r['built_on'], 0, 10))) . ($r['built_by'] ? ' por ' . e($r['built_by']) : '') . '.' : '' ?><?= $r['adjusted'] ? ' Já houve pedido de ajuste: ' . e($r['adjusted']) : '' ?></span>
                    <?php else: ?>
                        <span class="small muted jr-hint"><?= $r['built_on'] ? ($r['what'] === 'dossiê' ? 'Pronto em ' : 'Montado em ') . e(fmt_date(substr((string) $r['built_on'], 0, 10))) . ($r['built_by'] ? ' por ' . e($r['built_by']) : '') . '.' : '' ?><?= $r['adjusted'] ? ' Já houve pedido de ajuste: ' . e($r['adjusted']) : '' ?></span>
                    <?php endif; ?>
                </div>
                <div class="jr-due">
                    <?php if ($dd < 0): ?><span class="tag bad">Atrasada há <?= (int) abs($dd) ?> <?= abs($dd) === 1 ? 'dia' : 'dias' ?></span><?php elseif ($dd === 0): ?><span class="tag warn">Hoje</span><?php else: ?><span class="tag">Em <?= (int) $dd ?> <?= $dd === 1 ? 'dia' : 'dias' ?></span><?php endif; ?>
                    <span class="small muted">Prazo <?= e(fmt_date(substr((string) $r['due_on'], 0, 10))) ?></span>
                </div>
                <div class="jr-who"><?php if (!empty($r['assignee'])): ?><span class="tag"><?= e($r['assignee']) ?></span><?php else: ?><span class="small muted">Sem responsável</span><?php endif; ?></div>
                <div class="jr-act">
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
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php elseif ($aba === 'renovacoes'): ?>
    <p class="muted small" style="margin:0 0 12px">Quem vence nos próximos <?= (int) $cfg['window'] ?> dias (ou já tem tarefa de renovação aberta), do mais próximo ao mais distante.</p>
    <?php if (!$renewals): ?>
        <div class="panel"><p class="muted" style="margin:0">Ninguém perto de vencer agora.</p></div>
    <?php else: ?>
        <div class="tbl-wrap jr-tbl"><table class="tbl">
            <thead><tr><th>Paciente</th><th>Plano</th><th>Vence</th><th>Última consulta</th><th>Onde está</th><th>Próximo passo</th></tr></thead>
            <tbody>
            <?php foreach ($renewals as $r): $nx = $r['next']; ?>
                <tr>
                    <td data-label="Paciente"><a href="<?= e(url(PatientController::ficha((int) $r['id'], 'jornada'))) ?>"><strong><?= e($r['name']) ?></strong></a></td>
                    <td data-label="Plano"><?= e($r['plan']) ?> <span class="small muted">· <?= e($typeShort[$r['type']] ?? '') ?></span></td>
                    <td class="num" data-label="Vence"><?= e(fmt_date($r['renewal'])) ?><br><span class="small muted"><?= $r['days'] === 0 ? 'hoje' : 'em ' . (int) $r['days'] . ' ' . ($r['days'] === 1 ? 'dia' : 'dias') ?></span></td>
                    <td class="num" data-label="Última consulta"><?php if ($r['last']['date']): ?><?= e(fmt_date($r['last']['date'])) ?><br><span class="small muted"><?= e($srcLabel[$r['last']['source']] ?? '') ?></span><?php else: ?><span class="muted">-</span><?php endif; ?></td>
                    <td data-label="Onde está"><span class="tag<?= $r['answer'] === 'nao_renova' ? ' bad' : ($r['answer'] === 'renova' ? ' ok' : '') ?>"><?= e($r['stage']) ?></span></td>
                    <td class="small" data-label="Próximo passo"><?php if ($nx): $meta = Journey::meta((string) $nx['code']); ?><?= e($meta[0]) ?><br><span class="muted"><?= e($nx['assignee'] ?: 'Sem responsável') ?> · <?= e(fmt_date(substr((string) $nx['due_on'], 0, 10))) ?></span><?php else: ?><span class="muted">-</span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>

<?php else: ?>
    <p class="muted small" style="margin:0 0 12px"><strong>Vencido</strong> = o plano venceu e ninguém decidiu ainda. Renove, ou tire da carteira com o motivo. Ele não vira inativo sozinho. Quem já saiu está na <a href="<?= e(url('/admin/pacientes?f=exited')) ?>">base de reativação</a>.</p>
    <?php if (!$expired): ?>
        <div class="panel"><p class="muted" style="margin:0">Nenhum plano vencido esperando decisão.</p></div>
    <?php else: ?>
        <div class="tbl-wrap jr-tbl"><table class="tbl">
            <thead><tr><th>Paciente</th><th>Plano</th><th>Venceu</th><th>Resposta</th><th>Grupo</th><th>O que fazer</th></tr></thead>
            <tbody>
            <?php foreach ($expired as $r): $id = (int) $r['id']; ?>
                <tr>
                    <td data-label="Paciente"><a href="<?= e(url(PatientController::ficha($id, 'jornada'))) ?>"><strong><?= e($r['name']) ?></strong></a></td>
                    <td data-label="Plano"><?= e($r['plan_name'] ?? '-') ?></td>
                    <td class="num" data-label="Venceu"><?= e(fmt_date(substr((string) $r['renewal_date'], 0, 10))) ?><br><span class="small muted">há <?= (int) abs($r['days']) ?> <?= abs($r['days']) === 1 ? 'dia' : 'dias' ?></span></td>
                    <td data-label="Resposta"><?= $r['answer'] ? '<span class="tag' . ($r['answer'] === 'nao_renova' ? ' bad' : '') . '">' . e(Journey::ANSWERS[$r['answer']]) . '</span>' : '<span class="muted">-</span>' ?></td>
                    <td class="small" data-label="Grupo"><?= $r['group'] === 'done' ? 'Já saiu do grupo' : ($r['group'] === 'pending' ? '<span class="tag warn">Falta sair do grupo</span>' : ($r['group'] === 'prior' ? '<span class="muted">Anterior ao sistema</span>' : '<span class="muted">-</span>')) ?></td>
                    <td data-label="O que fazer">
                        <div class="jr-act">
                            <a class="btn btn-sm" href="<?= e(url(PatientController::ficha($id, 'plano', 'renovar'))) ?>">Renovar</a>
                            <details class="jr-exit">
                                <summary class="btn btn-ghost btn-danger btn-sm">Inativar…</summary>
                                <form method="post" action="<?= e(url('/admin/pacientes/' . $id . '/jornada/inativar')) ?>" data-confirm="Inativar este paciente? Ele perde o acesso ao app e vai para a base de reativação.">
                                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                                    <label class="sr-only" for="rs<?= $id ?>">Motivo da saída</label>
                                    <select id="rs<?= $id ?>" name="reason" required>
                                        <option value="">Motivo…</option>
                                        <?php foreach ($exitReasons as $k => $lab): ?><option value="<?= e($k) ?>"><?= e($lab) ?></option><?php endforeach; ?>
                                    </select>
                                    <label class="sr-only" for="rn<?= $id ?>">Observação</label>
                                    <input class="input" id="rn<?= $id ?>" name="note" maxlength="255" placeholder="Observação (opcional)">
                                    <button class="btn btn-ghost btn-danger btn-sm" type="submit">Inativar</button>
                                </form>
                            </details>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
<?php endif; ?>
