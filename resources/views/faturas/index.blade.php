@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;
        use Carbon\Carbon;

        // 1) Definição dos helpers e variáveis no topo absoluto do arquivo
        $fmtMoney = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $fmtDate  = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';

        // Calcula a contagem real com base nos filtros ativos
        $totalGeral = method_exists($faturas, 'total') ? $faturas->total() : $faturas->count();
    @endphp

    <div class="main-content-container overflow-hidden pb-5">
        {{-- HEADER E BREADCRUMB --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0 fw-bold">Gestão de Faturas de Energia</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary fs-14">Faturas (Grupo A e B)</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- ALERTAS (Agora reconhece o $totalGeral perfeitamente) --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-left: 5px solid #00C57B;">
                <div class="d-flex align-items-center">
                    <i class="ri-checkbox-circle-fill fs-20 me-2"></i>
                    <div>
                        {{ session('success') }}
                        @if($totalGeral > 0)
                            <span class="badge bg-white text-success ms-1 fw-bold">{{ $totalGeral }} faturas no escopo atual.</span>
                        @endif
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- INFORMAÇÕES DO LOTE ATIVO (SE FILTRADO) --}}
        @if(isset($loteAtivo) && $loteAtivo)
            <div class="card bg-white rounded-10 border border-info mb-4 shadow-sm" style="border-left: 5px solid #0dcaf0 !important;">
                <div class="p-20 py-3 bg-info bg-opacity-10 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="fs-12 text-secondary text-uppercase fw-bold">Visualizando Lote (Grupo B)</div>
                        <h5 class="mb-0 fw-bold text-dark mt-1">
                            <i class="ri-stack-line text-info me-1"></i>
                            {{ $loteAtivo->cliente_agrupador }}
                        </h5>
                        <div class="fs-12 text-muted mt-1">
                            <span class="me-3"><b>Ref:</b> {{ $loteAtivo->mes_ano }}</span>
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('faturas-energia.index', request('tipo_grupo') ? ['tipo_grupo' => request('tipo_grupo')] : []) }}" class="btn btn-outline-danger btn-sm fw-bold px-3 shadow-none" style="border-radius: 20px;">
                            Limpar Filtro de Lote
                        </a>
                    </div>
                </div>
            </div>
        @endif

        {{-- CARDS DE INDICADORES (KPIs) - RECOLOCADOS AQUI --}}
        <div class="row g-3 mb-4">
            @php
                $kpis = [
                    ['label' => 'Total de Faturas', 'val' => number_format((int)($totalFaturas ?? 0), 0, ',', '.'), 'sub' => 'Registros encontrados', 'bg' => 'primary', 'icon' => 'ri-file-list-3-line'],
                    ['label' => 'Valor Total', 'val' => $fmtMoney($valorTotalPagar ?? 0), 'sub' => 'Somatório dos filtros', 'bg' => 'success', 'icon' => 'ri-wallet-3-line'],
                    ['label' => 'Consumo Total', 'val' => number_format((float)($consumoTotal ?? 0), 0, ',', '.') . ' kWh', 'sub' => 'Volume de energia', 'bg' => 'warning', 'icon' => 'ri-battery-2-charge-line'],
                    ['label' => 'Lotes Mapeados', 'val' => $totalLotesGrupoB ?? 0, 'sub' => 'Capas de agrupamento', 'bg' => 'info', 'icon' => 'ri-stack-line'],
                ];
            @endphp
            @foreach($kpis as $kpi)
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                        <div class="card-body p-20 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-secondary fs-13 fw-medium text-uppercase">{{ $kpi['label'] }}</div>
                                <h2 class="fs-22 fw-bold my-1 text-dark">{{ $kpi['val'] }}</h2>
                                <div class="fs-12 text-muted">{{ $kpi['sub'] }}</div>
                            </div>
                            <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $kpi['bg'] }} bg-opacity-10" style="width:48px;height:48px;">
                                <i class="{{ $kpi['icon'] }} fs-22 text-{{ $kpi['bg'] }}"></i>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        {{-- FILTROS AVANÇADOS --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20">
                <form method="GET" action="{{ route('faturas-energia.index') }}" id="formFiltros">
                    {{-- Preserva o filtro de grupo vindo do menu se houver --}}
                    @if(request('tipo_grupo'))
                        <input type="hidden" name="tipo_grupo" value="{{ request('tipo_grupo') }}">
                    @endif

                    <div class="row g-3 align-items-end">
                        <div class="col-md-2">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Início</label>
                            <input type="date" name="inicio" value="{{ request('inicio') }}" class="form-control shadow-none">
                        </div>
                        <div class="col-md-2">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Fim</label>
                            <input type="date" name="fim" value="{{ request('fim') }}" class="form-control shadow-none">
                        </div>

                        {{-- NOVO FILTRO: Seleção do Lote / Cliente Agrupador --}}
                        <div class="col-md-3">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase d-flex justify-content-between">
                                <span>Agrupamento</span>
                                @if(request('tipo_grupo') == 'B')
                                    <span class="badge bg-info bg-opacity-10 text-info fw-bold text-lowercase px-2">Grupo B ativo</span>
                                @endif
                            </label>
                            <select name="fatura_agrupada_id" class="form-select shadow-none" style="{{ request('tipo_grupo') == 'B' ? 'border-color: #0dcaf0;' : '' }}">
                                <option value="">— Todos os Agrupamentos —</option>
                                @foreach(($lotesConsulta ?? []) as $lote)
                                    <option value="{{ $lote->id }}" @selected(request('fatura_agrupada_id') == $lote->id)>
                                        {{ $lote->cliente_agrupador }} (Ref: {{ $lote->mes_ano }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Unidade / Cliente Filho</label>
                            <select name="nome_cliente" class="form-select shadow-none">
                                <option value="">— Todos os Clientes —</option>
                                @foreach(($consumidores ?? []) as $nome)
                                    <option value="{{ $nome }}" @selected(request('nome_cliente') == $nome)>{{ $nome }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <div class="d-flex gap-2">
                                {{-- Botão Filtrar (ajustado para 38px) --}}
                                <button type="submit" class="btn btn-primary text-white w-100 fw-bold shadow-none" style="height: 38px; border-radius: 8px; font-size: 13px;">
                                    <i class="ri-filter-fill me-1"></i>
                                </button>

                                {{-- Botão Limpar (ajustado para 38px) --}}
                                <a href="{{ route('faturas-energia.index', request('tipo_grupo') ? ['tipo_grupo' => request('tipo_grupo')] : []) }}"
                                   class="btn btn-light border d-flex align-items-center justify-content-center shadow-sm"
                                   style="width: 38px; height: 38px; border-radius: 8px;" title="Limpar Filtros">
                                    <i class="ri-refresh-line"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Busca Geral por texto --}}
                    <div class="row g-3 align-items-end mt-1">
                        <div class="col-md-4">
                            <input type="text" name="numero_notafiscal" value="{{ request('numero_notafiscal') }}" class="form-control shadow-none fs-13" placeholder="Busca rápida por NF, UC ou Nome...">
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- TABELA DE FATURAS --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20 border-bottom bg-light bg-opacity-25">
                <div>
                    <h4 class="mb-0 fs-18 fw-bold text-dark">Relação de Faturas Individuais</h4>
                </div>
                <div class="d-flex align-items-center gap-3">
                    {{-- Botão Grupo A: aparece apenas se o filtro for A ou se não houver filtro --}}
                    @if(request('tipo_grupo') == 'A' || !request('tipo_grupo'))
                        <button type="button" data-bs-toggle="modal" data-bs-target="#modalImportarA" class="bg-transparent text-primary fs-14 border-0 p-0 text-decoration-none fw-medium d-flex align-items-center gap-1">
                            <span class="material-symbols-outlined fs-20">upload_file</span> Importar Grupo A
                        </button>
                    @endif

                    {{-- Separador condicional --}}
                    @if(request('tipo_grupo') == 'A' || !request('tipo_grupo'))
                        @if(request('tipo_grupo') == 'B' || !request('tipo_grupo'))
                            <div class="vr" style="height: 20px; opacity: 0.2;"></div>
                        @endif
                    @endif

                    {{-- Botão Grupo B: aparece apenas se o filtro for B ou se não houver filtro --}}
                    @if(request('tipo_grupo') == 'B' || !request('tipo_grupo'))
                        <button type="button" data-bs-toggle="modal" data-bs-target="#modalImportarB" class="bg-transparent text-info fs-14 border-0 p-0 text-decoration-none fw-medium d-flex align-items-center gap-1">
                            <span class="material-symbols-outlined fs-20">robot_2</span> Importar Lote Grupo B
                        </button>
                    @endif
                    <div class="vr" style="height: 20px; opacity: 0.2;"></div>
                    <a href="{{ route('faturas-energia.exportar', request()->query()) }}" class="bg-transparent text-success fs-14 border-0 p-0 text-decoration-none fw-medium d-flex align-items-center gap-1">
                        <i class="ri-file-excel-2-line fs-18"></i> Excel
                    </a>
                </div>
            </div>

            <div class="default-table-area mx-minus-1">
                <div class="table-responsive">
                    <table class="table align-middle w-100 mb-0">
                        <thead>
                        <tr>
                            <th scope="col" class="fw-medium ps-20 text-secondary fs-12 text-uppercase">Cliente</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Referência</th>
                            <th scope="col" class="fw-medium text-center text-secondary fs-12 text-uppercase">Grupo</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Detalhes Financeiros</th>
                            <th scope="col" class="fw-medium text-end pe-20 text-secondary fs-12 text-uppercase">Ações</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($faturas as $f)
                            @php
                                $badgeMap = [
                                    'A' => ['class' => 'success', 'text' => 'Grupo A', 'icon' => 'ri-flashlight-line'],
                                    'B' => ['class' => 'info',    'text' => 'Grupo B', 'icon' => 'ri-plug-line'],
                                ];
                                $b = $badgeMap[$f->tipo_grupo ?? ''] ?? ['class' => 'secondary', 'text' => ($f->tipo_grupo ?: '—'), 'icon' => 'ri-question-line'];

                                $corBandeira = match(true) {
                                    Str::contains(strtolower($f->bandeira_tarifaria), 'verde') => 'success',
                                    Str::contains(strtolower($f->bandeira_tarifaria), 'amarela') => 'warning',
                                    Str::contains(strtolower($f->bandeira_tarifaria), 'vermelha') => 'danger',
                                    default => 'secondary'
                                };
                            @endphp
                            <tr>
                                <td class="ps-20">
                                    <div class="text-dark fw-bold fs-13 line-clamp-1">{{ $f->nome_cliente }}</div>
                                    <div class="fs-11 text-muted mt-1">
                                        <i class="ri-file-text-line"></i> UC: <b>{{ $f->uc }}</b>
                                        @if($f->fatura_agrupada_id)
                                            <span class="ms-2 badge bg-light text-info font-monospace border"><i class="ri-links-line"></i> Lote #{{ $f->fatura_agrupada_id }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="text-dark fw-bold fs-13 line-clamp-1">{{ $f->mes_ano }}</div>
                                    <div class="fs-11 text-muted"><i class="ri-calendar-line"></i> Venc: {{ $fmtDate($f->vencimento) }}</div>
                                </td>
                                <td class="text-center">
                                    <span class="bg-{{ $b['class'] }} bg-opacity-10 text-{{ $b['class'] }} fs-11 fw-bold d-inline-flex align-items-center gap-1 px-3 py-1" style="border-radius: 20px;">
                                        <i class="{{ $b['icon'] }} fs-13"></i> {{ $b['text'] }}
                                    </span>
                                </td>
                                <td>
                                    <div class="text-dark fs-12 fw-bold">{{ $fmtMoney($f->total_pagar) }}</div>
                                    <div class="fs-11 text-muted">
                                        @if($f->bandeira_tarifaria)
                                            Bandeira: <span class="text-{{ $corBandeira }} fw-bold text-uppercase">{{ $f->bandeira_tarifaria }}</span>
                                        @else
                                            Consumo: {{ $f->n_dias ?? '—' }} dias
                                        @endif
                                    </div>
                                </td>
                                <td class="pe-20 text-end">
                                    <div class="d-flex justify-content-end align-items-center" style="gap: 12px;">
                                        <a href="{{ route('faturas-energia.show', array_merge([$f->id], request()->query())) }}" title="Visualizar Detalhes">
                                            <i class="material-symbols-outlined fs-20 text-primary">visibility</i>
                                        </a>
                                        <a href="{{ route('faturas-energia.exportar-individual', $f->id) }}" title="Exportar Detalhes CSV" class="text-success">
                                            <i class="material-symbols-outlined fs-20">download</i>
                                        </a>
                                        <form action="{{ route('faturas-energia.destroy', $f->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir esta fatura?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="bg-transparent border-0 p-0" title="Excluir">
                                                <i class="material-symbols-outlined fs-20 text-body">delete</i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-5 text-muted">Nenhuma fatura encontrada.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- RODAPÉ COM PAGINAÇÃO --}}
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-20 border-top bg-light bg-opacity-25 rounded-bottom-10">
                @if($faturas->total() > 0)
                    <span class="fs-14 text-body">
                        Exibindo registros com base nos critérios aplicados.
                    </span>
                    <div class="pagination-area">
                        {{ $faturas->links() }}
                    </div>
                @else
                    <span class="fs-14 text-muted">Nenhum registro para exibir.</span>
                @endif
            </div>
        </div>
    </div>

    {{-- MODAL IMPORTAR GRUPO A --}}
    <div class="modal fade" id="modalImportarA" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom p-20">
                    <h5 class="modal-title fw-bold">Importação Individual (Grupo A)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('faturas-energia.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-30 text-center">
                        <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center mx-auto mb-4" style="width: 70px; height: 70px;">
                            <i class="ri-file-user-line fs-32 text-primary"></i>
                        </div>
                        <p class="text-secondary fs-14">Selecione o PDF da fatura para extração inteligente.</p>
                        <input type="file" name="arquivo" class="form-control shadow-none border-dashed py-3" accept="application/pdf" required>
                    </div>
                    <div class="modal-footer border-top p-20">
                        <button type="submit" class="btn btn-primary w-100 fw-bold">Processar via IA</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL IMPORTAR GRUPO B (LOTE) --}}
    <div class="modal fade" id="modalImportarB" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom p-20">
                    <h5 class="modal-title fw-bold">Importação de Lote (Grupo B)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('faturas-agrupadas.upload-lote') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-30 text-center">
                        <div class="rounded-circle bg-info bg-opacity-10 d-flex align-items-center justify-content-center mx-auto mb-4" style="width: 70px; height: 70px;">
                            <i class="ri-robot-line fs-32 text-info"></i>
                        </div>
                        <p class="text-secondary fs-14">Selecione o "PDF" do Agrupamento.<br>O sistema irá fatiar e extrair cada unidade individualmente.</p>
                        <input type="file" name="arquivo" class="form-control shadow-none border-dashed py-3" accept="application/pdf" required>
                    </div>
                    <div class="modal-footer border-top p-20">
                        <button type="submit" class="btn btn-info text-white w-100 fw-bold">Fatiar e Processar Lote</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .border-dashed { border-style: dashed !important; border-width: 2px !important; }
        .line-clamp-1 {
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .table tbody tr:hover { background-color: rgba(0,0,0,0.01); transition: background 0.2s; }
        .material-symbols-outlined { vertical-align: middle; cursor: pointer; opacity: 0.8; transition: all 0.2s; }
        .material-symbols-outlined:hover { opacity: 1; transform: scale(1.1); }
        .rounded-bottom-10 { border-bottom-left-radius: 10px; border-bottom-right-radius: 10px; }
    </style>
@endsection
