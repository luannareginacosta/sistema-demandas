@extends('layouts.template')
@section('content')
<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0">Usuários</h3>

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb align-items-center mb-0 lh-1">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                        <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                        <span class="text-body fs-14 hover">Dashboard</span>
                    </a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">
                    <span>Cadastros</span>
                </li>
                <li class="breadcrumb-item active" aria-current="page">
                    <span class="text-secondary">Usuários</span>
                </li>
            </ol>
        </nav>
    </div>


    {{-- ALERTAS --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            <i class="ri-check-line me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <i class="ri-error-warning-line me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <i class="ri-error-warning-line me-2"></i>
            <strong>Ocorreram alguns erros:</strong>
            <ul class="mt-2 mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    @endif
    <div class="card bg-white rounded-10 border border-white mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
            <form method="GET" action="{{ route('users.index') }}" class="table-src-form position-relative m-0">
                <input type="text" class="form-control w-350" name="q" value="{{ request('q') }}" placeholder="Buscar usuário...">
                <button class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0" type="submit" aria-label="Buscar">
                    <span class="material-symbols-outlined">search</span>
                </button>
            </form>

            <a href="{{ route('users.create') }}" class="text-primary fs-16 text-decoration-none">+ Novo Usuário</a>
        </div>

        <div class="default-table-area mx-minus-1 table-contact-list">
            <div class="table-responsive">
                <table class="table align-middle w-100">
                    <thead>
                        <tr>
                            <th scope="col" class="fw-medium">Nome</th>
                            <th scope="col" class="fw-medium">E-mail</th>
                            <th scope="col" class="fw-medium">Setor</th>
                            <th scope="col" class="fw-medium text-center">Tipo</th>
                            <th scope="col" class="fw-medium">Cadastrado em</th>
                            <th scope="col" class="fw-medium text-end">Ação</th>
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

                                <td class="text-body">
                                    @php
                                        $setorNome = $u->setor->nome ?? null;
                                        $setorSigla = $u->setor->sigla ?? null;
                                    @endphp
                                    @if($setorNome)
                                        {{ $setorNome }}{{ $setorSigla ? ' — '.$setorSigla : '' }}
                                    @else
                                        <span class="text-secondary">—</span>
                                    @endif
                                </td>

                            <td class="text-center">
    @php
        $isAdmin = (($u->tipo ?? null) === 'A')
            || (($u->VTipoUser ?? null) === 'A')
            || (strtolower($u->role ?? '') === 'admin')
            || (bool) ($u->is_admin ?? false);

        $tipo = $u->VTipoUser ?? null; // 'C' ou 'S' no seu modelo atual
    @endphp

    @if($isAdmin)
        <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-3">Administrador</span>
    @elseif($tipo === 'C')
        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-3">Cidadão</span>
    @elseif($tipo === 'S')
        <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-3">Servidor</span>
    @else
        <span class="badge bg-secondary-subtle text-secondary px-3 py-2 rounded-3">—</span>
    @endif
</td>

                                <td class="text-body">
                                    {{ optional($u->created_at)->format('d/m/Y') }}
                                </td>

                                <td class="text-end">
                                    <div class="d-flex justify-content-end" style="gap:12px;">
                                        @if(auth()->user()?->isAdmin())
                                            <form action="{{ route('users.permissao', $u) }}" method="POST" class="d-inline-flex">
                                                @csrf
                                                @method('PATCH')
                                                <select name="permissao" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Permissão no município">
                                                    @php($permissao = $u->clientes->first()?->pivot?->permissao ?? 'usuario')
                                                    <option value="usuario" @selected($permissao === 'usuario')>Usuário</option>
                                                    <option value="admin" @selected($permissao === 'admin')>Administrador</option>
                                                </select>
                                            </form>
                                        @endif
                                        <a href="{{ route('users.edit', $u) }}" class="bg-transparent p-0 border-0" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Editar">
                                            <i class="material-symbols-outlined fs-16 fw-normal text-primary">edit</i>
                                        </a>
                                        <form action="{{ route('users.destroy', $u) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir este usuário?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="bg-transparent p-0 border-0 hover-text-danger" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Excluir" type="submit">
                                                <i class="material-symbols-outlined fs-16 fw-normal text-body">delete</i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-secondary py-4">
                                    Nenhum usuário encontrado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Rodapé / Paginação (mesmo modelo das Demandas) --}}
            <div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20 border-top">
                <span class="fs-15 text-muted">
                    @if ($users && method_exists($users, 'total') && $users->total())
                        Exibindo <strong>{{ $users->firstItem() }}</strong> a <strong>{{ $users->lastItem() }}</strong> de <strong>{{ $users->total() }}</strong> registros
                    @elseif ($users && method_exists($users, 'count') && $users->count())
                        Exibindo <strong>{{ $users->count() }}</strong> registro(s)
                    @else
                        Nenhum registro encontrado
                    @endif
                </span>

                <nav class="custom-pagination" aria-label="Paginação de registros">
                    @if($users && method_exists($users, 'links'))
                        {{ $users->links('pagination::bootstrap-5') }}
                    @endif
                </nav>
            </div>
        </div>
    </div>
</div>
@endsection
