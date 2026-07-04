@extends('layouts.app')

@section('title', 'Nhật ký thao tác')

@section('content')
@php
    $formatPayload = static function ($payload): string {
        $decoded = json_decode((string) $payload, true);

        if (! is_array($decoded) || $decoded === []) {
            return '-';
        }

        return json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    };

    $actionLabel = static function (?string $action): string {
        if (! $action) {
            return 'Không xác định';
        }

        $map = [
            'login.background_updated' => 'Đổi ảnh nền đăng nhập',
            'login.success' => 'Đăng nhập',
            'login.failed' => 'Đăng nhập thất bại',
            'file.uploaded' => 'Tải file lên',
            'file.deleted' => 'Xóa file',
            'categories.created' => 'Tạo nhóm / loại sản phẩm',
            'categories.updated' => 'Cập nhật nhóm / loại sản phẩm',
            'categories.deleted' => 'Xóa nhóm / loại sản phẩm',
            'category.created' => 'Tạo nhóm / loại sản phẩm',
            'category.updated' => 'Cập nhật nhóm / loại sản phẩm',
            'category.deleted' => 'Xóa nhóm / loại sản phẩm',
            'unit.created' => 'Tạo đơn vị tính',
            'unit.updated' => 'Cập nhật đơn vị tính',
            'unit.deleted' => 'Xóa đơn vị tính',
            'warranty.created' => 'Tạo bảo hành',
            'warranty.updated' => 'Cập nhật bảo hành',
            'warranty.deleted' => 'Xóa bảo hành',
            'price.created' => 'Tạo bảng giá',
            'price.updated' => 'Cập nhật bảng giá',
            'price.deleted' => 'Xóa bảng giá',
            'partner.created' => 'Tạo đối tác',
            'partner.updated' => 'Cập nhật đối tác',
            'partner.deleted' => 'Xóa đối tác',
            'user.created' => 'Tạo tài khoản',
            'user.updated' => 'Cập nhật tài khoản',
            'user.deleted' => 'Xóa tài khoản',
            'product.created' => 'Tạo sản phẩm',
            'product.updated' => 'Cập nhật sản phẩm',
            'product.deleted' => 'Xóa sản phẩm',
            'document.created' => 'Tạo phiếu',
            'document.updated' => 'Cập nhật phiếu',
            'document.deleted' => 'Xóa phiếu',
            'purchase.created' => 'Tạo phiếu mua',
            'purchase.updated' => 'Cập nhật phiếu mua',
            'purchase.deleted' => 'Xóa phiếu mua',
            'sale.created' => 'Tạo phiếu bán',
            'sale.updated' => 'Cập nhật phiếu bán',
            'sale.deleted' => 'Xóa phiếu bán',
            'quotation.created' => 'Tạo báo giá',
            'quotation.updated' => 'Cập nhật báo giá',
            'quotation.deleted' => 'Xóa báo giá',
            'warehouse.created' => 'Tạo kho',
            'warehouse.updated' => 'Cập nhật kho',
            'warehouse.deleted' => 'Xóa kho',
            'warehouse_transfer.created' => 'Tạo chuyển kho',
            'warehouse_transfer.updated' => 'Cập nhật chuyển kho',
            'warehouse_transfer.deleted' => 'Xóa chuyển kho',
            'serial_batch.created' => 'Tạo batch serial',
            'serial_batch.quick_purchase.created' => 'Tạo nhanh serial cho phiếu mua',
            'serial_batch.deleted' => 'Xóa batch serial',
            'settings.updated' => 'Cập nhật cài đặt',
        ];

        return $map[$action] ?? ucfirst(str_replace(['.', '_'], ' ', $action));
    };
@endphp

<div class="topbar audit-topbar">
    <div>
        <h1>Nhật ký thao tác</h1>
        <p class="muted">Theo dõi các thay đổi quan trọng trong hệ thống.</p>
    </div>
    <form method="POST" action="{{ route('audit.activity.clear') }}" onsubmit="return confirm('Xóa toàn bộ nhật ký thao tác?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="danger-button">Xóa log</button>
    </form>
</div>

<section class="panel audit-panel responsive-card-table">
    <form class="filters audit-filters" method="GET">
        <label>Tìm hành động
            <input name="action" value="{{ request('action') }}" placeholder="Ví dụ: product.updated, user.created...">
        </label>
        <button type="submit" class="primary">Lọc</button>
        @if(request('action'))
            <a class="button" href="{{ route('audit.activity') }}">Xóa lọc</a>
        @endif
    </form>

    <div class="list-tools">@include('partials.per-page')</div>

    <table class="audit-table">
        <thead>
            <tr>
                <th>Thời gian</th>
                <th>User</th>
                <th>Hành động</th>
                <th>IP</th>
                <th>Chi tiết</th>
            </tr>
        </thead>
        <tbody>
        @forelse($logs as $log)
            <tr>
                <td data-label="Thời gian">
                    <time datetime="{{ $log->created_at }}">{{ date('d/m/Y H:i:s', strtotime($log->created_at)) }}</time>
                </td>
                <td data-label="User">{{ $log->user_name ?? 'Hệ thống' }}</td>
                <td data-label="Hành động">
                    <span class="audit-action-badge">{{ $actionLabel($log->action) }}</span>
                    <small>{{ $log->action }}</small>
                </td>
                <td data-label="IP"><span class="audit-ip">{{ $log->ip_address ?: '-' }}</span></td>
                <td data-label="Chi tiết">
                    <details class="audit-detail">
                        <summary>Chi tiết</summary>
                        <pre>{{ $formatPayload($log->after) }}</pre>
                    </details>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">Chưa có nhật ký thao tác.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    {{ $logs->links() }}
</section>
@endsection
