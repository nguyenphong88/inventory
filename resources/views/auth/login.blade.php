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
        @php
            $showLocalQuickLogin = (bool) config('inventory.local_quick_login_enabled')
                && in_array(request()->getHost(), ['localhost', '127.0.0.1'], true)
                && config('inventory.local_quick_login_password') !== '';
        @endphp
        @if($showLocalQuickLogin)
            <label>
                {{ __('ui.auth_pages.local_quick_login') }}
                <select id="local-quick-login" name="local_quick_account">
                    <option value="">{{ __('ui.auth_pages.choose_local_account') }}</option>
                    <option value="admin@inventory.local">Super Admin</option>
                    <option value="manager@inventory.local">Admin</option>
                    <option value="warehouse@inventory.local">{{ __('ui.auth_pages.local_role_warehouse') }}</option>
                    <option value="accounting@inventory.local">{{ __('ui.auth_pages.local_role_accounting') }}</option>
                    <option value="sales@inventory.local">{{ __('ui.auth_pages.local_role_sales') }}</option>
                    <option value="warranty@inventory.local">{{ __('ui.auth_pages.local_role_warranty') }}</option>
                </select>
            </label>
        @endif
        <label>Email<input id="login-email" name="email" type="email" value="{{ old('email') }}" required autofocus></label>
        <label>{{ __('ui.auth_pages.password') }}<input id="login-password" name="password" type="password" required></label>
        <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('ui.auth_pages.remember') }}</label>
        @error('email')
            <div class="field-error">{{ $message }}</div>
        @enderror
        <button type="submit" class="primary">{{ __('ui.auth_pages.login_button') }}</button>
    </form>
    @if($showLocalQuickLogin)
        <script>
            (() => {
                const accountSelect = document.getElementById('local-quick-login');
                const emailInput = document.getElementById('login-email');
                const passwordInput = document.getElementById('login-password');

                const syncQuickLogin = () => {
                    const selected = Boolean(accountSelect?.value);
                    emailInput.disabled = selected;
                    passwordInput.disabled = selected;
                    emailInput.required = !selected;
                    passwordInput.required = !selected;
                    if (selected) accountSelect.focus();
                };

                accountSelect?.addEventListener('change', syncQuickLogin);
                syncQuickLogin();
            })();
        </script>
    @endif
</body>
</html>
