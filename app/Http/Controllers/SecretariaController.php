<?php

namespace App\Http\Controllers;

use App\Models\Secretaria;
use Illuminate\Http\Request;

class SecretariaController extends Controller
{
    /**
     * Exibe a listagem das secretarias (com busca e paginação)
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $secretarias = Secretaria::when($q, function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nome', 'like', "%{$q}%")
                      ->orWhere('sigla', 'like', "%{$q}%");
                });
            })
            ->orderBy('nome')
            ->paginate(10)
            ->appends($request->query());

        return view('secretaria.index', compact('secretarias'));
    }

    /**
     * Exibe o formulário de criação de uma nova secretaria
     */
    public function create()
    {
        return view('secretaria.create'); // mesmo form usado para criar/editar
    }

    /**
     * Armazena uma nova secretaria
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nome'  => ['required', 'string', 'max:150'],
            'sigla' => ['nullable', 'string', 'max:20'],
        ]);

        Secretaria::create($data);

        return redirect()
            ->route('secretaria.index')
            ->with('success', 'Secretaria criada com sucesso!');
    }

    /**
     * Exibe o formulário de edição
     */
    public function edit(Secretaria $secretarium)
    {
        $secretaria = $secretarium;

        return view('secretaria.create', compact('secretaria')); // usa o mesmo form
    }

    /**
     * Atualiza uma secretaria existente
     */
    public function update(Request $request, Secretaria $secretarium)
    {
        $secretaria = $secretarium;

        $data = $request->validate([
            'nome'  => ['required', 'string', 'max:150'],
            'sigla' => ['nullable', 'string', 'max:20'],
        ]);

        $secretaria->update($data);

        return redirect()
            ->route('secretaria.index')
            ->with('success', 'Secretaria atualizada com sucesso!');
    }

    /**
     * Remove uma secretaria
     */
   public function destroy(Secretaria $secretarium)
{
    $secretaria = $secretarium;
    $user = auth()->user();

    // Verifica se o usuário logado é administrador
    if (!$user || $user->VTipoUser !== 'A') {
        return back()->with('error', 'Apenas administradores podem excluir secretarias.');
    }

    // Exclui a secretaria
    $secretaria->delete();

    return redirect()
        ->route('secretaria.index')
        ->with('success', 'Secretaria excluída com sucesso!');
}

}
