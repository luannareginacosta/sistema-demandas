<?php

namespace App\Http\Controllers;

use App\Models\Projeto;
use App\Models\Endereco;
use App\Models\Agente;
use App\Models\ArquivoProjeto;
use App\Models\Contrato;
use App\Models\Demanda;
use App\Models\FonteRecurso;
use App\Models\FotoProjeto;
use App\Models\LicitacaoParticipante;
use App\Models\Obra;
use App\Models\ProjetoResponsavel;
use App\Models\TipoResponsabilidade;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File; // <- ESTE!

class ProjetoController extends Controller
{
    
public function index(Request $request)
{
    $q = trim((string) $request->get('q', ''));

    $query = Projeto::query()
        // Relacionamentos para evitar N+1
        ->with([
            'responsavel',       // legado (belongsTo)
            'responsaveis',      // novo (belongsToMany via projeto_responsavel)
            'fonteRecurso',
            'enderecoPrincipal',
        ])
        // Contadores para calcular % concluído via demandas
        ->withCount([
            'demandas',
            'demandas as demandas_concluidas_count' => function ($sub) {
                $sub->whereIn('status', ['concluido', 'concluida']);
            },
        ]);

    // Filtro de busca (compatível com o formulário ?q=)
    if ($q !== '') {
        $query->where(function ($w) use ($q) {
            $w->where('objeto', 'like', "%{$q}%")
              ->orWhere('observacao', 'like', "%{$q}%");
        });
    }

    // Ordenação padrão e paginação
    $projetos = $query
        ->orderByDesc('id')
        ->paginate(15)
        ->withQueryString(); // preserva ?q=&view=

    return view('projetos.index', compact('projetos'));
}
public function create()
{
    $agentes = Agente::query()
        ->where(function ($q) {
            $q->where('tipo', 'servidor')
              ->orWhereIn('categoria', ['fisica', 'juridica']);
        })
        ->orderBy('nome')
        ->get(['id','nome','tipo','categoria']);

    $fontes = FonteRecurso::orderBy('codigo')->get(['id','codigo','descricao']);

    // só ativos, ordenados
    $tiposResponsabilidade = TipoResponsabilidade::ativos()
        ->orderBy('descricao')
        ->get(['id','descricao']);

    // create: pode iniciar sem endereços preset (o JS adiciona um bloco vazio)
    $enderecosPreset = [];

    return view('projetos.create', compact(
        'agentes',
        'fontes',
        'tiposResponsabilidade',
        'enderecosPreset'
    ));
}
public function store(Request $request)
{
    // 1) Normalizações PRÉ-validate
    $request->merge([
        // checkbox → '1' quando marcado, '0' quando desmarcado
        'VConvenio'      => $request->boolean('VConvenio') ? '1' : '0',

        // S/N maiúsculas
        'VTransparencia' => strtoupper((string) $request->input('VTransparencia', 'N')),

        // status em minúsculas
        'Status'         => $request->filled('Status') ? strtolower($request->input('Status')) : null,

        // tag em minúsculas
        'tag'            => $request->filled('tag') ? strtolower($request->input('tag')) : null,
    ]);

    // 2) Validate
    $data = $request->validate([
        'data_cadastro'        => 'nullable|date',
        'previsao_conclusao'   => 'nullable|date',
        'data_fim'             => 'nullable|date',
        'objeto'               => 'required|string|max:255',
        'valor_previsto'       => 'nullable|numeric',
        'fonte_recurso_id'     => 'nullable|exists:fonte_recurso,id',

        'VTransparencia'       => ['required', Rule::in(['S','N'])],
        'observacao'           => 'nullable|string',

        // ⚠️ harmonizado com opções usadas na view (aceitando ambos conjuntos)
        'Status'               => [
            'nullable',
            Rule::in([
                'rascunho','ativo','concluido','cancelado',       // conjunto antigo
                'cadastrado','pendente','em_andamento','atrasado' // conjunto da tela
            ])
        ],

        // 1/0 estrito (evita aceitar "on/true/etc.")
        'VConvenio'            => ['required', Rule::in(['0','1'])],

        // RESPONSÁVEIS
        'responsaveis'                              => 'nullable|array',
        'responsaveis.*.agente_id'                  => 'required_with:responsaveis|exists:agentes,id',
        'responsaveis.*.tipo_responsabilidade_id'   => 'nullable|integer',
        'responsaveis.*.principal'                  => 'nullable|boolean',
        'responsaveis.*.inicio'                     => 'nullable|date',
        'responsaveis.*.fim'                        => 'nullable|date|after_or_equal:responsaveis.*.inicio',
        'responsaveis.*.observacao'                 => 'nullable|string|max:65535',
        'responsaveis.*.tipo_liberacao'             => 'nullable|string|max:100',
        'responsaveis.*.numero_liberacao'           => 'nullable|string|max:100',

        // ENDEREÇOS
        'enderecos'                    => 'nullable|array',
        'enderecos.*.descricao'        => 'nullable|string|max:255',
        'enderecos.*.logradouro'       => 'nullable|string|max:255',
        'enderecos.*.numero'           => 'nullable|string|max:30',
        'enderecos.*.bairro'           => 'nullable|string|max:255',
        'enderecos.*.cidade'           => 'nullable|string|max:255',
        'enderecos.*.uf'               => 'nullable|string|size:2',
        'enderecos.*.cep'              => 'nullable|string|max:12',
        'enderecos.*.complemento'      => 'nullable|string|max:255',
        'enderecos.*.latitude'         => 'nullable|numeric|between:-90,90',
        'enderecos.*.longitude'        => 'nullable|numeric|between:-180,180',
        'enderecos.*.principal'        => 'nullable|boolean',

        // UPLOADS
        'fotos'                        => 'nullable|array',
        'fotos.*'                      => ['file','image', File::image()->max(5 * 1024)], // 5MB

        // Campos globais para fotos
        'legenda'                      => 'nullable|string|max:255',
        'tag'                          => ['nullable','string', Rule::in(['convenio','obra','visita','documento','outros'])],

        'arquivos'                     => 'nullable|array',
        'arquivos.*'                   => ['file','max:20480'], // 20MB
    ], [
        'VTransparencia.in' => 'O campo Transparência deve ser S ou N.',
        'Status.in'         => 'Status inválido.',
        'VConvenio.in'      => 'VConvenio deve ser 0 ou 1.',
        'tag.in'            => 'Tag inválida. Use: convenio, obra, visita, documento ou outros.',
    ]);

    // 3) Pós-validate: coerções finais
    $data['VConvenio']      = (int) $data['VConvenio']; // garante 0/1 como int
    $data['VTransparencia'] = strtoupper($data['VTransparencia'] ?? 'N');

    $legendaGlobal = $data['legenda'] ?? null;
    $tagGlobal     = $data['tag'] ?? null;

    // 4) Persistência
    DB::transaction(function () use ($request, $data, $legendaGlobal, $tagGlobal) {
        $projeto = Projeto::create(
            collect($data)->except(['responsaveis','enderecos','fotos','arquivos','legenda','tag'])->all()
        );

        // Responsáveis
        foreach ($request->input('responsaveis', []) as $r) {
            // ignora linhas vazias
            if (empty($r['agente_id'])) { continue; }
            $projeto->responsaveis()->create([
                'agente_id'                => $r['agente_id'],
                'tipo_responsabilidade_id' => $r['tipo_responsabilidade_id'] ?? null,
                'principal'                => (bool)($r['principal'] ?? false),
                'inicio'                   => $r['inicio'] ?? null,
                'fim'                      => $r['fim'] ?? null,
                'observacao'               => $r['observacao'] ?? null,
                'tipo_liberacao'           => $r['tipo_liberacao'] ?? null,
                'numero_liberacao'         => $r['numero_liberacao'] ?? null,
            ]);
        }

        // Endereços
        foreach ($request->input('enderecos', []) as $end) {
            // ignora completamente vazio
            if (!array_filter($end, fn($v) => $v !== null && $v !== '')) { continue; }
            $end['projeto_id'] = $projeto->id;
            Endereco::create($end);
        }

        // Fotos
        if ($request->hasFile('fotos')) {
            foreach ($request->file('fotos') as $foto) {
                if (!$foto->isValid()) continue;
                $path = $foto->storePublicly("projetos/{$projeto->id}/fotos", 'public');
                $legenda = $legendaGlobal ?: pathinfo($foto->getClientOriginalName(), PATHINFO_FILENAME);
                FotoProjeto::create([
                    'projeto_id' => $projeto->id,
                    'caminho'    => $path,
                    'legenda'    => $legenda,
                    'tag'        => $tagGlobal,
                    'meta'       => [
                        'mime'    => $foto->getClientMimeType(),
                        'tamanho' => $foto->getSize(),
                    ],
                ]);
            }
        }

        // Arquivos
        if ($request->hasFile('arquivos')) {
            foreach ($request->file('arquivos') as $doc) {
                if (!$doc->isValid()) continue;
                $path = $doc->storePublicly("projetos/{$projeto->id}/docs", 'public');
                ArquivoProjeto::create([
                    'projeto_id' => $projeto->id,
                    'caminho'    => $path,
                    'nome'       => $doc->getClientOriginalName(),
                    'mime'       => $doc->getClientMimeType(),
                    'tamanho'    => $doc->getSize(),
                ]);
            }
        }
    });

    return redirect()->route('projetos.index')->with('success', 'Projeto criado com sucesso!');
}

public function show(Request $request, Projeto $projeto)
{
    // Filtros simples por aba (q = busca)
    $q = trim((string)$request->get('q'));

    // Convenios: paginados
    $conveniosProjeto = $projeto->convenios()
        ->with(['concedente', 'aditivos'])
        ->when($q, function($qb) use ($q) {
            $qb->where(function($w) use ($q) {
                $w->where('numero', 'like', "%{$q}%")
                  ->orWhere('objeto', 'like', "%{$q}%");
            });
        })
        ->orderByDesc('id')
        ->paginate(6)
        ->withQueryString();

    // Licitações do projeto: paginadas, com participantes_count e vencedora
    $licitacoesProjeto = $projeto->licitacoes()
        ->with(['empresaVencedora'])
        ->withCount('participantes')
        ->when($q, function($qb) use ($q) {
            $qb->where(function($w) use ($q) {
                $w->where('numero_processo', 'like', "%{$q}%")
                  ->orWhere('modalidade', 'like', "%{$q}%")
                  ->orWhere('objeto', 'like', "%{$q}%");
            });
        })
        ->orderByRaw('COALESCE(data_abertura, created_at) DESC')
        ->paginate(10)
        ->withQueryString();

    // Participantes (flatten) de todas as licitações do projeto
    $participantesProjeto = LicitacaoParticipante::with(['agente','licitacao'])
        ->whereHas('licitacao', fn($l) => $l->where('projeto_id', $projeto->id))
        ->when($q, function($qb) use ($q) {
            $qb->whereHas('agente', fn($a)=> $a->where('nome','like',"%{$q}%"))
               ->orWhere('classificacao', 'like', "%{$q}%");
        })
        ->orderByRaw('COALESCE(classificacao, 999999), id')
        ->paginate(10)
        ->withQueryString();

    // Demandas do projeto
    $demandasProjeto = $projeto->demandas()
        ->when($q, function($qb) use ($q) {
            $qb->where(function($w) use ($q){
                $w->where('titulo','like',"%{$q}%")
                  ->orWhere('descricao','like',"%{$q}%");
            });
        })
        ->orderByDesc('created_at')
        ->paginate(10)
        ->withQueryString();

    // Demais relações usadas nos cards do seu show (fotos, arquivos, endereços, etc)
    $projeto->load([
        'fonteRecurso',
        'fotos',
        'arquivos',
        'enderecos',
        'responsaveis.agente',
        'responsaveis.tipoResponsabilidade',
    ]);

    // Contadores para badgin nas abas
    $counts = [
        'convenios'     => method_exists($conveniosProjeto,'total') ? $conveniosProjeto->total() : $conveniosProjeto->count(),
        'licitacoes'    => method_exists($licitacoesProjeto,'total') ? $licitacoesProjeto->total() : $licitacoesProjeto->count(),
        'participantes' => method_exists($participantesProjeto,'total') ? $participantesProjeto->total() : $participantesProjeto->count(),
        'demandas'      => method_exists($demandasProjeto,'total') ? $demandasProjeto->total() : $demandasProjeto->count(),
    ];

    // Números rápidos já usados na tua aba Demandas
    $qDemTotal = $projeto->demandas()->count();
    $qDemPend  = $projeto->demandas()->where('status','pendente')->count();

    return view('projetos.show', compact(
        'projeto',
        'conveniosProjeto',
        'licitacoesProjeto',
        'participantesProjeto',
        'demandasProjeto',
        'counts',
        'qDemTotal',
        'qDemPend'
    ));
}


public function edit(Projeto $projeto)
{
    $agentes = Agente::query()
        ->where(function ($q) {
            $q->where('tipo', 'servidor')
              ->orWhereIn('categoria', ['fisica', 'juridica']);
        })
        ->orderBy('nome')
        ->get(['id','nome','tipo','categoria']);

    $fontes = FonteRecurso::orderBy('codigo')->get(['id','codigo','descricao']);

    $tiposResponsabilidade = TipoResponsabilidade::ativos()
        ->orderBy('descricao')
        ->get(['id','descricao']);

    // carrega relações necessárias
    $projeto->load([
        'enderecos',
        // carrega também o agente do responsável para exibir rótulo no select (opcional)
        'responsaveis.agente',
        'responsaveis.tipoResponsabilidade',
    ]);

    // preset endereços (usado pelo JS do Blade)
    $enderecosPreset = $projeto->enderecos->map(function ($e) {
        return [
            'id'         => $e->id,
            'descricao'  => $e->descricao,
            'logradouro' => $e->logradouro,
            'bairro'     => $e->bairro,
            'numero'     => $e->numero,
            'cidade'     => $e->cidade,
            'uf'         => $e->uf,
            'cep'        => $e->cep,
            'latitude'   => $e->latitude,
            'longitude'  => $e->longitude,
        ];
    })->values()->toArray();

    // OBS: Não precisamos mais do "chips" preset antigo.
    // O Blade já monta $respPreset internamente a partir de $projeto->responsaveis.
    // (Ele pega agente_id, tipo_responsabilidade_id, principal, inicio, fim, tipo_liberacao, numero_liberacao, observacao)

    return view('projetos.create', compact(
        'projeto',
        'agentes',
        'fontes',
        'tiposResponsabilidade',
        'enderecosPreset'
    ));
}


public function update(Request $request, Projeto $projeto)
{
    $projeto->update([
        'data_cadastro'      => $request->data_cadastro,
        'previsao_conclusao' => $request->previsao_conclusao,
        'data_fim'           => $request->data_fim,
        'objeto'             => $request->objeto,
        'valor_previsto'     => $request->valor_previsto,
        'fonte_recurso_id'   => $request->fonte_recurso_id,
        'VConvenio'          => $request->boolean('VConvenio') ? 1 : 0, // 0 ou 1
        'VTransparencia'     => strtoupper($request->VTransparencia ?? 'N'),
        'Status'             => in_array($request->Status, [
                                    'rascunho','cadastrado','pendente',
                                    'em_andamento','atrasado',
                                    'concluido','cancelado'
                                ])
                                ? $request->Status : 'rascunho',
        'observacao'         => $request->observacao,
    ]);

    // Responsáveis
    $projeto->responsaveis()->delete();
    foreach ($request->responsaveis ?? [] as $r) {
        $projeto->responsaveis()->create([
            'agente_id'                => $r['agente_id'] ?? null,
            'tipo_responsabilidade_id' => $r['tipo_responsabilidade_id'] ?? null,
            'principal'                => $r['principal'] ?? 0,
            'inicio'                   => $r['inicio'] ?? null,
            'fim'                      => $r['fim'] ?? null,
            'observacao'               => $r['observacao'] ?? null,
        ]);
    }

    // Endereços
    $projeto->enderecos()->delete();
    foreach ($request->enderecos ?? [] as $e) {
        $e['projeto_id'] = $projeto->id;
        Endereco::create($e);
    }

    return redirect()
        ->route('projetos.index')
        ->with('success', 'Projeto atualizado com sucesso!');
}




// app/Http/Controllers/ProjetoController.php

