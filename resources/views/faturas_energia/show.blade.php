@extends('layouts.template')

@section('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
@endsection

@section('content')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">

    @php
        use Illuminate\Support\Carbon;
        use Illuminate\Support\Str;

        // Helpers de Formatação
        $fmtMoney = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $fmtDate  = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';
        $fmtNum   = fn($v, $d=0) => number_format((float)$v, $d, ',', '.');
    @endphp

    <style>
        .card-header-custom { background: #f8f9fa; border-bottom: 1px solid #eee; padding: 15px 20px; font-weight: 700; color: #333; display: flex; align-items: center; gap: 10px; border-radius: 12px 12px 0 0 !important; }
        .info-label { font-size: 11px; text-transform: uppercase; color: #6c757d; font-weight: 700; margin-bottom: 2px; }
        .info-value { font-size: 14px; color: #2d3748; font-weight: 600; }
        .section-card { border: 1px solid #eef0f2; border-radius: 12px; background: #fff; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,.02); }
        .icon-circle { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: #f0f4f8; color: #555; }
        .border-left-primary { border-left: 4px solid #0d6efd !important; }
        .border-left-success { border-left: 4px solid #198754 !important; }
        .border-left-warning { border-left: 4px solid #ffc107 !important; }
        .border-left-danger { border-left: 4px solid #dc3545 !important; }
        .table-custom thead th { background: #f8f9fa; font-size: 11px; text-transform: uppercase; color: #6c757d; border-bottom: 1px solid #eee; }
        .table-custom tbody td { font-size: 13px; color: #2d3748; }
        .kpi-small-card { padding: 15px; border-radius: 10px; border: 1px solid #eee; background: #fff; }
    </style>

    <div class="main-content-container p-4">

        {{-- TOPO DA PÁGINA --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-0 fw-bold"> {{  $fatura->nome_cliente}}</h2>
                <div class="mt-2 d-flex gap-2">
                    <span class="badge bg-primary px-3 py-2 text-uppercase shadow-sm">
                        <i class="ti ti-hash me-1"></i> Classificação: {{ $fatura->classificacao_unid_consumidora }}
                    </span>
                    <span class="badge bg-white text-dark border px-3 py-2 shadow-sm">
                        <i class="ti ti-calendar me-1"></i> REF: {{ $fatura->mes_ano }}
                    </span>
                    <span class="badge bg-{{ $fatura->tipo_grupo == 'A' ? 'dark' : 'secondary' }} px-3 py-2 text-uppercase shadow-sm">
                        GRUPO {{ $fatura->tipo_grupo }}
                    </span>
                </div>
            </div>
            <div class="d-flex gap-2">
                @if($fatura->arquivo_path)
                    @php
                        // Separamos o caminho da página, caso exista uma âncora
                        $parts = explode('#', $fatura->arquivo_path);
                        $caminhoArquivo = $parts[0];
                        $ancoraPagina = isset($parts[1]) ? '#' . $parts[1] : '';
                    @endphp

                    <a href="{{ Storage::url($caminhoArquivo) . $ancoraPagina }}"
                       target="_blank"
                       class="text-white btn btn-danger shadow-sm">
                        <i class="ti ti-file-type-pdf me-1"></i>
                        {{ $fatura->tipo_grupo == 'B' ? 'Baixar/Ver Página ' . str_replace('page=', '', $ancoraPagina) : 'Baixar Fatura' }}
                    </a>
                @endif
            </div>
        </div>

        <div class="row">
            {{-- COLUNA ESQUERDA --}}
            <div class="col-lg-8">
                <div class="section-card shadow-sm">
                    <div class="card-header-custom d-flex justify-content-between align-items-center">
                        <div>
                            <i class="ti ti-file-description text-primary"></i> Informações Gerais da Fatura
                        </div>

                    </div>
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-12 mb-4">
                                <div class="card border-0 shadow-sm rounded-3" style="background-color: #ffffff; border: 1px solid #e9ecef !important;">
                                    <div class="card-body p-4">

                                        <div class="row g-4 align-items-stretch">
                                            <div class="col-md-7 d-flex flex-column justify-content-between border-end pe-md-4">
                                                <div>
                                                    <div class="info-label mb-2 text-uppercase font-monospace fs-11 text-muted" style="letter-spacing: 0.5px;">
                                                        Unidade Consumidora (UC)
                                                    </div>

                                                    <a href="{{ route('unidades-consumidoras.index', array_merge(['busca' => $fatura->uc], request()->query())) }}"
                                                       class="d-flex align-items-center gap-3 px-3 py-2-5 rounded-3 text-decoration-none transition-all card-uc-destaque w-100"
                                                       title="Clique para pesquisar esta UC no cadastro geral"
                                                       style="background-color: #f0f7fc; border: 1px solid #bce1f5; transition: all 0.2s ease-in-out;">

                                                        <div class="d-flex align-items-center justify-content-center rounded-circle bg-white shadow-sm" style="width: 36px; height: 36px; border: 1px solid #bce1f5; flex-shrink: 0;">
                                                            <i class="material-symbols-outlined fs-5" style="color: #0b6094;">tag</i>
                                                        </div>

                                                        <div class="d-flex flex-column">
                                <span class="font-monospace fw-bold fs-4 line-height-1" style="color: #0b6094; letter-spacing: -0.5px;">
                                    {{ $fatura->uc }}
                                </span>
                                                            <span class="text-muted fs-11 d-flex align-items-center gap-1 mt-1">
                                    Ver detalhes no cadastro <i class="material-symbols-outlined fs-12">open_in_new</i>
                                </span>
                                                        </div>

                                                        <i class="material-symbols-outlined fs-14 text-muted ms-auto pe-1">arrow_forward_ios</i>
                                                    </a>
                                                </div>

                                                <div class="pt-3 mt-3 border-top border-light">
                                                    <div class="info-label mb-1 text-muted fs-12">Endereço Técnico de Instalação</div>
                                                    <div class="info-value text-dark fw-semibold fs-14 d-flex align-items-start gap-2">
                                                        @if($unidadeConsumidora)
                                                            <i class="material-symbols-outlined fs-18 text-secondary mt-0-5">location_on</i>
                                                            <div>
                                                                {{ $unidadeConsumidora->endereco_detalhado }}
                                                                @if($unidadeConsumidora->bairro)<br><span class="text-secondary font-monospace fs-13 fw-normal">{{ $unidadeConsumidora->bairro }}</span>@endif
                                                                @if($unidadeConsumidora->municipio) — <span class="fs-13 text-muted">{{ $unidadeConsumidora->municipio }} - CE</span> @endif
                                                                @if($unidadeConsumidora->cep)<span class="text-muted fw-normal fs-12"> (CEP: {{ $unidadeConsumidora->cep }})</span>@endif
                                                            </div>

                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-5 ps-md-4 d-flex flex-column justify-content-center m-auto">
                                                <div class="info-label mb-2 text-uppercase font-monospace fs-11 text-muted" style="letter-spacing: 0.5px;">
                                                    Equipamento de Medição (SAP)
                                                </div>

                                                <div class="d-flex align-items-center gap-3 p-3 rounded-3 w-100"
                                                     style="background-color: #fafafa; border: 1px dashed #dee2e6;">

                                                    <div class="d-flex align-items-center justify-content-center rounded-2 bg-white"
                                                         style="width: 44px; height: 44px; border: 1px solid #e9ecef; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
                                                        <i class="material-symbols-outlined fs-3 text-secondary">electric_meter</i>
                                                    </div>

                                                    <div class="d-flex flex-column">
                                                        <span class="text-muted fs-11 text-uppercase fw-medium" style="letter-spacing: 0.3px;">Número do Medidor</span>
                                                        <span class="text-dark fw-bold font-monospace fs-4 mt-0-5" style="letter-spacing: -0.5px;">
                                {{ $unidadeConsumidora->medidor ?: $unidadeConsumidora->Medidor }}
                            </span>
                                                        @else
                                                            <i class="material-symbols-outlined fs-18 text-warning mt-0-5">report_problem</i>
                                                            <span class="text-muted fs-13 ilove-italic fw-normal">Esta UC não possui endereço correspondente no cadastro geral de unidades.</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>

                            <style>
                                .card-uc-destaque:hover {
                                    background-color: #e1f0fa !important;
                                    border-color: #0b6094 !important;
                                    transform: translateY(-1px);
                                    box-shadow: 0 4px 8px rgba(11, 96, 148, 0.1);
                                }
                                .line-height-1 {
                                    line-height: 1 !important;
                                }
                                .py-2-5 {
                                    padding-top: 0.65rem !important;
                                    padding-bottom: 0.65rem !important;
                                }
                                .mt-0-5 {
                                    margin-top: 2px;
                                }
                                .ilove-italic {
                                    font-style: italic;
                                }
                            </style>


                            <hr class="my-3 opacity-25">

                            {{-- CLIENTE E DOCUMENTOS --}}
                            <div class="col-md-12 mb-3">
                                <div class="info-label">Nome do Cliente</div>
                                <div class="info-value text-uppercase text-primary fw-bold">{{ $fatura->nome_cliente }}</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="info-label">CPF/CNPJ</div>
                                <div class="info-value">{{ $fatura->cpf_cnpj }}</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="info-label">Inscrição Estadual</div>
                                <div class="info-value">{{ $fatura->inscricao_estadual ?: 'Isento' }}</div>
                            </div>

                            <hr class="my-2 opacity-25">

                            {{-- DADOS TÉCNICOS --}}
                            <div class="col-md-6 mb-3">
                                <div class="info-label">Classificação</div>
                                <div class="info-value small">{{ $fatura->classificacao_unid_consumidora }}</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="info-label">Tipo de Fornecimento</div>
                                <div class="info-value">{{ $fatura->tipo_fornecimento }}</div>
                            </div>


                            <hr class="my-2 opacity-25">


                            <div class="col-md-6 mb-3">
                                <div class="info-label">Protocolo de Autorização</div>
                                <div class="info-value small">{{ $fatura->protocolo_autorizacao }}</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="info-label">CFOP</div>
                                <div class="info-value">{{ $fatura->cfop }}</div>
                            </div>

                            <div class="col-md-12 mb-3">
                                <div class="info-label">Responsável Iluminação Pública</div>
                                <div class="info-value text-uppercase">{{ $fatura->orgao_responsavel_iluminacao }}</div>
                            </div>

                        </div>
                    </div>
                </div>                {{-- 1. DADOS DA MEDIÇÃO --}}
                @php
                    // Soma o consumo total desta medição para calcular o percentual de cada linha
                    $consumoTotalMedicao = collect($fatura->medicoes)->sum('consumo_kwh') ?: 1;

                    // Pegamos a quantidade de dias do primeiro histórico para calcular o consumo diário
                    // Se não houver, definimos um padrão de 30 dias para não quebrar o cálculo
                    $diasPeriodo = optional($fatura->historicos->first())->n_dias ?? 30;
                @endphp

                <div class="section-card shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle" style="background: rgba(13, 110, 253, 0.1); color: #0d6efd;">
                            <i class="ti ti-gauge fs-4"></i>
                        </div>
                        DADOS DA MEDIÇÃO
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-custom mb-0 align-middle"> {{-- align-middle ajuda a alinhar os textos com as barras --}}
                                <thead>
                                <tr>
                                    <th class="ps-4">Grandeza / Medidor</th>
                                    <th class="text-center">Posto</th>
                                    <th class="text-center">L. Anterior</th>
                                    <th class="text-center">L. Atual</th>
                                    <th class="text-center">Participação / Média</th> {{-- Nova coluna de análise --}}
                                    <th class="text-end pe-4">Consumo (kWh)</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($fatura->medicoes ?? [] as $m)
                                    @php
                                        // Calcula o percentual que esta linha representa do total medido
                                        $percentual = ($m->consumo_kwh / $consumoTotalMedicao) * 100;
                                        // Calcula o consumo médio por dia deste medidor/posto
                                        $mediaDiaria = $m->consumo_kwh / $diasPeriodo;
                                    @endphp
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold">{{ $m->grandeza }}</div>
                                            <div class="small text-muted">{{ $m->numero_medidor }}</div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-dark border">{{ $m->posto_tarifario ?: 'Único' }}</span>
                                        </td>
                                        <td class="text-center">{{ $fmtNum($m->leitura_anterior, 2) }}</td>
                                        <td class="text-center">{{ $fmtNum($m->leitura_atual, 2) }}</td>

                                        {{-- Nova Coluna com Cálculos e Insights Visuais --}}
                                        <td class="text-center" style="min-width: 180px;">
                                            <div class="d-flex flex-column align-items-center">
                                                <!-- Barra de progresso sutil mostrando a fatia do consumo -->
                                                <div class="progress w-75 mb-1" style="height: 6px; background-color: #f0f0f0;">
                                                    <div class="progress-bar" role="progressbar"
                                                         style="width: {{ $percentual }}%; background-color: #0B6094;"
                                                         aria-valuenow="{{ $percentual }}" aria-valuemin="0" aria-valuemax="100">
                                                    </div>
                                                </div>
                                                <span class="small text-muted">
                                    {{ number_format($percentual, 1, ',', '.') }}% do total • <strong>{{ $fmtNum($mediaDiaria, 1) }} kWh/dia</strong>
                                </span>
                                            </div>
                                        </td>

                                        <td class="text-end pe-4 fw-bold text-primary">{{ $fmtNum($m->consumo_kwh, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center py-4 text-muted">Sem medições.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                {{-- 2. DESCRIÇÃO DO FATURAMENTO --}}
                @php
                    // Soma o valor total de todos os itens para calcular a participação de cada um
                    $valorTotalItens = collect($fatura->itens)->sum('valor_total') ?: 1;
                @endphp

                <div class="section-card shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle" style="background: rgba(25, 135, 84, 0.1); color: #198754;">
                            <i class="ti ti-receipt-2 fs-4"></i>
                        </div>
                        DESCRIÇÃO DO FATURAMENTO
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-custom mb-0 align-middle">
                                <thead>
                                <tr>
                                    <th class="ps-4">Item</th>
                                    <th class="text-center">Quant.</th>
                                    <th class="text-center">Preço (R$)</th>
                                    <th class="text-center" style="width: 200px;">Impacto na Fatura</th> {{-- Nova coluna --}}
                                    <th class="text-end pe-4">Total</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($fatura->itens ?? [] as $i)
                                    @php
                                        // Calcula o quanto esse item representa do total da fatura
                                        $participacao = ($i->valor_total / $valorTotalItens) * 100;

                                        // Identifica se é um item de multa, juros ou correção para dar um alerta visual discreto
                                        $isPenalidade = Str::contains(Str::lower($i->descricao), ['multa', 'juros', 'atualização', 'atraso']);
                                    @endphp
                                    <tr class="{{ $isPenalidade ? 'table-light-danger' : '' }}">
                                        <td class="ps-4 fw-medium">
                                            <div>{{ $i->descricao }}</div>
                                            @if($isPenalidade)
                                                <small class="text-danger d-flex align-items-center gap-1">
                                                    <i class="ti ti-alert-triangle-filled fs-6"></i> Encargo por atraso
                                                </small>
                                            @endif
                                        </td>
                                        <td class="text-center">{{ $fmtNum($i->quantidade, 2) }}</td>
                                        <td class="text-center">{{ number_format($i->preco_unitario, 4, ',', '.') }}</td>

                                        {{-- Coluna de Impacto --}}
                                        <td class="text-center">
                                            <div class="d-flex flex-column align-items-center">
                                                <div class="progress w-100 mb-1" style="height: 5px; background-color: #f0f0f0;">
                                                    <div class="progress-bar" role="progressbar"
                                                         style="width: {{ $participacao }}%; background-color: {{ $isPenalidade ? '#dc3545' : '#0B6094' }};"
                                                         aria-valuenow="{{ $participacao }}" aria-valuemin="0" aria-valuemax="100">
                                                    </div>
                                                </div>
                                                <span class="small text-muted fw-semibold">
                                    {{ number_format($participacao, 1, ',', '.') }}%
                                </span>
                                            </div>
                                        </td>

                                        <td class="text-end pe-4 fw-bold {{ $isPenalidade ? 'text-danger' : '' }}">
                                            {{ $fmtMoney($i->valor_total) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-4 text-muted">Sem itens faturados.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                {{-- 3. HISTÓRICO --}}

                <div class="row mt-4">
                    <div class="col-12">
                        <div class="section-card shadow-sm border-left-primary">
                            <div class="card-header-custom justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="icon-circle" style="background: rgba(111, 66, 193, 0.1); color: #6f42c1;">
                                        <i class="ti ti-sparkles fs-4"></i>
                                    </div>
                                    ANÁLISE INTELIGENTE DA FATURA
                                </div>
                                <div class="d-flex gap-2">
                                    <button id="btnGerarAnalise" class="btn btn-primary text-white btn-sm fw-bold px-2 py-1" style="font-size: 11px;">
                                        <i class="ti ti-cpu me-1 text-white"></i> Auditoria IA
                                    </button>

                                    <button id="btnImprimirAnalise" class="btn btn-success btn-sm fw-bold px-2 py-1 d-none" style="font-size: 11px;">
                                        <i class="ti ti-printer me-1"></i> Imprimir
                                    </button>
                                    <a id="btnExportarAuditoria" href="{{ route('faturas-energia.exportar-auditoria', $fatura) }}"
                                       class="btn btn-info text-white btn-sm fw-bold px-2 py-1 d-none" style="font-size: 11px;">
                                        <i class="ti ti-file-spreadsheet me-1"></i> Exportar CSV
                                    </a>
                                </div>
                            </div>
                            <div class="card-body p-4">
                                {{-- Onde a IA vai "digitar" --}}
                                <div id="containerAnalise" class="bg-light p-4 rounded border" style="min-height: 200px; font-family: 'Inter', sans-serif; line-height: 1.6; color: #2d3748;">
                                    <div id="placeholderAnalise" class="text-center text-muted py-5">
                                        <i class="ti ti-analyze fs-1 opacity-25 d-block mb-2"></i>
                                        Clique em "Iniciar Auditoria IA" para analisar impostos, bandeiras e consumo.
                                    </div>
                                    <div id="textoAnalise" class="fs-14"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- COLUNA DIREITA --}}
            <div class="col-lg-4">

                {{-- CARD DE TOTAIS --}}
                <div class="section-card shadow-sm border-0 bg-dark">
                    <div class="card-body p-4 text-white">
                        <div class="info-label text-white-50">Total a Pagar</div>
                        <div class="fs-2 fw-bold mb-3">{{ $fmtMoney($fatura->total_pagar) }}</div>
                        <hr class="border-white-50">
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="info-label text-white-50">Vencimento</div>
                                <div class="fs-14 fw-bold text-warning">{{ $fmtDate($fatura->vencimento) }}</div>
                            </div>
                            <div class="col-6">
                                <div class="info-label text-white-50">Emissão</div>
                                <div class="fs-14 fw-bold">{{ $fmtDate($fatura->data_emissao) }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- DADOS FISCAIS --}}
                {{-- SEÇÃO DE ANÁLISE COM IA --}}
                {{-- TRIBUTOS --}}
                <div class="section-card border-left-danger shadow-sm">
                    <div class="card-header-custom">
                        <i class="ti ti-receipt-tax text-danger"></i> TRIBUTOS
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-custom mb-0">
                            <tbody>
                            @forelse($fatura->tributos ?? [] as $t)
                                <tr class="border-bottom">
                                    <td class="ps-4 py-2 fw-medium">{{ $t->imposto_nome }}</td>
                                    <td class="text-center py-2 text-muted">{{ $fmtNum($t->aliquota) }}%</td>
                                    <td class="text-end pe-4 py-2 fw-bold text-danger">{{ $fmtMoney($t->valor) }}</td>
                                </tr>
                            @empty
                                <tr><td class="text-center py-3">Sem tributos.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @php
                    // Calcula a média de consumo do histórico (evita divisão por zero se estiver vazio)
                    $historicos = $fatura->historicos ?? collect();
                    $mediaConsumo = $historicos->avg('consumo_kwh') ?? 0;
                @endphp

                <div class="section-card shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle" style="background: rgba(255, 193, 7, 0.1); color: #ffc107;">
                            <i class="ti ti-chart-bar fs-4"></i>
                        </div>
                        HISTÓRICO DE CONSUMO
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-custom mb-0 text-center">
                                <thead>
                                <tr>
                                    <th class="ps-4 text-start">Referência</th>
                                    <th>Consumo (kWh)</th>
                                    <th>Status</th> {{-- Nova coluna indicadora --}}
                                        <th>Demanda (kW)</th>
                                    <th class="pe-4">Dias</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($historicos as $h)
                                    <tr>
                                        <td class="ps-4 text-start fw-bold">{{ $h->mes_ano_referencia }}</td>
                                        <td>{{ $fmtNum($h->consumo_kwh) }}</td>

                                        {{-- Coluna do Esquema de Alto / Baixo --}}
                                        <td>
                                            @if($h->consumo_kwh > $mediaConsumo * 1.1)
                                                {{-- 10% acima da média do histórico --}}
                                                <span class="badge bg-light-danger text-danger fw-semibold">
                                    <i class="ti ti-arrow-up-right fs-normal"></i> Alto
                                </span>
                                            @elseif($h->consumo_kwh < $mediaConsumo * 0.9)
                                                {{-- 10% abaixo da média do histórico --}}
                                                <span class="badge bg-light-success text-success fw-semibold">
                                    <i class="ti ti-arrow-down-left fs-normal"></i> Baixo
                                </span>
                                            @else
                                                <span class="badge bg-light-secondary text-secondary fw-semibold">
                                    Normal
                                </span>
                                            @endif
                                        </td>

                                            <td>{{ $fmtNum($h->demanda_kw, 1) }}</td>

                                        <td class="pe-4">{{ $h->n_dias }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>                {{-- DICA TÉCNICA --}}

                {{-- GRÁFICO COMPARATIVO DO HISTÓRICO --}}
                <div class="section-card shadow-sm mt-4">
                    <div class="card-header-custom">
                        <div class="icon-circle" style="background: rgba(13, 110, 253, 0.1); color: #0d6efd;">
                            <i class="ti ti-chart-arrows-vertical fs-4"></i>
                        </div>
                        EVALUÇÃO MENSAL (GRÁFICO)
                    </div>
                    <div class="card-body p-3">
                        <div style="position: relative; height: 220px; width: 100%;">
                            <canvas id="chartHistorico"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- CDN do Chart.js carregada antes do script de inicialização -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        // ==========================================
        // INICIALIZAÇÃO DO GRÁFICO COMPARATIVO
        // ==========================================
        document.addEventListener("DOMContentLoaded", function () {
            // Preparando os dados vindos do Blade e invertendo para ordem cronológica (antigo para o novo)
            const dadosHistorico = @json($historicos->reverse()->values());

            const labels = dadosHistorico.map(h => h.mes_ano_referencia);
            const consumos = dadosHistorico.map(h => h.consumo_kwh);
            const demandas = dadosHistorico.map(h => h.demanda_kw ? parseFloat(h.demanda_kw) : 0);

            // Verifica se existe algum registro que seja do Grupo B para exibir a linha de demanda
            const ehGrupoB = dadosHistorico.some(h => h.tipo_grupo === 'A');

// Configuração para Gráfico de Linha Suave
            const datasets = [{
                label: 'Consumo (kWh)',
                data: consumos,
                backgroundColor: 'rgba(11, 96, 148, 0.05)', // Sombra bem clarinha abaixo da linha
                borderColor: '#0B6094',
                borderWidth: 3,
                pointBackgroundColor: '#0B6094',
                pointRadius: 4,
                pointHoverRadius: 6,
                tension: 0.35, // Deixa a linha curvada/suave em vez de reta bicuda
                fill: true,
                yAxisID: 'yConsumo',
                type: 'line'
            }];

            if (ehGrupoB) {
                datasets.push({
                    label: 'Demanda (kW)',
                    data: demandas,
                    borderColor: '#ffc107',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    pointBackgroundColor: '#ffc107',
                    pointRadius: 4,
                    tension: 0.35,
                    type: 'line',
                    yAxisID: 'yDemanda'
                });
            }
            const ctx = document.getElementById('chartHistorico').getContext('2d');
            new Chart(ctx, {
                data: {
                    labels: labels,
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            labels: { boxWidth: 12, font: { family: 'Inter, sans-serif', size: 11 } }
                        },
                        tooltip: { mode: 'index', intersect: false }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                        yConsumo: {
                            type: 'linear',
                            position: 'left',
                            grid: { color: '#f0f0f0' },
                            ticks: { font: { size: 10 } },
                            title: { display: true, text: 'kWh', font: { size: 10, weight: 'bold' } }
                        },
                        yDemanda: {
                            type: 'linear',
                            position: 'right',
                            display: ehGrupoB, // Só exibe o eixo da direita se for Grupo B
                            grid: { display: false },
                            ticks: { font: { size: 10 } },
                            title: { display: true, text: 'kW', font: { size: 10, weight: 'bold' } }
                        }
                    }
                }
            });
        });

        // ==========================================
        // SEU SCRIPT DA AUDITORIA IA (MANTIDO)
        // ==========================================
        document.getElementById('btnGerarAnalise').addEventListener('click', async function() {
            const btn = this;
            const textoDiv = document.getElementById('textoAnalise');
            const placeholder = document.getElementById('placeholderAnalise');
            const btnPrint = document.getElementById('btnImprimirAnalise');

            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processando...';
            placeholder.classList.add('d-none');
            textoDiv.innerHTML = '';
            btnPrint.classList.add('d-none');

            try {
                const response = await fetch("{{ route('faturas-energia.analisar', $fatura) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });

                const data = await response.json();

                if (data.ok) {
                    let i = 0;
                    const measurement = data.analise;

                    function digitar() {
                        if (i < measurement.length) {
                            if (measurement.charAt(i) === '\n') {
                                textoDiv.innerHTML += '<br>';
                            } else {
                                textoDiv.innerHTML += measurement.charAt(i);
                            }
                            i++;
                            setTimeout(digitar, 15);
                            window.scrollTo(0, document.body.scrollHeight);
                        } else {
                            btn.disabled = false;
                            btn.innerHTML = '<i class="ti ti-refresh me-1"></i> Refazer Análise';
                            btnPrint.classList.remove('d-none');
                            document.getElementById('btnExportarAuditoria').classList.remove('d-none');
                        }
                    }
                    digitar();
                }
            } catch (error) {
                textoDiv.innerHTML = '<span class="text-danger">Erro ao conectar com a IA. Tente novamente.</span>';
                btn.disabled = false;
            }
        });

        // Função de Impressão
        document.getElementById('btnImprimirAnalise').addEventListener('click', function() {
            const conteudo = document.getElementById('containerAnalise').innerHTML;
            const win = window.open('', '', 'height=700,width=900');
            win.document.write('<html><head><title>Relatório de Auditoria IA</title>');
            win.document.write('<style>body{font-family:sans-serif; padding:40px; line-height:1.6;} h2{color:#0d6efd;} .badge{background:#eee; padding:5px; border-radius:5px;}</style>');
            win.document.write('</head><body>');
            win.document.write('<h2>Auditoria Técnica - UC {{ $fatura->uc }}</h2>');
            win.document.write('<p><b>Referência:</b> {{ $fatura->mes_ano }} | <b>Cliente:</b> {{ $fatura->nome_cliente }}</p><hr>');
            win.document.write(conteudo);
            win.document.write('</body></html>');
            win.document.close();
            win.print();
        });
    </script>
    <script>
        document.getElementById('btnGerarAnalise').addEventListener('click', async function() {
            const btn = this;
            const textoDiv = document.getElementById('textoAnalise');
            const placeholder = document.getElementById('placeholderAnalise');
            const btnPrint = document.getElementById('btnImprimirAnalise');

            // Reset e Loading
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processando...';
            placeholder.classList.add('d-none');
            textoDiv.innerHTML = '';
            btnPrint.classList.add('d-none');

            try {
                const response = await fetch("{{ route('faturas-energia.analisar', $fatura) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });

                const data = await response.json();

                if (data.ok) {
                    // Efeito de digitação
                    let i = 0;
                    const mensagem = data.analise;

                    function digitar() {
                        if (i < mensagem.length) {
                            // Se encontrar um \n, transforma em <br>
                            if (mensagem.charAt(i) === '\n') {
                                textoDiv.innerHTML += '<br>';
                            } else {
                                textoDiv.innerHTML += mensagem.charAt(i);
                            }
                            i++;
                            setTimeout(digitar, 15); // Velocidade da digitação
                            // Scroll automático para acompanhar o texto
                            window.scrollTo(0, document.body.scrollHeight);
                        } else {
                            btn.disabled = false;
                            btn.innerHTML = '<i class="ti ti-refresh me-1"></i> Refazer Análise';
                            btnPrint.classList.remove('d-none');

                            // Adicione esta linha para mostrar o botão de exportar também:
                            document.getElementById('btnExportarAuditoria').classList.remove('d-none');
                        }
                    }
                    digitar();
                }
            } catch (error) {
                textoDiv.innerHTML = '<span class="text-danger">Erro ao conectar com a IA. Tente novamente.</span>';
                btn.disabled = false;
            }
        });

        // Função de Impressão
        document.getElementById('btnImprimirAnalise').addEventListener('click', function() {
            const conteudo = document.getElementById('containerAnalise').innerHTML;
            const win = window.open('', '', 'height=700,width=900');
            win.document.write('<html><head><title>Relatório de Auditoria IA</title>');
            win.document.write('<style>body{font-family:sans-serif; padding:40px; line-height:1.6;} h2{color:#0d6efd;} .badge{background:#eee; padding:5px; border-radius:5px;}</style>');
            win.document.write('</head><body>');
            win.document.write('<h2>Auditoria Técnica - UC {{ $fatura->uc }}</h2>');
            win.document.write('<p><b>Referência:</b> {{ $fatura->mes_ano }} | <b>Cliente:</b> {{ $fatura->nome_cliente }}</p><hr>');
            win.document.write(conteudo);
            win.document.write('</body></html>');
            win.document.close();
            win.print();
        });
    </script>
@endsection
