{{-- resources/views/home.blade.php --}}
@extends('layouts.template')

@section('content')
@php
    use Illuminate\Support\Str;
    use App\Models\Demanda;

    $isCitizen = $dashboard['isCitizen'] ?? false;

    $fmtInt  = fn($v) => number_format((int)($v ?? 0), 0, ',', '.');

    $kpi     = $dashboard['kpi']    ?? [];
    $series  = $dashboard['series'] ?? [];

    $totalAbertas     = $kpi['abertasTotal']   ?? 0;
    $totalPendentes   = $kpi['pendentesTotal'] ?? 0;
    $operadoresAtivos = $kpi['operadores']     ?? 0;

    $totais   = $kpi['totais'] ?? [];
    $statusesOrdem = Demanda::$statuses ?? ['pendente','standby','encaminhado','iniciada','concluido'];
    $statusLabels  = [];
    $statusSeries  = [];
    foreach ($statusesOrdem as $st) {
        $statusLabels[] = Str::ucfirst($st);
        $statusSeries[] = (int) ($totais[$st] ?? 0);
    }

    $labMes = $series['meses12']['labels']  ?? [];
    $crMes  = $series['meses12']['criadas'] ?? [];

    $userName  = Str::before(auth()->user()->name ?? 'Usuária', ' ');
    $heroTitle = $isCitizen ? 'PORTAL DO CIDADÃO' : 'Sistema de Gestão de Demandas';
@endphp

