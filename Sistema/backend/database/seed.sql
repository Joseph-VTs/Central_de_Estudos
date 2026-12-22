-- =====================================================================
-- SISTEMA DE PORTARIA / CONDOMÍNIO - DADOS DE TESTE (seed.sql)
-- Compatível com MySQL 8+ e MariaDB 10.4+ (XAMPP / phpMyAdmin)
-- =====================================================================

USE sistema_portaria;

-- ---------------------------------------------------------------------
-- 1. CONDOMÍNIO
-- ---------------------------------------------------------------------
INSERT INTO condominios (id, nome, cnpj, ativo) VALUES
(1, 'Residencial Jardim das Araucárias', '12.345.678/0001-90', 1);

-- ---------------------------------------------------------------------
-- 2. RUAS (Nomes únicos dentro do condomínio)
-- ---------------------------------------------------------------------
INSERT INTO ruas (id, condominio_id, nome, ativo) VALUES
(1, 1, 'Rua das Palmeiras', 1),
(2, 1, 'Rua dos Ipês', 1),
(3, 1, 'Avenida Central', 1);

-- ---------------------------------------------------------------------
-- 3. TERRENOS (Bloco + Lote únicos; casa pode repetir em ruas diferentes)
-- ---------------------------------------------------------------------
INSERT INTO terrenos (id, condominio_id, rua_id, bloco, numero_lote, possui_casa, numero_casa, observacao, ativo) VALUES
(1, 1, 1, 'A', '1', 1, '10', 'Casa térrea de esquina', 1),
(2, 1, 1, 'A', '2', 1, '12', 'Sobrado', 1),
(3, 1, 2, 'B', '1', 1, '10', 'Mesmo nº de casa (10), mas em outra rua', 1),
(4, 1, 2, 'B', '2', 0, NULL, 'Terreno sem casa construída', 1),
(5, 1, 3, 'A', '33', 1, '105', 'Casa próxima ao salão de festas', 1);

-- ---------------------------------------------------------------------
-- 4. PESSOAS (Moradores, visitantes, prestador e funcionários)
-- ---------------------------------------------------------------------
INSERT INTO pessoas (id, condominio_id, nome_completo, tipo_documento, numero_documento, telefone, email, bloqueado) VALUES
(1, 1, 'Carlos Eduardo Silva', 'CPF', '11122233344', '51999990001', 'carlos.silva@exemplo.com', 0),
(2, 1, 'Mariana Oliveira Souza', 'CPF', '22233344455', '51999990002', 'mariana.souza@exemplo.com', 0),
(3, 1, 'Lucas Oliveira Souza', 'RG', '1098765432', '51999990003', NULL, 0),
(4, 1, 'João Pedro Santos', 'CNH', '01234567890', '51999990004', 'joao.porteiro@exemplo.com', 0),
(5, 1, 'Ana Paula Ferreira', 'CPF', '33344455566', '51999990005', 'ana.adm@exemplo.com', 0),
(6, 1, 'Roberto Almeida', 'CPF', '44455566677', '51999990006', 'roberto.sindico@exemplo.com', 0),
(7, 1, 'Marcos Vinicius Costa', 'CNH', '09876543211', '51999990007', NULL, 0),
(8, 1, 'Fernanda Lima', 'CPF', '55566677788', '51999990008', NULL, 0);

-- ---------------------------------------------------------------------
-- 5. APELIDOS (Para identificação de entregas/encomendas)
-- ---------------------------------------------------------------------
INSERT INTO pessoa_apelidos (pessoa_id, apelido, transportadora) VALUES
(1, 'Cadu Silva', 'Shopee'),
(1, 'Carlos E.', 'Mercado Livre'),
(2, 'Mari Souza', 'Amazon');

