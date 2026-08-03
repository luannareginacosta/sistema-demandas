<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void
  {
    Schema::create('contratos', function (Blueprint $t) {
      $t->id();

      // Relações (opcionais neste momento do projeto)
      $t->foreignId('licitacao_id')->nullable()
        ->constrained('licitacoes')->nullOnDelete();
      $t->foreignId('obra_id')->nullable()
        ->constrained('obras')->nullOnDelete();

      // Identificação básica
      $t->string('numero', 100)->nullable(); // nº/identificador do contrato

      // Natureza do objeto e modo de execução
      $t->enum('tipo_info', [
        'obra','manutencao','reparo','ampliacao','construcao','modernizacao','reforma'
      ])->index();

      $t->enum('tipo_execucao', [
        'simplificada','completa'
      ])->default('simplificada')->index();

      // Valor e prazo
      $t->decimal('valor_total', 18, 2);
      $t->date('data_inicio')->nullable();
      $t->date('data_fim')->nullable();
      $t->integer('prazo_dias')->nullable();

      // Situação do contrato
      $t->enum('status', ['ativo','suspenso','encerrado','distratado'])
        ->default('ativo')->index();

      $t->timestamps();
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('contratos');
  }
};
