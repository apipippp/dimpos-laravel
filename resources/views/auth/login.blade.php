<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Masuk · DimPOS</title>
    <meta name="theme-color" content="#23255E">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" href="{{ asset('img/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/dimpos.css') }}?v={{ filemtime(public_path('css/dimpos.css')) }}">
</head>
<body class="auth">
<main class="auth-card">
    <div class="auth-head">
        <img src="{{ asset('img/logo.png') }}" class="auth-logo" alt="Logo {{ $settings->get('store_name', 'Cemil.Land') }}">
        <div>
            <h1>DimPOS</h1>
            <p class="muted">Kasir {{ $settings->get('store_name', 'Cemil.Land') }}</p>
        </div>
    </div>

    <form method="post" action="{{ route('login.submit') }}" class="stack">
        @csrf
        <label>Username
            <input name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
        </label>
        <label>Password
            <input name="password" type="password" autocomplete="current-password" required>
        </label>
        <button class="btn btn-primary btn-block" type="submit">Masuk</button>
    </form>

    @if ($settings->get('store_address'))
        <p class="muted small center auth-foot">{{ $settings->get('store_address') }}</p>
    @endif
</main>

@include('partials.popup')
<script src="{{ asset('js/app-ui.js') }}?v={{ filemtime(public_path('js/app-ui.js')) }}"></script>
</body>
</html>
