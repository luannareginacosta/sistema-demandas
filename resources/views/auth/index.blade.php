{{-- Tela de login (mesmo modelo do SGF, nas cores do SGDemandas) --}}
@extends('layouts.auththeme')

@section('content')
    <style>
        /* Fundo Moderno */
        body {
            background-color: #f4f7fa;
            font-family: 'Inter', sans-serif;
        }

        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        /* Card com profundidade suave */
        .auth-card {
            border: none;
            border-radius: 24px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.04);
            max-width: 460px;
            width: 100%;
            background: #ffffff;
            overflow: hidden;
        }

        /* Seletor de Perfil (Pills Modernas) */
        .nav-pills-custom {
            background: #f1f5f9;
            border-radius: 14px;
            padding: 4px;
            display: flex;
            gap: 2px;
        }
        .nav-pills-custom .nav-link {
            border: none;
            background: transparent;
            border-radius: 11px;
            color: #64748b;
            font-weight: 600;
            font-size: 14px;
            padding: 10px;
            transition: all 0.25s ease;
            flex: 1;
        }
        .nav-pills-custom .nav-link.active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.06);
        }

        /* Inputs Elegantes */
        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .form-control {
            border-radius: 12px;
            padding: 13px 16px;
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            font-size: 15px;
            transition: all 0.2s;
        }
        .form-control:focus {
            background-color: #fff;
            border-color: #15803d;
            box-shadow: 0 0 0 4px rgba(21, 128, 61, 0.10);
            outline: none;
        }

        /* Botão Principal */
        .btn-modern {
            border: none;
            border-radius: 14px;
            padding: 16px;
            font-size: 15px;
            font-weight: 700;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #fff !important;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-modern-primary {
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
            box-shadow: 0 10px 20px rgba(21, 128, 61, 0.22);
        }
        .btn-modern-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            box-shadow: 0 10px 20px rgba(217, 119, 6, 0.2);
        }
        .sgd-verde { color: #15803d !important; }
        .sgd-laranja { color: #d97706 !important; }
        .link-sgd { color: #15803d; font-weight: 700; text-decoration: none; }
        .link-sgd:hover { color: #14532d; }

        .btn-modern:hover {
            transform: translateY(-2px);
            filter: brightness(1.05);
        }

        .text-muted-custom { color: #94a3b8; }
        .fs-12 { font-size: 12px; }
        .fs-14 { font-size: 14px; }
        .cursor-pointer { cursor: pointer; }
    </style>

    <div class="auth-container">
        <div class="card auth-card shadow-lg">
            <div class="card-body p-4 p-md-5">

                {{-- Header --}}
                <div class="text-center mb-5">
                    <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
                        <img src="{{ asset('assets/images/logo-icon.png') }}" alt="SGDemandas" style="height: 42px; width: auto;">
                        <h1 class="h4 mb-0 fw-bold text-dark" style="letter-spacing: -0.5px;">
                            SGD-<span id="logo-accent" class="sgd-verde">Demandas</span>
                        </h1>
                    </div>
                    <p class="text-muted-custom fs-14" id="login-subtitle">Sistema de Gestão de Demandas</p>
                </div>

                {{-- Seletor de Perfil --}}
                <div class="nav nav-pills-custom mb-4" role="tablist">
                    <button class="nav-link active" id="btn-servidor" type="button">
                        <i class="ri-shield-user-line me-1"></i> Servidor
                    </button>
                    <button class="nav-link" id="btn-empresa" type="button">
                        <i class="ri-user-heart-line me-1"></i> Cidadão
                    </button>
                </div>

                {{-- Formulário --}}
                <form method="POST" action="{{ route('login.store') }}" id="form-login">
                    @csrf
                    <input type="hidden" name="login_cidadao" id="login_tipo" value="0">

                    @if ($errors->any())
                        <div class="alert alert-danger border-0 py-2 fs-14 mb-4 rounded-3 text-center">
                            <i class="ri-error-warning-line me-1"></i> {{ $errors->first() }}
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label">E-mail de Acesso</label>
                        <input type="email" class="form-control" name="email"
                               placeholder="usuario@dominio.com" value="{{ old('email') }}" required autofocus>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-end mb-2">
                            <label class="form-label mb-0">Senha</label>
                            <a href="#" class="fs-12 link-sgd">Esqueceu a senha?</a>
                        </div>
                        <div class="position-relative">
                            <input type="password" class="form-control pe-5" id="password" name="password"
                                   placeholder="Digite sua senha" required>
                            <i class="ri-eye-off-line position-absolute top-50 end-0 translate-middle-y me-3 text-muted cursor-pointer fs-18"
                               id="togglePassword"></i>
                        </div>
                    </div>

                    <div class="mb-4 d-flex align-items-center justify-content-between">
                        <div class="form-check m-0">
                            <input class="form-check-input cursor-pointer shadow-none" type="checkbox" id="remember" name="remember">
                            <label class="form-check-label fs-14 text-muted cursor-pointer" for="remember">Manter conectado</label>
                        </div>
                    </div>

                    <button type="submit" id="btn-submit" class="btn btn-modern btn-modern-primary w-100 border-0">
                        <span>Acessar o Sistema</span>
                        <i class="ri-arrow-right-line"></i>
                    </button>

                    <p class="text-center fs-14 text-muted mt-4 mb-0">
                        Não tem uma conta?
                        <a href="{{ route('register.create') }}" id="link-cadastrar" class="link-sgd">Cadastre-se</a>
                    </p>

                    <div class="mt-4 text-center">
                        <p class="fs-12 text-muted-custom mb-0">
                            Tecnologia por <span class="fw-bold text-dark">CMG Tecnologia</span>
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btnServ = document.getElementById('btn-servidor');
            const btnEmp = document.getElementById('btn-empresa');
            const hidTipo = document.getElementById('login_tipo');
            const subtitle = document.getElementById('login-subtitle');
            const btnSubmit = document.getElementById('btn-submit');
            const logoAccent = document.getElementById('logo-accent');
            const togglePass = document.getElementById('togglePassword');
            const passInput = document.getElementById('password');
            const linkCad = document.getElementById('link-cadastrar');

            function updateUI(tipo) {
                if(tipo === 'servidor') {
                    hidTipo.value = '0';
                    btnServ.classList.add('active');
                    btnEmp.classList.remove('active');
                    subtitle.textContent = 'Sistema de Gestão de Demandas';
                    linkCad?.setAttribute('href', @json(route('register.create')));
                    btnSubmit.classList.remove('btn-modern-warning');
                    btnSubmit.classList.add('btn-modern-primary');
                    logoAccent.classList.remove('sgd-laranja');
                    logoAccent.classList.add('sgd-verde');
                } else {
                    hidTipo.value = '1';
                    btnEmp.classList.add('active');
                    btnServ.classList.remove('active');
                    subtitle.textContent = 'Portal do Cidadão';
                    linkCad?.setAttribute('href', @json(route('register.create', ['cit' => 1])));
                    btnSubmit.classList.remove('btn-modern-primary');
                    btnSubmit.classList.add('btn-modern-warning');
                    logoAccent.classList.remove('sgd-verde');
                    logoAccent.classList.add('sgd-laranja');
                }
            }

            btnServ.addEventListener('click', () => updateUI('servidor'));
            btnEmp.addEventListener('click', () => updateUI('empresa'));
            @if(request('cid')) updateUI('empresa'); @endif

            togglePass?.addEventListener('click', () => {
                const isPassword = passInput.type === 'password';
                passInput.type = isPassword ? 'text' : 'password';
                togglePass.classList.toggle('ri-eye-off-line');
                togglePass.classList.toggle('ri-eye-line');
            });
        });
    </script>
@endsection
