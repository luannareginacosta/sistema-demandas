<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClienteController extends Controller
{
    /**
     * Listagem das Bases (Clientes)
     */
    public function index(Request $request)
    {
        $q = $request->get('q');

        $clientes = Cliente::withCount('usuarios')
            ->when($q, function ($query) use ($q) {
                $query->where('nome', 'like', "%{$q}%")
                    ->orWhere('rota', 'like', "%{$q}%");
            })
            ->orderBy('nome')
            ->paginate(15);

        return view('admin.clientes.index', compact('clientes', 'q'));
    }
    public function edit(Cliente $cliente)
    {
        // Carrega usuários já vinculados
        $cliente->load('usuarios');

        // Busca usuários que AINDA NÃO estão vinculados a esta base para o select de vínculo
        $usuariosDisponiveis = \App\Models\User::whereDoesntHave('clientes', function($q) use ($cliente) {
            $q->where('cliente_id', $cliente->id);
        })->orderBy('name')->get();

        return view('admin.clientes.create', compact('cliente', 'usuariosDisponiveis'));
    }

    /**
     * Método extra para vincular usuário existente via AJAX ou Post rápido
     */
    public function vincularUsuario(Request $request, Cliente $cliente)
    {
        $request->validate(['user_id' => 'required|exists:users,id', 'permissao' => 'required']);

        $cliente->usuarios()->attach($request->user_id, ['permissao' => $request->permissao]);

        return back()->with('success', 'Usuário vinculado com sucesso!');
    }
    /**
     * Tela de Nova Base
     */
    public function create()
    {
        $cliente = new Cliente();
        return view('admin.clientes.create', compact('cliente'));
    }
    public function updatePermissao(Request $request, Cliente $cliente, User $user)
    {
        $request->validate(['permissao' => 'required']);

        // O método updateExistingPivot atualiza os campos da tabela pivô (cliente_user)
        $cliente->usuarios()->updateExistingPivot($user->id, [
            'permissao' => $request->permissao
        ]);

        return back()->with('success', 'Permissão de ' . $user->name . ' atualizada!');
    }

    public function desvincularUsuario(Cliente $cliente, User $user)
    {
        // Remove o vínculo na tabela cliente_user
        $cliente->usuarios()->detach($user->id);

        return back()->with('success', 'Acesso de ' . $user->name . ' removido.');
    }
    /**
     * Salvar Nova Base + Admin
     */
    public function store(Request $request)
    {
        $request->validate([
            'nome'           => 'required|string|max:255',
            'rota'           => 'required|string|max:100|unique:clientes,rota',
            'logo'           => 'nullable|image|max:2048',
            // Validação do Usuário Mestre
            'name_admin'     => 'required|string|max:255',
            'email_admin'    => 'required|email|unique:users,email',
            'password_admin' => 'required|min:6',
        ]);

        try {
            DB::transaction(function () use ($request) {
                // 1. Criar o Município/Base
                $cliente = Cliente::create([
                    'nome'   => $request->nome,
                    'rota'   => Str::slug($request->rota),
                    'status' => 'ativo',
                ]);

                // 2. Upload da Logo
                if ($request->hasFile('logo')) {
                    $path = $request->file('logo')->store('logos', 'public');
                    $cliente->update(['logo' => $path]);
                }

                // 3. Criar o Primeiro Usuário
                $user = User::create([
                    'name'     => $request->name_admin,
                    'email'    => $request->email_admin,
                    'password' => Hash::make($request->password_admin),
                ]);

                // 4. Atalho: Vínculo automático na cliente_user com permissão admin
                $user->clientes()->attach($cliente->id, [
                    'permissao'  => 'admin', // Aqui já define como o manda-chuva da base
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            });

            return redirect()->route('clientes.index')->with('success', 'Base e Usuário Admin criados com sucesso!');

        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['erro' => 'Falha ao processar: ' . $e->getMessage()]);
        }
    }
    /**
     * Editar Base
     */

    /**
     * Atualizar Base
     */
    public function update(Request $request, Cliente $cliente)
    {
        $request->validate([
            'nome'   => 'required|string|max:255',
            'rota'   => 'required|string|max:100|unique:clientes,rota,' . $cliente->id,
            'status' => 'required|in:ativo,bloqueado',
            'logo'   => 'nullable|image|max:2048',
        ]);

        try {
            $cliente->update([
                'nome'   => $request->nome,
                'rota'   => Str::slug($request->rota),
                'status' => $request->status,
            ]);

            if ($request->hasFile('logo')) {
                // Remove a antiga se existir
                if ($cliente->logo) {
                    Storage::disk('public')->delete($cliente->logo);
                }
                $path = $request->file('logo')->store('logos', 'public');
                $cliente->update(['logo' => $path]);
            }

            return redirect()->route('clientes.index')->with('success', 'Base atualizada!');

        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['erro' => 'Erro: ' . $e->getMessage()]);
        }
    }
}
