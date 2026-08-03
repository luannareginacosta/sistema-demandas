<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class UsarConexaoMunicipio
{
   
   public function handle($request, Closure $next)
    {
        if (session()->has('municipio_banco')) {
            config([
                'database.connections.municipio_dinamico.database' => session('municipio_banco'),
                'database.connections.municipio_dinamico.username' => session('municipio_user'),
                'database.connections.municipio_dinamico.password' => session('municipio_pass'),
            ]);

            DB::purge('municipio_dinamico');
            DB::reconnect('municipio_dinamico');

            config(['database.default' => 'municipio_dinamico']); // opcional
        }

        return $next($request);
    }
}
