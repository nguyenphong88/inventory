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
    <title>{{ __('ui.auth_pages.waiting_title') }}</title>
</head>
<body class="login-page">
<section class="login-card">
    <img src="{{ asset(config('inventory.store_logo','images/store-logo.png')) }}" alt="Logo">
    <h1>{{ __('ui.auth_pages.waiting_heading') }}</h1>
    <p>{!! __('ui.auth_pages.waiting_message_html') !!}</p>
    <div id="waiting-status" class="alert">{{ __('ui.auth_pages.keep_open') }}</div>
    <a class="button" href="{{ route('login') }}">{{ __('ui.actions.cancel') }}</a>
</section>
<script>
const waitingI18n = @json(__('ui.auth_pages.waiting_js'));
const poll=async()=>{try{const response=await fetch('{{ route('session-conflict.status') }}',{headers:{Accept:'application/json'},cache:'no-store'});if(!response.ok)throw new Error('status');const data=await response.json();document.getElementById('waiting-countdown').textContent=Math.max(0,Math.ceil(Number(data.remaining??0)));if(data.status==='approved'){location.replace(data.redirect);return}if(data.status==='rejected'||data.status==='expired'){document.getElementById('waiting-status').className='alert error';document.getElementById('waiting-status').textContent=data.status==='rejected'?waitingI18n.rejected:waitingI18n.expired;return}}catch(_){document.getElementById('waiting-status').textContent=waitingI18n.reconnecting}setTimeout(poll,1000)};poll();
</script>
</body>
</html>
