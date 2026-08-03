<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\ContratoMedicao;
use Illuminate\Http\Request;

class ContratoMedicaoController extends Controller
{
    public function index(Contrato $contrato)
    {
        $medicoes = $contrato->medicoes()->orderByDesc('id')->paginate(10);
        return view('contratos.medicoes.index', compact('contrato','medicoes'));
    }

    public function create(Contrato $contrato)
    {
        return view('contratos.medicoes.create', compact('contrato'));
    }

    public function store(Request $request, Contrato $contrato)
    {
        $data = $request->validate([
            'numero'        => 'nullable|string|max:50',
            'periodo'       => 'nullable|string|max:50',
            'valor_medido'  => 'nullable|numeric|min:0',
            'nota_fiscal'   => 'nullable|string|max:100',
            'data_pagamento'=> 'nullable|date',
        ]);

        $contrato->medicoes()->create($data);
        return redirect()->route('contratos.show', $contrato)->with('success', 'Medição lançada.');
    }

    public function edit(ContratoMedicao $medico)
    {
        $contrato = $medico->contrato;
        return view('contratos.medicoes.create', ['contrato'=>$contrato, 'medicao'=>$medico]);
    }

    public function update(Request $request, ContratoMedicao $medico)
    {
        $data = $request->validate([
            'numero'        => 'nullable|string|max:50',
            'periodo'       => 'nullable|string|max:50',
            'valor_medido'  => 'nullable|numeric|min:0',
            'nota_fiscal'   => 'nullable|string|max:100',
            'data_pagamento'=> 'nullable|date',
        ]);

        $medico->update($data);
        return redirect()->route('contratos.show', $medico->contrato_id)->with('success', 'Medição atualizada.');
    }

    public function destroy(ContratoMedicao $medico)
    {
        $contratoId = $medico->contrato_id;
        $medico->delete();
        return redirect()->route('contratos.show', $contratoId)->with('success', 'Medição excluída.');
    }
}
