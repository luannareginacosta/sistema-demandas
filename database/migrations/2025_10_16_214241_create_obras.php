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
        Schema::create('obras', function (Blueprint $table) {
    $table->id();
    $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();

    $table->string('numero_os')->nullable();
    $table->string('descricao')->nullable();
    $table->string('situacao')->nullable(); // planejada|em_execucao|concluida...
    $table->date('data_inicio')->nullable();
    $table->date('data_fim')->nullable();
    $table->decimal('valor_previsto', 15, 2)->nullable();
    $table->decimal('valor_executado', 15, 2)->nullable();
    $table->text('observacao')->nullable();

    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('obras');
    }
};
