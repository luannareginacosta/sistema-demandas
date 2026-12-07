{{-- Cobranca do Controle de atualizacoes (so Master): o que subiu no SGD do dia 15 ao dia 15, com o
     valor de cada coisa pela tabela de precos, o total, o que ainda nao subiu e o fechamento do
     periodo como pago. Os precos sao editaveis no fim da tela. --}}
@extends('layouts.administrativo')
@section('title', 'Cobrança · Controle de Atualizações')
@include('admin.atualizacoes._estilo')

@section('content')
@php
    use App\Models\Atualizacoes\Atualizacao;
    use App\Services\Atualizacoes\Cobranca;
    use Illuminate\Support\Str;

    $R = fn ($v) => Cobranca::reais($v);
    $aberto = !$pago;
    $antes = $pago && $pago->antesDoSistema();
    $naoSubiu = $c['naoSubiu'];
    $valorNaoSubiu = $naoSubiu->sum('valor');
    $hoje = now()->startOfDay();
    $ate = $aberto && $hoje->lt($periodo['fim']) ? $hoje : $periodo['fim'];
    $abasPeriodos = $periodos->map(fn ($p) => [
        'rotulo' => $p['rotulo'] . ($p['fechado'] ? ' · pago' : ' · aberto'),
        'url' => route('atualizacoes.cobranca', ['periodo' => $p['chave']]),
        'ativo' => $p['chave'] === $periodo['chave'],
        'icone' => $p['fechado'] ? 'ri-checkbox-circle-line' : 'ri-time-line',
    ])->all();
    $linkRegistro = fn (int $id) => route('atualizacoes.edit', $id);
    // Valor negociado no campo: "0,00", "12,50"; vazio = cobra a tabela
    $campoNegociado = fn (array $l) => old('negociado.' . $l['chave'], $l['negociado'] === null ? '' : number_format($l['negociado'], 2, ',', '.'));
    $temDesconto = abs($c['descontos'] ?? 0) > 0.004;
    $temPagoNoDia = ($c['pagosNoDia'] ?? 0) > 0;
@endphp

