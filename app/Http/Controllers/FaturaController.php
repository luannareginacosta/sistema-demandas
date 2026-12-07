<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Entidade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use setasign\Fpdi\Fpdi;
use Carbon\Carbon;
use App\Models\Fatura;
use App\Models\FaturaAgrupada;
use App\Models\FaturaEnergia;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;
class FaturaController extends Controller
{

public function gerarRelatorioPDFIA($agrupamentoId)
{
    $agrupamento = FaturaAgrupada::with('faturas')->findOrFail($agrupamentoId);

    $faturasComAnalise = $agrupamento->faturas->filter(function ($f) {
        return !empty($f->analise_ia);
    });

    if ($faturasComAnalise->isEmpty()) {
        return back()->with('erro', 'Nenhuma fatura possui análise IA para esse agrupamento.');
    }

    $data = [
        'agrupamento' => $agrupamento,
        'faturas' => $faturasComAnalise
    ];

    $pdf = Pdf::loadView('relatorios.analise-ia', $data)->setPaper('a4', 'portrait');

    return $pdf->stream("Relatorio_IA_{$agrupamento->id}.pdf");
}

public function analisarFaturasIA_Ajax(Request $request, $agrupamentoId)
{
    try {
        $faturaId = $request->input('fatura_id');

        $fatura = Fatura::with([
            'tributosIndividuais',
            'cliente',
            'agrupamento.valoresFaturamento'
        ])->findOrFail($faturaId);

        // ---------- Entradas para a IA ----------
        $dadosFatura = [
            'cliente'                      => $fatura->pagador,
            'referencia'                   => $fatura->mes_ano,
            'tipo_imovel'                  => optional($fatura->cliente)->tipo_imovel ?? 'Não informado',
            'bandeira'                     => $fatura->bandeira,
            'valor_total'                  => $fatura->valor_total, // importante para checagem de soma
            'valor_pago'                   => $fatura->VPago,
            'consumo_kwh'                  => $fatura->consumo_kwh,
            'consumo_mes_ano_anterior'     => $fatura->consumo_mes_ano_anterior,
            'media_consumo_12_meses'       => $fatura->media_consumo_12_meses,
            'percentual_aumento_consumo'   => $fatura->percentual_aumento_consumo,
            'critica_consumo'              => $fatura->critica_consumo,
            'critica_confirmada'           => $fatura->critica_confirmada ? 'Sim' : 'Não',
            'leitura_medidor'              => $fatura->leitura_medidor,
            'tributos' => $fatura->tributosIndividuais->map(fn($t) => [
                'nome'         => $t->nome,
                'base_calculo' => $t->base_calculo,
                'aliquota'     => $t->aliquota,
                'valor'        => $t->valor,
            ])->values()->toArray(),
            'valores_faturamento' => optional($fatura->agrupamento)->valoresFaturamento?->map(fn($vf) => [
                'descricao'    => $vf->descricao,
                'total_medido' => $vf->total_medido,
                'valor'        => $vf->valor,
            ])->values()->toArray() ?? [],
        ];

        // ---------- Prompt focado em ERROS DE VALORES com campos de auditoria ----------
        $prompt = <<<EOT
Você é um auditor de faturas. Analise APENAS INCONSISTÊNCIAS DE VALORES (erros numéricos/aritméticos) no JSON abaixo e devolva SOMENTE UM JSON VÁLIDO:

{
  "linhas": [
    {
      "vcritica": "Sim",
      "tipo": "DIVERGENCIA_TOTAL|TRIBUTO|BANDEIRA|PERCENTUAL|CAMPO_INCONSISTENTE",
      "descricao": "Resumo curto do erro",
      "campo": "nome_do_campo_ou_item",
      "valor_encontrado": 0.00,
      "valor_esperado": 0.00,
      "diferenca": 0.00,
      "percentual_diferenca": 0.00,
      "valor_indevido": 0.00,
      "solucao": "Ação objetiva",
      "evidencia": "Mostre a conta realizada"
    }
  ],
  "total_de_criticas": 0,
  "total_valor_indevido": 0.00
}

REGRAS (não escreva nada fora do JSON):
- Checar: (1) SOMA de itens vs "valor_total"; (2) TRIBUTOS (valor = base_calculo * aliquota/100); (3) PERCENTUAL de aumento informado vs calculado; (4) BANDEIRA x presença coerente de 'Adicional Band.' (>0 quando amarela/vermelha; =0 quando verde); (5) valores impossíveis (NaN, negativos indevidos).
- TOL_CENTAVOS = 0.02; TOL_PERCENT = 0.5 (pontos percentuais).
- Se NÃO houver divergência comprovável, retorne "linhas": [] e totais zerados.

JSON da fatura:
EOT;

        $prompt .= "\n\n" . json_encode($dadosFatura, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        // ---------- Chamada IA ----------
        $payload = [
            'model' => 'deepseek/deepseek-r1-0528-qwen3-8b:free',
            'messages' => [
                ['role' => 'system', 'content' => 'Responda estritamente com um único JSON válido. Não escreva nada além do JSON.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.0,
            // schema (se o provedor respeitar)
            'response_format' => [
                'type' => 'json_schema',
                'json_schema' => [
                    'name' => 'analise_fatura',
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'linhas' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'vcritica'             => ['type' => 'string'],
                                        'tipo'                 => ['type' => 'string'],
                                        'campo'                => ['type' => 'string'],
                                        'descricao'            => ['type' => 'string'],
                                        'solucao'              => ['type' => 'string'],
                                        'valor_encontrado'     => ['type' => 'number'],
                                        'valor_esperado'       => ['type' => 'number'],
                                        'diferenca'            => ['type' => 'number'],
                                        'percentual_diferenca' => ['type' => 'number'],
                                        'valor_indevido'       => ['type' => 'number'],
                                        'evidencia'            => ['type' => 'string'],
                                    ],
                                    'required' => ['vcritica','descricao','solucao','valor_indevido','valor_encontrado','valor_esperado']
                                ],
                                'maxItems' => 6
                            ],
                            'total_de_criticas'   => ['type' => 'integer'],
                            'total_valor_indevido'=> ['type' => 'number']
                        ],
                        'required' => ['linhas','total_de_criticas','total_valor_indevido']
                    ]
                ]
            ],
        ];

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . env('OPENROUTER_API_KEY'),
            'Content-Type'  => 'application/json',
        ])->timeout(90)->post('https://openrouter.ai/api/v1/chat/completions', $payload);

        if ($response->failed()) {
            return response()->json([
                'erro'        => true,
                'mensagem'    => 'Erro na resposta da IA',
                'status'      => $response->status(),
                'api_response'=> $response->body(),
            ], 502);
        }

        $conteudo = $response->json()['choices'][0]['message']['content'] ?? '';

        // ---------- Parser robusto ----------
        $limpo = trim(preg_replace('/^```json|^```|```$/m', '', $conteudo));
        $json  = json_decode($limpo, true);
        if (!is_array($json)) {
            if (preg_match('/\{(?:[^{}]|(?R))*\}/s', $limpo, $m)) {
                $json = json_decode($m[0], true);
            }
        }
        if (!is_array($json) || !isset($json['linhas']) || !is_array($json['linhas'])) {
            return response()->json([
                'erro'          => true,
                'mensagem'      => 'A IA não retornou JSON válido com a chave "linhas".',
                'resposta_bruta'=> $conteudo,
            ], 422);
        }

        // ---------- Normalização ----------
        $toNum = function($v) {
            if ($v === null || $v === '') return 0.0;
            if (is_string($v)) {
                $v = preg_replace('/[^\d,.\-]/', '', $v);
                $v = str_replace(['.', ','], ['', '.'], $v);
            }
            return (float)$v;
        };

        $linhas = collect($json['linhas'])
            ->take(6)
            ->map(function ($l, $i) use ($toNum) {
                $valor_encontrado = round($toNum(Arr::get($l,'valor_encontrado',0)), 2);
                $valor_esperado   = round($toNum(Arr::get($l,'valor_esperado',0)), 2);
                $diferenca        = Arr::has($l,'diferenca')
                    ? round($toNum($l['diferenca']), 2)
                    : round($valor_encontrado - $valor_esperado, 2);

                return [
                    'ordem'                => $i + 1,
                    'vcritica'             => 'Sim',
                    'tipo'                 => trim((string) Arr::get($l,'tipo','')),
                    'campo'                => trim((string) Arr::get($l,'campo','')),
                    'descricao'            => trim((string) Arr::get($l,'descricao','')),
                    'solucao'              => trim((string) Arr::get($l,'solucao','')),
                    'valor_encontrado'     => $valor_encontrado,
                    'valor_esperado'       => $valor_esperado,
                    'diferenca'            => $diferenca,
                    'percentual_diferenca' => round((float) Arr::get($l,'percentual_diferenca',0), 2),
                    'valor_indevido'       => round($toNum(Arr::get($l,'valor_indevido',0)), 2),
                    'evidencia'            => trim((string) Arr::get($l,'evidencia','')),
                ];
            })
            ->filter(fn($l) => $l['descricao'] !== '')
            ->values();

        $totalCriticas = $linhas->count();
        $totalValor    = round((float) $linhas->sum('valor_indevido'), 2);

        // ---------- Resposta ao front ----------
        return response()->json([
            'erro'                  => false,
            'fatura_id'             => $fatura->id,
            'referencia'            => $fatura->mes_ano,
            'linhas'                => $linhas,
            'total_de_criticas'     => $totalCriticas,
            'total_valor_indevido'  => $totalValor,
            'raw'                   => $conteudo, // opcional p/ debug
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'erro'     => true,
            'mensagem' => 'Erro ao processar a fatura',
            'detalhes' => $e->getMessage()
        ], 500);
    }
}
public function gerarResumoIA($agrupamentoId)
{
    try {
        $agrupamento = \App\Models\FaturaAgrupada::with('faturas')->findOrFail($agrupamentoId);

        // Pega só as análises que já existem
        $analises = $agrupamento->faturas->pluck('analise_ia')->filter()->toArray();

        if (empty($analises)) {
            return back()->with('erro', 'Nenhuma análise IA encontrada para as faturas deste agrupamento.');
        }

        // Junta tudo em um único texto
        $textoAnalises = implode("\n\n---\n\n", $analises);

        // Prompt para IA resumir
        $prompt = <<<EOT
Você é um auditor especializado em energia elétrica.

Recebeu abaixo análises individuais de várias faturas (já feitas por IA).
Sua tarefa é gerar um RESUMO consolidado, claro e objetivo, destacando:

- Valores pagos a mais identificados nas faturas
- Créditos tributários possíveis (PIS, COFINS, ICMS)
- Cobranças indevidas pela concessionária (bandeiras, CIP, consumo incoerente, etc.)
- Conclusão final com recomendação prática (ex.: "Cabe solicitar revisão", "Há créditos a recuperar", etc.)

IMPORTANTE:
- Responda em Json.
- NÃO use Markdown, listas numeradas ou bullets.
- Estruture o texto em 3 blocos: Créditos Tributários, Crédito Administrativo/Concessionária e Conclusão.

Agora faça o resumo consolidado considerando TODAS as análises abaixo:

$textoAnalises
EOT;

        // Chamada à IA
        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'Authorization' => 'Bearer ' . env('OPENROUTER_API_KEY'),
            'Content-Type' => 'application/json',
        ])->timeout(120)->post('https://openrouter.ai/api/v1/chat/completions', [
            'model' => 'deepseek/deepseek-r1-0528-qwen3-8b:free',
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => 0.4,
        ]);

        if ($response->failed()) {
            return back()->with('erro', 'Erro na chamada à IA: ' . $response->status());
        }

        $resumoIA = $response->json()['choices'][0]['message']['content'] ?? null;

        if (!$resumoIA) {
            return back()->with('erro', 'Não foi possível gerar o resumo IA.');
        }

        // Salva no campo resumo_ia da tabela agrupada
        $agrupamento->resumo_ia = $resumoIA;
        $agrupamento->save();

        return back()->with('sucesso', 'Resumo consolidado salvo com sucesso!');
    } catch (\Exception $e) {
        return back()->with('erro', 'Erro ao gerar resumo IA: ' . $e->getMessage());
    }
}
public function index(Request $request)
{
    $q = trim((string)$request->input('q', ''));

    // ===== Grupo A (como já estava)
    $faturas = FaturaEnergia::query()
        ->when($q !== '', function ($qq) use ($q) {
            $qq->where('numero_fatura', 'like', "%{$q}%")
               ->orWhere('nota_fiscal', 'like', "%{$q}%")
               ->orWhereDate('data_emissao', $this->toDate($q))
               ->orWhereDate('data_vencimento', $this->toDate($q));
        })
        ->orderByDesc('data_emissao')->orderByDesc('id')
        ->paginate(12, ['*'], 'pagA')
        ->withQueryString();

    // ===== Grupo B (lista “por agrupado” básica que você já montou)
    $agrupadas = FaturaAgrupada::query()
        ->when($q !== '', function ($qq) use ($q) {
            $qq->where('cliente_agrupador', 'like', "%{$q}%")
               ->orWhere('cnpj', 'like', "%{$q}%")
               ->orWhere('entidade', 'like', "%{$q}%")
               ->orWhere('mes_ano', 'like', "%{$q}%")
               ->orWhereDate('data_vencimento', $this->toDate($q));
        })
        ->select([
            'id','cliente_agrupador','cnpj','entidade','valor_total',
            'valor_pago','data_vencimento','mes_ano','arquivo',
            'codigo_agrupado','codigo_de_barra','endereco','data_pagamento',
            'created_at'
        ])
        ->orderByDesc('data_vencimento')->orderByDesc('id')
        ->paginate(12, ['*'], 'pagB')
        ->withQueryString();
  $contestacoesB = \App\Models\Contestacao::query()
    ->where('VTipo', 'B')
    ->leftJoin('faturas_agrupadas as fa', 'fa.id', '=', 'contestacoes.fatura_id')             // caso o fatura_id seja do agrupado
    ->leftJoin('faturas as f', 'f.id', '=', 'contestacoes.fatura_id')                          // caso o fatura_id seja de uma filha
    ->leftJoin('faturas_agrupadas as fa2', 'fa2.id', '=', 'f.fatura_agrupada_id')              // sobe da filha pro agrupado
    ->select([
        'contestacoes.*',
        'fa.id  as agr_id_dir',
        'fa.cliente_agrupador as agr_nome_dir',
        'fa.mes_ano          as agr_ref_dir',
        'fa2.id as agr_id_ind',
        'fa2.cliente_agrupador as agr_nome_ind',
        'fa2.mes_ano            as agr_ref_ind',
    ])
    ->latest('contestacoes.id')
    ->paginate(15)
    ->appends(request()->query());
    // ===== Últimos Envios (para a tabela rica com modais)
    // Somatórios de encargos e créditos conforme seus fillables
    $ultimosEnvios = FaturaAgrupada::query()
        ->with([
            'valoresFaturamento',   // relação que a view usa no modal de taxas
            'faturas',              // coleções filhas, usado para saber se já processou
            'entidadeVinculada',    // p/ badge: descricao
        ])
        ->select([
            'id','cliente_agrupador','cnpj','entidade','valor_total',
            'data_vencimento','mes_ano','arquivo','codigo_agrupado',
            'codigo_de_barra','created_at','CREDITO_PROXIMAS_FATURAS',
        ])
        ->addSelect([
            // total_encargos = soma dos itens abaixo (ajuste se quiser incluir/excluir)
            'total_encargos' => DB::raw("
                COALESCE(CIP,0) +
                COALESCE(TAXA_ADM_CIP,0) +
                COALESCE(ADICIONAL_BAND,0) +
                COALESCE(ENERGIA_ATIVA_TUSD,0) +
                COALESCE(ENERGIA_ATIVA_TE,0) +
                COALESCE(MULTA,0) +
                COALESCE(CUSTO_DISP_TUSD,0) +
                COALESCE(CUSTO_DISP_TE,0) +
                COALESCE(DMIC,0) +
                COALESCE(VIOL_PRAZO_ORCAMENTO_PROJETO,0)
            "),
            // total_creditos = créditos que impactam liquidação (ajuste se precisar)
            'total_creditos' => DB::raw("
                COALESCE(CREDITO_PROXIMAS_FATURAS,0) +
                COALESCE(RETENCAO_TRIBUTOS_FEDERAIS,0)
            "),
        ])
        ->when($q !== '', function ($qq) use ($q) {
            $qq->where('codigo_agrupado', 'like', "%{$q}%")
               ->orWhere('codigo_de_barra', 'like', "%{$q}%")
               ->orWhere('entidade', 'like', "%{$q}%")
               ->orWhere('cliente_agrupador', 'like', "%{$q}%");
        })
        ->orderByDesc('created_at')
        ->limit(20)
        ->get();

    return view('faturas.index', compact('faturas','agrupadas','ultimosEnvios','q','contestacoesB'));
}



public function show($id)
{
    $fatura = Fatura::with('agrupamento')->findOrFail($id);

    return view('faturas.show', compact('fatura'));
}

public function faturasAgrupamento($id)
{
    $agrupamento = FaturaAgrupada::with(['faturas'])->findOrFail($id);

    // Faturas do agrupamento em ordem (se quiser)
    $faturas = $agrupamento->faturas()->orderByDesc('data_vencimento')->get();

    $pagador = $agrupamento->cliente_agrupador ?? 'Desconhecido';
    $numero  = 'AG-' . $agrupamento->id;

    // (Se ainda quiser usar em outro lugar) — não serão exibidos em cards
    $total         = $faturas->sum('valor_total');
    $totalPago     = $faturas->where('VPago', 'S')->sum('valor_total');
    $totalPendente = $faturas->whereIn('VPago', [null, 'N'])->sum('valor_total');

    $clienteDados = null; // Preencha se tiver a relação/dados

    // --- NOVO: Encargos x Créditos (por este AGRUPAMENTO) --------------------
    $encargoCampos = [
        'CIP',
        'TAXA_ADM_CIP',
        'ADICIONAL_BAND',
        'CUSTO_DISP_TUSD',
        'CUSTO_DISP_TE','MULTA',
        'ENERGIA_ATIVA_TUSD',
        'ENERGIA_ATIVA_TE',
        // NÃO somar BENEFICIO_TARIFARIO_BRUTO
    ];

    $creditoCampos = [
    'RETENCAO_TRIBUTOS_FEDERAIS',
    'BENEFICIO_TARIFARIO_LIQUIDO',
    'DMIC',
    'VIOL_PRAZO_ORCAMENTO_PROJETO',
    ];



    $toFloat = function (?string $s): float {
        if ($s === null) return 0.0;
        $s = str_replace('−','-', trim($s)); // sinal unicode
        $neg = false;
        if (str_ends_with($s, '-')) { $neg = true; $s = rtrim($s, '-'); }
        if (str_starts_with($s, '-')) { $neg = true; $s = ltrim($s, '-'); }
        $s = str_replace(['.', ' '], '', $s);
        $s = str_replace(',', '.', $s);
        if (!is_numeric($s)) return 0.0;
        $n = (float)$s;
        return $neg ? -$n : $n;
    };

    // Detalhe por campo (somente deste agrupamento)
    $somaEncargosPorCampo = [];
    foreach ($encargoCampos as $c) {
        $somaEncargosPorCampo[$c] = $toFloat($agrupamento->{$c} ?? null);
    }

    $somaCreditosPorCampo = [];
    foreach ($creditoCampos as $c) {
        // crédito como magnitude positiva
        $somaCreditosPorCampo[$c] = abs($toFloat($agrupamento->{$c} ?? null));
    }

    $totalEncargos = array_sum($somaEncargosPorCampo);
    $totalCreditos = array_sum($somaCreditosPorCampo);
    $saldoLiquido  = $totalEncargos - $totalCreditos;

    return view('clientes.faturas', compact(
        'numero','pagador','faturas',
        'total','totalPago','totalPendente',
        'clienteDados','agrupamento',
        'somaEncargosPorCampo','somaCreditosPorCampo',
        'totalEncargos','totalCreditos','saldoLiquido'
    ));

}
public function porEntidade(Request $request, $entidadeId)
{
    $mes     = $request->input('mes');
    $ano     = $request->input('ano');
    $cliente = $request->input('cliente');

    $entidadeObj  = Entidade::find($entidadeId);
    $entidadeNome = $entidadeObj->descricao ?? 'SEM NOME';

    // Faturas (lista detalhada)
    $faturasQuery = Fatura::whereHas('agrupamento', function ($query) use ($entidadeId, $mes, $ano) {
        $query->where('entidade_id', $entidadeId);
        if ($mes && $ano) {
            $query->whereMonth('data_vencimento', $mes)
                  ->whereYear('data_vencimento', $ano);
        }
    });

    if (!empty($cliente)) {
        $faturasQuery->where('numero_do_cliente', 'like', "%{$cliente}%");
    }

    $faturas        = $faturasQuery->with('agrupamento')->get();
    $total          = $faturas->sum('valor_total');
    $total_faturas  = $faturas->count();
    $totalPago      = $faturas->where('VPago', 'S')->sum('valor_total');
    $totalPendente  = $faturas->whereIn('VPago', [null, 'N'])->sum('valor_total');
    $consumo        = $faturas->sum('consumo_kwh');
    $consumoTotal   = $consumo;

    // Agrupamentos desta entidade (com contagem de faturas)
    $agrupamentos = FaturaAgrupada::where('entidade_id', $entidadeId)
        ->when($mes && $ano, function ($query) use ($mes, $ano) {
            $query->whereMonth('data_vencimento', $mes)
                  ->whereYear('data_vencimento', $ano);
        })
        ->withCount(['faturas as total_faturas' => function ($q) use ($mes, $ano) {
            if ($mes && $ano) {
                $q->whereMonth('data_vencimento', $mes)
                  ->whereYear('data_vencimento', $ano);
            }
        }])
        ->get();

    // --- NOVO: Encargos x Créditos (para o filtro atual) --------------------
    $encargoCampos = [
        'CIP','TAXA_ADM_CIP','ADICIONAL_BAND',
        'CUSTO_DISP_TUSD','CUSTO_DISP_TE','MULTA',
        'ENERGIA_ATIVA_TUSD','ENERGIA_ATIVA_TE',
        // NÃO somar BENEFICIO_TARIFARIO_BRUTO
    ];
    $creditoCampos = [
        'RETENCAO_TRIBUTOS_FEDERAIS',
        'DMIC','VIOL_PRAZO_ORCAMENTO_PROJETO',
        // se tiver no schema, pode incluir: 'CREDITO_PROXIMAS_FATURAS',
    ];

    $toFloat = function (?string $s): float {
        if ($s === null) return 0.0;
        $s = str_replace('−','-', trim($s));
        $neg = false;
        if (str_ends_with($s, '-')) { $neg = true; $s = rtrim($s, '-'); }
        if (str_starts_with($s, '-')) { $neg = true; $s = ltrim($s, '-'); }
        $s = str_replace(['.', ' '], '', $s);
        $s = str_replace(',', '.', $s);
        if (!is_numeric($s)) return 0.0;
        $n = (float)$s;
        return $neg ? -$n : $n;
    };

    // pega as FaturasAgrupadas no mesmo filtro para somatório dos itens
    $agrupadasCalc = FaturaAgrupada::where('entidade_id', $entidadeId)
        ->when($mes && $ano, fn($q) => $q->whereYear('data_vencimento', $ano)
                                         ->whereMonth('data_vencimento', $mes))
        ->get();

    // detalhe por campo (útil pra quadro-resumo)
    $somaEncargosPorCampo = array_fill_keys($encargoCampos, 0.0);
    $somaCreditosPorCampo = array_fill_keys($creditoCampos, 0.0);

    foreach ($agrupadasCalc as $fa) {
        foreach ($encargoCampos as $c) {
            $somaEncargosPorCampo[$c] += $toFloat($fa->{$c} ?? null);
        }
        foreach ($creditoCampos as $c) {
            // crédito como magnitude positiva
            $somaCreditosPorCampo[$c] += abs($toFloat($fa->{$c} ?? null));
        }
    }

    $totalEncargos = array_sum($somaEncargosPorCampo);
    $totalCreditos = array_sum($somaCreditosPorCampo);
    $saldoLiquido  = $totalEncargos - $totalCreditos;
    // --- FIM: Encargos x Créditos ------------------------------------------

    // Séries para o gráfico de colunas (por mês)
    $serie = FaturaAgrupada::selectRaw("DATE_FORMAT(data_vencimento, '%Y-%m') as ym, SUM(valor_total) as soma")
        ->where('entidade_id', $entidadeId)
        ->when($mes && $ano, fn($q) => $q->whereYear('data_vencimento', $ano)
                                         ->whereMonth('data_vencimento', $mes))
        ->groupBy('ym')
        ->orderBy('ym')
        ->get();

    $grafLabels = $serie->map(fn($row) =>
        Carbon::createFromFormat('Y-m', $row->ym)->locale('pt_BR')->translatedFormat('M/Y')
    )->values();

    $grafData = $serie->pluck('soma')->map(fn($v) => (float)$v)->values();

    // Descobrir mês atual/anterior e montar pizza
    if ($mes && $ano) {
        $currYm = Carbon::createFromDate($ano, $mes, 1)->format('Y-m');
    } else {
        $currYm = optional($serie->last())->ym ?? Carbon::now()->format('Y-m');
    }
    $prevYm = Carbon::createFromFormat('Y-m', $currYm)->subMonth()->format('Y-m');

    $sumPorYm = FaturaAgrupada::selectRaw("DATE_FORMAT(data_vencimento, '%Y-%m') as ym, SUM(valor_total) as soma")
        ->where('entidade_id', $entidadeId)
        ->whereIn(DB::raw("DATE_FORMAT(data_vencimento, '%Y-%m')"), [$prevYm, $currYm])
        ->groupBy('ym')
        ->pluck('soma', 'ym');

    $valorAnterior = (float) ($sumPorYm[$prevYm] ?? 0);
    $valorAtual    = (float) ($sumPorYm[$currYm] ?? 0);

    $pieLabels = ['Anterior', 'Atual'];
    $pieData   = [$valorAnterior, $valorAtual];

    if ($valorAnterior == 0.0) {
        $percVar = $valorAtual > 0 ? 100.0 : 0.0;
    } else {
        $percVar = (($valorAtual - $valorAnterior) / $valorAnterior) * 100.0;
    }
    $pctFormatado = number_format($percVar, 1, ',', '.');

    // Indicadores de cobertura
    $totalEntidades        = Entidade::count();
    $entidadesComAgrupadas = Entidade::whereHas('faturasAgrupadas')->count();
    $entidadesSemAgrupadas = max(0, $totalEntidades - $entidadesComAgrupadas);

    $percReal    = $totalEntidades > 0 ? ($entidadesComAgrupadas / $totalEntidades) * 100 : 0;
    $percDezenas = min(100, max(0, (int) ceil($percReal / 10) * 10));
    $progressColor = $percDezenas === 100 ? 'bg-success' : ($percDezenas >= 70 ? 'bg-warning' : 'bg-danger');
// --- Total de "Crédito Próximas Faturas" da entidade (com filtro mês/ano)


$creditosProxVals = FaturaAgrupada::where('entidade_id', $entidadeId)
    ->when($mes && $ano, fn($q) => $q->whereYear('data_vencimento', $ano)
                                     ->whereMonth('data_vencimento', $mes))
    ->pluck('CREDITO_PROXIMAS_FATURAS');

// soma como MAGNITUDE (crédito positivo, mesmo se vier "98,38-")
$totalCreditoProxFaturas = $creditosProxVals->reduce(function ($acc, $s) use ($toFloat) {
    return $acc + abs($toFloat($s));
}, 0.0);

// (opcional) soma com SINAL, se preferir ver negativo/positivo real
$totalCreditoProxFaturasSigned = $creditosProxVals->reduce(function ($acc, $s) use ($toFloat) {
    return $acc + $toFloat($s);
}, 0.0);

    return view('faturas.entidade', compact(
        'entidadeNome',
        'faturas',
        'total',
        'totalPago',
        'totalPendente',
        'consumo',
        'consumoTotal',
        'agrupamentos',
        'mes',
        'ano',
        'entidadeId',
        'total_faturas',
        'totalEntidades',
        'entidadesComAgrupadas',
        'entidadesSemAgrupadas',
        'percReal',
        'percDezenas',
        'progressColor',
        // gráficos
        'grafLabels',
        'grafData',
        'pieLabels',
        'pieData',
        'pctFormatado',
        // >>> NOVOS DADOS PARA A VIEW <<<
        'somaEncargosPorCampo',
        'somaCreditosPorCampo',
        'totalEncargos',
        'totalCreditos',
        'saldoLiquido',
        'totalCreditoProxFaturas',
'totalCreditoProxFaturasSigned', // opcional
    ));
}

public function detalhes($id)
{
    $agrupamento = FaturaAgrupada::with('faturas')->findOrFail($id);

    $totalFaturas = $agrupamento->faturas->count();
    $valorTotalFaturas = $agrupamento->faturas->sum('valor_total');
    $entidade = $agrupamento->entidade ?? 'Não informada';

    return view('faturas.detalhes', compact(
        'agrupamento',
        'totalFaturas',
        'valorTotalFaturas',
        'entidade'
    ));
}

public function confirmarCritica(Request $request, $id)
{
    $fatura = Fatura::findOrFail($id);

    // Atualiza o campo de confirmação
    $fatura->critica_confirmada = true;
    $fatura->save();

    return response()->json([
        'success' => true,
        'message' => 'Crítica confirmada com sucesso!',
    ]);
}
public function agrupadas()
{
    $entidades = Entidade::with(['faturasAgrupadas.faturas'])->get();

    $dadosGrafico = $entidades->map(function ($entidade) {
        $faturas = $entidade->faturasAgrupadas->flatMap->faturas;
        return [
            'id' => $entidade->id,
            'nome' => $entidade->descricao,
            'consumo' => $faturas->sum('consumo_kwh'),
            'valor' => $faturas->sum('valor_total'),
            'valor_pago' => $faturas->where('VPago', 'S')->sum('valor_total'),
            'valor_pendente' => $faturas->where('VPago', '!=', 'S')->sum('valor_total'),
        ];
    });

    $totalPago = $dadosGrafico->sum('valor_pago');
    $totalPendente = $dadosGrafico->sum('valor_pendente');

    // ✅ Maior consumo
    $maiorConsumo = $dadosGrafico->sortByDesc('consumo')->first();
    $maiorConsumoNome = $maiorConsumo && $maiorConsumo['consumo'] > 0
        ? $maiorConsumo['nome']
        : 'N/D';

    return view('faturas.agrupadas', compact(
        'entidades',
        'dadosGrafico',
        'totalPago',
        'totalPendente',
        'maiorConsumoNome'
    ));
}



public function anexarComprovante(Request $request, $id)
{
    $fatura = Fatura::findOrFail($id);

    $request->validate([
        'comprovante' => 'required|mimes:pdf,jpg,jpeg,png|max:2048',
    ]);

    $path = $request->file('comprovante')->store("comprovantes/{$fatura->numero_do_cliente}");

    $fatura->comprovante = $path;
    $fatura->VPago = 'S'; // Marca como pago automaticamente
    $fatura->save();

    return redirect()->back()->with('success', 'Comprovante enviado e fatura marcada como paga!');
}


public function uploadAgrupada(Request $request)
{
    set_time_limit(0);

    $request->validate([
        'arquivo' => 'required|mimes:pdf|max:20480',
    ]);

    // 1) Salvar o arquivo original
    $arquivo     = $request->file('arquivo');
    $nomeArquivo = uniqid('fatura_') . '.' . $arquivo->getClientOriginalExtension();
    $dirOriginal = storage_path('app/public/faturas');
    if (!file_exists($dirOriginal)) mkdir($dirOriginal, 0755, true);
    $arquivo->move($dirOriginal, $nomeArquivo);
    $caminhoOriginal = $dirOriginal . '/' . $nomeArquivo;

    try {
        $parser = new Parser();

        // Descobrir o número de páginas
        $fpdiProbe = new \setasign\Fpdi\Fpdi();
        $pageCount = $fpdiProbe->setSourceFile($caminhoOriginal);

        // 2) Definir de onde vamos extrair o texto "da capa"
        // - Agrupada: normalmente página 2
        // - Individual: 1 página apenas -> usar página 1
        $paginaCapa = $pageCount >= 2 ? 2 : 1;

        // Extrair a página alvo para um PDF temporário
        $pdf = new \setasign\Fpdi\Fpdi();
        $pdf->setSourceFile($caminhoOriginal);
        $pdf->AddPage();
        $template = $pdf->importPage($paginaCapa);
        $pdf->useTemplate($template);
        $tempPage = tempnam(sys_get_temp_dir(), 'pg_');
        $pdf->Output($tempPage, 'F');

        // 3) Extrair texto da página de capa
        $parsedPdf = $parser->parseFile($tempPage);
        $pages     = $parsedPdf->getPages();
        if (count($pages) < 1) {
            throw new \Exception("Não foi possível extrair texto da página {$paginaCapa}.");
        }
        $textoExtraido = $pages[0]->getText();

        // ==== Pré-processamento de linhas ====
        $linhas = explode("\n", $textoExtraido);
        $linhas = array_map('trim', $linhas);
        $linhas = array_filter($linhas, fn($l) => $l !== '');
        $linhas = array_values($linhas);
        $texto  = implode("\n", $linhas);

        $_toFloat = function (?string $s): float {
            if (!$s) return 0.0;
            $s = trim($s);
            $neg = false;
            if (substr($s, -1) === '-') { $neg = true; $s = substr($s, 0, -1); }
            $s = str_replace(['.', ' '], '', $s);
            $s = str_replace(',', '.', $s);
            if (!is_numeric($s)) return 0.0;
            $n = (float)$s;
            return $neg ? -$n : $n;
        };
        $_formatBR = function (float $n): string {
            $neg = $n < 0;
            $abs = abs($n);
            $str = number_format($abs, 2, ',', '.');
            return $neg ? $str.'-' : $str;
        };

        // ===== Campos especiais (mapeamento linha a linha como no seu código) =====
        $CIP = $TAXA_ADM_CIP = $RETENCAO_TRIBUTOS_FEDERAIS = null;
        $CUSTO_DISP_TUSD = $CUSTO_DISP_TE = null;
        $ADICIONAL_BAND = null; $bandSum = 0.0; $bandFlag = false;
        $ENERGIA_ATIVA_TE = $ENERGIA_ATIVA_TUSD = null;
        $BENEFICIO_TARIFARIO_BRUTO = $BENEFICIO_TARIFARIO_LIQUIDO = null;
        $MULTA = null;
        $DMIC = null;
        $VIOL_PRAZO_ORCAMENTO_PROJETO = null;
        $CREDITO_PROXIMAS_FATURAS = null;

        foreach ($linhas as $linhaRaw) {
            $linha = trim($linhaRaw);
            if ($linha === '') continue;

            $parts = preg_split('/\t+/', $linha);
            if (!$parts || count($parts) < 2) {
                $parts = preg_split('/\s{2,}/u', $linha);
                if (!$parts || count($parts) < 2) continue;
            }

            $descricao = trim($parts[0]);
            $descricao = preg_replace('/\x{00A0}+/u', ' ', $descricao);
            $descricao = preg_replace('/\s+/u', ' ', $descricao);

            $valor = trim($parts[count($parts) - 1]);
            if ($valor === '' || !preg_match('/\d{1,3}(?:\.\d{3})*,\d{2}-?$/u', $valor)) {
                if (preg_match_all('/\d{1,3}(?:\.\d{3})*,\d{2}-?/u', $linha, $mm)) {
                    $valor = end($mm[0]);
                }
            }

            if ($CIP === null && preg_match('/^CIP\b.*ILUM.*PREF.*MUNICIPAL/i', $descricao)) { $CIP = $valor; continue; }
            if ($TAXA_ADM_CIP === null && preg_match('/^Taxa\s*Adm\s*De\s*CIP/i', $descricao)) { $TAXA_ADM_CIP = $valor; continue; }

            if ($RETENCAO_TRIBUTOS_FEDERAIS === null
                && preg_match('/^Reten(?:ç|c)[aã]o\s+De\s+Tributos?\s+Federais\b/iu', $descricao)) { $RETENCAO_TRIBUTOS_FEDERAIS = $valor; continue; }
            if ($RETENCAO_TRIBUTOS_FEDERAIS === null
                && preg_match('/^Retencao\s+De\s+Tributos?\s+Federais\b/i', $descricao)) { $RETENCAO_TRIBUTOS_FEDERAIS = $valor; continue; }

            if ($CUSTO_DISP_TUSD === null && preg_match('/^Custo.*Disponib.*REN\.?\s*(?:1000\/21|482\/12).*TUSD/i', $descricao)) { $CUSTO_DISP_TUSD = $valor; continue; }
            if ($CUSTO_DISP_TE === null   && preg_match('/^Custo.*Disponib.*REN\.?\s*(?:1000\/21|482\/12).*\bTE\b/i', $descricao))  { $CUSTO_DISP_TE  = $valor; continue; }

            if (preg_match('/^Adicional\s*(?:Band\.?|Bandeira)\b/i', $descricao)) { $bandSum += $_toFloat($valor); $bandFlag = true; continue; }

            if ($ENERGIA_ATIVA_TE   === null && preg_match('/^Energia.*Ativa.*Fornecida.*\bTE\b/i', $descricao))   { $ENERGIA_ATIVA_TE   = $valor; continue; }
            if ($ENERGIA_ATIVA_TUSD === null && preg_match('/^Energia.*Ativa.*Fornecida.*TUSD/i', $descricao))     { $ENERGIA_ATIVA_TUSD = $valor; continue; }

            if ($BENEFICIO_TARIFARIO_BRUTO   === null && preg_match('/^Benef[íi]cio\s*Tarif[áa]rio\s*Bruto/i', $descricao))  { $BENEFICIO_TARIFARIO_BRUTO   = $valor; continue; }
            if ($BENEFICIO_TARIFARIO_LIQUIDO === null && preg_match('/^Benef[íi]cio\s*Tarif[áa]rio\s*L[íi]quido/i', $descricao)) { $BENEFICIO_TARIFARIO_LIQUIDO = $valor; continue; }

            if ($MULTA === null && preg_match('/^Multa\b/i', $descricao)) { $MULTA = $valor; continue; }

            if ($DMIC === null && preg_match('/^DMIC\b/i', $descricao)) { $DMIC = $valor; continue; }

            if ($VIOL_PRAZO_ORCAMENTO_PROJETO === null
                && preg_match('/^Viol\.?\s+Prazo\s+Or[cç][aã]mento\s+Projeto\b/iu', $descricao)) { $VIOL_PRAZO_ORCAMENTO_PROJETO = $valor; continue; }

            if ($CREDITO_PROXIMAS_FATURAS === null
                && preg_match('/^Cr[eé]dito\s+Pr(?:[óo]x\.?|[óo]ximas)\s+Faturas\b/iu', $descricao)) { $CREDITO_PROXIMAS_FATURAS = $valor; continue; }
        }

        if ($bandFlag) $ADICIONAL_BAND = $_formatBR($bandSum);

        $cliente_agrupador = $linhas[0] ?? '';
        $endereco          = trim(($linhas[2] ?? '') . ' ' . ($linhas[3] ?? ''));

        // ===== valor_total robusto =====
        $valor_total = null;

        // A) sua lógica antiga (código de barras com 11-1 na linha seguinte)
        if ($valor_total === null) {
            foreach ($linhas as $i => $linha) {
                if (preg_match_all('/\b\d{11}-\d\b/', $linha, $matches)) {
                    $linhaAcima = $linhas[$i - 1] ?? '';
                    if (preg_match('/\b\d{1,3}(?:\.\d{3})*,\d{2}\b/', $linhaAcima, $m)) {
                        $valor_total = (float) str_replace(['.', ','], ['', '.'], $m[0]);
                    }
                    break;
                }
            }
        }

        // B) "TOTAL 3.448,71"
        if ($valor_total === null && preg_match('/\bTOTAL\s+R?\$?\s*([\d\.\,]+)\b/i', $texto, $m)) {
            $valor_total = (float) str_replace(['.', ','], ['', '.'], $m[1]);
        }

        // C) "Valor do Documento: 3.448,71"
        if ($valor_total === null && preg_match('/Valor\s+do\s+Documento:\s*R?\$?\s*([\d\.\,]+)/i', $texto, $m)) {
            $valor_total = (float) str_replace(['.', ','], ['', '.'], $m[1]);
        }

        // D) padrão "09/2025 17/09/2025 R$ 3.448,71"
        if ($valor_total === null && preg_match('/\b\d{2}\/\d{4}\s+\d{2}\/\d{2}\/\d{4}\s+R?\$?\s*([\d\.\,]+)/', $texto, $m)) {
            $valor_total = (float) str_replace(['.', ','], ['', '.'], $m[1]);
        }

        if ($valor_total === null) {
            return back()->with('erros', ['Não foi possível localizar o valor total na fatura (layout diferente).']);
        }

        // ===== mes_ano e data_vencimento =====
        $mes_ano = '';
        $data_vencimento = null;

        foreach ($linhas as $linha) {
            if (preg_match('/(\d{2}\/\d{4})\s+(\d{2}\/\d{2}\/\d{4})/', $linha, $m)) {
                $mes_ano = $m[1];
                try {
                    $data_vencimento = \Carbon\Carbon::createFromFormat('d/m/Y', $m[2])->format('Y-m-d');
                } catch (\Exception $e) { $data_vencimento = null; }
                break;
            }
        }
        if (!$data_vencimento && preg_match('/Data\s+Vencimento:\s*(\d{2}\/\d{2}\/\d{4})/i', $texto, $m)) {
            $data_vencimento = \Carbon\Carbon::createFromFormat('d/m/Y', $m[1])->format('Y-m-d');
        }

        // ===== codigo_agrupado =====
        preg_match_all('/(?<!\d)\d{12}(?!\d)/', $texto, $m12);
        $lista12 = $m12[0] ?? [];
        if (empty($lista12)) {
            // fallback 11+1 com hífen
            preg_match_all('/(?<!\d)(\d{11})-(\d)(?!\d)/', $texto, $mh);
            if (!empty($mh[1])) {
                foreach ($mh[1] as $i => $a) {
                    $lista12[] = $a . $mh[2][$i];
                }
            }
        }
        $codigo_agrupado = '';
        if (!empty($lista12)) {
            $contagem = array_count_values($lista12);
            arsort($contagem);
            $codigo_agrupado = array_key_first($contagem);
        }

        // ===== entidade (linha 1) =====
        $entidade = $linhas[1] ?? null;
        if ($entidade !== null) {
            $entidade = preg_replace('/\x{FEFF}|\x{200B}|\s+/u', ' ', trim($entidade));
        }

        // ===== linha digitável / código de barras =====
        $codigo_de_barra = '';
        // 11+1 com hífen (antigo)
        foreach ($linhas as $linha) {
            if (preg_match_all('/\b\d{11}-\d\b/', $linha, $matches)) {
                $codigo_de_barra = implode(' ', $matches[0]);
                break;
            }
        }
        // Formato bancário com pontos (linha digitável)
        if (!$codigo_de_barra && preg_match('/^\d{5}\.\d{5}\s+\d{5}\.\d{6}\s+\d{5}\.\d{6}\s+\d\s+\d{14}$/m', $texto, $m)) {
            $codigo_de_barra = trim($m[0]);
        }

        // ===== cnpj =====
        $cnpj = '';
        foreach ($linhas as $linha) {
            if (preg_match('/\b\d{2}\.\d{3}\.\d{3}\/\d{4}-\d{2}\b/', $linha, $m)) {
                $cnpj = $m[0];
                break;
            }
        }

        // ===== clientes_associados =====
        $clientes_associados = [];
        foreach ($linhas as $linha) {
            if (preg_match_all('/\b\d{11}-\d\b/', $linha, $matches)) {
                $codigos = array_map(fn($c) => str_replace('-', '', $c), $matches[0]);
                $clientes_associados = array_merge($clientes_associados, $codigos);
            }
        }
        // tentar blocos 12 dígitos em linhas 16..39 (caso agrupada)
        for ($i = 16; $i <= 39; $i++) {
            if (!isset($linhas[$i])) continue;
            $codigo = trim(explode(' ', $linhas[$i])[0]);
            if (preg_match('/^\d{12}$/', $codigo)) $clientes_associados[] = $codigo;
        }
        $clientes_associados = array_values(array_unique($clientes_associados));

        // ===== valores_faturamento (mantido seu regex) =====
        $valoresFaturamento = [];
        preg_match_all('/^(Retenção De Tributos Federais|Adicional Band\. Amarela|Adicional Band\. Vermelha|Custo de Disponibi\. REN\.1000\/21 TE|Custo de Disponib REN\.1000\/21 TUSD)\s*(?:\t([\d,]+))?\s*\t?([\d,-]+)$/m', $texto, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $descricao     = trim($match[1]);
            $total_medido  = isset($match[2]) ? str_replace(',', '.', $match[2]) : null;
            $valor         = isset($match[3]) ? str_replace(',', '.', str_replace('-', '', $match[3])) : null;
            $valoresFaturamento[] = ['descricao'=>$descricao,'total_medido'=>$total_medido,'valor'=>$valor];
        }

        // Limpando arquivo temporário
        @unlink($tempPage);

        // ===== Vincular entidade (seguro) =====
        $entidadeModel = $codigo_agrupado
            ? \App\Models\Entidade::where(function($q) use ($codigo_agrupado) {
                $q->where('codigo_agrupador', $codigo_agrupado)
                  ->orWhereRaw('? LIKE CONCAT("%", codigo_agrupador, "%")', [$codigo_agrupado]);
              })->first()
            : null;

        $entidade_id        = $entidadeModel?->id;
        $entidade_descricao = $entidadeModel?->descricao;

        // ===== Duplicidade =====
        $jaExiste = \App\Models\FaturaAgrupada::where('codigo_agrupado', $codigo_agrupado)
            ->where('mes_ano', $mes_ano)
            ->where('valor_total', $valor_total)
            ->exists();

        if ($jaExiste) {
            return redirect()->back()->with('erros', ['Essa fatura já foi enviada anteriormente.']);
        }

        // ===== Criar Fatura Agrupada =====
        $fatura = \App\Models\FaturaAgrupada::create([
            'cliente_agrupador' => $cliente_agrupador,
            'cnpj'              => $cnpj,
            'endereco'          => $endereco,
            'valor_total'       => $valor_total,
            'data_vencimento'   => $data_vencimento,
            'codigo_agrupado'   => $codigo_agrupado,
            'codigo_de_barra'   => $codigo_de_barra,
            'clientes_associados'=> $clientes_associados,
            'arquivo'           => 'faturas/' . $nomeArquivo,
            'entidade'          => $entidade_descricao ?? $entidade ?? '—',
            'entidade_id'       => $entidade_id,
            'mes_ano'           => $mes_ano,
            'CIP'                        => $CIP,
            'TAXA_ADM_CIP'               => $TAXA_ADM_CIP,
            'RETENCAO_TRIBUTOS_FEDERAIS' => $RETENCAO_TRIBUTOS_FEDERAIS,
            'CUSTO_DISP_TUSD'            => $CUSTO_DISP_TUSD,
            'CUSTO_DISP_TE'              => $CUSTO_DISP_TE,
            'ADICIONAL_BAND'             => $ADICIONAL_BAND,
            'ENERGIA_ATIVA_TE'           => $ENERGIA_ATIVA_TE,
            'ENERGIA_ATIVA_TUSD'         => $ENERGIA_ATIVA_TUSD,
            'BENEFICIO_TARIFARIO_BRUTO'  => $BENEFICIO_TARIFARIO_BRUTO,
            'BENEFICIO_TARIFARIO_LIQUIDO'=> $BENEFICIO_TARIFARIO_LIQUIDO,
            'MULTA'                      => $MULTA,
            'DMIC'                       => $DMIC,
            'VIOL_PRAZO_ORCAMENTO_PROJETO'=> $VIOL_PRAZO_ORCAMENTO_PROJETO,
            'CREDITO_PROXIMAS_FATURAS'   => $CREDITO_PROXIMAS_FATURAS,
        ]);

        foreach ($valoresFaturamento as $valor) {
            $fatura->valoresFaturamento()->create([
                'descricao'     => $valor['descricao'],
                'total_medido'  => $valor['total_medido'] ?: null,
                'valor'         => $valor['valor'],
            ]);
        }

        // ===== Cortar pares de páginas SOMENTE se houver mais de 3 páginas =====
        if ($pageCount >= 4) {
            $pdf = new \setasign\Fpdi\Fpdi();
            $pdf->setSourceFile($caminhoOriginal);

            // Ignora 1 (capa original), 2 (capa/agrupamento), e a última
            $paginas = range(3, $pageCount - 1);
            $pares   = array_chunk($paginas, 2);

            $dirTemporarioRoot = storage_path('app/faturas-temporarias');
            if (!file_exists($dirTemporarioRoot)) mkdir($dirTemporarioRoot, 0755, true);

            $dirTemporario = $dirTemporarioRoot . '/' . $fatura->id;
            if (!file_exists($dirTemporario)) mkdir($dirTemporario, 0755, true);

            foreach ($pares as $index => $par) {
                $pdfTemp = new \setasign\Fpdi\Fpdi();
                $pdfTemp->setSourceFile($caminhoOriginal);
                foreach ($par as $pagina) {
                    $pdfTemp->AddPage();
                    $template = $pdfTemp->importPage($pagina);
                    $pdfTemp->useTemplate($template);
                }
                $nomeTemp = $dirTemporario . "/par{$index}.pdf";
                $pdfTemp->Output($nomeTemp, 'F');
            }
        }

   return back()->with([
    'success'      => 'Fatura salva com sucesso!',
    'agrupador_id' => $fatura->id,
]);


    } catch (\Throwable $e) {
        return response()->json([
            'erro'     => 'Erro ao processar fatura',
            'detalhes' => $e->getMessage(),
        ], 500);
    }
}

// app/Http/Controllers/FaturaController.php


private function extrairValorTotal(string $texto, array $linhas): ?float
{
    $norm = function (string $v): float {
        $v = preg_replace('/(?<=\d)\s+(?=[\d\.,-])/', '', $v);
        $v = str_replace('.', '', $v);
        $v = str_replace(',', '.', $v);
        $v = preg_replace('/[^0-9\.\-]/', '', $v);
        return (is_numeric($v) ? (float)$v : 0.0);
    };

    $pads = [
        '/\b(total\s*a\s*pagar|valor\s*do\s*documento|valor\s*a\s*pagar|valor\s*total|total\s*geral)\b[:\s]*R?\$?\s*([\d\.\s,]+-?)/iu',
        '/\bTOTAL\b[:\s]*R?\$?\s*([\d\.\s,]+-?)/iu',
    ];
    foreach ($pads as $rx) {
        if (preg_match($rx, $texto, $m)) {
            $n = $norm($m[count($m)-1]);
            if ($n > 0) return $n;
        }
    }

    if (preg_match('/\b\d{2}\/\d{4}\s+\d{2}\/\d{2}\/\d{4}\s+R?\$?\s*([\d\.\s,]+-?)/u', $texto, $m)) {
        $n = $norm($m[1]); if ($n > 0) return $n;
    }

    foreach ($linhas as $l) {
        if (stripos($l, 'TOTAL') !== false) {
            if (preg_match_all('/\b\d{1,3}(?:[\.\s]\d{3})*,\d{2}-?\b/u', $l, $all)) {
                $n = $norm(end($all[0])); if ($n > 0) return $n;
            }
        }
    }

    if (preg_match_all('/\b\d{1,3}(?:[\.\s]\d{3})*,\d{2}-?\b/u', $texto, $all)) {
        $nums = array_filter(array_map($norm, $all[0]), fn($x) => $x > 0);
        if (!empty($nums)) return max($nums);
    }
    return null;
}

public function uploadFaturaUnica(Request $request)
{
    set_time_limit(0);

    $request->validate([
        'arquivo' => 'required|mimes:pdf|max:20480',
    ]);

    // salva arquivo
    $arquivo     = $request->file('arquivo');
    $nomeArquivo = uniqid('fatura_unica_') . '.' . $arquivo->getClientOriginalExtension();
    $dir         = storage_path('app/public/faturas');
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $arquivo->move($dir, $nomeArquivo);
    $caminho = $dir . '/' . $nomeArquivo;

    try {
        $parser = new Parser();
        $pdf    = $parser->parseFile($caminho);

        // texto + linhas
        $textoBruto = $pdf->getText();
        $linhas = array_values(array_filter(array_map('trim', explode("\n", $textoBruto))));
        $texto  = preg_replace('/[ \t]+/', ' ', $textoBruto);

        // mes_ano & vencimento
        $mes_ano = '';
        $data_vencimento = null;
        if (preg_match('/\b(\d{2}\/\d{4})\s+(\d{2}\/\d{2}\/\d{4})\b/', $texto, $m)) {
            $mes_ano = $m[1];
            $data_vencimento = Carbon::createFromFormat('d/m/Y', $m[2])->format('Y-m-d');
        } elseif (preg_match('/Data\s+Vencimento:\s*(\d{2}\/\d{2}\/\d{4})/i', $texto, $m)) {
            $data_vencimento = Carbon::createFromFormat('d/m/Y', $m[1])->format('Y-m-d');
        }

        // valor_total (teimoso)
        $valor_total = $this->extrairValorTotal($texto, $linhas);
        if ($valor_total === null) {
            return back()->with('erros', ['Não foi possível localizar o valor total na fatura (layout diferente).']);
        }

        // número do cliente (heurísticas)
        $numero_cliente = '';
        foreach ($linhas as $l) {
            if (preg_match('/CLIENTE.*?(\d{6,12})/i', $l, $mm)) { $numero_cliente = $mm[1]; break; }
        }
        if (!$numero_cliente && preg_match('/\b\d{6,12}\b/', $texto, $mm)) $numero_cliente = $mm[0];

        // destinatário + endereço (bloco antes do CEP)
        $destinatario = null; $endereco = null;
        foreach ($linhas as $k => $l) {
            if (preg_match('/CEP:\s*\d{5}-\d{3}/i', $l)) {
                $cands = [];
                for ($i = 3; $i >= 1; $i--) if (!empty($linhas[$k-$i])) $cands[] = trim($linhas[$k-$i]);
                $cands = array_values($cands);
                $destinatario = $cands[0] ?? null;
                $endereco     = implode(', ', array_slice($cands, 1));
                $endereco     = trim($endereco . ', ' . $l);
                break;
            }
        }

        // CNPJ (se houver no boleto)
        $cnpj = '';
        if (preg_match('/\b\d{2}\.\d{3}\.\d{3}\/\d{4}-\d{2}\b/', $texto, $mm)) $cnpj = $mm[0];

        // bandeira (se existir)
        $bandeira = null;
        if (preg_match('/bandeira\s+(\w+)/i', $texto, $mm)) $bandeira = $mm[1];

        // dias / leitura / consumo (opcionais)
        $dias = null; $consumo_kwh = null; $data_leitura = null; $leitura_medidor = null;
        foreach ($linhas as $l) {
            if ($dias === null && preg_match('/\d{2}\/\d{2}\/\d{4}\s+\d{2}\/\d{2}\/\d{4}\s+(\d{1,3})\s+\d{2}\/\d{2}\/\d{4}/', $l, $mm)) $dias = (int)$mm[1];
        }
        if (preg_match('/(\d{2}\/\d{2}\/\d{4})\s+[\d.]+\s+(\d{2}\/\d{2}\/\d{4})\s+([\d.]+)/', $texto, $mm)) {
            $data_leitura   = Carbon::createFromFormat('d/m/Y', $mm[2])->format('Y-m-d');
            $leitura_medidor = $mm[3];
        }

        // upsert do cliente
        if ($numero_cliente) {
            \App\Models\Cliente::updateOrCreate(
                ['numero_do_cliente' => $numero_cliente],
                ['pagador' => $destinatario, 'endereco' => $endereco]
            );
        }

        // cria a Fatura (sem vínculo com agrupada)
        \App\Models\Fatura::create([
            'data_vencimento'     => $data_vencimento,
            'consumo_kwh'         => $consumo_kwh,
            'valor_total'         => $valor_total,
            'arquivo'             => 'faturas/' . $nomeArquivo,
            'pagador'             => $destinatario,
            'endereco'            => $endereco,
            'bandeira'            => $bandeira,
            'numero_do_cliente'   => $numero_cliente,
            'dias'                => $dias,
            'leitura_medidor'     => $leitura_medidor,
            'data_leitura'        => $data_leitura,
            'VPago'               => 'N',
            'fatura_agrupada_id'  => null,
            'mes_ano'             => $mes_ano,
        ]);

        return redirect()->route('faturas.index')->with('success', 'Fatura única salva com sucesso!');

    } catch (\Throwable $e) {
        return back()->with('erros', ["Erro ao processar fatura única: " . $e->getMessage()]);
    }
}


public function handleProcessar(FaturaAgrupada $agrupada)
{
    set_time_limit(0);
    ini_set('memory_limit', '2048M');

    $parser = new Parser();

    // >>> PASTA DO AGRUPAMENTO
    $dirTemporario = storage_path('app/faturas-temporarias/' . $agrupada->id);

    if (!is_dir($dirTemporario)) {
        return back()->with('erros', ["Pasta temporária não encontrada para o agrupamento {$agrupada->id}. Faça o upload novamente."]);
    }

    // >>> BUSCA SOMENTE ARQUIVOS DESTE AGRUPAMENTO
    $arquivos = glob($dirTemporario . '/par*.pdf');

    if (empty($arquivos)) {
        return back()->with('erros', ["Nenhum arquivo de par encontrado para o agrupamento {$agrupada->id}."]);
    }

    $erros = [];
    $sucessos = [];

    foreach ($arquivos as $index => $arquivo) {
        try {
            $texto = $parser->parseFile($arquivo)->getText();
            if (empty(trim($texto))) {
                $erros[] = "❌ Fatura {$index}: texto vazio";
                continue;
            }

            $texto = preg_replace('/\s+/', ' ', $texto); // compacta espaços
            $linhas = explode("\n", $parser->parseFile($arquivo)->getText());
            $linhas = array_map('trim', $linhas);
            $linhas = array_filter($linhas);
            $linhas = array_values($linhas);

            // Pegar mes_ano, vencimento, valor_total
            $linhaAlvo = collect($linhas)->first(fn($linha) =>
                preg_match('/\d{2}\/\d{4}\s+\d{2}\/\d{2}\/\d{4}\s+R?\$?\s*[\d.,]+/', $linha)
            );
            $mes_ano = '';
            $vencimento = null;
            $valor_total = null;

            if ($linhaAlvo) {
                if (preg_match('/(\d{2}\/\d{4})/', $linhaAlvo, $m)) {
                    $mes_ano = $m[1];
                }

                if (preg_match('/\d{2}\/\d{4}\s+(\d{2}\/\d{2}\/\d{4})/', $linhaAlvo, $m)) {
                    try {
                        $vencimento = Carbon::createFromFormat('d/m/Y', $m[1])->format('Y-m-d');
                    } catch (\Exception $e) {
                        $vencimento = null;
                    }
                }

                if (preg_match('/\d{2}\/\d{4}\s+\d{2}\/\d{2}\/\d{4}\s+R?\$?\s*([\d.,]+)/', $linhaAlvo, $m)) {
                    $valorStr = str_replace('.', '', $m[1]); // remove milhar
                    $valorStr = str_replace(',', '.', $valorStr); // ajusta decimal
                    $valor_total = floatval($valorStr);
                }
            }

$destinatario = null;
$endereco = null;

// Ignorar possíveis cabeçalhos (até a linha 20)
foreach ($linhas as $key => $line) {
    if ($key < 20) continue;

    if (preg_match('/CEP:\s*\d{5}-\d{3}/i', $line)) {
        $linhaCep = $key;

        // Tenta capturar até 3 linhas antes do CEP
        $linhasEndereco = [];
        for ($i = 3; $i >= 1; $i--) {
            if (!empty($linhas[$linhaCep - $i])) {
                $linhasEndereco[] = trim($linhas[$linhaCep - $i]);
            }
        }

        // Ordenar (linha superior primeiro) e resetar índices
        $linhasEndereco = array_values($linhasEndereco);

        // Define o destinatário como a primeira linha acima do bloco
        $destinatario = $linhasEndereco[0] ?? null;

        // Remove o nome do destinatário das linhas de endereço
        $linhasEnderecoSemDestinatario = array_slice($linhasEndereco, 1);

        // Monta o endereço
        $endereco = implode(', ', $linhasEnderecoSemDestinatario);
        $endereco = trim($endereco . ', ' . $line); // adiciona o CEP no final
        $endereco = preg_replace('/\s{2,}/', ' ', $endereco); // limpa espaços extras
        break;
    }
}




            // Número do cliente
            $numero_cliente = '';
            foreach ($linhas as $linha) {
                if (preg_match('/CLIENTE.*?(\d{6,10})/', strtoupper($linha), $m)) {
                    $numero_cliente = $m[1];
                    break;
                }
            }
            if (!$numero_cliente && preg_match('/\b\d{6,10}\b/', $texto, $m)) {
                $numero_cliente = $m[0];
            }

            // Consumo kWh
            $consumo_kwh = '';
            foreach ($linhas as $linha) {
                if (preg_match('/\d{2}\/\d{2}\/\d{4} \d+\.\d{1,2} \d{2}\/\d{2}\/\d{4} \d+\.\d{1,2} \d+\.\d{1,2}\s+(\d+\.\d{1,2})\s+\d+/', $linha, $m)) {
                    $consumo_kwh = $m[1];
                    break;
                }
            }

            // Crítica de consumo
$critica_consumo = '';
if (is_null($consumo_kwh) || $consumo_kwh === '' || floatval($consumo_kwh) == 0.0) {
    $critica_consumo = 'SEM MEDIDOR OU CONSUMO ZERADO, VERIFIQUE NA FATURA' ;
}


// Mapeamento de mês abreviado para número
$mapaMeses = [
    'JAN' => '01', 'FEV' => '02', 'MAR' => '03', 'ABR' => '04',
    'MAI' => '05', 'JUN' => '06', 'JUL' => '07', 'AGO' => '08',
    'SET' => '09', 'OUT' => '10', 'NOV' => '11', 'DEZ' => '12'
];

// Histórico de consumo (últimos 12 meses)
$historico = [];
foreach ($linhas as $linha) {
    // Remove espaços duplicados e TABs
    $linhaLimpa = preg_replace('/\s+/', ' ', trim($linha));

    // Captura linha tipo "ABR25 805.00 28"
    if (preg_match('/^([A-Z]{3})(\d{2})\s+([\d.,]+)\s+(\d{1,2})/', $linhaLimpa, $m)) {
        $mes_abrev = strtoupper($m[1]);
        $ano = '20' . $m[2];
        $mes = $mapaMeses[$mes_abrev] ?? '00';

        $historico[] = [
            'mes_ano' => $mes . '/' . $ano,
            'consumo_kwh' => floatval(str_replace(',', '.', $m[3])),
            'dias' => (int)$m[4],
        ];
    }
}
$consumo_mes_ano_anterior = "";

if (!empty($mes_ano)) {
    // Extrai mês e ano do mes_ano atual
    [$mesAtual, $anoAtual] = explode('/', $mes_ano);
    $anoAnterior = (int)$anoAtual - 1;
    $mesAnoAnterior = $mesAtual . '/' . $anoAnterior;

    // Procura o registro no histórico com esse mês/ano
    foreach ($historico as $registro) {
        if ($registro['mes_ano'] === $mesAnoAnterior) {
            $consumo_mes_ano_anterior = round($registro['consumo_kwh'], 2);
            break;
        }
    }
}

$media_consumo_12_meses = "";

if (count($historico) >= 1) {
    // Soma o consumo dos últimos 12 (ou menos) registros
    $ultimos12 = array_slice($historico, 0, 12);
    $soma = array_sum(array_column($ultimos12, 'consumo_kwh'));
    $media = $soma / count($ultimos12);
    $media_consumo_12_meses = round($media, 2);
}

            // Data de leitura e leitura atual
            $data_leitura = null;
            $leitura_medidor = null;
            if (preg_match('/(\d{2}\/\d{2}\/\d{4})\s+[\d.]+\s+(\d{2}\/\d{2}\/\d{4})\s+([\d.]+)/', $texto, $m)) {
                $data_leitura = Carbon::createFromFormat('d/m/Y', $m[2])->format('Y-m-d');
                $leitura_medidor = $m[3];
            }

            // Bandeira
            preg_match('/bandeira\s+(\w+)/i', $texto, $m);
            $bandeira = $m[1] ?? null;

            $diasconsumo = null;
foreach ($linhas as $linha) {
    if (preg_match('/\d{2}\/\d{2}\/\d{4}\s+\d{2}\/\d{2}\/\d{4}\s+(\d{1,3})\s+\d{2}\/\d{2}\/\d{4}/', $linha, $m)) {
        $diasconsumo = (int)$m[1];
        break;
    }
}

$percentual_aumento_consumo = "";

if (!empty($consumo_kwh) && !empty($consumo_mes_ano_anterior) && $consumo_mes_ano_anterior > 0) {
    $percentual = (($consumo_kwh - $consumo_mes_ano_anterior) / $consumo_mes_ano_anterior) * 100;
    $percentual_aumento_consumo = round($percentual, 2); // 2 casas decimais
}

preg_match_all('/(PIS\/PASEP|COFINS|ICMS)\s+([\d.,]+)\s+([\d.,]+)\s+([\d.,]+)/i', $texto, $matches, PREG_SET_ORDER);

$tributos = [];

foreach ($matches as $match) {
    $tributos[] = [
        'nome' => $match[1],
        'base_calculo' => floatval(str_replace(',', '.', $match[2])),
        'aliquota' => floatval(str_replace(',', '.', $match[3])),
        'valor' => floatval(str_replace(',', '.', $match[4])),
    ];
}


            // Resultado
            $dados = [
                "mes_ano" => $mes_ano,
                "vencimento" => $vencimento,
                "consumo_kwh" => $consumo_kwh,
                "valor_total" => $valor_total,
                "Destinario" => $destinatario,
                "Endereco" => $endereco,
                "Bandeira" => $bandeira,
                "numero_cliente" => $numero_cliente,
                "diasconsumo" => $diasconsumo,
                "leitura_atual" => $leitura_medidor,
                "data_leitura" => $data_leitura,
                "media_consumo_12_meses" =>"$media_consumo_12_meses",
                "consumo_mes_ano_anterior" => "$consumo_mes_ano_anterior",
                "percentual_aumento_consumo" =>"$percentual_aumento_consumo",
                "critica_consumo" => $critica_consumo,
                "historico_consumo" => $historico,
                "tributos" => $tributos,

            ];


            // 📁 Salvar o PDF cortado
            $nomeFinal = 'filha_' . $agrupada->id . '_par' . $index . '_' . uniqid() . '.pdf';
            $destino = storage_path('app/public/faturas/' . $nomeFinal);
            rename($arquivo, $destino);


$cliente = Cliente::updateOrCreate(
    ['numero_do_cliente' => $dados['numero_cliente']],
    [
        'pagador' => $dados['Destinario'],
        'endereco' => $dados['Endereco'],
    ]
);


        $fatura = Fatura::create([
    'data_vencimento' => $dados['vencimento'],
    'consumo_kwh' => $dados['consumo_kwh'],
    'valor_total' => $dados['valor_total'],
    'arquivo' => 'faturas/' . $nomeFinal,
    'pagador' => $dados['Destinario'],
    'endereco' => $dados['Endereco'],
    'bandeira' => $dados['Bandeira'],
    'numero_do_cliente' => $dados['numero_cliente'],
    'dias' => $dados['diasconsumo'],
    'leitura_medidor' => $dados['leitura_atual'],
    'data_leitura' => $dados['data_leitura'],
    'VPago' => 'N',
    'fatura_agrupada_id' => $agrupada->id,
    'media_consumo_12_meses' => $dados['media_consumo_12_meses'] ?? null,
    'consumo_mes_ano_anterior' => $dados['consumo_mes_ano_anterior'] ?? null,
    'percentual_aumento_consumo' => $dados['percentual_aumento_consumo'] ?? null,
    'critica_consumo' => $dados['critica_consumo'] ?? null,
    'mes_ano' => $dados['mes_ano'],
]);

if (!empty($dados['tributos'])) {
    foreach ($dados['tributos'] as $tributo) {
        $fatura->tributosIndividuais()->create([
            'nome'          => $tributo['nome'],
            'base_calculo'  => $tributo['base_calculo'] ?: null,
            'aliquota'      => $tributo['aliquota'] ?: null,
            'valor'         => $tributo['valor'] ?: null,
        ]);
    }
}



            $sucessos[] = "✅ fatura {$index} processado com sucesso.";

        } catch (\Throwable $e) {
            $erros[] = "❌ Fatura {$index}: erro - " . $e->getMessage();
        }
    }
    if (count($erros) > 0) {
    return back()->with([
        'erros' => $erros,
        'sucessos' => $sucessos,
        'aviso' => '❌ Algumas faturas não foram processadas. Corrija os erros antes de prosseguir.'
    ]);
}

   if (empty($erros)) {
    foreach (glob($dirTemporario . '/*.pdf') as $file) {
        @unlink($file);
    }
}





    return back()->with([
    'success'      => 'Fatura salva com sucesso!',
        'erros' => $erros,

]);
}




public function relatorioAgrupadoPDF()
{
    // Agrupamentos com somatórios por entidade
    $agrupamentos = FaturaAgrupada::selectRaw('
        entidade,
        COUNT(*) as total_faturas,
        SUM(valor_total) as total_valor,
        (
            SELECT SUM(consumo_kwh)
            FROM faturas
            WHERE faturas.fatura_agrupada_id = faturas_agrupadas.id
        ) as total_consumo
    ')
    ->groupBy('entidade')
    ->orderBy('entidade')
    ->get();

    // Lista de faturas com dados importantes
$detalhes = Fatura::with('agrupamento')
    ->select('numero_do_cliente', 'endereco', 'data_vencimento', 'valor_total', 'consumo_kwh')
    ->orderBy('data_vencimento', 'desc')
    ->get();

    $pdf = Pdf::loadView('faturas.relatorios.agrupadas', compact('agrupamentos', 'detalhes'))
              ->setPaper('a4', 'portrait');

    return $pdf->stream('relatorio_faturas_agrupadas.pdf');
}


public function uploadIndividual(Request $request, $entidade)
{
    $request->validate([
        'arquivo' => 'required|file|mimes:pdf|max:5120',
    ]);

    $file = $request->file('arquivo');
    $nomeArquivo = 'fatura_' . uniqid() . '.pdf';
    $caminho = $file->storeAs('faturas-individuais', $nomeArquivo);

    $caminhoCompleto = storage_path('app/' . $caminho);
    $textoExtraido = ''; // substitua com seu OCR se necessário

    // Exemplo com DocumentAI (ou o que estiver usando)
    try {
        $client = app('documentAI');
        $rawDocument = (new \Google\Cloud\DocumentAI\V1\RawDocument())
            ->setContent(file_get_contents($caminhoCompleto))
            ->setMimeType('application/pdf');

        $requestAI = (new \Google\Cloud\DocumentAI\V1\ProcessRequest())
            ->setName('documentos')
            ->setRawDocument($rawDocument);

        $response = $client->processDocument($requestAI);
        $textoExtraido = $response->getDocument()->getText();
    } catch (\Exception $e) {
        return back()->with('error', 'Erro ao processar PDF.');
    }

    // Extração dos dados
    preg_match('/Vencimento.*?(\d{2}\/\d{2}\/\d{4})/is', $textoExtraido, $m);
    $data_venc = isset($m[1]) ? Carbon::createFromFormat('d/m/Y', $m[1])->format('Y-m-d') : null;

    preg_match('/Consumo.*?kWh.*?([\d.,]+)/is', $textoExtraido, $m);
    $consumo_kwh = isset($m[1]) ? (float) str_replace(',', '.', str_replace('.', '', $m[1])) : null;

    preg_match('/TOTAL\s*A\s*PAGAR.*?R\$\s*([\d.,]+)/is', $textoExtraido, $m);
    $valor_total = isset($m[1]) ? (float) str_replace(',', '.', str_replace('.', '', $m[1])) : null;

    preg_match('/PM\s+([^\n]+)\n([^\n]+)\n([^\n]+\d{5}-?\d{3})/i', $textoExtraido, $m);
    $pagador = $m[1] ?? null;
    $endereco = isset($m[2], $m[3]) ? trim($m[2] . ' ' . $m[3]) : null;

    preg_match('/bandeira\s+(\w+)/i', $textoExtraido, $m);
    $bandeira = $m[1] ?? null;

    preg_match('/Nº DO CLIENTE\s*(\d+)/i', $textoExtraido, $m);
    $numero_do_cliente = $m[1] ?? null;

    preg_match('/(?:N[º°]\s*DE\s*DIAS|DIAS)\s*(\d+)/i', $textoExtraido, $m);
    $dias = $m[1] ?? null;

    preg_match('/Leitura\s*Atual\s*([\d.]+)/i', $textoExtraido, $m);
    $leitura_medidor = $m[1] ?? null;

    preg_match('/Data Leitura\s*(\d{2}\/\d{2}\/\d{4})/i', $textoExtraido, $m);
    $data_leitura = isset($m[1]) ? Carbon::createFromFormat('d/m/Y', $m[1])->format('Y-m-d') : null;

    // Vincular à entidade via FaturaAgrupada existente ou criar uma de referência
    $agrupado = FaturaAgrupada::firstOrCreate(
        [
            'entidade' => $entidade,
            'cliente_agrupador' => 'Manual',
            'data_vencimento' => $data_venc,
        ],
        [
            'valor_total' => 0,
            'arquivo' => null,
        ]
    );

    // Salvar fatura
    Fatura::create([
        'data_vencimento' => $data_venc,
        'consumo_kwh' => $consumo_kwh,
        'valor_total' => $valor_total,
        'arquivo' => $caminho,
        'pagador' => $pagador,
        'endereco' => $endereco,
        'bandeira' => $bandeira,
        'numero_do_cliente' => $numero_do_cliente,
        'dias' => $dias,
        'leitura_medidor' => $leitura_medidor,
        'data_leitura' => $data_leitura,
        'VPago' => 'N',
        'fatura_agrupada_id' => $agrupado->id,
    ]);

    // Atualiza total
    $agrupado->valor_total += $valor_total ?? 0;
    $agrupado->save();


    return redirect()->route('faturas.entidade', $entidade)->with('success', 'Fatura individual enviada com sucesso.');
}

public function destroy($id)
{
    try {
        $fatura = FaturaAgrupada::with('faturas')->findOrFail($id);

        $clientesPossivelmenteExcluiveis = [];

        // Excluir faturas filhas
        foreach ($fatura->faturas as $filha) {
            // Guardar número do cliente para possível exclusão
            if ($filha->numero_do_cliente) {
                $clientesPossivelmenteExcluiveis[] = $filha->numero_do_cliente;
            }

            // Excluir arquivo da fatura filha
            if ($filha->arquivo && Storage::exists($filha->arquivo)) {
                Storage::delete($filha->arquivo);
            }

            $filha->delete();
        }

        // Excluir o arquivo da agrupada
        if ($fatura->arquivo && Storage::exists($fatura->arquivo)) {
            Storage::delete($fatura->arquivo);
        }

        $fatura->delete();

        // Excluir clientes que não possuem mais faturas associadas
        $clientesRemovidos = [];
        foreach (array_unique($clientesPossivelmenteExcluiveis) as $numeroCliente) {
            $outrasFaturas = \App\Models\Fatura::where('numero_do_cliente', $numeroCliente)->exists();
            if (!$outrasFaturas) {
                $cliente = \App\Models\Cliente::where('numero_do_cliente', $numeroCliente)->first();
                if ($cliente) {
                    $cliente->delete();
                    $clientesRemovidos[] = $numeroCliente;
                }
            }
        }

        return back()->with('sucessos', [
            'Fatura agrupada e faturas filhas excluídas com sucesso.',
            count($clientesRemovidos) > 0
                ? 'Clientes excluídos: ' . implode(', ', $clientesRemovidos)
                : 'Nenhum cliente foi excluído.'
        ]);
    } catch (\Exception $e) {
        return back()->with('erros', ['Erro ao excluir: ' . $e->getMessage()]);
    }
}
// Export detalhado (uma linha por Fatura) — com filtro de período
public function exportGrupoB(Request $req)
{
    // Carrega o cliente para pegar tipo_imovel e (se precisar) nº do medidor
    $q = \App\Models\Fatura::query()->with('cliente');

    // 🔎 Filtros opcionais
    if ($req->filled('mes_ano'))           $q->where('mes_ano', $req->mes_ano);
    if ($req->filled('numero_do_cliente')) $q->where('numero_do_cliente', $req->numero_do_cliente);
    if ($req->filled('pagador'))           $q->where('pagador', 'like', '%'.$req->pagador.'%');

    // 🗓️ Período por data_vencimento (inclusive)
    if ($req->filled('inicio')) $q->whereDate('data_vencimento', '>=', $req->inicio);
    if ($req->filled('fim'))    $q->whereDate('data_vencimento', '<=', $req->fim);

    // Ordenação correta por data (recomendo casts no Model)
    $faturas = $q->orderByDesc('data_vencimento')->get();

    // ===== Helpers =====
    $fmtNum   = fn($v,$d=3)=> is_null($v)? '' : number_format((float)$v,$d,',','.');
    $fmtPct   = fn($v,$d=2)=> is_null($v)? '' : number_format((float)$v,$d,',','.');
    $fmtMoeda = fn($v,$d=2)=> is_null($v)? '' : number_format((float)$v,$d,',','.');
    $safe     = function($v){
        $s = trim((string)$v);
        $s = str_replace(["\r","\n"], ' ', $s);
        if ($s !== '' && in_array($s[0], ['=','+','-','@'])) $s = "'".$s; // evita fórmula em Excel
        return $s;
    };

    // BOM p/ Excel abrir UTF-8
    $bom = "\xEF\xBB\xBF";
    $headers = [
        'Nº Cliente','Pagador','Endereço','Mes/Ano','Vencimento',
        'Consumo (kWh)','Valor Total (R$)','Custo Médio (R$/kWh)',
        'Bandeira','Adicional Bandeira (R$)',
        'Média 12m (kWh)','Variação vs 12m (%)',
        'Consumo Mês AA (kWh)','Variação vs AA (%)',
        'Economia Potencial 10% (R$)','Economia Potencial 15% (R$)',
        'Dias','Leitura Medidor','Data Leitura',
        'Nº Medidor','Tipo Imóvel',
    ];
    $csv = $bom . implode(';', $headers) . "\n";

    foreach ($faturas as $f) {
        $consumo = (float)($f->consumo_kwh ?? 0);
        $valor   = (float)($f->valor_total ?? 0);
        $media12 = is_null($f->media_consumo_12_meses) ? null : (float)$f->media_consumo_12_meses;
        $aa      = is_null($f->consumo_mes_ano_anterior) ? null : (float)$f->consumo_mes_ano_anterior;

        $custoMed = $consumo > 0 ? ($valor / $consumo) : null;
        $var12    = (!is_null($media12) && $media12 > 0) ? (($consumo / $media12) - 1) * 100 : null;
        $varAA    = (!is_null($aa)      && $aa > 0)      ? (($consumo / $aa)      - 1) * 100 : null;

        $econ10   = $valor * 0.10;
        $econ15   = $valor * 0.15;

// Nº do medidor: usa o da fatura; se não houver, tenta no cliente
$numeroMedidor = $f->numero_medidor
    ?? optional($f->cliente)->numero_medidor
    ?? null;

if (empty($numeroMedidor) || trim($numeroMedidor) === '') {
    $numeroMedidor = 'não informado';
}

// Tipo de imóvel vem do cliente
$tipoImovel = optional($f->cliente)->tipo_imovel;

if (empty($tipoImovel) || trim($tipoImovel) === '') {
    $tipoImovel = 'não informado';
}

        $linha = [
            $safe($f->numero_do_cliente ?? ''),
            $safe($f->pagador ?? ''),
            $safe($f->endereco ?? ''),
            $safe($f->mes_ano ?? ''),
            $f->data_vencimento ? $f->data_vencimento->format('d/m/Y') : '',

            $fmtNum($consumo,3),
            $fmtMoeda($valor),
            $fmtMoeda($custoMed,6),

            $safe($f->bandeira ?? ''),
            $fmtMoeda($f->adicional_bandeira ?? null),

            $fmtNum($media12,3),
            $fmtPct($var12,2),

            $fmtNum($aa,3),
            $fmtPct($varAA,2),

            $fmtMoeda($f->custo_disp_te ?? null),
            $fmtMoeda($f->custo_disp_tusd ?? null),

            $fmtMoeda($f->retencao_tributos_federais ?? null),

            $fmtMoeda($econ10),
            $fmtMoeda($econ15),

            $safe($f->dias ?? ''),
            $safe($f->leitura_medidor ?? ''),
            $f->data_leitura ? $f->data_leitura->format('d/m/Y') : '',
            $safe($numeroMedidor ?? ''),
            $safe($tipoImovel ?? ''),
        ];

        $csv .= implode(';', $linha)."\n";
    }

    return response($csv,200,[
        'Content-Type'        => 'text/csv; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="grupo_b_faturas.csv"',
    ]);
}


// ===== Export consolidado por FaturaAgrupada (Grupo B) =====
public function exportGrupoBAgrupadas(Request $req)
{
    $q = \App\Models\FaturaAgrupada::query()
        ->with(['faturas:id,fatura_agrupada_id,consumo_kwh,valor_total']);

    if ($req->filled('mes_ano'))  $q->where('mes_ano', $req->mes_ano);
    if ($req->filled('cnpj'))     $q->where('cnpj', $req->cnpj);
    if ($req->filled('entidade')) $q->where('entidade', 'like', '%'.$req->entidade.'%');

    $agrupadas = $q->orderByDesc('data_vencimento')->get();

    $fmtNum   = fn($v,$d=3)=> is_null($v)? '' : number_format((float)$v,$d,',','.');
    $fmtMoeda = fn($v,$d=2)=> is_null($v)? '' : number_format((float)$v,$d,',','.');

    $bom = "\xEF\xBB\xBF";
    $headers = [
        'Cliente Agrupador','CNPJ','Endereço','Mes/Ano','Vencimento',
        'Qtde Faturas','Consumo Total (kWh)','Valor Total (R$)','Custo Médio (R$/kWh)',
        'Adicional Bandeira (R$)','Custo Disp. TE (R$)','Custo Disp. TUSD (R$)',
        'Retenção Trib. Federais (R$)',
        'Crédito Próximas Faturas (R$)','Valor Pago (R$)','Data Pagamento',
        'Código Agrupado',
    ];
    $csv = $bom . implode(';', $headers) . "\n";

    foreach ($agrupadas as $g) {
        // consumo total via faturas filhas
        $consumoTotal = (float) $g->faturas->sum(fn($f) => (float)($f->consumo_kwh ?? 0));

        // valor total: usa o da agrupada ou soma dos filhos se vazio
        $valorTotal = !is_null($g->valor_total)
            ? (float)$g->valor_total
            : (float) $g->faturas->sum(fn($f) => (float)($f->valor_total ?? 0));

        $custoMed = $consumoTotal > 0 ? ($valorTotal / $consumoTotal) : null;

        $linha = [
            $g->cliente_agrupador ?? '',
            $g->cnpj ?? '',
            $g->endereco ?? '',
            $g->mes_ano ?? '',
            optional($g->data_vencimento)->format('d/m/Y'),

            $g->faturas->count(),
            $fmtNum($consumoTotal,3),
            $fmtMoeda($valorTotal),
            $fmtMoeda($custoMed,6),

            $fmtMoeda($g->ADICIONAL_BAND ?? null),
            $fmtMoeda($g->CUSTO_DISP_TE ?? null),
            $fmtMoeda($g->CUSTO_DISP_TUSD ?? null),

            $fmtMoeda($g->RETENCAO_TRIBUTOS_FEDERAIS ?? null),

            $fmtMoeda($g->CREDITO_PROXIMAS_FATURAS ?? null),
            $fmtMoeda($g->valor_pago ?? null),
            optional($g->data_pagamento)->format('d/m/Y'),

            $g->codigo_agrupado ?? '',
        ];

        // limpa quebras de linha
        $linha = array_map(fn($v)=>str_replace(["\r","\n"], ' ', (string)$v), $linha);
        $csv  .= implode(';', $linha) . "\n";
    }

    return response($csv,200,[
        'Content-Type'        => 'text/csv; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="grupo_b_agrupadas.csv"',
    ]);
}


}
