<?php

// app/Http/Controllers/CategoriaController.php
namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $categorias = Categoria::when($q, fn($qq) =>
                $qq->where('descricao', 'like', "%{$q}%")
            )
            ->orderBy('descricao')
            ->paginate(10)
            ->appends($request->query());

        return view('categoria.index', compact('categorias'));
    }

    public function create()
    {
        return view('categoria.create'); // mesmo form para criar/editar
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'descricao' => ['required','string','max:100'],
        ]);

        Categoria::create($data);
        return redirect()->route('categoria.index')->with('success','Categoria criada com sucesso!');
    }

    public function edit(Categoria $categoria)
    {
        return view('categoria.create', compact('categoria')); // mesmo form
    }

    public function update(Request $request, Categoria $categoria)
    {
        $data = $request->validate([
            'descricao' => ['required','string','max:100'],
        ]);

        $categoria->update($data);
        return redirect()->route('categoria.index')->with('success','Categoria atualizada com sucesso!');
    }

public function destroy(Categoria $categoria)
{
    $user = auth()->user();

    // Permite apenas se o usuário for Administrador
    if (!$user || $user->VTipoUser !== 'A') {
        return back()->with('error', 'Apenas administradores podem excluir categorias.');
    }

    // Executa exclusão
    $categoria->delete();

    return redirect()
        ->route('categoria.index')
        ->with('success', 'Categoria excluída com sucesso!');
}

}
