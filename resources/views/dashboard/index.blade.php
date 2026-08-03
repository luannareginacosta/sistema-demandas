@extends('layouts.template')
@section('content')

@php
  use Carbon\Carbon;

  // Helpers
  $fmtInt  = fn($n) => number_format((int)($n ?? 0), 0, ',', '.');
  $fmtDec1 = fn($n) => number_format((float)($n ?? 0), 1, ',', '.');

  // Totais (aceita singular/plural)
  $totalAll     = (int)($cards['total']        ?? 0);
  $totalPend    = (int)($cards['pendente']     ?? $cards['pendentes']    ?? 0);
  $totalEncam   = (int)($cards['encaminhado']  ?? 0);
  $totalStandby = (int)($cards['standby']      ?? 0);
  $totalConc    = (int)($cards['concluido']    ?? $cards['concluidas']   ?? 0);

  $totalAbertas   = $totalPend + $totalEncam + $totalStandby;
  $ticketPercent  = $totalAll > 0 ? round(($totalConc / $totalAll) * 100, 2) : 0;

  // Série mensal
  $serieMes = collect($demandasMes ?? []);
  $mediaMes = (float) round($serieMes->avg('total') ?? 0, 1);
  $mediaAno = (float) round($mediaMes * 12, 1);

  // Média/dia
  $ini = $filtros['ini'] ?? null; 
  $fim = $filtros['fim'] ?? null;
  $diasNoPeriodo = 30;
  if ($ini && $fim) {
    try {
      $d1 = Carbon::parse($ini); 
      $d2 = Carbon::parse($fim);
      $diasNoPeriodo = max(1, $d1->diffInDays($d2) + 1);
    } catch (\Throwable $e) {}
  }
  $mediaDia = (float) round(($totalAll) / max(1, $diasNoPeriodo), 1);
@endphp

<div class="main-content-container overflow-hidden">

  {{-- LINHA: 4 KPIs --}}
  <div class="row">
    <div class="col-xxl-3 col-lg-6">
      <div class="card bg-white p-20 py-30 rounded-10 border border-white mb-4">
        <i class="ri-list-check-2 d-flex justify-content-center align-items-center fs-28 text-primary mb-3 rounded-1"
           style="width:50px;height:50px;box-shadow:0 4px 20px rgba(232,231,244,.7);"></i>
        <h3 class="mb-12 lh-1 fs-14 text-body">Total</h3>
        <h2 class="fs-26 fw-bold mb-0 lh-1">{{ $fmtInt($totalAll) }}</h2>
      </div>
    </div>
    <div class="col-xxl-3 col-lg-6">
      <div class="card bg-white p-20 py-30 rounded-10 border border-white mb-4">
        <i class="ri-time-line d-flex justify-content-center align-items-center fs-28 text-primary mb-3 rounded-1"
           style="width:50px;height:50px;box-shadow:0 4px 20px rgba(232,231,244,.7);"></i>
        <h3 class="mb-12 lh-1 fs-14 text-body">Total pendente</h3>
        <h2 class="fs-26 fw-bold mb-0 lh-1">{{ $fmtInt($totalPend) }}</h2>
      </div>
    </div>
    <div class="col-xxl-3 col-lg-6">
      <div class="card bg-white p-20 py-30 rounded-10 border border-white mb-4">
        <i class="ri-task-line d-flex justify-content-center align-items-center fs-28 text-success mb-3 rounded-1"
           style="width:50px;height:50px;box-shadow:0 4px 20px rgba(232,231,244,.7);"></i>
        <h3 class="mb-12 lh-1 fs-14 text-body">Total concluída</h3>
        <h2 class="fs-26 fw-bold mb-0 lh-1">{{ $fmtInt($totalConc) }}</h2>
      </div>
    </div>
    <div class="col-xxl-3 col-lg-6">
      <div class="card bg-white p-20 py-30 rounded-10 border border-white mb-4">
        <i class="ri-percent-line d-flex justify-content-center align-items-center fs-28 text-warning mb-3 rounded-1"
           style="width:50px;height:50px;box-shadow:0 4px 20px rgba(232,231,244,.7);"></i>
        <h3 class="mb-12 lh-1 fs-14 text-body">% Concluídas</h3>
        <h2 class="fs-26 fw-bold mb-0 lh-1">{{ number_format($ticketPercent,2,',','.') }}%</h2>
      </div>
    </div>
  </div>

  {{-- GRÁFICOS --}}
  <div class="row">
    <div class="col-12">

      {{-- Abertas por Mês --}}
      <div class="card bg-white rounded-10 border border-white p-20">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h3 class="mb-0">Abertas por Mês</h3>
          <small class="text-secondary">Pendente, Encaminhado, Standby e Concluído • Linha: Total</small>
        </div>
        <div id="chart_combo_empilhado" style="min-height:360px;"></div>
      </div>

      {{-- Quantidade por Setor (Ano) --}}
      <div class="card bg-white rounded-10 border border-white p-20 mt-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h3 class="mb-0">Quantidade por Setor</h3>
          <small class="text-secondary">Total de demandas por setor no ano corrente</small>
        </div>
        <div id="barras_setor_ano" style="min-height:360px;"></div>
      </div>

      {{-- Distribuição Geral (Pizza) --}}
      <div class="card bg-white rounded-10 border border-white p-20 mt-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h3 class="mb-0">Distribuição Geral</h3>
          <small class="text-secondary">Pendente x Encaminhado x Standby x Concluído</small>
        </div>
        <div id="grafico_pizza_status" style="min-height:330px;"></div>
      </div>

    </div>
  </div>
