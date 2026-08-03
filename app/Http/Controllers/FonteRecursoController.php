<?php

namespace App\Http\Controllers;

use App\Models\FonteRecurso;
use Illuminate\Http\Request;

class FonteRecursoController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->get('q', ''));
        $fontes = FonteRecurso::query()
            ->when($q, fn($qry) =>
                $qry->where('codigo','like',"%{$q}%")
                    ->orWhere('descricao','like',"%{$q}%")
                    ->orWhere('tipo','like',"%{$q}%")
            )
            ->orderBy('descricao')
            ->paginate(10)
            ->withQueryString();

        return view('fontes.index', compact('fontes','q'));
    }

    public function create()
    {
        return view('fontes.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'codigo'    => ['required','string','max:40','unique:fonte_recurso,codigo'],
            'descricao' => ['required','string','max:255'],
            'tipo'      => ['required','in:municipal,estadual,federal,privado,convenio,outro'],
        ]);

        FonteRecurso::create($data);
        return redirect()->route('fontes.index')->with('success','Fonte cadastrada com sucesso!');
    }

    public function edit(FonteRecurso $fonte)
    {
        return view('fontes.create', compact('fonte'));
    }

    public function update(Request $request, FonteRecurso $fonte)
    {
        $data = $request->validate([
            'codigo'    => ['required','string','max:40','unique:fonte_recurso,codigo,'.$fonte->id],
            'descricao' => ['required','string','max:255'],
            'tipo'      => ['required','in:municipal,estadual,federal,privado,convenio,outro'],
        ]);

        $fonte->update($data);
        return redirect()->route('fontes.index')->with('success','Fonte atualizada!');
    }

    public function destroy(FonteRecurso $fonte)
    {
        $fonte->delete();
        return back()->with('success','Fonte excluída!');
    }
}
