@extends('layouts.app')

@section('content')
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h4 mb-0 font-weight-bold text-gray-800">Agrupamentos (Grupo A)</h1>
        </div>

        <div class="row">
            @forelse($agrupamentos as $ag)
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card shadow-sm h-100" style="border: none; border-left: 4px solid #0B6094; border-radius: 8px;">
                        <div class="card-body d-flex flex-column justify-content-between">

                            <div>
                                <div class="text-xs font-weight-bold text-uppercase mb-1" style="color: #0B6094;">
                                    Referência: {{ $ag->mes_ano }}
                                </div>
                                <div class="h5 mb-2 font-weight-bold text-gray-800">
                                    {{ \Illuminate\Support\Str::limit($ag->cliente_agrupador ?? 'Agrupamento #'.$ag->id, 25) }}
                                </div>
                                <div class="text-xs text-muted mb-3">
                                    <i class="bi bi-file-earmark-text me-1"></i> {{ $ag->faturas_count }} Faturas vinculadas
                                </div>
                            </div>

                            <div>
                                <div class="h5 mb-3 font-weight-bold text-success">
                                    R$ {{ number_format($ag->faturas_sum_total_pagar ?? 0, 2, ',', '.') }}
                                </div>

                                <a href="{{ route('faturas-energia.index', ['fatura_agrupada_id' => $ag->id]) }}"
                                   class="btn btn-sm text-white w-100"
                                   style="background-color: #0B6094; border-radius: 6px;">
                                    <i class="bi bi-funnel-fill me-1"></i> Filtrar Faturas
                                </a>
                            </div>

                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-light text-center border shadow-sm py-4">
                        <i class="bi bi-folder-x display-6 mb-2 d-block text-muted"></i>
                        Nenhum lote ou agrupamento encontrado para este cliente.
                    </div>
                </div>
            @endforelse
        </div>
    </div>
@endsection
