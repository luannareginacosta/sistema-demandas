@extends('layouts.template')
@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>#mapa-localizacao-demanda{height:390px;border-radius:10px}.leaflet-container{font-family:inherit}.location-status{min-height:22px}.address-search-wrap{position:relative}.address-suggestions{position:absolute;z-index:1100;top:100%;left:0;right:0;background:#fff;border:1px solid #dee2e6;border-top:0;border-radius:0 0 10px 10px;box-shadow:0 10px 25px rgba(15,23,42,.14);max-height:280px;overflow-y:auto}.address-suggestion{display:block;width:100%;border:0;border-bottom:1px solid #f1f5f9;background:#fff;padding:11px 14px;text-align:left;font-size:14px}.address-suggestion:hover,.address-suggestion:focus{background:#eff6ff;color:#1d4ed8}.coordinate-field{font-family:ui-monospace,SFMono-Regular,Menlo,monospace}</style>
@endpush
@section('content')
@php
    use Illuminate\Support\Carbon;

    $isEdit = isset($demanda);
    $title  = $isEdit ? 'Editar Demanda' : 'Nova Demanda';
    $action = $isEdit ? route('demanda.update', $demanda) : route('demanda.store');
    $method = $isEdit ? 'PUT' : 'POST';

    $isCidadao = auth()->check() && (auth()->user()->VTipoUser === 'C');

    // hoje (Y-m-d)
    $hoje = Carbon::today()->format('Y-m-d');

    // Ajuste dos valores de data para inputs (se cidadão, força hoje)
    $dataInicioValue = $isCidadao
        ? $hoje
        : old(
            'data_inicio',
            ($isEdit && !empty($demanda->data_inicio))
                ? Carbon::parse($demanda->data_inicio)->format('Y-m-d')
                : ''
        );

    $dataFimValue = old(
        'data_fim',
        ($isEdit && !empty($demanda->data_fim))
            ? Carbon::parse($demanda->data_fim)->format('Y-m-d')
            : ''
    );

    // Checklist (apenas para servidor)
    if (!$isCidadao) {
        if (old('checklist') !== null) {
            $itensChecklist  = old('checklist', []);
            $feitosChecklist = old('checklist_done', []);
        } else {
            $itensChecklist  = $isEdit ? ($demanda->checklists?->pluck('item')->all() ?? []) : [];
            $feitosChecklist = $isEdit ? ($demanda->checklists?->pluck('feito')->all() ?? []) : [];
        }
    } else {
        $itensChecklist = $feitosChecklist = [];
    }

    // Valores antigos para pré-seleção
    $oldSetorId  = old('setor_id', $demanda->setor_id ?? '');
    $oldRespId   = old('responsavel_id', $demanda->responsavel_id ?? '');
    $oldSecretId = old('secretaria_id')
        ?? (isset($setores)
            ? optional(collect($setores)->firstWhere('id', $oldSetorId))->secretaria_id
            : null);

    // Tipo atual (para marcar o select de tipo)
    $vtipoAtual = old('vtipo', $demanda->vtipo ?? ($vtipo ?? 'I'));
@endphp

