@extends('layouts.template')
@section('content')

@php
    // valores vindos do controller:
    // $demandas, $usuarios, $setores, $responsaveis, $solicitantes,
    // $totalSolic, $totalPendente, $totalConcluida, $secretarias, $tipoUser (normalizado no controller)

    $totalEncaminhadas = \Illuminate\Support\Arr::get(
        (clone $demandas)->getCollection()->groupBy('status')->map->count(),
        'encaminhado',
        0
    );
@endphp
@php
    $canGerenciar = in_array($tipoUser, ['S','A']);
@endphp
<style>
/* helpers */
.btn-icon{width:36px;height:36px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:8px}
.btn-icon i.material-symbols-outlined{font-size:20px;line-height:1}
.filters .form-control,.filters .form-select{height:44px}
.badge-soft{padding:4px 8px;border-radius:8px;font-size:13px}
</style>

<div class="main-content-container overflow-hidden">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <h3 class="mb-0">Demandas</h3>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb align-items-center mb-0 lh-1">
        <li class="breadcrumb-item">
          <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
            <span class="text-body fs-14 hover">Dashboard</span>
          </a>
        </li>
        <li class="breadcrumb-item active" aria-current="page"><span>Cadastros</span></li>
        <li class="breadcrumb-item active" aria-current="page"><span class="text-secondary">Demandas</span></li>
      </ol>
    </nav>
  </div>

  {{-- ALERTAS --}}
  @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
          <i class="ri-check-line me-2"></i>
          {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
      </div>
  @endif

  @if(session('error'))
      <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
          <i class="ri-error-warning-line me-2"></i>
          {{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
      </div>
  @endif

  @if($errors->any())
      <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
          <i class="ri-error-warning-line me-2"></i>
          <strong>Ocorreram alguns erros:</strong>
          <ul class="mt-2 mb-0 ps-3">
              @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
              @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
      </div>
  @endif

  {{-- ====== CARDS (Overview) ====== --}}
  <div class="card bg-white p-20 pb-0 rounded-10 border border-white mb-4">
    <h3 class="mb-20">Solicitações</h3>
    <div class="row" style="--bs-gutter-x: 20px;">
      <div class="col-md-6 col-xl-3">
        <div class="card bg-body-bg p-20 rounded-10 border border-white mb-20">
          <div class="d-flex">
            <div class="flex-grow-1">
              <h3 class="mb-10">Total</h3>
              <h2 class="fs-26 fw-medium mb-0 lh-1">{{ $totalSolic ?? 0 }}</h2>
            </div>
            <div class="flex-shrink-0 ms-sm-3">
              <div class="bg-primary text-center rounded-circle d-block" style="width:75px;height:75px;line-height:75px;">
                <img src="{{ asset('assets/images/total-projects.svg') }}" alt="total">
              </div>
            </div>
          </div>
          <div class="d-flex justify-content-between align-items-center" style="margin-top:23px;">
            <p class="mb-0 fs-14">Registros filtrados</p>
            <span class="d-flex align-content-center gap-1 bg-success bg-opacity-10 border border-success" style="padding:3px 5px;">
              <i class="material-symbols-outlined fs-14 text-success">check_circle</i>
              <span class="lh-1 fs-14 text-success">{{ $totalSolic ?? 0 }}</span>
            </span>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-xl-3">
        <div class="card bg-body-bg p-20 rounded-10 border border-white mb-20">
          <div class="d-flex">
            <div class="flex-grow-1">
              <h3 class="mb-10">Pendentes</h3>
              <h2 class="fs-26 fw-medium mb-0 lh-1">{{ $totalPendente ?? 0 }}</h2>
            </div>
            <div class="flex-shrink-0 ms-sm-3">
              <div class="bg-warning text-center rounded-circle d-block" style="width:75px;height:75px;line-height:75px;">
                <img src="{{ asset('assets/images/active-projects.svg') }}" alt="pendentes">
              </div>
            </div>
          </div>
          <div class="d-flex justify-content-between align-items-center" style="margin-top:23px;">
            <p class="mb-0 fs-14">Aguardando ação</p>
            <span class="d-flex align-content-center gap-1 bg-warning bg-opacity-10 border border-warning" style="padding:3px 5px;">
              <i class="material-symbols-outlined fs-14 text-warning">hourglass_empty</i>
              <span class="lh-1 fs-14 text-warning">{{ $totalPendente ?? 0 }}</span>
            </span>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-xl-3">
        <div class="card bg-body-bg p-20 rounded-10 border border-white mb-20">
          <div class="d-flex">
            <div class="flex-grow-1">
              <h3 class="mb-10">Concluídas</h3>
              <h2 class="fs-26 fw-medium mb-0 lh-1">{{ $totalConcluida ?? 0 }}</h2>
            </div>
            <div class="flex-shrink-0 ms-sm-3">
              <div class="bg-success text-center rounded-circle d-block" style="width:75px;height:75px;line-height:75px;">
                <img src="{{ asset('assets/images/total-projects.svg') }}" alt="concluidas">
              </div>
            </div>
          </div>
          <div class="d-flex justify-content-between align-items-center" style="margin-top:23px;">
            <p class="mb-0 fs-14">Finalizadas</p>
            <span class="d-flex align-content-center gap-1 bg-success bg-opacity-10 border border-success" style="padding:3px 5px;">
              <i class="material-symbols-outlined fs-14 text-success">task_alt</i>
              <span class="lh-1 fs-14 text-success">{{ $totalConcluida ?? 0 }}</span>
            </span>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-xl-3">
        <div class="card bg-body-bg p-20 rounded-10 border border-white mb-20">
          <div class="d-flex">
            <div class="flex-grow-1">
              <h3 class="mb-10">Tempo Médio (dias)</h3>
              <h2 class="fs-26 fw-medium mb-0 lh-1">
                {{ number_format($ticketMedioDias, 1, ',', '.') }}
              </h2>
            </div>
            <div class="flex-shrink-0 ms-sm-3">
              <div class="bg-info text-center rounded-circle d-block" style="width:75px;height:75px;line-height:75px;">
                <img src="{{ asset('assets/images/completed-projects.svg') }}" alt="ticket-medio">
              </div>
            </div>
          </div>
          <div class="d-flex justify-content-between align-items-center" style="margin-top:23px;">
            <p class="mb-0 fs-14">Base de cálculo</p>
            <span class="d-flex align-content-center gap-1 bg-info bg-opacity-10 border border-info" style="padding:3px 5px;">
              <i class="material-symbols-outlined fs-14 text-info">sync_alt</i>
              <span class="lh-1 fs-14 text-info">{{ $ticketBaseCount }} demandas</span>
            </span>
          </div>
        </div>
      </div>

    </div>
  </div>

  {{-- ====== FILTROS ====== --}}
  <div class="card bg-white rounded-10 border border-white mb-4">
    <div class="p-20 filters">
      <form method="GET" action="{{ route('demanda.index') }}">
        <div class="row g-3 align-items-end">

          {{-- Secretaria --}}
          <div class="col-lg-3">
            <label class="form-label">Secretaria</label>
            <select name="f_secretaria_id" class="form-select">
              <option value="">Todas</option>
              @foreach($secretarias as $sec)
                <option value="{{ $sec->id }}" @selected(request('f_secretaria_id') == $sec->id)>
                  {{ $sec->nome }} @if($sec->sigla) — {{ $sec->sigla }} @endif
                </option>
              @endforeach
            </select>
          </div>

          {{-- Setor --}}
          <div class="col-lg-3">
            <label class="form-label">Setor</label>
            <select name="f_setor_id" class="form-select">
              <option value="">Todos</option>
              @foreach($setores as $s)
                @php $sigla = $s->secretaria->sigla ?? null; @endphp
                <option value="{{ $s->id }}" @selected(request('f_setor_id') == $s->id)>
                  @if($sigla) [{{ $sigla }}] @endif {{ $s->nome }}
                </option>
              @endforeach
            </select>
          </div>

          {{-- Responsável --}}
          <div class="col-lg-3">
            <label class="form-label">Responsável</label>
            <select name="f_responsavel_id" class="form-select">
              <option value="">Todos</option>
              @foreach($responsaveis as $r)
                <option value="{{ $r->id }}" @selected(request('f_responsavel_id')==$r->id)>{{ $r->name }}</option>
              @endforeach
            </select>
          </div>

          {{-- Solicitante --}}
          <div class="col-lg-3">
            <label class="form-label">Solicitante</label>
            <select name="f_solicitante_id" class="form-select">
              <option value="">Todos</option>
              @foreach($solicitantes as $sol)
                <option value="{{ $sol->id }}" @selected(request('f_solicitante_id')==$sol->id)>{{ $sol->nome }}</option>
              @endforeach
            </select>
          </div>

          <div class="col-lg-1">
            <label class="form-label">Início</label>
            <input type="date" name="f_inicio" class="form-control" value="{{ request('f_inicio') }}">
          </div>

          <div class="col-lg-1">
            <label class="form-label">Fim</label>
            <input type="date" name="f_fim" class="form-control" value="{{ request('f_fim') }}">
          </div>

          <div class="col-lg-3">
            <label class="form-label">Status</label>
            <select name="f_status" class="form-select">
              <option value="">Todos</option>
              @foreach(['pendente'=>'Pendente','encaminhado'=>'Encaminhado','standby'=>'Standby','concluido'=>'Concluído'] as $k=>$v)
                <option value="{{ $k }}" @selected(request('f_status')===$k)>{{ $v }}</option>
              @endforeach
            </select>
          </div>

          <div class="col-lg-3">
            <label class="form-label">Protocolo</label>
            <input type="text" name="f_protocolo" class="form-control" placeholder="Ex.: DEM-20251028-001" value="{{ request('f_protocolo') }}">
          </div>

          <div class="col-lg-4">
            <label class="form-label">Busca rápida</label>
            <div class="position-relative">
              <span class="position-absolute top-50 start-0 translate-middle-y ps-2">
                <i class="material-symbols-outlined">search</i>
              </span>
              <input type="text" name="q" class="form-control ps-5" placeholder="Buscar título/protocolo..." value="{{ request('q') }}">
            </div>
          </div>

          {{-- Botões (outline) --}}
          <div class="col-12 col-lg-6">
            <div class="d-grid gap-2 gap-lg-2" style="grid-template-columns: repeat(4, minmax(0,1fr));">
              <button class="btn btn-outline-primary d-flex align-items-center justify-content-center" type="submit" title="Aplicar filtros">
                <i class="material-symbols-outlined me-1">tune</i> Filtrar
              </button>

              <a href="{{ route('demanda.index') }}" class="btn btn-outline-primary d-flex align-items-center justify-content-center" title="Limpar filtros">
                <i class="material-symbols-outlined me-1">refresh</i> Limpar
              </a>

              <a href="{{ route('demanda.create') }}" class="btn btn-outline-primary d-flex align-items-center justify-content-center" title="Nova demanda">
                <i class="material-symbols-outlined me-1">add</i> Nova
              </a>

              <a href="{{ route('demanda.export', request()->query()) }}" class="btn btn-outline-success d-flex align-items-center justify-content-center" title="Exportar CSV com os registros filtrados">
                <i class="material-symbols-outlined me-1">download</i> Exportar
              </a>
            </div>
          </div>

          @if(session('success'))
            <div class="alert alert-success mt-3">{{ session('success') }}</div>
          @endif

          @if(session('import_errors'))
            <div class="alert alert-warning mt-3">
              <strong>Ocorreram alguns erros:</strong>
              <ul class="mb-0">
                @foreach(session('import_errors') as $e)
                  <li>{{ $e }}</li>
                @endforeach
              </ul>
            </div>
          @endif

        </div>
      </form>
    </div>
  </div>

  {{-- Modal Importar XLS --}}
  <div class="modal fade" id="modalImportXls" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:520px;">
      <form action="{{ route('demanda.importXls') }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white">
        @csrf
        <div class="modal-header border-0">
          <h5 class="modal-title">Importar Demandas via XLS/XLSX</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Arquivo (.xls ou .xlsx)</label>
            <input type="file" name="arquivo" class="form-control" accept=".xls,.xlsx,.xltx" required>
            <small class="text-secondary">
              Colunas esperadas: <strong>DATA DE ABERTURA</strong>, <strong>TIPO DE SERVIÇO</strong> (categoria),
              <strong>ENDEREÇO</strong>, <strong>STATUS</strong>, <strong>SETOR RESPONSÁVEL</strong>.
            </small>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary text-white">Importar</button>
        </div>
      </form>
    </div>
  </div>

  {{-- ====== LISTA ====== --}}
  <div class="card bg-white rounded-10 border border-white mb-4">
    <div class="default-table-area mx-minus-1">
      <div class="table-responsive">

    <table class="table align-middle w-100">
  <thead>
    <tr>
      <th class="fw-medium">Protocolo</th>
      <th class="fw-medium">Título</th>
      <th class="fw-medium">Séc / Setor</th>
      <th class="fw-medium">Endereço</th>
      <th class="fw-medium">Solicitante</th>
      <th class="fw-medium">Datas</th>
      <th class="fw-medium">Duração</th>
      <th class="fw-medium">Status</th>
      <th class="fw-medium text-end">Ações</th>
    </tr>
  </thead>
  <tbody>
    @forelse($demandas as $d)
      @php
          $dataInicio = $d->data_inicio ? \Carbon\Carbon::parse($d->data_inicio) : null;
          $dataFim    = $d->data_fim    ? \Carbon\Carbon::parse($d->data_fim)    : null;

          // contador de dias só para demandas NÃO concluídas
          $diasRestantes = null;
          if ($dataFim && $d->status !== 'concluido') {
              $diasRestantes = now()->diffInDays($dataFim, false); // sempre inteiro
          }
      @endphp
      <tr>
        {{-- Protocolo --}}
        <td class="text-secondary">{{ $d->protocolo ?? '—' }}</td>

        {{-- Título + tipo --}}
        <td class="align-middle">
          <div class="d-flex flex-column">
            <span class="fw-semibold">{{ $d->titulo }}</span>
            @if(isset($d->vtipo))
              @if($d->vtipo === 'I')
                <span class="badge bg-primary-subtle text-primary mt-1 align-self-start">Interna</span>
              @elseif($d->vtipo === 'E')
                <span class="badge bg-success-subtle text-success mt-1 align-self-start">Externa</span>
              @endif
            @endif
          </div>
        </td>

        {{-- Secretaria / Setor --}}
        <td>
          @if($d->setor)
            <div class="d-flex flex-column align-items-start">
              @if($d->setor->secretaria && $d->setor->secretaria->sigla)
                <span class="badge bg-secondary bg-opacity-10 text-secondary px-2 py-1 mb-1">
                  {{ $d->setor->secretaria->sigla }}
                </span>
              @endif
              <span class="badge rounded-pill text-primary border border-primary bg-primary bg-opacity-10 px-3 py-1 mb-1">
                {{ $d->setor->nome }}
              </span>
            </div>
          @else
            <span class="badge rounded-pill bg-light text-body border">—</span>
          @endif
        </td>

        {{-- Endereço (no lugar do responsável) --}}
        <td>
          @if(!empty($d->endereco))
            <span class="text-secondary">{{ $d->endereco }}</span>
          @else
            <span class="text-muted">—</span>
          @endif
        </td>

        {{-- Solicitante --}}
        <td>{{ $d->solicitante->nome ?? '—' }}</td>

        {{-- Datas: início em cima, fim embaixo e contador (apenas se não concluída) --}}
        <td>
          @if($dataInicio || $dataFim)
            <div class="d-flex flex-column">
              @if($dataInicio)
                <span class="small text-secondary">
                  Início: {{ $dataInicio->format('d/m/Y') }}
                </span>
              @endif

              @if($dataFim)
                <span class="small text-secondary">
                  Fim: {{ $dataFim->format('d/m/Y') }}
                </span>
              @endif

              {{-- contador só quando não concluída --}}
              @if(!is_null($diasRestantes))
                @php $dias = (int) $diasRestantes; @endphp

                @if($dias > 0)
                  <span class="badge bg-warning bg-opacity-10 text-warning border border-warning mt-1">
                    Faltam {{ $dias }} dia{{ $dias > 1 ? 's' : '' }}
                  </span>
                @elseif($dias === 0)
                  <span class="badge bg-danger bg-opacity-10 text-danger border border-danger mt-1">
                    Vence hoje
                  </span>
                @else
                  <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary mt-1">
                    Vencida há {{ abs($dias) }} dia{{ abs($dias) > 1 ? 's' : '' }}
                  </span>
                @endif
              @endif
            </div>
          @else
            <span class="text-muted">—</span>
          @endif
        </td>

        {{-- Duração (qtde_dias) --}}
        <td>{{ $d->qtde_dias ?? '—' }}</td>

        {{-- Status --}}
        <td>
          @php
            $map = [
              'pendente'    => 'text-warning bg-warning bg-opacity-10 border border-warning',
              'iniciada'    => 'text-info bg-info bg-opacity-10 border border-info',
              'encaminhado' => 'text-primary bg-primary bg-opacity-10 border border-primary',
              'standby'     => 'text-secondary bg-secondary bg-opacity-10 border border-secondary',
              'concluido'   => 'text-success bg-success bg-opacity-10 border border-success',
            ];
          @endphp
          <span class="badge-soft {{ $map[$d->status] ?? 'text-body bg-light border' }}">
            {{ strtoupper($d->status) }}
          </span>
        </td>

        {{-- Ações (igual já estava) --}}
        <td class="text-end">
          <div class="d-flex justify-content-end" style="gap:8px;">
            <a href="{{ route('demanda.show', $d) }}" class="btn btn-outline-secondary btn-icon" title="Visualizar">
              <i class="material-symbols-outlined">visibility</i>
            </a>

            @if(in_array($tipoUser, ['S','A']))
              <div class="dropdown d-inline-block">
                <button class="btn btn-outline-primary btn-icon" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Opções">
                  <i class="material-symbols-outlined">more_vert</i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                  @if(in_array($d->status, ['pendente','standby']))
                    <li>
                      <form action="{{ route('demanda.iniciar', $d) }}" method="POST">
                        @csrf
                        <button class="dropdown-item d-flex align-items-center" type="submit">
                          <i class="material-symbols-outlined me-2">play_arrow</i>
                          {{ $d->status === 'standby' ? 'Retomar' : 'Iniciar' }}
                        </button>
                      </form>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                  @endif

                  <li>
                    <button class="dropdown-item d-flex align-items-center"
                            data-bs-toggle="modal" data-bs-target="#encModal-{{ $d->id }}">
                      <i class="material-symbols-outlined me-2">share_windows</i> Encaminhar
                    </button>
                  </li>

                 <li>
  <button class="dropdown-item d-flex align-items-center"
          data-bs-toggle="modal" data-bs-target="#duplicarModal-{{ $d->id }}">
    <i class="material-symbols-outlined me-2">content_copy</i> Duplicar
  </button>
</li>

                  @if($d->status !== 'standby' && $d->status !== 'concluido')
                    <li>
                      <form action="{{ route('demanda.pausar', $d) }}" method="POST">
                        @csrf
                        <button class="dropdown-item d-flex align-items-center" type="submit">
                          <i class="material-symbols-outlined me-2">pause_circle</i> Pausar
                        </button>
                      </form>
                    </li>
                  @endif

                  @if($d->status !== 'concluido')
                    <li>
                      <button class="dropdown-item d-flex align-items-center"
                              data-bs-toggle="modal" data-bs-target="#concluirModal-{{ $d->id }}">
                        <i class="material-symbols-outlined me-2">check_circle</i> Concluir
                      </button>
                    </li>
                  @endif
                </ul>
              </div>
            @endif

            <a href="{{ route('demanda.edit', $d) }}" class="btn btn-outline-primary btn-icon" title="Editar">
              <i class="material-symbols-outlined">edit</i>
            </a>

            <form action="{{ route('demanda.destroy', $d) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir esta demanda?')">
              @csrf @method('DELETE')
              <button class="btn btn-outline-danger btn-icon" title="Excluir">
                <i class="material-symbols-outlined">delete</i>
              </button>
            </form>
          </div>
        </td>
      </tr>
    @empty
      <tr>
        <td colspan="9" class="text-center text-secondary py-4">Nenhuma demanda encontrada.</td>
      </tr>
    @endforelse
  </tbody>
</table>


            
      </div>

      {{-- Rodapé / Paginação --}}
      <div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20 border-top">
        <span class="fs-15 text-muted">
          @if ($demandas && method_exists($demandas, 'total') && $demandas->total())
            Exibindo <strong>{{ $demandas->firstItem() }}</strong> a <strong>{{ $demandas->lastItem() }}</strong> de <strong>{{ $demandas->total() }}</strong> registros
          @elseif ($demandas && method_exists($demandas, 'count') && $demandas->count())
            Exibindo <strong>{{ $demandas->count() }}</strong> registro(s)
          @else
            Nenhum registro encontrado
          @endif
        </span>

        <nav class="custom-pagination" aria-label="Paginação de registros">
          @if($demandas && method_exists($demandas, 'links'))
            {{ $demandas->links('pagination::bootstrap-5') }}
          @endif
        </nav>
      </div>

    </div>
  </div>

  {{-- ====== MODAIS (Encaminhar + Concluir) ====== --}}
  @if ($demandas->count())
    @foreach ($demandas as $d)

    {{-- Duplicar --}}
<div class="modal fade" id="duplicarModal-{{ $d->id }}" tabindex="-1"
     aria-labelledby="duplicarModalLabel-{{ $d->id }}" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered rounded-10" style="max-width: 480px;">
    <form class="modal-content bg-white" method="POST" action="{{ route('demanda.duplicar', $d) }}">
      @csrf

      <div class="modal-header border-border-color-40 p-20">
        <h1 class="modal-title fs-18 fw-medium mb-0" id="duplicarModalLabel-{{ $d->id }}">
          Duplicar Demanda
        </h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>

      <div class="modal-body p-20 pb-0">
        <div class="mb-3">
          <label class="label d-block mb-1">Protocolo</label>
          <div class="form-control-plaintext text-secondary ps-0">
            {{ $d->protocolo ?? '—' }}
          </div>
        </div>

        <div class="mb-3">
          <label class="label d-block mb-1">Título</label>
          <div class="form-control-plaintext ps-0">
            {{ $d->titulo }}
          </div>
        </div>

        <div class="mb-3">
          <label class="label">Quantas cópias deseja criar?</label>
          <div class="form-floating">
            <input type="number"
                   name="qtd"
                   class="form-control"
                   min="1"
                   max="50"
                   value="1"
                   required>
            <label>Quantidade de cópias</label>
          </div>
          <small class="text-muted">
            As cópias manterão os mesmos dados da demanda original, incluindo datas.
          </small>
        </div>
      </div>

      <div class="modal-footer border-0 p-20 pt-0">
        <button type="button" class="btn btn-outline-secondary fw-normal" data-bs-dismiss="modal">
          Cancelar
        </button>
        <button type="submit" class="btn btn-primary fw-normal text-white">
          Confirmar
        </button>
      </div>
    </form>
  </div>
</div>

      {{-- Encaminhar --}}
      <div class="modal fade" id="encModal-{{ $d->id }}" tabindex="-1"
           aria-labelledby="encModalLabel-{{ $d->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered rounded-10" style="max-width: 550px;">
          <form class="modal-content bg-white" method="POST" action="{{ route('demanda.encaminhar', $d) }}">
            @csrf
            <div class="modal-header border-border-color-40 p-20">
              <h1 class="modal-title fs-18 fw-medium mb-0" id="encModalLabel-{{ $d->id }}">Encaminhar Demanda</h1>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <div class="modal-body p-20 pb-0">
              <div class="row">
                <div class="col-12">
                  <div class="mb-20">
                    <label class="label">Protocolo</label>
                    <div class="form-floating">
                      <input type="text" class="form-control" value="{{ $d->protocolo }}" readonly>
                      <label>Protocolo</label>
                    </div>
                  </div>
                </div>

                <div class="col-12">
                  <div class="mb-20">
                    <label class="label">Título</label>
                    <div class="form-floating">
                      <input type="text" class="form-control" value="{{ $d->titulo }}" readonly>
                      <label>Título</label>
                    </div>
                  </div>
                </div>

                <div class="col-lg-6">
                  <div class="mb-20">
                    <label class="label">Status</label>
                    <div class="form-floating">
                      <select class="form-select form-control" name="status" required>
                        @php
                          $statusOpts = [
                            'pendente'    => 'Pendente',
                            'encaminhado' => 'Encaminhado',
                            'standby'     => 'Standby',
                            'concluido'   => 'Concluído',
                          ];
                        @endphp
                        @foreach($statusOpts as $k=>$v)
                          <option value="{{ $k }}" @selected(($d->status ?? '') === $k)>{{ $v }}</option>
                        @endforeach
                      </select>
                      <label>Selecione</label>
                    </div>
                  </div>
                </div>

                <div class="col-lg-6">
                  <div class="mb-20">
                    <label class="label">Responsável</label>
                    <div class="form-floating">
                      <select class="form-select form-control" name="responsavel_id" required>
                        <option value="">Selecione</option>
                        @foreach($responsaveis as $u)
                          <option value="{{ $u->id }}" @selected($u->id === ($d->responsavel_id ?? 0))>
                            {{ $u->name }}
                          </option>
                        @endforeach
                      </select>
                      <label>Selecione</label>
                    </div>
                  </div>
                </div>

                <div class="col-12">
                  <div class="mb-20">
                    <label class="label">Comentário</label>
                    <div class="form-floating">
                      <textarea class="form-control" name="obs" style="height:120px" placeholder="Observações"></textarea>
                      <label>Observações</label>
                    </div>
                  </div>
                </div>

              </div>
            </div>

            <div class="modal-footer border-0 p-20 pt-0">
              <button type="button" class="btn btn-danger fw-normal text-white" data-bs-dismiss="modal">Cancelar</button>
              <button type="submit" class="btn btn-primary fw-normal text-white">Encaminhar</button>
            </div>
          </form>
        </div>
      </div>

      {{-- Concluir --}}
      <div class="modal fade" id="concluirModal-{{ $d->id }}" tabindex="-1"
           aria-labelledby="concluirModalLabel-{{ $d->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered rounded-10" style="max-width: 550px;">
          <form class="modal-content bg-white" method="POST" action="{{ route('demanda.concluir', $d) }}">
            @csrf
            <div class="modal-header border-border-color-40 p-20">
              <h1 class="modal-title fs-18 fw-medium mb-0" id="concluirModalLabel-{{ $d->id }}">Concluir Demanda</h1>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <div class="modal-body p-20 pb-0">
              <div class="row">
                <div class="col-12">
                  <div class="mb-20">
                    <label class="label">Protocolo</label>
                    <div class="form-floating">
                      <input type="text" class="form-control" value="{{ $d->protocolo }}" readonly>
                      <label>Protocolo</label>
                    </div>
                  </div>
                </div>

                <div class="col-12">
                  <div class="mb-20">
                    <label class="label">Título</label>
                    <div class="form-floating">
                      <input type="text" class="form-control" value="{{ $d->titulo }}" readonly>
                      <label>Título</label>
                    </div>
                  </div>
                </div>

                <div class="col-lg-6">
                  <div class="mb-20">
                    <label class="label">Data de conclusão</label>
                    <div class="form-floating">
                      <input type="date" name="data_fim" class="form-control"
                             value="{{ now()->toDateString() }}"
                             @if($d->data_inicio) min="{{ \Carbon\Carbon::parse($d->data_inicio)->toDateString() }}" @endif
                             required>
                      <label>Data de conclusão</label>
                    </div>
                  </div>
                </div>

                <div class="col-12">
                  <div class="mb-20">
                    <label class="label">Observações</label>
                    <div class="form-floating">
                      <textarea class="form-control" name="obs" style="height:120px" placeholder="Observações"></textarea>
                      <label>Observações</label>
                    </div>
                  </div>
                </div>

              </div>
            </div>

            <div class="modal-footer border-0 p-20 pt-0">
              <button type="button" class="btn btn-danger fw-normal text-white" data-bs-dismiss="modal">Cancelar</button>
              <button type="submit" class="btn btn-success fw-normal text-white">Concluir</button>
            </div>
          </form>
        </div>
      </div>
    @endforeach
  @endif

</div>
@endsection
