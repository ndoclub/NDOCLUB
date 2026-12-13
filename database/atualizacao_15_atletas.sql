-- =====================================================================
-- ATUALIZAÇÃO 15: Atletas (envio semanal do treino e do plano de prova, com aprovação do Gabriel)
-- Para quem JÁ tem o sistema instalado. NÃO apaga nenhum dado e não mexe em nenhuma tabela que já existe:
-- só cria 1 tabela nova (athlete_weeks: um registro por atleta por semana).
-- Como usar: phpMyAdmin > clique no banco "nodaysoffclub" (menu da esquerda)
--            > aba "Importar" > escolha este arquivo > Executar. Faça isso ANTES de abrir o sistema.
-- Pode rodar mais de uma vez sem problema (o XAMPP usa MariaDB, que aceita "IF NOT EXISTS").
-- O nome da tabela e da chave já leva "nodaysoffclub." na frente.
-- Instalação nova (sem banco ainda)? Ignore este arquivo: o schema.sql já tem tudo.
-- Ordem das atualizações de banco: ... 12 > 12.1 > 12.2 > 14 > 15 (esta). As Atualizações 13, 13.1, 13.2 e 14.1 não têm SQL.
-- =====================================================================
USE nodaysoffclub;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS nodaysoffclub.athlete_weeks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  week_start DATE NOT NULL,
  kind VARCHAR(10) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  note VARCHAR(200) NULL,
  adjust_note VARCHAR(200) NULL,
  built_on DATE NULL,
  built_by VARCHAR(80) NULL,
  approved_on DATE NULL,
  approved_by INT UNSIGNED NULL,
  sent_on DATE NULL,
  sent_by VARCHAR(80) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_athweek_user_week (user_id, week_start),
  KEY idx_athweek_status (status, week_start),
  CONSTRAINT fk_athweek_user FOREIGN KEY (user_id) REFERENCES nodaysoffclub.users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
