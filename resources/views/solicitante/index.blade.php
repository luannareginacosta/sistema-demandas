@extends('layouts.template')
@section('content')
<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0">Solicitantes</h3>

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
                    <span class="text-secondary">Solicitantes</span>
                </li>
            </ol>
        </nav>
    </div>

    @if(session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif

    <div class="card bg-white rounded-10 border border-white mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
            {{-- search no mesmo estilo dos usuários --}}
            <form method="GET" action="{{ route('solicitante.index') }}" class="table-src-form position-relative m-0">
                <input type="text" class="form-control w-350" name="q" value="{{ request('q') }}" placeholder="Buscar solicitante...">
                <button class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0" type="submit" aria-label="Buscar">
                    <span class="material-symbols-outlined">search</span>
                </button>
            </form>

            <a href="{{ route('solicitante.create') }}" class="text-primary fs-16 text-decoration-none">+ Novo Solicitante</a>
        </div>

        {{-- usa as mesmas classes de tabela dos usuários --}}
        <div class="default-table-area mx-minus-1 table-contact-list">
            <div class="table-responsive">
                <table class="table align-middle w-100">
                    <thead>
                        <tr>
                            <th class="fw-medium">Nome</th>
                            <th class="fw-medium">Apelido</th>
                            <th class="fw-medium">Telefone</th>
                            <th class="fw-medium">CPF</th>
                            <th class="fw-medium">Data de Nascimento</th>
                            <th class="fw-medium text-end">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($solicitantes as $s)
                            <tr>
                                {{-- Nome com avatar igual ao de usuários (sem foto, usa default) --}}
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="flex-shrink-0">
                                            <img
                                                src="{{ asset('assets/images/admin.png') }}"
                                                class="rounded-circle"
                                                style="width:35px;height:35px;object-fit:cover;"
                                                alt="{{ $s->nome }}">
                                        </div>
                                        <div class="flex-grow-1 ms-12">
                                            <h4 class="fw-medium fs-16 mb-0">{{ $s->nome }}</h4>
                                        </div>
                                    </div>
                                </td>

                                <td class="text-body">{{ $s->apelido ?? '—' }}</td>
                                <td class="text-body">{{ $s->telefone ?? '—' }}</td>
                                <td class="text-body">{{ $s->cpf ?? '—' }}</td>
                                <td class="text-body">
                                    {{ $s->data_nascimento ? \Illuminate\Support\Carbon::parse($s->data_nascimento)->format('d/m/Y') : '—' }}
                                </td>

                                <td class="text-end">
                                    <div class="d-flex justify-content-end" style="gap:12px;">
                                        <a href="{{ route('solicitante.edit', $s) }}" class="bg-transparent p-0 border-0" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Editar">
                                            <i class="material-symbols-outlined fs-16 fw-normal text-primary">edit</i>
                                        </a>
                                        <form action="{{ route('solicitante.destroy', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir este solicitante?')">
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
                                    Nenhum solicitante encontrado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

          <div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20 border-top">
    <span class="fs-15 text-muted">
        @if ($solicitantes && method_exists($solicitantes, 'total') && $solicitantes->total())
            Exibindo <strong>{{ $solicitantes->firstItem() }}</strong> a <strong>{{ $solicitantes->lastItem() }}</strong> de <strong>{{ $solicitantes->total() }}</strong> registros
        @elseif ($solicitantes && method_exists($solicitantes, 'count') && $solicitantes->count())
            Exibindo <strong>{{ $solicitantes->count() }}</strong> registro(s)
        @else
            Nenhum registro encontrado
        @endif
    </span>

    <nav class="custom-pagination" aria-label="Paginação de registros">
        @if($solicitantes && method_exists($solicitantes, 'links'))
            {{ $solicitantes->appends(request()->query())->links('pagination::bootstrap-5') }}
        @endif
    </nav>
</div>

        </div>
    </div>
</div>
@endsection
