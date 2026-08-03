<?php
// database/migrations/2025_10_30_000000_create_demanda_arquivos_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('demanda_arquivos', function (Blueprint $table) {
      $table->id();
      $table->foreignId('demanda_id')->constrained('demandas')->onDelete('cascade');
      $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
      $table->string('nome_original');
      $table->string('path');          // storage path (public)
      $table->string('mime', 120)->nullable();
      $table->unsignedBigInteger('size')->default(0);
      $table->timestamps();
    });
  }
  public function down(): void {
    Schema::dropIfExists('demanda_arquivos');
  }
};
