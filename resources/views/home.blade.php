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
                @php $dias = (int) $d->created_at?->diffInDays(now()); @endphp
                <tr>
                  <td class="sgd-forte">{{ $d->protocolo ?: '#'.$d->id }}</td>
                  <td>{{ Str::limit($d->titulo, 50) }}</td>
                  <td>{{ $d->solicitante->nome ?? '—' }}</td>
                  <td>{{ $d->secretaria->sigla ?? $d->secretaria->nome ?? '—' }}</td>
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
<style>
  .sgd-dash{display:flex;flex-direction:column;gap:20px;color:#1c2b22;margin-bottom:24px}
  .sgd-dash a{text-decoration:none}
  .sgd-topo{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px}
  .sgd-sub{margin:0 0 4px;font-size:14px;color:#5b6b62}
  .sgd-ola{margin:0;font-size:30px;font-weight:600;color:#10291b}
  .sgd-resumo{margin:6px 0 0;font-size:15px;color:#334139}
  .sgd-alerta{color:#9a3412}
  .sgd-acoes{display:flex;gap:10px;flex-wrap:wrap}
  .sgd-btn{display:inline-flex;align-items:center;gap:6px;height:44px;padding:0 18px;border-radius:10px;font-weight:600;font-size:15px}
  .sgd-btn-pri{background:#15803d;color:#fff!important}.sgd-btn-pri:hover{background:#166534}
  .sgd-btn-sec{background:#fff;color:#14532d!important;border:1px solid #cfd8d3}.sgd-btn-sec:hover{border-color:#15803d}
  .sgd-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px}
  .sgd-card{background:#fff;border:1px solid #e3e8e5;border-radius:14px;padding:18px;display:flex;flex-direction:column;gap:8px}
  .sgd-card-destaque{border-color:#f3c9a8}
  .sgd-card-destaque .sgd-card-tit{color:#7c2d12}
  .sgd-card-cab{display:flex;justify-content:space-between;align-items:center}
  .sgd-card-tit{font-size:14px;font-weight:500;color:#334139}
  .sgd-card-num{font-size:34px;font-weight:700;color:#10291b;line-height:1.1}
  .sgd-card-txt{font-size:13px;color:#5b6b62}
  .sgd-ico{width:38px;height:38px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:20px}
  .sgd-ico-laranja{background:#fde7d7;color:#c2410c}.sgd-ico-azul{background:#e0eefc;color:#1d4ed8}
  .sgd-ico-roxo{background:#ece9fe;color:#6d28d9}.sgd-ico-verde{background:#e3f4e8;color:#15803d}
  .sgd-link{font-size:13px;font-weight:600;color:#15803d}.sgd-link:hover{color:#14532d}
  .sgd-link-alerta{color:#c2410c}
  .sgd-faixa{background:#14532d;color:#fff;border-radius:14px;padding:18px 22px;display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px}
  .sgd-faixa div{display:flex;flex-direction:column;gap:2px}
  .sgd-faixa span{font-size:13px;color:#c7e6d2}.sgd-faixa strong{font-size:24px;font-weight:700}
  .sgd-linha{display:flex;flex-wrap:wrap;gap:16px}
  .sgd-box{flex:1 1 300px;background:#fff;border:1px solid #e3e8e5;border-radius:14px;padding:20px;display:flex;flex-direction:column;gap:14px;min-width:0}
  .sgd-box-largo{flex:2 1 460px}
  .sgd-box-cab{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
  .sgd-box-cab h2{margin:0;font-size:16px;font-weight:600;color:#1c2b22}
  .sgd-box-cab span{font-size:13px;color:#5b6b62}
  .sgd-barras{height:220px;display:flex;align-items:flex-end;gap:8px;border-bottom:1px solid #e3e8e5;padding-bottom:6px}
  .sgd-barra{flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;min-width:0}
  .sgd-barra-col{width:100%;max-width:34px;background:#86c99c;border-radius:6px 6px 2px 2px}
  .sgd-barra:hover .sgd-barra-col{background:#15803d}
  .sgd-barra-val{font-size:11px;color:#334139}
  .sgd-barra-mes{font-size:11px;color:#5b6b62;text-transform:lowercase}
  .sgd-pilha{display:flex;height:14px;border-radius:99px;overflow:hidden;background:#eef1ef}
  .sgd-legenda{display:flex;flex-direction:column;gap:10px;font-size:14px}
  .sgd-legenda a{display:flex;align-items:center;gap:8px;color:#1c2b22}
  .sgd-quad{width:10px;height:10px;border-radius:3px}
  .sgd-leg-nome{flex:1}.sgd-leg-pct{width:52px;text-align:right;color:#5b6b62}
  .sgd-aviso{margin:0;font-size:13px;color:#7c2d12;background:#fff4ec;border-radius:10px;padding:10px 12px}
  .sgd-tabela{width:100%;border-collapse:collapse;font-size:14px;min-width:640px}
  .sgd-tabela th{padding:8px;font-size:12px;font-weight:500;color:#5b6b62;text-align:left}
  .sgd-tabela td{padding:10px 8px;border-top:1px solid #eef1ef}
  .sgd-forte{font-weight:600}.sgd-dias{color:#9a3412}
  .sgd-vazio{margin:0;color:#5b6b62;font-size:14px}
</style>
@endpush
