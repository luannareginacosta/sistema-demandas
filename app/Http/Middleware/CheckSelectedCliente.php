<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSelectedCliente
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()) {
            return $next($request);
        }

        $clienteId = $request->session()->get('cliente_id');

        if ($clienteId && $request->user()->clientes()->whereKey($clienteId)->where('status', 'ativo')->exists()) {
            return $next($request);
        }

        $request->session()->forget(['cliente_id', 'cliente_nome', 'cliente_logo', 'cliente_permissao']);
        $clientes = $request->user()->clientes()->where('status', 'ativo')->get();

        if ($clientes->count() === 1) {
            $this->selecionar($request, $clientes->first());
            return $next($request);
        }

        if ($clientes->isEmpty()) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Seu usuário não possui acesso liberado a nenhum município.',
            ]);
        }

        return redirect()->route('municipio.escolher');
    }

    private function selecionar(Request $request, $cliente): void
    {
        $request->session()->put([
            'cliente_id' => $cliente->id,
            'cliente_nome' => $cliente->nome,
            'cliente_logo' => $cliente->logo,
            'cliente_permissao' => $cliente->pivot->permissao,
        ]);
    }
}
