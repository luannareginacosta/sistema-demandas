@php
  $fmtDate     = fn($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '—';
  $fmtDateTime = fn($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y H:i') : '—';
  $phoneDigits = fn($t) => $t ? preg_replace('/\D/','', $t) : null;
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Ordem de Serviço - {{ e($demanda->protocolo ?? '—') }}</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
  :root {
    --text:#1b1d1f;
    --muted:#6c757d;
    --line:#dee2e6;
    --brand:#0d6efd;
    --bg-soft:#f8f9fa;
  }
  * { box-sizing:border-box; }
  body {
    font-family: "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    color: var(--text);
    margin: 0;
    background: #fff;
  }
  .sheet {
    width: 210mm;
    min-height: 297mm;
    padding: 20mm 15mm;
    margin: 0 auto;
  }

  /* HEADER */
  header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 10px;
    border-bottom: 3px solid var(--brand);
  }
  .brand h1 {
    font-size: 20px;
    margin: 0;
    color: var(--brand);
  }
  .brand small {
    display: block;
    color: var(--muted);
  }
  .rightbox {
    text-align: right;
    font-size: 13px;
    color: var(--muted);
  }
  .rightbox .proto {
    font-weight: bold;
    font-size: 15px;
    color: var(--text);
  }

  /* TITLES */
  h2.section {
    font-size: 15px;
    border-bottom: 1px solid var(--line);
    padding-bottom: 4px;
    margin-top: 18px;
    color: var(--brand);
  }

  /* GRID */
  .grid {
    display: grid;
    grid-template-columns: repeat(12, 1fr);
    gap: 6px 12px;
  }
  .col-12 { grid-column: span 12; }
  .col-6  { grid-column: span 6; }
  .col-4  { grid-column: span 4; }
  .col-3  { grid-column: span 3; }
  .lbl {
    font-size: 11px;
    color: var(--muted);
    margin-bottom: 2px;
  }
  .val {
    font-size: 13px;
  }

  /* BADGE STATUS */
  .badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 50px;
    font-size: 11px;
    border: 1px solid transparent;
    font-weight: 500;
  }
  .status-pendente   { background:#fff8e1; color:#a67900; border-color:#ffe082; }
  .status-encaminhado{ background:#e3f2fd; color:#1565c0; border-color:#90caf9; }
  .status-standby    { background:#eceff1; color:#37474f; border-color:#cfd8dc; }
  .status-concluido  { background:#e8f5e9; color:#2e7d32; border-color:#a5d6a7; }

  /* BOXES */
  .box {
    border: 1px solid var(--line);
    border-radius: 8px;
    padding: 10px 12px;
    background: var(--bg-soft);
  }

  /* DESCRIPTION */
  .desc {
    border: 1px solid var(--line);
    border-radius: 8px;
    padding: 12px;
    font-size: 13px;
    line-height: 1.5;
    background: #fff;
    white-space: pre-line;
  }

  /* TABLE */
  table.tbl {
    width: 100%;
    border-collapse: collapse;
    margin-top: 6px;
    font-size: 13px;
  }
  .tbl th, .tbl td {
    border: 1px solid var(--line);
    padding: 8px;
  }
  .tbl th {
    background: var(--bg-soft);
    text-align: left;
  }

  /* SIGNATURES */
  .signs {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20mm;
    margin-top: 25mm;
  }
  .sign {
    text-align: center;
    font-size: 13px;
  }
  .sign .line {
    border-top: 1px solid var(--text);
    margin: 30px 0 4px;
  }

  .footer {
    margin-top: 15mm;
    font-size: 11px;
    color: var(--muted);
    text-align: center;
    border-top: 1px solid var(--line);
    padding-top: 5mm;
  }

  @page { size: A4; margin: 10mm; }
  @media print {
    .sheet { padding: 0; }
  }
</style>
</head>
<body>
  <div class="sheet">
    {{-- HEADER --}}
    <header>
      <div class="brand">
        <h1>Ordem de Serviço</h1>
        <small>Gerada em {{ $fmtDateTime(now()) }}</small>
      </div>
      <div class="rightbox">
        <div>Protocolo:</div>
        <div class="proto">
          {{ e($demanda->protocolo ?? ('DEM-' . str_pad((string)$demanda->id, 5, '0', STR_PAD_LEFT))) }}
        </div>
        @php
          $st = strtolower($demanda->status ?? '');
          $class = match($st){
            'pendente'   => 'status-pendente',
            'encaminhado'=> 'status-encaminhado',
            'standby'    => 'status-standby',
            'concluido'  => 'status-concluido',
            default      => ''
          };
        @endphp
        <div>Status: <span class="badge {{ $class }}">{{ strtoupper($demanda->status ?? '—') }}</span></div>
      </div>
    </header>

    {{-- DADOS PRINCIPAIS --}}
    <section>
      <h2 class="section">Identificação</h2>
      <div class="grid">
        <div class="col-12">
          <div class="lbl">Título da Demanda</div>
          <div class="val" style="font-weight:600;font-size:15px;">{{ e($demanda->titulo ?? '—') }}</div>
        </div>
        <div class="col-3"><div class="lbl">Início</div><div class="val">{{ $fmtDate($demanda->data_inicio) }}</div></div>
        <div class="col-3"><div class="lbl">Término</div><div class="val">{{ $fmtDate($demanda->data_fim) }}</div></div>
        <div class="col-3"><div class="lbl">Duração</div><div class="val">{{ $demanda->qtde_dias ? $demanda->qtde_dias.' dias' : '—' }}</div></div>
        <div class="col-3"><div class="lbl">ID</div><div class="val">#{{ $demanda->id }}</div></div>
      </div>
    </section>

    {{-- SECRETARIA / SETOR / RESPONSÁVEL --}}
    <section>
      <h2 class="section">Alocação</h2>
      <div class="grid">
        <div class="col-6">
          <div class="lbl">Secretaria</div>
          <div class="val">{{ $demanda->setor?->secretaria?->nome ?? '—' }}</div>
        </div>
        <div class="col-6">
          <div class="lbl">Setor</div>
          <div class="val">
            {{ $demanda->setor?->nome ?? '—' }}
            @if($demanda->setor?->sigla)
              <small>({{ $demanda->setor->sigla }})</small>
            @endif
          </div>
        </div>
        <div class="col-12">
          <div class="lbl">Responsável</div>
          <div class="val">{{ $demanda->responsavel?->name ?? '—' }}</div>
        </div>
      </div>
    </section>

    {{-- SOLICITANTE (mantém endereço do solicitante) --}}
    <section>
      <h2 class="section">Solicitante</h2>
      @if($demanda->solicitante)
        @php $s = $demanda->solicitante; @endphp
        <div class="grid">
          <div class="col-6">
            <div class="lbl">Nome</div>
            <div class="val">{{ e($s->nome) }}</div>
          </div>
          <div class="col-6">
            <div class="lbl">Apelido</div>
            <div class="val">{{ e($s->apelido ?? '—') }}</div>
          </div>
          <div class="col-6">
            <div class="lbl">Telefone</div>
            <div class="val">
              @if(!empty($s->telefone))
                @php $tel = $phoneDigits($s->telefone); @endphp
                @if($tel)
                  <a href="tel:{{ $tel }}">{{ e($s->telefone) }}</a>
                @else
                  {{ e($s->telefone) }}
                @endif
              @else
                —
              @endif
            </div>
          </div>
          <div class="col-6">
            <div class="lbl">CPF</div>
            <div class="val">{{ e($s->cpf ?? '—') }}</div>
          </div>
          @if(!empty($s->endereco))
            <div class="col-12">
              <div class="lbl">Endereço</div>
              <div class="val">{{ e($s->endereco) }}</div>
            </div>
          @endif
        </div>
      @else
        <div class="box">Nenhum solicitante vinculado.</div>
      @endif
    </section>

    {{-- ENDEREÇO DA DEMANDA (novo bloco sempre visível) --}}
    <section>
      <h2 class="section">Local de Atendimento</h2>
      <div class="grid">
        <div class="col-12">
          <div class="lbl">Endereço da Solicitação</div>
          <div class="val">{{ e($demanda->endereco ?? '—') }}</div>
        </div>
      </div>
    </section>

    {{-- DESCRIÇÃO --}}
    <section>
      <h2 class="section">Descrição / Escopo</h2>
      <div class="desc">{{ $demanda->descricao ? e($demanda->descricao) : '—' }}</div>
    </section>

    {{-- OBSERVAÇÕES (novo bloco) --}}
    @if(!empty($demanda->obs))
      <section>
        <h2 class="section">Observações</h2>
        <div class="desc">{{ e($demanda->obs) }}</div>
      </section>
    @endif

    {{-- CHECKLIST --}}
    <section>
      <h2 class="section">Checklist</h2>
      @if($demanda->checklists && $demanda->checklists->count())
        <table class="tbl">
          <thead>
            <tr>
              <th>#</th>
              <th>Item</th>
              <th>Status</th>
              <th>Criado</th>
              <th>Atualizado</th>
            </tr>
          </thead>
          <tbody>
            @foreach($demanda->checklists as $i => $it)
              <tr>
                <td>{{ $i+1 }}</td>
                <td>{{ e($it->item) }}</td>
                <td>{{ $it->feito ? 'Feito' : 'Pendente' }}</td>
                <td>{{ $fmtDateTime($it->created_at) }}</td>
                <td>{{ $it->updated_at && $it->updated_at != $it->created_at ? $fmtDateTime($it->updated_at) : '—' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @else
        <div class="box">Sem itens de checklist.</div>
      @endif
    </section>

    {{-- ANEXOS --}}
    <section>
      <h2 class="section">Arquivos Anexados</h2>
      @if($demanda->arquivos && $demanda->arquivos->count())
        <table class="tbl">
          <thead>
            <tr>
              <th>Arquivo</th>
              <th>Data</th>
              <th>Usuário</th>
            </tr>
          </thead>
          <tbody>
            @foreach($demanda->arquivos as $f)
              <tr>
                <td>{{ e($f->nome_original ?? basename($f->path)) }}</td>
                <td>{{ $fmtDateTime($f->created_at) }}</td>
                <td>{{ e($f->user?->name ?? '—') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @else
        <div class="box">Nenhum arquivo anexado.</div>
      @endif
    </section>

    {{-- ASSINATURAS --}}
    <section class="signs">
      <div class="sign">
        <div class="line"></div>
        <div>Responsável pela Execução</div>
        <div class="muted">{{ $demanda->responsavel?->name ?? '—' }}</div>
      </div>
      <div class="sign">
        <div class="line"></div>
        <div>Visto / Aprovação</div>
        <div class="muted">{{ $demanda->setor?->nome ? 'Setor: '.$demanda->setor->nome : '—' }}</div>
      </div>
    </section>

    <div class="footer">
      Documento gerado automaticamente pelo sistema • Ordem de Serviço referente à Demanda #{{ $demanda->id }}
    </div>
  </div>

  @if(request()->boolean('print'))
    <script>
      window.addEventListener('load', () => setTimeout(() => window.print(), 150));
    </script>
  @endif
</body>
</html>
