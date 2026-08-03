<?php

namespace App\Http\Controllers;

use App\Models\Convenio;
use App\Models\ConvenioAditivo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ConvenioAditivoController extends Controller
{
    public function index(Convenio $convenio)
    {
        $aditivos = $convenio->aditivos()->latest('data_assinatura')->paginate(15);

        return view('convenios.aditivos.index', compact('convenio','aditivos'));
    }

    public function create(Convenio $convenio)
    {
        $aditivo = new ConvenioAditivo();
        return view('convenios.aditivos.create', compact('convenio','aditivo'));
    }


public function store(Request $request, Convenio $convenio)
{
    // Mantém suas regras no método validated()
    $data = $this->validated($request);

    // Normalização por tipo (garante que nada NULL vá para colunas NOT NULL)
    $tipo = $data['tipo'] ?? null;

    if ($tipo === 'VALOR') {
        // Garante números válidos
        $rep = (float)($data['acrescimo_repasse']       ?? 0);
        $ctr = (float)($data['acrescimo_contrapartida'] ?? 0);

        $data['acrescimo_repasse']       = $rep;
        $data['acrescimo_contrapartida'] = $ctr;

        // Se não vier global, calcula
        $data['acrescimo_global'] = isset($data['acrescimo_global']) && $data['acrescimo_global'] !== null
            ? (float)$data['acrescimo_global']
            : ($rep + $ctr);

        // Campos de prazo não se aplicam em "VALOR"
        $data['novo_vigencia_inicio'] = null;
        $data['novo_vigencia_fim']    = null;

    } elseif ($tipo === 'PRORROGACAO') {
        // Em prorrogação não há valores
        $data['acrescimo_repasse']       = 0;
        $data['acrescimo_contrapartida'] = 0;
        $data['acrescimo_global']        = 0;

        // (Os campos de prazo já devem vir validados no validated())

    } else {
        // Outros tipos: seja conservador (não deixa NULL)
        $rep = (float)($data['acrescimo_repasse']       ?? 0);
        $ctr = (float)($data['acrescimo_contrapartida'] ?? 0);

        $data['acrescimo_repasse']       = $rep;
        $data['acrescimo_contrapartida'] = $ctr;
        $data['acrescimo_global']        = isset($data['acrescimo_global']) && $data['acrescimo_global'] !== null
            ? (float)$data['acrescimo_global']
            : ($rep + $ctr);
    }

    // Upload opcional do PDF
    if ($request->hasFile('documento_pdf')) {
        $data['documento_pdf'] = $request->file('documento_pdf')->store('aditivos', 'public');
    }

    // Garante vínculo
    $data['convenio_id'] = $convenio->id;

    DB::transaction(function () use ($convenio, $data) {
        $aditivo = $convenio->aditivos()->create($data);
        // aplica efeitos
        $this->aplicarEfeitoAditivoCriado($convenio, $aditivo);
    });

    return redirect()
        ->route('convenios.aditivos.index', $convenio)
        ->with('success', 'Aditivo criado com sucesso.');
}


    public function edit(Convenio $convenio, ConvenioAditivo $aditivo)
    {
        abort_unless($aditivo->convenio_id === $convenio->id, 404);
        return view('convenios.aditivos.create', compact('convenio','aditivo'));
    }

    public function update(Request $request, Convenio $convenio, ConvenioAditivo $aditivo)
    {
        abort_unless($aditivo->convenio_id === $convenio->id, 404);

        $data = $this->validated($request);

        if (is_null($data['acrescimo_global'])) {
            $data['acrescimo_global'] =
                (float)($data['acrescimo_repasse'] ?? 0) +
                (float)($data['acrescimo_contrapartida'] ?? 0);
        }

        if ($request->hasFile('documento_pdf')) {
            if ($aditivo->documento_pdf) {
                Storage::disk('public')->delete($aditivo->documento_pdf);
            }
            $data['documento_pdf'] = $request->file('documento_pdf')->store('aditivos', 'public');
        }

        DB::transaction(function () use ($convenio, $aditivo, $data) {
            // snapshot do que “valia” antes
            $old = $aditivo->only([
                'tipo','status','acrescimo_repasse','acrescimo_contrapartida','acrescimo_global',
                'novo_vigencia_inicio','novo_vigencia_fim'
            ]);

            $aditivo->update($data);

            // aplicar delta (valor)
            $this->reconciliarAditivoAlterado($convenio, $old, $aditivo);
        });

        return redirect()->route('convenios.aditivos.index', $convenio)
            ->with('success', 'Aditivo atualizado com sucesso.');
    }

    public function destroy(Convenio $convenio, ConvenioAditivo $aditivo)
    {
        abort_unless($aditivo->convenio_id === $convenio->id, 404);

        DB::transaction(function () use ($convenio, $aditivo) {
            // se aplicava valor, remove dos números do convênio
            if ($this->aplicaNosValores($aditivo->tipo, $aditivo->status)) {
                $this->aplicarDeltaNoConvenio($convenio,
                    -1 * (float)$aditivo->acrescimo_repasse,
                    -1 * (float)$aditivo->acrescimo_contrapartida,
                    -1 * (float)$aditivo->acrescimo_global
                );
            }

            if ($aditivo->documento_pdf) {
                Storage::disk('public')->delete($aditivo->documento_pdf);
            }

            $aditivo->delete();
        });

        return redirect()->route('convenios.aditivos.index', $convenio)
            ->with('success', 'Aditivo excluído com sucesso.');
    }

    /* ==================== Helpers ==================== */

    private function validated(Request $request): array
    {
        return $request->validate([
            'numero'                => ['nullable','string','max:100'],
            'data_assinatura'       => ['nullable','date'],
            'tipo'                  => ['required', Rule::in(['PRORROGACAO','VALOR','REMANEJAMENTO','OUTRO'])],
            'status'                => ['required', Rule::in(['RASCUNHO','VIGENTE','REVOGADO'])],
            'novo_vigencia_inicio'  => ['nullable','date'],
            'novo_vigencia_fim'     => ['nullable','date','after_or_equal:novo_vigencia_inicio'],
            'acrescimo_repasse'     => ['nullable','numeric','min:0'],
            'acrescimo_contrapartida'=>['nullable','numeric','min:0'],
            'acrescimo_global'      => ['nullable','numeric','min:0'],
            'documento_pdf'         => ['nullable','file','mimes:pdf','max:10240'],
            'justificativa'         => ['nullable','string'],
        ]);
    }

    private function aplicaNosValores(string $tipo, string $status): bool
    {
        return $tipo === 'VALOR' && $status === 'VIGENTE';
    }

    /** Store: aplica efeito do aditivo recém-criado */
    private function aplicarEfeitoAditivoCriado(Convenio $convenio, ConvenioAditivo $ad)
    {
        // 1) Se VALOR + VIGENTE => soma nos campos do convênio
        if ($this->aplicaNosValores($ad->tipo, $ad->status)) {
            $this->aplicarDeltaNoConvenio(
                $convenio,
                (float)$ad->acrescimo_repasse,
                (float)$ad->acrescimo_contrapartida,
                (float)($ad->acrescimo_global ?? ($ad->acrescimo_repasse + $ad->acrescimo_contrapartida))
            );
        }

        // 2) Se PRORROGACAO + VIGENTE => aplica novas datas (se informadas)
        if ($ad->tipo === 'PRORROGACAO' && $ad->status === 'VIGENTE') {
            $mudou = false;
            if ($ad->novo_vigencia_inicio) { $convenio->vigencia_inicio = $ad->novo_vigencia_inicio; $mudou = true; }
            if ($ad->novo_vigencia_fim)    { $convenio->vigencia_fim    = $ad->novo_vigencia_fim;    $mudou = true; }
            if ($mudou) $convenio->save();
        }
    }

    /** Update: calcula delta entre “antes” e “depois” e aplica */
    private function reconciliarAditivoAlterado(Convenio $convenio, array $old, ConvenioAditivo $novo)
    {
        $aplicavaAntes = $this->aplicaNosValores($old['tipo'], $old['status']);
        $aplicaAgora   = $this->aplicaNosValores($novo->tipo, $novo->status);

        $oldRep  = (float)($old['acrescimo_repasse'] ?? 0);
        $oldCtr  = (float)($old['acrescimo_contrapartida'] ?? 0);
        $oldGlob = (float)($old['acrescimo_global'] ?? ($oldRep + $oldCtr));

        $newRep  = (float)($novo->acrescimo_repasse ?? 0);
        $newCtr  = (float)($novo->acrescimo_contrapartida ?? 0);
        $newGlob = (float)($novo->acrescimo_global ?? ($newRep + $newCtr));

        if ($aplicavaAntes && $aplicaAgora) {
            // aplica apenas a diferença
            $this->aplicarDeltaNoConvenio($convenio, $newRep - $oldRep, $newCtr - $oldCtr, $newGlob - $oldGlob);

        } elseif (!$aplicavaAntes && $aplicaAgora) {
            // passou a aplicar
            $this->aplicarDeltaNoConvenio($convenio, $newRep, $newCtr, $newGlob);

        } elseif ($aplicavaAntes && !$aplicaAgora) {
            // deixou de aplicar
            $this->aplicarDeltaNoConvenio($convenio, -$oldRep, -$oldCtr, -$oldGlob);
        }

        // PRORROGAÇÃO vigente: atualiza vigência
        if ($novo->tipo === 'PRORROGACAO' && $novo->status === 'VIGENTE') {
            $mudou = false;
            if ($novo->novo_vigencia_inicio) { $convenio->vigencia_inicio = $novo->novo_vigencia_inicio; $mudou = true; }
            if ($novo->novo_vigencia_fim)    { $convenio->vigencia_fim    = $novo->novo_vigencia_fim;    $mudou = true; }
            if ($mudou) $convenio->save();
        }
    }

    /** Soma (ou subtrai) os deltas nos campos do convênio e persiste */
    private function aplicarDeltaNoConvenio(Convenio $convenio, float $deltaRepasse, float $deltaContra, float $deltaGlobal): void
    {
        $convenio->valor_repasse  = round(max(0, (float)$convenio->valor_repasse  + $deltaRepasse), 2);
        $convenio->contrapartida  = round(max(0, (float)$convenio->contrapartida  + $deltaContra), 2);
        $convenio->valor_global   = round(max(0, (float)$convenio->valor_global   + $deltaGlobal), 2);
        $convenio->save();
    }
}
