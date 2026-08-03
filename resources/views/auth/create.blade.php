@extends('layouts.auththeme')

@section('content')
<div class="container-fluid">
    <div class="main-content d-flex flex-column p-0">
        <div class="m-lg-auto my-auto w-930 py-4">
            <div class="card bg-white border rounded-10 border-white py-100 px-130">
                <div class="p-md-5 p-4 p-lg-0">
                    <div class="text-center mb-4">
                        <h3 class="fs-26 fw-medium" style="margin-bottom: 6px;">Criar conta</h3>
                        <p class="fs-16 text-secondary lh-1-8">
                            Já possui conta?
                            <a href="{{ route('login') }}" class="text-primary text-decoration-none">Entrar</a>
                        </p>
                    </div>

                    {{-- Alertas de validação/sucesso --}}
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if (session('success'))
                        <div class="alert alert-success mb-3">{{ session('success') }}</div>
                    @endif

                    @php
                        $isCid = request('cit') ? true : false; // ?cit=1 marca o checkbox
                        $tipoDefault = $isCid ? 'C' : 'S';
                        $tipo = old('VTipoUser', $tipoDefault);
                    @endphp

                    <form action="{{ route('register.store') }}" method="POST" novalidate>
                        @csrf

                        {{-- <<< Checkbox Sou Cidadão >>> --}}
                        <div class="mb-20">
                            <div class="form-check form-switch">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    role="switch"
                                    id="is_cidadao"
                                    {{ $tipo === 'C' ? 'checked' : '' }}
                                >
                                <label class="form-check-label fs-16" for="is_cidadao">
                                    Sou Cidadão (Portal do Cidadão)
                                </label>
                            </div>
                            {{-- Campo efetivo enviado ao backend --}}
                            <input type="hidden" name="VTipoUser" id="VTipoUser" value="{{ $tipo }}">
                            @error('VTipoUser')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="mb-20">
                            <label class="label fs-16 mb-2" for="name">Nome</label>
                            <div class="form-floating">
                                <input
                                    type="text"
                                    class="form-control @error('name') is-invalid @enderror"
                                    id="name"
                                    name="name"
                                    value="{{ old('name') }}"
                                    placeholder="Digite seu nome *"
                                    required
                                    autocomplete="name"
                                >
                                <label for="name">Digite seu nome *</label>
                            </div>
                            @error('name')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="mb-20">
                            <label class="label fs-16 mb-2" for="email">E-mail</label>
                            <div class="form-floating">
                                <input
                                    type="email"
                                    class="form-control @error('email') is-invalid @enderror"
                                    id="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    placeholder="Digite seu e-mail *"
                                    required
                                    autocomplete="email"
                                >
                                <label for="email">Digite seu e-mail *</label>
                            </div>
                            @error('email')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="mb-20">
                            <label class="label fs-16 mb-2" for="password">Senha</label>
                            <div class="form-group" id="password-show-hide">
                                <div class="password-wrapper position-relative password-container">
                                    <input
                                        type="password"
                                        class="form-control text-secondary password @error('password') is-invalid @enderror"
                                        id="password"
                                        name="password"
                                        placeholder="Digite sua senha *"
                                        required
                                        autocomplete="new-password"
                                    >
                                    <i style="color:#A9A9C8; font-size:22px; right:15px;"
                                       class="ri-eye-off-line password-toggle-icon translate-middle-y top-50 position-absolute cursor text-secondary"
                                       aria-hidden="true"></i>
                                </div>
                            </div>
                            @error('password')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="mb-20">
                            <label class="label fs-16 mb-2" for="password_confirmation">Confirme a senha</label>
                            <div class="form-floating">
                                <input
                                    type="password"
                                    class="form-control"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    placeholder="Confirme sua senha *"
                                    required
                                    autocomplete="new-password"
                                >
                                <label for="password_confirmation">Confirme sua senha *</label>
                            </div>
                        </div>

                        <div class="mb-20">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="terms" required>
                                <label class="form-check-label fs-16" for="terms">
                                    Eu aceito os <a href="#" class="text-decoration-none text-primary">Termos e condições</a>
                                </label>
                            </div>
                        </div>

                        <div class="mb-4">
                            <button type="submit" class="btn btn-primary fw-normal text-white w-100" style="padding-top:18px; padding-bottom:18px;">
                                Criar conta
                            </button>
                        </div>

                        {{-- Social (dummy) --}}
                        <div class="position-relative text-center z-1 mb-12">
                            <span class="fs-16 bg-white px-4 text-secondary card d-inline-block border-0">ou entre com</span>
                            <span class="d-block border-bottom border-2 position-absolute w-100 z-n1" style="top:13px;"></span>
                        </div>

                        <ul class="p-0 mb-0 list-unstyled d-flex justify-content-center" style="gap:10px;">
                            <li><a href="#" class="d-inline-block rounded-circle text-decoration-none text-center text-white transition-y fs-16" style="width:30px;height:30px;line-height:30px;background-color:#3a559f;"><i class="ri-facebook-fill"></i></a></li>
                            <li><a href="#" class="d-inline-block rounded-circle text-decoration-none text-center text-white transition-y fs-16" style="width:30px;height:30px;line-height:30px;background-color:#0f1419;"><i class="ri-twitter-x-line"></i></a></li>
                            <li><a href="#" class="d-inline-block rounded-circle text-decoration-none text-center text-white transition-y fs-16" style="width:30px;height:30px;line-height:30px;background-color:#e02f2f;"><i class="ri-google-fill"></i></a></li>
                            <li><a href="#" class="d-inline-block rounded-circle text-decoration-none text-center text-white transition-y fs-16" style="width:30px;height:30px;line-height:30px;background-color:#007ab9;"><i class="ri-linkedin-fill"></i></a></li>
                        </ul>
                    </form> 
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
  const chk = document.getElementById('is_cidadao');
  const hid = document.getElementById('VTipoUser');
  if (!chk || !hid) return;
  const sync = () => { hid.value = chk.checked ? 'C' : 'S'; };
  chk.addEventListener('change', sync);
  sync(); // garante valor correto no load
})();
</script>
@endsection
