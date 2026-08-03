@extends('layouts.template')
@section('content')
<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0">Usuários Online</h3>

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb align-items-center mb-0 lh-1">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                        <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                        <span class="text-body fs-14 hover">Dashboard</span>
                    </a>
                </li>
                <li class="breadcrumb-item active"><span>Users</span></li>
                <li class="breadcrumb-item active"><span class="text-secondary">Online</span></li>
            </ol>
        </nav>
    </div>

    <div class="card bg-white rounded-10 border border-white mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
            <form method="GET" action="{{ route('users.logados') }}" class="table-src-form position-relative m-0">
                <input type="text"
                       class="form-control w-350"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Buscar usuário...">
                <button class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0"
                        type="submit" aria-label="Search">
                    <span class="material-symbols-outlined">search</span>
                </button>
            </form>

            <div class="fs-15">
                Usuários online: <strong>{{ method_exists($users, 'total') ? $users->total() : $users->count() }}</strong>
            </div>
        </div>

        <div class="default-table-area mx-minus-1">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th class="fw-medium">Usuário</th>
                            <th class="fw-medium">E-mail</th>
                            <th class="fw-medium">Status</th>
                            <th class="fw-medium">Desde</th>
                            <th class="fw-medium">Última atividade</th>
                            <th class="fw-medium text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $u)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="flex-shrink-0">
                                            <img
                                                src="{{ $u->photo ? Storage::url($u->photo) : asset('assets/images/admin.png') }}"
                                                class="rounded-circle"
                                                style="width:35px;height:35px;object-fit:cover;"
                                                alt="{{ $u->name }}">
                                        </div>
                                        <div class="flex-grow-1 ms-12">
                                            <h4 class="fw-medium fs-16 mb-0">{{ $u->name }}</h4>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-body">{{ $u->email }}</td>
                                <td>
                                    <span class="text-success bg-success bg-opacity-10 fs-15 fw-normal d-inline-block default-badge">
                                        Online
                                    </span>
                                </td>
                                <td class="text-body">
                                    {{ optional($u->login_at)->format('d/m/Y H:i') ?? '—' }}
                                </td>
                                <td class="text-body">
                                    {{ $u->last_activity ? $u->last_activity->diffForHumans() : '—' }}
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('users.edit', $u->id) }}" class="text-primary text-decoration-none">Editar</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-secondary py-4">
                                    Ninguém online nos últimos 10 minutos.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Paginação (quando $users é paginator) --}}
            @if (method_exists($users, 'links'))
                <div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20">
                    <span class="fs-15">
                        @if ($users->total())
                            Mostrando {{ $users->firstItem() }} a {{ $users->lastItem() }} de {{ $users->total() }} registros
                        @else
                            Mostrando 0 registros
                        @endif
                    </span>
                    <nav class="custom-pagination" aria-label="Page navigation">
                        {{ $users->withQueryString()->links() }}
                    </nav>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
