<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('convenio_financeiros', function (Blueprint $t) {
            $t->id();

            // FK: tipos compatíveis com convenios.id (bigint unsigned)
            // Use nome explícito para a FK (evita errno 121)
            $t->unsignedBigInteger('convenio_id');

            // Lançamento financeiro (execução)
            $t->enum('tipo', ['EMPENHO','LIQUIDACAO','PAGAMENTO','RECEBIMENTO']);
            $t->date('data');
            $t->decimal('valor', 15, 2);

            // Metadados opcionais
            $t->string('fonte_recurso')->nullable();
            $t->string('documento')->nullable(); // ex.: NE, NL, OB, etc.
            $t->text('observacao')->nullable();

            $t->timestamps();

            // Índices úteis (com nomes explícitos)
            $t->index(['convenio_id', 'tipo'], 'idx_fin_convenio_tipo');
            $t->index(['convenio_id', 'data'], 'idx_fin_convenio_data');

            // FK nomeada explicitamente
            $t->foreign('convenio_id', 'fk_financeiros_convenio')
              ->references('id')->on('convenios')
              ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        // Remover FK nomeada antes de dropar a tabela
        Schema::table('convenio_financeiros', function (Blueprint $t) {
            // Se a tabela existir, drope a FK e índices criados
            try { $t->dropForeign('fk_financeiros_convenio'); } catch (\Throwable $e) {}
            try { $t->dropIndex('idx_fin_convenio_tipo'); } catch (\Throwable $e) {}
            try { $t->dropIndex('idx_fin_convenio_data'); } catch (\Throwable $e) {}
        });

        Schema::dropIfExists('convenio_financeiros');
    }
};
