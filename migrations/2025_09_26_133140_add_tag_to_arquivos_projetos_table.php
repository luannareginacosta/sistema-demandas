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
         Schema::table('arquivos_projetos', function (Blueprint $table) {
            if (!Schema::hasColumn('arquivos_projetos', 'descricao')) {
                $table->string('descricao')->nullable()->after('nome');
            }
            $table->string('tag', 30)->nullable()->after('descricao');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('arquivos_projetos', function (Blueprint $table) {
            //
        });
    }
};
