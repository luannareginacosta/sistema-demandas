<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setores', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();        // nome do setor
            $table->string('sigla', 20)->nullable(); // sigla opcional
            $table->string('descricao')->nullable(); // descrição opcional
            $table->boolean('ativo')->default(true); // se o setor está ativo
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setores');
    }
};
