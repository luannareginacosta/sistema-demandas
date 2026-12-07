{{-- resources/views/faturas/resumo-ia.blade.php --}}
@extends('layouts.template')

@section('title', 'Resumo IA')
@section('title-barra', 'Resumo consolidado com IA')
@section('topo', 'Resumo da Análise das Faturas')

@section('content')

<div class="container-fluid">

  {{-- Cabeçalho --}}
  <div class="card mb-4 border-0 shadow-sm">
    <div class="card-body d-flex justify-content-between align-items-center">
      <div>
        <h4 class="mb-1 text-primary">
          <i class="fa fa-robot me-2"></i> Resumo IA — Agrupamento #{{ $agrupamento->id }}
        </h4>
        <p class="mb-0 text-muted">
          Cliente agrupador: <strong>{{ $agrupamento->cliente_agrupador ?? '-' }}</strong>
          • Referência: <strong>{{ $agrupamento->mes_ano ?? '-' }}</strong>
        </p>
      </div>
      <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">
        <i class="fa fa-arrow-left me-1"></i> Voltar
      </a>
    </div>
  </div>

  {{-- Totais do resumo --}}
  <div class="row g-3 mb-4">
    <div class="col-md-3">
      <div class="p-3 bg-white rounded shadow-sm">
        <p class="mb-1 text-muted small">Pagos a mais</p>
        <h5 class="mb-0 text-danger fw-bold">{{ $brl($resumo['totais']['pagos_a_mais'] ?? 0) }}</h5>
      </div>
    </div>
    <div class="col-md-3">
      <div class="p-3 bg-white rounded shadow-sm">
        <p class="mb-1 text-muted small">Créditos tributários</p>
        <h5 class="mb-0 text-success fw-bold">{{ $brl($resumo['totais']['creditos_tributarios'] ?? 0) }}</h5>
      </div>
    </div>
    <div class="col-md-3">
      <div class="p-3 bg-white rounded shadow-sm">
        <p class="mb-1 text-muted small">Créditos administrativos</p>
        <h5 class="mb-0 text-success fw-bold">{{ $brl($resumo['totais']['creditos_administrativos'] ?? 0) }}</h5>
      </div>
    </div>
    <div class="col-md-3">
      <div class="p-3 bg-white rounded shadow-sm">
        <p class="mb-1 text-muted small">Divergências</p>
        <h5 class="mb-0 text-warning fw-bold">{{ $brl($resumo['totais']['divergencias'] ?? 0) }}</h5>
      </div>
    </div>
  </div>

  {{-- Lista por fatura --}}
  <div class="card shadow-sm border-0">
    <div class="card-body">
      <h6 class="text-primary mb-3"><i class="fa fa-list me-2"></i>Detalhamento por fatura</h6>

      @if($porFatura->isEmpty())
        <p class="text-muted mb-0">Nenhuma linha detalhada foi retornada pela IA.</p>
      @else
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead class="table-light">
              <tr>
                <th style="width: 110px;">Fatura ID</th>
                <th style="width: 120px;">Referência</th>
                <th>Pagos a mais</th>
                <th>Créd. Trib.</th>
                <th>Créd. Adm.</th>
                <th>Divergências</th>
                <th>Obs.</th>
              </tr>
            </thead>
            <tbody>
              @foreach($porFatura as $linha)
                <tr>
                  <td>#{{ $linha['fatura_id'] ?? '-' }}</td>
                  <td>{{ $linha['referencia'] ?? '-' }}</td>
                  <td class="text-danger">{{ $brl($linha['pagos_a_mais'] ?? 0) }}</td>
                  <td class="text-success">{{ $brl($linha['creditos_tributarios'] ?? 0) }}</td>
                  <td class="text-success">{{ $brl($linha['creditos_administrativos'] ?? 0) }}</td>
                  <td class="text-warning">{{ $brl($linha['divergencias'] ?? 0) }}</td>
                  <td class="text-muted">{{ $linha['observacao'] ?? '' }}</td>
                </tr>
              @endforeach
            </tbody>
            <tfoot class="table-light">
              <tr>
                <th colspan="2" class="text-end">Totais</th>
                <th class="text-danger">{{ $brl($resumo['totais']['pagos_a_mais'] ?? 0) }}</th>
                <th class="text-success">{{ $brl($resumo['totais']['creditos_tributarios'] ?? 0) }}</th>
                <th class="text-success">{{ $brl($resumo['totais']['creditos_administrativos'] ?? 0) }}</th>
                <th class="text-warning">{{ $brl($resumo['totais']['divergencias'] ?? 0) }}</th>
                <th></th>
              </tr>
            </tfoot>
          </table>
        </div>
      @endif
    </div>
  </div>

  {{-- Observação --}}
  <div class="alert alert-info mt-3" role="alert" style="font-size: 12px;">
    Os valores acima foram consolidados automaticamente a partir do campo <code>analise_ia</code> das faturas do agrupamento.
  </div>

</div>
@endsection
