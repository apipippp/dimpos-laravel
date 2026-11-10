<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Masuk · DimPOS</title>
    <link rel="icon" href="{{ asset('img/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/dimpos.css') }}">
</head>
<body class="auth">
<div class="auth-card">
    <img src="{{ asset('img/logo.png') }}" class="auth-logo" alt="Logo DimPOS">
    <h1>DimPOS</h1>
    <p class="muted">Order Fast, Close Smart</p>

    @if ($errors->any())
        <div class="alert err">{{ $errors->first() }}</div>
    @endif

    <form method="post" action="{{ route('login.submit') }}" class="stack">
        @csrf
        <label>Username
            <input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
        </label>
        <label>Password
            <input name="password" type="password" autocomplete="current-password" required>
        </label>
        <button class="btn btn-primary btn-block" type="submit">Masuk ke Kasir</button>
    </form>

    <p class="muted small center" style="margin-top:18px">
        {{ $settings->get('store_name', 'Cemil.Land') }} · {{ $settings->get('store_tagline', 'Naikin mood seharian') }}
    </p>
</div>
</body>
</html>
