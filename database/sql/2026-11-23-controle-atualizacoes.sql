-- =====================================================================
-- SGD · Controle de atualizações e cobrança (área administrativa, só Master)
--
-- Rode o arquivo inteiro no banco do SGDemandas (u786404641_sgdemandas), depois do backup.
-- Na VPS, como root:
--   mysql u786404641_sgdemandas < /var/www/sgdemandas/database/sql/2026-11-23-controle-atualizacoes.sql
--
-- Só cria as tabelas do próprio controle (sgd_atualizacoes e sgd_atualizacao_*): nenhuma outra
-- tabela do SGDemandas é alterada. Pode rodar mais de uma vez.
--
-- Mesma estrutura do controle do SGF, sem os registros do SGF. A cobrança começa em 07/12/2026
-- (do dia 15 ao dia 15: o primeiro período vai de 07/12 a 15/12/2026). Os registros vêm do
-- "Buscar no Git" da Central de Atualizações.
-- =====================================================================


-- Um registro por atividade, no tipo da cobrança: módulo grande (área nova; cada tela nova dele
-- conta como módulo), implementação (tela nova, algo novo numa tela ou relatório, relatório novo
-- ou tabela nova), pequeno ajuste (mudou o que já existia; ajuste no banco também) ou erro corrigido.
CREATE TABLE IF NOT EXISTS sgd_atualizacoes (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    feito_em    DATE            NOT NULL,
    tipo        VARCHAR(20)     NOT NULL,                  -- modulo | implementacao | ajuste | erro
    erro        TINYINT(1)      NOT NULL DEFAULT 0,        -- 1 = erro corrigido (acompanha o tipo)
    area        VARCHAR(30)     NOT NULL DEFAULT 'outros',
    titulo      VARCHAR(200)    NOT NULL,
    descricao   TEXT            NULL,
    situacao    VARCHAR(20)     NOT NULL DEFAULT 'no_ar',  -- desenvolvimento | teste | no_ar
    autor       VARCHAR(100)    NULL,
    origem      VARCHAR(10)     NOT NULL DEFAULT 'manual', -- manual | git
    conferido   TINYINT(1)      NOT NULL DEFAULT 1,        -- 0 = veio do Git e falta conferir
    user_id     BIGINT UNSIGNED NULL,                      -- quem cadastrou
    periodo_id  BIGINT UNSIGNED NULL,                      -- período da cobrança em que foi pago
    created_at  TIMESTAMP       NULL DEFAULT NULL,
    updated_at  TIMESTAMP       NULL DEFAULT NULL,
    KEY sgd_atualizacoes_feito_em_idx (feito_em),
    KEY sgd_atualizacoes_tipo_idx (tipo, feito_em),
    KEY sgd_atualizacoes_periodo_idx (periodo_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Telas de cada registro. Nova: so a tela criada do zero (a mesma tela com abas ou com varios
-- tipos, ex.: /listagem/{tipo}, e uma linha so). Implementacao: algo novo numa tela que ja
-- existia. Ajuste: mudou o que ja existia numa tela nova ou velha. O arquivo identifica a tela
-- (para saber se a mudanca foi numa tela nova ou velha); feito_em: dia e hora em que ficou pronta.
CREATE TABLE IF NOT EXISTS sgd_atualizacao_telas (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    atualizacao_id  BIGINT UNSIGNED NOT NULL,
    nome            VARCHAR(150)    NOT NULL,
    endereco        VARCHAR(255)    NULL,
    arquivo         VARCHAR(255)    NULL,                    -- resources/views/...blade.php
    tipo            VARCHAR(20)     NOT NULL DEFAULT 'nova', -- nova | implementacao | ajuste
    feito_em        DATETIME        NULL,
    created_at      TIMESTAMP       NULL DEFAULT NULL,
    updated_at      TIMESTAMP       NULL DEFAULT NULL,
    KEY sgd_atualizacao_telas_atualizacao_idx (atualizacao_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Relatórios: uma linha por tela onde o relatório aparece (o mesmo relatório em 5 telas são 5
-- linhas e conta 5). O arquivo diz qual é o relatório; PDF e Excel são arquivos diferentes.
-- Novo: criado do zero. Implementação: algo novo num relatório que já existia.
-- Ajuste: mudou o que já existia num relatório novo ou velho.
CREATE TABLE IF NOT EXISTS sgd_atualizacao_relatorios (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    atualizacao_id  BIGINT UNSIGNED NOT NULL,
    nome            VARCHAR(150)    NOT NULL,
    arquivo         VARCHAR(255)    NULL,                    -- o arquivo que gera o relatório
    tela            VARCHAR(255)    NULL,                    -- tela onde o relatório aparece
    endereco        VARCHAR(255)    NULL,
    formato         VARCHAR(10)     NOT NULL DEFAULT 'pdf',  -- pdf | impressao | excel | outro
    tipo            VARCHAR(20)     NOT NULL DEFAULT 'novo', -- novo | implementacao | ajuste
    feito_em        DATETIME        NULL,
    created_at      TIMESTAMP       NULL DEFAULT NULL,
    updated_at      TIMESTAMP       NULL DEFAULT NULL,
    KEY sgd_atualizacao_relatorios_atualizacao_idx (atualizacao_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mudanças no banco de dados. Tabela, coluna e índice o SGD confere sozinho se já
-- existem no banco; alteração e dados são marcados à mão (aplicado_em).
CREATE TABLE IF NOT EXISTS sgd_atualizacao_banco (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    atualizacao_id  BIGINT UNSIGNED NOT NULL,
    acao            VARCHAR(20)     NOT NULL,   -- tabela_nova | colunas_novas | indice | alteracao | dados
    tabela          VARCHAR(64)     NULL,
    itens           TEXT            NULL,       -- colunas ou índices, separados por vírgula
    descricao       VARCHAR(255)    NULL,
    arquivo_sql     VARCHAR(255)    NULL,
    aplicado_em     DATE            NULL,
    created_at      TIMESTAMP       NULL DEFAULT NULL,
    updated_at      TIMESTAMP       NULL DEFAULT NULL,
    KEY sgd_atualizacao_banco_atualizacao_idx (atualizacao_id),
    KEY sgd_atualizacao_banco_arquivo_idx (arquivo_sql)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Commits do Git ligados a cada registro. Commit com atualizacao_id vazio já foi
-- visto e ficou de fora (registro excluído): não volta no "Buscar no Git".
CREATE TABLE IF NOT EXISTS sgd_atualizacao_commits (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    atualizacao_id  BIGINT UNSIGNED NULL,
    hash            CHAR(40)        NOT NULL,
    autor           VARCHAR(100)    NULL,
    feito_em        DATETIME        NULL,
    mensagem        VARCHAR(255)    NULL,
    created_at      TIMESTAMP       NULL DEFAULT NULL,
    updated_at      TIMESTAMP       NULL DEFAULT NULL,
    UNIQUE KEY sgd_atualizacao_commits_unico (hash, atualizacao_id),
    KEY sgd_atualizacao_commits_atualizacao_idx (atualizacao_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cobrança: o preço de cada categoria, editável na tela de Cobrança.
-- modulo (por tela nova do módulo) | tela (tela nova ou algo novo numa tela) |
-- relatorio (por tela onde aparece) | api (por tabela nova) | ajuste (pequeno ajuste ou erro corrigido)
CREATE TABLE IF NOT EXISTS sgd_atualizacao_precos (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    chave       VARCHAR(20)     NOT NULL,
    valor       DECIMAL(10,2)   NOT NULL DEFAULT 0,
    created_at  TIMESTAMP       NULL DEFAULT NULL,
    updated_at  TIMESTAMP       NULL DEFAULT NULL,
    UNIQUE KEY sgd_atualizacao_precos_chave_unico (chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cobrança: os períodos já pagos (do dia 15 ao dia 15). Guarda o total, o pagamento, as linhas
-- da cobrança e os preços da época (itens e precos em JSON). Os registros do período
-- (sgd_atualizacoes.periodo_id) não entram em outra cobrança. Período sem itens: o que foi
-- pago antes da cobrança pelo sistema.
CREATE TABLE IF NOT EXISTS sgd_atualizacao_periodos (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    inicio      DATE            NULL,                      -- vazio = desde o começo
    fim         DATE            NOT NULL,
    total       DECIMAL(10,2)   NULL,                      -- soma das linhas quando fechou
    valor_pago  DECIMAL(10,2)   NULL,
    pago_em     DATE            NULL,
    observacao  VARCHAR(255)    NULL,
    itens       LONGTEXT        NULL,
    precos      TEXT            NULL,
    user_id     BIGINT UNSIGNED NULL,                      -- quem fechou
    created_at  TIMESTAMP       NULL DEFAULT NULL,
    updated_at  TIMESTAMP       NULL DEFAULT NULL,
    KEY sgd_atualizacao_periodos_fim_idx (fim)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Colunas que vieram depois, para o banco que já tinha as tabelas. Cada coluna só é criada se
-- ainda não existe. 25/11/2026: o arquivo da tela e do relatório, e a tela do relatório com até
-- 255 letras. 26/11/2026: o período pago de cada registro, o dia e a hora de cada tela e de cada
-- relatório, e os tipos da cobrança (até 20 letras).
SET @comando = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE sgd_atualizacao_telas ADD COLUMN arquivo VARCHAR(255) NULL AFTER endereco', 'DO 0')
                  FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sgd_atualizacao_telas' AND COLUMN_NAME = 'arquivo');
PREPARE comando FROM @comando;
EXECUTE comando;
DEALLOCATE PREPARE comando;
SET @comando = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE sgd_atualizacao_relatorios ADD COLUMN arquivo VARCHAR(255) NULL AFTER nome', 'DO 0')
                  FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sgd_atualizacao_relatorios' AND COLUMN_NAME = 'arquivo');
PREPARE comando FROM @comando;
EXECUTE comando;
DEALLOCATE PREPARE comando;
ALTER TABLE sgd_atualizacao_relatorios MODIFY tela VARCHAR(255) NULL;
SET @comando = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE sgd_atualizacoes ADD COLUMN periodo_id BIGINT UNSIGNED NULL AFTER user_id', 'DO 0')
                  FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sgd_atualizacoes' AND COLUMN_NAME = 'periodo_id');
PREPARE comando FROM @comando;
EXECUTE comando;
DEALLOCATE PREPARE comando;
SET @comando = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE sgd_atualizacoes ADD KEY sgd_atualizacoes_periodo_idx (periodo_id)', 'DO 0')
                  FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sgd_atualizacoes' AND INDEX_NAME = 'sgd_atualizacoes_periodo_idx');
PREPARE comando FROM @comando;
EXECUTE comando;
DEALLOCATE PREPARE comando;
SET @comando = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE sgd_atualizacao_telas ADD COLUMN feito_em DATETIME NULL AFTER tipo', 'DO 0')
                  FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sgd_atualizacao_telas' AND COLUMN_NAME = 'feito_em');
PREPARE comando FROM @comando;
EXECUTE comando;
DEALLOCATE PREPARE comando;
SET @comando = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE sgd_atualizacao_relatorios ADD COLUMN feito_em DATETIME NULL AFTER tipo', 'DO 0')
                  FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sgd_atualizacao_relatorios' AND COLUMN_NAME = 'feito_em');
PREPARE comando FROM @comando;
EXECUTE comando;
DEALLOCATE PREPARE comando;
ALTER TABLE sgd_atualizacoes MODIFY tipo VARCHAR(20) NOT NULL;
ALTER TABLE sgd_atualizacao_telas MODIFY tipo VARCHAR(20) NOT NULL DEFAULT 'nova';
ALTER TABLE sgd_atualizacao_relatorios MODIFY tipo VARCHAR(20) NOT NULL DEFAULT 'novo';



-- ---------------------------------------------------------------------
-- Cobrança (26/11/2026)
-- ---------------------------------------------------------------------
-- Preços de partida. Depois de criados, quem muda é a tela de Cobrança (não volta ao de partida).
INSERT IGNORE INTO sgd_atualizacao_precos (chave, valor, created_at, updated_at) VALUES
('modulo',    100.00, NOW(), NOW()),   -- módulo grande: por tela nova do módulo
('tela',       25.00, NOW(), NOW()),   -- tela nova ou algo novo numa tela ou relatório: cada
('relatorio',  50.00, NOW(), NOW()),   -- relatório novo: por tela onde aparece
('api',        25.00, NOW(), NOW()),   -- API: por tabela nova no banco
('ajuste',      5.00, NOW(), NOW());   -- pequeno ajuste ou erro corrigido: cada

-- O commit que só trouxe para o Git o código que já estava no ar (07/12/2026) não é trabalho
-- novo: fica marcado como visto, sem registro, e não volta no "Buscar no Git".
INSERT INTO sgd_atualizacao_commits (atualizacao_id, hash, autor, feito_em, mensagem, created_at, updated_at)
SELECT NULL, '522272e017f84a2ea9f501ed27c7a5ff27c70e7d', 'luannareginacosta', '2026-12-07 12:00:00',
       'Atualiza com o codigo que esta em producao na VPS (07/12/2026)', NOW(), NOW()
  FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM sgd_atualizacao_commits WHERE hash = '522272e017f84a2ea9f501ed27c7a5ff27c70e7d');

-- Conferência: deve mostrar 5 preços e 1 commit marcado como visto.
SELECT
    (SELECT COUNT(*) FROM sgd_atualizacoes)        AS registros,
    (SELECT COUNT(*) FROM sgd_atualizacao_precos)  AS precos,
    (SELECT COUNT(*) FROM sgd_atualizacao_commits) AS commits,
    (SELECT COUNT(*) FROM sgd_atualizacao_periodos) AS periodos;
