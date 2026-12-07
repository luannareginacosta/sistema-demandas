@extends('layouts.template')

@section('title', 'Detalhes da Entidade')
@section('title-barra', 'Detalhes da entidade')
@section('topo', 'Resumo da Entidade')

@section('content')
    <div class="main-content-container overflow-hidden pb-5">

        {{-- 🔹 Cabeçalho e Breadcrumb --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <div>
                <h3 class="mb-1 fw-bold text-dark">{{ $entidadeNome }}</h3>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="badge badge-light-primary fw-bold px-3 py-2"><i class="ri-hashtag me-1"></i>ID: {{ $entidadeId }}</span>
                    <span class="badge badge-light-secondary fw-bold px-3 py-2">
                    <i class="ri-calendar-line me-1"></i>
                    {{ (request('mes') && request('ano')) ? str_pad(request('mes'), 2, '0', STR_PAD_LEFT).'/'.request('ano') : 'Todos os meses' }}
                </span>
                    @if(request('cliente'))
                        <span class="badge badge-light-info fw-bold px-3 py-2"><i class="ri-user-line me-1"></i>{{ request('cliente') }}</span>
                    @endif
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('faturas.agrupadas') }}" class="btn btn-outline-secondary rounded-8 shadow-none border border-light-subtle">
                    <i class="ri-arrow-left-line me-1"></i> Voltar
                </a>
            </div>
        </div>

        {{-- 🔹 KPIs Financeiros --}}
        @php $__saldo = ($saldoLiquido ?? (($totalEncargos ?? 0) - ($totalCreditos ?? 0))); @endphp
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card bg-white p-20 rounded-10 border border-white shadow-sm h-100">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="mb-10 fs-14 text-secondary text-uppercase ls-1 fw-semibold">Total Global</h3>
                            <h2 class="fs-24 fw-bold mb-0 lh-1 text-primary">R$ {{ number_format(($totalEncargos ?? 0), 2, ',', '.') }}</h2>
                        </div>
                        <div class="flex-shrink-0 ms-3">
                            <div class="bg-primary bg-opacity-10 text-primary text-center rounded-circle d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                                <i class="material-symbols-outlined fs-28">payments</i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-white p-20 rounded-10 border border-white shadow-sm h-100">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="mb-10 fs-14 text-secondary text-uppercase ls-1 fw-semibold">Retido (Créditos)</h3>
                            <h2 class="fs-24 fw-bold mb-0 lh-1 text-success">R$ {{ number_format(($totalCreditos ?? 0), 2, ',', '.') }}</h2>
                        </div>
                        <div class="flex-shrink-0 ms-3">
                            <div class="bg-success bg-opacity-10 text-success text-center rounded-circle d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                                <i class="material-symbols-outlined fs-28">savings</i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-white p-20 rounded-10 border border-white shadow-sm h-100">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="mb-10 fs-14 text-secondary text-uppercase ls-1 fw-semibold">Crédito Prox. Faturas</h3>
                            <h2 class="fs-24 fw-bold mb-0 lh-1 text-info">R$ {{ number_format(($totalCreditoProxFaturas ?? 0), 2, ',', '.') }}</h2>
                        </div>
                        <div class="flex-shrink-0 ms-3">
                            <div class="bg-info bg-opacity-10 text-info text-center rounded-circle d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                                <i class="material-symbols-outlined fs-28">account_balance_wallet</i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-white p-20 rounded-10 border border-white shadow-sm h-100">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="mb-10 fs-14 text-secondary text-uppercase ls-1 fw-semibold">Total Líquido</h3>
                            <h2 class="fs-24 fw-bold mb-0 lh-1 {{ $__saldo >= 0 ? 'text-danger' : 'text-success' }}">
                                R$ {{ ($__saldo < 0 ? '-' : '') . number_format(abs($__saldo), 2, ',', '.') }}
                            </h2>
                        </div>
                        <div class="flex-shrink-0 ms-3">
                            <div class="bg-{{ $__saldo >= 0 ? 'danger' : 'success' }} bg-opacity-10 text-{{ $__saldo >= 0 ? 'danger' : 'success' }} text-center rounded-circle d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                                <i class="material-symbols-outlined fs-28">balance</i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 🔹 Filtros --}}
        <div class="card bg-white rounded-10 border border-white shadow-sm mb-4">
            <div class="card-body p-20">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Mês</label>
                        <select name="mes" class="form-select rounded-8 shadow-none">
                            <option value="">Todos</option>
                            @for ($i = 1; $i <= 12; $i++)
                                <option value="{{ $i }}" {{ request('mes') == $i ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::createFromDate(null, $i, 1)->translatedFormat('F') }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Ano</label>
                        <select name="ano" class="form-select rounded-8 shadow-none">
                            <option value="">Todos</option>
                            @for ($i = now()->year; $i >= 2020; $i--)
                                <option value="{{ $i }}" {{ request('ano') == $i ? 'selected' : '' }}>{{ $i }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Nº do Cliente</label>
                        <input type="text" name="cliente" class="form-control rounded-8 shadow-none" placeholder="Ex: 90038" value="{{ request('cliente') }}">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class=" text-white btn btn-primary w-100 fw-bold rounded-8" style="height: 44px;"><i class="ri-filter-fill text-white"></i> Filtrar</button>
                    </div>
                    <div class="col-md-3">
                        <a href="{{ request()->url() }}" class="btn btn-light border w-100 fw-bold rounded-8 d-flex align-items-center justify-content-center" style="height: 44px;"><i class="ri-refresh-line me-1"></i> Limpar</a>
                    </div>
                </form>
            </div>
        </div>

        {{-- 🔹 Faturas Agrupadas --}}
        <h5 class="fw-bold text-dark mb-3"><i class="material-symbols-outlined align-middle me-1">folder_open</i> Faturas Agrupadas</h5>
        <div class="row g-4 mb-5">
            @forelse($agrupamentos as $agrupamento)
                <div class="col-md-4">
                    <div class="card h-100 bg-white border-0 shadow-sm transition-hover rounded-10">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="badge badge-light-primary fw-bold px-3 py-1">Cod: {{ $agrupamento->codigo_agrupado ?? '-' }}</span>
                                <span class="text-muted small fw-medium"><i class="ri-calendar-line me-1"></i>{{ $agrupamento->mes_ano ?? '-' }}</span>
                            </div>

                            <div class="mb-4">
                                <p class="mb-1 fs-12 text-secondary text-uppercase fw-bold ls-1">Agrupador / CNPJ</p>
                                <h6 class="text-dark fw-bold mb-0 text-truncate">{{ $agrupamento->cliente_agrupador ?? '-' }}</h6>
                                <small class="text-muted">{{ $agrupamento->cnpj ?? '-' }}</small>
                            </div>

                            <div class="bg-light-40 rounded-10 p-3 mb-3">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-secondary small fw-medium">Valor Total</span>
                                    <span class="text-success fw-bold">R$ {{ number_format($agrupamento->valor_total, 2, ',', '.') }}</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-secondary small fw-medium">Qtd. Faturas</span>
                                    <span class="text-dark fw-bold">{{ $agrupamento->total_faturas }}</span>
                                </div>
                            </div>

                            <div class="mt-auto pt-3 border-top border-light-subtle">
                                <a href="{{ route('faturas.agrupada.detalhes', $agrupamento->id) }}" class="btn btn-primary text-white btn-sm w-100 rounded-8 fw-bold">
                                    Ver Detalhes <i class="ri-arrow-right-line ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-light border-0 shadow-sm text-muted">Nenhum agrupamento encontrado.</div>
                </div>
            @endforelse
        </div>

        {{-- 📊 Gráficos --}}
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="card bg-white p-20 rounded-10 border border-white shadow-sm">
                    <h3 class="mb-20 fs-18 fw-bold">Valores Mensais (R$)</h3>
                    <div id="chart_bar_mensal" style="height: 300px;"></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card bg-white p-20 rounded-10 border border-white shadow-sm">
                    <h3 class="mb-10 fs-18 fw-bold">Variação Mês a Mês</h3>
                    <p class="text-muted small mb-20">Variação: <strong class="text-{{ $pctFormatado >= 0 ? 'danger' : 'success' }}">{{ $pctFormatado }}%</strong></p>
                    <div id="chart_donut_comparativo" style="height: 300px;"></div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .ls-1 { letter-spacing: 0.5px; }
        .rounded-8 { border-radius: 8px !important; }
        .transition-hover { transition: all 0.3s ease; border: 1px solid transparent !important; }
        .transition-hover:hover { transform: translateY(-4px); box-shadow: 0 10px 15px rgba(0,0,0,0.05); border-color: #605dfa !important; }
        .bg-light-40 { background-color: #f8f9fa !important; }
    </style>

    {{-- Scripts ApexCharts --}}
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const labels = @json($grafLabels ?? []);
            const dataVals = @json($grafData ?? []);
            const pieLabels = @json($pieLabels ?? []);
            const pieData = @json($pieData ?? []);

            // Gráfico de Barras
            var optionsBar = {
                chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                series: [{ name: 'Valor', data: dataVals }],
                xaxis: { categories: labels },
                colors: ['#605dfa'],
                plotOptions: { bar: { borderRadius: 5, columnWidth: '40%' } },
                dataLabels: { enabled: false },
                yaxis: { labels: { formatter: (v) => "R$ " + v.toLocaleString('pt-BR') } }
            };
            new ApexCharts(document.querySelector("#chart_bar_mensal"), optionsBar).render();

            // Gráfico Donut (Substituindo o Pizza por ser mais moderno)
            var optionsDonut = {
                chart: { type: 'donut', height: 320, fontFamily: 'Inter, sans-serif' },
                series: pieData,
                labels: pieLabels,
                colors: ['#00cae3', '#605dfa'],
                stroke: { width: 0 },
                legend: { position: 'bottom' },
                plotOptions: { pie: { donut: { size: '75%' } } }
            };
            new ApexCharts(document.querySelector("#chart_donut_comparativo"), optionsDonut).render();
        });
    </script>
@endsection
