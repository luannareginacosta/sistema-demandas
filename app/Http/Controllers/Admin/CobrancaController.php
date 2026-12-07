<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Atualizacoes\AtualizacaoPeriodo;
use App\Services\Atualizacoes\Cobranca;
use Illuminate\Http\Request;

/**
 * Cobranca do Controle de atualizacoes (so perfil Master): o que subiu no SGD do dia 15 ao dia 15,
 * com o valor de cada coisa pela tabela de precos (editavel aqui), o total e o fechamento do
 * periodo como pago. O calculo fica em App\Services\Atualizacoes\Cobranca.
 */
class CobrancaController extends Controller
{
    public function index(Request $request, Cobranca $cobranca)
    {
        if ($pendente = AtualizacaoController::pendente()) {
            return $pendente;
        }

        $periodo = $cobranca->periodo($request->query('periodo'));

        return view('admin.atualizacoes.cobranca', $this->dados($cobranca, $periodo) + [
            'periodos' => $cobranca->periodos(),
            'precosAtuais' => $cobranca->precos(),
        ]);
    }

    /** A cobranca do periodo para imprimir (ou salvar em PDF), no jeito do relatorio de atividades. */
    public function imprimir(Request $request, Cobranca $cobranca)
    {
        if ($pendente = AtualizacaoController::pendente()) {
            return $pendente;
        }

        return view('admin.atualizacoes.cobranca-imprimir', $this->dados($cobranca, $cobranca->periodo($request->query('periodo'))));
    }

    public function precos(Request $request, Cobranca $cobranca)
    {
        if ($pendente = AtualizacaoController::pendente()) {
            return $pendente;
        }

        $regras = [];
        foreach (array_keys(Cobranca::CATEGORIAS) as $chave) {
            $regras['precos.' . $chave] = ['required', 'numeric', 'min:0', 'max:99999.99'];
        }
        $dados = $request->validate($regras, [
            'precos.*.required' => 'Informe o preço de cada categoria.',
            'precos.*.numeric' => 'O preço precisa ser um número (ex.: 25 ou 12,50).',
            'precos.*.min' => 'O preço não pode ser negativo.',
        ]);
        $cobranca->salvarPrecos($dados['precos']);

        return redirect()->route('atualizacoes.cobranca', array_filter(['periodo' => $request->input('periodo')]))
            ->with('success', 'Preços salvos. Valem para os períodos abertos; o que já foi pago continua com o preço da época.');
    }

    /** Valor negociado de cada item do periodo aberto (vazio = cobra a tabela; 0 = nao cobra). */
    public function negociar(Request $request, Cobranca $cobranca)
    {
        if ($pendente = AtualizacaoController::pendente()) {
            return $pendente;
        }

        $periodo = $cobranca->periodo($request->input('periodo'));
        if ($periodo['fechado']) {
            return back()->withErrors(['negociado' => 'Este período já foi pago: a negociação não muda mais.']);
        }

        $valores = [];
        foreach ((array) $request->input('negociado', []) as $chave => $texto) {
            if (!is_string($chave) || !preg_match('/^[0-9a-f]{40}$/', $chave)) {
                continue;
            }
            $valor = Cobranca::numero(is_string($texto) ? $texto : null);
            if ($valor === false || ($valor !== null && ($valor < 0 || $valor > 99999.99))) {
                return back()->withInput()->withErrors(['negociado' => 'O valor negociado precisa ser um número de 0 a 99.999,99 (ex.: 0 ou 12,50). Deixe vazio para cobrar o preço da tabela.']);
            }
            $valores[$chave] = $valor;
        }

        // Pago no dia: a lista "itens" traz todos os itens da tela; marcado = pago[chave]
        $pagos = [];
        $marcados = (array) $request->input('pago', []);
        foreach ((array) $request->input('itens', []) as $chave) {
            if (is_string($chave) && preg_match('/^[0-9a-f]{40}$/', $chave)) {
                $pagos[$chave] = !empty($marcados[$chave]);
            }
        }

        [$negociados, $pagosNoDia] = $cobranca->salvarNegociados($periodo, $valores, $pagos, $request->user()?->id);

        return redirect()->route('atualizacoes.cobranca', ['periodo' => $periodo['chave']])
            ->with('success', 'Salvo: ' . ($negociados === 1 ? '1 item negociado' : $negociados . ' itens negociados')
                . ' e ' . ($pagosNoDia === 1 ? '1 pago no dia' : $pagosNoDia . ' pagos no dia') . ' neste período.');
    }

