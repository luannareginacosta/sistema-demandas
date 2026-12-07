<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Garante a coluna
        if (!Schema::hasColumn('licitacao_links', 'convenio_id')) {
            Schema::table('licitacao_links', function (Blueprint $table) {
                $table->unsignedBigInteger('convenio_id')->nullable()->after('licitacao_id');
            });
        }

        // 2) Se a coluna existe e ainda não há FK, cria a FK
        if (Schema::hasColumn('licitacao_links', 'convenio_id')) {
            $fkExists = DB::selectOne("
                SELECT CONSTRAINT_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'licitacao_links'
                  AND COLUMN_NAME = 'convenio_id'
                  AND REFERENCED_TABLE_NAME IS NOT NULL
                LIMIT 1
            ");

            if (!$fkExists) {
                Schema::table('licitacao_links', function (Blueprint $table) {
                    $table->foreign('convenio_id')
                          ->references('id')->on('convenios')
                          ->onDelete('cascade');
                });
            }
        }
    }

    public function down(): void
    {
        // 1) Tenta dropar a FK (se existir)
        if (Schema::hasColumn('licitacao_links', 'convenio_id')) {
            try {
                Schema::table('licitacao_links', function (Blueprint $table) {
                    // usa o nome padrão gerado pelo Laravel: licitacao_links_convenio_id_foreign
                    $table->dropForeign(['convenio_id']);
                });
            } catch (\Throwable $e) {
                // ignora se não existir/for diferente
            }

            // 2) Dropa a coluna
            Schema::table('licitacao_links', function (Blueprint $table) {
                $table->dropColumn('convenio_id');
            });
        }
    }
};
