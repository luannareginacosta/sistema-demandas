<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\ClienteFatura;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ClienteDadosController extends Controller
{




public function index(Request $request)
{
    $q = trim((string) $request->input('q')); // pesquisa avançada
    $numero = $request->input('numero_cliente', $request->input('numero', $request->input('cliente')));

    // Base com os mesmos filtros da listagem
    $base = ClienteFatura::query()
        ->when($numero, function ($query) use ($numero) {
            $query->where('numero_do_cliente', $numero);
        })
        ->when($q, function ($query) use ($q) {
            $like = '%'.$q.'%';
            $query->where(function ($sub) use ($like) {
                $sub->where('numero_do_cliente', 'like', $like)
                    ->orWhere('pagador', 'like', $like)
                    ->orWhere('endereco', 'like', $like)
                    ->orWhere('tipo_imovel', 'like', $like);
            });
        });

    // Listagem paginada
    $clientes = (clone $base)
        ->orderBy('numero_do_cliente')
        ->paginate(20)
        ->appends($request->query());

    // Contadores (refletem os mesmos filtros)
    $totalClientes = (clone $base)->count();

    $semFoto = (clone $base)
        ->where(function ($q) {
            $q->whereNull('foto_imovel')
              ->orWhere('foto_imovel', '');
        })
        ->count();

    $semTipo = (clone $base)
        ->where(function ($q) {
            $q->whereNull('tipo_imovel')
              ->orWhere('tipo_imovel', '')
              ->orWhere('tipo_imovel', 'Não informado');
        })
        ->count();

    // Sem vistoria (nenhuma relacionada) e Com vistoria (pelo menos uma)
    $semVistoria = (clone $base)->doesntHave('vistorias')->count();
    $comVistoria = (clone $base)->has('vistorias')->count();

    $totais = compact('totalClientes', 'semFoto', 'semTipo', 'semVistoria', 'comVistoria');

    return view('cliente-dados.index', [
        'clientes' => $clientes,
        'totais'   => $totais
    ]);}


    public function edit($id)
    {
        $cliente = ClienteFatura::findOrFail($id);
        return view('cliente-dados.edit', compact('cliente'));
    }

    public function update(Request $request, $id)
    {
        $cliente = ClienteFatura::findOrFail($id);

        // Validação dos dados
        $request->validate([
            'numero_do_cliente' => 'required',
            'pagador'           => 'required',
            'endereco'          => 'required',
            'tipo_imovel'       => 'required',
            'foto_imovel'       => 'nullable|image|max:2048',
        ]);

        // Atualização dos campos
        $cliente->numero_do_cliente = $request->numero_do_cliente;
        $cliente->pagador           = $request->pagador;
        $cliente->endereco          = $request->endereco;
        $cliente->tipo_imovel       = $request->tipo_imovel;

        if ($request->hasFile('foto_imovel')) {
            $path = $request->file('foto_imovel')->store('clientes/fachadas', 'public');
            $cliente->foto_imovel = $path;
        }

        $cliente->save();

        return redirect()->route('cliente-dados.index')->with('success', 'Cadastro atualizado com sucesso!');
    }
}
