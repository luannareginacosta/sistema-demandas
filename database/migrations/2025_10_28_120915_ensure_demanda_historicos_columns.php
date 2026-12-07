<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('demanda_historicos')) {
            Schema::create('demanda_historicos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('demanda_id');   // sem FK (você falou que amarra “na mão”)
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('acao', 50);                 // ex.: criou, encaminhou, concluiu, pausou
                $table->text('obs')->nullable();            // observação opcional
                $table->timestamps();

                $table->index('demanda_id');
                $table->index('user_id');
            });
        } else {
            Schema::table('demanda_historicos', function (Blueprint $table) {
                if (!Schema::hasColumn('demanda_historicos', 'demanda_id')) {
                    $table->unsignedBigInteger('demanda_id')->after('id');
                    $table->index('demanda_id');
                }
                if (!Schema::hasColumn('demanda_historicos', 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable()->after('demanda_id');
                    $table->index('user_id');
                }
                if (!Schema::hasColumn('demanda_historicos', 'acao')) {
                    $table->string('acao', 50)->after('user_id');
                }
                if (!Schema::hasColumn('demanda_historicos', 'obs')) {
                    $table->text('obs')->nullable()->after('acao');
                }
                if (!Schema::hasColumn('demanda_historicos', 'created_at')) {
                    $table->timestamps();
                }
            });
        }
    }

    public function down(): void
    {
        // Se quiser apenas remover as colunas criadas, adapte aqui.
        Schema::dropIfExists('demanda_historicos');
    }
};
