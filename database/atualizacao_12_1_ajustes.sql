-- =====================================================================
-- ATUALIZAÇÃO 12.1: ajustes pedidos pelo Gabriel (consultas, mês bônus, prazo ajustável, aprovação)
-- Para quem JÁ tem o sistema instalado. NÃO apaga nenhum dado.
-- Como usar: phpMyAdmin > clique no banco "nodaysoffclub" (menu da esquerda)
--            > aba "Importar" > escolha este arquivo > Executar. Faça isso ANTES de abrir o sistema.
-- Pode rodar mais de uma vez sem problema (o XAMPP usa MariaDB, que aceita "IF NOT EXISTS").
-- Os nomes das tabelas já levam "nodaysoffclub." na frente.
-- Instalação nova (sem banco ainda)? Ignore este arquivo: o schema.sql já tem tudo.
-- Ordem das atualizações de banco: ... 09.2 > 11 > 12 > 12.1 (esta). Precisa do arquivo 12 já importado.
-- =====================================================================
USE nodaysoffclub;
SET NAMES utf8mb4;

-- 1) Consultas: tipo (presencial ou online). As que já existem ficam como presencial.
ALTER TABLE nodaysoffclub.consultations ADD COLUMN IF NOT EXISTS kind VARCHAR(10) NOT NULL DEFAULT 'presencial' AFTER held_on;

-- 2) Prazo ajustável: quando a equipe adia uma tarefa ("Adiar para..."), o sistema respeita essa data
--    e não volta sozinho para a data calculada.
ALTER TABLE nodaysoffclub.journey_tasks ADD COLUMN IF NOT EXISTS due_manual TINYINT(1) NOT NULL DEFAULT 0 AFTER due_on;

-- 3) Mês bônus: dias dados ao paciente sem renovar (sem financeiro, sem ciclo novo).
CREATE TABLE IF NOT EXISTS nodaysoffclub.bonus_months (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  previous_date DATE NULL,
  new_date DATE NOT NULL,
  days_added INT NOT NULL,
  note VARCHAR(160) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_bonus_user (user_id),
  CONSTRAINT fk_bonus_user FOREIGN KEY (user_id) REFERENCES nodaysoffclub.users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Conferência: deve listar 3 linhas (2 colunas novas e a tabela nova)
SELECT table_name AS tabela, column_name AS coluna_nova
  FROM information_schema.columns
 WHERE table_schema = 'nodaysoffclub'
   AND ((table_name = 'consultations' AND column_name = 'kind')
     OR (table_name = 'journey_tasks' AND column_name = 'due_manual')
     OR (table_name = 'bonus_months' AND column_name = 'id'))
 ORDER BY table_name, column_name;
