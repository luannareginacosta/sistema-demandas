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
    {Schema::table('fotos_projetos', function (Blueprint $table) {
            // string curta com índice para filtros
            $table->string('tag', 30)
                  ->nullable()
                  ->comment('Categoria da foto: convenio, obra, visita, documento, etc.')
                  ->after('legenda');
            $table->index('tag');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fotos_projetos', function (Blueprint $table) {
            //
        });
    }
};
