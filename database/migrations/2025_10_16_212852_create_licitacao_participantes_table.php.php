<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('licitacao_participantes', function (Blueprint $table) {
            $table->id();

            // 🔗 Relacionamentos
            $table->foreignId('licitacao_id')->constrained('licitacoes')->cascadeOnDelete();
            // Empresa participante = agente
            $table->foreignId('agente_id')->constrained('agentes')->restrictOnDelete();

            // 💰 Proposta da empresa
            $table->decimal('valor_proposta', 15, 2)->nullable();
            $table->unsignedInteger('classificacao')->nullable(); // 1 = 1º lugar
            $table->boolean('habilitada')->default(true);

            $table->text('observacao')->nullable();

            $table->timestamps();

            // 🛡️ Regras/Índices
            $table->unique(['licitacao_id','agente_id']);   // não repetir a mesma empresa na mesma licitação
            $table->index(['licitacao_id','classificacao']); // ranking rápido
            $table->index('agente_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('licitacao_participantes');
    }
};
