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
           Schema::create('contrato_medicoes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('contrato_id')
                  ->constrained('contratos')
                  ->cascadeOnDelete();

            $table->string('numero')->nullable();        // nº da medição
            $table->string('periodo')->nullable();       // ex.: "01/2025"
            $table->decimal('valor_medido', 15, 2)->nullable();
            $table->string('nota_fiscal')->nullable();
            $table->date('data_pagamento')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contrato_medicoes');
    }
};
