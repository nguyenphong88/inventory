<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    @php
        $assetVersion = static function (string $path): string {
            $fullPath = public_path($path);
            return is_file($fullPath) ? substr(sha1_file($fullPath), 0, 12) : (string) config('inventory.version');
        };
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $assetVersion('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}?v={{ $assetVersion('css/features.css') }}">
    <title>{{ __('ui.auth_pages.login_title') }}</title>
</head>
<body class="login-page" @if(config('inventory.login_background')) style="--login-background:url('{{ asset(config('inventory.login_background')) }}')" @endif>
    <form class="login-card" method="POST" action="{{ route('login.submit') }}">
        @csrf
        <img src="{{ asset(config('inventory.store_logo', 'images/store-logo.png')) }}" alt="Logo">
        <h1>{{ config('inventory.store_name', 'Inventory') }}</h1>
        <label>Email<input name="email" type="email" value="{{ old('email') }}" required autofocus></label>
        <label>{{ __('ui.auth_pages.password') }}<input name="password" type="password" required></label>
        <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('ui.auth_pages.remember') }}</label>
        @error('email')
            <div class="field-error">{{ $message }}</div>
        @enderror
        <button type="submit" class="primary">{{ __('ui.auth_pages.login_button') }}</button>
    </form>
</body>
</html>
