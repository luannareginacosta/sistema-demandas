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
    { Schema::create('fotos_projetos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projeto_id')
                ->constrained('projetos')
                ->cascadeOnDelete();

            $table->string('caminho');           // ex: storage/projetos/123/fotos/abc.jpg
            $table->string('legenda')->nullable();
            $table->json('meta')->nullable();     // ex: {"width":1920,"height":1080}

            $table->timestamps();

            $table->index('projeto_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fotos_projetos');
    }
};
