{{-- Favicon: logo do município selecionado; antes de escolher, o do município cadastrado --}}
@php
    $favicon = asset('assets/images/favicon.png');
    try {
        $disco = \Illuminate\Support\Facades\Storage::disk('public');
        $logoBase = session('cliente_logo');
        if ($logoBase && $disco->exists($logoBase)) {
            $favicon = asset('storage/' . $logoBase);
        } else {
            $munFav = \App\Models\Municipio::first();
            if ($munFav && $munFav->foto && $disco->exists($munFav->foto)) {
                $favicon = asset('storage/' . $munFav->foto);
            }
        }
    } catch (\Throwable $e) {}
@endphp
<link rel="icon" href="{{ $favicon }}">
<link rel="apple-touch-icon" href="{{ $favicon }}">
