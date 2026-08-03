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
       Schema::create('arquivos_projetos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projeto_id')
                ->constrained('projetos')
                ->cascadeOnDelete();

            $table->string('caminho');           // ex: storage/projetos/123/docs/edital.pdf
            $table->string('nome')->nullable();  // nome amigável para exibição
            $table->string('mime')->nullable();  // ex: application/pdf, image/jpeg
            $table->unsignedBigInteger('tamanho')->nullable(); // bytes
            $table->json('meta')->nullable();    // campos extras

            $table->timestamps();

            $table->index('projeto_id');
        });
    
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arquivos_projetos');
    }
};
