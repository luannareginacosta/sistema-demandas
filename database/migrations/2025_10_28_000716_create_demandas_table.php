<?php

// database/migrations/2025_10_27_000001_create_demandas_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('demandas', function (Blueprint $t) {
            $t->id();
            $t->string('titulo');
            $t->text('descricao')->nullable();

            $t->unsignedBigInteger('setor_id')->nullable();
            $t->unsignedBigInteger('responsavel_id')->nullable(); // users.id
            $t->unsignedBigInteger('solicitante_id')->nullable(); // solicitantes.id
            $t->unsignedBigInteger('user_id'); // criador

            $t->date('data_inicio')->nullable();
            $t->date('data_fim')->nullable();
            $t->unsignedInteger('qtde_dias')->default(0);

            $t->string('protocolo')->nullable()->index();
            $t->enum('status', ['pendente','standby','encaminhado','concluido'])->default('pendente');

            $t->timestamps(); // data do cadastro atualizado automaticamente
        });
    }
    public function down(): void {
        Schema::dropIfExists('demandas');
    }
};
