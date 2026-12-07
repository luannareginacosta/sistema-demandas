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
       Schema::create('projeto_responsavel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->foreignId('agente_id')->constrained('agentes')->cascadeOnDelete();
            $table->string('papel')->nullable();        // Ex.: Coordenador, Analista
            $table->boolean('principal')->default(false);
            $table->date('inicio')->nullable();
            $table->date('fim')->nullable();
            $table->text('observacao')->nullable();
            $table->timestamps();

            $table->unique(['projeto_id','agente_id']); // Evita duplicidade
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projeto_responsavel');
    }
};
