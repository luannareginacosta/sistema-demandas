<?php
// database/migrations/2025_11_03_000001_add_secretaria_to_setores_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('setores', function (Blueprint $table) {
            $table->foreignId('secretaria_id')
                  ->nullable()
                  ->constrained('secretarias')
                  ->nullOnDelete()
                  ->after('nome'); // ajuste a coluna conforme seu schema
        });
    }
    public function down(): void {
        Schema::table('setores', function (Blueprint $table) {
            $table->dropConstrainedForeignId('secretaria_id');
        });
    }
};
