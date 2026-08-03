<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <!-- Meta -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Title -->
    <title>@yield('title', 'Demandas')</title>

    <!-- CSS (core do template) -->
    <link rel="stylesheet" href="{{ asset('assets/css/sidebar-menu.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/simplebar.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/prism.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/quill.snow.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/remixicon.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/swiper-bundle.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/jsvectormap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@200..700" rel="stylesheet">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('assets/images/favicon.png') }}">

    <!-- CSS extra por página -->
    @stack('styles')
    @stack('head')
</head>

<body class="bg-body-bg">
    <!-- Preloader -->
    <div class="preloader" id="preloader">
        <!-- <div class="preloader">
            <div class="waviy position-relative">
            <span class="d-inline-block">D</span>
                    <span class="d-inline-block">E</span>
                    <span class="d-inline-block">M</span>
                    <span class="d-inline-block">A</span>
                                        <span class="d-inline-block">N</span>
                    <span class="d-inline-block">D</span>
                    <span class="d-inline-block">A</span>
                    <span class="d-inline-block">S</span>
            </div>
        </div> -->
    </div>

    <!-- Sidebar -->
    <div class="sidebar-area" id="sidebar-area">
        <div class="logo position-relative d-flex align-items-center justify-content-between">
            <a href="{{ url('/') }}" class="d-block text-decoration-none position-relative">
               @php
    use App\Models\Municipio;
    $municipio = Municipio::first(); // se houver apenas 1 registro
@endphp

<a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
   @if($municipio && $municipio->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($municipio->foto))
    <img src="{{ asset('storage/'.$municipio->foto) }}"
         class="me-2"
         style="max-height:85px;width:auto;object-fit:contain; margin-left:-6px;">
@else
    <img src="{{ asset('assets/images/logo-icon.png') }}" alt="logo-icon" style="max-height:65px;">
@endif


    @if($municipio)
        <span class="logo-text fw-semibold text-dark" style="font-size:18px;">
        </span>
    @else
        <span class="logo-text fw-semibold text-dark">Demandas</span>
    @endif
</a>

            </a>
            <button class="sidebar-burger-menu-close bg-transparent py-3 border-0 opacity-0 z-n1 position-absolute top-50 end-0 translate-middle-y" id="sidebar-burger-menu-close">
                <span class="border-1 d-block for-dark-burger" style="border-bottom:1px solid #475569;height:1px;width:25px;transform:rotate(45deg);"></span>
                <span class="border-1 d-block for-dark-burger" style="border-bottom:1px solid #475569;height:1px;width:25px;transform:rotate(-45deg);"></span>
            </button>
            <button class="sidebar-burger-menu bg-transparent p-0 border-0" id="sidebar-burger-menu">
                <span class="border-1 d-block for-dark-burger" style="border-bottom:1px solid #475569;height:1px;width:25px;"></span>
                <span class="border-1 d-block for-dark-burger" style="border-bottom:1px solid #475569;height:1px;width:25px;margin:6px 0;"></span>
                <span class="border-1 d-block for-dark-burger" style="border-bottom:1px solid #475569;height:1px;width:25px;"></span>
            </button>
        </div>
<aside id="layout-menu" class="layout-menu menu-vertical menu active" data-simplebar>
@php
    $user = auth()->user();
    $isCidadao = $user && $user->VTipoUser === 'C';
    $isServidor = $user && $user->VTipoUser === 'S';
    $isAdmin = $user && $user->VTipoUser === 'A';
@endphp

