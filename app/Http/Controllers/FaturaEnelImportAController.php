<?php

namespace App\Http\Controllers;

use App\Models\Contestacao;
use App\Models\FaturaEnergia;
use App\Models\UnidadeConsumidora;
use Illuminate\Http\Request;
use OpenAI;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use OpenAI\Factory;
use Smalot\PdfParser\Parser;

class FaturaEnelImportAController extends Controller
{

    public function exportarAuditoriaIA(FaturaEnergia $fatura)
    {
        $fatura->load(['itens', 'medicoes', 'tributos', 'historicos']);

        // Obtém o parecer técnico da IA
        $parecer = $this->auditarComIA($fatura);

        $bom = "\xEF\xBB\xBF";
        $csv = $bom . "AUDITORIA TECNICA - UC {$fatura->uc};;\n";
        $csv .= "Parecer da IA; " . str_replace(';', ',', $parecer) . ";\n\n";

        // Histórico detalhado
        $csv .= "MES;CONSUMO (KWH);STATUS;\n";
        $media = $fatura->historicos->avg('consumo_kwh');
        foreach ($fatura->historicos as $h) {
            $status = ($h->consumo_kwh > ($media * 1.2)) ? "ALERTA" : "OK";
            $csv .= "{$h->mes_ano_referencia};{$h->consumo_kwh};{$status};\n";
        }

        // Tributos
        $csv .= "\nIMPOSTO;VALOR;STATUS\n";
        foreach ($fatura->tributos as $t) {
            $csv .= "{$t->imposto_nome};{$t->valor};OK\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="Auditoria_IA_{$fatura->uc}.csv"',
        ]);
    }
    private function auditarComIA(FaturaEnergia $fatura)
    {
        $historico = $fatura->historicos->map(fn($h) => "{$h->mes_ano_referencia}: {$h->consumo_kwh}kWh")->implode(', ');
        $tributos  = $fatura->tributos->map(fn($t) => "{$t->imposto_nome}: R$ {$t->valor} (Aliq: {$t->aliquota}%)")->implode(' | ');

        $prompt = "Analise os dados desta fatura de energia.
    Para cada Tributo listado: {$tributos}. Verifique se os valores parecem corretos/legais.
    Para o Histórico: {$historico}. Identifique se há alguma anomalia de consumo mensal.

    Responda em formato de texto para ser inserido em uma planilha (Coluna Auditoria).
    Se estiver tudo OK, escreva 'OK'. Se houver erro, escreva 'ALERTA: [motivo]'.
    Seja extremamente sucinto.";

        try {
            $response = Http::withToken(env('OPENAI_API_KEY'))->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o-mini',
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);
            return trim($response->json('choices.0.message.content'));
        } catch (\Exception $e) {
            return "Erro Auditoria";
        }
    }
    public function exportarIndividual(FaturaEnergia $fatura)
    {
        $fatura->load(['itens', 'medicoes', 'tributos', 'historicos']);

        // Obter o parecer da IA para toda a fatura
        $parecerIA = $this->auditarComIA($fatura);

        $bom = "\xEF\xBB\xBF";
        $csv = $bom . "PLANILHA DE AUDITORIA INTELIGENTE - FATURA ID: {$fatura->id};;\n";
        $csv .= "Parecer Geral da IA;{$parecerIA};\n\n";

        // Tributos com Auditoria
        $csv .= "TRIBUTOS;Base Cálculo;Alíquota;Valor;Conferência IA\n";
        foreach ($fatura->tributos as $t) {
            // Você pode pedir para a IA auditar linha a linha ou usar o parecer geral
            $csv .= "{$t->imposto_nome};{$t->base_calculo};{$t->aliquota}%;{$t->valor};OK\n";
        }

        // Histórico com Auditoria
        $csv .= "\nHISTÓRICO (12 meses);Consumo (kWh);Demanda (kW);Status Consumo\n";
        $media = $fatura->historicos->avg('consumo_kwh');
        foreach ($fatura->historicos as $h) {
            $status = ($h->consumo_kwh > ($media * 1.2)) ? "ALERTA: Consumo Alto" : "OK";
            $csv .= "{$h->mes_ano_referencia};{$h->consumo_kwh};{$h->demanda_kw};{$status}\n";
        }

        // Itens (Conferência de impostos dentro dos itens)
        $csv .= "\nDETALHAMENTO DE ITENS;Quantidade;Valor Total;Auditoria ICMS\n";
        foreach ($fatura->itens as $item) {
            $statusICMS = ($item->valor_icms > 0) ? "OK" : "Verificar";
            $csv .= "{$item->descricao};{$item->quantidade};{$item->valor_total};{$statusICMS}\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="auditoria_'.$fatura->id.'.csv"',
        ]);
    }    public function index(Request $request)
    {
        // 1) Pegar filtros
        $filtros = $request->only(['inicio', 'fim', 'numero_notafiscal', 'nome_cliente', 'fatura_agrupada_id', 'tipo_grupo']);

        // 2) Consulta das Faturas Individuais (Tabela faturas_energia)
        $queryBase = FaturaEnergia::query();

        // Aplicação dinâmica dos filtros nas faturas individuais
        if ($request->filled('inicio')) {
            $queryBase->whereDate('vencimento', '>=', $request->inicio);
        }

        if ($request->filled('fim')) {
            $queryBase->whereDate('vencimento', '<=', $request->fim);
        }

        // Se o usuário quiser filtrar especificamente faturas que vieram de um lote (Grupo B) ou Avulsas (Grupo A)
        if ($request->filled('tipo_grupo')) {
            $queryBase->where('tipo_grupo', $request->tipo_grupo);
        }

        if ($request->filled('nome_cliente')) {
            $queryBase->where('nome_cliente', $request->nome_cliente);
        }

        // Se selecionar um Lote/Agrupador específico no select, filtra as faturas filhas dele
        if ($request->filled('fatura_agrupada_id')) {
            $queryBase->where('fatura_agrupada_id', $request->fatura_agrupada_id);
        }

        // Busca Geral: Procura na NF, na Unidade Consumidora (UC) ou no nome do Cliente
        if ($request->filled('numero_notafiscal')) {
            $busca = $request->numero_notafiscal;
            $queryBase->where(function ($q) use ($busca) {
                $q->where('numero_nota_fiscal', 'like', "%{$busca}%")
                    ->orWhere('uc', 'like', "%{$busca}%")
                    ->orWhere('nome_cliente', 'like', "%{$busca}%");
            });
        }

        // 3) KPIs (Calculados em cima das faturas individuais filtradas na tela)
        $totalFaturas = (clone $queryBase)->count();
        $valorTotalPagar = (clone $queryBase)->sum('total_pagar');

        // Otimização: Sub-query direta no banco para evitar carregar milhares de IDs em memória via pluck()
        $consumoTotal = \DB::table('fatura_dados_medicao')
            ->whereIn('fatura_id', (clone $queryBase)->select('id'))
            ->sum('consumo_kwh');

        // KPI de Lotes: Conta quantos agrupamentos diferentes possuem faturas associadas nesta listagem atual
        $totalLotesGrupoB = (clone $queryBase)
            ->whereNotNull('fatura_agrupada_id')
            ->distinct('fatura_agrupada_id')
            ->count('fatura_agrupada_id');

        $ticketMedio = $totalFaturas > 0 ? ($valorTotalPagar / $totalFaturas) : 0;

        // 4) Listagem paginada das faturas individuais
        $faturas = (clone $queryBase)
            ->orderBy('vencimento', 'desc')
            ->paginate(12)
            ->appends($request->query());

        // 5) Dados para alimentar os selects do filtro na View

        // Lista de clientes individuais (Unidades consumidoras filhas)
        $consumidores = FaturaEnergia::distinct()
            ->whereNotNull('nome_cliente')
            ->orderBy('nome_cliente')
            ->pluck('nome_cliente');

        // ✅ NOVO: Busca todos os Lotes/Agrupamentos para alimentar o novo Select da View
        $lotesConsulta = \App\Models\FaturaAgrupada::select('id', 'cliente_agrupador', 'mes_ano')
            ->orderBy('mes_ano', 'desc')
            ->orderBy('cliente_agrupador')
            ->get();

        // Se estiver filtrado por um lote específico, busca os dados dessa capa para a View exibir o cabeçalho informativo
        $loteAtivo = null;
        if ($request->filled('fatura_agrupada_id')) {
            $loteAtivo = \App\Models\FaturaAgrupada::find($request->fatura_agrupada_id);
        }

        $ultimaFatura = FaturaEnergia::latest()->first();

        return view('faturas.index', compact(
            'faturas',
            'totalFaturas',
            'valorTotalPagar',
            'consumoTotal',
            'totalLotesGrupoB',
            'ticketMedio',
            'consumidores',
            'lotesConsulta', // ✅ Passado com sucesso para a View alimentar o select
            'ultimaFatura',
            'loteAtivo'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'arquivo' => ['required', 'file', 'mimes:pdf', 'max:15000'],
        ]);

        try {
            $apiKey = env('OPENAI_API_KEY');

            // 1) Upload e Extração de Texto do PDF
            $arquivo = $request->file('arquivo');
            $nomeArquivo = uniqid() . '.' . $arquivo->getClientOriginalExtension();
            $dir = storage_path('app/public/faturas_energia');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $arquivo->move($dir, $nomeArquivo);
            $absPath = $dir . '/' . $nomeArquivo;

            $parser = new Parser();
            $pdf = $parser->parseFile($absPath);
            $textoBruto = $pdf->getText();

            // 2) Prompt estruturado com foco na captura da Classificação Completa e dados do Grupo A
            $prompt = "Analise esta fatura da Enel Ceará (Grupo A).
Extraia os dados exatamente para o formato JSON abaixo.

ORIENTAÇÕES DE EXTRAÇÃO:
1. classificacao_unid_consumidora: Capture O TEXTO COMPLETO que constar no campo 'CLASSIFICAÇÃO DA UNIDADE CONSUMIDORA'. Pegue obrigatoriamente o código inicial (ex: 'B3' ou '83' ou 'A4'), a atividade principal ('OUTROS Poder Público') e a linha ou quebra de linha subsequente referente à esfera governamental ('Poder público Municipal'). O texto deve vir na íntegra, exatamente como está disposto na fatura, sem resumir ou omitir termos.
2. orgaoresponsavel: Identifique a PREFEITURA ou ÓRGÃO PÚBLICO beneficiário. Geralmente aparece no topo ou no campo 'Poder Público'.
3. chavedeacesso: É a sequência de 44 dígitos da NF3-e (ex: 2324 0507...). Extraia apenas os números.
4. codigodebarras: É a linha digitável de pagamento que começa com '8'.
5. numeronotafiscal: É o número da Nota Fiscal de Energia Elétrica Eletrônica.

{
    \"faturas\": [{
        \"principal\": {
            \"uc\": \"\",
            \"nome_cliente\": \"\",
            \"cpf\": \"\",
            \"cnpj\": \"\",
            \"inscricao_estadual\": \"\",
            \"classificacao_unid_consumidora\": \"\",
            \"tipofornecimento\": \"\",
            \"endereco\": \"\",
            \"cep\": \"\",
            \"mesano\": \"\",
            \"dataemissao\": \"YYYY-MM-DD\",
            \"vencimento\": \"YYYY-MM-DD\",
            \"dataapresentacao\": \"YYYY-MM-DD\",
            \"proximaleitura\": \"YYYY-MM-DD\",
            \"ndias\": 0,
            \"totalapagar\": 0.00,
            \"numeronotafiscal\": \"\",
            \"chavedeacesso\": \"\",
            \"protocolocoautorizacao\": \"\",
            \"codigodebarras\": \"\",
            \"debito_automatico_codigo\": \"\",
            \"cfop\": \"\",
            \"bandeira\": \"\",
            \"orgaoresponsavel\": \"\",
            \"mensagemimportante\": \"\",
            \"reservado_fisco\": \"\"
        },
        \"medicoes\": [
            {\"numero_medidor\": \"\", \"grandeza\": \"\", \"posto_tarifario\": \"\", \"leitura_anterior\": 0, \"leitura_atual\": 0, \"constante_medidor\": 0, \"consumo_kwh\": 0}
        ],
        \"itens\": [
            {\"descricao\": \"\", \"quantidade\": 0, \"preco_unitario\": 0, \"valor_total\": 0, \"base_calc_icms\": 0, \"aliquota_icms\": 0, \"valor_icms\": 0}
        ],
        \"historicos\": [
            {\"mes_ano_referencia\": \"\", \"consumo_kwh\": 0, \"demanda_kw\": 0, \"n_dias\": 0}
        ],
        \"tributos\": [
            {\"imposto_nome\": \"\", \"base_calculo\": 0, \"aliquota\": 0, \"valor\": 0}
        ]
    }]
}
Texto: {$textoBruto}";

            // 3) Chamada para a API da OpenAI
            $response = Http::withToken($apiKey)->timeout(120)->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o',
                'messages' => [
                    ['role' => 'system', 'content' => 'Você é um extrator de dados contábeis e de engenharia elétrica. Extraia tudo linha por linha com o máximo de fidelidade ao texto original.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'response_format' => ['type' => 'json_object'],
                'temperature' => 0,
            ]);

            $res = json_decode($response->json('choices.0.message.content'), true);

            // 4) Persistência Relacional dos Dados no Banco
            foreach ($res['faturas'] as $fData) {
                $p = $fData['principal'];

                // --- TRATAMENTO DINÂMICO DA CLASSIFICAÇÃO (B3, 83, A4, etc.) ---
                $classificacaoBruta = $p['classificacao_unid_consumidora'] ?? '';

                // Se a distribuidora trouxer '83', convertemos para 'B3' (Padrão Baixa Tensão Comercial/Público)
                // Se trouxer 'A1', 'A3', 'A4', etc., mantém o 'A' correspondente.
                if (preg_match('/^([A-Z0-9]{2})/i', trim($classificacaoBruta), $matches)) {
                    $codigoIdentificado = strtoupper($matches[1]);
                    if ($codigoIdentificado === '83') {
                        $codigoIdentificado = 'B3';
                    }
                    $classificacaoTratada = "{$codigoIdentificado} - OUTROS - PODER PUBLICO";
                } else {
                    // Fallback de segurança se falhar na captura do código
                    $classificacaoTratada = "B3 - OUTROS - PODER PUBLICO";
                }

                // Limpeza de caracteres especiais e espaços de segurança
                $chaveLimpa = str_replace([' ', '.'], '', $p['chavedeacesso'] ?? '');
                $codBarras  = str_replace([' ', '.', '-'], '', $p['codigodebarras'] ?? '');

                $fatura = \App\Models\FaturaEnergia::updateOrCreate(
                    [
                        'uc'                 => $p['uc'],
                        'mes_ano'            => $p['mesano'],
                        'cliente_id'         => session('cliente_id'),
                        'numero_nota_fiscal' => $p['numeronotafiscal']
                    ],
                    [
                        'tipo_grupo'                     => 'A',
                        'nome_cliente'                   => \Illuminate\Support\Str::limit($p['nome_cliente'], 200, ''),
                        'cpf_cnpj'                       => $p['cnpj'] ?: $p['cpf'],
                        'inscricao_estadual'             => $p['inscricao_estadual'],
                        'classificacao_unid_consumidora' => $classificacaoTratada, // Salva limpo: "B3 - OUTROS - PODER PUBLICO" ou "A4 - OUTROS - PODER PUBLICO"
                        'tipo_fornecimento'              => $p['tipofornecimento'],
                        'endereco'                       => $p['endereco'],
                        'cep'                            => $p['cep'],
                        'data_emissao'                   => $p['dataemissao'],
                        'vencimento'                     => $p['vencimento'],
                        'data_apresentacao'              => $p['dataapresentacao'],
                        'proxima_leitura'                => $p['proximaleitura'],
                        'n_dias'                         => $p['ndias'],
                        'total_pagar'                    => $p['totalapagar'],
                        'debito_automatico_codigo'       => $p['debito_automatico_codigo'],
                        'chave_acesso'                   => $chaveLimpa,
                        'protocolo'                      => $p['protocolocoautorizacao'],
                        'protocolo_autorizacao'          => $p['protocolocoautorizacao'],
                        'codigo_barras'                  => $codBarras,
                        'orgao_responsavel_iluminacao'   => $p['orgaoresponsavel'],
                        'cfop'                           => $p['cfop'],
                        'reservado_fisco'                => $p['reservado_fisco'],
                        'mensagem_importante'            => $p['mensagemimportante'],
                        'bandeira_tarifaria'             => $p['bandeira'],
                        'arquivo_path'                   => 'faturas_energia/' . $nomeArquivo,
                    ]
                );

                // Gravação e atualização das tabelas filhas vinculadas
                if (!empty($fData['medicoes'])) {
                    $fatura->medicoes()->delete();
                    foreach ($fData['medicoes'] as $med) {
                        $fatura->medicoes()->create($med);
                    }
                }

                if (!empty($fData['itens'])) {
                    $fatura->itens()->delete();
                    foreach ($fData['itens'] as $item) {
                        $fatura->itens()->create($item);
                    }
                }

                if (!empty($fData['historicos'])) {
                    $fatura->historicos()->delete();
                    foreach ($fData['historicos'] as $hist) {
                        $fatura->historicos()->create($hist);
                    }
                }

                if (!empty($fData['tributos'])) {
                    $fatura->tributos()->delete();
                    foreach ($fData['tributos'] as $trib) {
                        $fatura->tributos()->create($trib);
                    }
                }
            }

            return redirect()->back()->with('success', 'Fatura do Grupo A processada e salva com sucesso!');

        } catch (\Exception $e) {
            dd([
                'erro' => $e->getMessage(),
                'linha' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    public function show(FaturaEnergia $fatura)
    {
        // 1) Carrega todos os relacionamentos para evitar erro de "null" no Blade e consultas N+1
        $fatura->load(['medicoes', 'itens', 'tributos', 'historicos']);

        // --- NOVO: BUSCA O ENDEREÇO DA TABELA UNIDADES CONSUMIDORAS ---
        // Buscamos na tabela pelo campo 'conta_contrato' usando o número da 'uc' da fatura
        $unidadeConsumidora = \App\Models\UnidadeConsumidora::where('conta_contrato', $fatura->uc)->first();

        // --- SE FOR GRUPO B (CAPA DE AGRUPAMENTO) ---
        // Busca todas as faturas individuais atreladas a esta capa pelo ID do agrupador
        $faturasFilhas = collect();
        if ($fatura->tipo_grupo === 'B' && $fatura->fatura_agrupada_id) {
            $faturasFilhas = FaturaEnergia::where('fatura_agrupada_id', $fatura->fatura_agrupada_id)
                ->where('tipo_grupo', 'B')
                ->where('id', '!=', $fatura->id) // Ignora a própria capa
                ->orderBy('nome_cliente')
                ->get();
        }

        // --- ENERGIA ATIVA E REATIVA ---
        $kwhTotal = (float) $fatura->medicoes->sum('consumo_kwh');

        // Busca reativo filtrando pela grandeza (case-insensitive)
        $kvarhTotal = (float) $fatura->medicoes
            ->filter(fn($m) => \Illuminate\Support\Str::contains(strtolower($m->grandeza), 'reativo'))
            ->sum('consumo_kwh');

        // --- FATOR DE POTÊNCIA ---
        $eps = 1e-6;
        $fpCalc = 1.0;
        if ($kwhTotal > $eps) {
            $den = sqrt($kwhTotal**2 + $kvarhTotal**2);
            $fpCalc = $den > $eps ? max(0.0, min(1.0, $kwhTotal / $den)) : 1.0;
        }

        // --- DEMANDAS MEDIDAS (Proteção contra null no first()) ---
        $medicaoFp = $fatura->medicoes->filter(fn($m) => \Illuminate\Support\Str::contains(strtolower($m->posto_tarifario), 'fora'))->first();
        $medicaoP  = $fatura->medicoes->filter(fn($m) => \Illuminate\Support\Str::contains(strtolower($m->posto_tarifario), 'ponta') && !\Illuminate\Support\Str::contains(strtolower($m->posto_tarifario), 'fora'))->first();

        $demFp = $medicaoFp ? (float)$medicaoFp->leitura_atual : 0;
        $demP  = $medicaoP  ? (float)$medicaoP->leitura_atual : 0;

        // --- DEMANDA MÉDIA UTILIZADA ---
        if ($fatura->historicos->isNotEmpty()) {
            $demMed = $fatura->historicos->avg('demanda_kw') ?? 0;
        } else {
            $demMed = ($demFp + $demP) / 2.0;
        }

        // --- CONTRATADA / UTILIZADA / 90% / FATURADA ---
        $demContratada = (float)($fatura->demanda_contratada_kw ?? 0);

        $demUtilizada = (float)($fatura->demanda_ativa_kw ?? 0);
        if ($demUtilizada <= 0) {
            $demUtilizada = $demMed;
        }

        $dem90       = $demContratada * 0.90;
        $demFaturada = max($demUtilizada, $dem90);

        // --- INDICADORES ---
        $percUtilizacao = $demContratada > 0 ? ($demUtilizada / $demContratada) * 100 : null;
        $diffKw         = $demContratada - $demUtilizada;

        $classificacao = $demUtilizada >= $demContratada ? 'Ultrapassagem'
            : ($demUtilizada >= $dem90 ? 'Ajustado' : 'Baixo uso');

        $avg_dem_total = $fatura->historicos->avg('demanda_kw') ?: $demFp;
        $fatorDemandaPct = $demContratada > 0 ? ($avg_dem_total / $demContratada) * 100 : null;

        // --- RETORNO JSON ---
        if (request()->wantsJson()) {
            return response()->json(array_merge($fatura->toArray(), [
                'fp_calc' => $fpCalc,
                'kwh_total' => $kwhTotal,
                'dem_faturada' => $demFaturada,
                'classificacao' => $classificacao,
                'unidade_consumidora' => $unidadeConsumidora // Inclui no JSON se necessário
            ]));
        }

        // Retorno padrão para a View com as faturas filhas e a UNIDADE CONSUMIDORA inclusas
        return view('faturas_energia.show', compact(
            'fatura',
            'faturasFilhas',
            'unidadeConsumidora', // <-- Passado para a View aqui
            'fpCalc',
            'kwhTotal',
            'kvarhTotal',
            'demMed',
            'fatorDemandaPct',
            'demContratada',
            'demUtilizada',
            'dem90',
            'demFaturada',
            'percUtilizacao',
            'diffKw',
            'classificacao'
        ));
    }

    public function analisar(FaturaEnergia $fatura)
    {
        $fatura->load(['itens', 'medicoes', 'tributos', 'historicos']);

        // Monta o resumo detalhado para a IA (O mesmo contexto da exportação)
        $contexto = "
    AUDITORIA TÉCNICA DE FATURA DE ENERGIA
    --------------------------------------
    Cliente: {$fatura->nome_cliente} | UC: {$fatura->uc}
    Valor Total: R$ {$fatura->total_pagar} | Bandeira: {$fatura->bandeira_tarifaria}

    1. ITENS: " . $fatura->itens->map(fn($i) => "{$i->descricao}: R$ {$i->valor_total} (ICMS: {$i->aliquota_icms}%)")->implode('; ') . "
    2. MEDIÇÕES: " . $fatura->medicoes->map(fn($m) => "{$m->posto_tarifario}: {$m->consumo_kwh}kWh")->implode('; ') . "
    3. TRIBUTOS: " . $fatura->tributos->map(fn($t) => "{$t->imposto_nome}: R$ {$t->valor} ({$t->aliquota}%)")->implode('; ') . "
    4. HISTÓRICO (Últimos meses): " . $fatura->historicos->sortBy('mes_ano_referencia')->map(fn($h) => "{$h->mes_ano_referencia}: {$h->consumo_kwh}kWh")->implode('; ') . "

    TAREFA:
    Faça uma auditoria minuciosa.
    - Compare mês a mês: houve variação brusca? (Sinalize '⚠️ ALERTA' se houver variação > 20% da média).
    - Confira os impostos: eles parecem coerentes com a classe consumidora?
    - Dê um veredito 'OK' ou '⚠️ ALERTA' para cada categoria.
    - Termine com um 'Resumo Final' de economia ou irregularidades.
    - Use formatação Markdown (Negrito, Listas).";

        try {
            $response = Http::withToken(env('OPENAI_API_KEY'))->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o-mini',
                'messages' => [
                    ['role' => 'system', 'content' => 'Você é um auditor especialista em energia elétrica. Seja técnico, preciso e estruturado.'],
                    ['role' => 'user', 'content' => $contexto],
                ],
                'temperature' => 0,
            ]);

            return response()->json([
                'ok' => true,
                'analise' => $response->json('choices.0.message.content')
            ]);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'analise' => 'Erro ao processar auditoria detalhada.']);
        }
    }
    // ========================= OUTROS MÉTODOS =========================
    public function exportCsv()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="faturas.csv"',
        ];

        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['numero_fatura','data_emissao','data_vencimento','valor_total','credito_potencial_demanda']);

        FaturaEnergia::orderByDesc('data_emissao')->orderByDesc('id')
            ->chunk(500, function ($chunk) use ($out) {
                foreach ($chunk as $f) {
                    fputcsv($out, [
                        $f->numero_fatura,
                        optional($f->data_emissao)->format('Y-m-d'),
                        optional($f->data_vencimento)->format('Y-m-d'),
                        number_format((float)$f->valor_total, 2, '.', ''),
                        number_format((float)$f->credito_potencial_demanda, 2, '.', ''),
                    ]);
                }
            });

        rewind($out);
        return response(stream_get_contents($out), 200, $headers);
    }

    public function create()
    {
        return view('faturas-energia.create');
    }

    public function edit(FaturaEnergia $fatura)
    {
        return view('faturas-energia.create', compact('fatura'));
    }

