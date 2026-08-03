<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('licitacoes', function (Blueprint $table) {
            $table->id();

            // 🔗 Relacionamentos
            $table->foreignId('projeto_id')->nullable()
                ->constrained('projetos')->nullOnDelete();
            $table->foreignId('convenio_id')->nullable()
                ->constrained('convenios')->nullOnDelete();
            // “Empresa” é um Agente (tipo='empresa') no seu sistema
            $table->foreignId('empresa_vencedora_id')->nullable()
                ->constrained('agentes')->nullOnDelete();

            // 🧾 Identificação
            $table->string('numero_processo')->nullable();
            $table->string('modalidade')->nullable(); // pregão|concorrência|dispensa|...
            $table->string('objeto')->nullable();

            // 🗓️ Datas
            $table->date('data_abertura')->nullable();
            $table->date('data_homologacao')->nullable();

            // 💰 Valores
            $table->decimal('valor_estimado', 15, 2)->nullable();
            $table->decimal('valor_homologado', 15, 2)->nullable();

            // ⚙️ Status & Situação
            $table->enum('status', ['aberta','fechada'])->default('aberta');
            $table->enum('situacao', [
                'em_andamento','homologada','fracassada','deserta','revogada','cancelada','suspensa'
            ])->default('em_andamento');

            // 🌐 Portal & observação
            $table->string('portal_link')->nullable(); // link do portal de licitações do município
            $table->text('observacao')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // 🔎 Índices úteis
            $table->index(['status','situacao']);
            $table->index('modalidade');
            $table->unique(['projeto_id','numero_processo']); // evita duplicidade dentro do mesmo projeto
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('licitacoes');
    }
};
