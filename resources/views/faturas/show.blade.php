@extends('layouts.template')

@section('title', 'Fatura Detalhada')
@section('title-barra', 'Detalhes da Fatura')
@section('topo', 'Visualização da Fatura')

@section('content')
<div class="container-fluid">
    <!-- Font Awesome 6.x (Versão mais estável via CDN) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
  {{-- Header + Ações --}}
    {{-- CABEÇALHO DA FATURA NO PADRÃO DASHBOARD --}}
    <div class="row g-3">
        <div class="col-12">
            <div class="card bg-white p-20 rounded-10 border border-white mb-4 shadow-sm">
                <div class="row align-items-center">
                    {{-- LADO ESQUERDO: INFO DA FATURA --}}
                    <div class="col-xxl-7 col-md-8">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-3">
                                <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 65px; height: 65px;">
                                    <i class="fa fa-file-invoice text-primary" style="font-size: 28px;"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h3 class="mb-1 text-secondary fs-16 fw-medium d-flex align-items-center gap-2">
                                    Nº Cliente: {{ $fatura->numero_do_cliente }}
                                    @php $isPago = strtoupper($fatura->VPago ?? 'N') === 'S'; @endphp
                                    <span class="fs-11 fw-bold px-2 py-1 rounded-pill {{ $isPago ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger' }}">
                                    {{ $isPago ? 'PAGO' : 'PENDENTE' }}
                                </span>
                                </h3>
                                <h2 class="fs-22 fw-bold mb-0 lh-1 text-secondary">
                                    Fatura: {{ $fatura->mes_ao ?? $fatura->mes_ano ?? '—' }}
                                </h2>
                                <div class="fs-13 text-muted mt-2 d-flex align-items-center gap-1">
                                    <i class="fa fa-building text-primary fs-14"></i>
                                    <span class="fw-medium text-dark">{{ $fatura->agrupamento->entidade ?? 'Não informada' }}</span>
                                    <span class="mx-1 opacity-50">•</span>
                                    <i class="fa fa-map-marker-alt text-primary fs-14"></i>
                                    <span class="text-truncate" style="max-width: 350px;" title="{{ $fatura->endereco }}">
                                    {{ $fatura->endereco ?: 'Endereço não disponível' }}
                                </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- LADO DIREITO: BOTÕES DE AÇÃO --}}
                    <div class="col-xxl-5 col-md-4 text-md-end mt-3 mt-md-0">
                        <div class="d-flex justify-content-md-end gap-2">
                            @if($fatura->arquivo)
                                <a href="{{ Storage::url($fatura->arquivo) }}" target="_blank"
                                   class="btn btn-primary btn-sm text-white px-3 shadow-none d-flex align-items-center fw-bold">
                                    <i class="fa fa-file-pdf me-2"></i> Ver PDF
                                </a>
                            @endif

                            <a href="{{ url()->previous() }}"
                               class="btn btn-outline-secondary btn-sm px-3 shadow-none d-flex align-items-center fw-bold border-gray">
                                <i class="fa fa-arrow-left me-2"></i> Voltar
                            </a>
                        </div>
                    </div>
                </div>

                {{-- LINHA DE STATS (VALORES) --}}
                <div class="row mt-4 pt-3 border-top border-border-color">
                    <div class="col-xxl-3 col-md-6 border-end-custom">
                        <div class="ps-10">
                            <p class="mb-1 fs-14 text-muted fw-medium">Valor Total</p>
                            <h3 class="fs-22 fw-bold mb-0 text-secondary">R$ {{ number_format((float)($fatura->valor_total ?? 0), 2, ',', '.') }}</h3>
                        </div>
                    </div>
                    <div class="col-xxl-3 col-md-6 border-end-custom">
                        <div class="ps-10">
                            <p class="mb-1 fs-14 text-muted fw-medium">Consumo</p>
                            <h3 class="fs-22 fw-bold mb-0 text-dark">
                                {{ number_format((float)($fatura->consumo_kwh ?? 0), 2, ',', '.') }} <small class="fs-13 fw-normal">kWh</small>
                            </h3>
                        </div>
                    </div>
                    <div class="col-xxl-3 col-md-6 border-end-custom">
                        <div class="ps-10">
                            <p class="mb-1 fs-14 text-muted fw-medium">Vencimento</p>
                            <h3 class="fs-22 fw-bold mb-0 text-primary">
                                {{ $fatura->data_vencimento ? \Carbon\Carbon::parse($fatura->data_vencimento)->format('d/m/Y') : '--/--/----' }}
                            </h3>
                        </div>
                    </div>
                    <div class="col-xxl-3 col-md-6">
                        <div class="ps-10">
                            <p class="mb-1 fs-14 text-muted fw-medium">Bandeira</p>
                            <h3 class="fs-22 fw-bold mb-0 text-secondary">{{ $fatura->bandeira ?: 'Verde' }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        {{-- Valor Total --}}
        <div class="col-12 col-md-3">
            <div class="card bg-white p-20 rounded-10 border border-white shadow-sm h-100">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <div class="rounded-circle bg-success bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                            <i class="fa fa-coins text-success fs-18"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1">
                        <p class="mb-1 fs-14 text-muted fw-medium">Valor Total</p>
                        <h3 class="fs-22 fw-bold mb-0 text-secondary">
                            R$ {{ number_format((float)($fatura->valor_total ?? 0), 2, ',', '.') }}
                        </h3>
                        <div class="fs-11 text-muted mt-1">
                            Venc: {{ $fatura->data_vencimento ? \Carbon\Carbon::parse($fatura->data_vencimento)->format('d/m/Y') : '—' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Consumo --}}
        <div class="col-12 col-md-3">
            <div class="card bg-white p-20 rounded-10 border border-white shadow-sm h-100">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                            <i class="fa fa-bolt text-primary fs-18"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1">
                        <p class="mb-1 fs-14 text-muted fw-medium">Consumo</p>
                        <h3 class="fs-22 fw-bold mb-0 text-secondary">
                            {{ number_format((float)($fatura->consumo_kwh ?? 0), 2, ',', '.') }} <small class="fs-13 fw-normal">kWh</small>
                        </h3>
                        <div class="fs-11 text-muted mt-1 text-truncate">
                            Média 12m: {{ number_format((float)($fatura->media_consumo_12_meses ?? 0), 2, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Custo Unitário (R$/kWh) --}}
        <div class="col-12 col-md-3">
            <div class="card bg-white p-20 rounded-10 border border-white shadow-sm h-100">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <div class="rounded-circle bg-warning bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                            <i class="fa fa-scale-balanced text-warning fs-18"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1">
                        <p class="mb-1 fs-14 text-muted fw-medium">R$/kWh</p>
                        @php
                            $kwh = (float)($fatura->consumo_kwh ?? 0);
                            $rkwh = $kwh > 0 ? ((float)$fatura->valor_total / $kwh) : null;
                        @endphp
                        <h3 class="fs-22 fw-bold mb-0 text-secondary">
                            {{ !is_null($rkwh) ? number_format($rkwh, 4, ',', '.') : '—' }}
                        </h3>
                        <div class="fs-11 text-muted mt-1">
                            Bandeira: {{ $fatura->bandeira ? strtoupper($fatura->bandeira) : 'VERDE' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Variação --}}
        <div class="col-12 col-md-3">
            <div class="card bg-white p-20 rounded-10 border border-white shadow-sm h-100">
                <div class="d-flex align-items-center">
                    @php
                        $kwhAnt = (float)($fatura->consumo_mes_ano_anterior ?? 0);
                        $varPct = is_numeric($fatura->percentual_aumento_consumo ?? null)
                                  ? (float)$fatura->percentual_aumento_consumo
                                  : (($kwhAnt>0 && $kwh>0) ? round((($kwh-$kwhAnt)/$kwhAnt)*100,2) : null);

                        $isUp = $varPct > 0;
                        $bgVar = is_null($varPct) ? 'bg-light' : ($isUp ? 'bg-danger' : 'bg-success');
                        $txtVar = is_null($varPct) ? 'text-muted' : ($isUp ? 'text-danger' : 'text-success');
                        $iconVar = is_null($varPct) ? 'fa-minus' : ($isUp ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down');
                    @endphp
                    <div class="flex-shrink-0 me-3">
                        <div class="rounded-circle {{ $bgVar }} bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                            <i class="fa {{ $iconVar }} {{ $txtVar }} fs-18"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1">
                        <p class="mb-1 fs-14 text-muted fw-medium">Vs. Ano Anterior</p>
                        <h3 class="fs-22 fw-bold mb-0 {{ $txtVar }}">
                            {{ is_null($varPct) ? '—' : number_format($varPct, 2, ',', '.') . '%' }}
                        </h3>
                        <div class="fs-11 text-muted mt-1">
                            Ant: {{ number_format($kwhAnt, 2, ',', '.') }} kWh
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<div class="row g-3 mb-3">
<div class="col-lg-12">

</div>

</div>

{{-- estilos auxiliares (leves, não conflitam com Bootstrap) --}}
<style>
  .kv-line{display:flex;align-items:center;justify-content:space-between;padding:.5rem .75rem;border:1px solid #eee;border-radius:.5rem}
  .kv-label{color:#6c757d;margin-right:1rem;display:flex;align-items:center}
  .kv-value{font-weight:600;color:#212529;text-align:right}
  .mini-tile{border:1px solid #eee;border-radius:.75rem;padding:.65rem .75rem}
  .mini-tile-label{color:#6c757d;margin-bottom:.15rem;display:flex;align-items:center}
  .mini-tile-value{font-weight:700;color:#212529}
  .mini-tile-hint{color:#949494;margin-top:.25rem}
</style>


{{-- Componentes do Valor + Análise de Consumo (layout Yash-like) --}}
<div class="row g-3 mb-3">

  @php
    $valorTotal = (float)($fatura->valor_total ?? 0);
    $adBand     = (float)($fatura->adicional_bandeira ?? 0);
    $dispTE     = (float)($fatura->custo_disp_te ?? 0);
    $dispTUSD   = (float)($fatura->custo_disp_tusd ?? 0);
    $retFed     = (float)($fatura->retencao_tributos_federais ?? 0);
    $somaTrib   = round((float)($fatura->tributosIndividuais?->sum('valor') ?? 0), 2);

    // mapa de componentes (ordem define a ordem na barra)
    $cmp = [
      ['key'=>'adBand', 'label'=>'Adicional de Bandeira',           'valor'=>$adBand,   'cls'=>'bg-danger'],
      ['key'=>'dispTE', 'label'=>'Custo Disp. TE',                  'valor'=>$dispTE,   'cls'=>'bg-primary'],
      ['key'=>'dispTD', 'label'=>'Custo Disp. TUSD',                'valor'=>$dispTUSD, 'cls'=>'bg-dark'],
      ['key'=>'retFed', 'label'=>'Retenção Tributos Federais',      'valor'=>$retFed,   'cls'=>'bg-secondary'],
      ['key'=>'impostos','label'=>'Impostos (PIS/COFINS/ICMS)',     'valor'=>$somaTrib, 'cls'=>'bg-info'],
    ];

    $sumCmp = array_sum(array_map(fn($c) => max(0, (float)$c['valor']), $cmp));
    $resto  = max(0, $valorTotal - $sumCmp);
    $temResto = $resto > 0.005; // arredondamento

    // função percentual segura em relação ao total da fatura
    $pct = function($v) use ($valorTotal){
      if ($valorTotal <= 0) return 0;
      return max(0, min(100, ($v / $valorTotal) * 100));
    };

    // Consumo / variação
    $kwh     = (float)($fatura->consumo_kwh ?? 0);
    $kwhAnt  = (float)($fatura->consumo_mes_ano_anterior ?? 0);
    $media12 = (float)($fatura->media_consumo_12_meses ?? 0);
    $rkwh    = $kwh > 0 ? ($valorTotal / $kwh) : null;

    $varPct  = is_numeric($fatura->percentual_aumento_consumo ?? null)
               ? (float)$fatura->percentual_aumento_consumo
               : (($kwhAnt>0 && $kwh>0) ? round((($kwh-$kwhAnt)/$kwhAnt)*100,2) : null);
    $varClass = is_null($varPct) ? 'text-secondary' : ($varPct>0 ? 'text-danger' : ($varPct<0 ? 'text-success' : 'text-secondary'));

    // gauge: atual vs média
    $gauge = 0;
    if ($media12 > 0) {
      $gauge = max(0, min(100, ($kwh / $media12) * 100));
    } elseif ($kwh > 0) {
      $gauge = 100; // sem média, mostra cheio
    }
  @endphp

  {{-- ESQUERDA: Composição do Valor (barra segmentada + legenda) --}}
<div class="col-lg-7">
    <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
        <div class="p-20">
            @php
                $valorTotal = (float)($fatura->valor_total ?? 0);
                $adBand     = (float)($fatura->adicional_bandeira ?? 0);
                $dispTE     = (float)($fatura->custo_disp_te ?? 0);
                $dispTUSD   = (float)($fatura->custo_disp_tusd ?? 0);
                $retFed     = (float)($fatura->retencao_tributos_federais ?? 0);
                $tributosCol = $fatura->tributosIndividuais ?? collect();
                $somaTrib    = round((float)$tributosCol->sum('valor'), 2);

                $cmpBase = [
                    ['key'=>'adBand',  'label'=>'Adicional de Bandeira',      'valor'=>$adBand,   'cls'=>'bg-danger'],
                    ['key'=>'dispTE',  'label'=>'Custo Disp. TE',             'valor'=>$dispTE,   'cls'=>'bg-primary'],
                    ['key'=>'dispTD',  'label'=>'Custo Disp. TUSD',           'valor'=>$dispTUSD, 'cls'=>'bg-dark'],
                    ['key'=>'retFed',  'label'=>'Retenção Tributos Federais', 'valor'=>$retFed,   'cls'=>'bg-secondary'],
                    ['key'=>'impostos','label'=>'Impostos (PIS/COFINS/ICMS)', 'valor'=>$somaTrib, 'cls'=>'bg-info'],
                ];

                $sumCmpBase = array_sum(array_map(fn($c) => max(0, (float)$c['valor']), $cmpBase));
                $resto      = max(0, $valorTotal - $sumCmpBase);
                $temResto   = $resto > 0.005;

                $pctTotal = fn($v) => ($valorTotal <= 0) ? 0 : max(0, min(100, ($v / $valorTotal) * 100));
            @endphp

            {{-- HEADER DO COMPONENTE --}}
            <div class="d-flex align-items-center justify-content-between mb-4">
                <h4 class="mb-0 fs-18 fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="fa fa-layer-group text-primary fs-16"></i> Composição do Valor
                </h4>
                <div class="text-end">
                    <span class="fs-12 text-muted d-block text-uppercase fw-medium">Valor Bruto</span>
                    <span class="fs-22 fw-bold text-secondary">R$ {{ number_format($valorTotal, 2, ',', '.') }}</span>
                </div>
            </div>

            {{-- BARRA DE PROGRESSO SEGMENTADA --}}
            <div class="progress rounded-pill mb-4" style="height: 12px; background-color: #f0f0f0;">
                @foreach($cmpBase as $c)
                    @if($c['valor'] > 0)
                        <div class="progress-bar {{ $c['cls'] }}"
                             style="width: {{ $pctTotal($c['valor']) }}%"
                             title="{{ $c['label'] }}"></div>
                    @endif
                @endforeach
                @if($temResto)
                    <div class="progress-bar bg-light border-start text-dark" style="width: {{ $pctTotal($resto) }}%"></div>
                @endif
            </div>

            {{-- GRID DE COMPONENTES --}}
            <div class="row g-3">
                @foreach($cmpBase as $c)
                    <div class="col-12 col-md-6 col-xxl-4">
                        <div class="d-flex align-items-center justify-content-between p-2 px-3 border border-light-subtle rounded-3 bg-light bg-opacity-25">
                            <div class="d-flex align-items-center gap-2">
                                <span class="d-inline-block rounded-circle {{ $c['cls'] }}" style="width: 10px; height: 10px;"></span>
                                <span class="fs-13 fw-medium text-secondary">{{ $c['label'] }}</span>
                            </div>
                            <div class="text-end">
                                <span class="fs-14 fw-bold text-dark d-block">R$ {{ number_format($c['valor'], 2, ',', '.') }}</span>
                                <span class="fs-11 text-muted">{{ number_format($pctTotal($c['valor']), 1, ',', '.') }}%</span>
                            </div>
                        </div>
                    </div>
                @endforeach

                @if($temResto)
                    <div class="col-12 col-md-6 col-xxl-4">
                        <div class="d-flex align-items-center justify-content-between p-2 px-3 border border-light-subtle rounded-3 bg-light bg-opacity-25">
                            <div class="d-flex align-items-center gap-2">
                                <span class="d-inline-block rounded-circle bg-light border border-secondary-subtle" style="width: 10px; height: 10px;"></span>
                                <span class="fs-13 fw-medium text-secondary">Outros Componentes</span>
                            </div>
                            <div class="text-end">
                                <span class="fs-14 fw-bold text-dark d-block">R$ {{ number_format($resto, 2, ',', '.') }}</span>
                                <span class="fs-11 text-muted">{{ number_format($pctTotal($resto), 1, ',', '.') }}%</span>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- SEÇÃO DE TRIBUTOS (OPCIONAL) --}}
            @if($somaTrib > 0)
                <div class="mt-4 pt-4 border-top border-border-color">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h5 class="fs-15 fw-bold text-dark mb-0">Detalhamento de Tributos</h5>
                        <span class="fs-12 fw-bold text-info bg-info bg-opacity-10 px-2 py-1 rounded">
                        Total: R$ {{ number_format($somaTrib, 2, ',', '.') }}
                    </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-borderless align-middle mb-0">
                            <thead class="bg-light bg-opacity-50">
                            <tr>
                                <th class="fs-11 text-uppercase text-secondary fw-medium ps-2">Imposto</th>
                                <th class="fs-11 text-uppercase text-secondary fw-medium text-end">Valor</th>
                                <th class="fs-11 text-uppercase text-secondary fw-medium text-end pe-2">Peso</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($tributosCol as $t)
                                <tr class="border-bottom border-light-subtle">
                                    <td class="ps-2 py-2">
                                        <span class="fs-13 text-dark fw-medium">{{ $t->nome ?? 'Tributo' }}</span>
                                    </td>
                                    <td class="text-end py-2">
                                        <span class="fs-13 fw-bold text-dark">R$ {{ number_format($t->valor, 2, ',', '.') }}</span>
                                    </td>
                                    <td class="text-end pe-2 py-2">
                                        <span class="fs-11 text-muted">{{ number_format($pctTotal($t->valor), 1, ',', '.') }}%</span>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div></div>

{{-- estilo do marcador de cor (se ainda não existir) --}}
<style>
  .dot{display:inline-block;width:10px;height:10px;border-radius:50%}
</style>


{{-- DIREITA: Análise de Consumo + Medição (unificados) --}}
<div class="col-lg-5">
    <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm h-100">
        <div class="p-20">
            {{-- CABEÇALHO DA ANÁLISE --}}
            <div class="d-flex align-items-center justify-content-between mb-4">
                <h4 class="mb-0 fs-18 fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="fa fa-chart-line text-primary fs-16"></i> Análise de Consumo
                </h4>
                <div class="text-end">
                    <span class="fs-11 text-muted d-block text-uppercase fw-medium">Custo Unitário</span>
                    <span class="fs-15 fw-bold text-secondary">R$ {{ !is_null($rkwh) ? number_format($rkwh, 4, ',', '.') : '—' }} <small class="fs-11 fw-normal">/kWh</small></span>
                </div>
            </div>

            {{-- GAUGE ATUAL VS MÉDIA --}}
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-end mb-2">
                    <div>
                        <span class="fs-13 fw-bold text-dark d-block">Atual vs. Média 12m</span>
                        <span class="fs-11 text-muted">Desempenho energético do período</span>
                    </div>
                    <span class="fs-14 fw-bold {{ $gauge >= 100 ? 'text-danger' : 'text-success' }}">
                    {{ number_format($gauge, 0, ',', '.') }}%
                </span>
                </div>
                <div class="progress rounded-pill" style="height: 10px; background-color: #f0f0f0;">
                    <div class="progress-bar {{ $gauge >= 100 ? 'bg-danger' : 'bg-success' }}"
                         role="progressbar"
                         style="width: {{ number_format(min($gauge, 100), 2, '.', '') }}%"></div>
                </div>
            </div>

            {{-- GRID DE RESUMO RÁPIDO --}}
            <div class="row g-2 mb-4">
                <div class="col-6">
                    <div class="p-2 px-3 border border-light-subtle rounded-3 bg-light bg-opacity-25">
                        <span class="fs-11 text-muted d-block">Média 12m</span>
                        <span class="fs-14 fw-bold text-dark">{{ number_format($media12, 2, ',', '.') }} <small class="fw-normal">kWh</small></span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-2 px-3 border border-light-subtle rounded-3 bg-light bg-opacity-25">
                        <span class="fs-11 text-muted d-block">Ano Anterior</span>
                        <span class="fs-14 fw-bold text-dark">{{ number_format($kwhAnt, 2, ',', '.') }} <small class="fw-normal">kWh</small></span>
                    </div>
                </div>
            </div>

            {{-- ALERTAS INTELIGENTES --}}
            @if(!is_null($varPct))
                @if($varPct >= 25)
                    <div class="d-flex align-items-center gap-3 p-3 mb-4 rounded-10 bg-danger bg-opacity-10 border border-danger border-opacity-10">
                        <i class="fa fa-triangle-exclamation text-danger fs-20"></i>
                        <div class="fs-12 text-danger lh-sm">
                            <strong>Atenção:</strong> Aumento de {{ number_format($varPct, 1, ',', '.') }}% identificado. Verifique possíveis fugas ou novos equipamentos.
                        </div>
                    </div>
                @elseif($varPct <= -15)
                    <div class="d-flex align-items-center gap-3 p-3 mb-4 rounded-10 bg-success bg-opacity-10 border border-success border-opacity-10">
                        <i class="fa fa-circle-check text-success fs-20"></i>
                        <div class="fs-12 text-success lh-sm">
                            <strong>Eficiência:</strong> Redução de {{ number_format($varPct, 1, ',', '.') }}% no consumo. Parabéns pela gestão!
                        </div>
                    </div>
                @endif
            @endif

            <hr class="border-border-color my-4">

            {{-- SEÇÃO DE MEDIÇÃO / LEITURA --}}
            <h4 class="mb-3 fs-15 fw-bold text-dark d-flex align-items-center gap-2">
                <i class="fa fa-gauge-high text-primary fs-14"></i> Dados da Medição
            </h4>

            <div class="table-responsive">
                <table class="table table-sm table-borderless align-middle mb-0">
                    <tbody>
                    {{-- Nº Medidor e Fator --}}
                    <tr class="border-bottom border-light-subtle">
                        <td class="py-2 ps-0">
                            <span class="fs-11 text-muted d-block text-uppercase fw-medium">Nº Medidor</span>
                            <span class="fs-13 fw-bold text-dark">{{ $fatura->numero_medidor ?: '—' }}</span>
                        </td>
                        <td class="py-2 text-end pe-0">
                            <span class="fs-11 text-muted d-block text-uppercase fw-medium">Fator Mult.</span>
                            <span class="fs-13 fw-bold text-dark">{{ isset($fatura->fator_multiplicador) ? number_format((float)$fatura->fator_multiplicador, 3, ',', '.') : '1,000' }}</span>
                        </td>
                    </tr>
                    {{-- Leitura Anterior --}}
                    <tr class="border-bottom border-light-subtle">
                        <td class="py-3 ps-0">
                            <span class="fs-11 text-muted d-block text-uppercase fw-medium">Leitura Anterior</span>
                            <span class="fs-14 fw-bold text-dark">{{ isset($fatura->leitura_anterior) ? number_format((float)$fatura->leitura_anterior, 2, ',', '.') : '—' }}</span>
                        </td>
                        <td class="py-3 text-end pe-0">
                            <span class="fs-11 text-muted d-block text-uppercase fw-medium">Data Anterior</span>
                            <span class="fs-13 fw-bold text-dark">
                                {{ !empty($fatura->data_leitura_inicial) ? \Carbon\Carbon::parse($fatura->data_leitura_inicial)->format('d/m/Y') : '—' }}
                            </span>
                        </td>
                    </tr>
                    {{-- Leitura Atual --}}
                    <tr>
                        <td class="py-3 ps-0">
                            <span class="fs-11 text-muted d-block text-uppercase fw-medium">Leitura Atual</span>
                            <span class="fs-14 fw-bold text-dark text-primary">{{ isset($fatura->leitura_medidor) ? number_format((float)$fatura->leitura_medidor, 2, ',', '.') : '—' }}</span>
                        </td>
                        <td class="py-3 text-end pe-0">
                            <span class="fs-11 text-muted d-block text-uppercase fw-medium">Data Atual</span>
                            <span class="fs-13 fw-bold text-dark">
                                {{ !empty($fatura->data_leitura) ? \Carbon\Carbon::parse($fatura->data_leitura)->format('d/m/Y') : '—' }}
                            </span>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>

            {{-- BADGES DE RESUMO FINAL --}}
            <div class="mt-4 d-flex flex-wrap gap-2">
                @if(!empty($fatura->bandeira))
                    <span class="fs-11 fw-bold text-secondary bg-light px-3 py-1 rounded-pill border">
                    <i class="fa fa-flag text-warning me-1"></i> {{ strtoupper($fatura->bandeira) }}
                </span>
                @endif
                <span class="fs-11 fw-bold text-primary bg-primary bg-opacity-10 px-3 py-1 rounded-pill border border-primary border-opacity-10">
                <i class="fa fa-bolt me-1"></i> {{ number_format($kwh, 2, ',', '.') }} kWh CONSUMIDOS
            </span>
            </div>
        </div>
    </div></div>

{{-- estilos (caso ainda não tenham sido incluídos) --}}
<style>
  .mini-tile{border:1px solid #eee;border-radius:.75rem;padding:.65rem .75rem}
  .mini-tile-label{color:#6c757d;margin-bottom:.15rem;display:flex;align-items:center}
  .mini-tile-value{font-weight:700;color:#212529}
  .mini-tile-hint{color:#949494;margin-top:.25rem}
</style>

</div>

{{-- estilos auxiliares --}}
<style>
  .dot { display:inline-block; width:10px; height:10px; border-radius:50%; }
</style>



    {{-- COMPROVANTE DE PAGAMENTO NO NOVO PADRÃO --}}
    @if(strtoupper($fatura->VPago ?? 'N') !== 'S')
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20">
                <div class="row align-items-center">
                    {{-- INFO E TÍTULO --}}
                    <div class="col-xxl-6 col-md-7">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-3">
                                <div class="rounded-circle bg-success bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="fa fa-cloud-upload-alt text-success fs-20"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h4 class="mb-0 fs-16 fw-bold text-dark">Confirmar Pagamento</h4>
                                <p class="mb-0 fs-12 text-muted">Anexe o comprovante bancário para atualizar o status da fatura.</p>
                            </div>
                        </div>
                    </div>

                    {{-- FORMULÁRIO --}}
                    <div class="col-xxl-6 col-md-5 mt-3 mt-md-0">
                        <form action="#" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="d-flex gap-2">
                                <div class="flex-grow-1">
                                    <input type="file" name="comprovante" id="fileComprovante"
                                           accept=".pdf,.jpg,.jpeg,.png"
                                           class="form-control form-control-sm border-light-subtle fs-12 py-2"
                                           required>
                                </div>
                                <button type="submit" class="btn btn-success btn-sm px-3 text-white shadow-none d-flex align-items-center fw-bold">
                                    <i class="fa fa-check-circle me-1"></i> Enviar
                                </button>
                            </div>
                            <div class="fs-10 text-muted mt-1 ps-1">
                                <i class="fa fa-info-circle"></i> PDF, JPG ou PNG (Máx. 2MB)
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>

{{-- toques visuais no estilo Yash Admin --}}
<style>
  .rounded-4 { border-radius: 16px; }
  .table-modern tbody tr:hover { background: #fafafa; }
  .icon-wrap { width: 44px; height: 44px; font-size: 18px; }
</style>
@endsection
