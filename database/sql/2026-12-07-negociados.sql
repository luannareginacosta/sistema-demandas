-- =====================================================================
-- SGD · Cobrança: valor negociado de cada item (07/12/2026)
--
-- Rode no banco do SGD, depois do backup. Só cria a tabela, se ainda não existe.
-- Pode rodar mais de uma vez.
--
-- Cada linha é um item do período aberto com valor negociado (0 = não cobra) e/ou pago no dia
-- (pago à parte). Item sem linha aqui é cobrado pela tabela de preços. Quando o período fecha, o negociado fica guardado nas
-- linhas do período pago (sgd_atualizacao_periodos.itens).
-- =====================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sgd_atualizacao_negociados (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    chave           CHAR(40)        NOT NULL,                 -- item: registro, categoria, o que e onde
    atualizacao_id  BIGINT UNSIGNED NULL,                     -- registro do item
    valor           DECIMAL(10,2)   NULL,                     -- valor negociado (0 = não cobra; vazio = tabela)
    pago_dia        DATE            NULL,                     -- pago à parte, no dia (sai do que falta receber)
    user_id         BIGINT UNSIGNED NULL,                     -- quem negociou por último
    created_at      TIMESTAMP       NULL DEFAULT NULL,
    updated_at      TIMESTAMP       NULL DEFAULT NULL,
    UNIQUE KEY sgd_atualizacao_negociados_chave_unico (chave),
    KEY sgd_atualizacao_negociados_atualizacao_idx (atualizacao_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Para quem já rodou a primeira versão deste arquivo (valor obrigatório, sem pago_dia)
ALTER TABLE sgd_atualizacao_negociados MODIFY valor DECIMAL(10,2) NULL;
SET @comando = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE sgd_atualizacao_negociados ADD COLUMN pago_dia DATE NULL AFTER valor', 'DO 0')
  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sgd_atualizacao_negociados' AND COLUMN_NAME = 'pago_dia');
PREPARE passo FROM @comando; EXECUTE passo; DEALLOCATE PREPARE passo;

SELECT COUNT(*) AS itens_negociados FROM sgd_atualizacao_negociados;
