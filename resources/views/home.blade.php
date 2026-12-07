{{-- resources/views/home.blade.php — tela inicial (redesenho dez/2026) --}}
@extends('layouts.template')

@section('content')
@php
    use Illuminate\Support\Str;

    $isCitizen = $dashboard['isCitizen'] ?? false;
    $fmtInt  = fn($v) => number_format((int)($v ?? 0), 0, ',', '.');
    $fmtDec  = fn($v) => number_format((float)($v ?? 0), 1, ',', '.');

    $kpi     = $dashboard['kpi']    ?? [];
    $series  = $dashboard['series'] ?? [];
    $totais  = $kpi['totais'] ?? [];

    $totalAbertas     = (int) ($kpi['abertasTotal']   ?? 0);
    $totalPendentes   = (int) ($kpi['pendentesTotal'] ?? 0);
    $operadoresAtivos = (int) ($kpi['operadores']     ?? 0);
    $medias           = $kpi['medias'] ?? [];

    // Cartões de status
    $cards = [
        ['st' => 'pendente',    'titulo' => 'Pendentes',    'texto' => 'Aguardando início ou ação', 'icone' => 'ri-hourglass-2-line',   'cor' => 'laranja'],
        ['st' => 'encaminhado', 'titulo' => 'Encaminhadas', 'texto' => 'Com responsável definido',  'icone' => 'ri-share-forward-line', 'cor' => 'azul'],
        ['st' => 'iniciada',    'titulo' => 'Iniciadas',    'texto' => 'Em andamento',              'icone' => 'ri-play-circle-line',   'cor' => 'roxo'],
        ['st' => 'concluido',   'titulo' => 'Concluídas',   'texto' => 'Fechadas no período geral', 'icone' => 'ri-check-line',         'cor' => 'verde'],
    ];

    // Onde estão as abertas
    $partes = [
        ['st' => 'pendente',    'nome' => 'Pendentes',    'cor' => '#ea580c'],
        ['st' => 'standby',     'nome' => 'Em espera',    'cor' => '#a16207'],
        ['st' => 'encaminhado', 'nome' => 'Encaminhadas', 'cor' => '#2563eb'],
        ['st' => 'iniciada',    'nome' => 'Iniciadas',    'cor' => '#7c3aed'],
    ];
    $somaAbertas = 0;
    foreach ($partes as $i => $p) {
        $partes[$i]['n'] = (int) ($totais[$p['st']] ?? 0);
        $somaAbertas += $partes[$i]['n'];
    }
    $partes = array_values(array_filter($partes, fn($p) => $p['n'] > 0 || in_array($p['st'], ['pendente','encaminhado','iniciada'])));
    $pct = fn($n) => $somaAbertas ? round($n * 100 / $somaAbertas, 1) : 0;
    $pctPend = $pct((int) ($totais['pendente'] ?? 0));

    // Barras por mês (desenhadas no servidor, sem depender de JS)
    $labMes = $series['meses12']['labels']  ?? [];
    $crMes  = $series['meses12']['criadas'] ?? [];
    $maxMes = max(array_merge([1], $crMes));

    $pendentesAntigas = $dashboard['pendentesAntigas'] ?? collect();

    $userName = Str::before(auth()->user()->name ?? 'Usuária', ' ');
    $hojeTxt  = Str::ucfirst(now()->locale('pt_BR')->isoFormat('dddd, D [de] MMMM'));
    $urlLista = fn($st = null) => route('demanda.index', $st ? ['f_status' => $st] : []);
@endphp

