<?php

namespace App\Http\Controllers;

use App\Models\Agente;
use App\Models\Ocupacao;
use Illuminate\Http\Request;

class AgenteController extends Controller
{
    public function index(Request $request)
{
    $q = trim($request->get('q', ''));
    $categoria = $request->get('categoria');

    $agentes = Agente::with('ocupacao')
        ->when($q, function($qry) use ($q) {
            $qry->where(function($w) use ($q) {
                $w->where('nome', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%")
                  ->orWhere('telefone', 'like', "%{$q}%")
                  ->orWhere('cpf', 'like', "%{$q}%")
                  ->orWhere('cnpj', 'like', "%{$q}%")
                  ->orWhere('matricula', 'like', "%{$q}%");
            });
        })
        ->when($categoria, function($qry) use ($categoria) {
            $qry->where('categoria', $categoria);
        })
        ->orderBy('nome')
        ->paginate(10)
        ->withQueryString();

    return view('agentes.index', compact('agentes', 'q', 'categoria'));
}


    public function create()
    {
        $ocupacoes = Ocupacao::where('status', 'ativo')->orderBy('nome')->get();
        return view('agentes.create', compact('ocupacoes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tipo'       => ['required','in:servidor,contratado,empresa'],
            'categoria'  => ['required','in:fisica,juridica'],
            'nome'       => ['required','string','max:180'],
            'cpf'        => ['nullable','digits:11'],
            'cnpj'       => ['nullable','digits:14'],
            'matricula'  => ['nullable','string','max:60'],
            'id_ocupacao'=> ['nullable','exists:ocupacoes,id'],
            'email'      => ['nullable','email','max:180'],
            'telefone'   => ['nullable','string','max:60'],
            'endereco'   => ['nullable','string'],
            'obs'        => ['nullable','string'],
            'data_inicio'=> ['nullable','date'],
            'data_fim'   => ['nullable','date'],
            'status'     => ['required','in:ativo,inativo'],
        ]);

        Agente::create($data);
        return redirect()->route('agentes.index')->with('success', 'Agente criado com sucesso!');
    }

    public function edit(Agente $agente)
    {
        $ocupacoes = Ocupacao::where('status', 'ativo')->orderBy('nome')->get();
        return view('agentes.create', compact('agente','ocupacoes'));
    }

    public function update(Request $request, Agente $agente)
    {
        $data = $request->validate([
            'tipo'       => ['required','in:servidor,contratado,empresa'],
            'categoria'  => ['required','in:fisica,juridica'],
            'nome'       => ['required','string','max:180'],
            'cpf'        => ['nullable','digits:11'],
            'cnpj'       => ['nullable','digits:14'],
            'matricula'  => ['nullable','string','max:60'],
            'id_ocupacao'=> ['nullable','exists:ocupacoes,id'],
            'email'      => ['nullable','email','max:180'],
            'telefone'   => ['nullable','string','max:60'],
            'endereco'   => ['nullable','string'],
            'obs'        => ['nullable','string'],
            'data_inicio'=> ['nullable','date'],
            'data_fim'   => ['nullable','date'],
            'status'     => ['required','in:ativo,inativo'],
        ]);

        $agente->update($data);
        return redirect()->route('agentes.index')->with('success', 'Agente atualizado!');
    }

    public function destroy(Agente $agente)
    {
        $agente->delete();
        return back()->with('success', 'Agente excluído!');
    }

    public function toggleStatus(Agente $agente)
    {
        $agente->update([
            'status' => $agente->status === 'ativo' ? 'inativo' : 'ativo',
        ]);
        return back()->with('success', 'Status atualizado!');
    }
}
