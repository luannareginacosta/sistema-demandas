@extends('layouts.template')

@section('content')
<div class="container-fluid">
  <div class="main-content d-flex flex-column">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
      <h3 class="mb-0">Dashboard de Demandas</h3>
      <form method="GET" class="d-flex gap-2">
        <input type="date" name="ini" value="{{ $filters['ini'] }}" class="form-control" style="max-width: 180px;">
        <input type="date" name="fim" value="{{ $filters['fim'] }}" class="form-control" style="max-width: 180px;">
        <select name="status" class="form-select" style="max-width: 180px;">
          <option value="">Status (todos)</option>
          @foreach (['pendente','iniciada','encaminhado','standby','concluido'] as $st)
            <option value="{{ $st }}" @selected($filters['status']===$st)>{{ ucfirst($st) }}</option>
          @endforeach
        </select>
        <select name="vtipo" class="form-select" style="max-width: 120px;">
          <option value="">Tipo (I/E)</option>
          @foreach (['I','E'] as $tp)
            <option value="{{ $tp }}" @selected($filters['vtipo']===$tp)>{{ $tp }}</option>
          @endforeach
        </select>
        <button class="btn btn-primary">Filtrar</button>
      </form>
    </div>

    {{-- KPIs --}}
    <div class="row g-3 mb-4">
      <div class="col-md-3">
        <div class="card shadow-sm rounded-3 h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <span class="text-secondary">Total de Solicitações</span>
              <i class="ri-folder-2-line"></i>
            </div>
            <h2 class="mt-2 mb-1">{{ number_format($total,0,',','.') }}</h2>
            <small class="text-secondary">Tempo médio: {{ $tempoMedio }}d</small>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card shadow-sm rounded-3 h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <span class="text-secondary">Atendidas</span>
              <i class="ri-checkbox-circle-line"></i>
            </div>
            <h2 class="mt-2 mb-1">{{ number_format($atendidas,0,',','.') }}</h2>
            <small class="text-secondary">{{ $pctAtendidas }}%</small>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card shadow-sm rounded-3 h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <span class="text-secondary">Não atendidas</span>
              <i class="ri-time-line"></i>
            </div>
            <h2 class="mt-2 mb-1">{{ number_format($naoAtendidas,0,',','.') }}</h2>
            <small class="text-secondary">{{ $pctNaoAtendidas }}%</small>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card shadow-sm rounded-3 h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <span class="text-secondary">Tempo médio (dias)</span>
              <i class="ri-timer-line"></i>
            </div>
            <h2 class="mt-2 mb-1">{{ $tempoMedio }}</h2>
            <small class="text-secondary">Somente concluídas</small>
          </div>
        </div>
      </div>
    </div>

    {{-- Série mensal --}}
    <div class="card shadow-sm rounded-3 mb-4">
      <div class="card-body">
        <h5 class="mb-3">Evolução Mensal</h5>
        <div id="chart-mes"></div>
      </div>
    </div>

    <div class="row g-3">
      {{-- Ranking por Departamento (Setor) --}}
      <div class="col-xl-6">
        <div class="card shadow-sm rounded-3 h-100">
          <div class="card-body">
            <h5 class="mb-3">Ranking por Departamento (Setor)</h5>
            <div id="chart-setor"></div>
          </div>
        </div>
      </div>

      {{-- Ranking por Secretária --}}
      <div class="col-xl-6">
        <div class="card shadow-sm rounded-3 h-100">
          <div class="card-body">
            <h5 class="mb-3">Ranking por Secretária</h5>
            <div id="chart-secretaria"></div>
          </div>
        </div>
      </div>

      {{-- Ranking por Tipo de Solicitação (Categoria) --}}
      <div class="col-xl-12">
        <div class="card shadow-sm rounded-3">
          <div class="card-body">
            <h5 class="mb-3">Ranking por Tipo de Solicitação (Categoria)</h5>
            <div id="chart-categoria"></div>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
(function(){
  // Dados do backend
  const labelsMes = @json($labelsMes);
  const serieTotal = @json($seriesTotal);
  const serieAtendidas = @json($seriesAtendidas);
  const serieNaoAtendidas = @json($seriesNaoAtendidas);
  const serieTempoMedio = @json($seriesTempoMedio);

  // Chart mensal (colunas + linha de tempo médio)
  new ApexCharts(document.querySelector("#chart-mes"), {
    chart: { type: 'line', height: 340, toolbar: { show: false } },
    series: [
      { name: 'Total', type: 'column', data: serieTotal },
      { name: 'Atendidas', type: 'column', data: serieAtendidas },
      { name: 'Não atendidas', type: 'column', data: serieNaoAtendidas },
      { name: 'Tempo médio (d)', type: 'line', data: serieTempoMedio },
    ],
    xaxis: { categories: labelsMes },
    dataLabels: { enabled: false },
    stroke: { width: [0,0,0,3] }
  }).render();

  // Helpers para rankings em barras horizontais
  function buildBarHorizontal(el, labels, series, title){
    new ApexCharts(document.querySelector(el), {
      chart: { type: 'bar', height: 360, toolbar: { show: false } },
      plotOptions: { bar: { horizontal: true } },
      series: [{ name: title, data: series }],
      xaxis: { categories: labels },
      dataLabels: { enabled: true }
    }).render();
  }

  // Setor
  const setores = @json($porSetor);
  buildBarHorizontal('#chart-setor',
    setores.map(x => (x.setor || '—')),
    setores.map(x => Number(x.total || 0)),
    'Solicitações');

  // Secretária
  const secretarias = @json($porSecretaria);
  buildBarHorizontal('#chart-secretaria',
    secretarias.map(x => (x.secretaria || '—')),
    secretarias.map(x => Number(x.total || 0)),
    'Solicitações');

  // Categoria
  const categorias = @json($porCategoria);
  buildBarHorizontal('#chart-categoria',
    categorias.map(x => (x.categoria || '—')),
    categorias.map(x => Number(x.total || 0)),
    'Solicitações');
})();
</script>
@endpush