<ul class="menu-inner">
  {{-- ============================================================
       PORTAL DO CIDADÃO
     ============================================================ --}}
  @if($isCidadao)
    <li class="menu-title small text-uppercase">
        <span class="menu-title-text">Portal do Cidadão</span>
    </li>

    <li class="menu-item {{ Route::is('demanda.*') ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <span class="material-symbols-outlined menu-icon">assignment_ind</span>
            <span class="title">Minhas Demandas</span>
        </a>
        <ul class="menu-sub">
            <li class="menu-item {{ Route::is('demanda.index') ? 'active' : '' }}">
                <a href="{{ route('demanda.index') }}" class="menu-link">Minhas demandas</a>
            </li>
            <li class="menu-item {{ Route::is('demanda.create') ? 'active' : '' }}">
                <a href="{{ route('demanda.create') }}" class="menu-link">Nova demanda</a>
            </li>
        </ul>
    </li>

  {{-- ============================================================
       MENU COMPLETO - SERVIDOR E ADMINISTRADOR
     ============================================================ --}}
  @elseif($isServidor || $isAdmin)
    {{-- Seção: Principal --}}
    <li class="menu-title small text-uppercase">
        <span class="menu-title-text">Principal</span>
    </li>

    {{-- Dashboard --}}
    <li class="menu-item {{ Route::is('dashboard.*') ? 'active open' : '' }}">
        <a href="{{ route('dashboard.index') }}" class="menu-link">
            <span class="material-symbols-outlined menu-icon">dashboard</span>
            <span class="title">Dashboard</span>
        </a>
    </li>

    <li class="menu-item {{ Route::is('demanda.mapa') ? 'active' : '' }}">
        <a href="{{ route('demanda.mapa') }}" class="menu-link">
            <span class="material-symbols-outlined menu-icon">map</span>
            <span class="title">Mapa das demandas</span>
        </a>
    </li>

    {{-- Seção: Demandas --}}
    <li class="menu-title small text-uppercase">
        <span class="menu-title-text">Demandas</span>
    </li>

    <li class="menu-item {{ Route::is('demanda.*') ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <span class="material-symbols-outlined menu-icon">assignment</span>
            <span class="title">Demandas</span>
        </a>
        <ul class="menu-sub">
            <li class="menu-item {{ Route::is('demanda.index') ? 'active' : '' }}">
                <a href="{{ route('demanda.index') }}" class="menu-link">Lista de demandas</a>
            </li>
            <li class="menu-item {{ Route::is('demanda.create') ? 'active' : '' }}">
                <a href="{{ route('demanda.create') }}" class="menu-link">Nova demanda</a>
            </li>
        </ul>
    </li>

    {{-- Seção: Cadastros --}}
    <li class="menu-title small text-uppercase">
        <span class="menu-title-text">Cadastros</span>
    </li>

    {{-- Setores --}}
    <li class="menu-item {{ Route::is('setor.*') ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <span class="material-symbols-outlined menu-icon">account_tree</span>
            <span class="title">Setores</span>
        </a>
        <ul class="menu-sub">
            <li class="menu-item {{ Route::is('setor.index') ? 'active' : '' }}">
                <a href="{{ route('setor.index') }}" class="menu-link">Lista de setores</a>
            </li>
            <li class="menu-item {{ Route::is('setor.create') ? 'active' : '' }}">
                <a href="{{ route('setor.create') }}" class="menu-link">Adicionar setor</a>
            </li>
        </ul>
    </li>

    {{-- Secretarias --}}
    <li class="menu-item {{ Route::is('secretaria.*') ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <span class="material-symbols-outlined menu-icon">apartment</span>
            <span class="title">Secretarias</span>
        </a>
        <ul class="menu-sub">
            <li class="menu-item {{ Route::is('secretaria.index') ? 'active' : '' }}">
                <a href="{{ route('secretaria.index') }}" class="menu-link">Lista de secretarias</a>
            </li>
            <li class="menu-item {{ Route::is('secretaria.create') ? 'active' : '' }}">
                <a href="{{ route('secretaria.create') }}" class="menu-link">Adicionar secretaria</a>
            </li>
        </ul>
    </li>

    {{-- Solicitantes --}}
    <li class="menu-item {{ Route::is('solicitante.*') ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <span class="material-symbols-outlined menu-icon">group</span>
            <span class="title">Solicitantes</span>
        </a>
        <ul class="menu-sub">
            <li class="menu-item {{ Route::is('solicitante.index') ? 'active' : '' }}">
                <a href="{{ route('solicitante.index') }}" class="menu-link">Lista de solicitantes</a>
            </li>
            <li class="menu-item {{ Route::is('solicitante.create') ? 'active' : '' }}">
                <a href="{{ route('solicitante.create') }}" class="menu-link">Adicionar solicitante</a>
            </li>
        </ul>
    </li>

    {{-- Categorias --}}
    <li class="menu-item {{ Route::is('categoria.*') ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <span class="material-symbols-outlined menu-icon">category</span>
            <span class="title">Categorias</span>
        </a>
        <ul class="menu-sub">
            <li class="menu-item {{ Route::is('categoria.index') ? 'active' : '' }}">
                <a href="{{ route('categoria.index') }}" class="menu-link">Lista de categorias</a>
            </li>
            <li class="menu-item {{ Route::is('categoria.create') ? 'active' : '' }}">
                <a href="{{ route('categoria.create') }}" class="menu-link">Adicionar categoria</a>
            </li>
        </ul>
    </li>

    {{-- Municípios --}}
    <li class="menu-item {{ Route::is('municipios.*') ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <span class="material-symbols-outlined menu-icon">location_city</span>
            <span class="title">Dados do Município</span>
        </a>
        <ul class="menu-sub">
            <li class="menu-item {{ Route::is('municipios.index') ? 'active' : '' }}">
                <a href="{{ route('municipios.index') }}" class="menu-link">Lista de municípios</a>
            </li>
            <li class="menu-item {{ Route::is('municipios.create') ? 'active' : '' }}">
                <a href="{{ route('municipios.create') }}" class="menu-link">Adicionar município</a>
            </li>
        </ul>
    </li>

    {{-- Chat --}}
    <li class="menu-item {{ Route::is('chat.*') ? 'active open' : '' }}">
        <a href="{{ route('chat.index') }}" class="menu-link">
            <span class="material-symbols-outlined menu-icon">chat</span>
            <span class="title">Chat</span>
        </a>
    </li>

    {{-- Seção: Configurações --}}
    <li class="menu-title small text-uppercase">
        <span class="menu-title-text">Configurações</span>
    </li>

    @if($user?->isMaster())
      <li class="menu-item {{ Route::is('primeiro-acesso.*') ? 'active' : '' }}">
          <a href="{{ route('primeiro-acesso.create') }}" class="menu-link">
              <span class="material-symbols-outlined menu-icon">add_business</span>
              <span class="title">Implantar município</span>
          </a>
      </li>
    @endif

    {{-- Usuários — apenas ADMIN --}}
    @if($isAdmin)
      <li class="menu-item {{ Route::is('users.*') ? 'active open' : '' }}">
          <a href="javascript:void(0);" class="menu-link menu-toggle">
              <span class="material-symbols-outlined menu-icon">person</span>
              <span class="title">Usuários</span>
          </a>
          <ul class="menu-sub">
              <li class="menu-item {{ Route::is('users.logados') ? 'active' : '' }}">
                  <a href="{{ route('users.logados') }}" class="menu-link">Usuários online</a>
              </li>
              <li class="menu-item {{ Route::is('users.index') ? 'active' : '' }}">
                  <a href="{{ route('users.index') }}" class="menu-link">Lista de usuários</a>
              </li>
              <li class="menu-item {{ Route::is('users.create') ? 'active' : '' }}">
                  <a href="{{ route('users.create') }}" class="menu-link">Adicionar usuário</a>
              </li>
          </ul>
      </li>
    @endif

  @endif
