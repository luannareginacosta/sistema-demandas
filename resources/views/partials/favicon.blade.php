{{-- Favicon: logo do municipio selecionado; sem municipio escolhido (login, escolher), o icone do SGD --}}
@php
    $favicon = asset('assets/images/sgd-favicon.png');
    $faviconApple = asset('assets/images/sgd-favicon-180.png');
    try {
        $logoBase = session('cliente_logo');
        if ($logoBase && \Illuminate\Support\Facades\Storage::disk('public')->exists($logoBase)) {
            $favicon = $faviconApple = asset('storage/' . $logoBase);
        }
    } catch (\Throwable $e) {}
@endphp
<link rel="icon" href="{{ $favicon }}">
<link rel="apple-touch-icon" href="{{ $faviconApple }}">
