{{-- resources/views/faturas/create.blade.php --}}
@extends('layouts.template')

@section('title', isset($fatura) ? 'Editar Fatura' : 'Nova Fatura')
@section('title-barra', isset($fatura) ? 'Editar Fatura' : 'Cadastrar Fatura')
@section('topo', 'Fatura de Energia')

@section('content')
@php
  $isEdit = isset($fatura);
  $title  = $isEdit ? 'Editar Fatura' : 'Nova Fatura';
  $action = $isEdit ? route('faturas.update', $fatura) : route('faturas.store');
  $method = $isEdit ? 'PUT' : 'POST';
@endphp

<div class="main-content-container overflow-hidden">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <h3 class="mb-0">{{ $title }}</h3>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb align-items-center mb-0 lh-1">
        <li class="breadcrumb-item">
          <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
            <span class="text-body fs-14 hover">Dashboard</span>
          </a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
      </ol>
    </nav>
  </div>

  <div class="card">
    <div class="card-body">
      {{-- Mensagens de Erro --}}
      @if ($errors->any())
        <div class="alert alert-danger">
          <ul class="mb-0">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <form action="{{ $action }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Nº Fatura</label>
            <input type="text" name="numero_fatura" class="form-control" required
                   value="{{ old('numero_fatura', $fatura->numero_fatura ?? '') }}">
          </div>

          <div class="col-md-4">
            <label class="form-label">Data de Emissão</label>
            <input type="date" name="data_emissao" class="form-control"
                   value="{{ old('data_emissao', isset($fatura->data_emissao) ? $fatura->data_emissao->format('Y-m-d') : '') }}">
          </div>

          <div class="col-md-4">
            <label class="form-label">Data de Vencimento</label>
            <input type="date" name="data_vencimento" class="form-control"
                   value="{{ old('data_vencimento', isset($fatura->data_vencimento) ? $fatura->data_vencimento->format('Y-m-d') : '') }}">
          </div>

          <div class="col-md-4">
            <label class="form-label">Valor Total (R$)</label>
            <input type="text" name="valor_total" class="form-control" placeholder="0,00"
                   value="{{ old('valor_total', $fatura->valor_total ?? '') }}">
          </div>

          <div class="col-md-4">
            <label class="form-label">Crédito (R$)</label>
            <input type="text" name="credito_potencial_demanda" class="form-control" placeholder="0,00"
                   value="{{ old('credito_potencial_demanda', $fatura->credito_potencial_demanda ?? '') }}">
          </div>

          <div class="col-md-4">
            <label class="form-label">Número do Cliente</label>
            <input type="text" name="numero_do_cliente" class="form-control"
                   value="{{ old('numero_do_cliente', $fatura->numero_do_cliente ?? '') }}">
          </div>

          <div class="col-md-12">
            <label class="form-label">Arquivo PDF (opcional)</label>
            <input type="file" name="arquivo" class="form-control" accept="application/pdf">
            @if($isEdit && $fatura->arquivo_path)
              <a href="{{ Storage::url($fatura->arquivo_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary mt-2">
                <i class="ri-file-pdf-line me-1"></i> Ver PDF Atual
              </a>
            @endif
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-4">
          <a href="{{ route('faturas.index') }}" class="btn btn-light">
            <i class="ri-arrow-go-back-line me-1"></i> Voltar
          </a>
          <button type="submit" class="btn btn-primary">
            <i class="ri-save-3-line me-1"></i> {{ $isEdit ? 'Atualizar' : 'Salvar' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
