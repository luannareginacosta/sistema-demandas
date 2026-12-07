<?php

namespace App\Http\Controllers;

use App\Models\Agente;
use App\Models\ArquivoProjeto;
use App\Models\Concedente;
use App\Models\Contrato;
use App\Models\Convenio;
use App\Models\Demanda;
use App\Models\Medicao;
use Illuminate\Http\Request;
use App\Models\Obra;
use App\Models\Municipio;
use App\Models\Secretaria;
use App\Models\TipoObra;
use App\Models\FonteRecurso;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ObrasExport;

class RelatorioController extends Controller
{
    public function index()
    {
        return view('relatorios.index');
    }

    public function fichaIndividualMedicao($id)
    {
        $medicao = \App\Models\Medicao::with([
            'obra.secretaria',
            'contrato.empresa',
            'pagamentos',
            'itens', // ✅ Carrega os itens da planilha de medição
            'arquivos'
        ])->findOrFail($id);

        $municipio = \App\Models\Municipio::first();

        // Cálculos financeiros
        $valorMedido = (float)$medicao->valor_medicao;
        $valorPago = (float)$medicao->pagamentos->sum('valor_pago');
        $saldoAPagar = $valorMedido - $valorPago;

        return view('relatorios.medicao_individual', compact(
            'medicao', 'municipio', 'valorMedido', 'valorPago', 'saldoAPagar'
        ));
    }

    public function relatorioGeral(Request $request)
    {
        // 1. Definição das colunas disponíveis (Adicionado 'vprojeto')
        $colunasDisponiveis = [
            'objeto' => 'Objeto',
            'secretaria' => 'Secretaria',
            'vprojeto' => 'Tipo (Proj/Obra)', // Nova coluna
            'empresa' => 'Empresa',
            'vencimento' => 'Vencimento',
            'vigencia' => 'Vigência',
            'valor_contrato' => 'V. Contratado',
            'valor_medido' => 'V. Medido',
            'valor_pago' => 'V. Pago',
            'saldo' => 'Saldo a Pagar',
            'situacao' => 'Situação'
        ];

        $colunasSelecionadas = $request->input('colunas', array_keys($colunasDisponiveis));

        // 2. Filtros
        $q = trim((string)$request->q);
        $situacaoFilter = $request->situacao;
        $tipoObraFilter = $request->tipo_obra_id;
        $fonteFilter = $request->fonte_recurso_id;
        $secretariaFilter = $request->secretaria_id;

        // Ajuste aqui: Garantir que pegue o nome correto do campo vindo do form (v_projeto)
        $projetoFilter = $request->input('v_projeto');

        $documentoFilter = $request->filtro_documento;

        $query = Obra::with([
            'tipoObra', 'fonteRecurso', 'secretaria',
            'contratos.empresaParticipante.agente',
            'medicoes.pagamentos'
        ]);

        if ($q !== '') {
            $query->where(function ($query) use ($q) {
                $query->where('objeto', 'like', "%{$q}%")
                    ->orWhereHas('secretaria', fn($qq) => $qq->where('nome', 'like', "%{$q}%"));
            });
        }

        if ($situacaoFilter) $query->where('situacao', $situacaoFilter);
        if ($tipoObraFilter) $query->where('tipo_obra_id', $tipoObraFilter);
        if ($secretariaFilter) $query->where('secretaria_id', $secretariaFilter);
        if ($fonteFilter) $query->where('fonte_recurso_id', $fonteFilter);

        // Aplicação do Filtro de Projeto/Obra
        if ($projetoFilter) {
            $query->where('VProjeto', $projetoFilter);
        }

        if ($documentoFilter === 'com_convenio') {
            $query->whereNotNull('convenio_id');
        } elseif ($documentoFilter === 'com_licitacao') {
            $query->whereNotNull('licitacao_id');
        } elseif ($documentoFilter === 'completo') {
            $query->whereNotNull('convenio_id')->whereNotNull('licitacao_id');
        }

        $obras = $query->get();
        $municipio = Municipio::first();

        // 3. Processamento dos Dados
        $dadosFormatados = $obras->map(function ($o) {
            $vContrato = (float)($o->valor_contrato ?? 0);
            $vMedido = (float)$o->medicoes->sum('valor_medicao');
            $vPago = (float)$o->medicoes->flatMap->pagamentos->sum('valor_pago');

            $contrato = $o->contratos->first();
            $dataFim = $contrato->data_fim ?? $o->data_fim;

            return (object)[
                'raw' => $o,
                'empresa' => $contrato->empresa->nome ?? 'Sem Contrato',
                'tipo_label' => $o->VProjeto === 'S' ? 'Projeto' : 'Obra', // Label formatada
                'valor_medido' => $vMedido,
                'perc_medido' => $vContrato > 0 ? ($vMedido / $vContrato) * 100 : 0,
                'valor_a_medir' => $vContrato - $vMedido,
                'perc_a_medir' => $vContrato > 0 ? (($vContrato - $vMedido) / $vContrato) * 100 : 0,
                'valor_pago' => $vPago,
                'valor_a_pagar' => $vMedido - $vPago,
                'data_final' => $dataFim,
                'vigencia' => $dataFim ? (int)now()->diffInDays($dataFim, false) : 0,
            ];
        });

        // 4. Lógica de Exportação (Ajustada para incluir vprojeto)
        if ($request->acao == 'excel') {
            $headers = [];
            foreach ($colunasSelecionadas as $c) {
                $headers[$c] = $colunasDisponiveis[$c];
            }

            $dadosExcel = $dadosFormatados->map(function ($d) use ($colunasSelecionadas) {
                $linha = [];
                if (in_array('objeto', $colunasSelecionadas)) $linha['objeto'] = $d->raw->objeto;
                if (in_array('secretaria', $colunasSelecionadas)) $linha['secretaria'] = $d->raw->secretaria->nome ?? '—';
                if (in_array('vprojeto', $colunasSelecionadas)) $linha['vprojeto'] = $d->tipo_label; // Adicionado
                if (in_array('empresa', $colunasSelecionadas)) $linha['empresa'] = $d->empresa;
                if (in_array('valor_contrato', $colunasSelecionadas)) $linha['valor_contrato'] = $d->raw->valor_contrato;
                if (in_array('valor_medido', $colunasSelecionadas)) $linha['valor_medido'] = $d->valor_medido;
                if (in_array('valor_pago', $colunasSelecionadas)) $linha['valor_pago'] = $d->valor_pago;
                if (in_array('saldo', $colunasSelecionadas)) $linha['saldo'] = $d->valor_a_pagar;
                if (in_array('situacao', $colunasSelecionadas)) $linha['situacao'] = $d->raw->situacao;

                return (object)$linha;
            });

            return Excel::download(new ObrasExport($dadosExcel, $headers), 'relatorio_obras.xlsx');
        }

        return view('relatorios.geral_obras', [
            'dadosFormatados' => $dadosFormatados,
            'obras' => $obras,
            'municipio' => $municipio,
            'secretarias' => Secretaria::all(),
            'tipos' => TipoObra::all(),
            'fontes' => FonteRecurso::all(),
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
            'q' => $q
        ]);
    }

