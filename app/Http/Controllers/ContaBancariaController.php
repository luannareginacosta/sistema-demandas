<?php

namespace App\Http\Controllers;

use App\Models\ContaBancaria;
use App\Models\Convenio;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContaBancariaController extends Controller
{
    // GET /convenios/{convenio}/contas
    public function index(Convenio $convenio)
    {
        $contas = $convenio->contas()->latest()->paginate(12);
        return view('convenios.contas.index', compact('convenio','contas'));
    }

    // GET /convenios/{convenio}/contas/create
    public function create(Convenio $convenio)
    {
        // usa a mesma view do edit
        $conta = new ContaBancaria(['tipo' => 'CONVENIO']);
        return view('convenios.contas.create', [
            'convenio' => $convenio,
            'conta'    => $conta,
        ]);
    }

    // POST /convenios/{convenio}/contas
  

    // GET /contas/{conta}/edit  (shallow)
    public function edit(ContaBancaria $conta)
    {
        $convenio = $conta->convenio;
        return view('convenios.contas.create', compact('convenio','conta'));
    }




    // ======== helpers ========
    private function validateData(Request $request, ?int $ignoreId = null): array
    {
        $idUnique = Rule::unique('contas_bancarias', 'id')->ignore($ignoreId);
        // Unique composta: (convenio_id, banco, agencia, conta, operacao)
        // Aqui validamos cada campo e deixamos a constraint da DB garantir a unicidade composta.
        return $request->validate([
            'banco'      => ['required','string','max:100'],
            'agencia'    => ['nullable','string','max:20'],
            'conta'      => ['nullable','string','max:30'],
            'operacao'   => ['nullable','string','max:10'],
            'tipo'       => ['required', Rule::in(['CONVENIO','CONTRAPARTIDA','OUTRA'])],
            'favorecido' => ['nullable','string','max:255'],
            'cpf_cnpj'   => ['nullable','string','max:18'],
            'padrao'     => ['nullable','boolean'],
        ], [], [
            'banco' => 'Banco',
        ]);
    }

       public function store(Request $request, Convenio $convenio)
    {
        $data = $request->validate([
            'banco'      => ['required','string','max:100'],
            'agencia'    => ['nullable','string','max:20'],
            'conta'      => ['nullable','string','max:30'],
            'operacao'   => ['nullable','string','max:10'],
            'tipo'       => ['required','in:CONVENIO,CONTRAPARTIDA,OUTRA'],
            'favorecido' => ['nullable','string','max:255'],
            'cpf_cnpj'   => ['nullable','string','max:18'],
            'padrao'     => ['nullable','boolean'],
        ]);

        // garante boolean
        $data['padrao'] = !empty($data['padrao']) ? 1 : 0;

        $conta = $convenio->contas()->create($data);

        // ✅ redireciona passando OS DOIS parâmetros exigidos pela rota
        return redirect()
            ->route('convenios.contas.edit', [
                'convenio' => $convenio->id,
                'conta'    => $conta->id,
            ])
            ->with('success', 'Conta criada com sucesso.');
    }

    public function update(Request $request, Convenio $convenio, ContaBancaria $conta)
    {
        abort_unless($conta->convenio_id === $convenio->id, 404);

        $data = $request->validate([
            'banco'      => ['required','string','max:100'],
            'agencia'    => ['nullable','string','max:20'],
            'conta'      => ['nullable','string','max:30'],
            'operacao'   => ['nullable','string','max:10'],
            'tipo'       => ['required','in:CONVENIO,CONTRAPARTIDA,OUTRA'],
            'favorecido' => ['nullable','string','max:255'],
            'cpf_cnpj'   => ['nullable','string','max:18'],
            'padrao'     => ['nullable','boolean'],
        ]);

        $data['padrao'] = !empty($data['padrao']) ? 1 : 0;

        $conta->update($data);

        // ✅ idem: passa os dois parâmetros
        return redirect()
            ->route('convenios.contas.edit', [
                'convenio' => $convenio->id,
                'conta'    => $conta->id,
            ])
            ->with('success', 'Conta atualizada com sucesso.');
    }

    public function destroy(Convenio $convenio, ContaBancaria $conta)
    {
        abort_unless($conta->convenio_id === $convenio->id, 404);

        $conta->delete();

        // pode voltar para o índice do convênio
        return redirect()
            ->route('convenios.contas.index', ['convenio' => $convenio->id])
            ->with('success', 'Conta excluída com sucesso.');
    }

}
