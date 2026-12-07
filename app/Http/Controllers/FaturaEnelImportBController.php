<?php

namespace App\Http\Controllers;

use App\Models\FaturaEnergia;
use App\Models\FaturaAgrupada;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

class FaturaEnelImportBController extends Controller
{
    /**
     * Rota unificada: Identifica se o PDF é um lote ou uma fatura individual.
     */
    public function processarUpload(Request $request)
    {
        $request->validate(['arquivo' => 'required|mimes:pdf|max:25000']);

        if ($this->eAgrupado($request->file('arquivo'))) {
            return $this->uploadAgrupadaB_IA($request);
        }

        // Se for individual (Grupo A), manda para o Controller A
        return (new FaturaEnelImportAController())->store($request);
    }

    /**
     * Processa o Lote Agrupado (Grupo B) usando a IA página por página
     */
    /**
     * Processa o Lote Agrupado (Grupo B) usando a IA página por página
     * Mantém a compatibilidade com a rota existente.
     */
    public function uploadAgrupadaB_IA(Request $request)
    {
        set_time_limit(0); // Essencial para lotes grandes

        $arquivo = $request->file('arquivo');
        $nomeLote = uniqid('lote_b_') . '.pdf';

        // Armazena no disco 'public' (configurado via config/filesystems.php)
        $pathLote = $arquivo->storeAs('faturas_agrupadas', $nomeLote, 'public');
        $fullPath = storage_path('app/public/' . $pathLote);

        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($fullPath);
            $paginas = $pdf->getPages();

            // 1. Extração dos dados da Capa/Resumo (Página 2 -> Índice 1)
            $textoCapa = $paginas[1]->getText();

            // Usamos o método parseCapaDinamica que já ajustamos para priorizar a IA
            $dadosPai = $this->parseCapaDinamica($textoCapa);

            // Cria o registro da Fatura Agrupada (Pai)
            $agrupador = FaturaAgrupada::create(array_merge($dadosPai, [
                'arquivo' => $pathLote,
                'cliente_id' => session('cliente_id')
            ]));

            $sucessos = 0;

            // 2. Loop pelas faturas filhas (A partir da Página 3 -> Índice 2 do array)
            for ($i = 2; $i < count($paginas); $i++) {
                try {
                    $textoFilha = $paginas[$i]->getText();

                    if (empty(trim($textoFilha))) continue;

                    // [FILTRO] Garante que é uma fatura antes de gastar crédito de IA
                    if (!str_contains($textoFilha, 'NOTA FISCAL') && !str_contains($textoFilha, 'SÉRIE')) {
                        continue;
                    }

                    // Chama a IA para processar a página
                    $resultadoIA = $this->chamarIA_IA($textoFilha);

                    if ($resultadoIA) {
                        // Construção inteligente do caminho (Arquivo pai + página específica)
                        $numeroPaginaReal = $i + 1;
                        $referenciaCaminho = $pathLote . "#page=" . $numeroPaginaReal;

                        // Salva no banco vinculando ao agrupador e ao path com âncora
                        $salvou = $this->salvarFaturaIndividual($resultadoIA, $agrupador->id, $referenciaCaminho);
                        if ($salvou) {
                            $sucessos++;
                        }
                    }
                } catch (\Exception $e) {
                    \Log::warning("Erro ao processar página {$i} do lote {$nomeLote}: " . $e->getMessage());
                    continue; // Pula esta página e tenta a próxima, mantendo o processo vivo
                }
            }

            return back()->with('success', "Lote processado! {$sucessos} faturas individuais extraídas com sucesso.");

        } catch (\Exception $e) {
            \Log::critical("Falha fatal no processamento do lote {$nomeLote}: " . $e->getMessage());
            return back()->with('error', 'Ocorreu um erro crítico ao processar o PDF. Verifique se o arquivo é válido.');
        }
    }

    /**
     * Recebe o JSON da IA e faz a inserção segura na BD (Fatura + Relacionados)
     */
    public function salvarFaturaIndividual($resIA, $agrupadorId, $pathFilha)
    {
        if (empty($resIA['faturas'])) return false;

        $inseriuAlguma = false;

        foreach ($resIA['faturas'] as $fData) {
            $p = $fData['principal'] ?? [];
            if (empty($p['uc'])) continue;

            // --- TRATAMENTO DE CLASSIFICAÇÃO ---
            $classif = $p['classificacao_unid_consumidora'] ?? '';
            $codigo = (preg_match('/^([A-Z0-9]{2})/i', trim($classif), $m)) ? strtoupper($m[1]) : 'B3';
            if ($codigo === '83') $codigo = 'B3';
            $classificacaoTratada = "{$codigo} - OUTROS - PODER PUBLICO";

            // Criação ou Atualização
            $fatura = FaturaEnergia::create([
                'fatura_agrupada_id'             => $agrupadorId,
                'cliente_id'                     => session('cliente_id'),
                'tipo_grupo'                     => 'B',
                'uc'                             => $p['uc'],
                'nome_cliente'                   => $p['nome_cliente'] ?? null,
                'total_pagar'                    => $p['totalapagar'] ?? 0,
                'mes_ano'                        => $p['mesano'] ?? null,
                'vencimento'                     => $p['vencimento'] ?? null,
                'numero_nota_fiscal'             => $p['numeronotafiscal'] ?? null,
                'arquivo_path'                   => $pathFilha,
                'bandeira_tarifaria'             => $p['bandeira'] ?? null,
                'endereco'                       => $p['endereco'] ?? null,
                'cpf_cnpj'                       => $p['cnpj'] ?? $p['cpf'] ?? null,
                'data_emissao'                   => $p['dataemissao'] ?? null,
                // Novos campos do seu padrão:
                'inscricao_estadual'             => $p['inscricao_estadual'] ?? null,
                'classificacao_unid_consumidora' => $classificacaoTratada,
                'tipo_fornecimento'              => $p['tipofornecimento'] ?? null,
                'cep'                            => $p['cep'] ?? null,
                'data_apresentacao'              => $p['dataapresentacao'] ?? null,
                'proxima_leitura'                => $p['proximaleitura'] ?? null,
                'n_dias'                         => $p['ndias'] ?? 0,
                'chave_acesso'                   => str_replace([' ', '.'], '', $p['chavedeacesso'] ?? ''),
                'codigo_barras'                  => str_replace([' ', '.', '-'], '', $p['codigodebarras'] ?? ''),
                'orgao_responsavel_iluminacao'   => $p['orgaoresponsavel'] ?? null,
            ]);

            // Gravação das relações (medicoes, itens, tributos, historicos)
            foreach (['medicoes', 'itens', 'tributos', 'historicos'] as $relacao) {
                if (!empty($fData[$relacao]) && is_array($fData[$relacao])) {
                    foreach ($fData[$relacao] as $dados) {
                        $fatura->{$relacao}()->create($dados);
                    }
                }
            }
            $inseriuAlguma = true;
        }
        return $inseriuAlguma;
    }
    /**
     * Faz a chamada HTTP à API da OpenAI e força o retorno como Array Associativo
     */
    public function chamarIA_IA($texto)
    {
        $prompt = "Analise esta página de fatura da Enel Ceará. Extraia os dados para o formato JSON abaixo.

    ORIENTAÇÕES:
    1. classificacao_unid_consumidora: Capture o texto completo do campo. Se for '83', considere 'B3'.
    2. orgaoresponsavel: Identifique a Prefeitura ou Órgão Público.
    3. chavedeacesso: Extraia os 44 dígitos apenas números.
    4. codigodebarras: Linha digitável (apenas números).

    JSON ESPERADO:
    {
        \"faturas\": [{
            \"principal\": {
                \"uc\": \"\", \"nome_cliente\": \"\", \"cpf\": \"\", \"cnpj\": \"\", \"inscricao_estadual\": \"\",
                \"classificacao_unid_consumidora\": \"\", \"tipofornecimento\": \"\", \"endereco\": \"\", \"cep\": \"\",
                \"mesano\": \"\", \"dataemissao\": \"YYYY-MM-DD\", \"vencimento\": \"YYYY-MM-DD\",
                \"dataapresentacao\": \"YYYY-MM-DD\", \"proximaleitura\": \"YYYY-MM-DD\", \"ndias\": 0,
                \"totalapagar\": 0.00, \"numeronotafiscal\": \"\", \"chavedeacesso\": \"\",
                \"protocolocoautorizacao\": \"\", \"codigodebarras\": \"\", \"debito_automatico_codigo\": \"\",
                \"cfop\": \"\", \"bandeira\": \"\", \"orgaoresponsavel\": \"\", \"mensagemimportante\": \"\",
                \"reservado_fisco\": \"\"
            },
            \"medicoes\": [{\"numero_medidor\": \"\", \"grandeza\": \"\", \"posto_tarifario\": \"\", \"leitura_anterior\": 0, \"leitura_atual\": 0, \"constante_medidor\": 0, \"consumo_kwh\": 0}],
            \"itens\": [{\"descricao\": \"\", \"quantidade\": 0, \"preco_unitario\": 0, \"valor_total\": 0, \"base_calc_icms\": 0, \"aliquota_icms\": 0, \"valor_icms\": 0}],
            \"historicos\": [{\"mes_ano_referencia\": \"\", \"consumo_kwh\": 0, \"demanda_kw\": 0, \"n_dias\": 0}],
            \"tributos\": [{\"imposto_nome\": \"\", \"base_calculo\": 0, \"aliquota\": 0, \"valor\": 0}]
        }]
    }
    Texto: " . $texto;

        try {
            $response = Http::withToken(env('OPENAI_API_KEY'))
                ->timeout(120)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o',
                    'messages' => [
                        ['role' => 'system', 'content' => 'Você é um extrator de dados de faturas Enel.'],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'response_format' => ['type' => 'json_object'],
                    'temperature' => 0,
                ]);

            return $response->successful() ? json_decode($response->json('choices.0.message.content'), true) : null;
        } catch (\Exception $e) {
            \Log::error("Erro IA Lote B: " . $e->getMessage());
            return null;
        }
    }



    /**
     * Verifica se o arquivo enviado tem mais de 3 páginas (padrão de lote)
     */
    public function eAgrupado($file) {
        $parser = new Parser();
        $pdf = $parser->parseFile($file->getPathname());
        return count($pdf->getPages()) > 3;
    }

    /**
     * Captura os dados da capa por Regex para popular a tabela FaturaAgrupada
     */
    public function parseCapaDinamica($texto) {
        // 1. Tenta extrair via IA (novo comportamento)
        $dadosIA = $this->extrairDadosCapaComIA($texto);

        // 2. Se a IA funcionar e retornar os campos, usa eles
        if ($dadosIA && !empty($dadosIA['mes_ano'])) {
            return $dadosIA;
        }

        // 3. Caso contrário, mantém o seu Regex original como plano de segurança
        preg_match('/08888[01]41700[12]/i', $texto, $codAgrupado);

        return [
            'cliente_agrupador' => $this->matchRegex($texto, '/DESTINATÁRIO\s*\n([^\n]+)/i') ?? 'MUNICIPIO DE ABAIARA',
            'valor_total'       => (float) preg_replace('/[^0-9\.]/', '', str_replace(',', '.', $this->matchRegex($texto, '/TOTAL A PAGAR.*?([\d\.,]+)/i'))),
            'mes_ano'           => $this->matchRegex($texto, '/\d{2}\/\d{4}/') ?? '04/2026',
            'codigo_agrupado'   => $codAgrupado[0] ?? null,
            'TAXA_ADM_CIP'      => (float) preg_replace('/[^0-9\.]/', '', str_replace(',', '.', $this->matchRegex($texto, '/Taxa Adm De Cip.*?([\d\.,]+)/i'))),
            'ENERGIA_ATIVA_TUSD'=> (float) preg_replace('/[^0-9\.]/', '', str_replace(',', '.', $this->matchRegex($texto, '/Energia Ativa Fornecida TUSD.*?([\d\.,]+)/i'))),
            'ENERGIA_ATIVA_TE'  => (float) preg_replace('/[^0-9\.]/', '', str_replace(',', '.', $this->matchRegex($texto, '/Energia Ativa Fomecida TE.*?([\d\.,]+)/i'))),
        ];
    }

    public function extrairDadosCapaComIA($texto)
    {
        try {
            $prompt = "Extraia os dados da fatura agrupada. Retorne APENAS JSON. Campos: "
                . "cliente_agrupador, valor_total (float), mes_ano (formato MM/AAAA), codigo_agrupado, "
                . "TAXA_ADM_CIP (float), ENERGIA_ATIVA_TUSD (float), ENERGIA_ATIVA_TE (float). "
                . "Texto da capa: " . $texto;

            $response = Http::withToken(env('OPENAI_API_KEY'))
                ->timeout(60)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o',
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                    'response_format' => ['type' => 'json_object'],
                ]);

            return $response->successful() ? json_decode($response->json('choices.0.message.content'), true) : null;
        } catch (\Exception $e) {
            \Log::error("Erro IA na Capa: " . $e->getMessage());
            return null;
        }
    }
    public function matchRegex($t, $r) {
        preg_match($r, $t, $m);
        return $m[1] ?? null;
    }
}
