@extends('layouts.administrativo')

@section('content')
    @php
        use Illuminate\Support\Str;

        // Mapeamento de Status para as Badges do Cliente
        $statusMap = [
            'ativo'     => ['label' => 'Ativo',    'color' => 'success'],
            'bloqueado' => ['label' => 'Bloqueado', 'color' => 'danger'],
            'pendente'  => ['label' => 'Pendente',  'color' => 'warning'],
        ];

        $q = request('q');
    @endphp

    <div class="main-content-container overflow-hidden">
        <x-sgf.cabecalho :titulo="'Gestão de Bases (Clientes)'" icone="ri-community-line" :inicio="false" :caminho="['Administrativo' => route('administrativo.index'), 'Bases' => null]" />

        {{-- CARDS DE RESUMO (KPIs) --}}
        <div class="row g-3 mb-4">
            @php
                $cards = [
                    [
                        'label' => 'Total de Bases',
                        'valor' => $clientes->total() ?? 0,
                        'sub'   => 'Municípios cadastrados',
                        'bg'    => 'primary',
                        'icon'  => 'ri-building-line',
                    ],
                    [
                        'label' => 'Bases Ativas',
                        'valor' => $clientes->where('status', 'ativo')->count(),
                        'sub'   => 'Em operação',
                        'bg'    => 'success',
                        'icon'  => 'ri-checkbox-circle-line',
                    ],
                    [
                        'label' => 'Total de Usuários',
                        'valor' => \App\Models\User::count(), // Exemplo de contagem global
                        'sub'   => 'Usuários em todas as bases',
                        'bg'    => 'info',
                        'icon'  => 'ri-group-line',
                    ],
                ];
            @endphp

            @foreach($cards as $card)
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                        <div class="card-body p-20 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-secondary fs-13 fw-bold text-uppercase">{{ $card['label'] }}</div>
                                <h2 class="fs-24 fw-bold my-1 text-dark">{{ $card['valor'] }}</h2>
                                <div class="fs-13 text-muted">{{ $card['sub'] }}</div>
                            </div>
                            <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $card['bg'] }} bg-opacity-10" style="width:50px;height:50px;">
                                <i class="{{ $card['icon'] }} fs-24 text-{{ $card['bg'] }}"></i>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- LISTAGEM DE CLIENTES --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
                <h4 class="mb-0 fs-18 fw-bold text-dark">Relação de Municípios / Bases</h4>
                <div class="d-flex align-items-center gap-3">
                    <form method="GET" action="{{ route('clientes.index') }}" class="d-flex gap-2">
                        <input type="text" name="q" class="form-control form-control-sm shadow-none" placeholder="Buscar base..." value="{{ $q }}" style="width: 200px;">
                        <button type="submit" class="btn btn-primary btn-sm px-3 text-white">Buscar</button>
                    </form>

                    <a href="{{ route('primeiro-acesso.create') }}" class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none fw-medium">
                        <i class="ri-add-line position-relative top-5"></i> Nova Base
                    </a>
                </div>
            </div>

            <div class="default-table-area mx-minus-1">
                <div class="table-responsive">
                    <table class="table align-middle w-100 mb-0">
                        <thead>
                        <tr>
                            <th scope="col" class="fw-medium ps-20 text-secondary fs-12 text-uppercase">Município / Base</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Identificador (URL)</th>
                            <th scope="col" class="fw-medium text-center text-secondary fs-12 text-uppercase">Status</th>
                            <th scope="col" class="fw-medium text-center text-secondary fs-12 text-uppercase">Usuários</th>
                            <th scope="col" class="fw-medium text-end pe-20 text-secondary fs-12 text-uppercase">Ações</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($clientes as $c)
                            @php $sit = $statusMap[$c->status] ?? ['label'=>'—','color'=>'secondary']; @endphp
                            <tr>
                                <td class="ps-20">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar me-3 bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; border: 1px solid #eee;">
                                            @if($c->logo)
                                                <img src="{{ asset('storage/'.$c->logo) }}" class="rounded-circle w-100 h-100" style="object-fit: contain;">
                                            @else
                                                <i class="ri-government-line text-muted fs-20"></i>
                                            @endif
                                        </div>
                                        <div>
                                            <div class="text-dark fw-bold fs-14">{{ $c->nome }}</div>
                                            <div class="text-muted fs-11">ID: #{{ str_pad($c->id, 4, '0', STR_PAD_LEFT) }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <code class="text-primary fs-12 fw-bold">{{ $c->codigo }}</code>
                                </td>
                                <td class="text-center">
                                        <span class="bg-{{ $sit['color'] }} bg-opacity-10 text-{{ $sit['color'] }} fs-11 fw-bold px-2 py-1 rounded text-uppercase">
                                            {{ $sit['label'] }}
                                        </span>
                                </td>
                                <td class="text-center">
                                    <div class="fs-13 fw-bold text-dark">{{ $c->usuarios_count }}</div>
                                </td>
                                <td class="pe-20 text-end">
                                    <div class="d-flex justify-content-end" style="gap: 12px;">
                                        {{-- Botão Editar --}}
                                        <a href="{{ route('clientes.edit', $c) }}" title="Editar Configurações">
                                            <i class="ri-settings-3-line fs-20 text-body"></i>
                                        </a>

                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-5 text-muted">Nenhuma base cadastrada.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- RODAPÉ --}}
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-20 border-top bg-light bg-opacity-25">
                    <span class="fs-13 text-body">
                        Total de <b>{{ $clientes->total() }}</b> bases configuradas
                    </span>
                    <div class="pagination-area">
                        {{ $clientes->appends(request()->query())->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
