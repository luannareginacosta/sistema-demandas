{{-- Cobranca do periodo para imprimir ou salvar em PDF: o relatorio de atividades do SGD, com o resumo
     por categoria, cada item (dia, hora, onde aparece e valor), o que ainda nao subiu e o total. --}}
@php
    use App\Services\Atualizacoes\Cobranca;

    $R = fn ($v) => Cobranca::reais($v);
    $aberto = !$pago;
    $antes = $pago && $pago->antesDoSistema();
    $hoje = now()->startOfDay();
    $ate = $aberto && $hoje->lt($periodo['fim']) ? $hoje : $periodo['fim'];
    $naoSubiu = $c['naoSubiu'];
    // O que ja foi pago antes deste periodo
    $pagoAte = $periodo['inicio'] ? $periodo['inicio']->copy()->subDay() : null;
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de atividades do SGD · {{ $periodo['rotulo'] }}</title>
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
            <h1>Relatório de atividades do SGD · {{ $periodo['rotulo'] }}</h1>
            <div class="sub">{{ $aberto ? 'Período aberto, fecha em ' . $periodo['fim']->format('d/m/Y') : ($antes ? 'Pago antes da cobrança pelo sistema' : 'Pago em ' . ($pago->pago_em?->format('d/m/Y') ?? '—')) }}</div>
        </div>
        <div class="sub" style="text-align: right">Emitido em {{ now()->format('d/m/Y H:i') }}<br>{{ auth()->user()?->name }}</div>
    </header>

    @if($antes)
        <p>{{ $pago->observacao ?: 'Pago antes da cobrança pelo sistema.' }} O que entrou:</p>
        <table>
            <thead><tr><th style="width: 70px">Feito em</th><th style="width: 110px">Atividade</th><th>O que foi feito</th></tr></thead>
            <tbody>
                @foreach($c['registros'] as $r)
                    <tr><td class="quando">{{ $r->feito_em->format('d/m/Y') }}</td><td>{{ $r->rotuloTipo() }}</td><td>{{ $r->titulo }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @else
        <h2>Resumo do período</h2>
        <p>
            @if($aberto)
                De {{ $periodo['inicio']->format('d/m') }} a {{ $ate->format('d/m/Y') }}, o que subiu no SGD soma <strong>{{ $R($c['total']) }}</strong>.
                O período fecha em {{ $periodo['fim']->format('d/m') }}, e o que for feito até lá entra aqui.
            @else
                De {{ $periodo['rotulo'] }}, o que subiu no SGD somou <strong>{{ $R($c['total']) }}</strong>.
                Pago em {{ $pago->pago_em?->format('d/m/Y') ?? '—' }}: {{ $R($pago->valor_pago) }}.{{ $pago->observacao ? ' ' . $pago->observacao : '' }}
            @endif
        </p>
        <table>
            <thead><tr><th>Categoria</th><th>Preço</th><th class="num">Quantidade</th><th class="num">Tabela</th><th class="num">Cobrado</th></tr></thead>
            <tbody>
                @foreach(Cobranca::CATEGORIAS as $chave => $cat)
                    @php $r = $c['resumo'][$chave]; @endphp
                    <tr>
                        <td>{{ $cat['rotulo'] }}</td>
                        <td>{{ Cobranca::textoPreco($chave, $r['preco']) }}</td>
                        <td class="num">{{ Cobranca::quantidade($chave, $r['quantidade']) }}</td>
                        <td class="num">{{ $R($r['valor']) }}</td>
                        <td class="num">{{ $R($r['cobrado']) }}</td>
                    </tr>
                @endforeach
                @if(abs($c['descontos']) > 0.004)<tr><td colspan="4">Descontos da negociação</td><td class="num">− {{ $R($c['descontos']) }}</td></tr>@endif
                <tr class="total"><td colspan="3">Total</td><td class="num">{{ $R($c['tabela']) }}</td><td class="num">{{ $R($c['total']) }}</td></tr>
            </tbody>
        </table>
        <p class="nota">
            O relatório conta uma vez em cada tela onde aparece: o mesmo relatório em 5 telas conta 5.
            @if($pagoAte) O que subiu até {{ $pagoAte->format('d/m/Y') }} já foi pago. @endif
            O dia e a hora de cada item são os do commit no Git do SGD.
        </p>

        @foreach(Cobranca::CATEGORIAS as $chave => $cat)
            @php $r = $c['resumo'][$chave]; @endphp
            @continue(!$r['linhas'])
            <h2>{{ $cat['secao'] }}</h2>
            <p>{{ Cobranca::quantidade($chave, $r['quantidade']) }}{{ $cat['unidade'] ? '' : ($r['quantidade'] === 1 ? ' item' : ' itens') }} × {{ Cobranca::textoPreco($chave, $r['preco']) }}: {{ $R($r['valor']) }}@if(abs($r['desconto']) > 0.004); com a negociação, {{ $R($r['cobrado']) }}@endif.</p>
            <table>
                <thead><tr><th style="width: 92px">Feito em</th><th>O que foi feito</th><th>Onde aparece</th><th class="num" style="width: 34px">Qtd</th><th class="num" style="width: 62px">Tabela</th><th class="num" style="width: 62px">Cobrado</th></tr></thead>
                <tbody>
                    @foreach($r['linhas'] as $l)
                        <tr>
                            <td class="quando">{{ Cobranca::quando($l['quando']) }}</td>
                            <td>
                                {{ $l['o_que'] }}
                                @if($l['rotulo'])<span class="tag {{ $l['rotulo'] === 'Erro corrigido' ? 'erro' : 'ajuste' }}">{{ $l['rotulo'] }}</span>@endif
                                @if(!$l['conferido'])<span class="tag conferir">Conferir</span>@endif
                                @if($l['pago_dia'])<span class="tag pago">Pago no dia {{ \Illuminate\Support\Carbon::parse($l['pago_dia'])->format('d/m') }}</span>@endif
                                @if($l['o_que'] !== $l['registro'])<span class="reg">{{ $l['registro'] }}</span>@endif
                            </td>
                            <td>{{ $l['onde'] }}</td>
                            <td class="num">{{ $l['quantidade'] }}</td>
                            <td class="num">{{ $R($l['valor']) }}</td>
                            <td class="num">{{ $R($l['cobrado']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="total"><td colspan="3">Total</td><td class="num">{{ $r['quantidade'] }}</td><td class="num">{{ $R($r['valor']) }}</td><td class="num">{{ $R($r['cobrado']) }}</td></tr>
                </tbody>
            </table>
        @endforeach

        @if($aberto && $naoSubiu->isNotEmpty())
            <h2>Ainda não subiu</h2>
            <p>Está em desenvolvimento ou em teste e ficou fora do total. Quando subir, entra na cobrança com o valor abaixo.</p>
            <table>
                <thead><tr><th style="width: 70px">Feito em</th><th>O que foi feito</th><th>Quando subir, entra como</th><th class="num" style="width: 62px">Valor</th></tr></thead>
                <tbody>
                    @foreach($naoSubiu as $n)
                        <tr>
                            <td class="quando">{{ $n['registro']->feito_em->format('d/m') }}</td>
                            <td>{{ $n['registro']->titulo }}</td>
                            <td>
                                @forelse($n['linhas'] as $l)
                                    @php $item = $l['o_que'] === $n['registro']->titulo ? $l['onde'] : preg_replace('/^Tela nova( do módulo)?: /u', 'tela ', $l['o_que']); @endphp
                                    {{ Cobranca::CATEGORIAS[$l['categoria']]['rotulo'] }} · {{ $item }} ({{ $R($l['valor']) }})@if(!$loop->last)<br>@endif
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td class="num">{{ $R($n['valor']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h2>Total do período</h2>
        <table>
            <thead><tr><th>O que entrou</th><th class="num">Valor</th></tr></thead>
            <tbody>
                @foreach(Cobranca::CATEGORIAS as $chave => $cat)
                    @php $r = $c['resumo'][$chave]; @endphp
                    @continue(!$r['quantidade'])
                    <tr><td>{{ $cat['secao'] }} ({{ Cobranca::quantidade($chave, $r['quantidade']) }} × {{ $R($r['preco']) }})</td><td class="num">{{ $R($r['valor']) }}</td></tr>
                @endforeach
                @if(abs($c['descontos']) > 0.004)<tr><td>Descontos da negociação ({{ $c['negociados'] === 1 ? '1 item' : $c['negociados'] . ' itens' }})</td><td class="num">− {{ $R($c['descontos']) }}</td></tr>@endif
                <tr class="total"><td>Total</td><td class="num">{{ $R($c['total']) }}</td></tr>
                @if($c['pagosNoDia'] > 0)
                    <tr><td>Já pago no dia ({{ $c['pagosNoDia'] === 1 ? '1 item' : $c['pagosNoDia'] . ' itens' }})</td><td class="num">− {{ $R($c['pagoNoDia']) }}</td></tr>
                    <tr class="total"><td>Falta receber</td><td class="num">{{ $R($c['aReceber']) }}</td></tr>
                @endif
            </tbody>
        </table>
        @if($aberto && $naoSubiu->isNotEmpty())
            <p class="nota">O que ainda não subiu ({{ $R($naoSubiu->sum('valor')) }}) entra quando subir.</p>
        @endif
    @endif

    <footer>
        Preços: módulo grande por tela nova do módulo; tela nova ou implementação (algo novo numa tela ou relatório) cada;
        relatório novo por tela onde aparece; API por tabela nova no banco; pequeno ajuste ou erro corrigido cada.
        Só conta o que está no ar. Gerado pelo SGD · Controle de Atualizações.
    </footer>
</div>
</body>
</html>
