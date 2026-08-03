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
    Schema::table('demanda_historicos', function (Blueprint $table) {
        $table->foreignId('destinatario_id')->nullable()
              ->constrained('users')
              ->onDelete('set null');
    });
}

public function down(): void
{
    Schema::table('demanda_historicos', function (Blueprint $table) {
        $table->dropConstrainedForeignId('destinatario_id');
    });
}

};
