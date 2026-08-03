<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            // Campo booleano: 0 = não, 1 = sim
            $table->boolean('VConvenio')
                  ->default(false)
                  ->comment('Indica se o projeto possui convênio (1=sim,0=não)');
                  // ->after('Status'); // opcional: ajuste a coluna de referência se quiser
        });

        // (Opcional) backfill: marca como true se existir convênio vinculado
        // Ajuste nomes/relacionamentos se necessário.
        if (Schema::hasTable('convenios')) {
            DB::statement("
                UPDATE projetos p
                SET VConvenio = EXISTS (
                    SELECT 1 FROM convenios c WHERE c.projeto_id = p.id
                )
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            //
        });
    }
};
