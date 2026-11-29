-- =====================================================================
-- LIMPAR MASSA DE TESTE - PASSO 1 de 2: PRÉVIA (não apaga NADA)
--
-- Mostra o que o PASSO 2 (limpar_teste_2_apagar.sql) vai apagar e o que vai ficar.
-- Como usar: phpMyAdmin > banco nodaysoffclub > aba SQL > cole TUDO isto > Executar.
-- (Não use "Importar" aqui: a Importar não mostra a linha de resultado.)
--
-- 1) Na linha "SET @manter_id", troque o e-mail pelo do paciente que deve FICAR.
--    Padrão: ana.teste@exemplo.com (paciente de exemplo que já vem nos dados de teste).
-- 2) Leia a linha de resultado (role para o lado, se precisar):
--      paciente_que_fica ........ tem que aparecer o nome dele. Se aparecer "NÃO ENCONTRADO",
--                                 o e-mail está errado e o PASSO 2 NÃO apagaria nada.
--      pacientes_a_apagar ....... quantos pacientes vão embora.
--      pagamentos_a_apagar, consultas_a_apagar, tarefas_jornada_a_apagar ... o que vai junto com eles.
--      admins_que_ficam, leads_que_ficam ... NÃO são mexidos.
-- 3) Se aparecer erro "Table ... doesn't exist", é porque aquela atualização de banco
--    ainda não foi importada: apague aquela linha do SELECT e rode de novo.
-- =====================================================================
USE nodaysoffclub;
SET NAMES utf8mb4;

SET @manter_id = (SELECT id FROM nodaysoffclub.users WHERE role = 'patient' AND email = 'ana.teste@exemplo.com' LIMIT 1);

SELECT
  IFNULL((SELECT CONCAT(name, ' (', email, ')') FROM nodaysoffclub.users WHERE id = @manter_id),
         'NÃO ENCONTRADO - confira o e-mail na linha SET @manter_id') AS paciente_que_fica,
  (SELECT COUNT(*) FROM nodaysoffclub.users WHERE role = 'patient' AND @manter_id IS NOT NULL AND id <> @manter_id) AS pacientes_a_apagar,
  (SELECT COUNT(*) FROM nodaysoffclub.payments WHERE @manter_id IS NOT NULL AND user_id <> @manter_id) AS pagamentos_a_apagar,
  (SELECT COUNT(*) FROM nodaysoffclub.consultations WHERE @manter_id IS NOT NULL AND user_id <> @manter_id) AS consultas_a_apagar,
  (SELECT COUNT(*) FROM nodaysoffclub.journey_tasks WHERE @manter_id IS NOT NULL AND user_id <> @manter_id) AS tarefas_jornada_a_apagar,
  (SELECT COUNT(*) FROM nodaysoffclub.users WHERE role = 'admin') AS admins_que_ficam,
  (SELECT COUNT(*) FROM nodaysoffclub.leads) AS leads_que_ficam;
