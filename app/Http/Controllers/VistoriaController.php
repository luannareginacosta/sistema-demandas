<?php

namespace App\Http\Controllers;

use App\Models\Vistoria;
use App\Models\VistoriaItem;
use App\Models\UnidadeConsumidora;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

class VistoriaController extends Controller
{
    /**
     * Listagem de vistorias com paginação
     */
    public function index()
    {
        // Carregamos as Unidades Consumidoras que possuem vistorias
        $unidades = UnidadeConsumidora::with(['vistorias.itens'])
            ->whereHas('vistorias')
            ->paginate(10);

        // O segredo é passar 'unidades' no compact
        return view('vistorias.index', compact('unidades'));
    }
    /**
     * Mostra o formulário para editar uma vistoria existente.
     */

    /**
     * Atualiza a vistoria no banco de dados.
     */
    public function update(Request $request, $id)
    {
        $vistoria = Vistoria::findOrFail($id);

        // Validação (mesma lógica do store)
        $request->validate([
            'medidor_identificado' => 'required|string',
            'leitura_coletada'     => 'required|numeric',
            'itens'                => 'required|array|min:1',
        ]);

        \DB::transaction(function () use ($request, $vistoria) {
            // 1. Atualiza os dados principais
            $vistoria->update([
                'imovel_status'         => $request->imovel_status,
                'medidor_identificado'  => $request->medidor_identificado,
                'leitura_coletada'      => $request->leitura_coletada,
                'entrada_conforme'      => $request->entrada_conforme,
                'aterramento_funcional' => $request->aterramento_funcional,
                'cabos_bom_estado'      => $request->cabos_bom_estado,
                'disjuntores_identificados' => $request->disjuntores_identificados,
                'protecoes_curto_choque'    => $request->protecoes_curto_choque,
                'observacoes_tecnicas'      => $request->observacoes_tecnicas,
            ]);

            // 2. Sincroniza os itens (Remover antigos e inserir novos é o jeito mais limpo)
            $vistoria->itens()->delete();
            foreach ($request->itens as $item) {
                $vistoria->itens()->create($item);
            }
        });

        return redirect()->route('vistoria.index')->with('success', 'Vistoria atualizada com sucesso!');
    }
    public function edit($id)
    {
        // Carregamos a vistoria com os itens (cargas) e a Unidade Consumidora vinculada
        // Usamos o 'faturas.historicos' para que o card de contexto no Blade funcione
        $vistoria = Vistoria::with(['itens', 'unidadeConsumidora.faturas.historicos'])
            ->findOrFail($id);

        // Definimos a variável $unidade para manter a compatibilidade com o Blade
        $unidade = $vistoria->unidadeConsumidora;

        return view('vistorias.create', compact('vistoria', 'unidade'));
    }
    /**
     * Formulário de criação vinculado a uma UC específica
     */
    public function create($ucId)
    {
        $unidade = UnidadeConsumidora::with(['faturas.historicos' => function($q) {
            // Ordena para pegar o histórico mais recente vinculado à fatura
            $q->orderBy('id', 'desc');
        }])->findOrFail($ucId);

        $ultimaFatura = $unidade->faturas->first();

        // Pegamos o consumo real do histórico vinculado a essa fatura
        $consumoReal = $ultimaFatura && $ultimaFatura->historicos->first()
            ? $ultimaFatura->historicos->first()->consumo_kwh
            : 0;

        return view('vistorias.create', compact('unidade', 'ultimaFatura', 'consumoReal'));
    }
    public function show($id)
    {
        // Carregamos a vistoria com a Unidade, os itens dela
        // e as faturas com os dados de medição técnica
        $vistoria = Vistoria::with([
            'unidadeConsumidora.faturas.medicoes',
            'itens'
        ])->findOrFail($id);

        return view('vistorias.show', compact('vistoria'));
    }

