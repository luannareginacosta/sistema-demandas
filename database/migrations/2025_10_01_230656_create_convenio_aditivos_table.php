<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
    {
        Schema::create('convenio_aditivos', function (Blueprint $table) {
            $table->id();

            // FK para convenios
            $table->foreignId('convenio_id')
                  ->constrained('convenios')
                  ->cascadeOnDelete()
                  ->index();

            // Identificação
            $table->string('numero', 100)->nullable();
            $table->date('data_assinatura')->nullable();

            // Classificação e status
            $table->enum('tipo', ['PRORROGACAO','VALOR','REMANEJAMENTO','OUTRO'])
                  ->default('OUTRO')
                  ->index();
            $table->enum('status', ['RASCUNHO','VIGENTE','REVOGADO'])
                  ->default('VIGENTE')
                  ->index();

            // Vigência (prorrogação/ajuste de prazo)
            $table->date('novo_vigencia_inicio')->nullable()->index();
            $table->date('novo_vigencia_fim')->nullable()->index();

            // Valores (acréscimos ao convênio base)
            $table->decimal('acrescimo_repasse', 15, 2)->default(0);
            $table->decimal('acrescimo_contrapartida', 15, 2)->default(0);
            // calculado no Model (booted::saving) = repasse + contrapartida
            $table->decimal('acrescimo_global', 15, 2)->default(0);

            // Anexo e justificativa
            $table->string('documento_pdf')->nullable();
            $table->text('justificativa')->nullable();

            $table->timestamps();

            // Índices úteis de consulta
            $table->index(['convenio_id', 'status']);
            $table->index(['convenio_id', 'data_assinatura']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('convenio_aditivos');
    }
};