    public function relatorioLicitacoes(Request $request)
    {
        // 1. Colunas disponíveis para o usuário escolher
        $colunasDisponiveis = [
            'numero' => 'Nº Licitação',
            'objeto' => 'Objeto',
            'modalidade' => 'Modalidade',
            'data_abertura' => 'Data Abertura',
            'valor_estimado' => 'V. Estimado',
            'valor_homologado' => 'V. Homologado',
            'economia' => 'Economia (R$)',
            'situacao' => 'Status Processo'
        ];

        $colunasSelecionadas = $request->input('colunas', array_keys($colunasDisponiveis));

        // 2. Filtros
        $q = trim((string)$request->q);
        $secretariaFilter = $request->secretaria_id;

        $query = Obra::whereNotNull('licitacao_id')->with(['secretaria', 'licitacao']);

        if ($q !== '') {
            $query->whereHas('licitacao', function ($query) use ($q) {
                $query->where('numero', 'like', "%{$q}%")
                    ->orWhere('objeto', 'like', "%{$q}%");
            });
        }
        if ($secretariaFilter) $query->where('secretaria_id', $secretariaFilter);

        $obras = $query->get();
        $municipio = Municipio::first();

        // 3. Processamento dos Dados
        $dadosFormatados = $obras->map(function ($o) {
            $lic = $o->licitacao;
            $vEstimado = (float)($lic->valor_estimado ?? 0);
            $vHomologado = (float)($lic->valor_homologado ?? 0);

            return (object)[
                'raw' => $o,
                'numero' => $lic->numero ?? '—',
                'modalidade' => $lic->modalidade ?? '—',
                'data_abertura' => $lic->data_abertura,
                'valor_estimado' => $vEstimado,
                'valor_homologado' => $vHomologado,
                'economia' => $vEstimado - $vHomologado,
                'situacao_lic' => $lic->situacao ?? 'Em Andamento',
            ];
        });

        // 4. Exportação Excel
        if ($request->acao == 'excel') {
            $headers = [];
            foreach ($colunasSelecionadas as $c) {
                $headers[$c] = $colunasDisponiveis[$c];
            }

            $dadosExcel = $dadosFormatados->map(function ($d) use ($colunasSelecionadas) {
                $linha = [];
                if (in_array('numero', $colunasSelecionadas)) $linha['numero'] = $d->numero;
                if (in_array('objeto', $colunasSelecionadas)) $linha['objeto'] = $d->raw->objeto;
                if (in_array('valor_homologado', $colunasSelecionadas)) $linha['valor_homologado'] = $d->valor_homologado;
                return (object)$linha;
            });

            return Excel::download(new ObrasExport($dadosExcel, $headers), 'relatorio_licitacoes.xlsx');
        }

        return view('relatorios.licitacoes', [
            'dadosFormatados' => $dadosFormatados,
            'municipio' => $municipio,
            'secretarias' => Secretaria::all(),
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
        ]);
    }
    public function relatorioConvenios(Request $request)
    {
        // 1. Definição das colunas disponíveis (Idêntico ao que aparece no checkbox da View)
        $colunasDisponiveis = [
            'numero' => 'Nº Convênio',
            'numero_complementar' => 'Nº Complementar',
            'objeto_convenio' => 'Objeto Convênio',
            'obra_vinculada' => 'Obra Vinculada',
            'numero_contrato' => 'Nº Contrato',
            'vigencia_contrato' => 'Vigência Contrato',
            'concedente' => 'Concedente',
            'valor_repasse' => 'V. Repasse',
            'contrapartida' => 'Contrapartida',
            'valor_global' => 'V. Global',
            'entradas_financeiro' => 'Entradas R$',
            'valor_pago_financeiro' => 'Valor Pago R$',
            'saldo_em_conta' => 'Saldo em Conta R$',
            'valor_medido' => 'V. Medido (Obras)',
            'saldo_convenio' => 'Saldo Convênio',
            'vigencia' => 'Vigência Conv.',
            'situacao' => 'Situação'
        ];

        $colunasSelecionadas = $request->input('colunas', array_keys($colunasDisponiveis));

        // 2. Captura de Filtros
        $q = trim((string)$request->q);
        $esfera = $request->esfera;
        $concedenteId = $request->concedente_id;
        $situacao = $request->situacao;

        // 3. Query com as relações necessárias
        $query = Convenio::with([
            'concedente',
            'numeracoes',
            'financeiro',
            'obras.licitacao.contratos',
            'obras.medicoes'
        ]);

        if ($q !== '') {
            $query->where(function ($query) use ($q) {
                $query->where('numero', 'like', "%{$q}%")
                    ->orWhere('objeto_resumido', 'like', "%{$q}%");
            });
        }

        if ($esfera) {
            $query->whereHas('concedente', function($qr) use ($esfera) {
                $qr->where('esfera', $esfera);
            });
        }

        if ($concedenteId) {
            $query->where('concedente_id', $concedenteId);
        }

        if ($situacao) {
            $query->where('situacao', $situacao);
        }

        $convenios = $query->get();
        $municipio = Municipio::find(session('cliente_id')) ?? Municipio::first();

        // 4. Processamento dos dados (Formatação para View e Excel)
        $dadosFormatados = $convenios->map(function ($c) {
            $numComp = $c->numeracoes->first();
            $txtComplementar = $numComp ? "{$numComp->descricao}: {$numComp->numero}" : '—';

            $obra = $c->obras->first();
            $contrato = ($obra && $obra->licitacao) ? $obra->licitacao->contratos->first() : null;

            $entradas = (float)$c->financeiro->where('tipo', 'ENTRADA')->sum('valor');
            $saidas = (float)$c->financeiro->where('tipo', 'SAIDA')->sum('valor');

            $vMedidoObras = $c->obras->sum(fn($o) => $o->medicoes->sum('valor_medicao'));

            return (object)[
                'raw' => $c,
                'numero' => $c->numero ?? '—',
                'numero_complementar' => $txtComplementar,
                'objeto' => $c->objeto_resumido ?? '—',
                'obra_vinculada' => $obra->objeto ?? 'Nenhuma obra vinculada',
                'numero_contrato' => $contrato->numero ?? '—',
                'vigencia_contrato_data' => $contrato?->data_fim ? $contrato->data_fim->format('d/m/Y') : '—',
                'vigencia_contrato_dias' => $contrato?->data_fim ? (int)now()->diffInDays($contrato->data_fim, false) : 0,
                'concedente_sigla' => $c->concedente->sigla ?? '—',
                'entradas' => $entradas,
                'valor_pago' => $saidas,
                'saldo_conta' => $entradas - $saidas,
                'valor_repasse' => (float)$c->valor_repasse,
                'contrapartida' => (float)$c->contrapartida,
                'valor_global' => (float)$c->valor_global,
                'valor_medido' => $vMedidoObras,
                'saldo_convenio' => (float)$c->valor_global - $vMedidoObras,
                'vigencia_conv' => $c->vigencia_fim ? (int)now()->diffInDays($c->vigencia_fim, false) : 0,
                'situacao' => $c->situacao ?? '—'
            ];
        });

        // 5. Lógica de Exportação EXCEL (Dinâmica com todas as colunas)
        if ($request->acao == 'excel') {
            $headers = [];
            foreach ($colunasSelecionadas as $c) {
                $headers[$c] = $colunasDisponiveis[$c];
            }

            $dadosExcel = $dadosFormatados->map(function ($d) use ($colunasSelecionadas) {
                $linha = [];
                if (in_array('numero', $colunasSelecionadas)) $linha['numero'] = $d->numero;
                if (in_array('numero_complementar', $colunasSelecionadas)) $linha['numero_complementar'] = $d->numero_complementar;
                if (in_array('objeto_convenio', $colunasSelecionadas)) $linha['objeto_convenio'] = $d->objeto;
                if (in_array('obra_vinculada', $colunasSelecionadas)) $linha['obra_vinculada'] = $d->obra_vinculada;
                if (in_array('numero_contrato', $colunasSelecionadas)) $linha['numero_contrato'] = $d->numero_contrato;
                if (in_array('vigencia_contrato', $colunasSelecionadas)) $linha['vigencia_contrato'] = $d->vigencia_contrato_data;
                if (in_array('concedente', $colunasSelecionadas)) $linha['concedente'] = $d->concedente_sigla;
                if (in_array('valor_repasse', $colunasSelecionadas)) $linha['valor_repasse'] = $d->valor_repasse;
                if (in_array('contrapartida', $colunasSelecionadas)) $linha['contrapartida'] = $d->contrapartida;
                if (in_array('valor_global', $colunasSelecionadas)) $linha['valor_global'] = $d->valor_global;
                if (in_array('entradas_financeiro', $colunasSelecionadas)) $linha['entradas_financeiro'] = $d->entradas;
                if (in_array('valor_pago_financeiro', $colunasSelecionadas)) $linha['valor_pago_financeiro'] = $d->valor_pago;
                if (in_array('saldo_em_conta', $colunasSelecionadas)) $linha['saldo_em_conta'] = $d->saldo_conta;
                if (in_array('valor_medido', $colunasSelecionadas)) $linha['valor_medido'] = $d->valor_medido;
                if (in_array('saldo_convenio', $colunasSelecionadas)) $linha['saldo_convenio'] = $d->saldo_convenio;
                if (in_array('vigencia', $colunasSelecionadas)) $linha['vigencia'] = $d->vigencia_conv;
                if (in_array('situacao', $colunasSelecionadas)) $linha['situacao'] = $d->situacao;

                return (object)$linha;
            });

            return Excel::download(new ObrasExport($dadosExcel, $headers), 'relatorio_convenios.xlsx');
        }

        return view('relatorios.convenios', [
            'dadosFormatados' => $dadosFormatados,
            'municipio' => $municipio,
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
            'concedentes' => Concedente::orderBy('sigla')->get(),
            'secretarias' => Secretaria::all(),
            'q' => $q,
            'esfera' => $esfera,
            'concedente_id' => $concedenteId,
            'situacao' => $situacao
        ]);
    }




