<?php

namespace App\Http\Controllers;

use App\Models\Concedente;
use App\Models\Projeto;
use App\Models\Convenio;
use App\Models\ConvenioCronograma;
use App\Models\LicitacaoLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use GuzzleHttp\Client;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ConvenioController extends Controller
{
    public function portalEstadual()
    {
        return view('convenios.portal_estadual'); 
    }

    public function portalEstadualFetch(Request $r)
    {
        $isn = trim((string)$r->query('isn_sic',''));
        if($isn==='') return response()->json(['error'=>'Informe o parâmetro isn_sic.'],422);

        $host='api-dados-abertos.cearatransparente.ce.gov.br';
        $path="/transparencia/contratos/contratos/".rawurlencode($isn);
        $url="https://{$host}{$path}";

        try{
            $resp = Http::withHeaders(['Accept'=>'application/json'])
                ->withUserAgent('SGObras/1.1')
                ->withOptions(['curl'=>[
                    CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,
                    CURLOPT_HTTP_VERSION=>CURL_HTTP_VERSION_1_1,
                    CURLOPT_HTTPHEADER=>['Expect:'],
                ]])
                ->connectTimeout(10)->timeout(20)
                ->get($url);

            if(!$resp->ok()){
                return response()->json([
                    'error'=>'API estadual respondeu com status inesperado.',
                    'status'=>$resp->status(),
                ], 502);
            }
            return response()->json(['endpoint'=>$path,'item'=>$resp->json()]);
        }catch(\Illuminate\Http\Client\ConnectionException $e){
            return response()->json([
                'error'=>'Timeout ao acessar a API estadual a partir do servidor.',
                'tipos_causa'=>['rota IPv6/IPv4 bloqueada','egress 443 filtrado','DNS do host'],
                'detalhe'=>$e->getMessage(),
            ], 504);
        }
    }

    public function portalProcFetch(Request $request)
    {
        $apiKey = env('PORTAL_API_KEY');
        abort_unless($apiKey, 500, 'Config PORTAL_API_KEY no .env');

        $termo  = trim((string) $request->query('numeroProcesso'));
        $pagina = max(1, (int) $request->query('pagina', 1));

        if ($termo === '') {
            return response()->json(['error' => 'Informe o número do processo ou número original.'], 422);
        }

        $client = new \GuzzleHttp\Client([
            'base_uri'    => 'https://api.portaldatransparencia.gov.br',
            'timeout'     => 45,
            'http_errors' => false,
        ]);

        $headers = [
            'Accept'          => 'application/json',
            'chave-api-dados' => $apiKey,
        ];

        // 1) Tenta pelo numero-processo
        $resp1 = $client->get('/api-de-dados/convenios/numero-processo', [
            'headers' => $headers,
            'query'   => [
                'numeroProcesso' => $termo,
                'pagina'         => $pagina,
            ],
        ]);
        $status1 = $resp1->getStatusCode();
        $itens1  = $status1 === 200 ? json_decode((string)$resp1->getBody(), true) : [];

        if (!empty($itens1)) {
            return response()->json([
                'criterio' => 'numero-processo',
                'pagina'   => $pagina,
                'itens'    => $itens1,
            ]);
        }

        // 2) Tenta pelo numero-original
        $resp2 = $client->get('/api-de-dados/convenios/numero-original', [
            'headers' => $headers,
            'query'   => [
                'numeroOriginal' => $termo,
                'pagina'         => $pagina,
            ],
        ]);
        $status2 = $resp2->getStatusCode();
        $itens2  = $status2 === 200 ? json_decode((string)$resp2->getBody(), true) : [];

        if (!empty($itens2)) {
            return response()->json([
                'criterio' => 'numero-original',
                'pagina'   => $pagina,
                'itens'    => $itens2,
            ]);
        }

        // Nenhum resultado
        return response()->json([
            'criterio' => 'nenhum',
            'pagina'   => $pagina,
            'itens'    => [],
        ]);
    }

    private function makeTransferegovLink(?string $numero): ?string
    {
        if (!$numero) return null;
        return 'https://www.transferegov.br/pt-br/consulta-convenios?numero='.urlencode($numero);
    }

    public function portalImport(Request $request)
    {
        $data = $request->validate([
            'numero'             => ['required','string','max:80'],
            'objeto'             => ['nullable','string','max:1000'],
            'valorRepasse'       => ['nullable','numeric','min:0'],
            'valorContrapartida' => ['nullable','numeric','min:0'],
            'dataInicioVigencia' => ['nullable','date'],
            'dataFimVigencia'    => ['nullable','date','after_or_equal:dataInicioVigencia'],
            'situacao'           => ['nullable','string','max:60'],
            'concedente_id'      => ['nullable','integer','exists:concedentes,id'],
            'projeto_id'         => ['nullable','integer','exists:projetos,id'],
        ]);

        $payload = [
            'projeto_id'      => $data['projeto_id']         ?? null,
            'numero'          => $data['numero'],
            'concedente_id'   => $data['concedente_id']      ?? null,
            'objeto_resumido' => $data['objeto']             ?? null,
            'valor_repasse'   => (float) ($data['valorRepasse']       ?? 0),
            'contrapartida'   => (float) ($data['valorContrapartida'] ?? 0),
            'vigencia_inicio' => $data['dataInicioVigencia'] ?? null,
            'vigencia_fim'    => $data['dataFimVigencia']    ?? null,
            'situacao'        => $data['situacao']           ?? null,
        ];
        $payload['valor_global'] = $payload['valor_repasse'] + $payload['contrapartida'];

        $conv = \App\Models\Convenio::create($payload);

        return response()->json([
            'ok'       => true,
            'convenio' => [
                'id'      => $conv->id,
                'numero'  => $conv->numero,
                'projeto' => $conv->projeto?->only(['id','objeto']),
            ],
        ]);
    }

    public function index(Request $request)
    {
        $q         = trim((string) $request->input('q', ''));
        $idProjeto = $request->input('id_projeto');

        $convenios = Convenio::with([
                'projeto:id,objeto',
                'concedente:id,descricao,sigla,esfera',
            ])
            ->select('*')
            ->selectRaw('DATEDIFF(vigencia_fim, CURDATE()) AS dias_para_fim')
            ->when($idProjeto, fn ($qb) => $qb->where('projeto_id', $idProjeto))
            ->when($q, function ($qq) use ($q) {
                $like = "%{$q}%";
                $qq->where(function ($w) use ($like) {
                    $w->where('numero', 'like', $like)
                      ->orWhere('objeto_resumido', 'like', $like)
                      ->orWhereHas('concedente', function ($c) use ($like) {
                          $c->where('descricao', 'like', $like)
                            ->orWhere('sigla', 'like', $like)
                            ->orWhere('esfera', 'like', $like);
                      })
                      ->orWhereHas('numeracoes', function ($n) use ($like) {
                          $n->where('numero', 'like', $like)
                            ->orWhere('descricao', 'like', $like);
                      });
                });
            })
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        $projeto = $idProjeto ? Projeto::select('id','objeto')->find($idProjeto) : null;

        return view('convenios.index', compact('convenios', 'projeto'));
    }

    public function show(Projeto $projeto, Convenio $convenio)
    {
        return view('convenios.show', compact('projeto', 'convenio'));
    }

    /** FORM EDIT */
    public function create(Request $request)
    {
        $convenio = new Convenio();

        // se veio projeto_id, trava projeto/objeto
        $projeto   = $request->filled('projeto_id')
            ? \App\Models\Projeto::findOrFail($request->integer('projeto_id'))
            : null;

        // se NÃO veio, lista todos para o select
        $projetos  = $projeto ? collect() : Projeto::orderBy('objeto')->get(['id','objeto']);
        $concedentes = Concedente::orderBy('descricao')->get(['id','descricao','sigla','esfera']);

        return view('convenios.create', compact('convenio','projeto','projetos','concedentes'));
    }

    public function edit(Request $request, Convenio $convenio)
    {
        // carrega relações úteis para a view (inclui links)
        $convenio->load(['projeto', 'concedente', 'numeracoes', 'links']);

        $projeto = $convenio->projeto
                 ?? ($request->query('id_projeto') ? Projeto::findOrFail((int)$request->query('id_projeto')) : null);

        $projetos     = Projeto::orderBy('objeto')->get(['id','objeto']);
        $concedentes  = Concedente::orderBy('descricao')->get(['id','descricao','sigla','esfera']);

        // a view de create/edit é a mesma
        return view('convenios.create', compact('projeto','projetos','convenio','concedentes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'projeto_id'      => ['nullable','integer','exists:projetos,id'],
            'numero'          => ['required','string','max:80'],
            'concedente_id'   => ['required','exists:concedentes,id'],
            'objeto_resumido' => ['nullable','string','max:1000'],
            'valor_repasse'   => ['required','numeric','min:0'],
            'contrapartida'   => ['required','numeric','min:0'],
            'vigencia_inicio' => ['nullable', 'date', 'required_with:vigencia_fim'],
            'vigencia_fim'    => ['nullable', 'date', 'after_or_equal:vigencia_inicio'],
            'situacao'        => ['nullable','string','max:60'],
            'documento_pdf'   => ['sometimes','nullable','file','mimes:pdf','max:20480'],
            'observacoes'     => ['nullable','string'],
            'meta'            => ['nullable','string','max:255'],

            // Numerações
            'numeracoes'                 => ['nullable','array'],
            'numeracoes.*.numero'        => ['required_with:numeracoes','string','max:80'],
            'numeracoes.*.descricao'     => ['nullable','string','max:150'],

            // Cronograma
            'cronograma_enabled'         => ['nullable','boolean'],
            'cronograma_qtd'             => ['nullable','integer','min:1','max:60'],

            'parcelas_repasse'               => ['nullable','array'],
            'parcelas_repasse.*.percent'     => ['nullable','numeric','min:0'],
            'parcelas_repasse.*.valor'       => ['nullable','numeric','min:0'],
            'parcelas_repasse.*.competencia' => ['nullable','regex:/^\d{4}-\d{2}$/'],
            'parcelas_repasse.*.data_prevista'=> ['nullable','date'],
            'parcelas_repasse.*.observacao'  => ['nullable','string','max:1000'],

            'parcelas_contra'                => ['nullable','array'],
            'parcelas_contra.*.percent'      => ['nullable','numeric','min:0'],
            'parcelas_contra.*.valor'        => ['nullable','numeric','min:0'],
            'parcelas_contra.*.competencia'  => ['nullable','regex:/^\d{4}-\d{2}$/'],
            'parcelas_contra.*.data_prevista'=> ['nullable','date'],
            'parcelas_contra.*.observacao'   => ['nullable','string','max:1000'],

            // Links do convênio (repeater)
            'links'                 => ['nullable','array'],
            'links.*.descricao'     => ['nullable','string','max:255'],
            'links.*.url'           => ['nullable','url','max:2000'],
            'links.*.ordem'         => ['nullable','integer','min:1','max:999'],
        ]);

        return DB::transaction(function () use ($request, $data) {

            // Upload PDF (opcional)
            if ($request->hasFile('documento_pdf')) {
                $data['documento_pdf'] = $request->file('documento_pdf')->store('convenios', 'public');
            } else {
                unset($data['documento_pdf']);
            }

            // Cria convênio (Model pode recalcular valor_global no saving())
$convenio = Convenio::create($data);

// === ATUALIZAR FASE E STATUS DO PROJETO ===
if (!empty($convenio->projeto_id)) {
    $projeto = \App\Models\Projeto::find($convenio->projeto_id);
    if ($projeto) {
        $projeto->update([
            'fase'   => 'Em formalização de convênio', // descrição textual
            'Status' => 'em_andamento',                 // dentro do enum permitido
        ]);
    }
}
            // Numerações complementares
            foreach ((array)$request->input('numeracoes', []) as $n) {
                if (!empty($n['numero'])) {
                    $convenio->numeracoes()->create([
                        'numero'     => trim($n['numero']),
                        'descricao'  => $n['descricao'] ?? null,
                    ]);
                }
            }

            // Cronograma (duas trilhas)
            if ($request->boolean('cronograma_enabled')) {
                $repasseBase = (float)$convenio->valor_repasse;
                $contraBase  = (float)$convenio->contrapartida;

                $repasseRows = $this->montarParcelas(
                    (array)$request->input('parcelas_repasse', []),
                    'REPASSE',
                    $repasseBase
                );

                $contraRows  = $this->montarParcelas(
                    (array)$request->input('parcelas_contra', []),
                    'CONTRAPARTIDA',
                    $contraBase
                );

                // valida percentuais só quando TODAS as linhas da trilha usam % (valor vazio)
                $this->validarPercentuais($repasseRows, 'REPASSE');
                $this->validarPercentuais($contraRows , 'CONTRAPARTIDA');

                foreach (array_merge($repasseRows, $contraRows) as $i => $row) {
                    ConvenioCronograma::create([
                        'convenio_id'     => $convenio->id,
                        'fonte'           => $row['fonte'],                    // REPASSE | CONTRAPARTIDA
                        'parcela'         => $row['parcela'],                  // 1..n por trilha
                        'competencia'     => $row['competencia'],
                        'data_prevista'   => $row['data_prevista'],
                        'valor_previsto'  => $row['valor_previsto'],
                        'valor_executado' => 0,
                        'status'          => 'PREVISTO',
                        'observacao'      => $row['observacao'],
                    ]);
                }
            }

            // ===== Links do Convênio (repeater) =====
            $this->syncConvenioLinks($convenio, (array)$request->input('links', []));

            return redirect()->route('convenios.index')
                ->with('success','Convênio criado com sucesso!');
        });
    }

    public function update(Request $request, Convenio $convenio)
    {
        $messages = [
            'parcelas_repasse.*.competencia.regex' => 'Competência do repasse deve estar no formato AAAA-MM.',
            'parcelas_contra.*.competencia.regex'  => 'Competência da contrapartida deve estar no formato AAAA-MM.',
        ];

        $data = $request->validate([
            'projeto_id'      => ['sometimes','nullable','integer','exists:projetos,id'],
            'numero'          => ['required','string','max:80'],
            'concedente_id'   => ['required','exists:concedentes,id'],
            'objeto_resumido' => ['sometimes','nullable','string','max:1000'],
            'valor_repasse'   => ['required','numeric','min:0'],
            'contrapartida'   => ['required','numeric','min:0'],
            'vigencia_inicio' => ['nullable', 'date', 'required_with:vigencia_fim'],
            'vigencia_fim'    => ['nullable', 'date', 'after_or_equal:vigencia_inicio'],
            'situacao'        => ['sometimes','nullable','string','max:60'],
            'documento_pdf'   => ['sometimes','nullable','file','mimes:pdf','max:20480'],
            'observacoes'     => ['sometimes','nullable','string'],
            'meta'            => ['sometimes','nullable','string','max:255'],

            'cronograma_enabled'         => ['nullable','boolean'],
            'regerar_cronograma'         => ['nullable','boolean'],

            'parcelas_repasse'               => ['nullable','array'],
            'parcelas_repasse.*.percent'     => ['nullable','numeric','min:0'],
            'parcelas_repasse.*.valor'       => ['nullable','numeric','min:0'],
            'parcelas_repasse.*.competencia' => ['nullable','regex:/^\d{4}-\d{2}$/'],
            'parcelas_repasse.*.data_prevista'=> ['nullable','date'],
            'parcelas_repasse.*.observacao'  => ['nullable','string','max:1000'],

            'parcelas_contra'                => ['nullable','array'],
            'parcelas_contra.*.percent'      => ['nullable','numeric','min:0'],
            'parcelas_contra.*.valor'        => ['nullable','numeric','min:0'],
            'parcelas_contra.*.competencia'  => ['nullable','regex:/^\d{4}-\d{2}$/'],
            'parcelas_contra.*.data_prevista'=> ['nullable','date'],
            'parcelas_contra.*.observacao'   => ['nullable','string','max:1000'],

            // Links do convênio (repeater)
            'links'                 => ['nullable','array'],
            'links.*.descricao'     => ['nullable','string','max:255'],
            'links.*.url'           => ['nullable','url','max:2000'],
            'links.*.ordem'         => ['nullable','integer','min:1','max:999'],
        ], $messages);

        DB::transaction(function () use ($request, $convenio, &$data) {

            if ($request->hasFile('documento_pdf')) {
                if (!empty($convenio->documento_pdf)) {
                    Storage::disk('public')->delete($convenio->documento_pdf);
                }
                $data['documento_pdf'] = $request->file('documento_pdf')->store('convenios', 'public');
            } else {
                unset($data['documento_pdf']);
            }

            $convenio->fill($data)->save();


// === ATUALIZAR FASE E STATUS DO PROJETO ===
if (!empty($convenio->projeto_id)) {
    $projeto = \App\Models\Projeto::find($convenio->projeto_id);
    if ($projeto) {
        $projeto->update([
            'fase'   => 'Em formalização de convênio', // descrição textual
            'Status' => 'em_andamento',                 // dentro do enum permitido
        ]);
    }
}
            if ($request->filled('numeracoes')) {
                $convenio->numeracoes()->delete();
                foreach ($request->input('numeracoes', []) as $n) {
                    if (!empty($n['numero'])) {
                        $convenio->numeracoes()->create([
                            'numero'     => trim($n['numero']),
                            'descricao'  => $n['descricao'] ?? null,
                        ]);
                    }
                }
            }

            if ($request->boolean('cronograma_enabled')) {

                $repasseBase = (float)$convenio->valor_repasse;
                $contraBase  = (float)$convenio->contrapartida;

                $repasseRows = $this->montarParcelas(
                    (array)$request->input('parcelas_repasse', []),
                    'REPASSE',
                    $repasseBase
                );

                $contraRows  = $this->montarParcelas(
                    (array)$request->input('parcelas_contra', []),
                    'CONTRAPARTIDA',
                    $contraBase
                );

                $this->validarPercentuais($repasseRows, 'REPASSE');
                $this->validarPercentuais($contraRows , 'CONTRAPARTIDA');

                // Simplificado: sempre limpa antes de recriar (mantém seu comportamento atual)
                $convenio->cronogramas()->delete();

                foreach (array_merge($repasseRows, $contraRows) as $row) {
                    $convenio->cronogramas()->create([
                        'fonte'           => $row['fonte'],
                        'parcela'         => $row['parcela'],
                        'competencia'     => $row['competencia'],
                        'data_prevista'   => $row['data_prevista'],
                        'valor_previsto'  => $row['valor_previsto'],
                        'valor_executado' => 0,
                        'status'          => 'PREVISTO',
                        'observacao'      => $row['observacao'],
                    ]);
                }
            } else {
                // Se desmarcou o cronograma, apaga as linhas
                $convenio->cronogramas()->delete();
            }

            // ===== Links do Convênio (repeater) =====
            $this->syncConvenioLinks($convenio, (array)$request->input('links', []));
        });

        return redirect()
            ->route('convenios.index', ['id_projeto' => $convenio->projeto_id])
            ->with('success', 'Convênio atualizado!');
    }
public function destroy(Convenio $convenio)
{
    // Se houver PDF anexado, apaga do storage
    if ($convenio->documento_pdf && \Illuminate\Support\Facades\Storage::disk('public')->exists($convenio->documento_pdf)) {
        \Illuminate\Support\Facades\Storage::disk('public')->delete($convenio->documento_pdf);
    }

    // Exclui o convênio
    $convenio->delete();

    return redirect()->route('convenios.index')
        ->with('success', 'Convênio excluído com sucesso!');
}

    /**
     * Monta as parcelas de uma trilha (repasse/contrapartida).
     * Regras:
     * - Se 'valor' > 0, prevalece sobre 'percent'.
     * - Se 'valor' vazio e 'percent' > 0, usa percent * base.
     * - Ignora linhas totalmente vazias (sem valor e sem percent e sem datas/obs).
     */
    private function montarParcelas(array $parcelas, string $fonte, float $base): array
    {
        $out = [];
        $idx = 1;

        foreach ($parcelas as $p) {
            $percent     = isset($p['percent']) ? (float)$p['percent'] : 0.0;
            $valorFixado = isset($p['valor'])   ? (float)$p['valor']   : 0.0;

            $temAlgumDado = $valorFixado > 0 || $percent > 0 ||
                            !empty($p['competencia']) || !empty($p['data_prevista']) || !empty($p['observacao']);

            if (!$temAlgumDado) {
                continue; // ignora linhas vazias
            }

            $valorPrev = $valorFixado > 0
                ? round($valorFixado, 2)
                : round($base * ($percent / 100), 2);

            $out[] = [
                'fonte'          => $fonte,                           // REPASSE | CONTRAPARTIDA
                'parcela'        => $idx++,                           // numeração sequencial por trilha
                'competencia'    => $p['competencia'] ?? null,        // "AAAA-MM"
                'data_prevista'  => $p['data_prevista'] ?? null,      // "YYYY-MM-DD"
                'valor_previsto' => $valorPrev,
                'observacao'     => $p['observacao'] ?? null,
                'usou_percent'   => ($valorFixado <= 0 && $percent > 0),
                'percent'        => $percent,                         // só para validação de soma
            ];
        }

        return $out;
    }

    private function validarPercentuais(array $rows, string $fonte): void
    {
        if (empty($rows)) return;

        $todasUsamPercent = collect($rows)->every(fn($r) => !empty($r['usou_percent']));
        if ($todasUsamPercent) {
            $soma = collect($rows)->sum(fn($r) => (float)($r['percent'] ?? 0));
            if (abs($soma - 100) > 0.0001) {
                abort(422, "A soma dos percentuais da trilha {$fonte} deve totalizar 100% quando não há valores fixos.");
            }
        }
    }

    private function salvarBlocoCronograma(Convenio $convenio, array $rows, string $fonte, float $base): void
    {
        $rows = collect($rows)->filter(function($p){
            $hasPercent = isset($p['percent']) && $p['percent'] !== '' && (float)$p['percent'] > 0;
            $hasValor   = isset($p['valor'])   && $p['valor']   !== '' && (float)$p['valor']   > 0;
            return $hasPercent || $hasValor;
        })->values();

        if ($rows->isEmpty()) return;

        $somaPercent = (float) $rows->sum(function($p){ return (float)($p['percent'] ?? 0); });
        if ($somaPercent > 0 && abs($somaPercent - 100.0) > 0.001) {
            abort(422, "A soma dos percentuais de {$fonte} deve totalizar 100% quando usar percentuais.");
        }

        foreach ($rows as $i => $p) {
            $valor = null;
            if (isset($p['valor']) && (float)$p['valor'] > 0) {
                $valor = (float)$p['valor'];
            } else {
                $percent = (float)($p['percent'] ?? 0);
                $valor = round($base * ($percent / 100), 2);
            }

            ConvenioCronograma::create([
                'convenio_id'     => $convenio->id,
                'fonte'           => $fonte, // REPASSE | CONTRAPARTIDA
                'parcela'         => $i + 1,
                'competencia'     => $p['competencia'] ?? null,   // AAAA-MM
                'data_prevista'   => $p['data_prevista'] ?? null, // Y-m-d
                'valor_previsto'  => $valor,
                'valor_executado' => 0,
                'status'          => 'PREVISTO',
                'observacao'      => $p['observacao'] ?? null,
            ]);
        }
    }

    public function download(Projeto $projeto, Convenio $convenio)
    {
        abort_unless($convenio->documento_pdf && Storage::disk('public')->exists($convenio->documento_pdf), 404);

        return response()->download(
            Storage::disk('public')->path($convenio->documento_pdf),
            basename($convenio->documento_pdf)
        );
    }

    private function validateData(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'numero'           => ['nullable','string','max:100'],
            'orgao_concedente' => ['nullable','string','max:255'],
            'objeto_resumido'  => ['nullable','string','max:255'],
            'valor_global'     => ['nullable','numeric','min:0'],
            'contrapartida'    => ['nullable','numeric','min:0'],
            'vigencia_inicio'  => ['nullable','date'],
            'vigencia_fim'     => ['nullable','date','after_or_equal:vigencia_inicio'],
            'situacao'         => ['required','in:em_formalizacao,assinado'],
            'documento_pdf'    => [$updating ? 'nullable' : 'nullable','file','mimes:pdf','max:20480'],
            'observacoes'      => ['nullable','string'],
        ]);
    }

    /**
     * Sincroniza os links do convênio deletando e recriando conforme o repeater.
     * Aceita linhas com ao menos URL ou descrição.
     */
    private function syncConvenioLinks(Convenio $convenio, array $linksInput): void
    {
        $linhas = collect($linksInput)
            ->map(fn($l) => [
                'descricao' => isset($l['descricao']) ? trim((string)$l['descricao']) : '',
                'url'       => isset($l['url']) ? trim((string)$l['url']) : '',
                'ordem'     => isset($l['ordem']) ? (int)$l['ordem'] : null,
            ])
            ->filter(fn($l) => ($l['url'] !== '' || $l['descricao'] !== ''))
            ->values()
            ->each(function (&$l, $i) {
                if (empty($l['ordem'])) $l['ordem'] = $i + 1;
            });

        // Apaga e recria (mais simples para repeater sem ID)
        $convenio->links()->delete();

        foreach ($linhas as $l) {
            $convenio->links()->create([
                'descricao'    => $l['descricao'] ?: null,
                'url'          => $l['url'] ?: null,
                'ordem'        => $l['ordem'],
                'licitacao_id' => null,
                'convenio_id'  => $convenio->id,
            ]);
        }
    }
}
