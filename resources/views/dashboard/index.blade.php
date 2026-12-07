{{-- resources/views/dashboard/index.blade.php — painel de indicadores (redesenho dez/2026) --}}
@extends('layouts.template')

@section('content')
@php
  use Carbon\Carbon;

  $fmtInt = fn($n) => number_format((int) ($n ?? 0), 0, ',', '.');
  $fmtDec = fn($n) => number_format((float) ($n ?? 0), 1, ',', '.');
  $pctOf  = fn($a, $b) => $b ? round($a * 100 / $b, 1) : 0;

  $ini = $filtros['ini'] ?? null;
  $fim = $filtros['fim'] ?? null;

  $hoje = now();
  $atalhos = [
    ['nome' => 'Tudo',             'ini' => null, 'fim' => null],
    ['nome' => 'Este mês',         'ini' => $hoje->copy()->startOfMonth()->toDateString(), 'fim' => $hoje->toDateString()],
    ['nome' => 'Últimos 12 meses', 'ini' => $hoje->copy()->startOfMonth()->subMonths(11)->toDateString(), 'fim' => $hoje->toDateString()],
    ['nome' => 'Este ano',         'ini' => $hoje->copy()->startOfYear()->toDateString(), 'fim' => $hoje->toDateString()],
  ];
  $periodoTxt = ($ini || $fim)
    ? ($ini ? Carbon::parse($ini)->format('d/m/Y') : 'início') . ' a ' . ($fim ? Carbon::parse($fim)->format('d/m/Y') : 'hoje')
    : 'Todo o período';

  $c = $cards;
  $total = (int) $c['total'];

  $status = [
    ['nome' => 'Pendentes',    'n' => $c['pendentes'],    'cor' => '#ea580c', 'st' => 'pendente'],
    ['nome' => 'Em espera',    'n' => $c['standbys'],     'cor' => '#a16207', 'st' => 'standby'],
    ['nome' => 'Encaminhadas', 'n' => $c['encaminhados'], 'cor' => '#2563eb', 'st' => 'encaminhado'],
    ['nome' => 'Iniciadas',    'n' => $c['iniciadas'],    'cor' => '#7c3aed', 'st' => null],
    ['nome' => 'Concluídas',   'n' => $c['concluidas'],   'cor' => '#15803d', 'st' => 'concluido'],
  ];

  $maxMes = max(array_merge([1], array_column($meses, 'total')));
  $maxSec = max(1, (int) ($secretarias->max('total') ?? 0));
  $maxSet = max(1, (int) ($setores->max('total') ?? 0));
  $altura = fn($n) => $n ? max(2, round($n / $maxMes * 220)) : 0;

  $urlLista = fn($st = null) => route('demanda.index', array_filter(['f_status' => $st, 'f_inicio' => $ini, 'f_fim' => $fim]));
@endphp

