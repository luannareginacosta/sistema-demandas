{{-- Registrar ou editar um registro do Controle de atualizacoes. --}}
@extends('layouts.administrativo')
@section('title', $registro->exists ? 'Editar registro · Controle de Atualizações' : 'Registrar · Controle de Atualizações')
@include('admin.atualizacoes._estilo')

@section('content')
@php
    use App\Models\Atualizacoes\Atualizacao;
    use App\Models\Atualizacoes\AtualizacaoBanco;
    use App\Models\Atualizacoes\AtualizacaoRelatorio;
    use App\Models\Atualizacoes\AtualizacaoTela;
    use App\Services\Atualizacoes\Cobranca;

    $existe = $registro->exists;
    $hora = fn ($item) => $item->feito_em?->format('Y-m-d H:i:s');
    $telasForm = old('telas', $existe ? $registro->telas->map(fn ($t) => $t->only(['nome', 'endereco', 'arquivo', 'tipo']) + ['feito_em' => $hora($t)])->all() : []);
    $relatoriosForm = old('relatorios', $existe ? $registro->relatorios->map(fn ($r) => $r->only(['nome', 'arquivo', 'tela', 'endereco', 'formato', 'tipo']) + ['feito_em' => $hora($r)])->all() : []);
    $bancoForm = old('banco', $existe ? $registro->banco->map(fn ($b) => [
        'acao' => $b->acao, 'tabela' => $b->tabela, 'itens' => $b->itens, 'descricao' => $b->descricao,
        'arquivo_sql' => $b->arquivo_sql, 'aplicado_em' => $b->aplicado_em?->toDateString(),
    ])->all() : []);
    $tipo = old('tipo', $registro->tipo);
    $proximo = max(count($telasForm), count($relatoriosForm), count($bancoForm)) + 1;
    $commits = $existe ? $registro->commits : collect();
    // Quanto cada tipo vale (tabela de precos da Cobranca)
    $R = fn (string $chave) => Cobranca::reais($precos[$chave]);
    $valeTipo = [
        'modulo' => $R('modulo') . ' por tela nova',
        'implementacao' => $R('tela') . ' por tela nova ou coisa nova · ' . $R('relatorio') . ' por tela do relatório novo',
        'ajuste' => $R('ajuste') . ' cada',
        'erro' => $R('ajuste') . ' cada',
    ];
@endphp

