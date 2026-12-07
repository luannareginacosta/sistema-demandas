@php
    use App\Models\Atualizacoes\Atualizacao;
    use App\Services\Atualizacoes\ConferenciaBanco;

    $c = $contagem;
    $plural = fn (int $n, string $um, string $varios) => $n . ' ' . ($n === 1 ? $um : $varios);
    $semana = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
    $filtrosTexto = array_filter([
        $f['tipo'] ? 'Só ' . mb_strtolower(Atualizacao::TIPOS[$f['tipo']]['plural']) : null,
        $f['area'] ? 'Área: ' . Atualizacao::AREAS[$f['area']] : null,
        $f['situacao'] ? 'Situação: ' . Atualizacao::SITUACOES[$f['situacao']]['rotulo'] : null,
        $f['busca'] ? 'Busca: “' . $f['busca'] . '”' : null,
        $f['conferir'] ? 'Só os que falta conferir' : null,
    ]);
    $corEstado = ['verde' => '#15803d', 'laranja' => '#c2410c', 'vermelho' => '#c81e1e', 'cinza' => '#64748b'];
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Controle de atualizações do SGD · {{ $periodo }}</title>
    <style>
        @page { size: A4; margin: 14mm 12mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #172033; font-size: 11px; margin: 0; background: #eef2f7; }
        .folha { max-width: 210mm; margin: 16px auto; background: #fff; padding: 16mm 14mm; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
        header { display: flex; justify-content: space-between; align-items: flex-end; gap: 12px; border-bottom: 3px solid #0b63ce; padding-bottom: 10px; margin-bottom: 14px; }
        h1 { font-size: 18px; margin: 0; color: #0b63ce; }
        .sub { color: #475569; font-size: 11px; margin-top: 3px; }
        .resumo { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 16px; }
        .resumo div { border: 1px solid #e4e9f2; border-radius: 8px; padding: 8px 10px; }
        .resumo span { display: block; font-size: 9px; text-transform: uppercase; letter-spacing: .04em; color: #475569; font-weight: 700; }
        .resumo strong { display: block; font-size: 18px; margin: 2px 0; }
        .resumo small { color: #64748b; font-size: 9.5px; }
        .dia { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #475569; background: #eef2f7; padding: 5px 8px; border-radius: 6px; margin: 14px 0 6px; }
        .reg { border: 1px solid #e4e9f2; border-radius: 8px; padding: 8px 10px; margin-bottom: 7px; page-break-inside: avoid; }
        .reg-topo { display: flex; justify-content: space-between; gap: 10px; align-items: baseline; }
        .reg-titulo { font-size: 12px; font-weight: 700; }
        .reg-meta { color: #64748b; font-size: 9.5px; white-space: nowrap; }
        .tag { display: inline-block; padding: 1px 7px; border-radius: 99px; font-weight: 700; font-size: 9px; color: #fff; margin-right: 5px; vertical-align: 1px; }
        .tag.modulo { background: #6d28d9; } .tag.implementacao { background: #0b63ce; } .tag.ajuste { background: #c2410c; } .tag.erro { background: #c81e1e; }
        .tag.conferir { background: #a16207; } .tag.pago { background: #15803d; }
        .item { color: #64748b; }
        .desc { color: #334155; margin: 4px 0 0; white-space: pre-line; }
        .bloco { margin-top: 5px; font-size: 10.5px; }
        .bloco b { color: #0b63ce; }
        .bloco ul { margin: 2px 0 0 16px; padding: 0; }
        .bloco li { margin: 1px 0; }
        .uri { font-family: Consolas, Menlo, monospace; font-size: 9.5px; color: #475569; }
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
            <h1>Controle de atualizações do SGD</h1>
            <div class="sub">{{ $periodo }}@if($filtrosTexto) · {{ implode(' · ', $filtrosTexto) }}@endif</div>
        </div>
        <div class="sub" style="text-align: right">Emitido em {{ now()->format('d/m/Y H:i') }}<br>{{ auth()->user()?->name }}</div>
    </header>

    <div class="resumo">
        @foreach(['modulo' => 'modulos', 'implementacao' => 'implementacoes', 'ajuste' => 'ajustes', 'erro' => 'erros'] as $tipo => $conta)
            <div><span>{{ Atualizacao::TIPOS[$tipo]['plural'] }}</span><strong>{{ $c[$conta] }}</strong><small>{{ Atualizacao::TIPOS[$tipo]['dica'] }}</small></div>
        @endforeach
        <div><span>Telas novas</span><strong>{{ $c['telas_novas'] }}</strong><small>criadas do zero · {{ $c['telas_implementacao'] }} com algo novo · {{ $plural($c['telas_ajustadas'], 'ajuste', 'ajustes') }}</small></div>
        <div><span>Relatórios novos</span><strong>{{ $c['relatorios_novos'] }}</strong><small>por tela onde aparece · {{ $plural($c['relatorios_novos_arquivos'], 'relatório', 'relatórios') }}</small></div>
        @php
            $partesBanco = array_filter([
                $c['tabelas'] ? $plural($c['tabelas'], 'tabela', 'tabelas') : null,
                $c['colunas'] ? $plural($c['colunas'], 'coluna', 'colunas') : null,
                $c['indices'] ? $plural($c['indices'], 'índice', 'índices') : null,
                $c['banco_pendentes'] ? $c['banco_pendentes'] . ' a aplicar' : null,
            ]);
        @endphp
        <div><span>Mexeram no banco</span><strong>{{ $c['mexeram_banco'] }}</strong><small>{{ $partesBanco ? implode(' · ', $partesBanco) : 'nenhuma mudança' }}</small></div>
    </div>

    @forelse($porDia as $dia => $itens)
        @php $data = \Illuminate\Support\Carbon::parse($dia); @endphp
        <div class="dia">{{ $data->format('d/m/Y') }} · {{ $semana[$data->dayOfWeek] }} · {{ $plural($itens->count(), 'registro', 'registros') }}</div>
        @foreach($itens as $r)
            <div class="reg">
                <div class="reg-topo">
                    <div class="reg-titulo">
                        <span class="tag {{ $r->tipo }}">{{ $r->rotuloTipo() }}</span>
                        @if(!$r->conferido)<span class="tag conferir">Conferir</span>@endif
                        @if($r->periodo_id)<span class="tag pago">Pago</span>@endif
                        {{ $r->titulo }}
                    </div>
                    <div class="reg-meta">{{ $r->rotuloArea() }} · {{ $r->rotuloSituacao() }}{{ $r->autor ? ' · ' . $r->autor : '' }}</div>
                </div>
                @if($r->descricao)<p class="desc">{{ $r->descricao }}</p>@endif

                @if($r->telas->isNotEmpty())
                    <div class="bloco"><b>{{ $plural($r->telas->count(), 'tela', 'telas') }}</b>
                        <ul>
                            @foreach($r->telas as $t)
                                <li>{{ $t->nome }} <span class="item">({{ match ($t->tipo) { 'ajuste' => 'ajuste ' . $t->onde($telasCriadas), 'implementacao' => 'algo novo ' . $t->onde($telasCriadas), default => 'criada do zero' } }})</span>@if($t->endereco) <span class="uri">{{ $t->endereco }}</span>@endif</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($r->relatorios->isNotEmpty())
                    <div class="bloco"><b>{{ $plural($r->relatorios->count(), 'relatório', 'relatórios') }}</b> (um por tela onde aparece)
                        <ul>
                            @foreach($r->relatorios as $rel)
                                <li>{{ $rel->nome }} · {{ $rel->rotuloFormato() }} <span class="item">({{ match ($rel->tipo) { 'ajuste' => 'ajuste ' . $rel->onde($relatoriosCriados), 'implementacao' => 'algo novo ' . $rel->onde($relatoriosCriados), default => 'criado do zero' } }})</span>{{ $rel->tela ? ' — ' . $rel->tela : '' }}
                                    @if($rel->arquivo)<span class="uri">{{ $rel->arquivo }}</span>@endif</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($r->banco->isNotEmpty())
                    <div class="bloco"><b>Banco de dados</b>
                        <ul>
                            @foreach($r->banco as $b)
                                @php $estado = ConferenciaBanco::ESTADOS[$estados[$b->id]['estado']]; @endphp
                                <li>{{ $b->rotuloAcao() }}@if($b->tabela) <span class="uri">{{ $b->tabela }}</span>@endif{{ $b->itens ? ': ' . $b->itens : '' }}
                                    — <span style="color: {{ $corEstado[$estado['cor']] ?? '#64748b' }}; font-weight: 700">{{ $estado['rotulo'] }}</span>
                                    @if($b->arquivo_sql)<span class="uri">({{ basename($b->arquivo_sql) }})</span>@endif</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endforeach
    @empty
        <p>Nenhum registro neste filtro.</p>
    @endforelse

    <footer>
        Módulo grande: área nova do sistema (cada tela nova dele conta como módulo). Implementação: tela nova, algo novo numa tela ou
        relatório, relatório novo ou tabela nova. Pequeno ajuste: mudou o que já existia. Erro corrigido: o que tinha errado e foi corrigido.
        Tela nova só conta quando foi criada do zero; relatório conta uma vez em cada tela onde aparece.
        A situação do banco foi conferida no banco em uso na hora da emissão. Gerado pelo SGD · Controle de Atualizações.
    </footer>
</div>
</body>
</html>
