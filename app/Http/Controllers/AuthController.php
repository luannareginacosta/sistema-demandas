<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.index');
    }

    public function showRegisterForm()
    {
        return view('auth.create');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'E-mail ou senha incorretos.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->forget(['cliente_id', 'cliente_nome', 'cliente_logo', 'cliente_permissao']);
        $clientes = $request->user()->clientes()->where('status', 'ativo')->get();

        if ($clientes->isEmpty()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return back()->withErrors(['email' => 'Usuário sem município liberado.']);
        }

        return redirect()->route('municipio.escolher');
    }

    public function showEscolherMunicipio()
    {
        $clientes = request()->user()->clientes()->where('status', 'ativo')->orderBy('nome')->get();
        abort_if($clientes->isEmpty(), 403, 'Usuário sem município liberado.');

        return view('auth.escolher', compact('clientes'));
    }

    public function selecionarMunicipio(Request $request, Cliente $cliente)
    {
        $cliente = $request->user()->clientes()
            ->whereKey($cliente->id)
            ->where('status', 'ativo')
            ->firstOrFail();

        $this->guardarClienteNaSessao($request, $cliente);
        return redirect()->route('home')->with('success', "Acessando: {$cliente->nome}");
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

   public function register(Request $request)
{
    $request->validate([
        'name'     => 'required|string|max:255',
        'email'    => 'required|string|email|max:255|unique:users',
        'password' => 'required|string|min:6|confirmed',
    ]);

    $user = User::create([
        'name'       => $request->name,
        'email'      => $request->email,
        'password'   => Hash::make($request->password),
        'VTipoUser'  => 'C',
    ]);

    $clientes = Cliente::where('status', 'ativo')->get();
    if ($clientes->count() !== 1) {
        $user->delete();
        return back()->withInput()->withErrors([
            'email' => 'O cadastro público exige a identificação do município. Solicite seu acesso ao administrador.',
        ]);
    }

    $user->clientes()->attach($clientes->first()->id, ['permissao' => 'usuario']);

    return redirect()->route('login')->with('success', 'Conta criada com sucesso.');
}

    private function guardarClienteNaSessao(Request $request, Cliente $cliente): void
    {
        $request->session()->put([
            'cliente_id' => $cliente->id,
            'cliente_nome' => $cliente->nome,
            'cliente_logo' => $cliente->logo,
            'cliente_permissao' => $cliente->pivot->permissao,
        ]);
    }
}
