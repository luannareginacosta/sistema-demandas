<?php

namespace App\Http\Controllers;

use App\Models\Agente;
use App\Models\Endereco;
use App\Models\FonteRecurso;
use App\Models\Obra;
use App\Models\TipoObra;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ObrasController extends Controller
{
 
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q'));

        // Query base com relações necessárias para a view
        $obrasQuery = Obra::with(['tipoObra', 'fiscal', 'enderecoPrincipal']);

        // Filtro de busca
        if ($q !== '') {
            $obrasQuery->where(function ($query) use ($q) {
                $query->where('titulo', 'like', "%{$q}%")
                      ->orWhere('status', 'like', "%{$q}%")
                      ->orWhereHas('tipoObra', function ($qq) use ($q) {
                          $qq->where('nome', 'like', "%{$q}%");
                      })
                      ->orWhereHas('fiscal', function ($qq) use ($q) {
                          $qq->where('nome', 'like', "%{$q}%");
                      })
                      ->orWhereHas('enderecoPrincipal', function ($qq) use ($q) {
                          $qq->where('cidade', 'like', "%{$q}%")
                             ->orWhere('uf', 'like', "%{$q}%");
                      });
            });
        }

        // Ordenação padrão (mais recentes primeiro) + paginação
        $obras = $obrasQuery
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        // ===== KPIs para os cards =====
        $novasSemana  = Obra::where('created_at', '>=', now()->subDays(7))->count();
        $ativas       = Obra::where('status', 'em_execucao')->count();
        $taxaExecucao = round((float) Obra::avg('percentual_execucao'), 2);

        // Valor total previsto (só calcula se coluna existir para evitar erro)
        $valorTotal = 0.0;
        if (Schema::hasColumn('obras', 'valor_previsto')) {
            $valorTotal = (float) Obra::sum('valor_previsto');
        } elseif (Schema::hasColumn('obras', 'valor_contratado')) {
            // fallback comum se seu schema tiver valor do contrato
            $valorTotal = (float) Obra::sum('valor_contratado');
        }

        $kpis = [
            'novas_semana'  => $novasSemana,
            'ativas'        => $ativas,
            'taxa_execucao' => $taxaExecucao,
            'valor_total'   => $valorTotal,
        ];

        return view('obras.index', compact('obras', 'kpis'));
    }

public function create()
{
    $tipos  = TipoObra::orderBy('nome')->pluck('nome','id');

    // Buscar fiscais PF (e opcionalmente só servidores)
    $fiscais = Agente::query()
        ->where('categoria', 'fisica')   // << PF
        ->where('tipo', 'servidor')      // << opcional: só servidores
        ->orderBy('nome')
        ->pluck('nome','id');

    $fontes = FonteRecurso::orderBy('descricao')->pluck('descricao','id');

    return view('obras.create', compact('tipos','fiscais','fontes'));
}
public function show(Obra $obra)
{
    $obra->load([
        'tipoObra', 'fiscal', 'fonteRecurso',
        'enderecoPrincipal',
        // 'demandas', 'licitacao', 'contrato', 'medicoes'  // ative quando tiver
    ]);

    // Monta timeline (exemplo com base no que já existe; plugue outras fontes quando criar)
    $timeline = collect([
        [
            'data'   => $obra->data_cadastro ?? $obra->created_at,
            'icone'  => 'flag',
            'titulo' => 'Cadastro da obra',
            'texto'  => $obra->titulo,
            'tag'    => 'obra',
        ],
    ]);

    // Status atual como evento
    $timeline->push([
        'data'   => $obra->updated_at,
        'icone'  => 'update',
        'titulo' => 'Status atual',
        'texto'  => Str::of($obra->status)->replace('_',' ')->title() . ' • ' .
                    number_format($obra->percentual_execucao,2,',','.') . '%',
        'tag'    => 'status',
    ]);

    // Datas de marco (se existirem)
    if ($obra->data_inicio) {
        $timeline->push([
            'data'   => $obra->data_inicio,
            'icone'  => 'play_arrow',
            'titulo' => 'Início da obra',
            'texto'  => $obra->data_inicio?->format('d/m/Y'),
            'tag'    => 'marco',
        ]);
    }
    if ($obra->data_prevista_conclusao) {
        $timeline->push([
            'data'   => $obra->data_prevista_conclusao,
            'icone'  => 'schedule',
            'titulo' => 'Previsão de conclusão',
            'texto'  => $obra->data_prevista_conclusao?->format('d/m/Y'),
            'tag'    => 'marco',
        ]);
    }
    if ($obra->data_conclusao) {
        $timeline->push([
            'data'   => $obra->data_conclusao,
            'icone'  => 'check_circle',
            'titulo' => 'Conclusão da obra',
            'texto'  => $obra->data_conclusao?->format('d/m/Y'),
            'tag'    => 'marco',
        ]);
    }

    // Ordena por data asc
    $timeline = $timeline
        ->filter(fn($e) => !empty($e['data']))
        ->sortBy(fn($e) => Carbon::parse($e['data']))
        ->values();

    // Dados para o mapa (Leaflet) – usa endereço principal se houver
    $marker = null;
    if ($obra->enderecoPrincipal && $obra->enderecoPrincipal->latitude && $obra->enderecoPrincipal->longitude) {
        $marker = [
            'lat'     => (float)$obra->enderecoPrincipal->latitude,
            'lng'     => (float)$obra->enderecoPrincipal->longitude,
            'titulo'  => $obra->titulo,
            'endereco'=> trim(($obra->enderecoPrincipal->logradouro ?? '').', '.
                              ($obra->enderecoPrincipal->numero ?? '').' - '.
                              ($obra->enderecoPrincipal->bairro ?? '').', '.
                              ($obra->enderecoPrincipal->cidade ?? '').'/'.
                              ($obra->enderecoPrincipal->uf ?? ''))
        ];
    }

    return view('obras.show', compact('obra', 'timeline', 'marker'));
}

