-- =====================================================================
-- ATUALIZAÇÃO 12.2: aprovações do Gabriel (treino, dossiê e valor da renovação)
-- Para quem JÁ tem o sistema instalado. NÃO apaga nenhum dado.
-- Como usar: phpMyAdmin > clique no banco "nodaysoffclub" (menu da esquerda)
--            > aba "Importar" > escolha este arquivo > Executar. Faça isso ANTES de abrir o sistema.
-- Pode rodar mais de uma vez sem problema (o XAMPP usa MariaDB, que aceita "IF NOT EXISTS").
-- Os nomes das tabelas já levam "nodaysoffclub." na frente.
-- Instalação nova (sem banco ainda)? Ignore este arquivo: o schema.sql já tem tudo.
-- Ordem das atualizações de banco: ... 11 > 12 > 12.1 > 12.2 (esta). Precisa do arquivo 12 já importado.
-- Só o "valor da renovação" precisa destas colunas; treino e dossiê funcionam sem este arquivo.
-- =====================================================================
USE nodaysoffclub;
SET NAMES utf8mb4;

-- Proposta de valor da renovação (por ciclo): valor, situação (waiting, adjust, approved), recado do Gabriel,
-- quem propôs e as datas do pedido e da decisão.
ALTER TABLE nodaysoffclub.journey_cycles ADD COLUMN IF NOT EXISTS value_proposed DECIMAL(10,2) NULL AFTER form_on;
ALTER TABLE nodaysoffclub.journey_cycles ADD COLUMN IF NOT EXISTS value_state VARCHAR(10) NULL AFTER value_proposed;
ALTER TABLE nodaysoffclub.journey_cycles ADD COLUMN IF NOT EXISTS value_note VARCHAR(200) NULL AFTER value_state;
ALTER TABLE nodaysoffclub.journey_cycles ADD COLUMN IF NOT EXISTS value_by VARCHAR(60) NULL AFTER value_note;
ALTER TABLE nodaysoffclub.journey_cycles ADD COLUMN IF NOT EXISTS value_asked_on DATE NULL AFTER value_by;
ALTER TABLE nodaysoffclub.journey_cycles ADD COLUMN IF NOT EXISTS value_decided_on DATE NULL AFTER value_asked_on;

-- Conferência: deve listar 6 linhas (as 6 colunas novas)
SELECT table_name AS tabela, column_name AS coluna_nova
  FROM information_schema.columns
 WHERE table_schema = 'nodaysoffclub'
   AND table_name = 'journey_cycles'
   AND column_name IN ('value_proposed', 'value_state', 'value_note', 'value_by', 'value_asked_on', 'value_decided_on')
 ORDER BY column_name;
