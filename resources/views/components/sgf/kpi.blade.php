{{-- Card de numero. cor: azul, verde, laranja, vermelho, amarelo, roxo, ciano, cinza
     <x-sgf.kpi rotulo="Total" valor="80" unidade="kWh" dica="..." icone="ri-flashlight-line" cor="azul" href="..." /> --}}
@props(['rotulo', 'valor' => null, 'unidade' => null, 'dica' => null, 'icone' => 'ri-bar-chart-2-line', 'cor' => 'azul', 'href' => null, 'ajuda' => null])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'sgf-kpi']) }}>
    <div class="min-w-0">
        <div class="sgf-kpi-rotulo">{{ $rotulo }}@if($ajuda)<span class="sgf-ajuda" data-bs-toggle="tooltip" title="{{ $ajuda }}">?</span>@endif</div>
        <div class="sgf-kpi-valor sgf-num">
            @if($valor === null || $valor === '')
                <span class="sgf-sem-dado fs-16">sem dado</span>
            @else
                {{ $valor }}@if($unidade)<small>{{ $unidade }}</small>@endif
            @endif
        </div>
        @if($dica)<div class="sgf-kpi-dica">{!! $dica !!}</div>@endif
        {{ $slot }}
    </div>
    <span class="sgf-kpi-icone sgf-tom-{{ $cor }}"><i class="{{ $icone }}"></i></span>
</{{ $tag }}>
