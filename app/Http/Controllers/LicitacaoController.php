<?php

namespace App\Http\Controllers;

use App\Models\Licitacao;
use App\Models\Projeto;
use App\Models\Agente;
use App\Models\Convenio;
use App\Models\LicitacaoLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LicitacaoController extends Controller
{
    /** LISTAGEM com filtros (projeto_id e q) */
    public function index(Request $req)
    {
        $projetoId = $req->integer('projeto_id') ?: $req->integer('id_projeto'); // aceita ambos
        $q         = trim((string) $req->get('q', ''));

        $licitacoes = Licitacao::with([
                'projeto:id,objeto',
                'empresaVencedora:id,nome',
                'links',
            ])
            ->withCount('participantes') // para $l->participantes_count
            ->when($projetoId, fn($qB) => $qB->where('projeto_id', $projetoId))
            ->when($q, function($qB) use ($q) {
                $qB->where(function($w) use ($q){
                    $w->where('numero_processo', 'like', "%{$q}%")
                      ->orWhere('modalidade', 'like', "%{$q}%")
                      ->orWhere('objeto', 'like', "%{$q}%")
                      ->orWhere('status', 'like', "%{$q}%")
                      ->orWhere('situacao', 'like', "%{$q}%");
                });
            })
            ->latest('id')
            ->paginate(20);

        $projeto = $projetoId ? Projeto::find($projetoId) : null;

        return view('licitacoes.index', compact('licitacoes', 'projeto'));
    }

    /** FORM (create) */
    public function create()
    {
        $projeto = null;
        if ($pid = request('projeto_id')) {
            $projeto = Projeto::find($pid); // transforma "3" em Model Projeto (ou null)
        }

        return view('licitacoes.create', [
            'licitacao'   => new Licitacao(),
            'projeto'     => $projeto,
            'projetos'    => Projeto::orderBy('objeto')->get(),
            'convenios'   => Convenio::orderBy('id','desc')->get(),
            'empresas'    => Agente::empresas()->orderBy('nome')->get(),
            'modalidades' => ['Concorrência','Tomada de Preços','Convite','Pregão','Dispensa','Inexigibilidade','Chamada Pública'],
            'status'      => ['aberta' => 'Aberta', 'fechada' => 'Fechada'],
            'situacoes'   => [
                'em_andamento' => 'Em andamento','homologada' => 'Homologada','fracassada' => 'Fracassada',
                'deserta' => 'Deserta','revogada' => 'Revogada','cancelada' => 'Cancelada','suspensa' => 'Suspensa',
            ],
        ]);
    }

    /** FORM (edit) */
    public function edit(Licitacao $licitaco)
    {
        $licitacao = $licitaco->load('links');

        return view('licitacoes.create', [
            'licitacao'   => $licitacao,
            'projeto'     => $licitacao->projeto,
            'projetos'    => Projeto::orderBy('objeto')->get(),
            'convenios'   => $licitacao->projeto
                                ? Convenio::where('projeto_id', $licitacao->projeto_id)->orderBy('id','desc')->get()
                                : collect(),
            'empresas'    => Agente::empresas()->orderBy('nome')->get(),
            'modalidades' => ['Concorrência','Tomada de Preços','Convite','Pregão','Dispensa','Inexigibilidade','Chamada Pública'],
            'status'      => ['aberta' => 'Aberta', 'fechada' => 'Fechada'],
            'situacoes'   => [
                'em_andamento' => 'Em andamento','homologada' => 'Homologada','fracassada' => 'Fracassada',
                'deserta' => 'Deserta','revogada' => 'Revogada','cancelada' => 'Cancelada','suspensa' => 'Suspensa',
            ],
        ]);
    }
/** CREATE (POST) */
public function store(Request $request)
{
    $validated = $request->validate($this->rules(false));

    // compat: se ainda vier portal_link do form antigo, empurra como primeiro item
    if (!$request->filled('links') && $request->filled('portal_link')) {
        $validated['links'] = [
            ['descricao' => 'Publicação oficial', 'url' => $request->input('portal_link'), 'ordem' => 1]
        ];
    }

    $links = $validated['links'] ?? [];
    unset($validated['links']);

    // legado -> estimado (se vier "valor_previsto")
    if (isset($validated['valor_previsto']) && !isset($validated['valor_estimado'])) {
        $validated['valor_estimado'] = $validated['valor_previsto'];
        unset($validated['valor_previsto']);
    }

    DB::transaction(function () use (&$licitacao, $validated, $links, $request) {
        $licitacao = Licitacao::create($validated);

        // === ATUALIZAR FASE E STATUS DO PROJETO ===
        if (!empty($licitacao->projeto_id)) {
            $projeto = \App\Models\Projeto::find($licitacao->projeto_id);
            if ($projeto) {
                $projeto->update([
                    'fase'   => 'Em licitação',   // descrição textual
                    'Status' => 'em_andamento',   // enum permitido
                ]);
            }
        }

        // múltiplos links
        $this->syncLinks($licitacao, $links);

        // upload PDF (se existir, manter tua rotina)
        if ($request->hasFile('documento_pdf')) {
            // ... tua lógica atual
        }
    });

    return redirect()
        ->route('licitacoes.index')
        ->with('success', 'Licitação criada com sucesso!');
}

    /** UPDATE (PUT/PATCH) */
    public function update(Request $request, Licitacao $licitaco)
    {
        $licitacao = $licitaco;

        $validated = $request->validate($this->rules(true));

        // compat: se links vazio e veio portal_link, cria um item
        if (!$request->filled('links') && $request->filled('portal_link')) {
            $validated['links'] = [
                ['descricao' => 'Publicação oficial', 'url' => $request->input('portal_link'), 'ordem' => 1]
            ];
        }

        $links = $validated['links'] ?? [];
        unset($validated['links']);

        // legado -> estimado (se vier "valor_previsto")
        if (isset($validated['valor_previsto']) && !isset($validated['valor_estimado'])) {
            $validated['valor_estimado'] = $validated['valor_previsto'];
            unset($validated['valor_previsto']);
        }

        DB::transaction(function () use ($licitacao, $validated, $links) {
            $licitacao->update($validated);
            $this->syncLinks($licitacao, $links);
        });

        return redirect()
            ->route('licitacoes.index')
            ->with('success', 'Licitação atualizada com sucesso!');
    }

    /** DELETE */
    public function destroy(Licitacao $licitacao)
    {
        $projetoId = $licitacao->projeto_id;
        $licitacao->delete();

        return redirect()
            ->route('licitacoes.index', ['projeto_id' => $projetoId])
            ->with('success', 'Licitação excluída com sucesso.');
    }

    /** ------- helpers ------- */

    private function rules(bool $isUpdate = false): array
    {
        return [
            'projeto_id'           => 'required|exists:projetos,id',
            'convenio_id'          => 'nullable|exists:convenios,id',
            'numero_processo'      => 'required|string|max:50',
            'modalidade'           => 'required|string|max:100',
            'objeto'               => 'required|string|max:255',

            // padronização por valor_estimado / valor_homologado
            'valor_estimado'       => 'nullable|numeric|min:0',
            'valor_homologado'     => 'nullable|numeric|min:0',

            'data_abertura'        => 'nullable|date',
            'data_homologacao'     => 'nullable|date|after_or_equal:data_abertura',

            'status'               => 'required|in:aberta,fechada',
            'situacao'             => 'required|in:em_andamento,homologada,fracassada,deserta,revogada,cancelada,suspensa',

            // se "empresa" vive em agentes:
            'empresa_vencedora_id' => 'nullable|exists:agentes,id',

            'observacao'           => 'nullable|string|max:500',

            // ===== múltiplos links =====
            'links'                => 'array',
            'links.*.descricao'    => 'required_with:links.*.url|string|max:200',
            'links.*.url'          => 'required_with:links.*.descricao|url|max:2048',
            'links.*.ordem'        => 'nullable|integer|min:1',

            // arquivo PDF (se usar)
            'documento_pdf'        => 'nullable|file|mimetypes:application/pdf|max:20000',
        ];
    }

    private function formData(?Licitacao $licitacao): array
    {
        $projetos = Projeto::orderBy('objeto')->pluck('objeto', 'id');

        $convenios = collect();
        if ($licitacao?->projeto_id) {
            $convenios = Convenio::where('projeto_id', $licitacao->projeto_id)
                ->orderBy('numero')->pluck('numero', 'id');
        } else {
            $convenios = collect();
        }

        $empresas = Agente::empresas()->orderBy('nome')->pluck('nome', 'id');

        $modalidades = [
            'Concorrência',
            'Tomada de Preços',
            'Convite',
            'Pregão',
            'Pregão Eletrônico',
            'Dispensa',
            'Inexigibilidade',
            'RDC',
            'Leilão',
        ];

        $status = [
            'aberta'  => 'Aberta',
            'fechada' => 'Fechada',
        ];

        $situacoes = [
            'em_andamento' => 'Em andamento',
            'homologada'   => 'Homologada',
            'fracassada'   => 'Fracassada',
            'deserta'      => 'Deserta',
            'revogada'     => 'Revogada',
            'cancelada'    => 'Cancelada',
            'suspensa'     => 'Suspensa',
        ];

        return [$projetos, $convenios, $empresas, $modalidades, $status, $situacoes];
    }

    private function syncLinks(Licitacao $licitacao, array $links): void
    {
        // simples: apaga e recria
        $licitacao->links()->delete();

        $ordem = 1;
        foreach ($links as $row) {
            $desc = trim((string)($row['descricao'] ?? ''));
            $url  = trim((string)($row['url'] ?? ''));
            if ($desc === '' && $url === '') continue;

            $licitacao->links()->create([
                'descricao' => $desc,
                'url'       => $url,
                'ordem'     => (int)($row['ordem'] ?? $ordem++),
            ]);
        }
    }
}
