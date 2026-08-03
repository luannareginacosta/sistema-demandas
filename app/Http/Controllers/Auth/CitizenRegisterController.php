<?php



// app/Http/Controllers/Auth/CitizenRegisterController.php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Storage;

class CitizenRegisterController extends Controller
{
    public function create()
    {
        return view('auth.register-cidadao');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(6), 'confirmed'],
            'photo'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $payload = [
            'name'       => $data['name'],
            'email'      => $data['email'],
            'password'   => Hash::make($data['password']),
            'VTipoUser'  => 'C', // <<< Cidadão
            'setor_id'   => null,
            'ativo'      => true,
        ];

        if ($request->hasFile('photo')) {
            $payload['photo'] = $request->file('photo')->store('users', 'public');
        }

        $user = User::create($payload);

        // Se quiser login automático:
        auth()->login($user);

        return redirect()->route('home')->with('success', 'Cadastro realizado com sucesso!');
    }
}
