@extends('layouts.auththeme')

@section('content')
<div class="container-fluid min-vh-100 d-flex justify-content-center align-items-center bg-light p-3">
    <div class="card bg-white shadow-sm border-0 rounded-4 p-4" style="max-width:480px;width:100%;">
        <div class="text-center mb-4">
            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:58px;height:58px;">
                <i class="ri-government-line fs-3"></i>
            </div>
            <h4 class="fw-semibold mb-2">Escolha o município</h4>
            <p class="text-secondary mb-0">Selecione a unidade que deseja acessar.</p>
        </div>

        <div class="d-grid gap-3">
            @foreach ($clientes as $cliente)
                <form method="POST" action="{{ route('municipio.selecionar', $cliente) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary w-100 py-3 px-4 d-flex justify-content-between align-items-center rounded-3">
                        <span class="d-flex align-items-center gap-3 text-start">
                            <i class="ri-building-2-line fs-4"></i>
                            <span><strong class="d-block">{{ $cliente->nome }}</strong><small class="text-secondary">{{ ucfirst($cliente->pivot->permissao) }}</small></span>
                        </span>
                        <i class="ri-arrow-right-s-line fs-4"></i>
                    </button>
                </form>
            @endforeach
        </div>

        <form method="POST" action="{{ route('logout') }}" class="text-center mt-4">
            @csrf
            <button class="btn btn-link text-danger text-decoration-none" type="submit"><i class="ri-logout-box-r-line me-1"></i> Sair</button>
        </form>
    </div>
</div>
@endsection
