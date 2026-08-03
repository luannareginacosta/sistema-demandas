<?php
namespace App\Http\Controllers;

use App\Models\Licitacao;
use App\Models\LicitacaoParticipante;
use App\Models\Agente;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LicitacaoParticipanteController extends Controller
{
    public function index(Licitacao $licitacao)
    {
        $licitacao->load(['participantes.agente', 'empresaVencedora']);

        $participantes = $licitacao->participantes()
            ->with('agente')
            ->orderByRaw('COALESCE(classificacao, 999999), id')
            ->get();

        return view('licitacoes.participantes.index', compact('licitacao','participantes'));
    }

    // >>> AQUI: CREATE <<<
    public function create(Licitacao $licitacao)
    {
        return view('licitacoes.participantes.create', [
            'licitacao'   => $licitacao,
            'participante'=> new LicitacaoParticipante(),
            'empresas'    => Agente::empresas()->orderBy('nome')->get(),
        ]);
    }

    public function store(Request $request, Licitacao $licitacao)
    {
        $data = $request->validate([
            'agente_id'      => ['required','exists:agentes,id',
                Rule::unique('licitacao_participantes','agente_id')
                    ->where(fn($q)=>$q->where('licitacao_id',$licitacao->id))
            ],
            'valor_proposta' => 'nullable|numeric|min:0',
            'classificacao'  => 'nullable|integer|min:1',
            'habilitada'     => 'nullable|boolean',
            'observacao'     => 'nullable|string|max:1000',
        ]);

        $participante = new LicitacaoParticipante($data);
        $participante->licitacao_id = $licitacao->id;
        $participante->habilitada   = $request->boolean('habilitada');
        $participante->save();

        return redirect()->route('licitacoes.participantes.index', $licitacao)
            ->with('success', 'Participante criado!');
    }

    public function edit(Licitacao $licitacao, LicitacaoParticipante $participante)
    {
        abort_if($participante->licitacao_id !== $licitacao->id, 404);

        return view('licitacoes.participantes.create', [
            'licitacao'    => $licitacao,
            'participante' => $participante,
            'empresas'     => Agente::empresas()->orderBy('nome')->get(),
        ]);
    }

    public function update(Request $request, Licitacao $licitacao, LicitacaoParticipante $participante)
    {
        abort_if($participante->licitacao_id !== $licitacao->id, 404);

        $data = $request->validate([
            'agente_id'      => ['required','exists:agentes,id',
                Rule::unique('licitacao_participantes','agente_id')
                    ->where(fn($q)=>$q->where('licitacao_id',$licitacao->id))
                    ->ignore($participante->id)
            ],
            'valor_proposta' => 'nullable|numeric|min:0',
            'classificacao'  => 'nullable|integer|min:1',
            'habilitada'     => 'nullable|boolean',
            'observacao'     => 'nullable|string|max:1000',
        ]);

        $participante->fill($data);
        $participante->habilitada = $request->boolean('habilitada');
        $participante->save();

        return redirect()->route('licitacoes.participantes.index', $licitacao)
            ->with('success', 'Participante atualizado!');
    }

    public function destroy(LicitacaoParticipante $participante)
    {
        $licitacaoId = $participante->licitacao_id;
        $participante->delete();

        return redirect()->route('licitacoes.participantes.index', $licitacaoId)
            ->with('success', 'Participante removido!');
    }

    public function definirVencedora(Licitacao $licitacao, LicitacaoParticipante $participante)
    {
        abort_if($participante->licitacao_id !== $licitacao->id, 404);

        $licitacao->update([
            'empresa_vencedora_id' => $participante->agente_id,
            'situacao'             => 'homologada',
            'status'               => 'fechada',
        ]);

        return redirect()->route('licitacoes.participantes.index', $licitacao)
            ->with('success', 'Empresa vencedora definida e licitação homologada!');
    }
}
