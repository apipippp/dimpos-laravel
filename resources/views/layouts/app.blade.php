@php
    $user = auth()->user();
    $active = $active ?? '';
    $nav = [
        ['route' => 'pos.index', 'key' => 'pos', 'label' => 'Kasir', 'short' => 'Kasir', 'admin' => false, 'icon' => '<path d="M3 5h18v4H3zM5 9v10h14V9M9 13h6"/>'],
        ['route' => 'orders.index', 'key' => 'orders', 'label' => 'Log & Antrean', 'short' => 'Antrean', 'admin' => false, 'icon' => '<path d="M7 3h10l2 3v15l-3-2-2 2-2-2-2 2-2-2-3 2V6z"/><path d="M9 9h6M9 13h6"/>'],
        ['route' => 'reports.index', 'key' => 'reports', 'label' => 'Laporan Harian', 'short' => 'Laporan', 'admin' => false, 'icon' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
        ['route' => 'menus.index', 'key' => 'menus', 'label' => 'Menu & Kategori', 'short' => 'Menu', 'admin' => true, 'icon' => '<circle cx="12" cy="13" r="8"/><path d="M4 13h16M8 5c1-2 7-2 8 0"/>'],
        ['route' => 'backup.index', 'key' => 'backup', 'label' => 'Backup Database', 'short' => 'Backup', 'admin' => true, 'icon' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>'],
        ['route' => 'settings.index', 'key' => 'settings', 'label' => 'Pengaturan', 'short' => 'Atur', 'admin' => true, 'icon' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>'],
    ];
    $bottomKeys = $user->isAdmin() ? ['pos', 'orders', 'reports', 'menus'] : ['pos', 'orders', 'reports'];
    $moreActive = in_array($active, ['backup', 'settings'], true);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DimPOS') · DimPOS</title>
    <meta name="theme-color" content="#23255E">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" href="{{ asset('img/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/logo.png') }}">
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

<div class="sheet-backdrop" data-close-sheet></div>

<main class="main">
    <header class="topbar">
        <div class="mobile-brand">
            <img src="{{ asset('img/logo.png') }}" alt="">
        </div>
        <h1>@yield('title', 'DimPOS')</h1>
        <time class="clock" id="clock">{{ now()->translatedFormat('D, j M') }} · {{ now()->format('H:i') }}</time>
    </header>

    @yield('content')
</main>

{{-- Mobile Bottom Navigation Bar (App-style) --}}
<nav class="bottom-nav no-print" aria-label="Navigasi mobile">
    @foreach ($nav as $item)
        @if (! in_array($item['key'], $bottomKeys, true))
            @continue
        @endif
        @if (\Illuminate\Support\Facades\Route::has($item['route']))
            <a href="{{ route($item['route']) }}" @class(['bnav-item', 'active' => $active === $item['key']]) @if ($active === $item['key']) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icon'] !!}</svg>
                <span>{{ $item['short'] }}</span>
            </a>
        @endif
    @endforeach
    <button type="button" @class(['bnav-item', 'active' => $moreActive]) data-open-sheet="more-open" aria-label="Menu lainnya">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
            <circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/>
        </svg>
        <span>{{ $user->isAdmin() ? 'Lainnya' : 'Akun' }}</span>
    </button>
</nav>

{{-- Mobile More / Account Pop-up Sheet --}}
<div class="mobile-sheet more-sheet no-print" role="dialog" aria-modal="true" aria-label="Menu lainnya">
    <div class="sheet-head">
        <div class="who">
            <span class="avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <span>
                <b>{{ $user->name }}</b>
                <small class="muted">{{ ucfirst($user->role) }} · {{ $settings->get('store_name', 'Cemil.Land') }}</small>
            </span>
        </div>
        <button type="button" class="sheet-close" data-close-sheet="more-open" aria-label="Tutup">&times;</button>
    </div>
    <div class="more-links">
        @if ($user->isAdmin())
            <a href="{{ route('backup.index') }}" @class(['more-link', 'active' => $active === 'backup'])>
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/></svg>
                <span>Backup Database (.sql)</span>
            </a>
            <a href="{{ route('settings.index') }}" @class(['more-link', 'active' => $active === 'settings'])>
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>
                <span>Pengaturan Toko &amp; Printer</span>
            </a>
        @endif
        <form method="post" action="{{ route('logout') }}" data-confirm="Keluar dari akun kasir?" data-confirm-title="Keluar Akun">
            @csrf
            <button type="submit" class="btn btn-ghost danger btn-block">Keluar dari DimPOS</button>
        </form>
    </div>
</div>

@include('partials.popup')

<script src="{{ asset('js/app-ui.js') }}?v={{ filemtime(public_path('js/app-ui.js')) }}"></script>
@stack('scripts')
</body>
</html>
