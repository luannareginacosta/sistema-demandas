<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
 ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
      $middleware->alias([
    'cliente.selecionado' => \App\Http\Middleware\CheckSelectedCliente::class,
                'master' => \App\Http\Middleware\EnsureUserIsMaster::class,
                'citizen.self'   => \App\Http\Middleware\AllowCitizenSelf::class,
                // Área administrativa: só com a senha do administrativo (bases, Central de Atualizações e Cobranças)
                'administrativo' => \App\Http\Middleware\LiberaAdministrativo::class,

]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
