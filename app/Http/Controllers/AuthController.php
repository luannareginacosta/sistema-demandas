<?php

namespace App\Http\Controllers;

use App\Models\Acesso;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        $request->validate([
            'codigo_municipio' => 'required|string',
            'email'            => 'required|email',
            'password'         => 'required',
        ]);

        $acesso = Acesso::where('codigo_login', $request->codigo_municipio)->first();

        if (!$acesso) {
            return back()->withErrors(['codigo_municipio' => 'Município não encontrado.']);
        }
        if ($acesso->status !== 'A') {
            return back()->withErrors(['codigo_municipio' => 'Município bloqueado ou inativo.']);
        }

        // 1) Configura conexão dinâmica
        config([
            'database.connections.municipio_dinamico.database' => $acesso->nome_banco,
            'database.connections.municipio_dinamico.username' => $acesso->db_user,
            'database.connections.municipio_dinamico.password' => $acesso->db_pass,
        ]);
        DB::purge('municipio_dinamico');
        DB::reconnect('municipio_dinamico');

        // 2) Torna essa conexão a default p/ Eloquent/Auth funcionarem no banco do município
        config(['database.default' => 'municipio_dinamico']);

        // 3) Busca usuário e valida senha
        $user = DB::connection('municipio_dinamico')
            ->table('users')
            ->where('email', $request->email)
            ->first();

        if ($user && Hash::check($request->password, $user->password)) {
            // 4) Loga pelo ID (agora usando a default = municipio_dinamico)
            Auth::loginUsingId($user->id);

            // 5) Busca setor do usuário e guarda na sessão
            $setor = null;
            if (!empty($user->setor_id)) {
                $setor = DB::connection('municipio_dinamico')
                    ->table('setores')
                    ->select('id','nome','sigla')
                    ->where('id', $user->setor_id)
                    ->first();
            }

            session([
                // dados da conexão
                'municipio_banco' => $acesso->nome_banco,
                'municipio_user'  => $acesso->db_user,
                'municipio_pass'  => $acesso->db_pass,
                // dados do setor do usuário
                'user_setor_id'   => $setor->id   ?? null,
                'user_setor_nome' => $setor->nome ?? null,
                'user_setor_sigla'=> $setor->sigla?? null,
            ]);

            return redirect()->route('home')->with('success', 'Seja bem-vindo!');
        }

        return redirect('/login')->withErrors([
            'email' => 'As credenciais estão incorretas para este município.',
        ]);
    }

    public function logout()
    {
        Auth::logout();
        return redirect('/login');
    }

   public function register(Request $request)
{
    $request->validate([
        'name'     => 'required|string|max:255',
        'email'    => 'required|string|email|max:255|unique:users',
        'password' => 'required|string|min:6|confirmed',
        'VTipoUser'=> 'nullable|in:S,C',
    ]);

    // força cidadão se vier de ?cit=1 (ou confie no hidden do form)
    $tipo = $request->input('VTipoUser', $request->boolean('cit') ? 'C' : 'S');

    $user = User::create([
        'name'       => $request->name,
        'email'      => $request->email,
        'password'   => Hash::make($request->password),
        'VTipoUser'  => $tipo,
    ]);

    Auth::login($user);
    return redirect()->route('login')->with('success', 'Conta criada com sucesso. Seja bem-vindo!');
}
}
