<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', __('company_portal.title')) — EMS Reinigungsservice</title>
    <style>
        :root {
            --bg: #0A0B0D;
            --panel: #161920;
            --panel-2: #1C1F26;
            --border: #2A2E39;
            --gold: #D4AF37;
            --gold-light: #E6C65B;
            --text: #F3F4F6;
            --text-muted: #9CA3AF;
            --red: #EF4444;
            --green: #22C55E;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            background:
                radial-gradient(900px 500px at 10% 0%, rgba(212,175,55,.09), transparent 55%),
                radial-gradient(900px 600px at 95% 100%, rgba(28,31,38,.6), transparent 60%),
                var(--bg);
            background-attachment: fixed;
            color: var(--text);
            font-size: .9rem;
        }
        a { color: var(--gold-light); text-decoration: none; }
        a:hover { color: var(--gold); }
        .topbar {
            position: sticky; top: 0; z-index: 20;
            display: flex; align-items: center; justify-content: space-between; gap: 1rem;
            padding: .85rem 1.25rem;
            background: rgba(10,11,13,.92);
            border-bottom: 1px solid var(--border);
            backdrop-filter: blur(8px);
        }
        .brand { display: flex; align-items: center; gap: .7rem; font-weight: 800; letter-spacing: .06em; color: var(--gold-light); }
        .brand img { width: 34px; height: 34px; border-radius: 50%; box-shadow: 0 0 14px rgba(212,175,55,.35); }
        .topbar-right { display: flex; align-items: center; gap: .75rem; flex-wrap: wrap; }
        .account-label { color: var(--text-muted); font-size: .8rem; }
        .shell { max-width: 1280px; margin: 0 auto; padding: 1.5rem 1.25rem 3rem; }
        h1 { font-size: 1.5rem; margin-bottom: 1rem; }
        h2 { font-size: 1.1rem; margin: 1.5rem 0 .75rem; color: var(--gold-light); }
        .card {
            background: linear-gradient(180deg, var(--panel), #12141A);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 1.1rem 1.25rem;
            box-shadow: 0 14px 36px rgba(0,0,0,.28);
            margin-bottom: 1rem;
            overflow-x: auto;
        }
        .card-title { font-weight: 700; color: var(--gold-light); margin-bottom: .85rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem; }
        .grid > .card { margin-bottom: 0; }
        .stat { font-size: 1.8rem; font-weight: 800; color: var(--gold); }
        .stat-label { color: var(--text-muted); font-size: .82rem; }
        table { width: 100%; border-collapse: collapse; font-size: .85rem; }
        th, td { padding: .6rem .7rem; text-align: start; border-bottom: 1px solid var(--border); vertical-align: top; }
        th { color: var(--text-muted); font-size: .76rem; text-transform: uppercase; letter-spacing: .04em; }
        tr:last-child td { border-bottom: 0; }
        td.muted, .muted { color: var(--text-muted); }
        .badge { display: inline-block; padding: .15rem .5rem; border-radius: 999px; font-size: .73rem; border: 1px solid var(--border); background: var(--panel-2); white-space: nowrap; }
        .badge-green { color: #86EFAC; border-color: rgba(34,197,94,.4); background: rgba(34,197,94,.1); }
        .badge-red { color: #FCA5A5; border-color: rgba(239,68,68,.4); background: rgba(239,68,68,.1); }
        .badge-yellow { color: #FDE68A; border-color: rgba(245,158,11,.4); background: rgba(245,158,11,.1); }
        .badge-gray { color: var(--text-muted); }
        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            padding: .5rem .9rem; border-radius: 10px; border: 1px solid var(--border);
            background: var(--panel-2); color: var(--text); font-size: .82rem; cursor: pointer;
        }
        .btn:hover { border-color: rgba(212,175,55,.5); color: var(--gold-light); }
        .btn-primary { background: linear-gradient(180deg, var(--gold), #B08A26); color: #141008; border-color: var(--gold); font-weight: 700; }
        .btn-sm { padding: .35rem .6rem; font-size: .76rem; }
        .alert { padding: .7rem 1rem; border-radius: 10px; margin-bottom: 1rem; font-size: .84rem; }
        .alert-success { background: rgba(34,197,94,.1); border: 1px solid rgba(34,197,94,.4); color: #86EFAC; }
        .alert-error { background: rgba(239,68,68,.1); border: 1px solid rgba(239,68,68,.4); color: #FCA5A5; }
        .pagination { display: flex; align-items: center; flex-wrap: wrap; gap: .35rem; margin-top: 1rem; }
        .pagination > .pagination { display: contents; }
        .pagination-info { color: var(--text-muted); font-size: .78rem; margin-inline-end: .35rem; }
        .page-btn { display: inline-flex; align-items: center; justify-content: center; min-width: 32px; padding: .35rem .65rem; border: 1px solid var(--border); border-radius: 8px; background: var(--panel-2); color: var(--text-muted); font-size: .8rem; }
        .page-btn.active { background: linear-gradient(180deg, var(--gold), #B08A26); color: #141008; border-color: var(--gold); font-weight: 700; }
        .page-btn.disabled { opacity: .45; }
        .page-btn.dots { border-color: transparent; background: transparent; }
        @media (max-width: 700px) {
            .topbar { padding: .7rem .9rem; }
            .shell { padding: 1rem .8rem 2rem; }
            .account-label { display: none; }
            table, thead, tbody, tr, th, td { display: block; }
            thead { display: none; }
            tr { border-bottom: 1px solid var(--border); padding: .6rem 0; }
            td { border: 0; padding: .2rem .5rem; }
            td::before { content: attr(data-label); display: block; color: var(--text-muted); font-size: .7rem; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="brand">
            <img src="{{ asset('images/logo-gold.png') }}" alt="EMS">
            <span>EMS · {{ __('company_portal.title') }}</span>
        </div>
        <div class="topbar-right">
            @if(auth('company')->check())
                <span class="account-label">{{ auth('company')->user()->name }}</span>
                <form action="{{ route('company.logout') }}" method="POST">@csrf
                    <button type="submit" class="btn btn-sm">{{ __('messages.logout') }}</button>
                </form>
            @endif
            <a href="{{ route('locale.switch', app()->getLocale() === 'ar' ? 'de' : 'ar') }}" class="btn btn-sm">{{ strtoupper(app()->getLocale()) }}</a>
        </div>
    </header>

    <main class="shell">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif

        @yield('content')
    </main>
</body>
</html>