    /** Relatorio dos descontos (itens negociados) do periodo, para imprimir ou salvar em PDF. */
    public function descontos(Request $request, Cobranca $cobranca)
    {
        if ($pendente = AtualizacaoController::pendente()) {
            return $pendente;
        }

        return view('admin.atualizacoes.cobranca-descontos', $this->dados($cobranca, $cobranca->periodo($request->query('periodo'))));
    }

    /** Fecha o primeiro periodo aberto como pago. */
    public function fechar(Request $request, Cobranca $cobranca)
    {
        if ($pendente = AtualizacaoController::pendente()) {
            return $pendente;
        }

        $dados = $request->validate([
            'fim' => ['required', 'date'],
            'pago_em' => ['required', 'date'],
            'valor_pago' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'observacao' => ['nullable', 'string', 'max:255'],
        ], [
            'pago_em.required' => 'Informe o dia do pagamento.',
            'valor_pago.numeric' => 'O valor pago precisa ser um número.',
        ]);

        $periodo = $cobranca->periodo(null);
        if ($periodo['fim']->toDateString() !== $dados['fim']) {
            return back()->withErrors(['fim' => 'Só dá para fechar o período mais antigo que está aberto (' . $periodo['rotulo'] . '). Confira e feche de novo.']);
        }
        $aberto = $cobranca->montar($periodo);
        if ($aberto['conferir']->isNotEmpty()) {
            return back()->withErrors(['fim' => 'Antes de fechar, confira os registros que vieram do Git neste período: '
                . $aberto['conferir']->pluck('titulo')->map(fn ($t) => '“' . $t . '”')->implode(', ') . '.']);
        }
        if (!$aberto['incluidos']) {
            return back()->withErrors(['fim' => 'Nada subiu neste período: não há o que fechar.']);
        }

        $pago = $cobranca->fechar($periodo, $dados, $request->user()?->id);

        return redirect()->route('atualizacoes.cobranca', ['periodo' => 'p' . $pago->id])
            ->with('success', 'Período ' . $pago->rotulo() . ' fechado como pago (' . Cobranca::reais($pago->valor_pago) . ' em ' . $pago->pago_em->format('d/m/Y') . '). '
                . 'O que entrou nele não conta de novo.');
    }

    /** Desfaz o fechamento do ultimo periodo pago: os registros voltam para a cobranca aberta. */
    public function reabrir(int $periodo, Cobranca $cobranca)
    {
        if ($pendente = AtualizacaoController::pendente()) {
            return $pendente;
        }

        $pago = AtualizacaoPeriodo::findOrFail($periodo);
        if (!$cobranca->podeReabrir($pago)) {
            return back()->withErrors(['periodo' => 'Só dá para reabrir o último período fechado aqui no sistema.']);
        }
        $rotulo = $pago->rotulo();
        $cobranca->reabrir($pago);

        return redirect()->route('atualizacoes.cobranca')->with('success', 'Período ' . $rotulo . ' reaberto: o que estava nele voltou para a cobrança.');
    }

    private function dados(Cobranca $cobranca, array $periodo): array
    {
        $pago = $periodo['fechado'];

        return [
            'periodo' => $periodo,
            'pago' => $pago,
            'c' => $cobranca->montar($periodo),
            'podeReabrir' => $pago ? $cobranca->podeReabrir($pago) : false,
        ];
    }
}
