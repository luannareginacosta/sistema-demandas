<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Bases dos municipios (clientes), na area administrativa (so Master, com a senha do administrativo).
 * Criar uma base nova e pela Implantacao de municipio (que ja cria os usuarios).
 */
class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->get('q');

        $clientes = Cliente::withCount('usuarios')
            ->when($q, function ($query) use ($q) {
                $query->where(fn ($w) => $w->where('nome', 'like', "%{$q}%")->orWhere('codigo', 'like', "%{$q}%"));
            })
            ->orderBy('nome')
            ->paginate(15);

        return view('admin.clientes.index', compact('clientes', 'q'));
    }

    /** Base nova: e a Implantacao de municipio. */
    public function create()
    {
        return redirect()->route('primeiro-acesso.create');
    }

    public function edit(Cliente $cliente)
    {
        $cliente->load('usuarios');
        $usuariosDisponiveis = User::whereDoesntHave('clientes', fn ($q) => $q->where('cliente_id', $cliente->id))
            ->orderBy('name')->get();

        return view('admin.clientes.create', compact('cliente', 'usuariosDisponiveis'));
    }

    public function update(Request $request, Cliente $cliente)
    {
        $dados = $request->validate([
            'nome'   => ['required', 'string', 'max:255'],
            'codigo' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('clientes', 'codigo')->ignore($cliente->id)],
            'status' => ['required', Rule::in(['ativo', 'bloqueado', 'pendente'])],
            'logo'   => ['nullable', 'image', 'max:2048'],
        ]);

        $cliente->fill([
            'nome'   => $dados['nome'],
            'codigo' => Str::slug($dados['codigo']),
            'status' => $dados['status'],
        ]);
        if ($request->hasFile('logo')) {
            if ($cliente->logo && Storage::disk('public')->exists($cliente->logo)) {
                Storage::disk('public')->delete($cliente->logo);
            }
            $cliente->logo = $request->file('logo')->store('logos', 'public');
        }
        $cliente->save();

        if ((int) session('cliente_id') === $cliente->id) {
            session(['cliente_nome' => $cliente->nome, 'cliente_logo' => $cliente->logo]);
        }

        return redirect()->route('clientes.edit', $cliente)->with('success', 'Base atualizada.');
    }

    public function vincularUsuario(Request $request, Cliente $cliente)
    {
        $request->validate(['user_id' => 'required|exists:users,id', 'permissao' => ['required', Rule::in(['admin', 'usuario'])]]);
        $cliente->usuarios()->syncWithoutDetaching([$request->user_id => ['permissao' => $request->permissao]]);

        return back()->with('success', 'Usuário vinculado com sucesso!');
    }

    public function updatePermissao(Request $request, Cliente $cliente, User $user)
    {
        $request->validate(['permissao' => ['required', Rule::in(['admin', 'usuario'])]]);
        $cliente->usuarios()->updateExistingPivot($user->id, ['permissao' => $request->permissao]);

        return back()->with('success', 'Permissão de ' . $user->name . ' atualizada!');
    }

    public function desvincularUsuario(Cliente $cliente, User $user)
    {
        $cliente->usuarios()->detach($user->id);

        return back()->with('success', 'Acesso de ' . $user->name . ' removido.');
    }
}
