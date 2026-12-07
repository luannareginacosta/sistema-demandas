<?php

namespace App\Http\Controllers;

use App\Models\Entidade;
use Illuminate\Http\Request;

class EntidadeController extends Controller
{
    public function index()
    {
        $entidades = Entidade::all();
        return view('entidades.index', compact('entidades'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'codigo_agrupador' => 'required|unique:entidades,codigo_agrupador',
            'descricao' => 'required|string|max:255',
        ]);

        Entidade::create($request->only(['codigo_agrupador', 'descricao']));

        return redirect()->back()->with('success', 'Entidade cadastrada com sucesso!');
    }

    public function update(Request $request, Entidade $entidade)
    {
        $request->validate([
            'codigo_agrupador' => 'required|unique:entidades,codigo_agrupador,' . $entidade->id,
            'descricao' => 'required|string|max:255',
        ]);

        $entidade->update($request->only(['codigo_agrupador', 'descricao']));

        return redirect()->back()->with('success', 'Entidade atualizada com sucesso!');
    }

    public function destroy(Entidade $entidade)
    {
        $entidade->delete();
        return redirect()->back()->with('success', 'Entidade excluída com sucesso!');
    }
}
