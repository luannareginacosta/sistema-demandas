@extends('layouts.template')

@section('content')
@php
    $isEdit = isset($user);
    $title = $isEdit ? 'Editar Usuário' : 'Novo Usuário';
    $action = $isEdit ? route('users.update', $user) : route('users.store');
    $vinculosAtuais = collect(old('clientes', $isEdit ? $user->clientes->pluck('id')->all() : [session('cliente_id')]))->map(fn($id) => (string) $id);
    $permBase = old('permissao', $isEdit ? ($user->clientes->firstWhere('id', session('cliente_id'))?->pivot?->permissao ?? 'usuario') : 'usuario');
    $tipo = old('VTipoUser', $user->VTipoUser ?? 'S');
@endphp

<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0 fw-bold">{{ $title }}</h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb align-items-center mb-0 lh-1">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Usuários</a></li>
                <li class="breadcrumb-item active"><span class="text-secondary">{{ $isEdit ? 'Editar' : 'Criar' }}</span></li>
            </ol>
        </nav>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>Confira os campos:</strong>
            <ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ $action }}" method="POST" enctype="multipart/form-data" id="userForm">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card bg-white p-20 rounded-10 border border-white shadow-sm h-100">
                    <h3 class="mb-20 fs-18 fw-bold text-primary"><i class="ri-shield-keyhole-line me-2"></i>Configuração de Acesso</h3>

                    <div class="mb-4">
                        <label class="label fs-16 mb-2 text-dark fw-bold">Municípios liberados *</label>
                        <div class="d-flex align-items-center gap-2 mb-3 p-2 bg-light border rounded-10">
                            <select id="municipio_selector" class="form-select border-0 bg-transparent shadow-none fs-14">
                                <option value="">Selecione um município...</option>
                                @foreach($clientes as $cliente)
                                    <option value="{{ $cliente->id }}" data-nome="{{ $cliente->nome }}">{{ $cliente->nome }}</option>
                                @endforeach
                            </select>
                            <button type="button" id="btn-add-municipio" class="btn btn-link text-primary p-0 me-2"><i class="ri-add-circle-fill fs-32"></i></button>
                        </div>

                        <div id="municipios-container" class="d-flex flex-wrap align-items-center gap-2 border p-3 rounded-10" style="min-height:58px;">
                            @foreach($clientes->whereIn('id', $vinculosAtuais) as $cliente)
                                <div class="badge-tag d-flex align-items-center bg-white border rounded-pill px-3 py-1 shadow-sm" data-id="{{ $cliente->id }}">
                                    <input type="hidden" name="clientes[]" value="{{ $cliente->id }}">
                                    <span class="fs-14 text-dark me-2">{{ $cliente->nome }}</span>
                                    @if(auth()->user()->isMaster())
                                        <button type="button" class="btn-remove border-0 bg-transparent text-danger p-0"><i class="ri-close-circle-fill fs-18"></i></button>
                                    @endif
                                </div>
                            @endforeach
                            <span class="text-muted fs-14 {{ $vinculosAtuais->isNotEmpty() ? 'd-none' : '' }}" id="msg-nenhum">Nenhum município selecionado</span>
                        </div>
                        @unless(auth()->user()->isMaster())
                            <small class="text-secondary d-block mt-2">Administradores municipais só podem liberar acesso ao município atual.</small>
                        @endunless
                    </div>

                    <div class="mb-4">
                        <label class="label fs-16 mb-2 text-dark fw-bold">Nível de permissão *</label>
                        <select name="permissao" id="permissao_select" class="form-select" required>
                            <option value="usuario" @selected($permBase === 'usuario')>Usuário operacional</option>
                            <option value="admin" @selected($permBase === 'admin')>Administrador</option>
                        </select>
                    </div>

                    <div>
                        <label class="label fs-16 mb-2 d-block text-dark fw-bold">Tipo de perfil</label>
                        <div class="btn-group w-100 shadow-sm" role="group">
                            <button type="button" class="btn {{ $tipo === 'S' ? 'btn-primary text-white' : 'btn-outline-primary' }}" id="btn-servidor">Servidor</button>
                            <button type="button" class="btn {{ $tipo === 'A' ? 'btn-danger text-white' : 'btn-outline-danger' }}" id="btn-admin">Admin</button>
                            <button type="button" class="btn {{ $tipo === 'C' ? 'btn-success text-white' : 'btn-outline-success' }}" id="btn-cidadao">Cidadão</button>
                        </div>
                        <input type="hidden" name="VTipoUser" id="VTipoUser" value="{{ $tipo }}">
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card bg-white p-20 rounded-10 border border-white shadow-sm h-100">
                    <h3 class="mb-20 fs-18 fw-bold text-primary"><i class="ri-user-settings-line me-2"></i>Identificação</h3>
                    <div class="row">
                        <div class="col-12 mb-3"><label class="label fs-16 mb-2">Nome completo *</label><input type="text" name="name" class="form-control" value="{{ old('name', $user->name ?? '') }}" required></div>
                        <div class="col-12 mb-3"><label class="label fs-16 mb-2">E-mail de login *</label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email ?? '') }}" required></div>
                        <div class="col-md-6 mb-3"><label class="label fs-16 mb-2">CPF</label><input type="text" name="cpf" class="form-control" value="{{ old('cpf', $user->cpf ?? '') }}" placeholder="000.000.000-00"></div>
                        <div class="col-md-6 mb-3"><label class="label fs-16 mb-2">Cargo</label><input type="text" name="cargo" class="form-control" value="{{ old('cargo', $user->cargo ?? '') }}"></div>
                        <div class="col-md-6 mb-3"><label class="label fs-16 mb-2">Data de nascimento</label><input type="date" name="data_nascimento" class="form-control" value="{{ old('data_nascimento', isset($user) && $user->data_nascimento ? $user->data_nascimento->format('Y-m-d') : '') }}"></div>
                        <div class="col-md-6 mb-3"><label class="label fs-16 mb-2">Setor</label><select name="setor_id" class="form-select"><option value="">Selecione...</option>@foreach($setores as $setor)<option value="{{ $setor->id }}" @selected((string) old('setor_id', $user->setor_id ?? '') === (string) $setor->id)>{{ $setor->nome }}</option>@endforeach</select></div>
                        <div class="col-md-6 mb-3"><label class="label fs-16 mb-2">Senha {{ $isEdit ? '(vazio para manter)' : '*' }}</label><input type="password" name="password" class="form-control" {{ $isEdit ? '' : 'required' }}></div>
                        <div class="col-md-6 mb-3"><label class="label fs-16 mb-2">Confirmar senha</label><input type="password" name="password_confirmation" class="form-control" {{ $isEdit ? '' : 'required' }}></div>

                        <div class="col-12 mt-2">
                            <label class="label fs-16 mb-2">Foto / Avatar</label>
                            <div class="d-flex align-items-center gap-3 p-3 border rounded-10 bg-light">
                                <img id="preview-foto" src="{{ ($isEdit && $user->photo) ? Storage::url($user->photo) : asset('assets/images/admin.png') }}" style="width:70px;height:70px;object-fit:cover;border-radius:50%;border:2px solid #fff;">
                                <div class="flex-grow-1"><input type="file" name="photo" id="input-foto" class="form-control form-control-sm" accept="image/*"><small class="text-muted">JPG, PNG ou WEBP. Máximo 5 MB.</small></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 text-end mb-5">
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary px-4 me-2">Cancelar</a>
                <button type="submit" class="btn btn-primary px-5 fw-bold text-white"><i class="ri-save-line me-1"></i>{{ $isEdit ? 'Atualizar Usuário' : 'Salvar Usuário' }}</button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const inputTipo = document.getElementById('VTipoUser');
    const selectPerm = document.getElementById('permissao_select');
    const botoes = {S: document.getElementById('btn-servidor'), A: document.getElementById('btn-admin'), C: document.getElementById('btn-cidadao')};
    function setTipo(tipo) {
        inputTipo.value = tipo;
        botoes.S.className = tipo === 'S' ? 'btn btn-primary text-white' : 'btn btn-outline-primary';
        botoes.A.className = tipo === 'A' ? 'btn btn-danger text-white' : 'btn btn-outline-danger';
        botoes.C.className = tipo === 'C' ? 'btn btn-success text-white' : 'btn btn-outline-success';
    }
    botoes.S.onclick = () => { setTipo('S'); selectPerm.value = 'usuario'; };
    botoes.A.onclick = () => { setTipo('A'); selectPerm.value = 'admin'; };
    botoes.C.onclick = () => { setTipo('C'); selectPerm.value = 'usuario'; };
    selectPerm.onchange = () => setTipo(selectPerm.value === 'admin' ? 'A' : (inputTipo.value === 'C' ? 'C' : 'S'));

    document.getElementById('input-foto').onchange = event => {
        const file = event.target.files[0];
        if (file) document.getElementById('preview-foto').src = URL.createObjectURL(file);
    };

    const selector = document.getElementById('municipio_selector');
    const container = document.getElementById('municipios-container');
    document.getElementById('btn-add-municipio').onclick = () => {
        const option = selector.options[selector.selectedIndex];
        if (!option.value || container.querySelector(`[data-id="${option.value}"]`)) return;
        document.getElementById('msg-nenhum')?.classList.add('d-none');
        container.insertAdjacentHTML('beforeend', `<div class="badge-tag d-flex align-items-center bg-white border rounded-pill px-3 py-1 shadow-sm" data-id="${option.value}"><input type="hidden" name="clientes[]" value="${option.value}"><span class="fs-14 text-dark me-2">${option.dataset.nome}</span><button type="button" class="btn-remove border-0 bg-transparent text-danger p-0"><i class="ri-close-circle-fill fs-18"></i></button></div>`);
        selector.value = '';
    };
    container.addEventListener('click', event => {
        const remove = event.target.closest('.btn-remove');
        if (remove) remove.closest('.badge-tag').remove();
    });
});
</script>
@endpush
@endsection
