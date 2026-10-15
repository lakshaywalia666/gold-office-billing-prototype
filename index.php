<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Demo Gold Office | Portfolio prototype</title><style>
        :root {
            --bg: #070706;
            --ink: #fff8e6;
            --soft: #d9ceb0;
            --muted: #a89d82;
            --gold: #f4d76a;
            --gold2: #b88918;
            --deep: #11100d;
            --line: rgba(244,215,106,.32);
            --line-soft: rgba(255,255,255,.14);
            --glass: rgba(18,18,16,.66);
            --glass2: rgba(255,255,255,.09);
            --glass-strong: rgba(9,9,8,.76);
            --shadow: 0 26px 72px rgba(0,0,0,.48);
            --gold-glow: 0 18px 42px rgba(244,215,106,.18);
            --radius: 16px;
        }
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html { scroll-behavior: smooth; background: var(--bg); }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--ink);
            background:
                linear-gradient(145deg, rgba(244,215,106,.12), transparent 24%),
                linear-gradient(315deg, rgba(184,137,24,.18), transparent 38%),
                #070706;
            overflow-x: hidden;
            text-rendering: optimizeLegibility;
            isolation: isolate;
        }
        body::before {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image: linear-gradient(rgba(255,255,255,.025) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.018) 1px, transparent 1px);
            background-size: 44px 44px;
            opacity: .40;
            transform: translateZ(0);
            z-index: -2;
        }
        body::after {
            content: "";
            position: fixed;
            inset: 0;
            z-index: -1;
            pointer-events: none;
            background:
                linear-gradient(100deg, rgba(244,215,106,.08), transparent 20%, rgba(255,255,255,.035) 46%, transparent 70%),
                linear-gradient(180deg, rgba(0,0,0,0), rgba(0,0,0,.42));
            opacity: .86;
            transform: translateZ(0);
        }
        a, button { touch-action: manipulation; }
        a { color: inherit; text-decoration: none; }
        img { display: block; max-width: 100%; }
        .shell { width: min(1160px, calc(100% - 28px)); margin: 0 auto; position: relative; z-index: 1; }
        .gold-dust,
        .gold-dust::before,
        .gold-dust::after {
            position: fixed;
            pointer-events: none;
            inset: -18vh -12vw;
            z-index: 0;
            transform: translate3d(0,0,0);
            will-change: transform;
            mix-blend-mode: screen;
        }
        .gold-dust {
            opacity: .55;
            background-image:
                radial-gradient(circle, rgba(255,235,145,.78) 0 1px, transparent 1.8px),
                radial-gradient(circle, rgba(244,215,106,.48) 0 1px, transparent 2px),
                radial-gradient(circle, rgba(255,255,255,.26) 0 1px, transparent 1.7px);
            background-size: 170px 170px, 260px 260px, 390px 390px;
            background-position: 10px 30px, 120px 80px, 40px 180px;
            animation: dust-rise 18s linear infinite;
        }
        .gold-dust::before,
        .gold-dust::after {
            content: "";
            opacity: .65;
            background-repeat: repeat;
        }
        .gold-dust::before {
            background-image:
                radial-gradient(circle, rgba(255,219,86,.48) 0 1px, transparent 2px),
                radial-gradient(circle, rgba(255,255,255,.22) 0 1px, transparent 1.8px);
            background-size: 230px 230px, 310px 310px;
            background-position: 70px 120px, 180px 40px;
            animation: dust-drift 28s linear infinite;
        }
        .gold-dust::after {
            opacity: .38;
            background-image:
                radial-gradient(circle, rgba(255,238,165,.62) 0 1.2px, transparent 2.4px),
                radial-gradient(circle, rgba(184,137,24,.42) 0 1px, transparent 2px);
            background-size: 340px 340px, 460px 460px;
            background-position: 30px 220px, 260px 120px;
            animation: dust-glide 42s linear infinite;
        }
        @keyframes dust-rise {
            from { transform: translate3d(0,0,0); }
            to { transform: translate3d(0,-170px,0); }
        }
        @keyframes dust-drift {
            from { transform: translate3d(-40px,0,0); }
            to { transform: translate3d(70px,-230px,0); }
        }
        @keyframes dust-glide {
            from { transform: translate3d(80px,0,0); }
            to { transform: translate3d(-100px,-320px,0); }
        }
        .topbar {
            position: sticky;
            top: 10px;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 10px auto 0;
            padding: 10px;
            border: 1px solid var(--line);
            border-radius: var(--radius);
            background:
                linear-gradient(145deg, rgba(255,255,255,.13), rgba(255,255,255,.04)),
                linear-gradient(145deg, rgba(22,22,19,.78), rgba(10,10,9,.62));
            box-shadow: var(--shadow);
            backdrop-filter: blur(22px) saturate(165%);
            -webkit-backdrop-filter: blur(22px) saturate(165%);
            transform: translateZ(0);
        }
        .brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .brand img { width: 48px; height: 48px; flex: 0 0 48px; filter: drop-shadow(0 10px 20px rgba(244,215,106,.18)); }
        .brand strong { display: block; font-size: 15px; line-height: 1.1; color: var(--gold); overflow-wrap: anywhere; }
        .brand span { display: block; margin-top: 2px; font-size: 11px; color: var(--muted); }
        .nav { display: flex; align-items: center; gap: 8px; }
        .nav a {
            min-height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 9px 11px;
            border-radius: 9px;
            color: var(--soft);
            font-size: 13px;
            font-weight: 900;
            transition: transform .18s ease, color .18s ease, background .18s ease, border-color .18s ease;
            will-change: transform;
        }
        .nav a:not(.admin):hover {
            color: var(--ink);
            background: rgba(255,255,255,.07);
            transform: translate3d(0,-1px,0);
        }
        .admin,
        .primary-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 10px 14px;
            border-radius: 9px;
            border: 1px solid rgba(244,215,106,.38);
            background: linear-gradient(135deg, #ffe98e, #d0a62d 48%, #8d6813);
            color: #080705;
            font-size: 13px;
            font-weight: 1000;
            white-space: nowrap;
            box-shadow: 0 12px 26px rgba(184,137,24,.25), inset 0 1px 0 rgba(255,255,255,.45);
            transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
            will-change: transform;
        }
        .admin:hover,
        .primary-btn:hover {
            transform: translate3d(0,-2px,0);
            filter: saturate(1.05);
            box-shadow: 0 18px 36px rgba(184,137,24,.32), inset 0 1px 0 rgba(255,255,255,.55);
        }
        .ghost-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 10px 14px;
            border-radius: 9px;
            border: 1px solid var(--line-soft);
            color: var(--ink);
            background: linear-gradient(145deg, rgba(255,255,255,.11), rgba(255,255,255,.045));
            font-size: 13px;
            font-weight: 1000;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.10);
            transition: transform .18s ease, border-color .18s ease, background .18s ease;
            will-change: transform;
        }
        .ghost-btn:hover {
            transform: translate3d(0,-2px,0);
            border-color: rgba(244,215,106,.45);
            background: linear-gradient(145deg, rgba(244,215,106,.14), rgba(255,255,255,.06));
        }
        .hero { padding: 52px 0 26px; }
        .hero-grid {
            min-height: min(620px, calc(100vh - 178px));
            display: grid;
            grid-template-columns: minmax(0, .98fr) minmax(320px, 1.02fr);
            gap: 18px;
            align-items: stretch;
        }
        .glass {
            border: 1px solid var(--line);
            border-radius: var(--radius);
            background:
                linear-gradient(145deg, rgba(255,255,255,.12), rgba(255,255,255,.035)),
                linear-gradient(145deg, var(--glass), rgba(7,7,6,.54));
            box-shadow: var(--shadow);
            backdrop-filter: blur(24px) saturate(165%);
            -webkit-backdrop-filter: blur(24px) saturate(165%);
            contain: paint;
            transform: translateZ(0);
        }
        .glass::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            pointer-events: none;
            background: linear-gradient(135deg, rgba(255,255,255,.20), transparent 30%, transparent 66%, rgba(244,215,106,.12));
            opacity: .55;
            mix-blend-mode: screen;
        }
        .hero-copy { position: relative; padding: clamp(22px, 5vw, 48px); display: grid; align-content: center; overflow: hidden; }
        .eyebrow {
            width: fit-content;
            margin: 0 0 16px;
            padding: 7px 10px;
            border: 1px solid var(--line);
            border-radius: 999px;
            color: var(--gold);
            background: rgba(244,215,106,.08);
            font-size: 12px;
            font-weight: 900;
            text-transform: uppercase;
        }
        h1 {
            margin: 0;
            font-size: clamp(34px, 5vw, 58px);
            line-height: 1.02;
            letter-spacing: 0;
            color: var(--ink);
            overflow-wrap: anywhere;
            text-shadow: 0 14px 34px rgba(0,0,0,.36);
        }
        h1 span { color: var(--gold); display: block; }
        .lead {
            margin: 18px 0 0;
            max-width: 650px;
            color: var(--soft);
            font-size: clamp(15px, 1.7vw, 17px);
            line-height: 1.65;
        }
        .cta-row { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }
        .hero-media { position: relative; overflow: hidden; min-height: 520px; }
        .hero-media img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: scale(1.01) translateZ(0);
            will-change: transform;
        }
        .hero-media::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(0deg, rgba(7,7,6,.58), transparent 44%), linear-gradient(90deg, rgba(7,7,6,.42), transparent 42%);
        }
        .media-card {
            position: absolute;
            left: 18px;
            right: 18px;
            bottom: 18px;
            z-index: 2;
            padding: 16px;
            border: 1px solid rgba(244,215,106,.34);
            border-radius: 14px;
            background: linear-gradient(145deg, rgba(18,18,16,.78), rgba(255,255,255,.08));
            backdrop-filter: blur(18px) saturate(150%);
            -webkit-backdrop-filter: blur(18px) saturate(150%);
            box-shadow: 0 18px 42px rgba(0,0,0,.34);
        }
        .media-card b { color: var(--gold); font-size: 13px; text-transform: uppercase; }
        .media-card p { margin: 6px 0 0; color: var(--soft); font-size: 14px; line-height: 1.45; }
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 18px;
        }
        .stat {
            min-height: 86px;
            padding: 14px;
            border: 1px solid rgba(244,215,106,.22);
            border-radius: 13px;
            background: linear-gradient(145deg, rgba(244,215,106,.10), rgba(255,255,255,.04));
            box-shadow: inset 0 1px 0 rgba(255,255,255,.08);
        }
        .stat strong { display: block; color: var(--gold); font-size: 22px; }
        .stat span { display: block; margin-top: 5px; color: var(--muted); font-size: 12px; line-height: 1.3; }
        .section { padding: 28px 0; }
        .section-head { display: flex; justify-content: space-between; align-items: end; gap: 18px; margin-bottom: 14px; }
        .section h2 { margin: 0; font-size: 30px; line-height: 1.15; color: var(--gold); }
        .section-head p { margin: 0; max-width: 520px; color: var(--muted); font-size: 14px; line-height: 1.55; }
        .cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .photo-grid {
            display: grid;
            grid-template-columns: 1.2fr .8fr;
            gap: 12px;
            align-items: stretch;
        }
        .photo-card {
            position: relative;
            overflow: hidden;
            min-height: 260px;
            isolation: isolate;
        }
        .photo-card.wide { min-height: 420px; }
        .photo-card img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: scale(1.015) translateZ(0);
        }
        .photo-card::after {
            content: "";
            position: absolute;
            inset: 0;
            z-index: 1;
            background: linear-gradient(0deg, rgba(7,7,6,.82), rgba(7,7,6,.16) 58%, rgba(7,7,6,.05));
        }
        .photo-copy {
            position: absolute;
            left: 18px;
            right: 18px;
            bottom: 18px;
            z-index: 2;
            padding: 15px;
            border: 1px solid rgba(244,215,106,.34);
            border-radius: 14px;
            background: linear-gradient(145deg, rgba(7,7,6,.72), rgba(255,255,255,.08));
            backdrop-filter: blur(16px) saturate(150%);
            -webkit-backdrop-filter: blur(16px) saturate(150%);
        }
        .photo-copy b { display: block; color: var(--gold); font-size: 14px; text-transform: uppercase; }
        .photo-copy p { margin: 7px 0 0; color: var(--soft); font-size: 14px; line-height: 1.48; }
        .photo-stack {
            display: grid;
            gap: 12px;
            min-width: 0;
        }
        .card,
        .step,
        .address-card {
            position: relative;
            overflow: hidden;
            transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
            will-change: transform;
        }
        .card:hover,
        .step:hover,
        .address-card:hover {
            transform: translate3d(0,-3px,0);
            border-color: rgba(244,215,106,.48);
            box-shadow: var(--shadow), var(--gold-glow);
        }
        .card { padding: 18px; }
        .card b { display: block; color: var(--gold); font-size: 14px; text-transform: uppercase; }
        .card p { margin: 9px 0 0; color: var(--soft); font-size: 14px; line-height: 1.55; }
        .process { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
        .step { padding: 18px; }
        .step em {
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: linear-gradient(135deg, var(--gold), var(--gold2));
            color: #080705;
            font-style: normal;
            font-weight: 1000;
            margin-bottom: 12px;
        }
        .address-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
        .address-card { padding: 18px; }
        .address-card h3 { margin: 0; color: var(--gold); font-size: 18px; }
        .address-card p { margin: 10px 0 0; color: var(--soft); line-height: 1.55; font-size: 14px; overflow-wrap: anywhere; }
        .address-card a { margin-top: 14px; }
        .footer { padding: 26px 0 34px; color: var(--muted); text-align: center; font-size: 12px; }
        @media (max-width: 960px) {
            .nav a:not(.admin) { display: none; }
            .hero { padding-top: 24px; }
            .hero-grid { grid-template-columns: 1fr; min-height: auto; }
            .hero-media { min-height: 420px; aspect-ratio: 16 / 10; }
            .photo-grid { grid-template-columns: 1fr; }
            .photo-card.wide { min-height: 380px; }
            .photo-stack { grid-template-columns: repeat(2, 1fr); }
            .cards, .process { grid-template-columns: repeat(2, 1fr); }
            .section-head { align-items: start; }
        }
        @media (max-width: 640px) {
            .shell { width: min(100% - 18px, 1160px); }
            .topbar { top: 6px; padding: 8px; border-radius: 14px; }
            .brand { gap: 8px; }
            .brand span { display: none; }
            .brand img { width: 42px; height: 42px; flex-basis: 42px; }
            .brand strong { font-size: 13px; max-width: 132px; }
            .admin { min-height: 40px; padding: 9px 11px; }
            .hero-copy { padding: 22px 16px; }
            .hero-media { min-height: 330px; aspect-ratio: 4 / 5; }
            .media-card { left: 12px; right: 12px; bottom: 12px; padding: 13px; }
            .photo-card,
            .photo-card.wide { min-height: 315px; }
            .photo-stack { grid-template-columns: 1fr; }
            .photo-copy { left: 12px; right: 12px; bottom: 12px; padding: 13px; }
            .cta-row, .stats, .cards, .process, .address-grid { grid-template-columns: 1fr; display: grid; }
            .cta-row a { width: 100%; }
            .section-head { display: grid; }
            .section h2 { font-size: 25px; }
        }
        @media (max-width: 380px) {
            .brand strong { max-width: 112px; font-size: 12px; }
            .admin { font-size: 12px; padding-inline: 9px; }
            .hero { padding-top: 18px; }
            .hero-copy { padding-inline: 14px; }
            .stat, .card, .step, .address-card { padding: 15px; }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after {
                transition-duration: .01ms !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
            }
        }
    </style></head><body><header class="shell topbar"><a class="brand" href="./"><div><strong>DEMO GOLD OFFICE</strong><span>Portfolio prototype · fictional business</span></div></a><nav class="nav"><a href="#scope">Project scope</a><a class="admin" href="gold-office/index.php">Office module</a></nav></header><main><section class="shell hero"><div class="hero-grid"><div class="hero-copy glass"><p class="eyebrow">PHP office management prototype</p><h1>Clear records.<span>Simple workflow.</span></h1><p class="lead">A sample landing page for a gold purchase office, with source modules for customer records, bills, receipts, worker access and owner reports.</p><div class="cta-row"><a class="primary-btn" href="#scope">Explore project scope</a><a class="ghost-btn" href="gold-office/index.php">View setup status</a></div><p class="lead">Demo only. No real business addresses, customer records or identity documents are included.</p></div><div class="hero-media glass" style="display:grid;place-items:center;background:radial-gradient(circle,#4c3b12,#11100d)"><svg viewBox="0 0 500 400" role="img" aria-label="Abstract gold bars, demo illustration"><path d="M90 260l55-120h210l55 120-55 50H145z" fill="#b88918"/><path d="M145 140l35 100h140l35-100M90 260h320" stroke="#ffe98e" stroke-width="4" fill="none"/><text x="250" y="350" text-anchor="middle" fill="#fff8e6" font-size="22">FICTIONAL BUSINESS DEMO</text></svg></div></div></section><section id="scope" class="shell section"><div class="section-head"><h2>Current project scope</h2><p>Landing page verified. Office source needs its original database schema and private configuration before it can run.</p></div><div class="cards"><article class="card glass"><b>Customer records</b><p>Source for structured records and document uploads. No customer data is supplied.</p></article><article class="card glass"><b>Bills and receipts</b><p>Source for purchase records, PDF receipts and verification. End-to-end operation is unverified.</p></article><article class="card glass"><b>Owner tools</b><p>Source for shops, workers, audit logs and reporting.</p></article></div></section></main><footer class="shell footer">Demo Gold Office · Project by Lakshay Walia</footer></body></html>