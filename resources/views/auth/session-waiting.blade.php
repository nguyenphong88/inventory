<!doctype html>
<html lang="vi">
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
    <title>Chờ xác nhận đăng nhập</title>
</head>
<body class="login-page">
<section class="login-card">
    <img src="{{ asset(config('inventory.store_logo','images/store-logo.png')) }}" alt="Logo">
    <h1>Đang chờ xác nhận</h1>
    <p>Một phiên đăng nhập đang hoạt động. Yêu cầu này sẽ tự được chấp thuận sau <strong id="waiting-countdown">20</strong> giây nếu phiên hiện tại không phản hồi.</p>
    <div id="waiting-status" class="alert">Vui lòng giữ trang này mở.</div>
    <a class="button" href="{{ route('login') }}">Hủy</a>
</section>
<script>
const poll=async()=>{try{const response=await fetch('{{ route('session-conflict.status') }}',{headers:{Accept:'application/json'},cache:'no-store'});if(!response.ok)throw new Error('status');const data=await response.json();document.getElementById('waiting-countdown').textContent=Math.max(0,Math.ceil(Number(data.remaining??0)));if(data.status==='approved'){location.replace(data.redirect);return}if(data.status==='rejected'||data.status==='expired'){document.getElementById('waiting-status').className='alert error';document.getElementById('waiting-status').textContent=data.status==='rejected'?'Phiên hiện tại đã từ chối yêu cầu đăng nhập.':'Yêu cầu đăng nhập đã hết hạn.';return}}catch(_){document.getElementById('waiting-status').textContent='Đang kết nối lại...'}setTimeout(poll,1000)};poll();
</script>
</body>
</html>
