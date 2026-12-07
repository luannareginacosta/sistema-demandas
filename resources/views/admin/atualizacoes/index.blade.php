{{-- Controle de atualizacoes (so Master): numeros do periodo que abrem cada lista, e a lista escolhida.
     Atividade nos tipos da cobranca: modulo grande, implementacao, pequeno ajuste ou erro corrigido.
     Tela nova so quando criada do zero; relatorio conta uma vez em cada tela onde aparece. O ultimo
     numero e a cobranca do periodo aberto (do dia 15 ao dia 15), que abre a tela de Cobranca. --}}
@extends('layouts.administrativo')
@section('title', 'Controle de Atualizações')
@include('admin.atualizacoes._estilo')

@section('content')
@php
    use App\Http\Controllers\Admin\AtualizacaoController;
    use App\Models\Atualizacoes\Atualizacao;
    use App\Models\Atualizacoes\AtualizacaoRelatorio;
    use App\Models\Atualizacoes\AtualizacaoTela;
    use App\Services\Atualizacoes\Cobranca;
    use App\Services\Atualizacoes\ConferenciaBanco;
    use Illuminate\Support\Str;

    // Filtros que valem para todas as listas (o tipo e a aba vem dos numeros)
    $base = array_filter([
        'ano' => $f['ano'], 'mes' => $f['mes'], 'area' => $f['area'],
        'situacao' => $f['situacao'], 'busca' => $f['busca'], 'conferir' => $f['conferir'],
    ], fn ($v) => $v !== null && $v !== '');
    $url = fn (array $extra = []) => route('atualizacoes.index', array_filter($base + $extra, fn ($v) => $v !== null && $v !== ''));
    $plural = fn (int $n, string $um, string $varios) => $n . ' ' . ($n === 1 ? $um : $varios);
    $semana = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
    $c = $contagem;

    $ativo = [
        'modulo' => $aba === 'registros' && $f['tipo'] === 'modulo',
        'implementacao' => $aba === 'registros' && $f['tipo'] === 'implementacao',
        'ajuste' => $aba === 'registros' && $f['tipo'] === 'ajuste',
        'erro' => $aba === 'registros' && $f['tipo'] === 'erro',
        'telas' => $aba === 'telas',
        'relatorios' => $aba === 'relatorios',
        'banco' => $aba === 'banco',
    ];
    $dicaTelas = 'criadas do zero · ' . $plural($c['telas_implementacao'], 'com algo novo', 'com algo novo') . ' · ' . $plural($c['telas_ajustadas'], 'ajuste', 'ajustes');
    $dicaRelatorios = 'por tela onde aparece · ' . $plural($c['relatorios_novos_arquivos'], 'relatório', 'relatórios');
    $cobrancaAberta = $aberto['cobranca'];
    $partesBanco = array_filter([
        $c['tabelas'] ? $plural($c['tabelas'], 'tabela', 'tabelas') : null,
        $c['colunas'] ? $plural($c['colunas'], 'coluna', 'colunas') : null,
        $c['indices'] ? $plural($c['indices'], 'índice', 'índices') : null,
        $c['outras_banco'] ? $plural($c['outras_banco'], 'outra', 'outras') : null,
    ]);
    $dicaBanco = $c['banco_pendentes']
        ? '<span class="atv-falta">' . e($plural($c['banco_pendentes'], 'falta aplicar', 'faltam aplicar')) . '</span>'
        : e($partesBanco ? implode(' · ', $partesBanco) : 'nenhuma mudança');

    $tituloLista = $f['tipo'] ? Atualizacao::TIPOS[$f['tipo']]['plural'] : 'Tudo o que foi feito';
    // Etiqueta da atividade (modulo grande, implementacao, pequeno ajuste ou erro corrigido), usada em todas as listas
    $atividade = fn (Atualizacao $r) => '<span class="sgf-etiqueta sgf-tom-' . e($r->corTipo()) . '" title="' . e($r->rotuloTipo()) . '">'
        . ($r->iconeTipo() ? '<i class="' . e($r->iconeTipo()) . '"></i>' : '') . e($r->rotuloCurto()) . '</span>';