    public function imprimirLaudo($id)
    {
        $vistoria = Vistoria::with(['unidadeConsumidora', 'itens'])->findOrFail($id);

        // Você pode usar o stream para PDF ou apenas retornar a view para o window.print()
        return view('vistorias.laudo-impressao', compact('vistoria'));
    }
    /**
     * Gravação da Vistoria e Levantamento de Carga
     */
    public function store(Request $request)
    {
        // Adicionamos unidade_consumidora_id no request para passar na validação
        $request->merge(['unidade_consumidora_id' => $request->unidade_id]);

        $request->validate([
            'unidade_consumidora_id'    => 'required|exists:unidades_consumidoras,id',
            'data_vistoria'             => 'required|date',
            'responsavel'               => 'required|string|max:255',
            'medidor_identificado'      => 'required|string',
            'leitura_coletada'          => 'required|numeric',
            'itens'                     => 'required|array|min:1',
        ]);

        return DB::transaction(function () use ($request) {
            $pathMedidor = $request->hasFile('foto_medidor') ? $request->file('foto_medidor')->store('vistorias/medidores', 'public') : null;
            $pathFachada = $request->hasFile('foto_fachada') ? $request->file('foto_fachada')->store('vistorias/fachadas', 'public') : null;

            $vistoria = Vistoria::create([
                'unidade_consumidora_id'    => $request->unidade_consumidora_id,
                'usuario_id'                => auth()->id(),
                'data_vistoria'             => $request->data_vistoria,
                'responsavel'               => $request->responsavel,
                'imovel_status'             => $request->imovel_status,
                'medidor_identificado'      => $request->medidor_identificado,
                'leitura_coletada'          => $request->leitura_coletada,
                'entrada_conforme'          => $request->entrada_conforme,
                'aterramento_funcional'     => $request->aterramento_funcional,
                'cabos_bom_estado'          => $request->cabos_bom_estado,
                'disjuntores_identificados' => $request->disjuntores_identificados,
                'protecoes_curto_choque'    => $request->protecoes_curto_choque,
                'observacoes_tecnicas'      => $request->observacoes_tecnicas, // Importante para salvar o que a IA gerou
                'foto_medidor'              => $pathMedidor,
                'foto_fachada'              => $pathFachada,
            ]);

            foreach ($request->itens as $item) {
                $vistoria->itens()->create($item);
            }

            // Ajuste o nome da rota aqui conforme o seu arquivo de rotas
            return redirect()->route('vistoria.index')
                ->with('success', 'Vistoria registrada com sucesso!');
        });
    }
    public function gerarAnaliseIA(Request $request, $ucId)
    {
        try {
            // 1. Busca a Unidade com as faturas e o histórico de consumo vinculado
            $unidade = UnidadeConsumidora::with(['faturas.historicos' => function($q) {
                $q->orderBy('id', 'desc');
            }])->findOrFail($ucId);

            $ultimaFatura = $unidade->faturas->first();

            // Buscamos o consumo real faturado no histórico da fatura de referência
            $consumoFaturadoReal = 0;
            $mesReferencia = "N/A";

            if ($ultimaFatura && $ultimaFatura->historicos->first()) {
                $consumoFaturadoReal = (float)$ultimaFatura->historicos->first()->consumo_kwh;
                $mesReferencia = $ultimaFatura->mes_ano;
            }

            // 2. Processa o Levantamento de Cargas enviado pelo formulário
            $itensForm = $request->input('itens', []);
            $cargasDescricao = "";
            $consumoEstimadoTotal = 0;

            foreach ($itensForm as $item) {
                $watts = (float)($item['potencia_watts'] ?? 0);
                $qtd = (int)($item['quantidade'] ?? 0);
                $horas = (float)($item['horas_uso_dia'] ?? 0);
                $dias = 30; // Base mensal padrão para auditoria

                // Cálculo mensal: (W * Qtd * Horas * Dias) / 1000
                $consumoItem = ($watts * $qtd * $horas * $dias) / 1000;
                $consumoEstimadoTotal += $consumoItem;

                $cargasDescricao .= "- {$item['equipamento']} ({$item['local_sala']}): {$qtd} un, {$watts}W, {$horas}h/dia. (Est: " . number_format($consumoItem, 2) . " kWh/mês)\n";
            }

            // 3. Monta o Prompt Técnico de Auditoria
            $prompt = "Aja como um Engenheiro Auditor de Eficiência Energética para Gestão Pública.

        DADOS DA UNIDADE CONSUMIDORA:
        - Cliente: {$unidade->razao_social}
        - Documento: {$unidade->documento}
        - Endereço Fatura: " . ($ultimaFatura->endereco ?? 'N/A') . "
        - Medidor no Cadastro: {$unidade->Medidor}

        DADOS COLETADOS EM CAMPO:
        - Medidor lido pelo Fiscal: {$request->medidor_identificado}
        - Leitura Atual: {$request->leitura_coletada} kWh

        HISTÓRICO DE FATURAMENTO (ENEL):
        - Consumo Faturado (Referência {$mesReferencia}): " . number_format($consumoFaturadoReal, 2, ',', '.') . " kWh

        INVENTÁRIO DE CARGA LEVANTADO:
        {$cargasDescricao}
        TOTAL ESTIMADO DO INVENTÁRIO: " . number_format($consumoEstimadoTotal, 2, ',', '.') . " kWh/mês

        CHECKLIST DE SEGURANÇA:
        - Padrão de Entrada: {$request->entrada_conforme}
        - Aterramento: {$request->aterramento_funcional}
        - Fiação: {$request->cabos_bom_estado}
        - Disjuntores/Proteção: {$request->disjuntores_identificados}

        TAREFA: Gere um relatório de auditoria curto (máximo 12 linhas).
        1. Valide a conformidade do medidor (Sistema vs Campo).
        2. Analise se o Inventário de Carga justifica o faturamento da Enel (Diferença de " . number_format($consumoFaturadoReal - $consumoEstimadoTotal, 2) . " kWh).
        3. Aponte indícios de irregularidades, desperdício ou erro de faturamento.
        4. Recomende uma ação técnica corretiva.";

            // 4. Chamada para a API
            $response = Http::withToken(env('OPENAI_API_KEY'))
                ->timeout(60)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o',
                    'messages' => [
                        ['role' => 'system', 'content' => 'Você é um auditor especializado em redução de custos de energia e combate a perdas.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0.4,
                ]);

            if ($response->failed()) {
                return response()->json(['analise' => 'Erro na API da IA: ' . $response->status()], 500);
            }

            $resultado = $response->json()['choices'][0]['message']['content'];

            return response()->json(['analise' => $resultado]);

        } catch (\Exception $e) {
            \Log::error("Erro GerarAnaliseIA: " . $e->getMessage());
            return response()->json(['analise' => 'Erro interno: ' . $e->getMessage()], 500);
        }
    }

