-- SGD Demandas - conversao segura para multiplos municipios
-- Banco alvo: u786404641_sgdemandas
-- Compatibilidade: MySQL 5.7+/8.0 e MariaDB 10.x
--
-- IMPORTANTE:
-- 1. Faca backup completo antes de executar.
-- 2. Execute este arquivo no banco do SGD Demandas, nunca no banco de acesso.
-- 3. Mantenha o sistema em manutencao durante a execucao.

SET NAMES utf8mb4;
SET @OLD_FOREIGN_KEY_CHECKS = @@FOREIGN_KEY_CHECKS;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `clientes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(255) NOT NULL,
    `codigo` VARCHAR(100) NOT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'ativo',
    `logo` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `clientes_codigo_unique` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cliente_user` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `cliente_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `permissao` VARCHAR(30) NOT NULL DEFAULT 'usuario',
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `cliente_user_cliente_id_user_id_unique` (`cliente_id`, `user_id`),
    KEY `cliente_user_user_id_index` (`user_id`),
    CONSTRAINT `cliente_user_cliente_id_foreign`
        FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE,
    CONSTRAINT `cliente_user_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Adiciona cliente_id apenas quando a tabela existe e a coluna ainda nao existe.
DROP PROCEDURE IF EXISTS `sgd_add_cliente_id`;
DELIMITER $$
CREATE PROCEDURE `sgd_add_cliente_id`(IN p_table VARCHAR(64))
BEGIN
    DECLARE v_table_exists INT DEFAULT 0;
    DECLARE v_column_exists INT DEFAULT 0;
    DECLARE v_index_exists INT DEFAULT 0;

    SELECT COUNT(*) INTO v_table_exists
      FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = p_table;

    IF v_table_exists > 0 THEN
        SELECT COUNT(*) INTO v_column_exists
          FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = p_table
           AND COLUMN_NAME = 'cliente_id';

        IF v_column_exists = 0 THEN
            SET @sql_add_column = CONCAT(
                'ALTER TABLE `', REPLACE(p_table, '`', '``'),
                '` ADD COLUMN `cliente_id` BIGINT UNSIGNED NULL'
            );
            PREPARE stmt_add_column FROM @sql_add_column;
            EXECUTE stmt_add_column;
            DEALLOCATE PREPARE stmt_add_column;
        END IF;

        SELECT COUNT(*) INTO v_index_exists
          FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = p_table
           AND COLUMN_NAME = 'cliente_id';

        IF v_index_exists = 0 THEN
            SET @sql_add_index = CONCAT(
                'ALTER TABLE `', REPLACE(p_table, '`', '``'),
                '` ADD INDEX `', REPLACE(p_table, '`', '``'),
                '_cliente_id_index` (`cliente_id`)'
            );
            PREPARE stmt_add_index FROM @sql_add_index;
            EXECUTE stmt_add_index;
            DEALLOCATE PREPARE stmt_add_index;
        END IF;
    END IF;
END$$
DELIMITER ;

CALL `sgd_add_cliente_id`('categorias');
CALL `sgd_add_cliente_id`('chat_messages');
CALL `sgd_add_cliente_id`('chat_threads');
CALL `sgd_add_cliente_id`('demandas');
CALL `sgd_add_cliente_id`('demanda_arquivos');
CALL `sgd_add_cliente_id`('demanda_checklists');
CALL `sgd_add_cliente_id`('demanda_historicos');
CALL `sgd_add_cliente_id`('municipios');
CALL `sgd_add_cliente_id`('secretarias');
CALL `sgd_add_cliente_id`('setores');
CALL `sgd_add_cliente_id`('solicitantes');

DROP PROCEDURE IF EXISTS `sgd_add_cliente_id`;

-- Cadastra Mombaca sem duplicar caso o script seja executado novamente.
INSERT INTO `clientes` (`nome`, `codigo`, `status`, `created_at`, `updated_at`)
VALUES ('Mombaça', 'sgd-mombaca', 'ativo', NOW(), NOW())
ON DUPLICATE KEY UPDATE
    `nome` = VALUES(`nome`),
    `status` = 'ativo',
    `updated_at` = NOW();

