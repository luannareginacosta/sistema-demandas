@extends('layouts.template')
@section('content')
<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0">Secretarias</h3>

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb align-items-center mb-0 lh-1">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                        <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                        <span class="text-body fs-14 hover">Dashboard</span>
                    </a>
                </li>
                <li class="breadcrumb-item active" aria-current="page"><span>Cadastros</span></li>
                <li class="breadcrumb-item active" aria-current="page">
                    <span class="text-secondary">Secretarias</span>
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
            <a href="{{ route('secretaria.create') }}"
               class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none">
               + Nova Secretaria
            </a>

            <form class="table-src-form position-relative m-0" method="GET" action="{{ route('secretaria.index') }}">
                <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Buscar por nome ou sigla...">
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
                            <th scope="col" class="fw-medium text-end">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($secretarias as $s)
                            <tr>
                                <td class="text-body">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" disabled>
                                    </div>
                                </td>
                                <td class="text-body">#{{ $s->id }}</td>
                                <td class="text-body">{{ $s->nome }}</td>
                                <td class="text-body">{{ $s->sigla }}</td>
                                <td>
                                    <div class="d-flex justify-content-end" style="gap: 12px;">
                                        <a href="{{ route('secretaria.edit', $s) }}" class="bg-transparent p-0 border-0" data-bs-toggle="tooltip" data-bs-title="Editar">
                                            <i class="material-symbols-outlined fs-16 text-primary">edit</i>
                                        </a>

                                        <form action="{{ route('secretaria.destroy', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir esta secretaria?')">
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
                                <td colspan="5" class="text-center text-secondary py-4">
                                    Nenhuma secretaria encontrada.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center justify-content-sm-between align-items-center flex-wrap gap-2 p-20">
                <span class="fs-15">
                    @if ($secretarias->total())
                        Mostrando {{ $secretarias->firstItem() }} a {{ $secretarias->lastItem() }} de {{ $secretarias->total() }} registros
                    @else
                        Mostrando 0 registros
                    @endif
                </span>

                <nav class="custom-pagination" aria-label="Page navigation example">
                    <ul class="pagination mb-0 justify-content-center">
                        <li class="page-item {{ $secretarias->onFirstPage() ? 'disabled' : '' }}">
                            <a class="page-link icon" href="{{ $secretarias->previousPageUrl() ?? '#' }}" aria-label="Previous">
                                <i class="material-symbols-outlined">west</i>
                            </a>
                        </li>

                        @foreach ($secretarias->getUrlRange(1, $secretarias->lastPage()) as $page => $url)
                            <li class="page-item {{ $page == $secretarias->currentPage() ? 'active' : '' }}">
                                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endforeach

                        <li class="page-item {{ !$secretarias->hasMorePages() ? 'disabled' : '' }}">
                            <a class="page-link icon" href="{{ $secretarias->nextPageUrl() ?? '#' }}" aria-label="Next">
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
