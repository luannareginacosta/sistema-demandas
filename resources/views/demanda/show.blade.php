@extends('layouts.template')
@section('content')

<div class="main-content-container overflow-hidden">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
      <h3 class="mb-0">Detalhes da Demanda</h3>
      <nav aria-label="breadcrumb">
          <ol class="breadcrumb align-items-center mb-0 lh-1">
              <li class="breadcrumb-item">
                  <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                      <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                      <span class="text-body fs-14 hover">Dashboard</span>
                  </a>
              </li>
              <li class="breadcrumb-item active"><span>Demandas</span></li>
              <li class="breadcrumb-item active text-secondary" aria-current="page">
                  Detalhes
              </li>
          </ol>
      </nav>
  </div>

  <div class="card bg-white border-0 rounded-3 mb-4">
      <div class="card-body p-4">
          <div class="mb-4">
              <h3 class="mb-0">Dados da Demanda</h3>
          </div>

@php
    $fmtDate = fn($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '—';
    $fmtDateTime = fn($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y H:i') : '—';
@endphp

<div class="row g-3">
  {{-- TÍTULO + STATUS + PROTOCOLO --}}
  <div class="col-12">
    <div class="d-flex align-items-center flex-wrap gap-2">
      <h4 class="mb-0">{{ e($demanda->titulo ?? '—') }}</h4>
      <span class="badge 
        @switch($demanda->status)
          @case('pendente') text-warning bg-warning bg-opacity-10 border border-warning @break
          @case('encaminhado') text-primary bg-primary bg-opacity-10 border border-primary @break
          @case('standby') text-secondary bg-secondary bg-opacity-10 border border-secondary @break
          @case('concluido') text-success bg-success bg-opacity-10 border border-success @break
          @default text-body bg-light border
        @endswitch
      ">{{ strtoupper($demanda->status ?? '—') }}</span>

      @if(!empty($demanda->protocolo))
        <span class="badge text-primary border border-primary bg-primary bg-opacity-10">
          <i class="material-symbols-outlined fs-18 align-middle me-1">confirmation_number</i>
          {{ $demanda->protocolo }}
        </span>
      @endif
    </div>
  </div>

  {{-- SECRETARIA --}}
  <div class="col-12 col-md-6">
    <div class="small text-muted">Secretaria</div>
    @if($demanda->setor && $demanda->setor->secretaria)
      <span class="fw-medium">{{ e($demanda->setor->secretaria->nome) }}</span>
      @if($demanda->setor->secretaria->sigla)
        <small class="text-muted">({{ e($demanda->setor->secretaria->sigla) }})</small>
      @endif
    @else
      <span class="text-secondary">—</span>
    @endif
  </div>

  {{-- SETOR --}}
  <div class="col-12 col-md-6">
    <div class="small text-muted">Setor</div>
    @if($demanda->setor)
      <span class="fw-medium">{{ e($demanda->setor->nome) }}</span>
      @if($demanda->setor->sigla)
        <small class="text-muted">({{ e($demanda->setor->sigla) }})</small>
      @endif
    @else
      <span class="text-secondary">—</span>
    @endif
  </div>

  {{-- RESPONSÁVEL --}}
  <div class="col-12 col-md-6">
    <div class="small text-muted">Responsável</div>
    @if($demanda->responsavel)
      <div class="d-inline-flex align-items-center gap-2">
        <img src="{{ $demanda->responsavel->photo ? \Storage::url($demanda->responsavel->photo) : asset('assets/images/admin.png') }}"
             class="rounded-circle" style="width:34px;height:34px;object-fit:cover;"
             alt="{{ e($demanda->responsavel->name) }}">
        <span class="fw-medium">{{ e($demanda->responsavel->name) }}</span>
      </div>
    @else
      <span class="text-secondary">—</span>
    @endif
  </div>

  {{-- DATAS --}}
  <div class="col-12 col-md-4">
    <div class="small text-muted">Início</div>
    <span>{{ $fmtDate($demanda->data_inicio ?? null) }}</span>
  </div>
  <div class="col-12 col-md-4">
    <div class="small text-muted">Fim</div>
    <span>{{ $fmtDate($demanda->data_fim ?? null) }}</span>
  </div>
  <div class="col-12 col-md-4">
    <div class="small text-muted">Duração</div>
    <span>{{ $demanda->qtde_dias ? $demanda->qtde_dias.' dias' : '—' }}</span>
  </div>

  {{-- DESCRIÇÃO --}}
  @if(!empty($demanda->descricao))
    <div class="col-12">
      <div class="small text-muted mb-1">Descrição</div>
      <div class="text-secondary">{!! nl2br(e($demanda->descricao)) !!}</div>
    </div>
  @endif
  {{-- obs --}}
  @if(!empty($demanda->obs))
    <div class="col-12">
      <div class="small text-muted mb-1">Observações</div>
      <div class="text-secondary">{!! nl2br(e($demanda->obs)) !!}</div>
    </div>
  @endif
    {{-- obs --}}
  @if(!empty($demanda->endereco))
    <div class="col-12">
      <div class="small text-muted mb-1">Endereço</div>
      <div class="text-secondary">{!! nl2br(e($demanda->endereco)) !!}</div>
    </div>
  @endif
  {{-- BOTÃO IMPRESSÃO --}}
  <div class="col-12 mt-3">
 <a href="{{ route('demanda.os', ['demanda' => $demanda->id]) }}?print=1"
   class="btn btn-outline-primary btn-sm" target="_blank">
   <i class="material-symbols-outlined align-middle me-1">print</i> Imprimir OS
</a>
  </div>
</div>

{{-- =========================
     ARQUIVOS (ANEXOS)
========================= --}}
{{-- =========================
     ARQUIVOS (ANEXOS)
========================= --}}
<div class="mt-5 pt-3 border-top">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h4 class="mb-0">Arquivos</h4>
    <div class="d-flex gap-2 align-items-center">
      <button id="baixarSelecionados" class="btn btn-sm btn-outline-success">
        <i class="material-symbols-outlined align-middle me-1">download</i> Baixar selecionados
      </button>
      <button id="baixarTodos" class="btn btn-sm btn-primary text-white">
        <i class="material-symbols-outlined align-middle me-1">archive</i> Baixar todos
      </button>
    </div>
  </div>

  @if($demanda->arquivos->count())
    <div class="row g-3">
      @foreach($demanda->arquivos as $arq)
        @php
          $url  = \Storage::url($arq->path);
          $nome = $arq->nome_original ?: basename($arq->path);
          $ext  = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
          $icon = match($ext){
            'pdf' => 'picture_as_pdf',
            'jpg','jpeg','png','webp','gif' => 'image',
            'doc','docx','rtf' => 'description',
            'xls','xlsx','csv' => 'grid_on',
            'txt' => 'notes',
            default => 'attach_file'
          };
        @endphp
        <div class="col-12 col-md-6 col-xl-4">
          <div class="border rounded-3 p-3 h-100 d-flex align-items-start">
            <input type="checkbox" class="form-check-input me-2 mt-1 file-select" value="{{ $url }}" data-name="{{ $nome }}">
            <i class="material-symbols-outlined me-2 text-primary fs-22"> {{ $icon }} </i>
            <div class="flex-grow-1">
              <div class="fw-medium text-truncate" title="{{ $nome }}">{{ $nome }}</div>
              <div class="small text-muted mb-2">Enviado em {{ $fmtDateTime($arq->created_at) }}</div>
              <div class="d-flex gap-2">
                <a href="{{ $url }}" class="btn btn-sm " target="_blank">
                  <i class="material-symbols-outlined align-middle me-1">open_in_new</i> Abrir
                </a>
            
              </div>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @else
    <div class="text-secondary">Nenhum arquivo anexado.</div>
  @endif
</div>

{{-- Script de download em lote --}}
<script>
document.addEventListener('DOMContentLoaded', () => {
  const btnTodos = document.getElementById('baixarTodos');
  const btnSel   = document.getElementById('baixarSelecionados');

  function baixarArquivos(urls) {
    urls.forEach((url, i) => {
      setTimeout(() => {
        const a = document.createElement('a');
        a.href = url;
        a.download = '';
        document.body.appendChild(a);
        a.click();
        a.remove();
      }, i * 300); // pequeno delay entre downloads
    });
  }

  btnTodos?.addEventListener('click', () => {
    const links = Array.from(document.querySelectorAll('.file-select')).map(cb => cb.value);
    if (!links.length) return alert('Nenhum arquivo disponível para download.');
    baixarArquivos(links);
  });

  btnSel?.addEventListener('click', () => {
    const sel = Array.from(document.querySelectorAll('.file-select:checked')).map(cb => cb.value);
    if (!sel.length) return alert('Selecione ao menos um arquivo.');
    baixarArquivos(sel);
  });
});
</script>

{{-- =========================
     CHECKLIST
========================= --}}
<div class="mt-5 pt-3 border-top">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h4 class="mb-0">Checklist</h4>
    <span class="badge bg-success-subtle text-success border border-success">
      {{ $demanda->checklists->count() }} item(ns)
    </span>
  </div>

  @if($demanda->checklists->count())
    <ul class="list-group">
      @foreach($demanda->checklists as $item)
        <li class="list-group-item d-flex align-items-start">
          <i class="material-symbols-outlined me-2 {{ $item->feito ? 'text-success' : 'text-secondary' }}">
            {{ $item->feito ? 'check_circle' : 'radio_button_unchecked' }}
          </i>
          <div class="flex-grow-1">
            <div class="fw-medium">{{ e($item->item) }}</div>
            <small class="text-muted">
              Status: {{ $item->feito ? 'Concluído' : 'Pendente' }}
            </small>
          </div>
        </li>
      @endforeach
    </ul>
  @else
    <div class="text-secondary">Nenhum item de checklist cadastrado.</div>
  @endif
</div>

{{-- =========================
     HISTÓRICO
========================= --}}
<div class="mt-5 pt-3 border-top">
  <h4 class="mb-3">Histórico da Demanda</h4>
  @php
      \Carbon\Carbon::setLocale('pt_BR');
      $fmtRel = fn($d) => $d ? \Carbon\Carbon::parse($d)->diffForHumans() : '—';
  @endphp

  @forelse($demanda->historicos as $h)
    @php
        $nome = optional($h->user)->name ?? 'Usuário não identificado';
        $foto = optional($h->user)->photo ? \Storage::url($h->user->photo) : asset('assets/images/admin.png');
        $acao = ucfirst($h->acao);
        $dest = $h->destinatario?->name ?? null;
    @endphp

    <div class="border-start border-3 ps-3 mb-4">
      <div class="d-flex align-items-center gap-2 mb-1">
        <img src="{{ $foto }}" class="rounded-circle" style="width:34px;height:34px;object-fit:cover;">
        <div>
          <strong>{{ $nome }}</strong>
          <small class="text-muted">— {{ $fmtRel($h->created_at) }}</small>
        </div>
      </div>

      <div class="ps-1">
        <p class="mb-1">
          <span class="text-capitalize text-primary">{{ e($acao) }}</span>
          @if($dest)
            <span class="text-secondary">para {{ e($dest) }}</span>
          @endif
        </p>
        @if(!empty($h->obs))
          <p class="mb-0 text-secondary">{{ e($h->obs) }}</p>
        @endif
      </div>
    </div>
  @empty
    <div class="text-secondary">Sem histórico registrado.</div>
  @endforelse
</div>

      </div>
  </div>
</div>
@endsection
