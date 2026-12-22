-- =====================================================================
-- SISTEMA DE PORTARIA / CONDOMÍNIO - SCHEMA MYSQL (XAMPP / MariaDB)
-- Compatível com MySQL 8+ e MariaDB 10.4+ (padrão do XAMPP)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS sistema_portaria
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE sistema_portaria;

-- ---------------------------------------------------------------------
-- 1. CONDOMÍNIOS (Multi-tenant: DEV pode criar vários síndicos/condomínios)
-- ---------------------------------------------------------------------
CREATE TABLE condominios (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome            VARCHAR(150) NOT NULL,
    cnpj            VARCHAR(18) NULL,
    ativo           TINYINT(1) NOT NULL DEFAULT 1,
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. RUAS (Nome único por condomínio)
-- ---------------------------------------------------------------------
CREATE TABLE ruas (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id   INT UNSIGNED NOT NULL,
    nome            VARCHAR(120) NOT NULL,
    ativo           TINYINT(1) NOT NULL DEFAULT 1,
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_rua_condominio_nome (condominio_id, nome),
    CONSTRAINT fk_ruas_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. TERRENOS (Bloco + Lote únicos por condomínio; ex.: A-1, A-2, B-1)
--    Número de casa pode se repetir desde que não seja na mesma rua
-- ---------------------------------------------------------------------
CREATE TABLE terrenos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id   INT UNSIGNED NOT NULL,
    rua_id          INT UNSIGNED NOT NULL,
    bloco           VARCHAR(10) NOT NULL,
    numero_lote     VARCHAR(20) NOT NULL,
    possui_casa     TINYINT(1) NOT NULL DEFAULT 0,
    numero_casa     VARCHAR(20) NULL,
    observacao      VARCHAR(255) NULL,
    ativo           TINYINT(1) NOT NULL DEFAULT 1,
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_terreno_bloco_lote (condominio_id, bloco, numero_lote),
    UNIQUE KEY uk_terreno_rua_casa (rua_id, numero_casa),
    CONSTRAINT fk_terrenos_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_terrenos_rua
        FOREIGN KEY (rua_id) REFERENCES ruas(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. PESSOAS (Moradores, visitantes, prestadores, funcionários)
-- ---------------------------------------------------------------------
CREATE TABLE pessoas (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id     INT UNSIGNED NOT NULL,
    nome_completo     VARCHAR(150) NOT NULL,
    tipo_documento    ENUM('CPF', 'RG', 'CNH') NOT NULL,
    numero_documento  VARCHAR(30) NOT NULL,
    telefone          VARCHAR(25) NULL,
    email             VARCHAR(150) NULL,
    bloqueado         TINYINT(1) NOT NULL DEFAULT 0,
    motivo_bloqueio   VARCHAR(255) NULL,
    bloqueado_em      DATETIME NULL,
    criado_em         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_pessoa_doc (condominio_id, tipo_documento, numero_documento),
    KEY idx_pessoa_nome (nome_completo),
    CONSTRAINT fk_pessoas_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. APELIDOS DE PESSOAS (0..N para identificação de entregas/encomendas)
-- ---------------------------------------------------------------------
CREATE TABLE pessoa_apelidos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pessoa_id       INT UNSIGNED NOT NULL,
    apelido         VARCHAR(80) NOT NULL,
    transportadora  VARCHAR(80) NULL COMMENT 'Ex.: Shopee, Mercado Livre, Correios, Amazon',
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_pessoa_apelido_transp (pessoa_id, apelido, transportadora),
    KEY idx_apelido_busca (apelido),
    CONSTRAINT fk_apelidos_pessoa
        FOREIGN KEY (pessoa_id) REFERENCES pessoas(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. USUÁRIOS DO SISTEMA (Hierarquia: DEV, SINDICO, ADM, DEFAULT, MORADOR)
--    Porteiros são cadastrados como ADM ou DEFAULT
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id       INT UNSIGNED NULL COMMENT 'NULL permitido apenas para DEV global',
    pessoa_id           INT UNSIGNED NULL,
    nome_usuario        VARCHAR(100) NOT NULL,
    login               VARCHAR(120) NOT NULL,
    senha_hash          VARCHAR(255) NOT NULL,
    perfil              ENUM('DEV', 'SINDICO', 'ADM', 'DEFAULT', 'MORADOR') NOT NULL,
    eh_porteiro         TINYINT(1) NOT NULL DEFAULT 0,
    criado_por_id       INT UNSIGNED NULL,
    ativo               TINYINT(1) NOT NULL DEFAULT 1,
    ultimo_acesso_em    DATETIME NULL,
    criado_em           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_usuarios_login (login),
    CONSTRAINT fk_usuarios_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_usuarios_pessoa
        FOREIGN KEY (pessoa_id) REFERENCES pessoas(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_usuarios_criado_por
        FOREIGN KEY (criado_por_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. MANDATOS DE SÍNDICO (Troca de síndico mantendo histórico/consultas)
-- ---------------------------------------------------------------------
CREATE TABLE mandatos_sindico (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id   INT UNSIGNED NOT NULL,
    usuario_id      INT UNSIGNED NOT NULL,
    data_inicio     DATE NOT NULL,
    data_fim        DATE NULL,
    ativo           TINYINT(1) NOT NULL DEFAULT 1,
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mandatos_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mandatos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. VÍNCULO PESSOA <-> TERRENO (Histórico de venda, aluguel e mudança)
-- ---------------------------------------------------------------------
CREATE TABLE morador_terreno_vinculos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pessoa_id       INT UNSIGNED NOT NULL,
    terreno_id      INT UNSIGNED NOT NULL,
    tipo_vinculo    ENUM('PROPRIETARIO', 'INQUILINO', 'PARENTESCO') NOT NULL,
    data_inicio     DATE NOT NULL,
    data_fim        DATE NULL,
    ativo           TINYINT(1) NOT NULL DEFAULT 1,
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_vinculo_terreno_ativo (terreno_id, ativo),
    KEY idx_vinculo_pessoa_ativo (pessoa_id, ativo),
    CONSTRAINT fk_mtv_pessoa
        FOREIGN KEY (pessoa_id) REFERENCES pessoas(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mtv_terreno
        FOREIGN KEY (terreno_id) REFERENCES terrenos(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. VEÍCULOS (Catálogo/cache por placa - Antiga ou Mercosul)
-- ---------------------------------------------------------------------
CREATE TABLE veiculos (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id       INT UNSIGNED NOT NULL,
    placa               VARCHAR(10) NOT NULL COMMENT 'Salvar normalizada sem hífen',
    tipo_placa          ENUM('MERCOSUL', 'ANTIGA') NOT NULL,
    modelo              VARCHAR(100) NOT NULL,
    cor                 VARCHAR(50) NOT NULL,
    ano                 SMALLINT UNSIGNED NULL,
    origem_dados        ENUM('MANUAL', 'API') NOT NULL DEFAULT 'MANUAL',
    bloqueado           TINYINT(1) NOT NULL DEFAULT 0,
    motivo_bloqueio     VARCHAR(255) NULL,
    consultado_api_em   DATETIME NULL,
    criado_em           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_veiculo_placa (condominio_id, placa),
    CONSTRAINT fk_veiculos_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 10. VÍNCULO PESSOA <-> VEÍCULO (0..N veículos, preserva histórico)
-- ---------------------------------------------------------------------
CREATE TABLE pessoa_veiculo_vinculos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pessoa_id       INT UNSIGNED NOT NULL,
    veiculo_id      INT UNSIGNED NOT NULL,
    data_inicio     DATE NOT NULL,
    data_fim        DATE NULL,
    ativo           TINYINT(1) NOT NULL DEFAULT 1,
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pvv_pessoa_ativo (pessoa_id, ativo),
    KEY idx_pvv_veiculo_ativo (veiculo_id, ativo),
    CONSTRAINT fk_pvv_pessoa
        FOREIGN KEY (pessoa_id) REFERENCES pessoas(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pvv_veiculo
        FOREIGN KEY (veiculo_id) REFERENCES veiculos(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 11. LIBERAÇÕES PRÉVIAS (Somente condutores, via link/app do morador)
-- ---------------------------------------------------------------------
CREATE TABLE liberacoes_previas (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id           INT UNSIGNED NOT NULL,
    terreno_id              INT UNSIGNED NOT NULL,
    solicitado_por_id       INT UNSIGNED NOT NULL COMMENT 'Usuário morador',
    token_link              VARCHAR(64) NOT NULL,
    nome_visitante          VARCHAR(150) NOT NULL,
    tipo_documento          ENUM('CPF', 'RG', 'CNH') NOT NULL,
    numero_documento        VARCHAR(30) NOT NULL,
    possui_veiculo          TINYINT(1) NOT NULL DEFAULT 0,
    veiculo_id              INT UNSIGNED NULL,
    tipo_acesso             ENUM('VISITA', 'ENTREGA_RAPIDA', 'UBER', 'OUTRO') NOT NULL DEFAULT 'VISITA',
    observacao              VARCHAR(255) NULL,
    status                  ENUM('PENDENTE', 'APROVADA', 'UTILIZADA', 'EXPIRADA', 'CANCELADA') NOT NULL DEFAULT 'PENDENTE',
    validade_ate            DATETIME NULL,
    criado_em               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_liberacao_token (token_link),
    CONSTRAINT fk_lp_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_lp_terreno
        FOREIGN KEY (terreno_id) REFERENCES terrenos(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_lp_solicitante
        FOREIGN KEY (solicitado_por_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_lp_veiculo
        FOREIGN KEY (veiculo_id) REFERENCES veiculos(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 12. RESERVAS DO SALÃO DE FESTAS
-- ---------------------------------------------------------------------
CREATE TABLE reservas_salao (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id           INT UNSIGNED NOT NULL,
    terreno_id              INT UNSIGNED NOT NULL,
    solicitado_por_id       INT UNSIGNED NOT NULL,
    nome_evento             VARCHAR(150) NOT NULL,
    data_reserva            DATE NOT NULL,
    horario_entrada         TIME NOT NULL,
    horario_saida           TIME NOT NULL,
    qtd_convidados          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    status                  ENUM('PENDENTE', 'APROVADA', 'REPROVADA', 'CANCELADA', 'FINALIZADA') NOT NULL DEFAULT 'PENDENTE',
    aprovado_por_id         INT UNSIGNED NULL,
    aprovado_em             DATETIME NULL,
    motivo_recusa           VARCHAR(255) NULL,
    criado_em               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_reserva_data (condominio_id, data_reserva),
    CONSTRAINT fk_rs_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_rs_terreno
        FOREIGN KEY (terreno_id) REFERENCES terrenos(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_rs_solicitante
        FOREIGN KEY (solicitado_por_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_rs_aprovador
        FOREIGN KEY (aprovado_por_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 13. AUTORIZAÇÕES DE SERVIÇOS E VISITANTES FREQUENTES
-- ---------------------------------------------------------------------
CREATE TABLE autorizacoes_frequentes (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id           INT UNSIGNED NOT NULL,
    terreno_id              INT UNSIGNED NOT NULL,
    solicitado_por_id       INT UNSIGNED NOT NULL,
    pessoa_id               INT UNSIGNED NOT NULL,
    veiculo_id              INT UNSIGNED NULL,
    categoria               ENUM('SERVICO', 'VISITANTE_FREQUENTE') NOT NULL,
    descricao_servico       VARCHAR(255) NULL,
    data_inicio             DATE NOT NULL,
    duracao_dias            SMALLINT UNSIGNED NOT NULL COMMENT 'Ex.: 30, 60, 90, 120, 200',
    data_fim                DATE NOT NULL,
    status                  ENUM('PENDENTE', 'APROVADA', 'REPROVADA', 'VENCIDA', 'REVOGADA') NOT NULL DEFAULT 'PENDENTE',
    aprovado_por_id         INT UNSIGNED NULL,
    aprovado_em             DATETIME NULL,
    criado_em               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_af_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_af_terreno
        FOREIGN KEY (terreno_id) REFERENCES terrenos(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_af_solicitante
        FOREIGN KEY (solicitado_por_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_af_pessoa
        FOREIGN KEY (pessoa_id) REFERENCES pessoas(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_af_veiculo
        FOREIGN KEY (veiculo_id) REFERENCES veiculos(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_af_aprovador
        FOREIGN KEY (aprovado_por_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 14. CONTRATOS E ANEXOS ASSINADOS (.pdf, .png, .jpeg em disco/storage)
-- ---------------------------------------------------------------------
CREATE TABLE contratos (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id           INT UNSIGNED NOT NULL,
    tipo                    ENUM('SALAO', 'SERVICO', 'VISITANTE_FREQUENTE') NOT NULL,
    reserva_salao_id        INT UNSIGNED NULL,
    autorizacao_freq_id     INT UNSIGNED NULL,
    status                  ENUM('AGUARDANDO_ASSINATURA', 'EM_ANALISE', 'VALIDADO', 'REJEITADO', 'VENCIDO') NOT NULL DEFAULT 'AGUARDANDO_ASSINATURA',
    data_inicio             DATE NULL,
    data_fim                DATE NULL,
    validado_por_id         INT UNSIGNED NULL,
    validado_em             DATETIME NULL,
    criado_em               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_contratos_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_contratos_reserva
        FOREIGN KEY (reserva_salao_id) REFERENCES reservas_salao(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_contratos_autorizacao
        FOREIGN KEY (autorizacao_freq_id) REFERENCES autorizacoes_frequentes(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_contratos_validador
        FOREIGN KEY (validado_por_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE contrato_anexos (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    contrato_id         INT UNSIGNED NOT NULL,
    caminho_arquivo     VARCHAR(255) NOT NULL COMMENT 'Caminho relativo fora do public_html',
    nome_original       VARCHAR(180) NOT NULL,
    mime_type           ENUM('application/pdf', 'image/png', 'image/jpeg') NOT NULL,
    tamanho_bytes       INT UNSIGNED NOT NULL,
    sha256_hash         CHAR(64) NOT NULL,
    enviado_por_id      INT UNSIGNED NOT NULL,
    enviado_em          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ca_contrato
        FOREIGN KEY (contrato_id) REFERENCES contratos(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ca_enviado_por
        FOREIGN KEY (enviado_por_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 15. MOVIMENTAÇÕES DE PORTARIA (Entradas/Saídas; pronto para LPR futuro)
-- ---------------------------------------------------------------------
CREATE TABLE movimentacoes (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id           INT UNSIGNED NOT NULL,
    pessoa_id               INT UNSIGNED NOT NULL,
    terreno_destino_id      INT UNSIGNED NULL,
    veiculo_id              INT UNSIGNED NULL,
    liberacao_previa_id     INT UNSIGNED NULL,
    categoria               ENUM('MORADOR', 'VISITANTE', 'SERVICO', 'ENTREGA') NOT NULL,
    origem_registro         ENUM('PORTARIA', 'APP', 'LPR') NOT NULL DEFAULT 'PORTARIA',
    camera_lpr_id           VARCHAR(60) NULL,
    confianca_ocr           DECIMAL(5,2) NULL,
    status                  ENUM('EM_CIRCULACAO', 'FINALIZADO') NOT NULL DEFAULT 'EM_CIRCULACAO',
    observacao              VARCHAR(255) NULL COMMENT 'Ex.: Entrega de Pizza, Uber, Pegar o Filho',
    data_hora_entrada       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data_hora_saida         DATETIME NULL,
    porteiro_entrada_id     INT UNSIGNED NOT NULL,
    porteiro_saida_id       INT UNSIGNED NULL,
    KEY idx_mov_status (condominio_id, status),
    KEY idx_mov_entrada (data_hora_entrada),
    KEY idx_mov_veiculo (veiculo_id),
    CONSTRAINT fk_mov_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mov_pessoa
        FOREIGN KEY (pessoa_id) REFERENCES pessoas(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mov_terreno
        FOREIGN KEY (terreno_destino_id) REFERENCES terrenos(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_mov_veiculo
        FOREIGN KEY (veiculo_id) REFERENCES veiculos(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_mov_liberacao
        FOREIGN KEY (liberacao_previa_id) REFERENCES liberacoes_previas(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_mov_porteiro_ent
        FOREIGN KEY (porteiro_entrada_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mov_porteiro_sai
        FOREIGN KEY (porteiro_saida_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 16. ENCOMENDAS / RECEBIMENTOS (Foto volátil de 2 a 3 semanas)
-- ---------------------------------------------------------------------
CREATE TABLE encomendas (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id           INT UNSIGNED NOT NULL,
    terreno_id              INT UNSIGNED NOT NULL,
    pessoa_destinataria_id  INT UNSIGNED NULL,
    apelido_utilizado       VARCHAR(80) NULL,
    transportadora          VARCHAR(80) NULL COMMENT 'Ex.: Shopee, Mercado Livre',
    caminho_foto            VARCHAR(255) NULL,
    foto_expira_em          DATE NULL COMMENT 'Data limite para exclusão automática (14 a 21 dias)',
    status                  ENUM('AGUARDANDO_RETIRADA', 'RETIRADA') NOT NULL DEFAULT 'AGUARDANDO_RETIRADA',
    recebido_por_id         INT UNSIGNED NOT NULL,
    recebido_em             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    retirado_em             DATETIME NULL,
    entregue_por_id         INT UNSIGNED NULL,
    KEY idx_encomenda_status (condominio_id, status),
    KEY idx_encomenda_expira (foto_expira_em),
    CONSTRAINT fk_enc_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_enc_terreno
        FOREIGN KEY (terreno_id) REFERENCES terrenos(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_enc_destinatario
        FOREIGN KEY (pessoa_destinataria_id) REFERENCES pessoas(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_enc_recebido_por
        FOREIGN KEY (recebido_por_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_enc_entregue_por
        FOREIGN KEY (entregue_por_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 17. NOTIFICAÇÕES (Sininho da Portaria, Síndico e Moradores)
-- ---------------------------------------------------------------------
CREATE TABLE notificacoes (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id       INT UNSIGNED NOT NULL,
    usuario_destino_id  INT UNSIGNED NOT NULL,
    titulo              VARCHAR(120) NOT NULL,
    mensagem            VARCHAR(255) NOT NULL,
    tipo                ENUM('LIBERACAO_PREVIA', 'ENTREGA', 'ENCOMENDA', 'RESERVA_SALAO', 'SERVICO_FREQ', 'CONTRATO', 'SISTEMA') NOT NULL,
    referencia_id       INT UNSIGNED NULL,
    lida                TINYINT(1) NOT NULL DEFAULT 0,
    criado_em           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notif_destino_lida (usuario_destino_id, lida),
    CONSTRAINT fk_notif_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_notif_usuario
        FOREIGN KEY (usuario_destino_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 18. LOGS DE AUDITORIA (Ações dos porteiros, bloqueios, trocas)
-- ---------------------------------------------------------------------
CREATE TABLE logs_auditoria (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condominio_id       INT UNSIGNED NULL,
    usuario_id          INT UNSIGNED NULL,
    acao                VARCHAR(100) NOT NULL COMMENT 'Ex.: BLOQUEAR_MORADOR, APROVAR_RESERVA',
    tabela_afetada      VARCHAR(60) NULL,
    registro_id         INT UNSIGNED NULL,
    detalhes_json       JSON NULL,
    ip_origem           VARCHAR(45) NULL,
    criado_em           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_data (criado_em),
    KEY idx_audit_usuario (usuario_id),
    CONSTRAINT fk_audit_condominio
        FOREIGN KEY (condominio_id) REFERENCES condominios(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_audit_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;