</ul>
</aside>

<div class="text-center mt-5 mb-2">
  <img
    src="{{ asset('assets/images/logocmg.png') }}"
    alt="Logo CMG"
    class="img-fluid"
    style="max-width: 120px; opacity: 0.95;"
  >
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const menu = document.getElementById('layout-menu');
  const toggle = document.querySelector('.layout-menu-toggle'); // botão hamburguer
  const overlay = document.createElement('div');

  // Cria um overlay invisível pra detectar clique fora
  overlay.style.position = 'fixed';
  overlay.style.inset = '0';
  overlay.style.background = 'transparent';
  overlay.style.zIndex = '998';
  overlay.style.display = 'none';
  document.body.appendChild(overlay);

  // Ao clicar no botão do menu
  toggle?.addEventListener('click', () => {
    menu.classList.toggle('active');
    overlay.style.display = menu.classList.contains('active') ? 'block' : 'none';
  });

  // Ao clicar fora, fecha o menu
  overlay.addEventListener('click', () => {
    menu.classList.remove('active');
    overlay.style.display = 'none';
  });
});
</script>



</aside>

    </div>
    <!-- /Sidebar -->

    <!-- Main -->
        <div class="container-fluid">
            <div class="main-content d-flex flex-column">
                <!-- Start Header Area -->
             {{-- Start Header Area --}}
