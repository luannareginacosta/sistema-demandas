@extends('layouts.auththeme')
@section('content')

<div class="container-fluid min-vh-100 d-flex justify-content-center align-items-center bg-light">
  <div class="card bg-white shadow-sm border-0 rounded-4 p-4" style="max-width:420px;width:100%;">
    
    {{-- Cabeçalho com logo --}}
    <div class="text-center mb-3">
      <h4 class="fw-semibold mb-1" id="login-title">Acesse o Sistema</h4>
      <p class="text-secondary mb-3">
        Não tem uma conta?
        <a href="{{ route('register.create') }}" id="link-cadastrar" class="text-primary text-decoration-none">Cadastre-se</a>
      </p>
    </div>

    {{-- Seletor de perfil --}}
    @php $startCidadao = request('cid') ? true : false; @endphp
    <div class="d-flex gap-2 mb-3">
      <button type="button" class="btn flex-fill {{ $startCidadao ? 'btn-outline-primary' : 'btn-primary text-white' }}" id="btn-login-servidor">
        <i class="ri-shield-user-line me-1"></i> Servidor
      </button>
      <button type="button" class="btn flex-fill {{ $startCidadao ? 'btn-success text-white' : 'btn-outline-success' }}" id="btn-login-cidadao">
        <i class="ri-user-heart-line me-1"></i> Cidadão
      </button>
    </div>

    {{-- Formulário --}}
    <form method="POST" action="{{ route('login.store') }}" id="form-login" novalidate>
      @csrf
      <input type="hidden" name="login_cidadao" id="login_cidadao" value="{{ $startCidadao ? 1 : 0 }}">

      @if ($errors->any())
        <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
      @endif

      {{-- Código do Município --}}
      <div class="mb-3">
        <label class="form-label">Código do Município</label>
        <input type="text" class="form-control @error('codigo_municipio') is-invalid @enderror"
          id="codigo_municipio" name="codigo_municipio"
          value="{{ old('codigo_municipio') }}" placeholder="Ex: ICO123" required>
        @error('codigo_municipio') <small class="text-danger">{{ $message }}</small> @enderror
      </div>

      {{-- Email --}}
      <div class="mb-3">
        <label class="form-label">E-mail</label>
        <input type="email" class="form-control @error('email') is-invalid @enderror"
          id="email" name="email" value="{{ old('email') }}" placeholder="Digite seu e-mail" required>
        @error('email') <small class="text-danger">{{ $message }}</small> @enderror
      </div>

      {{-- Senha --}}
      <div class="mb-3">
        <label class="form-label">Senha</label>
        <div class="position-relative">
          <input type="password" class="form-control @error('password') is-invalid @enderror"
            id="password" name="password" placeholder="Digite sua senha" required>
          <i class="ri-eye-off-line position-absolute top-50 end-0 translate-middle-y me-3 text-muted cursor-pointer" id="togglePassword"></i>
        </div>
        @error('password') <small class="text-danger">{{ $message }}</small> @enderror
      </div>

      {{-- Lembrar-me / Esqueceu --}}
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
          <label class="form-check-label">Lembrar-me</label>
        </div>
        <a href="#" class="text-primary small">Esqueceu a senha?</a>
      </div>

      {{-- Botão principal --}}
      <button type="submit" class="btn btn-primary w-100 text-white py-2 fw-semibold mb-2">
        Entrar
      </button>
    </form>

    {{-- Rodapé CMG --}}
    <div class="text-center mt-3 pt-2 border-top">
      <p class="fw-semibold mb-1 text-dark">CMG — Acessoria e tecnologia</p>
      
    </div>

  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const btnServ = document.getElementById('btn-login-servidor');
  const btnCid  = document.getElementById('btn-login-cidadao');
  const hidCid  = document.getElementById('login_cidadao');
  const title   = document.getElementById('login-title');
  const linkCad = document.getElementById('link-cadastrar');

  function setServidor(){
    hidCid.value = '0';
    btnServ.classList.add('btn-primary','text-white');
    btnServ.classList.remove('btn-outline-primary');
    btnCid.classList.add('btn-outline-success');
    btnCid.classList.remove('btn-success','text-white');
    title.textContent = 'Acesse o Sistema';
    linkCad.setAttribute('href', '{{ route('register.create') }}');
  }

  function setCidadao(){
    hidCid.value = '1';
    btnCid.classList.add('btn-success','text-white');
    btnCid.classList.remove('btn-outline-success');
    btnServ.classList.add('btn-outline-primary');
    btnServ.classList.remove('btn-primary','text-white');
    title.textContent = 'Portal do Cidadão — Login';
    linkCad.setAttribute('href', '{{ route('register.create', ['cit'=>1]) }}');
  }

  btnServ?.addEventListener('click', setServidor);
  btnCid?.addEventListener('click', setCidadao);

  const togglePass = document.getElementById('togglePassword');
  const passInput = document.getElementById('password');
  togglePass?.addEventListener('click', () => {
    const type = passInput.type === 'password' ? 'text' : 'password';
    passInput.type = type;
    togglePass.classList.toggle('ri-eye-off-line');
    togglePass.classList.toggle('ri-eye-line');
  });

  @if(request('cid')) setCidadao(); @else setServidor(); @endif
});
</script>

@endsection
