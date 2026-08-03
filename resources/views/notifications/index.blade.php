{{-- resources/views/notifications/index.blade.php --}}
@extends('layouts.template')
@section('content')
<div class="main-content-container overflow-hidden">

  {{-- Título + breadcrumb --}}
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <h3 class="mb-0">Notificações</h3>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb align-items-center mb-0 lh-1">
        <li class="breadcrumb-item">
          <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
            <span class="text-body fs-14 hover">Dashboard</span>
          </a>
        </li>
        <li class="breadcrumb-item active"><span class="text-secondary">Notificações</span></li>
      </ol>
    </nav>
  </div>

  <div class="card bg-white rounded-10 border border-white mb-4">
    {{-- Barra de ações/filtragem --}}
    <div class="d-flex align-items-center justify-content-between p-20">
      <h3 class="mb-0">Notificações</h3>
      <div class="d-flex gap-2">
        <form method="get" class="d-flex">
          <select name="status" class="form-select me-2" style="width:180px" onchange="this.form.submit()">
            <option value=""        @selected(request('status')===null || request('status')==='')>Todas</option>
            <option value="unread"  @selected(request('status')==='unread')>Não lidas</option>
            <option value="read"    @selected(request('status')==='read')>Lidas</option>
          </select>
        </form>

        <form method="post" action="{{ route('notifications.markAll') }}">
          @csrf
          <button class="btn btn-outline-primary">Marcar todas como lidas</button>
        </form>

        <form method="post" action="{{ route('notifications.clearAll') }}">
          @csrf @method('DELETE')
          <button class="btn btn-outline-danger" onclick="return confirm('Limpar todas as notificações?')">
            Limpar todas
          </button>
        </form>
      </div>
    </div>

    {{-- Tabela --}}
    <div class="default-table-area mx-minus-1 table-to-do-list">
      <div class="table-responsive">
        <table class="table align-middle w-100">
          <thead>
            <tr>
              <th class="fw-medium">ID</th>
              <th class="fw-medium">Data/Hora</th>
              <th class="fw-medium">Tipo</th>
              <th class="fw-medium">Conteúdo</th>
              <th class="fw-medium">Status</th>
              <th class="fw-medium text-end">Ações</th>
            </tr>
          </thead>
          <tbody>
          @forelse($notifications as $n)
            @php
              $isUnread = is_null($n->read_at);

              // dados enriquecidos (controller) ou fallback do payload bruto
              $data       = $n->data ?? [];
              $friendly   = $n->friendly_type ?? match($n->type) {
                  'App\\Notifications\\DemandOverdueNotification'     => 'Demanda vencida',
                  'App\\Notifications\\NewDemandAssignedNotification' => 'Nova demanda atribuída',
                  'App\\Notifications\\DemandDueSoonNotification'     => 'Demanda próxima do vencimento',
                  default => 'Notificação',
              };
              $icon       = $n->icon  ?? ($data['icon']  ?? match($n->type) {
                  'App\\Notifications\\DemandOverdueNotification'     => 'warning',
                  'App\\Notifications\\NewDemandAssignedNotification' => 'mark_email_unread',
                  'App\\Notifications\\DemandDueSoonNotification'     => 'schedule',
                  default => 'notifications',
              });
              $color      = $n->color ?? ($data['color'] ?? match($n->type) {
                  'App\\Notifications\\DemandOverdueNotification'     => 'danger',
                  'App\\Notifications\\NewDemandAssignedNotification' => 'primary',
                  'App\\Notifications\\DemandDueSoonNotification'     => 'warning',
                  default => 'secondary',
              });

              $title      = $n->title ?? ($data['title'] ?? $friendly);
              $message    = $n->message ?? ($data['message'] ?? ($data['content'] ?? ''));
              $protocolo  = $n->protocolo ?? ($data['protocolo'] ?? null);
              $url        = $n->url ?? ($data['url'] ?? ($data['route'] ?? null));
            @endphp

            <tr @class(['table-light' => $isUnread])>
              <td class="text-body">#{{ \Illuminate\Support\Str::of($n->id)->substr(0,8) }}</td>
              <td class="text-body">{{ $n->created_at->format('d M, Y H:i') }}</td>

              <td class="text-secondary fw-medium">
                <i class="material-symbols-outlined text-{{ $color }} me-1" style="vertical-align:middle">{{ $icon }}</i>
                {{ $friendly }}
              </td>

              <td class="text-body">
                <div class="fs-16 lh-1-4 fw-medium text-secondary">
                  {{ $title }} @if($protocolo) — Protocolo {{ $protocolo }} @endif
                </div>
                @if($message)
                  <div class="text-muted">{{ $message }}</div>
                @endif
                @if($url)
                  <a href="{{ $url }}" class="text-primary">Abrir</a>
                @endif
              </td>

              <td>
                @if($isUnread)
                  <span class="text-danger bg-danger bg-opacity-10 fs-15 fw-normal d-inline-block default-badge">Não lida</span>
                @else
                  <span class="text-success bg-success bg-opacity-10 fs-15 fw-normal d-inline-block default-badge">Lida</span>
                @endif
              </td>

              <td class="text-end">
                @if($isUnread)
                  <form method="post" action="{{ route('notifications.mark', $n->id) }}">
                    @csrf
                    <button class="btn btn-sm btn-primary text-white">Estou ciente</button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center text-secondary p-4">Sem notificações.</td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>

      {{-- paginação --}}
      <div class="d-flex justify-content-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20">
        <span class="fs-15">
          Exibindo {{ $notifications->firstItem() ?? 0 }} a {{ $notifications->lastItem() ?? 0 }} de {{ $notifications->total() }} registros
        </span>
        {{ $notifications->withQueryString()->links() }}
      </div>
    </div>
  </div>
</div>
@endsection
