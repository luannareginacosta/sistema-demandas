{{-- Escolher o municipio (mesmo modelo da tela "Qual base voce deseja acessar?" do SGF) --}}
@extends('layouts.auththeme')

@section('content')
    <main class="base-picker">
        <div class="base-picker__shell">
            @include('auth._seletor-topo')

            <section class="base-picker__content">
                <div class="base-picker__intro">
                    <span class="eyebrow">Ambiente de trabalho</span>
                    <h1>Qual base você deseja acessar?</h1>
                    <p>Selecione um município para continuar. Você poderá trocar de base novamente pelo menu do sistema.</p>
                </div>

                <div class="base-grid">
                    @foreach($clientes as $cliente)
                        <form method="POST" action="{{ route('municipio.selecionar', $cliente) }}" class="base-card-form">
                            @csrf
                            <button type="submit" class="base-card">
                                <span class="base-card__icon">
                                    @if($cliente->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($cliente->logo))
                                        <img src="{{ asset('storage/' . $cliente->logo) }}" alt="">
                                    @else
                                        <i class="ri-government-line"></i>
                                    @endif
                                </span>
                                <span class="base-card__body">
                                    <small>Município · {{ ucfirst($cliente->pivot->permissao ?? 'usuário') }}</small>
                                    <strong>{{ $cliente->nome }}</strong>
                                </span>
                                <span class="base-card__arrow"><i class="ri-arrow-right-line"></i></span>
                            </button>
                        </form>
                    @endforeach
                </div>

                <footer class="base-picker__footer">
                    <span><i class="ri-shield-check-line"></i> Acesso seguro</span>
                    <span>{{ $clientes->count() }} {{ $clientes->count() === 1 ? 'base disponível' : 'bases disponíveis' }}</span>
                </footer>
            </section>
        </div>
    </main>

    @include('auth._seletor-estilo')
@endsection
