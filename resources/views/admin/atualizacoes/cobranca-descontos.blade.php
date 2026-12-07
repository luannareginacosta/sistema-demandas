{{-- Relatorio dos descontos da cobranca: cada item negociado do periodo, com o valor da tabela, o
     valor negociado, o desconto e a porcentagem. Para imprimir ou salvar em PDF. --}}
@php
    use App\Services\Atualizacoes\Cobranca;

    $R = fn ($v) => Cobranca::reais($v);
    $aberto = !$pago;
    $negociados = array_values(array_filter($c['linhas'], fn (array $l) => $l['negociado'] !== null));
    $tabelaNeg = array_sum(array_column($negociados, 'valor'));
    $cobradoNeg = array_sum(array_column($negociados, 'cobrado'));
    $pct = fn ($desconto, $valor) => $valor > 0 ? number_format($desconto / $valor * 100, 1, ',', '.') . '%' : '—';
    $naoCobrados = count(array_filter($negociados, fn (array $l) => $l['cobrado'] == 0));
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Descontos da cobrança do SGD · {{ $periodo['rotulo'] }}</title>
    <style>
        @page { size: A4; margin: 14mm 12mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #172033; font-size: 11px; margin: 0; background: #eef2f7; }
        .folha { max-width: 210mm; margin: 16px auto; background: #fff; padding: 16mm 14mm; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
        header { display: flex; justify-content: space-between; align-items: flex-end; gap: 12px; border-bottom: 3px solid #0b63ce; padding-bottom: 10px; margin-bottom: 14px; }
        h1 { font-size: 18px; margin: 0; color: #0b63ce; }
        h2 { font-size: 13px; margin: 18px 0 6px; color: #0b63ce; page-break-after: avoid; }
        .sub { color: #475569; font-size: 11px; margin-top: 3px; }
        p { margin: 4px 0 8px; line-height: 1.45; }
        table { width: 100%; border-collapse: collapse; margin: 4px 0 8px; page-break-inside: auto; }
        tr { page-break-inside: avoid; }
        th { text-align: left; font-size: 9.5px; text-transform: uppercase; letter-spacing: .03em; color: #475569; background: #eef2f7; padding: 5px 6px; }
        td { padding: 5px 6px; border-bottom: 1px solid #e4e9f2; vertical-align: top; }
        td.num, th.num { text-align: right; white-space: nowrap; }
        td.quando { white-space: nowrap; color: #334155; }
        tr.total td { font-weight: 700; background: #f5f7fb; border-bottom: 0; }
        .reg { color: #64748b; font-size: 9.5px; display: block; margin-top: 1px; }
        .tag { display: inline-block; padding: 0 6px; border-radius: 99px; font-weight: 700; font-size: 8.5px; color: #fff; vertical-align: 1px; margin-left: 3px; }
        .tag.erro { background: #c81e1e; } .tag.pago { background: #0e7490; } .tag.ajuste { background: #c2410c; } .tag.conferir { background: #a16207; }
        .destaque { font-size: 14px; font-weight: 700; }
        .nota { color: #64748b; font-size: 10px; }
        footer { margin-top: 16px; color: #64748b; font-size: 9.5px; border-top: 1px solid #e4e9f2; padding-top: 8px; }
        .acoes { text-align: center; margin: 12px; }
        .acoes button { background: #0b63ce; color: #fff; border: 0; border-radius: 8px; padding: 10px 18px; font-weight: 700; cursor: pointer; }
        @media print { body { background: #fff; } .folha { box-shadow: none; margin: 0; padding: 0; max-width: none; } .acoes { display: none; } }
    </style>
</head>
<body>
<div class="acoes"><button onclick="window.print()">Imprimir ou salvar em PDF</button></div>
<div class="folha">
    <header>
        <div>
            <h1>Descontos da cobrança do SGD · {{ $periodo['rotulo'] }}</h1>
            <div class="sub">{{ $aberto ? 'Período aberto, fecha em ' . $periodo['fim']->format('d/m/Y') : 'Pago em ' . ($pago->pago_em?->format('d/m/Y') ?? '—') }}</div>
        </div>
        <div class="sub" style="text-align: right">Emitido em {{ now()->format('d/m/Y H:i') }}<br>{{ auth()->user()?->name }}</div>
    </header>

    @if($negociados === [])
        <p>Nenhum item foi negociado neste período: tudo é cobrado pela tabela de preços (total {{ $R($c['total']) }}).</p>
    @else
        <h2>Resumo</h2>
        <table>
            <tbody>
                <tr><td>Total pela tabela de preços</td><td class="num">{{ $R($c['tabela']) }}</td></tr>
                <tr><td>Descontos dados ({{ count($negociados) === 1 ? '1 item negociado' : count($negociados) . ' itens negociados' }}@if($naoCobrados), {{ $naoCobrados === 1 ? '1 não cobrado' : $naoCobrados . ' não cobrados' }}@endif)</td><td class="num">− {{ $R($c['descontos']) }}</td></tr>
                <tr class="total"><td>Total cobrado</td><td class="num">{{ $R($c['total']) }}</td></tr>
            </tbody>
        </table>
        <p class="nota">Desconto do período: {{ $pct($c['descontos'], $c['tabela']) }} do valor pela tabela.</p>

        <h2>Itens negociados</h2>
        <table>
            <thead><tr><th style="width: 80px">Feito em</th><th>O que foi feito</th><th style="width: 110px">Categoria</th><th class="num" style="width: 62px">Tabela</th><th class="num" style="width: 66px">Negociado</th><th class="num" style="width: 62px">Desconto</th><th class="num" style="width: 44px">%</th></tr></thead>
            <tbody>
                @foreach($negociados as $l)
                    <tr>
                        <td class="quando">{{ Cobranca::quando($l['quando']) }}</td>
                        <td>
                            {{ $l['o_que'] }}
                            @if($l['cobrado'] == 0)<span class="tag ajuste">Não cobrado</span>@endif
                            @if($l['pago_dia'])<span class="tag pago">Pago no dia {{ \Illuminate\Support\Carbon::parse($l['pago_dia'])->format('d/m') }}</span>@endif
                            @if($l['o_que'] !== $l['registro'])<span class="reg">{{ $l['registro'] }}</span>@endif
                            @if($l['onde'] && $l['onde'] !== '—')<span class="reg">{{ $l['onde'] }}</span>@endif
                        </td>
                        <td>{{ Cobranca::CATEGORIAS[$l['categoria']]['rotulo'] ?? $l['categoria'] }}</td>
                        <td class="num">{{ $R($l['valor']) }}</td>
                        <td class="num">{{ $R($l['cobrado']) }}</td>
                        <td class="num">{{ $R($l['desconto']) }}</td>
                        <td class="num">{{ $pct($l['desconto'], $l['valor']) }}</td>
                    </tr>
                @endforeach
                <tr class="total"><td colspan="3">Total dos itens negociados</td><td class="num">{{ $R($tabelaNeg) }}</td><td class="num">{{ $R($cobradoNeg) }}</td><td class="num">{{ $R($tabelaNeg - $cobradoNeg) }}</td><td class="num">{{ $pct($tabelaNeg - $cobradoNeg, $tabelaNeg) }}</td></tr>
            </tbody>
        </table>
    @endif

    <footer>
        Negociado vazio cobra o preço da tabela; 0 não cobra o item. Gerado pelo SGD · Controle de Atualizações.
    </footer>
</div>
</body>
</html>