</div>

{{-- ApexCharts --}}
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
  const dataUrl = @json(route('dashboard.data', request()->only(['ini','fim'])));

  let payload = null;
  try {
    const res = await fetch(dataUrl);
    payload = await res.json();
  } catch (e) {
    payload = null;
  }

  const serie = Array.isArray(payload?.serie_mes) ? payload.serie_mes : [];

  // ==== FIX TIMEZONE: não use new Date(); parseie ym como string ====
  const meses = ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
  const parseYm = (ym) => {
    // aceita 'YYYY-MM' ou 'YYYY-MM-01'
    const parts = String(ym).split('-');
    const ano = Number(parts[0]) || 0;
    const mes = Math.max(1, Math.min(12, parseInt(parts[1] || '1', 10)));
    return { ano, mes };
  };

  // =========================
  // Abertas por Mês (stacked)
  // =========================
  const categorias = serie.map(i => {
    const { ano, mes } = parseYm(i.ym);
    return `${meses[mes - 1]}/${ano}`;
  });

  // séries por status
  const pendentes     = serie.map(i => Number(i.pendente)    || 0);
  const encaminhados  = serie.map(i => Number(i.encaminhado) || 0);
  const standbys      = serie.map(i => Number(i.standby)     || 0);
  const concluidas    = serie.map(i => Number(i.concluido)   || 0);

  // total por mês (usa i.total se vier; senão soma as séries)
  const totais = serie.map((i, idx) => {
    const t = Number(i.total);
    if (!Number.isNaN(t) && t > 0) return t;
    return pendentes[idx] + encaminhados[idx] + standbys[idx] + concluidas[idx];
  });

  const elCombo = document.querySelector('#chart_combo_empilhado');
  if (elCombo) {
    new ApexCharts(elCombo, {
      chart: { height: 360, stacked: true, toolbar: { show:false } },
      series: [
        { name: 'Pendente',    type: 'bar',  data: pendentes },
        { name: 'Encaminhado', type: 'bar',  data: encaminhados },
        { name: 'Standby',     type: 'bar',  data: standbys },
        { name: 'Concluído',   type: 'bar',  data: concluidas },
        { name: 'Total',       type: 'line', data: totais }
      ],
      xaxis: { categories: categorias, axisBorder:{show:false}, axisTicks:{show:false} },
      stroke: { width: [0,0,0,0,3] },
      dataLabels: { enabled: false },
      // cores: pendente, encaminhado, standby, concluído, total(linha)
      colors: ['#f59e0b','#2563eb','#a855f7','#16a34a','#111827'],
      fill: { opacity: [0.95,0.95,0.95,0.95,1] },
      grid: { strokeDashArray: 4, borderColor:'rgba(17,24,39,0.08)' },
      legend: { position:'top', horizontalAlign:'right' },
      tooltip: { y:{ formatter:v=>Number(v).toLocaleString('pt-BR') } }
    }).render();
  }

  // ==================================
  // Distribuição Geral (pizza 4 status)
  // ==================================
  const pendGeral   = Number(payload?.status?.pendente    ?? 0);
  const encamGeral  = Number(payload?.status?.encaminhado ?? 0);
  const standGeral  = Number(payload?.status?.standby     ?? 0);
  const conclGeral  = Number(payload?.status?.concluido   ?? 0);
  const totalGeral  = pendGeral + encamGeral + standGeral + conclGeral;

  const elPizza = document.querySelector("#grafico_pizza_status");
  if (elPizza) {
    new ApexCharts(elPizza, {
      chart: { type: 'donut', height: 330 },
      series: [pendGeral, encamGeral, standGeral, conclGeral],
      labels: ['Pendente', 'Encaminhado', 'Standby', 'Concluído'],
      colors: ['#f59e0b','#2563eb','#a855f7','#22c55e'],
      legend: {
        position: 'bottom',
        labels: { colors: '#6b7280' }
      },
      stroke: { show: true, width: 2, colors: ['#fff'] },
      dataLabels: {
        enabled: true,
        style: { fontSize: '13px', fontWeight: '700', colors: ['#fff'] },
        dropShadow: { enabled: true, top: 1, left: 1, blur: 2, opacity: 0.35 },
        formatter: function (percent, opts) {
          const valAbs = opts.w.globals.series[opts.seriesIndex] || 0;
          return `${Math.round(percent)}% • ${valAbs.toLocaleString('pt-BR')}`;
        }
      },
      plotOptions: {
        pie: {
          donut: {
            size: '65%',
            labels: {
              show: true,
              name: { show: true, fontSize: '14px', offsetY: 8, color: '#6b7280' },
              value: {
                show: true, fontSize: '22px', fontWeight: 700, color: '#6b7280',
                formatter: (val) => Number(val).toLocaleString('pt-BR')
              },
              total: {
                show: true, label: 'Total', color: '#6b7280',
                formatter: () => totalGeral.toLocaleString('pt-BR')
              }
            }
          }
        }
      },
      tooltip: { y: { formatter: (val) => val.toLocaleString('pt-BR') } }
    }).render();
  }

  // ==========================================
  // Quantidade por Setor (somando ano corrente)
  // ==========================================
  const elSetorAno = document.querySelector('#barras_setor_ano');
  if (elSetorAno) {
    const anoAtual = new Date().getFullYear();
    const sm = Array.isArray(payload?.setores_mes) ? payload.setores_mes : [];

    const porSetor = new Map();
    for (const r of sm) {
      const ym = r?.ym;
      if (!ym) continue;
      const y = Number(String(ym).slice(0, 4));
      if (y !== anoAtual) continue;

      const setor = r?.setor || 'Sem setor';
      const total = Number(r?.total || 0);
      porSetor.set(setor, (porSetor.get(setor) || 0) + total);
    }

    // fallback: se não houver dados do ano, usa os últimos 12 ym disponíveis
    if (porSetor.size === 0 && sm.length) {
      const yms = [...new Set(sm.map(r => r.ym))].sort();
      const ultimos = yms.slice(-12);
      const porSetor12m = new Map();
      for (const r of sm) {
        if (!ultimos.includes(r.ym)) continue;
        const setor = r?.setor || 'Sem setor';
        const total = Number(r?.total || 0);
        porSetor12m.set(setor, (porSetor12m.get(setor) || 0) + total);
      }
      if (porSetor12m.size) {
        porSetor.clear();
        porSetor12m.forEach((v,k)=>porSetor.set(k,v));
      }
    }

    const itens = Array.from(porSetor.entries()).sort((a,b)=>b[1]-a[1]);
    const categoriasSetor = itens.map(i => i[0]);
    const dadosSetor      = itens.map(i => i[1]);

    new ApexCharts(elSetorAno, {
      chart: { type: 'bar', height: 360, toolbar: { show: false }, foreColor: '#444' },
      series: [{ name: 'Demandas', data: dadosSetor }],
      xaxis: {
        categories: categoriasSetor,
        labels: { rotate: -10, style: { fontSize: '13px', colors: Array(categoriasSetor.length).fill('#444') } }
      },
      yaxis: {
        labels: { style: { colors: ['#444'], fontSize: '13px', fontWeight: 600 } },
        title: { text: 'Setores', style: { color: '#444', fontSize: '14px' } }
      },
      plotOptions: {
        bar: { horizontal: true, barHeight: '70%', borderRadius: 6 }
      },
      dataLabels: {
        enabled: true,
        style: { fontSize: '13px', fontWeight: '600', colors: ['#444'] },
        formatter: (val) => val > 0 ? val.toLocaleString('pt-BR') : ''
      },
      colors: ['#15803d'],
      tooltip: {
        theme: 'light',
        style: { fontSize: '13px', color: '#444' },
        y: { formatter: (v) => v.toLocaleString('pt-BR') }
      },
      grid: { borderColor: 'rgba(0,0,0,0.08)', strokeDashArray: 3 },
      legend: {
        position: 'right',
        labels: { colors: '#444' }
      }
    }).render();
  }
});
</script>

@endsection
