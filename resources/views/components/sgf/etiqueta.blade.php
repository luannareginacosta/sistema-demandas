@props(['cor' => 'cinza', 'icone' => null])
<span {{ $attributes->merge(['class' => 'sgf-etiqueta sgf-tom-' . $cor]) }}>@if($icone)<i class="{{ $icone }}"></i>@endif{{ $slot }}</span>
