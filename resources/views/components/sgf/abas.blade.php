{{-- Abas para trocar de visao.  :itens="[['rotulo'=>'Resumo','url'=>..., 'icone'=>'ri-...', 'ativo'=>true, 'num'=>3], ...]" --}}
@props(['itens' => []])
<nav {{ $attributes->merge(['class' => 'sgf-abas']) }}>
    @foreach($itens as $item)
        <a href="{{ $item['url'] }}" class="{{ !empty($item['ativo']) ? 'ativo' : '' }}">
            @if(!empty($item['icone']))<i class="{{ $item['icone'] }}"></i>@endif
            {{ $item['rotulo'] }}
            @if(isset($item['num']) && $item['num'] !== null)<span class="sgf-abas-num">{{ $item['num'] }}</span>@endif
        </a>
    @endforeach
</nav>
