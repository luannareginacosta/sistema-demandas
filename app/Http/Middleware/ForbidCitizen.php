<?php


// app/Http/Middleware/ForbidCitizen.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ForbidCitizen
{
    public function handle(Request $request, Closure $next)
    {
        $tipo = auth()->user()->VTipoUser ?? auth()->user()->vtipo_user ?? null;
        if ($tipo === 'C') {
            abort(403, 'Acesso negado para cidadãos.');
        }
        return $next($request);
    }
}
