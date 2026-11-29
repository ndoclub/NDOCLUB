-- =====================================================================
-- LIMPAR MASSA DE TESTE - PASSO 2 de 2: APAGAR
--
-- APAGA TODOS os pacientes, MENOS UM, e tudo que é deles: dados do cadastro, plano e pagamentos,
-- parcelas, consultas, Jornada (tarefas, ciclos e linha do tempo), pontos, check-ins, treinos,
-- dieta, medidas, posts, comentários, curtidas e resgates.
--
-- NÃO MEXE em: administradores (o seu login continua), CRM (leads, etapas, origens, conversões),
-- Planos, Responsáveis, Modalidades, Taxas do cartão, Loja, Regras de pontos e Configurações.
-- (Lead que já virou paciente continua no CRM como "Convertido", só perde o vínculo com a ficha.)
--
-- ATENÇÃO: NÃO TEM DESFAZER. Antes de rodar:
--   1) Faça o PASSO 1 (limpar_teste_1_previa.sql) e confira o resultado.
--   2) Faça um BACKUP: phpMyAdmin > banco nodaysoffclub > aba Exportar > Executar (guarde o arquivo .sql).
--
-- Como usar: phpMyAdmin > banco nodaysoffclub > aba Importar > escolha este arquivo > Executar.
-- Na linha "SET @manter_id" abaixo, o e-mail tem que ser o MESMO que você usou no PASSO 1.
-- Segurança: se o e-mail não existir, @manter_id fica vazio e NADA é apagado.
-- =====================================================================
USE nodaysoffclub;
SET NAMES utf8mb4;

-- Quem FICA (troque o e-mail, se precisar):
SET @manter_id = (SELECT id FROM nodaysoffclub.users WHERE role = 'patient' AND email = 'ana.teste@exemplo.com' LIMIT 1);

-- Denúncias do feed que apontam para posts/comentários que vão sumir (não têm vínculo automático).
DELETE FROM nodaysoffclub.reports
 WHERE @manter_id IS NOT NULL AND target_type = 'post'
   AND target_id IN (SELECT id FROM nodaysoffclub.posts
                      WHERE user_id IN (SELECT id FROM nodaysoffclub.users WHERE role = 'patient' AND id <> @manter_id));
DELETE FROM nodaysoffclub.reports
 WHERE @manter_id IS NOT NULL AND target_type = 'comment'
   AND target_id IN (SELECT id FROM nodaysoffclub.comments
                      WHERE user_id IN (SELECT id FROM nodaysoffclub.users WHERE role = 'patient' AND id <> @manter_id));

-- Resgates da loja desses pacientes.
DELETE FROM nodaysoffclub.redemptions
 WHERE @manter_id IS NOT NULL
   AND user_id IN (SELECT id FROM nodaysoffclub.users WHERE role = 'patient' AND id <> @manter_id);

-- Os pacientes. O banco apaga sozinho o resto que é deles (pagamentos, parcelas, consultas, Jornada,
-- pontos, check-ins, treinos, dieta, medidas, posts, comentários, curtidas, perfil esportivo...).
DELETE FROM nodaysoffclub.users
 WHERE role = 'patient' AND @manter_id IS NOT NULL AND id <> @manter_id;

-- ---------------------------------------------------------------------
-- OPCIONAIS (tire os dois traços do começo das linhas para usar):
--
-- a) Desativar os responsáveis fictícios "Estagiária 1/2/3 (teste)" (e soltar o paciente deles):
-- UPDATE nodaysoffclub.users SET responsible_id = NULL
--  WHERE responsible_id IN (SELECT id FROM nodaysoffclub.responsibles WHERE name LIKE 'Estagiária % (teste)');
-- UPDATE nodaysoffclub.responsibles SET active = 0 WHERE name LIKE 'Estagiária % (teste)';
--
-- b) Zerar a Auditoria (o histórico de quem fez o quê; tem nome dos pacientes de teste):
-- DELETE FROM nodaysoffclub.audit_log;
--
-- c) Zerar o registro de tentativas de login:
-- DELETE FROM nodaysoffclub.login_attempts;
-- ---------------------------------------------------------------------
