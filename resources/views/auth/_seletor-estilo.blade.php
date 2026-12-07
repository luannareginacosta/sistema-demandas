{{-- Estilo da tela de escolher o municipio (mesmo modelo do SGF, nas cores do SGDemandas) --}}
{{-- Estilo da tela de escolher a base e das paginas do administrativo (mesmo visual). --}}
    <style>
        :root {
            --picker-primary: #15803d;
            --picker-primary-dark: #14532d;
            --picker-ink: #172033;
            --picker-muted: #68738a;
            --picker-line: #e7ebf2;
            --picker-surface: #ffffff;
        }

        body {
            background: #f4f7fb !important;
        }

        .base-picker {
            min-height: 100vh;
            padding: 28px;
            color: var(--picker-ink);
            background:
                radial-gradient(circle at 8% 2%, rgba(21, 128, 61, .10), transparent 28%),
                radial-gradient(circle at 92% 100%, rgba(38, 189, 144, .08), transparent 25%),
                #f4f7fb;
        }

        .base-picker__shell {
            width: min(1080px, 100%);
            margin: 0 auto;
        }

        .base-picker__topbar {
            min-height: 68px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 56px;
        }

        .brand img {
            display: block;
            width: auto;
            height: 46px;
            object-fit: contain;
        }

        .user-actions, .user-summary {
            display: flex;
            align-items: center;
        }

        .user-actions { gap: 18px; }
        .user-summary { gap: 11px; }

        .user-summary__avatar {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            color: #fff;
            background: var(--picker-primary);
            font-size: 14px;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(21, 128, 61, .22);
        }

        .user-summary__text { display: grid; line-height: 1.3; }
        .user-summary__text strong { font-size: 13px; font-weight: 700; }
        .user-summary__text small { color: var(--picker-muted); font-size: 11px; }

        .logout-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 13px;
            border: 1px solid var(--picker-line);
            border-radius: 10px;
            color: #59647a;
            background: rgba(255, 255, 255, .72);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: .2s ease;
        }

        .logout-link:hover { color: #c43b4d; border-color: #f0cbd1; background: #fff; }

        .base-picker__content {
            padding: 42px;
            border: 1px solid rgba(222, 228, 238, .9);
            border-radius: 24px;
            background: rgba(255, 255, 255, .92);
            box-shadow: 0 24px 70px rgba(28, 45, 80, .09);
            backdrop-filter: blur(10px);
        }

        .base-picker__intro { max-width: 640px; margin-bottom: 32px; }
        .eyebrow {
            display: inline-block;
            margin-bottom: 10px;
            color: var(--picker-primary);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        .base-picker__intro h1 {
            margin: 0 0 10px;
            color: var(--picker-ink);
            font-size: clamp(28px, 4vw, 40px);
            font-weight: 750;
            letter-spacing: -.035em;
        }

        .base-picker__intro p {
            margin: 0;
            color: var(--picker-muted);
            font-size: 15px;
            line-height: 1.65;
        }

        .base-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .base-card {
            min-height: 104px;
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 19px;
            border: 1px solid var(--picker-line);
            border-radius: 16px;
            color: var(--picker-ink);
            background: var(--picker-surface);
            text-decoration: none;
            box-shadow: 0 2px 8px rgba(28, 45, 80, .025);
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
        }

        .base-card:hover {
            color: var(--picker-ink);
            border-color: rgba(21, 128, 61, .45);
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(21, 128, 61, .10);
        }

        .base-card__icon {
            width: 50px;
            height: 50px;
            flex: 0 0 50px;
            display: grid;
            place-items: center;
            overflow: hidden;
            border-radius: 13px;
            color: var(--picker-primary);
            background: #e8f5ec;
            font-size: 23px;
        }

        .base-card__icon img { width: 100%; height: 100%; object-fit: contain; padding: 7px; }
        .base-card__body { min-width: 0; display: grid; gap: 3px; flex: 1; }
        .base-card__body small { color: var(--picker-muted); font-size: 11px; text-transform: uppercase; letter-spacing: .06em; }
        .base-card__body strong { overflow: hidden; font-size: 15px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }

        .base-card__arrow {
            width: 30px;
            height: 30px;
            display: grid;
            place-items: center;
            border-radius: 9px;
            color: #8b95a8;
            background: #f6f8fb;
            transition: .2s ease;
        }

        .base-card:hover .base-card__arrow { color: #fff; background: var(--picker-primary); transform: translateX(2px); }
        .base-card--new { border-style: dashed; border-color: rgba(21, 128, 61, .38); background: #f6fbf7; }
        .base-card--new .base-card__icon { color: #fff; background: var(--picker-primary); }

        .base-picker__footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1px solid var(--picker-line);
            color: #8a94a7;
            font-size: 12px;
        }

        .base-picker__footer span { display: inline-flex; align-items: center; gap: 5px; }

        @media (max-width: 767px) {
            .base-picker { padding: 18px; }
            .base-picker__topbar { margin-bottom: 28px; }
            .brand img { height: 38px; }
            .user-summary__text { display: none; }
            .logout-link span { display: none; }
            .base-picker__content { padding: 26px 20px; border-radius: 18px; }
            .base-grid { grid-template-columns: 1fr; }
            .base-picker__footer { align-items: flex-start; flex-direction: column; }
        }

        /* Administrativo: pequeno, no meio do rodape (mesmo estilo do "Acesso seguro"); o clique
           troca o link pelo campo da senha */
        .base-picker__footer--tres { display: grid; grid-template-columns: 1fr auto 1fr; }
        .base-picker__footer--tres > :last-child { justify-self: end; }
        .picker-admin { display: inline-flex; align-items: center; gap: 5px; color: #8a94a7; font-size: 12px; text-decoration: none; cursor: pointer; }
        .picker-admin:hover { color: var(--picker-primary); }
        .picker-admin-area { display: flex; flex-direction: column; align-items: center; gap: 4px; }
        .picker-admin-senha { display: none; align-items: center; gap: 6px; margin: 0; }
        .picker-admin-area.is-aberto .picker-admin { display: none; }
        .picker-admin-area.is-aberto .picker-admin-senha { display: inline-flex; }
        .picker-admin-area:not(.is-aberto) .picker-admin-erro { display: none; }
        .picker-admin-senha input[type=password] { width: 180px; height: 30px; padding: 0 10px; border: 1px solid var(--picker-line); border-radius: 8px;
            color: var(--picker-ink); background: #fff; font-size: 12px; }
        .picker-admin-senha input[type=password]:focus { outline: 2px solid rgba(21, 128, 61, .3); border-color: var(--picker-primary); }
        .picker-admin-senha button { width: 30px; height: 30px; display: grid; place-items: center; padding: 0; border: 0; border-radius: 8px;
            color: #fff; background: var(--picker-primary); font-size: 15px; cursor: pointer; }
        .picker-admin-senha button:hover { background: var(--picker-primary-dark); }
        .picker-admin-erro { color: #b42318; font-size: 11.5px; }
        .picker-botao { padding: 10px 18px; border: 0; border-radius: 10px; color: #fff; background: var(--picker-primary); font-size: 14px; font-weight: 700; cursor: pointer; }
        .picker-botao:hover { background: var(--picker-primary-dark); }

        /* Paginas do administrativo */
        .picker-voltar { display: inline-flex; align-items: center; gap: 6px; padding: 9px 13px; border: 1px solid var(--picker-line); border-radius: 10px;
            color: #59647a; background: rgba(255, 255, 255, .72); font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; }
        .picker-voltar:hover { color: var(--picker-primary); border-color: rgba(21, 128, 61, .4); background: #fff; }
        .picker-aviso { margin: 0 0 20px; padding: 12px 15px; border-radius: 12px; font-size: 14px; line-height: 1.55; }
        .picker-aviso--verde { color: #14532d; background: #ecfdf3; border: 1px solid #bbf7d0; }
        .picker-aviso--vermelho { color: #7f1d1d; background: #fef2f2; border: 1px solid #fecaca; }
        .picker-aviso--amarelo { color: #713f12; background: #fefce8; border: 1px solid #fde68a; }
        .picker-aviso code { color: inherit; background: rgba(0, 0, 0, .06); padding: 1px 5px; border-radius: 5px; }
        .picker-campo { display: grid; gap: 6px; margin-bottom: 12px; }
        .picker-campo label { color: var(--picker-ink); font-size: 13px; font-weight: 600; }
        .picker-campo input { padding: 11px 13px; border: 1px solid var(--picker-line); border-radius: 10px; font-size: 14px; background: #fff; }
        .picker-campo input:focus { outline: 2px solid rgba(21, 128, 61, .35); border-color: var(--picker-primary); }
        .picker-erro { margin: 4px 0 0; color: #b42318; font-size: 13px; }

        /* Area administrativa (/administrativo) */
        .base-card__body em { color: var(--picker-muted); font-size: 13px; font-style: normal; line-height: 1.45; }
        .base-grid--3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .base-grid--3 .base-card__body strong { white-space: normal; }
        .adm-secao { margin-top: 36px; }
        .adm-secao__topo { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 14px; }
        .adm-secao__topo h2 { margin: 0 0 4px; color: var(--picker-ink); font-size: 19px; font-weight: 750; letter-spacing: -.02em; }
        .adm-secao__topo p { margin: 0; color: var(--picker-muted); font-size: 13px; }
        .adm-secao__topo div:last-child { display: flex; gap: 8px; flex-wrap: wrap; }
        .adm-bases { overflow: hidden; border: 1px solid var(--picker-line); border-radius: 16px; background: #fff; }
        .adm-base { display: grid; grid-template-columns: minmax(0, 1fr) 150px 110px 196px; align-items: center; gap: 14px;
            padding: 13px 18px; border-top: 1px solid var(--picker-line); }
        .adm-base:first-child { border-top: 0; }
        .adm-base--topo { padding: 10px 18px; color: var(--picker-muted); background: #f8fafc; font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        .adm-base--total { background: #f8fafc; }
        .adm-base__nome { min-width: 0; display: flex; align-items: center; gap: 12px; }
        .adm-base__nome .base-card__icon { width: 40px; height: 40px; flex-basis: 40px; border-radius: 11px; font-size: 19px; }
        .adm-base__nome div { min-width: 0; }
        .adm-base__nome strong { display: block; overflow: hidden; font-size: 14px; text-overflow: ellipsis; white-space: nowrap; }
        .adm-base__nome small, .adm-base__num small { color: var(--picker-muted); font-size: 12px; }
        .adm-base__num strong { display: block; font-size: 17px; font-weight: 750; font-variant-numeric: tabular-nums; }
        .adm-base__acoes { display: flex; justify-content: flex-end; gap: 8px; }
        .adm-botao { display: inline-flex; align-items: center; gap: 5px; padding: 7px 11px; border: 1px solid var(--picker-line); border-radius: 9px;
            color: #42506a; background: #fff; font-size: 12.5px; font-weight: 600; text-decoration: none; white-space: nowrap; }
        .adm-botao:hover { color: var(--picker-primary); border-color: rgba(21, 128, 61, .4); }
        .adm-botao--azul { color: #fff; border-color: var(--picker-primary); background: var(--picker-primary); }
        .adm-botao--azul:hover { color: #fff; background: var(--picker-primary-dark); }
        .adm-etiqueta { display: inline-block; margin-left: 6px; padding: 1px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; vertical-align: 1px; }
        .adm-etiqueta--verde { color: #166534; background: #dcfce7; }
        .adm-etiqueta--vermelho { color: #991b1b; background: #fee2e2; }
        .adm-etiqueta--amarelo { color: #854d0e; background: #fef9c3; }
        .adm-vazio { padding: 26px 18px; color: var(--picker-muted); font-size: 14px; text-align: center; }
        .adm-troca { margin-top: 36px; border: 1px solid var(--picker-line); border-radius: 16px; background: #fff; }
        .adm-troca summary { display: flex; align-items: center; gap: 10px; padding: 15px 18px; cursor: pointer; font-size: 14px; font-weight: 650; list-style: none; }
        .adm-troca summary::-webkit-details-marker { display: none; }
        .adm-troca summary i { color: var(--picker-primary); font-size: 18px; }
        .adm-troca summary small { color: var(--picker-muted); font-size: 12.5px; font-weight: 500; }
        .adm-troca form { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)) auto; align-items: start; gap: 12px; padding: 0 18px 18px; }
        .adm-troca form .picker-campo { margin: 0; }
        .adm-troca form .picker-botao { margin-top: 25px; }
        .adm-senha-pagina form { max-width: 440px; }
        .adm-senha-pagina form > div:last-child { display: flex; align-items: center; gap: 10px; margin-top: 6px; }
        @media (max-width: 900px) {
            .base-grid--3 { grid-template-columns: 1fr; }
            .adm-base { grid-template-columns: 1fr 1fr; }
            .adm-base--topo { display: none; }
            .adm-base__nome, .adm-base__acoes { grid-column: 1 / -1; }
            .adm-base__acoes { justify-content: flex-start; }
            .adm-troca form { grid-template-columns: 1fr; }
            .adm-troca form .picker-botao { margin-top: 0; }
        }
        @media (max-width: 767px) {
            .base-picker__footer--tres { grid-template-columns: 1fr; justify-items: start; }
            .base-picker__footer--tres > :last-child { justify-self: start; }
            .base-picker__footer--tres > span:empty { display: none; }
            .picker-admin-area { align-items: flex-start; }
        }
            .base-card-form { margin: 0; display: flex; }
        button.base-card { width: 100%; font: inherit; text-align: left; cursor: pointer; }
        .brand-sgd { display: inline-flex; align-items: center; gap: 10px; text-decoration: none; }
        .brand-sgd img { height: 44px; width: auto; }
        .brand-sgd span { color: var(--picker-ink); font-size: 19px; font-weight: 800; letter-spacing: -.3px; }
        .brand-sgd span b { color: var(--picker-primary); }
</style>
