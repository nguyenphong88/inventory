@extends('layouts.app')
@section('title','Thông tin hệ thống')
@section('content')
<h1>Thông tin hệ thống</h1>
<section class="panel"><dl class="system-info"><dt>Ứng dụng</dt><dd>Inventory Management</dd><dt>Phiên bản</dt><dd><button type="button" id="system-version-trigger" class="version-trigger" aria-controls="system-danger-zone" aria-expanded="{{ $errors->hasAny(['current_password','confirmation_text','confirmed'])?'true':'false' }}">{{ $version }}</button></dd><dt>Nền tảng</dt><dd>Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }}</dd><dt>Giấy phép</dt><dd><a href="{{ route('system.license') }}" target="_blank">MIT License</a></dd></dl></section>
@foreach($changelog as $release=>$changes)<section class="panel"><h2>Phiên bản {{ $release }}</h2><ul>@foreach($changes as $change)<li>{{ $change }}</li>@endforeach</ul></section>@endforeach

@if(auth()->user()->isSuperAdmin())
<section id="system-danger-zone" class="panel danger-zone" @if(!$errors->hasAny(['current_password','confirmation_text','confirmed'])) hidden @endif>
    <h2>Xóa toàn bộ dữ liệu</h2>
    <p>Hiện có khoảng <strong>{{ number_format($dataRecordCount,0,',','.') }}</strong> bản ghi hệ thống. Thao tác này xóa sản phẩm, danh mục, đối tác, phiếu mua/bán/báo giá, kho, kế toán, bảo hành, cấu hình, nhật ký, thông báo và file đã upload. Chỉ tài khoản người dùng và phiên hiện tại được giữ lại.</p>
    <p><strong>Không thể hoàn tác.</strong> Hãy sao lưu cơ sở dữ liệu trước khi tiếp tục.</p>
    <form method="POST" action="{{ route('system.reset-data') }}" onsubmit="return confirm('XÁC NHẬN LẦN 2: Xóa vĩnh viễn toàn bộ dữ liệu và chỉ giữ lại tài khoản?')">
        @csrf
        <div class="form-grid">
            <label>Mật khẩu quản trị<input type="password" name="current_password" required autocomplete="current-password"></label>
            <label>Nhập chính xác: <strong>XOA TOAN BO DU LIEU</strong><input name="confirmation_text" required autocomplete="off"></label>
            <label class="check full"><input type="checkbox" name="confirmed" value="1" required> Tôi xác nhận đã sao lưu và hiểu rằng dữ liệu không thể khôi phục.</label>
            <div class="full actions"><button class="danger-button" type="submit">Xóa toàn bộ dữ liệu</button></div>
        </div>
    </form>
</section>
@endif
@endsection
@push('scripts')
@if(auth()->user()->isSuperAdmin())
<script>(()=>{const trigger=document.getElementById('system-version-trigger'),zone=document.getElementById('system-danger-zone');if(!trigger||!zone)return;let clicks=0,timer;trigger.addEventListener('click',()=>{clearTimeout(timer);clicks++;if(clicks>=5){zone.hidden=false;trigger.setAttribute('aria-expanded','true');clicks=0;zone.scrollIntoView({behavior:'smooth',block:'start'});return}timer=setTimeout(()=>clicks=0,3000)})})();</script>
@endif
@endpush
