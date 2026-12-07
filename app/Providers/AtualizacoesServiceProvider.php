<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Controle de atualizacoes: area administrativa (so perfil Master) com o que entrou de novo,
 * o que foi ajustado, as telas novas, os relatorios e as mudancas no banco.
 * Tudo da area e registrado aqui, sem mexer nas rotas que ja existem.
 *
 * Para desligar a area inteira, basta tirar esta classe de bootstrap/providers.php.
 */
class AtualizacoesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        // Fica na area administrativa: so Master, com a senha do administrativo
        Route::middleware(['web', 'auth', 'master', 'administrativo'])
            ->prefix('admin/atualizacoes')
            ->name('atualizacoes.')
            ->group(base_path('routes/atualizacoes.php'));
    }
}
