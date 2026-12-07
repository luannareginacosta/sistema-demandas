@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;
        use Carbon\Carbon;

        // Cálculos de Indicadores
        $total       = method_exists($itens, 'total') ? $itens->total() : $itens->count();
        $colAll      = $itens instanceof \Illuminate\Support\Collection ? $itens : collect($itens->items());
        $totA        = $colAll->where('VTipo','A')->count();
        $totB        = $colAll->where('VTipo','B')->count();
        $totSemDest  = $colAll->filter(fn($c)=>empty($c->nomedestinario))->count();
        $pct = fn($n) => $total ? number_format(($n/$total)*100, 1, ',', '.') : '0,0';

        $fmtDate = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y H:i') : '—';
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- HEADER E BREADCRUMB --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0 fw-bold">Gestão de Contestações</h3>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none"><i class="ri-home-8-line me-1"></i> Dashboard</a></li>
                    <li class="breadcrumb-item active">Contestações</li>
                </ol>
            </nav>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="ri-checkbox-circle-fill me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- CARDS DE INDICADORES --}}
        <div class="row g-3 mb-4">
            @php
                $cards = [
                    ['label' => 'Total Geral', 'val' => number_format($total,0,',','.'), 'bg' => 'primary', 'icon' => 'ri-scales-3-line'],
                    ['label' => 'Grupo A', 'val' => $totA, 'bg' => 'success', 'icon' => 'ri-flashlight-line'],
                    ['label' => 'Grupo B', 'val' => $totB, 'bg' => 'info', 'icon' => 'ri-plug-line'],
                    ['label' => 'Sem Destinatário', 'val' => $totSemDest, 'bg' => 'warning', 'icon' => 'ri-user-unfollow-line'],
                ];
            @endphp
            @foreach($cards as $card)
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card bg-white rounded-10 shadow-sm border-0 h-100">
                        <div class="card-body p-20 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-secondary fs-13 fw-medium text-uppercase">{{ $card['label'] }}</div>
                                <h2 class="fs-24 fw-bold my-1">{{ $card['val'] }}</h2>
                            </div>
                            <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $card['bg'] }} bg-opacity-10" style="width:50px;height:50px;">
                                <i class="{{ $card['icon'] }} fs-24 text-{{ $card['bg'] }}"></i>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- FILTROS --}}
        <div class="card bg-white rounded-10 border-0 mb-4 shadow-sm">
            <div class="p-20">
                <form method="GET" action="{{ route('contestacoes.index') }}">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-2"><label class="label text-secondary fs-12 fw-bold mb-2">FATURA ID</label><input type="number" name="fatura_id" value="{{ request('fatura_id') }}" class="form-control"></div>
                        <div class="col-md-3"><label class="label text-secondary fs-12 fw-bold mb-2">TIPO DE GRUPO</label><select name="vtipo" class="form-select"><option value="">Todos</option><option value="A" @selected(request('vtipo') == 'A')>Grupo A</option><option value="B" @selected(request('vtipo') == 'B')>Grupo B</option></select></div>
                        <div class="col-md-4"><label class="label text-secondary fs-12 fw-bold mb-2">BUSCA</label><input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Título, objeto..."></div>
                        <div class="col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100 fw-bold">Filtrar</button>
                            <a href="{{ route('contestacoes.index') }}" class="btn btn-light border"><i class="ri-refresh-line"></i></a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- TABELA --}}
        <div class="card bg-white rounded-10 border-0 mb-4 shadow-sm">
            <div class="p-20 border-bottom d-flex justify-content-between">
                <h4 class="mb-0 fw-bold">Relaçsssão de Processos</h4>
                <a href="{{ route('contestacoes.create') }}" class="text-primary fw-bold text-decoration-none"><i class="ri-add-circle-line"></i> Nova Contestação</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle w-100 mb-0">
                    <thead class="bg-light">
                    <tr>
                        <th class="ps-20">Protocolo</th>
                        <th>Título</th>
                        <th class="text-center">Tipo</th>
                        <th>Destinatário</th>
                        <th class="text-end pe-20">Ações</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($itens as $c)
                        @php
                            $b = ['A'=>['class'=>'success','text'=>'Grupo A'], 'B'=>['class'=>'info','text'=>'Grupo B']][$c->VTipo] ?? ['class'=>'secondary','text'=>$c->VTipo];
                        @endphp
                        <tr>
                            <td class="ps-20">
                                <div class="fw-bold fs-14">#{{ $c->id }}</div>
                                <small class="text-muted">Fat: #{{ $c->fatura_id }}</small>
                            </td>
                            <td><div class="fw-bold">{{ $c->titulo ?: 'Sem Título' }}</div></td>
                            <td class="text-center"><span class="badge bg-{{ $b['class'] }} bg-opacity-10 text-{{ $b['class'] }}">{{ $b['text'] }}</span></td>
                            <td>{{ $c->nomedestinario ?: '—' }}</td>
                            <td class="pe-20 text-end">
                                <div class="d-flex justify-content-end gap-3">
                                    <a href="{{ route('contestacoes.show', $c->id) }}"><i class="material-symbols-outlined text-primary">visibility</i></a>

                                    <form action="{{ route('contestacoes.melhorar-critica') }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="contestacao_id" value="{{ $c->id }}">
                                        <button type="submit" class="bg-transparent border-0 p-0"><i class="material-symbols-outlined text-purple">auto_awesome</i></button>
                                    </form>

                                    <a href="{{ route('contestacoes.edit', $c->id) }}"><i class="material-symbols-outlined text-body">edit</i></a>

                                    <form action="{{ route('contestacoes.destroy', $c->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Confirma exclusão?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="bg-transparent border-0 p-0"><i class="material-symbols-outlined text-danger">delete</i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-5">Nenhum registro encontrado.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-20 border-top">{{ $itens->appends(request()->query())->links() }}</div>
        </div>
    </div>
@endsection
