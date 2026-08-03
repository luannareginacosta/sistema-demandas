<?php

namespace App\Http\Controllers;

use App\Models\Convenio;
use App\Models\ConvenioCronograma;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ConvenioCronogramaController extends Controller
{
    public function index(Convenio $convenio, Request $request)
{
    // filtros
    $status = strtoupper((string) $request->get('status', ''));
    $comp   = $request->get('comp');   // yyyy-mm
    $inicio = $request->get('inicio');
    $fim    = $request->get('fim');
    $q      = trim((string) $request->get('q', ''));

    $statusValidos = ['PREVISTO','EXECUTADO','ATRASADO'];

    $qry = ConvenioCronograma::query()
        ->where('convenio_id', $convenio->id);

    if ($status && in_array($status, $statusValidos, true)) {
        $qry->where('status', $status);
    }

    if ($comp) {
        // aceita '2025-10' no campo competencia
        $qry->where('competencia', $comp);
    }

    if ($inicio) {
        $qry->whereDate('data_prevista', '>=', $inicio);
    }
    if ($fim) {
        $qry->whereDate('data_prevista', '<=', $fim);
    }

    if ($q !== '') {
        $qry->where('observacao', 'like', "%{$q}%");
    }

    $parcelas = $qry->orderByRaw('COALESCE(parcela, 999999), COALESCE(data_prevista, "9999-12-31"), id')
        ->paginate(15);

    // totais para os cards
    $totPrev = (float) ConvenioCronograma::where('convenio_id', $convenio->id)->sum('valor_previsto');
    $totExec = (float) ConvenioCronograma::where('convenio_id', $convenio->id)->sum('valor_executado');
    $totSaldo = $totPrev - $totExec;

    return view('convenios.cronograma.index', compact(
        'convenio',
        'parcelas',
        'statusValidos',
        'status',
        'comp',
        'inicio',
        'fim',
        'q',
        'totPrev',
        'totExec',
        'totSaldo'
    ));
}
    public function create(Convenio $convenio)
    {
        $parcela = new ConvenioCronograma();
        return view('convenios.cronograma.create', compact('convenio','parcela'));
    }

    /**
     * Persiste nova parcela.
     */
    public function store(Request $request, Convenio $convenio)
    {
        $data = $this->validateData($request);
        $data['status'] = $this->inferirStatus($data);

        $convenio->cronograma()->create($data);

        return redirect()
            ->route('convenios.cronograma.index', $convenio)
            ->with('success', 'Parcela do cronograma criada com sucesso.');
    }

    /**
     * Formulário para editar (reusa a mesma view de criar).
     */
public function edit(Convenio $convenio, ConvenioCronograma $cronograma)
{
    abort_unless($cronograma->convenio_id === $convenio->id, 404);

    $item = $cronograma; // <- a view espera $item
    return view('convenios.cronograma.create', compact('convenio','item'));
}
public function executar(Convenio $convenio, ConvenioCronograma $parcela)
{
    abort_unless($parcela->convenio_id === $convenio->id, 404);

    // Copia o previsto para executado e marca como EXECUTADO
    $parcela->update([
        'status'           => 'EXECUTADO',
        'valor_executado'  => $parcela->valor_previsto,
    ]);

    return back()->with('success', 'Parcela marcada como EXECUTADA e valor executado preenchido.');
}

public function update(Request $request, Convenio $convenio, ConvenioCronograma $parcela)
{
    abort_unless($parcela->convenio_id === $convenio->id, 404);

    $data = $request->validate([
        'parcela'          => ['nullable','integer','min:1'],
        'competencia'      => ['nullable','string','max:7'], // AAAA-MM
        'data_prevista'    => ['nullable','date'],
        'status'           => ['required', Rule::in(['PREVISTO','EXECUTADO','ATRASADO'])],
        'valor_previsto'   => ['nullable','numeric','min:0'],
        'valor_executado'  => ['nullable','numeric','min:0'],
        'observacao'       => ['nullable','string'],
        'fonte'            => ['nullable', Rule::in(['REPASSE','CONTRAPARTIDA'])],
    ]);

    // Se marcou EXECUTADO e não informou valor_executado, copia do previsto
    if (($data['status'] ?? null) === 'EXECUTADO') {
        $vp = $data['valor_previsto'] ?? $parcela->valor_previsto;
        if (!isset($data['valor_executado']) || $data['valor_executado'] === null) {
            $data['valor_executado'] = $vp;
        }
    }

    $parcela->update($data);

    return redirect()
        ->route('convenios.cronograma.index', $convenio)
        ->with('success', 'Parcela atualizada.');
}

    /**
     * Exclui uma parcela.
     */
    public function destroy(Convenio $convenio, ConvenioCronograma $cronograma)
    {
        abort_unless($cronograma->convenio_id === $convenio->id, 404);

        $cronograma->delete();

        return back()->with('success', 'Parcela excluída com sucesso.');
    }

    /**
     * Validação centralizada.
     */
    private function validateData(Request $r): array
    {
        return $r->validate([
            'parcela'         => ['nullable','integer','min:1'],
            'competencia'     => ['nullable','string','regex:/^\d{4}\-\d{2}$/'], // AAAA-MM
            'data_prevista'   => ['nullable','date'],
            'valor_previsto'  => ['required','numeric','min:0'],
            'valor_executado' => ['required','numeric','min:0'],
            'status'          => ['nullable', Rule::in(['PREVISTO','EXECUTADO','ATRASADO'])],
            'observacao'      => ['nullable','string'],
        ]);
    }

    /**
     * Deduz o status com base em valores e data.
     * - EXECUTADO se executado >= previsto e previsto > 0
     * - ATRASADO se hoje > data_prevista e executado < previsto
     * - Caso contrário, PREVISTO
     */
    private function inferirStatus(array $data): string
    {
        $prev = (float)($data['valor_previsto']  ?? 0);
        $exec = (float)($data['valor_executado'] ?? 0);
        $dataPrevista = $data['data_prevista'] ?? null;

        if ($prev > 0 && $exec >= $prev) {
            return 'EXECUTADO';
        }

        if ($dataPrevista && now()->toDateString() > $dataPrevista && $exec < $prev) {
            return 'ATRASADO';
        }

        return 'PREVISTO';
    }
}
