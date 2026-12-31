<div class="page-head ppage-head">
    <div>
        <h2>Configurar</h2>
        <p class="muted small u-m-4-0-0">As listas que aparecem nos leads. Nada é apagado: desative para esconder.</p>
    </div>
</div>

<div class="cfg-cols">
<section class="panel">
    <h3>Origens</h3>
    <p class="muted small u-mt-n6">De onde o lead veio. Os leads já cadastrados mantêm a origem, mesmo se ela for desativada.</p>
    <?php foreach ($sources as $s): ?>
        <form class="cfg-row<?= $s['active'] ? '' : ' tag-soft' ?>" method="post" action="<?= e(url('/admin/crm/origens/' . (int) $s['id'])) ?>">
            <?= csrf_field() ?>
            <label class="sr-only" for="src<?= (int) $s['id'] ?>">Nome da origem</label>
            <input class="input" id="src<?= (int) $s['id'] ?>" name="name" maxlength="60" value="<?= e($s['name']) ?>" required>
            <label class="checkbox cfg-act"><input type="checkbox" name="active" value="1"<?= $s['active'] ? ' checked' : '' ?>><span>Ativa</span></label>
            <span class="small muted cfg-n"><?= (int) $s['leads'] ?> <?= (int) $s['leads'] === 1 ? 'lead' : 'leads' ?></span>
            <button class="btn btn-ghost btn-sm" type="submit">Salvar</button>
        </form>
    <?php endforeach; ?>
    <form class="cfg-row cfg-add" method="post" action="<?= e(url('/admin/crm/origens')) ?>">
        <?= csrf_field() ?>
        <label class="sr-only" for="src_new">Nova origem</label>
        <input class="input" id="src_new" name="name" maxlength="60" placeholder="Nova origem (ex.: Palestra na academia)" required>
        <button class="btn btn-sm" type="submit"><?= icon('plus', 16) ?> Adicionar</button>
    </form>
</section>

<section class="panel">
    <h3>Etapas do funil</h3>
    <p class="muted small u-mt-n6">A ordem é o número da esquerda. "Ganhou" e "Perdeu" são as etapas finais e ficam sempre no fim: quem as usa são os botões "Converter em paciente" e "Marcar como Perdeu" da ficha. Marque "Conta cobranças" na etapa em que você cobra o retorno do lead (hoje, Proposta enviada/Negociação): os cartões dela mostram "Cobranças: N de <?= (int) $chaseMax ?>" (cada "Sem resposta" soma 1).</p>
    <?php foreach ($stages as $st): $fixed = $st['kind'] !== 'open'; ?>
        <form class="cfg-row<?= $st['active'] ? '' : ' tag-soft' ?>" method="post" action="<?= e(url('/admin/crm/etapas/' . (int) $st['id'])) ?>">
            <?= csrf_field() ?>
            <?php if ($fixed): ?><span class="cfg-ord muted" title="Etapa final" aria-hidden="true">·</span>
            <?php else: ?><label class="sr-only" for="so<?= (int) $st['id'] ?>">Ordem</label><input class="input cfg-ord" type="number" min="1" max="98" id="so<?= (int) $st['id'] ?>" name="sort_order" value="<?= (int) $st['sort_order'] ?>"><?php endif; ?>
            <label class="sr-only" for="sn<?= (int) $st['id'] ?>">Nome da etapa</label>
            <input class="input" id="sn<?= (int) $st['id'] ?>" name="name" maxlength="60" value="<?= e($st['name']) ?>" required>
            <?php if ($fixed): ?><span class="small muted cfg-act"><?= $st['kind'] === 'won' ? 'final · Ganhou' : 'final · Perdeu' ?></span>
            <?php else: ?><label class="checkbox cfg-act"><input type="checkbox" name="active" value="1"<?= $st['active'] ? ' checked' : '' ?>><span>Ativa</span></label>
                <label class="checkbox cfg-act" title="Mostra o contador de cobranças (quantas vezes você já cobrou o retorno) nos leads desta etapa"><input type="checkbox" name="chase" value="1"<?= !empty($st['chase']) ? ' checked' : '' ?>><span>Conta cobranças</span></label><?php endif; ?>
            <span class="small muted cfg-n"><?= (int) $st['leads'] ?> <?= (int) $st['leads'] === 1 ? 'lead' : 'leads' ?></span>
            <button class="btn btn-ghost btn-sm" type="submit">Salvar</button>
        </form>
    <?php endforeach; ?>
    <form class="cfg-row cfg-add" method="post" action="<?= e(url('/admin/crm/etapas')) ?>">
        <?= csrf_field() ?>
        <label class="sr-only" for="stage_new">Nova etapa</label>
        <input class="input" id="stage_new" name="name" maxlength="60" placeholder="Nova etapa (entra antes de Ganhou)" required>
        <button class="btn btn-sm" type="submit"><?= icon('plus', 16) ?> Adicionar</button>
    </form>
</section>

