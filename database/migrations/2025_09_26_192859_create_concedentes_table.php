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
        Schema::create('concedentes', function (Blueprint $table) {
    $table->id();
    $table->string('descricao', 150);
    $table->enum('esfera', ['federal', 'estadual', 'municipal', 'privado'])->index();
    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('concedentes');
    }
};
