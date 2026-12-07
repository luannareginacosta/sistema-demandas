<?php

namespace App\Http\Middleware;

use App\Services\Administrativo\SenhaAdministrativo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Area administrativa (bases, Central de Atualizacoes e Cobrancas): so passa com a senha do
 * administrativo ja digitada nesta sessao (vale 30 minutos sem uso; cada pagina renova).
 * Sem ela, leva para /administrativo (que pede a senha) e, depois da senha certa, volta para onde ia.
 */
class LiberaAdministrativo
{
    public function __construct(private SenhaAdministrativo $senha)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->senha->liberado()) {
            if ($request->expectsJson()) {
                abort(403, 'Área administrativa bloqueada: digite a senha do administrativo.');
            }
            // Depois da senha volta para a pagina pedida (um envio de formulario volta para a area)
            $request->session()->put('url.intended', $request->isMethod('GET') ? $request->fullUrl() : route('administrativo.index'));

            return redirect()->route('administrativo.index');
        }
        $this->senha->liberar();

        return $next($request);
    }
}
