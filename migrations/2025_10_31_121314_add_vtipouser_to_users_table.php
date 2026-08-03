<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'VTipoUser')) {
                $table->char('VTipoUser', 1)
                    ->default('S') // C = cidadão, S = servidor
                    ->comment('C = cidadao, S = servidor')
                    ->after('password');

                $table->index('VTipoUser');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'VTipoUser')) {
                // Remove o índice antes de dropar a coluna
                $table->dropIndex(['VTipoUser']);
                $table->dropColumn('VTipoUser');
            }
        });
    }
};