<div class="sgd-dash">

  {{-- Saudação + ações --}}
  <section class="sgd-topo">
    <div>
      <p class="sgd-sub">{{ $isCitizen ? 'Portal do Cidadão' : 'Sistema de Gestão de Demandas' }} · {{ $hojeTxt }}</p>
      <h1 class="sgd-ola">Olá, {{ $userName }}</h1>
      @if($isCitizen)
        <p class="sgd-resumo">Você tem <strong>{{ $fmtInt($totalAbertas) }}</strong> {{ $totalAbertas == 1 ? 'demanda em aberto' : 'demandas em aberto' }}.</p>
      @elseif($totalPendentes > 0)
        <p class="sgd-resumo"><strong class="sgd-alerta">{{ $fmtInt($totalPendentes) }} {{ $totalPendentes == 1 ? 'demanda aguarda' : 'demandas aguardam' }} início.</strong>
          {{ $fmtInt($operadoresAtivos) }} {{ $operadoresAtivos == 1 ? 'operador está ativo' : 'operadores estão ativos' }} agora.</p>
      @else
        <p class="sgd-resumo">Nenhuma demanda pendente. {{ $fmtInt($operadoresAtivos) }} operadores ativos.</p>
      @endif
    </div>
    <div class="sgd-acoes">
      @unless($isCitizen)
        <a href="{{ $urlLista('pendente') }}" class="sgd-btn sgd-btn-sec">Ver pendentes</a>
      @endunless
      <a href="{{ route('demanda.create') }}" class="sgd-btn sgd-btn-pri">
        <i class="ri-add-line"></i> {{ $isCitizen ? 'Registrar minha demanda' : 'Nova demanda' }}
      </a>
    </div>
  </section>

  {{-- Cartões de status --}}
  <section class="sgd-cards">
    @foreach($cards as $c)
      @php $n = (int) ($totais[$c['st']] ?? 0); $destaque = $c['st'] === 'pendente' && $n > 0 && !$isCitizen; @endphp
      <div class="sgd-card {{ $destaque ? 'sgd-card-destaque' : '' }}">
        <div class="sgd-card-cab">
          <span class="sgd-card-tit">{{ $c['titulo'] }}</span>
          <span class="sgd-ico sgd-ico-{{ $c['cor'] }}"><i class="{{ $c['icone'] }}"></i></span>
        </div>
        <span class="sgd-card-num">{{ $fmtInt($n) }}</span>
        <span class="sgd-card-txt">{{ $c['texto'] }}</span>
        <a href="{{ $urlLista($c['st']) }}" class="sgd-link {{ $destaque ? 'sgd-link-alerta' : '' }}">{{ $destaque ? 'Distribuir agora' : 'Ver lista' }} →</a>
      </div>
    @endforeach
  </section>

  @unless($isCitizen)
    {{-- Médias --}}
    <section class="sgd-faixa">
      <div><span>Em aberto</span><strong>{{ $fmtInt($totalAbertas) }}</strong></div>
      <div><span>Média por dia</span><strong>{{ $fmtDec($medias['dia'] ?? 0) }}</strong></div>
      <div><span>Média por mês</span><strong>{{ $fmtDec($medias['mes'] ?? 0) }}</strong></div>
      <div><span>Média por ano</span><strong>{{ $fmtDec($medias['ano'] ?? 0) }}</strong></div>
      <div><span>Operadores ativos</span><strong>{{ $fmtInt($operadoresAtivos) }}</strong></div>
    </section>

    <section class="sgd-linha">
      {{-- Criadas por mês --}}
      <div class="sgd-box sgd-box-largo">
        <div class="sgd-box-cab"><h2>Demandas criadas por mês</h2><span>Últimos 12 meses</span></div>
        <div class="sgd-barras">
          @foreach($crMes as $i => $v)
            <div class="sgd-barra" title="{{ $labMes[$i] ?? '' }}: {{ $fmtInt($v) }}">
              <span class="sgd-barra-val">{{ $v ? $fmtInt($v) : '' }}</span>
              <div class="sgd-barra-col" style="height: {{ max(2, round($v / $maxMes * 170)) }}px"></div>
              <span class="sgd-barra-mes">{{ Str::before($labMes[$i] ?? '', '/') }}</span>
            </div>
          @endforeach
        </div>
      </div>

      {{-- Onde estão as abertas --}}
      <div class="sgd-box">
        <div class="sgd-box-cab"><h2>Onde estão as {{ $fmtInt($somaAbertas) }} em aberto</h2></div>
        <div class="sgd-pilha">
          @foreach($partes as $p)
            @if($p['n'] > 0)<div style="width: {{ $pct($p['n']) }}%; background: {{ $p['cor'] }}"></div>@endif
          @endforeach
        </div>
        <div class="sgd-legenda">
          @foreach($partes as $p)
            <a href="{{ $urlLista($p['st'] === 'iniciada' ? null : $p['st']) }}">
              <span class="sgd-quad" style="background: {{ $p['cor'] }}"></span>
              <span class="sgd-leg-nome">{{ $p['nome'] }}</span>
              <strong>{{ $fmtInt($p['n']) }}</strong>
              <span class="sgd-leg-pct">{{ number_format($pct($p['n']), 1, ',', '.') }}%</span>
            </a>
          @endforeach
        </div>
        @if($pctPend >= 50)
          <p class="sgd-aviso">{{ number_format($pctPend, 0, ',', '.') }}% das demandas em aberto ainda não foram distribuídas.</p>
        @endif
      </div>
    </section>

    {{-- Pendentes há mais tempo --}}
    <section class="sgd-box">
      <div class="sgd-box-cab"><h2>Pendentes há mais tempo</h2>
        @if($totalPendentes > 0)<a href="{{ $urlLista('pendente') }}" class="sgd-link">Ver todas as {{ $fmtInt($totalPendentes) }} →</a>@endif
      </div>
      @if($pendentesAntigas->isEmpty())
        <p class="sgd-vazio">Nenhuma demanda pendente.</p>
      @else
        <div class="table-responsive">
          <table class="sgd-tabela">
            <thead><tr><th>Protocolo</th><th>Demanda</th><th>Solicitante</th><th>Secretaria</th><th>Aberta há</th><th></th></tr></thead>
            <tbody>
              @foreach($pendentesAntigas as $d)
                @php
                  $desde = $d->data_inicio ?? $d->created_at;
                  $dias  = $desde ? (int) floor(abs($desde->copy()->startOfDay()->diffInDays(now()->startOfDay()))) : 0;
                  $sec   = $d->secretaria ?? $d->setor?->secretaria;
                @endphp
                <tr>
                  <td class="sgd-forte">{{ $d->protocolo ?: '#'.$d->id }}</td>
                  <td>{{ Str::limit($d->titulo, 50) }}</td>
                  <td>{{ $d->solicitante->nome ?? '—' }}</td>
                  <td>{{ $sec?->sigla ?: ($sec?->nome ?: '—') }}</td>
                  <td class="sgd-dias">{{ $dias }} {{ $dias == 1 ? 'dia' : 'dias' }}</td>
                  <td class="text-end"><a href="{{ route('demanda.show', $d) }}" class="sgd-link">Abrir</a></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>
  @endunless
</div>
@endsection

@push('styles')
  @include('partials.sgd-dash-estilo')
@endpush