@endphp

<div class="main-content-container overflow-hidden pb-4">
    <x-sgf.cabecalho titulo="Controle de Atualizações" subtitulo="Cada atividade do SGD (módulo grande, implementação, pequeno ajuste ou erro corrigido), com as telas, os relatórios, o banco de dados e a cobrança" icone="ri-git-commit-line" :inicio="false" :caminho="['Administrativo' => route('administrativo.index'), 'Controle de Atualizações' => null]">
        <form method="POST" action="{{ route('atualizacoes.git') }}" class="m-0">
            @csrf
            <button class="btn btn-light" title="Lê os commits novos do Git deste servidor e cria os registros para conferir"><i class="ri-git-branch-line"></i> Buscar no Git</button>
        </form>
        <a href="{{ route('atualizacoes.imprimir', array_filter($base + ['tipo' => $f['tipo']])) }}" target="_blank" class="btn btn-light" title="Relatório com os filtros escolhidos, para imprimir ou salvar em PDF"><i class="ri-printer-line"></i> Relatório</a>
        <a href="{{ route('atualizacoes.cobranca') }}" class="btn btn-light" title="O que subiu do dia 15 ao dia 15, com o valor de cada coisa"><i class="ri-money-dollar-circle-line"></i> Cobrança</a>
        <a href="{{ route('atualizacoes.create') }}" class="btn btn-primary"><i class="ri-add-line"></i> Registrar</a>
    </x-sgf.cabecalho>

    @if(session('success'))<x-sgf.aviso cor="verde">{{ session('success') }}</x-sgf.aviso>@endif
    @if($errors->any())<x-sgf.aviso cor="vermelho">{{ $errors->first() }}</x-sgf.aviso>@endif
    @if($conferir > 0 && !$f['conferir'])
        <x-sgf.aviso cor="amarelo" icone="ri-git-commit-line">
            {{ $plural($conferir, 'registro veio do Git e falta conferir', 'registros vieram do Git e falta conferir') }}.
            <a href="{{ route('atualizacoes.index', ['conferir' => '1']) }}" class="fw-semibold">Ver para conferir</a>
        </x-sgf.aviso>
    @endif
    @if($f['conferir'])
        <x-sgf.aviso cor="amarelo" icone="ri-git-commit-line">
            Mostrando só o que veio do Git e falta conferir. Abra cada um, confira a atividade, as telas, os relatórios e o banco e salve.
            <a href="{{ route('atualizacoes.index') }}" class="fw-semibold">Ver tudo</a>
        </x-sgf.aviso>
    @endif
    @if($c['banco_pendentes'] > 0 && $aba !== 'banco')
        <x-sgf.aviso cor="vermelho" icone="ri-database-2-line">
            {{ $plural($c['banco_pendentes'], 'mudança no banco ainda não está', 'mudanças no banco ainda não estão') }} neste banco de dados.
            <a href="{{ $url(['aba' => 'banco']) }}" class="fw-semibold">Ver o que falta</a>
        </x-sgf.aviso>
    @endif

    {{-- Filtros --}}
    <div class="sgf-card">
        <form method="GET" action="{{ route('atualizacoes.index') }}" class="sgf-filtros row g-3 align-items-end">
            <input type="hidden" name="aba" value="{{ $aba }}">
            @if($f['tipo'])<input type="hidden" name="tipo" value="{{ $f['tipo'] }}">@endif
            @if($item)<input type="hidden" name="item" value="{{ $item }}">@endif
            @if($f['conferir'])<input type="hidden" name="conferir" value="1">@endif
            <div class="col-6 col-md-3 col-xl-1">
                <label>Ano</label>
                <select name="ano" class="form-select">
                    <option value="">Todos</option>
                    @foreach($anos as $a)
                        <option value="{{ $a }}" @selected($f['ano'] === $a)>{{ $a }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label>Mês</label>
                <select name="mes" class="form-select">
                    <option value="">Todos</option>
                    @foreach(AtualizacaoController::MESES as $n => $nome)
                        <option value="{{ $n }}" @selected($f['mes'] === $n)>{{ $nome }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label>Área</label>
                <select name="area" class="form-select">
                    <option value="">Todas</option>
                    @foreach(Atualizacao::AREAS as $chave => $nome)
                        <option value="{{ $chave }}" @selected($f['area'] === $chave)>{{ $nome }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label>Situação</label>
                <select name="situacao" class="form-select">
                    <option value="">Todas</option>
                    @foreach(Atualizacao::SITUACOES as $chave => $s)
                        <option value="{{ $chave }}" @selected($f['situacao'] === $chave)>{{ $s['rotulo'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md">
                <label>Buscar</label>
                <input type="search" name="busca" value="{{ $f['busca'] }}" class="form-control" placeholder="Título, tela, arquivo, tabela ou commit">
            </div>
            <div class="col-12 col-md-auto sgf-filtros-acoes">
                <button class="btn btn-primary"><i class="ri-filter-3-line"></i> Filtrar</button>
                <a href="{{ route('atualizacoes.index', ['aba' => $aba]) }}" class="btn btn-light">Limpar</a>
            </div>
        </form>
    </div>

    {{-- Numeros do periodo: os tipos da cobranca (modulo grande, implementacao, pequeno ajuste, erro
         corrigido) e o que eles produziram (telas e relatorios novos, banco). Cada um abre a sua lista;
         clique de novo para voltar. O ultimo e a cobranca do periodo aberto. --}}
    <div class="atv-numeros atv-numeros-4">
        @foreach(['modulo' => 'modulos', 'implementacao' => 'implementacoes', 'ajuste' => 'ajustes', 'erro' => 'erros'] as $tipo => $conta)
            @php $t = Atualizacao::TIPOS[$tipo]; @endphp
            <x-sgf.kpi :rotulo="$t['plural']" :valor="$c[$conta]" :dica="e($t['dica'])" :icone="$t['icone']" :cor="$t['cor']"
                       :href="$ativo[$tipo] ? $url() : $url(['tipo' => $tipo])" :class="$ativo[$tipo] ? 'atv-ativo' : ''" />
        @endforeach
        <x-sgf.kpi rotulo="Telas novas" :valor="$c['telas_novas']" :dica="e($dicaTelas)" icone="ri-window-line" cor="ciano"
                   ajuda="Só conta a tela criada do zero, uma vez (a mesma tela com abas ou vários tipos é uma só). Numa tela que já existia: algo novo (filtro, seção, botão) ou ajuste."
                   :href="$ativo['telas'] ? $url() : $url(['aba' => 'telas', 'item' => 'novo'])" :class="$ativo['telas'] ? 'atv-ativo' : ''" />
        <x-sgf.kpi rotulo="Relatórios novos" :valor="$c['relatorios_novos']" :dica="e($dicaRelatorios)" icone="ri-file-chart-line" cor="verde"
                   ajuda="Conta uma vez em cada tela onde o relatório aparece: o mesmo relatório em 5 telas conta 5. Embaixo, quantos relatórios (arquivos) são."
                   :href="$ativo['relatorios'] ? $url() : $url(['aba' => 'relatorios', 'item' => 'novo'])" :class="$ativo['relatorios'] ? 'atv-ativo' : ''" />
        <x-sgf.kpi rotulo="Mexeram no banco" :valor="$c['mexeram_banco']" :dica="$dicaBanco" icone="ri-database-2-line" :cor="$c['banco_pendentes'] ? 'vermelho' : 'cinza'"
                   ajuda="Quantos registros mudaram o banco de dados. Embaixo: tabelas, colunas e índices criados."
                   :href="$ativo['banco'] ? $url() : $url(['aba' => 'banco'])" :class="$ativo['banco'] ? 'atv-ativo' : ''" />
        <x-sgf.kpi rotulo="Cobrança" :valor="Cobranca::reais($cobrancaAberta['total'])" :dica="e($aberto['periodo']['rotulo'] . ' · aberto')" icone="ri-money-dollar-circle-line" cor="verde"
                   ajuda="O que subiu no período aberto (do dia 15 ao dia 15), com os preços da tabela. Não muda com os filtros desta tela."
                   :href="route('atualizacoes.cobranca')" />
    </div>

    @if($aba === 'registros')
        <x-sgf.card :titulo="$tituloLista . ' (' . $porDia->sum(fn ($dia) => $dia->count()) . ')'" icone="ri-list-check-2" :corpo="false"
                    subtitulo="Agrupado pelo dia em que ficou pronto. Clique numa linha para ver ou editar.">
            @if($porDia->isEmpty())
                <x-sgf.vazio titulo="Nada registrado neste filtro" icone="ri-git-commit-line">
                    <a href="{{ route('atualizacoes.create') }}" class="btn btn-primary mt-3"><i class="ri-add-line"></i> Registrar</a>
                </x-sgf.vazio>
            @else
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th style="width: 190px">Atividade</th>
                                <th>O que foi feito</th>
                                <th>Área</th>
                                <th>Situação</th>
                                <th>Feito por</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($porDia as $dia => $itens)
                                @php $data = \Illuminate\Support\Carbon::parse($dia); @endphp
                                <tr class="atv-dia">
                                    <td colspan="5">{{ $data->format('d/m/Y') }} · {{ $semana[$data->dayOfWeek] }}
                                        <span>{{ $plural($itens->count(), 'registro', 'registros') }}</span></td>
                                </tr>
                                @foreach($itens as $r)
                                    <tr class="atv-clicavel" onclick="window.location='{{ route('atualizacoes.edit', $r->id) }}'">
                                        <td>
                                            <x-sgf.etiqueta :cor="$r->corTipo()" :icone="$r->iconeTipo()" class="atv-nowrap">{{ $r->rotuloTipo() }}</x-sgf.etiqueta>
                                        </td>
                                        <td>
                                            <div class="atv-titulo">
                                                {{ $r->titulo }}
                                                @if(!$r->conferido)<x-sgf.etiqueta cor="amarelo" icone="ri-git-commit-line" class="ms-1">Conferir</x-sgf.etiqueta>@endif
                                                @if($r->periodo_id)<x-sgf.etiqueta cor="verde" icone="ri-checkbox-circle-line" class="ms-1" title="Já entrou num período pago da cobrança">Pago</x-sgf.etiqueta>@endif
                                            </div>
                                            @if($r->descricao)<div class="atv-sub">{{ Str::limit($r->descricao, 180) }}</div>@endif
                                            @if($r->telas->isNotEmpty() || $r->relatorios->isNotEmpty() || $r->banco->isNotEmpty())
                                                <div class="atv-contas">
                                                    @php
                                                        $tn = $r->telas->where('tipo', AtualizacaoTela::CRIADO)->count();
                                                        $ti = $r->telas->where('tipo', 'implementacao')->count();
                                                        $ta = $r->telas->where('tipo', 'ajuste')->count();
                                                        $rn = $r->relatorios->where('tipo', AtualizacaoRelatorio::CRIADO)->count();
                                                        $ri = $r->relatorios->where('tipo', 'implementacao')->count();
                                                        $ra = $r->relatorios->where('tipo', 'ajuste')->count();
                                                    @endphp
                                                    @if($tn)<span><i class="ri-window-line"></i>{{ $plural($tn, 'tela nova', 'telas novas') }}</span>@endif
                                                    @if($ti)<span><i class="ri-window-line"></i>{{ $plural($ti, 'tela com algo novo', 'telas com algo novo') }}</span>@endif
                                                    @if($ta)<span><i class="ri-window-line"></i>{{ $plural($ta, 'ajuste em tela', 'ajustes em telas') }}</span>@endif
                                                    @if($rn)<span><i class="ri-file-chart-line"></i>{{ $plural($rn, 'relatório novo', 'relatórios novos') }}{{ $rn > 1 ? ' (por tela)' : '' }}</span>@endif
                                                    @if($ri)<span><i class="ri-file-chart-line"></i>{{ $plural($ri, 'relatório com algo novo', 'relatórios com algo novo') }}</span>@endif
                                                    @if($ra)<span><i class="ri-file-chart-line"></i>{{ $plural($ra, 'ajuste em relatório', 'ajustes em relatórios') }}</span>@endif
                                                    @if($r->banco->isNotEmpty())<span><i class="ri-database-2-line"></i>mexeu no banco</span>@endif
                                                </div>
                                            @endif
                                        </td>
                                        <td class="atv-sub">{{ $r->rotuloArea() }}</td>
                                        <td><x-sgf.etiqueta :cor="$r->corSituacao()">{{ $r->rotuloSituacao() }}</x-sgf.etiqueta></td>
                                        <td class="atv-sub">{{ $r->autor ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-sgf.card>
    @endif

    @if($aba === 'telas')
        @php
            $tituloTelas = match ($item) { 'novo' => 'Telas criadas do zero', 'implementacao' => 'Telas com algo novo', 'ajuste' => 'Ajustes em telas', default => 'Telas' };
            $abasTelas = [
                ['rotulo' => 'Criadas do zero', 'url' => $url(['aba' => 'telas', 'item' => 'novo']), 'ativo' => $item === 'novo', 'num' => $c['telas_novas'], 'icone' => 'ri-sparkling-2-line'],
                ['rotulo' => 'Algo novo', 'url' => $url(['aba' => 'telas', 'item' => 'implementacao']), 'ativo' => $item === 'implementacao', 'num' => $c['telas_implementacao'], 'icone' => 'ri-add-box-line'],
                ['rotulo' => 'Ajustes', 'url' => $url(['aba' => 'telas', 'item' => 'ajuste']), 'ativo' => $item === 'ajuste', 'num' => $c['telas_ajustadas'], 'icone' => 'ri-tools-line'],
                ['rotulo' => 'Todas', 'url' => $url(['aba' => 'telas']), 'ativo' => $item === null],
            ];
        @endphp
        <x-sgf.abas :itens="$abasTelas" />
        <x-sgf.card :titulo="$tituloTelas . ' (' . $telas->count() . ')'" icone="ri-window-line" :corpo="false"
                    subtitulo="Tela nova só quando foi criada do zero (com abas ou vários tipos, conta uma vez). Algo novo: entrou uma coisa nova numa tela que já existia (filtro, seção, botão). Ajuste: mudou o que já existia. Os dois dizem se a tela é nova (criada neste controle) ou velha.">
            @if($telas->isEmpty())
                <x-sgf.vazio titulo="Nenhuma tela neste filtro" icone="ri-window-line" />
            @else
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr><th>Data</th><th>Atividade</th><th>Tela</th><th>Endereço</th><th>Na tela</th><th>Registro</th><th>Situação</th></tr>
                        </thead>
                        <tbody>
                            @foreach($telas as $t)
                                @php $r = $t->atualizacao; @endphp
                                <tr>
                                    <td class="atv-nowrap">{{ $r->feito_em->format('d/m/Y') }}</td>
                                    <td>{!! $atividade($r) !!}</td>
                                    <td>
                                        <div class="atv-titulo">{{ $t->nome }}</div>
                                        @if($t->arquivo)<div class="atv-arquivo">{{ $t->arquivo }}</div>@endif
                                    </td>
                                    <td>
                                        @if($t->link())<a href="{{ $t->link() }}" target="_blank" class="atv-uri">{{ $t->endereco }}</a>
                                        @else<span class="atv-uri">{{ $t->endereco ?: '—' }}</span>@endif
                                    </td>
                                    <td>
                                        <x-sgf.etiqueta :cor="AtualizacaoTela::TIPOS[$t->tipo]['cor'] ?? 'cinza'">{{ $t->rotuloTipo() }}</x-sgf.etiqueta>
                                        @if($t->onde($telasCriadas))<div class="atv-sub mt-1">{{ $t->onde($telasCriadas) }}</div>@endif
                                    </td>
                                    <td><a href="{{ route('atualizacoes.edit', $r->id) }}" class="atv-sub">{{ Str::limit($r->titulo, 70) }}</a></td>
                                    <td><x-sgf.etiqueta :cor="$r->corSituacao()">{{ $r->rotuloSituacao() }}</x-sgf.etiqueta></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-sgf.card>
    @endif

    @if($aba === 'relatorios')
        @php
            $tituloRelatorios = match ($item) { 'novo' => 'Relatórios criados do zero', 'implementacao' => 'Relatórios com algo novo', 'ajuste' => 'Ajustes em relatórios', default => 'Relatórios' };
            $abasRelatorios = [
                ['rotulo' => 'Criados do zero', 'url' => $url(['aba' => 'relatorios', 'item' => 'novo']), 'ativo' => $item === 'novo', 'num' => $c['relatorios_novos'], 'icone' => 'ri-sparkling-2-line'],
                ['rotulo' => 'Algo novo', 'url' => $url(['aba' => 'relatorios', 'item' => 'implementacao']), 'ativo' => $item === 'implementacao', 'num' => $c['relatorios_implementacao'], 'icone' => 'ri-add-box-line'],
                ['rotulo' => 'Ajustes', 'url' => $url(['aba' => 'relatorios', 'item' => 'ajuste']), 'ativo' => $item === 'ajuste', 'num' => $c['relatorios_ajustados'], 'icone' => 'ri-tools-line'],
                ['rotulo' => 'Todos', 'url' => $url(['aba' => 'relatorios']), 'ativo' => $item === null],
            ];
        @endphp
        <x-sgf.abas :itens="$abasRelatorios" />
        <x-sgf.card :titulo="$tituloRelatorios . ' (' . $relatorios->count() . ')'" icone="ri-file-chart-line" :corpo="false"
                    subtitulo="Uma linha por tela onde o relatório aparece: o mesmo relatório em 5 telas conta 5. O arquivo diz qual é o relatório; PDF e Excel são arquivos diferentes. Algo novo: entrou uma parte nova num relatório que já existia. Ajuste: mudou o que já existia.">
            @if($relatorios->isEmpty())
                <x-sgf.vazio titulo="Nenhum relatório neste filtro" icone="ri-file-chart-line" />
            @else
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr><th>Data</th><th>Atividade</th><th>Relatório</th><th>Tela onde aparece</th><th>Formato</th><th>No relatório</th></tr>
                        </thead>
                        <tbody>
                            @foreach($relatorios as $rel)
                                @php $r = $rel->atualizacao; @endphp
                                <tr>
                                    <td class="atv-nowrap">{{ $r->feito_em->format('d/m/Y') }}</td>
                                    <td>{!! $atividade($r) !!}</td>
                                    <td>
                                        <div class="atv-titulo">
                                            {{ $rel->nome }}
                                            @if($rel->link())<a href="{{ $rel->link() }}" target="_blank" class="atv-abrir" title="Abrir o relatório"><i class="ri-external-link-line"></i></a>@endif
                                        </div>
                                        @if($rel->arquivo)<div class="atv-arquivo">{{ $rel->arquivo }}</div>@endif
                                        <a href="{{ route('atualizacoes.edit', $r->id) }}" class="atv-sub">{{ Str::limit($r->titulo, 80) }}</a>
                                    </td>
                                    <td class="atv-telas" style="max-width: 320px">{{ $rel->tela ?: '—' }}</td>
                                    <td class="atv-nowrap">{{ $rel->rotuloFormato() }}</td>
                                    <td>
                                        <x-sgf.etiqueta :cor="AtualizacaoRelatorio::TIPOS[$rel->tipo]['cor'] ?? 'cinza'">{{ $rel->rotuloTipo() }}</x-sgf.etiqueta>
                                        @if($rel->onde($relatoriosCriados))<div class="atv-sub mt-1">{{ $rel->onde($relatoriosCriados) }}</div>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-sgf.card>
    @endif

    @if($aba === 'banco')
        <x-sgf.card :titulo="'Mudanças no banco (' . $banco->count() . ')'" icone="ri-database-2-line" :corpo="false"
                    subtitulo="A coluna “Neste banco” é conferida agora, no banco que o sistema está usando.">
            @if($banco->isEmpty())
                <x-sgf.vazio titulo="Nenhuma mudança no banco neste filtro" icone="ri-database-2-line" />
            @else
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr><th>Data</th><th>Atividade</th><th>Mudança</th><th>Colunas ou índices</th><th>Neste banco</th><th>Registro</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach($banco as $item)
                                @php
                                    $b = $item['linha'];
                                    $conf = $item['conferencia'];
                                    $estado = ConferenciaBanco::ESTADOS[$conf['estado']];
                                    $r = $b->atualizacao;
                                @endphp
                                <tr>
                                    <td class="atv-nowrap">{{ $r->feito_em->format('d/m/Y') }}</td>
                                    <td>{!! $atividade($r) !!}</td>
                                    <td>
                                        <div class="atv-nowrap">{{ $b->rotuloAcao() }}</div>
                                        @if($b->tabela)<div class="atv-itens fw-semibold">{{ $b->tabela }}</div>@endif
                                    </td>
                                    <td style="max-width: 300px">
                                        @if($b->listaItens())
                                            <div class="atv-itens">
                                                @foreach($b->listaItens() as $i)
                                                    <span class="{{ in_array($i, $conf['faltando'], true) ? 'atv-falta' : '' }}">{{ $i }}</span>{{ !$loop->last ? ',' : '' }}
                                                @endforeach
                                            </div>
                                        @endif
                                        @if($b->descricao)<div class="atv-sub">{{ $b->descricao }}</div>@endif
                                    </td>
                                    <td style="min-width: 190px; max-width: 250px">
                                        <x-sgf.etiqueta :cor="$estado['cor']" :icone="$estado['icone']">{{ $estado['rotulo'] }}</x-sgf.etiqueta>
                                        <div class="atv-sub mt-1">{{ $conf['texto'] }}</div>
                                    </td>
                                    <td style="max-width: 220px">
                                        <a href="{{ route('atualizacoes.edit', $r->id) }}" class="atv-sub">{{ Str::limit($r->titulo, 60) }}</a>
                                        @if($b->arquivo_sql)<div class="atv-sub atv-quebra"><i class="ri-file-code-line"></i> {{ basename($b->arquivo_sql) }}</div>@endif
                                    </td>
                                    <td class="text-end">
                                        @if(!$b->conferivel())
                                            <form method="POST" action="{{ route('atualizacoes.banco.aplicado', $b->id) }}" class="m-0">
                                                @csrf
                                                <button class="btn btn-sm btn-light atv-nowrap" title="Para o que o SGD não consegue conferir sozinho">
                                                    {{ $b->aplicado_em ? 'Desmarcar' : 'Marcar aplicado' }}
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-sgf.card>
    @endif
</div>
@endsection