<section class="panel">
    <h3>Motivos de perda</h3>
    <p class="muted small u-mt-n6">Aparecem quando um lead é marcado como Perdeu. Os leads que já perderam mantêm o motivo, mesmo se ele for desativado.</p>
    <?php foreach ($reasons as $rs): ?>
        <form class="cfg-row<?= $rs['active'] ? '' : ' tag-soft' ?>" method="post" action="<?= e(url('/admin/crm/motivos/' . (int) $rs['id'])) ?>">
            <?= csrf_field() ?>
            <label class="sr-only" for="rs<?= (int) $rs['id'] ?>">Motivo da perda</label>
            <input class="input" id="rs<?= (int) $rs['id'] ?>" name="name" maxlength="80" value="<?= e($rs['name']) ?>" required>
            <label class="checkbox cfg-act"><input type="checkbox" name="active" value="1"<?= $rs['active'] ? ' checked' : '' ?>><span>Ativo</span></label>
            <span class="small muted cfg-n"><?= (int) $rs['leads'] ?> <?= (int) $rs['leads'] === 1 ? 'lead' : 'leads' ?></span>
            <button class="btn btn-ghost btn-sm" type="submit">Salvar</button>
        </form>
    <?php endforeach; ?>
    <form class="cfg-row cfg-add" method="post" action="<?= e(url('/admin/crm/motivos')) ?>">
        <?= csrf_field() ?>
        <label class="sr-only" for="reason_new">Novo motivo</label>
        <input class="input" id="reason_new" name="name" maxlength="80" placeholder="Novo motivo (ex.: Mudou de cidade)" required>
        <button class="btn btn-sm" type="submit"><?= icon('plus', 16) ?> Adicionar</button>
    </form>
</section>

<section class="panel">
    <h3>Perdidos: prazos dos contatos</h3>
    <p class="muted small u-mt-n6">Quem Perdeu entra no quadro Perdidos, com uma coluna para cada prazo. Escreva os dias (de 1 a 5 prazos, separados por vírgula; o primeiro só a partir de <?= (int) $minDays ?> dias). O 1º contato é esses dias depois da perda; cada contato registrado marca o seguinte, contando do dia em que ele foi feito. Depois do último prazo, os contatos terminam (o lead continua na Base para conversão, que já recebe todo lead perdido). "Não contatar" na ficha tira o lead do quadro e da Base.</p>
    <form class="cfg-row cfg-add" method="post" action="<?= e(url('/admin/crm/reativacao/cadencia')) ?>">
        <?= csrf_field() ?>
        <label class="sr-only" for="cad_days">Dias depois da perda</label>
        <input class="input" id="cad_days" name="days" maxlength="40" value="<?= e(implode(', ', $recDays)) ?>" inputmode="numeric" placeholder="15, 30, 45, 60, 75" required>
        <span class="small muted">dias</span>
        <button class="btn btn-sm" type="submit">Salvar prazos</button>
    </form>
    <p class="hint">Hoje: contatos aos <?= e(implode(', ', $recDays)) ?> dias; depois, os contatos terminam. A mudança vale para os próximos contatos; os já agendados continuam nas datas marcadas.</p>
</section>

<section class="panel">
    <h3>Cobranças da proposta</h3>
    <p class="muted small u-mt-n6">Em Proposta enviada/Negociação o contato precisa de um <strong>Resultado</strong>, e é ele que faz a conta: <strong>Sem resposta</strong> soma 1 cobrança; <strong>Conversamos</strong> e <strong>Pediu para retornar depois</strong> zeram a conta (e exigem a data do retorno); <strong>Enviei informações</strong> não muda nada; <strong>Sem interesse agora</strong> sugere marcar como Perdeu. Mudar de etapa também zera a conta. O lead aparece como "hora de decidir" quando junta <?= (int) $chaseMax ?> "Sem resposta" ou fica <?= (int) $chaseDays ?> dias na etapa. Nada muda sozinho de etapa.</p>
    <form method="post" action="<?= e(url('/admin/crm/cobrancas')) ?>">
        <?= csrf_field() ?>
        <div class="form-grid lc-grid">
            <div class="field"><label for="chase_max">"Sem resposta" até decidir</label>
                <input class="input" id="chase_max" name="chase_max" type="number" min="1" max="10" value="<?= (int) $chaseMax ?>" required inputmode="numeric">
                <p class="hint">Padrão 3.</p></div>
            <div class="field"><label for="chase_steps">Dias das cobranças</label>
                <input class="input" id="chase_steps" name="chase_steps" type="text" value="<?= e(implode(', ', $chaseSteps)) ?>" required inputmode="numeric" placeholder="1, 3, 7">
                <p class="hint">O sistema sugere cobrar nestes dias depois da proposta (padrão 1, 3 e 7). Se o lead responde e combina uma data, os dias recomeçam nessa data. É só uma sugestão: você escolhe a data.</p></div>
            <div class="field"><label for="chase_days">Dias na etapa até decidir</label>
                <input class="input" id="chase_days" name="chase_days" type="number" min="7" max="180" value="<?= (int) $chaseDays ?>" required inputmode="numeric">
                <p class="hint">Padrão 30. Conta desde que o lead entrou na etapa.</p></div>
        </div>
        <div class="form-actions"><button class="btn btn-sm" type="submit">Salvar</button></div>
    </form>
</section>

<section class="panel">
    <h3>Tela inicial do Funil</h3>
    <p class="muted small u-mt-n6">Qual tela abre quando você clica em "Funil" no menu (CRM). As três continuam no botão "Ver como": por etapa, Follow-up (por prazo do retorno) e Lista mostram os mesmos leads, só de jeitos diferentes.</p>
    <form method="post" action="<?= e(url('/admin/crm/tela-inicial')) ?>">
        <?= csrf_field() ?>
        <?php foreach (\App\Services\Leads::HOME_VIEWS as $k => $label): ?>
            <label class="checkbox mb"><input type="radio" name="view" value="<?= e($k) ?>"<?= $homeView === $k ? ' checked' : '' ?>><span><?= e($label) ?></span></label>
        <?php endforeach; ?>
        <button class="btn btn-ghost btn-sm" type="submit">Salvar</button>
    </form>
</section>
</div>
