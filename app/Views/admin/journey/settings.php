<?php
/** Ajustes da Jornada do paciente (Atualizações 11, 12, 12.1, 12.2 e 13). Os números padrão são os do documento do Gabriel. */
$v = fn(string $k, $d) => old($k, (string) $d);
// interruptor ligado: o que veio do formulário (se deu erro) ou o que está salvo
$apr = fn(string $k): bool => !empty($GLOBALS['NDO_OLD']) ? !empty(old('apr_' . $k)) : !empty($cfg['apr'][$k]);
$care = fn(string $k): bool => !empty($GLOBALS['NDO_OLD']) ? !empty(old('care_' . $k)) : ($k === 'athlete' ? !empty($cfg['athlete_on']) : !empty($cfg['care'][$k]));
$refShown = $cfg['ck_ref'] !== '' ? $cfg['ck_ref'] : \App\Services\JourneyCare::nextDow(\App\Services\JourneyCare::add(today(), 1), 6);
?>
<div class="page-head"><h2>Ajustes da Jornada</h2><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/jornada')) ?>">Voltar à Jornada</a></div>
<form method="post" action="<?= e(url('/admin/jornada/ajustes')) ?>" style="max-width:760px">
    <?= csrf_field() ?>

    <div class="panel">
        <h3>Quando a Jornada começa a valer</h3>
        <div class="form-grid">
            <div class="field"><label for="start">Início da Jornada</label><input class="input" type="date" id="start" name="start" value="<?= e($v('start', $cfg['start'])) ?>" required>
                <p class="hint">O que venceu <strong>antes</strong> deste dia vira "anterior ao sistema" e não conta como tarefa atrasada. Para cobrar renovações que já estavam em andamento, escolha uma data mais antiga.</p></div>
            <div class="field"><label for="window">Aba Renovações: mostrar quem vence em até (dias)</label><input class="input" type="number" id="window" name="window" min="15" max="365" value="<?= e($v('window', $cfg['window'])) ?>" required>
                <p class="hint">Só muda o que aparece na lista; não muda as tarefas.</p></div>
        </div>
    </div>

    <div class="panel">
        <h3>Prazos (do documento do Gabriel)</h3>
        <div class="form-grid">
            <div class="field"><label for="d_dossie">Dossiê pronto, dias antes da última consulta</label><input class="input" type="number" id="d_dossie" name="d_dossie" min="0" max="60" value="<?= e($v('d_dossie', $cfg['d_dossie'])) ?>" required></div>
            <div class="field"><label for="d_contato">Contato de renovação, dias antes do prazo</label><input class="input" type="number" id="d_contato" name="d_contato" min="0" max="90" value="<?= e($v('d_contato', $cfg['d_contato'])) ?>" required>
                <p class="hint">Vale para todos os planos: o contato nasce esta quantidade de dias antes do fim do plano (no Mensal, a mensagem do Mensal). Dá para adiar cada contato com "Adiar para…".</p></div>
            <div class="field"><label for="d_pausa">Recontato da pausa, dias depois de pausar</label><input class="input" type="number" id="d_pausa" name="d_pausa" min="1" max="365" value="<?= e($v('d_pausa', $cfg['d_pausa'])) ?>" required></div>
        </div>
        <div class="form-grid">
            <div class="field"><label for="raise_min">Reajuste de referência: de (%)</label><input class="input" type="number" id="raise_min" name="raise_min" min="0" max="100" value="<?= e($v('raise_min', $cfg['raise_min'])) ?>" required></div>
            <div class="field"><label for="raise_max">até (%)</label><input class="input" type="number" id="raise_max" name="raise_max" min="0" max="100" value="<?= e($v('raise_max', $cfg['raise_max'])) ?>" required>
                <p class="hint">Aparece na ficha de quem paga abaixo da tabela. É só uma referência: o valor final é você quem define.</p></div>
        </div>
    </div>

    <div class="panel">
        <h3>Prazos da Entrada</h3>
        <div class="form-grid">
            <div class="field"><label for="d_entry">Grupo e Welts: dias depois da Entrada aberta</label><input class="input" type="number" id="d_entry" name="d_entry" min="0" max="7" value="<?= e($v('d_entry', $cfg['d_entry'])) ?>" required>
                <p class="hint">Documento do Gabriel: até 24h depois do cadastro (1 dia).</p></div>
            <div class="field"><label for="d_agenda">Prazo sugerido da 1ª consulta e do formulário: dias depois da Entrada aberta</label><input class="input" type="number" id="d_agenda" name="d_agenda" min="0" max="14" value="<?= e($v('d_agenda', $cfg['d_agenda'])) ?>" required>
                <p class="hint">Só vale quando o dia da 1ª consulta não foi informado (ele já vem da conversão do lead ou do cadastro). O plano (1 dia útil) e o treino (2 dias úteis) contam a partir da consulta; fim de semana não conta, feriado não é descontado.</p></div>
        </div>
    </div>

    <div class="panel">
        <h3>Quem faz cada tarefa</h3>
        <p class="muted small" style="margin-top:0">Não precisa ter nome. <strong>Em branco, a tarefa aparece para a equipe toda</strong> (assistentes, estagiários e quem mais estiver no time) e quem for fazer usa "Passar…" para assumir; quem faz o quê fica no manual da equipe. Se preferir, escolha alguém da lista (os Responsáveis cadastrados) ou escreva um nome: ele aparece na tarefa e vale também para as tarefas abertas que ninguém passou para outra pessoa. Por enquanto a equipe não entra no sistema com login próprio.</p>
        <p class="muted small" style="margin:0 0 10px">Já tinha nomes escritos aqui? O botão <strong>Salvar e deixar sem nome fixo</strong>, no fim da página, limpa o nome do dossiê, dos contatos, do grupo, do plano, dos atletas e do 7º dia sem resposta. A aprovação, as consultas, o Suporte e o 14º dia continuam como estão.</p>
        <datalist id="team-names"><?php foreach ($team as $n): ?><option value="<?= e($n) ?>"><?php endforeach; ?></datalist>
        <div class="form-grid">
            <div class="field"><label for="who_dossie">Dossiê (montar)</label><input class="input" id="who_dossie" name="who_dossie" list="team-names" maxlength="40" placeholder="A equipe toda" value="<?= e($v('who_dossie', $cfg['who']['dossie'])) ?>"></div>
            <div class="field"><label for="who_ultima">Última consulta</label><input class="input" id="who_ultima" name="who_ultima" list="team-names" maxlength="40" placeholder="A equipe toda" value="<?= e($v('who_ultima', $cfg['who']['ultima'])) ?>"></div>
            <div class="field"><label for="who_contato">Contatos de renovação, retornos de consulta e recontato</label><input class="input" id="who_contato" name="who_contato" list="team-names" maxlength="40" placeholder="A equipe toda" value="<?= e($v('who_contato', $cfg['who']['contato'])) ?>"></div>
            <div class="field"><label for="who_suporte">Sair do grupo, aniversário e 4º dia sem resposta</label><input class="input" id="who_suporte" name="who_suporte" list="team-names" maxlength="40" placeholder="A equipe toda" value="<?= e($v('who_suporte', $cfg['who']['suporte'])) ?>"></div>
            <div class="field"><label for="who_grupo">Grupo no WhatsApp e Welts (Entrada)</label><input class="input" id="who_grupo" name="who_grupo" list="team-names" maxlength="40" placeholder="A equipe toda" value="<?= e($v('who_grupo', $cfg['who']['grupo'])) ?>"></div>
            <div class="field"><label for="who_consulta">Consultas e liberar o plano (Entrada)</label><input class="input" id="who_consulta" name="who_consulta" list="team-names" maxlength="40" placeholder="A equipe toda" value="<?= e($v('who_consulta', $cfg['who']['consulta'])) ?>"></div>
            <div class="field"><label for="who_plano">Montar o plano e a dieta (Entrada)</label><input class="input" id="who_plano" name="who_plano" list="team-names" maxlength="40" placeholder="A equipe toda" value="<?= e($v('who_plano', $cfg['who']['plano'])) ?>">
                <p class="hint">Quem estiver disponível pode pegar: use "Passar…" na tarefa.</p></div>
            <div class="field"><label for="who_treino">Montar o treino (Entrada, plano com treino)</label><input class="input" id="who_treino" name="who_treino" list="team-names" maxlength="40" placeholder="A equipe toda" value="<?= e($v('who_treino', $cfg['who']['treino'])) ?>">
                <p class="hint">Em branco, vale o mesmo nome das consultas. Se for o próprio aprovador, o sistema não pede aprovação (ninguém aprova o que ele mesmo fez).</p></div>
            <div class="field"><label for="who_aprovar">Quem aprova (plano, dieta, treino, dossiê e valor)</label><input class="input" id="who_aprovar" name="who_aprovar" list="team-names" maxlength="40" value="<?= e($v('who_aprovar', $cfg['who']['aprovar'])) ?>" required>
                <p class="hint">Fica na aba Aprovação da Jornada.</p></div>
        </div>
        <p class="hint">A <strong>confirmação D+1</strong>, o Modo Babá, o check-in e o contato da sexta não têm nome fixo: vão para o Responsável da ficha do paciente (atleta também); sem ele, para o plantão da semana (definido na própria Jornada); sem plantão, ficam sem responsável e aparecem para todos.</p>
    </div>

    <div class="panel">
        <h3>Aprovações do <?= e($cfg['who']['aprovar']) ?></h3>
        <p class="muted small" style="margin-top:0">O plano e a dieta da Entrada <strong>sempre</strong> passam pela aprovação. Aqui você escolhe o que mais precisa de aprovação antes de ir para o paciente. A equipe conclui a etapa, o pedido aparece na aba Aprovação da Jornada e, aprovado, segue; com ajuste pedido, volta para quem fez. Ao ligar um item, o que já estava pronto antes não pede aprovação.</p>
        <input type="hidden" name="apr_present" value="1">
        <div class="form-grid">
            <div class="field"><label class="checkbox"><input type="checkbox" name="apr_treino" value="1"<?= $apr('treino') ? ' checked' : '' ?>><span>Treino montado</span></label>
                <p class="hint">Quando alguém (que não seja o aprovador) conclui o treino do plano com treino.</p></div>
            <div class="field"><label class="checkbox"><input type="checkbox" name="apr_dossie" value="1"<?= $apr('dossie') ? ' checked' : '' ?>><span>Dossiê pronto (Gamma)</span></label>
                <p class="hint">Quando o dossiê é concluído, antes da última consulta.</p></div>
            <div class="field"><label class="checkbox"><input type="checkbox" name="apr_reajuste" value="1"<?= $apr('reajuste') ? ' checked' : '' ?>><span>Valor da renovação</span></label>
                <p class="hint">A equipe envia o valor proposto na ficha (aba Jornada); só depois de aprovado ele aparece como sugestão no Renovar.</p></div>
        </div>
    </div>

    <div class="panel" id="acompanhamento">
        <h3>Acompanhamento depois da Entrada</h3>
        <p class="muted small" style="margin-top:0">Modo Babá, check-in, contato da semana, aniversário e quem não responde. O sistema só cria o lembrete: quem faz o contato é a equipe, pelo WhatsApp, e registra se o paciente respondeu. Ao <strong>ligar</strong> um item, ele só vale daqui para frente (não cria tarefa do passado).</p>
        <input type="hidden" name="care_present" value="1">
        <div class="form-grid">
            <div class="field"><label class="checkbox"><input type="checkbox" name="care_baba" value="1"<?= $care('baba') ? ' checked' : '' ?>><span>Modo Babá de entrada</span></label>
                <p class="hint">Paciente novo (ou que voltou): 8 contatos em 4 semanas, na terça e na sexta, a partir da primeira terça ou sexta depois da confirmação do acesso (D+1). Quem renova não passa por ele; o Escalável também não.</p></div>
            <div class="field"><label class="checkbox"><input type="checkbox" name="care_routine" value="1"<?= $care('routine') ? ' checked' : '' ?>><span>Check-in quinzenal e contato da semana</span></label>
                <p class="hint">Depois do Modo Babá: check-in no sábado de 14 em 14 dias (o primeiro, entre 9 e 15 dias depois da liberação do plano) e um contato na sexta nas semanas sem check-in. No Escalável é igual, mas o segundo sábado (30 dias) é a reavaliação com fotos, e ele não passa pelo Modo Babá.</p></div>
            <div class="field"><label class="checkbox"><input type="checkbox" name="care_niver" value="1"<?= $care('niver') ? ' checked' : '' ?>><span>Mensagem de aniversário como tarefa</span></label>
                <p class="hint">Vira tarefa no dia do aniversário (a mensagem pronta é a de Aniversariantes). A tarefa mostra se o paciente autorizou receber mensagens.</p></div>
            <div class="field"><label class="checkbox"><input type="checkbox" name="care_esc" value="1"<?= $care('esc') ? ' checked' : '' ?>><span>Escalonar quem não responde</span></label>
                <p class="hint">Sem resposta há 4 dias: <?= e(\App\Services\Journey::whoLabel($cfg['who']['suporte'])) ?>. Há 7 dias: <?= e(\App\Services\Journey::whoLabel($cfg['who']['laranja'])) ?> (às quintas-feiras). Há 14 dias: <?= e(\App\Services\Journey::whoLabel($cfg['who']['vermelho'])) ?>. Acaba quando alguém registra que o paciente respondeu.</p></div>
            <div class="field"><label class="checkbox"><input type="checkbox" name="care_athlete" value="1"<?= $care('athlete') ? ' checked' : '' ?>><span>Treino dos atletas (segunda e quinta)</span></label>
                <p class="hint">Para quem tem a chave "É atleta" na ficha: toda <strong>segunda</strong> vira uma tarefa para coletar os treinos e as provas do fim de semana e, até a <strong>quinta</strong>, outra para enviar as orientações de treino da semana ou o plano de prova. Os contatos do atleta no Modo Babá, no check-in e na sexta seguem o Responsável da ficha, como os dos outros pacientes. Na Entrada, só começa depois da liberação do plano.</p></div>
        </div>
        <div class="form-grid">
            <div class="field"><label for="who_atleta">Treino dos atletas: quem coleta e envia</label><input class="input" id="who_atleta" name="who_atleta" list="team-names" maxlength="40" placeholder="A equipe toda" value="<?= e($v('who_atleta', $cfg['who']['atleta'])) ?>"></div>
            <div class="field"><label for="who_laranja">Sem resposta há 7 dias</label><input class="input" id="who_laranja" name="who_laranja" list="team-names" maxlength="40" placeholder="A equipe toda" value="<?= e($v('who_laranja', $cfg['who']['laranja'])) ?>"></div>
            <div class="field"><label for="who_vermelho">Sem resposta há 14 dias</label><input class="input" id="who_vermelho" name="who_vermelho" list="team-names" maxlength="40" placeholder="A equipe toda" value="<?= e($v('who_vermelho', $cfg['who']['vermelho'])) ?>"></div>
            <div class="field"><label for="ck_ref">Sábado de referência do check-in</label><input class="input" type="date" id="ck_ref" name="ck_ref" value="<?= e($v('ck_ref', $refShown)) ?>" required>
                <p class="hint">Só vale para quem já era paciente antes do sistema: o check-in cai neste sábado e de 14 em 14 dias. Precisa ser um sábado. Quem já fez um check-in segue a própria sequência.</p></div>
        </div>
    </div>

    <div class="form-actions"><button class="btn" type="submit">Salvar ajustes</button> <button class="btn btn-ghost" type="submit" name="clear_names" value="1" formnovalidate>Salvar e deixar sem nome fixo</button></div>
</form>
