{{-- Area administrativa bloqueada: pede a senha do administrativo (nao e a senha do login).
     Abre em /administrativo e tambem quando alguem vai direto a uma pagina da area (bases,
     Central de Atualizacoes, Cobrancas): depois da senha certa, volta para onde ia. --}}
@extends('layouts.administrativo')

@section('title', 'Administrativo')

@section('content')
    <section class="base-picker__content adm-senha-pagina">
        <div class="base-picker__intro">
            <span class="eyebrow">Área restrita</span>
            <h1>Administrativo</h1>
            <p>Bases dos municípios, Central de Atualizações e Cobranças. Digite a senha do administrativo: não é a senha do login.</p>
        </div>

        @if(!$instalado)
            <div class="picker-aviso picker-aviso--amarelo">Falta rodar no banco o <code>database/sql/2026-11-26-administrativo.sql</code>.</div>
        @elseif(!$definida)
            <div class="picker-aviso picker-aviso--amarelo">A senha do administrativo ainda não foi definida. Quem tem acesso ao servidor define com <code>php artisan sgd:senha-administrativo</code>.</div>
        @endif

        <form method="POST" action="{{ route('administrativo.entrar') }}">
            @csrf
            <input type="text" name="usuario_administrativo" value="Administrativo SGD" autocomplete="username" hidden readonly tabindex="-1">
            <div class="picker-campo">
                <label for="senha">Senha do administrativo</label>
                <input type="password" id="senha" name="senha" autocomplete="current-password" maxlength="200" required autofocus @disabled(!$definida)>
                @error('senha')<p class="picker-erro">{{ $message }}</p>@enderror
            </div>
            <div>
                <button type="submit" class="picker-botao" @disabled(!$definida)>Entrar</button>
                <a href="{{ route('municipio.escolher') }}" class="picker-voltar"><i class="ri-arrow-left-line"></i> Voltar para as bases</a>
            </div>
        </form>

        <footer class="base-picker__footer">
            <span><i class="ri-shield-keyhole-line"></i> Fica liberado por 30 minutos sem uso</span>
            <span>Sair do sistema também bloqueia</span>
        </footer>
    </section>
@endsection
