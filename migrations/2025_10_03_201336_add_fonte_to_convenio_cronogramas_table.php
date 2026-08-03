<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
          Schema::table('convenio_cronogramas', function (Blueprint $table) {
            // Adiciona a coluna logo após convenio_id
            $table->string('fonte', 20)
                  ->default('REPASSE')
                  ->after('convenio_id'); // valores esperados: REPASSE | CONTRAPARTIDA

            // Índice auxiliar para consultas por convênio e fonte
            $table->index(['convenio_id', 'fonte'], 'cc_convenio_fonte_idx');
        });

        // Se quiser garantir que linhas antigas fiquem com valor consistente (opcional, pois já tem default):
        // DB::table('convenio_cronogramas')->whereNull('fonte')->update(['fonte' => 'REPASSE']);
    }

    public function down(): void
    {
        Schema::table('convenio_cronogramas', function (Blueprint $table) {
            // Remover o índice e a coluna
            $table->dropIndex('cc_convenio_fonte_idx'); // mesmo nome usado no up()
            $table->dropColumn('fonte');
        });
    }
};