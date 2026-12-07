@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;
        use Carbon\Carbon;

        // Helpers idênticos aos da index para manter o padrão
        $fmtMoney = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');

        // Contagem real baseada nos agrupamentos listados
        $totalGeral = $agrupamentos->count();
    @endphp

    <div class="main-content-container overflow-hidden pb-5">
        {{-- HEADER E BREADCRUMB NO PADRÃO --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <div>
                <h3 class="mb-0 fw-bold">Agrupamentos de Faturas</h3>
                <p class="text-sm text-muted mb-0">Gestão de capas e lotes consolidados de faturas</p>
            </div>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary fs-14">Agrupamentos (Grupo A)</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- CARDS DE INDICADORES (KPIs) ALINHADOS COM A INDEX --}}
        <div class="row g-3 mb-4">
            @php
                $kpis = [
                    ['label' => 'Total de Agrupamentos', 'val' => number_format($totalGeral, 0, ',', '.'), 'sub' => 'Lotes mapeados', 'bg' => 'primary', 'icon' => 'ri-file-list-3-line'],
                    ['label' => 'Faturas Vinculadas', 'val' => number_format($agrupamentos->sum('faturas_count'), 0, ',', '.'), 'sub' => 'Total de faturas filhas', 'bg' => 'info', 'icon' => 'ri-file-list-3-line'],
                    ['label' => 'Valor Consolidado', 'val' => $fmtMoney($agrupamentos->sum('faturas_sum_total_pagar')), 'sub' => 'Somatório dos lotes', 'bg' => 'success', 'icon' => 'ri-wallet-3-line'],
                ];
            @endphp
            @foreach($kpis as $kpi)
                <div class="col-12 col-md-4">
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

        {{-- GRID DE CARDS / CAPAS NO PADRÃO CLEAN --}}
        <div class="row g-3">
            @forelse($agrupamentos as $ag)
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card bg-white rounded-10 border border-white h-100 shadow-sm" style="border-left: 4px solid #0B6094 !important;">
                        <div class="card-body p-20 d-flex flex-column justify-content-between h-100">

                            <div>
                                {{-- Cabeçalho do Card (Referência e ID) --}}
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-xs font-weight-bold text-uppercase tracking-wide" style="color: #0B6094;">
                                        Ref: {{ $ag->mes_ano }}
                                    </span>
                                    <span class="badge bg-light text-dark border px-2 py-1 fs-11" style="font-weight: 500;">
                                        ID #{{ $ag->id }}
                                    </span>
                                </div>

                                {{-- Nome do Agrupador --}}
                                <h4 class="fs-15 fw-bold text-dark mb-2 line-clamp-1">
                                    {{ Str::limit($ag->cliente_agrupador ?? 'Capa Sem Nome', 25) }}
                                </h4>

                                {{-- Detalhes de faturas filhas --}}
                                <div class="fs-12 text-muted mb-3 d-flex align-items-center">
                                    <i class="ri-file-text-line me-1 text-secondary fs-14"></i>
                                    <span><b>{{ $ag->faturas_count }}</b> faturas vinculadas</span>
                                </div>
                            </div>

                            {{-- Rodapé do Card com Valores e Ação --}}
                            <div class="mt-2">
                                <div class="fs-11 text-secondary text-uppercase fw-bold mb-1">Total do Lote</div>
                                <h3 class="fs-18 fw-bold text-success mb-3">{{ $fmtMoney($ag->faturas_sum_total_pagar ?? 0) }}</h3>

                                {{-- Botão de Filtro direcionando para a Index Original das Faturas --}}
                                <a href="{{ route('faturas-energia.index', ['fatura_agrupada_id' => $ag->id]) }}"
                                   class="btn btn-primary text-white w-100 fw-bold d-flex align-items-center justify-content-center shadow-none"
                                   style="height: 38px; border-radius: 8px; font-size: 13px; background-color: #0B6094 !important; border-color: #0B6094 !important;">
                                    <i class="ri-eye-fill me-1.5 fs-15"></i> Ver Faturas
                                </a>
                            </div>

                        </div>
                    </div>
                </div>
            @empty
                {{-- CARD DE ESTADO VAZIO IDÊNTICO AO PADRÃO DO SISTEMA --}}
                <div class="col-12">
                    <div class="card bg-white rounded-10 border border-white text-center py-5 shadow-sm">
                        <div class="card-body">
                            <div class="rounded-circle bg-light d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px;">
                                <i class="ri-layers-line fs-28 text-muted"></i>
                            </div>
                            <h4 class="fs-16 fw-bold text-dark">Nenhum agrupamento encontrado</h4>
                            <p class="text-sm text-muted mb-0">Não existem capas ou lotes de faturas processados para este município.</p>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    <style>
        .line-clamp-1 {
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .tracking-wide { letter-spacing: 0.05em; }
    </style>
@endsection
