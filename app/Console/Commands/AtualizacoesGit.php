<?php

namespace App\Console\Commands;

use App\Services\Atualizacoes\ImportadorGit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Mesmo que o botao "Buscar no Git" do Controle de atualizacoes.
 * Pode rodar no fim do deploy (como o usuario dono da pasta):
 *   php artisan sgd:atualizacoes-git
 */
class AtualizacoesGit extends Command
{
    protected $signature = 'sgd:atualizacoes-git';

    protected $description = 'Busca no Git os commits novos e cria os registros para conferir no Controle de atualizações';

    public function handle(ImportadorGit $importador): int
    {
        if (!Schema::hasTable('sgd_atualizacoes')) {
            $this->error('Rode antes no banco o database/sql/2026-11-23-controle-atualizacoes.sql.');

            return self::FAILURE;
        }

        try {
            $r = $importador->importar();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info($r['commits']
            ? $r['commits'] . ' commit(s) novo(s) viraram ' . $r['registros'] . ' registro(s) para conferir no Controle de atualizações.'
            : 'Nada novo no Git: todos os commits já estão no Controle de atualizações.');

        return self::SUCCESS;
    }
}
