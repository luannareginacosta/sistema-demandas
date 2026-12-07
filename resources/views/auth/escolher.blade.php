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

                <footer class="base-picker__footer base-picker__footer--tres">
                    <span><i class="ri-shield-check-line"></i> Acesso seguro</span>

                    {{-- Administrativo (so Master), pequeno no meio do rodape: o clique pede a senha do
                         administrativo ali mesmo e abre as bases dos municipios, a Central de Atualizacoes e
                         as Cobrancas. Sem JavaScript, o link abre /administrativo, que tambem pede a senha. --}}
                    @if(auth()->user()?->isMaster())
                        @php
                            $administrativo = app(\App\Services\Administrativo\SenhaAdministrativo::class);
                            $abrirAdministrativo = session('administrativo_aberto') || $errors->has('senha');
                        @endphp
                        @if($administrativo->liberado())
                            <a href="{{ route('administrativo.index') }}" class="picker-admin" title="Área administrativa liberada">
                                <i class="ri-lock-unlock-line"></i> Administrativo
                            </a>
                        @else
                            <div class="picker-admin-area {{ $abrirAdministrativo ? 'is-aberto' : '' }}" data-administrativo>
                                <a href="{{ route('administrativo.index') }}" class="picker-admin" data-administrativo-abrir title="Pede a senha do administrativo">
                                    <i class="ri-lock-2-line"></i> Administrativo
                                </a>
                                <form method="POST" action="{{ route('administrativo.entrar') }}" class="picker-admin-senha">
                                    @csrf
                                    <input type="hidden" name="ir" value="administrativo">
                                    <input type="text" name="usuario_administrativo" value="Administrativo SGD" autocomplete="username" hidden readonly tabindex="-1">
                                    <input type="password" name="senha" placeholder="Senha do administrativo" aria-label="Senha do administrativo" autocomplete="current-password" maxlength="200" required>
                                    <button type="submit" title="Entrar"><i class="ri-arrow-right-line"></i></button>
                                </form>
                                @error('senha')<small class="picker-admin-erro">{{ $message }}</small>@enderror
                                @unless($administrativo->definida())<small class="picker-admin-erro">A senha ainda não foi definida no servidor.</small>@endunless
                            </div>
                        @endif
                    @else
                        <span aria-hidden="true"></span>
                    @endif

                    <span>{{ $clientes->count() }} {{ $clientes->count() === 1 ? 'base disponível' : 'bases disponíveis' }}</span>
                </footer>
            </section>
        </div>
    </main>

    @include('auth._seletor-estilo')

    @if(auth()->user()?->isMaster())
        <script>
            // Administrativo (rodape): o clique troca o link pelo campo da senha; Esc volta ao link
            document.querySelectorAll('[data-administrativo]').forEach(function (area) {
                var campo = area.querySelector('input[name=senha]');
                area.querySelector('[data-administrativo-abrir]').addEventListener('click', function (evento) {
                    evento.preventDefault();
                    area.classList.add('is-aberto');
                    campo.focus();
                });
                campo.addEventListener('keydown', function (evento) {
                    if (evento.key === 'Escape') { area.classList.remove('is-aberto'); }
                });
                if (area.classList.contains('is-aberto')) { campo.focus(); }
            });
        </script>
    @endif
@endsection
