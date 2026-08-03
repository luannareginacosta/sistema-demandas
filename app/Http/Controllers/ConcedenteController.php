<?php

namespace App\Http\Controllers;

use App\Models\Concedente;
use Illuminate\Http\Request;

class ConcedenteController extends Controller
{
   
   // app/Http/Controllers/ConcedenteController.php
public function index(Request $request)
{
    $q = trim($request->get('q', ''));

    $concedentes = \App\Models\Concedente::query()
        ->when($q, function ($query) use ($q) {
            $query->where(function ($w) use ($q) {
                $w->where('descricao', 'like', "%{$q}%")
                  ->orWhere('sigla', 'like', "%{$q}%")
                  ->orWhere('esfera', 'like', "%{$q}%");
            });
        })
        ->withCount('convenios')
        ->orderBy('descricao')
        ->paginate(12)
        ->withQueryString();

    return view('concedentes.index', compact('concedentes'));
}



public function create()
{
    return view('concedentes.create', ['concedente' => new Concedente()]);
}



    public function store(Request $request)
    {
       $data = $request->validate([
    'descricao' => 'required|string|max:150',
    'sigla'     => 'nullable|string|max:20',
    'esfera'    => 'required|in:federal,estadual,municipal,privado',
]);

        Concedente::create($data);

        return redirect()->route('concedentes.index')->with('success', 'Concedente criado com sucesso!');
    }
public function edit(Concedente $concedente)
{
    return view('concedentes.create', compact('concedente'));
}

    public function update(Request $request, Concedente $concedente)
    {
       $data = $request->validate([
    'descricao' => 'required|string|max:150',
    'sigla'     => 'nullable|string|max:20',
    'esfera'    => 'required|in:federal,estadual,municipal,privado',
]);

        $concedente->update($data);

        return redirect()->route('concedentes.index')->with('success', 'Concedente atualizado com sucesso!');
    }

    public function destroy(Concedente $concedente)
    {
        if ($concedente->convenios()->count() > 0) {
            return back()->with('error', 'Não é possível excluir: existem convênios vinculados.');
        }

        $concedente->delete();

        return redirect()->route('concedentes.index')->with('success', 'Concedente excluído com sucesso!');
    }
}
