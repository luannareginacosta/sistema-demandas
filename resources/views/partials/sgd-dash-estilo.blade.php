{{-- Estilo comum da tela inicial e do dashboard --}}
<style>
  .sgd-dash{display:flex;flex-direction:column;gap:20px;color:#1c2b22;margin-bottom:24px}
  .sgd-dash a{text-decoration:none}
  .sgd-topo{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px}
  .sgd-sub{margin:0 0 4px;font-size:14px;color:#5b6b62}
  .sgd-ola{margin:0;font-size:30px;font-weight:600;color:#10291b}
  .sgd-resumo{margin:6px 0 0;font-size:15px;color:#334139}
  .sgd-alerta{color:#9a3412}
  .sgd-acoes{display:flex;gap:10px;flex-wrap:wrap}
  .sgd-btn{display:inline-flex;align-items:center;gap:6px;height:44px;padding:0 18px;border-radius:10px;font-weight:600;font-size:15px}
  .sgd-btn-pri{background:#15803d;color:#fff!important}.sgd-btn-pri:hover{background:#166534}
  .sgd-btn-sec{background:#fff;color:#14532d!important;border:1px solid #cfd8d3}.sgd-btn-sec:hover{border-color:#15803d}
  .sgd-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px}
  .sgd-card{background:#fff;border:1px solid #e3e8e5;border-radius:14px;padding:18px;display:flex;flex-direction:column;gap:8px}
  .sgd-card-destaque{border-color:#f3c9a8}
  .sgd-card-destaque .sgd-card-tit{color:#7c2d12}
  .sgd-card-cab{display:flex;justify-content:space-between;align-items:center}
  .sgd-card-tit{font-size:14px;font-weight:500;color:#334139}
  .sgd-card-num{font-size:34px;font-weight:700;color:#10291b;line-height:1.1}
  .sgd-card-txt{font-size:13px;color:#5b6b62}
  .sgd-ico{width:38px;height:38px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:20px}
  .sgd-ico-laranja{background:#fde7d7;color:#c2410c}.sgd-ico-azul{background:#e0eefc;color:#1d4ed8}
  .sgd-ico-roxo{background:#ece9fe;color:#6d28d9}.sgd-ico-verde{background:#e3f4e8;color:#15803d}
  .sgd-link{font-size:13px;font-weight:600;color:#15803d}.sgd-link:hover{color:#14532d}
  .sgd-link-alerta{color:#c2410c}
  .sgd-faixa{background:#14532d;color:#fff;border-radius:14px;padding:18px 22px;display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px}
  .sgd-faixa div{display:flex;flex-direction:column;gap:2px}
  .sgd-faixa span{font-size:13px;color:#c7e6d2}.sgd-faixa strong{font-size:24px;font-weight:700}
  .sgd-linha{display:flex;flex-wrap:wrap;gap:16px}
  .sgd-box{flex:1 1 300px;background:#fff;border:1px solid #e3e8e5;border-radius:14px;padding:20px;display:flex;flex-direction:column;gap:14px;min-width:0}
  .sgd-box-largo{flex:2 1 460px}
  .sgd-box-cab{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
  .sgd-box-cab h2{margin:0;font-size:16px;font-weight:600;color:#1c2b22}
  .sgd-box-cab span{font-size:13px;color:#5b6b62}
  .sgd-barras{height:220px;display:flex;align-items:flex-end;gap:8px;border-bottom:1px solid #e3e8e5;padding-bottom:6px}
  .sgd-barra{flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;min-width:0}
  .sgd-barra-col{width:100%;max-width:34px;background:#86c99c;border-radius:6px 6px 2px 2px}
  .sgd-barra:hover .sgd-barra-col{background:#15803d}
  .sgd-barra-val{font-size:11px;color:#334139}
  .sgd-barra-mes{font-size:11px;color:#5b6b62;text-transform:lowercase}
  .sgd-pilha{display:flex;height:14px;border-radius:99px;overflow:hidden;background:#eef1ef}
  .sgd-legenda{display:flex;flex-direction:column;gap:10px;font-size:14px}
  .sgd-legenda a{display:flex;align-items:center;gap:8px;color:#1c2b22}
  .sgd-quad{width:10px;height:10px;border-radius:3px}
  .sgd-leg-nome{flex:1}.sgd-leg-pct{width:52px;text-align:right;color:#5b6b62}
  .sgd-aviso{margin:0;font-size:13px;color:#7c2d12;background:#fff4ec;border-radius:10px;padding:10px 12px}
  .sgd-tabela{width:100%;border-collapse:collapse;font-size:14px;min-width:640px}
  .sgd-tabela th{padding:8px;font-size:12px;font-weight:500;color:#5b6b62;text-align:left}
  .sgd-tabela td{padding:10px 8px;border-top:1px solid #eef1ef}
  .sgd-forte{font-weight:600}.sgd-dias{color:#9a3412}
  .sgd-vazio{margin:0;color:#5b6b62;font-size:14px}
  /* Dashboard */
  .sgd-dash>.sgd-box{flex:none}
  .sgd-filtro{display:flex;flex-direction:column;gap:10px;align-items:flex-end}
  .sgd-atalhos,.sgd-datas{display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:flex-end}
  .sgd-pill{display:inline-flex;align-items:center;height:36px;padding:0 14px;border-radius:99px;border:1px solid #cfd8d3;background:#fff;color:#334139!important;font-size:14px;font-weight:500}
  .sgd-pill:hover{border-color:#15803d}
  .sgd-pill-ativo{background:#14532d;border-color:#14532d;color:#fff!important}
  .sgd-datas label{display:flex;align-items:center;gap:6px;font-size:14px;color:#5b6b62;margin:0}
  .sgd-datas input{height:44px;border:1px solid #cfd8d3;border-radius:10px;padding:0 10px;font:inherit;font-size:14px;color:#1c2b22;background:#fff}
  .sgd-pilha-alta{height:18px}
  .sgd-status-grade{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px}
  .sgd-status-item{display:flex;align-items:center;gap:8px;padding:10px 12px;border:1px solid #eef1ef;border-radius:10px;font-size:14px;color:#1c2b22!important}
  .sgd-status-item:hover{border-color:#cfd8d3;background:#fafbfa}
  .sgd-legenda-linha{display:flex;flex-wrap:wrap;gap:14px;font-size:13px;color:#5b6b62}
  .sgd-legenda-linha>span{display:inline-flex;align-items:center;gap:6px}
  .sgd-barras-altas{height:270px}
  .sgd-barra-pilha{width:100%;max-width:38px;display:flex;flex-direction:column;border-radius:6px 6px 2px 2px;overflow:hidden}
  .sgd-hbarras{display:flex;flex-direction:column;gap:12px}
  .sgd-hbarra{display:flex;flex-direction:column;gap:5px}
  .sgd-hbarra-cab{display:flex;justify-content:space-between;gap:10px;font-size:13px;color:#5b6b62}
  .sgd-hbarra-nome{color:#1c2b22;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .sgd-hbarra-cab strong{color:#1c2b22}
  .sgd-hbarra-trilho{display:flex;height:10px;border-radius:99px;overflow:hidden;background:#eef1ef}
  .sgd-nota{margin:0;font-size:12px;color:#5b6b62;display:flex;align-items:center;gap:6px}
  @media (max-width:768px){.sgd-filtro,.sgd-atalhos,.sgd-datas{align-items:flex-start;justify-content:flex-start}}
  .sgd-filtros{gap:16px}
  .sgd-filtros-grade{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
  .sgd-filtros-grade label{display:flex;flex-direction:column;gap:5px;font-size:13px;font-weight:500;color:#334139;margin:0}
  .sgd-filtros-grade select,.sgd-filtros-grade input{height:44px;border:1px solid #cfd8d3;border-radius:10px;padding:0 10px;font:inherit;font-size:14px;color:#1c2b22;background:#fff;width:100%}
  .sgd-filtros-grade select:focus,.sgd-filtros-grade input:focus{outline:2px solid #86c99c;border-color:#15803d}
  .sgd-filtros-acoes{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:flex-end}
  .sgd-filtros-acoes .sgd-link{margin-right:auto}
  button.sgd-btn{border:0;cursor:pointer}
  button.sgd-btn-sec{border:1px solid #cfd8d3}
</style>
