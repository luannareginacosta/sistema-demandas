<?php

namespace App\Http\Controllers;

use App\Models\Convenio;
use App\Models\ConvenioFinanceiro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ConvenioFinanceiroController extends Controller
{
    /** LISTA + KPIs */
    public function index(Convenio $convenio, Request $request)
    {
        // filtros
        $tipo   = strtoupper((string) $request->get('tipo', ''));
        $inicio = $request->get('inicio');
        $fim    = $request->get('fim');
        $q      = trim((string) $request->get('q', ''));

        $tiposValidos = ['ENTRADA','SAIDA'];

        $qry = ConvenioFinanceiro::query()->where('convenio_id', $convenio->id);

        if ($tipo && in_array($tipo, $tiposValidos, true)) {
            $qry->where('tipo', $tipo);
        }
        if ($inicio) $qry->whereDate('data', '>=', $inicio);
        if ($fim)    $qry->whereDate('data', '<=', $fim);

        if ($q !== '') {
            $qry->where(function ($w) use ($q) {
                $w->where('documento', 'like', "%{$q}%")
                  ->orWhere('fonte_recurso', 'like', "%{$q}%")
                  ->orWhere('observacao', 'like', "%{$q}%");
            });
        }

        $lancamentos = $qry->orderByDesc('data')->orderByDesc('id')->paginate(15);

        // KPIs
        $raw = ConvenioFinanceiro::select('tipo', DB::raw('SUM(valor) as total'))
            ->where('convenio_id', $convenio->id)
            ->groupBy('tipo')
            ->pluck('total','tipo');

        $entradas = (float) ($raw['ENTRADA'] ?? 0);
        $saidas   = (float) ($raw['SAIDA']   ?? 0);
        $saldo    = $entradas - $saidas;

        $valorGlobal = (float) ($convenio->valor_global ?? 0);
        $pct = fn (float $parte, float $todo) => $todo > 0 ? round(($parte/$todo)*100, 2) : 0;

        $pctEntradasGlobal = $pct($entradas, $valorGlobal);
        $pctSaidasGlobal   = $pct($saidas,   $valorGlobal);
        $pctSaldoGlobal    = $pct(abs($saldo), $valorGlobal);

        // previsto por fonte
        $prevRepasse   = (float) ($convenio->valor_repasse  ?? 0);
        $prevContra    = (float) ($convenio->contrapartida  ?? 0);
        $prevTotal     = $prevRepasse + $prevContra;
        $pctRepassePrev = $pct($prevRepasse, max($prevTotal, 1));
        $pctContraPrev  = $pct($prevContra,  max($prevTotal, 1));

        return view('convenios.financeiro.index', compact(
            'convenio','lancamentos','tiposValidos','tipo','inicio','fim','q',
            'entradas','saidas','saldo',
            'pctEntradasGlobal','pctSaidasGlobal','pctSaldoGlobal',
            'prevRepasse','prevContra','prevTotal','pctRepassePrev','pctContraPrev',
            'valorGlobal'
        ));
    }

    /** FORM NOVO */
    public function create(Convenio $convenio)
    {
        $lancamento = new ConvenioFinanceiro();
        $contas = $convenio->contas()->orderByDesc('padrao')->orderBy('banco')->get();
        return view('convenios.financeiro.create', compact('convenio','lancamento','contas'));
    }




    public function store(Request $request, Convenio $convenio)
    {
        $data = $request->validate([
            'conta_bancaria_id' => ['nullable','integer'], // ajuste p/ exists:conta_bancarias,id se quiser
            'tipo'              => ['required', Rule::in(['ENTRADA','SAIDA'])],
            'data'              => ['required','date'],
            'valor'             => ['required','numeric','min:0'],
            'fonte_recurso'     => ['nullable','string','max:255'],
            'documento'         => ['nullable','string','max:255'],
            'observacao'        => ['nullable','string','max:5000'],
            'comprovante_pdf'   => ['nullable','file','mimes:pdf','max:10240'], // 10MB
        ]);

        // vincula ao convênio
        $data['convenio_id'] = $convenio->id;

        // upload do PDF (se veio)
        if ($request->hasFile('comprovante_pdf')) {
            $data['comprovante_pdf'] = $request->file('comprovante_pdf')
                ->store("convenios/{$convenio->id}/financeiro", 'public');
        }

        // se tiver relação Convenio->financeiros(), prefira ela:
        // $financeiro = $convenio->financeiros()->create($data);
        $financeiro = ConvenioFinanceiro::create($data);

        return redirect()
            ->route('convenios.show', $convenio) // ajuste a rota de destino
            ->with('ok', 'Lançamento financeiro criado com sucesso.');
    }

    public function update(Request $request, Convenio $convenio, ConvenioFinanceiro $financeiro)
    {
        // segurança: o lançamento precisa pertencer ao convênio da rota
        abort_unless($financeiro->convenio_id === $convenio->id, 404);

        $data = $request->validate([
            'conta_bancaria_id'   => ['nullable','integer'], // ajuste p/ exists:conta_bancarias,id se quiser
            'tipo'                => ['required', Rule::in(['ENTRADA','SAIDA'])],
            'data'                => ['required','date'],
            'valor'               => ['required','numeric','min:0'],
            'fonte_recurso'       => ['nullable','string','max:255'],
            'documento'           => ['nullable','string','max:255'],
            'observacao'          => ['nullable','string','max:5000'],
            'comprovante_pdf'     => ['nullable','file','mimes:pdf','max:10240'],
            'remover_comprovante' => ['sometimes','boolean'],
        ]);

        // remover arquivo existente se marcado
        if ($request->boolean('remover_comprovante') && $financeiro->comprovante_pdf) {
            Storage::disk('public')->delete($financeiro->comprovante_pdf);
            $financeiro->comprovante_pdf = null;
        }

        // substituir por novo arquivo se veio upload
        if ($request->hasFile('comprovante_pdf')) {
            if ($financeiro->comprovante_pdf) {
                Storage::disk('public')->delete($financeiro->comprovante_pdf);
            }

            $novoPath = $request->file('comprovante_pdf')
                ->store("convenios/{$convenio->id}/financeiro", 'public');

            $financeiro->comprovante_pdf = $novoPath;
        }

        // atualizar demais campos
        $financeiro->fill([
            'conta_bancaria_id' => $data['conta_bancaria_id'] ?? null,
            'tipo'              => $data['tipo'],
            'data'              => $data['data'],
            'valor'             => $data['valor'],
            'fonte_recurso'     => $data['fonte_recurso'] ?? null,
            'documento'         => $data['documento'] ?? null,
            'observacao'        => $data['observacao'] ?? null,
        ])->save();

        return redirect()
            ->route('convenios.show', $convenio) // ajuste a rota de destino
            ->with('ok', 'Lançamento financeiro atualizado com sucesso.');
    }





    /** FORM EDITAR */
    public function edit(Convenio $convenio, ConvenioFinanceiro $financeiro)
    {
        abort_unless($financeiro->convenio_id === $convenio->id, 404);

        // para manter padronização com o blade
        $lancamento = $financeiro;
        $contas = $convenio->contas()->orderByDesc('padrao')->orderBy('banco')->get();

        return view('convenios.financeiro.create', compact('convenio','lancamento','contas'));
    }



    public function destroy(Convenio $convenio, ConvenioFinanceiro $financeiro)
    {
        abort_unless($financeiro->convenio_id === $convenio->id, 404);

        if ($financeiro->comprovante_pdf && Storage::disk('public')->exists($financeiro->comprovante_pdf)) {
            Storage::disk('public')->delete($financeiro->comprovante_pdf);
        }

        $financeiro->delete();

        return redirect()->route('convenios.financeiro.index', $convenio)
            ->with('success', 'Lançamento excluído.');
    }

    /** ===== Helpers ===== */

private function rules(Convenio $convenio): array
{
    return [
        'tipo'              => ['required', Rule::in(['ENTRADA','SAIDA'])],
        'data'              => ['required','date'],
        'valor'             => ['required','numeric','min:0'],
        'fonte_recurso'     => ['nullable','string','max:255'],
        'documento'         => ['nullable','string','max:255'],
        'observacao'        => ['nullable','string'],
        'conta_bancaria_id' => [
            'nullable',
            Rule::exists('contas_bancarias','id')->where('convenio_id', $convenio->id),
        ],
        // ❌ sem regra para comprovante_pdf
        // ❌ pode remover também a regra de 'remover_comprovante' (não é necessária)
    ];
}





    /**
     * Garante que a soma (entradas/saídas) não ultrapasse o valor_global do convênio.
     * No update, considera o efeito líquido removendo o lançamento antigo.
     */
    private function assertLimiteGlobal(Convenio $convenio, string $tipoNovo, float $valorNovo, ?ConvenioFinanceiro $antigo = null): void
    {
        $valorGlobal = (float) ($convenio->valor_global ?? 0);

        // soma atual
        $raw = ConvenioFinanceiro::select('tipo', DB::raw('SUM(valor) as total'))
            ->where('convenio_id', $convenio->id)
            ->groupBy('tipo')
            ->pluck('total','tipo');

        $entradasAtuais = (float) ($raw['ENTRADA'] ?? 0);
        $saidasAtuais   = (float) ($raw['SAIDA']   ?? 0);

        // se é update, removemos o valor anterior da soma atual
        if ($antigo) {
            if ($antigo->tipo === 'ENTRADA') $entradasAtuais -= (float) $antigo->valor;
            if ($antigo->tipo === 'SAIDA')   $saidasAtuais   -= (float) $antigo->valor;
        }

        // aplica o novo
        if ($tipoNovo === 'ENTRADA') $entradasAtuais += $valorNovo;
        if ($tipoNovo === 'SAIDA')   $saidasAtuais   += $valorNovo;

        // regra: nenhum dos acumulados pode ultrapassar o valor global
        if ($valorGlobal > 0) {
            if ($entradasAtuais > $valorGlobal) {
                abort(422, 'A soma das entradas ultrapassa o valor global do convênio.');
            }
            if ($saidasAtuais > $valorGlobal) {
                abort(422, 'A soma das saídas ultrapassa o valor global do convênio.');
            }
        }
    }
}
