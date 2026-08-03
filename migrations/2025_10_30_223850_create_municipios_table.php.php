<?php

// database/migrations/2025_10_30_000000_create_municipios_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('municipios', function (Blueprint $table) {
            $table->id();
            $table->string('nome');                 // "Juazeiro do Norte"
            $table->string('endereco')->nullable(); // endereço completo
            $table->string('foto')->nullable();     // path da imagem (storage)
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('municipios');
    }
};
