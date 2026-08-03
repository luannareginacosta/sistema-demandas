@extends('layouts.template')
@section('content')
@php
    $isEdit = isset($solicitante);
    $title  = $isEdit ? 'Editar Solicitante' : 'Novo Solicitante';
    $action = $isEdit ? route('solicitante.update', $solicitante) : route('solicitante.store');
    $method = $isEdit ? 'PUT' : 'POST';
@endphp

<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0">{{ $title }}</h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb align-items-center mb-0 lh-1">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}" class="text-decoration-none d-flex align-items-center">
                        <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                        <span class="text-body fs-14">Dashboard</span>
                    </a>
                </li>
                <li class="breadcrumb-item"><a href="{{ route('solicitante.index') }}" class="text-decoration-none">Solicitantes</a></li>
                <li class="breadcrumb-item active text-secondary">{{ $isEdit ? 'Editar' : 'Criar' }}</li>
            </ol>
        </nav>
    </div>

    <div class="card bg-white p-20 rounded-10 border border-white mb-4">
        <form action="{{ $action }}" method="POST">
            @csrf
            @if($method !== 'POST')
                @method($method)
            @endif

            <div class="row">
                <div class="col-lg-6 mb-20">
                    <label class="label fs-16 mb-2">Nome</label>
                    <input type="text" class="form-control" name="nome" value="{{ old('nome', $solicitante->nome ?? '') }}" required>
                </div>

                <div class="col-lg-6 mb-20">
                    <label class="label fs-16 mb-2">Apelido</label>
                    <input type="text" class="form-control" name="apelido" value="{{ old('apelido', $solicitante->apelido ?? '') }}">
                </div>

                <div class="col-lg-4 mb-20">
                    <label class="label fs-16 mb-2">Telefone</label>
                    <input type="text" class="form-control" name="telefone" value="{{ old('telefone', $solicitante->telefone ?? '') }}">
                </div>

                <div class="col-lg-8 mb-20">
                    <label class="label fs-16 mb-2">Endereço</label>
                    <input type="text" class="form-control" name="endereco" value="{{ old('endereco', $solicitante->endereco ?? '') }}">
                </div>

                <div class="col-lg-4 mb-20">
                    <label class="label fs-16 mb-2">CPF</label>
                    <input type="text" class="form-control" name="cpf" value="{{ old('cpf', $solicitante->cpf ?? '') }}">
                </div>

                <div class="col-lg-4 mb-20">
                    <label class="label fs-16 mb-2">Data de Nascimento</label>
                    <input type="date" class="form-control" name="data_nascimento" value="{{ old('data_nascimento', $solicitante->data_nascimento ?? '') }}">
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary fw-normal text-white">{{ $isEdit ? 'Atualizar' : 'Salvar' }}</button>
                <a href="{{ route('solicitante.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
