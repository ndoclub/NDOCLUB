-- =====================================================================
-- ATUALIZAÇÃO 18: quadro "Perdidos" (contatos aos 15, 30, 45, 60 e 75 dias) + Base de não convertidos
-- Para quem JÁ tem o sistema instalado. NÃO apaga nenhum lead nem nenhum histórico. O que faz:
--   1) a cadência padrão dos Perdidos passa de 15, 30, 45 para 15, 30, 45, 60, 75 dias (só se você nunca tinha mudado);
--   2) apaga a configuração "repetir a cada N dias" (o follow-up infinito acabou: depois do último contato o lead vai para a Base);
--   3) quem já tinha passado por todos os contatos (5 ou mais) vai para a Base de não convertidos;
--   4) quem tinha o follow-up parado à mão também conta como Base (o sistema já os tratava como "parados").
-- Como usar: phpMyAdmin > clique no banco "nodaysoffclub" (menu da esquerda)
--            > aba "Importar" > escolha este arquivo > Executar. Faça isso ANTES de abrir o sistema.
-- Pode rodar mais de uma vez sem problema.
-- Instalação nova (sem banco ainda)? Ignore este arquivo: o schema.sql já tem tudo.
-- Ordem das atualizações de banco: ... 12 > 12.1 > 12.2 > 14 > 15 > 16 > 18 (esta). As Atualizações 13, 13.1, 13.2, 14.1, 15.1, 15.2 e 17 não têm SQL.
-- =====================================================================
USE nodaysoffclub;
SET NAMES utf8mb4;

-- 1) cadência padrão: 15, 30, 45, 60 e 75 (só troca se ainda estava no valor de fábrica anterior)
UPDATE nodaysoffclub.settings SET svalue = '15,30,45,60,75' WHERE skey = 'lead_recovery_days' AND svalue = '15,30,45';

-- 2) o follow-up infinito acabou: some a configuração "depois, a cada N dias"
DELETE FROM nodaysoffclub.settings WHERE skey = 'lead_recovery_repeat';

-- 3) quem já fez 5 contatos ou mais no modelo antigo vai para a Base (sem próximo retorno)
UPDATE nodaysoffclub.leads
   SET recovery_status = 'done', next_on = NULL, next_type = NULL, next_responsible_id = NULL
 WHERE status = 'lost' AND do_not_contact = 0 AND recovery_step >= 5
   AND (recovery_status IS NULL OR recovery_status <> 'done');

-- 4) quem já estava com o follow-up parado (recovery_status = 'done') continua na Base: nada a fazer, o sistema já usa esse mesmo valor.
--    Só garantimos que ninguém da Base fique com data de retorno sobrando.
UPDATE nodaysoffclub.leads
   SET next_on = NULL, next_type = NULL
 WHERE status = 'lost' AND recovery_status = 'done' AND next_on IS NOT NULL;
