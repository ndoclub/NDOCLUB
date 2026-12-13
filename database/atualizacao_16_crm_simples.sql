-- =====================================================================
-- ATUALIZAÇÃO 16: CRM mais simples (funil novo + follow-up infinito de quem Perdeu + contador de cobranças)
-- Para quem JÁ tem o sistema instalado. NÃO apaga nenhum lead nem nenhum histórico. O que faz:
--   1) cria 1 coluna nova nas etapas do funil (chase = "conta cobranças");
--   2) renomeia as etapas: Primeiro contato > Em Conversa · Proposta enviada > Proposta enviada/Negociação · Convertido > Ganhou · Perdido > Perdeu;
--   3) leads que estavam em Qualificação ou Engajamento passam para Em Conversa, e os de Negociação para Proposta enviada/Negociação
--      (cada mudança fica registrada na linha do tempo do lead, como "sistema"); as etapas antigas ficam desativadas (não são apagadas);
--   4) quem já estava como Perdeu e ainda não tem retorno marcado entra no follow-up infinito (1ª tentativa 15 dias depois da perda, ou hoje se já passou);
--   5) a cadência padrão passa de 20, 30, 45 para 15, 30, 45 dias (só se você nunca tinha mudado).
-- Como usar: phpMyAdmin > clique no banco "nodaysoffclub" (menu da esquerda)
--            > aba "Importar" > escolha este arquivo > Executar. Faça isso ANTES de abrir o sistema.
-- Pode rodar mais de uma vez sem problema (o XAMPP usa MariaDB, que aceita "IF NOT EXISTS").
-- Instalação nova (sem banco ainda)? Ignore este arquivo: o schema.sql já tem tudo.
-- Ordem das atualizações de banco: ... 12 > 12.1 > 12.2 > 14 > 15 > 16 (esta). As Atualizações 13, 13.1, 13.2, 14.1, 15.1 e 15.2 não têm SQL.
-- =====================================================================
USE nodaysoffclub;
SET NAMES utf8mb4;

-- 1) coluna nova: a etapa que mostra o contador "Cobranças: N de 3"
ALTER TABLE nodaysoffclub.lead_stages ADD COLUMN IF NOT EXISTS chase TINYINT(1) NOT NULL DEFAULT 0;

-- 2) registra na linha do tempo a mudança dos leads em aberto (ANTES de mexer nas etapas)
INSERT INTO nodaysoffclub.lead_events (lead_id, kind, happened_at, by_user_id, summary, from_value, to_value, source, created_at)
SELECT l.id, 'stage', NOW(), NULL, 'Etapas do funil simplificadas (Atualização 16)', st.name, 'Em Conversa', 'sistema', NOW()
  FROM nodaysoffclub.leads l
  JOIN nodaysoffclub.lead_stages st ON st.id = l.stage_id
 WHERE l.status = 'open' AND st.kind = 'open' AND st.name IN ('Qualificação', 'Engajamento');

INSERT INTO nodaysoffclub.lead_events (lead_id, kind, happened_at, by_user_id, summary, from_value, to_value, source, created_at)
SELECT l.id, 'stage', NOW(), NULL, 'Etapas do funil simplificadas (Atualização 16)', st.name, 'Proposta enviada/Negociação', 'sistema', NOW()
  FROM nodaysoffclub.leads l
  JOIN nodaysoffclub.lead_stages st ON st.id = l.stage_id
 WHERE l.status = 'open' AND st.kind = 'open' AND st.name = 'Negociação';

-- 3) renomeia as etapas que continuam (só se o nome novo ainda não existir)
UPDATE nodaysoffclub.lead_stages SET name = 'Em Conversa'
 WHERE name = 'Primeiro contato' AND kind = 'open'
   AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM nodaysoffclub.lead_stages WHERE name = 'Em Conversa') x);
UPDATE nodaysoffclub.lead_stages SET name = 'Proposta enviada/Negociação', chase = 1
 WHERE name = 'Proposta enviada' AND kind = 'open'
   AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM nodaysoffclub.lead_stages WHERE name = 'Proposta enviada/Negociação') x);
UPDATE nodaysoffclub.lead_stages SET chase = 1 WHERE name = 'Proposta enviada/Negociação' AND kind = 'open';
UPDATE nodaysoffclub.lead_stages SET name = 'Ganhou'
 WHERE name = 'Convertido' AND kind = 'won'
   AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM nodaysoffclub.lead_stages WHERE name = 'Ganhou') x);
UPDATE nodaysoffclub.lead_stages SET name = 'Perdeu'
 WHERE name = 'Perdido' AND kind = 'lost'
   AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM nodaysoffclub.lead_stages WHERE name = 'Perdeu') x);

-- 4) move os leads em aberto das etapas que saem (só se a etapa de destino existir)
UPDATE nodaysoffclub.leads
   SET stage_id = (SELECT id FROM (SELECT id FROM nodaysoffclub.lead_stages WHERE name = 'Em Conversa' LIMIT 1) d)
 WHERE status = 'open'
   AND stage_id IN (SELECT id FROM (SELECT id FROM nodaysoffclub.lead_stages WHERE name IN ('Qualificação', 'Engajamento') AND kind = 'open') s)
   AND EXISTS (SELECT 1 FROM (SELECT id FROM nodaysoffclub.lead_stages WHERE name = 'Em Conversa') e);
UPDATE nodaysoffclub.leads
   SET stage_id = (SELECT id FROM (SELECT id FROM nodaysoffclub.lead_stages WHERE name = 'Proposta enviada/Negociação' LIMIT 1) d)
 WHERE status = 'open'
   AND stage_id IN (SELECT id FROM (SELECT id FROM nodaysoffclub.lead_stages WHERE name = 'Negociação' AND kind = 'open') s)
   AND EXISTS (SELECT 1 FROM (SELECT id FROM nodaysoffclub.lead_stages WHERE name = 'Proposta enviada/Negociação') e);

-- 5) desativa (não apaga) as etapas que saem do funil; quem quiser pode reativar em CRM > Configurar
UPDATE nodaysoffclub.lead_stages SET active = 0
 WHERE kind = 'open' AND name IN ('Qualificação', 'Engajamento', 'Negociação')
   AND NOT EXISTS (SELECT 1 FROM (SELECT l.id FROM nodaysoffclub.leads l JOIN nodaysoffclub.lead_stages s2 ON s2.id = l.stage_id
                                   WHERE l.status = 'open' AND s2.name IN ('Qualificação', 'Engajamento', 'Negociação')) x);

-- 6) quem já estava como Perdeu entra no follow-up infinito (menos "Não contatar" e quem já foi parado à mão)
UPDATE nodaysoffclub.leads
   SET recovery_status = 'pending', recovery_step = 0,
       next_on = GREATEST(DATE_ADD(DATE(COALESCE(lost_at, NOW())), INTERVAL 15 DAY), CURDATE()),
       next_type = 'followup', next_responsible_id = NULL
 WHERE status = 'lost' AND do_not_contact = 0 AND next_on IS NULL
   AND (recovery_status IS NULL OR recovery_status <> 'done');

-- 7) cadência padrão: 15, 30, 45 (só troca se ainda estava no valor antigo de fábrica)
UPDATE nodaysoffclub.settings SET svalue = '15,30,45' WHERE skey = 'lead_recovery_days' AND svalue = '20,30,45';
