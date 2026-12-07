{{-- Topo da tela de escolher o municipio: logo, usuario e Sair. --}}
            <header class="base-picker__topbar">
                <a href="{{ $logoLink ?? '#' }}" class="brand brand-sgd" aria-label="SGDemandas">
                    <img src="{{ asset('assets/images/logo-icon.png') }}" alt="">
                    <span>SGD-<b>Demandas</b></span>
                </a>

                <div class="user-actions">
                    <div class="user-summary">
                        <span class="user-summary__avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="user-summary__text">
                            <strong>{{ auth()->user()->name }}</strong>
                            <small>{{ auth()->user()->email }}</small>
                        </span>
                    </div>

                    <a href="{{ route('logout') }}" class="logout-link"
                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                       title="Sair do sistema">
                        <i class="ri-logout-box-r-line"></i>
                        <span>Sair</span>
                    </a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
                </div>
            </header>
