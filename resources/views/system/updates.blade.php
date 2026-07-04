@extends('layouts.app')
@section('title','Cập nhật hệ thống')
@section('content')
<div class="topbar">
    <div>
        <h1>Cập nhật hệ thống</h1>
        <p>Phiên bản hiện tại: <strong>{{ $currentVersion }}</strong></p>
    </div>
    <a class="button" href="{{ route('system.info') }}">Thông tin hệ thống</a>
</div>

<section class="panel">
    <h2>1. Kiểm tra gói patch</h2>
    <p>Upload file ZIP do công cụ phát hành của Inventory tạo. Bước này chỉ đọc manifest và checksum, chưa thay đổi hệ thống.</p>
    @unless($zipAvailable)
        <div class="alert error">PHP trên máy chủ chưa bật ZipArchive nên chưa thể cài patch ZIP.</div>
    @endunless
    <form method="POST" enctype="multipart/form-data" action="{{ route('system.updates.inspect') }}" class="form-grid">
        @csrf
        <label class="full">File patch ZIP
            <input type="file" name="patch" accept=".zip,application/zip" required @disabled(!$zipAvailable)>
            <small>Tối đa 50 MB. Hệ thống sẽ kiểm tra cấu trúc ZIP, manifest và checksum trước khi cho cài.</small>
        </label>
        <div class="full actions"><button type="submit" class="primary" @disabled(!$zipAvailable)>Kiểm tra patch</button></div>
    </form>
</section>

@if($staged)
<section class="panel update-preview">
    <h2>2. Xác nhận cài đặt</h2>
    <dl class="system-info">
        <dt>Phiên bản</dt><dd>{{ $staged['manifest']['from_version'] }} → <strong>{{ $staged['manifest']['to_version'] }}</strong></dd>
        <dt>PHP tối thiểu</dt><dd>{{ $staged['manifest']['php_min'] }}</dd>
        <dt>File thêm/sửa</dt><dd>{{ $staged['file_count'] }}</dd>
        <dt>File xóa</dt><dd>{{ $staged['delete_count'] }}</dd>
        <dt>Migration</dt><dd>{{ !empty($staged['manifest']['run_migrations']) ? 'Có' : 'Không' }}</dd>
        <dt>SHA-256 gói</dt><dd><code>{{ $staged['package_sha256'] }}</code></dd>
        <dt>Mã xác nhận</dt><dd><code>{{ $staged['confirmation_phrase'] }}</code></dd>
    </dl>
    @if(!empty($staged['manifest']['notes']))
        <h3>Nội dung cập nhật</h3>
        <ul>@foreach($staged['manifest']['notes'] as $note)<li>{{ $note }}</li>@endforeach</ul>
    @endif
    <details>
        <summary>Xem danh sách file</summary>
        <h4>Thêm / sửa</h4>
        <ul class="compact-list">@foreach($staged['manifest']['files'] as $file)<li><code>{{ $file['path'] }}</code></li>@endforeach</ul>
        @if($staged['manifest']['delete'])
            <h4>Xóa</h4>
            <ul class="compact-list">@foreach($staged['manifest']['delete'] as $file)<li><code>{{ $file }}</code></li>@endforeach</ul>
        @endif
    </details>
    <div class="alert error">
        <strong>Trước khi cài:</strong> hãy sao lưu database. Hệ thống tự sao lưu file bị thay đổi nhưng không thể đảm bảo rollback migration database trên mọi hosting.
    </div>
    <form method="POST" action="{{ route('system.updates.apply') }}" class="form-grid" onsubmit="return confirm('Cài patch {{ $staged['manifest']['to_version'] }} ngay bây giờ? Hệ thống sẽ tạm chuyển sang chế độ bảo trì.')">
        @csrf
        <input type="hidden" name="patch_id" value="{{ $staged['id'] }}">
        <label>Mật khẩu quản trị<input type="password" name="current_password" required autocomplete="current-password"></label>
        <label>Nhập đúng mã xác nhận bên trên<input name="confirmation_text" required autocomplete="off"></label>
        <label class="check full"><input type="checkbox" name="backup_confirmed" value="1" required> Tôi xác nhận đã sao lưu database và hiểu giới hạn rollback migration.</label>
        <div class="full actions"><button type="submit" class="primary">Cài đặt patch {{ $staged['manifest']['to_version'] }}</button></div>
    </form>
</section>
@endif

<section class="panel">
    <h2>Bảo trì sau cập nhật</h2>
    <p>Dùng các tác vụ cố định dưới đây khi hosting không cho chạy Artisan bằng Terminal.</p>
    <div class="row-actions">
        @foreach(['clear-all'=>'Dọn cache mạnh','optimize:clear'=>'Xóa toàn bộ cache','cache:clear'=>'Xóa cache dữ liệu','config:clear'=>'Xóa cache cấu hình','route:clear'=>'Xóa cache đường dẫn','view:clear'=>'Xóa cache giao diện','optimize'=>'Tạo lại cache tối ưu'] as $command=>$label)
            <form method="POST" action="{{ route('system.updates.maintenance') }}">@csrf<input type="hidden" name="command" value="{{ $command }}"><button type="submit">{{ $label }}</button></form>
        @endforeach
        <a class="button" target="_blank" href="{{ route('system.updates.pdf-test') }}">Kiểm tra tạo PDF</a>
    </div>
    <p><small>Quyền ghi thư mục storage: <strong>{{ $pdfWritable ? 'Đạt' : 'Không đạt' }}</strong>. Nếu không đạt, hosting cần cấp quyền ghi cho storage và bootstrap/cache.</small></p>
</section>

<section class="panel">
    <h2>Lịch sử cập nhật</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Thời gian</th><th>Phiên bản</th><th>Trạng thái</th><th>Backup</th></tr></thead>
            <tbody>
            @forelse($history as $item)
                <tr>
                    <td>{{ $item['completed_at'] ?? $item['failed_at'] ?? $item['started_at'] }}</td>
                    <td>{{ $item['from_version'] }} → {{ $item['to_version'] }}</td>
                    <td><span class="status {{ $item['status'] === 'completed' ? 'paid' : 'overdue' }}">{{ $item['status'] === 'completed' ? 'Thành công' : 'Thất bại' }}</span>@if(!empty($item['error']))<small>{{ $item['error'] }}</small>@endif</td>
                    <td><code>{{ $item['backup'] ?? '-' }}</code></td>
                </tr>
            @empty
                <tr><td colspan="4">Chưa có lần cập nhật nào.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
