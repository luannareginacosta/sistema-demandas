<?php
// database/migrations/2025_11_03_000000_create_secretarias_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('secretarias', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('sigla', 20)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('secretarias');
    }
};