<div class="main-content-container overflow-hidden pb-4">
    <x-sgf.cabecalho :titulo="$existe ? 'Editar registro' : 'Registrar atualização'"
                     :subtitulo="$existe ? 'Registro de ' . $registro->feito_em->format('d/m/Y') . ($registro->origem === 'git' ? ' · veio do Git' : '') : 'O que foi feito, telas, relatórios e banco de dados'"
                     icone="ri-git-commit-line"
                     :inicio="false" :caminho="['Administrativo' => route('administrativo.index'), 'Controle de Atualizações' => route('atualizacoes.index'), ($existe ? 'Editar' : 'Registrar') => null]" />

    @if(session('success'))<x-sgf.aviso cor="verde">{{ session('success') }}</x-sgf.aviso>@endif
    @if($periodo)
        <x-sgf.aviso cor="verde" icone="ri-checkbox-circle-line">
            Este registro já entrou num período pago da cobrança ({{ $periodo->rotulo() }}). Mudar aqui não muda o que já foi pago;
            trabalho novo vai num registro novo. <a href="{{ route('atualizacoes.cobranca', ['periodo' => 'p' . $periodo->id]) }}" class="fw-semibold">Ver o período</a>
        </x-sgf.aviso>
    @endif
    @if($errors->any())
        <x-sgf.aviso cor="vermelho">
            Confira o formulário:
            <ul class="mb-0 mt-1">@foreach($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul>
        </x-sgf.aviso>
    @endif

    {{-- Registro vindo do Git: pode ser parte de algo que ja estava registrado --}}
    @if($existe && $registro->origem === 'git' && $candidatos->isNotEmpty())
        <x-sgf.card titulo="Este commit é de algo que já está registrado?" icone="ri-git-merge-line"
                    subtitulo="Por exemplo, uma tela que estava “Em desenvolvimento” e agora subiu. Ao juntar, os commits passam para o registro escolhido, ele fica “No ar” e este aqui é apagado.">
            <form method="POST" action="{{ route('atualizacoes.juntar', $registro->id) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-12 col-lg">
                    <label class="form-label-sgf">Juntar com</label>
                    <select name="destino" class="form-select" required>
                        <option value="">Escolha o registro</option>
                        @foreach($candidatos as $cand)
                            <option value="{{ $cand->id }}" @selected($sugerido === $cand->id)>
                                {{ $cand->feito_em->format('d/m/Y') }} · {{ \Illuminate\Support\Str::limit($cand->titulo, 90) }} · {{ $cand->rotuloSituacao() }}{{ $cand->periodo_id ? ' · já pago' : '' }}{{ $sugerido === $cand->id ? ' · mesmo arquivo SQL' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-auto">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="levar_sugestoes" value="1" id="levar_sugestoes">
                        <label class="form-check-label" for="levar_sugestoes">Levar também as telas, relatórios e banco daqui</label>
                    </div>
                </div>
                <div class="col-12 col-lg-auto">
                    <button class="btn btn-primary" onclick="return confirm('Juntar os commits a esse registro e apagar este?')"><i class="ri-git-merge-line"></i> Juntar</button>
                </div>
            </form>
        </x-sgf.card>
    @endif

    <form method="POST" action="{{ $existe ? route('atualizacoes.update', $registro->id) : route('atualizacoes.store') }}" id="form-atualizacao">
        @csrf
        @if($existe) @method('PUT') @endif

        <x-sgf.card titulo="O que foi feito" icone="ri-edit-2-line">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label-sgf">Atividade</label>
                    <div class="atv-tipo">
                        @foreach(Atualizacao::TIPOS as $chave => $t)
                            <label>
                                <input type="radio" name="tipo" value="{{ $chave }}" @checked($tipo === $chave)>
                                <span><strong><i class="{{ $t['icone'] }}"></i> {{ $t['rotulo'] }}</strong><small>{{ $t['ajuda'] }}</small><small class="atv-preco-tipo">{{ $valeTipo[$chave] }}</small></span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label-sgf" for="titulo">O que foi feito</label>
                    <input type="text" name="titulo" id="titulo" class="form-control" maxlength="200" required value="{{ old('titulo', $registro->titulo) }}" placeholder="Ex.: Cards da tela Início abrem listagens com relatório em PDF">
                </div>
                <div class="col-12">
                    <label class="form-label-sgf" for="descricao">Detalhes</label>
                    <textarea name="descricao" id="descricao" class="form-control" rows="4" placeholder="Como funciona, onde fica, o que mudou">{{ old('descricao', $registro->descricao) }}</textarea>
                </div>
                <div class="col-6 col-xl-3">
                    <label class="form-label-sgf" for="feito_em">Data</label>
                    <input type="date" name="feito_em" id="feito_em" class="form-control" required value="{{ old('feito_em', $registro->feito_em?->toDateString()) }}">
                </div>
                <div class="col-6 col-xl-3">
                    <label class="form-label-sgf" for="situacao">Situação</label>
                    <select name="situacao" id="situacao" class="form-select">
                        @foreach(Atualizacao::SITUACOES as $chave => $sit)
                            <option value="{{ $chave }}" @selected(old('situacao', $registro->situacao) === $chave)>{{ $sit['rotulo'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-xl-3">
                    <label class="form-label-sgf" for="area">Área</label>
                    <select name="area" id="area" class="form-select">
                        @foreach(Atualizacao::AREAS as $chave => $nome)
                            <option value="{{ $chave }}" @selected(old('area', $registro->area) === $chave)>{{ $nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-xl-3">
                    <label class="form-label-sgf" for="autor">Feito por</label>
                    <input type="text" name="autor" id="autor" class="form-control" maxlength="100" list="autores" value="{{ old('autor', $registro->autor) }}">
                    <datalist id="autores">@foreach($autores as $a)<option value="{{ $a }}">@endforeach</datalist>
                </div>
            </div>
        </x-sgf.card>

        <x-sgf.card titulo="Telas" icone="ri-window-line" subtitulo="Criada do zero: a tela não existia (com abas ou vários tipos, é uma linha só). Algo novo na tela: entrou uma coisa nova numa tela que já existia (filtro, seção, botão) e conta como tela nova. Ajuste: mudou o que já existia. O arquivo da tela diz se a mudança foi numa tela nova ou velha.">
            <div class="atv-linhas-cab d-none d-lg-grid {{ $telasForm ? '' : 'atv-oculto' }}" data-cab="telas" style="grid-template-columns: minmax(0, 1.6fr) minmax(0, 1.2fr) minmax(0, 1.6fr) 170px 76px"><span>Tela</span><span>Endereço</span><span>Arquivo</span><span>Na tela</span><span></span></div>
            <div class="atv-linhas" data-tipo="telas">
                @foreach($telasForm as $i => $t)
                    @include('admin.atualizacoes._linha-tela', ['i' => $i, 't' => $t])
                @endforeach
            </div>
            <button type="button" class="btn btn-light atv-mais" data-adicionar="telas"><i class="ri-add-line"></i> Adicionar tela</button>
        </x-sgf.card>

        <x-sgf.card titulo="Relatórios" icone="ri-file-chart-line" subtitulo="Uma linha por tela onde o relatório aparece: o mesmo relatório em 5 telas são 5 linhas (use o botão de duplicar e troque a tela). O arquivo diz qual é o relatório; PDF e Excel são arquivos diferentes. Criado do zero: não existia. Algo novo no relatório: entrou uma parte nova num relatório que já existia. Ajuste: mudou o que já existia.">
            <div class="atv-linhas" data-tipo="relatorios">
                @foreach($relatoriosForm as $i => $rel)
                    @include('admin.atualizacoes._linha-relatorio', ['i' => $i, 'rel' => $rel])
                @endforeach
            </div>
            <button type="button" class="btn btn-light atv-mais" data-adicionar="relatorios"><i class="ri-add-line"></i> Adicionar relatório</button>
        </x-sgf.card>

        <x-sgf.card titulo="Banco de dados" icone="ri-database-2-line" subtitulo="Tabela nova conta como API ({{ Cobranca::reais($precos['api']) }} por tabela); coluna, índice, alteração e dados são ajuste no banco. Tabela nova, colunas novas e índice o SGD confere sozinho se já estão no banco. Alteração e dados: informe quando foi aplicado.">
            <div class="atv-linhas" data-tipo="banco">
                @foreach($bancoForm as $i => $b)
                    @include('admin.atualizacoes._linha-banco', ['i' => $i, 'b' => $b])
                @endforeach
            </div>
            <button type="button" class="btn btn-light atv-mais" data-adicionar="banco"><i class="ri-add-line"></i> Adicionar mudança no banco</button>
        </x-sgf.card>

        <x-sgf.card titulo="Commits do Git" icone="ri-git-commit-line" subtitulo="Commits ligados a este registro não voltam no “Buscar no Git”.">
            @forelse($commits as $commit)
                <div class="atv-commit">
                    <a href="{{ $commit->link() }}" target="_blank" class="atv-uri" title="{{ $commit->hash }}">{{ $commit->curto() }}</a>
                    <span class="flex-grow-1">{{ $commit->mensagem }}</span>
                    <span class="atv-sub atv-nowrap">{{ $commit->feito_em?->format('d/m/Y H:i') }}{{ $commit->autor ? ' · ' . $commit->autor : '' }}</span>
                </div>
            @empty
                <p class="atv-ajuda">Nenhum commit ligado ainda.</p>
            @endforelse
            <div class="mt-3">
                <label class="form-label-sgf" for="commits_novos">Ligar commits</label>
                <input type="text" name="commits_novos" id="commits_novos" class="form-control" value="{{ old('commits_novos') }}" placeholder="Cole o hash de um ou mais commits, separados por espaço (ex.: 9c5ea15)">
            </div>
        </x-sgf.card>

        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="ri-save-line"></i> {{ $existe && !$registro->conferido ? 'Salvar e marcar como conferido' : 'Salvar' }}</button>
                <a href="{{ route('atualizacoes.index') }}" class="btn btn-light">Cancelar</a>
            </div>
            @if($existe)
                <button type="submit" form="form-excluir" class="btn btn-danger" onclick="return confirm('Excluir este registro? Os commits dele não voltam no “Buscar no Git”.')"><i class="ri-delete-bin-line"></i> Excluir</button>
            @endif
        </div>
    </form>

    @if($existe)
        <form method="POST" action="{{ route('atualizacoes.destroy', $registro->id) }}" id="form-excluir" class="d-none">
            @csrf
            @method('DELETE')
        </form>
    @endif
</div>

{{-- Modelos das linhas novas (__I__ vira o numero da linha) --}}
<template id="tpl-telas">@include('admin.atualizacoes._linha-tela', ['i' => '__I__', 't' => ['tipo' => 'nova']])</template>
<template id="tpl-relatorios">@include('admin.atualizacoes._linha-relatorio', ['i' => '__I__', 'rel' => ['formato' => 'pdf', 'tipo' => 'novo']])</template>
<template id="tpl-banco">@include('admin.atualizacoes._linha-banco', ['i' => '__I__', 'b' => ['acao' => 'colunas_novas']])</template>
@endsection

@push('scripts')
<script>
(function () {
    let proximo = {{ $proximo }};

    document.querySelectorAll('[data-adicionar]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            const tipo = this.dataset.adicionar;
            const lista = document.querySelector('.atv-linhas[data-tipo="' + tipo + '"]');
            lista.insertAdjacentHTML('beforeend', document.getElementById('tpl-' + tipo).innerHTML.replaceAll('__I__', proximo++));
            const cabecalho = document.querySelector('[data-cab="' + tipo + '"]');
            if (cabecalho) cabecalho.classList.remove('atv-oculto');
            const campo = lista.lastElementChild.querySelector('input, select');
            if (campo) campo.focus();
        });
    });

    document.addEventListener('click', function (e) {
        const remover = e.target.closest('[data-remover]');
        if (remover) {
            remover.closest('.atv-linha').remove();
            return;
        }
        const duplicar = e.target.closest('[data-duplicar]');
        if (duplicar) {
            const linha = duplicar.closest('.atv-linha');
            const copia = linha.cloneNode(true);
            const i = proximo++;
            const originais = linha.querySelectorAll('[name]');
            copia.querySelectorAll('[name]').forEach(function (campo, n) {
                campo.name = campo.name.replace(/\[[^\]]+\]/, '[' + i + ']');
                campo.value = originais[n].value;
            });
            linha.after(copia);
            const tela = copia.querySelector('[data-foco]');
            if (tela) { tela.focus(); tela.select(); }
        }
    });
})();
</script>
@endpush
