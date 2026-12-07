{{-- Moldura das telas do administrativo, FORA do sistema (sem o menu lateral e sem o topo de dentro
     das bases): area administrativa, bases dos municipios, Central de Atualizacoes e Cobrancas. Mesmo
     visual da tela de escolher a base. A barra do administrativo so aparece com a area liberada. --}}
@php
    $admLiberado = app(\App\Services\Administrativo\SenhaAdministrativo::class)->liberado();
    $admCobranca = request()->routeIs('atualizacoes.cobranca*');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Administrativo') | SGDemandas</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
    <link rel="stylesheet" href="{{ asset('assets/css/remixicon.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('assets/images/sgd-favicon.png') }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/sgf-padrao.css') }}?v={{ @filemtime(public_path('assets/css/sgf-padrao.css')) }}">
    @stack('head')
    @include('auth._seletor-estilo')
    <style>
        /* Moldura do administrativo: mais larga que a tela de escolher a base (as listas do Controle) */
        .adm-moldura .base-picker__shell { width: min(1320px, 100%); }
        .adm-moldura .base-picker__topbar { min-height: 60px; margin-bottom: 14px; }
        .adm-nav { display: flex; justify-content: space-between; align-items: center; gap: 8px 12px; flex-wrap: wrap; margin-bottom: 22px;
            padding: 6px; border: 1px solid var(--picker-line); border-radius: 14px; background: rgba(255, 255, 255, .78); }
        .adm-nav__links, .adm-nav__acoes { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
        .adm-nav a, .adm-nav button { display: inline-flex; align-items: center; gap: 6px; padding: 8px 13px; border: 0; border-radius: 10px;
            color: #59647a; background: transparent; font: inherit; font-size: 13px; font-weight: 600; line-height: 1.2; text-decoration: none;
            white-space: nowrap; cursor: pointer; }
        .adm-nav a:hover, .adm-nav button:hover { color: var(--picker-primary); background: #f1f5fb; }
        .adm-nav a.is-ativo { color: #fff; background: var(--picker-primary); }
        .adm-nav i { font-size: 16px; }
        .adm-nav form { margin: 0; }
        .adm-moldura .main-content-container { padding-bottom: 8px; }
        @media (max-width: 767px) {
            .adm-nav a, .adm-nav button { padding: 7px 10px; font-size: 12.5px; }
        }
    </style>
</head>

<body class="adm-corpo">
    <main class="base-picker adm-moldura">
        <div class="base-picker__shell">
            @include('auth._seletor-topo', ['logoLink' => $admLiberado ? route('administrativo.index') : route('municipio.escolher')])

            @if($admLiberado)
                <nav class="adm-nav" aria-label="Área administrativa">
                    <div class="adm-nav__links">
                        <a href="{{ route('administrativo.index') }}" @class(['is-ativo' => request()->routeIs('administrativo.*')])><i class="ri-shield-keyhole-line"></i> Administrativo</a>
                        <a href="{{ route('clientes.index') }}" @class(['is-ativo' => request()->routeIs('clientes.*')])><i class="ri-government-line"></i> Bases</a>
                        <a href="{{ route('atualizacoes.index') }}" @class(['is-ativo' => request()->routeIs('atualizacoes.*') && !$admCobranca])><i class="ri-git-commit-line"></i> Central de Atualizações</a>
                        <a href="{{ route('atualizacoes.cobranca') }}" @class(['is-ativo' => $admCobranca])><i class="ri-money-dollar-circle-line"></i> Cobranças</a>
                    </div>
                    <div class="adm-nav__acoes">
                        <a href="{{ route('municipio.escolher') }}" title="Voltar para a escolha da base (entrar no sistema)"><i class="ri-arrow-left-line"></i> Escolher base</a>
                        <form method="POST" action="{{ route('administrativo.bloquear') }}">
                            @csrf
                            <button type="submit" title="Fecha a área agora: a senha volta a ser pedida"><i class="ri-lock-2-line"></i> Bloquear</button>
                        </form>
                    </div>
                </nav>
            @endif

            @yield('content')
        </div>
    </main>

    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script>
        // Dicas "?" dos numeros (as mesmas de dentro do sistema)
        if (window.bootstrap) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) { new bootstrap.Tooltip(el); });
        }
    </script>
    @stack('scripts')
</body>
</html>
