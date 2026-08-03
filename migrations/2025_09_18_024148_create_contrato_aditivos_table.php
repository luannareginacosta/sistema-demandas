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
             Schema::create('contrato_aditivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrato_id')->constrained('contratos')->cascadeOnDelete();

            $table->string('tipo'); // prazo, valor, escopo, etc.
            $table->string('numero')->nullable();
            $table->date('data')->nullable();
            $table->decimal('valor', 15, 2)->nullable();
            $table->unsignedInteger('novo_prazo_dias')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contrato_aditivos');
    }
};
