@extends('layouts.template')

@section('content')
<div class="main-content-container overflow-hidden">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <h3 class="mb-0">
      {{ isset($municipio) ? 'Editar Município' : 'Novo Município' }}
    </h3>

    <nav aria-label="breadcrumb">
      <ol class="breadcrumb align-items-center mb-0 lh-1">
        <li class="breadcrumb-item">
          <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
            <span class="text-body fs-14 hover">Dashboard</span>
          </a>
        </li>
        <li class="breadcrumb-item"><span>Cadastros</span></li>
        <li class="breadcrumb-item">
          <a class="text-decoration-none" href="{{ route('municipios.index') }}">Municípios</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">
          <span class="text-secondary">{{ isset($municipio) ? 'Editar' : 'Novo' }}</span>
        </li>
      </ol>
    </nav>
  </div>

  @if($errors->any())
    <div class="alert alert-danger mb-3">
      <ul class="mb-0">
        @foreach ($errors->all() as $e)
          <li>{{ $e }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="card bg-white rounded-10 border border-white">
    <form
      method="POST"
      action="{{ isset($municipio) ? route('municipios.update', $municipio) : route('municipios.store') }}"
      enctype="multipart/form-data"
      class="p-20"
    >
      @csrf
      @if(isset($municipio))
        @method('PUT')
      @endif

      <div class="row g-3">
        <div class="col-lg-8">
          <label class="form-label">Nome <span class="text-danger">*</span></label>
          <input type="text" name="nome" class="form-control"
                 value="{{ old('nome', $municipio->nome ?? '') }}" required>
        </div>

        <div class="col-lg-8">
          <label class="form-label">Endereço</label>
          <input type="text" name="endereco" class="form-control"
                 value="{{ old('endereco', $municipio->endereco ?? '') }}">
        </div>

        <div class="col-lg-8">
          <label class="form-label d-flex justify-content-between">
            <span>Foto (jpg, jpeg, png, webp — até 4MB)</span>
            @if(!empty($municipio?->foto))
              <a href="{{ asset('storage/'.$municipio->foto) }}" target="_blank" class="small">Ver atual</a>
            @endif
          </label>
          <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
          @if(!empty($municipio?->foto))
            <div class="mt-2 d-inline-flex align-items-center justify-content-center bg-white border rounded"
                 style="width:92px;height:92px;overflow:hidden;">
              <img src="{{ asset('storage/'.$municipio->foto) }}"
                   alt="{{ $municipio->nome }}"
                   style="width:100%;height:100%;object-fit:contain;">
            </div>
          @endif
        </div>
      </div>

      <div class="d-flex gap-2 mt-4">
        <a href="{{ route('municipios.index') }}" class="btn btn-light">Cancelar</a>
        <button type="submit" class="btn btn-primary">
          {{ isset($municipio) ? 'Salvar alterações' : 'Cadastrar' }}
        </button>
      </div>
    </form>
  </div>
</div>
@endsection
