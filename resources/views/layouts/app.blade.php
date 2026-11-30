@php
    $user = auth()->user();
    $active = $active ?? '';
    $nav = [
        ['route' => 'pos.index', 'key' => 'pos', 'label' => 'Kasir', 'admin' => false, 'icon' => '<path d="M3 5h18v4H3zM5 9v10h14V9M9 13h6"/>'],
        ['route' => 'orders.index', 'key' => 'orders', 'label' => 'Log & Antrean', 'admin' => false, 'icon' => '<path d="M7 3h10l2 3v15l-3-2-2 2-2-2-2 2-2-2-3 2V6z"/><path d="M9 9h6M9 13h6"/>'],
        ['route' => 'reports.index', 'key' => 'reports', 'label' => 'Laporan Harian', 'admin' => false, 'icon' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
        ['route' => 'menus.index', 'key' => 'menus', 'label' => 'Menu & Kategori', 'admin' => true, 'icon' => '<circle cx="12" cy="13" r="8"/><path d="M4 13h16M8 5c1-2 7-2 8 0"/>'],
        ['route' => 'backup.index', 'key' => 'backup', 'label' => 'Backup Database', 'admin' => true, 'icon' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>'],
        ['route' => 'settings.index', 'key' => 'settings', 'label' => 'Pengaturan', 'admin' => true, 'icon' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>'],
    ];
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DimPOS') · DimPOS</title>
    <link rel="icon" href="{{ asset('img/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/dimpos.css') }}?v={{ filemtime(public_path('css/dimpos.css')) }}">
    @stack('styles')
</head>
<body class="app page-{{ $active }}">
<aside class="sidebar" id="sidebar">
    <a href="{{ route('pos.index') }}" class="brand">
        <img src="{{ asset('img/logo.png') }}" alt="Logo DimPOS">
        <span><b>DimPOS</b><small>{{ $settings->get('store_name', 'Cemil.Land') }}</small></span>
    </a>
    <nav aria-label="Navigasi utama">
        @foreach ($nav as $item)
            @if ($item['admin'] && ! $user->isAdmin())
                @continue
            @endif
            @if (\Illuminate\Support\Facades\Route::has($item['route']))
                <a href="{{ route($item['route']) }}" @class(['active' => $active === $item['key']]) @if ($active === $item['key']) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icon'] !!}</svg>
                    {{ $item['label'] }}
                </a>
            @endif
        @endforeach
    </nav>
    <div class="sidebar-foot">
        <div class="who">
            <span class="avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <span>
                <b>{{ $user->name }}</b>
                <small>{{ ucfirst($user->role) }}</small>
            </span>
        </div>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-ghost btn-sm">Keluar</button>
        </form>
    </div>
</aside>
<div class="backdrop" onclick="document.body.classList.remove('nav-open')"></div>
<main class="main">
    <header class="topbar">
        <button class="burger" type="button" onclick="this.setAttribute('aria-expanded', document.body.classList.toggle('nav-open'))" aria-label="Buka navigasi" aria-controls="sidebar" aria-expanded="false">
            <svg aria-hidden="true" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <h1>@yield('title', 'DimPOS')</h1>
        <time class="clock" id="clock">{{ now()->translatedFormat('D, j M') }} · {{ now()->format('H:i') }}</time>
    </header>

    @if (session('success'))
        <div class="alert ok flash" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert err" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert err" role="alert">{{ $errors->first() }}</div>
    @endif

    @yield('content')
</main>
<script>
(function () {
    var c = document.getElementById('clock');
    if (c) {
        var tick = function () {
            var d = new Date();
            c.textContent = d.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short' }) +
                ' · ' + d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        };
        tick();
        setInterval(tick, 15000);
    }
    var f = document.querySelector('.flash');
    if (f) {
        setTimeout(function () { f.style.opacity = '0'; setTimeout(function () { f.remove(); }, 400); }, 4000);
    }
})();
</script>
@stack('scripts')
</body>
</html>
