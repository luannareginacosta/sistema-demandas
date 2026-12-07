@extends('layouts.template')

@section('title', 'Detalhes do Agrupamento')
@section('title-barra', 'Detalhes do Agrupamento')
@section('topo', 'Faturas do Agrupamento')
@section('content')
<div class="container-fluid">

    {{-- DASHBOARD CARDS --}}
    <div class="row mb-4">
        {{-- Total de Faturas --}}
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total de Faturas</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalFaturas }}</div>
                    </div>
                    <div class="text-gray-300">
                        <i class="fas fa-file-invoice fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Valor Total das Faturas --}}
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Valor Total</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">R$ {{ number_format($valorTotalFaturas, 2, ',', '.') }}</div>
                    </div>
                    <div class="text-gray-300">
                        <i class="fas fa-coins fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Entidade --}}
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Entidade</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ strtoupper($entidade) }}</div>
                    </div>
                    <div class="text-gray-300">
                        <i class="fas fa-building fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- CARD PRINCIPAL E CLIENTES --}}
    <div class="row mb-4">
        {{-- CARD PRINCIPAL --}}
<div class="col-xl-8">
    <div class="card h-100 shadow-sm border-0">
        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0 text-primary">
                    <i class="fa fa-layer-group me-2"></i>
                    {{ $agrupamento->cliente_agrupador }}
                </h4>
            </div>
            <a href="{{ route('faturas.index') }}" class="btn btn-sm btn-outline-warning">
                <i class="fa fa-arrow-left me-1"></i> Voltar
            </a>
        </div>

        <div class="card-body">
            <div class="mb-3">
                <i class="fa fa-id-card text-secondary me-2"></i>
                <strong class="text-dark">CNPJ:</strong>
                <span class="text-muted">{{ $agrupamento->cnpj ?? '-' }}</span>
            </div>

            <div class="mb-3">
                <i class="fa fa-calendar-alt text-secondary me-2"></i>
                <strong class="text-dark">Vencimento:</strong>
                <span class="text-muted">{{ \Carbon\Carbon::parse($agrupamento->data_vencimento)->format('d/m/Y') }}</span>
            </div>

            <div class="mb-3">
                <i class="fa fa-map-marker-alt text-secondary me-2"></i>
                <strong class="text-dark">Endereço:</strong>
                <span class="text-muted">{{ $agrupamento->endereco ?? '-' }}</span>
            </div>

            <div class="mb-3">
                <i class="fa fa-barcode text-secondary me-2"></i>
                <strong class="text-dark">Código Agrupado:</strong>
                <span class="text-muted">{{ $agrupamento->codigo_agrupado ?? '-' }}</span>
            </div>

            <div class="mt-4">
                <i class="fa fa-file-pdf text-danger me-2"></i>
                <strong class="text-dark">PDF Resumo:</strong>
                @if($agrupamento->arquivo)
                    <a href="{{ Storage::url($agrupamento->arquivo) }}" target="_blank" class="btn btn-sm btn-outline-primary ms-2">
                        <i class="fa fa-eye me-1"></i> Ver PDF
                    </a>
                @else
                    <span class="text-muted ms-2">Não disponível</span>
                @endif
            </div>
        </div>
    </div>
</div>


        {{-- CARD CLIENTES ASSOCIADOS --}}
        <div class="col-xl-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0 text-primary"><i class="fa fa-users me-2"></i>Clientes Associados</h5>
                </div>
                <div class="card-body p-0" style="max-height: 310px; overflow-y: auto;">
                    @if(is_array($agrupamento->clientes_associados) && count($agrupamento->clientes_associados))
                        <table class="table table-striped table-sm table-bordered mb-0">
                            <tbody>
                                @foreach(array_chunk($agrupamento->clientes_associados, 2) as $linha)
                                    <tr>
                                        @foreach($linha as $cliente)
                                            <td class="text-center text-muted" style="font-size: 13px;">{{ $cliente }}</td>
                                        @endforeach
                                        @if(count($linha) < 2)
                                            <td></td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="p-3 text-muted">Nenhum cliente associado encontrado.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>


    {{-- TABELA DE FATURAS FILHAS --}}
    <div class="row">
        <div class="col-xl-12">
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table">
                            <thead class="table-light">
                                <tr>
                                                                        <th>Nº Cliente</th>

                                    <th>Vencimento</th>
                                    <th>Consumo</th>
                                    <th>Valor</th>
                                    <th>Pagador</th>
                                    <th>Endereço</th>
                                    <th>PDF</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($agrupamento->faturas as $f)
                                <tr>
                                                                        <td>{{ $f->numero_do_cliente }}</td>

                                    <td>{{ \Carbon\Carbon::parse($f->data_vencimento)->format('d/m/Y') }}</td>
                                    <td>{{ number_format($f->consumo_kwh, 2, ',', '.') }} kWh</td>
                                    <td class="fw-bold text-success">R$ {{ number_format($f->valor_total, 2, ',', '.') }}</td>
                                    <td>{{ $f->pagador }}</td>
                                    <td>{{ $f->endereco }}</td>
                                    <td>
                                        @if($f->arquivo)
                                            <a href="{{ asset('storage/' . $f->arquivo) }}" target="_blank" class="btn btn-sm btn-primary">
                                                <i class="fa fa-file-pdf me-1"></i> Ver PDF
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($f->VPago == 'S')
                                            <span class="badge bg-success">Pago</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Pendente</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted">Nenhuma fatura encontrada para este agrupamento.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
