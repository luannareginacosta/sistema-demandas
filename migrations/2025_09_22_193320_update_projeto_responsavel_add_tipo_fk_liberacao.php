<?php
// database/migrations/2025_09_22_120000_update_projeto_responsavel_add_tipo_fk_liberacao.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('projeto_responsavel', function (Blueprint $table) {
            // Novo FK para tipos_responsabilidade
            $table->foreignId('tipo_responsabilidade_id')
                  ->nullable()
                  ->after('agente_id')
                  ->constrained('tipos_responsabilidade')
                  ->nullOnDelete()
                  ->cascadeOnUpdate();

            // Novos campos de liberação
            $table->string('tipo_liberacao')->nullable()->after('principal');
            $table->string('numero_liberacao', 100)->nullable()->after('tipo_liberacao');

            // Índice útil para buscas por liberação
            $table->index(['tipo_liberacao', 'numero_liberacao'], 'idx_pr_liberacao');
        });

        // >>> OPCIONAL: remover a coluna antiga 'papel'
        // Requer doctrine/dbal se teu Laravel não suportar dropColumn nativamente
        if (Schema::hasColumn('projeto_responsavel', 'papel')) {
            Schema::table('projeto_responsavel', function (Blueprint $table) {
                $table->dropColumn('papel');
            });
        }
    }

    public function down(): void
    {
        // Recria 'papel' (rollback simples)
        if (!Schema::hasColumn('projeto_responsavel', 'papel')) {
            Schema::table('projeto_responsavel', function (Blueprint $table) {
                $table->string('papel')->nullable()->after('agente_id');
            });
        }

        Schema::table('projeto_responsavel', function (Blueprint $table) {
            // Remover índices
            $table->dropIndex('idx_pr_liberacao');

            // Remover FK e coluna
            $table->dropForeign(['tipo_responsabilidade_id']);
            $table->dropColumn(['tipo_responsabilidade_id', 'tipo_liberacao', 'numero_liberacao']);
        });
    }
};
