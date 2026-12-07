<?php
// database/migrations/2025_10_21_000000_create_licitacao_links_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('licitacao_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('licitacao_id')->constrained('licitacoes')->cascadeOnDelete();
            $table->string('descricao', 200);
            $table->string('url', 2048);
            $table->unsignedInteger('ordem')->default(1);
            $table->timestamps();
        });

        // (Opcional) se existir coluna antiga:
        if (Schema::hasColumn('licitacoes', 'portal_link')) {
            Schema::table('licitacoes', function (Blueprint $table) {
                $table->dropColumn('portal_link');
            });
        }
    }

    public function down(): void {
        // (Se você não quiser perder dados na reversão, remova o dropColumn acima)
        if (!Schema::hasColumn('licitacoes', 'portal_link')) {
            Schema::table('licitacoes', function (Blueprint $table) {
                $table->string('portal_link')->nullable();
            });
        }
        Schema::dropIfExists('licitacao_links');
    }
};
