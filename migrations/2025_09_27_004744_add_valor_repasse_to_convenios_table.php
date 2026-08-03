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
         Schema::table('convenios', function (Blueprint $table) {
            if (!Schema::hasColumn('convenios','valor_repasse')) {
                $table->decimal('valor_repasse', 15, 2)->default(0)->after('objeto_resumido');
            }
            // opcional: se ainda existir esse campo de texto antigo
            if (Schema::hasColumn('convenios','orgao_concedente')) {
                $table->dropColumn('orgao_concedente');
            }
        });
    }
    public function down(): void {
        Schema::table('convenios', function (Blueprint $table) {
            if (Schema::hasColumn('convenios','valor_repasse')) {
                $table->dropColumn('valor_repasse');
            }
            // $table->string('orgao_concedente')->nullable(); // só se quiser recriar
        });
    }
};