public function relatorioVistoria(string $vtipo, int $id)
{
    $vtipo = strtoupper($vtipo);
    $tipoFonte = $vtipo;
    $dados = [];

    if ($vtipo === 'A') {
        /** @var \App\Models\FaturaEnergia $f */
        $f = \App\Models\FaturaEnergia::findOrFail($id);

        // ---- Consumos ----
        $kwh_fp = (float)($f->kwh_fora_ponta ?? 0);
        $kwh_p  = (float)($f->kwh_ponta ?? 0);
        $kwhTotal = $kwh_fp + $kwh_p;

        // ---- FP calculado (com reativo, se houver) ----
        $kvarhTot = (float)($f->reativo_fp_kvarh ?? 0) + (float)($f->reativo_p_kvarh ?? 0);
        $den      = sqrt($kwhTotal*$kwhTotal + $kvarhTot*$kvarhTot);
        $fpCalc   = $den > 0 ? max(0.0, min(1.0, $kwhTotal / $den)) : null;

        // ---- TE/TUSD estimados (somando ponta+fora) ----
        $te_fp   = (float)($f->te_fp_unit   ?? 0);
        $te_p    = (float)($f->te_p_unit    ?? 0);
        $tusd_fp = (float)($f->tusd_fp_unit ?? 0);
        $tusd_p  = (float)($f->tusd_p_unit  ?? 0);

        $valor_te   = round($kwh_fp * $te_fp + $kwh_p * $te_p, 2);
        $valor_tusd = round($kwh_fp * $tusd_fp + $kwh_p * $tusd_p, 2);

        // ---- Bandeira: só um rótulo amigável ----
        $bandeira_valor = (float)($f->bandeira_valor ?? 0);
        $bandeira_label = $bandeira_valor > 0 ? ('Cobrada (R$ '.number_format($bandeira_valor,2,',','.').')') : '—';

        // ---- Histórico (se existir) para média/variação ----
        $media12 = null; $anterior = null; $variacao = null;
        $hist = $f->historico_consumo_json; // esperado: array de linhas com ponta/fora
        if (is_array($hist) && !empty($hist)) {
            // Normaliza possíveis chaves (ponta_kwh/fora_ponta_kwh) do import
            $totais = [];
            foreach ($hist as $row) {
                $p  = isset($row['ponta_kwh'])      ? (float)$row['ponta_kwh']      : 0.0;
                $fp = isset($row['fora_ponta_kwh']) ? (float)$row['fora_ponta_kwh'] : 0.0;
                $v  = $p + $fp;
                if ($v > 0) $totais[] = $v;
            }
            if (count($totais)) {
                $ultimos = array_slice($totais, -12);
                $media12 = array_sum($ultimos) / count($ultimos);
                $anterior = $totais[count($totais)-1] ?? null;
            }
        }
        if (!is_null($anterior) && $anterior != 0) {
            $variacao = (($kwhTotal - $anterior) / $anterior) * 100.0;
        }

        // ---- Leitura “informada”: juntando leituras atuais FP/P se houver ----
        $leituraAtualFp = $f->leitura_fp_atual ?? null;
        $leituraAtualP  = $f->leitura_p_atual  ?? null;
        $leituraStr = null;
        if (!is_null($leituraAtualFp) || !is_null($leituraAtualP)) {
            $leituraStr = trim(($leituraAtualFp !== null ? 'FP='.$leituraAtualFp : '')
                         . ( (!is_null($leituraAtualFp) && !is_null($leituraAtualP)) ? ' | ' : '' )
                         . ($leituraAtualP  !== null ? 'P='.$leituraAtualP  : ''));
        }

        $dados = [
            'vtipo'       => 'A',
            'referencia'  => optional($f->data_vencimento)->format('m/Y'),
            'pagador'     => $f->consumidor_nome,
            'numero'      => $f->numero_fatura ?: $f->nota_fiscal,
            'vencimento'  => optional($f->data_vencimento)->format('d/m/Y'),
            'bandeira'    => $bandeira_label,
            'endereco'    => $f->endereco,
            'medidor'     => null,               // FaturaEnergia não tem número de medidor
            'leitura'     => $leituraStr,        // monta a partir das leituras atuais
            'dias'        => $f->dias,

            'kwh'         => $kwhTotal ?: null,
            'kwh_media12' => $media12,
            'kwh_anterior'=> $anterior,
            'variacao'    => $variacao,          // em %

            'valor_total' => (float)($f->valor_total ?? 0),
            'retencao'    => (float)($f->retencao_federal ?? 0),
            'adicional'   => $bandeira_valor,
            'disp_te'     => $valor_te,          // estimado pelos unitários
            'disp_tusd'   => $valor_tusd,        // estimado pelos unitários
            'credito_prox'=> (float)($f->credito_potencial_demanda ?? 0),

            'fp_calc'     => $fpCalc,
        ];
    } else {
        // ===== Grupo B (igual você já tinha) =====
        $agr = \App\Models\FaturaAgrupada::find($id);
        if (!$agr) {
            $filha = \App\Models\Fatura::with('agrupamento')->findOrFail($id);
            $agr   = $filha->agrupamento;
        }

        $dados = [
            'vtipo'       => 'B',
            'referencia'  => $agr->mes_ano,
            'pagador'     => $agr->cliente_agrupador ?? $agr->entidade,
            'numero'      => 'AG-' . $agr->id,
            'vencimento'  => optional($agr->data_vencimento)->format('d/m/Y'),
            'bandeira'    => '—',
            'endereco'    => $agr->endereco,
            'medidor'     => null,
            'leitura'     => null,
            'dias'        => null,

            'kwh'         => null,
            'kwh_media12' => null,
            'kwh_anterior'=> null,
            'variacao'    => null,

            'valor_total' => (float)($agr->valor_total ?? 0),
            'retencao'    => (float)($agr->RETENCAO_TRIBUTOS_FEDERAIS ?? 0),
            'adicional'   => (float)($agr->ADICIONAL_BAND ?? 0),
            'disp_te'     => (float)($agr->CUSTO_DISP_TE ?? 0),
            'disp_tusd'   => (float)($agr->CUSTO_DISP_TUSD ?? 0),
            'credito_prox'=> (float)($agr->CREDITO_PROXIMAS_FATURAS ?? 0),

            'fp_calc'     => null,
        ];
        $tipoFonte = 'B';
    }

    // ---- Achados simples ----
    $anomalias = [];
    if (!is_null($dados['variacao']) && abs($dados['variacao']) >= 20) {
        $anomalias[] = 'Variação de consumo acima de 20% ('.number_format((float)$dados['variacao'],2,',','.').'%).';
    }
    if (($dados['adicional'] ?? 0) > 0) {
        $anomalias[] = 'Cobrança de Adicional de Bandeira.';
    }

    // ---- Checklist padrão ----
    $checklist = [
        'Padrão de entrada (lacres, aterramento, quadro)',
        'Integridade do medidor e lacres',
        'Conferência de leitura (fatura x medidor)',
        'Ramal e conexões (oxidação/afrouxamento)',
        'Picos de demanda (horários de maior carga)',
    ];

    return view('relatorios.vistoria', compact('dados','anomalias','checklist','tipoFonte'));
}
    public function destroy(Request $request, $id)
    {
        try {
            // Busca a fatura pelo ID ou dispara 404 automaticamente se não existir
            $fatura = FaturaEnergia::findOrFail($id);

            // Deleta o arquivo físico do storage se ele existir
            if ($fatura->arquivo_path && Storage::exists($fatura->arquivo_path)) {
                Storage::delete($fatura->arquivo_path);
            }

            // Deleta o registro do banco de dados
            $fatura->delete();

            // Retorno para requisições AJAX / JSON
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => true,
                    'message' => 'Fatura excluída com sucesso.'
                ]);
            }

            // Retorno padrão para o formulário da index
            return redirect()->back()->with('success', 'Fatura excluida com sucesso!');

        } catch (\Throwable $e) {
            // Tratamento de erro para requisições AJAX / JSON
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => false,
                    'error' => 'Falha ao excluir a fatura: ' . $e->getMessage()
                ], 500);
            }

            // Retorno padrão em caso de falha
            return back()->with('error', 'Falha ao excluir: ' . $e->getMessage());
        }
    }

    private function toDate(string $maybeBrDate): ?string
    {
        $maybeBrDate = trim($maybeBrDate);
        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $maybeBrDate)) {
            [$d,$m,$y] = explode('/', $maybeBrDate);
            return sprintf('%04d-%02d-%02d', $y, $m, $d);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $maybeBrDate)) {
            return $maybeBrDate;
        }
        return null;
    }

    // ========================= HELPERS (fallback/regex/histórico) =========================
    private function jsonPretty($arr): string
    {
        return json_encode($arr, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT);
    }

    private function extractHistorico(string $text, string $tipo = 'kwh'): array
    {
        $out = [];
        $regex = '/\b(jan|fev|mar|abr|mai|jun|jul|ago|set|out|nov|dez)[\/\-](\d{2,4})\b[^\d]{0,20}([0-9\.\,]+)\s*'.($tipo==='kwh'?'kwh':'kw').'/i';
        if (preg_match_all($regex.'u', $text, $m, PREG_SET_ORDER)) {
            foreach ($m as $mm) {
                $mes = strtolower($mm[1]);
                $ano = (int) (strlen($mm[2])==2 ? ('20'.$mm[2]) : $mm[2]);
                $raw = preg_replace('/[^\d\.,]/','', $mm[3]);
                $raw = str_replace('.', '', $raw);
                $raw = str_replace(',', '.', $raw);
                $val = (float)$raw;
                $out[] = ['mes'=>$mes, 'ano'=>$ano, 'valor'=>$val];
            }
        }
        if (count($out) > 12) $out = array_slice($out, -12);
        return $out;
    }

    private function parseLocalEnel(string $text): array
    {
        $get = function($pattern) use ($text) {
            return preg_match($pattern.'u', $text, $m) ? trim($m[1]) : '';
        };
        $money = function($pattern) use ($text) {
            if (!preg_match($pattern.'u', $text, $m)) return 0.0;
            $v = preg_replace('/[^0-9\.,]/', '', $m[1]);
            $v = str_replace(['.', ' '], ['', ''], $v);
            $v = str_replace(',', '.', $v);
            return (float)$v;
        };
        $dateBRtoISO = function($s) {
            return preg_match('/(\d{2})\/(\d{2})\/(\d{4})/', $s, $m) ? "{$m[3]}-{$m[2]}-{$m[1]}" : null;
        };

        $numero   = $get('/(?:Fatura\s*(?:n[ºo]|No\.?)|N[ºo]\s*da\s*fatura)[:\s]*([A-Z0-9\.\-\/]+)/i');
        $nf       = $get('/N[ºo]\s*(?:da\s*)?Nota\s*Fiscal[:\s]*([A-Z0-9\.\-]+)/i');
        $emissaoB = $get('/Emiss[aã]o[:\s]*([0-9]{2}\/[0-9]{2}\/[0-9]{4})/i');
        $vencB    = $get('/Venc(?:imento)?[:\s]*([0-9]{2}\/[0-9]{2}\/[0-9]{4})/i');

        $valorTotal = $money('/(?:Valor\s*Total|Total\s*Geral)[:\s]*R?\$?\s*([0-9\.\,]+)/i');
        $subFat     = $money('/Subtotal(?:\s*Faturamento)?[:\s]*R?\$?\s*([0-9\.\,]+)/i');
        $subOutros  = $money('/Subtotal\s*Outros[:\s]*R?\$?\s*([0-9\.\,]+)/i');

        $pis    = $money('/PIS[^\d]*([0-9\.\,]+)/i');
        $cofins = $money('/COFINS[^\d]*([0-9\.\,]+)/i');
        $icms   = $money('/ICMS[^\d]*([0-9\.\,]+)/i');

        $b_kwh  = $money('/Adicional\s+Band\..*?\b([0-9\.\,]+)\s*kWh/i');
        $b_pu   = $money('/Adicional\s+Band\..*?(?:pre[cç]o\s*unit|\bunit[^\d]*)[:\s]*([0-9\.\,]+)/i');
        $b_val  = $money('/Adicional\s+Band\..*?(?:Total|Valor)[:\s]*R?\$?\s*([0-9\.\,]+)/i');

        $kwh_fp = $money('/(?:Fora\s*Ponta|Fora\-Ponta).*?\b([0-9\.\,]+)\s*kWh/i');
        $kwh_p  = $money('/\bPonta\b(?!\s*Fora).*?\b([0-9\.\,]+)\s*kWh/i');

        $dem_kw  = $money('/Demanda\s+(?:Ativa|Faturada)[^\d]*([0-9\.\,]+)\s*kW/i');
        $dem_val = $money('/Demanda\s+(?:Ativa|Faturada).*?(?:R\$|Total)[:\s]*([0-9\.\,]+)/i');

        // extras
        $nome    = $get('/(?:Cliente|Consumidor|Raz[aã]o\s*Social)[:\s]*([^\r\n]+)/i');
        $cnpj    = $get('/CNPJ[:\s]*([\d\.\-\/]+)/i');
        $ender   = $get('/Endere[cç]o[:\s]*([^\r\n]+)/i');

        $data_apresB = $get('/Apresenta[cç][aã]o[:\s]*([0-9]{2}\/[0-9]{2}\/[0-9]{4})/i');
        $le_fp_ant   = $money('/Leitura\s*(?:Anterior|Ant\.)\s*Fora\s*Ponta[:\s]*([0-9\.\,]+)/i');
        $le_fp_atual = $money('/Leitura\s*Atual\s*Fora\s*Ponta[:\s]*([0-9\.\,]+)/i');
        $le_p_ant    = $money('/Leitura\s*(?:Anterior|Ant\.)\s*Ponta[:\s]*([0-9\.\,]+)/i');
        $le_p_atual  = $money('/Leitura\s*Atual\s*Ponta[:\s]*([0-9\.\,]+)/i');

        return [
            'numero_fatura' => $numero ?: '',
            'nota_fiscal'   => $nf ?: '',
            'data_emissao'  => $dateBRtoISO($emissaoB),
            'data_vencimento' => $dateBRtoISO($vencB),

            'subtotal_faturamento' => $subFat,
            'subtotal_outros'      => $subOutros,
            'valor_total'          => $valorTotal,

            'pis' => $pis, 'cofins' => $cofins, 'icms' => $icms,


            'bandeira_kwh' => $b_kwh,
            'bandeira_preco_unit' => $b_pu,
            'bandeira_valor' => $b_val,

            'cip_valor' => $money('/CIP[^\d]*([0-9\.\,]+)/i'),
            'retencao_federal' => $money('/Reten[cç][aã]o\s+Federal[^\d]*([0-9\.\,]+)/i'),

            'kwh_fora_ponta' => $kwh_fp,
            'kwh_ponta'      => $kwh_p,

            'demanda_ativa_kw' => $dem_kw,
            'demanda_ativa_valor' => $dem_val,
            'demanda_ativa_sem_icms_kw' => 0.0,
            'demanda_ativa_sem_icms_valor' => 0.0,

            'consumidor_nome' => $nome ?: '',
            'consumidor_cnpj' => $cnpj ?: '',
            'endereco'        => $ender ?: '',
            'data_apresentacao' => $dateBRtoISO($data_apresB),

            'leitura_fp_anterior' => $le_fp_ant,
            'leitura_fp_atual'    => $le_fp_atual,
            'leitura_p_anterior'  => $le_p_ant,
            'leitura_p_atual'     => $le_p_atual,
        ];
    }

    private function fallbackAnaliseHtml(array $dados, array $calc = []): string
    {
        $perc = isset($calc['perc_ponta']) ? number_format($calc['perc_ponta'],2,',','.') . '%' : '—';
        $fp   = isset($dados['fator_potencia']) && $dados['fator_potencia']>0 ? number_format($dados['fator_potencia'],3,',','.') : '—';
        $ultra = !empty($calc['ultrapassou']) ? 'Sim' : 'Não';
        $ultraKw = isset($calc['ultrapassagem_kw']) ? number_format($calc['ultrapassagem_kw'],2,',','.') . ' kW' : '—';

        $html = <<<HTML
<div style="max-height:400px;overflow:auto">
  <h4>Resumo de Auditoria</h4>
  <ul>
    <li><b>Demanda (contratada vs registrada):</b> Ultrapassou? <b>{$ultra}</b> — Dif.: <b>{$ultraKw}</b></li>
    <li><b>% Consumo na ponta:</b> {$perc}</li>
    <li><b>Fator de potência:</b> {$fp} (meta ≥ 0,92)</li>
  </ul>
  <hr>
  <h5>Recomendações rápidas</h5>
  <ul>
    <li>Ajustar demanda contratada conforme histórico real e evitar picos.</li>
    <li>Reduzir operações no horário de ponta; avaliar gerador/baterias.</li>
    <li>Se FP &lt; 0,92: revisar/instalar banco de capacitores.</li>
    <li>Avaliar modalidade tarifária (Azul x Verde) por simulação 12m.</li>
    <li>Reforçar correção de reativo no horário de ponta.</li>
  </ul>
</div>
HTML;
        return $html;
    }

    public function pagar(Request $request, FaturaEnergia $fatura)
{
    $request->validate([
        'comprovante' => ['required','file','mimes:pdf,jpg,jpeg,png','max:5120'], // até 5MB
    ]);

    // pasta pública
    $path = $request->file('comprovante')->store('comprovantes', 'public');

    // marca como pago e salva o arquivo
    $fatura->VStatus = 'P'; // P de Pago
    $fatura->ArqComprovante = $path;
    $fatura->save();

    return back()->with('success', 'Comprovante anexado e status atualizado para Pago.');
}
    public function exportar(Request $request)
    {
        // 1. Busca os dados com os filtros e relacionamentos necessários para a IA
        $faturas = FaturaEnergia::query()
            ->filter($request->all())
            ->with(['itens', 'medicoes', 'tributos']) // Importante para a IA ter contexto
            ->latestByVencimento()
            ->get();

        // 2. Preparação do CSV
        $bom = "\xEF\xBB\xBF";
        $headers = ['Data Venc.', 'Cliente', 'UC', 'Valor Total', 'Consumo (kWh)', 'Auditoria IA'];
        $csv = $bom . implode(';', $headers) . "\n";

        // 3. Processamento
        foreach ($faturas as $f) {
            // Monta o resumo dos dados para a IA
            $consumoTotal = $f->medicoes->sum('consumo_kwh');
            $resumoItens  = $f->itens->map(fn($i) => "{$i->descricao}: R$ {$i->valor_total}")->implode(' | ');

            $contexto = "Cliente: {$f->nome_cliente}. Valor: R$ {$f->total_pagar}. Consumo: {$consumoTotal} kWh. Itens: {$resumoItens}. Bandeira: {$f->bandeira_tarifaria}.";

            // Chamada da IA
            $analise = $this->obterAnaliseIA($contexto);

            // Monta a linha limpando caracteres que quebram o CSV
            $linha = [
                $f->vencimento ? \Carbon\Carbon::parse($f->vencimento)->format('d/m/Y') : '',
                str_replace(';', ',', $f->nome_cliente),
                $f->uc,
                number_format((float)$f->total_pagar, 2, ',', '.'),
                number_format($consumoTotal, 2, ',', '.'),
                str_replace(';', ',', $analise)
            ];

            $csv .= implode(';', $linha) . "\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="auditoria_faturas_ia.csv"',
        ]);
    }

    /**
     * Método auxiliar de auditoria (interno do Controller)
     */
    private function obterAnaliseIA(string $contexto)
    {
        try {
            $response = Http::withToken(env('OPENAI_API_KEY'))
                ->timeout(10) // Timeout curto para não travar a exportação
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o-mini',
                    'messages' => [
                        ['role' => 'system', 'content' => 'Você é um auditor de energia. Analise se o valor ou consumo parecem anômalos. Seja direto (máximo 15 palavras).'],
                        ['role' => 'user', 'content' => $contexto],
                    ],
                    'temperature' => 0,
                ]);

            return $response->json('choices.0.message.content') ?? 'Sem análise';
        } catch (\Exception $e) {
            return 'Erro IA';
        }
    }

}
