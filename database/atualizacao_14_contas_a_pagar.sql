-- =====================================================================
-- ATUALIZAÇÃO 14: Contas a pagar (contas fixas, avulsas, equipe/PJs e impostos)
-- Para quem JÁ tem o sistema instalado. NÃO apaga nenhum dado e não mexe em nenhuma tabela que já existe:
-- só cria 3 tabelas novas (categorias, repetições e contas) e 4 categorias iniciais.
-- Como usar: phpMyAdmin > clique no banco "nodaysoffclub" (menu da esquerda)
--            > aba "Importar" > escolha este arquivo > Executar. Faça isso ANTES de abrir o sistema.
-- Pode rodar mais de uma vez sem problema (o XAMPP usa MariaDB, que aceita "IF NOT EXISTS").
-- Os nomes das tabelas já levam "nodaysoffclub." na frente.
-- Instalação nova (sem banco ainda)? Ignore este arquivo: o schema.sql já tem tudo.
-- Ordem das atualizações de banco: ... 12 > 12.1 > 12.2 > 14 (esta). As Atualizações 13, 13.1 e 13.2 não têm SQL.
-- =====================================================================
USE nodaysoffclub;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS nodaysoffclub.expense_categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(60) NOT NULL,
  restricted TINYINT(1) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_expcat_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nodaysoffclub.bill_series (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  description VARCHAR(120) NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  payee VARCHAR(120) NULL,
  amount DECIMAL(10,2) NOT NULL,
  day_of_month TINYINT UNSIGNED NOT NULL,
  start_on DATE NOT NULL,
  months SMALLINT UNSIGNED NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  notes VARCHAR(300) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_series_active (active),
  CONSTRAINT fk_series_cat FOREIGN KEY (category_id) REFERENCES nodaysoffclub.expense_categories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nodaysoffclub.bills (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  description VARCHAR(120) NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  payee VARCHAR(120) NULL,
  amount DECIMAL(10,2) NOT NULL,
  due_on DATE NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  paid_on DATE NULL,
  paid_amount DECIMAL(10,2) NULL,
  proof_file VARCHAR(48) NULL,
  notes VARCHAR(300) NULL,
  series_id INT UNSIGNED NULL,
  seq SMALLINT UNSIGNED NULL,
  created_by INT UNSIGNED NULL,
  paid_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_bills_status_due (status, due_on),
  KEY idx_bills_cat (category_id),
  UNIQUE KEY uq_bills_series_seq (series_id, seq),
  CONSTRAINT fk_bills_cat FOREIGN KEY (category_id) REFERENCES nodaysoffclub.expense_categories (id),
  CONSTRAINT fk_bills_series FOREIGN KEY (series_id) REFERENCES nodaysoffclub.bill_series (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categorias iniciais ("INSERT IGNORE" não repete se você rodar de novo). Dá para renomear e criar outras na própria tela.
-- "Equipe e PJs" já nasce como sensível: só quem tiver permissão verá (hoje, só o administrador).
INSERT IGNORE INTO nodaysoffclub.expense_categories (name, restricted, active, sort_order) VALUES
  ('Contas fixas', 0, 1, 1),
  ('Fornecedores e compras avulsas', 0, 1, 2),
  ('Equipe e PJs', 1, 1, 3),
  ('Impostos e contador', 0, 1, 4);
