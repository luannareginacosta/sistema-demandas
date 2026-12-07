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
        Schema::create('convenios', function (Blueprint $table) {
          $table->id();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->string('numero')->nullable();
            $table->string('orgao_concedente')->nullable();
            $table->string('objeto_resumido')->nullable();
            $table->decimal('valor_global', 15, 2)->nullable();
            $table->decimal('contrapartida', 15, 2)->default(0);
            $table->date('vigencia_inicio')->nullable();
            $table->date('vigencia_fim')->nullable();
            $table->enum('situacao', ['em_formalizacao','assinado'])->default('em_formalizacao');
            $table->string('documento_pdf')->nullable(); // path no storage
            $table->text('observacoes')->nullable();
            $table->json('meta')->nullable(); // cronograma, campos extras futuramente
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('convenios');
    }
};
