<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    http_response_code(403);
    exit('Forbidden');
}

function theme_mode(): string
{
    $mode = $_SESSION['theme_mode'] ?? 'dark';
    return $mode === 'light' ? 'light' : 'dark';
}

function layout_header(string $title): void
{
    $user = current_user();
    $theme = theme_mode();
    $bodyClass = $theme === 'light' ? 'theme-light' : 'theme-dark';
    $bodyClass .= $user ? ' app-user' : ' auth-page';
    $context = '';
    $displayName = $user ? display_user_name($user) : '';
    if ($user) {
        $context = $user['role'] === 'worker'
            ? 'Shop: ' . ($user['shop_name'] ?? '') . ' | ' . $displayName
            : 'Owner | ' . $displayName;
    }
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
    <meta name="theme-color" content="#050505">
    <style>
        :root {
            --bg: #060606;
            --panel: #121212;
            --panel2: #181818;
            --soft: #202020;
            --text: #ffffff;
            --text2: #d8d8d8;
            --muted: #9b9b9b;
            --gold: #d4af37;
            --gold2: #f4d76a;
            --gold3: #a87d12;
            --line: rgba(255,255,255,.12);
            --goldLine: rgba(212,175,55,.32);
            --danger: #ff5265;
            --success: #2fd27c;
            --warning: #ffcc4d;
            --radius: 14px;
            --bottom: 74px;
            --shadow: 0 10px 30px rgba(0,0,0,.24);
        }
        .theme-light {
            --bg: #f5efe2;
            --panel: #fffdf8;
            --panel2: #fbf4e5;
            --soft: #efe1c0;
            --text: #16120b;
            --text2: #332815;
            --muted: #756848;
            --line: rgba(80,55,12,.16);
            --goldLine: rgba(168,125,18,.36);
            --shadow: 0 14px 34px rgba(80,55,12,.10);
        }
        .theme-light .topbar h1,
        .theme-light .page-title,
        .theme-light .panel-header h3,
        .theme-light .card h2,
        .theme-light .card h3,
        .theme-light label,
        .theme-light td[data-label]::before,
        .theme-light .gold {
            color: #16120b !important;
        }
        .theme-light .camera-badge,
        .theme-light .asset-note,
        .theme-light .muted {
            color: #4e4228;
        }
        .theme-light input,
        .theme-light select,
        .theme-light textarea {
            color: #16120b;
        }
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body { margin: 0; min-height: 100vh; background: var(--bg); color: var(--text); font-family: Arial, Helvetica, sans-serif; font-size: 15px; line-height: 1.35; }
        a { color: inherit; text-decoration: none; }
        .gold { color: var(--gold2) !important; }
        .muted { color: var(--muted); font-size: 13px; line-height: 1.45; }
        .app-shell { min-height: 100vh; display: grid; grid-template-columns: 248px 1fr; }
        .sidebar { position: sticky; top: 0; height: 100vh; overflow: auto; background: #0a0a0a; border-right: 1px solid var(--goldLine); padding: 14px; }
        .theme-light .sidebar { background: #16120b; }
        .brand { display: flex; gap: 10px; align-items: center; padding: 10px; border: 1px solid var(--goldLine); border-radius: 16px; background: linear-gradient(135deg, rgba(212,175,55,.13), rgba(255,255,255,.03)); margin-bottom: 12px; }
        .brand-mark { width: 42px; height: 42px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, var(--gold2), var(--gold3)); color: #000; font-weight: 1000; font-size: 22px; flex: 0 0 42px; }
        .brand-text strong { display: block; color: var(--gold2); font-size: 14px; line-height: 1.12; }
        .brand-text span { display: block; color: #aaa; font-size: 11px; margin-top: 2px; }
        .nav-section-title { margin: 14px 6px 6px; color: #999; font-size: 10px; font-weight: 900; text-transform: uppercase; letter-spacing: .8px; }
        .nav { display: grid; gap: 6px; }
        .nav a { display: flex; align-items: center; gap: 9px; min-height: 42px; padding: 9px 10px; border-radius: 12px; color: #ddd; font-weight: 800; border: 1px solid transparent; font-size: 13px; white-space: nowrap; }
        .nav a:hover { background: rgba(212,175,55,.12); border-color: var(--goldLine); color: var(--gold2); }
        .nav-icon { width: 24px; height: 24px; border-radius: 8px; background: rgba(255,255,255,.07); display: flex; align-items: center; justify-content: center; font-size: 12px; flex: 0 0 24px; }
        .sidebar-user { margin-top: 12px; padding: 10px; border-radius: 14px; border: 1px solid var(--line); background: rgba(255,255,255,.04); }
        .sidebar-user strong { display: block; font-size: 13px; }
        .sidebar-user span { font-size: 10px; color: var(--gold2); font-weight: 900; text-transform: uppercase; }
        .main { min-width: 0; padding: 14px 14px 92px; }
        .content { max-width: 1120px; margin: 0 auto; }
        .topbar { position: sticky; top: 0; z-index: 20; display: flex; align-items: center; justify-content: space-between; gap: 10px; margin: 0 0 12px; padding: 12px 14px; border-radius: 16px; border: 1px solid var(--line); background: rgba(12,12,12,.92); backdrop-filter: blur(14px); box-shadow: var(--shadow); }
        .theme-light .topbar { background: rgba(255,253,248,.94); }
        .topbar h1, .page-title { margin: 0; font-size: 26px; line-height: 1.12; color: var(--gold2); letter-spacing: 0; }
        .topbar p { margin: 3px 0 0; color: var(--muted); font-size: 12px; }
        .user-pill { display: inline-flex; align-items: center; gap: 7px; padding: 7px 9px; border-radius: 999px; border: 1px solid var(--line); background: var(--panel2); color: var(--text2); font-size: 12px; font-weight: 800; }
        .user-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--success); }
        .card, .panel { background: var(--panel); border: 1px solid var(--line); border-radius: var(--radius); padding: 14px; margin-bottom: 12px; box-shadow: var(--shadow); }
        .panel { padding: 0; overflow: hidden; }
        .panel-header { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 13px; border-bottom: 1px solid var(--line); background: linear-gradient(135deg, rgba(212,175,55,.10), rgba(255,255,255,.02)); }
        .panel-header h3, .card h2, .card h3 { margin: 0 0 8px; color: var(--gold2); font-size: 16px; line-height: 1.2; }
        .panel-body { padding: 13px; }
        .premium-card, .box { border: 1px solid var(--line); background: var(--panel2); border-radius: 13px; padding: 12px; }
        .grid { display: grid; gap: 10px; }
        .grid.two, .grid-2 { grid-template-columns: repeat(2, minmax(0,1fr)); }
        .grid.three, .grid-3 { grid-template-columns: repeat(3, minmax(0,1fr)); }
        .grid.four, .grid-4 { grid-template-columns: repeat(4, minmax(0,1fr)); }
        .row, .actions, .spread { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .spread { justify-content: space-between; }
        form.stack, .stack { display: grid; gap: 12px; }
        label { display: grid; gap: 6px; color: var(--gold2); font-size: 13px; font-weight: 900; }
        input, select, textarea { width: 100%; min-height: 46px; border-radius: 12px; border: 1px solid var(--line); background: #1d1d1d; color: var(--text); padding: 11px 12px; font-size: 16px; outline: none; font-family: inherit; }
        .theme-light input, .theme-light select, .theme-light textarea { background: #fffaf0; }
        textarea { min-height: 86px; resize: vertical; line-height: 1.42; }
        option { background: #111; color: #fff; }
        input:focus, select:focus, textarea:focus { border-color: rgba(212,175,55,.75); box-shadow: 0 0 0 3px rgba(212,175,55,.10); }
        input[type=file] { min-height: 50px; padding: 10px; border-style: dashed; background: rgba(212,175,55,.06); }
        input[type=checkbox] { width: 24px; height: 24px; min-height: 24px; margin: 0; accent-color: var(--gold); flex: 0 0 24px; }
        .check-row { min-height: 40px; display: flex; align-items: center; gap: 9px; color: var(--text); font-weight: 900; }
        .file-capture-box { border: 1px dashed var(--goldLine); background: rgba(212,175,55,.06); border-radius: 13px; padding: 11px; margin-bottom: 10px; }
        .file-capture-box label { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .camera-badge { display: inline-flex; align-items: center; justify-content: center; padding: 6px 8px; border-radius: 999px; background: rgba(212,175,55,.14); color: var(--gold2); border: 1px solid var(--goldLine); font-size: 11px; font-weight: 900; white-space: nowrap; }
        .btn, button, input[type=submit] { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 42px; padding: 10px 13px; border-radius: 12px; border: 1px solid var(--goldLine); background: linear-gradient(135deg, var(--gold2), var(--gold3)); color: #080808; font-weight: 1000; font-size: 13px; cursor: pointer; text-decoration: none; white-space: nowrap; line-height: 1.15; }
        .btn.secondary, .btn-secondary, button.secondary { background: #1d1d1d; color: var(--text); border-color: var(--line); }
        .theme-light .btn.secondary, .theme-light .btn-secondary, .theme-light button.secondary { background: #fffaf0; color: #16120b; }
        .btn.primary, button.primary, input.primary { background: linear-gradient(135deg, var(--gold2), var(--gold3)); color: #080808; }
        .btn.danger, button.danger, .btn-danger { background: linear-gradient(135deg, #ff6273, #ac0018); color: #fff; border-color: rgba(255,82,101,.35); }
        .btn-small { min-height: 34px; padding: 8px 10px; border-radius: 10px; font-size: 12px; }
        .bottom-action-bar { position: sticky; bottom: 10px; z-index: 18; display: flex; justify-content: flex-end; gap: 8px; align-items: center; padding: 9px; border-radius: 15px; border: 1px solid var(--goldLine); background: rgba(8,8,8,.94); backdrop-filter: blur(14px); box-shadow: 0 12px 30px rgba(0,0,0,.35); margin-top: 10px; }
        .status, .badge { display: inline-flex; align-items: center; justify-content: center; border-radius: 999px; padding: 5px 8px; font-size: 11px; font-weight: 900; text-transform: uppercase; border: 1px solid var(--line); background: #242424; color: var(--text2); }
        .status.ok, .status-active, .status-completed { background: rgba(47,210,124,.13); border-color: rgba(47,210,124,.32); color: #bfffdc; }
        .status.bad, .status-blocked, .status-cancelled { background: rgba(255,82,101,.13); border-color: rgba(255,82,101,.32); color: #ffd3d8; }
        .flash, .alert { border-radius: 13px; padding: 11px 12px; margin-bottom: 12px; border: 1px solid var(--line); font-weight: 800; background: var(--panel); }
        .flash.success, .alert-success { background: rgba(47,210,124,.12); border-color: rgba(47,210,124,.35); color: #bfffdc; }
        .flash.error, .alert-error { background: rgba(255,82,101,.12); border-color: rgba(255,82,101,.35); color: #ffd3d8; }
        .notice { border: 1px solid rgba(255,204,77,.35); background: rgba(255,204,77,.10); border-radius: 12px; padding: 10px; margin: 10px 0; color: #ffe6a3; }
        .table-scroll { overflow: auto; border-radius: 0 0 var(--radius) var(--radius); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px 11px; border-bottom: 1px solid var(--line); text-align: left; vertical-align: top; font-size: 13px; }
        th { color: var(--gold2); font-size: 11px; text-transform: uppercase; letter-spacing: .5px; background: #111; }
        .theme-light th { background: #21190c; }
        .empty { padding: 18px; text-align: center; color: var(--muted); border: 1px dashed var(--line); border-radius: 12px; background: var(--panel2); }
        .mobile-bottom-nav { display: none; }
        .simple-section-number { width: 26px; height: 26px; border-radius: 50%; background: linear-gradient(135deg,var(--gold2),var(--gold3)); color: #000; display: inline-flex; align-items: center; justify-content: center; font-weight: 1000; margin-right: 8px; }
        .signature-box { min-height: 92px; border: 1px solid var(--goldLine); display: grid; place-items: center; padding: 8px; background: #fff; border-radius: 10px; }
        .signature-box img { max-height: 78px; max-width: 100%; }
        .asset-grid { display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: 10px; }
        .asset-tile { border: 1px solid var(--line); background: var(--panel2); border-radius: 13px; padding: 11px; display: grid; gap: 10px; }
        .asset-thumb { min-height: 112px; border-radius: 11px; border: 1px dashed var(--goldLine); background: rgba(212,175,55,.06); display: grid; place-items: center; overflow: hidden; color: var(--muted); font-size: 12px; font-weight: 900; text-align: center; padding: 8px; }
        .asset-thumb img { max-width: 100%; max-height: 100px; object-fit: contain; background: #fff; border-radius: 8px; }
        .asset-note { color: var(--muted); font-size: 11px; line-height: 1.35; }
        @media (max-width: 980px) {
            .app-shell { display: block; }
            .sidebar { display: none; }
            .main { padding: 10px 10px calc(var(--bottom) + 14px); }
            .topbar { border-radius: 14px; margin-bottom: 10px; align-items: flex-start; }
            .topbar h1 { font-size: 18px; }
            .user-pill { display: none; }
            .grid.three, .grid-3, .grid.four, .grid-4 { grid-template-columns: repeat(2, minmax(0,1fr)); }
            .asset-grid { grid-template-columns: repeat(2, minmax(0,1fr)); }
            .mobile-bottom-nav { position: fixed; left: 0; right: 0; bottom: 0; z-index: 40; display: grid; grid-template-columns: repeat(auto-fit,minmax(46px,1fr)); gap: 0; padding: 7px 7px calc(7px + env(safe-area-inset-bottom)); background: rgba(5,5,5,.96); border-top: 1px solid var(--goldLine); backdrop-filter: blur(16px); }
            .mobile-bottom-nav a { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px; min-height: 52px; border-radius: 11px; color: var(--muted); font-size: 10px; font-weight: 900; }
            .mobile-bottom-nav a.active, .mobile-bottom-nav a:hover { background: rgba(212,175,55,.12); color: var(--gold2); }
            .mobile-bottom-nav b { font-size: 16px; line-height: 18px; }
            .bottom-action-bar { bottom: calc(var(--bottom) + 6px); border-radius: 13px; }
            .bottom-action-bar .btn, .bottom-action-bar button { flex: 1; min-width: 0; }
        }
        @media (max-width: 640px) {
            body { font-size: 14px; }
            .main { padding-left: 8px; padding-right: 8px; }
            .card, .panel { border-radius: 13px; margin-bottom: 10px; }
            .grid.two, .grid-2, .grid.three, .grid-3, .grid.four, .grid-4 { grid-template-columns: 1fr; gap: 8px; }
            .asset-grid { grid-template-columns: 1fr; }
            .btn, button, input[type=submit] { min-height: 39px; padding: 9px 11px; font-size: 12.5px; border-radius: 10px; }
            input, select, textarea { min-height: 44px; border-radius: 11px; padding: 10px 11px; }
            .row .btn, .row button { flex: 1; min-width: 0; }
            table, thead, tbody, tr, td { display: block; width: 100%; }
            thead { display: none; }
            tr { margin: 10px; border: 1px solid var(--line); border-radius: 13px; background: var(--panel2); overflow: hidden; }
            td { display: flex; justify-content: space-between; gap: 10px; border-bottom: 1px solid var(--line); font-size: 13px; }
            td[data-label]::before { content: attr(data-label); flex: 0 0 92px; color: var(--gold2); font-weight: 1000; }
            .bottom-action-bar { left: 8px; right: 8px; padding: 8px; }
        }

        /* Premium glass UI refresh. Visual only: no workflow or data behavior changes. */
        :root {
            --bg: #080807;
            --panel: rgba(18,18,16,.74);
            --panel2: rgba(255,255,255,.055);
            --soft: rgba(255,255,255,.08);
            --text: #f9f6ec;
            --text2: #ece2c8;
            --muted: #b7ac92;
            --gold: #d4af37;
            --gold2: #f6d86b;
            --gold3: #9b7416;
            --line: rgba(255,255,255,.13);
            --goldLine: rgba(246,216,107,.34);
            --radius: 8px;
            --shadow: 0 18px 54px rgba(0,0,0,.38);
            --glass: rgba(19,19,17,.72);
            --glass2: rgba(255,255,255,.07);
            --focus: rgba(246,216,107,.18);
        }
        .theme-light {
            --bg: #f7f2e8;
            --panel: rgba(255,255,255,.78);
            --panel2: rgba(255,250,240,.78);
            --soft: #efe4cc;
            --text: #17130b;
            --text2: #2f2614;
            --muted: #6c5e40;
            --line: rgba(70,48,10,.14);
            --goldLine: rgba(155,116,22,.28);
            --shadow: 0 18px 48px rgba(97,68,18,.12);
            --glass: rgba(255,255,255,.78);
            --glass2: rgba(255,255,255,.58);
            --focus: rgba(155,116,22,.16);
        }
        html { background: var(--bg); }
        body {
            background:
                linear-gradient(145deg, rgba(246,216,107,.08), transparent 24%),
                linear-gradient(315deg, rgba(65,50,18,.22), transparent 34%),
                var(--bg);
            font-family: Inter, "Segoe UI", Arial, Helvetica, sans-serif;
            letter-spacing: 0;
            overflow-x: hidden;
        }
        body::before {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image: linear-gradient(rgba(255,255,255,.028) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.018) 1px, transparent 1px);
            background-size: 44px 44px;
            opacity: .34;
        }
        .theme-light body::before, .theme-light::before { opacity: .16; }
        .main { padding: 18px 18px 98px; position: relative; z-index: 1; }
        .content { max-width: 1180px; }
        .sidebar {
            background: linear-gradient(180deg, rgba(9,9,8,.94), rgba(16,14,10,.88));
            border-right-color: rgba(246,216,107,.22);
            box-shadow: 16px 0 44px rgba(0,0,0,.22);
        }
        .theme-light .sidebar { background: linear-gradient(180deg, #141008, #221a0c); }
        .brand, .topbar, .card, .panel, .premium-card, .box, .sidebar-user, .bottom-action-bar, .asset-tile, .flash, .alert {
            background: linear-gradient(145deg, var(--glass), var(--glass2));
            border-color: var(--line);
            box-shadow: var(--shadow);
            backdrop-filter: blur(18px) saturate(138%);
            -webkit-backdrop-filter: blur(18px) saturate(138%);
        }
        .brand {
            border-color: var(--goldLine);
            padding: 12px;
            margin-bottom: 16px;
        }
        .brand-mark {
            border-radius: 8px;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.45), 0 12px 24px rgba(212,175,55,.18);
        }
        .brand-text strong { font-size: 15px; color: #ffe48a; }
        .brand-text span { color: rgba(255,255,255,.68); }
        .nav-section-title {
            letter-spacing: 0;
            color: rgba(246,216,107,.66);
            margin-top: 18px;
        }
        .nav { gap: 7px; }
        .nav a {
            min-height: 44px;
            border-radius: 8px;
            color: rgba(255,255,255,.78);
            transition: transform .18s ease, background .18s ease, border-color .18s ease, color .18s ease;
        }
        .nav a:hover, .nav a.active {
            background: linear-gradient(135deg, rgba(246,216,107,.20), rgba(255,255,255,.06));
            border-color: rgba(246,216,107,.36);
            color: #ffe48a;
            transform: translateX(2px);
        }
        .nav-icon {
            border-radius: 8px;
            background: rgba(246,216,107,.12);
            color: #ffe48a;
            border: 1px solid rgba(246,216,107,.16);
        }
        .topbar {
            border-radius: 8px;
            padding: 14px 16px;
            border-color: rgba(246,216,107,.18);
        }
        .topbar h1, .page-title {
            font-size: 26px;
            line-height: 1.15;
            color: var(--gold2);
            text-wrap: balance;
        }
        .topbar p { color: var(--muted); }
        .user-pill {
            background: rgba(255,255,255,.08);
            border-color: rgba(246,216,107,.22);
            color: var(--text2);
        }
        .card, .panel {
            border-radius: 8px;
            padding: 16px;
        }
        .panel { padding: 0; }
        .card:hover, .panel:hover, .box:hover, .asset-tile:hover {
            border-color: rgba(246,216,107,.30);
        }
        a.card {
            display: block;
            transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
        }
        a.card:hover { transform: translateY(-2px); box-shadow: 0 22px 62px rgba(0,0,0,.44); }
        .card > strong {
            display: block;
            margin-top: 4px;
            font-size: 28px;
            line-height: 1;
            color: var(--text);
            overflow-wrap: anywhere;
        }
        .panel-header {
            background: linear-gradient(135deg, rgba(246,216,107,.16), rgba(255,255,255,.045));
            padding: 14px 16px;
        }
        .panel-header h3, .card h2, .card h3 { color: var(--gold2); letter-spacing: 0; }
        .grid { gap: 12px; }
        .row, .actions, .spread { gap: 10px; }
        .spread { align-items: flex-start; }
        label {
            color: var(--text2);
            letter-spacing: 0;
        }
        input, select, textarea {
            border-radius: 8px;
            background: rgba(255,255,255,.075);
            border-color: rgba(255,255,255,.13);
            color: var(--text);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.04);
        }
        .theme-light input, .theme-light select, .theme-light textarea {
            background: rgba(255,255,255,.80);
            color: #17130b;
        }
        input:focus, select:focus, textarea:focus {
            border-color: rgba(246,216,107,.72);
            box-shadow: 0 0 0 4px var(--focus), inset 0 1px 0 rgba(255,255,255,.10);
        }
        input[type=file] {
            background: rgba(246,216,107,.075);
            border-color: rgba(246,216,107,.26);
        }
        .btn, button, input[type=submit] {
            border-radius: 8px;
            min-height: 44px;
            border-color: rgba(246,216,107,.36);
            background: linear-gradient(135deg, #ffe98e, #d0a62d 48%, #8d6813);
            box-shadow: 0 10px 24px rgba(155,116,22,.22), inset 0 1px 0 rgba(255,255,255,.44);
            transition: transform .16s ease, box-shadow .16s ease, border-color .16s ease, background .16s ease;
        }
        .btn:hover, button:hover, input[type=submit]:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 30px rgba(155,116,22,.30), inset 0 1px 0 rgba(255,255,255,.48);
        }
        .btn:active, button:active, input[type=submit]:active { transform: translateY(0); }
        .btn.secondary, .btn-secondary, button.secondary {
            background: rgba(255,255,255,.08);
            color: var(--text);
            border-color: rgba(255,255,255,.16);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.06);
        }
        .theme-light .btn.secondary, .theme-light .btn-secondary, .theme-light button.secondary {
            background: rgba(255,255,255,.76);
            color: #17130b;
            border-color: rgba(70,48,10,.16);
        }
        .btn.danger, button.danger, .btn-danger {
            background: linear-gradient(135deg, #ff7a89, #be1b32);
            box-shadow: 0 10px 24px rgba(190,27,50,.22);
        }
        .status, .badge {
            border-radius: 999px;
            background: rgba(255,255,255,.08);
            letter-spacing: 0;
        }
        .status.ok, .status-active, .status-completed {
            background: rgba(47,210,124,.15);
            color: #c9ffe1;
        }
        .theme-light .status.ok, .theme-light .status-active, .theme-light .status-completed { color: #09542d; }
        .status.bad, .status-blocked, .status-cancelled { color: #ffdce0; }
        .table-scroll {
            border: 1px solid var(--line);
            border-radius: 8px;
            background: rgba(255,255,255,.035);
        }
        th {
            background: rgba(246,216,107,.12);
            color: var(--gold2);
            letter-spacing: 0;
        }
        .theme-light th {
            background: #281f0e;
            color: #ffe48a;
        }
        td { color: var(--text); }
        .muted, .asset-note { color: var(--muted); }
        .file-capture-box, .asset-thumb {
            border-radius: 8px;
            background: rgba(246,216,107,.07);
        }
        .check-row {
            border: 1px solid rgba(255,255,255,.10);
            border-radius: 8px;
            padding: 8px 10px;
            background: rgba(255,255,255,.045);
        }
        .theme-light .check-row { background: rgba(255,255,255,.70); color: #17130b; }
        .simple-section-number { border-radius: 8px; }
        .signature-box, canvas[id$="SignatureCanvas"] {
            border-radius: 8px !important;
            box-shadow: inset 0 0 0 1px rgba(0,0,0,.04);
        }
        .auth-page .main {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 22px;
        }
        .auth-page .content { width: min(980px, 100%); }
        .auth-page section.grid.two {
            min-height: auto !important;
            align-items: stretch !important;
            gap: 16px;
        }
        .auth-page section.grid.two > div:first-child,
        .auth-page form.card {
            min-height: 360px;
        }
        .auth-page section.grid.two > div:first-child {
            border: 1px solid var(--goldLine);
            border-radius: 8px;
            padding: 24px;
            background: linear-gradient(145deg, rgba(246,216,107,.15), rgba(255,255,255,.06));
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }
        .auth-page section.grid.two > div:first-child::before {
            content: "CG";
            width: 58px;
            height: 58px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            margin-bottom: auto;
            background: linear-gradient(135deg, var(--gold2), var(--gold3));
            color: #080808;
            font-size: 24px;
            font-weight: 1000;
            box-shadow: 0 16px 30px rgba(212,175,55,.18);
        }
        .auth-page .page-title { font-size: 34px; }
        .auth-page form.card {
            margin: 0;
            justify-content: center;
        }
        @media (max-width: 980px) {
            .main { padding: 12px 12px calc(var(--bottom) + 18px); }
            .topbar {
                border-radius: 8px;
                align-items: center;
            }
            .topbar h1 { font-size: 22px; }
            .grid.three, .grid-3, .grid.four, .grid-4 { grid-template-columns: repeat(2, minmax(0,1fr)); }
            .mobile-bottom-nav {
                gap: 6px;
                padding: 8px 8px calc(8px + env(safe-area-inset-bottom));
                background: rgba(10,10,9,.82);
                box-shadow: 0 -18px 42px rgba(0,0,0,.36);
            }
            .theme-light .mobile-bottom-nav { background: rgba(255,255,255,.84); }
            .mobile-bottom-nav a {
                border-radius: 8px;
                min-height: 54px;
                color: var(--muted);
            }
            .mobile-bottom-nav a.active, .mobile-bottom-nav a:hover {
                background: linear-gradient(135deg, rgba(246,216,107,.18), rgba(255,255,255,.10));
                color: var(--gold2);
            }
            .bottom-action-bar {
                border-radius: 8px;
                background: rgba(10,10,9,.84);
            }
        }
        @media (max-width: 640px) {
            .main { padding-left: 10px; padding-right: 10px; }
            .topbar {
                padding: 12px;
                align-items: flex-start;
            }
            .topbar h1, .page-title { font-size: 21px; }
            .card, .panel {
                border-radius: 8px;
                margin-bottom: 10px;
                padding: 13px;
            }
            .row, .actions, .spread { gap: 8px; }
            .spread { display: grid; grid-template-columns: 1fr; }
            .spread > .row { width: 100%; }
            .spread > .row .btn, .spread > .row button, .actions .btn, .actions button { flex: 1 1 145px; }
            .btn, button, input[type=submit] {
                min-height: 42px;
                border-radius: 8px;
                white-space: normal;
                text-align: center;
            }
            .btn-small { min-height: 36px; }
            input, select, textarea {
                border-radius: 8px;
                font-size: 16px;
            }
            tr {
                border-radius: 8px;
                margin: 10px 0;
            }
            td {
                align-items: flex-start;
                overflow-wrap: anywhere;
            }
            td[data-label]::before { flex-basis: 96px; }
            .auth-page .main { padding: 10px; }
            .auth-page section.grid.two > div:first-child,
            .auth-page form.card {
                min-height: auto;
            }
            .auth-page .page-title { font-size: 28px; }
        }
        @media print {
            .no-print, .sidebar, .topbar, .mobile-bottom-nav, .bottom-action-bar { display: none !important; }
            .app-shell { display: block; }
            .main { padding: 0; background: #fff; }
            .content { max-width: 100%; color: #000; }
            body { background: #fff; color: #000; }
        }
    </style>
</head>
<body class="<?= e($bodyClass) ?>">
<?php if ($user): ?>
<div class="app-shell">
    <aside class="sidebar no-print">
        <a class="brand" href="<?= e(url($user['role'] === 'owner_admin' ? 'dashboard.php' : 'bills/create.php')) ?>">
            <div class="brand-mark">CG</div>
            <div class="brand-text"><strong>CASH ON GOLD</strong><span>Gold receipts</span></div>
        </a>
        <?php layout_sidebar_nav($user); ?>
        <div class="sidebar-user"><strong><?= e($displayName) ?></strong><span><?= e(ucwords(str_replace('_', ' ', (string) $user['role']))) ?></span></div>
    </aside>
    <main class="main">
        <div class="topbar no-print">
            <div><h1><?= e($title) ?></h1><p><?= e($context) ?></p></div>
            <div class="row"><span class="user-pill"><span class="user-dot"></span><?= e($displayName) ?></span><a class="btn secondary btn-small" href="<?= e(url('toggle-theme.php')) ?>"><?= $theme === 'dark' ? 'Light' : 'Dark' ?></a></div>
        </div>
        <div class="content">
<?php else: ?>
<main class="main"><div class="content">
<?php endif; ?>
<?php foreach (pull_flash() as $message): ?>
    <div class="flash <?= e($message['type']) ?>"><?= e($message['message']) ?></div>
<?php endforeach; ?>
<?php
}

function display_user_name(array $user): string
{
    $name = trim((string) ($user['name'] ?? ''));
    if (($user['role'] ?? '') === 'owner_admin' && strcasecmp($name, 'Owner ' . 'Admin') === 0) {
        return 'Owner';
    }
    return $name !== '' ? $name : 'User';
}

function layout_current_path(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $base = trim((string) BASE_URL, '/');
    $prefix = $base !== '' ? '/' . $base . '/' : '/';
    if (str_starts_with($script, $prefix)) {
        return ltrim(substr($script, strlen($prefix)), '/');
    }
    return ltrim(basename($script), '/');
}

function layout_active_class(string $path): string
{
    $current = layout_current_path();
    $target = (string) (parse_url($path, PHP_URL_PATH) ?: $path);
    $isPassword = str_contains($path, 'password=1');
    $passwordOpen = isset($_GET['password']);

    if ($target === 'dashboard.php' && $isPassword) {
        return $current === 'dashboard.php' && $passwordOpen ? ' class="active"' : '';
    }

    if ($target === 'dashboard.php' && $passwordOpen) {
        return '';
    }

    return $target === $current ? ' class="active"' : '';
}

function layout_sidebar_nav(array $user): void
{
    if ($user['role'] === 'owner_admin') {
        $links = [
            ['H', 'Dashboard', 'dashboard.php'],
            ['S', 'Shops', 'owner/shops.php'],
            ['W', 'Workers', 'owner/workers.php'],
            ['B', 'Bills', 'bills/index.php'],
            ['C', 'Customers', 'customers/index.php'],
            ['R', 'Reports', 'owner/reports.php'],
            ['P', 'Password', 'dashboard.php?password=1'],
            ['K', 'Backup', 'owner/backup.php'],
            ['A', 'Audit', 'owner/audit-logs.php'],
            ['X', 'Logout', 'logout.php'],
        ];
        echo '<div class="nav-section-title">Owner</div><nav class="nav">';
    } else {
        $links = [
            ['B', 'New Bill', 'bills/create.php'],
            ['R', 'Receipts', 'bills/index.php'],
            ['C', 'Customers', 'customers/index.php'],
            ['P', 'Password', 'dashboard.php?password=1'],
            ['X', 'Logout', 'logout.php'],
        ];
        echo '<div class="nav-section-title">Worker</div><nav class="nav">';
    }
    foreach ($links as [$icon, $label, $path]) {
        echo '<a' . layout_active_class($path) . ' href="' . e(url($path)) . '"><span class="nav-icon">' . e($icon) . '</span>' . e($label) . '</a>';
    }
    echo '</nav>';
}

function layout_footer(): void
{
    $user = current_user();
    ?>
        </div>
    </main>
<?php if ($user): ?>
</div>
<nav class="mobile-bottom-nav no-print">
    <?php if ($user['role'] === 'owner_admin'): ?>
        <a<?= layout_active_class('dashboard.php') ?> href="<?= e(url('dashboard.php')) ?>"><b>H</b><span>Home</span></a>
        <a<?= layout_active_class('owner/shops.php') ?> href="<?= e(url('owner/shops.php')) ?>"><b>S</b><span>Shops</span></a>
        <a<?= layout_active_class('owner/workers.php') ?> href="<?= e(url('owner/workers.php')) ?>"><b>W</b><span>Workers</span></a>
        <a<?= layout_active_class('bills/index.php') ?> href="<?= e(url('bills/index.php')) ?>"><b>B</b><span>Bills</span></a>
        <a<?= layout_active_class('customers/index.php') ?> href="<?= e(url('customers/index.php')) ?>"><b>C</b><span>Customers</span></a>
        <a<?= layout_active_class('dashboard.php?password=1') ?> href="<?= e(url('dashboard.php?password=1')) ?>"><b>P</b><span>Pass</span></a>
        <a<?= layout_active_class('logout.php') ?> href="<?= e(url('logout.php')) ?>"><b>X</b><span>Logout</span></a>
    <?php else: ?>
        <a<?= layout_active_class('bills/create.php') ?> href="<?= e(url('bills/create.php')) ?>"><b>B</b><span>Buy</span></a>
        <a<?= layout_active_class('bills/index.php') ?> href="<?= e(url('bills/index.php')) ?>"><b>R</b><span>Receipts</span></a>
        <a<?= layout_active_class('customers/index.php') ?> href="<?= e(url('customers/index.php')) ?>"><b>C</b><span>Search</span></a>
        <a<?= layout_active_class('dashboard.php?password=1') ?> href="<?= e(url('dashboard.php?password=1')) ?>"><b>P</b><span>Password</span></a>
        <a<?= layout_active_class('logout.php') ?> href="<?= e(url('logout.php')) ?>"><b>X</b><span>Logout</span></a>
    <?php endif; ?>
</nav>
<?php endif; ?>
</body>
</html>
<?php
}