SET @cliente_mombaca = (
    SELECT `id`
      FROM `clientes`
     WHERE `codigo` = 'sgd-mombaca'
     LIMIT 1
);

-- Todo registro legado pertence a Mombaca. Registros ja classificados nao sao alterados.
UPDATE `categorias` SET `cliente_id` = @cliente_mombaca WHERE `cliente_id` IS NULL;
UPDATE `chat_messages` SET `cliente_id` = @cliente_mombaca WHERE `cliente_id` IS NULL;
UPDATE `chat_threads` SET `cliente_id` = @cliente_mombaca WHERE `cliente_id` IS NULL;
UPDATE `demandas` SET `cliente_id` = @cliente_mombaca WHERE `cliente_id` IS NULL;
UPDATE `demanda_arquivos` SET `cliente_id` = @cliente_mombaca WHERE `cliente_id` IS NULL;
UPDATE `demanda_checklists` SET `cliente_id` = @cliente_mombaca WHERE `cliente_id` IS NULL;
UPDATE `demanda_historicos` SET `cliente_id` = @cliente_mombaca WHERE `cliente_id` IS NULL;
UPDATE `municipios` SET `cliente_id` = @cliente_mombaca WHERE `cliente_id` IS NULL;
UPDATE `secretarias` SET `cliente_id` = @cliente_mombaca WHERE `cliente_id` IS NULL;
UPDATE `setores` SET `cliente_id` = @cliente_mombaca WHERE `cliente_id` IS NULL;
UPDATE `solicitantes` SET `cliente_id` = @cliente_mombaca WHERE `cliente_id` IS NULL;

-- Libera todos os usuarios atuais para Mombaca.
-- VTipoUser=A recebe permissao de administrador; os demais recebem usuario.
INSERT INTO `cliente_user`
    (`cliente_id`, `user_id`, `permissao`, `created_at`, `updated_at`)
SELECT
    @cliente_mombaca,
    `users`.`id`,
    CASE WHEN `users`.`VTipoUser` = 'A' THEN 'admin' ELSE 'usuario' END,
    NOW(),
    NOW()
FROM `users`
ON DUPLICATE KEY UPDATE
    `updated_at` = VALUES(`updated_at`);

SET FOREIGN_KEY_CHECKS = @OLD_FOREIGN_KEY_CHECKS;

-- Conferencia: todos os valores sem_cliente devem ser zero.
SELECT `id`, `nome`, `codigo`, `status` FROM `clientes` ORDER BY `id`;

SELECT `permissao`, COUNT(*) AS `total_usuarios`
  FROM `cliente_user`
 GROUP BY `permissao`
 ORDER BY `permissao`;

SELECT 'categorias' AS `tabela`, COUNT(*) AS `sem_cliente` FROM `categorias` WHERE `cliente_id` IS NULL
UNION ALL SELECT 'chat_messages', COUNT(*) FROM `chat_messages` WHERE `cliente_id` IS NULL
UNION ALL SELECT 'chat_threads', COUNT(*) FROM `chat_threads` WHERE `cliente_id` IS NULL
UNION ALL SELECT 'demandas', COUNT(*) FROM `demandas` WHERE `cliente_id` IS NULL
UNION ALL SELECT 'demanda_arquivos', COUNT(*) FROM `demanda_arquivos` WHERE `cliente_id` IS NULL
UNION ALL SELECT 'demanda_checklists', COUNT(*) FROM `demanda_checklists` WHERE `cliente_id` IS NULL
UNION ALL SELECT 'demanda_historicos', COUNT(*) FROM `demanda_historicos` WHERE `cliente_id` IS NULL
UNION ALL SELECT 'municipios', COUNT(*) FROM `municipios` WHERE `cliente_id` IS NULL
UNION ALL SELECT 'secretarias', COUNT(*) FROM `secretarias` WHERE `cliente_id` IS NULL
UNION ALL SELECT 'setores', COUNT(*) FROM `setores` WHERE `cliente_id` IS NULL
UNION ALL SELECT 'solicitantes', COUNT(*) FROM `solicitantes` WHERE `cliente_id` IS NULL;