<header class="header-area bg-white mb-4 rounded-10 border border-white" id="header-area">


  <div class="row align-items-center">
    <div class="col-md-6">
      <div class="left-header-content">
        <ul class="d-flex align-items-center ps-0 mb-0 list-unstyled justify-content-center justify-content-md-start">
          <li class="d-xl-none">
            <button class="header-burger-menu bg-transparent p-0 border-0 position-relative top-3" id="header-burger-menu">
              <span class="border-1 d-block for-dark-burger" style="border-bottom:1px solid #475569;height:1px;width:25px;"></span>
              <span class="border-1 d-block for-dark-burger" style="border-bottom:1px solid #475569;height:1px;width:25px;margin:6px 0;"></span>
              <span class="border-1 d-block for-dark-burger" style="border-bottom:1px solid #475569;height:1px;width:25px;"></span>
            </button>
          </li>

          <li>
            <form class="src-form position-relative" action="{{ route('search') }}" method="GET">
              <input type="text" name="q" class="form-control" placeholder="Buscar...">
              <button class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0" type="submit">
                <span class="material-symbols-outlined">search</span>
              </button>
            </form>
          </li>
        </ul>
      </div>
    </div>

    <div class="col-md-6">
      <div class="right-header-content mt-3 mt-md-0">
        <ul class="d-flex align-items-center justify-content-center justify-content-md-end ps-0 mb-0 list-unstyled">

          {{-- Light / Dark --}}
          <li class="header-right-item light-dark-item me-1">
            <div class="light-dark">
              <button class="switch-toggle dark-btn p-0 bg-transparent lh-0 border-0" id="switch-toggle" type="button">
                <span class="dark"><i class="material-symbols-outlined">dark_mode</i></span>
                <span class="light"><i class="material-symbols-outlined">light_mode</i></span>
              </button>
            </div>
          </li>

          {{-- Calendar --}}
          <li class="header-right-item calendar-item me-1">
            <div class="dropdown notifications">
              <a href="{{ route('calendar.index') }}" class="btn btn-secondary border-0 p-0 position-relative">
                <span class="material-symbols-outlined" style="font-size:19px;">calendar_today</span>
              </a>
            </div>
          </li>

          {{-- Notifications (Sino) --}}
          <li class="header-right-item me-2">
@php
  $me = auth()->user();
  if ($me) {
      $headerNotifications = $me->notifications()->latest('created_at')->limit(5)->get();
      $unreadNotif         = $me->unreadNotifications()->count();
  } else {
      $headerNotifications = collect();
      $unreadNotif         = 0;
  }
@endphp

            <div class="dropdown notifications noti">
              @php $unreadNotif = $unreadNotif ?? 0; @endphp
              <button class="btn btn-secondary border-0 p-0 position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="material-symbols-outlined">notifications</span>
                @if($unreadNotif > 0)
                  <span class="count">{{ $unreadNotif }}</span>
                @endif
              </button>

              <div class="dropdown-menu dropdown-lg p-0 border-0 dropdown-menu-end">
                <div class="d-flex justify-content-between align-items-center title">
                  <span class="fw-medium fs-16 text-secondary">
                    Notificações
                    <span class="fw-normal text-body fs-16">({{ $unreadNotif }})</span>
                  </span>
                  <form method="POST" action="{{ route('notifications.clear') }}">
                    @csrf
                    <button class="p-0 m-0 bg-transparent border-0 fs-15 text-primary fw-medium" type="submit">
  Limpar todas
                    </button>
                  </form>
                </div>

                <div style="max-height:300px;" data-simplebar>
                  @forelse(($headerNotifications ?? []) as $n)
                    <div class="notification-menu {{ $n->read_at ? '' : 'unseen' }}">
                      <a href="{{ route('notifications.index') }}" class="dropdown-item">
                        <div class="d-flex align-items-center">
                          <div class="flex-shrink-0">
                            {{-- Ícone por tipo --}}
                            @php
                              $icon  = $n->data['icon']  ?? 'notifications';
                              $color = $n->data['color'] ?? 'primary';
                            @endphp
                            <i class="material-symbols-outlined text-{{ $color }}">{{ $icon }}</i>
                          </div>
                          <div class="flex-grow-1 ms-3">
                            <p class="fs-16 fw-medium text-secondary mb-1">
                              {{ $n->data['title'] ?? 'Notificação' }}
                            </p>
                            <span class="fs-14 fw-medium d-block">
                              {{ $n->created_at?->diffForHumans() }}
                            </span>
                          </div>
                        </div>
                      </a>
                    </div>
                  @empty
                    <div class="p-3 text-center text-secondary">Sem notificações.</div>
                  @endforelse
                </div>

                <a href="{{ route('notifications.index') }}" class="dropdown-item text-center text-primary d-block view-all fw-medium rounded-bottom-3">
                  <span>Ver todas</span>
                </a>
              </div>
            </div>
            
          </li>
                      {{-- Notificações de Mensagens --}}
