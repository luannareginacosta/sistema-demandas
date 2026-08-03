<?php

namespace App\Http\Controllers;

use App\Models\Ocupacao;
use Illuminate\Http\Request;

class OcupacaoController extends Controller
{
     public function index(Request $request)
    {
        $q = $request->get('q');
        $ocupacoes = Ocupacao::query()
            ->when($q, fn($qry) =>
                $qry->where('nome', 'like', "%{$q}%")
                    ->orWhere('descricao', 'like', "%{$q}%")
            )
            ->orderBy('nome')
            ->paginate(10)
            ->withQueryString();

        return view('ocupacoes.index', compact('ocupacoes', 'q'));
    }

    public function create()
    {
        return view('ocupacoes.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nome' => ['required','string','max:120'],
            'descricao' => ['nullable','string','max:255'],
            'status' => ['required','in:ativo,inativo'],
        ]);

        Ocupacao::create($data);
        return redirect()->route('ocupacao.index')->with('success', 'Ocupação criada com sucesso!');
    }

   public function edit(Ocupacao $ocupacao)
{
    // Reaproveita a mesma view do create
    return view('ocupacoes.create', compact('ocupacao'));
}

public function update(Request $request, Ocupacao $ocupacao)
{
    $data = $request->validate([
        'nome' => ['required','string','max:120'],
        'descricao' => ['nullable','string','max:255'],
        'status' => ['required','in:ativo,inativo'],
    ]);

    $ocupacao->update($data);

    return redirect()
        ->route('ocupacao.index')
        ->with('success', 'Ocupação atualizada com sucesso!');
}

    public function destroy(Ocupacao $ocupacao)
    {
        $ocupacao->delete();
        return back()->with('success', 'Ocupação excluída!');
    }

    /**
     * Alterna o status (ativo <-> inativo)
     */
    public function toggleStatus(Ocupacao $ocupacao)
    {
        $ocupacao->update([
            'status' => $ocupacao->status === 'ativo' ? 'inativo' : 'ativo',
        ]);

        return back()->with('success', 'Status atualizado!');
    }
}