/**
 * Botão "Iniciar Projeto da Obra"
 * Opção 1: leva para a tela de criar projeto com a obra pré-selecionada
 * (supondo que seu form de Projeto aceita ?obra_id=)
 */
public function iniciarProjeto(Obra $obra)
{
    // Se quiser apenas mudar o status da obra para "em_execucao" quando for iniciar:
    if ($obra->status === 'nao_iniciada') {
        $obra->update(['status' => 'em_execucao']);
    }

    // Redireciona para criar projeto, pré-selecionando a obra
    return redirect()->route('projetos.create', ['obra_id' => $obra->id])
        ->with('success', 'Você pode iniciar o projeto vinculado à obra.');
}

  public function edit(Obra $obra) // route-model binding
    {
        $obra->load(['tipoObra','fiscal','enderecos']);

        $tipos   = TipoObra::orderBy('nome')->pluck('nome','id');
 $fiscais = Agente::query()
        ->where('categoria', 'fisica')   // << PF
        ->where('tipo', 'servidor')      // << opcional: só servidores
        ->orderBy('nome')
        ->pluck('nome','id');
        
        $fontes  = FonteRecurso::orderBy('descricao')->pluck('descricao','id');

        // preset para <script> do Blade: old('enderecos', $enderecosPreset)
        $enderecosPreset = $obra->enderecos->map(function ($e) {
            return [
                'id'         => $e->id,
                'descricao'  => $e->descricao,
                'logradouro' => $e->logradouro,
                'numero'     => $e->numero,
                'bairro'     => $e->bairro,
                'cidade'     => $e->cidade,
                'uf'         => $e->uf,
                'cep'        => $e->cep,
                'latitude'   => $e->latitude,
                'longitude'  => $e->longitude,
                'principal'  => (bool) $e->principal,
            ];
        })->values();

        // MESMA view: seu Blade já trata $isEdit via isset($obra)
        return view('obras.create', compact('obra','tipos','fiscais','fontes','enderecosPreset'));
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            // Obra
            'titulo' => 'required|string|max:255',
            'descricao' => 'nullable|string',
            'tipo_obra_id' => 'nullable|exists:tipos_obra,id',
            'fiscal_id' => 'nullable|exists:agentes,id',
            'fonte_recurso_id' => 'nullable|exists:fonte_recurso,id',
            'status' => 'required|string|in:nao_iniciada,em_execucao,paralisada,concluida,encerrada,cancelada',
            'percentual_execucao' => 'required|numeric|min:0|max:100',
            'data_cadastro' => 'required|date',
            'data_inicio' => 'nullable|date',
            'data_prevista_conclusao' => 'nullable|date|after_or_equal:data_cadastro',
            'data_conclusao' => 'nullable|date',
            'ver_transparencia' => 'nullable|boolean',
            'observacao' => 'nullable|string',

            // Endereço principal
            'endereco.descricao' => 'nullable|string|max:255',
            'endereco.logradouro' => 'required|string|max:255',
            'endereco.numero' => 'nullable|string|max:50',
            'endereco.bairro' => 'nullable|string|max:150',
            'endereco.cidade' => 'required|string|max:150',
            'endereco.uf' => 'required|string|size:2',
            'endereco.cep' => 'nullable|string|max:20',
            'endereco.complemento' => 'nullable|string|max:255',
            'endereco.latitude' => 'nullable|numeric',
            'endereco.longitude' => 'nullable|numeric',
        ]);

        DB::transaction(function() use ($validated, $request) {
            $obra = Obra::create([
                'titulo' => $validated['titulo'],
                'descricao' => $validated['descricao'] ?? null,
                'tipo_obra_id' => $validated['tipo_obra_id'] ?? null,
                'fiscal_id' => $validated['fiscal_id'] ?? null,
                'fonte_recurso_id' => $validated['fonte_recurso_id'] ?? null,
                'status' => $validated['status'],
                'percentual_execucao' => $validated['percentual_execucao'],
                'data_cadastro' => $validated['data_cadastro'],
                'data_inicio' => $validated['data_inicio'] ?? null,
                'data_prevista_conclusao' => $validated['data_prevista_conclusao'] ?? null,
                'data_conclusao' => $validated['data_conclusao'] ?? null,
                'ver_transparencia' => (bool)($validated['ver_transparencia'] ?? false),
                'observacao' => $validated['observacao'] ?? null,
            ]);

            $e = $validated['endereco'];

            Endereco::create([
                'obra_id' => $obra->id,
                'projeto_id' => null, // mantemos nulo aqui
                'descricao' => $e['descricao'] ?? 'Endereço principal',
                'logradouro' => $e['logradouro'],
                'numero' => $e['numero'] ?? null,
                'bairro' => $e['bairro'] ?? null,
                'cidade' => $e['cidade'],
                'uf' => strtoupper($e['uf']),
                'cep' => $e['cep'] ?? null,
                'complemento' => $e['complemento'] ?? null,
                'latitude' => $e['latitude'] ?? null,
                'longitude' => $e['longitude'] ?? null,
                'sistema_coordenadas' => 'WGS84',
                'principal' => 1,
            ]);
        });

        return redirect()->route('obras.index')->with('success', 'Obra criada com sucesso!');
    }


