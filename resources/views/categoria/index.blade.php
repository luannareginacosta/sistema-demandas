{{-- resources/views/categoria/index.blade.php --}}
@extends('layouts.template')
@section('content')
<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0">Categorias</h3>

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
                    <span class="text-secondary">Categorias</span>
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
            <a href="{{ route('categoria.create') }}"
               class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none">
               + Nova Categoria
            </a>

            <form class="table-src-form position-relative m-0" method="GET" action="{{ route('categoria.index') }}">
                <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Buscar categoria...">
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
                            <th scope="col" class="fw-medium">Descrição</th>
                            <th scope="col" class="fw-medium text-end">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categorias as $c)
                            <tr>
                                <td class="text-body">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" disabled>
                                    </div>
                                </td>
                                <td class="text-body">#{{ $c->id }}</td>
                                <td class="text-body">{{ $c->descricao }}</td>
                                <td>
                                    <div class="d-flex justify-content-end" style="gap: 12px;">
                                        <a href="{{ route('categoria.edit', $c) }}" class="bg-transparent p-0 border-0" data-bs-toggle="tooltip" data-bs-title="Editar">
                                            <i class="material-symbols-outlined fs-16 text-primary">edit</i>
                                        </a>

                                        <form action="{{ route('categoria.destroy', $c) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir esta categoria?')">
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
                                <td colspan="4" class="text-center text-secondary py-4">
                                    Nenhuma categoria encontrada.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center justify-content-sm-between align-items-center flex-wrap gap-2 p-20">
                <span class="fs-15">
                    @if ($categorias->total())
                        Mostrando {{ $categorias->firstItem() }} a {{ $categorias->lastItem() }} de {{ $categorias->total() }} registros
                    @else
                        Mostrando 0 registros
                    @endif
                </span>

                <nav class="custom-pagination" aria-label="Page navigation example">
                    <ul class="pagination mb-0 justify-content-center">
                        <li class="page-item {{ $categorias->onFirstPage() ? 'disabled' : '' }}">
                            <a class="page-link icon" href="{{ $categorias->previousPageUrl() ?? '#' }}" aria-label="Previous">
                                <i class="material-symbols-outlined">west</i>
                            </a>
                        </li>

                        @foreach ($categorias->getUrlRange(1, $categorias->lastPage()) as $page => $url)
                            <li class="page-item {{ $page == $categorias->currentPage() ? 'active' : '' }}">
                                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endforeach

                        <li class="page-item {{ !$categorias->hasMorePages() ? 'disabled' : '' }}">
                            <a class="page-link icon" href="{{ $categorias->nextPageUrl() ?? '#' }}" aria-label="Next">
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
