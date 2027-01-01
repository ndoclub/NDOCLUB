-- =====================================================================
-- ATUALIZAÇÃO 25 (Bloco 1): consultas CONTRATADAS por paciente
-- Para quem JÁ tem o sistema instalado. NÃO apaga nada. O que faz:
--   1) cria a coluna users.consultations_contracted (quantas consultas este paciente contratou);
--   2) copia para cada paciente a quantidade que o plano dele tem HOJE. Depois disso, mudar o padrão do plano
--      (em Planos) NÃO muda quem já está cadastrado: só vale para cadastros e renovações novos.
-- Como usar: phpMyAdmin > clique no banco "nodaysoffclub" (menu da esquerda)
--            > aba "Importar" > escolha este arquivo > Executar. Faça isso ANTES de abrir o sistema.
-- Pode rodar mais de uma vez sem problema (o passo 2 só preenche quem ainda está em branco).
-- Instalação nova (sem banco ainda)? Ignore este arquivo: o schema.sql já tem tudo.
-- Ordem das atualizações de banco: ... 16 > 18 > 25 (esta). As Atualizações 19 a 24 não têm SQL.
-- =====================================================================
USE nodaysoffclub;
SET NAMES utf8mb4;

-- 1) a coluna nova
ALTER TABLE nodaysoffclub.users ADD COLUMN IF NOT EXISTS consultations_contracted TINYINT UNSIGNED NULL AFTER plan_id;

-- 2) cada paciente guarda a quantidade do plano que ele tem hoje (só onde ainda está em branco)
UPDATE nodaysoffclub.users u
  JOIN nodaysoffclub.plans p ON p.id = u.plan_id
   SET u.consultations_contracted = p.consultations_included
 WHERE u.role = 'patient' AND u.consultations_contracted IS NULL AND p.consultations_included IS NOT NULL;
