<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tenantTables = [
        'categorias', 'chat_messages', 'chat_threads', 'demandas', 'demanda_arquivos',
        'demanda_checklists', 'demanda_historicos', 'municipios', 'secretarias', 'setores',
        'solicitantes',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('clientes')) {
        Schema::create('clientes', function (Blueprint $table): void {
            $table->id();
            $table->string('nome');
            $table->string('codigo', 100)->unique();
            $table->string('status', 20)->default('ativo');
            $table->string('logo')->nullable();
            $table->timestamps();
        });
        }

        if (!Schema::hasTable('cliente_user')) {
        Schema::create('cliente_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('permissao', 30)->default('usuario');
            $table->timestamps();
            $table->unique(['cliente_id', 'user_id']);
        });
        }

        foreach ($this->tenantTables as $tableName) {
            if (!Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'cliente_id')) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('cliente_id')->nullable()->index()->constrained('clientes');
            });
        }

        $now = now();
        DB::table('clientes')->updateOrInsert(
            ['codigo' => 'sgd-mombaca'],
            ['nome' => 'Mombaça', 'status' => 'ativo', 'updated_at' => $now, 'created_at' => $now]
        );
        $clienteId = DB::table('clientes')->where('codigo', 'sgd-mombaca')->value('id');

        foreach ($this->tenantTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'cliente_id')) {
                DB::table($tableName)->whereNull('cliente_id')->update(['cliente_id' => $clienteId]);
            }
        }

        DB::table('users')->orderBy('id')->select(['id', 'VTipoUser'])
            ->chunkById(500, function ($users) use ($clienteId, $now): void {
                $rows = $users->map(fn ($user) => [
                    'cliente_id' => $clienteId,
                    'user_id' => $user->id,
                    'permissao' => $user->VTipoUser === 'A' ? 'admin' : 'usuario',
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();
                if ($rows) {
                    DB::table('cliente_user')->insertOrIgnore($rows);
                }
            });
    }

    public function down(): void
    {
        foreach (array_reverse($this->tenantTables) as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'cliente_id')) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropConstrainedForeignId('cliente_id'));
            }
        }
        Schema::dropIfExists('cliente_user');
        Schema::dropIfExists('clientes');
    }
};
