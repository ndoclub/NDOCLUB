# No Days Off Club — MVP (PHP + MySQL + XAMPP)

Sistema web responsivo (feito para o celular, instalável como app/PWA) para os pacientes do
Gabriel. A ideia central é um ciclo simples:

**ação → pontos → ranking do mês → troca por brinde → post no feed → volta no dia seguinte.**

> ⚠️ **Dados reais:** este MVP foi feito para rodar no seu computador com **pacientes fictícios**.
> Antes de colocar pacientes reais, o desenvolvedor precisa revisar a segurança e um(a)
> advogado(a) precisa revisar o Termo de Consentimento (tela `/termos`). Veja a seção 9.

---

## 1. O que o MVP entrega

### Para o paciente (no celular)
| Módulo | O que faz |
|---|---|
| **Login e primeiro acesso** | Entra com e-mail e senha. No primeiro acesso troca a senha provisória e aceita o termo de consentimento. |
| **Início** | Sequência de dias seguidos, semana, pontos, posição no ranking, nível, contador de renovação, aviso fixo do Gabriel, atalhos. |
| **Check-in de 10 segundos** | Sono, água e dieta em toques. Vale pontos 1× por dia e alimenta a sequência (streak). |
| **Seu plano e renovação** | Cartão com o **plano** (Trimestral, Semestral, Anual), **dias restantes**, barra de progresso e "válido até". Selo verde (mais de 15 dias), amarelo (8 a 15) e vermelho (7 ou menos / vencido) + botão **Renovar pelo WhatsApp** (a mensagem já leva o nome do plano). No vermelho, uma **faixa de aviso** aparece em todas as telas. O paciente **nunca vê valores em R$**. |
| **Treino** | Treinos gerais (A/B/C) e treinos individuais criados pelo Gabriel; botão **Treino feito** + calendário do mês. |
| **Dieta** | Link (WebDiet ou outro) e/ou PDF privado + recados do Gabriel. |
| **Feed da comunidade** | Posts com foto, curtidas, comentários, tema do dia, denúncia, regras de convivência, mural fixo do Gabriel. |
| **Pontos, extrato e níveis** | Extrato completo; níveis Bronze / Prata / Ouro / Black (nunca rebaixam). |
| **Ranking mensal** | Soma dos pontos do mês; zera todo mês. **Não** mexe no saldo da loja. |
| **Loja** | Troca pontos por brindes; o Gabriel aprova/entrega manualmente. |
| **Evolução** | Peso e cintura com gráfico (só o paciente e a equipe veem). |
| **Perfil** | Foto, dados, trocar senha. |
| **Perfil esportivo** | Para quem treina: modalidades (Corrida, Musculação, Hyrox, Natação...), se tem assessoria, se compete e a próxima prova. O paciente edita o dele e escolhe se mostra as **modalidades** no perfil da comunidade (assessoria e provas nunca aparecem para outros). |

### Para o Gabriel (painel `/admin`, funciona no celular e no computador)
**Painel** (tela inicial, duas abas: **Operação**, que abre primeiro, com o que fazer hoje: parcelas para cobrar, renovações e o Follow-up de leads; e **Visão executiva**: pontos de atenção, pacientes em carteira, vendido, recebido, taxa de renovação, evolução financeira, carteira por plano/sexo/modalidade, crescimento e equipe) · **CRM** (leads: cadastro rápido, lista com busca e filtros, ficha com linha do tempo, próximo retorno, "Não contatar" e WhatsApp com mensagem pronta; hoje só para testar, até existir login por pessoa) · **Aniversários** (data de nascimento opcional na ficha, aniversariantes de hoje e dos próximos dias com botão de WhatsApp e mensagem pronta e editável, caixinha de autorização para receber mensagens) · Painel com indicadores e **quanto está para renovar nos próximos 30 dias (R$)** · **risco de renovação** (quem vence logo, com botão de
WhatsApp) · **planos e valores** (só o admin vê R$) · pacientes (cadastro com plano e "valor combinado",
renovar com a duração do plano e bônus, pontos manuais, dieta, senha provisória, exclusão LGPD) · **lista de pacientes completa** (status Ativo/Vencido/Inativo, vencimento, consultas "x de y" por plano, responsável da equipe, ordenar clicando na coluna, filtros por vencimento 15/30 dias, status, responsável e consultas, atribuição em lote) · **responsáveis** ("modo babá": quem cuida de quais pacientes) · **importação de pacientes por planilha** (modelo oficial em Excel, prévia antes de salvar, duplicados e erros) ·
**atletas** (etiquetas de modalidade nos pacientes, filtros Atletas / Competem / Sem assessoria / por modalidade,
cartão **Próximas provas** no painel, tela Modalidades) · **financeiro** (pagamento já no cadastro do paciente, vendido × já caiu × falta cair, cartão que cai sozinho em dia útil com taxa
e valor líquido, Pix para cobrar com WhatsApp e comprovante, agenda de recebíveis dos próximos 12 meses, e valores em R$, US$ e €) · **contas a pagar** (contas fixas que repetem todo mês, avulsas, equipe/PJs e impostos, com "Paguei", comprovante e aviso de vencimento; só o admin vê) · treinos · moderação do feed e denúncias · mural fixado · loja e
resgates · regras de pontos · ranking · configurações (limites dos selos, WhatsApp, níveis, versão
do termo) · auditoria.

### Segurança já incluída
Senhas com `password_hash` · proteção contra CSRF em todo formulário · limite de tentativas de login ·
sessão com cookie protegido · consultas preparadas (PDO) contra SQL injection · escape de toda saída
(XSS) · CSP **sem JavaScript e sem estilo escrito dentro do HTML** (desde a Atualização 17, nenhuma tela usa `style="..."`) · fotos e PDFs **privados** (só abrem logado; dieta só para o dono
e o admin) · fotos reprocessadas (remove dados de GPS/EXIF) · pastas internas bloqueadas pelo `.htaccess`.

---

### Identidade visual (tema claro e modo escuro)
Todo o visual fica em um único arquivo: `assets/css/app.css`. As cores estão no começo dele (bloco `:root`):
`--bg` (fundo off-white), `--card` (cartões), `--ink` (preto da logo), `--mute` (texto de apoio) e as cores de
status `--ok`, `--warn`, `--bad`. Para mudar o clima do app inteiro, troque esses valores. As logos têm
versão escura (`logo-*.svg`, usadas hoje) e branca (`logo-*-branco.svg`, para fundos pretos).

**Painel admin (desde a 08.3):** usa as cores da logo circular (vinho `#670001`, greige `#9D897B`, creme `#F6F3E3`). Elas estão no bloco *Atualização 08.3* no fim de `assets/css/app.css`, dentro de `body.admin { ... }` — por isso só valem no `/admin`; o app do paciente segue com as cores do bloco `:root` acima.

## 2. Como o código está organizado (pronto para crescer)

```
nodaysoffclub/
├─ index.php               ← porta de entrada (tudo passa por aqui)
├─ .htaccess               ← URLs limpas + bloqueios de segurança
├─ config/config.php       ← banco, fuso, modo debug (NÃO vai para o GitHub)
├─ database/
│   ├─ schema.sql          ← cria o banco, as tabelas e os dados iniciais
│   └─ demo_data.sql       ← pacientes FICTÍCIOS para testar
├─ app/
│   ├─ routes.php          ← mapa de URLs (uma linha por página)
│   ├─ Core/               ← motor: DB, Router, Auth, View, Upload, Middleware, Xlsx (leitor de planilha), Charts (gráficos SVG do painel)
│   ├─ Services/           ← regras de negócio: Points, Ranking, Levels, Streak, Renewal, Settings, Audit, PatientImport (importação), ImportTemplate, Insights (números do painel gerencial), Birthdays (aniversariantes)
│   ├─ Resources/          ← modelo-importacao-pacientes.xlsx (modelo oficial; só baixa pelo painel admin)
│   ├─ Controllers/        ← uma classe por módulo (+ Admin/)
│   └─ Views/              ← telas (HTML + PHP)
├─ assets/                 ← css, js, logo, ícones, fontes (tudo local, sem CDN)
├─ storage/                ← uploads privados e logs (fora do acesso público)
├─ manifest.webmanifest, sw.js, offline.html   ← PWA
```

**Regras de ouro do projeto (já estão no código):**
- `points_ledger` (extrato) é a **fonte da verdade**. Saldo = soma do extrato; ranking do mês = soma
  só do mês. Nada de "campo de saldo" que possa ficar errado.
- Todo ponto nasce de uma **regra** (tabela `point_rules`) com limite por dia — o Gabriel ajusta em
  *Admin → Regras de pontos* sem mexer em código.
- Cada pessoa só pontua uma vez por ação/post (evita "farmar" ponto).

### Como adicionar uma página nova (exemplo)
1. Linha em `app/routes.php`: `$router->get('/desafios', 'ChallengeController@index', ['auth','patient']);`
2. Classe `app/Controllers/ChallengeController.php` com o método `index()`.
3. Tela em `app/Views/patient/challenges.php`.
4. Se tiver regra de pontos nova: um registro em *Admin → Regras de pontos* (não precisa de código).

### Migrar para Laravel no futuro
A estrutura (Controllers / Services / Views / rotas separadas) foi pensada para isso: os Services
viram Services/Actions do Laravel, as Views viram Blade, `schema.sql` vira migrations e o painel
admin pode virar Filament. Nada do MVP precisa ser jogado fora.

---

## 3. Instalação no XAMPP (passo a passo)

**Requisitos:** XAMPP com **PHP 8.1 ou mais novo** (baixe a versão mais recente em apachefriends.org).

1. **Copie a pasta** `nodaysoffclub` inteira para `C:\xampp\htdocs\` (Mac: `/Applications/XAMPP/htdocs/`).
   Ficará `C:\xampp\htdocs\nodaysoffclub\index.php`.
2. Abra o **XAMPP Control Panel** e clique em **Start** em **Apache** e em **MySQL**.
3. Habilite as URLs limpas (só se ainda não estiver): em `C:\xampp\apache\conf\httpd.conf` confirme que existe a linha
   `LoadModule rewrite_module modules/mod_rewrite.so` (sem `#` na frente) e que, na seção
   `<Directory "C:/xampp/htdocs">`, está `AllowOverride All`. Se mudar algo, reinicie o Apache.
   *(Na instalação padrão do XAMPP isso já vem pronto.)*
4. Abra **http://localhost/phpmyadmin** → aba **Importar** → escolha `database/schema.sql` → **Importar**.
   Isso cria o banco `nodaysoffclub`, todas as tabelas e o usuário admin.
5. Ainda no phpMyAdmin: selecione o banco `nodaysoffclub` (menu da esquerda) → **Importar** →
   `database/demo_data.sql` → **Importar**. (São os pacientes de mentira para testar.)
   *(Os planos Trimestral, Semestral e Anual já vêm criados, sem valores. Você preenche em* **Admin → Planos**.*)*
6. Confira `config/config.php`: no XAMPP padrão (usuário `root`, senha vazia) **não precisa mudar nada**.
   Se o seu MySQL tiver senha, coloque em `'pass'`.
7. Abra **http://localhost/nodaysoffclub/** no navegador. Deve aparecer a tela de login preta com a logo.

### Já instalou antes? Atualização 01 (planos e valores)
Quem já importou o `schema.sql` **não precisa refazer o banco** (e não perde nenhum dado):
1. Atualize os arquivos do projeto (`git pull`, ou copie a pasta nova por cima).
2. phpMyAdmin → clique no banco **nodaysoffclub** (menu da esquerda) → aba **Importar** →
   escolha `database/atualizacao_01_planos.sql` → **Executar**. Pode rodar de novo sem problema.
   *(Funciona no MariaDB que vem no XAMPP. Se usar MySQL 8 puro, avise o desenvolvedor.)*
3. Abra o app com **Ctrl + F5** (limpa o cache) e vá em **Admin → Planos** preencher os valores.

### Atualização 02 (perfil esportivo / atletas)
Mesmo processo da atualização 01, **depois** dela (se ainda não rodou a 01, rode primeiro):
1. Atualize os arquivos do projeto (`git pull`, ou copie a pasta nova por cima).
2. phpMyAdmin → banco **nodaysoffclub** → aba **Importar** → `database/atualizacao_02_atletas.sql` → **Executar**.
   Cria as tabelas de modalidades e perfil esportivo e as 4 modalidades iniciais. Não apaga nada.
   *(O final do arquivo tem um bloco opcional que transforma alguns pacientes de teste em atletas, para você ver na tela.)*
3. **Ctrl + F5** e abra **Admin → Modalidades**.

### Atualização 03 (financeiro: moedas, parcelas e recebíveis)
Mesmo processo, **depois** das atualizações 01 e 02:
1. Atualize os arquivos do projeto (`git pull`, ou copie a pasta nova por cima).
2. phpMyAdmin → banco **nodaysoffclub** → aba **Importar** → `database/atualizacao_03_financeiro.sql` → **Executar**.
   Cria as tabelas de pagamentos e parcelas e acrescenta a moeda aos valores. Não apaga nada.
3. *(Opcional, só para ver as telas cheias)* importe também `database/demo_financeiro.sql`: cria pagamentos **fictícios** só para os pacientes de teste. Rode uma vez.
4. **Ctrl + F5** e abra **Admin → Financeiro**.

> As regras do Financeiro foram refeitas na **Atualização 04** (logo abaixo). Leia a 04 para saber como funciona hoje.

### Atualização 04 (Financeiro v2: pagamento no cadastro, cartão automático, Pix para cobrar, taxas)
Mesmo processo, **depois** das atualizações 01, 02 e 03:
1. Atualize os arquivos do projeto (`git pull`, ou copie a pasta nova por cima).
2. phpMyAdmin → clique no banco **nodaysoffclub** (menu da esquerda) → aba **Importar** → `database/atualizacao_04_financeiro_v2.sql` → **Executar**.
   Acrescenta as colunas de bandeira/taxa/líquido/comprovante e cria a tabela de taxas. Não apaga nada.
   **Importe antes de abrir o sistema**, senão as telas de pagamento dão erro.
3. *(Opcional, só para ver as telas cheias)* importe `database/demo_financeiro.sql`. **Atenção:** esta versão **apaga e recria** os pagamentos dos pacientes de teste (`...teste@exemplo.com`) com datas relativas a hoje. Só os fictícios são mexidos.
4. **Ctrl + F5** e abra **Admin → Financeiro**.
5. Abra **Financeiro → Taxas do cartão** e preencha as porcentagens do contrato da maquininha (veja abaixo). Vem **vazia** de propósito: eu não chuto percentual.

**Como o Financeiro funciona agora**
- **Novo paciente já com pagamento:** em *Novo paciente* há a seção **Pagamento** (valor, forma, parcelas, data da 1ª e, no cartão, bandeira). Ao salvar, o contrato e as parcelas já aparecem em Financeiro. Se escolher "Só cadastrar", nada é lançado.
- **Vendido** (faturamento do mês) = o valor **cheio** dos contratos vendidos no mês. **Já caiu** = o que realmente entrou no mês (**líquido**). **Falta cair** = o que ainda vai entrar no mês. Zero aparece como "—" para não confundir.
- **Cartão de crédito (em reais):** cai **sozinho** na data do vencimento. Se a data cai em sábado, domingo ou feriado nacional, passa para o **próximo dia útil**. Não tem botão "Recebi" nem "Desfazer". O valor mostrado nos recebíveis é o **líquido** (já descontada a taxa).
- **Taxas do cartão:** tela *Financeiro → Taxas do cartão*, por bandeira (Visa, Mastercard, Elo, Amex, Hipercard, Outra) e faixa (à vista, 2–6x, 7–12x). Ao lançar uma venda no cartão, o sistema sugere a taxa da tabela; você pode digitar outra na hora. A taxa fica **gravada na venda**: mudar a tabela depois não altera vendas antigas.
- **Pix (à vista ou parcelado):** combine com o paciente o dia de cada parcela. No dia, a parcela aparece em **Pix para cobrar e conferir** (e como número no menu **Financeiro** e no Painel). Botão **Cobrar** abre o WhatsApp com a mensagem pronta; quando cair, **Recebi** (com **comprovante** em foto ou PDF, opcional). O contador mostra, por exemplo, "3 de 6 pago".
- **Dólar/euro, Wise, dinheiro, outro:** continuam manuais ("Recebi"). Em dólar/euro você informa **quantos reais caíram**; nunca somamos US$ ou € com R$.
- **Cancelar parcela:** para chargeback ou paciente que parou de pagar. A parcela sai de todos os totais e pode ser **Reativada**.
- Feriados considerados: só os **nacionais** (mais Carnaval, Sexta-feira Santa e Corpus Christi). Feriado de cidade não entra.
- **Notificação push** (aviso no celular no dia da cobrança) ainda **não existe**: por enquanto a tarefa do dia aparece no Painel e no número do menu Financeiro.
- **Reajuste de plano:** se você mudar o valor de um plano, quem já está nele **mantém o valor antigo até a próxima renovação**.
- Tudo isso é **só do admin**. O paciente nunca vê valores, parcelas, taxas nem comprovantes. Ao excluir um paciente (LGPD), os pagamentos e os arquivos de comprovante dele também são apagados.
- Se algum contrato de cartão já estava vencido antes da atualização, as parcelas vencidas viram "recebidas" sozinhas no primeiro acesso ao Financeiro. É esperado.

### Atualização 05 (Pacientes v2: status, vencimento, consultas e responsáveis)
Mesmo processo, **depois** das atualizações 01 a 04:
1. Atualize os arquivos do projeto (`git pull`, ou copie a pasta nova por cima).
2. phpMyAdmin → clique no banco **nodaysoffclub** (menu da esquerda) → aba **Importar** → `database/atualizacao_05_pacientes.sql` → **Executar**.
   Acrescenta a cota de consultas nos planos, o campo "responsável" no paciente e as tabelas de consultas e responsáveis. Não apaga nada.
   **Importe antes de abrir o sistema.**
3. *(Opcional, só para ver as telas cheias)* importe `database/demo_pacientes.sql`: cria 3 responsáveis **fictícios**, atribui os pacientes de teste e lança consultas de exemplo.
   Ele também preenche a cota de consultas dos planos **só onde estiver em branco** (Trimestral 2, Semestral 4, Anual 8: é exemplo, troque pelos números reais).
4. **Ctrl + F5**, abra **Admin → Planos** → **Editar** e preencha **"Consultas presenciais incluídas"** de cada plano (o Gabriel sabe os números).
5. Abra **Admin → Responsáveis** e cadastre as 3 estagiárias.

**Como a lista de pacientes funciona agora**
- **Colunas:** Paciente · Status · Plano (com valor) · Vencimento (data + quantos dias faltam) · Consultas ("2 de 4", restam, ou "completa") · Responsável. **Pontos** ficam no Ranking e na ficha; **Visto por último** fica na ficha do paciente (etiqueta no topo, amarela se ele sumiu). Quem não abre o app há 7 dias ou mais ganha o aviso **sumido** ao lado do status, e o botão **Sumidos** continua filtrando.
- **Status:** *Ativo* = plano em dia (vence hoje ou depois). *Vencido* = o plano venceu e ninguém decidiu ainda (desde a Atualização 11 esse caso se chama **Vencido**; antes aparecia como "Inativo"). *Inativo* = o time decidiu que o paciente saiu e registrou o motivo (Atualização 11). *Desativado* = conta bloqueada, sem motivo de saída. *Sem data* = ainda sem vencimento. Ativo, Vencido e Sem data são calculados sozinhos pela data de vencimento.
- **Ordenar:** clique no título da coluna (clicar de novo inverte; a setinha mostra o sentido). Também dá para escolher em **Ordenar** (fica útil no celular). Padrão: nome de A a Z.
- **Filtros** (combinam entre si e com os botões Em dia, Vencem logo, Atletas...): **Status**, **Vencimento** (vencidos, 0 a 7, 8 a 15, 16 a 30, 31 a 60, mais de 60 dias, sem data: serve para o plano de ação "vence em 15 dias, 30 dias..."), **Responsável** (cada estagiária ou "sem responsável"), **Consultas** (ainda têm a fazer, cota completa, nenhuma feita, plano sem cota), além de Plano e Modalidade. "Limpar filtros" volta ao começo.
- **Consultas presenciais:** cada plano tem uma **cota** (Admin → Planos). Na ficha do paciente, aba **Acompanhamento** → painel **Consultas presenciais**, você registra cada consulta com a data e uma observação opcional (dá para lançar várias de uma vez, útil para quem já fez consultas antes do sistema). Ao **renovar** o plano o contador recomeça do zero; as consultas antigas ficam no histórico como "anterior". Registrou errado? **Apagar**.
- **Responsáveis (modo babá):** por enquanto as estagiárias **não entram no sistema**: é só uma etiqueta. Para atribuir em massa: na lista, marque os pacientes (a caixinha do topo marca todos os que aparecem), escolha a estagiária em **"Atribuir os marcados a…"** e clique **Aplicar**. Dica: filtre por "Sem responsável" e marque todos para distribuir de uma vez. Também dá para escolher o responsável no cadastro e na ficha de cada paciente. Responsável não é apagado, só desativado.
- **Privacidade:** responsável e consultas são só do painel do admin. O paciente nunca vê. Ao excluir um paciente (LGPD), as consultas dele também são apagadas.
- **Ainda não existe:** login próprio para as estagiárias (cada uma ver só os pacientes dela, sem valores). Fica para uma próxima etapa, junto com a revisão de segurança.

### Atualização 06 (Importação de pacientes por planilha)
Mesmo processo, **depois** das atualizações 01 a 05:
1. Atualize os arquivos do projeto (`git pull`, ou copie a pasta nova por cima).
2. phpMyAdmin → clique no banco **nodaysoffclub** (menu da esquerda) → aba **Importar** → `database/atualizacao_06_importacao.sql` → **Executar**.
   Acrescenta um único campo (`app_access`): quem pode entrar no app. Todos os pacientes que já existem continuam entrando normalmente. Não apaga nada.
   **Importe antes de abrir o sistema.**
3. **Ctrl + F5** e abra **Admin → Pacientes → Importar planilha**.

**Como importar (5 passos)**
1. Clique em **Baixar modelo (.xlsx)**. É a planilha oficial do NDO: aba **Instruções**, aba **Pacientes** (vazia, só com os cabeçalhos e listas de escolha), aba **Exemplos** (5 pacientes fictícios) e aba **Listas** (os planos, modalidades e responsáveis que existem hoje no seu sistema).
2. Preencha a aba **Pacientes**, um paciente por linha. Só **Nome completo** e **E-mail** são obrigatórios. Datas como `20/02/2027`, valores como `2400` ou `2.400,50`.
3. Volte em **Importar planilha**, escolha o arquivo e clique em **Validar planilha**. **Nada é salvo nesse momento.**
4. Confira a **prévia**: cada linha aparece como **Pronto**, **Aviso**, **Duplicado** ou **Erro**, com a explicação em português. Dá para filtrar ("Precisam de atenção", "Erros"...) e baixar um **relatório dos problemas (.csv)** para corrigir a planilha.
5. Clique em **Confirmar e importar**. Se houver avisos, marque antes "Conferi os avisos". Só as linhas Pronto/Aviso entram; as com erro e as duplicadas ficam de fora.

**O que o sistema confere (e por quê)**
- **Obrigatórios:** nome e e-mail válido. E-mail do modelo de exemplo (`@exemplo.invalid`) é recusado de propósito.
- **Duplicados (a linha é pulada):** e-mail que já existe (ou aparece duas vezes na planilha); mesmo nome **e** mesmo WhatsApp que um paciente já cadastrado. Só o nome igual, ou só o WhatsApp igual, vira **aviso** para você conferir.
- **Erros (a linha não entra):** plano, responsável ou modalidade que não existe ou está desativado; data inválida; forma de pagamento desconhecida; parcelas fora de 1 a 12; "parcelas recebidas" maior que o total; dólar/euro já recebido sem o valor em reais; taxa fora de 0 a 30; data da venda faltando ou no futuro; dados de pagamento sem a forma de pagamento; consultas fora de 0 a 20.
- **Avisos (entra, mas confira):** plano já vencido (o paciente entra como Vencido); plano sem vencimento ("sem data"); WhatsApp com poucos números; cartão sem bandeira nem taxa (líquido ficará igual ao bruto); coluna ignorada por não se aplicar (ex.: "parcelas recebidas" em cartão em reais, que cai sozinho).
- **Pagamento:** as mesmas regras do cadastro manual. Se a coluna **Forma de pagamento** estiver vazia, só o paciente é cadastrado, sem pagamento. Se preencher, a **Data da venda** é obrigatória (ela define em que mês entra no faturamento). Valor em branco = usa o valor do plano. Valor igual ao do plano não vira "valor combinado".
- **Consultas já feitas:** entram no plano atual com a data da importação e a observação "Importado da planilha (data real não informada)". O contador "x de y" já fica certo; você pode apagar e relançar com a data real, se quiser.
- **Limites:** até **500 pacientes** por arquivo e **2 MB**. Aceita `.xlsx` (Excel) e `.csv` (Excel em português, vírgula ou ponto e vírgula). A ordem das colunas pode mudar; colunas que não fazem parte do modelo são ignoradas (a prévia avisa quais).

**Paciente importado não ganha senha nem acesso ao app.** Ele entra "sem acesso ao app": não consegue entrar, não aparece no ranking nem para outros pacientes, e não conta como "sumido". Para liberar, abra a ficha dele → aba **App do paciente** → **Liberar acesso e gerar senha provisória** → envie pelo WhatsApp. Na lista, o botão **Sem acesso ao app** mostra todos que ainda faltam liberar.

**Privacidade (LGPD):** a planilha tem dados pessoais. Não envie por WhatsApp ou e-mail e apague o arquivo do computador depois de importar (o sistema não guarda o arquivo, só o resultado). Valores (plano, combinado, pagamentos) continuam **só do admin**. Antes de usar com pacientes **reais**, faça um teste com 2 ou 3 pacientes fictícios.

### Atualização 07 (Painel gerencial)
Mesmo processo, **depois** das atualizações 01 a 06 (se ainda não aplicou a 05 e a 06, aplique-as **nesta ordem**: 05 → 06 → 07):
1. Atualize os arquivos do projeto (`git pull`, ou copie a pasta nova por cima).
2. phpMyAdmin → clique no banco **nodaysoffclub** (menu da esquerda) → aba **Importar** → `database/atualizacao_07_painel.sql` → **Executar**.
   Acrescenta um único campo (`joined_on`, "Paciente desde") e preenche com a data de cadastro dos pacientes que já existem. Não apaga nada. **Importe antes de abrir o sistema.**
3. **Ctrl + F5** e abra **Admin** (a tela inicial é a **Operação**; a **Visão executiva** é a segunda aba).

**O que o painel mostra** (tudo calculado a partir do que já existe no sistema; nada inventado)
- **Período:** Últimos 30 dias (padrão), Este mês, Mês passado, Este ano. Cada indicador compara com o período anterior (↑ ↓).
- **Pacientes em carteira (antes "ativos"):** status Ativo **e** plano não vencido (igual ao filtro "Ativo" da lista).
- **Vendido:** soma das vendas pela **data da venda**. **Recebido:** o que realmente caiu, pela data em que caiu. **A receber:** parcelas pendentes que ainda não venceram (cartão já líquido da taxa). **Inadimplência:** parcelas pendentes **vencidas, a partir de 1 dia de atraso**.
- **Novos pacientes:** pela data **"Paciente desde"** (campo novo no cadastro e na ficha; se ficar em branco, vale a data do cadastro). Serve para a carga dos pacientes antigos não aparecer como "170 novos de uma vez".
- **Taxa de renovação:** dos planos que **venceram no período**, quantos **renovaram**. Sem plano vencido no período, aparece "—" (e não 0%).
- **Carteira:** distribuição por plano (rosca) e por modalidade (barras). **Crescimento:** pacientes ativos e novos mês a mês.
- **Desempenho dos responsáveis:** por responsável, pacientes ativos, consultas feitas ÷ cota (%) e taxa de renovação. A linha **"Sem responsável (sem acompanhamento)"** mostra pacientes ativos que ninguém está cuidando. Para o **Gabriel** aparecer na tabela, cadastre-o em **Admin → Responsáveis**.
- **Alertas e acompanhamento:** renovações em 7 dias, planos vencidos, sumidos 7+ dias, em risco, inadimplentes, sem responsável, próxima prova, moderação e resgates. Cada alerta leva para a lista já filtrada.
- **Comercial · Leads:** aparece como **"Em breve"**, sem números. A aba de Leads (Instagram, WhatsApp, indicação) é a próxima atualização.
- **Privacidade:** os valores (R$) e a equipe ficam **só no painel do admin**; nenhuma tela do paciente mostra ou acessa isso.
- Na **importação por planilha** há a coluna nova **Paciente desde** (opcional; vazia = data de hoje). Se você baixou o modelo antes, baixe de novo.

### Atualização 08 (Aniversários)
Mesmo processo, **depois** das atualizações 01 a 07 (se ainda não aplicou 05, 06 e 07, aplique **nesta ordem**: 05 → 06 → 07 → 08):
1. Atualize os arquivos do projeto (`git pull`, ou copie a pasta nova por cima).
2. phpMyAdmin → clique no banco **nodaysoffclub** (menu da esquerda) → aba **Importar** → `database/atualizacao_08_aniversarios.sql` → **Executar**.
   Acrescenta 3 campos (`birth_date`, `msg_optin`, `msg_optin_at`) e o texto padrão da mensagem de aniversário. Não apaga nada. **Importe antes de abrir o sistema.**
3. **Ctrl + F5** e abra **Admin → Aniversários**.

**Como funciona**
- **Data de nascimento** (opcional): no cadastro do paciente e na ficha. Só o admin vê; o paciente nunca vê. Não pode ser futura nem antes de 1900.
- **Caixinha "Autorizou receber mensagens (aniversário e novidades)"**: começa **desmarcada**. Marque só se o paciente disse que aceita; o sistema guarda o **dia** em que foi marcada. Ela ainda não bloqueia nada (o botão de WhatsApp funciona para todos); vai servir de trava quando o envio passar a ser automático.
- **Admin → Aniversários**: escolha **Hoje**, **Próximos 7 dias**, **Próximos 30 dias**, **Este mês** ou **Mês que vem**. Aparece quem tem plano em dia (ou sem data de vencimento); plano vencido e conta desativada não entram. Mostra a idade que a pessoa faz, se autorizou, e o botão **Dar parabéns**, que abre o WhatsApp com a mensagem pronta e o primeiro nome. Você confere e envia.
- Quem nasceu em **29/02** é lembrado em **28/02** nos anos que não são bissextos.
- **Painel → aba Operação** mostra os aniversariantes de hoje e dos próximos 7 dias. A **Visão executiva** tem o ponto de atenção "aniversariantes hoje" (só aparece quando há aniversariante).
- **Texto da mensagem**: Admin → Configurações → **Mensagem de aniversário**. Use `{nome}` para o primeiro nome. Em branco = texto padrão.
- **Planilha de importação**: nova coluna **Data de nascimento** (opcional; baixe o modelo de novo). A autorização de mensagens **não** vem da planilha, de propósito: marque na ficha de cada paciente.
- **Ainda não existe:** envio **automático** de e-mail e de WhatsApp. Pede hospedagem (tarefa agendada no servidor), serviço de e-mail e a API oficial do WhatsApp (que exige autorização do paciente e cobra por mensagem). Por isso a Atualização 08 é o botão com a mensagem pronta.
- **LGPD:** confirme com a revisão jurídica a base legal para mensagens de aniversário (legítimo interesse com opção de sair, ou consentimento) e acrescente isso ao Termo (`/termos`).

### Atualização 08.1 (Cadastro: sexo, CPF, Instagram e endereço; telas mais limpas)
Mesmo processo, **depois** da Atualização 08 (ordem: ... → 07 → 08 → 08.1):
1. Atualize os arquivos do projeto (`git pull`, ou copie a pasta nova por cima).
2. phpMyAdmin → clique no banco **nodaysoffclub** → aba **Importar** → `database/atualizacao_08b_cadastro.sql` → **Executar**.
   Acrescenta 11 campos na tabela de usuários (sexo, CPF, Instagram e endereço) e um índice do CPF. Não apaga nada. **Importe antes de abrir o sistema.**
3. **Ctrl + F5**.

**O que mudou**
- **Cadastro e ficha do paciente** ficaram em blocos: *Dados do paciente*, *Plano e acompanhamento*, *Pagamento* e *Acesso ao app*. Campos novos (todos opcionais, **só o admin vê**):
  - **Sexo** (Feminino ou Masculino): alimenta o gráfico **Por sexo** na carteira do painel (para saber qual público é maior e ajudar na compra dos brindes).
  - **CPF** (para recibo e nota fiscal): o sistema confere os dígitos, guarda só os números, mostra formatado e **não deixa cadastrar o mesmo CPF duas vezes** (diz de quem já é).
  - **Instagram**: digite `@usuario` ou cole o link do perfil; guarda só o usuário e, na ficha, vira link clicável.
  - **Endereço completo** (bloco que abre ao clicar): CEP, rua, número, complemento, bairro, cidade, estado e **país**. Em branco = Brasil. No Brasil, o CEP tem 8 números e o estado é a sigla; para quem mora fora, CEP e estado ficam livres.
- **Painel → Visão executiva → Distribuição da carteira**: novo gráfico **Por sexo**. A porcentagem é sobre quem **tem** o sexo informado; quem ficou sem informar aparece numa nota. Enquanto ninguém tiver sexo preenchido, o gráfico avisa para preencher.
- **Lista de pacientes**: novo filtro **Cadastro incompleto** (sem CPF ou sem endereço), útil para cobrar o que falta dos pacientes antigos.
- **Planos, Responsáveis e Modalidades**: saiu a coluna **Status** (e o "≈ por mês" dos Planos). Item desativado aparece em cinza com "(desativado)"; para desativar ou reativar, abra o **Editar** e use a caixinha "Ativo".
- **Nomes**: "Pacientes ativos" virou **Pacientes em carteira** (Planos, Responsáveis e Painel) e "Atletas ativos" virou **Atletas**. Só o rótulo mudou; a regra continua a mesma (plano em dia).
- **Planilha de importação**: modelo **versão 4**, com as colunas novas (Sexo, CPF, Instagram, CEP, Rua, Número, Complemento, Bairro, Cidade, Estado, País). **Baixe o modelo de novo.** CPF repetido (no sistema ou dentro da planilha) vira "Duplicado". Planilhas antigas (versão 3) continuam funcionando.
- **Proteção extra**: se uma aba da ficha ficou aberta de antes da atualização e você salvar nela, os dados novos **não** são apagados.
- **LGPD:** CPF e endereço são dados pessoais. Peça à revisão jurídica para incluir no Termo (`/termos`) a finalidade (emitir recibo e nota fiscal; envio de brindes) e confirme com o dev como o CPF deve ser protegido no banco em produção.

### Atualização 08.2 (Ficha do paciente em abas; menu em grupos)
**Não tem SQL.** Só atualize os arquivos (`git pull`, ou copie a pasta nova por cima) e aperte **Ctrl + F5**. Ordem das atualizações de banco, para quem ainda não fez todas: ... → 07 → 08 → 08.1 (a 08.2 não mexe no banco).

**O que mudou** (nada foi apagado; só mudou de lugar):
- **Ficha do paciente em 4 abas**, para separar o trabalho do dia a dia da equipe do que é do app do paciente:
  - **Resumo** (abre sempre por aqui): *Dados do paciente* (cadastro, plano, vencimento, responsável, acesso), *Perfil esportivo* e, no fim, *Privacidade e exclusão (LGPD)*.
  - **Plano e financeiro**: *Pagamentos* (parcelas, Recebi, Cobrar, comprovante) e *Renovar acompanhamento*. Quando há **parcela atrasada**, a aba mostra uma bolinha vermelha com o número.
  - **Acompanhamento**: *Consultas presenciais*, *Dieta* e *Medidas registradas* (peso e cintura que o paciente lança no app).
  - **App do paciente**: dias seguidos, saldo de pontos, pontos no mês, ranking do mês, treinos no mês, último check-in, **nível**, **Pontos** (lançar no extrato e ver o extrato), **Treinos deste paciente** e **Acesso ao app** (senha provisória, liberar acesso).
- **Topo da ficha** ficou só com o que a equipe usa: situação, dias para vencer, "Visto…", modalidades, consultas "x de y", responsável, Instagram e plano com valor. O **nível** (Bronze/Prata/Ouro/Black) foi para a aba App do paciente.
- **Cada botão volta para a aba onde você estava** (por exemplo, ao registrar um pagamento você continua em Plano e financeiro; ao lançar pontos, em App do paciente). A mensagem de boas-vindas (senha provisória) continua aparecendo no alto da ficha, em qualquer aba, e só uma vez.
- **Etiqueta "Sem acesso ao app"** (paciente importado) agora é um link que leva direto à aba App do paciente, onde fica o botão de liberar.
- **Menu lateral em grupos:** **Dia a dia** (Painel, Pacientes, Aniversários, Financeiro) · **Cadastros** (Planos, Responsáveis, Modalidades) · **App do paciente** (Treinos, Ranking, Loja, Resgates, Regras de pontos, Moderação, Ver o feed) · **Sistema** (Configurações, Auditoria). O item da tela em que você está continua destacado, também no celular (☰).
> **Atualização 20:** o menu agora é em **7 módulos** (Painel, CRM, Pacientes, Acompanhamento, Financeiro, Cadastros e Sistema); veja a tabela na seção *Atualização 20*.
- **Celular:** as abas da ficha rolam para o lado quando não cabem; as abas Plano e Acompanhamento não ficam mais largas que a tela; o menu ficou mais compacto para caber sem rolar.
- **Privacidade e regras:** nada mudou. Só o admin vê a ficha; o paciente continua sem ver valores, CPF, endereço, sexo, nascimento nem nada do financeiro.
- **Próximo passo:** a Atualização 09 (**CRM**) entra no grupo **Dia a dia** do menu.

### Atualização 08.3 (Pacientes: tela nova e cores da logo no painel)
**Não tem SQL.** Só atualize os arquivos (`git pull`, ou copie a pasta nova por cima) e aperte **Ctrl + F5** (o navegador troca para a versão `ndo-v14` do app). Ordem das atualizações de banco, para quem ainda não fez todas: ... → 07 → 08 → 08.1 (as 08.2 e 08.3 não mexem no banco).

**O que mudou**
- **Identidade da logo em todo o painel admin:** menu lateral **vinho** com a logo circular clara, fundo **creme** e botões/destaques em vinho (`#670001`), com o greige (`#9D897B`) só em detalhes. O **app do paciente continua com as cores de antes** (as cores novas só valem dentro do `/admin`).
- **Frase institucional** *"Constância vence a perfeição porque todo dia conta."* no alto das telas do painel (computador) e, discreta, no rodapé do menu lateral. O botão **Sair** foi para o menu do seu nome, no canto de cima.
- **Tela Pacientes refeita:**
  - **5 indicadores no topo** *(na Atualização 15.1 viraram 4 cartões modernos, sem o faturamento)*, com as mesmas contas do Painel: *Pacientes em carteira* (planos em dia hoje), *Novos no mês*, *Faturamento contratado* (vendido no mês em reais; dólar e euro aparecem à parte), *Renovações próximas* (planos que vencem nos próximos 15 dias, com "N vencem em até 7 dias") e *Taxa de renovação*. As setas comparam com o mês passado até o mesmo dia.
  - **Barra limpa** *(Atualização 15.2)*: abas **Todos · Ativos · Inativos**, a **busca** (por **nome, e-mail, CPF ou WhatsApp**) e o botão **Filtros**, que fica fechado. Dentro de *Filtros*: Plano, Modalidade, Vencimento, Responsável, Consultas, **Grupo** (Atletas, Competem, Sem assessoria, Cadastro incompleto) e Ordenar por. O botão mostra **quantos filtros estão ligados** e, abaixo da barra, cada filtro ligado vira uma **etiqueta com ×** (clicar tira só aquele filtro; "Limpar filtros" tira todos). *Antes da 15.2: seletor Status, "Mais filtros" e uma fileira de atalhos com contagem.*
  - **Ativos e Inativos:** *Ativos* = plano em dia. *Inativos* = quem saiu (com motivo) **e** a conta desativada sem motivo: o **"Desativado" deixou de ser um filtro à parte** (a linha da tabela continua dizendo "Inativo" ou "Desativado"). Quem tem o plano **vencido e ninguém decidiu** aparece em *Todos* e no cartão *Renovação próxima > Vencidos, sem decisão*. Os atalhos antigos (Em dia, Vencem logo, Críticos, Em atraso…) continuam funcionando por **link** (Painel, Jornada, App do paciente), só não ocupam mais a tela.
  - **Tabela enxuta:** avatar, nome e e-mail, plano, modalidade, vencimento (data e dias), status (*Ativo, Renovação próxima, Vencido, Inativo, Desativado, Sem data* e, quando for o caso, *Parcela atrasada*), responsável e ações. **Saíram da tabela:** pontos, "visto por último", valores em dinheiro, "x de y" de consultas e a etiqueta "sumido" (tudo continua na **ficha** e nos filtros).
  - **Ações com ícone:** 👁 ver a ficha · ✏️ editar os dados · ⋯ mais opções (Plano e financeiro, Acompanhamento, App do paciente e WhatsApp, quando há telefone).
  - **Seleção múltipla e ações em lote** continuam. **"Selecionar todos" marca só os pacientes da página que está na tela.**
  - **Paginação:** 25 por página (escolha 10, 25, 50 ou 100 em *Mostrar*), com "Mostrando 1–25 de N pacientes". Filtros, busca e ordem se mantêm ao trocar de página.
  - **Celular e telas menores:** cada paciente vira um **cartão** (nome, plano, modalidade, vencimento, status e responsável), com os mesmos ícones de ação.
- **Ajuste 08.3.1:** a tabela agora tem colunas em porcentagem e nunca passa da largura do quadro (antes, em algumas telas, a coluna **Ações** ficava cortada na direita). Nomes, e-mails e planos muito longos ganham "..." ou quebram de linha; o e-mail inteiro aparece ao passar o mouse. Em telas abaixo de 1360 px de largura, a tela usa os cartões.
- **Não foi incluído, de propósito:** sino de notificações (o sistema ainda não tem notificações) e botão **Exportar** (dado de saúde e CPF; vale decidir com a LGPD em mente).
- **Próximo passo:** a Atualização 09 (**CRM**) entra no grupo **Dia a dia** do menu.

### Atualização 08.4 (Painel mais limpo: Operação primeiro e Visão executiva enxuta)
**Não tem SQL.** Só atualize os arquivos (`git pull`, ou copie a pasta nova por cima) e aperte **Ctrl + F5** (o navegador troca para a versão `ndo-v15` do app). Ordem das atualizações de banco, para quem ainda não fez todas: ... → 07 → 08 → 08.1 (da 08.2 em diante não mexem no banco).

**Princípio:** cada aba responde **uma pergunta**. **Nenhum número ou conta mudou** (são os mesmos de antes, conferidos pelos testes); só a apresentação.

**Aba Operação — "o que eu faço hoje?" (agora é a que abre primeiro)**
- **4 cartões de tarefa no alto**, cada um leva para a lista certa: **parcelas para cobrar ou conferir** (com quantas estão atrasadas e o valor), **vencem em até N dias** (com quantos já venceram), **sem abrir o app há 7 dias ou mais** e **pendências no app** (resgates + denúncias, cada um com seu link). O cartão inteiro é clicável; número zerado fica apagado.
- Uma linha de resumo: pacientes em carteira, abriram o app em 7 dias, check-ins hoje e atletas.
- **Risco de renovação** (lista enxuta de 3 colunas: Paciente com plano, valor e "visto por último"; Renovação; Ação com WhatsApp e ícone de abrir a ficha) com a **previsão "a renovar em 30 dias"** logo acima. **Aniversariantes** e **Próximas provas** ficam numa coluna ao lado (no celular, uma embaixo da outra).

**Aba Visão executiva — "como está o negócio?"**
- **Pontos de atenção no topo**, numa faixa curta: só aparece o que tem número (vence em até 7 dias, planos vencidos, parcelas em atraso, sem responsável, sem abrir o app, renovações em risco, aniversariantes hoje). Sem nada, diz "Nada pedindo atenção agora".
- **4 números grandes:** pacientes em carteira (com "N novos pacientes no período"), vendido, recebido e taxa de renovação. Saíram os mini gráficos dos cartões e as caixinhas que repetiam os mesmos valores.
- **Evolução financeira** é o gráfico principal: os números do topo são **vendido no ano** e **a receber**; a **inadimplência** virou uma linha só, em vermelho, que leva ao Financeiro (ou "nenhuma parcela em atraso"). Os valores do último mês ficam à direita do gráfico **sem se sobrepor** (antes, valores parecidos como R$ 9,3 mil e R$ 9,1 mil colavam).
- **Distribuição da carteira** mostra **um gráfico por vez**, com as abas **Plano | Sexo | Modalidade**. **Crescimento da carteira** mostra o gráfico e o "+X% em 6 meses" no título; a tabela fica em **Ver em tabela**. A tabela dos **responsáveis** ocupa a largura toda embaixo.
- **Uma paleta só:** **vinho** para destaque e **tons de vinho/greige** para categorias (a rosca deixou de ser verde); **verde só para o que é bom** (setas para cima, crescimento) e **vermelho só para alerta**. A linha "Recebido" do gráfico agora é greige.
- **Saiu o bloco "Comercial · Leads — Em breve"** (volta na Atualização 09, já com dados reais). "Sem base para comparar" virou um traço discreto "—" e o anel de 0% não aparece vazio.
- **Endereços antigos continuam funcionando:** `/admin?aba=operacao` abre a Operação e `/admin?p=mes&g=12` abre a Visão executiva.
- **Ajuste 08.4.1 (venda cancelada some do "Vendido"):** antes, cancelar as parcelas de uma venda (por exemplo uma venda em **dólar** lançada por engano) **não** tirava o valor do **Vendido** do Painel, do Financeiro e do gráfico: a venda continuava somando. Agora o Vendido = **total da venda menos as parcelas canceladas** (cancelar 1 de 3 tira só aquela parcela; cancelar todas tira a venda inteira e o US$ ou € some do Painel; **Reativar** devolve o valor). A venda cancelada continua aparecendo na ficha, como cancelada. O texto do campo **Valor combinado** agora avisa que ele só vale para a previsão e para a próxima renovação e **não muda vendas já registradas**. *Para trocar uma venda de dólar para real:* cancele as parcelas da venda em dólar (Plano e financeiro > Pagamentos) e registre uma nova venda em R$.
- **Próximo passo:** a Atualização 09 (**Leads**).

### Atualização 09.1 (CRM: Leads — cadastro, lista, ficha e linha do tempo)
> **Atualização 16 mudou isto:** canal, modalidade, plano de interesse, responsável, autorização, WhatsApp com mensagem pronta e receita potencial **saíram** das telas, e as etapas viraram *Novo lead → Em Conversa → Proposta enviada/Negociação → Ganhou ou Perdeu*. Leia a seção **Atualização 16** (abaixo); o texto desta seção fica como histórico.
**Esta atualização TEM SQL.** Ordem para quem ainda não fez todas: ... → 05 → 06 → 07 → 08 → 08.1 → **09** (a 08.2, 08.3 e 08.4 não mexem no banco).

1. Atualize os arquivos (`git pull` no terminal do VS Code, ou copie a pasta nova por cima).
2. No phpMyAdmin, abra o banco **`nodaysoffclub`** → aba **Importar** → escolha `database/atualizacao_09_crm.sql` → **Importar**. **Faça isso ANTES de abrir o sistema**, senão a tela CRM dá erro. Pode importar de novo sem medo: o arquivo só cria o que não existe e não apaga nada.
3. Aperte **Ctrl + F5** (o navegador troca para a versão `ndo-v16` do app).
4. *(Opcional, só para treinar)* importe também `database/demo_crm.sql`: cria 12 leads **fictícios** (e-mail terminado em `@leads.exemplo.com`) em situações variadas (atrasado, retorno hoje, "Não contatar", quente, frio...). Para remover depois, rode o comando que está no fim desse arquivo.

> ⚠️ **Não use leads de verdade ainda.** Hoje o sistema tem **um único login de administrador**. Antes de a secretária (ou qualquer outra pessoa) mexer no CRM, vem a **Atualização 10 (Equipe e perfis)**, com login próprio para cada pessoa e permissões, para o histórico dizer **quem** fez cada coisa. Até lá, o CRM serve para **testar e treinar** (use o `demo_crm.sql`). Repositório do GitHub: precisa estar **privado** antes de qualquer dado real.

**O que tem agora (menu Dia a dia > CRM)**
- **Lista de leads** com 4 indicadores (*Leads em aberto*, *Novos no mês*, *Leads quentes*, *Retornos atrasados*), busca por **nome, WhatsApp (em qualquer formato), e-mail ou Instagram**, filtros (temperatura, origem, etapa, modalidade, plano, responsável, data de entrada), atalhos com contagem (*Em aberto · Retorno hoje · Atrasados · Quentes · Não contatar*), ordenação, paginação (10/25/50/100) e cartões no celular. Botões por lead: ver, editar e **WhatsApp com mensagem pronta**.
- **Cadastro rápido (10 segundos):** nome, WhatsApp, origem e canal. Em **Mais dados** ficam e-mail, Instagram, modalidade, plano de interesse, objetivo, responsável, temperatura, etapa, data de entrada, **quem indicou** (escolhe um paciente) e observações. É preciso informar pelo menos **um contato** (WhatsApp, e-mail ou Instagram).
- **Aviso de duplicado:** e-mail repetido **bloqueia**. Telefone (mesmo escrito de outro jeito: com +55, parênteses, traço) ou Instagram repetido **avisam** com link para o lead existente e deixam salvar mesmo assim se você marcar "não é a mesma pessoa". Se o contato for de um **paciente**, avisa "Já é paciente" com link para a ficha.
- **Ficha do lead:** botão de WhatsApp com a mensagem pronta (texto editável em *Configurações > Mensagem de WhatsApp para leads*, com `{nome}`), **Registrar contato** (quando, canal, resultado, resumo, observação, etapa depois do contato e **próximo retorno**: em quantos dias **ou** uma data, tipo de ação e quem faz), **mover de etapa**, **mudar a temperatura** (Quente / Morno / Frio) e **Linha do tempo**.
- **Linha do tempo = histórico que não se edita nem se apaga.** Cada contato, mudança de etapa, de temperatura e de dados vira uma linha, com **data, hora e quem fez**. Se algo estiver errado, registre um novo contato corrigindo. (Só a exclusão LGPD do lead inteiro leva o histórico junto, e isso fica na **Auditoria**.)
- **Próximo retorno vive no lead:** cada lead tem **um** retorno agendado de cada vez (o contato novo troca o anterior). Sem retorno, a ficha e a lista avisam "sem retorno".
- **Autorização e "Não contatar" (LGPD):** a caixinha **"autorizou novos contatos"** vem **desmarcada**: só com ela marcada o lead entra, nas próximas atualizações, nas tarefas de reativação. **"Não contatar"** bloqueia tudo: some o botão de WhatsApp, o retorno é apagado e não dá para agendar outro, nem reativar. Dá para **liberar de novo** (fica registrado).
- **Configurar:** origens (Instagram orgânico, Instagram Ads, Indicação de paciente, Indicação profissional, WhatsApp, Site, TikTok, Eventos e parcerias, Outros) e etapas do funil (Novo lead, Primeiro contato, Qualificação, Engajamento, Proposta enviada, Negociação, + as finais **Convertido** e **Perdido**) são **editáveis**: criar, renomear, mudar a ordem e desativar. **Nada é apagado:** o lead que já usa uma origem desativada continua mostrando-a.
- **Excluir lead (LGPD):** pede a confirmação "não dá para desfazer", apaga o lead e toda a linha do tempo e deixa só o registro na **Auditoria**.
- **Quem pode ver:** só administrador. Paciente que tentar abrir `/admin/crm` recebe "acesso negado" e nenhuma tela do app do paciente mostra nada do CRM. Toda ação grava quem fez (`created_by`, `updated_by`, `by_user_id`) e a **Auditoria** lista as ações do CRM.
- **Preparado para depois, sem fazer nada sozinho:** o sistema **não envia mensagem nenhuma** (nem WhatsApp, nem e-mail, nem Instagram). Cada linha da linha do tempo já tem os campos `source` e `external_id`, reservados para integrações futuras.

**Como as próximas etapas encaixam** (combinado):
- **09.2** (já feita, veja abaixo) indicadores, responsáveis, follow-up, ficha completa, reativação e conversão em paciente · **09.3** (já feita, veja abaixo; ajustes na **09.3.1**) Funil em quadro (Kanban, arrastar o lead entre as etapas) · **09.4** Central de follow-up e alertas no Painel (inclui "lead sem próxima ação") · **09.5** Bloco **Comercial** no Painel e filtros dos indicadores por período, origem, responsável e modalidade.
- **Definições já combinadas:** *receita potencial* = valor do plano de interesse dos leads em aberto nas etapas **Proposta enviada + Negociação**; *receita contratada* = valor das conversões do período (**não** é o mesmo que *recebido*).
- **Atualização 10 — Equipe e perfis:** login próprio para a secretária e para você e o Gabriel, perfis de acesso (Administrador e Secretaria, com CRM + Pacientes + Financeiro, sem Visão executiva, sem excluir paciente, sem planos e taxas, sem configurações e auditoria), "Conferência do mês" opcional e revisão de segurança. A regra de acesso do CRM já está em **um lugar só** no código, para esse ajuste ser pequeno.

### Atualização 09.2 (CRM evoluído: indicadores, responsáveis, follow-up, ficha, reativação e conversão)
> **Atualização 16 mudou isto:** canal, modalidade, plano de interesse, responsável, autorização, WhatsApp com mensagem pronta e receita potencial **saíram** das telas, e as etapas viraram *Novo lead → Em Conversa → Proposta enviada/Negociação → Ganhou ou Perdeu*. Leia a seção **Atualização 16** (abaixo); o texto desta seção fica como histórico.
**Esta atualização TEM SQL.** Ordem para quem ainda não fez todas: ... → 05 → 06 → 07 → 08 → 08.1 → 09 → **09.2** (a 08.2, 08.3 e 08.4 não mexem no banco).

1. Atualize os arquivos (`git pull` no terminal do VS Code, ou copie a pasta nova por cima).
2. No phpMyAdmin, abra o banco **`nodaysoffclub`** → aba **Importar** → escolha `database/atualizacao_09_2_crm.sql` → **Importar**. **Faça isso ANTES de abrir o sistema**, senão o CRM dá erro. Pode importar de novo sem medo: o arquivo só acrescenta 3 colunas e 1 configuração, **não apaga nada** e não mexe nos leads que você já cadastrou. No fim ele mostra uma tabelinha de conferência com 3 linhas.
3. Aperte **Ctrl + F5** (o navegador troca para a versão `ndo-v17` do app).
4. Em **Cadastros > Responsáveis**, cadastre **Gabriel** e **Comercial** (se ainda não existirem). Eles são as pessoas que aparecem para receber leads e tarefas de follow-up.
5. *(Opcional, só para treinar)* importe de novo `database/demo_crm.sql`: agora tem 12 leads em aberto **e 6 perdidos** (para você ver a tela Reativação). Tudo fictício (e-mail terminado em `@leads.exemplo.com`). **Não cria paciente, venda nem conversão nenhuma.**

> ⚠️ O aviso da 09.1 continua valendo: **não cadastre leads de verdade** antes da **Atualização 10 (Equipe e perfis)**, e o repositório do GitHub precisa estar **privado** antes de qualquer dado real.

**O que mudou (o visual, as cores bordô/creme e tudo o que já existia continuam iguais):**
- **Indicadores comerciais** (uma segunda fileira de 4 cartões, no mesmo estilo dos anteriores): *Leads convertidos no mês*, *Taxa de conversão*, *Receita potencial em negociação* e *Receita efetivamente contratada*. São calculados na hora a partir dos próprios leads, etapas, planos e conversões: **não existe tabela paralela**.
- **Responsáveis:** atalho **Sem responsável (N)**, aviso destacado quando há leads sem dono, **atribuir em lote** (marque vários leads → escolha Gabriel ou Comercial → Aplicar) e atribuir um lead só na ficha. Cada troca vira uma linha na linha do tempo ("de → para") e na Auditoria. Responsável desativado não aparece para escolher.
- **Follow-up com estados visuais:** **Retorno hoje** (vinho cheio), **Retorno atrasado** (o único em vermelho, com os dias de atraso), **Próximo retorno agendado** (greige) e **Sem retorno programado** (tracejado). Dá para **agendar sem registrar contato** ("em N dias" ou uma data), escolher **quem faz a tarefa** e ver só as tarefas de uma pessoa (filtro **Retorno de**). Atalhos novos: *Retorno agendado* e *Sem retorno programado*.
- **Ficha individual completa:** dados pessoais, origem, temperatura, modalidade e plano de interesse, responsável, etapa, estado do follow-up, histórico em ordem de data e os botões **Registrar interação**, **Agendar follow-up** e **Converter em paciente**.
- **Reativação (nova aba):** reúne só os **leads perdidos** que podem ser recuperados. Eles **saem** das oportunidades abertas (da lista, dos indicadores e da receita potencial). Para **Marcar como perdido** (na ficha) o **motivo é obrigatório** (motivos editáveis em *Configurar*). Se o lead **autorizou novos contatos** e não está como "Não contatar", a reativação é programada para **20 dias** depois da perda; as tentativas seguintes seguem a **cadência** (padrão **20, 30 e 45 dias**, editável em *Configurar*, de 1 a 5 prazos, nunca abaixo de 20). Cada tentativa registrada agenda a próxima ou conclui a cadência. Dá para **encerrar** a reativação, **programar uma nova** depois de concluída e **Reabrir lead** (volta às oportunidades, na etapa escolhida, com retorno para hoje).
- **Converter em paciente (liga Pacientes + Planos + Financeiro):** formulário com plano contratado, valor, forma de pagamento e dados do paciente → **resumo "Passo 2 de 2: nada foi gravado ainda"** → você marca **"Confirmo que o plano contratado é ..."** → só então grava, numa transação única (ou tudo, ou nada): cria o paciente (com senha provisória), lança a **venda e as parcelas no Financeiro**, guarda o valor combinado quando é diferente do plano, fecha o lead ("Convertido") e registra na linha do tempo. **Duplicidade:** se o telefone ou o Instagram já é de um paciente, aparece a tela "Já existe um paciente com este contato" com duas saídas: **Vincular** a ele (renova o plano e lança a venda, sem criar cadastro novo) ou **É outra pessoa** (cria novo). E-mail repetido é sempre recusado. Reenviar o formulário não duplica nada.
- **Configurar:** *Conta na receita potencial* em cada etapa em andamento, **motivos de perda** (criar, renomear, desativar; sempre sobra pelo menos um ativo) e **cadência da reativação**.

**Como cada número é calculado (combinado; me avise se quiser mudar):**
- **Leads convertidos no mês** = leads que viraram paciente neste mês (pela data da conversão).
- **Taxa de conversão** = dos leads que **entraram** neste mês, quantos **já viraram** paciente (aparece "N de M leads do mês"; sem leads no mês mostra "-").
- **Receita potencial em negociação** = soma do **valor do plano de interesse** dos leads **em aberto** nas etapas marcadas como "conta na receita potencial" (de fábrica: **Proposta enviada** e **Negociação**). Lead sem plano de interesse, ou com plano sem valor, **fica fora da soma** e o cartão avisa quantos são.
- **Receita efetivamente contratada** = soma do **valor contratado** nas conversões do mês, **separado por moeda** (sem câmbio inventado). **Não é o mesmo que recebido**: o recebimento continua no Financeiro.

### Atualização 09.3 (CRM: Quadro Kanban e abas organizadas)
> **Atualização 16 mudou isto:** canal, modalidade, plano de interesse, responsável, autorização, WhatsApp com mensagem pronta e receita potencial **saíram** das telas, e as etapas viraram *Novo lead → Em Conversa → Proposta enviada/Negociação → Ganhou ou Perdeu*. Leia a seção **Atualização 16** (abaixo); o texto desta seção fica como histórico.
**Esta atualização NÃO tem SQL.** Não precisa importar nada no phpMyAdmin (se a 09 e a 09.2 ainda não foram importadas, importe antes, na ordem: 09 → 09.2).

1. Atualize os arquivos (`git pull` no terminal do VS Code, ou copie a pasta nova por cima).
2. Aperte **Ctrl + F5** (o navegador troca para a versão `ndo-v18` do app).

**O que mudou (cores, cartões, lista e tudo o que já existia continuam iguais):**
- **Quadro (Kanban):** nova aba, com uma **coluna para cada etapa do funil** (Novo lead, Primeiro contato, Qualificação... na ordem de *Configurar*). Cada lead é um cartão com nome, temperatura, interesse, origem, **estado do follow-up** (hoje / atrasado / agendado / sem retorno), responsável, último contato e atalho do WhatsApp. **São os mesmos leads e os mesmos registros da Lista**: não existe cadastro paralelo. Mover no Quadro muda a etapa na Lista, na ficha, na linha do tempo e na Auditoria, e vice-versa.
- **Mudar a etapa:** **arraste o cartão** para outra coluna (computador) ou use o seletor **"Mover para…"** do cartão (celular, teclado ou se o JavaScript estiver desligado). O cartão só troca de coluna **depois** que o sistema confirma; se der erro, ele fica onde estava e aparece um aviso.
- **Convertido e Perdido não são colunas.** Ao arrastar um cartão, aparece embaixo da tela a faixa **Finalizar**: solte em *Converter em paciente* para abrir a conversão (com a tela "nada foi gravado ainda") ou em *Marcar como perdido* para abrir o formulário do motivo da perda. Nada é convertido nem perdido só por arrastar.
- **Dentro da coluna:** os retornos mais urgentes ficam em cima (atrasados primeiro, depois hoje, agendados e sem retorno). Cada coluna mostra até **30 cartões**; se houver mais, aparece "+ N leads na Lista" (abre a Lista já filtrada naquela etapa). O número no alto da coluna é sempre o total real.
- **Receita potencial na coluna:** nas etapas marcadas em *Configurar* como "Conta na receita potencial" (de fábrica, Proposta enviada e Negociação), a coluna mostra a soma do plano de interesse dos leads dela; é a mesma conta do indicador da Lista.
- **Filtros e atalhos:** busca, temperatura, origem e responsável + atalhos *Retorno atrasado*, *Retorno hoje*, *Quentes* e *Sem responsável*. Valem as mesmas regras da Lista.
- **Abas do CRM organizadas:** **Quadro | Lista | Reativação | Configurar**. A antiga aba "Leads" agora se chama **Lista**. O que é de cada aba: *Quadro* = enxergar e mover o funil; *Lista* = tabela com indicadores, filtros e atribuição em lote; *Reativação* = leads perdidos; *Configurar* = origens, etapas, motivos e cadência.
- **Tela inicial do CRM:** em *Configurar > Tela inicial do CRM* você escolhe se o item **CRM** do menu abre o **Quadro** (padrão) ou a **Lista**. É só a tela que abre primeiro: as duas continuam nas abas.
- **Segurança:** só administrador acessa; o arrastar usa o mesmo token de segurança (CSRF) dos formulários; sem script na página (o código fica em `assets/js/app.js`).

### Atualização 09.3.1 (Quadro: ajustes depois do primeiro uso)
**Esta atualização NÃO tem SQL.** Só `git pull` (ou copiar a pasta nova) e **Ctrl + F5** (o app passa para a versão `ndo-v19`).

**O que mudou no Quadro (o resto do CRM continua igual):**
- **Soltar o cartão em qualquer ponto da coluna.** Antes, a coluna era uma caixinha só do tamanho dos cartões: uma coluna com 1 cartão ficava curta e, se você soltasse o cartão na faixa vazia embaixo dela, nada acontecia (já uma coluna com 5 cartões, mais comprida, aceitava). Agora **todas as colunas têm a mesma altura** e a coluna inteira recebe o cartão. Soltar na **folga entre duas colunas** também vale: o cartão vai para a coluna mais próxima.
- **Quadro com a largura toda da tela.** O conteúdo do painel tem um limite de largura (bom para tabelas); o Quadro agora ignora esse limite e **usa todo o espaço ao lado do menu**. Em monitor grande, as 6 colunas cabem sem barra de rolagem.
- **Sem barra de rolagem dentro de coluna.** A coluna cresce até mostrar todos os cartões (no máximo 30) e a página rola normalmente.
- **Quando as colunas não cabem** (notebook, janela estreita): aparecem duas **setas ‹ ›** no canto direito, acima das colunas, que levam para as colunas anteriores/seguintes (não precisa arrastar a barra). E, ao **arrastar um cartão perto da borda** do quadro, ele rola sozinho para o lado. No celular, continua deslizando o dedo.
- **O número do alto de cada coluna agora diz "leads"** (ex.: "3 leads", "1 lead"). É a **quantidade de leads em aberto naquela etapa**, não tem relação com a próxima etapa. Ao passar o mouse aparece "3 leads nesta etapa".

### Atualização 09.4 (CRM: aba Follow-up, reagendar, alertas e mensagens por tipo de retorno)
> **Atualização 16 mudou isto:** canal, modalidade, plano de interesse, responsável, autorização, WhatsApp com mensagem pronta e receita potencial **saíram** das telas, e as etapas viraram *Novo lead → Em Conversa → Proposta enviada/Negociação → Ganhou ou Perdeu*. Leia a seção **Atualização 16** (abaixo); o texto desta seção fica como histórico.
**Esta atualização NÃO tem SQL.** Não precisa importar nada no phpMyAdmin. Só `git pull` (ou copiar a pasta nova) e **Ctrl + F5** (o app passa para a versão `ndo-v20`).

**O que mudou (a aba "Quadro" agora se chama "Funil"; o resto do CRM continua igual):**
- **Nova aba Follow-up** (ideia do Gabriel): **os mesmos leads, em colunas por PRAZO do próximo retorno** em vez de colunas por etapa. Colunas: **Atrasados | Hoje | Amanhã | Próximos 7 dias | Depois | Sem retorno programado**. É a tela para quem pergunta "com quem eu falo hoje?". Não existe cadastro paralelo: é a mesma data de retorno (`next_on`) da Lista, do Funil e da ficha.
- **Abas do CRM agora:** **Funil | Follow-up | Lista | Reativação | Configurar**. O **Funil** é o antigo Quadro (colunas por etapa; arrastar muda a etapa). A aba **Follow-up** mostra, ao lado do nome, quantos retornos estão **atrasados ou para hoje**.
- **Quem aparece:** leads **em aberto** e as **tarefas de reativação** (lead perdido que autorizou novos contatos e tem tentativa marcada), com a etiqueta **"Reativação · 2 de 3"**. Lead **"Não contatar"**, perdido que **não autorizou** e convertido **nunca** aparecem.
- **Reagendar:** **arraste o cartão para "Hoje" ou "Amanhã"** (só essas duas colunas aceitam soltar; ao arrastar elas ficam destacadas). Para outras datas, use o seletor **"Reagendar para…"** do cartão (Hoje, Amanhã, em 3, 7, 15 ou 30 dias) ou **"Outra data…"**, que abre o campo de data na ficha. Reagendar **só troca a data**: o tipo da ação (Ligar, Enviar proposta…) e quem faz a tarefa continuam. **Não conta como contato**; entra na linha do tempo ("Reagendado no Follow-up (antes: dd/mm/aaaa)") e na Auditoria. Na tarefa de reativação, a cadência (passo e situação) não muda.
- **Cartão do Follow-up:** nome, temperatura, etapa (ou motivo da perda), interesse, origem, **o que fazer** (Ligar, Enviar proposta…), prazo, quem faz o retorno, último contato, aviso **"sem resposta"** quando o último contato foi sem resposta e WhatsApp.
- **Atalhos:** *Todos*, *Em aberto*, *Reativação*, *Quentes*, *Sem resposta* e *Nunca contatados* (com a contagem de cada um) + busca (nome, WhatsApp, e-mail, Instagram) + **"Retorno de"** (quem faz a tarefa; o mesmo filtro da Lista, que ganhou a opção "Ninguém definido").
- **Dentro da coluna:** retorno mais antigo primeiro e, na mesma data, leads quentes antes. Cada coluna mostra até **40 leads em aberto** (as tarefas de reativação aparecem todas); o resto vira **"+ N leads na Lista"**, que abre a Lista já naquela faixa de prazo. O número do alto da coluna é sempre o total real.
- **Alertas no Painel e no menu:** o Painel (aba Operação) ganhou uma faixa **"Follow-up de leads"** abaixo dos cartões de tarefa, com **retornos atrasados**, **para hoje** e **leads sem retorno programado** (só aparece quando há algo a fazer). O item **CRM** do menu ganha um selo com atrasados + hoje.
- **Mensagem de WhatsApp pelo tipo do retorno:** o botão de WhatsApp agora usa um texto pelo **tipo do próximo retorno** do lead: *Retomar contato*, *Ligar*, *Enviar proposta* e *Marcar conversa* (textos prontos que não prometem preço, prazo nem desconto; só abrem a conversa). *Enviar WhatsApp*, *Outra ação* e lead sem retorno marcado usam a mensagem geral. **Em Configurações** você edita cada uma (use `{nome}`). Ordem de escolha: **mensagem do tipo que você escreveu → mensagem geral que você escreveu → texto padrão do tipo**. Quem já tinha personalizado a mensagem geral **não perde nada**: ela continua valendo até você escrever uma mensagem para um tipo.
- **Tela inicial do CRM:** em *Configurar > Tela inicial do CRM* agora há 3 opções: **Funil** (padrão), **Follow-up** ou **Lista**.
- **Segurança:** só administrador; reagendar usa o token de segurança (CSRF); sem script na página; o "voltar" só aceita endereços do próprio sistema.

### Atualização 09.5 (App do paciente separado: menu com seta, Visão geral e Ajustes do app)
> **Atualização 19:** esse grupo do menu só aparece se a caixinha *Mostrar o App do paciente no painel* (Configurações) estiver ligada. Por padrão ela fica desligada.
**Esta atualização NÃO tem SQL.** Não precisa importar nada no phpMyAdmin. Só `git pull` (ou copiar a pasta nova) e **Ctrl + F5** (o app passa para a versão `ndo-v21`).

**Motivo:** o app do paciente fica para a segunda onda. Tudo o que é do app saiu das telas do dia a dia e foi reunido num lugar só, para não poluir o Painel. **Nenhum dado foi apagado nem mudou**: só mudou onde aparece.

**O que mudou:**
- **Menu:** o grupo "App do paciente" virou **uma barra com seta**. Fechada, é uma linha só. Ao clicar, abre: **Visão geral, Treinos, Ranking, Loja, Resgates, Regras de pontos, Moderação, Ajustes do app, Ver o feed**. Ela **abre sozinha** quando você está numa página do app. Se houver **resgates para entregar ou denúncias para analisar**, aparece um número vermelho na barra (e em Resgates e Moderação).
- **Nova página "Visão geral" (App do paciente):** *resgates para entregar*, *denúncias para analisar*, *sem abrir o app há 7 dias ou mais* (com quantos desses vencem logo: renovação em risco), *sem acesso ao app*, e a linha *com acesso liberado · abriram o app em 7 dias · check-ins hoje*, mais atalhos para as páginas do app.
- **Painel (Operação):** saíram os cartões *sem abrir o app* e *pendências no app*, a linha *abriram o app em 7 dias / check-ins hoje* e, na tabela **Risco de renovação**, a etiqueta *sumido*, o "visto …" e o "check-in em …". A tabela agora é ordenada só pelo vencimento.
- **Painel (Visão executiva):** saíram os avisos *sem abrir o app há 7+ dias* e *renovação em risco*.
- **Pacientes:** *Sumidos* e *Sem acesso ao app* saíram de "Filtros". Os links antigos continuam funcionando (mostram a etiqueta do filtro e "Limpar filtros"), e a Visão geral do app aponta para eles.
- **Ficha do paciente:** a etiqueta "Visto há… / Nunca entrou no app / Sem acesso ao app" saiu do topo e foi para dentro da aba **App do paciente**, junto do nível.
- **Configurações:** *Níveis, Tema do dia no feed, Regras de convivência e Termo de consentimento* foram para **App do paciente > Ajustes do app** (formulário próprio: salvar um não apaga o outro). Em Configurações ficaram WhatsApp da renovação, aniversário, mensagens de leads e avisos de renovação.
- **Renovação e Importação:** os textos deixaram de falar em "bônus de pontos" e em "sumido". **Os pontos continuam sendo lançados em silêncio** (renovação, indicação); quando o app for lançado, o extrato começa do zero (combinado: decidir isso na hora do lançamento).
- **O que NÃO mudou:** nenhuma página do app mudou de endereço (`/admin/treinos`, `/admin/ranking`, `/admin/loja`…). Cálculos e bancos são os mesmos; só foram movidos para o módulo.

### Atualização 11 (Jornada do paciente, parte 1: Renovação e Saída)
**Esta atualização TEM SQL.** No phpMyAdmin, clique no banco `nodaysoffclub` > aba **Importar** > escolha `database/atualizacao_11_jornada.sql` > **Executar**, **antes de abrir o sistema**. Pode rodar mais de uma vez sem problema. Depois, **Ctrl + F5** (o app passa para a versão `ndo-v22`).
**Ordem dos SQLs de quem já tinha o sistema:** 05 → 06 → 07 → 08 → 08.1 → 09 → 09.2 → **11**. As atualizações 09.3, 09.3.1, 09.4 e 09.5 não têm SQL. A Atualização 10 (Equipe e perfis) ainda não foi feita e o 11 não depende dela. Se abrir o sistema sem importar o SQL, a página Jornada mostra um aviso explicando o passo e o resto do sistema continua funcionando.

**De onde veio:** o Gabriel descreveu a jornada do paciente no documento "Jornada do Paciente — NDO Club". Esta primeira parte cuida do **fim da jornada**: dossiê, última consulta, renovação e saída. A **entrada** (grupo, formulário, agendar a 1ª consulta), o **Modo Babá** e a **rotina** (check-in de sábado sim, sábado não, às 9h) vêm nas próximas partes. O **Botão SOS** é uma peça à parte e depende do app.

**Como funciona, em uma frase:** o sistema olha o plano, o vencimento e as consultas de cada paciente e cria **sozinho** a lista do que a equipe precisa fazer, com **prazo e responsável**. Ele **nunca manda mensagem**: só lembra e registra. As mensagens você continua mandando pelo WhatsApp.

**O que tem agora**
- **Menu Dia a dia > Jornada** (logo depois de Pacientes), com um selo vermelho: tarefas atrasadas + as de hoje. O **Painel (Operação)** ganhou uma faixa "Jornada do paciente" com os mesmos números (só aparece quando há algo a fazer).
- **Página Jornada, com 5 abas** *(na Atualização 15.2 saíram as abas **Renovações** e **Vencidos**; Entrada, Modo Babá, Sem resposta e Aprovação chegaram nas Atualizações 12 e 13)*:
  - **Tarefas:** o que fazer, em grupos (*Atrasadas, Para hoje, Próximos 7 dias, Mais adiante*), com atalhos por responsável (os nomes que aparecem nas tarefas e "Sem responsável"). Botão **Concluir** (com observação opcional) e **WhatsApp** nas tarefas de contato.
  - **Quem vence e quem já venceu** não tem mais aba aqui: está na tela **Pacientes** (cartão *Renovação próxima*, com as faixas, e *Vencidos, sem decisão*). Para renovar ou inativar, abra a ficha do paciente (aba *Plano e financeiro* > Renovar, ou aba *Jornada* > Inativar…).
- **Aba "Jornada" na ficha do paciente:** plano e prazos, **última consulta** (marcar o dia), **resposta de renovação**, valor atual × tabela (referência de reajuste), tarefas do plano, **saída** (inativar/voltar) e **linha do tempo** (só cresce: se errar, anote a correção). Só o admin vê; **nada disso vai para o app do paciente**.
- **Planos:** campo novo **Jornada do paciente** em cada plano: *Premium* (consultas e dossiê), *Smart* (consultas a cada 60 dias), *Escalável* (sem consultas) e *Mensal* (1 consulta, sem dossiê). **Todo plano que já existe começa como Premium**: abra *Planos* e escolha o tipo e as **Consultas incluídas** de cada um (sem a cota de consultas, o sistema só usa o contato de renovação 15 dias antes do fim).
- **Jornada > Ajustes:** início da Jornada, prazos (dossiê 7 dias antes, contato 15 dias antes, recontato da pausa 60 dias), faixa de reajuste de referência (10% a 25%) e **quem faz cada tarefa** (os nomes valem também para as tarefas já abertas; **desde a 13.2 o nome é opcional**: em branco, a tarefa aparece para a equipe toda).

**Que tarefas nascem, por tipo de plano** (só perto do prazo: até 30 dias antes, para a lista não encher)
| Tipo | Tarefas |
|---|---|
| **Premium** | **Dossiê pronto (Gamma)** 7 dias antes da última consulta (equipe) · **Última consulta: apresentar o dossiê e registrar a resposta** (Gabriel) · depois, conforme a resposta, contato de renovação ou "registrar a renovação" (equipe). A última consulta é estimada: começo do plano + (consultas − 1) × intervalo (Trimestral = dia 45, Anual = dia 315). Quem agenda é a equipe: dá para **marcar o dia real** na ficha, e quando a última consulta já foi registrada em *Consultas*, vale a data dela. |
| **Smart** | Igual ao Premium, com consultas a cada 60 dias. A renovação é decidida na última consulta (cerca de 60 dias antes do fim), como o Gabriel disse: "o resto é igual". |
| **Escalável** | Sem consultas: só o **contato de renovação**, 15 dias antes do fim (equipe). |
| **Mensal** | **Mensagem do Mensal** ("quer entrar em um plano?") 15 dias antes do fim, sem dossiê. |
| **Plano vencido sem decisão** | **Remover o paciente do grupo, sair e apagar o grupo** (Suporte), no dia seguinte ao vencimento. |

**Resposta na última consulta** (aba Jornada da ficha): *Vai renovar* (nasce "registrar a renovação", que **fecha sozinha** quando você usa **Renovar**), *Data combinada* (a equipe é lembrada nesse dia, ex.: o cartão vira dia 10), *Vai pensar* (informe o dia da consulta seguinte; a equipe é lembrada 15 dias antes) e *Não renova* (segue no acompanhamento até o fim do plano). Dá para mudar a resposta: as tarefas se acertam sozinhas.

**Vencido, Inativo e Desativado: três coisas diferentes**
- **Vencido** = o plano venceu e ninguém decidiu. É calculado sozinho e aparece em *Pacientes* (cartão *Renovação próxima* > *Vencidos, sem decisão*, ou *Filtros > Vencimento > Vencidos*). **Não vira inativo sozinho.**
- **Inativo** = o time decidiu que o paciente saiu e registrou o **motivo** (*Preço, Falta de tempo, Outro profissional, Esfriou, Pausa, Outro*). Ele vai para a **Base para conversão** (CRM > **Base para conversão** > Pacientes inativos). **Inativar bloqueia o acesso ao app** (a conta fica inativa). *Pausa* marca o **recontato** para daqui a 60 dias.
- **Desativado** = conta bloqueada sem motivo de saída (o caso antigo de "Acesso > Desativado"). Desde a 15.2 ele aparece junto com os inativos, na aba **Inativos**.
- **Voltar:** botão **Voltar para os ativos** na ficha, ou **Renovar** (renovar quem saiu já o devolve aos ativos), ou trocar o status para Ativo na edição. O histórico da saída fica na linha do tempo.

**"Anterior ao sistema":** o que venceu **antes** do "Início da Jornada" (por padrão, o dia em que você importou o SQL) aparece como *Anterior ao sistema* e **não conta como atraso**. Assim os pacientes que você já tem hoje não viram 170 tarefas atrasadas. Para cobrar renovações que já estavam em andamento, escolha uma data mais antiga em *Jornada > Ajustes*.

**Combinados que adotei (confirme com o Gabriel):** (1) na Smart a renovação é decidida na última consulta, igual ao Premium; (2) "Vencido" é o nome do plano vencido sem decisão (antes aparecia como "Inativo"); (3) inativar tira o acesso ao app; (4) a revisão do Modo Babá a cada 4 semanas e a escala do Modo Babá entram na parte 3.

**Segurança e LGPD:** só administrador; todas as ações usam o token de segurança (CSRF); o "voltar" só aceita endereços do próprio sistema; a linha do tempo **não tem como editar nem apagar**; ao **excluir o paciente (LGPD)**, as tarefas, as respostas e a linha do tempo dele são apagadas junto. A linha do tempo pode ter dado de saúde: só o admin vê.

### Atualização 12 (Jornada do paciente, parte 2: Entrada, e troca de responsável)
**Esta atualização TEM SQL.** No phpMyAdmin, clique no banco `nodaysoffclub` > aba **Importar** > escolha `database/atualizacao_12_entrada.sql` > **Executar**, **antes de abrir o sistema** (ela precisa do arquivo 11 já importado). Pode rodar mais de uma vez sem problema. Depois, **Ctrl + F5** (o app passa para a versão `ndo-v23`).
**Ordem dos SQLs de quem já tinha o sistema:** 05 → 06 → 07 → 08 → 08.1 → 09 → 09.2 → 11 → **12**. As atualizações 09.3, 09.3.1, 09.4 e 09.5 não têm SQL; a Atualização 10 (Equipe e perfis) ainda não foi feita. Se abrir o sistema sem importar o SQL, a página Jornada mostra um aviso explicando o passo e o resto continua funcionando.

**O que é:** a **entrada do paciente novo** (o começo da jornada), com o mesmo jeito da parte 1: o sistema cria **sozinho** a lista do que a equipe precisa fazer, com **prazo e responsável**, e **nunca manda mensagem**. Só vale para **paciente novo** (ou que voltou depois de sair): quem já é paciente hoje **não ganha** tarefas de entrada.

**Quando a Entrada abre**
- **Convertendo um lead em paciente** (CRM): abre sozinha.
- **Cadastrando um paciente em Pacientes > Novo paciente:** a caixa **"Abrir a Entrada (paciente novo)"** já vem marcada; desmarque para quem já é paciente antigo. Há também a caixa **"É atleta"**.
- **Renovando quem tinha saído** (paciente que voltou): abre sozinha como *paciente que voltou*.
- **Na ficha, aba Jornada:** botão **Abrir a Entrada** (para abrir à mão, ex.: paciente que você cadastrou antes).

**Que tarefas nascem** (os prazos abaixo são os padrões; dá para mudar em *Jornada > Ajustes*)
| Tarefa | Quem (padrão) | Prazo |
|---|---|---|
| **Criar o grupo VIP no WhatsApp e mandar as boas-vindas** | equipe | 1 dia depois da abertura |
| **Cadastrar no Welts (check-in)** | equipe | 1 dia |
| **1ª consulta** (todos, menos Escalável) | Gabriel | o dia que já veio combinado (conversão do lead ou *Dia da 1ª consulta* no cadastro); sem dia combinado, o sistema sugere 2 dias depois da abertura e você ajusta. **Fecha sozinha** quando a consulta é registrada em *Acompanhamento > Consultas* *(12.1: a tarefa "Agendar a 1ª consulta" saiu)* |
| **Plano montado** | equipe | 1 dia útil depois da consulta. Ao concluir, o Gabriel recebe o pedido de aprovação |
| **Treino montado** (só plano **com treino**) | quem monta o treino (padrão: Gabriel; escolha em *Ajustes*) | 2 dias úteis depois da consulta (fim de semana não conta). *(12.2: se quem monta não for o Gabriel, ele aprova depois)* |
| **Formulário do paciente** (só **Escalável**, no lugar da consulta) | equipe | 2 dias. Você informa o dia que chegou e ela **fecha sozinha** |
| **Dieta montada** (só Escalável) | equipe | 2 dias úteis depois do formulário. Ao concluir, o Gabriel recebe o pedido de aprovação |
| **Aprovação do Gabriel** *(12.1)* | Gabriel | no mesmo dia útil em que o plano (ou a dieta) é montado. **Aprovar** libera o próximo passo; **Pedir ajuste** devolve a etapa para quem montou (aba **Aprovação** da Jornada) |
| **Liberar o plano no WebDiet e avisar no grupo** | Gabriel | no dia em que o plano (ou a dieta) é aprovado |
| **Confirmar o acesso (D+1)** | quem cuida do paciente | 1 dia depois de liberar. **Concluir esta fecha a Entrada** |
**Sem nomes fixos (13.2):** "equipe" quer dizer que a tarefa nasce **sem responsável** e aparece para todos (assistentes, estagiários e quem mais estiver no time); quem for fazer usa **Passar…** para assumir, e quem faz o quê fica no **manual da equipe**. Se quiser um nome fixo, escreva em *Jornada > Ajustes*. O que é do Gabriel (consultas, liberar o plano, aprovações) continua com ele.

As quatro últimas (**aprovação, liberar, confirmar o acesso**, e o plano/dieta que as antecede) **encadeiam**: só aparecem quando a anterior é concluída, e o prazo parte do dia em que ela foi feita. Se você apagar a consulta registrada, as tarefas que dependiam dela se acertam sozinhas (a "1ª consulta" volta a ficar aberta, as seguintes deixam de valer, e a linha do tempo avisa "Reaberta sozinha").

**Plano com treino:** em *Planos* há uma caixa nova, **Plano com treino**. Marque nos planos que incluem treino: só neles nasce a tarefa **Treino montado**. **Todo plano que já existe começa sem treino**: abra *Planos* e marque os que têm.

**Quem faz o quê (flexível, sem engessar)** — a equipe é pequena e ainda não tem escala fixa, então o sistema deixa trocar a qualquer momento:
- **Cuidador do paciente:** se o paciente tem um **Responsável** na ficha (cadastro em *Responsáveis*), as tarefas de "cuidado" (como confirmar o acesso) vão para ele. Sem Responsável na ficha e sem plantão, a tarefa fica **sem responsável** e **todo mundo vê** (atalho **Sem responsável**), para ninguém achar que é de outra pessoa. Ainda não há login por pessoa (isso vem na Atualização 10): cada uma usa o **atalho com o próprio nome** para ver só o que é dela.
- **Passar uma tarefa:** em cada tarefa, o botão **Passar…** troca a pessoa em um clique (aparece "passada" ao lado do nome, e o sistema não desfaz a sua escolha). Dá para **marcar várias** com a caixinha e passar todas de uma vez.
- **Passar as tarefas de X para Y:** na faixa da equipe, no alto da Jornada (férias, falta, mudança de função). Pode passar **só as atrasadas** ou todas. Dá para passar também as tarefas **sem responsável** para alguém, e, na passagem de várias tarefas marcadas, usar **Voltar ao responsável padrão**.
- **Plantão da semana (opcional):** escolha, entre a equipe, quem está de plantão. As tarefas de cuidado de **pacientes sem Responsável na ficha** (ex.: confirmar o acesso) vão para o plantão; quem tem Responsável continua com ele. **Vazio = não muda nada** (ficam sem responsável). Se o plantão ficar parado há mais de 7 dias, a Jornada pede para você confirmar se ainda vale.
- **Esquecimento fica visível:** tarefa atrasada mostra **quantos dias de atraso**, a faixa da equipe mostra **quantas atrasadas cada pessoa tem**, e o **Painel (Operação)** lista as pessoas com atraso (clique no nome para ver as tarefas dela).
- **Renomear um Responsável** em *Responsáveis* acerta o nome em todas as tarefas abertas, nos Ajustes e no plantão. **Desativar** um Responsável faz as tarefas de cuidado dos pacientes dele irem para o plantão (ou ficarem sem responsável); as que você passou à mão ficam como estão.

**Onde ver**
- **Jornada > aba Entrada (nova):** uma linha por paciente em entrada, com barra de progresso, o próximo passo e quem faz. No celular vira cartões.
- **Ficha do paciente > aba Jornada > painel "Entrada":** o checklist, os campos de **dia da 1ª consulta** (ou **dia do formulário**), o botão de abrir a Entrada e a linha do tempo.
- **Jornada > Ajustes:** prazos da Entrada, **quem faz** (grupo, consulta, plano, aprovação) e plantão.

**Combinados que adotei (confirme com o Gabriel):** (1) o prazo sugerido da 1ª consulta (quando o dia não veio combinado) e o do formulário do Escalável são de **2 dias** (a definir); (2) a dieta do Escalável sai em **2 dias úteis** depois do formulário; (3) a confirmação do acesso é **1 dia depois** de liberar, também para o Escalável; (4) o Modo Babá e o 1º check-in (que partem do dia da liberação) entram na parte 3; (5) o paciente que voltou usa a mesma Entrada do paciente novo.

**Segurança e LGPD:** só administrador; todas as ações usam o token de segurança (CSRF); a linha do tempo continua sem editar nem apagar; ao **excluir o paciente (LGPD)**, as tarefas e a linha do tempo dele somem junto. Nada da Entrada aparece no app do paciente.

### Atualização 12.1 (Ajustes pedidos pelo Gabriel: ficha, consultas, mês bônus, retorno e aprovação)
**Esta atualização TEM SQL.** No phpMyAdmin, clique no banco `nodaysoffclub` > aba **Importar** > escolha `database/atualizacao_12_1_ajustes.sql` > **Executar**, **antes de abrir o sistema** (ela precisa do arquivo 12 já importado). Pode rodar mais de uma vez sem problema. Depois, **Ctrl + F5** (o app passa para a versão `ndo-v24`).
**Ordem dos SQLs de quem já tinha o sistema:** 05 → 06 → 07 → 08 → 08.1 → 09 → 09.2 → 11 → 12 → **12.1**. Se abrir o sistema sem importar o SQL, nada quebra: só o tipo da consulta, o "Adiar para…" e o mês bônus avisam que falta importar o arquivo.

**O que mudou (os 10 pedidos)**
1. **Ficha só leitura × edição:** o **olho** (na lista e no nome) abre a ficha **só para ler**; o **lápis** abre a tela de **edição**. O Resumo não tem mais campo para digitar.
2. **"Paciente desde"** aparece no Resumo e no topo da ficha (selo "Desde").
3. **Renovar escolhendo o plano:** a lista mostra os planos cadastrados (nome e dias); **os dias vêm do plano** e o plano do paciente muda junto com a renovação. Acabaram os botões "+365 / +60 dias".
4. **Mês bônus:** dá dias a mais **sem renovar** (sem Financeiro e sem ciclo novo). Fica no histórico com a etiqueta "Mês bônus" e o motivo. O botão **"Registrar pagamento sem renovar" saiu** (o Renovar já registra o pagamento).
5. **Dieta e Medidas** saíram do Acompanhamento e estão na aba **App do paciente**.
6. **Consultas presencial ou online** (campo **Tipo** ao registrar), **"Próxima consulta"** com **"Marcar para…"** e o **retorno** (consulta do meio do plano) como **sugestão**, não regra (veja abaixo).
7. **A 1ª consulta já vem agendada:** o dia combinado na conversão do lead (ou em **Dia da 1ª consulta**, no Novo paciente) vira o prazo da tarefa "1ª consulta". A tarefa **"Agendar a 1ª consulta" saiu**.
8. **Resumo sem edição** (item 1).
9. **"Cadastro de atleta" saiu da Jornada** (a caixa "É atleta" e o perfil esportivo continuam). No lugar, a etapa **Aprovação do Gabriel**, depois de "Plano montado" (e de "Dieta montada" no Escalável): aba **Aprovação** da Jornada, com **Aprovar** e **Pedir ajuste…** (o recado volta para quem montou; ao concluir de novo, o pedido volta para o Gabriel).
10. **Renovação mais simples:** o painel **"Resposta da renovação"** saiu. O **contato de renovação** nasce **15 dias antes do fim em todos os planos** (no Mensal continua a mensagem do Mensal), com **Adiar para…** se o paciente pedir mais tempo. Quem renova **não passa pelo Modo Babá** (isso entra na Atualização 13): segue contato semanal, check-in e novo dossiê.

**Retorno, sem engessar (recesso, viagem, Gabriel esticando o retorno)**
- Em plano **Premium ou Smart com 3 ou mais consultas**, entre a 1ª e a última nasce a tarefa **"Consulta de retorno (consulta N do plano)"**, para a equipe (se quiser um nome fixo, escreva em *Ajustes > quem faz o contato*). O prazo é uma **sugestão**: consulta anterior feita (ou início do plano) + o intervalo do plano (duração ÷ consultas). Só nasce até 30 dias antes.
- **Adiar para…** (em cada tarefa) muda o prazo e **o sistema respeita**: o dia não volta sozinho para a data calculada. Para o recesso, marque várias tarefas e use **Adiar as marcadas** (todas vão para o mesmo dia).
- Na ficha, em *Acompanhamento > Consultas*, **"Próxima consulta"** mostra o que falta (1ª consulta, retorno ou última) e **"Marcar para…"** grava o dia combinado.
- A tarefa **fecha sozinha** quando a consulta é registrada. Se a consulta não vai mais acontecer, **Dispensar**.
- Passou do prazo e nada foi registrado? Aparece **"Consulta atrasada (N d)"** na lista de pacientes e na ficha. **Só a equipe vê**; o paciente não recebe nada.
- A **última consulta** também fecha sozinha quando a cota de consultas do plano é registrada (e reabre se a consulta for apagada). O dossiê só é cobrado enquanto a última consulta não foi feita.

**Combinados que adotei (confirme com o Gabriel):** (1) o retorno nasce só em plano com 3 ou mais consultas; (2) os retornos vão para quem cuida dos contatos (a equipe, sem nome fixo); (3) a aprovação vale para todos os planos, inclusive a dieta do Escalável; (4) o mês bônus empurra o vencimento, então as datas **estimadas** do dossiê e da última consulta andam junto (quem já marcou o dia da última consulta não muda); (5) pacientes que já estavam com retorno vencido antes de a Jornada começar ficam como "anterior ao sistema" (não aparecem como atrasados); (6) a rota interna de "pagamento avulso" continua no código, **sem botão** na tela.

**Segurança e LGPD:** só administrador; todas as ações novas usam o token de segurança (CSRF); a linha do tempo continua sem editar nem apagar (os adiamentos, aprovações, pedidos de ajuste e o mês bônus ficam registrados nela e na auditoria); nada disso aparece no app do paciente.

### Atualização 12.2 (Aprovações do Gabriel: treino, dossiê e valor da renovação)
**Esta atualização TEM SQL, mas só para o valor da renovação.** No phpMyAdmin, clique no banco `nodaysoffclub` > aba **Importar** > escolha `database/atualizacao_12_2_aprovacoes.sql` > **Executar**, **antes de abrir o sistema** (ela precisa do arquivo 12 já importado). Pode rodar mais de uma vez sem problema. Depois, **Ctrl + F5** (o app passa para a versão `ndo-v25`).
**Ordem dos SQLs de quem já tinha o sistema:** 05 → 06 → 07 → 08 → 08.1 → 09 → 09.2 → 11 → 12 → 12.1 → **12.2**. Se abrir o sistema sem importar o SQL, nada quebra: a aprovação do **treino** e a do **dossiê** funcionam do mesmo jeito; só o envio do **valor da renovação** avisa que falta importar o arquivo.

**A ideia:** a equipe prepara, o Gabriel confere **antes de ir para o paciente**. O que já existia (plano e dieta da Entrada) continua **sempre** passando pela aprovação. Agora você escolhe o que mais precisa de aprovação, ligando e desligando em **Jornada > Ajustes > Aprovações do Gabriel** (as três começam **ligadas**).

| O que passa pela aprovação | Quando o pedido aparece | Pedir ajuste faz |
|---|---|---|
| **Plano e dieta** (Entrada) *(12.1, sempre)* | quando "Plano montado" (ou "Dieta montada", no Escalável) é concluído | a etapa volta para quem montou, com o recado |
| **Treino montado** *(interruptor)* | quando "Treino montado" é concluído | o treino volta para quem montou, com o recado |
| **Dossiê pronto (Gamma)** *(interruptor)* | quando o dossiê é concluído | o dossiê volta para quem fez, com o recado |
| **Valor da renovação** *(interruptor)* | quando a equipe **envia o valor proposto** na ficha | a proposta volta para a equipe com o recado e uma tarefa "Ajustar o valor da renovação" |

**Como funciona**
- Tudo cai na aba **Aprovação** da Jornada (e também em **Tarefas**, como as outras): para cada pedido você vê o paciente, o que foi feito, por quem e quando, com **Aprovar** e **Pedir ajuste…**.
- **Pedir ajuste:** escreva o recado. A etapa volta para a pessoa com prazo de **hoje** (e o sistema respeita esse prazo). Quando ela concluir de novo, **o mesmo pedido** volta para o Gabriel (não duplica).
- **Nova aprovação:** se uma etapa já aprovada for reaberta e refeita, o pedido volta sozinho (a linha do tempo explica).
- **Ninguém aprova o que ele mesmo fez:** se quem concluiu a etapa é a própria pessoa que aprova (Jornada > Ajustes > "Quem aprova"), o sistema **não** pede aprovação. Por isso o treino, que no documento do Gabriel é dele, só pede aprovação quando você coloca outra pessoa em **Ajustes > Montar o treino**.
- **Ligar depois:** ao ligar um interruptor, o que já estava pronto **antes** não pede aprovação; vale daqui para frente. Desligar faz os pedidos abertos daquele item deixarem de valer (o histórico fica).
- **Treino e liberação são independentes:** o treino esperando aprovação **não** trava a tarefa "Liberar o plano". Se quiser, aprove o treino antes de liberar.

**Valor da renovação (o passo a passo)**
1. Na ficha, **aba Jornada > "Valor na renovação"**, digite o **valor proposto** (em R$), escolha **quem propõe** e clique em **Enviar para aprovação**. Aparece a referência do Gabriel (de 10% a 25%, ajustável) e a diferença sobre o valor atual.
2. O Gabriel vê o pedido em *Jornada > Aprovação*, com o valor atual, o da tabela, a diferença em % e a referência. **Aprova** ou **pede ajuste**.
3. **Enquanto espera, não ofereça o valor ao paciente.** O botão **Renovar** continua sugerindo o valor da tabela; o valor proposto **não** aparece lá.
4. **Aprovado:** o valor passa a ser a **sugestão do botão Renovar** (você ainda pode mudar na hora) e a ficha mostra "Aprovado". Dá para **propor outro valor** (volta a esperar) ou usar **Retirar a proposta**.
5. Renovar fecha o ciclo: a aprovação é **do ciclo**, então no ciclo novo o valor começa do zero.
Só vale para paciente **ativo, com plano e pagando em reais**. Com o interruptor desligado, o bloco some da ficha e o envio é recusado.

**Combinados que adotei (confirme com o Gabriel):** (1) o aprovador é um nome só (*Jornada > Ajustes > Quem aprova*, padrão Gabriel) para plano, dieta, treino, dossiê e valor; (2) quem manda o valor proposto é escolhido na equipe (opcional); (3) o prazo do pedido é o **mesmo dia útil** em que a etapa foi concluída (como na aprovação do plano); (4) quem monta o treino começa igual a quem faz as consultas (Gabriel), então a aprovação do treino só aparece quando você escolher outra pessoa.

**Importante (login por pessoa):** hoje só existe o login de administrador. Até a **Atualização 10 (Equipe e perfis)**, a aprovação é um **combinado da equipe**: o sistema registra o pedido, o recado e a decisão, mas **não impede** que outra pessoa clique em Aprovar. Com o login por pessoa, só o Gabriel (ou quem você definir) poderá aprovar.

**Segurança e LGPD:** só administrador; todas as ações usam o token de segurança (CSRF); pedidos, recados, decisões e valores propostos ficam na linha do tempo e na auditoria; **nada disso aparece no app do paciente** (existe teste automático). A exclusão LGPD do paciente apaga junto o ciclo e as propostas de valor.

### Atualização 13, 13.1 e 13.2 (Jornada do paciente, parte 3: Modo Babá, check-in, rotina, aniversário e quem não responde)
**Esta atualização NÃO tem SQL.** Basta atualizar os arquivos (`git pull`, ou o ZIP por cima) e dar **Ctrl + F5** (o app passa para a versão `ndo-v28`). A **13.1** (ajustes depois do seu primeiro teste: Escalável e o calendário dos 8 contatos) e a **13.2** (sem nomes fixos e, na época, o treino dos atletas) também **não têm SQL**. *(Atualização 15: o treino semanal dos atletas **saiu da Jornada** e virou a área própria **Atletas**; veja a seção da Atualização 15.)* Se você ainda não importou algum SQL das atualizações anteriores, a ordem continua: 05 → 06 → 07 → 08 → 08.1 → 09 → 09.2 → 11 → 12 → 12.1 → 12.2.

**A ideia:** depois da Entrada, o sistema lembra a equipe de **quem chamar e quando**, e a equipe só registra se o paciente **respondeu** ou **não**. O sistema **nunca manda mensagem**: o contato é pelo WhatsApp, como sempre. Tudo aparece em **Jornada > Tarefas** (com o filtro por tipo), nas abas novas **Modo Babá** e **Sem resposta**, e na ficha (aba **Jornada**, painel **Acompanhamento**).

| O que | Quando nasce | Quem faz |
|---|---|---|
| **Modo Babá de entrada** | **8 contatos em 4 semanas**, na **terça e na sexta**, a partir da **primeira terça ou sexta depois da confirmação do acesso** (D+1) | Responsável da ficha; sem ele, o plantão; sem plantão, a tarefa fica **sem responsável** e aparece para a equipe toda. **Atleta é igual aos outros pacientes** (o treino do atleta tem rotina própria, abaixo) |
| **Check-in quinzenal** | **sábado, 9h**, de 14 em 14 dias. O **primeiro** cai no sábado de **9 a 15 dias depois da liberação do plano** | o mesmo cuidador |
| **Contato da semana** | **sexta**, nas semanas **sem** check-in, **depois** do Modo Babá (nunca no mesmo dia/semana do check-in) | o mesmo cuidador |
| **Escalável** (13.1) | **sem Modo Babá**. Por mês: **2 contatos na sexta** + **1 check-in de sábado** + **1 reavaliação com fotos de sábado (a cada 30 dias)**. Os sábados vão de 14 em 14 dias: um é check-in, o seguinte é a reavaliação com fotos | contato da sexta e check-in: o cuidador; **reavaliação com fotos: a equipe** (sem nome fixo; depois a equipe monta o plano e a aprovação passa pelo Gabriel) |
| ~~**Treino dos atletas** (13.2)~~ | **Saiu da Jornada na Atualização 15.** O envio semanal do treino e do plano de prova agora fica na área **Atletas** (menu *Dia a dia*), com aprovação do Gabriel e a aba *Enviados*. Tarefas antigas de segunda e quinta que ainda estavam abertas viram "deixou de valer". | veja a Atualização 15 |
| **Mensagem de aniversário** | no dia (a tarefa mostra se o paciente autorizou mensagens e o WhatsApp já traz o texto de *Aniversariantes*) | Suporte |
| **Sem resposta** | **4 dias** (Suporte, "tentar de novo"), **7 dias** (equipe, nas **quintas-feiras**) e **14 dias** (Gabriel, conversa direta) | nomes ajustáveis em *Ajustes* (em branco, a equipe toda) |

**Como se usa**
- Cada contato (Modo Babá, check-in, contato da semana) tem os botões **Respondeu** e **Sem resposta** (e **Observação…**, opcional). Conclui a tarefa e guarda o resultado na linha do tempo.
- **Sem resposta** começa a contar os dias. Se o paciente continuar sem responder, nascem os níveis **amarelo (4 dias), laranja (7) e vermelho (14)**, sempre contados do **primeiro** "Sem resposta" depois da última vez que ele respondeu.
- **O silêncio acaba quando alguém registra que o paciente respondeu**: pelo botão **Respondeu** de um contato seguinte, ou por **"Paciente respondeu"** (nas tarefas do escalonamento, na aba **Sem resposta** ou na ficha) quando ele escreveu por conta própria. As tarefas de escalonamento abertas viram "Deixou de valer" e **não voltam**. Se ele sumir de novo, a conta recomeça do novo "Sem resposta".
- **Quem renova não passa pelo Modo Babá**: segue direto na rotina (check-in quinzenal e contato da sexta). Quem já era paciente antes do sistema também.
- **Janela curta:** só nascem tarefas dos próximos **7 dias** e de poucos dias para trás. Contato que ninguém registrou **vence sozinho** (3 dias depois no Modo Babá; 6 dias no check-in e no contato da sexta; aniversário no dia seguinte) e **fica na linha do tempo** ("Passou do prazo sem registro"). O escalonamento **não vence**: fica até o paciente responder.
- **Check-in dos pacientes que já existem:** como não há "liberação" para contar, usam um **sábado de referência** (*Ajustes*): o check-in cai nesse sábado e de 14 em 14 dias. Quem faz um check-in passa a seguir a **própria sequência**.
- **Ligar e desligar:** em **Jornada > Ajustes > Acompanhamento depois da Entrada** há 4 interruptores (Modo Babá, check-in e contato, aniversário, escalonamento). **Ao ligar um item, ele só vale daqui para frente** (não cria tarefa do passado). Desligar faz as tarefas abertas daquele item deixarem de valer; o histórico fica.
- **Calendário dos 8 contatos (13.1):** as tarefas só aparecem em *Tarefas* **7 dias antes** de cada contato (para a lista não encher), por isso no começo você vê só a semana 1 e 2. Na aba **Modo Babá** e na ficha, o **calendário mostra os 8 contatos de uma vez**, com a data e a situação de cada um (**Respondeu, Sem resposta, Na lista, Hoje, Atrasado, Passou do prazo, Em breve**).
- **Abas novas:** **Modo Babá** (quem está nas 4 semanas, o calendário dos 8 contatos, quantos já foram feitos, quem está sem resposta) e **Sem resposta** (por dias de silêncio, com o nível, quem cuida agora, **Paciente respondeu** e WhatsApp). O Painel (Operação) avisa quantos pacientes estão sem resposta há 4, 7 e 14 dias.
- **Atenção ao volume:** com ~170 pacientes, a rotina gera cerca de **um contato por paciente por semana** (check-in ou contato da sexta). Se for demais no começo, desligue **Check-in e contato** em *Ajustes* e religue quando a equipe estiver pronta.

**Combinados (o que o Gabriel já confirmou e o que falta confirmar):**
- **Confirmados pelo Gabriel:** (1) o Modo Babá começa depois que a tarefa **"Confirmar o acesso (D+1)" é concluída**, e quem renova não passa por ele; (2) o **primeiro check-in** é o sábado de 9 a 15 dias depois da **liberação do plano**; (3) o silêncio conta do **primeiro** "Sem resposta" e **só termina** com uma resposta registrada pela equipe; (4) os check-ins dos pacientes que já existem seguem **um sábado de referência** comum (você escolhe em *Ajustes*).
- **Corrigidos na 13.1:** (5) o **Escalável** não é só mensal: tem contato na sexta, check-in quinzenal e a **reavaliação com fotos a cada 30 dias** (segundo sábado).
- **Corrigidos na 13.2 (29/11/2026, depois da sua resposta):** (6) **atleta**: **Modo Babá, check-in, contato da sexta e confirmação D+1** do atleta seguem **quem estiver escalado** (Responsável da ficha ou plantão), como os de qualquer paciente. *(O treino semanal, que nesta atualização era da Jornada, passou para a área Atletas na Atualização 15.)* (7) **Sem nomes fixos**: assistentes e estagiários **não têm nome por padrão**. A tarefa aparece para a equipe toda e quem faz o quê fica no **manual da equipe** (depois isso será automatizado). Só o que é do Gabriel (consultas, aprovação, conversa direta do 14º dia) e o "Suporte" (uma função) começam preenchidos. (8) A **reavaliação com fotos** do Escalável vai para a **equipe** (não necessariamente uma pessoa fixa); depois a equipe monta o plano e **a aprovação passa pelo Gabriel**.
- **Ainda para confirmar:** (9) o **escalonamento**: depois do 1º "Sem resposta", no **4º dia** nasce a tarefa do Suporte; no **7º dia** a tarefa é da equipe, mas com prazo na **próxima quinta-feira**; no **14º dia** é do Gabriel, **no próprio dia**. Exemplo: sem resposta na segunda 1º → Suporte na sexta 5 → equipe na quinta 11 (o 7º dia é segunda 8) → Gabriel na segunda 15. A quinta continua? (ela existia porque era o dia de uma pessoa da equipe); (10) o envio semanal do treino (agora na área **Atletas**) vale também para atleta que **já tem assessoria ou treinador**? Hoje vale para todo atleta com plano em andamento; (11) o **Modo Babá excepcional** (paciente que precisa de mais atenção) fica para a **Atualização 13.3**.

**Como ficou a 13.2 (sem nomes fixos):** em *Jornada > Ajustes > Quem faz cada tarefa* **nenhum nome é obrigatório** (só "Quem aprova", que começa com o Gabriel). Campo em branco = a tarefa nasce **sem responsável** e aparece para todos; quem for fazer usa **Passar…**. Se você já tinha escrito nomes, o botão **Salvar e deixar sem nome fixo** (no fim da página) limpa o dossiê, os contatos, o grupo, o plano e o 7º dia; ele **não** mexe em quem aprova, nas consultas, no Suporte nem no 14º dia. Dá para escrever um nome quando a equipe decidir.

**Segurança e LGPD:** só administrador; todas as ações usam o token de segurança (CSRF); respostas e observações ficam na linha do tempo da Jornada; **nada disso aparece no app do paciente** (existe teste automático); a exclusão LGPD do paciente apaga também as tarefas e a linha do tempo. **Importante:** enquanto não existir login por pessoa (Atualização 10), "quem cuida" é o **nome na tarefa**: cada um filtra pelo seu nome.

### Atualização 14 (Contas a pagar)
**Esta atualização TEM SQL** (cria 3 tabelas novas; não mexe em nenhuma que já existe e não apaga nada). Faça nesta ordem:
1. Atualize os arquivos (`git pull`, ou o ZIP por cima). **Cuidado com o ZIP:** ele traz o `config/config.php` de exemplo; se você já mexeu no seu, **não deixe o ZIP sobrescrevê-lo**.
2. **phpMyAdmin** → clique no banco `nodaysoffclub` (menu da esquerda) → aba **Importar** → **Escolher arquivo** → `database/atualizacao_14_contas_a_pagar.sql` → **Executar** (no fim da página).
3. Abra o sistema com **Ctrl + F5** (o app passa para a versão `ndo-v29`).

**Ordem dos SQLs de quem já tinha o sistema:** 05 → 06 → 07 → 08 → 08.1 → 09 → 09.2 → 11 → 12 → 12.1 → 12.2 → **14**. (As Atualizações 13, 13.1 e 13.2 não têm SQL.) Se abrir o sistema **sem** importar, nada quebra: o painel todo funciona e a tela *Contas a pagar* mostra um aviso com este passo a passo.

**A ideia:** um lugar para **lembrar e controlar** o que o negócio precisa pagar. Menu **Dia a dia > Contas a pagar** (abaixo de Financeiro). **Só o administrador vê**; o paciente nunca vê nada (existe teste automático). Neste primeiro momento ele **não** entra nas contas do Painel (nada de "Recebido − Pago"): é só controle.

| O que | Como funciona |
|---|---|
| **Nova conta** | O que é, categoria, quem recebe (opcional), valor em R$, vencimento e observação. Limite de R$ 99.999,99 por conta. **Só em reais.** |
| **Repete todo mês** | Marque na conta nova (aluguel, internet, sistemas, contador...). O sistema cria a conta de cada mês sozinho, no mesmo dia (dia 31 vira o último dia dos meses menores). "Por quantos meses?" em branco = sem fim. |
| **Paguei** | Marca como paga hoje, com o valor cheio. **Data/valor** abre os campos para pagar em outro dia (nunca no futuro) ou um valor diferente (juros, desconto). O **clipe** anexa o comprovante (foto ou PDF), guardado em pasta privada. |
| **Desfazer** | Volta uma conta paga para "em aberto" (o comprovante continua guardado). |
| **Cancelar / Reativar** | Cancelar tira a conta das somas (lançada por engano, não vai mais pagar). Conta **paga** precisa de Desfazer antes. As canceladas ficam em "Canceladas", com Reativar. Contas não são apagadas. |
| **Em aberto** | Tudo que não foi pago, de qualquer mês, em grupos: Atrasadas, Vencem hoje, Próximos 7 dias, Mais para frente. Também há Todas do mês, Pagas no mês e Canceladas, com busca e filtro por categoria. |
| **Cartões** | Atrasadas · Vencem em 7 dias · A pagar no mês · Pago no mês. |
| **Avisos** | Selo no menu (atrasadas + as de hoje) e uma faixa **Contas a pagar** no Painel > Operação. |
| **Categorias** | Começam 4: Contas fixas, Fornecedores e compras avulsas, **Equipe e PJs** (restrita) e Impostos e contador. Dá para criar, renomear e desativar (nunca apagar). **Restrita** = só quem tem permissão enxerga; hoje todo mundo que usa o módulo é administrador, então a regra já fica pronta para a Equipe e perfis (Atualização 10). |
| **Contas que repetem** | Lista das repetições: **Editar** (descrição, categoria, quem recebe, valor e observação, valendo para as contas em aberto que ainda vão vencer) e **Encerrar** (para de criar e cancela as contas futuras; o que já venceu ou foi pago continua). O dia do mês não muda: encerre e crie outra. |

**Combinados feitos por mim, para você e o Gabriel confirmarem:** (1) só em reais; (2) o sistema mantém prontas as contas que vencem **de 35 dias atrás até 62 dias à frente** (uma conta antiga demais não vira atraso de repente); (3) editar uma repetição **não** mexe no que já venceu ou foi pago; (4) "Equipe e PJs" já nasce restrita; (5) não há "apagar conta": use Cancelar.

**Segurança e privacidade:** só administrador (regra única `payables`, no mesmo molde do CRM); todas as ações usam o token de segurança (CSRF); comprovantes ficam fora da área pública e só o admin abre; as ações ficam na **Auditoria**.

### Atualização 14.1 (Consultas mais claras na ficha)
**Esta atualização NÃO tem SQL.** Basta atualizar os arquivos (`git pull`, ou o ZIP por cima; cuidado para o ZIP não sobrescrever o seu `config/config.php`) e dar **Ctrl + F5** (o app passa para a versão `ndo-v30`).

**O que estava confuso (aba Acompanhamento da ficha):** o paciente tinha a 1ª consulta marcada para hoje e a tela dizia "0 de 4". Os dois estavam certos, mas pareciam contraditórios: o **"x de y" conta só as consultas já registradas (feitas)**, e a data marcada é só a **agenda**. Além disso havia dois campos de data parecidos ("Marcar para…" e "Data da consulta").

| O que mudou | Como ficou |
|---|---|
| **Contador** | Passou a dizer **"consultas feitas"** (também na etiqueta do topo da ficha), com uma frase curta explicando que o dia marcado é só a agenda e que a consulta passa a contar quando for registrada. |
| **Consulta de hoje ou atrasada** | O cartão "Próxima consulta" mostra **"É hoje"** (ou "Consulta atrasada há N dias") e ganhou o botão **Registrar como realizada**, com a data (hoje, mas dá para trocar) e o tipo (presencial ou online). Um clique e o contador sobe para "1 de 4". |
| **Consulta ainda no futuro** | Não aparece o botão de registrar (a consulta ainda não aconteceu). O "Marcar para…" continua para remarcar. |
| **Formulário geral** | Ficou recolhido em **"Lançar outra consulta ou consultas antigas"** (para várias consultas antigas de uma vez, outra data etc.). Quando o paciente não tem próxima consulta (plano sem cota, por exemplo), ele já vem aberto. |

**Decisão que NÃO mudou (confirmar com o Gabriel):** a consulta só conta no "x de y" quando alguém **registra que ela aconteceu**. O sistema não registra sozinho no dia marcado, porque não tem como saber se o paciente apareceu (faltou, remarcou, viajou...). Se o Gabriel preferir que conte automaticamente no dia marcado, é possível, mas uma falta passaria a contar como consulta feita.

### Atualização 15 (Atletas)
**Esta atualização TEM SQL** (cria 1 tabela nova; não mexe em nenhuma que já existe e não apaga nada). Faça nesta ordem:
1. Atualize os arquivos (`git pull`, ou o ZIP por cima). **Cuidado com o ZIP:** ele traz o `config/config.php` de exemplo; se você já mexeu no seu, **não deixe o ZIP sobrescrevê-lo**.
2. **phpMyAdmin** → clique no banco `nodaysoffclub` (menu da esquerda) → aba **Importar** → **Escolher arquivo** → `database/atualizacao_15_atletas.sql` → **Executar** (no fim da página).
3. Abra o sistema com **Ctrl + F5**. (Nenhuma tela de aparência mudou, então o app continua na versão `ndo-v30`.)

**Ordem dos SQLs de quem já tinha o sistema:** 05 → 06 → 07 → 08 → 08.1 → 09 → 09.2 → 11 → 12 → 12.1 → 12.2 → 14 → **15** → **16**. (As Atualizações 13, 13.1, 13.2, 14.1, 15.1, 15.2 e 17 não têm SQL.) Se abrir o sistema **sem** importar, nada quebra: o resto funciona e a tela *Atletas* mostra um aviso com este passo a passo.

**A ideia (como a equipe trabalha):** toda semana, para cada **atleta** (paciente com a chave **É atleta** na ficha), alguém coleta como foram os treinos e as provas do fim de semana (longão no sábado, Hyrox etc.) e monta ou o **treino da semana** ou o **plano de prova**. Como isso mexe na alimentação, o **Gabriel aprova** antes de enviar. O sistema **só lembra e registra**: ele **nunca manda mensagem**. A equipe envia pelo WhatsApp e marca **"Enviei"**. Isso **não** faz parte da Jornada do paciente (é uma rotina semanal da equipe); por isso saiu de lá.

**Onde fica:** menu **Dia a dia > Atletas** (com um selo vermelho quando há algo atrasado, que vence hoje ou esperando o Gabriel). Quatro abas:

| Aba | Para que serve |
|---|---|
| **A fazer** | Cada atleta com plano em andamento aparece em **Falta montar**. Clique em **Montei…**, escolha **Orientações de treino** ou **Plano de prova**, diga quem montou (opcional) e deixe um recado para o Gabriel (opcional). Depois da aprovação o item passa para **Falta enviar**, com o botão **Enviei…** (dia e quem enviou). |
| **Aprovação** | O que está esperando o Gabriel. **Aprovar** libera para enviar. **Pedir ajuste…** devolve para quem montou com o recado dele (o texto é obrigatório); o item volta para *Falta montar* mostrando "Ajuste pedido". |
| **Enviados** | A conferência de **quem já recebeu**, semana a semana: "X de Y enviados", filtros *Todos / Enviados / Faltam / Dispensados*, setas para a semana anterior e a próxima, e **Desfazer** se marcou enviado por engano. |
| **Ajustes** | Liga ou desliga a lista semanal e as duas aprovações (treino da semana e plano de prova). Os dois começam **ligados**. |

**Regras que valem para todo mundo:**
- **Semana = segunda a domingo; o prazo é a quinta-feira.** Passou da quinta sem enviar = **Atrasado há N dias** (vermelho). O que ficou para trás nas últimas 2 semanas continua na lista; o que é mais antigo fica só na aba *Enviados*. **Exceção justa:** se a lista da semana só foi criada **depois da quinta** (por exemplo, no primeiro dia em que você usa o sistema, ou um atleta que entrou na sexta), os itens aparecem com **"Entrou depois da quinta"** e **não** contam como atraso (ninguém teve chance de ver antes do prazo); dá para montar e enviar normalmente ou usar *Não precisa esta semana*.
- **Quem entra:** paciente **ativo**, com **É atleta**, **plano em andamento** (não vencido e já iniciado). Paciente novo na **Entrada** só aparece depois que o plano foi **liberado** (tarefa "Liberar o plano"). Quem deixa de ser atleta, fica inativo ou vence sai das listas (o histórico fica guardado).
- **Quem aprova** é o mesmo de *Jornada > Ajustes > Quem aprova* (começa com o Gabriel). Se **o próprio Gabriel** é quem monta, o sistema **não pede aprovação dele mesmo**: vai direto para *Falta enviar*.
- **Não precisa esta semana** (viagem, pausa...): dispensa o item, com o motivo se quiser; **Reabrir** desfaz.
- **Só o administrador usa.** O paciente não vê nada disto (existe teste automático) e a ficha dele (aba *Acompanhamento*) ganhou o painel **Treino da semana (atleta)**, só para a equipe.
- **Painel:** nova faixa **Atletas da semana** (atrasados, esperando aprovação, falta montar, falta enviar).
- **Excluir o paciente (LGPD)** apaga também os envios semanais dele.

**O que mudou na Jornada:** as tarefas **"Atleta: coletar os treinos do fim de semana"** (segunda) e **"Atleta: enviar as orientações de treino ou o plano de prova"** (quinta) **deixaram de existir**, junto com o interruptor e o nome "Treino dos atletas" nos Ajustes. Quem ainda tinha essas tarefas abertas vê **"deixou de valer"**. Os contatos do atleta (Modo Babá, check-in, sexta) continuam iguais aos dos outros pacientes.

**Combinados para confirmar com o Gabriel** (escolhi o mais simples; dá para mudar):
1. O prazo de envio é **quinta-feira**? (Escolhi quinta porque era o dia da rotina antiga.)
2. **As duas** coisas passam pela aprovação dele: orientações de treino da semana **e** plano de prova (você confirmou). Está certo manter assim todas as semanas, ou o treino comum pode seguir sem aprovação (basta desmarcar em *Atletas > Ajustes*)?
3. Atleta **que já tem assessoria ou treinador** também recebe o envio semanal? (Hoje, sim.)
4. Enquanto não existir **login por pessoa** (Atualização 10), a aprovação é um **combinado da equipe**: o sistema não impede que outra pessoa clique em *Aprovar*. Só o administrador entra no sistema, mas hoje o login é um só.
5. Quem **monta** e quem **envia** aparecem só como nome (lista de Responsáveis), opcionais. Depois da Atualização 10, vira "quem estava logado".

### Atualização 15.1 (Indicadores modernos na tela Pacientes)
**Esta atualização NÃO tem SQL.** Basta atualizar os arquivos (`git pull`, ou o ZIP por cima; cuidado para o ZIP não sobrescrever o seu `config/config.php`) e dar **Ctrl + F5** (o app passa para a versão `ndo-v31`, porque o visual mudou).

**O que mudou:** no alto da tela **Pacientes**, os 5 cartões antigos viraram **4 cartões modernos**: número grande, a comparação com o mês passado e **detalhes pequenos embaixo**. O **Faturamento contratado saiu** daqui (fica só no **Financeiro** e no **Painel**).

| Cartão | O que mostra | Ao clicar |
|---|---|---|
| **Pacientes em carteira** | Quantos têm plano em dia hoje, a seta contra o mês passado e uma **barra por plano** (os 3 maiores planos + "Outros planos"), cada um com a sua quantidade. | O título abre os pacientes ativos; cada plano da legenda abre os ativos **daquele plano**. |
| **Entraram no mês** | Quantos pacientes começaram neste mês, a seta contra o mês passado, quantos entraram **nos últimos 7 dias** e quantos tinham entrado no mês passado **até o mesmo dia**. | Abre a lista **Entraram no mês** (vira uma etiqueta abaixo da barra de filtros). |
| **Renovação próxima** | Quantos pacientes ativos têm o plano vencendo **de hoje até 30 dias**, separados em 3 faixas coloridas: **0–7 dias** (vermelho), **8–15 dias** (amarelo) e **16–30 dias** (neutro). Embaixo, quantos já **venceram e ainda estão sem decisão**. | O título abre todos os que vencem em até 30 dias; cada faixa abre só os daquela faixa; "Vencidos, sem decisão" abre os vencidos. **O número do cartão é sempre igual ao tamanho da lista.** |
| **Taxa de renovação** | A porcentagem **do mês** (dos planos que venceram neste mês, quantos renovaram), a seta em pontos contra o mês passado, uma **barra de progresso**, "Renovaram X de Y" e quantos **ainda vencem até o fim do mês**. | É só informação (não abre lista). |

**Regra nova de 30 dias:** "Renovação próxima" passou de **15 para 30 dias** em tudo na tela Pacientes: o cartão, o atalho **Renovação próxima** e a etiqueta amarela na linha do paciente. O que **não** mudou: o selo amarelo do **Painel** e o "Vencem logo" continuam usando os dias das **Configurações** (padrão 15), porque o Painel tem a sua própria regra de risco.

**Combinados para confirmar com o Gabriel:** (1) 30 dias é a janela certa para "Renovação próxima", ou ele quer 45? (2) A taxa do mês conta só os planos **que já venceram até hoje**; quem ainda vai vencer neste mês aparece à parte, em "Ainda vencem no mês". Está bom assim?

### Atualização 15.2 (Jornada com 5 abas e barra limpa na tela Pacientes)
> **Atualização 19:** a página Jornada agora tem **4 abas** (Entrada e Modo Babá viraram *Pacientes novos*).
**Esta atualização NÃO tem SQL.** Basta atualizar os arquivos (`git pull`, ou o ZIP por cima; cuidado para o ZIP não sobrescrever o seu `config/config.php`) e dar **Ctrl + F5** (o app passa para a versão `ndo-v32`, porque o visual mudou).

**Pedido da equipe:** deixar a tela mais **limpa**, sem filtros demais.

**1) Jornada do paciente: saíram as abas Renovações e Vencidos.** A Jornada ficou com **5 abas**: Tarefas, Entrada, Modo Babá, Sem resposta e Aprovação. Quem vence e quem já venceu continua visível na tela **Pacientes** (cartão *Renovação próxima*, com as faixas, e *Vencidos, sem decisão*). Quem abrir um endereço antigo (`?aba=renovacoes` ou `?aba=vencidos`) cai nas Tarefas. Em *Jornada > Ajustes* sumiu o campo "janela da aba Renovações" (não servia mais para nada). As tarefas de renovação continuam nascendo sozinhas, em *Tarefas*.

**2) Pacientes: barra limpa.**
| Antes | Agora |
|---|---|
| Busca + 4 seletores (Plano, Modalidade, Status, Vencimento) + botão Buscar | **Abas Todos · Ativos · Inativos** + **busca** + botão **Filtros** |
| "Mais filtros" (Responsável, Consultas, Ordenar) + 10 atalhos | Tudo dentro de **Filtros** (fechado): Plano, Modalidade, Vencimento, Responsável, Consultas, **Grupo** e Ordenar por |
| Fileira de 5 atalhos com contagem (Todos, Ativos, Vencidos, Em atraso, Renovação próxima) | **Sai.** Os cartões do alto fazem esse papel (clicar abre a lista) |
| Status: Ativos, Vencidos, Inativos, **Desativados**, Sem data | **Ativos** e **Inativos**. O **Desativado** deixa de ser filtro: conta como Inativo |

- **Grupo** reúne os atalhos de atletas: **Atletas, Competem, Sem assessoria e Cadastro incompleto**.
- O botão **Filtros** mostra o **número** de filtros ligados lá dentro e abre sozinho quando há algum. Os filtros ligados aparecem como **etiquetas com ×** abaixo da barra; **Limpar filtros** tira todos.
- No **celular** a barra fica em duas linhas (abas em cima; busca e Filtros embaixo).
- **Links antigos continuam funcionando** (Painel, Jornada e App do paciente): `?f=yellow`, `?f=red`, `?f=exited`, `?f=away`, `?f=athletes` etc. Eles só aparecem como etiqueta.
- **Cartão novo na tela:** *Entraram no mês* ganhou a linha **Saíram no mês** (quantos foram inativados neste mês), ao lado de quem entrou. Clicar abre a lista. Só conta quem foi inativado pela Jornada (que grava a data da saída).

**Combinado para confirmar com o Gabriel:** quem tem o plano **vencido e ninguém decidiu** não entra em **Ativos** (que é "plano em dia") nem em **Inativos**: aparece em **Todos** e no cartão *Vencidos, sem decisão*. Se ele preferir que **Ativos já inclua os vencidos** (ficaria só Ativo e Inativo, como ele pensa), é uma troca pequena.

### Atualização 16 (CRM mais simples: Em Conversa → Proposta/Negociação → Ganhou ou Perdeu)
> **Atualização 18 mudou o item 6:** o *follow-up infinito* de quem Perdeu **acabou**. Agora quem perde entra no quadro **Perdidos** (contatos aos 15, 30, 45, 60 e 75 dias) e, depois, vai para a **Base de não convertidos**. Leia a seção **Atualização 18** (abaixo).
**Esta atualização TEM SQL.** Passo a passo, **nesta ordem**:
1. Atualize os arquivos (`git pull`, ou o ZIP por cima; **cuidado**: o ZIP traz um `config/config.php` que pode sobrescrever o seu).
2. **phpMyAdmin** → clique no banco `nodaysoffclub` (menu da esquerda) → aba **Importar** → **Escolher arquivo** → `database/atualizacao_16_crm_simples.sql` → **Executar**. Faça isso **antes** de abrir o sistema.
3. Abra o sistema e dê **Ctrl + F5** (o app passa para a versão `ndo-v33`, porque as telas do CRM mudaram).

**Pedido da equipe (13/12):** deixar o CRM mais simples.

**1) Cadastro de lead:** ficou só **Nome, WhatsApp e Origem** na frente (E-mail, Instagram, Objetivo, Data de entrada, Temperatura, Quem indicou e Observações ficam em *Mais dados*). **Saíram:** canal de contato, modalidade, plano de interesse, responsável e a escolha da etapa (todo lead novo entra em **Novo lead**).

**2) Registrar contato:** saíram *Observações*, *Quem faz o retorno*, a *mensagem pronta de WhatsApp* (o botão inteiro saiu do CRM; as mensagens que ficavam em *Configurações* também) e o *responsável*. Na tela *Converter em paciente* saiu o campo **Responsável pelo paciente**.

**3) Cores da temperatura:** **Frio = azul**, **Morno = verde**, **Quente = vermelho**.

**4) Funil novo:**
| Coluna | O que é |
|---|---|
| **Novo lead** | acabou de chegar |
| **Em Conversa** | (antes *Primeiro contato*) já estamos conversando |
| **Proposta enviada/Negociação** | (antes eram duas etapas) tem o **contador de cobranças**: "Cobranças: 1 de 3" |
| **Ganhou** | virou paciente (mostra quem virou paciente **neste mês**) |
| **Perdeu** | quem disse não; entra no **follow-up infinito** |

As etapas *Qualificação* e *Engajamento* saíram. **Nada é apagado:** as etapas antigas ficam **desativadas** (dá para reativar em *CRM > Configurar*) e os leads que estavam nelas foram para a etapa nova, com uma linha na linha do tempo de cada um ("Etapas do funil simplificadas").
- **Ganhou** e **Perdeu** são as duas últimas colunas do Funil. Elas são **só para consultar**: arrastar um cartão para lá **abre a conversão** (Ganhou) ou **o formulário de perda** (Perdeu), e nada é gravado antes de você confirmar.

**5) Contador de cobranças (automático):** na etapa **Proposta enviada/Negociação**, cada **contato registrado** conta **1 cobrança**. Aparece como **"Cobranças: N de 3"** no cartão do Funil, no Follow-up, na Lista e na ficha. Quando chega em **3** o cartão fica destacado ("hora de decidir") e o lead entra no atalho **Hora de decidir**. **O sistema não move o lead sozinho**: a decisão (Ganhou ou Perdeu) é de vocês. Ao **mudar de etapa**, o contador **zera**. O limite (3) muda em *CRM > Configurar > Cobranças da proposta*, e dá para ligar o contador em outra etapa (caixinha *Conta cobranças*).

**6) Follow-up infinito de quem Perdeu:** **todo** lead que vira *Perdeu* entra no follow-up, **sem caixinha de autorização** (a caixinha saiu). Ele é lembrado **15, 30 e 45 dias depois da perda** e, depois disso, **a cada 45 dias, sem parar**. Só sai quem estiver como **Não contatar**, ou quando a equipe usa **Parar o follow-up** na ficha (aí aparece **Retomar follow-up**). Os dias mudam em *CRM > Configurar > Follow-up de quem Perdeu*. Os leads que **já estavam como perdidos** entram sozinhos pelo SQL (a 1ª tentativa é 15 dias depois da perda ou **hoje**, se esse prazo já passou).

**7) Também saiu:** a **Receita potencial** (o valor do plano de interesse; o dinheiro da venda aparece quando o lead vira paciente), o **filtro e a atribuição por responsável**, o **"Retorno de"** (tarefa de uma pessoa) e a escolha de **autorização**. Nos dados antigos **nada foi apagado**: canal, modalidade, plano, responsável e autorização continuam gravados e **não se perdem** se você editar um lead antigo; só deixaram de aparecer.

**Combinados para confirmar com a equipe:**
1. "Follow-up infinito = 15, 30 e 45 dias e depois a cada 45" é o que vocês querem? (Eu entendi assim; dá para mudar em Configurar.)
2. Depois das 3 cobranças o sistema só **destaca** o lead (não move sozinho). Está bom?
3. **LGPD:** como agora **todo lead perdido** continua sendo procurado, vale **conferir com um advogado** a base legal para continuar contatando quem já disse não. (Quem pedir para parar fica como **Não contatar**, e a exclusão continua disponível.)
4. Tirei também o **Responsável pelo paciente** da conversão (entendi que era isso que vocês pediram). Se o paciente convertido precisar de responsável, é só escolher na ficha dele.

### Atualização 17 (Visual por dentro: estilos organizados e modo escuro no app do paciente)
**Esta atualização NÃO tem SQL.** Só atualize os arquivos (`git pull`, ou o ZIP por cima; **cuidado**: o ZIP traz um `config/config.php` que pode sobrescrever o seu) e dê **Ctrl + F5** (o app passa para a versão `ndo-v34`). Não precisa abrir o phpMyAdmin.

**Primeiro passo da Fase 1 do documento de reformulação.** Duas mudanças, uma por dentro e uma por fora:

**1) Por dentro (segurança e organização): o HTML não tem mais `style="..."`.** Eram 280 "estilos soltos" escritos dentro das telas (quase todos só de espaçamento). Agora cada medida é uma **classe** no `assets/css/app.css` (bloco *Atualização 17: classes de medida*). O nome diz o que faz: `u-mt-8` = margem de cima 8 px, `u-m-0-0-12` = margem `0 0 12px`, `u-maxw-720` = largura máxima 720 px. Barras de progresso usam `u-pct-0` … `u-pct-100`; pedaços de barra dividida usam `u-fg-1` … `u-fg-100`; avatares de iniciais usam `av-16` … `av-96`. Com isso a política de segurança (CSP) **deixou de aceitar estilo dentro do HTML** (saiu o `'unsafe-inline'` do `style-src`): se alguém colar um `style="..."` numa tela nova, o navegador **ignora** e mostra um aviso no console. **Para quem mexer depois:** use uma classe existente ou crie uma no `app.css`. O visual do tema claro **não mudou** (conferido comparando 79 telas, antes e depois, no Chrome).

**2) Por fora (o que o paciente vê): modo escuro.** Em **Perfil > Aparência** o paciente escolhe **Automático** (segue o celular), **Claro** ou **Escuro**. A escolha fica **só naquele aparelho** (não vai para o servidor). Vale para o **app do paciente** e para as telas de **login**; o **painel da equipe (`/admin`) continua claro** (fica para uma próxima etapa).
- Cores do escuro (proposta, para o Gabriel aprovar): fundo `#141210`, cartão `#1E1B18`, texto `#F5F3EE`, texto de apoio `#A8A398`, verde `#5CC689`, amarelo `#E0A84A`, vermelho `#F07A72`. Todas conferidas: **texto com contraste de pelo menos 4,5:1 e borda de campo de pelo menos 3:1**, e o teste automático recalcula isso a partir do próprio CSS.
- O bloco de destaque da tela (na Início, o das sequências) fica **claro** sobre o fundo escuro, e o botão principal fica claro com letra escura (o inverso do tema claro).
- Como funciona por dentro: `assets/js/theme.js` roda no começo da página (para não piscar claro e depois escuro), põe `data-theme="dark"` ou `"light"` no `<html>` e o CSS troca as variáveis (bloco *Atualização 17: modo escuro* no fim do `app.css`). **Regra de ouro: cor nova sempre em variável** (`--card`, `--ink`, `--mute`...); cor escrita direto (`#fff`) não troca sozinha.

**Combinados para confirmar:**
1. As cores do modo escuro estão boas para o Gabriel? (Os valores ficam no começo do bloco do modo escuro; dá para ajustar.)
2. Quer o modo escuro também no **painel da equipe**? (Deixei de fora de propósito: o painel usa as cores da logo em vinho e creme e pede um desenho próprio.)
3. Aviso honesto da auditoria: as **bordas dos campos no tema claro** (`#CFCBC0` sobre branco) têm contraste de 1,6:1, abaixo dos 3:1 que o WCAG 2.2 pede para identificar um campo. Isso já era assim e **não foi mexido** (mudaria o visual claro). Entra na auditoria de acessibilidade do passo 7 do plano.

### Atualização 18 (CRM: quadro Perdidos e Base de não convertidos)
**Esta atualização TEM SQL.** Passo a passo, **nesta ordem**:
1. Atualize os arquivos (`git pull`, ou o ZIP por cima; **cuidado**: o ZIP traz um `config/config.php` que pode sobrescrever o seu).
2. **phpMyAdmin** → clique no banco `nodaysoffclub` (menu da esquerda) → aba **Importar** → **Escolher arquivo** → `database/atualizacao_18_perdidos.sql` → **Executar**. Faça isso **antes** de abrir o sistema. Pode importar mais de uma vez sem problema.
3. Abra o sistema e dê **Ctrl + F5** (o app passa para a versão `ndo-v35`, porque as telas do CRM mudaram).
Ordem dos SQL do banco, para quem ainda não fez todos: 05 → 06 → 07 → 08 → 08.1 → 09 → 09.2 → 11 → 12 → 12.1 → 12.2 → 14 → 15 → 16 → **18**. (As 13, 13.1, 13.2, 14.1, 15.1, 15.2 e 17 não têm SQL.)

**Pedido da equipe (20/12):** ao mover um lead para *Perdeu* não abrir uma tela nova pedindo datas; e criar um quadro só dos perdidos, com contatos aos 15, 30, 45, 60 e 75 dias, que termina numa base de quem não converteu, para campanhas futuras.

**1) Perder ficou em 1 clique.** No **Funil**, soltar o cartão em **Perdeu** (ou escolher *Mover para… Perdeu*) abre uma **janelinha só com o motivo da perda**. Escolheu o motivo, clicou *Marcar como Perdeu*: pronto. Sem página nova e sem datas. *Cancelar* ou **Esc** fecha e o lead continua onde estava. (A ficha do lead ainda tem o formulário *Marcar como Perdeu*, com observação.)

**2) Aba nova "Perdidos" (no lugar da antiga "Reativação").** Um quadro com **uma coluna para cada prazo: 15, 30, 45, 60 e 75 dias**. O lead entra na coluna de **15 dias** (o 1º contato é 15 dias depois da perda).
- **Registrar contato:** no cartão, **Registrar contato** (ou arraste para a **coluna seguinte**) abre uma janelinha: **"Consegui falar" ou "Não consegui"** (obrigatório), uma **observação** (opcional, até 300 letras) e a **temperatura** (opcional). Ao salvar, o cartão passa **sozinho** para a coluna seguinte e o próximo contato fica marcado para **15 dias depois do contato que você acabou de fazer** (não depois da data que estava prevista).
- O cartão só anda registrando o contato: arrastar para uma coluna que não é a seguinte **não faz nada** e o sistema explica por quê.
- **Voltou a conversar:** o botão reabre o lead no **Funil**, na etapa **Em Conversa**, com retorno para hoje.
- Aparecem **Contato atrasado** e **Contato para hoje** (atalhos com contagem), busca e filtros por temperatura e motivo. O número vermelho na aba **Perdidos**, no menu **CRM** e a faixa do Painel contam os contatos de perdidos que estão atrasados ou para hoje.

**3) Aba nova "Base" (a base de não convertidos).** Quem fez o **contato dos 75 dias** (o último) vai para a Base, e dá para **mandar para a Base** antes, pela ficha (*Mandar para a Base*). É **só uma lista com filtros** (busca, temperatura, motivo, ordem e paginação) com o último contato (consegui ou não falar + observação). Por enquanto **não tem botão de baixar planilha**: ele entra quando vocês forem fazer a campanha. Na Base cada lead tem: abrir a ficha, **Voltou a conversar** e **Voltar para o quadro Perdidos** (a contagem recomeça nos 15 dias). Quem está como **Não contatar** **fica de fora**: aparece só no atalho *Não contatar*, nunca na base de campanha.

**4) O que saiu.** O **follow-up infinito** (a cada 45 dias, sem parar) acabou: depois do último contato o lead vai para a Base e para de aparecer nos lembretes. A aba **Follow-up** passou a ter **só leads em aberto** (os perdidos têm o quadro deles). Saiu a configuração *depois, a cada N dias*; em *CRM > Configurar* o bloco agora é **Perdidos: prazos dos contatos** (de 1 a 5 prazos, de 15 a 365 dias; o padrão é 15, 30, 45, 60, 75).

**5) O que o SQL faz (não apaga nenhum lead nem histórico):** troca o prazo padrão de *15, 30, 45* para *15, 30, 45, 60, 75* (só se você nunca tinha mudado), apaga a configuração *repetir a cada N dias* e manda para a Base quem já tinha feito 5 contatos ou mais, ou já estava com o follow-up parado à mão. Quem estava no meio do caminho continua na coluna correspondente, com a data que já tinha.

**Combinados para confirmar com a equipe:**
1. Os 5 contatos (15 a 75 dias) e o "15 dias depois do último contato feito" são o que vocês querem?
2. **Campanha para a Base:** quando for a hora, vamos definir o formato da exportação. **LGPD:** vale **conferir com um advogado** a base legal para contatar, e para usar em campanha, quem já disse não (quem pedir para parar fica como **Não contatar**, e a exclusão continua disponível).
3. O botão **Voltou a conversar** reabre sempre em **Em Conversa**. Está bom?

### Atualização 19 (Painel mais limpo: sem App do paciente, Jornada mais curta e "?" no lugar dos textos)
**Esta atualização NÃO tem SQL.** Passo a passo:
1. Atualize os arquivos (`git pull`, ou o ZIP por cima; o ZIP desta vez **não** traz o `config/config.php`, então não sobrescreve o seu).
2. Abra o sistema e dê **Ctrl + F5** (o app passa para a versão `ndo-v36`, porque as telas mudaram).
Nada no banco muda. Voltar para a versão anterior é só trocar os arquivos (o ramo `v1-estavel` no GitHub guarda a versão 1 completa, a da Atualização 18, commit `fbfbd4a`).

**Pedido da equipe (20/12):** o Gabriel achou o painel confuso: telas que se repetem, a Jornada virando um "linguição", muito texto embaixo de cada caixinha e a opção do app do paciente aparecendo em todo lugar.

**1) App do paciente escondido do painel (uma chave só).** Em **Configurações > App do paciente no painel** há uma caixinha *Mostrar o App do paciente no painel*, **desligada por padrão**. Desligada:
- some do menu o grupo **App do paciente** (Visão geral, Treinos, Ranking, Loja, Resgates, Regras de pontos, Moderação, Ajustes do app, Ver o feed);
- some a aba **App do paciente** da ficha, a linha **Acesso ao app** e o cartão **Consentimento** do Resumo e o atalho da lista de Pacientes;
- o **cadastro de paciente** (e a conversão de lead) **não pede mais senha provisória**: a conta nasce sem acesso ao app, com uma senha aleatória que ninguém vê, e não aparece a mensagem de boas-vindas com senha;
- quem digitar o endereço de uma tela do app (ex.: `/admin/loja`) volta para o Painel com um aviso. As ações do app (senha, dieta, pontos) também ficam fechadas.
**Nada é apagado**: as tabelas de pontos, feed, loja e treinos continuam no banco e o app dos pacientes continua como estava. Ligando a caixinha de novo, tudo volta (e o paciente criado sem acesso pode receber a senha na aba *App do paciente*, botão *Liberar acesso*).

**2) Jornada mais curta.**
- **Ficha do paciente > Jornada:** o parágrafo de abertura saiu; a **Entrada concluída** fica **recolhida** (uma linha com *ver*); as tarefas **já resolvidas** ficam em *Concluídas (n)* e só as pendentes aparecem; a **Linha do tempo** mostra as 5 mais recentes e o resto em *Ver mais antigas*; a linha repetida *Tarefas deste plano* do cartão *Plano e prazos* saiu.
- **Página Jornada:** as abas **Entrada** e **Modo Babá** viraram **uma só, "Pacientes novos"** (duas listas, uma embaixo da outra); ficaram **4 abas: Tarefas | Pacientes novos | Sem resposta | Aprovação**. Os endereços antigos (`?aba=entrada` e `?aba=baba`) abrem a nova aba. O bloco **Plantão da semana** (e *Passar as tarefas...*) ficou **recolhido**, mostrando só quem está de plantão.

**3) O "?" no lugar do texto embaixo das caixinhas.** Um botão **?** abre a explicação curta (clique de novo, clique fora ou **Esc** fecha). Já usado na Jornada (página e ficha), nas Consultas da ficha, em Configurações e no cadastro. As outras telas **ainda têm textos soltos**: vamos trocando aos poucos, pelas que mais confundirem.

**4) CPF de teste.** O sistema confere os 2 dígitos finais do CPF; por isso um número inventado é recusado. Estes passam (cada paciente precisa de **um CPF diferente**; só para teste, nunca para paciente real): `111.444.777-35`, `123.456.789-09`, `987.654.321-00`, `111.222.333-96`, `222.333.444-05`, `333.444.555-08`, `444.555.666-19`, `555.666.777-20`, `666.777.888-30`, `777.888.999-41`, `101.010.101-33`, `202.020.202-66`. O CPF é **opcional** no cadastro.

**Combinados para confirmar com o Gabriel:** (a) escondido o app, ele aprova que o paciente novo nasça **sem acesso ao app**? (b) a aba única *Pacientes novos* resolve, ou ele prefere outra divisão? (c) quais telas ainda estão com texto demais (mande o print)?

### Atualização 20 (Menu em módulos: de 13 itens para 7)
**Esta atualização NÃO tem SQL.** Passo a passo:
1. Atualize os arquivos (`git pull`, ou o ZIP por cima; o ZIP **não** traz o `config/config.php`, então não sobrescreve o seu).
2. Abra o sistema e dê **Ctrl + F5** (o app passa para a versão `ndo-v37`, porque o menu e o CSS mudaram).
Nada no banco muda. Nenhuma tela por dentro mudou: **só o menu lateral**.

**Decidido em 20/12 (Josiane):** (a) o paciente novo **nasce sem acesso ao app** (já era assim desde a Atualização 19); (b) **Pacientes novos fica como uma aba só** (Opção A da Atualização 19); (c) seguir com o **menu em módulos** do *Mapa das telas* (planilha *Mapa das telas – NDOCLUB*, no Projeto: `claude/mapa_das_telas.md`).

**O menu agora tem 7 itens** (estilo ERP). Cada módulo abre e mostra as suas telas; **só o módulo da página em que você está fica aberto** (abrir um fecha o outro):
| Módulo | Telas dentro | Antes |
|---|---|---|
| **Painel** | Painel | Dia a dia > Painel |
| **CRM** | **Funil** (abre na visão que você escolheu em *Configurar*) · **Perdidos** · **Base para conversão** · **Configurar** *(na 20.1; na 20 eram Funil, Perdidos e Base)* | Dia a dia > CRM (Follow-up e Lista viraram botões *Ver como* dentro do Funil) |
| **Pacientes** | **Lista de pacientes** (a ficha e o *Importar planilha* ficam aqui) · **Aniversários** | Dia a dia > Pacientes e Aniversários |
| **Acompanhamento** | **Jornada** · **Atletas** | Dia a dia > Jornada e Atletas |
| **Financeiro** | **Recebimentos** (a tela Financeiro de sempre, com as Taxas do cartão) · **Contas a pagar** (só para o administrador) | Dia a dia > Financeiro e Contas a pagar |
| **Cadastros** | Planos · Responsáveis · Modalidades | igual |
| **Sistema** | Configurações · Auditoria | igual |
| *App do paciente* | só aparece com a chave ligada em Configurações (Atualização 19); fica **depois** do Sistema | igual |

**Selos vermelhos (números):** continuam. Com o módulo **fechado**, o número da barra é a **soma** das telas dele (ex.: *Acompanhamento 3*); com o módulo **aberto**, cada tela mostra o seu próprio número (ex.: *Jornada 3*) e o da barra some. Funil conta os retornos atrasados ou de hoje; Perdidos, os contatos atrasados ou de hoje.

**Os trechos mais antigos deste LEIA-ME** falam em *"menu Dia a dia > Jornada"*, *"Dia a dia > CRM"* etc.: use a tabela acima para achar o novo caminho.

**Ainda não mudou (só proposta no mapa, esperando a decisão de vocês):** juntar as telas repetidas (Funil/Follow-up/Lista do CRM, as duas Aprovações, as abas Acompanhamento e Jornada da ficha), passar os Ajustes para Configurações e trocar os textos soltos por "?" nas outras telas.

### Atualização 20.1 (Comercial sem menu repetido e "Base para conversão")
**Esta atualização NÃO tem SQL.** Passo a passo: atualize os arquivos (`git pull`, ou o ZIP por cima; ele **não** traz o `config/config.php`) e dê **Ctrl + F5** (versão `ndo-v38`). Nada no banco muda.

**Pedido da Josiane (20/12):** no Comercial o menu lateral e a barra de abas do CRM mostravam as mesmas telas (Funil, Perdidos, Base), as telas se chamavam "CRM" e a "Base" precisava de um nome melhor.

**O que mudou**
- **Sem barra de abas repetida.** O CRM não tem mais a barra *Funil | Follow-up | Lista | Perdidos | Base | Configurar*. O caminho agora é o **menu lateral**: **Comercial > Funil · Perdidos · Base para conversão · Configurar**.
- **"Ver como" no Funil.** Funil, Follow-up e Lista eram os **mesmos leads em aberto vistos de três jeitos**; agora são três botões no alto do Funil: **Por etapa** (o quadro) · **Follow-up** (por prazo do retorno, com o número de atrasados) · **Lista** (tabela). Perdidos, Base para conversão e Configurar não têm esses botões.
- **Títulos iguais ao menu** (no alto da tela, no cabeçalho do celular e na aba do navegador): **Funil**, **Perdidos**, **Base para conversão**, **Configurar**. Nenhuma tela do Comercial se chama mais "CRM". A ficha do lead tem *← Voltar para o Funil* e fica em **Comercial > Funil**.
- **"Base" virou "Base para conversão"**, em todas as telas e mensagens (antes: *Base de não convertidos*). A ideia: ser o lugar dos contatos que ainda podem converter. Hoje entram nela os leads que **Perderam** e já passaram por todos os contatos do quadro Perdidos; e, a partir da **Atualização 21**, também os **pacientes inativos** (veja a Atualização 21). O endereço (`/admin/crm/base`) não mudou. Registros antigos da linha do tempo de um lead continuam com o nome antigo (são o histórico do que foi escrito na época).
- **Selos:** o número de retornos atrasados do Funil e o dos contatos atrasados dos Perdidos aparecem no menu lateral (e o do Follow-up no botão "Ver como").
- **Configurar > Tela inicial:** o texto passou a falar em *Funil*: escolhe qual visão (por etapa, Follow-up ou Lista) abre ao clicar em *Funil* no menu.

**Para os trechos antigos do LEIA-ME** (que falam em *"aba Follow-up"*, *"aba Perdidos"*, *"aba Base"*...): leia *aba Follow-up/Lista* como o botão *Ver como*, e *aba Perdidos/Base/Configurar* como o item do menu **Comercial**.

**Combinado em aberto:** (a) a **Base para conversão** deve receber também os **pacientes inativos que não renovaram**? Se sim, é uma atualização nova (com regra: há quantos dias vencido, quem entra e quem sai, e cuidado com a LGPD ao contatar).

### Atualização 21 (Pacientes inativos entram na Base para conversão)
**Esta atualização NÃO tem SQL.** Passo a passo: atualize os arquivos (`git pull`, ou o ZIP por cima; ele **não** traz o `config/config.php`) e dê **Ctrl + F5** (versão `ndo-v39`). Nada no banco muda.

**Pedido da Josiane (20/12):** a Base para conversão deve guardar **os dois tipos de contato**: os leads que não converteram **e** os pacientes que ficaram inativos e não renovaram (exemplo dela: a paciente Ana, que já está Inativa). Regra escolhida por ela: **todos os Inativos entram sozinhos**.

**O que mudou**
- **Nova visão "Pacientes inativos"** dentro de **CRM > Base para conversão**. Os atalhos agora são **Leads não convertidos · Pacientes inativos · Não contatar**, cada um com a sua contagem. Os mesmos números aparecem nos cartões do alto (o cartão de pacientes abre a visão dele).
- **Quem entra:** todo paciente com a conta **Inativa**, tenha ou não motivo de saída. É o mesmo grupo da aba *Inativos* da lista de pacientes. Administradores nunca entram.
- **Entra e sai sozinho, sem botão:** ao **inativar** (Jornada > *Tirar da carteira*) ou desativar a conta, o paciente aparece na Base. Quando ele **volta a ser ativo** (botão *Reativar*, **renovação do plano** ou cadastro marcado como ativo), ele **some** da Base.
- **O que a tabela mostra:** paciente (nome e WhatsApp ou e-mail), **motivo da saída** (com a observação), **data em que saiu** (e *há quantos dias*), **plano** (e até quando valia), **recontato** (a data marcada quando o motivo foi *Pausa*) e se ele **autorizou mensagens**. Quem foi desativado sem motivo aparece como *Sem motivo registrado*.
- **Ações:** *abrir a ficha do paciente* e *abrir o WhatsApp* (só aparece se ele tem telefone). Não há botão que apague ou mude nada ali: o paciente só sai da Base quando volta a ser ativo.
- **Busca e filtros:** busca por nome, e-mail, WhatsApp ou Instagram; filtro **Motivo da saída** (Preço, Falta de tempo, Outro profissional, Esfriou, Pausa, Outro, *Sem motivo registrado*); ordem *Saída recente*, *Saída antiga* ou *Nome (A a Z)*. Temperatura não existe para paciente. A busca continua ao trocar de visão.
- **LGPD:** a coluna mostra **autorizou mensagens** ou **autorização não registrada** (a mesma marcação do cadastro e dos aniversários). Ela **não bloqueia** o botão do WhatsApp, mas serve de aviso antes de qualquer campanha. Para **campanhas em massa**, vale combinar o texto e a autorização com o Gabriel.
- **Celular:** os três atalhos quebram em linhas (nenhum fica escondido) e cada paciente vira um cartão.
- **Textos:** a Jornada, que dizia "vai para a base de reativação", agora diz "vai para a Base para conversão".

**Combinado em aberto:** (a) hoje o paciente **Vencido** (plano acabou e o time ainda **não decidiu**) **não** entra: ele só entra quando o time o **inativa**. Se quiser que ele entre depois de X dias vencido, é uma regra nova. (b) **"Não contatar" para paciente:** o lead tem essa marca; o paciente ainda **não** (precisaria de um campo novo no banco, com SQL). (c) **Exportar a Base** (planilha) para campanhas.

### Atualização 21.1 (Todo lead perdido já está na Base + o módulo agora se chama "CRM")
**Esta atualização NÃO tem SQL.** Passo a passo: atualize os arquivos (`git pull`, ou o ZIP por cima; ele **não** traz o `config/config.php`) e dê **Ctrl + F5** (versão `ndo-v40`). Nada no banco muda.

**Pedido da Josiane (20/12, à noite):** (1) escolher entre escrever "CRM" ou "Comercial" no menu; (2) o lead que **acabou de perder** já deve constar na Base, sem esperar os contatos de 15, 30, 45 dias etc. Motivo: o Gabriel poderá fazer **campanhas** (por exemplo, no Carnaval) para **todos os inativos e todos os leads que não fecharam**, com desconto ou promoção.

**O que mudou**
- **Nome do módulo: "CRM".** O grupo do menu que se chamava *Comercial* agora é **CRM** (prática de mercado: o sistema se chama CRM e o quadro dentro dele se chama *Funil*; "Comercial" é nome de departamento). Dentro: **Funil · Perdidos · Base para conversão · Configurar**. Os nomes das telas não mudaram. *Leia "Comercial" nos trechos das atualizações 20, 20.1 e 21 como "CRM"* (o responsável **Comercial** do cadastro de Responsáveis é outra coisa e continua igual).
- **Todo lead perdido entra na Base na hora**, menos quem está como **Não contatar**. Ele continua **também** no quadro Perdidos, recebendo os contatos de 15, 30, 45, 60 e 75 dias. A Base passou a ser a **lista para campanhas**; o quadro Perdidos é a **fila de trabalho** da equipe.
- **Coluna nova na Base: "Quadro Perdidos"**, que mostra em que ponto o lead está: *1º contato · 27/12* (em vermelho, com "atrasado", se passou da data), *2º contato · 01/01*, *Contatos concluídos* ou *Fora do quadro*. Filtro novo **Quadro Perdidos**: *Ainda no quadro* ou *Contatos concluídos*.
- **Cartões:** *Leads não convertidos* (todo perdido que pode ser contatado, com a nota "N com os contatos concluídos") · *Pacientes inativos* · *Ainda no quadro Perdidos* · *Recuperados*.
- **A última coluna do quadro Perdidos** chamava-se *Base para conversão*; agora é **Contatos concluídos** (quem terminou os contatos de 75 dias) e tem o link *Ver na Base para conversão*.
- **O botão "Mandar para a Base" virou "Encerrar os contatos"** (ficha do lead): o lead sai do quadro Perdidos, **mas continua na Base**. *Voltar para o quadro Perdidos* continua existindo para recomeçar os contatos (na Base só aparece para quem já concluiu).
- **Textos:** avisos, ficha do lead, Configurar e linha do tempo falam em *contatos concluídos* e dizem que o lead **segue na Base para conversão**. Os eventos antigos da linha do tempo mantêm o texto de quando foram escritos.
- **Nomes da ordem** ficaram mais curtos (*Perda recente / Perda antiga*) para caberem na tela.

**Combinado em aberto:** (a) o paciente **Vencido** ainda não entra na Base (só o Inativo); (b) **"Não contatar" para paciente** e **exportar a Base** em planilha para a campanha (hoje a lista é só para ver e abrir o WhatsApp de um por um).

### Atualização 22 (Painéis: Operação e Visão executiva)
**Esta atualização NÃO tem SQL.** Passo a passo: atualize os arquivos (`git pull`, ou o ZIP por cima; ele **não** traz o `config/config.php`) e dê **Ctrl + F5** (versão `ndo-v42`). Nada no banco muda.

**Pedido da Josiane (31/12):** evoluir os dois painéis a partir de uma análise de interface. Regra de ouro: **a Operação mostra o que precisa ser feito; a Visão executiva mostra como o negócio está indo.** Muita coisa da análise já existia (4 números com comparação, gráfico de 6/12 meses/ano, carteira por plano/sexo/modalidade, quadro dos responsáveis, pontos de atenção). Isso foi **mantido**; só foi reorganizado e completado.

**Cabeçalho do painel (proposta "Painel de gestão"):** acima do nome fica *No Days Off Club · Gestão e performance*; abaixo, o título **Painel de gestão** (com um **?** que explica o objetivo do painel) e **duas entradas grandes**, cada uma com ícone e descrição: **Operação** (*Rotina, pendências, tarefas e acompanhamento.*) e **Visão executiva** (*Financeiro, crescimento, retenção e performance.*). A entrada em que você está fica na cor da marca. O texto do objetivo ("transformar os dados do dia a dia em informações para decidir melhor…") ficou dentro do **?**, para não pesar a tela. A etiqueta "Corporativo" da proposta não foi usada (era só enfeite da imagem). Versão do cache: `ndo-v42`.

**Operação (o que fazer hoje)**
- **Resumo do dia, 4 números no topo:** *cobranças pendentes* · *vencimentos próximos* (até 15 dias, mais os vencidos) · *follow-ups pendentes* (retornos de leads atrasados ou de hoje, mais os sem retorno programado) · *tarefas atrasadas* (Jornada, mais as de hoje). Cada um abre a lista; fica vermelho só quando há atraso.
- **Central de ações:** no lugar das quatro faixas soltas, **uma área só**, com uma linha por assunto (CRM e conversão, Acompanhamento dos atletas, Jornada do paciente, Contas a pagar). Cada número é um botão que abre a lista **já filtrada**, com a **prioridade escrita**: **Alta** = atrasado · **Média** = para hoje · **Baixa** = o resto. A prioridade é calculada pelo prazo (não é campo para preencher).
- **Concluídas hoje:** soma as tarefas da Jornada concluídas hoje (as que fecham sozinhas também contam) e os contatos de leads registrados hoje.
- **Mais urgentes agora:** até 8 pendências (tarefas da Jornada e retornos de leads), **com responsável e prazo** ("Atrasada há 3 dias" em vermelho, "Hoje" em amarelo), a mais antiga primeiro. Quem está sem responsável aparece como *Sem responsável*.
- Abaixo continuam: pacientes em carteira, risco de renovação, aniversariantes e próximas provas.

**Visão executiva (como está o negócio)**
- **Período com datas:** *Período: 02/12/2026 a 31/12/2026 · comparado com 02/11/2026 a 01/12/2026*.
- **Cinco números** (o 1º em destaque, na cor da marca): *Pacientes em carteira* · *Vendido* · *Recebido* · ***Inadimplência*** (novo, antes era uma linha no gráfico) · *Taxa de renovação*. Todos mostram o **valor do período anterior**, para a porcentagem fazer sentido.
- **Vendido = valor contratado; Recebido = dinheiro que entrou** (líquido da taxa do cartão): escrito nos cartões e no gráfico.
- **Taxa de renovação "Não aplicável"** quando nenhum plano venceu no período (antes aparecia 0% ou um traço).
- **Sem responsável** virou o **primeiro** ponto de atenção, em vermelho: é paciente que ninguém está acompanhando.
- **Distribuição da carteira:** nova aba **Responsável** (quantos pacientes ativos cada um tem, com *Sem responsável* destacado).
- **Crescimento da carteira:** agora mostra **Novos × Perdidos = Crescimento líquido** no período (com o valor anterior), e a tabela por mês ganhou as colunas *Perdidos* e *Líquido*.
- **Desempenho dos responsáveis:** além de pacientes, consultas e renovação, ganhou **Novos** (captação no período) e **Vendido** (valor contratado no período, dos pacientes de cada um). A linha *Sem responsável* também mostra novos e vendido. No celular, cada pessoa vira um bloco.

**Regras novas (para o Gabriel conferir)**
- **Perdido** = paciente **Inativo com data de saída** dentro do período (a mesma regra de "saíram este mês" da lista de pacientes). Quem só está com o plano **vencido**, sem decisão do time, **ainda não conta** como perdido.
- **Crescimento líquido** = novos − perdidos.
- **Novos e vendido por responsável** contam para o **responsável atual** do paciente (se ele trocar de responsável, o histórico vai junto).
- **Prioridade (Alta/Média/Baixa)** = pelo prazo: atrasado, hoje, o resto.

**Fica para depois (precisa de decisão ou de dado novo)**
- **Alertas gerenciais com limite** ("queda nas vendas", "renovação baixa", "aumento da inadimplência"): precisa o Gabriel dizer a partir de quanto avisar (por exemplo, queda de quantos %). Não inventei número.
- **Inadimplência comparada com o período anterior:** o sistema só sabe o que está em atraso **hoje**; para comparar, seria preciso guardar um retrato diário.
- **Distribuição "por plano" e "Novos × perdidos" contando o paciente Vencido:** depende da decisão de o Vencido entrar ou não como perdido (a mesma da Base para conversão).
- **Prioridade escolhida à mão** por tarefa: hoje é automática pelo prazo.

### Atualização 23 (CRM: acertos da lista do Gabriel)
**Esta atualização NÃO tem SQL.** Passo a passo: atualize os arquivos (`git pull`, ou o ZIP por cima; ele **não** traz o `config/config.php`) e dê **Ctrl + F5** (versão `ndo-v43`). Nada no banco muda.

**De onde veio:** a lista "Plataforma NDO: lista única de ajustes" do Gabriel (31/12/2026), **Etapa 1, itens 6, 7, 16 e 17**. A triagem completa dos 55 itens está no Projeto (`lista_ajustes_gabriel_2026-12-31`).

- **Botão de WhatsApp na ficha do lead** (no alto, ao lado de Instagram e Editar dados) **e nos cartões do Funil e do Follow-up**. Abre a conversa com o número do lead (o 55 entra sozinho). Não aparece para quem está marcado **Não contatar** nem para lead sem telefone.
- **DDD obrigatório** no cadastro do lead, na conversão em paciente, no cadastro e na edição do paciente e na **importação** de pacientes. Número sem DDD (por exemplo `96201-9901`) é barrado com a mensagem *"falta o DDD"*. Aceita `(11) 99999-8888`, `11999998888`, `+55 11 99999-8888` e número de fora do Brasil escrito com `+` e o código do país. Na importação, a linha sem DDD vira **erro** (não entra) até a planilha ser corrigida.
  - **Cadastros antigos sem DDD não travam:** lead ou paciente que **já estava** sem DDD pode ser editado normalmente; o DDD só é cobrado quando alguém **mexe no número**. Na ficha do lead aparece a etiqueta **sem DDD** (com a explicação) e o botão do WhatsApp fica escondido até o número ser corrigido. Na conversão do lead em paciente o DDD é sempre exigido.
- **"Mover para…" no celular:** o seletor de etapa do cartão do Funil só ficava escondido em **tela estreita com mouse** (janela pequena do computador ou modo celular do Chrome). Agora ele só some em tela larga (a partir de 960 px, onde o arrastar funciona bem); em tela estreita, fica sempre à vista.
- **Contador do menu quebrava em duas linhas** (visto em Acompanhamento, com dois dígitos): a linha do menu estava justa e, com a fonte do Windows (mais larga que a do meu teste), o número era espremido. Agora o número **nunca quebra** (fica numa linha só); se faltar espaço, é o **nome** do grupo que encurta; e o menu lateral ficou 8 px mais largo (272 px).

**Não mudou:** a regra de duplicidade de telefone, o Não contatar, a ordem dos cartões e o arrastar. Vale lembrar que o telefone continua **opcional** (basta um contato: WhatsApp, e-mail ou Instagram); o que ficou obrigatório é o **DDD, quando o telefone é preenchido**.

### Atualização 24 (CRM: cobranças em Proposta enviada)
**Esta atualização NÃO tem SQL.** Passo a passo: atualize os arquivos (`git pull`, ou o ZIP por cima; ele **não** traz o `config/config.php`) e dê **Ctrl + F5** (versão `ndo-v44`). Nada no banco muda.

**De onde veio:** a lista do Gabriel (31/12/2026), **Etapa 1, itens 8, 9 e 10**. Vale para a etapa que tem "Conta cobranças" ligado (hoje, **Proposta enviada/Negociação**).

**1) O Resultado do contato passou a ser obrigatório e faz a conta das cobranças**
| Resultado | O que acontece |
|---|---|
| **Sem resposta** | soma **1** cobrança |
| **Conversamos** | **zera** a conta e **exige a data do retorno** |
| **Pediu para retornar depois** | **zera** a conta e **exige a data do retorno** |
| **Enviei informações** | **não muda** a conta |
| **Sem interesse agora** | não muda a conta e o sistema **sugere marcar como Perdeu** (aparece uma faixa no alto da ficha; quem decide é a equipe) |

Antes, **todo** contato somava 1, qualquer que fosse o resultado. Mudar de etapa continua zerando a conta. O Resultado só é exigido para o contato que **mantém** o lead na etapa: se o contato já tira o lead da etapa, não precisa. Nas outras etapas nada mudou ("Não informado" continua existindo).

**2) Retornos sugeridos 1, 3 e 7 dias depois da proposta**
- A 1ª cobrança é sugerida **1 dia** depois da proposta, a 2ª **3 dias** depois e a 3ª **7 dias** depois (contando da entrada na etapa).
- Se o lead **responde e combina uma data** (Conversamos / Pediu para retornar depois), os dias **recomeçam nessa data combinada**.
- No formulário "Registrar contato", ao escolher o Resultado o sistema já mostra o que vai acontecer e preenche o "Em quantos dias?". Se você digitar outro número, ele respeita o seu.
- Ao **mover o lead para Proposta enviada**, o aviso traz a sugestão da 1ª cobrança. Em "Agendar follow-up" o número já vem sugerido.
- **É só sugestão:** nenhum retorno é agendado sozinho.
- Os prazos (1, 3, 7) mudam em **Configurar › Cobranças da proposta**.

**3) "Hora de decidir"**
- Aparece com **3 "Sem resposta"** (o número muda em Configurar) **ou** com **30 dias na etapa** (também muda em Configurar). Vale para os cartões, a ficha, a Lista, o Follow-up e o filtro **Hora de decidir** do Funil.
- **Ninguém muda de etapa sozinho:** o lead só fica destacado em vermelho com a dica *"Sem resposta 3 vezes"* ou *"Há 31 dias nesta etapa"*.

**Fique atenta (para o Gabriel conferir)**
- **Contatos antigos sem Resultado deixam de contar.** Lead que já estava em Proposta com contatos "Não informado" passa a mostrar **0 de 3** (só "Sem resposta" conta daqui para frente).
- Os **30 dias** contam desde a **entrada na etapa**, mesmo que o lead tenha respondido no meio do caminho.
- Os dias **1, 3 e 7** foram entendidos como contados **a partir da proposta** (1 dia depois, 3 dias depois, 7 dias depois), e não como intervalos somados.

### Atualização 25 (Bloco 1: Treino avulso, consultas contratadas e celular enxuto)
**Esta atualização TEM SQL (1 arquivo).** Passo a passo, **nesta ordem**:
1. Atualize os arquivos (`git pull`, ou o ZIP por cima; ele **não** traz o `config/config.php`).
2. **phpMyAdmin** → clique no banco `nodaysoffclub` → aba **Importar** → **Escolher arquivo** → `database/atualizacao_25_consultas_contratadas.sql` → **Executar**. Faça isso **antes** de abrir o sistema. Pode importar mais de uma vez sem problema.
3. Abra o sistema e dê **Ctrl + F5** (versão `ndo-v45`).
Ordem dos SQL do banco, para quem ainda não fez todos: 05 → 06 → 07 → 08 → 08.1 → 09 → 09.2 → 11 → 12 → 12.1 → 12.2 → 14 → 15 → 16 → 18 → **25**. (As 13, 13.1, 13.2, 14.1, 15.1, 15.2, 17 e 19 a 24 não têm SQL.)
*Se esquecer o SQL:* o sistema **abre normalmente**, mas avisa na tela que falta importar o arquivo e não deixa salvar a quantidade contratada.

**De onde veio:** a lista do Gabriel (31/12/2026), **Etapa 1, itens 14, 15 e 18**, na ordem combinada em 01/01/2027 (**Bloco 1**).

**1) Plano "Treino avulso" (item 14)**
- Em **Planos**, o campo *Jornada do paciente* ganhou a opção **Treino avulso (só treino: sem consultas, dieta, dossiê nem Modo Babá)**. Ao salvar, o sistema marca *Plano com treino* e deixa as consultas em **0**.
- **O que a Entrada cria** para quem entra nesse plano: grupo, welts e **Treino montado** → **Aprovação do Gabriel** (só do treino) → **liberar acesso** → **confirmar acesso**. **Não** cria 1ª consulta, consulta de retorno, formulário, dieta, dossiê nem Modo Babá.
- O **check-in**, o **suporte** e os avisos de **renovação** continuam.
- **Os valores, a duração e o nome do plano ainda são seus:** o Gabriel ainda vai definir os planos de 2027. Crie o plano com o valor que ele passar (ou sem valor) e mude quando quiser.

**2) Consultas contratadas por paciente (item 15)**
- Antes, a cota de consultas vinha só do **plano**. Agora cada paciente guarda **o número que ele contratou** (campo **Consultas contratadas**), e é esse número que aparece na lista ("2 de 4"), na ficha, nos filtros e no painel.
- O campo aparece na **conversão do lead**, no **cadastro**, na **edição**, na **renovação** e na **ficha** (painel *Consultas*, formulário rápido).
- **Em branco = usa o padrão do plano.** Ao escolher o plano o campo já vem preenchido com o padrão (só muda sozinho se você ainda não tiver digitado nada). Aceita de **0 a 60**.
- **Mudar o padrão do plano não mexe em quem já está cadastrado.** Só vale para cadastros e renovações novos. Na ficha, quem tem número diferente do plano ganha a etiqueta *"diferente do padrão do plano (N)"*.
- O SQL copia, para cada paciente já cadastrado, o número que o plano dele tem hoje.

**3) Celular enxuto no CRM (item 18)**
- Vale só para telas estreitas (**abaixo de 640 px**). **No computador nada mudou.**
- **Lista, Funil, Follow-up, Perdidos, Base e ficha do lead:** aparecem primeiro os **números principais** (*Retornos atrasados/para hoje* e *Leads em aberto*) e o que é **para hoje**. O resto fica atrás de botões: **Mais números do mês**, **Filtros**, **Mais detalhes do lead**, **Outro dia ou hora**. As explicações compridas viraram um **?** ao lado do título.
- Se um filtro estiver ligado, o bloco de filtros já abre sozinho (para você ver por que a lista está curta).

**Regra para as próximas telas (combinada com o Gabriel):** toda tela nova que mostre **valor em R$** já nasce usando `money_v()` / `money_multi_v()` (em `app/helpers.php`). Quando o login por pessoa entrar, só o administrador vê o valor; as outras pessoas veem `•••`. Hoje só existe o administrador, então **nada muda na tela**; a regra fica pronta para não refazer depois. Sem login, o valor fica escondido (falha para o lado seguro).

**Fique atenta (para o Gabriel conferir)**
- Treino avulso: o Gabriel quer mesmo a **aprovação dele** só do treino antes de liberar o acesso? (Foi assim que montei.)
- **Não passei por um MariaDB de verdade:** o SQL usa `ADD COLUMN IF NOT EXISTS` (MariaDB 10.0.2 ou mais novo, que é o do XAMPP). Se o phpMyAdmin reclamar, me mande a mensagem.

### Atualização 25.1, 25.2 e 25.3 (Treino avulso: correção e fluxo do Gabriel)
**Esta correção NÃO tem SQL.** Atualize os arquivos (`git pull`, ou o ZIP por cima; ele **não** traz o `config/config.php`) e dê **Ctrl + F5**. O SQL da Atualização 25 (consultas contratadas) continua valendo e **não precisa ser importado de novo**.

**O que aconteceu:** o Gabriel criou um plano do tipo Treino avulso, salvou, abriu de novo e ele tinha virado Premium. **A falha era minha.** O nome interno que escolhi para o tipo (`treino_avulso`, 13 letras) **não cabe** na coluna `plans.journey_type`, que aceita **10 letras**. O MariaDB do XAMPP corta o texto sem avisar (ficava `treino_avu`), e o sistema, sem reconhecer o pedaço, usava Premium. No meu teste (SQLite) isso não aparecia, porque o SQLite não confere o tamanho da coluna.

**O que mudou:** o nome interno agora é `avulso` (6 letras). Na tela continua "Treino avulso". Também criei um **modo rigoroso** no meu banco de teste (VARCHAR e ENUM se comportam como no MariaDB) e repeti todos os testes nele: **nenhuma outra tela tinha esse problema**. O teste novo confere o tamanho de cada tipo de jornada e **reabre o plano depois de salvar**.

**O que fazer com o plano que o Gabriel já criou (ficou como Premium):**
1. **Cadastros › Planos** › abra o plano do Treino avulso › em *Jornada do paciente* escolha **Treino avulso** › **Salvar**.
2. Abra o plano de novo e confira que continua **Treino avulso** (e que as consultas ficaram em 0).
3. **Cadastre um paciente novo** nesse plano para testar. Os pacientes que já foram criados nele antes da correção ficaram com a jornada Premium e podem ser apagados do teste.

**Atualização 25.2 (pequena, no mesmo pacote de correção):** o Gabriel estranhou ver **dieta** no Treino avulso. Quase tudo isso veio do mesmo erro: com o plano virando Premium, o paciente recebia a Entrada completa (1ª consulta, plano/dieta, dossiê). Mas havia um resto de verdade: a tarefa de aprovação se chamava *"Aprovação do Gabriel (plano, dieta ou treino)"* também no avulso. Agora ela se chama só **"Aprovação do Gabriel"**, e a explicação embaixo diz *"plano ou dieta; no Treino avulso, só o treino"*. (A lista completa da Entrada do Treino avulso, já com o formulário de treino, está logo abaixo, na 25.3.)

**Atualização 25.3 (o fluxo do Treino avulso que o Gabriel descreveu no PDF de 02/01):** o PDF novo trouxe a tabela *"Só treino e treino com dieta"*. Eu tinha montado a Entrada do avulso sem o **formulário de treino** e contando o prazo do treino a partir da entrada. Agora ela segue a tabela dele:
1. **Criar o grupo VIP** (grupo só de treino; a dica da tarefa sugere o nome *ACOMPANHAMENTO TREINO – Nome do paciente* e diz para não falar de consulta nem de dieta).
2. **Cadastrar no Welts** (check-in), com o **modelo próprio de treino** (está na dica).
3. **Formulário de treino:** fecha sozinho quando você informa o dia em que chegou (na própria tarefa ou na ficha, aba Jornada, campo *Formulário de treino recebido em*).
4. **Treino montado:** só nasce depois do formulário, com prazo de **2 dias úteis depois dele** (antes eu contava da entrada).
5. **Aprovação do Gabriel** (só do treino).
6. **Liberar o acesso** e 7. **Confirmar o acesso (D+1)**.
Depois da liberação entram o **check-in** e o **contato da semana (sexta)**, além do **contato de renovação** perto do fim do plano. **Nunca** nascem: 1ª consulta, consulta de retorno, plano/dieta, dossiê, Modo Babá nem a reavaliação com fotos. O teste automático confere isso com o plano perto do fim e com o acompanhamento rodando várias vezes, **mesmo se alguém preencher consultas contratadas** no paciente avulso. O **Escalável continua igual** (formulário → dieta); conferi com teste. O título da tarefa do formulário passou a ser *"Formulário do paciente (Escalável e Treino avulso)"*.
*Para o Gabriel confirmar:* o **contato da semana (sexta)** continua valendo para o avulso (é o "suporte" da rotina); se ele não quiser, é só desligar para esse tipo.

**Regra para o futuro:** o código de qualquer tipo novo de jornada tem de ter **no máximo 10 letras**. Isso está escrito no `app/Services/Journey.php` e o teste automático avisa se alguém esquecer.

### Atualização 25.4 (CRM: depois de registrar o contato, a tela volta para onde você estava)
**Esta atualização NÃO tem SQL.** Atualize os arquivos (`git pull`, ou o ZIP por cima; ele **não** traz o `config/config.php`) e dê **Ctrl + F5**.

**O problema:** você abria o lead a partir do **Funil**, registrava o contato e o sistema deixava você **na ficha do lead**. Para continuar, era preciso voltar ao Funil "na mão".

**O que mudou:** o sistema agora lembra de onde você veio (**Funil, Follow-up, Lista, Perdidos ou Base**, com os mesmos filtros e a mesma busca que estavam na tela). Depois de:
- **Registrar o contato** (lead em aberto);
- **"Consegui falar?"** (lead perdido, no quadro Perdidos);
- **Agendar o retorno**;

a tela **volta para essa lista**, já com o aviso verde ("Contato registrado. Próximo retorno em ..."). O link do alto da ficha também muda: em vez de sempre dizer *"Voltar para o Funil"*, diz *"Voltar para o Follow-up"*, *"Voltar para os Perdidos"* etc.

**O que continua igual:**
- Se você abrir a ficha por um endereço direto (sem vir de uma lista), o sistema fica na ficha, como antes.
- Se o formulário der **erro** (por exemplo, faltou o resumo), você **continua na ficha** com a mensagem, para corrigir.
- Na etapa com cobranças (Proposta enviada/Negociação), quando o resultado é **"Sem interesse agora"**, a tela **fica na ficha**, porque é lá que aparece o aviso para marcar como **Perdeu**.
- O endereço de volta só aceita telas do CRM (nada de endereço de fora do sistema).

**Teste automático novo:** `e254` (22 verificações, 0 falhas), mais a repetição das suítes anteriores no modo rigoroso.

### Atualização 25.5 (CRM: novo nome da aba "Perdidos")
**Esta atualização NÃO tem SQL.** Atualize os arquivos (`git pull`, ou o ZIP por cima; ele **não** traz o `config/config.php`) e dê **Ctrl + F5**.

**O pedido:** deixar claro, no nome da aba, que ali o time **retoma o contato** com quem Perdeu. A Josiane e o Gabriel tinham pensado em "Follow-up infinito"; **não usei "infinito"** porque os contatos **terminam aos 75 dias** (regra do Gabriel, item 11 da lista: "depois fica só na base") e o nome prometeria o contrário.

**O que mudou (só nomes, nenhuma regra):**
- No **menu lateral** (CRM): **Perdidos: retomar** (o nome completo quebrava em duas linhas quando aparecia o número vermelho, o mesmo problema do item 17 do Gabriel; o nome curto cabe até com número de 3 dígitos).
- No **título da tela**, no cabeçalho do celular e na aba do navegador: **Perdidos: retomar contato**.
- O resto do sistema continua dizendo "quadro Perdidos" nos textos e avisos (o nome ainda começa com "Perdidos", então ninguém se perde).
- **Não mudou:** os prazos (15, 30, 45, 60 e 75 dias), a entrada do lead perdido na Base, o número vermelho no menu e o alerta do Painel. A aba **Follow-up** continua só com leads **em aberto** (decisão da Josiane em 02/01: não misturar os perdidos ali, para não confundir).

### Atualização 25.6 (Jornada: dieta e treino em sequências separadas, com os títulos do Gabriel)
**Esta atualização NÃO tem SQL.** Atualize os arquivos (`git pull`, ou o ZIP por cima; ele **não** traz o `config/config.php`) e dê **Ctrl + F5**.

**O pedido do Gabriel (02/01, 11h26):** os títulos das tarefas da Entrada têm de dizer se é **dieta** ou **treino**, cada um com a sua sequência.

| | Treino (só o Gabriel monta, **sem aprovação**) | Dieta (a equipe monta, o Gabriel aprova) |
|---|---|---|
| 1 | **Montar o treino** | **Montar a dieta** |
| 2 | **Liberar o treino e avisar no grupo** (tarefa nova) | **Aprovar a dieta** |
| 3 | **Confirmar o acesso ao treino (D+1)** (tarefa nova) | **Liberar a dieta e avisar no grupo** |
| 4 | | **Confirmar o acesso à dieta (D+1)** |

**Quem tem o quê:**
- **Premium, Smart e Mensal sem treino:** só a sequência da **dieta**.
- **Premium com treino:** as **duas sequências, separadas** (antes faltava liberar o treino). Uma não espera a outra. O Modo Babá segue a dieta e começa depois de confirmar o acesso à dieta, sem esperar o treino.
- **Treino avulso:** só a sequência do **treino** (grupo, Welts, formulário de treino, montar, liberar, confirmar o acesso). Nenhum título fala de dieta, plano, WebDiet ou suplementação. **Não tem aprovação** (na 25.3 eu tinha colocado uma "Aprovação do Gabriel" do treino, vinda da tabela do PDF; a mensagem nova dele manda tirar).
- **Escalável:** igual a antes (formulário → dieta), agora com os títulos novos. *Assumi:* montar, aprovar e liberar a dieta no mesmo prazo de 2 dias úteis depois do formulário (o Gabriel só falou de "depois da consulta").

**Prazos (agora um prazo só para cada sequência):**
- **Dieta:** montar, aprovar e liberar em até **1 dia útil depois da 1ª consulta**.
- **Treino:** montar e liberar em até **2 dias úteis depois da 1ª consulta** (no Treino avulso, depois do formulário de treino).
- Fim de semana não conta. A confirmação **D+1** vale 1 dia depois de liberar.
- **Passou do prazo sem liberar:** a etapa que está aberta fica **atrasada** e a aba **Entrada** (Jornada) mostra **onde parou** ("Liberar a dieta e avisar no grupo", por exemplo), com o número de atrasadas.

**A Entrada só termina** quando a confirmação de acesso da dieta **e** (se tem) a do treino estão feitas. Enquanto falta uma das duas, o paciente continua em "Entrada em andamento".

**O que mudou em Jornada › Ajustes:** saiu o botão *"Treino montado"* das aprovações (o treino não passa por aprovação). Os textos de *quem faz* foram renomeados (*Montar a dieta*, *Montar e liberar o treino*). O campo *Quem aprova* vale para dieta, dossiê e valor da renovação.

**Quem já estava na Entrada:**
- Pedido antigo *"Aprovação do Gabriel: treino"* que estava aberto **deixa de valer** sozinho.
- Quem já tinha o treino montado ganha a tarefa **Liberar o treino e avisar no grupo**.
- Quem já tinha confirmado o acesso da dieta mas tem treino por liberar volta para "Entrada em andamento" até confirmar o treino.

**Teste automático novo:** `e256` (95 verificações, 0 falhas), mais a repetição das suítes anteriores no modo rigoroso (o `e25` foi ajustado ao fluxo sem aprovação do treino).

### Acessos para teste
| Perfil | E-mail | Senha |
|---|---|---|
| Admin (Gabriel) | `admin@ndoclub.local` | `Trocar@123` (o sistema obriga a trocar no 1º acesso) |
| Pacientes fictícios | `ana.teste@exemplo.com`, `bruno.teste@…`, `carla.teste@…`, … `lucas.teste@exemplo.com` | `Demo@123` |
| Paciente novo (1º acesso) | `novo.teste@exemplo.com` | `Demo@123` (será obrigada a trocar a senha e aceitar o termo) |

Pacientes de demonstração úteis: **Ana** (nível Ouro, 21 dias seguidos, treinos e medidas),
**Heitor** (renovação vermelha, vence em 3 dias), **Felipe** (renovação amarela, ainda sem check-in hoje),
**João** (renovação vencida; o "sumido" dele aparece no módulo **App do paciente**).

> As datas da demonstração são relativas a **hoje** (importe os dados no dia em que for testar).

### Testar no celular (mesmo Wi-Fi)
1. No PC, abra o Prompt de Comando e digite `ipconfig`; anote o **Endereço IPv4** (ex.: `192.168.0.15`).
2. No celular (no mesmo Wi-Fi) abra `http://192.168.0.15/nodaysoffclub/`.
3. Se não abrir, o **Firewall do Windows** está bloqueando o Apache: permita o Apache HTTP Server em
   redes privadas (ao iniciar o Apache o Windows costuma perguntar).
4. **Instalar na tela inicial:** por HTTP em rede local o navegador só cria um *atalho*. O modo PWA
   completo (instalação, funcionar offline, ícone próprio) exige **HTTPS** — isso vem quando o sistema
   for para uma hospedagem de verdade. Em `localhost` no próprio PC o PWA já funciona.

### Se algo der errado
| Sintoma | Causa provável | Solução |
|---|---|---|
| "Não foi possível conectar ao banco" | MySQL parado ou senha diferente | Start no MySQL do XAMPP; confira `config/config.php`. |
| Página de login abre, mas os outros links dão 404 | `mod_rewrite`/`AllowOverride` desativados | Passo 3 da instalação. |
| Imagens/estilo não aparecem | Pasta com nome diferente de `nodaysoffclub` ou copiada dentro de outra pasta | `index.php` precisa estar direto em `htdocs/nodaysoffclub/`. |
| Erro "Unknown database" | Passo 4 não foi feito | Importe `schema.sql`. |
| Tela em branco | PHP antigo | Use PHP 8.1+ (`php -v` no terminal do XAMPP). |
| Upload de foto falha | Extensão GD desligada | Em `php.ini` habilite `extension=gd` e reinicie o Apache. |

### Limpar a massa de teste (opcional: apagar os pacientes de teste e deixar só um de exemplo)

Serve para tirar a "bagunça" dos pacientes de teste antes de cadastrar os de verdade. **Apaga todos os pacientes, menos um**, e tudo que é deles (plano, pagamentos e parcelas, consultas, Jornada, pontos, check-ins, treinos, dieta, medidas, posts, comentários e resgates). **Não mexe** no seu login de administrador, no CRM (leads, etapas, origens, conversões), nos Planos, Responsáveis, Modalidades, Taxas do cartão, Loja, Regras de pontos nem nas Configurações. **Não tem desfazer**, então siga a ordem:

1. **Backup:** phpMyAdmin > banco `nodaysoffclub` > aba **Exportar** > **Executar** e guarde o arquivo `.sql`.
2. **Prévia (não apaga nada):** abra `database/limpar_teste_1_previa.sql` no VS Code, copie tudo, cole na aba **SQL** do phpMyAdmin (banco `nodaysoffclub`) e clique em **Executar**. Na linha `SET @manter_id`, o e-mail padrão é `ana.teste@exemplo.com` (o paciente que **fica**); troque se quiser outro. Confira o resultado: `paciente_que_fica` tem que mostrar o nome dele (se aparecer "NÃO ENCONTRADO", o e-mail está errado) e `pacientes_a_apagar` mostra quantos vão embora.
3. **Apagar:** aba **Importar** > escolha `database/limpar_teste_2_apagar.sql` > **Executar**. Se você trocou o e-mail no passo 2, troque o **mesmo** e-mail na linha `SET @manter_id` desse arquivo antes de importar. Se o e-mail não existir, nada é apagado.
4. Abra **Pacientes** no painel e confira: deve sobrar só o paciente de exemplo.

Observações: se você enviou fotos, PDFs ou comprovantes nos testes, os arquivos ficam soltos nas pastas `storage/uploads` e `storage/private` (não aparecem em lugar nenhum; pode apagar o conteúdo das pastas, menos o `.gitkeep`, se o paciente que ficou não tiver arquivos). Leads que já viraram paciente continuam no CRM como "Convertido", só perdem o vínculo com a ficha apagada. Ao fim do `limpar_teste_2_apagar.sql` há 3 comandos opcionais comentados (desativar os responsáveis "Estagiária (teste)", zerar a Auditoria e zerar as tentativas de login). Depois de limpar, use o paciente de exemplo como o seu "cadastro de ponta a ponta" (ou apague-o pelo botão de exclusão da ficha e cadastre o primeiro de verdade).

---

## 4. Roteiro de testes (marque ✅ ao passar)

Use **duas janelas**: uma normal (paciente) e uma anônima (admin), para ver os dois lados ao mesmo tempo.
Ideal: faça no celular e depois no computador.

### A. Entrada e segurança
- [ ] Abrir `/` sem estar logado → vai para o login.
- [ ] Login com senha errada → mensagem de erro genérica (sem dizer se o e-mail existe).
- [ ] Errar a senha 5 vezes seguidas → aparece aviso de "muitas tentativas, aguarde".
- [ ] Entrar com `novo.teste@exemplo.com` → obrigada a ir para **Primeiro acesso** (nova senha com 8+ caracteres + aceite do termo). Sem aceitar, não entra no app.
- [ ] Depois de entrar, tentar abrir `/admin` como paciente → "Acesso negado" (403).
- [ ] Sair (Perfil → Sair da conta) e tentar voltar para `/home` → volta ao login.

### B. Paciente — dia a dia (use a **Felipe**)
- [ ] **Início:** mostra dias seguidos, semana, pontos, nível, renovação em **amarelo** e o aviso fixo do Gabriel.
- [ ] **Check-in:** escolher sono, água e dieta → salvar → ganha **+5 pontos**; a semana marca o dia de hoje.
- [ ] Tentar fazer o check-in de novo no mesmo dia → bloqueado, **sem** ganhar pontos de novo.
- [ ] **Treino:** clicar **Marcar como feito hoje** em um treino → **+20 pontos**; o botão vira "Feito hoje"; o calendário marca o dia. Clicar de novo não pontua.
- [ ] **Feed:** publicar um post (com e sem foto) → **+10**. Curtir um post de outra pessoa → o coração acende sem recarregar a página. Comentar → **+3**.
- [ ] Postar mais de 3 vezes no mesmo dia → o post publica, mas os pontos param no limite diário (confirme no Extrato).
- [ ] **Denunciar** um post (menu "Mais") → mensagem de confirmação.
- [ ] **Extrato:** cada ação aparece com data/hora, motivo e +pontos; resgates aparecem em vermelho (−).
- [ ] **Ranking:** mostra o mês atual, sua linha destacada em branco e "O ranking zera em X dias". Botão `‹` abre o mês anterior.
- [ ] **Dieta:** abre o link e/ou baixa o PDF (a Ana tem link e recados).
- [ ] **Evolução:** registrar peso e cintura de hoje → entra no gráfico; registrar de novo na mesma data **atualiza** o valor; "Remover" apaga.
- [ ] **Perfil → Editar:** trocar foto (JPG/PNG), nome, objetivo → salva. Trocar senha (senha atual errada deve ser recusada).

### C. Loja e resgate (use a **Ana**, saldo ~2.200)
- [ ] Loja mostra os brindes com preço, estoque e o saldo.
- [ ] Resgatar um item → **pontos descontados na hora**, estoque −1, aparece em "Meus resgates" como *Aguardando aprovação*.
- [ ] Tentar resgatar um item mais caro que o saldo → recusado, nada é descontado.
- [ ] **Ranking não muda** ao gastar pontos (o resgate não entra no ranking do mês).

### D. Renovação
- [ ] **Heitor** (vence em 3 dias): selo **Urgente** vermelho + caixa de alerta + botão **Renovar pelo WhatsApp** (abre `wa.me` com mensagem pronta).
- [ ] **João**: mostra "dias de atraso".
- [ ] **Ana** (45 dias): selo **Em dia** verde, sem botão de alerta; cartão mostra **Seu plano Anual**, dias restantes e "Válido até".
- [ ] **Heitor** (vermelho): ao abrir o **Feed**, **Treino**, **Ranking** ou **Loja**, aparece a **faixa vermelha** "Seu plano Trimestral vence em 3 dias" com botão **Renovar** (no Início e no Perfil a faixa não repete, pois o cartão já avisa).
- [ ] No admin, renovar o Heitor (+90 dias) → selo volta a verde e entra o **bônus de renovação (+100)** no extrato dele.

### E. Admin (Gabriel) — use a janela anônima
- [ ] Login com `admin@ndoclub.local` / `Trocar@123` → obrigado a criar nova senha (anote!).
- [ ] **Painel:** números de pacientes em carteira, vencem em até 15 dias e vencidos; tabela **Risco de renovação** com João (renovação vencida). Os números do app (resgates, denúncias, check-ins, quem sumiu) ficam em **App do paciente > Visão geral** (veja o E9.5).
- [ ] **Pacientes:** buscar por nome; abrir um; editar dados; **Novo paciente** (anote a senha provisória que aparece **uma vez**); gerar nova senha provisória.
- [ ] **Pontos manuais:** lançar +50 na Ana → aparece no extrato dela. Lançar −10 → desconta.
- [ ] **Dieta:** colocar link e/ou subir um PDF para uma paciente → ela vê em *Dieta*. Outra paciente **não** consegue abrir o PDF (teste colando o endereço em outra conta → bloqueado).
- [ ] **Treinos:** criar um treino geral e um individual para uma paciente → aparecem para ela.
- [ ] **Moderação:** remover um post → some do feed e os pontos dele são estornados no extrato. Fixar um aviso no **Mural do Gabriel** → aparece no Início de todos. Resolver a denúncia aberta.
- [ ] **Loja:** criar/editar brinde (preço, estoque, foto). **Resgates:** aprovar/entregar e **recusar** (recusar devolve os pontos e o estoque).
- [ ] **Regras de pontos:** mudar check-in de 5 para 8 → próximo check-in rende 8. Desativar uma regra → ela deixa de pontuar.
- [ ] **Configurações:** mudar o limite do selo amarelo (ex.: 20 dias) → selos recalculam. Trocar o WhatsApp. Subir a **versão do termo** → todos os pacientes precisam aceitar de novo no próximo acesso.
- [ ] **Auditoria:** as ações acima aparecem registradas (quem fez, o quê, quando).

### E2. Planos e valores (só o Gabriel vê R$)
- [ ] **Admin → Planos:** abre com Trimestral (90 dias), Semestral (180) e Anual (365). Preencher os valores (ex.: 450, 800, 1400) → aparecem como `R$ 450,00`.
- [ ] Digitar `abc` no valor → recusa com mensagem. Criar um plano novo (ex.: Mensal, 30 dias) → aparece na lista. **Desativar** um plano → some das escolhas, mas quem já está nele continua normal. (Planos não são apagados.)
- [ ] **Novo paciente:** escolher o plano → a data de vencimento é preenchida sozinha (hoje + duração). Preencher **Valor combinado** (ex.: 399,90) só se esse paciente tiver preço diferente.
- [ ] **Ficha do paciente:** mostra plano e valor (com "combinado" quando for o caso). Trocar o plano e apagar o valor combinado → passa a valer o valor do plano.
- [ ] **Renovar:** a duração do plano já vem selecionada e o valor sugerido; renovar guarda o valor no **histórico de renovações**. Valor é opcional.
- [ ] **Painel:** cartão **"a renovar em 30 dias"** com o total em R$ (usa o valor combinado, ou o do plano) e aviso de quantos pacientes estão **sem valor definido**. A tabela de risco mostra o plano e o valor de cada um.
- [ ] **Privacidade (importante):** entrar como paciente e passar por Início, Perfil, Extrato, Dieta, Feed, Treino, Ranking, Loja e Evolução → **nenhum R$ aparece em lugar nenhum**. Tentar abrir `/admin/planos` como paciente → bloqueado.

### E3. Atletas e perfil esportivo
- [ ] **Admin → Modalidades:** aparecem Corrida, Musculação, Hyrox e Natação. Criar uma nova (ex.: Ciclismo). Tentar criar "corrida" de novo → recusa (já existe). Desativar uma → some das escolhas, mas quem já tem continua com ela.
- [ ] **Ficha de um paciente → Perfil esportivo:** ligar **É atleta**, marcar modalidades, assessoria (com nome), "participa de provas" (nome e data) → **Salvar**. Desligar "É atleta" **guarda** os dados (se ligar de novo, voltam).
- [ ] **Lista de pacientes:** chips de modalidade embaixo do nome; filtros **Atletas**, **Competem**, **Sem assessoria** e o seletor de **modalidade** (dá para combinar). Ao usar um desses filtros, a lista ganha as colunas **Prova** (nome, data e "em N dias") e **Assessoria**.
- [ ] **Painel:** número de **atletas ativos** e cartão **Próximas provas** em ordem de data (provas que já passaram saem sozinhas).
- [ ] **Paciente (ex.: Carla):** em **Perfil** aparece o cartão **Perfil esportivo** com **Editar**; mudar modalidades e marcar/desmarcar **Mostrar minhas modalidades no meu perfil da comunidade**.
- [ ] **Privacidade (importante):** entrar como **outro** paciente e abrir o perfil público da Carla (pelo Feed → nome dela): só aparecem as **modalidades**, e só se ela marcou mostrar. **Assessoria, prova e data nunca aparecem** para outros pacientes.

### E4. Financeiro (só o Gabriel vê)
- [ ] **Taxas do cartão:** Admin → Financeiro → **Taxas do cartão** → preencher Visa (à vista, 2–6x, 7–12x) → Salvar. Voltar à tela e ver os números gravados.
- [ ] **Novo paciente com cartão:** *Novo paciente* → seção **Pagamento** → valor, forma **Cartão**, **12x**, bandeira Visa → Cadastrar. Na ficha, aba **Plano e financeiro** → painel **Pagamentos** mostra "Cartão · 12x", a bandeira, a taxa e 12 parcelas com valor líquido.
- [ ] **Cartão cai sozinho:** a 1ª parcela fica na data certa (se cair em fim de semana ou feriado nacional, passa para o próximo dia útil). **Não existe** botão Recebi/Desfazer no cartão. Parcela vencida aparece como recebida.
- [ ] **Novo paciente com Pix parcelado:** forma **Pix**, 6x, data da 1ª combinada → as parcelas aparecem com "Parcela 1/6 de R$ …".
- [ ] **Pix para cobrar e conferir:** parcela com vencimento hoje aparece na seção com botão **Cobrar** (abre o WhatsApp com a mensagem pronta) e **Recebi**. O número no menu Financeiro e o cartão do Painel batem com a lista.
- [ ] **Recebi com comprovante:** clicar no clipe, escolher foto ou PDF, **Recebi**. A parcela vira "Recebida" e o contador sobe ("3 de 6 pago"). **Comprovante** abre o arquivo; **Anexar** permite colocar depois.
- [ ] **Vendido × Já caiu × Falta cair:** vender um anual hoje → **Vendido** sobe o valor cheio, **Já caiu** não muda (cartão só cai nas datas das parcelas). Pix à vista já recebido sobe nos dois.
- [ ] **Cancelar / Reativar** uma parcela (chargeback): ela sai dos totais; **Reativar** devolve.
- [ ] **Dólar/euro:** forma **Wise**, moeda **US$**; ao marcar "Recebi", informar o **R$ que caiu**. O "já caiu" usa esse R$.
- [ ] **Registrar pagamento sem renovar:** na ficha, aba **Plano e financeiro**, contrato antigo com algumas parcelas já recebidas.
- [ ] **Planos:** coluna clicar no número de **Pacientes em carteira** abre a lista filtrada. (A coluna "≈ por mês" foi removida na 08.1.) Mudar o valor de um plano → aviso de quantos pacientes mantêm o valor antigo até renovar.
- [ ] **Privacidade (importante):** entrar como paciente e passar pelas telas → **nenhum R$, US$ ou € em lugar nenhum**. Abrir `/admin/financeiro` e o endereço de um comprovante como paciente → bloqueado.
- [ ] **Excluir paciente de teste** (LGPD): os pagamentos dele somem do Financeiro.

### E5. Lista de pacientes, consultas e responsáveis
- [ ] **Planos:** Admin → Planos → Editar → preencher **Consultas presenciais incluídas** (ex.: 4). A tabela de Planos mostra a coluna **Consultas**. Número inválido (letras, 61 ou mais) é recusado; em branco = "definir".
- [ ] **Responsáveis:** Admin → Responsáveis → Novo responsável. Nome repetido é recusado. Desativar não apaga.
- [ ] **Atribuir em lote:** Pacientes → marcar 3 pacientes → escolher a estagiária em *Ações em lote* → **Aplicar**. O aviso diz quantos mudaram e a coluna **Responsável** mostra o nome. Em **Mais filtros**, o filtro **Responsável** mostra só os dela e **Sem responsável** mostra quem ficou sem.
- [ ] **Status:** paciente com vencimento no futuro aparece **Ativo**; com data passada aparece **Vencido** (desde a Atualização 11); quem saiu pela Jornada, com motivo, aparece **Inativo**; conta bloqueada (ficha → Acesso → Desativado) aparece **Desativado**.
- [ ] **Vencimento:** filtro **16 a 30 dias** mostra só quem vence nessa faixa. Conferir a data na coluna Vencimento.
- [ ] **Ordenar:** clicar em **Vencimento** (mais próximo primeiro), clicar de novo (mais distante primeiro). Clicar em **Plano**, **Status**, **Responsável**; em **Filtros → Ordenar por** também há *Consultas feitas*. O filtro escolhido não se perde ao ordenar.
- [ ] **Sumido:** em **App do paciente > Visão geral**, o cartão *sem abrir o app há 7 dias ou mais* leva à lista só com quem não abre o app há 7+ dias. Na ficha, na aba **App do paciente**, a etiqueta "Visto ..." mostra a última vez que ele entrou.
- [ ] **Registrar consulta:** ficha → aba **Acompanhamento** → **Consultas presenciais** → data de hoje → **Registrar consulta**. Mostra "1 de 4", "restam 3". Data futura é recusada. Quantidade 2 lança duas de uma vez. **Apagar** remove.
- [ ] **Cota completa:** ao chegar em "4 de 4" aparece **cota completa** na ficha; em **Filtros → Consultas → Cota de consultas completa** o paciente aparece na lista.
- [ ] **Renovar zera o contador:** renovar o paciente → volta para "0 de 4"; o histórico mostra as consultas antigas como **anterior**.
- [ ] **Privacidade (importante):** entrar como paciente → nenhuma tela mostra responsável nem consultas. Abrir `/admin/responsaveis` como paciente → bloqueado.

### E6. Importação de pacientes por planilha
- [ ] **Modelo:** Pacientes → **Importar planilha** → **Baixar modelo (.xlsx)**. Abre no Excel com 4 abas. Em **Pacientes**, a coluna **Plano** tem lista suspensa com os seus planos.
- [ ] **Teste fictício:** copie 2 linhas da aba **Exemplos** para **Pacientes**, troque nome e e-mail (`@exemplo.invalid` é recusado), salve e envie. A prévia mostra **Pronto**.
- [ ] **Nada salvo antes de confirmar:** depois de validar, abra **Pacientes**: os fictícios ainda não estão lá. **Descartar** apaga a prévia.
- [ ] **Erro:** apague o e-mail de uma linha e envie de novo → **Erro** em vermelho, com o motivo. Baixe o **relatório dos problemas**.
- [ ] **Duplicado:** envie a mesma planilha duas vezes (depois de importar a primeira) → todas **Duplicado**, nada novo é criado.
- [ ] **Confirmar:** os pacientes aparecem em **Pacientes → Sem acesso ao app**. Pagamentos informados aparecem em **Financeiro**.
- [ ] **Liberar acesso:** ficha do paciente → aba **App do paciente** → **Liberar acesso e gerar senha provisória** → entrar com ela numa janela anônima → pede o primeiro acesso.
- [ ] **Privacidade (importante):** entrar como paciente → importados sem acesso não aparecem no ranking nem em `/u/número`; nenhuma tela mostra valores. Como paciente, abrir `/admin/importar` → bloqueado.
- [ ] **Excluir paciente importado de teste** (LGPD): consultas, pagamentos e perfil esportivo dele somem junto.

### E7. Painel gerencial
- [ ] **Abrir Admin:** a tela inicial mostra a **Operação** (o que fazer hoje). A segunda aba, **Visão executiva**, mostra os pontos de atenção, os 4 números grandes, a evolução financeira, a carteira, o crescimento e os responsáveis (veja o roteiro E8.4).
- [ ] **Períodos:** troque entre Últimos 30 dias, Este mês, Mês passado e Este ano: os números mudam e as setas comparam com o período anterior. Gráfico: 6 meses, 12 meses ou ano.
- [ ] **Conferir um número:** o **Vendido** do mês bate com **Financeiro** (vendido do mês). O **A receber** bate com a agenda de recebíveis.
- [ ] **Paciente desde:** cadastre um paciente novo (vem preenchido com hoje) → **Novos pacientes** sobe 1. Edite na ficha para uma data antiga → ele sai de "Novos".
- [ ] **Equipe:** cadastre o Gabriel em **Responsáveis**, atribua alguns pacientes → aparece na tabela com % de consultas e renovação. Pacientes sem responsável aparecem na linha de alerta.
- [ ] **Alertas:** clique num alerta → abre a lista de pacientes já filtrada.
- [ ] **Leads:** mostra "Em breve" (sem números inventados).
- [ ] **Celular:** nada corta nem rola para o lado; gráficos legíveis; "Ver em tabela" abre os números.
- [ ] **Privacidade (importante):** entrar como paciente → nenhuma tela mostra valores, responsável ou desempenho da equipe. Abrir `/admin` como paciente → bloqueado.

### E8. Aniversários
- [ ] **Cadastro:** Novo paciente → preencha **Data de nascimento** (ex.: o seu aniversário) → criar. Abra a ficha: a data está lá. A caixinha de autorização vem **desmarcada**.
- [ ] **Datas inválidas:** tente uma data no futuro ou antes de 1900 → o sistema recusa e explica.
- [ ] **Autorização:** marque a caixinha e salve → aparece "Marcado em <data>". Desmarque e salve → o registro some.
- [ ] **Tela Aniversários:** menu **Aniversários**. Teste os 5 botões (Hoje, 7 dias, 30 dias, Este mês, Mês que vem). Quem faz aniversário em cada período aparece com a idade.
- [ ] **Quem não aparece:** paciente com plano **vencido**, conta **desativada** ou **sem data de nascimento** não aparece (embaixo da lista há o aviso de quantos estão sem data).
- [ ] **WhatsApp:** **Dar parabéns** abre o WhatsApp com a mensagem pronta e o primeiro nome (sem enviar nada sozinho). Paciente sem telefone mostra "sem WhatsApp".
- [ ] **Mensagem:** Configurações → **Mensagem de aniversário** → mude o texto (com `{nome}`) → salve → o botão passa a usar o novo texto.
- [ ] **Painel:** aba **Operação** mostra os aniversariantes dos próximos 7 dias; a **Visão executiva** mostra "aniversariantes hoje" nos Pontos de atenção (quando houver).
- [ ] **Celular:** cada aniversariante vira um cartão, sem rolagem para o lado, e o botão **Dar parabéns** aparece inteiro.
- [ ] **Importação:** baixe o modelo de novo: tem a coluna **Data de nascimento**. Teste com 2 pacientes fictícios.
- [ ] **Privacidade (importante):** entrar como paciente → nenhuma tela mostra data de nascimento, autorização ou aniversariantes. Abrir `/admin/aniversarios` como paciente → bloqueado.

### E8.1. Cadastro: sexo, CPF, Instagram e endereço
- [ ] **Novo paciente** está em blocos (Dados, Plano e acompanhamento, Pagamento, Acesso ao app) e tem **Sexo**, **CPF**, **Instagram** e o bloco **Endereço completo** (fechado).
- [ ] **CPF:** use um CPF **de teste** (ex.: `529.982.247-25`, que é só para teste). Salve e abra a ficha: aparece formatado. Digite um CPF errado (ex.: `123.456.789-00`) → o sistema recusa. Tente o mesmo CPF em outro paciente → recusa e diz de quem é.
- [ ] **Instagram:** cole `https://www.instagram.com/usuario/` → guarda `@usuario`; na ficha aparece uma etiqueta clicável.
- [ ] **Endereço:** preencha CEP `01310-100` e estado `sp` → guarda certo (estado em maiúsculas). Estado `ZZ` ou CEP com poucos números → recusa. Para quem mora fora, escreva o país (ex.: Estados Unidos): CEP e estado ficam livres.
- [ ] **Tudo opcional:** cadastre um paciente sem nenhum desses campos → funciona. Apagar o conteúdo e salvar limpa o campo.
- [ ] **Painel → Visão executiva:** em *Distribuição da carteira* aparece **Por sexo** (Feminino/Masculino em %, com a quantidade) e a nota de quantos estão sem sexo informado.
- [ ] **Lista de pacientes:** botão **Cadastro incompleto** lista quem não tem CPF ou endereço.
- [ ] **Planos / Responsáveis / Modalidades:** sem coluna Status; desative um item pelo **Editar** (caixinha "Ativo") e veja-o em cinza com "(desativado)". Colunas agora dizem **Pacientes em carteira** e **Atletas**.
- [ ] **Importação:** baixe o modelo de novo (diz "Versão 4" e tem as colunas novas). Teste com 2 pacientes fictícios, um deles com CPF repetido → aparece como Duplicado.
- [ ] **Privacidade (importante):** entrar como paciente → nenhuma tela mostra CPF, endereço, Instagram ou sexo (nem o seu, nem o dos outros).

### E8.2. Ficha do paciente em abas e menu em grupos
- [ ] **Abas:** abra a ficha de um paciente → aparecem **Resumo**, **Plano e financeiro**, **Acompanhamento** e **App do paciente**; a ficha abre no **Resumo** e a aba atual fica sublinhada.
- [ ] **Resumo:** *Dados do paciente* (com CPF, endereço, plano, vencimento, responsável), *Perfil esportivo* e, no fim, *Privacidade e exclusão (LGPD)*. Não aparecem pontos, pagamentos nem dieta aqui.
- [ ] **Plano e financeiro:** *Pagamentos* e *Renovar acompanhamento*. Registre um pagamento e clique em **Recebi** numa parcela → você **continua nesta aba**. Um paciente com parcela atrasada mostra a **bolinha vermelha** no nome da aba.
- [ ] **Acompanhamento:** registre uma consulta, salve um link de dieta e veja as medidas → cada botão **volta para a aba Acompanhamento**.
- [ ] **App do paciente:** os 6 números (dias seguidos, saldo, pontos no mês, ranking, treinos, último check-in), o nível, **Lançar no extrato** (continua nesta aba e o lançamento aparece no extrato), **Treinos deste paciente** e **Acesso ao app**. **Gerar nova senha provisória** → fica nesta aba e a mensagem pronta aparece no alto.
- [ ] **Topo:** sem o nível; com situação, dias para vencer, "Visto…", modalidades, consultas, responsável, Instagram e plano. É igual em todas as abas.
- [ ] **Cadastro novo:** *Novo paciente* → Cadastrar → abre a ficha no Resumo com a **mensagem de boas-vindas** (só aparece uma vez).
- [ ] **Paciente importado:** a etiqueta **Sem acesso ao app** leva à aba App do paciente, onde está o botão **Liberar acesso**.
- [ ] **Menu lateral:** 4 grupos (Dia a dia, Cadastros, App do paciente, Sistema) com todos os itens de antes, e o item da tela atual destacado. No celular (☰) cabe na tela.
- [ ] **Celular:** as 4 abas rolam para o lado; nenhuma tela da ficha tem rolagem horizontal; as tabelas de parcelas rolam dentro do próprio quadro.
- [ ] **Privacidade (importante):** entrar como paciente e tentar abrir `/admin/pacientes/1?aba=app` → bloqueado. O app do paciente não tem abas nem o menu do admin.

### E8.3. Pacientes: tela nova e cores da logo
- [ ] **Cores e frase:** o menu lateral do `/admin` é vinho com a logo clara; o fundo é creme; no alto (computador) aparece *"Constância vence a perfeição porque todo dia conta."* e a mesma frase, pequena, no rodapé do menu. O app do **paciente** continua com as cores de antes (entre como a Felipe e confira).
- [ ] **Menu do usuário:** clique no seu nome (canto de cima) → **Sair**. Clicar fora ou apertar **Esc** fecha o menu.
- [ ] **Indicadores:** *(desde a Atualização 15.1 são 4 cartões modernos: veja o roteiro E15.1)* Confira com o **Painel**: os números e as setas devem ser iguais.
- [ ] **Abas:** clique em **Ativos** e **Inativos** (e em **Todos** para voltar). *(Desde a 15.2 não existe mais a fileira de atalhos com contagem: veja o roteiro E15.2.)* **Em atraso** (plano vencido ou parcela vencida e não recebida, com o selo vermelho *Parcela atrasada*) continua por link: `/admin/pacientes?f=late`.
- [ ] **Busca:** procure por parte do nome, do e-mail, do **CPF** (com ou sem pontos) e do **WhatsApp** (com ou sem máscara). "Limpar filtros" volta ao começo.
- [ ] **Filtros:** *(desde a 15.2 é o botão **Filtros**, que fica fechado: veja o roteiro E15.2.)*
- [ ] **Tabela:** só avatar, nome/e-mail, plano, modalidade, vencimento, status, responsável e ações. **Nada de pontos, "visto por último" ou valores em dinheiro.**
- [ ] **Ações:** 👁 abre a ficha; ✏️ abre a ficha já no bloco *Dados do paciente*; ⋯ mostra Plano e financeiro, Acompanhamento, App do paciente e (com telefone) Abrir WhatsApp. Clicar fora fecha o menu.
- [ ] **Lote:** marque 2 pacientes → escolha a estagiária → **Aplicar** → você volta **para a mesma página**. **Selecionar todos** marca só os da página.
- [ ] **Paginação:** padrão 25 por página; trocar para 10/50/100 funciona; a página 2 mostra outros pacientes; "Mostrando 26–50 de N"; busca e filtros não se perdem ao trocar de página.
- [ ] **Celular:** cada paciente vira um cartão, sem rolagem horizontal; os indicadores ficam em 2 colunas; os atalhos rolam para o lado; o menu ☰ abre o menu vinho completo.
- [ ] **Privacidade (importante):** entrar como paciente e abrir `/admin/pacientes` → bloqueado.

### E8.4. Painel mais limpo
- [ ] **Abrir o Painel:** abre na **Operação**. As abas aparecem na ordem **Operação, Visão executiva**. O texto de cima diz "O que precisa de você hoje." (e "Como está o negócio." na Visão executiva).
- [ ] **2 cartões de tarefa:** *parcelas para cobrar ou conferir* (igual ao Financeiro) e *vencem em até 15 dias* (com "N vencidos sem renovar"). Clique em cada um: vai para a lista certa. Clique também em "N atrasadas" e "N vencidos". (Os outros dois cartões, *sem abrir o app* e *pendências no app*, foram para **App do paciente > Visão geral** na 09.5.)
- [ ] **Resumo e previsão:** a linha com pacientes em carteira / abriram o app em 7 dias / check-ins hoje / atletas; e "R$ … a renovar em 30 dias" acima da lista de risco (com o exterior à parte, quando houver US$ ou €).
- [ ] **Risco de renovação:** cada paciente com plano e valor, "visto …" e "check-in em …", selo de renovação, botão **WhatsApp** (só com telefone) e o ícone 👁 que abre a ficha. Ordem por data de vencimento (a etiqueta *sumido* e o "visto …" saíram em 09.5).
- [ ] **Aniversariantes e Próximas provas** aparecem ao lado (computador) ou embaixo (celular), sem rolagem horizontal.
- [ ] **Visão executiva:** faixa **Pontos de atenção** no topo (só com números maiores que zero; compare com Pacientes e Financeiro), depois 4 números grandes. Confira que "Pacientes em carteira", "Vendido", "Recebido" e "Taxa de renovação" estão iguais aos de antes.
- [ ] **Evolução financeira:** troque 6 meses / 12 meses / Ano atual; veja "Vendido no ano" e "A receber" no alto, a linha de **inadimplência** em vermelho e os valores do último mês à direita do gráfico, sem um por cima do outro. "Ver em tabela" mostra os mesmos valores.
- [ ] **Carteira:** clique em **Plano**, **Sexo** e **Modalidade** (um gráfico por vez; as setas ← → do teclado também trocam). **Crescimento:** "+X% em 6 meses" no título e tabela em *Ver em tabela*.
- [ ] **Cores:** a rosca é de tons de vinho/greige; verde só nas setas para cima e no crescimento; vermelho só em atraso e alertas.
- [ ] **Endereços antigos:** `/admin?aba=operacao` abre a Operação e `/admin?p=mes` abre a Visão executiva.
- [ ] **Celular:** os dois painéis em uma coluna, cartões em 2 colunas, sem rolagem horizontal, botão ☰ abre o menu.
- [ ] **Privacidade (importante):** entrar como paciente e abrir `/admin` → bloqueado.
- [ ] **Venda cancelada (ajuste 08.4.1):** num paciente de teste, registre uma venda de US$ 900 em 3 parcelas (Plano e financeiro > Pagamentos). Veja o **Vendido** no Painel (Visão executiva) e em Financeiro: aparece "+ US$ 900,00 (exterior)". **Cancele** 1 parcela: cai US$ 300. Cancele as 3: o US$ some. **Reative** uma: volta US$ 300. A venda continua na ficha como cancelada.

### E9.1. CRM: Leads
> **Atenção (Atualização 16):** o CRM ficou mais simples. **Canal, modalidade, plano de interesse, responsável, autorização e o WhatsApp com mensagem pronta saíram** das telas; use o roteiro **E16** como o jeito atual. Este roteiro fica como histórico.
> Antes: importou `atualizacao_09_crm.sql` e deu Ctrl + F5? (Opcional: `demo_crm.sql` para ter leads fictícios.) Use a janela anônima, entrando como administrador.
- [ ] **Menu:** em *Dia a dia* aparece **CRM** entre *Pacientes* e *Aniversários*. A tela tem as abas **Leads** e **Configurar**.
- [ ] **Lista vazia** (sem demo): mostra "Nenhum lead ainda" e os quatro indicadores zerados.
- [ ] **Cadastro rápido:** *Novo lead* → só nome, WhatsApp e origem → **Cadastrar lead**. Abre a ficha com "Lead cadastrado" na linha do tempo e o nome de quem cadastrou.
- [ ] **Validações:** tente salvar sem nome, sem nenhum contato (nem WhatsApp, nem e-mail, nem Instagram), com e-mail inválido, WhatsApp com poucos números, Instagram com espaços e data de entrada no futuro. Cada um mostra um aviso claro e **nada é salvo**.
- [ ] **Duplicados:** cadastre outro lead com o **mesmo e-mail** (bloqueia) e com o **mesmo WhatsApp escrito de outro jeito**, por exemplo `+55 (71) 9 6101-0001` e `71961010001` (avisa, com link, e só salva com a caixinha "não é a mesma pessoa"). Use o e-mail ou o telefone de um **paciente**: avisa "Já é paciente".
- [ ] **Registrar contato:** na ficha, preencha o resumo, escolha "em 3 dias" e salve. O **Último contato** muda, o **Próximo retorno** mostra "em 3 dias" e a linha do tempo ganha o contato. Troque a etapa no mesmo formulário: aparece também "Mudou de etapa".
- [ ] **Retorno:** escolha uma data **e** dias: vale a data. Tente uma data no passado: recusa. Deixe em branco: a ficha avisa "sem próximo retorno agendado".
- [ ] **Linha do tempo:** só ganha linhas; não existe botão de editar ou apagar.
- [ ] **Mover de etapa / temperatura:** mude e confira de-para na linha do tempo. "Convertido" e "Perdido" **não** aparecem para escolher aqui (têm fluxo próprio nas próximas atualizações).
- [ ] **Autorização e "Não contatar":** marque *autorizou novos contatos* (registra), desmarque (registra). Marque **Não contatar**: some o botão de WhatsApp, o retorno é apagado, a autorização cai e não dá para agendar novo retorno. Registre um contato mesmo assim: funciona, sem agendar. **Liberar contato novamente** volta ao normal.
- [ ] **WhatsApp com mensagem pronta:** o botão abre o WhatsApp com "Olá, Nome…". Em *Configurações*, mude a **Mensagem de WhatsApp para leads** (use `{nome}`) e confira na ficha. Em branco volta ao texto padrão. Lead sem telefone não mostra o botão.
- [ ] **Editar dados:** troque o telefone e o Instagram. A linha do tempo diz **quais** campos mudaram. Salvar sem mudar nada não cria linha.
- [ ] **Lista:** busca (nome, WhatsApp em outro formato, e-mail, Instagram), cada filtro, os atalhos (*Retorno hoje*, *Atrasados*, *Quentes*, *Não contatar*), ordenação, paginação e "Limpar filtros". O atraso aparece em **vermelho**; os indicadores batem com o que você contou na lista.
- [ ] **Configurar:** crie uma origem e uma etapa (a etapa entra **antes** de Convertido), renomeie, mude a ordem e **desative**. A etapa que tem leads **não** desativa. Origem desativada some do cadastro novo, mas continua nos leads antigos.
- [ ] **Excluir lead (LGPD):** exige marcar a confirmação; apaga o lead e a linha do tempo; fica um registro na **Auditoria**.
- [ ] **Privacidade (importante):** entre como **paciente** e abra `/admin/crm` → bloqueado; nenhuma tela do app mostra leads.
- [ ] **Celular:** lista em cartões, ficha em uma coluna com "Registrar contato" e "Situação" primeiro, sem rolagem horizontal.

### E9.2. CRM evoluído
> **Atenção (Atualização 16):** responsáveis, receita potencial, autorização e a cadência 20/30/45 **mudaram** (veja o roteiro **E16**). Este roteiro fica como histórico.
> Antes: importou `atualizacao_09_2_crm.sql`, deu Ctrl + F5 e cadastrou **Gabriel** e **Comercial** em Responsáveis? (Opcional: `demo_crm.sql` de novo, para ter leads em aberto e perdidos fictícios.) Use a janela anônima, entrando como administrador.
- [ ] **Visual igual ao de antes:** mesma paleta bordô/creme, mesmos cartões, mesma tabela. Os 4 indicadores antigos continuam; os 4 novos aparecem numa segunda fileira.
- [ ] **Indicadores:** em *Cadastros > Planos*, dê um valor ao plano (se ainda não tiver). Cadastre um lead com esse plano de interesse na etapa **Negociação**: a **Receita potencial** sobe o valor do plano. Um lead sem plano de interesse **não** soma e o cartão avisa. Desmarque "Conta na receita potencial" numa etapa e veja a soma mudar.
- [ ] **Responsáveis:** clique em **Sem responsável (N)** (ou no aviso em destaque). Marque 2 leads → *atribuir a… Gabriel* → **Aplicar**. Eles saem dessa lista, e cada ficha ganha a linha "Responsável: sem responsável → Gabriel". Tente aplicar sem marcar ninguém e sem escolher o responsável: avisa.
- [ ] **Follow-up:** na ficha, **Agendar follow-up** → "em 5 dias", ação *Ligar*, tarefa do *Comercial* → **Agendar**. Na lista aparece **Próximo retorno agendado**. Troque para "0 dias": **Retorno hoje**. Use o filtro **Retorno de: Comercial**. Remova o retorno: **Sem retorno programado**. Um lead **Não contatar** não deixa agendar.
- [ ] **Ficha completa:** confira dados pessoais, origem, temperatura, modalidade, plano de interesse, responsável, etapa, estado do follow-up, linha do tempo e os 3 botões (**Registrar interação**, **Agendar follow-up**, **Converter em paciente**).
- [ ] **Perder:** na ficha de um lead → *Marcar como perdido*: sem motivo, **recusa**. Escolha o motivo e marque "aceita receber novos contatos": a mensagem diz "Reativação programada: 1º contato em (hoje + 20 dias)". O lead **sai** da lista de abertos e dos indicadores e **aparece em Reativação**. Faça outro **sem** marcar a caixinha: não há reativação programada.
- [ ] **Reativação:** abas **Quadro / Lista / Reativação / Configurar**; indicadores (perdidos, elegíveis, prontos, recuperados), atalhos com contagem, filtros por motivo, responsável e busca. Registre uma tentativa na ficha do perdido: a próxima vem **10 dias depois** (cadência 20 → 30). Na 3ª, a cadência conclui. **Reabrir lead** devolve o lead às oportunidades, com retorno para hoje.
- [ ] **Configurar:** troque a cadência para `25, 40` (aceita) e tente `10, 30` ou `20, 400` (recusa). Crie um motivo de perda, renomeie e desative (o último ativo não deixa).
- [ ] **Converter em paciente (use um lead de teste):** *Converter em paciente* → confira os dados → escolha plano, valor e forma de pagamento → **Revisar conversão**. Na tela 2 está escrito **"nada foi gravado ainda"**: abra **Pacientes** e **Financeiro** em outra aba e confirme que **ainda não existe** o paciente nem a venda. Volte, marque **"Confirmo que o plano contratado é..."** → **Confirmar conversão**. Agora existem o paciente, a venda e as parcelas no Financeiro; a ficha abre com a mensagem de boas-vindas e a senha provisória (aparece **uma vez**).
- [ ] **Duplicidade:** crie um lead com o **telefone de um paciente que já existe** e converta: aparece "Já existe um paciente com este contato". Teste **Vincular** (o plano do paciente é renovado e a venda entra no Financeiro, sem cadastro novo) e **É outra pessoa**. Tente usar o **e-mail** de um paciente: recusa.
- [ ] **Depois de converter:** o lead sai dos abertos e aparece em **Convertidos**. A ficha mostra "Virou paciente", o plano, o valor e "A venda está em Financeiro". Não dá mais para registrar contato, agendar nem perder. Os indicadores **Leads convertidos**, **Taxa de conversão** e **Receita efetivamente contratada** sobem.
- [ ] **Privacidade:** entrar como paciente e abrir `/admin/crm/reativacao` → bloqueado.

### E9.3. CRM: Quadro Kanban
> **Atenção (Atualização 16):** as etapas agora são Novo lead, Em Conversa e Proposta enviada/Negociação, com **Ganhou** e **Perdeu** como colunas do fim; a soma de receita potencial saiu (veja o roteiro **E16**). Este roteiro fica como histórico.
> Antes: deu Ctrl + F5 (versão `ndo-v19`). Não tem SQL nesta atualização. Use a janela anônima, entrando como administrador, e tenha alguns leads (o `demo_crm.sql` serve).
- [ ] **Abas:** o CRM tem **Quadro | Lista | Reativação | Configurar**. Cada aba abre a sua tela e a aba atual fica sublinhada. Nenhum botão ou indicador que existia na Lista sumiu.
- [ ] **Mesmos leads:** o número no alto de cada coluna bate com o filtro *Etapa* da Lista. Cadastre um lead novo: ele aparece na coluna **Novo lead** do Quadro e na Lista.
- [ ] **Arrastar:** arraste um cartão para outra coluna: ele muda de coluna, os dois números do alto se ajustam e aparece "Fulano foi para (etapa)". Abra a ficha dele: a etapa mudou e a linha do tempo tem "Mudou de etapa". Confira em **Auditoria**.
- [ ] **Celular / sem arrastar:** no cartão, use **Mover para…** e escolha uma etapa: mesmo resultado. Escolha **Converter em paciente…**: abre a conversão ("nada foi gravado ainda"). Escolha **Marcar como perdido…**: abre a ficha com o formulário da perda já aberto.
- [ ] **Faixa Finalizar:** ao arrastar um cartão aparece a faixa **Converter em paciente / Marcar como perdido**. Solte em uma: abre a tela correspondente, **sem** converter nem perder nada ainda.
- [ ] **Follow-up no cartão:** *Retorno atrasado* (vermelho, único), *Retorno hoje* (vinho cheio), *Retorno em N dias* (greige) e *Sem retorno programado* (tracejado). Lead **Não contatar** não mostra o botão do WhatsApp.
- [ ] **Filtros:** busque por nome, escolha uma temperatura, uma origem, um responsável e clique nos atalhos (*Retorno atrasado*, *Quentes*...). A Lista, com os mesmos filtros, mostra os mesmos leads.
- [ ] **Receita potencial:** as colunas Proposta enviada e Negociação mostram a soma do plano de interesse. Arraste um cartão de **Qualificação** para **Negociação**: a soma da coluna e o total "Receita potencial em negociação" sobem o valor do plano dele (lead sem plano de interesse aparece em "sem plano").
- [ ] **Coluna cheia:** com mais de 30 leads numa etapa, aparece "+ N leads na Lista" e o número do alto continua sendo o total.
- [ ] **Tela inicial:** em *Configurar > Tela inicial do CRM* escolha **Lista**, salve, e clique em **CRM** no menu: abre a Lista. Volte para **Quadro**.
- [ ] **(09.3.1) Soltar em qualquer ponto da coluna:** pegue um cartão da coluna **Novo lead** e solte na **parte de baixo, vazia**, da coluna **Primeiro contato** (mesmo ela tendo poucos cartões): o cartão passa para lá. Solte também **na folga entre duas colunas**: vai para a mais próxima.
- [ ] **(09.3.1) Largura:** em tela grande o Quadro ocupa **todo o espaço ao lado do menu** e as 6 colunas cabem sem barra lateral. Em janela estreita aparecem as setas **‹ ›**; clique em **›** e as colunas andam. Arraste um cartão até a borda direita: o quadro rola sozinho.
- [ ] **(09.3.1) Números:** o alto de cada coluna mostra "N leads" (ou "1 lead"). Arraste um cartão: os dois números e a palavra (lead/leads) se ajustam.
- [ ] **Privacidade:** entrar como paciente e abrir `/admin/crm/quadro` → bloqueado.

### E9.4. CRM: Follow-up
> **Atenção (Atualizações 16 e 18):** os perdidos **saíram do Follow-up** (agora têm o quadro **Perdidos**; veja o roteiro **E18**), a mensagem de WhatsApp e o filtro *Retorno de* também saíram. Este roteiro fica como histórico.
> Antes: deu Ctrl + F5 (versão `ndo-v20`). Não tem SQL nesta atualização. Use a janela anônima, entrando como administrador, com alguns leads com retornos em datas diferentes (o `demo_crm.sql` serve).
- [ ] **Abas:** **Funil | Follow-up | Lista | Reativação | Configurar**. A antiga aba "Quadro" agora é **Funil** e funciona igual (arrastar muda a etapa).
- [ ] **Colunas por prazo:** o Follow-up tem **Atrasados, Hoje, Amanhã, Próximos 7 dias, Depois e Sem retorno programado**. Cada lead está na coluna certa para a data do retorno dele (confira na ficha).
- [ ] **Mesmos leads:** o lead que aparece em *Retorno atrasado* na Lista aparece em **Atrasados** no Follow-up. Lead **"Não contatar"** não aparece. Lead convertido não aparece.
- [ ] **Reativação:** um lead **perdido que autorizou novos contatos** e tem tentativa marcada aparece na coluna do prazo dele, com a etiqueta **"Reativação · N de M"**. Um perdido **sem autorização** não aparece.
- [ ] **Arrastar para Hoje/Amanhã:** arraste um cartão de **Atrasados** para **Hoje**: o cartão muda de coluna, os dois números se ajustam, o prazo no cartão vira "Retorno hoje" e aparece "(Nome): retorno reagendado para (data)". Abra a ficha: o retorno está para hoje, o tipo da ação e o responsável **não mudaram**, e a linha do tempo tem "Reagendado no Follow-up (antes: …)". Confira em **Auditoria**. **Não** aparece como contato novo.
- [ ] **Só Hoje e Amanhã aceitam soltar:** ao arrastar, essas duas colunas ficam destacadas e as outras ficam esmaecidas. Soltar em outra coluna não faz nada.
- [ ] **Outras datas:** no cartão, **Reagendar para…** → *Em 7 dias*: o cartão vai para **Próximos 7 dias**. *Em 15 dias* vai para **Depois**. **Outra data…** abre a ficha no campo de data.
- [ ] **Reagendar tarefa de reativação:** a data muda e a tarefa continua na reativação (mesmo passo da cadência).
- [ ] **Atalhos:** *Em aberto*, *Reativação*, *Quentes*, *Sem resposta* e *Nunca contatados* mostram só quem se encaixa, e o número ao lado de cada atalho bate com o que aparece. Busque por nome ou telefone. Escolha uma pessoa em **Retorno de**.
- [ ] **Coluna cheia:** com mais de 40 leads em aberto numa coluna aparece "+ N leads na Lista"; clicar abre a Lista já filtrada naquele prazo (aparece o atalho "Retorno depois de 7 dias", "Retorno amanhã" etc.).
- [ ] **Painel:** na aba Operação, abaixo dos 2 cartões de tarefa, a faixa **Follow-up de leads** mostra atrasados, para hoje e sem retorno programado. O item **CRM** do menu mostra o selo com atrasados + hoje; a aba **Follow-up** mostra o mesmo número. Quando tudo está em dia, a faixa, o selo e o número somem.
- [ ] **Mensagens por tipo:** em **Configurações**, os quatro campos *Retomar contato, Ligar, Enviar proposta e Marcar conversa* mostram o texto padrão. Num lead com retorno do tipo **Ligar**, o botão de WhatsApp abre com o texto de ligar; em *Enviar proposta*, com o texto de proposta. Escreva uma mensagem própria para um tipo: só aquele tipo muda. Apague: volta ao padrão.
- [ ] **Tela inicial:** em *Configurar > Tela inicial do CRM* escolha **Follow-up**, salve e clique em **CRM** no menu: abre o Follow-up. Volte para **Funil**.
- [ ] **Celular:** o seletor **Reagendar para…** aparece em cada cartão e funciona (no computador ele também fica sempre visível no Follow-up, porque as outras datas dependem dele).
- [ ] **Privacidade:** entrar como paciente e abrir `/admin/crm/follow-up` → bloqueado.

### E9.5. App do paciente separado
> Antes: deu Ctrl + F5 (versão `ndo-v21`). Não tem SQL nesta atualização. Use a janela anônima, entrando como administrador.
- [ ] **Menu:** a barra **App do paciente** aparece fechada, com uma seta. Clique: abre e mostra *Visão geral, Treinos, Ranking, Loja, Resgates, Regras de pontos, Moderação, Ajustes do app e Ver o feed*. Clique de novo: fecha. Entre em *Ranking*: a barra já abre sozinha e marca a página atual.
- [ ] **Celular:** abra o menu (☰). A barra funciona do mesmo jeito (toque para abrir/fechar).
- [ ] **Visão geral:** abra *App do paciente > Visão geral*. Confira os 4 cartões (resgates, denúncias, sem abrir o app, sem acesso ao app) e a linha com acesso liberado, abriram em 7 dias e check-ins hoje. Clique em cada cartão: vai para Resgates, Moderação e a lista de pacientes filtrada.
- [ ] **Selo do menu:** com um resgate pendente (peça um brinde como paciente) ou uma denúncia aberta, a barra do app mostra um número vermelho; quando você entrega/resolve, o número some.
- [ ] **Painel (Operação):** só 2 cartões de tarefa (cobrar e vencimentos); nada de *sem abrir o app* nem *pendências no app*; a tabela **Risco de renovação** sem a etiqueta *sumido* e ordenada pelo vencimento.
- [ ] **Painel (Visão executiva):** os pontos de atenção não falam mais de app.
- [ ] **Pacientes:** em *Filtros* não há mais *Sumidos* nem *Sem acesso ao app*. Abra `/admin/pacientes?f=away`: a lista filtra e aparece a etiqueta do filtro com **Limpar filtros**.
- [ ] **Ficha:** o topo não mostra mais "Visto há…". Abra a aba **App do paciente**: lá aparece "Visto há…" (ou "Nunca entrou no app" / "Sem acesso ao app") ao lado do nível; pontos, treinos e senha provisória continuam lá.
- [ ] **Ajustes do app:** *Níveis, Tema do dia, Regras de convivência e Termo de consentimento* estão nesta página. Mude um nível e salve: aparece "Ajustes do app salvos". Tente Prata maior que Ouro: o sistema recusa.
- [ ] **Configurações:** só WhatsApp da renovação, aniversário, mensagens de leads e avisos de renovação. Salve: os Ajustes do app **não** mudam (e o contrário também).
- [ ] **Privacidade:** entrar como paciente e abrir `/admin/app` ou `/admin/app/ajustes` → bloqueado.

### E11. Jornada do paciente: Renovação e Saída
> Antes: importou `database/atualizacao_11_jornada.sql` no phpMyAdmin (depois dos SQLs anteriores) e deu Ctrl + F5 (versão `ndo-v22`). Use a janela anônima, entrando como administrador.
- [ ] **Banco:** o import terminou sem erro (se der erro, copie a mensagem e me envie).
- [ ] **Planos:** abra *Planos > Trimestral*. Aparece o campo **Jornada do paciente**. Deixe *Premium* e preencha **Consultas incluídas = 2**. Em *Planos* a lista mostra o tipo de cada plano.
- [ ] **Menu e página:** em *Dia a dia* aparece **Jornada** depois de *Pacientes*. A página tem as abas **Tarefas, Entrada, Modo Babá, Sem resposta e Aprovação** *(Renovações e Vencidos saíram na 15.2)*.
- [ ] **Paciente de teste:** cadastre um paciente com plano Trimestral e vencimento **daqui a 50 dias**. Abra a ficha > aba **Jornada**: aparecem **Dossiê pronto (Gamma)** (sem responsável: aparece para a equipe) e **Última consulta** (Gabriel), com os prazos. Com vencimento daqui a **120 dias** ainda não nasce tarefa nenhuma.
- [ ] **Concluir e reabrir:** na página *Jornada > Tarefas*, clique **Concluir** no dossiê (com uma observação). Ele sai da lista e a **linha do tempo** da ficha registra. Na ficha, clique **Reabrir**: volta.
- [ ] **Última consulta:** na ficha, **marque o dia** da última consulta: os prazos acompanham. Apague o dia: volta para a data estimada. Em *Acompanhamento*, registre as 2 consultas: a "última consulta" passa a ser a data da 2ª (já feita).
- [ ] **Resposta:** registre **Data combinada** (data futura): a última consulta fecha e nasce o **contato** (equipe) nesse dia. Troque para **Vai pensar** (informe a consulta seguinte): o contato vai para 15 dias antes. Troque para **Vai renovar**: nasce **Registrar a renovação**. Clique em **Concluir**: o sistema avisa que ela fecha sozinha.
- [ ] **Renovar:** em *Plano e financeiro*, **Renovar** 90 dias. A tarefa "Registrar a renovação" fecha sozinha, a linha do tempo mostra **Renovou até…** e o plano começa um ciclo novo (resposta em branco).
- [ ] **Vencidos:** cadastre um paciente com vencimento **3 dias atrás**. Ele aparece na lista de Pacientes como **Vencido** (não "Inativo") e conta em *Renovação próxima > Vencidos, sem decisão*. A tarefa **Falta sair do grupo** aparece em *Jornada > Tarefas*.
- [ ] **Inativar:** abra a ficha dele, aba **Jornada**, clique **Inativar…**, escolha o motivo **Preço** e confirme. Ele sai de *Vencidos, sem decisão*, aparece em *Pacientes > Inativos* e **não consegue mais entrar no app**.
- [ ] **Pausa:** inative outro paciente com o motivo **Pausa**. Aparece a tarefa **Recontato da pausa** para daqui a 60 dias. Clique **Voltar para os ativos**: ele volta, o recontato fecha e ele entra no app de novo.
- [ ] **Voltar renovando:** em um inativo, use **Renovar**: ele volta para os ativos sozinho (o aviso diz isso).
- [ ] **Anterior ao sistema:** em *Jornada > Ajustes*, ponha **Início da Jornada = hoje** e cadastre um paciente já vencido há 3 dias: as tarefas dele aparecem como **Anterior ao sistema** e **não** viram atraso. Volte o início para uma data antiga.
- [ ] **Ajustes:** mude "Dossiê pronto" para 10 dias: os prazos das tarefas abertas mudam. Mude "Contatos" para outro nome: as tarefas abertas passam a mostrar o nome novo. Digite uma janela de 5 dias: o sistema recusa e nada é salvo.
- [ ] **Painel e menu:** com tarefas atrasadas, o Painel (Operação) mostra a faixa **Jornada do paciente** e o menu tem o selo vermelho; os dois números batem com a aba Tarefas.
- [ ] **Observação:** na linha do tempo, anote "Pediu para falar só depois do dia 10". Ela aparece com a data e a hora e **não tem botão de editar nem de apagar**.
- [ ] **LGPD:** exclua um paciente de teste que tenha tarefas: tarefas, respostas e linha do tempo dele somem.
- [ ] **Privacidade:** entrar como paciente e abrir `/admin/jornada` ou a aba Jornada de uma ficha → bloqueado. O app do paciente não mostra nada disso.

### E12. Jornada do paciente: Entrada e troca de responsável
> Antes: importou `database/atualizacao_12_entrada.sql` no phpMyAdmin (depois do 11) e deu Ctrl + F5 (versão `ndo-v23`). Use a janela anônima, entrando como administrador. Cadastre antes, em *Responsáveis*, algumas pessoas da equipe (para escolher o Responsável da ficha e para passar tarefas).
- [ ] **Banco:** o import terminou sem erro (se der erro, copie a mensagem e me envie).
- [ ] **Planos:** abra um plano e marque **Plano com treino**; em *Planos* aparece a etiqueta "com treino". Deixe outro plano sem a caixa.
- [ ] **Paciente novo:** em *Novo paciente* as caixas **É atleta** e **Abrir a Entrada** aparecem (a segunda já marcada). Cadastre um paciente do plano **com treino**, marcando "É atleta" e preenchendo o **Dia da 1ª consulta**. Na ficha > Jornada aparece o painel **Entrada**: grupo, Welts e **1ª consulta** (no dia combinado), cada um com responsável e prazo. Não existe mais "Cadastro de atleta" nem "Agendar a 1ª consulta".
- [ ] **Paciente antigo:** cadastre outro paciente **desmarcando** "Abrir a Entrada": nenhuma tarefa de entrada nasce. Um paciente que você já tinha antes da atualização também não ganha nenhuma.
- [ ] **Dia da 1ª consulta:** na ficha, informe (ou mude) o **dia da 1ª consulta**: o prazo da tarefa "1ª consulta" passa a ser esse dia. Apague o dia: o prazo volta a ser a sugestão do sistema (2 dias).
- [ ] **1ª consulta:** em *Acompanhamento > Consultas*, registre a consulta. A tarefa "1ª consulta" fecha sozinha e nascem **Plano montado** (1 dia útil depois) e **Treino montado** (2 dias úteis; sexta + 2 = terça).
- [ ] **Encadear:** conclua **Plano montado**: nasce a **Aprovação do Gabriel**. Aprove (aba *Aprovação*): nasce **Liberar o plano no WebDiet** com o prazo do mesmo dia útil. Conclua também o **Treino**. Conclua: nasce **Confirmar o acesso (D+1)** para o dia seguinte. Conclua: a Entrada fica **concluída** (barra cheia, linha do tempo "Entrada concluída: acesso confirmado").
- [ ] **Escalável:** cadastre um paciente de plano **Escalável**: em vez de agendar, nasce **Formulário do paciente**. Informe o dia que chegou: nasce **Dieta montada** (2 dias úteis); ao concluir, a dieta também passa pela **Aprovação do Gabriel**.
- [ ] **Aba Entrada:** em *Jornada > Entrada* aparece uma linha por paciente com a barra de progresso, o próximo passo e o responsável. No celular vira cartões.
- [ ] **Passar uma tarefa:** em *Jornada > Tarefas*, clique **Passar…** em uma tarefa sem responsável e escolha uma pessoa. Aparece "passada". Depois, em *Ajustes*, troque o nome de quem faz "Criar o grupo": as tarefas que ninguém passou acompanham, mas essa **não** volta para o padrão.
- [ ] **Passar várias:** marque duas ou três tarefas e use a barra de baixo para passar todas para outra pessoa.
- [ ] **Passar as tarefas de X para Y:** na faixa da equipe, passe **só as atrasadas** de uma pessoa para outra. Confira que só as atrasadas mudaram. Depois marque algumas tarefas passadas e use **Voltar ao responsável padrão**.
- [ ] **Sem responsável e plantão:** um paciente **sem Responsável na ficha** tem a tarefa "Confirmar o acesso" **sem responsável** (atalho *Sem responsável*, visível a todos). Escolha uma pessoa no **plantão da semana**: essa tarefa passa para ela, e quem tem Responsável na ficha **não** muda. Limpe o plantão: volta a ficar sem responsável e nada quebra.
- [ ] **Quem aprova:** em *Ajustes*, troque "Quem aprova" para outra pessoa: o pedido de aprovação aberto acompanha. Volte para o Gabriel.
- [ ] **Atraso visível:** com uma tarefa atrasada, ela mostra **os dias de atraso**; a faixa da equipe e o Painel (Operação) mostram **quantas atrasadas por pessoa**; o clique no nome abre só as dela.
- [ ] **Responsáveis:** renomeie uma pessoa em *Responsáveis*: as tarefas abertas dela passam a mostrar o nome novo. Desative outra: as tarefas de cuidado dos pacientes dela vão para o plantão (ou ficam **sem responsável**, visíveis para todos).
- [ ] **Paciente que voltou:** inative um paciente e use **Renovar**: ele volta e a Entrada abre como *paciente que voltou*.
- [ ] **Lead convertido:** converta um lead em paciente: a Entrada abre sozinha.
- [ ] **Ajustes:** mude o prazo sugerido da 1ª consulta para 3 dias: as tarefas abertas acompanham. Digite 99 no prazo da Entrada: o sistema recusa ("use um número de 0 a 7") e nada é salvo.
- [ ] **Privacidade:** entrar como paciente e abrir `/admin/jornada` ou a aba Jornada de uma ficha → bloqueado. O app do paciente não mostra nada da Entrada.

### E12.1. Ajustes do Gabriel: ficha, consultas, mês bônus, retorno e aprovação
> Antes: importou `database/atualizacao_12_1_ajustes.sql` no phpMyAdmin (depois do 12) e deu Ctrl + F5 (versão `ndo-v24`). Use a janela anônima, entrando como administrador.
- [ ] **Banco:** o import terminou sem erro (se der erro, copie a mensagem e me envie).
- [ ] **Olho × lápis:** em *Pacientes*, o **olho** abre a ficha só para ler (sem campos para digitar) e o **lápis** abre a edição. O Resumo mostra **Paciente desde** e o selo "Desde" no topo.
- [ ] **Renovar por plano:** em *Plano e financeiro*, a lista mostra os planos (nome e dias), sem "+365 / +60 dias". Renove escolhendo outro plano: o vencimento soma os dias do plano e o plano do paciente muda.
- [ ] **Mês bônus:** dê 30 dias de bônus com um motivo. O vencimento anda 30 dias, o histórico mostra "Mês bônus" e **nada** aparece no Financeiro. "Registrar pagamento sem renovar" não existe mais.
- [ ] **Dieta e Medidas:** estão na aba **App do paciente** (não no Acompanhamento).
- [ ] **Consulta presencial ou online:** registre uma consulta escolhendo **Online** e outra **Presencial**: a lista mostra o tipo de cada uma.
- [ ] **Dia da 1ª consulta:** em *Novo paciente* preencha **Dia da 1ª consulta**: a tarefa "1ª consulta" nasce com esse prazo e **não** existe "Agendar a 1ª consulta". Na conversão de um lead, o resumo (passo 2) mostra o mesmo dia.
- [ ] **Retorno:** use um plano Premium com 3 ou mais consultas. Perto do prazo nasce **Consulta de retorno**. Em *Acompanhamento > Consultas*, "Próxima consulta" mostra o retorno e **Marcar para…** muda o dia. Registre a consulta: a tarefa **fecha sozinha** e nasce a seguinte.
- [ ] **Adiar para…:** adie uma tarefa para outro dia: o prazo muda e **continua** o mesmo depois de abrir a Jornada de novo. Marque duas ou três tarefas e use **Adiar as marcadas**.
- [ ] **Consulta atrasada:** deixe o prazo de um retorno passar sem registrar: aparece **"Consulta atrasada"** na lista de pacientes e na ficha. Entrando como paciente, nada disso aparece no app.
- [ ] **Aprovação do Gabriel:** conclua **Plano montado**: o pedido aparece em *Jornada > Aprovação*. **Pedir ajuste** (escreva o recado): "Plano montado" volta para quem montou com o recado. Conclua de novo: o pedido volta para o Gabriel. **Aprovar**: nasce "Liberar o plano no WebDiet". Repita com um paciente **Escalável** (dieta).
- [ ] **Contato de renovação:** em um paciente Premium ou Escalável que vence em 20 dias aparece **Contato de renovação** para 15 dias antes do fim. **Adiar para…** muda o prazo. A ficha não tem mais "Resposta da renovação".
- [ ] **Privacidade:** entrar como paciente e abrir a Jornada, a aprovação ou o mês bônus → bloqueado. O app do paciente não mostra nada disso.

### E12.2. Aprovações do Gabriel: treino, dossiê e valor da renovação
> Antes: importou `database/atualizacao_12_2_aprovacoes.sql` no phpMyAdmin (depois do 12.1) e deu Ctrl + F5 (versão `ndo-v25`). Use a janela anônima, entrando como administrador.
- [ ] **Banco:** o import terminou sem erro e a conferência final lista 6 colunas (se der erro, copie a mensagem e me envie).
- [ ] **Ajustes:** em *Jornada > Ajustes* aparecem **Montar o treino**, **Quem aprova** e o bloco **Aprovações do Gabriel** com 3 interruptores ligados.
- [ ] **Treino:** em *Ajustes* escolha outra pessoa (que não seja o aprovador) em **Montar o treino**. Num paciente de plano **com treino**, registre a 1ª consulta, conclua **Treino montado**: o pedido aparece em *Jornada > Aprovação* ("Aprovar o treino"). **Pedir ajuste** (com recado): o treino volta para ela com prazo de hoje. Conclua de novo: o mesmo pedido volta. **Aprovar**.
- [ ] **Mesmo nome:** deixe o Gabriel em *Montar o treino* e conclua o treino: **não** nasce pedido de aprovação.
- [ ] **Dossiê:** conclua **Dossiê pronto** de um paciente Premium: aparece "Aprovar o dossiê". Repita **Pedir ajuste** e **Aprovar**.
- [ ] **Interruptor:** desligue o do dossiê, salve e conclua outro dossiê: não pede aprovação. Ligue de novo: o que já estava pronto antes **não** pede aprovação.
- [ ] **Valor da renovação:** na ficha (aba **Jornada**), em **Valor na renovação**, envie um valor proposto: aparece "Esperando aprovação" e o pedido na aba *Aprovação*, com valor atual, tabela, diferença em % e referência. O botão **Renovar** continua com o valor da tabela.
- [ ] **Ajuste do valor:** peça ajuste com um recado: a ficha mostra "Ajuste pedido" com o recado e há a tarefa **Ajustar o valor da renovação** com **Abrir a proposta**. Envie um valor novo: volta para o Gabriel.
- [ ] **Aprovado:** aprove o valor: a ficha mostra "Aprovado" e o **Renovar já vem com o valor aprovado**. Renove: no ciclo novo a aprovação recomeça do zero.
- [ ] **Retirar:** envie outro valor e use **Retirar a proposta**: o pedido deixa de valer.
- [ ] **Plano e dieta:** com os 3 interruptores desligados, "Plano montado" ainda pede a aprovação do Gabriel.
- [ ] **Sem o SQL (opcional, só se quiser ver):** sem importar o arquivo, o treino e o dossiê funcionam e o envio do valor avisa para importar.
- [ ] **Privacidade:** entrar como paciente e tentar abrir a Jornada, a aprovação ou enviar um valor → bloqueado. O app do paciente não mostra nada disso.

### E13. Jornada do paciente: Modo Babá, check-in, rotina, aniversário e quem não responde
> Antes: atualizou os arquivos (**sem SQL**) e deu Ctrl + F5 (versão `ndo-v28`). Use a janela anônima, entrando como administrador. Os pacientes de teste podem ser os fictícios.
- [ ] **Ajustes:** em *Jornada > Ajustes* existe o bloco **Acompanhamento depois da Entrada** com 4 interruptores ligados, os nomes de quem faz (7 dias, 14 dias; **todos podem ficar em branco**) e o **sábado de referência**. Aparece um aviso de que o treino dos atletas agora fica na área **Atletas**. Digite uma data que **não** é sábado: o sistema recusa e explica.
- [ ] **Modo Babá:** cadastre um paciente novo, registre a 1ª consulta e conclua **Plano montado**, **Aprovação**, **Liberar** e **Confirmar o acesso**. Na linha do tempo aparece quando o Modo Babá começa (primeira terça ou sexta **depois** da confirmação). Em *Jornada > Tarefas* nascem os contatos "Modo Babá: contato N de 8", com **Respondeu**, **Sem resposta**, **Observação…** e **WhatsApp**.
- [ ] **Aba Modo Babá:** o paciente aparece com a semana (1 a 4), os contatos feitos (x de 8), o próximo contato e o **calendário dos 8 contatos** (4 semanas, 2 por semana, com a data e a situação de cada um; os que ainda não viraram tarefa aparecem como **Em breve**). O mesmo calendário está na ficha, no painel **Acompanhamento**. Depois dos 28 dias o paciente sai da lista.
- [ ] **Respondeu:** clique em **Respondeu**: a tarefa fecha com a nota "Respondeu." e o paciente **não** vai para *Sem resposta*.
- [ ] **Sem resposta:** clique em **Sem resposta** (com uma observação): o paciente entra na aba **Sem resposta**. Depois de **4 dias** nasce o amarelo (Suporte), em **7 dias** o laranja (numa quinta, para a equipe) e em **14 dias** o vermelho (Gabriel). *(Para ver agora sem esperar, peça ao desenvolvedor para voltar a data do contato.)*
- [ ] **Paciente respondeu:** na aba **Sem resposta** (ou na ficha), clique em **Paciente respondeu**: o escalonamento encerra e as tarefas abertas somem ("Deixou de valer"). Se ele sumir de novo, o prazo recomeça.
- [ ] **Painel:** a faixa da **Jornada** avisa quantos pacientes estão sem resposta há 4, 7 e 14 dias, com link para a aba.
- [ ] **Check-in e rotina:** nos pacientes que já existiam aparecem **Check-in quinzenal (sábado, 9h)** e, nas semanas sem check-in, **Contato da semana (sexta)**. Nunca os dois na mesma semana.
- [ ] **Escalável:** um paciente do plano Escalável **não** tem Modo Babá. Tem **contato na sexta** (nas semanas sem sábado de check-in), **check-in de sábado** quinzenal e, no sábado seguinte (30 dias), a **Reavaliação com fotos (30 dias)**, para a equipe (a aprovação do plano passa pelo Gabriel). Os sábados alternam: check-in, reavaliação, check-in, reavaliação.
- [ ] **Quem renova:** um paciente que **renovou** não ganha Modo Babá.
- [ ] **Atleta (a partir da 15):** num paciente com **É atleta**, a Jornada **não** cria mais tarefas de treino (nada de "Atleta: coletar…" nem "Atleta: enviar…"). Os contatos de Modo Babá, check-in e sexta desse atleta vão para o **Responsável da ficha**, como os dos outros. O envio semanal está em **Atletas** (roteiro E15).
- [ ] **Sem nomes fixos (13.2):** em *Ajustes*, apague o nome do **Dossiê**, do **Grupo** e do **Plano** e salve: as tarefas passam a aparecer como **Sem responsável** (para todos). Escreva 1 letra num deles: o sistema recusa e explica. Deixe **Quem aprova** em branco: recusa (o pedido precisa de alguém). Escreva nomes de novo, clique em **Salvar e deixar sem nome fixo**: o dossiê, os contatos, o grupo, o plano, os atletas e o 7º dia ficam em branco, e quem aprova, as consultas, o Suporte e o 14º dia não mudam.
- [ ] **Aniversário:** um paciente que faz aniversário hoje (plano em dia) ganha **Mensagem de aniversário**, com o selo "autorizou mensagens" (se for o caso) e o **WhatsApp** com o texto pronto. Concluída, não volta.
- [ ] **Filtros:** em *Tarefas*, os botões **Modo Babá / Check-in / Contato da semana / Aniversário / Sem resposta** mostram só aquele tipo, juntos com o filtro por pessoa.
- [ ] **Ficha:** na aba **Jornada**, o painel **Acompanhamento** mostra o Modo Babá (semana x de 4), o próximo check-in, o próximo contato da sexta e a situação ("Em dia" ou "Sem resposta há N dias"), com **O paciente respondeu**.
- [ ] **Interruptores:** desligue o **Modo Babá** em *Ajustes*: os contatos abertos somem e a aba avisa que está desligado; religue e eles voltam. Ligar algo que estava desligado **não** cria tarefa do passado.
- [ ] **Paciente inativo:** inative um paciente: ele sai das abas e não recebe mais lembrete.
- [ ] **Privacidade:** entrar como paciente e tentar abrir a Jornada, a aba Modo Babá ou a aba Sem resposta → bloqueado. O app do paciente não mostra nada disso.

### E14. Contas a pagar
> Antes: importou `database/atualizacao_14_contas_a_pagar.sql` no phpMyAdmin e deu Ctrl + F5 (versão `ndo-v29`). Use a janela anônima, entrando como administrador. **Não use valores reais ainda**: lance contas de teste.
- [ ] **Menu:** em *Dia a dia* aparece **Contas a pagar**, abaixo de Financeiro. A tela abre com os 4 cartões e "Nenhuma conta em aberto".
- [ ] **Nova conta:** crie "Aluguel da sala", categoria *Contas fixas*, R$ 1.250,00, vencendo daqui a 10 dias. Ela aparece em **Mais para frente** com "Vence em 10 dias". Tente salvar sem nome, sem categoria, com valor `abc` e com data vazia: cada erro é explicado e nada é criado.
- [ ] **Atrasada e de hoje:** crie uma conta com vencimento de 3 dias atrás (vermelha, "Atrasada há 3 dias") e outra para hoje. O menu mostra o selo **2** e o Painel > Operação mostra a faixa **Contas a pagar**.
- [ ] **Paguei:** na conta de hoje, clique **Paguei**: ela sai de "Em aberto" e vai para **Pagas no mês**. Na atrasada, abra **Data/valor**, escolha ontem, valor R$ 310,00 e anexe uma foto no clipe: aparece "pago R$ 310,00" e o botão **Comprovante** abre a foto. Tente uma data no futuro: o sistema recusa.
- [ ] **Desfazer:** em *Pagas no mês*, **Desfazer** devolve a conta para "em aberto" (o comprovante continua).
- [ ] **Cancelar / Reativar:** cancele uma conta (o sistema pergunta antes). Ela some das somas e aparece em **Canceladas**; **Reativar** traz de volta. Uma conta **paga** não cancela (pede o Desfazer).
- [ ] **Editar:** em uma conta em aberto, mude valor e data. Numa conta **paga** só dá para mudar nome, categoria, quem recebe e observação (valor e vencimento ficam travados).
- [ ] **Repete todo mês:** crie "Internet", R$ 129,90, vencendo daqui a 3 dias, marcando **Repete todo mês** (sem número de meses). Aparecem as contas dos próximos ~2 meses, "repete todo mês (1)", "(2)". Em **Contas que repetem** a repetição está **Ativa**. Recarregar a tela **não** cria contas repetidas.
- [ ] **Editar a repetição:** mude o valor para R$ 139,90: as contas **em aberto que ainda vão vencer** mudam; uma conta já paga continua com o valor antigo.
- [ ] **Encerrar:** **Encerrar** a repetição: as contas futuras em aberto são canceladas, as pagas ou vencidas ficam, e nenhuma conta nova nasce.
- [ ] **Busca e filtros:** busque por parte do nome ou de quem recebe; filtre por categoria; troque de mês com as setas.
- [ ] **Categorias:** crie "Marketing", renomeie, marque **Restrita** e desative. Nome repetido (mesmo com maiúscula diferente) é recusado. A categoria desativada some na hora de escolher numa conta nova, mas as contas antigas continuam normais.
- [ ] **Privacidade:** entrar como paciente e abrir `/admin/contas` → **bloqueado** (Acesso negado). Nada de Contas a pagar aparece no app do paciente.
- [ ] **Celular:** a lista, o "Data/valor", o formulário e as categorias abrem sem rolagem lateral.
- [ ] **Auditoria:** *Auditoria* registra criar, pagar, desfazer, cancelar, anexar comprovante e as mudanças de repetição e categoria.

### E14.1. Consultas mais claras na ficha
> Antes: deu `git pull` (ou ZIP) e Ctrl + F5 (versão `ndo-v30`). Não tem SQL. Use um paciente de teste com plano que tenha cota de consultas (ex.: Semestral, 4 consultas).
- [ ] **Cadastro com a 1ª consulta para hoje:** em *Novo paciente* preencha "Dia da 1ª consulta" com a data de hoje e salve. Abra a aba **Acompanhamento**: aparece **0 de 4 consultas feitas**, a frase sobre a agenda e o cartão **Próxima consulta: 1ª consulta · hoje · marcada · É hoje**.
- [ ] **Registrar com um clique:** no cartão, escolha o tipo (presencial ou online) e clique **Registrar como realizada**. O aviso "Consulta registrada." aparece, o contador vira **1 de 4 (restam 3)** e o cartão passa a mostrar o retorno (consulta 2 de 4), sem o botão.
- [ ] **Dia no futuro:** em outro paciente, marque a 1ª consulta para daqui a 5 dias: o cartão mostra a data, **sem** "É hoje" e **sem** o botão de registrar; o contador segue 0 de 4.
- [ ] **Consulta atrasada:** com a data marcada já passada, aparece "Consulta atrasada há N dias" e o botão de registrar (dá para escolher o dia em que ela de fato aconteceu).
- [ ] **Formulário geral:** clique em **Lançar outra consulta ou consultas antigas**: abre a data, o tipo, a quantidade e a observação.
- [ ] **Celular:** a aba Acompanhamento abre sem rolagem lateral e o botão fica fácil de tocar.

### E15. Atletas (envio semanal do treino e do plano de prova)
> Antes: deu `git pull` (ou ZIP), importou `database/atualizacao_15_atletas.sql` no phpMyAdmin e deu Ctrl + F5. Tenha 2 pacientes de teste com plano em andamento: um com **É atleta** ligado e outro sem.
- [ ] **Sem importar o SQL (opcional):** abra o menu **Atletas**: aparece "Falta um passo", com o passo a passo; o resto do sistema abre normal.
- [ ] **Menu e abas:** em *Dia a dia > Atletas* aparecem as abas **A fazer**, **Aprovação**, **Enviados** e **Ajustes**. O atleta de teste está em **Falta montar** com o prazo na quinta-feira; o paciente que não é atleta **não** aparece.
- [ ] **Montar:** clique em **Montei…** sem escolher o que foi montado: o sistema pede para escolher. Escolha **Orientações de treino**, quem montou e um recado, e clique **Montado**. O item vai para a aba **Aprovação**.
- [ ] **Aprovação:** na aba Aprovação clique em **Pedir ajuste…** sem escrever nada: recusa. Escreva "reduzir carboidrato" e envie: o item volta para *A fazer* com a etiqueta **Ajuste pedido**. Monte de novo (agora como **Plano de prova**) e clique **Aprovar**: vai para **Falta enviar**.
- [ ] **Enviar:** clique em **Enviei…**, deixe o dia de hoje e **Marcar como enviado**. O item sai de *A fazer*. Na aba **Enviados** aparece "1 de N enviados" com o dia e quem enviou. **Desfazer** devolve para *Falta enviar*.
- [ ] **Gabriel montando:** se o nome escolhido em "Quem montou" for o mesmo de *Jornada > Ajustes > Quem aprova*, o item vai **direto** para *Falta enviar* (ele não aprova a si mesmo).
- [ ] **Ajustes:** desmarque "O treino da semana passa pela aprovação": o treino montado vai direto para *Falta enviar*; o plano de prova continua pedindo aprovação. Desmarque "Criar a lista semanal": atletas novos deixam de entrar; marque de novo e eles entram.
- [ ] **Não precisa esta semana:** em um atleta, abra "Não precisa esta semana", escreva "viagem" e clique **Dispensar**. Ele sai de *A fazer* e aparece em *Enviados > Dispensados* com o motivo; **Reabrir** traz de volta.
- [ ] **Semanas:** na aba **Enviados** use "← Semana anterior" e "Próxima semana →". Os filtros **Enviados / Faltam / Dispensados** mudam a lista.
- [ ] **Atraso:** depois da quinta-feira, o que não foi enviado mostra **Atrasado há N dias** (vermelho), o menu ganha o selo e o **Painel** mostra a faixa **Atletas da semana**. Se a lista da semana só nasceu depois da quinta (primeiro uso do sistema numa sexta, por exemplo), em vez de vermelho aparece **Entrou depois da quinta**, sem contar como atraso.
- [ ] **Ficha:** na ficha do atleta, aba **Acompanhamento**, existe o painel **Treino da semana (atleta)** com a situação desta semana e as últimas semanas. Na ficha de quem não é atleta ele não aparece. Na aba **Jornada** não existe mais "Treino do atleta".
- [ ] **Paciente novo na Entrada:** um atleta cadastrado agora, com a Entrada aberta, só aparece em Atletas depois da tarefa **Liberar o plano**.
- [ ] **Privacidade:** entre no app como paciente: nada de Atletas aparece, e abrir `/admin/atletas` dá "acesso negado".
- [ ] **Jornada:** em *Jornada > Ajustes* não existe mais "Treino dos atletas"; em *Tarefas* não há mais tarefas de segunda e quinta dos atletas.
- [ ] **Celular:** as 4 abas e os botões abrem sem rolagem lateral e ficam fáceis de tocar.

### E15.1. Indicadores modernos na tela Pacientes
> Antes: deu `git pull` (ou ZIP) e Ctrl + F5 (versão `ndo-v31`). Não tem SQL. Ajuda ter pacientes com planos vencendo em dias diferentes.
- [ ] **4 cartões:** no alto de *Pacientes* aparecem **Pacientes em carteira**, **Entraram no mês**, **Renovação próxima** e **Taxa de renovação**. **Não** aparece Faturamento.
- [ ] **Carteira:** o número é o mesmo do **Painel**; a barra mostra os planos com a quantidade de cada um (a soma bate com o número grande). Clique num plano da legenda: abre a lista dos ativos daquele plano.
- [ ] **Entraram no mês:** o número conta quem começou neste mês. Clique no título: abre a lista com a mesma quantidade (aparece a etiqueta **Entraram no mês** abaixo da barra). A linha **Saíram no mês** é da 15.2.
- [ ] **Renovação próxima:** o número é a soma das 3 faixas (0–7, 8–15 e 16–30 dias). Clique no título e em cada faixa: a lista tem **exatamente** o número do cartão. Um paciente que vence em 30 dias aparece com a etiqueta amarela *Renovação próxima*; o de 31 dias aparece como *Ativo*.
- [ ] **Vencidos, sem decisão:** clicar abre a lista dos vencidos, com a mesma quantidade do número.
- [ ] **Taxa de renovação:** mostra a porcentagem, o nome do mês, a barra e "Renovaram X de Y". Confira com o **Painel** (período *Este mês*): a taxa deve ser a mesma.
- [ ] **Celular:** os 4 cartões ficam em 2 colunas, sem rolagem lateral; as faixas e os números continuam legíveis e dá para tocar nelas.

### E15.2. Jornada com 5 abas e barra limpa em Pacientes
> Antes: deu `git pull` (ou ZIP) e Ctrl + F5 (versão `ndo-v32`). Não tem SQL. Ajuda ter pacientes ativos, vencidos e inativos.
- [ ] **Jornada:** a página tem **5 abas** (Tarefas, Entrada, Modo Babá, Sem resposta, Aprovação). **Não** existem Renovações nem Vencidos. Em *Ajustes* não aparece mais a janela da aba Renovações.
- [ ] **Barra de Pacientes:** aparecem as abas **Todos · Ativos · Inativos**, a busca e o botão **Filtros**. Não há seletor Status, nem "Mais filtros", nem a fileira de atalhos com contagem.
- [ ] **Abas:** **Ativos** lista só quem tem plano em dia; **Inativos** lista quem saiu **e** a conta desativada (a linha continua dizendo "Inativo" ou "Desativado"); **Todos** lista todo mundo.
- [ ] **Vencidos:** um paciente com o plano vencido aparece em **Todos** e no cartão *Renovação próxima > Vencidos, sem decisão* (clique: abre a lista). Ele **não** aparece em Ativos nem em Inativos.
- [ ] **Filtros:** o botão abre e fecha o quadro (Plano, Modalidade, Vencimento, Responsável, Consultas, Grupo e Ordenar por). Escolha um plano e um vencimento: o botão mostra **2**, o quadro fica aberto e aparecem 2 **etiquetas** abaixo da barra.
- [ ] **Etiquetas:** clique no **×** de uma: só aquele filtro sai. Clique em **Limpar filtros**: volta tudo.
- [ ] **Abas e filtros juntos:** com um plano escolhido, troque de **Ativos** para **Inativos**: o plano continua escolhido.
- [ ] **Grupo:** em *Filtros > Grupo*, escolha **Atletas**: a lista mostra só atletas, com a linha da prova e da assessoria.
- [ ] **Saíram no mês:** inative um paciente (ficha > Jornada > Inativar…). No cartão *Entraram no mês*, **Saíram no mês** sobe 1; clique: a lista mostra ele. Ao voltar para os ativos, desce 1.
- [ ] **Links antigos:** abra `/admin/pacientes?f=yellow` e `/admin/pacientes?f=exited`: a lista abre com a etiqueta do filtro. No Painel, os atalhos de vencimento continuam abrindo a lista.
- [ ] **Celular:** a barra fica em duas linhas, as abas têm o mesmo tamanho, a busca mostra "Buscar paciente" e o botão **Filtros** é fácil de tocar. Sem rolagem lateral.

### E16. CRM mais simples
> **Atualização 18:** os itens *Perdeu*, *Follow-up infinito*, *Não contatar* (no Follow-up) e *Configurar* mudaram; use o roteiro **E18** para o jeito atual.
> Antes: deu `git pull` (ou ZIP), importou `database/atualizacao_16_crm_simples.sql` no phpMyAdmin e deu Ctrl + F5 (versão `ndo-v33`). Ajuda ter alguns leads (o `demo_crm.sql` serve) e um lead perdido.
- [ ] **Cadastro:** *Novo lead* tem só **Nome, WhatsApp e Origem** na frente e *Mais dados* fechado. **Não** existem Canal, Modalidade, Plano de interesse, Responsável nem Etapa.
- [ ] **Registrar contato:** na ficha, o formulário não tem Canal, Observações, *Quem faz o retorno* nem botão de WhatsApp com mensagem pronta. **Nenhuma tela do CRM** tem botão de WhatsApp.
- [ ] **Cores:** um lead **Frio** aparece em **azul**, **Morno** em **verde** e **Quente** em **vermelho** (Lista, Funil e ficha).
- [ ] **Funil:** colunas **Novo lead → Em Conversa → Proposta enviada/Negociação**, e no fim **Ganhou** e **Perdeu**. Não existem Qualificação nem Engajamento.
- [ ] **Contador:** coloque um lead em **Proposta enviada/Negociação** (arraste ou *Mover para…*). Aparece **"Cobranças: 0 de 3"**. Registre um contato: sobe para **1 de 3**, depois **2 de 3**. No 3º fica destacado ("hora de decidir") e aparece em **Hora de decidir (1)**. O lead **não** muda de etapa sozinho.
- [ ] **Zera:** mova o lead para **Em Conversa** e volte: o contador volta para **0 de 3**.
- [ ] **Ganhou:** arraste um cartão para **Ganhou**: abre *Converter em paciente* (nada é gravado antes de confirmar). Depois de converter, o lead aparece na coluna **Ganhou** (só leads do mês). Na conversão **não há** *Responsável pelo paciente*.
- [ ] **Perdeu:** arraste um cartão para **Perdeu**: abre o formulário da perda (sem caixinha de autorização). Escolha o motivo e salve: a mensagem diz **"Follow-up programado: 1º contato em (hoje + 15 dias)"** e o cartão aparece na coluna **Perdeu** com **"Tentativa 1 · dd/mm"**.
- [ ] **Follow-up infinito:** na ficha do perdido, **Registrar tentativa** várias vezes. A próxima data é +15, +15, depois **+45** e **nunca termina**. Use **Parar o follow-up**: ele sai do Follow-up e aparece **Retomar follow-up**.
- [ ] **Não contatar:** marque um perdido como **Não contatar**: ele **não** entra no follow-up e **não** aparece no Follow-up.
- [ ] **Follow-up (aba):** os perdidos aparecem com a etiqueta **"Perdeu · tentativa N"**; o atalho **Perdeu** lista só eles. Não existe mais *Retorno de*.
- [ ] **Configurar:** *Follow-up de quem Perdeu* aceita dias de 15 a 365 e *depois, a cada N dias*; *Cobranças da proposta* aceita de 1 a 10. Em *Etapas* há a caixinha **Conta cobranças** (só nas etapas em andamento). Não existe *Conta na receita potencial*.
- [ ] **Lista:** não tem *Receita potencial*, nem coluna *Responsável*, nem *Interesse*, nem seleção em lote. Os indicadores de baixo mostram **Ganhou no mês**, **Taxa de conversão** e **Receita efetivamente contratada**.
- [ ] **Lead antigo:** edite um lead que tinha modalidade/plano/responsável e salve. Nada se perde (só não aparece).
- [ ] **Celular:** o Funil rola de lado com as colunas Ganhou e Perdeu no fim; o cartão mostra o contador sem estourar a largura.
- [ ] **Privacidade:** como **paciente**, abra `/admin/crm/quadro` → bloqueado.

### E17. Estilos organizados e modo escuro
> Antes: deu `git pull` (ou ZIP) e Ctrl + F5 (versão `ndo-v34`). Não tem SQL. Use o celular (ou o Chrome com a tela estreita) logada como **paciente**.
- [ ] **Perfil > Aparência:** aparecem 3 botões (**Automático**, **Claro**, **Escuro**) e o de **Automático** vem marcado.
- [ ] **Escuro:** toque em **Escuro**: o app inteiro escurece na hora. Abra Início, Feed, Treino, Ranking, Loja, Evolução e Check-in: textos legíveis, nada branco "solto", o menu de baixo claro/escuro sem sumir letra.
- [ ] **Lembra:** feche e abra o app: continua escuro. Toque em **Claro**: volta ao visual de sempre.
- [ ] **Automático:** deixe em Automático e troque o celular entre claro e escuro: o app acompanha.
- [ ] **Logo:** no escuro, a logo do topo e a da tela de login aparecem **brancas** (não pretas sobre preto).
- [ ] **Painel da equipe:** entre como admin com o celular no modo escuro: o painel **continua claro** (vinho e creme).
- [ ] **Visual claro igual:** no tema Claro, as telas estão iguais às de antes (espaçamentos, barras de progresso, avatares).
- [ ] **Barras:** a barra de dias do plano (Início/Perfil), a de nível (Perfil), a de renovação do mês e a do plano na tela Pacientes mostram o tamanho certo.
- [ ] **Segurança (desenvolvedor):** no Chrome, `F12 > Console`, abra várias telas: **nenhum** aviso "Applying inline style violates the following Content Security Policy".

### E18. Perdidos e Base de não convertidos
> Antes: deu `git pull` (ou ZIP), importou `database/atualizacao_18_perdidos.sql` no phpMyAdmin e deu Ctrl + F5 (versão `ndo-v35`). Crie uns 4 leads de teste (um deles marque como **Não contatar** na ficha).
- [ ] **Perder em 1 clique:** no **Funil**, arraste um cartão para **Perdeu**: abre uma **janelinha só com o motivo** (sem datas e sem trocar de página). **Cancelar** (ou Esc) fecha e o lead segue no Funil. Escolha um motivo e confirme: o aviso diz **"foi para o quadro Perdidos. 1º contato (15 dias) em dd/mm"** e o cartão aparece na coluna **Perdeu**, com **"Contato dos 15 dias"**.
- [ ] **Pelo seletor:** em outro cartão, *Mover para… > Perdeu: marcar como perdido…* abre a mesma janelinha (no celular também).
- [ ] **Não contatar:** perca o lead marcado como *Não contatar*: ele fica perdido, mas **não** entra no quadro Perdidos nem na Base (só no atalho *Não contatar* da Base).
- [ ] **Quadro Perdidos:** abas **Funil | Follow-up | Lista | Perdidos | Base | Configurar** (não existe mais *Reativação*; o endereço antigo leva para *Perdidos*). Colunas **15, 30, 45, 60 e 75 dias** e a coluna **Base** no fim. Os leads perdidos hoje estão em **15 dias**.
- [ ] **Registrar contato:** no cartão, **Registrar contato**. A janelinha pede **Consegui falar / Não consegui** (sem escolher, **não salva**), observação e temperatura (opcional). Salve: o cartão vai para **30 dias**, mostra **"Último contato: consegui falar"** (ou *não consegui*) e a temperatura muda se você escolheu outra.
- [ ] **Prazo:** abra a ficha: o **próximo contato** é **15 dias depois de hoje** (a data do contato que você acabou de fazer), e a linha do tempo tem o contato.
- [ ] **Arrastar:** arraste um cartão para a **coluna seguinte**: abre a janelinha de contato. Arraste para uma coluna **mais longe**: aparece o aviso "para mudar o cartão de coluna, registre o contato" e **nada muda**.
- [ ] **Hoje e atrasado:** na ficha de um perdido use *Remarcar o próximo contato* com **0 dias**. O cartão passa a mostrar **Contato hoje** e entra no atalho **Contato para hoje**; o **número vermelho** na aba Perdidos, no menu CRM e a faixa do Painel contam esse contato. Quando o prazo passa sem contato, o cartão vira **Contato atrasado** (e entra no atalho com esse nome).
- [ ] **Até a Base:** registre contatos até o dos **75 dias**: o lead vai para a **Base** e o aviso diz isso. Ele sai do quadro e **não** aparece mais no Follow-up.
- [ ] **Base:** lista os leads com **motivo, perdeu em, temperatura e último contato**. Teste a busca, o filtro de temperatura e o de motivo. **Não tem botão de baixar planilha.** O atalho **Não contatar** mostra quem perdeu e pediu para não ser procurado.
- [ ] **Voltou a conversar:** na Base (ou no quadro), clique em **Voltou a conversar** e confirme: o lead volta para o **Funil, em Em Conversa**, com retorno para hoje, e conta em **Recuperados**.
- [ ] **Voltar para o quadro:** na Base, **Voltar para o quadro Perdidos**: o lead recomeça em **15 dias**. Na ficha, **Mandar para a Base** faz o caminho contrário.
- [ ] **Follow-up (aba):** só leads **em aberto**; nenhum perdido, nenhuma etiqueta "Perdeu · tentativa".
- [ ] **Configurar:** o bloco **Perdidos: prazos dos contatos** mostra *15, 30, 45, 60, 75*, aceita de 1 a 5 prazos (mínimo 15 dias) e **não tem** "depois, a cada N dias".
- [ ] **Celular:** o quadro Perdidos rola de lado, a janelinha cabe na tela e a página **não** tem rolagem horizontal.
- [ ] **Segurança (desenvolvedor):** `F12 > Console`: nenhum aviso de estilo bloqueado (CSP). Como **paciente**, abra `/admin/crm/perdidos` e `/admin/crm/base` → bloqueado.

### E19. Painel mais limpo: sem app do paciente, Jornada mais curta e "?"
> Antes: `git pull` (ou ZIP) e Ctrl + F5 (versão `ndo-v36`). Não tem SQL.
- [ ] **App escondido:** o menu lateral **não** tem o grupo *App do paciente*. Abra a ficha de um paciente: abas **Resumo | Plano e financeiro | Acompanhamento | Jornada** (sem *App do paciente*), sem *Acesso ao app* nem *Consentimento* no Resumo.
- [ ] **Endereço antigo:** digite `/admin/loja` (ou `/admin/ranking`): volta para o Painel com o aviso de que o app está escondido.
- [ ] **Cadastro:** *Pacientes > Novo paciente* **não pede senha provisória**. Crie um paciente com um CPF de teste: criou, sem mensagem de boas-vindas com senha. Tente o **mesmo CPF** de novo: recusa ("já está cadastrado"). Tente `123.456.789-00`: "CPF inválido".
- [ ] **Jornada na ficha:** abra a aba *Jornada* de um paciente novo: sem parágrafos soltos, com botões **?**. Clique num **?**: abre a explicação; clique fora (ou Esc): fecha. Conclua toda a Entrada: o bloco **Entrada** fica recolhido ("concluída · n de n etapas · ver").
- [ ] **Página Jornada:** 4 abas (**Tarefas | Pacientes novos | Sem resposta | Aprovação**); *Pacientes novos* tem **Entrada em andamento** e **Modo Babá**; o **Plantão da semana** vem recolhido (*mudar* abre). `?aba=baba` abre *Pacientes novos*.
- [ ] **Consultas:** na aba *Acompanhamento* da ficha, o título *Consultas* tem um **?** com as regras (sem textos embaixo dos campos).
- [ ] **Religar:** *Configurações > App do paciente no painel*: marque, salve. O grupo do menu, a aba da ficha e a senha do cadastro **voltam**. Desmarque e salve: somem de novo.
- [ ] **Celular:** a explicação do **?** cabe inteira na tela (390 px) e a página não rola de lado. `F12 > Console`: nenhum aviso de estilo bloqueado (CSP).

### E20. Menu em módulos
> Antes: `git pull` (ou ZIP) e Ctrl + F5 (versão `ndo-v37`). Não tem SQL.
- [ ] **Sete itens:** o menu lateral tem **Painel, CRM, Pacientes, Acompanhamento, Financeiro, Cadastros e Sistema** (nada de *Dia a dia* / *Cadastros* / *Sistema* como títulos). Com o App ligado, aparece **App do paciente** depois do Sistema.
- [ ] **Só o módulo atual aberto:** entre em *Acompanhamento > Jornada*: só o Acompanhamento está aberto e *Jornada* está destacada. Clique em **Cadastros**: ele abre e o Acompanhamento fecha. Clique de novo: recolhe.
- [ ] **Telas alcançáveis:** pelo menu você chega em Painel, Funil, Perdidos, Base, Lista de pacientes, Aniversários, Jornada, Atletas, Recebimentos, Contas a pagar, Planos, Responsáveis, Modalidades, Configurações e Auditoria. A ficha do paciente e o *Importar planilha* ficam em **Pacientes**; Lista, Follow-up e Configurar do CRM ficam em **Comercial > Funil**.
- [ ] **Números:** deixe uma tarefa da Jornada atrasada e um retorno de lead atrasado. Com tudo fechado, *Acompanhamento* e *CRM* mostram um número (soma). Abra um deles: o número passa para a tela (*Jornada*, *Funil*) e some da barra.
- [ ] **Celular:** no ☰ o menu cabe na tela (setas e números alinhados), abre no módulo da página, e a página não rola de lado.
- [ ] **App:** *Configurações > App do paciente no painel*: ligando, o grupo volta depois do Sistema (abre sozinho em `/admin/loja`); desligando, some.

### E20.1. Comercial sem menu repetido e Base para conversão
> Antes: `git pull` (ou ZIP) e Ctrl + F5 (versão `ndo-v38`). Não tem SQL.
- [ ] **Menu do CRM:** ao abrir *CRM* aparecem **Funil · Perdidos · Base para conversão · Configurar**. Clique em cada um: o título da tela é o mesmo nome (nenhuma diz "CRM"), e no celular o cabeçalho de cima também.
- [ ] **Sem abas repetidas:** nenhuma tela do CRM tem a barra *Funil | Follow-up | Lista | Perdidos | Base | Configurar*.
- [ ] **Ver como:** no Funil há **Por etapa | Follow-up | Lista**; cada botão abre a visão, a atual fica escura, e o menu lateral continua em *Funil*. Em Perdidos, Base e Configurar esses botões não aparecem.
- [ ] **Selos:** deixe um lead com retorno atrasado: o número aparece no *Funil* (menu lateral) e no botão *Follow-up*.
- [ ] **Base para conversão:** o nome aparece no menu, no título, no quadro Perdidos (última coluna), na ficha do lead e nos avisos (mande um lead para a Base e leia a mensagem). Em nenhum lugar sobrou "Base de não convertidos".
- [ ] **Ficha do lead:** *← Voltar para o Funil*, e o menu fica em *CRM > Funil*.
- [ ] **Celular:** os três botões *Ver como* cabem na tela e a página não rola de lado.

### E21. Pacientes inativos na Base para conversão
> Antes: `git pull` (ou ZIP) e Ctrl + F5 (versão `ndo-v39`). Não tem SQL.
- [ ] **Atalhos e cartões:** em *CRM > Base para conversão* aparecem **Leads não convertidos · Pacientes inativos · Não contatar**, cada um com a contagem, e um cartão **Pacientes inativos** no alto (ele abre a visão de pacientes).
- [ ] **Quem já estava inativo aparece:** abra *Pacientes inativos*. Todo paciente que está em *Pacientes > Inativos* tem que estar aqui (confira a Ana). Pacientes ativos e administradores **não** aparecem.
- [ ] **Inativar:** abra a ficha de um paciente ativo > *Jornada* > *Tirar da carteira (inativar)* e escolha um motivo. Volte à Base: ele **apareceu**, com o motivo, a data de hoje e o plano. Teste também o motivo **Pausa**: aparece **Recontato em** (a data).
- [ ] **Reativar ou renovar:** reative esse paciente (ou renove o plano). Volte à Base: ele **sumiu** e a contagem diminuiu.
- [ ] **Sem motivo:** um paciente desativado sem motivo aparece como *Sem motivo registrado* e com *Data não registrada*.
- [ ] **WhatsApp e ficha:** o ícone do olho abre a ficha; o ícone de conversa abre o WhatsApp (some se o paciente não tem telefone). Nenhum botão apaga ou muda o paciente.
- [ ] **Autorização:** quem tem a caixinha *Autorizou receber mensagens* marcada no cadastro mostra **autorizou mensagens**; os demais, *autorização não registrada*.
- [ ] **Busca e filtros:** busque por nome, e-mail e telefone; filtre por **Motivo da saída** (inclui *Sem motivo registrado*); troque a ordem. *Limpar filtros* fica na visão de pacientes.
- [ ] **Leads não mudaram:** a visão *Leads não convertidos* e a *Não contatar* funcionam como antes (temperatura, motivo da perda, voltar ao quadro Perdidos, *voltou a conversar*).
- [ ] **Celular:** os três atalhos aparecem inteiros (quebram em linhas), cada paciente é um cartão e a página não rola de lado.

### E21.1. Todo lead perdido já na Base e módulo CRM
> Antes: `git pull` (ou ZIP) e Ctrl + F5 (versão `ndo-v40`). Não tem SQL.
- [ ] **Menu:** o módulo se chama **CRM** (não existe mais *Comercial*) e abre com **Funil · Perdidos · Base para conversão · Configurar**.
- [ ] **Perder um lead:** em *Funil*, marque um lead como **Perdeu** (arrastando ou pela ficha). O aviso diz que ele foi para o quadro Perdidos e **já está na Base para conversão**. Abra a **Base**: ele **já está lá**, com *1º contato · data* (daqui a 15 dias) na coluna *Quadro Perdidos*.
- [ ] **Quadro Perdidos:** o mesmo lead está na coluna de 15 dias. A última coluna agora é **Contatos concluídos**, com o link *Ver na Base para conversão*.
- [ ] **Não contatar:** um lead perdido com *Não contatar* **não** aparece em *Leads não convertidos*; aparece em *Não contatar*.
- [ ] **Encerrar os contatos:** na ficha de um perdido que está no quadro, clique em **Encerrar os contatos**. Ele sai das colunas do quadro, vai para *Contatos concluídos*, e **continua na Base**. O botão de recomeçar (*Voltar para o quadro Perdidos*) aparece só para quem já concluiu.
- [ ] **Último contato:** registre o contato do último prazo (75 dias): o aviso diz que os contatos terminaram e que o lead segue na Base.
- [ ] **Filtro Quadro Perdidos:** na Base, *Ainda no quadro* mostra só quem ainda tem contato a fazer; *Contatos concluídos* mostra só quem terminou; os atalhos e os cartões batem com as listas.
- [ ] **Contato atrasado:** deixe um lead com a data do 1º contato no passado: na Base aparece em vermelho, com "atrasado".
- [ ] **Celular:** cada lead vira um cartão com *Quadro Perdidos*; a página não rola de lado.

### E22. Painéis: Operação e Visão executiva
> Antes: `git pull` (ou ZIP) e Ctrl + F5 (versão `ndo-v42`). Não tem SQL.
- [ ] **Cabeçalho:** *Painel de gestão* com duas entradas, **Operação** e **Visão executiva**, cada uma com a sua descrição; a atual fica na cor da marca; o **?** ao lado de *Painel de gestão* mostra o objetivo do painel.
- [ ] **Operação, topo:** quatro cartões (*cobranças pendentes*, *vencimentos próximos*, *follow-ups pendentes*, *tarefas atrasadas*). Cada número abre a lista certa. O número fica **vermelho** só quando há atraso.
- [ ] **Central de ações:** uma área só, com uma linha por assunto. Cada botão tem o número e o selo **Alta / Média / Baixa**. Clique em *retornos de leads atrasados*: abre o Follow-up.
- [ ] **Concluídas hoje:** conclua uma tarefa da Jornada e registre um contato de lead; o número de *concluídas hoje* sobe (recarregue a página). Passe o mouse (ou toque) no **?** para ver o que entra na soma.
- [ ] **Mais urgentes agora:** a pendência mais antiga vem primeiro; mostra **responsável** e **prazo** ("Atrasada há N dias" em vermelho, "Hoje" em amarelo). Quem não tem responsável aparece como *Sem responsável*. O nome do paciente abre a ficha.
- [ ] **Tudo em dia:** sem nenhuma pendência, a Central mostra "Tudo em dia".
- [ ] **Executiva, período:** acima dos números aparece *Período: dd/mm/aaaa a dd/mm/aaaa · comparado com …*. Troque entre *Últimos 30 dias, Mês atual, Mês passado, Ano atual* e confira que as datas mudam.
- [ ] **Cinco números:** *Pacientes em carteira* (cartão de destaque) · *Vendido* · *Recebido* · *Inadimplência* · *Taxa de renovação*. Todos mostram *Período anterior: …*. A inadimplência fica vermelha quando há parcela em atraso, e o clique abre as parcelas atrasadas.
- [ ] **Vendido x Recebido:** os cartões dizem "Valor contratado nas vendas" e "Dinheiro que entrou"; o gráfico explica o mesmo.
- [ ] **Renovação "Não aplicável":** num período em que nenhum plano venceu (por exemplo, *Mês passado* num sistema novo), o cartão diz **Não aplicável** (e não 0%).
- [ ] **Sem responsável:** é o 1º ponto de atenção, em vermelho; o clique abre os pacientes sem responsável.
- [ ] **Carteira por responsável:** em *Distribuição da carteira*, aba **Responsável**: a soma dos pacientes bate com o total da carteira; *Sem responsável* aparece em vermelho com o link *Ver quem são*.
- [ ] **Novos × Perdidos:** em *Crescimento da carteira*, confira *Novos*, *Perdidos* e *Crescimento líquido* (com "antes: …"). Inative um paciente (com data de saída no período): *Perdidos* sobe 1. Abra *Ver em tabela*: colunas *Novos, Perdidos, Líquido, Em carteira*.
- [ ] **Responsáveis:** a tabela tem *Pacientes ativos, Novos, Consultas, Renovação, Vendido*. A soma do *Vendido* de todas as linhas (com *Sem responsável*) fecha com o cartão *Vendido no período*.
- [ ] **Celular:** a Operação e a Executiva não rolam de lado; a tabela dos responsáveis vira um bloco por pessoa; os selos de prioridade continuam escritos.

### E23. CRM: WhatsApp, DDD, "Mover para…" e contador do menu
> Antes: `git pull` (ou ZIP) e Ctrl + F5 (versão `ndo-v43`). Não tem SQL.
- [ ] **Ficha do lead:** no alto aparece o botão **WhatsApp**; ao clicar, abre outra aba com a conversa daquele número. Num lead **sem telefone** o botão não aparece.
- [ ] **Funil e Follow-up:** cada cartão tem um botão **WhatsApp** (embaixo, ao lado de "Contato há…"). Clicar nele **não** abre a ficha nem move o cartão.
- [ ] **DDD no lead novo:** cadastre um lead com `96201-9901`: aparece o aviso *falta o DDD* e o lead não é salvo. Com `(11) 96201-9901` salva.
- [ ] **DDD na conversão e no paciente:** repita com **Converter em paciente** e com **Novo paciente**. O campo agora diz *WhatsApp (com DDD)*.
- [ ] **Cadastro antigo:** um lead ou paciente que já estava sem DDD continua abrindo e salvando (se você não mexer no telefone). A ficha do lead mostra a etiqueta **sem DDD** e esconde o botão do WhatsApp. Corrija o número em *Editar dados*: o botão aparece.
- [ ] **Importação:** numa planilha de teste, ponha um WhatsApp sem DDD numa linha: na prévia ela aparece como **Erro** ("está sem DDD") e não entra; as linhas certas entram.
- [ ] **"Mover para…" em tela estreita:** abra o Funil numa janela estreita do computador (ou no celular): o seletor **Mover para…** aparece em cada cartão. Em tela larga ele continua escondido (aparece ao clicar no cartão com o teclado).
- [ ] **Contador do menu:** com dois dígitos no Acompanhamento (por exemplo 11), o número fica **em uma linha**, redondo, sem quebrar, no computador e no celular.

### E24. CRM: cobranças em Proposta enviada
> Antes: `git pull` (ou ZIP) e Ctrl + F5 (versão `ndo-v44`). Não tem SQL.
- [ ] **Entrar na etapa:** abra um lead, mude a etapa para **Proposta enviada/Negociação**. O aviso diz *"Sugestão: cobrar o retorno em 1 dia"*. Em **Agendar follow-up** o número já vem 1.
- [ ] **Resultado obrigatório:** em **Registrar contato** o campo se chama *Escolha o resultado…* e não deixa salvar em branco. Em outra etapa (Novo lead, Em Conversa) continua opcional ("Não informado").
- [ ] **Sem resposta:** escolha esse resultado: aparece *"Soma 1 cobrança (1 de 3)…"* e o "Em quantos dias?" vira 3. Salve: o contador do cartão vai para **Cobranças: 1 de 3**.
- [ ] **Enviei informações:** salve: o contador **não muda**.
- [ ] **Conversamos / Pediu para retornar depois:** o título "Próximo retorno" passa a dizer *(obrigatório)*. Tente salvar sem data: o sistema **barra**. Com a data: o contador **volta a 0 de 3**, e as próximas cobranças sugeridas contam a partir dessa data.
- [ ] **Sem interesse agora:** salve: o contador não muda e aparece a faixa *"O último contato foi Sem interesse agora"* com o botão **Marcar como Perdeu**. Registre outro contato e a faixa some.
- [ ] **Hora de decidir:** com **3 Sem resposta** o contador fica vermelho e o lead aparece no filtro **Hora de decidir** do Funil. O lead **continua na etapa**.
- [ ] **30 dias:** em Configurar, deixe *Dias na etapa até decidir* em 30. Um lead que está na etapa há mais de 30 dias fica vermelho (dica *"Há N dias nesta etapa"*).
- [ ] **Configurar › Cobranças da proposta:** os três campos (*"Sem resposta" até decidir*, *Dias das cobranças*, *Dias na etapa até decidir*) salvam; números inválidos são barrados.
- [ ] **Contatos antigos:** um lead com contatos antigos sem Resultado mostra **0 de 3** (esperado).

### E25. Bloco 1: Treino avulso, consultas contratadas e celular enxuto
> Antes: `git pull` (ou ZIP), **importar `database/atualizacao_25_consultas_contratadas.sql` no phpMyAdmin** e Ctrl + F5 (versão `ndo-v45`).
- [ ] **Treino avulso:** em **Planos**, crie um plano com *Jornada do paciente = Treino avulso*. Ao salvar, *Plano com treino* fica marcado e *Consultas incluídas* vira **0**.
- [ ] **Salvar e abrir de novo (Atualização 25.1):** feche o plano e abra de novo: *Jornada do paciente* continua **Treino avulso** (não pode voltar para Premium).
- [ ] **Entrada do avulso:** cadastre um paciente nesse plano. Na aba **Jornada** nascem só: grupo, Welts e **Formulário de treino**. **Não** aparecem 1ª consulta, dieta, dossiê, retorno nem Modo Babá.
- [ ] **Formulário de treino:** na ficha (aba Jornada, Entrada) preencha *Formulário de treino recebido em* com a data de hoje: o formulário fecha e nasce **Treino montado**, com prazo de **2 dias úteis** depois dessa data.
- [ ] **Aprovação:** marque *Treino montado* como feito: aparece **Aprovação do Gabriel** (só do treino). Depois de aprovar, surge *liberar acesso*. Depois de liberar, confirme o acesso e veja que entram o check-in e o contato da semana, e **nunca** consulta, dieta, dossiê ou Modo Babá.
- [ ] **Consultas contratadas no cadastro:** ao escolher o plano, o campo já vem com o padrão dele. Mude para outro número e salve: a **lista** e a **ficha** mostram o **seu** número ("0 de 6").
- [ ] **Campo em branco:** apague o número e salve: vale o padrão do plano.
- [ ] **Número inválido:** tente 99 ou -1: o sistema **barra** com a mensagem.
- [ ] **Mudar o plano depois:** em **Planos**, mude as *Consultas incluídas* de um plano. Quem já está cadastrado **não muda**; o paciente novo pega o número novo.
- [ ] **Ficha:** no painel *Consultas* (aba Acompanhamento) o campo **Consultas contratadas** salva com o botão **Salvar**; a etiqueta *"diferente do padrão do plano"* aparece quando os números diferem.
- [ ] **Renovação:** o formulário de renovar traz **Consultas contratadas** e usa o número digitado para o ciclo novo.
- [ ] **Conversão:** converta um lead em paciente: o campo aparece, com o padrão do plano; a **tela de conferência** mostra o número antes de confirmar.
- [ ] **Celular (390 px ou o Chrome em modo celular):** abra **CRM › Funil** (Lista). Aparecem só os 2 números principais; **Mais números do mês** e **Filtros** abrem e fecham. Repita em **Follow-up**, **Perdidos**, **Base** e numa **ficha de lead** (botões **Mais detalhes do lead** e **Outro dia ou hora**). O **?** ao lado do título mostra a explicação.
- [ ] **Computador:** as mesmas telas continuam **iguais** (sem botões "Mais…").
- [ ] **Onde o celular enxuto aparece:** só nas telas do **CRM** (Lista, Funil, Follow-up, Perdidos, Base e ficha do lead) e só em tela **estreita (menos de 640 px)**. No celular, confira que o navegador **não** está em "Versão para computador". No computador: **F12**, depois **Ctrl + Shift + M** (modo celular), escolha um iPhone e dê **Ctrl + F5**. Pacientes, Jornada e Painel ainda **não** foram enxugados.
- [ ] **Sem o SQL (opcional, só para quem quiser ver o aviso):** antes do import, as telas abrem; o sistema avisa que falta o arquivo `atualizacao_25_consultas_contratadas.sql`.

### E25.4. CRM: voltar para a tela de origem
> Antes: `git pull` (ou ZIP) e Ctrl + F5. Sem SQL.
- [ ] **Funil:** em **CRM › Funil**, abra um lead, registre um contato (resumo + próximo retorno) e salve. A tela **volta para o Funil**, com o aviso "Contato registrado".
- [ ] **Link do alto:** na ficha aberta a partir do Funil, o link diz **← Voltar para o Funil**; a partir do Follow-up, **← Voltar para o Follow-up**; a partir da Lista, **← Voltar para a Lista**.
- [ ] **Lista com busca/filtro:** busque um nome na Lista, abra o lead e registre o contato: a tela volta para a Lista **ainda com a busca**.
- [ ] **Perdidos:** em **CRM › Perdidos**, abra um lead e use **Consegui falar?**: a tela volta para o quadro **Perdidos**.
- [ ] **Agendar retorno:** na ficha, agende um retorno: volta para a tela de onde veio.
- [ ] **Endereço direto:** digite o endereço da ficha no navegador (sem passar por uma lista) e registre o contato: fica na ficha.
- [ ] **Erro no formulário:** deixe o resumo em branco e salve: fica na ficha com a mensagem de erro.

### E25.5. CRM: nome da aba Perdidos
> Antes: `git pull` (ou ZIP) e Ctrl + F5. Sem SQL.
- [ ] **Menu:** em **CRM**, o segundo item agora se chama **Perdidos: retomar** (uma linha só, inclusive quando tem o número vermelho).
- [ ] **Tela:** o título do quadro é **Perdidos: retomar contato**; os prazos e as colunas continuam iguais.
- [ ] **Follow-up:** continua só com leads em aberto (nenhum perdido aparece ali).

### E25.6. Jornada: dieta e treino em sequências separadas
> Antes: `git pull` (ou ZIP) e Ctrl + F5. Sem SQL. Use pacientes **novos** para testar.
- [ ] **Premium com treino:** cadastre um paciente e registre a 1ª consulta na ficha. Na Entrada nascem **Montar a dieta** (prazo: 1 dia útil) e **Montar o treino** (prazo: 2 dias úteis). Nenhum título antigo ("Plano montado", "Treino montado", "Liberar o plano") aparece.
- [ ] **Treino:** conclua *Montar o treino*: abre **Liberar o treino e avisar no grupo** (não abre aprovação). Conclua: abre **Confirmar o acesso ao treino (D+1)**.
- [ ] **Dieta:** conclua *Montar a dieta*: abre **Aprovar a dieta** (aba Aprovação da Jornada pede para aprovar a **dieta**). Aprove: abre **Liberar a dieta e avisar no grupo**. Conclua: abre **Confirmar o acesso à dieta (D+1)**.
- [ ] **Uma sequência não espera a outra:** faça a dieta inteira e deixe o treino; o paciente continua em **Entrada em andamento** até o acesso ao treino ser confirmado.
- [ ] **Atraso:** deixe uma etapa passar do prazo; na aba **Entrada** da Jornada o paciente aparece com atrasadas e com o nome da etapa onde parou.
- [ ] **Treino avulso:** plano do tipo Treino avulso; informe o dia do formulário de treino. Nascem só **Montar o treino**, **Liberar o treino e avisar no grupo** e **Confirmar o acesso ao treino (D+1)**. **Nenhuma** aprovação, consulta, dieta, dossiê ou Modo Babá. Depois de liberar, entram o check-in e o contato da sexta.
- [ ] **Sem treino:** Premium sem treino tem só a sequência da dieta (nada de tarefa de treino).
- [ ] **Ajustes:** em *Jornada › Ajustes* não há mais o botão de aprovação do treino.

### F. Celular e aparência
- [ ] Nenhuma tela tem rolagem horizontal; botões grandes o bastante para o polegar; barra inferior (Início, Feed, Treino, Ranking, Loja) sempre visível.
- [ ] O painel admin no celular abre o menu pelo botão ☰ (gaveta lateral).
- [ ] Visual claro: fundo off-white, cartões brancos arredondados e **um bloco preto de destaque por tela** (na Início é o das sequências). Menu inferior em pílula preta. O corte diagonal da logo aparece no botão principal, no cantinho do bloco preto e nos dias da semana. Cores só aparecem para status (verde/amarelo/vermelho).
- [ ] No Chrome do celular (HTTPS/localhost): menu ⋮ → **Adicionar à tela inicial** e abrir como app.
- [ ] Desligar o Wi-Fi e abrir o app → aparece a tela "Sem conexão" (não quebra).

### G. Verificações técnicas rápidas (para o desenvolvedor)
- [ ] `http://localhost/nodaysoffclub/config/config.php`, `/database/schema.sql`, `/app/routes.php` e `/storage/` devem dar **403/404**.
- [ ] No navegador, abrir uma imagem de perfil em janela anônima (sem login) → bloqueado.
- [ ] Trocar para `'debug' => false` em `config/config.php` → erros não mostram detalhes na tela.

> **Como foi testado aqui:** o código passou por uma bateria automática de **3386 verificações** (login,
> primeiro acesso, pontos, limites diários, ranking, loja, moderação, admin, planos e valores,
> perfil esportivo, lista de pacientes (status, ordenação, filtros, consultas, responsáveis), importação por planilha (modelo, prévia, duplicados, erros, "Paciente desde", arquivos quebrados, acesso dos importados, lote de 500), painel gerencial (períodos, cartões, gráficos, carteira, crescimento, equipe e alertas conferidos contra um cálculo independente), aniversários (janelas, 29/02, autorização, mensagem editável, privacidade), cadastro com sexo, CPF (dígitos, duplicado), Instagram e endereço (Brasil e exterior), importação v4 e gráfico por sexo (conferido contra cálculo independente), ficha em abas (cada coisa na aba certa, cada botão volta para a aba certa, privacidade) e menu em grupos, tela Pacientes nova (indicadores conferidos contra o Painel e o banco, atalhos e contagens, "Em atraso", busca por CPF e WhatsApp, paginação, lote, tabela sem valores, parâmetros estranhos na URL, cores e frase do painel), Painel mais limpo (Operação primeiro, cartões de tarefa conferidos contra o banco, pontos de atenção iguais aos alertas, quatro números iguais ao Insights, rótulos do gráfico sem sobreposição, abas da carteira, endereços antigos, venda cancelada saindo do Vendido), CRM / Leads (cadastro e validações, duplicados por e-mail, telefone em qualquer formato, Instagram e paciente, linha do tempo que só ganha linhas, próximo retorno, "Não contatar" e autorização, filtros e indicadores conferidos contra o banco, origens e etapas editáveis, exclusão LGPD, auditoria, acesso só do administrador, escape de HTML), CRM Follow-up 09.4 (colunas por prazo conferidas contra o banco, reagendar com data/tipo/responsável preservados, tarefas de reativação, limite de 40 por coluna, alertas do Painel e do menu, mensagens de WhatsApp por tipo de retorno), CRM evoluído 09.2 (indicadores comerciais conferidos contra cálculo independente, atribuição em lote, estados do follow-up, ficha, perdidos e cadência de reativação 20/30/45 com datas, reabrir, conversão em paciente com resumo antes de gravar, duplicidade, vínculo com paciente existente, venda e parcelas no Financeiro, transação única, reenvio sem duplicar, moedas, segurança e escape de HTML), Jornada do paciente 11 (tarefas por tipo de plano com prazos conferidos contra datas calculadas à parte, só nascer perto do prazo, respostas de renovação e suas validações, ciclo novo ao renovar, Vencido × Inativo × Desativado, saída com motivo e pausa, voltar renovando ou pela edição, bloqueio do app ao inativar, "anterior ao sistema", ajustes e nomes dos responsáveis, linha do tempo que só cresce, alertas do Painel e do menu conferidos contra o banco, exclusão LGPD, segurança e CSRF; mais um teste no Chrome, computador e celular), Jornada do paciente 12 (Entrada para paciente novo, voltou e aberta à mão, cadeia de tarefas com prazos em dias úteis conferidos contra um cálculo independente, fechamento e reabertura sozinhos conforme a consulta e o formulário, Escalável, plano com treino, passar uma, várias e todas as tarefas de uma pessoa, plantão, atletas ligado e desligado, atrasos por pessoa no Painel, renomear e desativar Responsável, Novo paciente e conversão de lead, import ausente simulado, exclusão LGPD, segurança e CSRF; mais um teste no Chrome, computador e celular), Jornada 12.1 (ficha só leitura × edição, renovar por plano, mês bônus sem Financeiro, consultas presencial/online, retorno sugerido com "Adiar para…" um a um e em lote, "Consulta atrasada" só para a equipe, aprovação do Gabriel com pedido de ajuste para plano e dieta, contato de renovação em todos os planos, tarefas antigas escondidas, banco sem o SQL 12.1 simulado, segurança e CSRF; também conferida no Chrome, computador e celular), financeiro (cadastro com pagamento, cartão automático em dia útil, taxas e líquido, Pix para cobrar, comprovantes, cancelamento, moedas, recebíveis), privacidade dos valores e das provas, segurança e CSRF),
> rodando com o PHP 8 e uma cópia do banco em SQLite. O **import real no MySQL do XAMPP não pôde
> ser executado nesse ambiente** — por isso o passo 4/5 da instalação (e, para quem já tinha o banco, os
> arquivos `atualizacao_01_planos.sql`, `atualizacao_02_atletas.sql`, `atualizacao_03_financeiro.sql`, `atualizacao_04_financeiro_v2.sql`, `atualizacao_05_pacientes.sql`, `atualizacao_06_importacao.sql`, `atualizacao_07_painel.sql`, `atualizacao_08_aniversarios.sql`, `atualizacao_08b_cadastro.sql`, `atualizacao_09_crm.sql`, `atualizacao_09_2_crm.sql`, `atualizacao_11_jornada.sql`, `atualizacao_12_entrada.sql`, `atualizacao_12_1_ajustes.sql`, `atualizacao_12_2_aprovacoes.sql`, `atualizacao_14_contas_a_pagar.sql`, `atualizacao_15_atletas.sql` e `atualizacao_16_crm_simples.sql`; as Atualizações 13, 13.1, 13.2, 14.1, 15.1 e 15.2 não têm SQL) é o primeiro teste a fazer.
> Se o phpMyAdmin acusar algum erro, copie a mensagem e me envie que eu corrijo.
> **Atualização 19 (painel mais limpo):** testada no **Chrome de verdade** sobre uma cópia do banco em SQLite: **103 verificações novas, 0 falhas** (menu e ficha sem o app, endereços do app fechados, cadastro sem senha, os 12 CPFs de teste conferidos pela própria regra do sistema (6 deles criando paciente de verdade pelo cadastro) e CPF repetido/inválido recusados, Entrada recolhida, "?" abrindo e fechando por clique, clique fora e Esc, 4 abas da Jornada e endereços antigos, plantão recolhido, chave em Configurações ligando e desligando, celular de 390 px com a explicação dentro da tela), **mais 118 aberturas de tela** com o app ligado e desligado (sem erro de PHP nem de console) e a repetição dos testes da Atualização 18 (**120 verificações, 0 falhas**). Não tem SQL, então não há import no MariaDB para conferir.
> **Atualização 25 (Bloco 1: Treino avulso, consultas contratadas e celular enxuto):** testada no **Chrome de verdade** sobre uma cópia do banco em SQLite: **140 verificações novas, 0 falhas** (a partir da 25.1, com o banco de teste em **modo rigoroso**, que recusa texto maior que a coluna, como o MariaDB; valor em R$ escondido quando não há login; plano Treino avulso salvo com consultas 0 e treino ligado; Entrada do avulso só com grupo, welts, treino, aprovação e acesso, sem consulta, formulário, dieta, dossiê nem retorno; número contratado em branco, digitado, inválido (99, 77), padrão do plano mudando sem afetar quem já existe; lista, filtros e ficha usando o número do paciente; campo rápido da ficha; renovação e conversão do lead (com a tela de conferência); plano trocado pelo JavaScript sem apagar o que foi digitado; celular de 390 px e computador de 1440 px conferidos em Lista, Funil, Follow-up, Perdidos, Base e ficha (computador sem mudança); e o sistema abrindo sem erro **com a coluna nova apagada**, avisando do SQL), **mais a repetição dos testes anteriores** (18: 108 + 13 + 7; 19: 103 + 118; 20: 201; 21: 73; 21.1: 46; 22: 89; 23 e 24: 0 falhas; 85 aberturas de tela, com a única falha esperada de `importar/problemas.csv`). Três testes antigos foram ajustados: o do título das telas (agora ignora o botão **?**) e dois que usavam um telefone que já pertence a um paciente de exemplo. **Não passei por um MariaDB de verdade:** o SQL novo (`ADD COLUMN IF NOT EXISTS` e um `UPDATE` com `JOIN`) só foi testado em SQLite equivalente.
> **Atualização 24 (cobranças em Proposta enviada):** testada no **Chrome de verdade** sobre uma cópia do banco em SQLite: **86 verificações novas, 0 falhas** (padrões e validação da tela Configurar; Resultado obrigatório no navegador e no servidor; só "Sem resposta" soma; "Enviei informações" e "Sem interesse agora" não mexem; "Conversamos" e "Pediu para retornar" zeram, exigem a data e guardam a data combinada; prazos 1, 3 e 7 contados da proposta e depois da data combinada; "hora de decidir" por 3 sem resposta e por 31 dias na etapa (29 dias não), com o limite configurável; filtro do Funil, Lista, Follow-up e ficha concordando; mudar de etapa zera; contato antigo sem resultado não conta; outras etapas inalteradas; Mover pelo cartão avisa a sugestão; telas sem erro do PHP), **mais a repetição dos testes anteriores** (18: 108 + 13 + 7; 19: 103 + 118; 20: 199; 21: 73; 21.1: 46; 22: 89; 23: 101; 85 aberturas de tela, com a única falha esperada de `importar/problemas.csv`). **Não passei por um MariaDB de verdade**, mas não há SQL novo: as consultas novas usam só comandos que o sistema já usa. Não tem SQL.

> **Atualização 23 (CRM: acertos da lista do Gabriel):** testada no **Chrome de verdade** sobre uma cópia do banco em SQLite: **101 verificações novas, 0 falhas** (a regra do DDD conferida em 18 formatos de telefone, incluindo `+55` sem DDD e número de fora do Brasil; lead novo, lead antigo sem DDD, lead "Não contatar" e lead só com e-mail; botão do WhatsApp na ficha e nos cartões do Funil e do Follow-up com o link certo; conversão, cadastro e edição de paciente; importação com uma linha barrada; "Mover para…" em 390, 768, 960 e 1440 px; contador do menu com três fontes largas, sem quebrar nem estourar a largura; console limpo), **mais a repetição dos testes anteriores** (18: 108 + 13 + 7; 19: 103 + 118; 20: 199; 21: 73; 21.1: 46; 22: 89; 85 aberturas de tela, com a única falha esperada de `importar/problemas.csv`). **Não passei por um MariaDB de verdade**, mas não há SQL novo. Não tem SQL.

> **Atualização 22 (painéis Operação e Visão executiva):** testada no **Chrome de verdade** sobre uma cópia do banco em SQLite com dados de exemplo: **89 verificações novas, 0 falhas** (cabeçalho com as duas entradas e o **?** do objetivo; os 4 números da Operação batem com o banco; prioridades Alta/Média/Baixa em ordem; urgentes em ordem de prazo, com responsável e nome da tarefa; concluídas hoje; HTML escapado; Executiva abre limpa nos 4 períodos × 3 gráficos; cinco números, período com datas e valor anterior; inadimplência, vendido e recebido conferidos com o banco; Novos × Perdidos × Líquido; carteira por responsável soma o total; vendido e novos por responsável batem e a soma fecha com o cartão; "Não aplicável"; sem rolagem lateral no celular; sem aviso do PHP), **mais a repetição dos testes anteriores** (Atualização 18: 108 + 13 + 7; 19: 103 + 118; 20: 199; 21: 73; 21.1: 46; 85 aberturas de tela, com a única falha esperada de `importar/problemas.csv`). Também conferido com banco vazio. **Não passei por um MariaDB de verdade**, mas não há SQL novo: as consultas novas usam só comandos que o sistema já usa. Não tem SQL.
> **Atualização 21.1 (todo lead perdido na Base + módulo CRM):** testada no **Chrome de verdade** sobre uma cópia do banco em SQLite: **46 verificações novas, 0 falhas** (menu CRM sem "Comercial"; lead que acabou de perder já na Base com o 1º contato daqui a 15 dias; Não contatar fora; coluna e filtro *Quadro Perdidos*; coluna *Contatos concluídos* no quadro; *Encerrar os contatos* mantém na Base; último contato; avisos e ficha; celular sem rolagem lateral; sem erro de console), **mais a repetição dos testes anteriores** (Atualização 18: 108 + 13 + 7, com 9 verificações novas sobre a Base; Atualização 19: 103 + 118; Atualização 20: 199; Atualização 21: 73; 85 aberturas de tela, com a única falha esperada de `importar/problemas.csv`). Dois testes antigos foram atualizados porque o módulo mudou de nome e a Base passou a incluir os leads ainda no quadro. Não tem SQL.
> **Atualização 21 (pacientes inativos na Base para conversão):** testada no **Chrome de verdade** sobre uma cópia do banco em SQLite: **73 verificações novas, 0 falhas** (paciente ativo e administrador inativo não aparecem; inativar pela ficha com os motivos *Preço* e *Pausa* faz o paciente aparecer com motivo, observação, data, plano e recontato; conta desativada sem motivo; WhatsApp só com telefone; autorização de mensagens; busca por nome, e-mail e telefone, com `%` sem virar curinga; filtro de motivo, ordem e paginação com 27 pacientes; reativar e **renovar** o plano tiram o paciente da Base; as visões *Leads não convertidos* e *Não contatar* seguem iguais; contagens dos atalhos; sem erro de console), **mais a repetição dos testes anteriores** (Atualização 18: 99 + 13 + 7; Atualização 19: 103 + 118; Atualização 20: 199; 85 aberturas de tela, com a única falha esperada de `importar/problemas.csv`). Não tem SQL.
> **Atualização 20.1 (Comercial sem menu repetido):** testada no **Chrome de verdade** sobre uma cópia do banco em SQLite: **199 verificações no teste do menu (0 falhas)**, entre elas as novas (menu do Comercial com 4 itens, título de cada tela igual ao do menu, nenhuma barra de abas, botões *Ver como* só no Funil e cada um marcando a visão certa, ficha do lead em *Comercial > Funil*, cabeçalho do celular, 390 px sem rolagem lateral, sem o texto "Base de não convertidos" nas telas), **mais a repetição dos testes anteriores** (Atualização 18: 99 + 13 + 7; Atualização 19: 103 + 118; 85 aberturas de tela, com a única falha esperada de `importar/problemas.csv`). Dois testes antigos foram atualizados porque o selo e as abas do CRM mudaram para o menu lateral. Não tem SQL.
> **Atualização 20 (menu em módulos):** testada no **Chrome de verdade** sobre uma cópia do banco em SQLite: **160 verificações novas, 0 falhas** (7 módulos, 26 endereços abrindo o módulo e a tela certos, fichas de paciente em *Pacientes*, todas as 15 telas alcançáveis pelo menu, números somados com o módulo fechado e por tela com ele aberto, setas alinhadas, abrir um módulo fecha o outro, celular de 390 px, App ligado e desligado, console limpo), **mais a repetição dos testes das Atualizações 19 e 18** (menu antigo trocado no teste: 103 + 118 + 120 verificações, 0 falhas; a única falha esperada continua sendo `importar/problemas.csv` sem erros para baixar). Não tem SQL, então não há import no MariaDB para conferir.
> **Atualização 18 (Perdidos e Base):** testada no **Chrome de verdade** (arrastar e soltar, janelinhas, teclado Esc e celular de 390 px) sobre uma cópia do banco em SQLite: **120 verificações, 0 falhas**: perder pela janelinha (cancelar, sem motivo, pelo seletor, lead "Não contatar"), o prazo de **15 dias depois do último contato feito** nos 5 passos até a Base, "Consegui falar / Não consegui" com observação e temperatura gravadas na linha do tempo, arrastar só para a coluna seguinte, atrasado e hoje com os selos conferidos contra o banco, Base (filtros, "Não contatar" de fora), **Voltou a conversar** (Em Conversa, hoje, Recuperados), mandar para a Base e voltar, Follow-up só com leads em aberto, dados do modelo antigo, prazos da Configuração, proteções (CSRF, contato fora de hora, perder duas vezes) e console sem avisos de CSP; mais a abertura de **43 telas do painel** sem erro de PHP. O SQL 18 foi rodado **duas vezes** numa cópia (SQLite, para confirmar que pode importar de novo sem estragar nada). **O import real no MySQL/MariaDB do XAMPP não pôde ser feito aqui**: se o phpMyAdmin mostrar algum erro ao importar o `atualizacao_18_perdidos.sql`, mande um print.
> **Atualização 17 (estilos e modo escuro):** além da bateria, uma conferência no Chrome tirou **79 prints de todas as telas antes e depois** de tirar os `style=""` (só mudaram pixels por causa do relógio e de 1 px na barra de planos), testou a chave Automático/Claro/Escuro (memória, troca ao vivo, painel claro com celular escuro) e mediu o contraste de **todo texto** do app do paciente nos dois temas (0 abaixo do mínimo). O navegador **barra** de verdade um `style=""` injetado, e o aviso (toast) feito por JavaScript continua funcionando.
> **Atualização 16 (CRM mais simples):** o SQL novo foi **executado de verdade numa cópia do banco com as etapas antigas** (SQLite, com o texto do arquivo traduzido; o import real no MariaDB não roda aqui): renomeia as etapas, move os leads, registra cada mudança na linha do tempo, programa o follow-up de quem já tinha perdido, não mexe em cadência personalizada e **rodar duas vezes não muda nada**. Mesmo assim, **se o phpMyAdmin acusar erro ao importar `atualizacao_16_crm_simples.sql`, me mande um print da mensagem**.
> **Atualização 15 (Atletas):** a tabela nova (`athlete_weeks`) também foi conferida contra a lista de palavras reservadas do MySQL/MariaDB, e as contas de datas (segunda-feira da semana, prazo da quinta, virada de ano) têm **25 conferências próprias**. Como o import real no MariaDB do XAMPP não roda aqui, **se o phpMyAdmin acusar erro ao importar `atualizacao_15_atletas.sql`, me mande um print da mensagem**.
> **Atualização 14 (Contas a pagar):** além da bateria acima, o motor de datas e as regras de permissão têm **430 conferências próprias**, e o SQL novo foi conferido contra a lista de palavras reservadas do MySQL/MariaDB (uma coluna chamada `sensitive` quase foi, e só o MySQL reclamaria; foi renomeada para `restricted`). Mesmo assim, como o import real no MariaDB do XAMPP não roda aqui, **se o phpMyAdmin acusar erro ao importar `atualizacao_14_contas_a_pagar.sql`, me mande um print da mensagem**.

---

## 5. Regras de pontos iniciais (editáveis no painel)

| Ação | Pontos | Limite por dia |
|---|---|---|
| Check-in diário | 5 | 1 |
| Treino concluído | 20 | 1 |
| Publicar no feed | 10 | 3 |
| Comentar | 3 | 5 |
| Curtir | 1 | 10 |
| Sequência de 7 dias | 30 | — |
| Sequência de 30 dias | 150 | — |
| Sequência de 100 dias | 500 | — |
| Renovação | 100 | — |
| Indicação que virou paciente | 200 | lançada pelo admin |

**Níveis** (pontos acumulados na vida, nunca rebaixam): Bronze · Prata 500 · Ouro 1.500 · Black 4.000
(configurável). **Ranking** = pontos ganhos dentro do mês; **saldo da loja** = tudo que ganhou − o que gastou.

---

## 6. Mapa para as próximas fases

| Do documento do projeto | Situação |
|---|---|
| Fase 1 — login, perfil, renovação, dieta, treino, feed + moderação, pontos/extrato, ranking mensal, loja manual, admin básico, PWA | ✅ **Neste MVP** |
| Extras da Fase 1 — painel de risco de renovação, streak, check-in de 10 s, níveis, bônus de renovação, mural fixado, evolução de peso | ✅ **Neste MVP** |
| Planos (Trimestral/Semestral/Anual), valores só para o admin, previsão de renovações em R$, faixa de alerta de renovação para o paciente | ✅ **Neste MVP** (atualização 01) |
| Perfil esportivo (atletas): modalidades, assessoria, próximas provas, filtros no painel, edição pelo paciente | ✅ **Neste MVP** (atualização 02) |
| Financeiro: moedas (R$, US$, €), pagamentos parcelados, agenda de recebíveis, "Recebi", atrasadas, reajuste de plano só na renovação | ✅ **Neste MVP** (atualização 03) |
| Financeiro v2: pagamento no cadastro do paciente, vendido × já caiu × falta cair, cartão automático em dia útil, taxa por bandeira com valor líquido, Pix para cobrar (WhatsApp + comprovante), cancelar parcela | ✅ **Neste MVP** (atualização 04) |
| Pacientes v2: status Ativo/Inativo, vencimento, consultas presenciais com cota por plano, responsável (modo babá), ordenação por coluna, filtros e atribuição em lote | ✅ **Neste MVP** (atualização 05) |
| Importação de pacientes por planilha: modelo oficial em Excel, prévia antes de salvar, duplicados, erros, paciente importado sem acesso até liberar | ✅ **Neste MVP** (atualização 06) |
| **Painel gerencial**: visão executiva (financeiro, carteira, crescimento, equipe, alertas), períodos com comparação, "Paciente desde" | ✅ **Neste MVP** (atualização 07) |
| **CRM / Comercial — 09.1 Leads**: cadastro rápido, lista com busca e filtros, ficha com linha do tempo imutável, próximo retorno, temperatura, "Não contatar" e autorização (LGPD), origens e etapas editáveis, WhatsApp com mensagem pronta | ✅ **Neste MVP** (atualização 09.1) |
| **CRM — 09.2 evolução**: indicadores comerciais (convertidos, taxa de conversão, receita potencial e contratada), controle de responsáveis, follow-up com estados visuais e tarefa por pessoa, ficha completa, **Reativação** de perdidos (cadência de 20 dias, só com autorização) e **conversão em paciente** ligada a Pacientes, Planos e Financeiro, com checagem de duplicidade e confirmação do plano | ✅ **Neste MVP** (atualização 09.2) |
| **CRM — 09.3 Funil em quadro (Kanban)**: colunas por etapa com os mesmos leads da Lista, arrastar para mudar de etapa (ou "Mover para…" no celular), faixa Finalizar para converter/perder, filtros iguais aos da Lista, abas Quadro · Lista · Reativação · Configurar e tela inicial escolhida em Configurar | ✅ **Neste MVP** (atualização 09.3) |
| **CRM — 09.4 Follow-up**: aba com os mesmos leads em colunas por prazo do retorno (Atrasados, Hoje, Amanhã, 7 dias, Depois, Sem retorno), reagendar arrastando para Hoje/Amanhã ou pelo seletor, tarefas de reativação com etiqueta, faixa de alerta no Painel, selo no menu e mensagem de WhatsApp por tipo de retorno; o "Quadro" passou a se chamar **Funil** | ✅ **Neste MVP** (atualização 09.4) |
| **Jornada do paciente, parte 1 (Atualização 11)**: tarefas geradas sozinhas pelo plano e pelo vencimento (dossiê, última consulta, contato de renovação, sair do grupo), resposta de renovação, **Vencido × Inativo** com motivo e pausa, ficha com linha do tempo, Painel e menu com alerta | ✅ **Neste MVP** (atualização 11) |
| **Jornada do paciente, parte 2 (Atualização 12)**: **Entrada** só de paciente novo (grupo, Welts, 1ª consulta, plano/treino/dieta, liberar e confirmar o acesso), plano com treino, responsável flexível (passar uma, várias ou todas as tarefas, plantão opcional) e atraso visível por pessoa | ✅ **Neste MVP** (atualização 12) |
| **Jornada, 12.1 (ajustes do Gabriel)**: ficha só leitura × edição, "Paciente desde", renovar escolhendo o plano, **mês bônus**, consultas presencial/online com **retorno** ajustável ("Adiar para…"), **aprovação do Gabriel** (plano e dieta), contato de renovação 15 dias antes para todos os planos | ✅ **Neste MVP** (atualização 12.1) |
| **Jornada, 12.2 (aprovações do Gabriel)**: pedidos de aprovação para **treino**, **dossiê** e **valor da renovação** (além de plano e dieta), com interruptores em Ajustes, **Pedir ajuste** que devolve para quem fez, nova aprovação se a etapa for refeita, "ninguém aprova o que ele mesmo fez" e proposta de valor que vira a sugestão do Renovar | ✅ **Neste MVP** (atualização 12.2) |
| **Jornada, parte 3 (Atualização 13)**: **Modo Babá** de entrada (terça e sexta, 8 contatos em 4 semanas), **check-in** quinzenal de sábado às 9h (mensal no Escalável), **contato da sexta** nas semanas sem check-in, **mensagem de aniversário** como tarefa e **escalonamento** de quem não responde (4 dias Suporte, 7 dias a equipe às quintas, 14 dias Gabriel); usa o mesmo jeito flexível de responsável; **quem renova não passa pelo Modo Babá**; **sem SQL** | ✅ **Neste MVP** (atualização 13) |
| **Jornada, 13.1 (ajustes depois do teste)**: Escalável com contato na sexta, check-in quinzenal e reavaliação com fotos a cada 30 dias; calendário dos 8 contatos do Modo Babá na aba e na ficha; **sem SQL** | ✅ **Neste MVP** (atualização 13.1) |
| **Jornada, 13.2 (sem nomes fixos)**: assistentes e estagiários **sem nome por padrão** (a tarefa aparece para a equipe toda; o manual da equipe define quem faz o quê), botão "Salvar e deixar sem nome fixo" e contatos do atleta como os dos outros pacientes; **sem SQL** *(o treino dos atletas, que nasceu aqui, mudou para a Atualização 15)* | ✅ **Neste MVP** (atualização 13.2) |
| **Contas a pagar (Atualização 14)**: contas fixas que repetem todo mês, avulsas, equipe/PJs (categoria restrita) e impostos; "Paguei" com comprovante, desfazer, cancelar; faixa no Painel e selo no menu; só administrador | ✅ **Neste MVP** (atualização 14; precisa importar o SQL) |
| **Atletas (Atualização 15)**: envio semanal do treino e do plano de prova de cada atleta (montar, aprovação do Gabriel, enviar, quem já recebeu semana a semana); faixa no Painel e selo no menu; só administrador; saiu da Jornada | ✅ **Neste MVP** (atualização 15; precisa importar o SQL) |
| **Pacientes: indicadores modernos (Atualização 15.1)**: 4 cartões (carteira por plano, entraram no mês, renovação próxima em 30 dias com 3 faixas clicáveis, taxa de renovação do mês); o faturamento fica só no Financeiro | ✅ **Neste MVP** (atualização 15.1; sem SQL) |
| **Jornada com 5 abas e barra limpa em Pacientes (Atualização 15.2)**: saíram as abas Renovações e Vencidos; Pacientes ganhou abas Todos/Ativos/Inativos, busca e um botão Filtros fechado, com etiquetas dos filtros ligados; cartão "Saíram no mês" | ✅ **Neste MVP** (atualização 15.2; sem SQL) |
| **Estilos organizados e modo escuro (Atualização 17)**: nenhum `style=""` no HTML (CSP sem `'unsafe-inline'`), classes de medida `u-...` no `app.css` e **modo escuro no app do paciente** (Perfil > Aparência: Automático, Claro ou Escuro; painel da equipe segue claro) | ✅ **Neste MVP** (atualização 17; sem SQL). Primeiro passo da Fase 1 do plano de reformulação; falta o modo escuro no painel, o login por pessoa (Atualização 10), 2FA e a auditoria WCAG |
| **Perdidos e Base de não convertidos (Atualização 18)**: perder com 1 clique (janelinha só com o motivo), aba **Perdidos** (contatos aos 15, 30, 45, 60 e 75 dias, cada um com "consegui falar?", observação e temperatura), aba **Base** (lista de quem não converteu, com filtros, para campanhas futuras), **Voltou a conversar** e fim do follow-up infinito; **tem SQL** | ✅ **Neste MVP** (atualização 18) |
| **Exportar a Base para campanha** (planilha, com cuidado de LGPD) | ⏭️ Quando for fazer a primeira campanha |
| **CRM mais simples (Atualização 16)**: cadastro só com nome, WhatsApp e origem; sem canal, modalidade, plano, responsável e WhatsApp pronto; cores da temperatura (azul, verde, vermelho); funil **Novo lead → Em Conversa → Proposta enviada/Negociação (contador de cobranças) → Ganhou ou Perdeu**; follow-up infinito de quem Perdeu (15, 30, 45 e depois a cada 45 dias) | ✅ **Neste MVP** (atualização 16; precisa importar o SQL) |
| **Consultas mais claras na ficha (Atualização 14.1)**: "x de y" passa a dizer "feitas", cartão "É hoje" com **Registrar como realizada** e formulário geral recolhido | ✅ **Neste MVP** (atualização 14.1; sem SQL) |
| Jornada, **13.3**: **Modo Babá excepcional** (paciente que precisa de mais atenção, com contatos extras escolhidos pela equipe) | ⏭️ Próxima rodada (Atualização 13.3) |
| **Botão SOS** no app (o que o paciente faz, quem recebe, meta de resposta e aviso de que não é emergência; precisa do paciente com acesso ao app) | ⏭️ Peça à parte, a definir com o Gabriel |
| CRM 09.5 Bloco Comercial no Painel e filtros dos indicadores por período, origem, responsável e modalidade | ⏭️ Próxima rodada (atualização 09, por etapas) |
| **Equipe e perfis** (Atualização 10): login próprio para cada pessoa, perfil Secretaria × Administrador, "Conferência do mês", revisão de segurança. **Obrigatório antes de usar leads reais** | ⏭️ Logo depois do CRM |
| **Aniversários**: data de nascimento, aniversariantes do dia/semana/mês, botão de WhatsApp com mensagem pronta e editável, caixinha de autorização | ✅ **Neste MVP** (atualização 08) |
| **Cadastro completo**: sexo (gráfico por sexo na carteira), CPF para recibo/nota fiscal, Instagram, endereço completo, filtro "Cadastro incompleto"; telas de Planos/Responsáveis/Modalidades mais limpas | ✅ **Neste MVP** (atualização 08.1) |
| **Ficha do paciente em abas** (Resumo, Plano e financeiro, Acompanhamento, App do paciente) e **menu lateral em grupos** (Dia a dia, Cadastros, App do paciente, Sistema) | ✅ **Neste MVP** (atualização 08.2) |
| **Pacientes: tela nova** (indicadores, busca e filtros compactos, atalhos com contagem, tabela enxuta, ações com ícone, paginação) e **cores da logo** no painel admin | ✅ **Neste MVP** (atualização 08.3) |
| **Painel mais limpo**: Operação abre primeiro (4 cartões de tarefa) e Visão executiva enxuta (pontos de atenção no topo, 4 números, um gráfico principal, carteira por abas, paleta única) | ✅ **Neste MVP** (atualização 08.4) |
| **Aniversário automático** por e-mail e WhatsApp (precisa de hospedagem, serviço de e-mail, API oficial do WhatsApp, autorização do paciente e revisão jurídica) | ⏭️ Depois da hospedagem |
| Estagiárias com **login próprio** (cada uma vê só os pacientes dela, sem valores), mensagem de ação por faixa de vencimento (15/30 dias), acompanhamento da renovação | ⏭️ Próxima rodada (pede revisão de segurança) |
| Financeiro, próximos passos: **notificação push** da cobrança do dia, taxa de renovação, previsão por mês, acompanhamento da renovação (conversei / vai renovar / não vai), marcador "cobrado em", mensagem de cobrança editável, importação de **renovações/histórico** por planilha | ⏭️ Próxima rodada |
| Contagem regressiva da prova no Início do paciente, temas do dia por modalidade, ranking por modalidade | ⏭️ Próxima rodada (dados já estão no banco) |
| Fase 2 — notificações push, medalhas/conquistas, desafios mensais, cupons de parceiros, fotos de evolução (privadas), indicação com link | ⏭️ Tabelas e serviços já preparados (`Points::award`, `point_rules`, `audit_log`); falta construir as telas |
| Fase 3 — Laravel + Filament, relatórios, integrações (WhatsApp automático, pagamento) | ⏭️ Estrutura pronta para migrar (seção 2) |

**Limitações conhecidas do MVP:** sem push; sem medalhas/cupons/desafios; fotos de evolução corporal
ficaram de fora de propósito (dado de saúde sensível — só entra após revisão de segurança/LGPD);
envio de e-mail/recuperação de senha automática não existe (o Gabriel gera senha provisória no painel).

---

## 7. Git — lembretes de commit

Ainda não é repositório? Na pasta do projeto: `git init`. O `.gitignore` já protege
`config/config.php`, uploads, logs e bancos locais.

```
git add .
git commit -m "MVP No Days Off Club: base PHP + MySQL"
```

Sugestão: **um commit a cada etapa que funcionar** (ex.: "instalação ok", "ajuste de regras de pontos",
"nova tela X"). **Nunca** envie para o GitHub: `config/config.php`, `.env`, dados reais de pacientes,
fotos, PDFs de dieta ou backups do banco.

---

## 8. Quando for para a internet (hospedagem)

- Use **HTTPS** (obrigatório para PWA e para proteger senhas).
- Em `config/config.php`: `'debug' => false`, usuário de banco **próprio** (não `root`) com senha forte.
- Troque a senha do admin e **apague** `demo_data.sql` / os pacientes `*.teste@exemplo.com`.
- Aponte o domínio para a pasta do projeto; os arquivos em `app/`, `config/`, `database/` e `storage/`
  já estão bloqueados pelo `.htaccess`, mas o ideal é mantê-los **fora** da pasta pública quando a
  hospedagem permitir.
- Faça **backup diário do banco** e da pasta `storage/`.

## 9. LGPD e cuidados com dados de saúde

- Peso, medidas, dieta e fotos são **dados pessoais sensíveis**: ficam privados por padrão e o app
  só exibe ao próprio paciente e à equipe.
- O **Termo de Consentimento** (`/termos`) é um **modelo**: precisa de revisão de profissional jurídico
  antes do uso com pacientes reais. Mudou o texto? Suba a versão em *Admin → Configurações* para
  todos aceitarem de novo.
- O paciente pode pedir exclusão: *Admin → Paciente → Excluir paciente e dados* apaga tudo dele (inclusive pagamentos e parcelas).
- Durante o desenvolvimento e o piloto interno use **somente pacientes fictícios**.
- **Antes de abrir para pacientes reais**, peça uma revisão de segurança ao desenvolvedor da equipe.

---

## 10. Créditos de fontes

Archivo Black e DM Sans (licença SIL OFL — textos em `assets/fonts/`), embutidas localmente: o app não
faz nenhuma requisição externa.
