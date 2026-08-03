<?php

namespace App\Http\Controllers;

use App\Models\Setor;
use Illuminate\Http\Request;

class SetorController extends Controller
{
    /**
     * Listagem com busca e paginação.
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $setores = Setor::when($q, function ($qq) use ($q) {
                $qq->where('nome', 'like', "%{$q}%")
                   ->orWhere('sigla', 'like', "%{$q}%")
                   ->orWhere('descricao', 'like', "%{$q}%");
            })
            ->orderBy('nome')
            ->paginate(12)
            ->withQueryString();

        return view('setor.index', compact('setores'));
    }

    /**
     * Form de criação.
     */
    public function create()
    {
        return view('setor.create');
    }

    /**
     * Salvar novo setor.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nome'      => ['required','string','max:255','unique:setores,nome'],
            'sigla'     => ['nullable','string','max:20'],
            'descricao' => ['nullable','string','max:500'],
            // sua view pode mandar "status" (ativo|inativo); mapeamos pra boolean:
            'status'    => ['nullable','in:ativo,inativo'],
            'ativo'     => ['nullable','boolean'],
        ]);

        // se veio "status", sobrepõe "ativo"
        if ($request->filled('status')) {
            $data['ativo'] = $request->input('status') === 'ativo';
        }
        $data['ativo'] = (bool)($data['ativo'] ?? true);

        // não salvar 'status' na tabela
        unset($data['status']);

        Setor::create($data);

        return redirect()->route('setor.index')->with('success', 'Setor criado com sucesso.');
    }

    /**
     * Form de edição.
     */
    public function edit(Setor $setor)
    {
        return view('setor.create', compact('setor'));
    }

    /**
     * Atualizar setor.
     */
    public function update(Request $request, Setor $setor)
    {
        $data = $request->validate([
            'nome'      => ['required','string','max:255',"unique:setores,nome,{$setor->id}"],
            'sigla'     => ['nullable','string','max:20'],
            'descricao' => ['nullable','string','max:500'],
            'status'    => ['nullable','in:ativo,inativo'],
            'ativo'     => ['nullable','boolean'],
        ]);

        if ($request->filled('status')) {
            $data['ativo'] = $request->input('status') === 'ativo';
        }
        $data['ativo'] = (bool)($data['ativo'] ?? $setor->ativo);

        unset($data['status']);

        $setor->update($data);

        return redirect()->route('setor.index')->with('success', 'Setor atualizado com sucesso.');
    }

    /**
     * Remover setor.
     */
public function destroy(Setor $setor)
{
    $user = auth()->user();

    // Verifica se o usuário logado é administrador
    if (!$user || $user->VTipoUser !== 'A') {
        return back()->with('error', 'Apenas administradores podem excluir setores.');
    }

    // Exclui o setor
    $setor->delete();

    return redirect()
        ->route('setor.index')
        ->with('success', 'Setor excluído com sucesso.');
}


    /**
     * Alternar ativo <-> inativo.
     */
    public function toggleAtivo(Setor $setor)
    {
        $setor->update([
            'ativo' => !$setor->ativo,
        ]);

        return redirect()->route('setor.index')->with('success', 'Status do setor atualizado.');
    }
}