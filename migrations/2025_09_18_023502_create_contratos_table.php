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
      Schema::create('contratos', function (Blueprint $table) {
            $table->id();

            // FK para projetos (ok)
            $table->foreignId('projeto_id')
                  ->constrained('projetos')
                  ->cascadeOnDelete();

            // ⚠️ FK para agentes (não 'empresas')
            // Isso assume que agentes.id é BIGINT UNSIGNED (bigIncrements).
            $table->foreignId('empresa_id')
                  ->constrained('agentes') // <- trocado aqui
                  ->cascadeOnDelete();

            $table->string('numero_contrato')->nullable();
            $table->enum('modalidade', ['dispensa','inexigibilidade','pregao','concorrencia'])->nullable();
            $table->string('processo_licitatorio')->nullable();

            $table->text('objeto_resumido')->nullable();

            $table->date('data_assinatura')->nullable();
            $table->date('vigencia_inicio')->nullable();
            $table->date('vigencia_fim')->nullable();
            $table->unsignedInteger('prazo_execucao_dias')->nullable();

            $table->decimal('valor_inicial', 15, 2)->nullable();
            $table->decimal('valor_atualizado', 15, 2)->nullable();

            $table->enum('status', ['vigente','encerrado','rescindido','suspenso'])->default('vigente');

            $table->string('garantia')->nullable();
            $table->string('indice_reajuste')->nullable();
            $table->string('publicacao_diario')->nullable();
            $table->text('observacoes')->nullable();

            $table->timestamps();
        });

        // Opcional: índice para buscas por empresa
        Schema::table('contratos', function (Blueprint $table) {
            $table->index('empresa_id', 'contratos_empresa_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contratos');
    }
};