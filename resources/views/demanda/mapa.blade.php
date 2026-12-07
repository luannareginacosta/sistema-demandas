@extends('layouts.template')

@section('title', 'Mapa das Demandas')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">
<style>
    #mapa-demandas{height:72vh;min-height:560px;border-radius:0 0 12px 12px}.map-kpi{font-size:13px}.map-dot{width:18px;height:18px;border:3px solid #fff;border-radius:50%;box-shadow:0 1px 5px #333}.leaflet-popup-content{min-width:280px}.map-popup-title{font-weight:700;font-size:15px;margin-bottom:6px}.map-popup-row{font-size:13px;margin-bottom:4px}.map-popup-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}.map-filter-grid{display:grid;grid-template-columns:minmax(220px,2fr) repeat(2,minmax(150px,1fr)) auto;gap:12px;align-items:end}.map-tool-button{width:34px;height:34px;border:0;background:#fff;color:#333;display:flex;align-items:center;justify-content:center;font-size:18px;cursor:pointer}.map-tool-button:hover{background:#f4f4f4}.map-tool-button+ .map-tool-button{border-top:1px solid #ccc}.map-user-location{width:18px;height:18px;border-radius:50%;background:#4285f4;border:3px solid #fff;box-shadow:0 0 0 2px #4285f4,0 2px 8px #333}.map-fullscreen{position:fixed!important;inset:0!important;width:100vw!important;height:100vh!important;min-height:100vh!important;z-index:99999!important;border-radius:0!important}.leaflet-control-layers{font-size:13px}@media(max-width:991px){.map-filter-grid{grid-template-columns:1fr 1fr}}@media(max-width:575px){.map-filter-grid{grid-template-columns:1fr}#mapa-demandas{min-height:500px;height:68vh}}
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
    const mapElement = document.getElementById('mapa-demandas');
    const map = L.map(mapElement).setView([-5.743, -39.627], 13);
    const camadasBase = {
        'Mapa (ruas)': L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:20,attribution:'© OpenStreetMap'}),
        'Satélite': L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',{maxZoom:20,attribution:'Imagens © Esri'}),
        'Híbrido': L.layerGroup([
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',{maxZoom:20,attribution:'Imagens © Esri'}),
            L.tileLayer('https://{s}.basemaps.cartocdn.com/light_only_labels/{z}/{x}/{y}{r}.png',{maxZoom:20,attribution:'© CARTO'})
        ]),
        'Terreno': L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png',{maxZoom:17,attribution:'© OpenTopoMap'})
    };
    camadasBase['Mapa (ruas)'].addTo(map);
    L.control.layers(camadasBase, null, {position:'topright', collapsed:false}).addTo(map);
    const cluster = L.markerClusterGroup({showCoverageOnHover:false,maxClusterRadius:45}).addTo(map);
    const itens = demandas.map(d => {
        const cor = cores[d.status] || '#2563eb';
        const icon = L.divIcon({className:'',html:`<div class="map-dot" style="background:${cor}"></div>`,iconSize:[18,18],iconAnchor:[9,9]});
        const marker = L.marker([Number(d.latitude),Number(d.longitude)],{icon}).bindPopup(`<div class="map-popup-title">${escapeHtml(d.titulo || 'Demanda')}</div><div class="map-popup-row"><b>Protocolo:</b> ${escapeHtml(d.protocolo || '—')}</div><div class="map-popup-row"><b>Status:</b> ${escapeHtml(d.status || '—')}</div><div class="map-popup-row"><b>Setor:</b> ${escapeHtml(d.setor || '—')}</div><div class="map-popup-row"><b>Endereço:</b> ${escapeHtml(d.endereco || '—')}</div><div class="map-popup-actions"><a class="btn btn-primary btn-sm text-white" href="${d.url}">Abrir demanda</a><a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=${d.latitude},${d.longitude}">Google Maps</a><a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=${d.latitude},${d.longitude}">Street View</a><a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=${d.latitude},${d.longitude}">Como chegar</a></div>`);
        return {marker,d,busca:`${d.titulo||''} ${d.protocolo||''} ${d.endereco||''}`.toLowerCase()};
    });
    function escapeHtml(v){const e=document.createElement('div');e.textContent=String(v);return e.innerHTML}
    let marcadoresVisiveis = [];
    function filtrar(){const busca=document.getElementById('filtro-busca').value.toLowerCase().trim(),status=document.getElementById('filtro-status').value,setor=document.getElementById('filtro-setor').value;cluster.clearLayers();const visiveis=itens.filter(i=>(!busca||i.busca.includes(busca))&&(!status||i.d.status===status)&&(!setor||i.d.setor===setor));marcadoresVisiveis=visiveis.map(i=>i.marker);cluster.addLayers(marcadoresVisiveis);document.getElementById('total-visivel').textContent=visiveis.length;if(visiveis.length)map.fitBounds(cluster.getBounds(),{padding:[30,30],maxZoom:17})}
    const ferramentas = L.control({position:'topleft'});
    ferramentas.onAdd=()=>{const box=L.DomUtil.create('div','leaflet-bar');box.innerHTML='<button type="button" class="map-tool-button" data-action="localizar" title="Minha localização"><i class="ri-focus-3-line"></i></button><button type="button" class="map-tool-button" data-action="centralizar" title="Mostrar todas as demandas"><i class="ri-fullscreen-line"></i></button><button type="button" class="map-tool-button" data-action="tela-cheia" title="Tela cheia"><i class="ri-expand-diagonal-line"></i></button>';L.DomEvent.disableClickPropagation(box);box.addEventListener('click',event=>{const button=event.target.closest('button');if(!button)return;if(button.dataset.action==='localizar')map.locate({setView:true,maxZoom:17,enableHighAccuracy:true});if(button.dataset.action==='centralizar'&&marcadoresVisiveis.length){const grupo=L.featureGroup(marcadoresVisiveis);map.fitBounds(grupo.getBounds(),{padding:[30,30],maxZoom:17})}if(button.dataset.action==='tela-cheia'){mapElement.classList.toggle('map-fullscreen');document.body.style.overflow=mapElement.classList.contains('map-fullscreen')?'hidden':'';setTimeout(()=>map.invalidateSize(),100)}});return box};
    ferramentas.addTo(map);
    let marcadorUsuario;
    map.on('locationfound',event=>{if(marcadorUsuario)map.removeLayer(marcadorUsuario);const icon=L.divIcon({className:'',html:'<div class="map-user-location"></div>',iconSize:[18,18],iconAnchor:[9,9]});marcadorUsuario=L.marker(event.latlng,{icon}).addTo(map).bindPopup('Você está aqui').openPopup()});
    map.on('locationerror',()=>alert('Não foi possível obter sua localização. Verifique a permissão do navegador.'));
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&mapElement.classList.contains('map-fullscreen')){mapElement.classList.remove('map-fullscreen');document.body.style.overflow='';setTimeout(()=>map.invalidateSize(),100)}});
    ['filtro-busca','filtro-status','filtro-setor'].forEach(id=>document.getElementById(id).addEventListener(id==='filtro-busca'?'input':'change',filtrar));
    document.getElementById('limpar-filtros').onclick=()=>{document.getElementById('filtro-busca').value='';document.getElementById('filtro-status').value='';document.getElementById('filtro-setor').value='';filtrar()};
    filtrar();
});
</script>
@endpush