public function update(Request $request, Obra $obra)
{
    $validated = $request->validate([
        // Obra
        'titulo' => 'required|string|max:255',
        'descricao' => 'nullable|string',
        'tipo_obra_id' => 'nullable|exists:tipos_obra,id',
        'fiscal_id' => 'nullable|exists:agentes,id',
        'fonte_recurso_id' => 'nullable|exists:fonte_recurso,id',
        'status' => 'required|string|in:nao_iniciada,em_execucao,paralisada,concluida,encerrada,cancelada',
        'percentual_execucao' => 'required|numeric|min:0|max:100',
        'data_cadastro' => 'required|date',
        'data_inicio' => 'nullable|date',
        'data_prevista_conclusao' => 'nullable|date|after_or_equal:data_cadastro',
        'data_conclusao' => 'nullable|date',
        'ver_transparencia' => 'nullable|boolean',
        'observacao' => 'nullable|string',

        // Endereço principal
        'endereco.descricao' => 'nullable|string|max:255',
        'endereco.logradouro' => 'required|string|max:255',
        'endereco.numero' => 'nullable|string|max:50',
        'endereco.bairro' => 'nullable|string|max:150',
        'endereco.cidade' => 'required|string|max:150',
        'endereco.uf' => 'required|string|size:2',
        'endereco.cep' => 'nullable|string|max:20',
        'endereco.complemento' => 'nullable|string|max:255',
        'endereco.latitude' => 'nullable|numeric',
        'endereco.longitude' => 'nullable|numeric',
    ]);

    DB::transaction(function() use ($validated, $request, $obra) {
        // Atualiza a obra
        $obra->update([
            'titulo' => $validated['titulo'],
            'descricao' => $validated['descricao'] ?? null,
            'tipo_obra_id' => $validated['tipo_obra_id'] ?? null,
            'fiscal_id' => $validated['fiscal_id'] ?? null,
            'fonte_recurso_id' => $validated['fonte_recurso_id'] ?? null,
            'status' => $validated['status'],
            'percentual_execucao' => $validated['percentual_execucao'],
            'data_cadastro' => $validated['data_cadastro'],
            'data_inicio' => $validated['data_inicio'] ?? null,
            'data_prevista_conclusao' => $validated['data_prevista_conclusao'] ?? null,
            'data_conclusao' => $validated['data_conclusao'] ?? null,
            'ver_transparencia' => $request->boolean('ver_transparencia'),
            'observacao' => $validated['observacao'] ?? null,
        ]);

        // Upsert do endereço principal
        $e = $validated['endereco'];
        $payloadEndereco = [
            'descricao' => $e['descricao'] ?? 'Endereço principal',
            'logradouro' => $e['logradouro'],
            'numero' => $e['numero'] ?? null,
            'bairro' => $e['bairro'] ?? null,
            'cidade' => $e['cidade'],
            'uf' => strtoupper($e['uf']),
            'cep' => $e['cep'] ?? null,
            'complemento' => $e['complemento'] ?? null,
            'latitude' => $e['latitude'] ?? null,
            'longitude' => $e['longitude'] ?? null,
            'sistema_coordenadas' => 'WGS84',
            'principal' => 1,
            'projeto_id' => null, // sempre nulo aqui
        ];

        $principal = Endereco::where('obra_id', $obra->id)->where('principal', 1)->first();

        if ($principal) {
            $principal->update($payloadEndereco);
        } else {
            $payloadEndereco['obra_id'] = $obra->id;
            Endereco::create($payloadEndereco);
        }

        // (Opcional) garantir unicidade de principal:
        Endereco::where('obra_id', $obra->id)
            ->where('principal', 1)
            ->whereKeyNot($principal?->id)
            ->update(['principal' => 0]);
        // e manter o atual como principal
        Endereco::where('obra_id', $obra->id)
            ->latest('id')
            ->first()
            ?->update(['principal' => 1]);
    });

    return redirect()->route('obras.index')->with('success', 'Obra atualizada com sucesso!');
}
}
