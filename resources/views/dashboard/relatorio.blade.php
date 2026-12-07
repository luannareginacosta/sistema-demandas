{{-- resources/views/dashboard/relatorio.blade.php — relatório de demandas (padrão de relatório do SGF) --}}
@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Storage;

    $fmtInt = fn($n) => number_format((int) ($n ?? 0), 0, ',', '.');
    $fmtDec = fn($n) => number_format((float) ($n ?? 0), 1, ',', '.');
    $pctOf  = fn($a, $b) => $b ? round($a * 100 / $b, 1) : 0;
    $data   = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';

    // Logo: a da base ativa; senão a do município; senão a do SGDemandas
    $logoSgd = asset('assets/images/sgd-logo.png');
    $logo = asset('assets/images/sgd-favicon.png');
    if (session('cliente_logo') && Storage::disk('public')->exists(session('cliente_logo'))) {
        $logo = asset('storage/' . session('cliente_logo'));
    } else {
        $mun = \App\Models\Municipio::first();
        if ($mun && $mun->foto && Storage::disk('public')->exists($mun->foto)) $logo = asset('storage/' . $mun->foto);
    }

    $codigo = 'SGD-' . strtoupper(substr(md5($titulo . json_encode($filtros) . now()->format('YmdHi')), 0, 6));

    $nomesStatus = ['pendente' => 'Pendente', 'standby' => 'Em espera', 'encaminhado' => 'Encaminhada', 'iniciada' => 'Iniciada', 'concluido' => 'Concluída'];
    $c = $cards;
    $tot = (int) $c['total'];
    $status = [
        ['nome' => 'Pendentes',    'n' => $c['pendentes'],    'cor' => '#ea580c'],
        ['nome' => 'Em espera',    'n' => $c['standbys'],     'cor' => '#a16207'],
        ['nome' => 'Encaminhadas', 'n' => $c['encaminhados'], 'cor' => '#2563eb'],
        ['nome' => 'Iniciadas',    'n' => $c['iniciadas'],    'cor' => '#7c3aed'],
        ['nome' => 'Concluídas',   'n' => $c['concluidas'],   'cor' => '#15803d'],
    ];
    $maxMes = max(array_merge([1], array_column($meses, 'total')));
    $altura = fn($n) => $n ? max(1, round($n / $maxMes * 120)) : 0;
    $maxSec = max(1, (int) ($secretarias->max('total') ?? 0));
    $maxSet = max(1, (int) ($setores->max('total') ?? 0));
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    <link rel="icon" href="{{ asset('assets/images/sgd-favicon.png') }}">
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { background:#eef2f0; color:#111827; font-family: Arial, Helvetica, sans-serif; font-size:10.5px; margin:0; padding:24px; }
        .actions { display:flex; justify-content:flex-end; margin:0 auto 12px; max-width:1120px; }
        .actions button { background:#14532d; border:0; border-radius:6px; color:#fff; cursor:pointer; font-weight:700; padding:10px 14px; }
        .sheet { background:#fff; border-radius:8px; box-shadow:0 14px 40px rgba(15,23,42,.16); margin:0 auto; max-width:1120px; min-height:780px; padding:24px 28px; }
        .top-rule { background:#14532d; height:5px; margin:-24px -28px 18px; }
        .report-header { align-items:flex-start; border-bottom:1px solid #b9d3c2; display:grid; gap:22px; grid-template-columns:170px 1fr 190px; padding-bottom:14px; }
        .brand img { height:78px; object-fit:contain; width:150px; }
        .title-box h1 { color:#14532d; font-size:22px; letter-spacing:.02em; line-height:1.1; margin:0 0 7px; text-transform:uppercase; }
        .subtitle { color:#334155; font-size:12px; font-weight:700; line-height:1.35; }
        .muted { color:#64748b; margin-top:4px; }
        .doc-meta { border:1px solid #dbe6df; }
        .doc-meta-row { border-bottom:1px solid #dbe6df; display:grid; grid-template-columns:76px 1fr; min-height:24px; }
        .doc-meta-row:last-child { border-bottom:0; }
        .doc-meta-label { background:#f6faf7; border-right:1px solid #dbe6df; color:#64748b; font-size:8px; font-weight:800; letter-spacing:.04em; padding:6px; text-transform:uppercase; }
        .doc-meta-value { color:#111827; font-size:9px; font-weight:800; padding:6px; }
        .parameter-box { border:1px solid #dbe6df; margin:14px 0 0; }
        .parameter-heading { background:#f6faf7; border-bottom:1px solid #dbe6df; color:#14532d; font-size:10px; font-weight:800; letter-spacing:.04em; padding:7px 9px; text-transform:uppercase; }
        .parameter-grid { display:grid; grid-template-columns:repeat(6, 1fr); }
        .parameter-item { border-right:1px solid #dbe6df; padding:8px 9px; }
        .parameter-item:last-child { border-right:0; }
        .parameter-item span, .summary-item span { color:#64748b; display:block; font-size:8px; font-weight:800; letter-spacing:.04em; text-transform:uppercase; }
        .parameter-item strong { color:#111827; display:block; font-size:10px; margin-top:3px; }
        .executive-summary { border:1px solid #b9d3c2; margin:14px 0; }
        .summary-heading { align-items:center; background:#14532d; color:#fff; display:flex; font-size:11px; font-weight:800; justify-content:space-between; letter-spacing:.03em; padding:8px 10px; text-transform:uppercase; }
        .summary-heading small { color:#c7e6d2; font-size:8px; font-weight:800; }
        .summary-line { display:grid; grid-template-columns:repeat(6, 1fr); }
        .summary-item { border-right:1px solid #dbe6df; padding:9px 10px; }
        .summary-item:last-child { border-right:0; }
        .summary-item span { margin-bottom:4px; font-size:9px; }
        .summary-item strong { color:#111827; display:block; font-size:15px; line-height:1.1; }
        .summary-item.ok strong { color:#15803d; }
        .summary-item.alerta strong { color:#c2410c; }
        .section-title { align-items:center; border-bottom:1px solid #b9d3c2; color:#14532d; display:flex; font-size:13px; font-weight:800; gap:8px; line-height:1; margin:16px 0 8px; padding:0 0 7px; text-transform:uppercase; }
        .section-title::before { background:#14532d; content:""; display:inline-block; height:20px; width:5px; }
        /* Gráficos */
        .charts { display:grid; gap:12px; grid-template-columns:1fr 1fr; }
        .chart { border:1px solid #dbe6df; padding:10px 12px; break-inside:avoid; }
        .chart.wide { grid-column:1 / -1; }
        .chart h3 { color:#14532d; font-size:10px; letter-spacing:.04em; margin:0 0 8px; text-transform:uppercase; }
        .stack { background:#eef1ef; border-radius:99px; display:flex; height:12px; overflow:hidden; }
        .legend { display:flex; flex-wrap:wrap; gap:6px 16px; margin-top:8px; }
        .legend span { align-items:center; display:inline-flex; gap:5px; }
        .dot { border-radius:2px; display:inline-block; height:9px; width:9px; }
        .bars { align-items:flex-end; border-bottom:1px solid #dbe6df; display:flex; gap:6px; height:150px; padding-bottom:3px; }
        .bar { align-items:center; display:flex; flex:1; flex-direction:column; gap:2px; min-width:0; }
        .bar-stack { display:flex; flex-direction:column; max-width:30px; width:100%; }
        .bar-val { color:#334155; font-size:8px; }
        .bar-lbl { color:#64748b; font-size:8px; text-transform:lowercase; }
        .hbars { display:flex; flex-direction:column; gap:6px; }
        .hbar-head { display:flex; font-size:9px; gap:8px; justify-content:space-between; }
        .hbar-head b { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .hbar-track { background:#eef1ef; border-radius:99px; display:flex; height:7px; margin-top:2px; overflow:hidden; }
        /* Tabelas */
        table { border-collapse:collapse; width:100%; }
        th, td { border:1px solid #d3e0d8; padding:5px 6px; vertical-align:top; }
        th { background:#edf6f0; color:#14532d; font-size:8.5px; font-weight:800; text-align:left; text-transform:uppercase; }
        tbody tr:nth-child(even) td { background:#f8fbf9; }
        tbody td { color:#111827; font-size:9px; }
        .num { text-align:right; white-space:nowrap; }
        tbody tr.group-row td { background:#e6f2ea; border-top:2px solid #14532d; color:#14532d; font-size:9.5px; font-weight:800; letter-spacing:.03em; text-transform:uppercase; }
        .pill { border-radius:999px; display:inline-block; font-size:7.5px; font-weight:800; padding:2px 6px; text-transform:uppercase; white-space:nowrap; }
        .st-pendente { background:#fff1e7; color:#c2410c; } .st-standby { background:#fbf3e2; color:#a16207; }
        .st-encaminhado { background:#e6effd; color:#1d4ed8; } .st-iniciada { background:#f0ebfe; color:#6d28d9; }
        .st-concluido { background:#e8f6ec; color:#15803d; }
        .aviso { background:#fff7ed; border:1px solid #fed7aa; color:#9a3412; margin:8px 0; padding:7px 9px; }
        .footer { border-top:1px solid #b9d3c2; margin-top:18px; padding-top:14px; }
        .institutional-footer { align-items:center; display:flex; gap:26px; }
        .sgd-brand { align-items:center; display:flex; gap:10px; min-width:230px; }
        .sgd-brand img { height:52px; object-fit:contain; width:auto; }
        .sgd-brand strong { color:#111827; display:block; font-size:22px; line-height:1; }
        .sgd-brand span { color:#14532d; display:block; font-size:12px; font-weight:800; }
        .cmg-data { color:#111827; font-size:10px; line-height:1.45; }
        .cmg-data strong { color:#334155; display:block; font-size:11px; margin-bottom:2px; }
        .confidential-note { color:#64748b; font-size:8px; margin-top:8px; text-align:right; }
        @media print {
            body { background:#fff; font-size:9px; padding:0; }
            .actions { display:none; }
            .sheet { border-radius:0; box-shadow:none; max-width:none; min-height:0; padding:8mm 9mm; width:100%; }
            .top-rule { margin:-8mm -9mm 14px; }
            .dados { break-before:page; }
            thead { display:table-header-group; }
            tr { break-inside:avoid; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">Imprimir / salvar PDF</button>
    </div>

    <main class="sheet">
        <div class="top-rule"></div>
        <header class="report-header">
            <div class="brand"><img src="{{ $logo }}" alt="{{ session('cliente_nome', 'Base ativa') }}"></div>
            <div class="title-box">
                <h1>{{ $titulo }}</h1>
                <div class="subtitle">Indicadores e lista de demandas conforme os filtros do dashboard</div>
                <div class="muted">Base operacional: {{ session('cliente_nome', 'Base ativa') }}</div>
            </div>
            <div class="doc-meta">
                <div class="doc-meta-row"><div class="doc-meta-label">Código</div><div class="doc-meta-value">{{ $codigo }}</div></div>
                <div class="doc-meta-row"><div class="doc-meta-label">Emissão</div><div class="doc-meta-value">{{ now()->format('d/m/Y H:i') }}</div></div>
                <div class="doc-meta-row"><div class="doc-meta-label">Registros</div><div class="doc-meta-value">{{ $fmtInt($total) }}</div></div>
                <div class="doc-meta-row"><div class="doc-meta-label">Emitido por</div><div class="doc-meta-value">{{ auth()->user()->name ?? '—' }}</div></div>
            </div>
        </header>

        <section class="parameter-box">
            <div class="parameter-heading">Parâmetros de emissão</div>
            <div class="parameter-grid">
                @foreach($filtros as $label => $valor)
                    <div class="parameter-item"><span>{{ $label }}</span><strong>{{ $valor }}</strong></div>
                @endforeach
            </div>
        </section>

        <section class="executive-summary">
            <div class="summary-heading">Resumo executivo <small>Indicadores consolidados da consulta</small></div>
            <div class="summary-line">
                @foreach($resumo as $label => $valor)
                    <div class="summary-item @if(in_array($label, ['Concluídas', '% concluídas'])) ok @elseif(in_array($label, ['Em aberto', 'Pendentes'])) alerta @endif">
                        <span>{{ $label }}</span><strong>{{ $valor }}</strong>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="section-title">Gráficos</div>
        <div class="charts">
            <div class="chart wide">
                <h3>Situação das demandas</h3>
                <div class="stack">
                    @foreach($status as $s)
                        @if($s['n'] > 0)<div style="width: {{ $pctOf($s['n'], $tot) }}%; background: {{ $s['cor'] }}"></div>@endif
                    @endforeach
                </div>
                <div class="legend">
                    @foreach($status as $s)
                        <span><i class="dot" style="background: {{ $s['cor'] }}"></i>{{ $s['nome'] }}: <b>{{ $fmtInt($s['n']) }}</b> ({{ number_format($pctOf($s['n'], $tot), 1, ',', '.') }}%)</span>
                    @endforeach
                </div>
            </div>

            <div class="chart wide">
                <h3>Demandas por mês (data de início)</h3>
                <div class="bars">
                    @foreach($meses as $m)
                        <div class="bar">
                            <span class="bar-val">{{ $m['total'] ? $fmtInt($m['total']) : '' }}</span>
                            <div class="bar-stack">
                                @if($m['pendente'])<div style="height: {{ $altura($m['pendente']) }}px; background:#ea580c"></div>@endif
                                @if($m['andamento'])<div style="height: {{ $altura($m['andamento']) }}px; background:#2563eb"></div>@endif
                                @if($m['concluido'])<div style="height: {{ $altura($m['concluido']) }}px; background:#15803d"></div>@endif
                            </div>
                            <span class="bar-lbl">{{ $m['rotulo'] }}/{{ substr($m['ano'], 2) }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="legend">
                    <span><i class="dot" style="background:#15803d"></i>Concluídas</span>
                    <span><i class="dot" style="background:#2563eb"></i>Em andamento</span>
                    <span><i class="dot" style="background:#ea580c"></i>Pendentes</span>
                </div>
            </div>

            @foreach([['Por secretaria', $secretarias, $maxSec], ['Por setor', $setores, $maxSet]] as [$tituloG, $lista, $max])
                <div class="chart">
                    <h3>{{ $tituloG }} (10 com mais demandas)</h3>
                    @if($lista->isEmpty())
                        <p>Sem demandas.</p>
                    @else
                        <div class="hbars">
                            @foreach($lista as $r)
                                <div>
                                    <div class="hbar-head"><b>{{ $r->nome }}</b><span>{{ $fmtInt($r->total) }} · {{ $fmtInt($r->abertas) }} em aberto</span></div>
                                    <div class="hbar-track" style="width: {{ max(2, round($r->total / $max * 100)) }}%">
                                        <div style="width: {{ $pctOf($r->concluidas, $r->total) }}%; background:#15803d"></div>
                                        <div style="width: {{ $pctOf($r->abertas, $r->total) }}%; background:#ea580c"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="legend"><span><i class="dot" style="background:#15803d"></i>Concluídas</span><span><i class="dot" style="background:#ea580c"></i>Em aberto</span></div>
                    @endif
                </div>
            @endforeach
        </div>

        @if($responsaveis->isNotEmpty())
            <div class="section-title">Responsáveis</div>
            <table>
                <thead><tr><th>Responsável</th><th class="num">Total</th><th class="num">Em aberto</th><th class="num">Concluídas</th><th class="num">% concluídas</th><th class="num">Tempo médio</th></tr></thead>
                <tbody>
                    @foreach($responsaveis as $r)
                        <tr>
                            <td>{{ $r->nome }}</td>
                            <td class="num">{{ $fmtInt($r->total) }}</td>
                            <td class="num">{{ $fmtInt($r->abertas) }}</td>
                            <td class="num">{{ $fmtInt($r->concluidas) }}</td>
                            <td class="num">{{ number_format($pctOf($r->concluidas, $r->total), 1, ',', '.') }}%</td>
                            <td class="num">{{ $r->tmedio !== null ? $fmtDec($r->tmedio) . ' dias' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="dados">
            <div class="section-title">Demandas</div>
            @if($total > $limite)
                <div class="aviso">A consulta tem {{ $fmtInt($total) }} demandas; esta lista mostra as {{ $fmtInt($limite) }} primeiras. Use os filtros para reduzir o período ou a secretaria.</div>
            @endif
            <table>
                <thead>
                    <tr><th>Protocolo</th><th>Demanda</th><th>Solicitante</th><th>Setor</th><th>Responsável</th><th>Categoria</th><th>Início</th><th>Conclusão</th><th class="num">Dias</th><th>Situação</th></tr>
                </thead>
                <tbody>
                    @php $grupo = null; @endphp
                    @forelse($linhas as $d)
                        @php
                            $nomeGrupo = $d->secretaria_sigla ? $d->secretaria_sigla . ' · ' . $d->secretaria : $d->secretaria;
                            $ini = $d->data_inicio ?: $d->created_at;
                            $fimD = $d->status === 'concluido' && $d->data_fim ? $d->data_fim : now();
                            $dias = $ini ? (int) Carbon::parse($ini)->startOfDay()->diffInDays(Carbon::parse($fimD)->startOfDay()) : null;
                        @endphp
                        @if($nomeGrupo !== $grupo)
                            @php $grupo = $nomeGrupo; @endphp
                            <tr class="group-row"><td colspan="10">{{ $grupo }}</td></tr>
                        @endif
                        <tr>
                            <td>{{ $d->protocolo ?: '#' . $d->id }}</td>
                            <td>{{ $d->titulo }}</td>
                            <td>{{ $d->solicitante ?? '—' }}</td>
                            <td>{{ $d->setor ?? '—' }}</td>
                            <td>{{ $d->responsavel ?? '—' }}</td>
                            <td>{{ $d->categoria ?? '—' }}</td>
                            <td>{{ $data($d->data_inicio) }}</td>
                            <td>{{ $d->status === 'concluido' ? $data($d->data_fim) : '—' }}</td>
                            <td class="num">{{ $dias !== null ? $dias : '—' }}</td>
                            <td><span class="pill st-{{ $d->status }}">{{ $nomesStatus[$d->status] ?? $d->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="10" style="text-align:center;">Nenhuma demanda encontrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <footer class="footer">
            <div class="institutional-footer">
                <div class="sgd-brand">
                    <img src="{{ $logoSgd }}" alt="SGD Demandas">
                </div>
                <div class="cmg-data">
                    <strong>CMG Assessoria e Tecnologia</strong>
                    CNPJ: 15.490.217/0001-02<br>
                    Rua Monsenhor Frota 328 Centro Ico Ceara<br>
                    www.cmg.net.br - contato@cmg.net.br - (88) 9.9906-6632
                </div>
            </div>
            <div class="confidential-note">
                Documento gerado automaticamente pelo SGDemandas. Informações destinadas ao acompanhamento gerencial e conferência operacional.
            </div>
        </footer>
    </main>
</body>
</html>
