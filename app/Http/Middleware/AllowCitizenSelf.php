<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class AllowCitizenSelf
{
    public function handle(Request $request, Closure $next)
    {
        $auth = $request->user();
        if (!$auth) abort(401);

        // Param "user" da rota (binding ou id)
        $param = $request->route('user');
        $targetId = $param instanceof User ? $param->id : (int) $param;

        // Cidadão só pode acessar o próprio registro
        $tipo = $auth->VTipoUser ?? $auth->vtipo_user ?? null;
        if ($tipo === 'C' && (int) $targetId !== (int) $auth->id) {
            abort(403, 'Acesso negado para cidadãos.');
        }

        return $next($request);
    }
}
