@extends('layouts.template')

@section('title', 'Mapa das Demandas')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">
<style>
    #mapa-demandas{height:72vh;min-height:560px;border-radius:0 0 12px 12px}.map-kpi{font-size:13px}.map-dot{width:18px;height:18px;border:3px solid #fff;border-radius:50%;box-shadow:0 1px 5px #333}.leaflet-popup-content{min-width:260px}.map-popup-title{font-weight:700;font-size:15px;margin-bottom:6px}.map-popup-row{font-size:13px;margin-bottom:4px}.map-popup-actions{display:flex;gap:8px;margin-top:10px}.map-filter-grid{display:grid;grid-template-columns:minmax(220px,2fr) repeat(2,minmax(150px,1fr)) auto;gap:12px;align-items:end}@media(max-width:991px){.map-filter-grid{grid-template-columns:1fr 1fr}}@media(max-width:575px){.map-filter-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4 mt-1">
        <div><h3 class="mb-1"><i class="ri-map-pin-2-line text-primary me-2"></i>Mapa das Demandas</h3><p class="text-secondary mb-0">{{ session('cliente_nome') }} — cada ponto representa o endereço de uma demanda.</p></div>
        @if(auth()->user()?->isAdmin() || auth()->user()?->isMaster())
            <form method="POST" action="{{ route('demanda.geocodificar-pendentes') }}">@csrf<button class="btn btn-primary text-white" type="submit" @disabled(!$googleConfigurado || $pendentes === 0)><i class="ri-map-pin-add-line me-1"></i>Localizar próximos 10</button></form>
        @endif
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @unless($googleConfigurado)<div class="alert alert-warning"><strong>Geocodificação indisponível:</strong> configure <code>GOOGLE_MAPS_KEY</code> no <code>.env</code> para transformar os endereços em pontos.</div>@endunless

    <div class="card bg-white border-0 shadow-sm rounded-10 overflow-hidden">
        <div class="p-3 border-bottom">
            <div class="map-filter-grid">
                <div><label class="form-label">Buscar</label><input type="search" id="filtro-busca" class="form-control" placeholder="Título, protocolo ou endereço"></div>
                <div><label class="form-label">Status</label><select id="filtro-status" class="form-select"><option value="">Todos</option>@foreach($status as $item)<option value="{{ $item }}">{{ ucfirst($item) }}</option>@endforeach</select></div>
                <div><label class="form-label">Setor</label><select id="filtro-setor" class="form-select"><option value="">Todos</option>@foreach($setores as $setor)<option value="{{ $setor }}">{{ $setor }}</option>@endforeach</select></div>
                <button type="button" id="limpar-filtros" class="btn btn-outline-secondary">Limpar</button>
            </div>
            <div class="d-flex gap-3 mt-3 text-secondary map-kpi"><span><strong id="total-visivel">{{ $demandas->count() }}</strong> visíveis</span><span><strong>{{ $demandas->count() }}</strong> mapeadas</span><span><strong>{{ $pendentes }}</strong> aguardando localização</span></div>
        </div>
        <div id="mapa-demandas"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const demandas = {{ Illuminate\Support\Js::from($demandas) }};
    const cores = {pendente:'#f59e0b',iniciada:'#0ea5e9',encaminhado:'#6366f1',standby:'#64748b',concluido:'#16a34a'};
    const map = L.map('mapa-demandas').setView([-5.743, -39.627], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:20,attribution:'© OpenStreetMap'}).addTo(map);
    const cluster = L.markerClusterGroup({showCoverageOnHover:false,maxClusterRadius:45}).addTo(map);
    const itens = demandas.map(d => {
        const cor = cores[d.status] || '#2563eb';
        const icon = L.divIcon({className:'',html:`<div class="map-dot" style="background:${cor}"></div>`,iconSize:[18,18],iconAnchor:[9,9]});
        const marker = L.marker([Number(d.latitude),Number(d.longitude)],{icon}).bindPopup(`<div class="map-popup-title">${escapeHtml(d.titulo || 'Demanda')}</div><div class="map-popup-row"><b>Protocolo:</b> ${escapeHtml(d.protocolo || '—')}</div><div class="map-popup-row"><b>Status:</b> ${escapeHtml(d.status || '—')}</div><div class="map-popup-row"><b>Setor:</b> ${escapeHtml(d.setor || '—')}</div><div class="map-popup-row"><b>Endereço:</b> ${escapeHtml(d.endereco || '—')}</div><div class="map-popup-actions"><a class="btn btn-primary btn-sm text-white" href="${d.url}">Abrir demanda</a><a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=${d.latitude},${d.longitude}">Google Maps</a></div>`);
        return {marker,d,busca:`${d.titulo||''} ${d.protocolo||''} ${d.endereco||''}`.toLowerCase()};
    });
    function escapeHtml(v){const e=document.createElement('div');e.textContent=String(v);return e.innerHTML}
    function filtrar(){const busca=document.getElementById('filtro-busca').value.toLowerCase().trim(),status=document.getElementById('filtro-status').value,setor=document.getElementById('filtro-setor').value;cluster.clearLayers();const visiveis=itens.filter(i=>(!busca||i.busca.includes(busca))&&(!status||i.d.status===status)&&(!setor||i.d.setor===setor));cluster.addLayers(visiveis.map(i=>i.marker));document.getElementById('total-visivel').textContent=visiveis.length;if(visiveis.length)map.fitBounds(cluster.getBounds(),{padding:[30,30],maxZoom:17})}
    ['filtro-busca','filtro-status','filtro-setor'].forEach(id=>document.getElementById(id).addEventListener(id==='filtro-busca'?'input':'change',filtrar));
    document.getElementById('limpar-filtros').onclick=()=>{document.getElementById('filtro-busca').value='';document.getElementById('filtro-status').value='';document.getElementById('filtro-setor').value='';filtrar()};
    filtrar();
});
</script>
@endpush