<div class="main-content-container overflow-hidden">
  <div class="row">
    <!-- Hero -->
    <div class="col-xxl-6 col-xxxxxl-12">
      <div class="card rounded-10 border-0 mb-4"
           style="background: linear-gradient(100deg, #0F3D25 0%, #155D34 20%, #1B813F 100%);
                  padding:35px 45px; box-shadow:0 8px 28px rgba(11,61,11,0.45);">
        <div class="row align-items-center">
          <div class="col-sm-7">
            <h2 class="fs-26 fw-normal text-white mb-2">{{ $heroTitle }}</h2>
            <h2 class="fs-26 fw-normal text-white mb-2">
              Olá, <span class="fw-900">{{ $userName }}</span>
            </h2>
            <p class="fs-16" style="color:#A5D6A7; margin-bottom:22px;">
              Em aberto: <strong>{{ $fmtInt($totalAbertas) }}</strong> &nbsp;•&nbsp;
              Pendentes: <strong>{{ $fmtInt($totalPendentes) }}</strong>
              @unless($isCitizen)
                &nbsp;•&nbsp; Operadores em ativa: <strong>{{ $fmtInt($operadoresAtivos) }}</strong>
              @endunless
            </p>

            {{-- Cartões de médias: visíveis somente para servidor --}}
            @unless($isCitizen)
              <div class="d-flex flex-wrap gap-3">
                <div class="d-flex rounded-1" style="padding:9px 12px; background:rgba(255,255,255,.1);">
                  <div class="flex-shrink-0">
                    <i class="ri-calendar-line fs-18 text-center rounded-circle d-inline-block"
                       style="background:#A5D6A7; color:#0B3D0B; width:36px; height:36px; line-height:36px;"></i>
                  </div>
                  <div class="flex-grow-1 ms-10">
                    <span class="fs-15" style="color:#C8E6C9;">Média/mês</span>
                    <h2 class="fs-16 mb-0 lh-1 text-white">
                      {{ number_format((float)($kpi['medias']['mes'] ?? 0), 1, ',', '.') }}
                    </h2>
                  </div>
                </div>

                <div class="d-flex rounded-1" style="padding:9px 12px; background:rgba(255,255,255,.1);">
                  <div class="flex-shrink-0">
                    <i class="ri-time-line fs-18 text-center rounded-circle d-inline-block"
                       style="background:#A5D6A7; color:#0B3D0B; width:36px; height:36px; line-height:36px;"></i>
                  </div>
                  <div class="flex-grow-1 ms-10">
                    <span class="fs-15" style="color:#C8E6C9;">Média/dia</span>
                    <h2 class="fs-16 mb-0 lh-1 text-white">
                      {{ number_format((float)($kpi['medias']['dia'] ?? 0), 1, ',', '.') }}
                    </h2>
                  </div>
                </div>

                <div class="d-flex rounded-1" style="padding:9px 12px; background:rgba(255,255,255,.1);">
                  <div class="flex-shrink-0">
                    <i class="ri-bar-chart-2-line fs-18 text-center rounded-circle d-inline-block"
                       style="background:#A5D6A7; color:#0B3D0B; width:36px; height:36px; line-height:36px;"></i>
                  </div>
                  <div class="flex-grow-1 ms-10">
                    <span class="fs-15" style="color:#C8E6C9;">Média/ano</span>
                    <h2 class="fs-16 mb-0 lh-1 text-white">
                      {{ number_format((float)($kpi['medias']['ano'] ?? 0), 1, ',', '.') }}
                    </h2>
                  </div>
                </div>
              </div>
            @endunless
          </div>

          {{-- Botão verde --}}
          <div class="col-sm-5 d-flex justify-content-center align-items-center mt-4 mt-sm-0">
            <a href="{{ route('demanda.create') }}"
               class="btn btn-success fw-semibold d-flex align-items-center justify-content-center shadow-lg"
               style="font-size:18px;border-radius:14px;padding:16px 36px;
                      background:linear-gradient(102deg,#14532D 0%,#166534 45%,#22C55E 100%);
                      color:#fff;box-shadow:0 6px 18px rgba(34,197,94,0.35);transition:all .3s ease;">
              <i class="ri-task-line me-2 fs-22"></i>
              {{ $isCitizen ? 'Registrar minha demanda' : 'Comece a registrar' }}
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Visão rápida (mantida para ambos) -->
    <div class="col-xxl-6 col-xxxxxl-12">
      <div class="card bg-white p-40 rounded-10 border-0 mb-4 position-relative z-1 quick-view-bg" style="padding-top:29px;">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-20">
          <h3 class="text-white fs-26">{{ $isCitizen ? 'Minhas demandas — visão rápida' : 'Visão Rápida' }}</h3>
        </div>

        <div class="card bg-white rounded-10 border-0" style="box-shadow:0 4px 54px 0 rgba(215,231,223,.4);">
          <div class="row g-0">
            <div class="col-sm-6 border-bottom border-border-color-90">
              <div class="card bg-white p-40 rounded-10 border border-white mb-0 position-relative z-1 h-100">
                <div class="d-flex">
                  <div class="flex-grow-1">
                    <h3 class="mb-10 lh-1 fs-14 text-body fw-medium">Pendentes</h3>
                    <h2 class="fs-26 fw-bold mb-10 lh-1">{{ $fmtInt($totais['pendente'] ?? 0) }}</h2>
                    <p class="mb-0 fs-14">Aguardando início/ação</p>
                  </div>
                  <div class="flex-shrink-0 ms-3 position-relative" style="width:64px;">
                    <div class="w-100 position-absolute top-50 translate-middle-y">
                      <i class="ri-hourglass-2-line d-flex justify-content-center align-items-center bg-warning-60 bg-opacity-10 fs-36 text-warning-60 rounded-1" style="width:70px;height:70px;"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-sm-6 border-bottom border-start border-border-color-90">
              <div class="card bg-white p-40 rounded-10 border border-white mb-0 position-relative z-1 h-100">
                <div class="d-flex">
                  <div class="flex-grow-1">
                    <h3 class="mb-10 lh-1 fs-14 text-body fw-medium">Encaminhadas</h3>
                    <h2 class="fs-26 fw-bold mb-10 lh-1">{{ $fmtInt($totais['encaminhado'] ?? 0) }}</h2>
                    <p class="mb-0 fs-14">Com responsável</p>
                  </div>
                  <div class="flex-shrink-0 ms-3 position-relative" style="width:64px;">
                    <div class="w-100 position-absolute top-50 translate-middle-y">
                      <i class="ri-share-forward-line d-flex justify-content-center align-items-center bg-info-50 bg-opacity-10 fs-36 text-info-50 rounded-1" style="width:70px;height:70px;"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-sm-6">
              <div class="card bg-white p-40 rounded-10 border border-white mb-0 position-relative z-1 h-100">
                <div class="d-flex">
                  <div class="flex-grow-1">
                    <h3 class="mb-10 lh-1 fs-14 text-body fw-medium">Iniciadas</h3>
                    <h2 class="fs-26 fw-bold mb-10 lh-1">{{ $fmtInt($totais['iniciada'] ?? 0) }}</h2>
                    <p class="mb-0 fs-14">Em andamento</p>
                  </div>
                  <div class="flex-shrink-0 ms-3 position-relative" style="width:64px;">
                    <div class="w-100 position-absolute top-50 translate-middle-y">
                      <i class="ri-play-circle-line d-flex justify-content-center align-items-center bg-primary-50 bg-opacity-10 fs-36 text-primary-50 rounded-1" style="width:70px;height:70px;"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-sm-6 border-start border-border-color-90">
              <div class="card bg-white p-40 rounded-10 border border-white mb-0 position-relative z-1 h-100">
                <div class="d-flex">
                  <div class="flex-grow-1">
                    <h3 class="mb-10 lh-1 fs-14 text-body fw-medium">Concluídas</h3>
                    <h2 class="fs-26 fw-bold mb-10 lh-1">{{ $fmtInt($totais['concluido'] ?? 0) }}</h2>
                    <p class="mb-0 fs-14">Fechadas no período geral</p>
                  </div>
                  <div class="flex-shrink-0 ms-3 position-relative" style="width:64px;">
                    <div class="w-100 position-absolute top-50 translate-middle-y">
                      <i class="ri-check-line d-flex justify-content-center align-items-center bg-success-90 bg-opacity-10 fs-36 text-success-90 rounded-1" style="width:70px;height:70px;"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>

          </div><!-- /row g-0 -->
        </div><!-- /card -->
      </div>
    </div>
  </div>

  {{-- Se for servidor, mostra gráficos; se for cidadão, esconde tudo isso --}}
  @unless($isCitizen)
    <div class="row">
      <div class="col-xxl-6">
        <div class="card bg-white p-20 rounded-10 border border-white mb-4">
          <h5 class="mb-3">Demandas criadas por mês</h5>
          <div id="chart_demanda_mes"></div>
        </div>
      </div>
      <div class="col-xxl-6">
        <div class="card bg-white p-20 rounded-10 border border-white mb-4">
          <h5 class="mb-3">Distribuição por status</h5>
          <div id="status_pie_wrap">
            <div id="status_donut_chart"></div>
          </div>
          <div id="status_empty" class="text-center text-secondary d-none py-4">Sem dados para exibir.</div>
        </div>
      </div>
      <div class="col-xxl-6">
        <div class="card bg-white p-20 rounded-10 border border-white mb-4">
          <h6 class="mb-2">Série (mini)</h6>
          <div id="mini_spark_1"></div>
        </div>
      </div>
      <div class="col-xxl-6">
        <div class="card bg-white p-20 rounded-10 border border-white mb-4">
          <h6 class="mb-2">Série (mini)</h6>
          <div id="mini_spark_2"></div>
        </div>
      </div>
    </div>
  @endunless
</div>
@endsection

@push('styles')
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/simplebar@latest/dist/simplebar.min.css"/>
  <style>
    .rounded-10 { border-radius: .8rem; }
    .ms-10 { margin-left: 10px; }
    .quick-view-bg { background: linear-gradient(94deg,#36c2a3 0%,#3ec28f 50%, #31b17e 100%); }
  </style>
@endpush

{{-- Scripts só quando NÃO é cidadão --}}
@push('scripts')
  @if (!($dashboard['isCitizen'] ?? false))
    <script src="https://unpkg.com/simplebar@latest/dist/simplebar.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
      const labMes = @json($labMes);
      const crMes  = @json($crMes);
      const statusLabels = @json($statusLabels);
      const statusSeries = @json($statusSeries);

      function mountChart(el, opts){
        const node = document.querySelector(el);
        if(!node) return null;
        const chart = new ApexCharts(node, opts);
        chart.render();
        return chart;
      }

      mountChart('#chart_demanda_mes',{
        chart:{ type:'bar', height:300, toolbar:{show:false}},
        series:[{ name:'Criadas', data:crMes }],
        xaxis:{ categories:labMes },
        dataLabels:{ enabled:false },
        stroke:{ width:2 }
      });

      (function(){
        const soma = (statusSeries || []).reduce((a,b)=>a+(+b||0),0);
        const wrap = document.getElementById('status_pie_wrap');
        const empty= document.getElementById('status_empty');

        if(!soma){
          wrap.classList.add('d-none');
          empty.classList.remove('d-none');
          return;
        }

        mountChart('#status_donut_chart',{
          chart:{ type:'donut', height:320 },
          labels: statusLabels,
          series: statusSeries,
          dataLabels:{ enabled:false },
          legend:{ position:'bottom' }
        });
      })();

      mountChart('#mini_spark_1',{
        chart:{ type:'area', height:90, sparkline:{enabled:true}},
        series:[{ name:'Abertas', data:crMes.slice(-6) }],
        stroke:{ width:2, curve:'smooth' },
        fill:{ opacity:.25 },
        colors:['#5040F4'],
        tooltip:{ enabled:true },
        xaxis:{ categories:labMes.slice(-6) }
      });

      mountChart('#mini_spark_2',{
        chart:{ type:'line', height:90, sparkline:{enabled:true}},
        series:[{ name:'Ativos', data:crMes.slice(-6) }],
        stroke:{ width:2, curve:'smooth' },
        colors:['#22c55e'],
        tooltip:{ enabled:true },
        xaxis:{ categories:labMes.slice(-6) }
      });
    </script>
  @endif
@endpush