<li class="header-right-item messages-item">
  <div class="dropdown notifications noti messages">
    @php
      $userId = auth()->id();

      if ($userId) {
          // Busca apenas notificações de chat vinculadas ao usuário logado
          $chatNotifications = \DB::table('notifications')
              ->where('notifiable_type', 'App\\Models\\User')
              ->where('notifiable_id', $userId)
              ->where('type', 'App\\Notifications\\ChatMessageReceived')
              ->orderByDesc('created_at')
              ->limit(10)
              ->get();

          $chatNotifCount = \DB::table('notifications')
              ->where('notifiable_type', 'App\\Models\\User')
              ->where('notifiable_id', $userId)
              ->where('type', 'App\\Notifications\\ChatMessageReceived')
              ->whereNull('read_at')
              ->count();
      } else {
          $chatNotifications = collect();
          $chatNotifCount = 0;
      }
    @endphp

    <button class="btn btn-secondary border-0 p-0 position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false">
      <span class="material-symbols-outlined">mail</span>
      @if($chatNotifCount > 0)
        <span class="count bg-primary">{{ $chatNotifCount }}</span>
      @endif
    </button>

    <div class="dropdown-menu dropdown-lg p-0 border-0 dropdown-menu-end">
      <div class="d-flex justify-content-between align-items-center title">
        <span class="fw-medium fs-16 text-secondary">
          Mensagens
          <span class="fw-normal text-body fs-16">({{ $chatNotifCount }})</span>
        </span>

        {{-- Limpar apenas notificações de chat --}}
        <form method="POST" action="{{ route('notifications.clear') }}">
          @csrf
          <input type="hidden" name="only" value="chat">
          <button class="p-0 m-0 bg-transparent border-0 fs-15 text-primary fw-medium" type="submit">
            Limpar todas
          </button>
        </form>
      </div>

      <div style="max-height: 300px;" data-simplebar>
        @forelse($chatNotifications as $n)
          @php
            $ndata = json_decode($n->data ?? '{}', true);
            $fromName = $ndata['from_name'] ?? 'Usuário';
            $bodyTxt = \Illuminate\Support\Str::limit($ndata['body'] ?? 'Nova mensagem', 60);
            $avatar = $ndata['photo'] ?? asset('assets/images/user1.jpg');
          @endphp

          <div class="notification-menu {{ $n->read_at ? '' : 'unseen' }}">
            <a href="{{ route('notifications.index', ['type' => 'App\\Notifications\\ChatMessageReceived']) }}" class="dropdown-item">
              <div class="d-flex align-items-center">
                <div class="flex-shrink-0">
                  <img src="{{ $avatar }}" class="rounded-circle" style="width: 44px; height: 44px;" alt="avatar">
                </div>
                <div class="flex-grow-1 ms-10">
                  <p class="fs-16 fw-medium text-secondary mb-2">
                    {{ $fromName }}
                    <span class="fs-14 fw-normal text-body ms-2">
                      {{ \Carbon\Carbon::parse($n->created_at)->diffForHumans() }}
                    </span>
                  </p>
                  <span class="fs-14-5 fw-medium d-inline-block" style="line-height: 1.4;">
                    {{ $bodyTxt }}
                  </span>
                </div>
              </div>
            </a>
          </div>
        @empty
          <div class="p-3 text-center text-secondary">Sem mensagens.</div>
        @endforelse
      </div>

      <a href="{{ route('notifications.index', ['type' => 'App\\Notifications\\ChatMessageReceived']) }}" class="dropdown-item text-center text-primary d-block view-all fw-medium rounded-bottom-3">
        <span>Ver todas</span>
      </a>
    </div>
  </div>
