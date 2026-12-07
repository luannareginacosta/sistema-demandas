{{-- Cabecalho padrao de toda tela.
     <x-sgf.cabecalho titulo="Faturas" subtitulo="..." icone="ri-file-list-3-line" :caminho="['Faturas' => null]">
         (acoes: botoes)
     </x-sgf.cabecalho>
     :inicio="false" tira o "Inicio" do sistema do caminho (telas do administrativo, que ficam fora do sistema). --}}
@props(['titulo', 'subtitulo' => null, 'icone' => null, 'caminho' => null, 'inicio' => true])
<div {{ $attributes->merge(['class' => 'sgf-cabecalho']) }}>
    <div class="sgf-cabecalho-titulo">
        @if($icone)
            <span class="sgf-cabecalho-icone"><i class="{{ $icone }}"></i></span>
        @endif
        <div class="min-w-0">
            <h1>{{ $titulo }}</h1>
            @if($subtitulo)<p>{{ $subtitulo }}</p>@endif
        </div>
    </div>
    <div class="sgf-cabecalho-acoes">
        {{ $slot }}
        @if(is_array($caminho))
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    @if($inicio)
                        <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="ri-home-8-line me-1"></i>Início</a></li>
                    @endif
                    @foreach($caminho as $nome => $url)
                        @if($url)
                            <li class="breadcrumb-item"><a href="{{ $url }}">{{ $nome }}</a></li>
                        @else
                            <li class="breadcrumb-item active" aria-current="page">{{ $nome }}</li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
    </div>
</div>
