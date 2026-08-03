<?php

// database/migrations/xxxx_xx_xx_xxxxxx_add_campos_extras_users.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users','data_nascimento')) {
                $table->date('data_nascimento')->nullable()->after('email');
            }
            if (!Schema::hasColumn('users','cpf')) {
                $table->string('cpf', 14)->nullable()->unique()->after('data_nascimento');
            }
            if (!Schema::hasColumn('users','cargo')) {
                $table->string('cargo', 120)->nullable()->after('cpf');
            }
            if (Schema::hasColumn('users','VTipoUser')) {
                // Ajusta o enum para aceitar 'A'
                $table->string('VTipoUser', 1)->default('S')->change(); // garantir 1 char
                // (Se usar ENUM nativo no MySQL, use alteração de enum conforme seu padrão)
            } else {
                $table->string('VTipoUser', 1)->default('S')->after('cargo'); // 'S','C','A'
            }
        });
    }

    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users','cargo')) $table->dropColumn('cargo');
            if (Schema::hasColumn('users','cpf')) $table->dropColumn('cpf');
            if (Schema::hasColumn('users','data_nascimento')) $table->dropColumn('data_nascimento');
            // Opcional reverter VTipoUser
        });
    }
};
