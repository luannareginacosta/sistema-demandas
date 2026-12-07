<?php

namespace App\Http\Controllers;

use App\Models\Contestacao;
use App\Models\ContestacaoAndamento;
use Illuminate\Http\Request;

class ContestacaoAndamentoController extends Controller
{
    public function store(Request $request, Contestacao $contestacao)
    {
        $data = $request->validate([
            'status'    => 'required|string|max:40',
            'descricao' => 'nullable|string',
        ]);

        // cria o andamento
        $contestacao->andamentos()->create([
            'status'         => $data['status'],
            'descricao'      => $data['descricao'] ?? null,
            'responsavel_id' => auth()->id(),
        ]);

        // opcional: sincroniza o status da contestação com o último andamento
        $contestacao->update(['status' => $data['status']]);

        return back()->with('ok', 'Andamento adicionado.');
    }

    public function destroy(Contestacao $contestacao, ContestacaoAndamento $andamento)
    {
        // garante vínculo
        if ($andamento->contestacao_id !== $contestacao->id) {
            abort(404);
        }

        // identifica o 1º andamento desta contestação
        $primeiro = $contestacao->andamentos()->orderBy('created_at', 'asc')->first();

        // regra: não pode excluir o primeiro (normalmente 'cadastrada')
        if ($primeiro && $andamento->id === $primeiro->id) {
            return back()->withErrors('Não é permitido excluir o primeiro andamento (cadastrada).');
        }

        $andamento->delete();

        return back()->with('ok', 'Andamento excluído.');
    }
}
