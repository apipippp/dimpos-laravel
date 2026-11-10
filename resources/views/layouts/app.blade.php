@php
    $user = auth()->user();
    $active = $active ?? '';
    $nav = [
        ['route' => 'pos.index', 'key' => 'pos', 'label' => 'Kasir', 'admin' => false, 'icon' => '<path d="M3 5h18v4H3zM5 9v10h14V9M9 13h6"/>'],
        ['route' => 'menus.index', 'key' => 'menus', 'label' => 'Menu & Kategori', 'admin' => true, 'icon' => '<circle cx="12" cy="13" r="8"/><path d="M4 13h16M8 5c1-2 7-2 8 0"/>'],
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
    <link rel="stylesheet" href="{{ asset('css/dimpos.css') }}">
    @stack('styles')
</head>
<body class="app page-{{ $active }}">
<aside class="sidebar" id="sidebar">
    <a href="{{ route('pos.index') }}" class="brand">
        <img src="{{ asset('img/logo.png') }}" alt="Logo DimPOS">
        <span><b>DimPOS</b><small>{{ $settings->get('store_name', 'Cemil.Land') }}</small></span>
    </a>
    <nav>
        @foreach ($nav as $item)
            @if ($item['admin'] && ! $user->isAdmin())
                @continue
            @endif
            @if (\Illuminate\Support\Facades\Route::has($item['route']))
                <a href="{{ route($item['route']) }}" class="{{ $active === $item['key'] ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $item['icon'] !!}</svg>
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
        <button class="burger" type="button" onclick="document.body.classList.toggle('nav-open')" aria-label="Menu">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <h1>@yield('title', 'DimPOS')</h1>
        <span class="clock" id="clock"></span>
    </header>

    @if (session('success'))
        <div class="alert ok flash">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert err flash">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert err">{{ $errors->first() }}</div>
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
