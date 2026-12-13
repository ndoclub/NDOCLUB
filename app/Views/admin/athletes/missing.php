<div class="page-head"><h2>Atletas</h2></div>
<div class="panel" style="max-width:640px">
    <h3 class="sub">Falta um passo: importar o banco desta atualização</h3>
    <p>A área de Atletas usa 1 tabela nova, e ela ainda não existe no seu banco. O resto do sistema continua funcionando normalmente.</p>
    <ol>
        <li>Abra o <strong>phpMyAdmin</strong> e clique no banco <strong>nodaysoffclub</strong> (menu da esquerda).</li>
        <li>Clique na aba <strong>Importar</strong>.</li>
        <li>Em "Escolher arquivo", selecione <strong>database/atualizacao_15_atletas.sql</strong> (está na pasta do projeto).</li>
        <li>Clique em <strong>Executar</strong> (no fim da página).</li>
        <li>Volte aqui e atualize a página (<strong>Ctrl + F5</strong>).</li>
    </ol>
    <p class="muted small">Esse arquivo só cria a tabela nova. Não apaga nem muda nenhum dado que você já tem. Pode importar mais de uma vez sem problema.</p>
</div>
