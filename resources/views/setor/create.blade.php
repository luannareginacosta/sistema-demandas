@extends('layouts.template')
@section('content')
@php
    $isEdit = isset($setor);
    $title  = $isEdit ? 'Editar Setor' : 'Novo Setor';
    $action = $isEdit ? route('setor.update', $setor) : route('setor.store');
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
                <li class="breadcrumb-item">
                    <a href="{{ route('setor.index') }}" class="text-decoration-none">Setores</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">
                    <span class="text-secondary">{{ $isEdit ? 'Editar' : 'Criar' }}</span>
                </li>
            </ol>
        </nav>
    </div>
    
    <div class="row">
        <div class="col-lg-8">
            <div class="card bg-white p-20 rounded-10 border border-white mb-4">
                <h3 class="mb-20">Dados do Setor</h3>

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

                <form action="{{ $action }}" method="POST" novalidate>
                    @csrf
                    @if($method !== 'POST')
                        @method($method)
                    @endif

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2" for="nome">Nome</label>
                                <input type="text"
                                       class="form-control @error('nome') is-invalid @enderror"
                                       id="nome"
                                       name="nome"
                                       value="{{ old('nome', $setor->nome ?? '') }}"
                                       placeholder="Digite o nome *"
                                       required>
                                @error('nome') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2" for="sigla">Sigla</label>
                                <input type="text"
                                       class="form-control @error('sigla') is-invalid @enderror"
                                       id="sigla"
                                       name="sigla"
                                       value="{{ old('sigla', $setor->sigla ?? '') }}"
                                       placeholder="Ex: FIN, ADM">
                                @error('sigla') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>

                        <div class="col-lg-12">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2" for="descricao">Descrição</label>
                                <textarea class="form-control @error('descricao') is-invalid @enderror"
                                          id="descricao"
                                          name="descricao"
                                          rows="3"
                                          placeholder="Digite a descrição">{{ old('descricao', $setor->descricao ?? '') }}</textarea>
                                @error('descricao') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2" for="status">Status</label>
                                <select id="status"
                                        name="status"
                                        class="form-select @error('status') is-invalid @enderror">
                                    <option value="ativo" {{ old('status', ($setor->ativo ?? true) ? 'ativo' : 'inativo') == 'ativo' ? 'selected' : '' }}>Ativo</option>
                                    <option value="inativo" {{ old('status', ($setor->ativo ?? true) ? 'ativo' : 'inativo') == 'inativo' ? 'selected' : '' }}>Inativo</option>
                                </select>
                                @error('status') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>

                        <div class="col-lg-12">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary fw-normal text-white">
                                    {{ $isEdit ? 'Atualizar' : 'Salvar' }}
                                </button>
                                <a href="{{ route('setor.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                            </div>
                        </div>
                    </div>
                </form> 
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card bg-white p-20 rounded-10 border border-white mb-4">
                <h3 class="mb-20">{{ $isEdit ? 'Atenção' : 'Dicas' }}</h3>
                <p class="fs-16 lh-1-8 mb-0">
                    • Informe um nome claro para o setor (ex.: Obras, Administração, Educação).<br>
                    • Use a sigla para facilitar a identificação em relatórios.<br>
                    • O status define se o setor está ativo para seleção em outros cadastros.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