    public function relatorioContratos(Request $request)
    {
        // 1. Colunas disponíveis
        $colunasDisponiveis = [
            'numero' => 'Nº Contrato',
            'empresa' => 'Empresa Contratada',
            'objeto_obra' => 'Obra Principal',
            'vigencia' => 'Período Vigência',
            'prazo' => 'Prazo Restante',
            'valor_inicial' => 'V. Inicial',
            'valor_aditivos' => 'Aditivos',
            'valor_final' => 'V. Atualizado',
            'valor_medido' => 'V. Medido',
            'saldo' => 'Saldo a Medir',
            'situacao' => 'Status'
        ];

        $colunasSelecionadas = $request->input('colunas', array_keys($colunasDisponiveis));

        // 2. Query e Filtros
        $q = trim((string)$request->q);
        $statusFilter = $request->status;

        $query = Contrato::with(['empresaParticipante.agente', 'obra', 'medicoes', 'aditivos']);

        if ($q !== '') {
            $query->where(function ($qq) use ($q) {
                $qq->where('numero', 'like', "%{$q}%")
                    ->orWhereHas('empresaParticipante.agente', fn($wa) => $wa->where('nome', 'like', "%{$q}%"))
                    ->orWhereHas('obra', fn($wo) => $wo->where('objeto', 'like', "%{$q}%"));
            });
        }

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        // AQUI DEFINIMOS A VARIÁVEL $contratos QUE ESTAVA FALTANDO
        $contratos = $query->get();
        $municipio = Municipio::first();

        // 3. Processamento dos Dados (Garantindo o objeto 'raw')
        $dadosFormatados = $contratos->map(function ($c) {
            // Ajuste: usando valor_inicial ou valor_total dependendo do seu preenchimento
            $vInicial = (float)($c->valor_inicial ?? $c->valor_total ?? 0);
            $vAditivos = (float)$c->aditivos->sum('acrescimo_global');
            $vFinal = $vInicial + $vAditivos;
            $vMedido = (float)$c->medicoes->sum('valor_medicao');

            $hoje = now();
            $prazoRestante = $c->data_fim ? (int)$hoje->diffInDays($c->data_fim, false) : 0;

            return (object)[
                'raw' => $c, // Permite acessar $d->raw->id no Blade
                'id' => $c->id,
                'numero' => $c->numero ?? '—',
                'empresa' => $c->empresa->nome ?? '—',
                'objeto_obra' => $c->obra->objeto ?? '—',
                'data_inicio' => $c->data_inicio,
                'data_fim' => $c->data_fim,
                'prazo' => $prazoRestante,
                'valor_inicial' => $vInicial,
                'valor_aditivos' => $vAditivos,
                'valor_final' => $vFinal,
                'valor_medido' => $vMedido,
                'saldo' => $vFinal - $vMedido,
                'status' => $c->status
            ];
        });

        // 4. Lógica de Exportação Excel
        if ($request->acao == 'excel') {
            $headers = [];
            foreach ($colunasSelecionadas as $col) {
                $headers[$col] = $colunasDisponiveis[$col];
            }

            $dadosExcel = $dadosFormatados->map(function ($d) use ($colunasSelecionadas) {
                $linha = [];
                if (in_array('numero', $colunasSelecionadas)) $linha['numero'] = $d->numero;
                if (in_array('empresa', $colunasSelecionadas)) $linha['empresa'] = $d->empresa;
                if (in_array('valor_final', $colunasSelecionadas)) $linha['valor_final'] = $d->valor_final;
                if (in_array('saldo', $colunasSelecionadas)) $linha['saldo'] = $d->saldo;
                return (object)$linha;
            });

            return Excel::download(new ObrasExport($dadosExcel, $headers), 'relatorio_contratos.xlsx');
        }

        // AQUI ENVIAMOS AS VARIÁVEIS PARA A VIEW
        return view('relatorios.contratos', [
            'dadosFormatados' => $dadosFormatados,
            'contratos' => $contratos, // <--- Agora a variável existe na View
            'municipio' => $municipio,
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
            'q' => $q
        ]);
    }    public function relatorioDemandas(Request $request)
    {
        // 1. Colunas disponíveis para o usuário escolher
        $colunasDisponiveis = [
            'objeto' => 'Demanda / Tarefa',
            'responsavel' => 'Responsável',
            'vinculo_objeto' => 'Vínculo (Objeto Real)',
            'datas' => 'Prazo (Início/Fim)',
            'progresso' => 'Progresso (%)',
            'dias_em_aberto' => 'Dias em Aberto',
            'situacao' => 'Status'
        ];

        $colunasSelecionadas = $request->input('colunas', array_keys($colunasDisponiveis));

        // 2. Query Base com Filtros
        $query = Demanda::with(['responsavel', 'itens']);

        if ($request->filled('f_status')) {
            $query->where('status', $request->f_status);
        }
        if ($request->filled('f_responsavel_id')) {
            $query->where('id_responsavel', $request->f_responsavel_id);
        }
        if ($request->filled('q')) {
            $query->where('objeto', 'like', "%{$request->q}%");
        }

        $demandas = $query->get();
        $municipio = Municipio::first();

        // 3. Processamento e busca de nomes dos vínculos
        $dadosFormatados = $demandas->map(function ($d) {
            $nomeObjetoVinculo = '—';

            // Busca dinâmica do nome do objeto dependendo do tipo de vínculo
            if ($d->vinculo_tipo === 'obra' && $d->vinculo_id) {
                $obra = \App\Models\Obra::find($d->vinculo_id);
                $nomeObjetoVinculo = $obra ? "OBRA: " . $obra->objeto : 'Obra não encontrada';
            } elseif ($d->vinculo_tipo === 'convenio' && $d->vinculo_id) {
                $convenio = \App\Models\Convenio::find($d->vinculo_id);
                $nomeObjetoVinculo = $convenio ? "CONV: " . $convenio->objeto_resumido : 'Convênio não encontrado';
            } elseif ($d->vinculo_tipo === 'licitacao' && $d->vinculo_id) {
                $licita = \App\Models\Licitacao::find($d->vinculo_id);
                $nomeObjetoVinculo = $licita ? "LICIT: " . $licita->objeto : 'Licitação não encontrada';
            }

            $totalItens = $d->itens->count();
            $itensFeitos = $d->itens->where('feito', true)->count();
            $progresso = $totalItens > 0 ? round(($itensFeitos / $totalItens) * 100) : 0;

            $inicio = $d->data_inicio ?? $d->created_at;
            $fim = $d->data_conclusao ?? now();
            $diasEmAberto = (int)\Carbon\Carbon::parse($inicio)->diffInDays($fim);

            return (object)[
                'raw' => $d,
                'objeto' => $d->objeto,
                'responsavel' => $d->responsavel->nome ?? 'Não atribuído',
                'vinculo_objeto' => $nomeObjetoVinculo,
                'datas' => ($d->data_inicio ? $d->data_inicio->format('d/m/Y') : '--') . ' até ' . ($d->data_fim ? $d->data_fim->format('d/m/Y') : '--'),
                'progresso' => $progresso,
                'dias_em_aberto' => $diasEmAberto,
                'situacao' => strtoupper($d->status)
            ];
        });

        // 4. Lógica de Exportação Excel
        if ($request->acao == 'excel') {
            $headers = [];
            foreach ($colunasSelecionadas as $col) {
                $headers[$col] = $colunasDisponiveis[$col];
            }

            $dadosExcel = $dadosFormatados->map(function ($d) use ($colunasSelecionadas) {
                $linha = [];
                foreach ($colunasSelecionadas as $col) {
                    $linha[$col] = $d->$col ?? '';
                }
                return (object)$linha;
            });

            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\ObrasExport($dadosExcel, $headers),
                'relatorio_demandas.xlsx'
            );
        }

