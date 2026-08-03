<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PrimeiroAcessoController extends Controller
{
    public function create()
    {
        return view('admin.primeiro-acesso');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'municipio_nome' => ['required', 'string', 'max:255'],
            'municipio_codigo' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('clientes', 'codigo')],
            'usuarios' => ['required', 'array', 'min:1', 'max:20'],
            'usuarios.*.name' => ['required', 'string', 'max:255'],
            'usuarios.*.email' => ['required', 'email', 'max:255', 'distinct:ignore_case'],
            'usuarios.*.password' => ['nullable', 'string', 'min:8'],
            'usuarios.*.permissao' => ['required', Rule::in(['admin', 'usuario'])],
            'acessar_agora' => ['nullable', 'boolean'],
        ]);

        $cliente = DB::transaction(function () use ($data, $request): Cliente {
            $cliente = Cliente::create([
                'nome' => $data['municipio_nome'],
                'codigo' => Str::slug($data['municipio_codigo']),
                'status' => 'ativo',
            ]);

            // O master nunca perde o acesso à base que acabou de implantar.
            $cliente->usuarios()->syncWithoutDetaching([
                $request->user()->id => ['permissao' => 'admin'],
            ]);

            foreach ($data['usuarios'] as $index => $usuarioData) {
                $user = User::where('email', $usuarioData['email'])->first();

                if (!$user && empty($usuarioData['password'])) {
                    throw ValidationException::withMessages([
                        "usuarios.{$index}.password" => 'Informe uma senha para o novo usuário.',
                    ]);
                }

                if (!$user) {
                    $user = User::create([
                        'name' => $usuarioData['name'],
                        'email' => strtolower($usuarioData['email']),
                        'password' => Hash::make($usuarioData['password']),
                        'VTipoUser' => $usuarioData['permissao'] === 'admin' ? 'A' : 'S',
                    ]);
                }

                $cliente->usuarios()->syncWithoutDetaching([
                    $user->id => ['permissao' => $usuarioData['permissao']],
                ]);
            }

            return $cliente->load('usuarios');
        });

        if ($request->boolean('acessar_agora', true)) {
            $master = $cliente->usuarios->firstWhere('id', $request->user()->id);
            $request->session()->put([
                'cliente_id' => $cliente->id,
                'cliente_nome' => $cliente->nome,
                'cliente_logo' => $cliente->logo,
                'cliente_permissao' => $master?->pivot?->permissao ?? 'admin',
            ]);
        }

        return redirect()->route('home')->with(
            'success',
            "Município {$cliente->nome} criado com {$cliente->usuarios->count()} usuário(s) vinculado(s)."
        );
    }
}
