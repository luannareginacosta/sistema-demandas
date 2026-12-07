-- =====================================================================
-- SGD · Área administrativa (botão "Administrativo" na tela de escolher a base, só perfil Master)
--
-- Rode no banco do SGD (MySQL ou MariaDB), depois do backup:
--   mysql -u USUARIO -p BANCO < 2026-11-26-administrativo.sql
-- Só cria a tabela de configurações do SGD, se ainda não existe. Pode rodar mais de uma vez.
--
-- A senha do administrativo fica aqui só como hash (bcrypt), na chave "administrativo.senha".
-- Quem define a senha é quem tem acesso ao servidor, com:
--   php artisan sgd:senha-administrativo
-- Depois, dá para trocar dentro da área administrativa (pede a senha atual).
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS sgd_configuracoes (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    chave       VARCHAR(100)    NOT NULL,
    valor       TEXT            NULL,
    user_id     BIGINT UNSIGNED NULL,                      -- quem mudou por último (vazio = pelo servidor)
    created_at  TIMESTAMP       NULL DEFAULT NULL,
    updated_at  TIMESTAMP       NULL DEFAULT NULL,
    UNIQUE KEY sgd_configuracoes_chave_unico (chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Conferência: mostra se a senha do administrativo já foi definida (sem mostrar a senha).
SELECT IF(COUNT(*) > 0, 'definida', 'ainda nao definida: rode php artisan sgd:senha-administrativo') AS senha_do_administrativo
  FROM sgd_configuracoes
 WHERE chave = 'administrativo.senha' AND valor IS NOT NULL AND valor <> '';
