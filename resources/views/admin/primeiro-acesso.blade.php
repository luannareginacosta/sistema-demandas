@extends('layouts.template')

@section('title', 'Implantar município')

@section('content')
@php
    $usuariosIniciais = old('usuarios', [
        ['name' => '', 'email' => '', 'password' => '', 'permissao' => 'admin'],
    ]);
@endphp
<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <div>
            <h3 class="mb-1">Implantar novo município</h3>
            <p class="text-secondary mb-0">Cadastre o município e libere os usuários iniciais em uma única etapa.</p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Confira os campos informados:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('primeiro-acesso.store') }}" id="implantacao-form">
        @csrf

        <div class="card bg-white rounded-10 border-0 mb-4">
            <div class="card-body p-4">
                <h5 class="mb-3"><i class="ri-government-line me-2 text-primary"></i>Município</h5>
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label" for="municipio_nome">Nome do município</label>
                        <input class="form-control" id="municipio_nome" name="municipio_nome" value="{{ old('municipio_nome') }}" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="municipio_codigo">Código interno</label>
                        <input class="form-control" id="municipio_codigo" name="municipio_codigo" value="{{ old('municipio_codigo') }}" placeholder="ex: sgd-pacatuba" required>
                        <small class="text-secondary">Use letras, números, traço ou sublinhado.</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="card bg-white rounded-10 border-0 mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="mb-1"><i class="ri-user-add-line me-2 text-primary"></i>Usuários iniciais</h5>
                        <small class="text-secondary">Se o e-mail já existir, o usuário apenas receberá acesso ao novo município.</small>
                    </div>
                    <button class="btn btn-outline-primary" type="button" id="adicionar-usuario">+ Adicionar usuário</button>
                </div>

                <div id="usuarios-container" class="d-grid gap-3"></div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="form-check">
                <input type="hidden" name="acessar_agora" value="0">
                <input class="form-check-input" type="checkbox" name="acessar_agora" value="1" id="acessar_agora" checked>
                <label class="form-check-label" for="acessar_agora">Acessar o novo município após salvar</label>
            </div>
            <button class="btn btn-primary text-white px-4" type="submit">
                <i class="ri-save-line me-1"></i> Criar município e liberar usuários
            </button>
        </div>
    </form>
</div>

<template id="usuario-template">
    <div class="usuario-row border rounded-3 p-3 position-relative">
        <button type="button" class="btn btn-sm btn-outline-danger position-absolute top-0 end-0 mt-2 me-2 remover-usuario" aria-label="Remover">×</button>
        <div class="row g-3 pe-4">
            <div class="col-lg-3"><label class="form-label">Nome</label><input class="form-control campo-nome" required></div>
            <div class="col-lg-3"><label class="form-label">E-mail</label><input type="email" class="form-control campo-email" required></div>
            <div class="col-lg-3"><label class="form-label">Senha inicial</label><input type="password" class="form-control campo-password" minlength="8"><small class="text-secondary">Opcional se o e-mail já existir.</small></div>
            <div class="col-lg-3"><label class="form-label">Permissão</label><select class="form-select campo-permissao"><option value="usuario">Usuário</option><option value="admin">Administrador</option></select></div>
        </div>
    </div>
</template>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('usuarios-container');
    const template = document.getElementById('usuario-template');
    const antigos = {{ Illuminate\Support\Js::from($usuariosIniciais) }};

    function reindexar() {
        container.querySelectorAll('.usuario-row').forEach((row, index) => {
            row.querySelector('.campo-nome').name = `usuarios[${index}][name]`;
            row.querySelector('.campo-email').name = `usuarios[${index}][email]`;
            row.querySelector('.campo-password').name = `usuarios[${index}][password]`;
            row.querySelector('.campo-permissao').name = `usuarios[${index}][permissao]`;
        });
    }

    function adicionar(dados = {}) {
        const row = template.content.firstElementChild.cloneNode(true);
        row.querySelector('.campo-nome').value = dados.name || '';
        row.querySelector('.campo-email').value = dados.email || '';
        row.querySelector('.campo-permissao').value = dados.permissao || 'usuario';
        row.querySelector('.remover-usuario').addEventListener('click', () => {
            if (container.children.length > 1) { row.remove(); reindexar(); }
        });
        container.appendChild(row);
        reindexar();
    }

    antigos.forEach(adicionar);
    document.getElementById('adicionar-usuario').addEventListener('click', () => adicionar());
});
</script>
@endpush
@endsection