    public function imprimirRelatorio($id)
    {
        $vistoria = Vistoria::with(['unidadeConsumidora.faturas', 'itens'])->findOrFail($id);

        $ultimaFatura = $vistoria->unidadeConsumidora->faturas()->latest()->first();

        // Cálculo de Alertas (Sem salvar no banco)
        $consumoEstimado = $vistoria->itens->sum(fn($i) =>
            ($i->potencia_watts * $i->quantidade * $i->horas_uso_dia * $i->dias_uso_mes) / 1000
        );

        // Alerta de Medidor Divergente
        $medidorDivergente = ($ultimaFatura && $vistoria->medidor_identificado != $ultimaFatura->numero_nota_fiscal);

        $pdf = PDF::loadView('vistorias.pdf-relatorio', compact(
            'vistoria',
            'consumoEstimado',
            'ultimaFatura',
            'medidorDivergente'
        ))->setPaper('a4', 'portrait');

        return $pdf->stream("Relatorio_Vistoria_UC_{$vistoria->unidade_consumidora_id}.pdf");
    }

    /**
     * Eliminar Vistoria
     */
    public function destroy($id)
    {
        $vistoria = Vistoria::findOrFail($id);

        // Limpeza de ficheiros
        if($vistoria->foto_medidor) Storage::disk('public')->delete($vistoria->foto_medidor);
        if($vistoria->foto_fachada) Storage::disk('public')->delete($vistoria->foto_fachada);

        $vistoria->delete();

        return redirect()->route('vistorias.index')->with('success', 'Vistoria eliminada.');
    }
}
