{{-- Area administrativa (so Master, com a senha do administrativo): bases dos municipios com as
     demandas de cada uma, Central de Atualizacoes e Cobrancas. Abre pelo link "Administrativo" no rodape da tela
     de escolher a base e fica liberada por 30 minutos sem uso (cada pagina aberta renova). --}}
@extends('layouts.administrativo')

@section('title', 'Administrativo')

@section('content')
    @php
        use App\Services\Atualizacoes\Cobranca;

        $numero = fn ($n) => number_format((int) $n, 0, ',', '.');
        $situacoes = [
            'ativo' => ['Ativa', 'verde'],
            'bloqueado' => ['Bloqueada', 'vermelho'],
            'pendente' => ['Pendente', 'amarelo'],
        ];
        $totalUcs = $bases->sum('ucs_total');
        $totalAtivas = $bases->sum('ucs_ativas');
        $abrirTroca = session('trocar_aberto') || $errors->hasAny(['senha_atual', 'senha_nova']);
    @endphp

    <section class="base-picker__content">
        <div class="base-picker__intro">
            <span class="eyebrow">Área restrita</span>
            <h1>Administrativo</h1>
            <p>Bases dos municípios, Central de Atualizações e Cobranças.
                @if($liberadoAte) Liberado até {{ $liberadoAte->format('H:i') }}: cada página aberta renova por mais 30 minutos. @endif
            </p>
        </div>

        @if(session('success'))
            <div class="picker-aviso picker-aviso--verde">{{ session('success') }}</div>
        @endif

        <div class="base-grid base-grid--3">
            <a href="{{ route('clientes.index') }}" class="base-card">
                <span class="base-card__icon"><i class="ri-government-line"></i></span>
                <span class="base-card__body">
                    <small>Gestão de bases</small>
                    <strong>Bases dos municípios</strong>
                    <em>{{ $bases->count() }} {{ $bases->count() === 1 ? 'base' : 'bases' }} · {{ $numero($totalUcs) }} demandas</em>
                </span>
                <span class="base-card__arrow"><i class="ri-arrow-right-line"></i></span>
            </a>

            <a href="{{ route('atualizacoes.index') }}" class="base-card">
                <span class="base-card__icon"><i class="ri-git-commit-line"></i></span>
                <span class="base-card__body">
                    <small>Atualizações do SGD</small>
                    <strong>Central de Atualizações</strong>
                    @if($atualizacoes)
                        <em>{{ $numero($atualizacoes['registros']) }} registros{{ $atualizacoes['conferir'] ? ' · ' . $numero($atualizacoes['conferir']) . ' para conferir' : '' }}{{ $atualizacoes['ultima'] ? ' · última em ' . \Illuminate\Support\Carbon::parse($atualizacoes['ultima'])->format('d/m') : '' }}</em>
                    @else
                        <em>Falta rodar o SQL do Controle de Atualizações</em>
                    @endif
                </span>
                <span class="base-card__arrow"><i class="ri-arrow-right-line"></i></span>
            </a>

            <a href="{{ route('atualizacoes.cobranca') }}" class="base-card">
                <span class="base-card__icon"><i class="ri-money-dollar-circle-line"></i></span>
                <span class="base-card__body">
                    @if($cobranca)
                        <small>Período aberto</small>
                        <strong>Cobranças</strong>
                        <em>{{ Cobranca::reais($cobranca['cobranca']['total']) }} até agora · {{ $cobranca['periodo']['rotulo'] }}</em>
                    @else
                        <small>Do dia 15 ao dia 15</small>
                        <strong>Cobranças</strong>
                        <em>Falta rodar o SQL do Controle de Atualizações</em>
                    @endif
                </span>
                <span class="base-card__arrow"><i class="ri-arrow-right-line"></i></span>
            </a>
        </div>

        <div class="adm-secao">
            <div class="adm-secao__topo">
                <div>
                    <h2>Demandas de cada base</h2>
                    <p>Unidades consumidoras cadastradas em cada município (ativas = situação ATIVO na Enel).</p>
                </div>
                <div>
                    <a href="{{ route('clientes.index') }}" class="adm-botao"><i class="ri-settings-3-line"></i> Gestão de bases</a>
                    <a href="{{ route('primeiro-acesso.create') }}" class="adm-botao adm-botao--azul"><i class="ri-add-line"></i> Criar nova base</a>
                </div>
            </div>

            <div class="adm-bases">
                @if($bases->isEmpty())
                    <div class="adm-vazio">Nenhuma base cadastrada ainda.</div>
                @else
                    <div class="adm-base adm-base--topo">
                        <span>Base</span><span>Demandas</span><span>Usuários</span><span></span>
                    </div>
                    @foreach($bases as $c)
                        @php([$rotulo, $cor] = $situacoes[$c->status] ?? [ucfirst((string) $c->status), 'amarelo'])
                        <div class="adm-base" data-base="{{ $c->id }}">
                            <div class="adm-base__nome">
                                <span class="base-card__icon">
                                    @if($c->logo)
                                        <img src="{{ Storage::url($c->logo) }}" alt="">
                                    @else
                                        <i class="ri-government-line"></i>
                                    @endif
                                </span>
                                <div>
                                    <strong title="{{ $c->nome }}">{{ $c->nome }}</strong>
                                    <small>Município</small>@if($c->status)<span class="adm-etiqueta adm-etiqueta--{{ $cor }}">{{ $rotulo }}</span>@endif
                                </div>
                            </div>
                            <div class="adm-base__num">
                                <strong>{{ $numero($c->ucs_total) }}</strong>
                                <small>{{ $c->ucs_total ? $numero($c->ucs_ativas) . ' em aberto' : 'nenhuma demanda ainda' }}</small>
                            </div>
                            <div class="adm-base__num">
                                <strong>{{ $numero($c->usuarios_count) }}</strong>
                                <small>{{ $c->usuarios_count === 1 ? 'usuário' : 'usuários' }}</small>
                            </div>
                            <div class="adm-base__acoes">
                                @if($c->posso_entrar)
                                    <form method="POST" action="{{ route('municipio.selecionar', $c->id) }}" class="m-0">@csrf<button type="submit" class="adm-botao adm-botao--azul" title="Trabalhar nesta base"><i class="ri-login-box-line"></i> Entrar</button></form>
                                @endif
                                <a href="{{ route('clientes.edit', $c) }}" class="adm-botao" title="Dados da base e usuários"><i class="ri-edit-line"></i> Editar</a>
                            </div>
                        </div>
                    @endforeach
                    <div class="adm-base adm-base--total">
                        <div class="adm-base__nome"><div><strong>Total</strong><small>{{ $bases->count() }} {{ $bases->count() === 1 ? 'base' : 'bases' }}</small></div></div>
                        <div class="adm-base__num">
                            <strong>{{ $numero($totalUcs) }}</strong>
                            <small>{{ $numero($totalAtivas) }} {{ $totalAtivas === 1 ? 'ativa' : 'ativas' }}</small>
                        </div>
                        <div></div><div></div>
                    </div>
                @endif
            </div>
        </div>

        <details class="adm-troca" @if($abrirTroca) open @endif>
            <summary>
                <i class="ri-key-2-line"></i> Trocar a senha do administrativo
                @if($senhaAlteradaEm)<small>· alterada em {{ $senhaAlteradaEm->format('d/m/Y \à\s H:i') }}</small>@endif
            </summary>
            <form method="POST" action="{{ route('administrativo.trocar-senha') }}">
                @csrf
                <input type="text" name="usuario_administrativo" value="Administrativo SGD" autocomplete="username" hidden readonly tabindex="-1">
                <div class="picker-campo">
                    <label for="senha_atual">Senha atual</label>
                    <input type="password" id="senha_atual" name="senha_atual" autocomplete="current-password" maxlength="200" required>
                    @error('senha_atual')<p class="picker-erro">{{ $message }}</p>@enderror
                </div>
                <div class="picker-campo">
                    <label for="senha_nova">Senha nova (pelo menos {{ \App\Services\Administrativo\SenhaAdministrativo::MINIMO }} caracteres)</label>
                    <input type="password" id="senha_nova" name="senha_nova" autocomplete="new-password" maxlength="200" required>
                    @error('senha_nova')<p class="picker-erro">{{ $message }}</p>@enderror
                </div>
                <div class="picker-campo">
                    <label for="senha_nova_confirmation">Repita a senha nova</label>
                    <input type="password" id="senha_nova_confirmation" name="senha_nova_confirmation" autocomplete="new-password" maxlength="200" required>
                </div>
                <button type="submit" class="picker-botao">Trocar</button>
            </form>
        </details>

        <footer class="base-picker__footer">
            <span><i class="ri-shield-keyhole-line"></i> A senha vale para todos os usuários Master</span>
            <span>Sair do sistema ou Bloquear fecha a área na hora</span>
        </footer>
    </section>
@endsection
