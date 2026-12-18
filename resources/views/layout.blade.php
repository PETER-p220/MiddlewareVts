<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if(!empty($refresh))<meta http-equiv="refresh" content="{{ $refresh }}">@endif
    <title>@yield('title', 'Dashboard') · FleetWatch</title>
    <script>
        (function () {
            var t = localStorage.getItem('fw-theme');
            if (!t && window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches) t = 'dark';
            if (t === 'dark') document.documentElement.setAttribute('data-theme', 'dark');
        })();
    </script>
    <style>
        :root {
            --bg: #eaf1ff; --surface: #fff; --surface-2: #f5f8ff; --hover: #edf3ff; --hero-1: #1e3a8a; --hero-2: #2563eb; --hero-3: #3b82f6;
            --line: #dbe6fa; --line-soft: #ebf1fc;
            --ink: #0f1d3d; --ink-2: #4a5b7c; --muted: #7b8cab;
            --brand: #1d4ed8; --brand-2: #3b82f6; --brand-soft: #e3ecff;
            --ok: #0f7b4a; --ok-bg: #e5f6ed; --bad: #c0261b; --bad-bg: #fdeceb;
            --warn: #a15c00; --warn-bg: #fff3d6; --info: #2563eb; --info-bg: #e8efff; --off: #5b6575; --off-bg: #eceff4;
            --input-line: #c7d6f2; --code-bg: #e8effc; --attn-line: #f4cdc9; --attn-bg: #fff7f6;
            --r: 14px; --shadow: 0 1px 2px rgba(29,78,216,.06), 0 8px 24px rgba(29,78,216,.07);
        }
        :root[data-theme="dark"] {
            --bg: #091227; --surface: #101c38; --surface-2: #0d1730; --hover: #162548; --hero-1: #0b1d4d; --hero-2: #12307a; --hero-3: #1d4ed8;
            --line: #223149; --line-soft: #1a263b;
            --ink: #e8edf6; --ink-2: #a9b6cb; --muted: #7385a1;
            --brand: #5b8cff; --brand-2: #3b82f6; --brand-soft: #1a2a4d;
            --ok: #3ddc97; --ok-bg: #11291f; --bad: #ff7a70; --bad-bg: #321716;
            --warn: #ffbe55; --warn-bg: #33270d; --info: #7aa2ff; --info-bg: #1a2a4d; --off: #9aa7bb; --off-bg: #1c273b;
            --input-line: #2c3b55; --code-bg: #1a263b; --attn-line: #5a2724; --attn-bg: #231416;
            --shadow: 0 1px 2px rgba(0,0,0,.3), 0 4px 16px rgba(0,0,0,.25);
        }
        * { box-sizing: border-box; }
        html { color-scheme: light; } html[data-theme="dark"] { color-scheme: dark; }
        body { margin: 0; background: var(--bg); color: var(--ink); font: 14px/1.5 Inter, "Segoe UI", system-ui, -apple-system, Roboto, sans-serif; -webkit-font-smoothing: antialiased; transition: background .2s; }
        a { color: inherit; text-decoration: none; }
        .wrap { max-width: 1360px; margin: 0 auto; padding: 0 28px; }

        /* top navigation */
        .topnav { background: var(--hero-1); border-bottom: 1px solid rgba(255,255,255,.12); position: sticky; top: 0; z-index: 20; color: #fff; }
        .topnav .wrap { display: flex; align-items: center; height: 62px; gap: 30px; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 750; font-size: 16.5px; letter-spacing: -.02em; }
        .brand-mark { width: 32px; height: 32px; border-radius: 10px; background: #fff; display: grid; place-items: center; box-shadow: 0 4px 12px rgba(0,0,0,.2); }
        .brand-mark svg { stroke: var(--hero-2); }
        .tabs { display: flex; gap: 4px; }
        .tabs a { display: flex; align-items: center; gap: 8px; padding: 7px 14px; color: rgba(255,255,255,.78); font-weight: 600; border-radius: 9px; transition: .15s; }
        .tabs a svg { width: 16px; height: 16px; }
        .tabs a:hover { color: #fff; background: rgba(255,255,255,.12); }
        .tabs a.on { color: var(--hero-1); background: #fff; }
        .tabs .n { background: var(--bad); color: #fff; font-size: 11px; font-weight: 700; padding: 0 7px; border-radius: 99px; line-height: 18px; }
        .nav-right { margin-left: auto; display: flex; align-items: center; gap: 14px; color: rgba(255,255,255,.7); font-size: 12.5px; }
        .live { display: inline-flex; align-items: center; gap: 7px; color: #fff; font-weight: 600; background: rgba(255,255,255,.15); padding: 3px 11px; border-radius: 99px; }
        .live i { width: 8px; height: 8px; border-radius: 50%; background: #22c55e; animation: pulse 2s infinite; }
        @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(34,197,94,.55); } 70%,100% { box-shadow: 0 0 0 7px rgba(34,197,94,0); } }
        .icon-btn { width: 34px; height: 34px; padding: 0; display: grid; place-items: center; border-radius: 10px; background: rgba(255,255,255,.14); color: #fff; border: 1px solid rgba(255,255,255,.2); }
        .icon-btn:hover { background: rgba(255,255,255,.25); filter: none; }
        .icon-btn svg { width: 16px; height: 16px; }
        .icon-btn .moon { display: none; } [data-theme="dark"] .icon-btn .moon { display: block; } [data-theme="dark"] .icon-btn .sun { display: none; }

        .hero { background: radial-gradient(900px 300px at 85% -20%, rgba(255,255,255,.18), transparent 60%), linear-gradient(135deg, var(--hero-1), var(--hero-2) 60%, var(--hero-3)); color: #fff; padding-bottom: 64px; }
        .page-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; padding-top: 30px; padding-bottom: 0; }
        .page-head .badge { box-shadow: 0 0 0 3px rgba(255,255,255,.18); }
        .page-head button.ghost { background: rgba(255,255,255,.14); color: #fff; border-color: rgba(255,255,255,.35); }
        .page-head button.ghost:hover { background: rgba(255,255,255,.25); }
        .page-head h1 { margin: 0; font-size: 26px; line-height: 1.2; font-weight: 750; letter-spacing: -.025em; }
        .page-head .sub { color: rgba(255,255,255,.78); margin-top: 4px; font-size: 13.5px; }
        .page-head .sub a { color: #fff; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
        main.wrap { padding-bottom: 56px; position: relative; margin-top: -40px; }

        /* KPI tiles */
        .strip { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }
        .strip .cell { background: var(--surface); border: 1px solid var(--line); border-radius: var(--r); box-shadow: var(--shadow); padding: 18px 20px; display: flex; gap: 14px; align-items: center; position: relative; overflow: hidden; transition: transform .15s, box-shadow .15s; }
        .strip .cell:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(29,78,216,.16); }
        .strip .cell::before { content: ""; position: absolute; left: 0; right: 0; top: 0; height: 4px; background: var(--brand-2); }
        .strip .cell:nth-child(1)::before { background: linear-gradient(90deg, var(--hero-2), var(--hero-3)); }
        .strip .cell:nth-child(2)::before { background: #22c55e; } .strip .cell:nth-child(3)::before { background: #ef4444; } .strip .cell:nth-child(4)::before { background: #f59e0b; }
        .strip .ico { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; flex: none; }
        .strip .ico svg { width: 22px; height: 22px; }
        .ico.slate { background: var(--brand-soft); color: var(--brand); } .ico.green { background: var(--ok-bg); color: var(--ok); }
        .ico.red { background: var(--bad-bg); color: var(--bad); } .ico.amber { background: var(--warn-bg); color: var(--warn); }
        .strip .lbl { font-size: 11.5px; font-weight: 650; color: var(--muted); text-transform: uppercase; letter-spacing: .07em; }
        .strip .val { font-size: 30px; font-weight: 750; letter-spacing: -.03em; line-height: 1.15; }
        .strip .note { color: var(--muted); font-size: 12.5px; }
        .strip .bar { position: absolute; left: 0; right: 0; bottom: 0; height: 3px; background: var(--line-soft); }
        .strip .bar b { display: block; height: 100%; background: #22c55e; border-radius: 0 3px 3px 0; }

        /* cards */
        .card { background: var(--surface); border: 1px solid var(--line); border-radius: 16px; box-shadow: var(--shadow); margin-bottom: 22px; overflow: hidden; }
        .card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 16px 24px; border-bottom: 1px solid var(--line); background: linear-gradient(180deg, var(--surface-2), var(--surface)); }
        .card-head h2::before { content: ""; width: 5px; height: 18px; border-radius: 4px; background: linear-gradient(180deg, var(--hero-3), var(--hero-2)); }
        .card.attention .card-head h2::before { background: var(--bad); }
        .card-head h2 { margin: 0; font-size: 15.5px; font-weight: 700; letter-spacing: -.01em; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .card-head .hint { color: var(--muted); font-weight: 450; font-size: 13px; }
        .card-body { padding: 22px 24px; }
        .card-foot { padding: 14px 24px; background: var(--surface-2); border-top: 1px solid var(--line); color: var(--muted); font-size: 13px; }
        .card.attention { border-color: var(--attn-line); }
        .card.attention .card-head { background: var(--attn-bg); border-color: var(--attn-line); }

        /* tables */
        .table-wrap { overflow-x: auto; overflow-y: hidden; }
        table.data { width: 100%; border-collapse: separate; border-spacing: 0; }
        table.data th { text-align: left; white-space: nowrap; padding: 11px 20px; font-size: 11.5px; font-weight: 700; color: var(--brand); text-transform: uppercase; letter-spacing: .07em; border-bottom: 1px solid var(--line); background: var(--surface-2); user-select: none; }
        table.data td { padding: 14px 20px; border-bottom: 1px solid var(--line-soft); vertical-align: middle; transition: background .12s; }
        table.data tbody tr:last-child td { border-bottom: 0; }
        table.data tbody tr:nth-child(even) td { background: color-mix(in srgb, var(--surface-2) 55%, transparent); }
        table.data tbody tr:hover td { background: var(--hover); }
        table.data th:first-child, table.data td:first-child { padding-left: 26px; }
        table.data th:last-child, table.data td:last-child { padding-right: 24px; }
        table.data .r { text-align: right; } table.data .nw { white-space: nowrap; }
        table.data td:first-child { position: relative; }
        table.data th.sortable { cursor: pointer; } table.data th.sortable:hover { color: var(--ink); }
        table.data th.sortable::after { content: "↕"; margin-left: 6px; opacity: .35; font-size: 11px; }
        table.data th.sortable.asc::after { content: "↑"; opacity: 1; color: var(--brand); } table.data th.sortable.desc::after { content: "↓"; opacity: 1; color: var(--brand); }
        tr.flag td:first-child::after, tr.sev-critical td:first-child::after, tr.sev-warning td:first-child::after, tr.sev-info td:first-child::after {
            content: ""; position: absolute; left: 0; top: 8px; bottom: 8px; width: 4px; border-radius: 0 4px 4px 0; background: var(--bad);
        }
        tr.sev-warning td:first-child::after { background: #f0a100; }
        tr.sev-info td:first-child::after { background: var(--info); }
        tr.acked { opacity: .5; }
        .main { font-weight: 600; } .sub { color: var(--muted); font-size: 12.5px; }
        .num { font-variant-numeric: tabular-nums; }
        .mono { font-family: ui-monospace, "Cascadia Mono", Consolas, monospace; font-size: 12.5px; }
        .bad { color: var(--bad); } .ok { color: var(--ok); }
        a.link { color: var(--brand); font-weight: 550; } a.link:hover, a.main:hover { text-decoration: underline; }
        .empty { text-align: center; color: var(--muted); padding: 44px 20px !important; }

        /* vehicle cell */
        .veh { display: flex; align-items: center; gap: 12px; }
        .avatar { width: 38px; height: 38px; border-radius: 11px; display: grid; place-items: center; font-weight: 700; font-size: 13px; color: #fff; flex: none; letter-spacing: .02em; }
        .avatar.off { filter: grayscale(.85); opacity: .75; }
        .meter { height: 5px; background: var(--off-bg); border-radius: 9px; margin-top: 6px; width: 96px; overflow: hidden; }
        .meter b { display: block; height: 100%; background: var(--brand); border-radius: 9px; }
        .meter.over b { background: var(--bad); }
        .chip { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; padding: 1px 8px; border-radius: 7px; background: var(--off-bg); color: var(--ink-2); }
        .chip.bad { background: var(--bad-bg); color: var(--bad); }

        /* attention feed */
        .feed { list-style: none; margin: 0; padding: 0; }
        .feed li { display: flex; align-items: center; gap: 14px; padding: 12px 24px; border-bottom: 1px solid var(--line-soft); transition: background .12s; }
        .feed li:hover { background: var(--hover); }
        .feed li:last-child { border-bottom: 0; }
        .feed .who { font-weight: 600; min-width: 130px; }
        .feed .msg { flex: 1; min-width: 0; color: var(--ink-2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .feed .when { color: var(--muted); font-size: 12.5px; white-space: nowrap; min-width: 84px; text-align: right; }

        /* badges */
        .badge { display: inline-flex; align-items: center; gap: 6px; padding: 2px 10px; border-radius: 99px; font-size: 12px; font-weight: 650; white-space: nowrap; line-height: 20px; }
        .badge.dot::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .badge.green { background: var(--ok-bg); color: var(--ok); } .badge.red { background: var(--bad-bg); color: var(--bad); }
        .badge.amber { background: var(--warn-bg); color: var(--warn); } .badge.blue { background: var(--info-bg); color: var(--info); }
        .badge.grey { background: var(--off-bg); color: var(--off); }
        .count { min-width: 22px; justify-content: center; padding: 0 7px; }

        /* controls */
        .toolbar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        input { font: inherit; padding: 8px 12px; border: 1px solid var(--input-line); border-radius: 10px; background: var(--surface); color: var(--ink); min-width: 0; transition: .15s; }
        input:focus { outline: 3px solid var(--brand-soft); border-color: var(--brand); }
        .search { position: relative; } .search svg { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: var(--muted); }
        .search input { padding-left: 33px; width: 250px; }
        button, .btn { font: inherit; font-weight: 600; padding: 8px 16px; border-radius: 10px; cursor: pointer; border: 1px solid transparent; background: linear-gradient(135deg, var(--brand), var(--brand-2)); color: #fff; transition: .15s; }
        button:hover { filter: brightness(1.08); }
        button.ghost, .btn.ghost { background: var(--surface); color: var(--ink-2); border-color: var(--input-line); }
        button.ghost:hover, .btn.ghost:hover { background: var(--off-bg); filter: none; }
        button.danger { background: var(--surface); color: var(--bad); border-color: var(--attn-line); } button.danger:hover { background: var(--bad-bg); filter: none; }
        button.sm, .btn.sm { padding: 4px 12px; font-size: 12.5px; display: inline-block; }
        form.inline { display: inline; }
        .seg { display: inline-flex; background: var(--brand-soft); padding: 3px; border-radius: 11px; gap: 2px; }
        .seg button { background: transparent; color: var(--ink-2); border: 0; padding: 5px 13px; font-size: 13px; border-radius: 8px; }
        .seg button:hover { filter: none; color: var(--ink); }
        .seg button.on small { color: rgba(255,255,255,.8); } .seg button.on { background: var(--brand); color: #fff; box-shadow: 0 1px 3px rgba(15,23,42,.15); }
        .seg button small { color: var(--muted); font-weight: 600; margin-left: 4px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; align-items: end; }
        .form-grid label { display: block; font-size: 12.5px; font-weight: 600; color: var(--ink-2); margin-bottom: 5px; }
        .form-grid input { width: 100%; }
        .flash, .error { padding: 12px 16px; border-radius: 12px; margin-bottom: 18px; font-weight: 500; }
        .flash { background: var(--ok-bg); color: var(--ok); } .error { background: var(--bad-bg); color: var(--bad); }
        code { background: var(--code-bg); padding: 2px 7px; border-radius: 6px; font-size: 12.5px; }
        .facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; }
        .facts > div { background: var(--surface-2); border: 1px solid var(--line); border-left: 4px solid var(--hero-3); border-radius: 12px; padding: 13px 16px; }
        .facts .k { color: var(--muted); font-size: 11.5px; font-weight: 650; text-transform: uppercase; letter-spacing: .07em; }
        .facts .v { font-weight: 650; margin-top: 3px; font-size: 15px; }
        .pager { display: flex; justify-content: space-between; align-items: center; padding: 14px 24px; border-top: 1px solid var(--line); background: var(--surface-2); }

        /* responsive: tables become cards */
        @media (max-width: 900px) {
            .wrap { padding: 0 16px; } .topnav .wrap { gap: 14px; } .nav-right .clock { display: none; }
            .strip { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .strip .cell { padding: 14px; } .strip .ico { display: none; }
            .feed li { flex-wrap: wrap; gap: 6px 12px; } .feed .msg { flex-basis: 100%; white-space: normal; order: 5; }
            table.stack thead { display: none; }
            table.stack, table.stack tbody, table.stack tr, table.stack td { display: block; width: 100%; }
            table.stack tr { padding: 14px 18px; border-bottom: 1px solid var(--line); }
            table.stack tbody tr:last-child { border-bottom: 0; }
            table.stack td, table.stack th:first-child, table.stack td:first-child, table.stack td:last-child { padding: 6px 0; border: 0; display: grid; grid-template-columns: 112px 1fr; column-gap: 12px; align-items: baseline; text-align: left; background: none !important; }
            table.stack td::before { content: attr(data-label); color: var(--muted); font-size: 11.5px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; }
            table.stack td > * { grid-column: 2; }
            table.stack td > .sub { margin-top: 1px; }
            table.stack td > .badge { justify-self: start; }
            table.stack td.first { display: block; padding-bottom: 8px; } table.stack td.first::before { display: none; }
            table.stack td.first > * { grid-column: auto; }
            table.stack td.r { text-align: left; }
            table.stack td:first-child::after { display: none; }
            table.stack tr { position: relative; }
            table.stack tr.flag, table.stack tr.sev-critical { box-shadow: inset 4px 0 0 var(--bad); }
            table.stack tr.sev-warning { box-shadow: inset 4px 0 0 #f0a100; }
            table.stack tr.sev-info { box-shadow: inset 4px 0 0 var(--info); }
            .search input { width: 100%; } .search { flex: 1; min-width: 180px; }
            .page-head { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>
@php $openAlerts = \App\Models\Alert::whereNull('acknowledged_at')->count(); @endphp
<header class="topnav">
    <div class="wrap">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
            FleetWatch
        </a>
        <nav class="tabs">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard', 'devices.*') ? 'on' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>Devices</a>
            <a href="{{ route('alerts') }}" class="{{ request()->routeIs('alerts') ? 'on' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg>Alerts @if($openAlerts)<span class="n">{{ $openAlerts }}</span>@endif</a>
        </nav>
        <div class="nav-right">
            <span class="live"><i></i> Live</span><span class="clock num">{{ now()->format('D d M · H:i') }}</span>
            <button type="button" class="icon-btn" id="theme" title="Toggle dark mode" aria-label="Toggle dark mode">
                <svg class="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                <svg class="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
            </button>
        </div>
    </div>
</header>

<div class="hero"><div class="wrap page-head">
    <div>
        <h1>@yield('title', 'Dashboard')</h1>
        @hasSection('subtitle')<div class="sub">@yield('subtitle')</div>@endif
    </div>
    <div>@yield('actions')</div>
</div></div>

<main class="wrap">
    @if(session('status'))<div class="flash">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="error">@foreach($errors->all() as $e){{ $e }}<br>@endforeach</div>@endif
    @yield('content')
</main>

<script>
(function () {
    document.getElementById('theme').addEventListener('click', function () {
        var dark = document.documentElement.getAttribute('data-theme') !== 'dark';
        if (dark) document.documentElement.setAttribute('data-theme', 'dark'); else document.documentElement.removeAttribute('data-theme');
        localStorage.setItem('fw-theme', dark ? 'dark' : 'light');
    });

    // Sortable tables: <table data-sortable>, <th data-sort="text|num">, cells use data-v (optional) for the sort value.
    document.querySelectorAll('table[data-sortable]').forEach(function (table) {
        var tbody = table.tBodies[0];
        table.querySelectorAll('th[data-sort]').forEach(function (th, _) {
            th.classList.add('sortable');
            th.addEventListener('click', function () {
                var idx = th.cellIndex, num = th.dataset.sort === 'num';
                var dir = th.classList.contains('asc') ? -1 : 1;
                table.querySelectorAll('th').forEach(function (h) { h.classList.remove('asc', 'desc'); });
                th.classList.add(dir === 1 ? 'asc' : 'desc');
                var val = function (r) {
                    var c = r.cells[idx], v = c.dataset.v !== undefined ? c.dataset.v : c.textContent.trim();
                    return num ? (parseFloat(v) || 0) : v.toLowerCase();
                };
                var rows = [].slice.call(tbody.querySelectorAll('tr[data-search], tr[data-row]'));
                rows.sort(function (a, b) { var x = val(a), y = val(b); return (x > y ? 1 : x < y ? -1 : 0) * dir; });
                var tail = tbody.querySelector('tr.no-match');
                rows.forEach(function (r) { tbody.insertBefore(r, tail); });
            });
        });
    });
})();
</script>
</body>
</html>