<div class="main-content-container overflow-hidden">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <h3 class="mb-0">{{ $title }}</h3>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb align-items-center mb-0 lh-1">
        <li class="breadcrumb-item">
          <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
            <span class="text-body fs-14 hover">Dashboard</span>
          </a>
        </li>
        <li class="breadcrumb-item">
          <a href="{{ route('demanda.index') }}" class="text-decoration-none">
            {{ auth()->user()->VTipoUser === 'C' ? 'Minhas Demandas' : 'Demandas' }}
          </a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">
          <span class="text-secondary">{{ $isEdit ? 'Editar' : 'Criar' }}</span>
        </li>
      </ol>
    </nav>
  </div>

  @if ($errors->any())
    <div class="alert alert-danger mb-3">
      <ul class="mb-0">
        @foreach ($errors->all() as $e)
          <li>{{ $e }}</li>
        @endforeach
      </ul>
    </div>
  @endif
  @if (session('success'))
    <div class="alert alert-success mb-3">{{ session('success') }}</div>
  @endif

  <div class="card bg-white p-20 rounded-10 border border-white mb-4">
    <form action="{{ $action }}" method="POST" enctype="multipart/form-data" novalidate>
      @csrf
      @if($method !== 'POST') @method($method) @endif

      {{-- ======== CAMPOS OCULTOS/DEFAULTS PARA CIDADÃO ======== --}}
      @if($isCidadao)
        {{-- Tipo sempre Externa --}}
        <input type="hidden" name="vtipo" value="E">
        {{-- Data início hoje --}}
        <input type="hidden" name="data_inicio" value="{{ $dataInicioValue }}">
      @endif

      <div class="row">
        {{-- TÍTULO --}}
        <div class="col-lg-8 mb-3">
          <label class="form-label">Título *</label>
          <input type="text" class="form-control" name="titulo" required
                 value="{{ old('titulo', $demanda->titulo ?? '') }}">
        </div>

        {{-- PROTOCOLO (readonly, gerado automático no backend) --}}
        <div class="col-lg-4 mb-3">
          <label class="form-label">Protocolo</label>
          <input type="text" class="form-control bg-light" name="protocolo"
                 value="{{ old('protocolo', $demanda->protocolo ?? '') }}" readonly>
        </div>

        {{-- TIPO (Servidor pode escolher; Cidadão não vê) --}}
        @unless($isCidadao)
        <div class="col-lg-4 mb-3">
          <label class="form-label">Tipo</label>
          <select name="vtipo" id="vtipo" class="form-select">
            <option value="I" @selected($vtipoAtual === 'I')>Interna</option>
            <option value="E" @selected($vtipoAtual === 'E')>Externa</option>
          </select>
        </div>
        @endunless

        {{-- ===== SECRETARIA ===== --}}
        <div class="col-lg-4 mb-1">
          <label class="form-label">Secretaria</label>
          <select id="secretaria_id" name="secretaria_id" class="form-select">
            <option value="">Selecione...</option>
            @foreach(($secretarias ?? []) as $sec)
              <option value="{{ $sec->id }}"
                @selected((string)$oldSecretId === (string)$sec->id)>
                {{ $sec->nome }} @if($sec->sigla) — {{ $sec->sigla }} @endif
              </option>
            @endforeach
          </select>
          @unless($isCidadao)
            <small class="d-inline-block mt-1">
              <a href="{{ route('secretaria.create') }}" class="text-primary text-decoration-underline">
                Cadastre aqui
              </a>
            </small>
          @endunless
        </div>

        {{-- SETOR (filtra por secretaria) --}}
        <div class="col-lg-4 mb-1">
          <label class="form-label">Setor</label>
          <select id="setor_id" name="setor_id" class="form-select">
            <option value="">Selecione...</option>
            @foreach($setores as $s)
              <option value="{{ $s->id }}"
                data-sec="{{ $s->secretaria_id ?? '' }}"
                @selected(old('setor_id', $demanda->setor_id ?? '') == $s->id)>
                {{ $s->nome }} @if(!empty($s->sigla)) — {{ $s->sigla }} @endif
              </option>
            @endforeach
          </select>
          @unless($isCidadao)
            <small class="d-inline-block mt-1">
              <a href="{{ route('setor.create') }}" class="text-primary text-decoration-underline">
                Cadastre aqui
              </a>
            </small>
          @endunless
        </div>

        {{-- RESPONSÁVEL (lista todos os usuários) --}}
        @unless($isCidadao)
        <div class="col-lg-4 mb-1">
          <label class="form-label">Responsável</label>
          <select id="responsavel_id" name="responsavel_id" class="form-select">
            <option value="">Selecione...</option>
            @foreach(($usuarios ?? []) as $u)
              <option value="{{ $u->id }}"
                @selected(old('responsavel_id', $demanda->responsavel_id ?? '') == $u->id)>
                {{ $u->name }} @if(!empty($u->setor_nome)) @endif
              </option>
            @endforeach
          </select>
          <small class="d-inline-block mt-1">
            <a href="{{ route('users.create') }}" class="text-primary text-decoration-underline">
              Cadastre aqui
            </a>
          </small>
        </div>
        @endunless

        {{-- SOLICITANTE (preenchido via JS com base em vtípo) --}}
        @unless($isCidadao)
        <div class="col-lg-4 mb-1">
          <label class="form-label">
            Solicitante
            <small class="text-muted">(muda conforme o tipo)</small>
          </label>
          <select name="solicitante_id" id="solicitante_id" class="form-select">
            <option value="">Selecione...</option>
            {{-- As opções serão inseridas via JS --}}
          </select>

          {{-- Link de cadastro: faz sentido para solicitantes externos --}}
          <small class="d-inline-block mt-1" id="link-cadastrar-solicitante" style="display:none;">
            <a href="{{ route('solicitante.create') }}" class="text-primary text-decoration-underline">
              Cadastre aqui
            </a>
          </small>
        </div>
        @endunless

        {{-- CATEGORIA --}}
        <div class="col-lg-6 mb-3">
          <label class="form-label">Categoria</label>
          <select name="categoria_id" id="categoria_id" class="form-select">
            <option value="">Selecione...</option>
            @foreach($categorias ?? [] as $c)
              <option value="{{ $c->id }}"
                @selected(old('categoria_id', $demanda->categoria_id ?? '') == $c->id)>
                {{ $c->descricao }}
              </option>
            @endforeach
          </select>
          @unless($isCidadao)
            <small class="d-inline-block mt-1">
              <a href="{{ route('categoria.create') }}" class="text-primary text-decoration-underline">
                Cadastre aqui
              </a>
            </small>
          @endunless
        </div>

        {{-- ENDEREÇO --}}
        <div class="col-lg-8 mb-3 address-search-wrap">
          <label class="form-label">Endereço</label>
          <div class="input-group">
          <input type="text" class="form-control" id="endereco" name="endereco"
                 value="{{ old('endereco', $demanda->endereco ?? '') }}"
                 placeholder="Rua, nº, bairro, cidade...">
          <button class="btn btn-outline-primary" type="button" id="buscar-endereco"><i class="ri-search-line me-1"></i>Localizar</button>
          </div>
          <div id="sugestoes-endereco" class="address-suggestions d-none"></div>
          <small class="text-secondary">Digite pelo menos 3 caracteres e selecione uma das opções.</small>
        </div>
        <div class="col-lg-2 mb-3">
          <label class="form-label">Latitude</label>
          <input type="number" step="any" class="form-control coordinate-field" id="latitude" name="latitude" value="{{ old('latitude', $demanda->latitude ?? '') }}" placeholder="-5.0000000">
        </div>
        <div class="col-lg-2 mb-3">
          <label class="form-label">Longitude</label>
          <input type="number" step="any" class="form-control coordinate-field" id="longitude" name="longitude" value="{{ old('longitude', $demanda->longitude ?? '') }}" placeholder="-39.0000000">
        </div>

        <div class="col-12 mb-4">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <div><label class="form-label mb-0 fw-semibold">Localização no mapa</label><small class="text-secondary d-block">Pesquise o endereço ou clique no mapa. Arraste o marcador para ajustar.</small></div>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="usar-minha-localizacao"><i class="ri-focus-3-line me-1"></i>Minha localização</button>
          </div>
          <div id="mapa-localizacao-demanda"></div>
          <div id="location-status" class="location-status small text-secondary mt-2"></div>
        </div>

        {{-- DATAS / QTD. DIAS (somente servidor) --}}
        @unless($isCidadao)
        <div class="col-lg-4 mb-3">
          <label class="form-label">Data início</label>
          <input type="date" class="form-control" id="data_inicio" name="data_inicio"
                 value="{{ $dataInicioValue }}">
        </div>
        <div class="col-lg-4 mb-3">
          <label class="form-label">Duração do atendimento em dias</label>
          <input type="number" class="form-control" id="qtde_dias" name="qtde_dias" min="0"
                 value="{{ old('qtde_dias', $demanda->qtde_dias ?? '') }}">
        </div>
        <div class="col-lg-4 mb-3">
          <label class="form-label">Data fim</label>
          <input type="date" class="form-control bg-light" id="data_fim" name="data_fim"
                 value="{{ $dataFimValue }}" readonly>
        </div>
        @endunless

        {{-- DESCRIÇÃO --}}
        <div class="col-12 mb-3">
          <label class="form-label">Descrição</label>
          <textarea name="descricao" class="form-control" rows="4">{{ old('descricao', $demanda->descricao ?? '') }}</textarea>
        </div>

        {{-- OBS --}}
        <div class="col-12 mb-3">
          <label class="form-label">Observações</label>
          <textarea name="obs" class="form-control" rows="3"
                    placeholder="Observações, instruções adicionais, contatos, etc.">{{ old('obs', $demanda->obs ?? '') }}</textarea>
        </div>

        {{-- CHECKLIST (somente servidor) --}}
        @unless($isCidadao)
        <div class="col-12 mb-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Checklist</h5>
            <a href="javascript:void(0)" id="btnAddItem" class="text-primary text-decoration-underline">
              + adicionar item
            </a>
          </div>
          <div id="checklistWrap" class="d-flex flex-column gap-2">
            @forelse($itensChecklist as $idx => $txt)
              <div class="input-group checklist-item mb-2">
                <div class="input-group-text">
                  <input class="form-check-input mt-0" type="checkbox"
                         name="checklist_done[{{ $idx }}]" value="1"
                         {{ (!empty($feitosChecklist[$idx]) && (int)$feitosChecklist[$idx] == 1) ? 'checked' : '' }}>
                </div>
                <input type="text" class="form-control" name="checklist[{{ $idx }}]"
                       value="{{ $txt }}" placeholder="Descrição do item">
                <button type="button" class="btn btn-outline-secondary remover-item">x</button>
              </div>
            @empty
            @endforelse
          </div>
        </div>
        @endunless

        {{-- ANEXOS --}}
        <div class="col-12 mb-3">
          <h5 class="mb-2">Anexos</h5>
          <input type="file" class="form-control" name="anexos[]" multiple>
          <small class="text-secondary d-block mt-1">
            Você pode selecionar vários arquivos (PDF, imagens, docs).
          </small>
          <ul id="listaArquivos" class="mt-2 mb-0"></ul>
        </div>

        {{-- CRIAR PARA MIM --}}
        <div class="col-12 mb-3">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" value="1" id="criar_para_mim" name="criar_para_mim"
                   {{ old('criar_para_mim') ? 'checked' : '' }}>
            <label class="form-check-label" for="criar_para_mim">
              Criar demanda pra mim (me definir como responsável)
            </label>
          </div>
        </div>

        {{-- AÇÕES --}}
        <div class="col-12 d-flex gap-2">
          <button type="submit" class="btn btn-primary fw-normal text-white">Salvar</button>
          <a href="{{ route('demanda.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
      </div>
    </form>
  </div>