</li>

          {{-- Profile --}}
          <li class="header-right-item">
            <div class="dropdown admin-profile">
              <button class="d-xxl-flex align-items-center bg-transparent border-0 text-start p-0 cursor dropdown-toggle" data-bs-toggle="dropdown" type="button">
                <div class="flex-shrink-0 position-relative">
                  @php $me = auth()->user(); @endphp
                  <img
                    class="rounded-circle admin-img-width-for-mobile"
                    style="width:40px;height:40px;object-fit:cover;"
                    src="{{ ($me && $me->photo) ? Storage::url($me->photo) : asset('assets/images/admin.png') }}"
                    alt="{{ $me->name ?? 'admin' }}">
                  <span class="d-block bg-success-60 border border-2 border-white rounded-circle position-absolute end-0 bottom-0" style="width:11px;height:11px;"></span>
                </div>
              </button>

              <div class="dropdown-menu border-0 bg-white dropdown-menu-end">
                <div class="d-flex align-items-center info">
                  <div class="flex-shrink-0">
                    <img
                      class="rounded-circle admin-img-width-for-mobile"
                      style="width:40px;height:40px;object-fit:cover;"
                      src="{{ ($me && $me->photo) ? Storage::url($me->photo) : asset('assets/images/admin.png') }}"
                      alt="{{ $me->name ?? 'admin' }}">
                  </div>
                  <div class="flex-grow-1 ms-10">
                    <h3 class="fw-medium fs-17 mb-0">{{ Auth::user()->name }}</h3>
                    <small class="text-secondary">{{ session('cliente_nome') }}</small>
                  </div>
                </div>

                <ul class="admin-link mb-0 list-unstyled">
                  <li>
                    <a class="dropdown-item admin-item-link d-flex align-items-center text-body" href="{{ route('municipio.escolher') }}">
                      <i class="material-symbols-outlined">location_city</i>
                      <span class="ms-2">Trocar município</span>
                    </a>
                  </li>
                  <li>
                    <a class="dropdown-item admin-item-link d-flex align-items-center text-body" href="{{ route('users.edit', auth()->id()) }}">
                      <i class="material-symbols-outlined">person</i>
                      <span class="ms-2">Meu perfil</span>
                    </a>
                  </li>
                  <li>
                    <a class="dropdown-item admin-item-link d-flex align-items-center text-body" href="{{ route('users.index') }}">
                      <i class="material-symbols-outlined">settings</i>
                      <span class="ms-2">Configurações</span>
                    </a>
                  </li>
                  <li>
                    <a class="dropdown-item admin-item-link d-flex align-items-center text-body" href="{{ route('support') }}">
                      <i class="material-symbols-outlined">info</i>
                      <span class="ms-2">Suporte</span>
                    </a>
                  </li>
                  <li>
                    <form action="{{ route('logout') }}" method="POST">
                      @csrf
                      <button class="dropdown-item admin-item-link d-flex align-items-center text-body w-100 text-start" type="submit">
                        <i class="material-symbols-outlined">logout</i>
                        <span class="ms-2">Sair</span>
                      </button>
                    </form>
                  </li>
                </ul>
              </div>
            </div>
          </li>

        </ul>
      </div>
    </div>
  </div>
</header>
{{-- End Header Area --}}

            <!-- /Header -->

            <div class="main-content-container overflow-hidden">
                @yield('content')
            </div>

            <div class="flex-grow-1"></div>

            <!-- Footer -->
      <!-- Footer -->