-- ---------------------------------------------------------------------
-- 6. USUÁRIOS DO SISTEMA
--    Atenção: senha_hash abaixo é apenas um placeholder de teste para '123456'
--    (bcrypt fictício para testes iniciais; gere com password_hash() no PHP)
-- ---------------------------------------------------------------------
INSERT INTO usuarios (id, condominio_id, pessoa_id, nome_usuario, login, senha_hash, perfil, eh_porteiro, criado_por_id, ativo) VALUES
(1, NULL, NULL, 'DEV Master', 'dev@portaria.local', '$2y$10$abcdefghijklmnopqrstuv1234567890123456789012345678901', 'DEV', 0, NULL, 1),
(2, 1, 6, 'Roberto (Síndico)', 'sindico@araucarias.local', '$2y$10$abcdefghijklmnopqrstuv1234567890123456789012345678901', 'SINDICO', 0, 1, 1),
(3, 1, 5, 'Ana (Porteira ADM)', 'ana.adm@araucarias.local', '$2y$10$abcdefghijklmnopqrstuv1234567890123456789012345678901', 'ADM', 1, 2, 1),
(4, 1, 4, 'João (Porteiro Default)', 'joao.port@araucarias.local', '$2y$10$abcdefghijklmnopqrstuv1234567890123456789012345678901', 'DEFAULT', 1, 2, 1),
(5, 1, 1, 'Carlos Silva', 'carlos.morador@araucarias.local', '$2y$10$abcdefghijklmnopqrstuv1234567890123456789012345678901', 'MORADOR', 0, 2, 1),
(6, 1, 2, 'Mariana Souza', 'mariana.moradora@araucarias.local', '$2y$10$abcdefghijklmnopqrstuv1234567890123456789012345678901', 'MORADOR', 0, 2, 1);

-- ---------------------------------------------------------------------
-- 7. MANDATO DO SÍNDICO ATUAL
-- ---------------------------------------------------------------------
INSERT INTO mandatos_sindico (condominio_id, usuario_id, data_inicio, data_fim, ativo) VALUES
(1, 2, '2026-01-01', NULL, 1);

-- ---------------------------------------------------------------------
-- 8. VÍNCULOS PESSOA <-> TERRENO (Proprietário, Inquilino, Parentesco)
-- ---------------------------------------------------------------------
INSERT INTO morador_terreno_vinculos (pessoa_id, terreno_id, tipo_vinculo, data_inicio, data_fim, ativo) VALUES
(1, 1, 'PROPRIETARIO', '2024-03-10', NULL, 1),
(1, 4, 'PROPRIETARIO', '2025-07-01', NULL, 1), -- Mesmo proprietário com 2º terreno (sem casa)
(2, 3, 'INQUILINO', '2026-02-01', NULL, 1),
(3, 3, 'PARENTESCO', '2026-02-01', NULL, 1);

-- ---------------------------------------------------------------------
-- 9. VEÍCULOS (Antiga e Mercosul)
-- ---------------------------------------------------------------------
INSERT INTO veiculos (id, condominio_id, placa, tipo_placa, modelo, cor, ano, origem_dados, bloqueado) VALUES
(1, 1, 'ABC1D23', 'MERCOSUL', 'Onix Plus LT', 'Prata', 2024, 'MANUAL', 0),
(2, 1, 'IXY4567', 'ANTIGA', 'Corolla XEi', 'Preto', 2018, 'MANUAL', 0),
(3, 1, 'BRA2E19', 'MERCOSUL', 'Strada Endurance', 'Branco', 2023, 'MANUAL', 0);

-- ---------------------------------------------------------------------
-- 10. VÍNCULOS PESSOA <-> VEÍCULO
-- ---------------------------------------------------------------------
INSERT INTO pessoa_veiculo_vinculos (pessoa_id, veiculo_id, data_inicio, data_fim, ativo) VALUES
(1, 1, '2024-03-10', NULL, 1),
(2, 2, '2026-02-01', NULL, 1),
(7, 3, '2026-10-01', NULL, 1);

-- ---------------------------------------------------------------------
-- 11. LIBERAÇÃO PRÉVIA (Visitante com link)
-- ---------------------------------------------------------------------
INSERT INTO liberacoes_previas (id, condominio_id, terreno_id, solicitado_por_id, token_link, nome_visitante, tipo_documento, numero_documento, possui_veiculo, veiculo_id, tipo_acesso, observacao, status, validade_ate) VALUES
(1, 1, 1, 5, 'tok_visita_carlos_001', 'Fernanda Lima', 'CPF', '55566677788', 0, NULL, 'VISITA', 'Visita familiar no domingo', 'APROVADA', '2026-12-27 23:59:59');

