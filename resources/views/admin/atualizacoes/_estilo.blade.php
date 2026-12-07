{{-- Estilo das telas do Controle de atualizacoes (usa as variaveis do sgf-padrao.css). --}}
@push('styles')
<style>
    /* Numeros em linhas de 3 (na tela do controle, 2 linhas de 4: os tipos da cobranca e o que eles produziram) */
    .atv-numeros { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 20px; }
    .atv-numeros.atv-numeros-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    @media (max-width: 1199px) { .atv-numeros.atv-numeros-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 767px) { .atv-numeros { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .atv-numeros .sgf-kpi { min-height: 108px; }
    .atv-numeros .sgf-kpi.atv-ativo { border-color: var(--sgf-azul); box-shadow: inset 0 0 0 1px var(--sgf-azul), var(--sgf-sombra); }
    .atv-numeros .sgf-kpi.atv-ativo .sgf-kpi-rotulo { color: var(--sgf-azul); }

    .main-content-container table.table > tbody > tr.atv-dia > td {
        background: var(--sgf-superficie-3) !important; color: var(--sgf-texto-2);
        font-size: 12px; font-weight: 700; letter-spacing: .03em; text-transform: uppercase;
        padding-top: 9px !important; padding-bottom: 9px !important;
    }
    .atv-dia span { font-weight: 500; text-transform: none; letter-spacing: 0; color: var(--sgf-texto-3); margin-left: 6px; }
    tr.atv-clicavel { cursor: pointer; }
    .atv-titulo { font-weight: 600; color: var(--sgf-texto); }
    .atv-sub { color: var(--sgf-texto-3); font-size: 12.5px; line-height: 1.4; }
    .atv-contas { display: flex; flex-wrap: wrap; gap: 4px 14px; margin-top: 5px; font-size: 12px; color: var(--sgf-texto-2); }
    .atv-contas i { color: var(--sgf-azul); margin-right: 2px; }
    .atv-uri { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; color: var(--sgf-texto-2); word-break: break-all; }
    a.atv-uri:hover { color: var(--sgf-azul); }
    .atv-itens { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 11.5px; color: var(--sgf-texto-2); }
    .atv-falta { color: var(--sgf-tom-vermelho); font-weight: 600; }
    a.atv-sub { font-weight: 500; color: var(--sgf-texto-3); text-decoration: none; }
    a.atv-sub:hover { color: var(--sgf-azul); text-decoration: underline; }
    .atv-telas { line-height: 1.6; }
    .atv-telas a { font-weight: 500; }
    .atv-telas > div + div { margin-top: 2px; }
    .atv-conta { display: inline-flex; align-items: center; justify-content: center; min-width: 30px; height: 26px; padding: 0 8px;
        border-radius: 99px; background: var(--sgf-tom-verde-bg); color: var(--sgf-tom-verde); font-weight: 700; font-size: 13px; }
    .atv-arquivo { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 11.5px; color: var(--sgf-texto-3);
        margin-top: 2px; overflow-wrap: anywhere; }
    a.atv-abrir { color: var(--sgf-texto-3); margin-left: 2px; font-weight: 400; }
    a.atv-abrir:hover { color: var(--sgf-azul); }
    .atv-nowrap { white-space: nowrap; }
    .atv-quebra, .atv-itens { overflow-wrap: anywhere; }

    /* Cobranca */
    .atv-valor { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; font-weight: 600; color: var(--sgf-texto); }
    .atv-quando { white-space: nowrap; color: var(--sgf-texto-2); font-size: 12.5px; font-variant-numeric: tabular-nums; }
    .main-content-container table.table > tbody > tr.atv-total > td { background: var(--sgf-superficie-3) !important; font-weight: 700; color: var(--sgf-texto); }
    .atv-cobranca td { vertical-align: top; }
    .atv-cobranca .atv-titulo .sgf-etiqueta { vertical-align: 1px; }
    .atv-icone-roxo { color: var(--sgf-tom-roxo); } .atv-icone-azul { color: var(--sgf-azul); } .atv-icone-verde { color: var(--sgf-tom-verde); }
    .atv-icone-ciano { color: var(--sgf-tom-ciano); } .atv-icone-laranja { color: var(--sgf-tom-laranja); }
    .atv-precos { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px 20px; }
    @media (max-width: 1199px) { .atv-precos { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 767px) { .atv-precos { grid-template-columns: 1fr; } }
    .atv-precos .input-group-text { font-size: 12.5px; color: var(--sgf-texto-3); }
    .atv-preco-tipo { font-size: 11.5px; color: var(--sgf-texto-3); font-weight: 600; margin-top: 3px; }

    /* Formulario */
    .atv-tipo { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
    @media (max-width: 1199px) { .atv-tipo { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 767px) { .atv-tipo { grid-template-columns: 1fr; } }
    .atv-tipo label { display: flex; gap: 10px; align-items: flex-start; padding: 12px 14px; cursor: pointer;
        border: 1px solid var(--sgf-borda-card); border-radius: 10px; background: var(--sgf-superficie); }
    .atv-tipo label:hover { border-color: var(--sgf-azul); }
    .atv-tipo input { margin-top: 3px; }
    .atv-tipo input:checked + span strong { color: var(--sgf-azul); }
    .atv-tipo label:has(input:checked) { border-color: var(--sgf-azul); box-shadow: inset 0 0 0 1px var(--sgf-azul); }
    .atv-tipo small { display: block; color: var(--sgf-texto-3); font-size: 12px; }
    .atv-linhas .atv-linha { display: grid; gap: 8px; align-items: start; padding: 10px 0; border-bottom: 1px dashed var(--sgf-borda-card); }
    .atv-linhas .atv-linha:last-child { border-bottom: 0; }
    .atv-linhas[data-tipo=telas] .atv-linha { grid-template-columns: minmax(0, 1.6fr) minmax(0, 1.2fr) minmax(0, 1.6fr) 170px 76px; }
    /* Relatorio em duas linhas: relatorio, arquivo, formato, tipo | telas onde fica, endereco */
    .atv-linhas[data-tipo=relatorios] .atv-linha {
        grid-template-columns: minmax(0, 1.4fr) minmax(0, 1.6fr) 120px 180px 76px;
        grid-template-areas: "nome arquivo formato tipo acoes" "telas telas endereco endereco .";
    }
    .atv-linhas[data-tipo=relatorios] .atv-linha > :nth-child(1) { grid-area: nome; }
    .atv-linhas[data-tipo=relatorios] .atv-linha > :nth-child(2) { grid-area: arquivo; }
    .atv-linhas[data-tipo=relatorios] .atv-linha > :nth-child(3) { grid-area: telas; }
    .atv-linhas[data-tipo=relatorios] .atv-linha > :nth-child(4) { grid-area: endereco; }
    .atv-linhas[data-tipo=relatorios] .atv-linha > :nth-child(5) { grid-area: formato; }
    .atv-linhas[data-tipo=relatorios] .atv-linha > :nth-child(6) { grid-area: tipo; }
    .atv-linhas[data-tipo=relatorios] .atv-linha > :nth-child(7) { grid-area: acoes; }
    .atv-campo-arquivo { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px !important; }
    /* Banco em duas linhas: mudanca, tabela, colunas | para que serve, arquivo SQL, aplicado em */
    .atv-linhas[data-tipo=banco] .atv-linha {
        grid-template-columns: 160px minmax(0, 1fr) minmax(0, 1.6fr) 150px 76px;
        grid-template-areas: "acao tabela itens itens acoes" "desc desc arquivo aplicado .";
    }
    .atv-linhas[data-tipo=banco] .atv-linha > :nth-child(1) { grid-area: acao; }
    .atv-linhas[data-tipo=banco] .atv-linha > :nth-child(2) { grid-area: tabela; }
    .atv-linhas[data-tipo=banco] .atv-linha > :nth-child(3) { grid-area: itens; }
    .atv-linhas[data-tipo=banco] .atv-linha > :nth-child(4) { grid-area: desc; }
    .atv-linhas[data-tipo=banco] .atv-linha > :nth-child(5) { grid-area: arquivo; }
    .atv-linhas[data-tipo=banco] .atv-linha > :nth-child(6) { grid-area: aplicado; }
    .atv-linhas[data-tipo=banco] .atv-linha > :nth-child(7) { grid-area: acoes; }
    @media (max-width: 991px) {
        .atv-linhas .atv-linha { grid-template-columns: 1fr !important; grid-template-areas: none !important; }
        .atv-linhas .atv-linha > * { grid-area: auto !important; }
    }
    .atv-linha .form-control, .atv-linha .form-select { font-size: 13px; min-height: 38px; }
    .atv-linha-acoes { display: flex; gap: 4px; }
    .atv-linhas-cab { display: grid; gap: 8px; font-size: 11px; font-weight: 600; letter-spacing: .03em; text-transform: uppercase; color: var(--sgf-texto-3); }
    .atv-linhas[data-tipo=telas] + .atv-mais, .atv-linhas + .atv-mais { margin-top: 10px; }
    @media (max-width: 991px) { .atv-linhas-cab { display: none !important; } }
    .atv-oculto { display: none !important; }
    .atv-ajuda { font-size: 12.5px; color: var(--sgf-texto-3); margin: 0 0 6px; }
    .atv-commit { display: flex; gap: 10px; align-items: baseline; padding: 6px 0; border-bottom: 1px dashed var(--sgf-borda-card); font-size: 13px; }
    .atv-commit:last-child { border-bottom: 0; }
    .atv-numeros.atv-numeros-auto { grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); }
    .atv-nao-salvo { display: none; color: #b45309; font-weight: 600; font-size: 13px; }
    .atv-barra-negociar.is-alterado { border-color: #f59e0b; background: #fffbeb; }
    .atv-barra-negociar.is-alterado .atv-nao-salvo { display: inline-flex; align-items: center; gap: 4px; }
    .atv-negociado { max-width: 120px; margin-left: auto; }
    .atv-riscado { text-decoration: line-through; color: #94a3b8 !important; }
    .atv-desconto { color: #c2410c !important; }
    .atv-barra-negociar { position: sticky; bottom: 12px; z-index: 5; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;
        margin: 0 0 16px; padding: 10px 14px; border: 1px solid #dbe3ee; border-radius: 12px; background: rgba(255, 255, 255, .96); box-shadow: 0 6px 20px rgba(15, 23, 42, .10); }
</style>
@endpush
