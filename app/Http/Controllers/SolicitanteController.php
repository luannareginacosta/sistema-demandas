<?php

namespace App\Http\Controllers;

use App\Models\Solicitante;
use Illuminate\Http\Request;

class SolicitanteController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $solicitantes = Solicitante::when($q, function ($query) use ($q) {
                $query->where('nome', 'like', "%{$q}%")
                      ->orWhere('apelido', 'like', "%{$q}%")
                      ->orWhere('cpf', 'like', "%{$q}%");
            })
            ->orderBy('nome')
            ->paginate(10)
            ->withQueryString();

        return view('solicitante.index', compact('solicitantes'));
    }

    public function create()
    {
        return view('solicitante.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nome'            => ['required','string','max:255'],
            'apelido'         => ['nullable','string','max:255'],
            'telefone'        => ['nullable','string','max:20'],
            'endereco'        => ['nullable','string','max:255'],
            'cpf'             => ['nullable','string','max:14'],
            'data_nascimento' => ['nullable','date'],
        ]);

        Solicitante::create($data);

        return redirect()->route('solicitante.index')
                         ->with('success', 'Solicitante cadastrado com sucesso.');
    }

    public function edit(Solicitante $solicitante)
    {
        return view('solicitante.create', compact('solicitante'));
    }

    public function update(Request $request, Solicitante $solicitante)
    {
        $data = $request->validate([
            'nome'            => ['required','string','max:255'],
            'apelido'         => ['nullable','string','max:255'],
            'telefone'        => ['nullable','string','max:20'],
            'endereco'        => ['nullable','string','max:255'],
            'cpf'             => ['nullable','string','max:14'],
            'data_nascimento' => ['nullable','date'],
        ]);

        $solicitante->update($data);

        return redirect()->route('solicitante.index')
                         ->with('success', 'Solicitante atualizado com sucesso.');
    }

   public function destroy(Solicitante $solicitante)
{
    $user = auth()->user();

    // Permissão apenas para administradores
    if (!$user || $user->VTipoUser !== 'A') {
        return back()->with('error', 'Apenas administradores podem excluir solicitantes.');
    }

    // Executa exclusão
    $solicitante->delete();

    return redirect()
        ->route('solicitante.index')
        ->with('success', 'Solicitante removido com sucesso.');
}

}