<div class="sgd-dash">

  {{-- Título + filtro --}}
  <section class="sgd-topo">
    <div>
      <p class="sgd-sub">Painel de indicadores · pela data de início</p>
      <h1 class="sgd-ola">Dashboard</h1>
      <p class="sgd-resumo">{{ $periodoTxt }} · <strong>{{ $fmtInt($total) }}</strong> {{ $total == 1 ? 'demanda' : 'demandas' }}</p>
    </div>
    <form method="GET" action="{{ route('dashboard.index') }}" class="sgd-filtro">
      <div class="sgd-atalhos">
        @foreach($atalhos as $a)
          @php $ativo = $a['ini'] === $ini && $a['fim'] === $fim; @endphp
          <a href="{{ route('dashboard.index', array_filter(['ini' => $a['ini'], 'fim' => $a['fim']])) }}" class="sgd-pill {{ $ativo ? 'sgd-pill-ativo' : '' }}">{{ $a['nome'] }}</a>
        @endforeach
      </div>
      <div class="sgd-datas">
        <label>De <input type="date" name="ini" value="{{ $ini }}"></label>
        <label>Até <input type="date" name="fim" value="{{ $fim }}"></label>
        <button type="submit" class="sgd-btn sgd-btn-pri">Filtrar</button>
      </div>
    </form>
  </section>

  {{-- Indicadores --}}
  <section class="sgd-cards">
    <div class="sgd-card">
      <div class="sgd-card-cab"><span class="sgd-card-tit">Total de demandas</span><span class="sgd-ico sgd-ico-verde"><i class="ri-list-check-2"></i></span></div>
      <span class="sgd-card-num">{{ $fmtInt($total) }}</span>
      <span class="sgd-card-txt">No período</span>
    </div>
    <div class="sgd-card {{ $c['abertas'] ? 'sgd-card-destaque' : '' }}">
      <div class="sgd-card-cab"><span class="sgd-card-tit">Em aberto</span><span class="sgd-ico sgd-ico-laranja"><i class="ri-hourglass-2-line"></i></span></div>
      <span class="sgd-card-num">{{ $fmtInt($c['abertas']) }}</span>
      <span class="sgd-card-txt">{{ $fmtInt($c['pendentes']) }} ainda sem início</span>
    </div>
    <div class="sgd-card">
      <div class="sgd-card-cab"><span class="sgd-card-tit">Concluídas</span><span class="sgd-ico sgd-ico-verde"><i class="ri-check-line"></i></span></div>
      <span class="sgd-card-num">{{ $fmtDec($c['pct_concl']) }}%</span>
      <span class="sgd-card-txt">{{ $fmtInt($c['concluidas']) }} de {{ $fmtInt($total) }}</span>
    </div>
    <div class="sgd-card">
      <div class="sgd-card-cab"><span class="sgd-card-tit">Tempo médio de solução</span><span class="sgd-ico sgd-ico-azul"><i class="ri-timer-line"></i></span></div>
      <span class="sgd-card-num">{{ $c['tmedio_dias'] !== null ? $fmtDec($c['tmedio_dias']) : '—' }}</span>
      <span class="sgd-card-txt">dias, do início à conclusão</span>
    </div>
  </section>

  {{-- Situação --}}
  <section class="sgd-box">
    <div class="sgd-box-cab"><h2>Situação das demandas</h2><span>{{ $periodoTxt }}</span></div>
    <div class="sgd-pilha sgd-pilha-alta">
      @foreach($status as $s)
        @if($s['n'] > 0)<div style="width: {{ $pctOf($s['n'], $total) }}%; background: {{ $s['cor'] }}" title="{{ $s['nome'] }}: {{ $fmtInt($s['n']) }}"></div>@endif
      @endforeach
    </div>
    <div class="sgd-status-grade">
      @foreach($status as $s)
        <a href="{{ $urlLista($s['st']) }}" class="sgd-status-item">
          <span class="sgd-quad" style="background: {{ $s['cor'] }}"></span>
          <span class="sgd-leg-nome">{{ $s['nome'] }}</span>
          <strong>{{ $fmtInt($s['n']) }}</strong>
          <span class="sgd-leg-pct">{{ number_format($pctOf($s['n'], $total), 1, ',', '.') }}%</span>
        </a>
      @endforeach
    </div>
  </section>

  {{-- Por mês --}}
  <section class="sgd-box">
    <div class="sgd-box-cab">
      <h2>Demandas por mês</h2>
      <div class="sgd-legenda-linha">
        <span><span class="sgd-quad" style="background:#15803d"></span>Concluídas</span>
        <span><span class="sgd-quad" style="background:#2563eb"></span>Em andamento</span>
        <span><span class="sgd-quad" style="background:#ea580c"></span>Pendentes</span>
      </div>
    </div>
    <div class="sgd-barras sgd-barras-altas">
      @foreach($meses as $m)
        <div class="sgd-barra" title="{{ $m['rotulo'] }}/{{ $m['ano'] }}: {{ $fmtInt($m['total']) }} (concluídas {{ $fmtInt($m['concluido']) }}, em andamento {{ $fmtInt($m['andamento']) }}, pendentes {{ $fmtInt($m['pendente']) }})">
          <span class="sgd-barra-val">{{ $m['total'] ? $fmtInt($m['total']) : '' }}</span>
          <div class="sgd-barra-pilha">
            @if($m['pendente'])<div style="height: {{ $altura($m['pendente']) }}px; background:#ea580c"></div>@endif
            @if($m['andamento'])<div style="height: {{ $altura($m['andamento']) }}px; background:#2563eb"></div>@endif
            @if($m['concluido'])<div style="height: {{ $altura($m['concluido']) }}px; background:#15803d"></div>@endif
          </div>
          <span class="sgd-barra-mes">{{ $m['rotulo'] }}</span>
        </div>
      @endforeach
    </div>
  </section>

  {{-- Secretarias e setores --}}
  <section class="sgd-linha">
    @foreach([['Por secretaria', $secretarias, $maxSec], ['Por setor', $setores, $maxSet]] as [$titulo, $lista, $max])
      <div class="sgd-box">
        <div class="sgd-box-cab"><h2>{{ $titulo }}</h2><span>10 com mais demandas</span></div>
        @if($lista->isEmpty())
          <p class="sgd-vazio">Sem demandas no período.</p>
        @else
          <div class="sgd-hbarras">
            @foreach($lista as $r)
              <div class="sgd-hbarra">
                <div class="sgd-hbarra-cab">
                  <span class="sgd-hbarra-nome" title="{{ $r->nome }}">{{ $r->nome }}</span>
                  <span><strong>{{ $fmtInt($r->total) }}</strong> · {{ $fmtInt($r->abertas) }} em aberto</span>
                </div>
                <div class="sgd-hbarra-trilho" style="width: {{ max(2, round($r->total / $max * 100)) }}%">
                  <div style="width: {{ $pctOf($r->concluidas, $r->total) }}%; background:#15803d"></div>
                  <div style="width: {{ $pctOf($r->abertas, $r->total) }}%; background:#ea580c"></div>
                </div>
              </div>
            @endforeach
          </div>
          <p class="sgd-nota"><span class="sgd-quad" style="background:#15803d"></span> concluídas &nbsp; <span class="sgd-quad" style="background:#ea580c"></span> em aberto</p>
        @endif
      </div>
    @endforeach
  </section>

  {{-- Responsáveis --}}
  <section class="sgd-box">
    <div class="sgd-box-cab"><h2>Responsáveis</h2><span>Quem está com mais demandas</span></div>
    @if($responsaveis->isEmpty())
      <p class="sgd-vazio">Sem demandas no período.</p>
    @else
      <div class="table-responsive">
        <table class="sgd-tabela">
          <thead><tr><th>Responsável</th><th class="text-end">Total</th><th class="text-end">Em aberto</th><th class="text-end">Concluídas</th><th class="text-end">% concluídas</th><th class="text-end">Tempo médio</th></tr></thead>
          <tbody>
            @foreach($responsaveis as $r)
              <tr>
                <td class="{{ $r->sem ? 'sgd-alerta' : 'sgd-forte' }}">{{ $r->nome }}</td>
                <td class="text-end">{{ $fmtInt($r->total) }}</td>
                <td class="text-end {{ $r->abertas ? 'sgd-dias' : '' }}">{{ $fmtInt($r->abertas) }}</td>
                <td class="text-end">{{ $fmtInt($r->concluidas) }}</td>
                <td class="text-end">{{ number_format($pctOf($r->concluidas, $r->total), 1, ',', '.') }}%</td>
                <td class="text-end">{{ $r->tmedio !== null ? $fmtDec($r->tmedio) . ' dias' : '—' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>
</div>
@endsection

@push('styles')
  @include('partials.sgd-dash-estilo')
@endpush
