<?php

// database/migrations/2025_10_27_000004_create_demanda_arquivos_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('demanda_arquivos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('demanda_id');
            $t->string('path');
            $t->string('nome_original')->nullable();
            $t->unsignedBigInteger('user_id'); // quem anexou
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('demanda_arquivos');
    }
};
