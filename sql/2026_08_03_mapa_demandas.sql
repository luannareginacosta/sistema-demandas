-- Execute no banco u786404641_sgdemandas.
-- Faca backup antes da alteracao.

ALTER TABLE `demandas`
    ADD COLUMN `latitude` DECIMAL(10,7) NULL AFTER `endereco`,
    ADD COLUMN `longitude` DECIMAL(10,7) NULL AFTER `latitude`,
    ADD COLUMN `geocoded_at` TIMESTAMP NULL DEFAULT NULL AFTER `longitude`,
    ADD COLUMN `geocode_status` VARCHAR(20) NULL AFTER `geocoded_at`,
    ADD INDEX `demandas_cliente_geo_index` (`cliente_id`, `latitude`, `longitude`),
    ADD INDEX `demandas_geocode_status_index` (`geocode_status`);

SELECT COUNT(*) AS `enderecos_para_geocodificar`
FROM `demandas`
WHERE `endereco` IS NOT NULL
  AND TRIM(`endereco`) <> ''
  AND (`latitude` IS NULL OR `longitude` IS NULL);
