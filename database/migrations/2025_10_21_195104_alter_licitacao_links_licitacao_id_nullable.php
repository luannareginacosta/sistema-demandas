<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Só faz sentido em MySQL/MariaDB
        // 1) Se a coluna existir, soltar FK (se houver) e torná-la NULL
        if (Schema::hasColumn('licitacao_links', 'licitacao_id')) {

            // Descobrir nome da FK atual (se existir) para soltar
            $fk = DB::selectOne("
                SELECT CONSTRAINT_NAME AS name
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'licitacao_links'
                  AND COLUMN_NAME = 'licitacao_id'
                  AND REFERENCED_TABLE_NAME IS NOT NULL
                LIMIT 1
            ");

            if ($fk && isset($fk->name)) {
                // Solta a FK atual
                DB::statement('ALTER TABLE `licitacao_links` DROP FOREIGN KEY `'.$fk->name.'`');
            }

            // 2) Alterar a coluna para permitir NULL
            // Observação: use o tipo correto do seu schema (normalmente BIGINT UNSIGNED)
            DB::statement('ALTER TABLE `licitacao_links` MODIFY `licitacao_id` BIGINT UNSIGNED NULL');

            // 3) Recriar a FK (agora permitindo NULL)
            DB::statement('ALTER TABLE `licitacao_links` 
                ADD CONSTRAINT `licitacao_links_licitacao_id_foreign`
                FOREIGN KEY (`licitacao_id`) REFERENCES `licitacoes`(`id`)
                ON DELETE CASCADE
            ');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('licitacao_links', 'licitacao_id')) {

            // Solta FK atual (se existir)
            $fk = DB::selectOne("
                SELECT CONSTRAINT_NAME AS name
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'licitacao_links'
                  AND COLUMN_NAME = 'licitacao_id'
                  AND REFERENCED_TABLE_NAME IS NOT NULL
                LIMIT 1
            ");
            if ($fk && isset($fk->name)) {
                DB::statement('ALTER TABLE `licitacao_links` DROP FOREIGN KEY `'.$fk->name.'`');
            }

            // ATENÇÃO: reverter para NOT NULL pode falhar se houver NULLs.
            // Para permitir rollback sem erro, primeiro trocamos NULL por 0 (ou algum id válido).
            DB::statement('UPDATE `licitacao_links` SET `licitacao_id` = 0 WHERE `licitacao_id` IS NULL');

            // Volta a coluna para NOT NULL (usa DEFAULT 0 para não quebrar)
            DB::statement('ALTER TABLE `licitacao_links` MODIFY `licitacao_id` BIGINT UNSIGNED NOT NULL DEFAULT 0');

            // Recria FK apontando para `licitacoes(id)`; se usar DEFAULT 0, não dá pra ter FK válida.
            // Normalmente você não quer esse "down", mas deixo comentado:
            // DB::statement('ALTER TABLE `licitacao_links`
            //     ADD CONSTRAINT `licitacao_links_licitacao_id_foreign`
            //     FOREIGN KEY (`licitacao_id`) REFERENCES `licitacoes`(`id`)
            //     ON DELETE CASCADE
            // ');
        }
    }
};
