@extends('layouts.template')
@section('content')
<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0">Setores</h3>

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
                    <span class="text-secondary">Setores</span>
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
            <a href="{{ route('setor.create') }}"
               class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none">
               + Novo Setor
            </a>
            <form class="table-src-form position-relative m-0" method="GET" action="{{ route('setor.index') }}">
                <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Buscar setor...">
                <button class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0" type="submit" aria-label="Search">
                    <span class="material-symbols-outlined">search</span>
                </button>
            </form>
        </div>
        
        <div class="default-table-area mx-minus-1 table-to-do-list">
            <div class="table-responsive">
                <table class="table align-middle w-100">
                    <thead>
                        <tr>
                            <th scope="col" class="fw-medium" style="width:62px;">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" disabled>
                                </div>
                            </th>
                            <th scope="col" class="fw-medium">ID</th>
                            <th scope="col" class="fw-medium">Nome</th>
                            <th scope="col" class="fw-medium">Sigla</th>
                            <th scope="col" class="fw-medium">Descrição</th>
                            <th scope="col" class="fw-medium">Status</th>
                            <th scope="col" class="fw-medium text-end">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($setores as $s)
                            <tr>
                                <td class="text-body">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" disabled>
                                    </div>
                                </td>
                                <td class="text-body">#{{ $s->id }}</td>
                                <td class="text-body">{{ $s->nome }}</td>
                                <td class="text-secondary">{{ $s->sigla ?? '—' }}</td>
                                <td class="text-secondary">{{ $s->descricao ?? '—' }}</td>
                                <td>
                                    @php $isAtivo = (bool) $s->ativo; @endphp
                                    <span class="fs-15 fw-normal d-inline-block default-badge
                                        {{ $isAtivo ? 'text-success bg-success bg-opacity-10' : 'text-danger bg-danger bg-opacity-10' }}">
                                        {{ $isAtivo ? 'ATIVO' : 'INATIVO' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-end" style="gap: 12px;">
                                        <a href="{{ route('setor.edit', $s) }}" class="bg-transparent p-0 border-0" data-bs-toggle="tooltip" data-bs-title="Editar">
                                            <i class="material-symbols-outlined fs-16 text-primary">edit</i>
                                        </a>

                                        <form action="{{ route('setor.toggleAtivo', $s) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button class="bg-transparent p-0 border-0" data-bs-toggle="tooltip" data-bs-title="Alternar status" type="submit">
                                                <i class="material-symbols-outlined fs-16 {{ $isAtivo ? 'text-warning' : 'text-success' }}">
                                                    {{ $isAtivo ? 'toggle_off' : 'toggle_on' }}
                                                </i>
                                            </button>
                                        </form>

                                        <form action="{{ route('setor.destroy', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir este setor?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="bg-transparent p-0 border-0 hover-text-danger" data-bs-toggle="tooltip" data-bs-title="Excluir" type="submit">
                                                <i class="material-symbols-outlined fs-16 text-body">delete</i>
                                            </button>
                                        </form>
                                    </div>
                                </td> 
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-secondary py-4">
                                    Nenhum setor encontrado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center justify-content-sm-between align-items-center flex-wrap gap-2 p-20">
                <span class="fs-15">
                    @if ($setores->total())
                        Mostrando {{ $setores->firstItem() }} a {{ $setores->lastItem() }} de {{ $setores->total() }} registros
                    @else
                        Mostrando 0 registros
                    @endif
                </span>

                <nav class="custom-pagination" aria-label="Page navigation example">
                    <ul class="pagination mb-0 justify-content-center">
                        <li class="page-item {{ $setores->onFirstPage() ? 'disabled' : '' }}">
                            <a class="page-link icon" href="{{ $setores->previousPageUrl() ?? '#' }}" aria-label="Previous">
                                <i class="material-symbols-outlined">west</i>
                            </a>
                        </li>

                        @foreach ($setores->getUrlRange(1, $setores->lastPage()) as $page => $url)
                            <li class="page-item {{ $page == $setores->currentPage() ? 'active' : '' }}">
                                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endforeach

                        <li class="page-item {{ !$setores->hasMorePages() ? 'disabled' : '' }}">
                            <a class="page-link icon" href="{{ $setores->nextPageUrl() ?? '#' }}" aria-label="Next">
                                <i class="material-symbols-outlined">east</i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>
@endsection
