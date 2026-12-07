{{-- Card de secao.
     <x-sgf.card titulo="Lista" icone="ri-list-check" subtitulo="..." :corpo="false">
         <x-slot:acoes>...</x-slot:acoes>
         conteudo
         <x-slot:rodape>...</x-slot:rodape>
     </x-sgf.card>
     corpo=false: o conteudo vai sem padding (para tabela encostar na borda). --}}
@props(['titulo' => null, 'subtitulo' => null, 'icone' => null, 'corpo' => true])
<div {{ $attributes->merge(['class' => 'sgf-card']) }}>
    @if($titulo || isset($acoes))
        <div class="sgf-card-topo">
            <div class="min-w-0">
                @if($titulo)<h2>@if($icone)<i class="{{ $icone }}"></i>@endif{{ $titulo }}</h2>@endif
                @if($subtitulo)<p>{!! $subtitulo !!}</p>@endif
            </div>
            @isset($acoes)<div class="d-flex flex-wrap gap-2 align-items-center">{{ $acoes }}</div>@endisset
        </div>
    @endif
    @if($corpo)
        <div class="sgf-card-corpo">{{ $slot }}</div>
    @else
        {{ $slot }}
    @endif
    @isset($rodape)<div class="sgf-card-rodape">{{ $rodape }}</div>@endisset
</div>