<!-- Footer -->
<!-- Footer -->
<!-- Footer -->
<!-- Footer -->
<footer class="footer-area bg-white rounded-10 rounded-bottom-0 py-2 px-4">
  <div class="container d-flex align-items-center justify-content-center gap-2">
    <!-- Logo -->
 
    <!-- Texto ao lado da logo -->
    <p class="mb-0 fs-15 text-body" style="line-height: 1.4;">
      © <span class="text-secondary">SgDemandas</span> é mantido por 
      <a href="https://cmg.net.br/" target="_blank" class="text-decoration-none text-primary fw-semibold ms-1">
        CMG Assessoria
      </a>
    </p>
  </div>
</footer>


            <!-- /Footer -->
        </div>
    </div>
    <!-- /Main -->

  <!-- BOTÃO FLUTUANTE DE SUPORTE -->
<button class="btn btn-success theme-settings-btn p-0 position-fixed z-2 text-center rounded-circle shadow"
    style="bottom:24px; right:24px; width:56px; height:56px; line-height:54px;"
    type="button"
    data-bs-toggle="modal"
    data-bs-target="#modalSuporteWpp"
    title="Falar com o suporte via WhatsApp">
    <i class="text-white ri-whatsapp-line fs-28"></i>
</button>

<!-- MODAL DE SUPORTE -->
<div class="modal fade" id="modalSuporteWpp" tabindex="-1" aria-labelledby="modalSuporteWppLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width: 450px;">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title" id="modalSuporteWppLabel">
          <i class="ri-customer-service-2-line me-1"></i> Falar com o Suporte
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body p-4">
        <p class="text-secondary mb-3">Descreva abaixo sua dúvida ou problema:</p>
        <textarea id="msgSuporte" class="form-control mb-3" rows="4"
                  placeholder="Exemplo: Estou com dificuldade para acessar o módulo de faturas..." required></textarea>
        <button id="btnEnviarWpp" class="btn btn-success w-100 text-white fw-semibold py-2">
          <i class="ri-whatsapp-line me-1"></i> Enviar mensagem
        </button>
        <div class="text-center mt-3">
          <small class="text-muted">
            Atendimento CMG — Segunda a Sexta, 08h às 18h
          </small>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- SCRIPT -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  const btnEnviar = document.getElementById('btnEnviarWpp');
  const inputMsg = document.getElementById('msgSuporte');

  btnEnviar.addEventListener('click', function () {
    const msg = encodeURIComponent(inputMsg.value.trim());
    if (!msg) {
      alert('Por favor, digite uma mensagem antes de enviar.');
      inputMsg.focus();
      return;
    }

    const telefone = '5588988006632'; // número do suporte CMG (sem + nem espaços)
    const url = `https://wa.me/${telefone}?text=${msg}`;
    window.open(url, '_blank');
  });
});
</script>

 <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/sidebar-menu.js') }}"></script>
    <script src="{{ asset('assets/js/quill.min.js') }}"></script>
    <script src="{{ asset('assets/js/data-table.js') }}"></script>
    <script src="{{ asset('assets/js/prism.js') }}"></script>
    <script src="{{ asset('assets/js/clipboard.min.js') }}"></script>
    <script src="{{ asset('assets/js/simplebar.min.js') }}"></script>
    <script src="{{ asset('assets/js/apexcharts.min.js') }}"></script>
    <script src="{{ asset('assets/js/echarts.min.js') }}"></script>
    <script src="{{ asset('assets/js/swiper-bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/fullcalendar.main.js') }}"></script>
    <script src="{{ asset('assets/js/jsvectormap.min.js') }}"></script>
    <script src="{{ asset('assets/js/world-merc.js') }}"></script>
    <script src="{{ asset('assets/js/custom/apexcharts.js') }}"></script>
    <script src="{{ asset('assets/js/custom/echarts.js') }}"></script>
    <script src="{{ asset('assets/js/custom/maps.js') }}"></script>
    <script src="{{ asset('assets/js/custom/custom.js') }}"></script>
        <!-- Scripts por página -->
    @stack('scripts')
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Seleciona todos os menus principais que possuem submenu
    document.querySelectorAll(".menu-item").forEach(function(menu) {
        const submenu = menu.querySelector(".menu-sub");
        const countEl = menu.querySelector(".count");

        if (submenu && countEl) {
            // Conta quantos itens existem dentro do submenu
            const count = submenu.querySelectorAll(".menu-item").length;
            countEl.textContent = count > 0 ? count : "";
        }
    });
});
</script>

</body>

</html>
