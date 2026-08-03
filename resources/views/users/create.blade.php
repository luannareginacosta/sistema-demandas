@extends('layouts.template')
@section('content')
@php
    $isEdit = isset($user);
    $title  = $isEdit ? 'Editar Usuário' : 'Novo Usuário';
    $action = $isEdit ? route('users.update', $user) : route('users.store');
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
                    <a href="{{ route('users.index') }}" class="text-decoration-none">Usuários</a>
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
                <h3 class="mb-20">Dados do Usuário</h3>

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

                <form action="{{ $action }}" method="POST" enctype="multipart/form-data" novalidate>
                    @csrf
                    @if($method !== 'POST')
                        @method($method)
                    @endif

                    <div class="row">

                        {{-- Tipo de usuário --}}
                        <div class="col-lg-12">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2 d-block">Tipo de Usuário</label>
                                @php
                                    $tipo = old('VTipoUser', $user->VTipoUser ?? 'S'); // 'C', 'S' ou 'A'
                                @endphp
                                <div class="btn-group w-100" role="group">
                                    <button type="button"
                                            class="btn {{ $tipo === 'S' ? 'btn-primary text-white' : 'btn-outline-primary' }}"
                                            id="btn-servidor">
                                        <i class="ri-shield-user-line me-1"></i> Servidor (S)
                                    </button>
                                    <button type="button"
                                            class="btn {{ $tipo === 'C' ? 'btn-success text-white' : 'btn-outline-success' }}"
                                            id="btn-cidadao">
                                        <i class="ri-user-heart-line me-1"></i> Cidadão (C)
                                    </button>
                                    <button type="button"
                                            class="btn {{ $tipo === 'A' ? 'btn-dark text-white' : 'btn-outline-dark' }}"
                                            id="btn-admin">
                                        <i class="ri-vip-crown-2-line me-1"></i> Administrador (A)
                                    </button>
                                </div>
                                <input type="hidden" name="VTipoUser" id="VTipoUser" value="{{ $tipo }}">
                                @error('VTipoUser') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>

                        {{-- Nome --}}
                        <div class="col-lg-6">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2" for="name">Nome</label>
                                <div class="form-floating">
                                    <input type="text"
                                           class="form-control @error('name') is-invalid @enderror"
                                           id="name"
                                           name="name"
                                           value="{{ old('name', $user->name ?? '') }}"
                                           placeholder="Digite o nome *"
                                           required>
                                    <label for="name">Digite o nome *</label>
                                </div>
                                @error('name') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>

                        {{-- E-mail --}}
                        <div class="col-lg-6">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2" for="email">E-mail</label>
                                <div class="form-floating">
                                    <input type="email"
                                           class="form-control @error('email') is-invalid @enderror"
                                           id="email"
                                           name="email"
                                           value="{{ old('email', $user->email ?? '') }}"
                                           placeholder="Digite o e-mail *"
                                           required
                                           autocomplete="email">
                                    <label for="email">Digite o e-mail *</label>
                                </div>
                                @error('email') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>

                        {{-- Data de Nascimento --}}
                        <div class="col-lg-4">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2" for="data_nascimento">Data de Nascimento</label>
                                <input type="date"
                                       class="form-control @error('data_nascimento') is-invalid @enderror"
                                       id="data_nascimento"
                                       name="data_nascimento"
                                       value="{{ old('data_nascimento', $user->data_nascimento ?? '') }}">
                                @error('data_nascimento') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>

                        {{-- CPF --}}
                        <div class="col-lg-4">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2" for="cpf">CPF</label>
                                <input type="text"
                                       class="form-control @error('cpf') is-invalid @enderror"
                                       id="cpf"
                                       name="cpf"
                                       value="{{ old('cpf', $user->cpf ?? '') }}"
                                       placeholder="000.000.000-00">
                                @error('cpf') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>

                        {{-- Cargo --}}
                        <div class="col-lg-4">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2" for="cargo">Cargo</label>
                                <input type="text"
                                       class="form-control @error('cargo') is-invalid @enderror"
                                       id="cargo"
                                       name="cargo"
                                       value="{{ old('cargo', $user->cargo ?? '') }}"
                                       placeholder="Ex.: Coordenador(a), Assistente...">
                                @error('cargo') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>

                        {{-- Setor --}}
                        <div class="col-lg-6">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2" for="setor_id">Setor</label>
                                <select
                                    id="setor_id"
                                    name="setor_id"
                                    class="form-select @error('setor_id') is-invalid @enderror">
                                    <option value="">— Selecione —</option>
                                    @foreach($setores as $s)
                                        <option value="{{ $s->id }}"
                                            {{ (string)old('setor_id', $user->setor_id ?? '') === (string)$s->id ? 'selected' : '' }}>
                                            {{ $s->nome }}{{ $s->sigla ? ' — '.$s->sigla : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('setor_id') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>

                        {{-- Senha --}}
                        <div class="col-lg-6">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2" for="password">
                                    Senha {{ $isEdit ? '(opcional)' : '*' }}
                                </label>
                                <div class="form-floating">
                                    <input type="password"
                                           class="form-control @error('password') is-invalid @enderror"
                                           id="password"
                                           name="password"
                                           placeholder="{{ $isEdit ? 'Deixe em branco para manter' : 'Senha *' }}"
                                           {{ $isEdit ? '' : 'required' }}>
                                    <label for="password">
                                        {{ $isEdit ? 'Deixe em branco para manter' : 'Senha *' }}
                                    </label>
                                </div>
                                @error('password') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>

                        {{-- Confirmar senha --}}
                        <div class="col-lg-6">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2" for="password_confirmation">
                                    Confirmar senha {{ $isEdit ? '(opcional)' : '*' }}
                                </label>
                                <div class="form-floating">
                                    <input type="password"
                                           class="form-control"
                                           id="password_confirmation"
                                           name="password_confirmation"
                                           placeholder="{{ $isEdit ? 'Deixe em branco se não for trocar' : 'Confirmar senha *' }}"
                                           {{ $isEdit ? '' : 'required' }}>
                                    <label for="password_confirmation">
                                        {{ $isEdit ? 'Deixe em branco se não for trocar' : 'Confirmar senha *' }}
                                    </label>
                                </div>
                            </div>
                        </div>

                        {{-- Foto --}}
                        <div class="col-lg-12">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2" for="photo">Foto do usuário</label>
                                <input type="file"
                                       class="form-control @error('photo') is-invalid @enderror"
                                       id="photo"
                                       name="photo"
                                       accept="image/*">
                                @error('photo') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>

                            @if($isEdit && !empty($user->photo))
                                <div class="mb-3">
                                    <span class="d-block mb-1 text-secondary">Foto atual:</span>
                                    <img src="{{ Storage::url($user->photo) }}"
                                         alt="Foto do usuário"
                                         style="max-width: 140px; height: auto; border-radius: 8px;">
                                </div>
                            @endif
                        </div>

                        {{-- Botões --}}
                        <div class="col-lg-12">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary fw-normal text-white">
                                    {{ $isEdit ? 'Atualizar' : 'Salvar' }}
                                </button>
                                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                            </div>
                        </div>
                    </div>
                </form> 
            </div>
        </div>

        {{-- Coluna lateral --}}
        <div class="col-lg-4">
            <div class="card bg-white p-20 rounded-10 border border-white mb-4">
                <h3 class="mb-20">{{ $isEdit ? 'Atenção' : 'Dicas' }}</h3>
                <p class="fs-16 lh-1-8 mb-0">
                    • {{ $isEdit ? 'Deixe a senha em branco caso não deseje alterá-la.' : 'A senha deve ter no mínimo 6 caracteres.' }}<br>
                    • O e-mail precisa ser único no sistema.<br>
                    • Selecione corretamente o setor do servidor — ele controla os acessos no sistema.<br>
                    • Tipos: <b>Cidadão (C)</b>, <b>Servidor (S)</b> e <b>Administrador (A)</b>.<br>
                </p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const btnServ = document.getElementById('btn-servidor');
    const btnCid  = document.getElementById('btn-cidadao');
    const btnAdm  = document.getElementById('btn-admin');
    const tipo    = document.getElementById('VTipoUser');

    function setTipo(v){
        tipo.value = v;

        // reset
        btnServ.classList.remove('btn-primary','text-white'); btnServ.classList.add('btn-outline-primary');
        btnCid.classList.remove('btn-success','text-white');  btnCid.classList.add('btn-outline-success');
        btnAdm.classList.remove('btn-dark','text-white');     btnAdm.classList.add('btn-outline-dark');

        if(v === 'S'){ btnServ.classList.add('btn-primary','text-white'); btnServ.classList.remove('btn-outline-primary'); }
        if(v === 'C'){ btnCid.classList.add('btn-success','text-white');  btnCid.classList.remove('btn-outline-success'); }
        if(v === 'A'){ btnAdm.classList.add('btn-dark','text-white');     btnAdm.classList.remove('btn-outline-dark'); }
    }

    if (btnServ && btnCid && btnAdm && tipo) {
        btnServ.addEventListener('click', () => setTipo('S'));
        btnCid.addEventListener('click',  () => setTipo('C'));
        btnAdm.addEventListener('click',  () => setTipo('A'));
        // Garantir estado inicial coerente
        setTipo(tipo.value || 'S');
    }
</script>
@endpush
@endsection
