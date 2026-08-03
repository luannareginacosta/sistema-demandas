<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Licitacao;
use App\Models\Obra;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class ContratoController extends Controller
{
    /**
     * Listagem com busca livre (q) e filtro de status.
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = $request->get('status');

        $contratos = Contrato::with(['licitacao', 'obra'])
            ->when($q, function ($qq) use ($q) {
                $qq->where(function ($w) use ($q) {
                    $w->where('numero', 'like', "%{$q}%")
                      ->orWhereHas('licitacao', function ($wl) use ($q) {
                          $wl->where('numero_processo', 'like', "%{$q}%")
                             ->orWhere('objeto', 'like', "%{$q}%");
                      })
                      ->orWhereHas('obra', function ($wo) use ($q) {
                          $wo->where('nome', 'like', "%{$q}%")
                             ->orWhere('descricao', 'like', "%{$q}%");
                      });
                });
            })
            ->when($status, fn ($qq) => $qq->where('status', $status))
            ->orderByDesc('id')
            ->paginate(9);

        return view('contratos.index', compact('contratos'));
    }

    /**
     * Form de criação.
     */
    public function create()
    {
        $licitacoes = Licitacao::orderByDesc('id')->get();
        $obras      = Obra::orderByDesc('id')->get();
        $contrato   = new Contrato();

        return view('contratos.create', compact('contrato','licitacoes','obras'));
    }

    /**
     * Salvar novo contrato.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'licitacao_id'  => ['nullable', 'exists:licitacoes,id'],
            'obra_id'       => ['nullable', 'exists:obras,id'],
            'numero'        => ['nullable', 'string', 'max:100'],
            'tipo_info'     => ['required', Rule::in(['obra','manutencao','reparo','ampliacao','construcao','modernizacao','reforma'])],
            'tipo_execucao' => ['required', Rule::in(['simplificada','completa'])],
            'valor_total'   => ['required', 'numeric', 'min:0.01'],
            'data_inicio'   => ['nullable', 'date'],
            'data_fim'      => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'prazo_dias'    => ['nullable', 'integer', 'min:0'],
            'status'        => ['required', Rule::in(['ativo','suspenso','encerrado','distratado'])],
        ]);

        $contrato = Contrato::create($data);

        return redirect()
            ->route('contratos.show', $contrato)
            ->with('success', 'Contrato criado com sucesso!');
    }

    /**
     * Exibir contrato.
     */
    public function show(Contrato $contrato)
    {
        // se sua Licitação tiver relações vencedor/empresa, já deixa pronto:
        $contrato->load(['licitacao.vencedor.empresa', 'obra']);

        return view('contratos.show', compact('contrato'));
    }

    /**
     * Form de edição.
     */
    public function edit(Contrato $contrato)
    {
        $licitacoes = Licitacao::orderByDesc('id')->get();
        $obras      = Obra::orderByDesc('id')->get();

        return view('contratos.create', compact('contrato','licitacoes','obras'));
    }

    /**
     * Atualizar contrato.
     */
    public function update(Request $request, Contrato $contrato)
    {
        $data = $request->validate([
            'licitacao_id'  => ['nullable', 'exists:licitacoes,id'],
            'obra_id'       => ['nullable', 'exists:obras,id'],
            'numero'        => ['nullable', 'string', 'max:100'],
            'tipo_info'     => ['required', Rule::in(['obra','manutencao','reparo','ampliacao','construcao','modernizacao','reforma'])],
            'tipo_execucao' => ['required', Rule::in(['simplificada','completa'])],
            'valor_total'   => ['required', 'numeric', 'min:0.01'],
            'data_inicio'   => ['nullable', 'date'],
            'data_fim'      => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'prazo_dias'    => ['nullable', 'integer', 'min:0'],
            'status'        => ['required', Rule::in(['ativo','suspenso','encerrado','distratado'])],
        ]);

        $contrato->update($data);

        return redirect()
            ->route('contratos.show', $contrato)
            ->with('success', 'Contrato atualizado com sucesso!');
    }

    /**
     * Excluir contrato.
     */
    public function destroy(Contrato $contrato)
    {
        $contrato->delete();

        return redirect()
            ->route('contratos.index')
            ->with('success', 'Contrato excluído.');
    }

 public function gerarDaLicitacao(Request $request, Licitacao $licitacao)
{
    // Carrega o que precisamos (sem obra)
    $licitacao->loadMissing([
        'empresaVencedora',     // se a licitação já guarda empresa_vencedora_id
        'vencedor.agente',      // se usa participantes com classificacao = 1
        'participantes.agente', // fallback
    ]);

    // Determina a empresa vencedora (campo direto OU participante 1º lugar)
    $empresa = $licitacao->empresaVencedora ?: optional($licitacao->vencedor)->agente;
    if (!$empresa) {
        return back()->with('error', 'Defina a empresa vencedora antes de gerar o contrato.');
    }

    // Evita duplicidade
    if ($existente = Contrato::where('licitacao_id', $licitacao->id)->first()) {
        return redirect()->route('contratos.show', $existente)
            ->with('ok', 'Contrato já existe para esta licitação.');
    }

    // Valor total do contrato: proposta da vencedora (preferencial) ou valor homologado
    $valorTotal = (float) (optional($licitacao->vencedor)->valor_proposta ?? 0);
    if ($valorTotal <= 0) {
        $valorTotal = (float) ($licitacao->valor_homologado ?? 0);
    }
    if ($valorTotal <= 0) {
        return back()->with('error', 'Não foi possível determinar o valor do contrato (proposta/homologação).');
    }

    // Número sugerido (ex.: CT-2025-00012)
    $numero = sprintf('CT-%s-%05d', now()->format('Y'), $licitacao->id);

    // Cria o contrato (sem obra vinculada)
    $contrato = Contrato::create([
        'licitacao_id'  => $licitacao->id,
        'obra_id'       => null,             // <-- não amarra à obra
        'numero'        => $numero,
        'tipo_info'     => 'obra',           // ajuste se quiser mapear pelo tipo da licitação
        'tipo_execucao' => 'simplificada',   // default (pode editar depois)
        'valor_total'   => $valorTotal,
        'status'        => 'ativo',
    ]);

    return redirect()
        ->route('contratos.show', $contrato)
        ->with('success', 'Contrato gerado a partir da licitação vencedora.');
}


    /**
     * === PLACEHOLDER DE ASSINATURA ===
     * Rota (exemplo): GET contratos/{contrato}/assinar -> contratos.assinar
     */
    public function assinar(Contrato $contrato)
    {
        // Aqui entraria integração de assinatura (p.ex. registro assinado_em / signatários / upload do PDF assinado)
        return redirect()
            ->route('contratos.show', $contrato)
            ->with('ok','Fluxo de assinatura ainda não implementado (placeholder).');
    }
}