    // ... seu show(Request $request, Projeto $projeto) permanece exatamente como está

    /** Página Relatório (standalone) reaproveitando o mesmo tipo de filtros do show */
    public function relatorio(Request $request, Projeto $projeto)
    {
        $q = trim((string)$request->get('q'));

        // Convenios
        $conveniosProjeto = $projeto->convenios()
            ->with(['concedente', 'aditivos'])
            ->when($q, function($qb) use ($q) {
                $qb->where(function($w) use ($q) {
                    $w->where('numero', 'like', "%{$q}%")
                      ->orWhere('objeto', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(6)
            ->withQueryString();

        // Licitações
        $licitacoesProjeto = $projeto->licitacoes()
            ->with(['empresaVencedora'])
            ->withCount('participantes')
            ->when($q, function($qb) use ($q) {
                $qb->where(function($w) use ($q) {
                    $w->where('numero_processo', 'like', "%{$q}%")
                      ->orWhere('modalidade', 'like', "%{$q}%")
                      ->orWhere('objeto', 'like', "%{$q}%");
                });
            })
            ->orderByRaw('COALESCE(data_abertura, created_at) DESC')
            ->paginate(10)
            ->withQueryString();

        // Participantes
        $participantesProjeto = LicitacaoParticipante::with(['agente','licitacao'])
            ->whereHas('licitacao', fn($l) => $l->where('projeto_id', $projeto->id))
            ->when($q, function($qb) use ($q) {
                $qb->whereHas('agente', fn($a)=> $a->where('nome','like',"%{$q}%"))
                   ->orWhere('classificacao', 'like', "%{$q}%");
            })
            ->orderByRaw('COALESCE(classificacao, 999999), id')
            ->paginate(10)
            ->withQueryString();

        // Demandas
        $demandasProjeto = $projeto->demandas()
            ->when($q, function($qb) use ($q) {
                $qb->where(function($w) use ($q){
                    $w->where('titulo','like',"%{$q}%")
                      ->orWhere('descricao','like',"%{$q}%");
                });
            })
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        // Demais relações úteis em cabeçalho
        $projeto->load(['fonteRecurso']);

        // Contadores/indicadores rápidos (se quiser exibir no topo)
        $qDemTotal = $projeto->demandas()->count();
        $qDemPend  = $projeto->demandas()->where('status','pendente')->count();

        return view('projetos.relatorio', compact(
            'projeto',
            'conveniosProjeto',
            'licitacoesProjeto',
            'participantesProjeto',
            'demandasProjeto',
            'qDemTotal',
            'qDemPend'
        ));
    }



    /** (Opcional) Exportar PDF do relatório */
    public function relatorioPdf(Projeto $projeto)
    {
        $data = $this->buildProjetoReportData($projeto);

        // $pdf = Pdf::loadView('projetos.relatorios.pdf', array_merge(compact('projeto'), $data));
        // return $pdf->download('relatorio-projeto-'.$projeto->id.'.pdf');

        // Se não estiver usando dompdf ainda, apenas reusa a mesma view HTML para validar:
        return view('projetos.relatorios.index', array_merge(
            compact('projeto'),
            $data
        ));
    }

    /** Helper para centralizar carregamento do relatório (paginação com page-names diferentes) */
    private function buildProjetoReportData(Projeto $projeto): array
    {
        // coleções paginadas por seção (pageName distintos)
        $licitacoesProjeto = $projeto->licitacoes()
            ->withCount('participantes')
            ->with('empresaVencedora')
            ->latest('id')
            ->paginate(10, ['*'], 'lpg');

        $participantesProjeto = LicitacaoParticipante::query()
            ->with(['agente','licitacao:id,projeto_id,numero_processo'])
            ->whereHas('licitacao', fn($q) => $q->where('projeto_id', $projeto->id))
            ->latest('id')
            ->paginate(10, ['*'], 'ppg');

        $conveniosProjeto = $projeto->convenios()
            ->with('concedente')
            ->latest('id')
            ->paginate(10, ['*'], 'cpg');

        $demandasProjeto = $projeto->demandas()
            ->with('responsavel')
            ->latest('id')
            ->paginate(10, ['*'], 'dpg');

        // agregados rápidos
        $metrics = [
            'licitacoes_total'      => $projeto->licitacoes()->count(),
            'licitacoes_abertas'    => $projeto->licitacoes()->where('status','aberta')->count(),
            'licitacoes_fechadas'   => $projeto->licitacoes()->where('status','fechada')->count(),
            'valor_estimado_total'  => (float) $projeto->licitacoes()->sum('valor_estimado'),
            'valor_homolog_total'   => (float) $projeto->licitacoes()->sum('valor_homologado'),
            'participantes_total'   => LicitacaoParticipante::whereHas('licitacao', fn($q)=>$q->where('projeto_id',$projeto->id))->count(),
            'convenios_total'       => $projeto->convenios()->count(),
            'convenios_repasse'     => (float) $projeto->convenios()->sum('valor_repasse'),
            'convenios_contra'      => (float) $projeto->convenios()->sum('contrapartida'),
            'convenios_global'      => (float) $projeto->convenios()->sum('valor_global'),
            'demandas_total'        => $projeto->demandas()->count(),
            'demandas_pendentes'    => $projeto->demandas()->where('status','pendente')->count(),
            'demandas_concluidas'   => $projeto->demandas()->where('status','concluida')->count(),
            'top_vencedora'         => \DB::table('agentes')
                                        ->select('agentes.id','agentes.nome')
                                        ->join('licitacoes','licitacoes.empresa_vencedora_id','=','agentes.id')
                                        ->where('licitacoes.projeto_id',$projeto->id)
                                        ->groupBy('agentes.id','agentes.nome')
                                        ->orderByRaw('COUNT(*) DESC')
                                        ->first(),
        ];

        return compact(
            'licitacoesProjeto',
            'participantesProjeto',
            'conveniosProjeto',
            'demandasProjeto',
            'metrics'
        );
    }
public function executar(Request $request)
{
    $request->validate([
        'projeto_id' => 'required|exists:projetos,id',
    ]);

    $projeto = Projeto::findOrFail($request->projeto_id);

    // 🔹 Atualiza a fase e o status do projeto
    $projeto->update([
        'fase'   => 'Execução de obra', // descrição textual
        'Status' => 'concluido',        // dentro do enum permitido
    ]);

    // 🔹 Cria ou atualiza a obra vinculada ao projeto
    $obra = Obra::firstOrNew(['projeto_id' => $projeto->id]);
    $obra->fill([
        'titulo'              => $projeto->objeto ?? ('Obra do Projeto #' . $projeto->id),
        'descricao'           => $projeto->descricao ?? $projeto->objeto,
        'status'              => 'cadastrada', // status inicial da obra
        'percentual_execucao' => $obra->percentual_execucao ?? 0,
        'valor_previsto'      => $projeto->valor_previsto ?? 0,
        'data_inicio'         => $projeto->data_inicio ?? now(),
        'data_prevista_conclusao' => $projeto->previsao_conclusao ?? null,
        'observacao'          => 'Obra cadastrada automaticamente a partir do projeto.',
    ]);
    $obra->save();

    return redirect()
        ->route('projetos.show', $projeto)
        ->with('success', '✅ Projeto atualizado (fase: Execução de obra, status: concluído) e obra vinculada cadastrada com sucesso!');
}

}