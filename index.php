<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#ea580c">
    <link rel="manifest" href="manifest.json">
    <title>Naam Jaap Counter</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script type="module" src="util.js"></script>
    <script type="module" src="i18n.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        :root {
            --bg-main: #f9f6f0; --bg-card: #ffffff; --text-main: #2c2520; --text-muted: #786d66;
            --primary: #ea580c; --bead-off: #e5e0d8; --bead-border: #c4b9ae; --border: #ebdcd0;
        }
        /* Derived tints live on <body> (not :root) so color-mix resolves against the
           active theme + accent — dark-mode & data-accent are set on <body>. */
        body {
            --primary-light: color-mix(in srgb, var(--primary) 14%, var(--bg-card));
            --bead-on: var(--primary);
            --bead-glow: color-mix(in srgb, var(--primary) 45%, transparent);
            --grad-top: color-mix(in srgb, var(--primary) 82%, #fff);
        }
        body.dark-mode {
            --bg-main: #120e0c; --bg-card: #1c1714; --text-main: #f4efe9; --text-muted: #a3968e;
            --bead-off: #2c2420; --bead-border: #423730; --border: #332924;
        }
        /* Accent presets — apply in both light and dark via the derived tints above. */
        body[data-accent="blue"]   { --primary: #1d4ed8; } /* royal blue */
        body[data-accent="green"]  { --primary: #047857; } /* emerald */
        body[data-accent="purple"] { --primary: #6d28d9; } /* amethyst */
        body[data-accent="rose"]   { --primary: #9f1239; } /* ruby */
        body[data-accent="gold"]   { --primary: #a16207; } /* antique gold */
        body[data-accent="teal"]   { --primary: #0f766e; } /* deep teal */
        body {
            background-color: var(--bg-main); color: var(--text-main); min-height: 100vh;
            display: flex; flex-direction: column; justify-content: space-between;
            transition: background-color 0.3s, color 0.3s; user-select: none; -webkit-user-select: none;
        }
        header {
            background-color: var(--bg-card); padding: 1rem 1.25rem; display: flex;
            justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border);
            box-shadow: 0 2px 8px rgba(0,0,0,0.02); gap: 0.5rem;
        }
        .brand { font-size: 1rem; font-weight: 800; color: var(--primary); display: flex; align-items: center; gap: 0.4rem; line-height: 1.15; }
        .hdr-actions { display: flex; align-items: center; gap: 0.3rem; }
        /* A settings cluster (language · number format · theme) sits in a tinted tray,
           with stateless actions (refresh, logout) as bare icons beside it. */
        .hdr-tray { display: flex; align-items: center; gap: 0.15rem; padding: 0.15rem; border-radius: 0.7rem; background: var(--bg-main); border: 1px solid var(--border); }
        .hdr-btn {
            display: flex; align-items: center; justify-content: center; width: 1.85rem; height: 1.85rem;
            padding: 0; border: none; border-radius: 0.55rem; background: none; color: var(--text-muted);
            cursor: pointer; outline: none; transition: background 0.15s, color 0.15s;
        }
        .hdr-btn:hover { background: var(--primary-light); color: var(--primary); }
        .hdr-btn svg { width: 17px; height: 17px; }
        .hdr-num { width: auto; min-width: 2.1rem; padding: 0 0.4rem; font-size: 0.74rem; font-weight: 800; font-variant-numeric: tabular-nums; color: var(--text-main); }
        .hdr-lang { position: relative; display: flex; align-items: center; }
        .hdr-lang select {
            appearance: none; -webkit-appearance: none; height: 1.85rem; padding: 0 1.15rem 0 0.5rem;
            border: none; border-radius: 0.55rem; background: none; color: var(--text-main);
            font-size: 0.74rem; font-weight: 800; cursor: pointer; outline: none;
        }
        .hdr-lang select:hover { color: var(--primary); }
        .hdr-lang::after {
            content: ''; position: absolute; right: 0.4rem; pointer-events: none; width: 5px; height: 5px;
            border-right: 1.5px solid var(--text-muted); border-bottom: 1.5px solid var(--text-muted); transform: translateY(-25%) rotate(45deg);
        }
        .sync-flag { font-size: 0.68rem; color: #ef4444; font-weight: 600; }
        .hdr-accent { position: relative; display: flex; align-items: center; }
        .accent-pop { position: absolute; top: 100%; right: 0; margin-top: 0.45rem; display: flex; gap: 0.5rem; padding: 0.6rem; background: var(--bg-card); border: 1px solid var(--border); border-radius: 0.8rem; box-shadow: 0 10px 28px rgba(0,0,0,0.15); z-index: 50; }
        .accent-dot { width: 22px; height: 22px; border-radius: 50%; border: 2px solid transparent; outline: 2px solid transparent; cursor: pointer; padding: 0; transition: outline-color 0.15s; }
        .accent-dot.sel { outline-color: var(--text-main); outline-offset: 1px; }
        main {
            flex: 1; display: flex; flex-direction: column; align-items: center; padding: 1rem;
            max-width: 420px; width: 100%; margin: 0 auto; justify-content: space-around; gap: 1rem;
        }
        /* KPI ledger: Today | Total, split by a hairline "thread". */
        .ledger { display: grid; grid-template-columns: 1fr 1fr; width: 100%; background: var(--bg-card); border: 1px solid var(--border); border-radius: 1.5rem; overflow: hidden; box-shadow: 0 8px 24px rgba(120, 60, 10, 0.06); }
        .ledger-cell { padding: 1rem 1.15rem 1.1rem; }
        .ledger-cell.today { background: var(--primary-light); }
        .ledger-cell.total { border-left: 1px solid var(--border); }
        .ledger-eyebrow { display: flex; align-items: center; gap: 0.45rem; font-size: 0.74rem; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.5rem; }
        .kpi-chip { flex: none; width: 1.5rem; height: 1.5rem; display: flex; align-items: center; justify-content: center; border-radius: 0.5rem; }
        .kpi-chip svg { width: 15px; height: 15px; }
        .ledger-cell.today .kpi-chip { background: color-mix(in srgb, var(--primary) 12%, transparent); color: var(--primary); }
        .ledger-cell.total .kpi-chip { background: rgba(120, 60, 10, 0.07); color: var(--text-muted); }
        body.dark-mode .ledger-cell.total .kpi-chip { background: rgba(255, 255, 255, 0.07); }
        .ledger-num { font-family: 'Fraunces', Georgia, serif; font-size: 2.35rem; font-weight: 600; line-height: 0.95; letter-spacing: -0.01em; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .ledger-num.sm { font-size: 1.75rem; }
        .ledger-num.xs { font-size: 1.35rem; }
        .ledger-cell.today .ledger-num { color: var(--primary); }
        .ledger-cell.total .ledger-num { color: var(--text-main); }
        .mala-pill { display: inline-flex; align-items: center; gap: 0.4rem; margin-top: 0.7rem; padding: 0.24rem 0.65rem 0.24rem 0.55rem; border-radius: 999px; background: rgba(120, 60, 10, 0.06); font-size: 0.78rem; font-weight: 600; color: var(--text-muted); }
        body.dark-mode .mala-pill { background: rgba(255, 255, 255, 0.06); }
        .bead-glyph { display: flex; color: #c2620a; }
        body.dark-mode .bead-glyph { color: #f59e0b; }
        .mala-pill b { font-weight: 700; color: var(--text-main); }
        .card {
            background-color: var(--bg-card); border: 1px solid var(--border); padding: 0.85rem 1rem;
            border-radius: 1.25rem; text-align: center; box-shadow: 0 4px 12px rgba(0,0,0,0.01);
        }
        /* Mala scales down on small screens (82vw) but never past 320px; beads & button track it via %. */
        .mala-canvas-space { position: relative; width: min(320px, 82vw); height: min(320px, 82vw); display: flex; align-items: center; justify-content: center; margin: 0.75rem 0; }
        .beads-circle-hull { position: absolute; width: 100%; height: 100%; top: 0; left: 0; border-radius: 50%; pointer-events: none; transition: transform 0.3s ease-out; }
        @media (prefers-reduced-motion: reduce) { .beads-circle-hull { transition: none; } }
        /* Mala complete: the whole ring glows and pulses once. */
        .mala-canvas-space.mala-done::before {
            content: ''; position: absolute; inset: -4%; border-radius: 50%; pointer-events: none;
            border: 3px solid var(--primary); opacity: 0; animation: malaDone 1.2s ease-out;
        }
        /* Bead styles (data-bead on <body>). Rudraksha: brown seed with radial mukhi grooves. */
        body { --bead-bg: #7a4a2a; --bead-bd: #4a2a14; --bead-img: repeating-conic-gradient(rgba(40, 20, 8, 0.55) 0deg 12deg, transparent 12deg 60deg); }
        body[data-bead="tulsi"]     { --bead-bg: #d6bd85; --bead-bd: #9c7f45; --bead-img: none; }
        body[data-bead="chandan"]   { --bead-bg: #c4874a; --bead-bd: #85562a; --bead-img: none; }
        body[data-bead="sphatik"]   { --bead-bg: #e6eef6; --bead-bd: #8fa6bd; --bead-img: none; }
        body[data-bead="karungali"] { --bead-bg: #2b2320; --bead-bd: #0d0907; --bead-img: none; }
        body[data-bead="kamalgatta"] { --bead-bg: #3a2b22; --bead-bd: #1a110b; --bead-img: radial-gradient(circle at 50% 50%, #8a6a4f 0 18%, transparent 22%); }
        body[data-bead="haldi"]     { --bead-bg: #c98f1c; --bead-bd: #8a5d0c; --bead-img: repeating-conic-gradient(rgba(110, 65, 5, 0.5) 0deg 8deg, transparent 8deg 40deg); }
        body[data-bead="vaijanti"]  { --bead-bg: #8d9196; --bead-bd: #4f5358; --bead-img: linear-gradient(90deg, transparent 44%, rgba(40, 42, 46, 0.6) 44% 56%, transparent 56%); }
        body[data-bead="classic"]   { --bead-bg: var(--primary); --bead-bd: var(--primary); --bead-img: none; }
        .bead-pick { display: flex; flex-wrap: wrap; max-width: 15rem; gap: 0.5rem; padding-top: 0.5rem; border-top: 1px solid var(--border); }
        .bead-pick .accent-dot { border: 2px solid var(--bd); }
        .mala-canvas-space.mala-done .bead { animation: beadGlow 1.2s ease-out; }
        @keyframes malaDone { 0% { transform: scale(0.9); opacity: 1; } 100% { transform: scale(1.25); opacity: 0; } }
        @keyframes beadGlow { 30% { box-shadow: 0 0 10px var(--primary); border-color: var(--primary); } }
        @media (prefers-reduced-motion: reduce) { .mala-canvas-space.mala-done::before, .mala-canvas-space.mala-done .bead { animation: none; } }
        .bead {
            position: absolute; width: 8px; height: 8px; background-color: var(--bead-bg);
            background-image: var(--bead-img, none);
            border: 1px solid var(--bead-bd); border-radius: 50%; top: 50%; left: 50%;
            margin-top: -4px; margin-left: -4px; transform-origin: center center;
            transition: opacity 0.15s, box-shadow 0.15s;
        }
        /* Uncounted beads are faded; counted ones show the full rudraksha. */
        .bead:not(.active) { opacity: 0.35; }
        .tap-btn {
            position: relative; z-index: 10; width: 73.75%; height: 73.75%; border-radius: 50%; overflow: hidden;
            background: linear-gradient(135deg, var(--grad-top), var(--primary)); border: 8px solid var(--primary-light);
            color: #ffffff; display: flex; flex-direction: column; align-items: center; justify-content: center;
            cursor: pointer; outline: none; box-shadow: 0 12px 32px color-mix(in srgb, var(--primary) 20%, transparent);
            transition: transform 0.08s ease; animation: breathe 3.6s ease-in-out infinite;
        }
        .tap-btn:active { transform: scale(0.96); }
        /* Ripple that blooms from the centre on each tap. */
        .tap-btn::after {
            content: ''; position: absolute; inset: -20%; border-radius: 50%; pointer-events: none;
            background: radial-gradient(circle, rgba(255,255,255,0.55), transparent 62%); opacity: 0; transform: scale(0.25);
        }
        .tap-btn.rippling::after { animation: ripple 0.55s ease-out; }
        @keyframes ripple { 0% { opacity: 0.6; transform: scale(0.25); } 100% { opacity: 0; transform: scale(1.4); } }
        @keyframes breathe {
            0%, 100% { box-shadow: 0 12px 32px color-mix(in srgb, var(--primary) 18%, transparent); }
            50% { box-shadow: 0 14px 44px color-mix(in srgb, var(--primary) 38%, transparent); }
        }
        .tap-btn .action-txt { font-size: 0.8rem; font-weight: 700; letter-spacing: 0.1em; opacity: 0.85; text-transform: uppercase; }
        .mantra-bar { text-align: center; margin: 0 0 0.9rem; width: 100%; max-width: 420px; }
        .mantra-select.mantra-title { font-size: 1.15rem; font-weight: 800; color: var(--primary); max-width: none; }
        .mantra-row { display: flex; gap: 0.4rem; justify-content: center; align-items: center; }
        .mantra-select { flex: 1; min-width: 0; max-width: 16rem; padding: 0.45rem 0.6rem; border: 1px solid var(--border); border-radius: 10px; background: var(--bg-card); color: inherit; font: inherit; }
        .mantra-btn { padding: 0.45rem 0.8rem; border: 1px solid var(--border); border-radius: 10px; background: var(--bg-card); color: var(--primary); font: inherit; font-weight: 700; cursor: pointer; }
        .tap-btn .count-display { display: inline-block; font-size: clamp(2.6rem, 14vw, 4.5rem); font-weight: 900; line-height: 1.1; margin: 0.15rem 0; font-variant-numeric: tabular-nums; text-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .tap-btn .count-display.pop { animation: countpop 0.3s ease-out; }
        @keyframes countpop { 0% { transform: scale(1); } 35% { transform: scale(1.2); } 100% { transform: scale(1); } }
        @media (prefers-reduced-motion: reduce) {
            .tap-btn { animation: none; }
            .tap-btn.rippling::after, .tap-btn .count-display.pop { animation: none; }
        }
        .tap-btn .progress-badge { font-size: 0.75rem; background-color: rgba(255, 255, 255, 0.18); padding: 3px 12px; border-radius: 999px; font-weight: 600; backdrop-filter: blur(4px); }
        .sync-box { width: 100%; text-align: left; }
        .sync-box h3 { font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.02em; }
        .input-row { display: flex; gap: 0.5rem; }
        input[type="number"], input[type="text"], input[type="password"], input[type="date"] {
            flex: 1; padding: 0.75rem 1rem; border-radius: 0.85rem; border: 1px solid var(--border);
            background-color: var(--bg-card); color: var(--text-main); outline: none; font-size: 0.95rem; transition: border-color 0.2s;
        }
        input:focus { border-color: var(--primary); }
        .sync-btn {
            background-color: var(--text-main); color: var(--bg-main); border: none; padding: 0.75rem 1.25rem;
            border-radius: 0.85rem; font-weight: 600; font-size: 0.9rem; cursor: pointer; transition: transform 0.1s, opacity 0.2s; outline: none;
        }
        body.dark-mode .sync-btn { background-color: var(--primary); color: #ffffff; }
        .sync-btn:active { transform: scale(0.97); }
        .action-link-bar { width: 100%; text-align: center; }
        .reset-link { font-size: 0.75rem; color: #ef4444; background: none; border: none; font-weight: 600; cursor: pointer; opacity: 0.8; outline: none; transition: opacity 0.2s; }
        .reset-link:hover { opacity: 1; text-decoration: underline; }
        footer { padding: 0.75rem; text-align: center; font-size: 0.72rem; color: var(--text-muted); font-weight: 500; }
        [x-cloak] { display: none !important; }
        /* Bottom navigation */
        .bottom-nav { display: flex; border-top: 1px solid var(--border); background-color: var(--bg-card); }
        .bottom-nav button {
            flex: 1; background: none; border: none; padding: 0.75rem; cursor: pointer;
            font-size: 0.8rem; font-weight: 600; color: var(--text-muted); outline: none;
            display: flex; flex-direction: column; align-items: center; gap: 0.15rem;
        }
        .bottom-nav button.active { color: var(--primary); }
        /* History */
        .history-wrap { width: 100%; max-width: 420px; margin: 0 auto; padding: 1rem; }
        .chart-controls { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem; }
        .chart-controls button {
            background: var(--bg-card); border: 1px solid var(--border); color: var(--text-main);
            width: 2.25rem; height: 2.25rem; border-radius: 0.75rem; font-size: 1.1rem; cursor: pointer; outline: none;
        }
        .chart-controls button:disabled { opacity: 0.35; cursor: default; }
        .chart-range { font-weight: 700; font-size: 0.9rem; }
        .chart-types { display: flex; gap: 0.5rem; margin-bottom: 1rem; }
        .chart-types button {
            flex: 1; padding: 0.5rem; border-radius: 0.75rem; border: 1px solid var(--border);
            background: var(--bg-card); color: var(--text-muted); font-weight: 600; font-size: 0.8rem; cursor: pointer; outline: none;
        }
        .chart-types button.active { background: var(--primary); color: #fff; border-color: var(--primary); }
        .pref-row { display: flex; gap: 0.4rem; padding-top: 0.5rem; border-top: 1px solid var(--border); }
        .pref-btn { flex: 1; padding: 0.4rem 0.5rem; border-radius: 0.6rem; border: 1px solid var(--border); background: var(--bg-card); color: var(--text-muted); font: inherit; font-size: 0.75rem; font-weight: 700; cursor: pointer; }
        .pref-btn.on { background: var(--primary); color: #fff; border-color: var(--primary); }
        .streak-pill { margin-top: 0.4rem; }
        .goal-bar { height: 4px; margin-top: 0.7rem; border-radius: 999px; background: var(--border); overflow: hidden; }
        .goal-bar i { display: block; height: 100%; background: var(--primary); transition: width 0.3s ease; }
        @media (prefers-reduced-motion: reduce) { .goal-bar i { transition: none; } }
        .goal-note { margin-top: 0.35rem; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); }
        .sess-row { display: flex; align-items: center; justify-content: center; gap: 0.75rem; margin-top: -0.25rem; font-size: 0.78rem; font-weight: 600; color: var(--text-muted); font-variant-numeric: tabular-nums; }
        .sess-row b { color: var(--text-main); font-weight: 700; }
        .goals summary { cursor: pointer; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.02em; }
        .goals[open] summary { margin-bottom: 0.6rem; }
        .goal-form { display: flex; gap: 0.5rem; margin-top: 0.5rem; }
        .goal-form input { min-width: 0; }
        .goal-form label { display: flex; flex-direction: column; flex: 1; gap: 0.2rem; font-size: 0.72rem; font-weight: 600; color: var(--text-muted); }
        .sank-stats { display: flex; justify-content: space-between; gap: 0.5rem; margin-top: 0.4rem; font-size: 0.74rem; color: var(--text-muted); font-variant-numeric: tabular-nums; }
        .sank-stats b { color: var(--text-main); }
        .heat-title { font-size: 0.85rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.02em; margin: 1.25rem 0 0.6rem; }
        .heat-scroll { overflow-x: auto; padding-bottom: 0.25rem; }
        .heat-grid { display: grid; grid-template-rows: repeat(7, 0.5rem); grid-auto-flow: column; grid-auto-columns: 0.5rem; gap: 0.14rem; width: max-content; }
        .heat-cell { width: 0.5rem; height: 0.5rem; border-radius: 0.12rem; background: var(--border); }
        .heat-cell.none { background: transparent; }
        .heat-cell.l1 { background: var(--primary); opacity: 0.3; }
        .heat-cell.l2 { background: var(--primary); opacity: 0.5; }
        .heat-cell.l3 { background: var(--primary); opacity: 0.75; }
        .heat-cell.l4 { background: var(--primary); }
        .focus-ov { position: fixed; inset: 0; z-index: 100; background: #0d0a09; color: #8a7f77; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.6rem; cursor: pointer; user-select: none; -webkit-user-select: none; touch-action: manipulation; }
        .focus-count { font-family: 'Fraunces', Georgia, serif; font-size: clamp(6rem, 42vw, 14rem); font-weight: 600; line-height: 1; font-variant-numeric: tabular-nums; }
        .focus-sub { font-size: 0.95rem; font-weight: 600; letter-spacing: 0.12em; text-transform: uppercase; color: #5f5650; }
        .focus-exit { position: absolute; top: 1rem; right: 1rem; padding: 0.45rem 0.9rem; border: 1px solid #3a322d; border-radius: 999px; background: #1c1714; color: #a3968e; font: inherit; font-size: 0.8rem; font-weight: 700; cursor: pointer; }
    </style>
</head>
<body x-data="app()" x-init="init()" :class="dark ? 'dark-mode' : ''" :data-accent="accent" :data-bead="bead">

    <!-- ===================== AUTH VIEW ===================== -->
    <div x-cloak x-show="view==='auth'" class="min-h-screen w-full flex flex-col items-center justify-center p-6"
         style="background-color: var(--bg-main);">
        <div class="w-full max-w-sm rounded-3xl p-6 shadow-xl" style="background-color: var(--bg-card); border: 1px solid var(--border);">
            <div class="text-2xl font-extrabold mb-1 flex items-center gap-2" style="color: var(--primary);">🙏 <span x-text="t('appTitle')"></span></div>
            <p class="text-sm mb-5" style="color: var(--text-muted);" x-text="authMode==='login' ? t('login') : t('register')"></p>

            <label class="block text-xs font-semibold mb-1" style="color: var(--text-muted);" x-text="t('username')"></label>
            <input type="text" x-model="username" autocomplete="username" class="w-full mb-3" />

            <label class="block text-xs font-semibold mb-1" style="color: var(--text-muted);" x-text="t('password')"></label>
            <input type="password" x-model="password" autocomplete="current-password" class="w-full mb-4"
                   @keydown.enter="authMode==='login' ? doLogin(false) : doRegister()" />

            <p x-show="authError" x-text="authErrMsg()" class="text-sm mb-3" style="color:#ef4444;"></p>

            <button data-testid="auth-submit" class="sync-btn w-full mb-3" style="justify-content:center;"
                    @click="authMode==='login' ? doLogin(false) : doRegister()"
                    x-text="authMode==='login' ? t('login') : t('register')"></button>

            <button data-testid="auth-toggle" class="text-sm w-full" style="color: var(--primary); background:none; border:none; cursor:pointer;"
                    @click="authMode = authMode==='login' ? 'register' : 'login'; authError=''"
                    x-text="authMode==='login' ? t('register') : t('login')"></button>

            <button x-show="canInstall" @click="install()" class="text-sm w-full mt-1 flex items-center justify-center gap-1.5"
                    style="color: var(--primary); background:none; border:none; cursor:pointer;">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="M8 11l4 4 4-4"/><path d="M4 19h16"/></svg>
                <span x-text="t('install')"></span>
            </button>

            <div class="mt-5 flex items-center justify-center gap-3 text-sm">
                <select x-model="lang" @change="setLang(lang)" class="rounded-lg px-2 py-1"
                        style="background-color: var(--bg-card); color: var(--text-main); border:1px solid var(--border);">
                    <option value="en">English</option>
                    <option value="hi">हिन्दी</option>
                </select>
            </div>
        </div>
    </div>

    <!-- ===================== APP VIEW ===================== -->
    <template x-if="view==='app'">
    <div style="display:flex; flex-direction:column; min-height:100vh; width:100%;">
        <header>
            <div class="brand">🙏 <span x-text="t('appTitle')"></span></div>
            <div class="hdr-actions">
                <span class="sync-flag" x-show="syncMsg" x-text="syncMsg"></span>
                <div class="hdr-tray">
                    <div class="hdr-lang">
                        <select x-model="lang" @change="setLang(lang)" :aria-label="t('language')">
                            <option value="en">EN</option>
                            <option value="hi">हि</option>
                        </select>
                    </div>
                    <button class="hdr-btn hdr-num" @click="toggleK()" :title="t('numberFormat')" x-text="useK ? '1.2K' : '1,234'"></button>
                    <button class="hdr-btn" @click="toggleTheme()" :title="t('theme')" :aria-label="t('theme')">
                        <svg x-show="!dark" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" fill="#fcd34d" stroke="#f59e0b" stroke-width="1.2" stroke-linejoin="round"/></svg>
                        <svg x-show="dark" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="4.5" fill="#fbbf24"/><g stroke="#f59e0b" stroke-width="2" stroke-linecap="round"><path d="M12 2.5v2.2"/><path d="M12 19.3v2.2"/><path d="M4.2 4.2l1.6 1.6"/><path d="M18.2 18.2l1.6 1.6"/><path d="M2.5 12h2.2"/><path d="M19.3 12h2.2"/><path d="M4.2 19.8l1.6-1.6"/><path d="M18.2 5.8l1.6-1.6"/></g></svg>
                    </button>
                    <div class="hdr-accent" @click.outside="showAccents=false">
                        <button class="hdr-btn" @click="showAccents=!showAccents" :title="t('accentColor')" :aria-label="t('accentColor')">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="13.5" cy="6.5" r="1.3" fill="currentColor"/><circle cx="17.5" cy="10.5" r="1.3" fill="currentColor"/><circle cx="8.5" cy="7.5" r="1.3" fill="currentColor"/><circle cx="6.5" cy="12.5" r="1.3" fill="currentColor"/><path d="M12 2a10 10 0 1 0 0 20 2.5 2.5 0 0 0 2-4 2.5 2.5 0 0 1 2-4h2a4 4 0 0 0 4-4 10 10 0 0 0-10-8z"/></svg>
                        </button>
                        <div class="accent-pop" x-show="showAccents" x-cloak style="flex-direction: column;">
                            <div style="display: flex; gap: 0.5rem;">
                                <template x-for="(hex, name) in accents" :key="name">
                                    <button class="accent-dot" :class="accent===name ? 'sel' : ''" :style="'background:'+hex" @click="setAccent(name)" :aria-label="name"></button>
                                </template>
                            </div>
                            <div class="bead-pick">
                                <template x-for="b in beadStyles" :key="b.id">
                                    <button class="accent-dot" :class="bead===b.id ? 'sel' : ''" :data-bead-swatch="b.id"
                                            :style="'background:' + b.bg + (b.img ? ';background-image:' + b.img : '') + ';--bd:' + b.bd"
                                            @click="setBead(b.id)" :title="t('bead_' + b.id)" :aria-label="t('bead_' + b.id)"></button>
                                </template>
                            </div>
                            <div class="pref-row">
                                <button class="pref-btn" :class="sound ? 'on' : ''" data-testid="sound-toggle" @click="toggleSound()" x-text="t('sound')"></button>
                                <button class="pref-btn" :class="wake ? 'on' : ''" data-testid="wake-toggle" @click="toggleWake()" x-text="t('keepAwake')"></button>
                            </div>
                        </div>
                    </div>
                </div>
                <button class="hdr-btn" x-show="canInstall" @click="install()" :title="t('install')" :aria-label="t('install')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="M8 11l4 4 4-4"/><path d="M4 19h16"/></svg>
                </button>
                <button class="hdr-btn" data-testid="refresh" @click="refresh()" :title="t('refresh')" :aria-label="t('refresh')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.6-6.4"/><path d="M21 3v6h-6"/></svg>
                </button>
                <button class="hdr-btn" @click="logout()" :title="t('logout')" :aria-label="t('logout')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                </button>
            </div>
        </header>

        <main x-show="subview==='counter'">
            <div class="mantra-bar">
                <div class="mantra-row" x-show="!mantraMode">
                    <select class="mantra-select mantra-title" data-testid="mantra-select" :value="mantraId" @change="switchMantra($event.target.value)" :aria-label="t('mantraName')">
                        <template x-for="m in mantras" :key="m.id"><option :value="m.id" :selected="m.id === mantraId" x-text="m.name"></option></template>
                    </select>
                    <button class="mantra-btn" data-testid="mantra-edit" @click="newMantra = mantraName(); mantraMode = 'rename'" :title="t('editMantra')" :aria-label="t('editMantra')">&#9998;</button>
                    <button class="mantra-btn" data-testid="mantra-add" @click="newMantra = ''; mantraMode = 'add'" :title="t('addMantra')" :aria-label="t('addMantra')">+</button>
                    <button class="mantra-btn" data-testid="mantra-del" x-show="mantraId !== 1" @click="deleteMantra()" :title="t('deleteMantra')" :aria-label="t('deleteMantra')">&times;</button>
                </div>
                <div class="mantra-row" x-show="mantraMode">
                    <input class="mantra-select" data-testid="mantra-new" maxlength="100" x-model="newMantra" :placeholder="t('mantraName')" @keydown.enter="saveMantra()" @keydown.escape="mantraMode = ''" />
                    <button class="mantra-btn" data-testid="mantra-save" @click="saveMantra()" x-text="t('save')"></button>
                    <button class="mantra-btn" @click="mantraMode = ''; newMantra = ''">&times;</button>
                </div>
                <div class="mala-pill streak-pill" x-show="streak > 0" data-testid="streak"><span>🔥</span><span><b x-text="streak"></b> <span x-text="t('streak')"></span></span></div>
            </div>

            <div class="ledger">
                <div class="ledger-cell today">
                    <div class="ledger-eyebrow">
                        <span class="kpi-chip">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 18h16"/><path d="M8 18a4 4 0 0 1 8 0"/><path d="M12 3v3"/><path d="M4.5 9.5 6 11"/><path d="M19.5 9.5 18 11"/></svg>
                        </span>
                        <span x-text="t('today')"></span>
                    </div>
                    <div class="ledger-num" :class="numSize(fmt(today))" data-testid="today-total" x-text="fmt(today)"></div>
                    <div class="mala-pill">
                        <span class="bead-glyph">
                            <svg width="34" height="8" viewBox="0 0 34 8" fill="none" aria-hidden="true"><line x1="1" y1="4" x2="33" y2="4" stroke="currentColor" stroke-width="1" opacity="0.35"/><circle cx="4" cy="4" r="2.5" fill="currentColor"/><circle cx="12" cy="4" r="2.5" fill="currentColor"/><circle cx="20" cy="4" r="2.5" fill="currentColor"/><circle cx="28" cy="4" r="2.5" fill="currentColor"/></svg>
                        </span>
                        <span><b data-testid="today-malas" x-text="fmt(todayMalas)"></b> <span x-text="t('malas')"></span></span>
                    </div>
                    <div class="goal-bar" x-show="goal > 0"><i :style="'width:' + goalPct() + '%'"></i></div>
                    <div class="goal-note" x-show="goal > 0" x-text="goalDone() ? t('goalDone') : fmt(todayMalas) + ' / ' + fmt(goal)"></div>
                </div>
                <div class="ledger-cell total">
                    <div class="ledger-eyebrow">
                        <span class="kpi-chip">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 3 8l9 5 9-5-9-5Z"/><path d="M3 12l9 5 9-5"/><path d="M3 16l9 5 9-5"/></svg>
                        </span>
                        <span x-text="t('total')"></span>
                    </div>
                    <div class="ledger-num" :class="numSize(fmt(total))" data-testid="total" x-text="fmt(total)"></div>
                    <div class="mala-pill">
                        <span class="bead-glyph">
                            <svg width="34" height="8" viewBox="0 0 34 8" fill="none" aria-hidden="true"><line x1="1" y1="4" x2="33" y2="4" stroke="currentColor" stroke-width="1" opacity="0.35"/><circle cx="4" cy="4" r="2.5" fill="currentColor"/><circle cx="12" cy="4" r="2.5" fill="currentColor"/><circle cx="20" cy="4" r="2.5" fill="currentColor"/><circle cx="28" cy="4" r="2.5" fill="currentColor"/></svg>
                        </span>
                        <span><b data-testid="malas" x-text="fmt(malas)"></b> <span x-text="t('malas')"></span></span>
                    </div>
                </div>
            </div>

            <div class="mala-canvas-space">
                <div class="beads-circle-hull" id="beadsCircleHull" x-init="buildBeads($el)"></div>
                <button class="tap-btn" data-testid="tap" @click="tap()">
                    <span class="action-txt" x-text="t('tapToCount')"></span>
                    <span class="count-display" data-testid="current" x-text="current"></span>
                    <span class="progress-badge" x-text="current + ' / 108'"></span>
                </button>
            </div>
            <div class="sess-row">
                <span>⏱ <b data-testid="sess-time" x-text="sessTime()"></b></span>
                <span><b x-text="sessRate()"></b> <span x-text="t('perMin')"></span></span>
                <button class="hdr-btn" data-testid="focus-open" @click="enterFocus()" :title="t('focusMode')" :aria-label="t('focusMode')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9V4h5"/><path d="M20 9V4h-5"/><path d="M4 15v5h5"/><path d="M20 15v5h-5"/></svg>
                </button>
            </div>

            <div class="card sync-box">
                <h3 x-text="t('addPhysical')"></h3>
                <div class="input-row">
                    <input type="number" data-testid="manual" x-model="manualVal" :placeholder="t('addCount')" min="1" inputmode="numeric" />
                    <button class="sync-btn" data-testid="add" @click="addManual()" x-text="t('addCount')"></button>
                </div>
            </div>

            <details class="card goals sync-box">
                <summary x-text="t('goals')"></summary>
                <label class="goal-form" style="display:flex;">
                    <span x-text="t('goalMalas')"></span>
                    <input type="number" min="0" inputmode="numeric" x-model.number="goal" @change="setGoal(goal)" data-testid="goal-input" />
                </label>
                <template x-if="sankalp">
                    <div style="margin-top: 0.9rem;">
                        <div style="font-size: 0.85rem; font-weight: 700;" x-text="fmt(sankalp.target) + ' · ' + sankalp.deadline"></div>
                        <div class="goal-bar" style="margin-top: 0.4rem;"><i :style="'width:' + sankPct() + '%'"></i></div>
                        <div class="sank-stats">
                            <span><b x-text="fmt(total)"></b> / <span x-text="fmt(sankalp.target)"></span> (<span x-text="Math.floor(sankPct())"></span>%)</span>
                            <span x-show="!sankExpired() && sankPerDay() > 0"><b x-text="fmt(sankPerDay())"></b> <span x-text="t('perDay')"></span></span>
                            <span x-show="sankExpired()" x-text="t('expired')"></span>
                            <span x-show="!sankExpired() && sankPerDay() === 0" x-text="t('sankDone')"></span>
                        </div>
                        <div class="sank-stats" x-show="!sankExpired()"><span><b x-text="sankDaysLeft()"></b> <span x-text="t('daysLeft')"></span></span></div>
                        <button class="reset-link" style="margin-top: 0.5rem;" data-testid="sankalp-clear" @click="clearSankalp()" x-text="t('clearBtn')"></button>
                    </div>
                </template>
                <template x-if="!sankalp">
                    <div style="margin-top: 0.9rem;">
                        <div class="goal-form" style="flex-direction: column;">
                            <label><span x-text="t('sankTarget')"></span><input type="number" min="1" inputmode="numeric" x-model.number="sankDraft.target" data-testid="sankalp-target" /></label>
                            <label><span x-text="t('deadline')"></span><input type="date" x-model="sankDraft.deadline" data-testid="sankalp-deadline" /></label>
                        </div>
                        <div class="action-link-bar" style="margin-top: 0.6rem;"><button class="sync-btn" data-testid="sankalp-set" @click="setSankalp()" x-text="t('setBtn') + ' · ' + t('sankalp')"></button></div>
                    </div>
                </template>
            </details>

            <div class="action-link-bar">
                <button class="reset-link" data-testid="reset" @click="resetToday()" x-text="t('resetToday')"></button>
            </div>
        </main>

        <!-- HISTORY VIEW -->
        <section x-show="subview==='history'" style="flex:1;">
            <div class="history-wrap">
                <div class="ledger" style="margin-bottom: 1rem;">
                    <div class="ledger-cell today">
                        <div class="ledger-eyebrow">
                            <span class="kpi-chip">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M8 17v-5"/><path d="M13 17V8"/><path d="M18 17v-3"/></svg>
                            </span>
                            <span x-text="t('selected')"></span>
                        </div>
                        <div class="ledger-num" :class="numSize(fmt(rangeSum))" data-testid="range-sum" x-text="fmt(rangeSum)"></div>
                        <div class="mala-pill">
                            <span class="bead-glyph">
                                <svg width="34" height="8" viewBox="0 0 34 8" fill="none" aria-hidden="true"><line x1="1" y1="4" x2="33" y2="4" stroke="currentColor" stroke-width="1" opacity="0.35"/><circle cx="4" cy="4" r="2.5" fill="currentColor"/><circle cx="12" cy="4" r="2.5" fill="currentColor"/><circle cx="20" cy="4" r="2.5" fill="currentColor"/><circle cx="28" cy="4" r="2.5" fill="currentColor"/></svg>
                            </span>
                            <span><b x-text="fmt(Math.floor(rangeSum / 108))"></b> <span x-text="t('malas')"></span></span>
                        </div>
                    </div>
                    <div class="ledger-cell total">
                        <div class="ledger-eyebrow">
                            <span class="kpi-chip">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 3 8l9 5 9-5-9-5Z"/><path d="M3 12l9 5 9-5"/><path d="M3 16l9 5 9-5"/></svg>
                            </span>
                            <span x-text="t('total')"></span>
                        </div>
                        <div class="ledger-num" :class="numSize(fmt(total))" x-text="fmt(total)"></div>
                        <div class="mala-pill">
                            <span class="bead-glyph">
                                <svg width="34" height="8" viewBox="0 0 34 8" fill="none" aria-hidden="true"><line x1="1" y1="4" x2="33" y2="4" stroke="currentColor" stroke-width="1" opacity="0.35"/><circle cx="4" cy="4" r="2.5" fill="currentColor"/><circle cx="12" cy="4" r="2.5" fill="currentColor"/><circle cx="20" cy="4" r="2.5" fill="currentColor"/><circle cx="28" cy="4" r="2.5" fill="currentColor"/></svg>
                            </span>
                            <span><b x-text="fmt(malas)"></b> <span x-text="t('malas')"></span></span>
                        </div>
                    </div>
                </div>
                <div class="chart-types">
                    <button :class="chartType==='weekly' ? 'active' : ''" data-testid="ct-weekly" @click="setChartType('weekly')" x-text="t('weekly')"></button>
                    <button :class="chartType==='monthly' ? 'active' : ''" data-testid="ct-monthly" @click="setChartType('monthly')" x-text="t('monthly')"></button>
                    <button :class="chartType==='yearly' ? 'active' : ''" data-testid="ct-yearly" @click="setChartType('yearly')" x-text="t('yearly')"></button>
                </div>
                <div class="chart-controls">
                    <button data-testid="chart-older" @click="pageChart(-1)">‹</button>
                    <span class="chart-range" data-testid="chart-range" x-text="chartRange"></span>
                    <button data-testid="chart-newer" @click="pageChart(1)" :disabled="chartCursor===0">›</button>
                </div>
                <canvas id="njChart" height="240"></canvas>
                <div class="heat-title" x-text="t('activity')"></div>
                <div class="chart-controls">
                    <button data-testid="heat-older" @click="pageHeat(-1)">‹</button>
                    <span class="chart-range" data-testid="heat-year" x-text="heatYear"></span>
                    <button data-testid="heat-newer" @click="pageHeat(1)" :disabled="heatYear >= curYear">›</button>
                </div>
                <div class="heat-scroll">
                    <div class="heat-grid" data-testid="heatmap">
                        <template x-for="(c, i) in heatCells" :key="i">
                            <div class="heat-cell" :class="c.lv < 0 ? 'none' : (c.lv ? 'l' + c.lv : '')" :title="c.date ? c.date + ' · ' + fmt(c.count) : ''"></div>
                        </template>
                    </div>
                </div>
            </div>
        </section>

        <div class="focus-ov" x-show="focusOn" x-cloak data-testid="focus" @click="bump(1)" @keydown.escape.window="exitFocus()">
            <button class="focus-exit" data-testid="focus-exit" @click.stop="exitFocus()" x-text="t('exit')"></button>
            <div class="focus-sub" x-text="mantraName()"></div>
            <div class="focus-count" x-text="current"></div>
            <div class="focus-sub"><span x-text="fmt(malas)"></span> <span x-text="t('malas')"></span></div>
        </div>

        <nav class="bottom-nav">
            <button :class="subview==='counter' ? 'active' : ''" data-testid="nav-counter" @click="subview='counter'">
                <span>🧮</span><span x-text="t('appTitle').split(' ')[0]"></span>
            </button>
            <button :class="subview==='history' ? 'active' : ''" data-testid="nav-history" @click="openHistory()">
                <span>📊</span><span x-text="t('history')"></span>
            </button>
        </nav>
    </div>
    </template>

    <script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('sw.js');
        // Reload once when a new service worker takes over, so updates appear immediately.
        if (navigator.serviceWorker.controller) navigator.serviceWorker.addEventListener('controllerchange', () => location.reload());
    }
    // Capture the install prompt before Alpine boots (it can fire early), so the button can offer it.
    window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); window.__njInstallPrompt = e; });
    // Draw each bar's value above it (formatted + theme-aware colour via plugin options).
    const barLabels = {
      id: 'barLabels',
      afterDatasetsDraw(chart, args, options) {
        const { ctx } = chart;
        const fmt = options.fmt || (v => v);
        ctx.save();
        ctx.fillStyle = options.color || '#333';
        ctx.font = '700 11px sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'bottom';
        chart.getDatasetMeta(0).data.forEach((bar, i) => {
          const v = chart.data.datasets[0].data[i];
          if (!v) return;
          ctx.fillText(fmt(v), bar.x, bar.y - 2);
        });
        ctx.restore();
      }
    };
    let audioCtx = null, wakeSentinel = null;
    function app() {
      return {
        view: 'auth', authMode: 'login', subview: 'counter',
        chartType: 'weekly', chartCursor: 0, chart: null, chartRange: '', rangeSum: 0,
        lang: localStorage.getItem('nj_lang') || 'en',
        useK: localStorage.getItem('nj_k') === '1',
        dark: localStorage.getItem('nj_d') === 'true',
        accent: localStorage.getItem('nj_accent') || 'orange',
        showAccents: false,
        bead: localStorage.getItem('nj_bead') || 'rudraksha',
        beadStyles: [
          { id: 'rudraksha', bg: '#7a4a2a', bd: '#4a2a14', img: 'repeating-conic-gradient(rgba(40,20,8,.55) 0deg 12deg,transparent 12deg 60deg)' },
          { id: 'kamalgatta', bg: '#3a2b22', bd: '#1a110b', img: 'radial-gradient(circle,#8a6a4f 0 18%,transparent 22%)' },
          { id: 'haldi', bg: '#c98f1c', bd: '#8a5d0c', img: 'repeating-conic-gradient(rgba(110,65,5,.5) 0deg 8deg,transparent 8deg 40deg)' },
          { id: 'vaijanti', bg: '#8d9196', bd: '#4f5358', img: 'linear-gradient(90deg,transparent 44%,rgba(40,42,46,.6) 44% 56%,transparent 56%)' },
          { id: 'tulsi', bg: '#d6bd85', bd: '#9c7f45' },
          { id: 'chandan', bg: '#c4874a', bd: '#85562a' }, { id: 'sphatik', bg: '#e6eef6', bd: '#8fa6bd' },
          { id: 'karungali', bg: '#2b2320', bd: '#0d0907' }, { id: 'classic', bg: 'var(--primary)', bd: 'var(--primary)' }
        ],
        accents: { orange:'#ea580c', blue:'#1d4ed8', green:'#047857', purple:'#6d28d9', rose:'#9f1239', gold:'#a16207', teal:'#0f766e' },
        token: localStorage.getItem('nj_token') || '',
        username: '', password: '', authError: '',
        manualVal: '',
        local: { days: {}, dirty: {} },
        mantraId: Number(localStorage.getItem('nj_mantra')) || 1, mantras: [{ id: 1, name: 'Default' }], streak: 0, newMantra: '', mantraMode: '',
        total: 0, today: 0, todayMalas: 0, current: 0, malas: 0,
        lastSync: 0, syncMsg: '', _syncStarted: false,
        canInstall: false, deferredPrompt: null,
        goal: 0, sankalp: null, sankDraft: { target: '', deadline: '' },
        sound: localStorage.getItem('nj_sound') === '1', wake: localStorage.getItem('nj_wake') !== '0',
        focusOn: false, clock: Date.now(), sessStart: 0, sessLast: 0, sessCount: 0,
        curYear: new Date().getFullYear(), heatYear: new Date().getFullYear(), heatCells: [],

        async install() {
          if (!this.deferredPrompt) return;
          this.deferredPrompt.prompt();
          await this.deferredPrompt.userChoice;
          this.deferredPrompt = null;
          this.canInstall = false;
        },

        t(k) { return (window.NJ_I18N[this.lang] || window.NJ_I18N.en)[k] || k; },
        fmt(n) { return window.NJUtil.formatNumber(n, this.useK, this.lang); },
        // Shrink KPI numbers so long values (lakhs/crores) never clip the ledger cell.
        numSize(s) { const n = (s || '').length; return n > 9 ? 'xs' : n > 6 ? 'sm' : ''; },
        authErrMsg() {
          const m = { bad_credentials: 'Invalid username or password.',
                      username_taken: 'That username is already taken.',
                      invalid: 'Username required and password must be at least 4 characters.' };
          return m[this.authError] || this.authError;
        },
        // Redraw so the chart's baked-in colours/number format follow the new setting.
        setLang(l) { this.lang = l; localStorage.setItem('nj_lang', l); if (this.chart) this.drawChart(); },
        toggleK() { this.useK = !this.useK; localStorage.setItem('nj_k', this.useK ? '1' : '0'); if (this.chart) this.drawChart(); },
        toggleTheme() { this.dark = !this.dark; localStorage.setItem('nj_d', this.dark); this.syncThemeColor(); if (this.chart) this.drawChart(); },
        setBead(b) { this.bead = b; localStorage.setItem('nj_bead', b); this.showAccents = false; },
        setAccent(a) { this.accent = a; localStorage.setItem('nj_accent', a); this.showAccents = false; this.syncThemeColor(); if (this.chart) this.drawChart(); },
        // Keep the browser chrome / PWA theme-color in step with the chosen accent.
        syncThemeColor() { this.$nextTick(() => { const m = document.querySelector('meta[name=theme-color]'); if (m) m.content = getComputedStyle(document.body).getPropertyValue('--primary').trim(); }); },

        async init() {
          const setPrompt = e => { this.deferredPrompt = e; this.canInstall = true; };
          if (window.__njInstallPrompt) setPrompt(window.__njInstallPrompt);
          window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); setPrompt(e); });
          window.addEventListener('appinstalled', () => { this.canInstall = false; this.deferredPrompt = null; });
          this.syncThemeColor();
          this.loadLocal();
          setInterval(() => this.clock = Date.now(), 1000);
          document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') this.wakeOn(); });
          document.addEventListener('fullscreenchange', () => { if (!document.fullscreenElement && this.focusOn) this.exitFocus(); });
          window.addEventListener('popstate', () => { if (this.focusOn) this.exitFocus(); });
          if (this.token) { this.view = 'app'; this.recompute(); this.loadMantras(); this.pull().then(() => this.sync()).catch(() => {}); this.startSync(); this.wakeOn(); }
          else { this.recompute(); }
        },

        todayKey() { return new Date().toISOString().slice(0, 10); },
        loadLocal() {
          try {
            const old = localStorage.getItem('nj_local');   // one-time migration to per-mantra keys
            if (old !== null) { if (localStorage.getItem('nj_local_1') === null) localStorage.setItem('nj_local_1', old); localStorage.removeItem('nj_local'); }
            this.local = JSON.parse(localStorage.getItem('nj_local_' + this.mantraId)) || { days: {}, dirty: {} };
            this.local.days = Object.assign({}, this.local.days); this.local.dirty = Object.assign({}, this.local.dirty);
          } catch (e) { this.local = { days: {}, dirty: {} }; }
          this.goal = Number(localStorage.getItem('nj_goal_' + this.mantraId)) || 0;
          try { this.sankalp = JSON.parse(localStorage.getItem('nj_sankalp_' + this.mantraId)); } catch (e) { this.sankalp = null; }
        },
        saveLocal() { localStorage.setItem('nj_local_' + this.mantraId, JSON.stringify(this.local)); },

        recompute() {
          this.total = Number(this.local.base || 0) + Object.values(this.local.days).reduce((a, b) => a + Number(b), 0);
          this.today = Number(this.local.days[this.todayKey()] || 0);
          this.todayMalas = Math.floor(this.today / 108);
          const d = window.NJUtil.deriveStats(this.total);
          this.malas = d.malas; this.current = d.current;
          const beads = document.querySelectorAll('.bead');
          beads.forEach((b, i) => b.classList.toggle('active', i < this.current));
          // Turn the mala one bead per count so the next bead sits at the top; big jumps (sync/reset) snap.
          const hull = document.getElementById('beadsCircleHull');
          if (hull) {
            const angle = this.total * (360 / 108), prev = this._malaAngle;
            hull.style.transition = prev === undefined || Math.abs(angle - prev) > 30 ? 'none' : '';
            hull.style.transform = 'rotate(' + angle + 'deg)';
            this._malaAngle = angle;
          }
        },

        async api(action, body, qs = '') {
          try {
            const r = await fetch('api.php?action=' + action + qs, {
              method: 'POST', headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify(body || {})
            });
            return { status: r.status, data: await r.json() };
          } catch (e) {
            return { status: 0, data: null };   // offline / network failure
          }
        },

        async doRegister() {
          const { data } = await this.api('register', { username: this.username, password: this.password });
          if (!data) { this.authError = 'Network error.'; return; }
          if (!data.ok) { this.authError = data.error; return; }
          this.afterLogin(data);
        },
        async doLogin(force) {
          const { data } = await this.api('login', { username: this.username, password: this.password, force: force ? 1 : 0 });
          if (!data) { this.authError = 'Network error.'; return; }
          if (data.device_active) { if (confirm(this.t('deviceActiveConfirm'))) return this.doLogin(true); return; }
          if (!data.ok) { this.authError = data.error; return; }
          this.afterLogin(data);
        },
        afterLogin(data) {
          this.token = data.token; localStorage.setItem('nj_token', this.token);
          for (const k of Object.keys(localStorage)) if (k.startsWith('nj_local_')) localStorage.removeItem(k);
          this.mantraId = 1; localStorage.setItem('nj_mantra', 1); this.local = { days: {}, dirty: {} }; this.streak = 0; this.saveLocal();
          this.username = ''; this.password = ''; this.authError = '';
          this.view = 'app'; this.syncMsg = '';
          this.recompute(); this.loadMantras(); this.pull().catch(() => {}); this.startSync(); this.wakeOn();
        },

        async pull() {
          const { status, data } = await this.api('pull', { token: this.token, mantra: this.mantraId });
          if (status === 409) return this.forceLogout();
          if (status === 0 || !data) return;             // offline: keep local
          const days = Object.assign({}, data.days);   // PHP sends [] for no days; an array drops date keys on save
          // pull only returns recent days; keep the older history as a fixed base.
          this.local.base = Number(data.total || 0) - Object.values(days).reduce((a, b) => a + Number(b), 0);
          // Keep unsynced local counts (e.g. manual adds before a refresh); they stay dirty until pushed.
          const dirty = {};
          for (const k of Object.keys(this.local.dirty || {})) {
            if (Number(this.local.days[k] || 0) > Number(days[k] || 0)) { days[k] = Number(this.local.days[k]); dirty[k] = 1; }
          }
          this.streak = Number(data.streak || 0);
          this.local.days = days; this.local.dirty = dirty; this.saveLocal(); this.recompute();
        },

        bump(n) {
          const k = this.todayKey(); const prev = this.total, now = Date.now();
          if (!this.sessStart || now - this.sessLast > 300000) { this.sessStart = now; this.sessCount = 0; }
          this.sessCount += n; this.sessLast = now;
          this.local.days[k] = Number(this.local.days[k] || 0) + n;
          this.local.dirty[k] = 1; this.saveLocal(); this.recompute();
          const done = window.NJUtil.crossedMala(prev, this.total);
          if (this.sound) this.chime(done ? 'bell' : 'tick');
          if (navigator.vibrate) navigator.vibrate(done ? [80, 60, 160] : 40);
          this.animateTap();
          if (done) {
            const m = document.querySelector('.mala-canvas-space');
            if (m) { m.classList.remove('mala-done'); void m.offsetWidth; m.classList.add('mala-done'); }
          }
          this.maybeSyncOnMala(prev, this.total);
        },
        // Retrigger the ripple + number-pop on each count (remove/reflow/re-add).
        animateTap() {
          const btn = document.querySelector('.tap-btn'), num = document.querySelector('.count-display');
          if (btn) { btn.classList.remove('rippling'); void btn.offsetWidth; btn.classList.add('rippling'); }
          if (num) { num.classList.remove('pop'); void num.offsetWidth; num.classList.add('pop'); }
        },
        tap() { this.bump(1); },
        addManual() { const v = parseInt(this.manualVal); if (!v || v <= 0) return; this.manualVal = ''; this.bump(v); this.sync(); },

        async resetToday() {
          if (!confirm(this.t('resetConfirm'))) return;
          const k = this.todayKey();
          this.local.days[k] = 0; delete this.local.dirty[k]; this.saveLocal(); this.recompute();
          await this.api('reset_day', { token: this.token, day: k, mantra: this.mantraId });
        },

        async logout() { await this.api('logout', { token: this.token }); this.forceLogout(); },
        forceLogout() {
          localStorage.removeItem('nj_token'); this.token = ''; this.view = 'auth'; this.wakeOff(); this.exitFocus();
          this.authMode = 'login'; this.syncMsg = this.t('loggedElsewhere');
        },

        // Build the 108-bead ring into the hull element when the app view renders.
        buildBeads(el) {
          if (el.childElementCount) return;
          const beadCount = 108, radiusPct = 45.625; // 146/320 — % so beads track the responsive hull size.
          for (let i = 0; i < beadCount; i++) {
            const bead = document.createElement('div');
            bead.className = 'bead';
            const radians = -(i * (2 * Math.PI / beadCount)) - (Math.PI / 2);  // counter-clockwise layout so the clockwise turn brings the next bead to the top
            // Position via left/top so `transform` stays free for the active-bead scale.
            bead.style.left = 'calc(50% + ' + (Math.cos(radians) * radiusPct) + '%)';
            bead.style.top = 'calc(50% + ' + (Math.sin(radians) * radiusPct) + '%)';
            el.appendChild(bead);
          }
          this.recompute();
        },

        // ---- Mantras ----
        mantraName() { const m = this.mantras.find(x => x.id === this.mantraId); return m ? m.name : ''; },
        async loadMantras() {
          const { data } = await this.api('mantras', { token: this.token });
          if (!data || !data.mantras) return;
          this.mantras = data.mantras;
          if (!this.mantras.some(m => m.id === this.mantraId)) await this.switchMantra(1);
        },
        async switchMantra(id) {
          id = Number(id);
          if (id === this.mantraId) return;
          await this.sync();
          this.mantraId = id; localStorage.setItem('nj_mantra', id);
          this.streak = 0; this.loadLocal(); this.recompute();
          if (this.subview === 'history') { this.drawChart(); this.loadHeat(); }
          await this.pull();
        },
        async addMantra() {
          const name = this.newMantra.trim();
          if (!name) return;
          const { data } = await this.api('add_mantra', { token: this.token, name });
          if (!data || !data.ok) return alert(this.t('saveFailed'));
          this.mantras.push({ id: data.id, name: data.name });
          this.newMantra = ''; this.mantraMode = '';
          await this.switchMantra(data.id);
        },
        saveMantra() { return this.mantraMode === 'rename' ? this.renameMantra() : this.addMantra(); },
        async renameMantra() {
          const name = this.newMantra.trim();
          if (!name) return;
          const { data } = await this.api('rename_mantra', { token: this.token, mantra: this.mantraId, name });
          if (!data || !data.ok) return alert(this.t('saveFailed'));
          const m = this.mantras.find(x => x.id === this.mantraId); if (m) m.name = data.name;
          this.newMantra = ''; this.mantraMode = '';
        },
        async deleteMantra() {
          if (this.mantraId === 1 || !confirm(this.t('deleteMantraConfirm'))) return;
          const id = this.mantraId;
          const { data } = await this.api('delete_mantra', { token: this.token, mantra: id });
          if (!data || !data.ok) return;
          localStorage.removeItem('nj_local_' + id); localStorage.removeItem('nj_goal_' + id); localStorage.removeItem('nj_sankalp_' + id);
          this.mantras = this.mantras.filter(m => m.id !== id);
          this.local = { days: {}, dirty: {} }; this.mantraId = 0; await this.switchMantra(1);
        },

        // ---- Sync engine ----
        async sync() {
          if (!navigator.onLine || !this.token) return;
          const payload = window.NJUtil.dirtyPayload(this.local.days, this.local.dirty);
          if (Object.keys(payload).length === 0) return;
          const { status, data } = await this.api('push', { token: this.token, days: payload, mantra: this.mantraId });
          if (status === 409) return this.forceLogout();
          if (status === 0 || !data) { this.syncMsg = this.t('notSynced'); return; }
          if (data.ok) {
            // Clear dirty only for days whose value we actually pushed; taps that
            // arrived during the await leave days[k] > pushed value -> stay dirty.
            for (const k of Object.keys(payload)) {
              if (Number(this.local.days[k] || 0) <= payload[k]) delete this.local.dirty[k];
            }
            this.saveLocal(); this.lastSync = Date.now(); this.syncMsg = '';
          }
        },
        maybeSyncOnMala(prev, next) {
          if (window.NJUtil.shouldSyncOnMala(prev, next, Date.now() - this.lastSync)) this.sync();
        },
        startSync() {
          if (this._syncStarted) return;
          this._syncStarted = true;
          setInterval(() => this.sync(), 5 * 60 * 1000);            // 5-min timer
          window.addEventListener('online', () => this.sync());     // reconnect
          document.addEventListener('visibilitychange', () => {     // flush on hide
            if (document.visibilityState === 'hidden') {
              const p = window.NJUtil.dirtyPayload(this.local.days, this.local.dirty);
              if (Object.keys(p).length && navigator.sendBeacon) {
                navigator.sendBeacon('api.php?action=push',
                  new Blob([JSON.stringify({ token: this.token, days: p, mantra: this.mantraId })], { type: 'application/json' }));
              }
            }
          });
        },
        async refresh() { await this.sync(); await this.pull(); },

        // ---- History / charts ----
        openHistory() { this.subview = 'history'; this.chartCursor = 0; this.heatYear = this.curYear; this.drawChart(); this.loadHeat(); },
        async loadHeat() {
          const { status, data } = await this.api('heatmap', { token: this.token, mantra: this.mantraId, year: this.heatYear });
          if (status === 409) return this.forceLogout();
          this.heatCells = window.NJUtil.heatGrid(this.heatYear, data || {});
        },
        pageHeat(d) { this.heatYear = Math.min(this.curYear, this.heatYear + d); this.loadHeat(); },

        // ---- Goals / sankalp (per mantra) ----
        setGoal(v) { this.goal = Math.max(0, parseInt(v) || 0); localStorage.setItem('nj_goal_' + this.mantraId, this.goal); },
        goalPct() { return this.goal > 0 ? Math.min(100, this.todayMalas / this.goal * 100) : 0; },
        goalDone() { return this.goal > 0 && this.todayMalas >= this.goal; },
        setSankalp() {
          const target = parseInt(this.sankDraft.target);
          if (!target || target < 1 || !this.sankDraft.deadline) return;
          this.sankalp = { target, deadline: this.sankDraft.deadline };
          localStorage.setItem('nj_sankalp_' + this.mantraId, JSON.stringify(this.sankalp));
          this.sankDraft = { target: '', deadline: '' };
        },
        clearSankalp() { this.sankalp = null; localStorage.removeItem('nj_sankalp_' + this.mantraId); },
        sankDiff() { return window.NJUtil.dayDiff(this.todayKey(), this.sankalp.deadline); },
        sankExpired() { return !!this.sankalp && this.sankDiff() < 0; },
        sankDaysLeft() { return Math.max(1, this.sankDiff() + 1); },
        sankPct() { return this.sankalp ? Math.min(100, this.total / this.sankalp.target * 100) : 0; },
        sankPerDay() { return this.sankalp && !this.sankExpired() ? window.NJUtil.requiredPerDay(this.sankalp.target, this.total, this.sankDaysLeft()) : 0; },

        // ---- Sound / wake lock ----
        toggleSound() { this.sound = !this.sound; localStorage.setItem('nj_sound', this.sound ? '1' : '0'); },
        chime(kind) {
          try {
            audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
            if (audioCtx.state === 'suspended') audioCtx.resume();
            window.NJUtil.chime(audioCtx, kind);
          } catch (e) {}
        },
        toggleWake() { this.wake = !this.wake; localStorage.setItem('nj_wake', this.wake ? '1' : '0'); this.wake ? this.wakeOn() : this.wakeOff(); },
        async wakeOn() {
          if (!this.wake || wakeSentinel || this.view !== 'app' || !('wakeLock' in navigator)) return;
          try {
            wakeSentinel = await navigator.wakeLock.request('screen');
            wakeSentinel.addEventListener('release', () => { wakeSentinel = null; });
          } catch (e) {}
        },
        wakeOff() { if (wakeSentinel) wakeSentinel.release().catch(() => {}); wakeSentinel = null; },

        // ---- Session timer (resets after 5 min idle) ----
        sessActive() { return this.sessStart > 0 && this.clock - this.sessLast <= 300000; },
        sessTime() {
          const s = this.sessActive() ? Math.floor((this.clock - this.sessStart) / 1000) : 0;
          return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
        },
        sessRate() {
          const ms = this.sessActive() ? this.clock - this.sessStart : 0;
          return ms < 10000 ? '—' : this.fmt(Math.round(this.sessCount / (ms / 60000)));
        },

        // ---- Focus mode ----
        enterFocus() {
          this.focusOn = true; history.pushState({ nj: 'focus' }, '');
          Promise.resolve(document.documentElement.requestFullscreen?.()).catch(() => {});
        },
        exitFocus() {
          if (!this.focusOn) return;
          this.focusOn = false;
          if (document.fullscreenElement) Promise.resolve(document.exitFullscreen?.()).catch(() => {});
          if (history.state && history.state.nj === 'focus') history.back();
        },
        setChartType(t) { this.chartType = t; this.chartCursor = 0; this.drawChart(); },
        pageChart(d) { this.chartCursor = Math.max(0, this.chartCursor - d); this.drawChart(); },
        async drawChart() {
          const { status, data } = await this.api('chart', { token: this.token, mantra: this.mantraId },
            '&type=' + this.chartType + '&cursor=' + this.chartCursor);
          if (status === 409) return this.forceLogout();
          if (!data || !data.labels) return;
          this.chartRange = data.range || '';
          this.rangeSum = data.values.reduce((a, b) => a + Number(b), 0);
          const ctx = document.getElementById('njChart');
          if (this.chart) this.chart.destroy();
          const tick = this.dark ? '#a3968e' : '#786d66';
          const grid = this.dark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
          const accent = getComputedStyle(document.body).getPropertyValue('--primary').trim() || '#f97316';
          this.chart = new Chart(ctx, {
            type: 'bar',
            data: { labels: data.labels, datasets: [{ label: this.t(this.chartType), data: data.values, backgroundColor: accent, borderRadius: 6 }] },
            options: {
              responsive: true, layout: { padding: { top: 18 } },
              plugins: {
                legend: { display: false },
                barLabels: { fmt: (v) => this.fmt(v), color: this.dark ? '#f4efe9' : '#2c2520' }
              },
              scales: {
                y: { beginAtZero: true, ticks: { color: tick, callback: (v) => this.fmt(v) }, grid: { color: grid } },
                x: { ticks: { color: tick }, grid: { display: false } }
              }
            },
            plugins: [barLabels]
          });
        }
      };
    }
    </script>
</body>
</html>