</div>

@unless($isCidadao)
<script>
document.addEventListener('DOMContentLoaded', function () {
    // ----------------- CÁLCULO DATA FIM -----------------
    const inputInicio = document.getElementById('data_inicio');
    const inputDias   = document.getElementById('qtde_dias');
    const inputFim    = document.getElementById('data_fim');

    if (inputInicio && inputDias && inputFim) {
        function recalcularDataFim() {
            const inicioVal = inputInicio.value;
            const diasVal   = parseInt(inputDias.value, 10);

            if (!inicioVal || isNaN(diasVal)) {
                inputFim.value = '';
                return;
            }

            const partes = inicioVal.split('-'); // [ano, mes, dia]
            const ano   = parseInt(partes[0], 10);
            const mes   = parseInt(partes[1], 10) - 1;
            const dia   = parseInt(partes[2], 10);

            const dt = new Date(ano, mes, dia);
            dt.setDate(dt.getDate() + diasVal);

            const anoF = dt.getFullYear();
            const mesF = String(dt.getMonth() + 1).padStart(2, '0');
            const diaF = String(dt.getDate()).padStart(2, '0');
            inputFim.value = `${anoF}-${mesF}-${diaF}`;
        }

        inputInicio.addEventListener('change', recalcularDataFim);
        inputDias.addEventListener('input', recalcularDataFim);
        recalcularDataFim();
    }

    // ----------------- SOLICITANTE POR TIPO -----------------
    const selectTipo        = document.getElementById('vtipo');
    const selectSolicitante = document.getElementById('solicitante_id');
    const linkCadastro      = document.getElementById('link-cadastrar-solicitante');

    if (!selectTipo || !selectSolicitante) {
        return;
    }

    // Listas vindas do controller em JSON
    const solicitantesInternos = @json($solicitantesInternos ?? []);
    const solicitantesExternos = @json($solicitantesExternos ?? []);

    // Valor selecionado (edição/erro validação)
    const selectedSolicitanteId = "{{ old('solicitante_id', $demanda->solicitante_id ?? '') }}";

    function preencherSolicitantes(tipo, selectedId = null) {
        // Decide a lista
        const lista = (tipo === 'I') ? solicitantesInternos : solicitantesExternos;

        // Limpa opções
        selectSolicitante.innerHTML = '<option value="">Selecione...</option>';

        // Preenche com a lista correta
        lista.forEach(function (s) {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.nome;

            if (selectedId && String(selectedId) === String(s.id)) {
                opt.selected = true;
            }

            selectSolicitante.appendChild(opt);
        });

        // Mostra/esconde link de cadastro (só para externos)
        if (linkCadastro) {
            linkCadastro.style.display = (tipo === 'E') ? 'inline-block' : 'none';
        }
    }

    // Preenche na carga com o tipo atual
    preencherSolicitantes(selectTipo.value || 'I', selectedSolicitanteId);

    // Quando mudar o tipo, recarrega a lista
    selectTipo.addEventListener('change', function () {
        preencherSolicitantes(this.value, null);
    });
});
</script>
@endunless

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const endereco = document.getElementById('endereco');
    const latitude = document.getElementById('latitude');
    const longitude = document.getElementById('longitude');
    const status = document.getElementById('location-status');
    const sugestoes = document.getElementById('sugestoes-endereco');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let autocompleteTimer = null;
    let autocompleteRequest = null;
    const initialLat = Number(latitude.value) || -5.743;
    const initialLng = Number(longitude.value) || -39.627;
    const hasInitial = Boolean(latitude.value && longitude.value);
    const map = L.map('mapa-localizacao-demanda').setView([initialLat, initialLng], hasInitial ? 17 : 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:20,attribution:'© OpenStreetMap'}).addTo(map);
    let marker = null;

    function setStatus(message, type = 'secondary') {
        status.className = `location-status small text-${type} mt-2`;
        status.textContent = message;
    }
    function setMarker(lat, lng, zoom = true) {
        latitude.value = Number(lat).toFixed(7);
        longitude.value = Number(lng).toFixed(7);
        if (!marker) {
            marker = L.marker([lat,lng],{draggable:true}).addTo(map);
            marker.on('dragend', event => selecionarPonto(event.target.getLatLng(), true));
        } else marker.setLatLng([lat,lng]);
        if (zoom) map.setView([lat,lng],17);
    }
    async function consultar(payload) {
        setStatus('Consultando localização...', 'primary');
        const response = await fetch(@json(route('demanda.localizar-endereco')), {
            method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf}, body:JSON.stringify(payload)
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || 'Localização não encontrada.');
        return data;
    }
    async function selecionarPonto(point, reverse = true) {
        setMarker(point.lat, point.lng, false);
        if (!reverse) return;
        try {
            const data = await consultar({latitude:point.lat,longitude:point.lng});
            endereco.value = data.endereco || endereco.value;
            setMarker(data.latitude,data.longitude,false);
            setStatus('Localização selecionada com sucesso.', 'success');
        } catch (error) { setStatus(error.message, 'danger'); }
    }
    map.on('click', event => selecionarPonto(event.latlng, true));
    if (hasInitial) { setMarker(initialLat,initialLng,false); setStatus('Localização já cadastrada.', 'success'); }

    function fecharSugestoes() { sugestoes.classList.add('d-none'); sugestoes.innerHTML = ''; }
    async function carregarSugestoes(busca) {
        autocompleteRequest?.abort();
        autocompleteRequest = new AbortController();
        try {
            const response = await fetch(@json(route('demanda.sugerir-enderecos')), {
                method:'POST', signal:autocompleteRequest.signal,
                headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
                body:JSON.stringify({busca})
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Não foi possível pesquisar.');
            sugestoes.innerHTML = '';
            (data.sugestoes || []).forEach(item => {
                const button = document.createElement('button');
                button.type = 'button'; button.className = 'address-suggestion'; button.textContent = item.descricao;
                button.onclick = () => selecionarSugestao(item.place_id);
                sugestoes.appendChild(button);
            });
            sugestoes.classList.toggle('d-none', !data.sugestoes?.length);
            if (!data.sugestoes?.length) setStatus('Nenhuma opção encontrada para essa busca.', 'warning');
        } catch (error) {
            if (error.name !== 'AbortError') setStatus(error.message, 'danger');
        }
    }
    async function selecionarSugestao(placeId) {
        fecharSugestoes(); setStatus('Carregando endereço selecionado...', 'primary');
        try {
            const response = await fetch(@json(route('demanda.detalhar-local')), {
                method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf}, body:JSON.stringify({place_id:placeId})
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Não foi possível carregar a opção.');
            endereco.value = data.endereco || endereco.value;
            setMarker(data.latitude,data.longitude);
            setStatus('Endereço selecionado e coordenadas preenchidas.', 'success');
        } catch (error) { setStatus(error.message, 'danger'); }
    }
    endereco.addEventListener('input', () => {
        clearTimeout(autocompleteTimer);
        const busca = endereco.value.trim();
        if (busca.length < 3) { fecharSugestoes(); return; }
        autocompleteTimer = setTimeout(() => carregarSugestoes(busca), 350);
    });
    endereco.addEventListener('focus', () => { if (sugestoes.children.length) sugestoes.classList.remove('d-none'); });
    document.addEventListener('click', event => { if (!event.target.closest('.address-search-wrap')) fecharSugestoes(); });

    function atualizarPorCoordenadas() {
        const lat = Number(latitude.value), lng = Number(longitude.value);
        if (Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) setMarker(lat,lng);
    }
    latitude.addEventListener('change', atualizarPorCoordenadas);
    longitude.addEventListener('change', atualizarPorCoordenadas);

    document.getElementById('buscar-endereco').onclick = async () => {
        if (!endereco.value.trim()) { setStatus('Digite um endereço para pesquisar.', 'danger'); return; }
        try {
            const data = await consultar({endereco:endereco.value});
            endereco.value = data.endereco;
            setMarker(data.latitude,data.longitude);
            setStatus('Endereço localizado. Ajuste o marcador se necessário.', 'success');
        } catch (error) { setStatus(error.message, 'danger'); }
    };
    document.getElementById('usar-minha-localizacao').onclick = () => {
        if (!navigator.geolocation) { setStatus('Geolocalização não disponível neste navegador.', 'danger'); return; }
        setStatus('Obtendo sua localização...', 'primary');
        navigator.geolocation.getCurrentPosition(
            position => selecionarPonto({lat:position.coords.latitude,lng:position.coords.longitude}, true),
            () => setStatus('Não foi possível obter sua localização.', 'danger'),
            {enableHighAccuracy:true,timeout:12000}
        );
    };
});
</script>
@endpush

@endsection
