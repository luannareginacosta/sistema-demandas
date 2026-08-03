<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\ContratoAditivo;
use Illuminate\Http\Request;

class ContratoAditivoController extends Controller
{
    // Lista os aditivos de um contrato (linkado a partir do show do contrato)
    public function index(Contrato $contrato)
    {
        $aditivos = $contrato->aditivos()->orderByDesc('id')->paginate(10);
        return view('contratos.aditivos.index', compact('contrato','aditivos'));
    }

    public function create(Contrato $contrato)
    {
        return view('contratos.aditivos.create', compact('contrato'));
    }

    public function store(Request $request, Contrato $contrato)
    {
        $data = $request->validate([
            'tipo'            => 'required|string|max:50',
            'numero'          => 'nullable|string|max:50',
            'data'            => 'nullable|date',
            'valor'           => 'nullable|numeric|min:0',
            'novo_prazo_dias' => 'nullable|integer|min:0',
        ]);

        $contrato->aditivos()->create($data);
        return redirect()
            ->route('contratos.show', $contrato)
            ->with('success', 'Aditivo criado.');
    }

    public function edit(ContratoAditivo $aditivo)
    {
        $contrato = $aditivo->contrato;
        return view('contratos.aditivos.create', compact('contrato','aditivo'));
        // reaproveita a mesma view (como você pediu)
    }

    public function update(Request $request, ContratoAditivo $aditivo)
    {
        $data = $request->validate([
            'tipo'            => 'required|string|max:50',
            'numero'          => 'nullable|string|max:50',
            'data'            => 'nullable|date',
            'valor'           => 'nullable|numeric|min:0',
            'novo_prazo_dias' => 'nullable|integer|min:0',
        ]);

        $aditivo->update($data);
        return redirect()->route('contratos.show', $aditivo->contrato_id)->with('success', 'Aditivo atualizado.');
    }

    public function destroy(ContratoAditivo $aditivo)
    {
        $contratoId = $aditivo->contrato_id;
        $aditivo->delete();
        return redirect()->route('contratos.show', $contratoId)->with('success', 'Aditivo excluído.');
    }
}