<div class="main-content-container overflow-hidden pb-4">
    <x-sgf.cabecalho titulo="Cobrança" subtitulo="Do dia 15 ao dia 15: o que subiu no SGD e quanto vale cada coisa" icone="ri-money-dollar-circle-line"
                     :inicio="false" :caminho="['Administrativo' => route('administrativo.index'), 'Controle de Atualizações' => route('atualizacoes.index'), 'Cobrança' => null]">
        <a href="{{ route('atualizacoes.cobranca.imprimir', ['periodo' => $periodo['chave']]) }}" target="_blank" class="btn btn-light" title="Relatório do período para imprimir ou salvar em PDF"><i class="ri-printer-line"></i> Imprimir</a>
        <a href="{{ route('atualizacoes.cobranca.descontos', ['periodo' => $periodo['chave']]) }}" target="_blank" class="btn btn-light" title="Relatório dos itens negociados, com os descontos dados"><i class="ri-discount-percent-line"></i> Descontos</a>
        <a href="#precos" class="btn btn-light"><i class="ri-price-tag-3-line"></i> Preços</a>
    </x-sgf.cabecalho>

    @if(session('success'))<x-sgf.aviso cor="verde">{{ session('success') }}</x-sgf.aviso>@endif
    @if($errors->any())<x-sgf.aviso cor="vermelho">{{ $errors->first() }}</x-sgf.aviso>@endif

    <x-sgf.abas :itens="$abasPeriodos" class="mb-3" />

    @if($aberto)
        <x-sgf.aviso cor="azul" icone="ri-calendar-event-line">
            Período aberto: fecha em {{ $periodo['fim']->format('d/m/Y') }}. O que subir até lá entra aqui.
            Só conta o que está <strong>No ar</strong>; o que ainda não subiu fica separado e entra quando subir.
        </x-sgf.aviso>
        @if($c['conferir']->isNotEmpty())
            <x-sgf.aviso cor="amarelo" icone="ri-git-commit-line">
                {{ $c['conferir']->count() === 1 ? '1 registro veio do Git e falta conferir' : $c['conferir']->count() . ' registros vieram do Git e falta conferir' }}:
                @foreach($c['conferir'] as $r)<a href="{{ $linkRegistro($r->id) }}" class="fw-semibold">{{ $r->titulo }}</a>{{ !$loop->last ? ', ' : '.' }}@endforeach
                Confira o tipo, as telas e os relatórios antes de fechar o período.
            </x-sgf.aviso>
        @endif
    @elseif($antes)
        <x-sgf.aviso cor="verde" icone="ri-checkbox-circle-line">{{ $pago->observacao ?: 'Pago antes da cobrança pelo sistema.' }} Abaixo, o que entrou.</x-sgf.aviso>
    @else
        <x-sgf.aviso cor="verde" icone="ri-checkbox-circle-line">
            Pago em {{ $pago->pago_em?->format('d/m/Y') ?? '—' }}: <strong>{{ $R($pago->valor_pago) }}</strong>@if(abs((float) $pago->valor_pago - (float) $pago->total) > 0.004) (o período somou {{ $R($pago->total) }})@endif.
            {{ $pago->observacao }}
            O que entrou neste período não conta de novo. Os valores são os da tabela de preços do dia em que foi fechado, com a negociação da época.
        </x-sgf.aviso>
    @endif

    @if($antes)
        <x-sgf.card :titulo="'O que entrou (' . $c['registros']->count() . ')'" icone="ri-list-check-2" :corpo="false"
                    subtitulo="Registros que estavam no ar até {{ $pago->fim->format('d/m/Y') }}. Os valores não foram registrados no sistema.">
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead><tr><th style="width: 110px">Feito em</th><th style="width: 170px">Atividade</th><th>O que foi feito</th></tr></thead>
                    <tbody>
                        @foreach($c['registros'] as $r)
                            <tr>
                                <td class="atv-nowrap">{{ $r->feito_em->format('d/m/Y') }}</td>
                                <td><x-sgf.etiqueta :cor="$r->corTipo()" :icone="$r->iconeTipo()" class="atv-nowrap">{{ $r->rotuloTipo() }}</x-sgf.etiqueta></td>
                                <td><a href="{{ $linkRegistro($r->id) }}" class="atv-titulo text-decoration-none">{{ $r->titulo }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-sgf.card>
    @else
        <div class="atv-numeros atv-numeros-auto">
            <x-sgf.kpi rotulo="Total do período" :valor="$R($c['total'])" icone="ri-money-dollar-circle-line" cor="verde"
                       :dica="e(($aberto ? 'de ' . $periodo['inicio']->format('d/m') . ' a ' . $ate->format('d/m/Y') : $periodo['rotulo']) . ($temDesconto ? ' · tabela ' . $R($c['tabela']) : ''))" />
            <x-sgf.kpi rotulo="Descontos" :valor="$R($c['descontos'])" icone="ri-discount-percent-line" cor="laranja" :href="route('atualizacoes.cobranca.descontos', ['periodo' => $periodo['chave']])"
                       :dica="e($c['negociados'] === 1 ? '1 item negociado' : $c['negociados'] . ' itens negociados')" />
            @if($aberto || $temPagoNoDia)
                <x-sgf.kpi rotulo="Pago no dia" :valor="$R($c['pagoNoDia'])" icone="ri-hand-coin-line" cor="ciano"
                           :dica="e(($c['pagosNoDia'] === 1 ? '1 item pago à parte' : $c['pagosNoDia'] . ' itens pagos à parte') . ' · falta receber ' . $R($c['aReceber']))" />
            @endif
            <x-sgf.kpi rotulo="O que entrou" :valor="$c['quantidade']" icone="ri-list-check-2" cor="azul"
                       :dica="e(($c['quantidade'] === 1 ? 'item' : 'itens') . ' de ' . ($aberto ? count($c['incluidos']) : $c['registros']->count()) . ' registros')" />
            @if($aberto)
                <x-sgf.kpi rotulo="Ainda não subiu" :valor="$R($valorNaoSubiu)" icone="ri-time-line" cor="cinza" href="#nao-subiu"
                           :dica="e(($naoSubiu->count() === 1 ? '1 registro' : $naoSubiu->count() . ' registros') . ' · não entra no total')" />
            @else
                <x-sgf.kpi rotulo="Valor pago" :valor="$R($pago->valor_pago)" icone="ri-checkbox-circle-line" cor="verde"
                           :dica="e('em ' . ($pago->pago_em?->format('d/m/Y') ?? '—'))" />
            @endif
        </div>

        {{-- Resumo por categoria --}}
        <x-sgf.card titulo="Resumo do período" icone="ri-file-list-3-line" :corpo="false"
                    subtitulo="O relatório conta uma vez em cada tela onde aparece: o mesmo relatório em 5 telas conta 5. O dia e a hora de cada item são os do commit no Git do SGD.">
            <div class="table-responsive">
                <table class="table mb-0 align-middle atv-cobranca">
                    <thead><tr><th>Categoria</th><th>Preço</th><th class="text-end">Quantidade</th><th class="text-end">Tabela</th><th class="text-end">Cobrado</th></tr></thead>
                    <tbody>
                        @foreach(Cobranca::CATEGORIAS as $chave => $cat)
                            @php $r = $c['resumo'][$chave]; @endphp
                            <tr>
                                <td>
                                    @if($r['quantidade'])<a href="#cat-{{ $chave }}" class="atv-titulo text-decoration-none"><i class="{{ $cat['icone'] }} me-1 atv-icone-{{ $cat['cor'] }}"></i>{{ $cat['rotulo'] }}</a>
                                    @else<span class="atv-titulo"><i class="{{ $cat['icone'] }} me-1 atv-icone-{{ $cat['cor'] }}"></i>{{ $cat['rotulo'] }}</span>@endif
                                </td>
                                <td class="atv-nowrap">{{ Cobranca::textoPreco($chave, $r['preco']) }}</td>
                                <td class="text-end atv-nowrap">{{ Cobranca::quantidade($chave, $r['quantidade']) }}</td>
                                <td class="atv-valor">{{ $R($r['valor']) }}</td>
                                <td class="atv-valor">{{ $R($r['cobrado']) }}</td>
                            </tr>
                        @endforeach
                        @if($temDesconto)
                            <tr><td colspan="4" class="text-end">Descontos da negociação</td><td class="atv-valor atv-desconto">− {{ $R($c['descontos']) }}</td></tr>
                        @endif
                        <tr class="atv-total"><td colspan="3">Total</td><td class="atv-valor">{{ $R($c['tabela']) }}</td><td class="atv-valor">{{ $R($c['total']) }}</td></tr>
                        @if($temPagoNoDia)
                            <tr><td colspan="4" class="text-end">Pago no dia ({{ $c['pagosNoDia'] === 1 ? '1 item' : $c['pagosNoDia'] . ' itens' }})</td><td class="atv-valor">− {{ $R($c['pagoNoDia']) }}</td></tr>
                            <tr class="atv-total"><td colspan="4">Falta receber no fechamento</td><td class="atv-valor">{{ $R($c['aReceber']) }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </x-sgf.card>

        {{-- Negociacao: os campos "Negociado" das tabelas abaixo pertencem a este formulario --}}
        @if($aberto && $c['linhas'] !== [])
            <form method="POST" action="{{ route('atualizacoes.cobranca.negociar') }}" id="form-negociar">
                @csrf
                <input type="hidden" name="periodo" value="{{ $periodo['chave'] }}">
            </form>
            <x-sgf.aviso cor="azul" icone="ri-discount-percent-line">
                <strong>Negociado:</strong> deixe vazio para cobrar o preço da tabela, coloque <strong>0</strong> para não cobrar o item, ou o valor combinado.
                Marque <strong>Pago no dia</strong> no item que o cliente já pagou à parte: ele continua no período, mas sai do que falta receber.
                Depois clique em <strong>Salvar negociação</strong> (o botão fica no pé da tela, sempre à vista enquanto você rola os itens). O relatório de
                <a href="{{ route('atualizacoes.cobranca.descontos', ['periodo' => $periodo['chave']]) }}" target="_blank" class="fw-semibold">descontos</a> mostra cada item negociado.
            </x-sgf.aviso>
        @endif

        {{-- Cada categoria, com as linhas --}}
        @foreach(Cobranca::CATEGORIAS as $chave => $cat)
            @php $r = $c['resumo'][$chave]; @endphp
            @continue(!$r['linhas'])
            <x-sgf.card :titulo="$cat['secao'] . ' · ' . $R($r['cobrado'])" :icone="$cat['icone']" :corpo="false" id="cat-{{ $chave }}"
                        :subtitulo="e($cat['ajuda'] . ' ' . Cobranca::textoPreco($chave, $r['preco']) . '.')">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle atv-cobranca">
                        <thead><tr><th style="width: 150px">Feito em</th><th>O que foi feito</th><th>Onde aparece</th><th class="text-end" style="width: 70px">Qtd</th><th class="text-end" style="width: 100px">Tabela</th><th class="text-end" style="width: 130px">Negociado</th><th class="text-center" style="width: 96px">Pago no dia</th></tr></thead>
                        <tbody>
                            @foreach($r['linhas'] as $l)
                                <tr>
                                    <td class="atv-quando">{{ Cobranca::quando($l['quando']) }}</td>
                                    <td>
                                        <div class="atv-titulo">
                                            {{ $l['o_que'] }}
                                            @if($l['rotulo'])<x-sgf.etiqueta :cor="$l['rotulo'] === 'Erro corrigido' ? 'vermelho' : 'laranja'" class="ms-1">{{ $l['rotulo'] }}</x-sgf.etiqueta>@endif
                                            @if(!$l['conferido'])<x-sgf.etiqueta cor="amarelo" icone="ri-git-commit-line" class="ms-1">Conferir</x-sgf.etiqueta>@endif
                                        </div>
                                        @if($l['o_que'] !== $l['registro'])<a href="{{ $linkRegistro($l['registro_id']) }}" class="atv-sub">{{ Str::limit($l['registro'], 90) }}</a>
                                        @else<a href="{{ $linkRegistro($l['registro_id']) }}" class="atv-sub">ver registro</a>@endif
                                    </td>
                                    <td class="atv-telas">
                                        @if($l['endereco'])<a href="{{ url($l['endereco']) }}" target="_blank" class="{{ str_starts_with($l['onde'], '/') ? 'atv-uri' : '' }}">{{ $l['onde'] }}</a>
                                        @else<span class="{{ str_starts_with($l['onde'], '/') ? 'atv-uri' : '' }}">{{ $l['onde'] }}</span>@endif
                                    </td>
                                    <td class="text-end">{{ $l['quantidade'] }}</td>
                                    <td class="atv-valor {{ $l['negociado'] !== null ? 'atv-riscado' : '' }}">{{ $R($l['valor']) }}</td>
                                    <td class="text-end">
                                        @if($aberto)
                                            <input type="text" inputmode="decimal" name="negociado[{{ $l['chave'] }}]" form="form-negociar" value="{{ $campoNegociado($l) }}"
                                                   class="form-control form-control-sm text-end atv-negociado" placeholder="tabela" aria-label="Valor negociado de {{ $l['o_que'] }}" autocomplete="off">
                                        @elseif($l['negociado'] !== null)
                                            <span class="atv-valor">{{ $R($l['negociado']) }}</span>
                                        @else
                                            <span class="atv-sub">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($aberto)
                                            <input type="hidden" name="itens[]" value="{{ $l['chave'] }}" form="form-negociar">
                                            <input type="checkbox" class="form-check-input" name="pago[{{ $l['chave'] }}]" value="1" form="form-negociar"
                                                   @checked(old('pago.' . $l['chave'], $l['pago_dia'] ? 1 : 0)) aria-label="Pago no dia: {{ $l['o_que'] }}">
                                            @if($l['pago_dia'])<div class="atv-sub">{{ \Illuminate\Support\Carbon::parse($l['pago_dia'])->format('d/m') }}</div>@endif
                                        @elseif($l['pago_dia'])
                                            <x-sgf.etiqueta cor="ciano">{{ \Illuminate\Support\Carbon::parse($l['pago_dia'])->format('d/m') }}</x-sgf.etiqueta>
                                        @else
                                            <span class="atv-sub">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="atv-total"><td colspan="3">Total · {{ Cobranca::quantidade($chave, $r['quantidade']) }}</td><td></td><td class="atv-valor">{{ $R($r['valor']) }}</td><td class="atv-valor">{{ $R($r['cobrado']) }}</td><td></td></tr>
                        </tbody>
                    </table>
                </div>
            </x-sgf.card>
        @endforeach

        {{-- Barra de salvar: depois das tabelas, para ficar presa no pé da tela enquanto rola os itens --}}
        @if($aberto && $c['linhas'] !== [])
            <div class="atv-barra-negociar" id="barra-negociar">
                <span>Total com a negociação: <strong>{{ $R($c['total']) }}</strong>@if($temDesconto) <span class="atv-sub">(tabela {{ $R($c['tabela']) }} · descontos {{ $R($c['descontos']) }})</span>@endif
                    @if($temPagoNoDia) · falta receber <strong>{{ $R($c['aReceber']) }}</strong> <span class="atv-sub">(pago no dia {{ $R($c['pagoNoDia']) }})</span>@endif</span>
                <span class="atv-nao-salvo"><i class="ri-error-warning-line"></i> Há mudanças que ainda não foram salvas</span>
                <button type="submit" form="form-negociar" class="btn btn-primary btn-sm"><i class="ri-save-line"></i> Salvar negociação</button>
            </div>
        @endif

        @if($c['linhas'] === [])
            <x-sgf.card>
                <x-sgf.vazio titulo="Nada para cobrar neste período ainda" icone="ri-money-dollar-circle-line">
                    <p class="mt-2 mb-0">O que subir até {{ $periodo['fim']->format('d/m/Y') }} entra aqui.</p>
                </x-sgf.vazio>
            </x-sgf.card>
        @endif

        @if($aberto && $c['semValor']->isNotEmpty())
            <x-sgf.card :titulo="'No ar, mas sem valor (' . $c['semValor']->count() . ')'" icone="ri-error-warning-line" :corpo="false"
                        subtitulo="Registros do período que não somaram nada: confira o tipo e se as telas, os relatórios e o banco estão marcados.">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <tbody>
                            @foreach($c['semValor'] as $r)
                                <tr>
                                    <td class="atv-nowrap" style="width: 110px">{{ $r->feito_em->format('d/m/Y') }}</td>
                                    <td style="width: 170px"><x-sgf.etiqueta :cor="$r->corTipo()" :icone="$r->iconeTipo()" class="atv-nowrap">{{ $r->rotuloTipo() }}</x-sgf.etiqueta></td>
                                    <td><a href="{{ $linkRegistro($r->id) }}" class="atv-titulo text-decoration-none">{{ $r->titulo }}</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-sgf.card>
        @endif

        @if($aberto && $naoSubiu->isNotEmpty())
            <x-sgf.card :titulo="'Ainda não subiu · ' . $R($valorNaoSubiu)" icone="ri-time-line" :corpo="false" id="nao-subiu"
                        subtitulo="Está em desenvolvimento ou em teste: fica fora do total e entra na cobrança quando subir (quando ficar “No ar”).">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle atv-cobranca">
                        <thead><tr><th style="width: 110px">Feito em</th><th>O que foi feito</th><th>Quando subir, entra como</th><th class="text-end" style="width: 100px">Valor</th></tr></thead>
                        <tbody>
                            @foreach($naoSubiu as $n)
                                @php $r = $n['registro']; @endphp
                                <tr>
                                    <td class="atv-nowrap">{{ $r->feito_em->format('d/m/Y') }}</td>
                                    <td>
                                        <a href="{{ $linkRegistro($r->id) }}" class="atv-titulo text-decoration-none">{{ $r->titulo }}</a>
                                        <div class="mt-1"><x-sgf.etiqueta :cor="$r->corSituacao()">{{ $r->rotuloSituacao() }}</x-sgf.etiqueta></div>
                                    </td>
                                    <td class="atv-telas">
                                        @forelse($n['linhas'] as $l)
                                            @php $item = $l['o_que'] === $r->titulo ? $l['onde'] : preg_replace('/^Tela nova( do módulo)?: /u', 'tela ', $l['o_que']); @endphp
                                            <div>{{ Cobranca::CATEGORIAS[$l['categoria']]['rotulo'] }} · {{ Str::limit($item, 90) }} <span class="atv-sub">({{ $R($l['valor']) }})</span></div>
                                        @empty
                                            <span class="atv-sub">Nada marcado para cobrar ainda</span>
                                        @endforelse
                                    </td>
                                    <td class="atv-valor">{{ $R($n['valor']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-sgf.card>
        @endif

        @if($aberto && $periodo['primeiro'])
            <x-sgf.card titulo="Fechar o período como pago" icone="ri-checkbox-circle-line"
                        subtitulo="Guarda o total, o pagamento e o que entrou, com os preços de hoje. O que entrar no período fechado não conta de novo; o que ainda não subiu fica para quando subir.">
                <form method="POST" action="{{ route('atualizacoes.cobranca.fechar') }}" class="row g-3 align-items-end"
                      onsubmit="return confirm('Fechar {{ $periodo['rotulo'] }} como pago? O que está neste período não entra de novo na cobrança.')">
                    @csrf
                    <input type="hidden" name="fim" value="{{ $periodo['fim']->toDateString() }}">
                    <div class="col-6 col-lg-3">
                        <label class="form-label-sgf" for="pago_em">Pago em</label>
                        <input type="date" name="pago_em" id="pago_em" class="form-control" required value="{{ old('pago_em', now()->toDateString()) }}">
                    </div>
                    <div class="col-6 col-lg-3">
                        <label class="form-label-sgf" for="valor_pago">Valor pago (R$)</label>
                        <input type="number" name="valor_pago" id="valor_pago" class="form-control" step="0.01" min="0" value="{{ old('valor_pago', number_format($c['aReceber'], 2, '.', '')) }}">
                    </div>
                    <div class="col-12 col-lg">
                        <label class="form-label-sgf" for="observacao">Observação</label>
                        <input type="text" name="observacao" id="observacao" class="form-control" maxlength="255" value="{{ old('observacao') }}" placeholder="Ex.: Pix recebido">
                    </div>
                    <div class="col-12 col-lg-auto">
                        <button class="btn btn-primary" @disabled($c['conferir']->isNotEmpty() || !$c['incluidos'])><i class="ri-checkbox-circle-line"></i> Fechar como pago</button>
                    </div>
                    @if($hoje->lt($periodo['fim']))
                        <div class="col-12"><p class="atv-ajuda mb-0">O período vai até {{ $periodo['fim']->format('d/m/Y') }}. Se fechar antes, o que subir depois entra no próximo período.</p></div>
                    @endif
                </form>
            </x-sgf.card>
        @endif

        @if($pago && $podeReabrir)
            <form method="POST" action="{{ route('atualizacoes.cobranca.reabrir', $pago->id) }}" class="mb-4"
                  onsubmit="return confirm('Reabrir {{ $pago->rotulo() }}? O que está nele volta para a cobrança aberta.')">
                @csrf
                <button class="btn btn-light"><i class="ri-arrow-go-back-line"></i> Reabrir este período</button>
                <span class="atv-ajuda ms-2">Desfaz o fechamento (por exemplo, se foi fechado por engano).</span>
            </form>
        @endif
    @endif

    {{-- Tabela de precos (editavel) --}}
    <x-sgf.card titulo="Tabela de preços" icone="ri-price-tag-3-line" id="precos"
                subtitulo="Mudar um preço vale para os períodos abertos. O que já foi pago continua com o preço do dia em que foi fechado.">
        <form method="POST" action="{{ route('atualizacoes.cobranca.precos') }}">
            @csrf
            <input type="hidden" name="periodo" value="{{ $periodo['chave'] }}">
            <div class="atv-precos">
                @foreach(Cobranca::CATEGORIAS as $chave => $cat)
                    <div>
                        <label class="form-label-sgf" for="preco-{{ $chave }}"><i class="{{ $cat['icone'] }} me-1 atv-icone-{{ $cat['cor'] }}"></i>{{ $cat['rotulo'] }}</label>
                        <div class="input-group">
                            <span class="input-group-text">R$</span>
                            <input type="number" name="precos[{{ $chave }}]" id="preco-{{ $chave }}" class="form-control" step="0.01" min="0" required
                                   value="{{ old('precos.' . $chave, number_format($precosAtuais[$chave], 2, '.', '')) }}">
                            <span class="input-group-text">{{ $cat['preco'] }}</span>
                        </div>
                        <small class="atv-ajuda d-block mt-1">{{ $cat['ajuda'] }}</small>
                    </div>
                @endforeach
            </div>
            <button class="btn btn-primary mt-3"><i class="ri-save-line"></i> Salvar preços</button>
        </form>
    </x-sgf.card>
</div>
@endsection

@push('scripts')
<script>
    // Avisa que ha mudanca sem salvar na negociacao (valor negociado ou pago no dia)
    (function () {
        var barra = document.getElementById('barra-negociar');
        if (!barra) { return; }
        document.querySelectorAll('[form="form-negociar"]').forEach(function (campo) {
            ['input', 'change'].forEach(function (evento) {
                campo.addEventListener(evento, function () { barra.classList.add('is-alterado'); });
            });
        });
        // Enter num campo salva (em vez de nao fazer nada)
        document.querySelectorAll('input.atv-negociado').forEach(function (campo) {
            campo.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); document.getElementById('form-negociar').requestSubmit(); }
            });
        });
    })();
</script>
@endpush
