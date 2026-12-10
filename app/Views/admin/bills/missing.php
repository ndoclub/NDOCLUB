<div class="page-head"><h2>Contas a pagar</h2></div>
<div class="panel" style="max-width:640px">
    <h3 class="sub">Falta um passo: importar o banco desta atualização</h3>
    <p>O Contas a pagar usa 3 tabelas novas, e elas ainda não existem no seu banco. O resto do sistema continua funcionando normalmente.</p>
    <ol>
        <li>Abra o <strong>phpMyAdmin</strong> e clique no banco <strong>nodaysoffclub</strong> (menu da esquerda).</li>
        <li>Clique na aba <strong>Importar</strong>.</li>
        <li>Em "Escolher arquivo", selecione <strong>database/atualizacao_14_contas_a_pagar.sql</strong> (está na pasta do projeto).</li>
        <li>Clique em <strong>Executar</strong> (no fim da página).</li>
        <li>Volte aqui e atualize a página (<strong>Ctrl + F5</strong>).</li>
    </ol>
    <p class="muted small">Esse arquivo só cria as tabelas novas. Não apaga nem muda nenhum dado que você já tem. Pode importar mais de uma vez sem problema.</p>
</div>
