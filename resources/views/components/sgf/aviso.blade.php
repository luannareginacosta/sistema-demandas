{{-- <x-sgf.aviso cor="amarelo" icone="ri-alert-line">texto</x-sgf.aviso>  cor: azul, verde, amarelo, laranja, vermelho --}}
@props(['cor' => 'azul', 'icone' => null])
@php($icone = $icone ?? ['verde' => 'ri-checkbox-circle-line', 'amarelo' => 'ri-error-warning-line', 'laranja' => 'ri-error-warning-line', 'vermelho' => 'ri-close-circle-line'][$cor] ?? 'ri-information-line')
<div {{ $attributes->merge(['class' => 'sgf-aviso sgf-tom-' . $cor]) }}>
    <i class="{{ $icone }}"></i>
    <div class="flex-grow-1">{{ $slot }}</div>
</div>