        return view('relatorios.demandas', [
            'dadosFormatados' => $dadosFormatados,
            'municipio' => $municipio,
            'responsaveis' => Agente::orderBy('nome')->get(['id', 'nome']),
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
        ]);
    }

    public function relatorioMedicoes(Request $request)
    {
        // 1. Colunas disponíveis
        $colunasDisponiveis = [
            'numero' => 'Nº Medição',
            'obra' => 'Obra / Contrato',
            'competencia' => 'Competência',
            'periodo' => 'Período Medido',
            'valor_medicao' => 'V. Medido',
            'valor_pago' => 'V. Pago',
            'saldo_pagar' => 'Saldo a Pagar',
            'status' => 'Status'
        ];

        $colunasSelecionadas = $request->input('colunas', array_keys($colunasDisponiveis));

        // 2. Query com filtros
        $query = Medicao::with(['obra', 'contrato', 'pagamentos']);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->whereHas('obra', fn($wo) => $wo->where('objeto', 'like', "%{$q}%"))
                ->orWhere('numero', 'like', "%{$q}%");
        }

        if ($request->filled('f_status')) {
            $query->where('status_medicao', $request->f_status);
        }

        $medicoes = $query->orderByDesc('data_inicio')->get();
        $municipio = Municipio::first();

        // 3. Processamento dos Dados
        $dadosFormatados = $medicoes->map(function ($m) {
            $vMedido = (float)$m->valor_medicao;
            $vPago = (float)$m->pagamentos->sum('valor_pago');

            return (object)[
                'raw' => $m,
                'numero' => $m->numero . 'ª Medição',
                'obra' => $m->obra->objeto ?? '—',
                'contrato' => $m->contrato->numero ?? '—',
                'competencia' => $m->competencia ?? '—',
                'periodo' => ($m->data_inicio ? $m->data_inicio->format('d/m/Y') : '--') . ' a ' . ($m->data_fim ? $m->data_fim->format('d/m/Y') : '--'),
                'valor_medicao' => $vMedido,
                'valor_pago' => $vPago,
                'saldo_pagar' => $vMedido - $vPago,
                'status' => $m->status_medicao
            ];
        });

        // 4. Lógica de Exportação Excel
        if ($request->acao == 'excel') {
            $headers = [];
            foreach ($colunasSelecionadas as $col) {
                $headers[$col] = $colunasDisponiveis[$col];
            }

            $dadosExcel = $dadosFormatados->map(function ($d) use ($colunasSelecionadas) {
                $linha = [];
                foreach ($colunasSelecionadas as $col) {
                    $linha[$col] = $d->$col ?? '';
                }
                return (object)$linha;
            });

            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\ObrasExport($dadosExcel, $headers),
                'relatorio_medicoes.xlsx'
            );
        }

        return view('relatorios.medicoes', [
            'dadosFormatados' => $dadosFormatados,
            'municipio' => $municipio,
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
        ]);
    }

    public function relatorioAgentes(Request $request)
    {
        // 1. Colunas disponíveis
        $colunasDisponiveis = [
            'tipo' => 'Tipo (PF/PJ)',
            'nome' => 'Nome / Razão Social',
            'documento' => 'CPF / CNPJ',
            'categoria' => 'Categoria / Ocupação',
            'contato' => 'E-mail / Telefone',
            'data_inicio' => 'Data Início',
            'status' => 'Status'
        ];

        $colunasSelecionadas = $request->input('colunas', array_keys($colunasDisponiveis));

        // 2. Query com Filtros
        $query = Agente::with('ocupacao');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where('nome', 'like', "%{$q}%")
                ->orWhere('cpf', 'like', "%{$q}%")
                ->orWhere('cnpj', 'like', "%{$q}%");
        }

        if ($request->filled('f_tipo')) {
            $query->where('tipo', $request->f_tipo);
        }

        if ($request->filled('f_status')) {
            $query->where('status', $request->f_status);
        }

        $agentes = $query->orderBy('nome')->get();
        $municipio = Municipio::first();

        // 3. Processamento dos Dados
        $dadosFormatados = $agentes->map(function ($a) {
            return (object)[
                'raw' => $a,
                'tipo' => strtoupper($a->tipo), // pf ou pj
                'nome' => $a->nome,
                'documento' => $a->tipo == 'pj' ? $a->cnpj : $a->cpf,
                'categoria' => $a->ocupacao->nome ?? $a->categoria ?? '—',
                'contato' => $a->email . ($a->telefone ? " | " . $a->telefone : ""),
                'data_inicio' => $a->data_inicio ? \Carbon\Carbon::parse($a->data_inicio)->format('d/m/Y') : '—',
                'status' => $a->status ?? 'Ativo'
            ];
        });

        // 4. Lógica de Exportação Excel
        if ($request->acao == 'excel') {
            $headers = [];
            foreach ($colunasSelecionadas as $col) {
                $headers[$col] = $colunasDisponiveis[$col];
            }

            $dadosExcel = $dadosFormatados->map(function ($d) use ($colunasSelecionadas) {
                $linha = [];
                foreach ($colunasSelecionadas as $col) {
                    $linha[$col] = $d->$col ?? '';
                }
                return (object)$linha;
            });

            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\ObrasExport($dadosExcel, $headers),
                'relatorio_agentes.xlsx'
            );
        }

        return view('relatorios.agentes', [
            'dadosFormatados' => $dadosFormatados,
            'municipio' => $municipio,
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
        ]);

    }

    public function fichaIndividual($id)
    {
        // 1. DADOS CADASTRAIS, LOCALIZAÇÃO E VINCULAÇÕES
        $obra = Obra::with([
            'licitacao',
            'convenio',
            'secretaria',
            'tipoObra',
            'fonteRecurso',
            'enderecos', // ✅ Busca todos os endereços vinculados
            'demandas.responsavel' // ✅ Busca as demandas e quem as cadastrou
        ])->findOrFail($id);

        $municipio = Municipio::first();

        // 2. VINCULAÇÃO DE CONTRATO (LanceVencedor -> Contrato -> Empresa)
        $lanceVencedor = \App\Models\LanceParticipante::where('obra_id', $obra->id)
            ->whereNotNull('contrato_id')
            ->with(['contrato.empresaParticipante.agente', 'contrato.aditivos'])
            ->first();

        $contratoObra = $lanceVencedor ? $lanceVencedor->contrato : null;

        // 3. CÁLCULOS FINANCEIROS (Vigências e Aditivos)
        $valorInicial = (float)($obra->valor_contrato ?? 0);
        $valorAditivos = $contratoObra ? (float)$contratoObra->aditivos->sum('valor_aditivo') : 0;
        $valorTotalContrato = $valorInicial + $valorAditivos;

        // 4. MEDIÇÕES E PAGAMENTOS
        $medicoes = \App\Models\Medicao::where('obra_id', $obra->id)
            ->with('pagamentos')
            ->orderBy('numero', 'asc')
            ->get();

        $valorTotalMedido = (float)$medicoes->sum('valor_medicao');
        $valorTotalPago = (float)\App\Models\MedicaoPagamento::whereIn('medicao_id', $medicoes->pluck('id'))->sum('valor_pago');

        // 5. ARQUIVOS AGRUPADOS POR VÍNCULO (DNA da Obra)
        $medicoesIds = $medicoes->pluck('id');
        $todosArquivos = \App\Models\ArquivoProjeto::where(function ($q) use ($obra, $medicoesIds) {
            $q->where(function ($q1) use ($obra) {
                $q1->where('tag', 'Obra')->where('vinculo_id', $obra->id);
            });
            if ($obra->licitacao_id) {
                $q->orWhere(function ($q2) use ($obra) {
                    $q2->where('tag', 'Licitacao')->where('vinculo_id', $obra->licitacao_id);
                });
            }
            if ($obra->convenio_id) {
                $q->orWhere(function ($q3) use ($obra) {
                    $q3->where('tag', 'Convenio')->where('vinculo_id', $obra->convenio_id);
                });
            }
            if ($medicoesIds->isNotEmpty()) {
                $q->orWhere(function ($q4) use ($medicoesIds) {
                    $q4->where('tag', 'Medicao')->whereIn('vinculo_id', $medicoesIds);
                });
            }
        })->get();

        return view('relatorios.obra_individual', compact(
            'obra', 'municipio', 'contratoObra', 'medicoes',
            'valorTotalMedido', 'valorTotalPago', 'todosArquivos',
            'valorTotalContrato', 'valorAditivos'
        ));
    }


        public function fichaIndividualContrato($id)
    {
        $contrato = \App\Models\Contrato::with([
            'empresa',            // Busca direto na tabela agentes
            'obra.convenio',      // Busca o objeto e o convênio via obra
            'licitacao',
            'aditivos.subtipo',
            'medicoes' => fn($q) => $q->orderBy('numero', 'asc'),
            'demandas.responsavel'
        ])->findOrFail($id);

        $municipio = \App\Models\Municipio::first();

        // ... cálculos de valores e arquivos (conforme códigos anteriores)
        // 2. BUSCA DE ARQUIVOS
        $arquivos = \App\Models\ArquivoProjeto::where(function ($q) use ($contrato) {
            $q->where(function ($q1) use ($contrato) {
                $q1->where('tag', 'contrato')->where('vinculo_id', $contrato->id);
            });
            if ($contrato->obra_id) {
                $q->orWhere(function ($q2) use ($contrato) {
                    $q2->where('tag', 'Obra')->where('vinculo_id', $contrato->obra_id);
                });
            }
        })->orderBy('created_at', 'desc')->get();

        // 3. CÁLCULOS FINANCEIROS
        $valorInicial = (float)($contrato->valor_inicial ?? 0);
        $totalAditivos = (float)$contrato->aditivos->sum('acrescimo_global');
        $valorAtualizado = $valorInicial + $totalAditivos;
        $totalMedido = (float)$contrato->medicoes->sum('valor_medicao');
        $saldoRemanescente = $valorAtualizado - $totalMedido;
        $percentualExecucao = $valorAtualizado > 0 ? ($totalMedido / $valorAtualizado) * 100 : 0;

        return view('relatorios.contrato_individual', compact(
            'contrato', 'municipio', 'arquivos', 'valorInicial',
            'totalAditivos', 'valorAtualizado', 'totalMedido',
            'saldoRemanescente', 'percentualExecucao'
        ));
    }
    public function fichaIndividualConvenio($id)
    {
        // 1. DADOS CADASTRAIS E VINCULAÇÕES COMPLETAS
        $convenio = \App\Models\Convenio::with([
            'concedente',
            'obras.licitacao',
            'aditivos',
            'financeiros.conta', // Histórico financeiro
            'cronogramas',       // Cronograma de metas
            'numeracoes',        // Registros e códigos (Siconv, etc)
            'links',             // Links externos
            'demandas.responsavel'
        ])->findOrFail($id);

        $municipio = \App\Models\Municipio::first();

        // 2. BUSCA DE TODOS OS ARQUIVOS VINCULADOS (Agrupados por Tag)
        $obrasIds = $convenio->obras->pluck('id');
        $todosArquivos = \App\Models\ArquivoProjeto::where(function($q) use ($convenio, $obrasIds) {
            $q->where(function($q1) use ($convenio) {
                $q1->where('tag', 'Convenio')->where('vinculo_id', $convenio->id);
            });
            if($obrasIds->isNotEmpty()) {
                $q->orWhere(function($q2) use ($obrasIds) {
                    $q2->where('tag', 'Obra')->whereIn('vinculo_id', $obrasIds);
                });
            }
        })->get();

        // 3. LICITAÇÕES ÚNICAS VIA OBRAS
        $licitacoesIds = $convenio->obras->pluck('licitacao_id')->filter()->unique();
        $licitacoes = \App\Models\Licitacao::whereIn('id', $licitacoesIds)->get();

        // 4. CÁLCULOS FINANCEIROS
        $valorRepasse = (float) $convenio->valor_repasse;
        $valorContrapartida = (float) $convenio->contrapartida;
        $valorTotalOriginal = (float) $convenio->valor_global;
        $valorTotalAtualizado = $convenio->valor_global_efetivo;

        return view('relatorios.convenio_individual', compact(
            'convenio', 'municipio', 'todosArquivos', 'valorRepasse',
            'valorContrapartida', 'valorTotalOriginal', 'valorTotalAtualizado', 'licitacoes'
        ));


    }}