-- ---------------------------------------------------------------------
-- 12. RESERVA DO SALÃO DE FESTAS
-- ---------------------------------------------------------------------
INSERT INTO reservas_salao (id, condominio_id, terreno_id, solicitado_por_id, nome_evento, data_reserva, horario_entrada, horario_saida, qtd_convidados, status, aprovado_por_id, aprovado_em) VALUES
(1, 1, 1, 5, 'Aniversário da Família Silva', '2027-01-10', '12:00:00', '22:00:00', 40, 'APROVADA', 2, '2026-12-20 15:30:00');

-- ---------------------------------------------------------------------
-- 13. AUTORIZAÇÃO DE SERVIÇO FREQUENTE (60 dias)
-- ---------------------------------------------------------------------
INSERT INTO autorizacoes_frequentes (id, condominio_id, terreno_id, solicitado_por_id, pessoa_id, veiculo_id, categoria, descricao_servico, data_inicio, duracao_dias, data_fim, status, aprovado_por_id, aprovado_em) VALUES
(1, 1, 3, 6, 7, 3, 'SERVICO', 'Jardinagem e manutenção quinzenal', '2026-12-01', 60, '2027-01-30', 'APROVADA', 2, '2026-11-29 10:00:00');

-- ---------------------------------------------------------------------
-- 14. MOVIMENTAÇÕES DE PORTARIA (1 em circulação + 1 finalizada)
-- ---------------------------------------------------------------------
INSERT INTO movimentacoes (condominio_id, pessoa_id, terreno_destino_id, veiculo_id, liberacao_previa_id, categoria, origem_registro, status, observacao, data_hora_entrada, data_hora_saida, porteiro_entrada_id, porteiro_saida_id) VALUES
(1, 7, 3, 3, NULL, 'SERVICO', 'PORTARIA', 'EM_CIRCULACAO', 'Manutenção do jardim', '2026-12-22 09:15:00', NULL, 4, NULL),
(1, 1, 1, 1, NULL, 'MORADOR', 'PORTARIA', 'FINALIZADO', 'Retorno residência', '2026-12-22 07:30:00', '2026-12-22 08:10:00', 4, 4);

-- ---------------------------------------------------------------------
-- 15. ENCOMENDA / RECEBIMENTO (Foto volátil expira em 14 a 21 dias)
-- ---------------------------------------------------------------------
INSERT INTO encomendas (condominio_id, terreno_id, pessoa_destinataria_id, apelido_utilizado, transportadora, caminho_foto, foto_expira_em, status, recebido_por_id) VALUES
(1, 1, 1, 'Cadu Silva', 'Shopee', 'storage/encomendas/2026/12/enc_001.jpg', '2027-01-12', 'AGUARDANDO_RETIRADA', 4);

-- ---------------------------------------------------------------------
-- 16. NOTIFICAÇÕES DE EXEMPLO (Sininho)
-- ---------------------------------------------------------------------
INSERT INTO notificacoes (condominio_id, usuario_destino_id, titulo, mensagem, tipo, referencia_id, lida) VALUES
(1, 5, 'Encomenda na Portaria', 'Chegou um pacote da Shopee (apelido: Cadu Silva).', 'ENCOMENDA', 1, 0),
(1, 4, 'Prévia de Visitante', 'Fernanda Lima está pré-autorizada para o terreno A-1.', 'LIBERACAO_PREVIA', 1, 0);

-- ---------------------------------------------------------------------
-- 17. LOG DE AUDITORIA DE EXEMPLO
-- ---------------------------------------------------------------------
INSERT INTO logs_auditoria (condominio_id, usuario_id, acao, tabela_afetada, registro_id, detalhes_json, ip_origem) VALUES
(1, 2, 'APROVAR_RESERVA', 'reservas_salao', 1, '{"status_anterior":"PENDENTE","status_novo":"APROVADA"}', '127.0.0.1');
