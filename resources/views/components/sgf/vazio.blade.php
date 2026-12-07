@props(['titulo' => 'Nada encontrado', 'icone' => 'ri-inbox-line'])
<div {{ $attributes->merge(['class' => 'sgf-vazio']) }}>
    <i class="{{ $icone }}"></i>
    <strong>{{ $titulo }}</strong>
    {{ $slot }}
</div>
