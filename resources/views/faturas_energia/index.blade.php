@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;
        use Carbon\Carbon;

        // Helpers de formatação para os campos de fatura
        $fmtMoney = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $fmtDate  = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';

        $totalGeral = method_exists($faturas, 'total') ? $faturas->total() : $faturas->count();
    @endphp

    <div class="main-content-container overflow-hidden">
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

        {{-- ALERTAS --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-left: 5px solid #00C57B;">
                <i class="ri-checkbox-circle-fill me-2 fs-18"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- CARDS DE INDICADORES (PADRÃO ESTRATÉGICO) --}}
        <div class="row g-3 mb-4">
            @php
                $kpis = [
                    ['label' => 'Total de Faturas', 'val' => number_format((int)($totalGeral ?? 0), 0, ',', '.'), 'sub' => 'Registros encontrados', 'bg' => 'primary', 'icon' => 'ri-file-list-3-line'],
                    ['label' => 'Valor Total', 'val' => $fmtMoney($valorTotalPagar ?? 0), 'sub' => 'Somatório dos filtros', 'bg' => 'success', 'icon' => 'ri-wallet-3-line'],
                    ['label' => 'Consumo Total', 'val' => number_format((float)($consumoTotal ?? 0), 0, ',', '.') . ' kWh', 'sub' => 'Volume de energia', 'bg' => 'warning', 'icon' => 'ri-battery-2-charge-line'],
                    ['label' => 'Unidades Ativas', 'val' => count($consumidores ?? []), 'sub' => 'Clientes mapeados', 'bg' => 'info', 'icon' => 'ri-community-line'],
                ];
            @endphp
            @foreach($kpis as $kpi)
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                        <div class="card-body p-20 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-secondary fs-13 fw-medium text-uppercase">{{ $kpi['label'] }}</div>
                                <h2 class="fs-24 fw-bold my-1 text-dark">{{ $kpi['val'] }}</h2>
                                <div class="fs-12 text-muted">{{ $kpi['sub'] }}</div>
                            </div>
                            <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $kpi['bg'] }} bg-opacity-10" style="width:50px;height:50px;">
                                <i class="{{ $kpi['icon'] }} fs-24 text-{{ $kpi['bg'] }}"></i>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- FILTROS AVANÇADOS --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20">
                <form method="GET" action="{{ route('faturas-energia.index') }}">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-2">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Início</label>
                            <input type="date" name="inicio" value="{{ request('inicio') }}" class="form-control shadow-none">
                        </div>
                        <div class="col-md-2">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Fim</label>
                            <input type="date" name="fim" value="{{ request('fim') }}" class="form-control shadow-none">
                        </div>
                        <div class="col-md-3">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Nº Nota Fiscal</label>
                            <input type="text" name="numero_notafiscal" value="{{ request('numero_notafiscal') }}" class="form-control shadow-none" placeholder="Busca por NF ou UC...">
                        </div>
                        <div class="col-md-3">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Unidade / Cliente</label>
                            <select name="nome_cliente" class="form-select shadow-none">
                                <option value="">— Todos os Clientes —</option>
                                @foreach(($consumidores ?? []) as $nome)
                                    <option value="{{ $nome }}" @selected(request('nome_cliente') == $nome)>{{ $nome }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary text-white w-100 fw-bold py-2 shadow-none" style="height: 44px; border-radius: 8px;">
                                    <i class="ri-filter-fill me-1"></i> Filtrar
                                </button>
                                <a href="{{ route('faturas-energia.index') }}" class="btn btn-light border d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: 8px;" title="Limpar Filtros">
                                    <i class="ri-refresh-line"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- TABELA DE FATURAS --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            {{-- CABEÇALHO DA TABELA --}}
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20 border-bottom bg-light bg-opacity-25">
                <h4 class="mb-0 fs-18 fw-bold text-dark">Relação de Faturas</h4>
                <div class="d-flex align-items-center gap-3">
                    <button type="button" data-bs-toggle="modal" data-bs-target="#modalImportar" class="bg-transparent text-primary fs-14 border-0 p-0 text-decoration-none fw-medium d-flex align-items-center gap-1">
                        <span class="material-symbols-outlined fs-20">upload_file</span> Importar PDF
                    </button>
                    <div class="vr" style="height: 20px; opacity: 0.2;"></div>
                    <a href="{{ route('faturas-energia.exportar') }}" class="bg-transparent text-success fs-14 border-0 p-0 text-decoration-none fw-medium d-flex align-items-center gap-1">
                        <i class="ri-file-excel-2-line fs-18"></i> Exportar Excel
                    </a>
                </div>
            </div>

            {{-- ÁREA DA TABELA --}}
            <div class="default-table-area mx-minus-1">
                <div class="table-responsive">
                    <table class="table align-middle w-100 mb-0">
                        <thead>
                        <tr>
                            <th scope="col" class="fw-medium ps-20 text-secondary fs-12 text-uppercase">Cliente / UC</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Referência</th>
                            <th scope="col" class="fw-medium text-center text-secondary fs-12 text-uppercase">Grupo</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Detalhes</th>
                            <th scope="col" class="fw-medium text-end pe-20 text-secondary fs-12 text-uppercase">Ações</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($faturas as $f)
                            @php
                                // Mapeamento idêntico ao padrão de badges das Contestações
                                $badgeMap = [
                                    'A' => ['class'=>'success', 'text'=>'Grupo A', 'icon'=>'ri-flashlight-line'],
                                    'B' => ['class'=>'info',    'text'=>'Grupo B', 'icon'=>'ri-plug-line'],
                                ];
                                $b = $badgeMap[$f->tipo_grupo ?? ''] ?? ['class'=>'secondary','text'=>($f->tipo_grupo ?: '—'), 'icon'=>'ri-question-line'];

                                // Cor dinâmica da Bandeira
                                $corBandeira = match(true) {
                                    Str::contains(strtolower($f->bandeira_tarifaria), 'verde') => 'success',
                                    Str::contains(strtolower($f->bandeira_tarifaria), 'amarela') => 'warning',
                                    Str::contains(strtolower($f->bandeira_tarifaria), 'vermelha') => 'danger',
                                    default => 'secondary'
                                };
                            @endphp
                            <tr>
                                {{-- COLUNA 1: CLIENTE E UC --}}
                                <td class="ps-20">
                                    <div class="text-dark fw-bold fs-13 line-clamp-1">{{ $f->nome_cliente }}</div>
                                    <div class="fs-11 text-muted mt-1">
                                        <i class="ri-file-text-line"></i> UC: <b>{{ $f->uc }}</b>
                                    </div>
                                </td>

                                {{-- COLUNA 2: REFERÊNCIA E VENCIMENTO --}}
                                <td>
                                    <div class="text-dark fw-bold fs-13">{{ $f->mes_ano }}</div>
                                    <div class="fs-11 text-muted"><i class="ri-calendar-line"></i> Venc: {{ $fmtDate($f->vencimento) }}</div>
                                </td>

                                {{-- COLUNA 3: BADGE VTIPO (GRUPO A / GRUPO B) --}}
                                <td class="text-center">
                            <span class="bg-{{ $b['class'] }} bg-opacity-10 text-{{ $b['class'] }} fs-11 fw-bold d-inline-flex align-items-center gap-1 px-3 py-1" style="border-radius: 20px;">
                                <i class="{{ $b['icon'] }} fs-13"></i> {{ $b['text'] }}
                            </span>
                                </td>

                                {{-- COLUNA 4: VALORES E STATUS --}}
                                <td>
                                    <div class="text-dark fs-12 fw-medium">{{ $fmtMoney($f->total_pagar) }}</div>
                                    <div class="fs-11 text-muted">
                                        @if($f->bandeira_tarifaria)
                                            <span class="text-{{ $corBandeira }} fw-bold text-uppercase">{{ $f->bandeira_tarifaria }}</span>
                                        @else
                                            <span>Fornecimento: {{ $f->tipo_fornecimento ?: '—' }}</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- COLUNA 5: AÇÕES --}}
                                <td class="pe-20 text-end">
                                    <div class="d-flex justify-content-end align-items-center" style="gap: 12px;">
                                        <a href="{{ route('faturas-energia.show', $f) }}" title="Visualizar Detalhes">
                                            <i class="material-symbols-outlined fs-20 text-primary">visibility</i>
                                        </a>

                                        <form action="{{ route('faturas-energia.destroy', $f->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir esta fatura e todos os seus dados vinculados?')">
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
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-20 border-top bg-light bg-opacity-25">
                @if($faturas->total() > 0)
                    <span class="fs-14 text-body">
                Exibindo registros de faturas <b>Grupo A e B</b>
            </span>
                    <div class="pagination-area">
                        {{ $faturas->appends(request()->query())->links() }}
                    </div>
                @else
                    <span class="fs-14 text-muted">Nenhum registro para exibir.</span>
                @endif
            </div>
        </div>    </div>

    {{-- MODAL IMPORTAR --}}
    <div class="modal fade" id="modalImportar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom p-20">
                    <h5 class="modal-title fw-bold">Importação Inteligente (Grupo A e B)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('faturas-energia.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-30 text-center">
                        <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center mx-auto mb-4" style="width: 70px; height: 70px;">
                            <i class="ri-upload-cloud-2-line fs-32 text-primary"></i>
                        </div>
                        <p class="text-secondary fs-14 mb-4">Selecione o PDF dasss fatura. <br><b>Dica:</b> Arquivos do Grupo B podem conter múltiplas faturas agrupadas.</p>
                        <input type="file" name="arquivo" class="form-control shadow-none border-dashed py-3" accept="application/pdf" required>
                    </div>
                    <div class="modal-footer border-top p-20">
                        <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary text-white fw-bold px-4">Processar Fatura</button>
                    </div>
                </form>
            </div>
        </div>
    </div>



@endsection
