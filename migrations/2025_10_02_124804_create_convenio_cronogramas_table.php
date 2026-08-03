<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('convenio_cronogramas', function (Blueprint $t) {
            $t->id();

            // FK com tipos compatíveis (bigint unsigned) e nome explícito
            $t->unsignedBigInteger('convenio_id');

            // identificação da parcela planejada
            $t->unsignedInteger('parcela')->nullable();
            $t->string('competencia', 7)->nullable();   // AAAA-MM (ex.: 2025-10)
            $t->date('data_prevista')->nullable();

            // valores
            $t->decimal('valor_previsto', 15, 2)->default(0);
            $t->decimal('valor_executado', 15, 2)->default(0);

            $t->enum('status', ['PREVISTO','EXECUTADO','ATRASADO'])->default('PREVISTO');
            $t->text('observacao')->nullable();

            $t->timestamps();

            // Índices com nomes explícitos
            $t->index(['convenio_id', 'status'], 'idx_crono_convenio_status');
            $t->index(['convenio_id', 'data_prevista'], 'idx_crono_convenio_data');
            $t->index(['convenio_id', 'competencia'], 'idx_crono_convenio_comp');
            $t->index(['convenio_id', 'parcela'], 'idx_crono_convenio_parcela');

            // FK nomeada (evita errno 121)
            $t->foreign('convenio_id', 'fk_cronogramas_convenio')
              ->references('id')->on('convenios')
              ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        // Remover FK/índices antes de dropar a tabela (para evitar erros em ambientes já parcialmente migrados)
        if (Schema::hasTable('convenio_cronogramas')) {
            Schema::table('convenio_cronogramas', function (Blueprint $t) {
                try { $t->dropForeign('fk_cronogramas_convenio'); } catch (\Throwable $e) {}
                try { $t->dropIndex('idx_crono_convenio_status'); } catch (\Throwable $e) {}
                try { $t->dropIndex('idx_crono_convenio_data'); } catch (\Throwable $e) {}
                try { $t->dropIndex('idx_crono_convenio_comp'); } catch (\Throwable $e) {}
                try { $t->dropIndex('idx_crono_convenio_parcela'); } catch (\Throwable $e) {}
            });
        }

        Schema::dropIfExists('convenio_cronogramas');
    }
};
