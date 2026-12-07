<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Atualizacoes\Atualizacao;
use App\Models\Cliente;
use App\Services\Administrativo\SenhaAdministrativo;
use App\Services\Atualizacoes\Cobranca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Area administrativa (so perfil Master, com a senha do administrativo): bases dos municipios com
 * as UCs de cada uma, Central de Atualizacoes e Cobrancas. Abre pelo link "Administrativo" no rodape da tela
 * de escolher a base. A senha fica em App\Services\Administrativo\SenhaAdministrativo.
 */
class AdministrativoController extends Controller
{
    /** Tentativas de senha por minuto, por usuario. */
    private const TENTATIVAS = 5;

    public function __construct(private SenhaAdministrativo $senha)
    {
    }

    /** Area bloqueada: a tela da senha. Liberada: bases com as UCs, Central de Atualizacoes e Cobrancas. */
    public function index(Cobranca $cobranca)
    {
        if (!$this->senha->liberado()) {
            return view('administrativo.senha', [
                'instalado' => $this->senha->instalado(),
                'definida' => $this->senha->definida(),
            ]);
        }
        $this->senha->liberar();
        $atualizacoesInstalado = AtualizacaoController::pendente() === null;

        // Demandas de cada base, direto na tabela (sem o filtro da base escolhida)
        $ucs = DB::table('demandas')
            ->selectRaw("cliente_id, COUNT(*) AS total, SUM(CASE WHEN status IN ('pendente','standby','encaminhado','iniciada') THEN 1 ELSE 0 END) AS ativas")
            ->groupBy('cliente_id')
            ->get()
            ->keyBy('cliente_id');
        $minhas = auth()->user()->clientes()->pluck('clientes.id')->all();
        $bases = Cliente::withCount('usuarios')->orderBy('nome')->get()->map(function (Cliente $c) use ($ucs, $minhas) {
            $c->ucs_total = (int) ($ucs[$c->id]->total ?? 0);
            $c->ucs_ativas = (int) ($ucs[$c->id]->ativas ?? 0);
            $c->posso_entrar = in_array($c->id, $minhas, true);

            return $c;
        });

        return view('administrativo.index', [
            'bases' => $bases,
            'atualizacoes' => $atualizacoesInstalado ? $this->atualizacoes() : null,
            'cobranca' => $atualizacoesInstalado ? $this->cobranca($cobranca) : null,
            'liberadoAte' => $this->senha->liberadoAte(),
            'senhaAlteradaEm' => $this->senha->alteradaEm(),
        ]);
    }

    public function entrar(Request $request)
    {
        $dados = $request->validate(['senha' => ['required', 'string', 'max:200']], ['senha.required' => 'Digite a senha do administrativo.']);
        $chave = 'administrativo:' . $request->user()->id;

        if (RateLimiter::tooManyAttempts($chave, self::TENTATIVAS)) {
            return back()->withErrors(['senha' => 'Muitas tentativas. Tente de novo em ' . RateLimiter::availableIn($chave) . ' segundos.'])->with('administrativo_aberto', true);
        }
        if (!$this->senha->definida()) {
            return back()->withErrors(['senha' => 'A senha do administrativo ainda não foi definida no servidor.'])->with('administrativo_aberto', true);
        }
        if (!$this->senha->confere($dados['senha'])) {
            RateLimiter::hit($chave, 60);
            Log::warning('Senha do administrativo errada', ['user_id' => $request->user()->id, 'ip' => $request->ip()]);

            return back()->withErrors(['senha' => 'Senha do administrativo errada.'])->with('administrativo_aberto', true);
        }

        RateLimiter::clear($chave);
        $request->session()->regenerate();
        $this->senha->liberar();
        if ($request->input('ir') === 'administrativo') {
            // Veio do botao da tela de escolher a base: abre a area (e nao uma pagina pedida antes)
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('administrativo.index'));
    }

    /** Fecha a area agora (a senha volta a ser pedida). */
    public function bloquear()
    {
        $this->senha->bloquear();

        return redirect()->route('municipio.escolher');
    }

    public function trocarSenha(Request $request)
    {
        $dados = $request->validate([
            'senha_atual' => ['required', 'string'],
            'senha_nova' => ['required', 'string', 'min:' . SenhaAdministrativo::MINIMO, 'max:200', 'confirmed'],
        ], [
            'senha_atual.required' => 'Digite a senha atual do administrativo.',
            'senha_nova.required' => 'Digite a senha nova.',
            'senha_nova.min' => 'A senha nova precisa de pelo menos ' . SenhaAdministrativo::MINIMO . ' caracteres.',
            'senha_nova.confirmed' => 'A senha nova e a repetição não são iguais.',
        ]);
        if (!$this->senha->confere($dados['senha_atual'])) {
            return back()->withErrors(['senha_atual' => 'A senha atual do administrativo está errada.'])->with('trocar_aberto', true);
        }
        $this->senha->definir($dados['senha_nova'], $request->user()->id);
        Log::info('Senha do administrativo trocada', ['user_id' => $request->user()->id]);

        return redirect()->route('administrativo.index')->with('success', 'Senha do administrativo trocada.');
    }

    /** Numeros da Central de Atualizacoes. */
    private function atualizacoes(): array
    {
        return [
            'registros' => Atualizacao::count(),
            'conferir' => Atualizacao::where('conferido', false)->count(),
            'ultima' => Atualizacao::max('feito_em'),
        ];
    }

    /** O periodo aberto da cobranca. */
    private function cobranca(Cobranca $cobranca): ?array
    {
        try {
            return $cobranca->aberto();
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
