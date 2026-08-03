@extends('layouts.template')
@section('content')
@php
    $title = 'Nova Categoria';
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
        <li class="breadcrumb-item"><a href="{{ route('categoria.index') }}" class="text-decoration-none">Categorias</a></li>
        <li class="breadcrumb-item active" aria-current="page">
          <span class="text-secondary">Criar</span>
        </li>
      </ol>
    </nav>
  </div>

  @if ($errors->any())
    <div class="alert alert-danger mb-3">
      <ul class="mb-0">
        @foreach ($errors->all() as $e)
          <li>{{ $e }}</li>
        @endforeach
      </ul>
    </div>
  @endif
  @if (session('success'))
    <div class="alert alert-success mb-3">{{ session('success') }}</div>
  @endif

  <div class="card bg-white p-20 rounded-10 border border-white mb-4">
    <form action="{{ route('categoria.store') }}" method="POST" novalidate>
      @csrf

      <div class="row">
        <div class="col-lg-8 mb-3">
          <label class="form-label">Descrição *</label>
          <input type="text" class="form-control" name="descricao" required
                 value="{{ old('descricao') }}" placeholder="Ex: Infraestrutura, Compras, TI...">
        </div>

        <div class="col-12 d-flex gap-2">
          <button type="submit" class="btn btn-primary fw-normal text-white">Salvar</button>
          <a href="{{ route('categoria.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
      </div>
    </form>
  </div>
</div>
@endsection
