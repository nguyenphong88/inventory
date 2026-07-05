@extends('layouts.app')
@section('title', 'Báo cáo')
@section('content')
@php
    $money = fn ($value) => number_format((int) $value, 0, ',', '.').'đ';
    $query = request()->query();
@endphp

<div class="topbar">
    <h1>Báo cáo</h1>
    <div class="actions">
        <a class="button" target="_blank" href="{{ route('reports.print', array_merge(['type' => $type], $query)) }}">In báo cáo</a>
        <a class="button primary" target="_blank" href="{{ route('reports.pdf', array_merge(['type' => $type], $query)) }}">Xuất PDF</a>
    </div>
</div>

<section class="panel">
    <div class="report-tabs">
        @foreach($reportTypes as $key => $label)
            @continue($key !== 'inventory' && ! auth()->user()->isAdmin())
            @continue($key === 'cashflow' && ! config('inventory.accounting_enabled'))
            @continue($key === 'warranty' && ! config('inventory.warranty_management_enabled'))
            <a class="button {{ $type === $key ? 'primary' : '' }}" href="{{ route('reports.index', ['type' => $key]) }}">{{ $label }}</a>
        @endforeach
    </div>
</section>

<form class="panel filters form-grid" method="GET" action="{{ route('reports.index') }}">
    <input type="hidden" name="type" value="{{ $type }}">
    @if($type === 'inventory')
        <label>Kho
            <select name="warehouse_id">
                <option value="">Tất cả kho</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected((string) $filters['warehouse_id'] === (string) $warehouse->id)>{{ $warehouse->name }}</option>
                @endforeach
            </select>
        </label>
    @else
        <label>Từ ngày
            <input type="date" name="from" value="{{ $filters['from'] }}">
        </label>
        <label>Đến ngày
            <input type="date" name="to" value="{{ $filters['to'] }}">
        </label>
    @endif
    @if($type === 'warranty')
        <label>Trạng thái
            <select name="status">
                <option value="">Tất cả</option>
                @foreach($statusLabels as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Loại hồ sơ
            <select name="service_type">
                <option value="">Tất cả</option>
                @foreach($serviceTypeLabels as $value => $label)
                    <option value="{{ $value }}" @selected($filters['service_type'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <div class="actions">
        <button class="primary" type="submit">Lọc báo cáo</button>
        <a class="button" href="{{ route('reports.index', ['type' => $type]) }}">Xóa lọc</a>
    </div>
</form>

@if($type === 'inventory')
    <section class="metrics">
        <div class="metric-card"><span>Sản phẩm</span><strong>{{ $data['summary']['products'] }}</strong></div>
        <div class="metric-card"><span>Tổng tồn</span><strong>{{ number_format($data['summary']['quantity'], 0, ',', '.') }}</strong></div>
        <div class="metric-card"><span>Serial còn tồn</span><strong>{{ number_format($data['summary']['serial_count'], 0, ',', '.') }}</strong></div>
        <div class="metric-card"><span>Giá trị tồn</span><strong>{{ $money($data['summary']['stock_value']) }}</strong></div>
    </section>

    <section class="panel">
        <h2>Tổng tồn theo nhóm / loại sản phẩm</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nhóm / loại sản phẩm</th><th>Tồn kho</th><th>Serial còn tồn</th><th>Giá trị tồn</th></tr></thead>
                <tbody>
                @forelse($data['categoryTotals'] as $row)
                    <tr>
                        <td><span class="category-chip">{{ $row['category'] }}</span></td>
                        <td>{{ number_format($row['quantity'], 0, ',', '.') }}</td>
                        <td>{{ number_format($row['serial_count'], 0, ',', '.') }}</td>
                        <td>{{ $money($row['stock_value']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Chưa có dữ liệu tồn kho.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <h2>Chi tiết tồn kho</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Sản phẩm</th><th>SKU</th><th>Nhóm / loại</th><th>Đơn vị</th><th>Tồn kho</th><th>Serial còn tồn</th><th>Giá trị tồn</th></tr></thead>
                <tbody>
                @forelse($data['items'] as $row)
                    <tr>
                        <td class="text-strong">{{ $row['product']->name }}</td>
                        <td>{{ $row['product']->sku }}</td>
                        <td><span class="category-chip">{{ $row['category'] }}</span></td>
                        <td>{{ $row['unit'] }}</td>
                        <td>{{ number_format($row['quantity'], 0, ',', '.') }}</td>
                        <td>{{ number_format($row['serial_count'], 0, ',', '.') }}</td>
                        <td>{{ $money($row['stock_value']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Chưa có dữ liệu tồn kho.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@elseif($type === 'cashflow')
    <section class="metrics">
        <div class="metric-card"><span>Tổng thu</span><strong>{{ $money($data['summary']['income']) }}</strong></div>
        <div class="metric-card danger"><span>Tổng chi</span><strong>{{ $money($data['summary']['expense']) }}</strong></div>
        <div class="metric-card"><span>Chênh lệch</span><strong>{{ $money($data['summary']['balance']) }}</strong></div>
        <div class="metric-card"><span>Số giao dịch</span><strong>{{ $data['summary']['count'] }}</strong></div>
    </section>

    <section class="panel">
        <h2>Thu chi theo nhóm</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nhóm giao dịch</th><th>Thu</th><th>Chi</th><th>Chênh lệch</th></tr></thead>
                <tbody>
                @forelse($data['byCategory'] as $row)
                    <tr><td>{{ $row['category'] }}</td><td>{{ $money($row['income']) }}</td><td>{{ $money($row['expense']) }}</td><td>{{ $money($row['income'] - $row['expense']) }}</td></tr>
                @empty
                    <tr><td colspan="4">Chưa có giao dịch trong kỳ.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <h2>Chi tiết thu chi</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Ngày</th><th>Loại</th><th>Tài khoản</th><th>Đối tác</th><th>Nhóm</th><th>Số tiền</th><th>Người tạo</th></tr></thead>
                <tbody>
                @forelse($data['items'] as $item)
                    <tr>
                        <td>{{ optional($item->transaction_date)->format('d/m/Y') }}</td>
                        <td>{{ $item->direction === 'in' ? 'Thu' : 'Chi' }}</td>
                        <td>{{ $item->account?->name ?: '-' }}</td>
                        <td>{{ $item->partner?->name ?: '-' }}</td>
                        <td>{{ $item->category ?: 'Khác' }}</td>
                        <td>{{ $money($item->amount) }}</td>
                        <td>{{ $item->creator?->name ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Chưa có giao dịch trong kỳ.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@else
    <section class="metrics">
        <div class="metric-card"><span>Tổng hồ sơ</span><strong>{{ $data['summary']['count'] }}</strong></div>
        <div class="metric-card"><span>Đang xử lý</span><strong>{{ $data['summary']['open'] }}</strong></div>
        <div class="metric-card"><span>Đã hoàn tất</span><strong>{{ $data['summary']['completed'] }}</strong></div>
        <div class="metric-card danger"><span>Từ chối</span><strong>{{ $data['summary']['rejected'] }}</strong></div>
    </section>

    <section class="panel">
        <h2>Thống kê bảo hành</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Trạng thái</th><th>Số hồ sơ</th><th>Loại hồ sơ</th><th>Số hồ sơ</th></tr></thead>
                <tbody>
                    @php $maxRows = max($data['byStatus']->count(), $data['byType']->count()); @endphp
                    @for($i = 0; $i < $maxRows; $i++)
                        <tr>
                            <td>{{ $data['byStatus'][$i]['label'] ?? '' }}</td>
                            <td>{{ $data['byStatus'][$i]['count'] ?? '' }}</td>
                            <td>{{ $data['byType'][$i]['label'] ?? '' }}</td>
                            <td>{{ $data['byType'][$i]['count'] ?? '' }}</td>
                        </tr>
                    @endfor
                    @if($maxRows === 0)
                        <tr><td colspan="4">Chưa có hồ sơ trong kỳ.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <h2>Chi tiết hồ sơ bảo hành</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Mã hồ sơ</th><th>Ngày nhận</th><th>Khách hàng</th><th>Sản phẩm / serial</th><th>Loại</th><th>Trạng thái</th><th>Phụ trách</th></tr></thead>
                <tbody>
                @forelse($data['items'] as $item)
                    <tr>
                        <td>{{ $item->code }}</td>
                        <td>{{ optional($item->received_date)->format('d/m/Y') }}</td>
                        <td>{{ $item->customer?->name ?: $item->customer_name }}</td>
                        <td>{{ $item->product?->name ?: '-' }}<br><small>{{ $item->serial_text ?: $item->serialNumber?->serial }}</small></td>
                        <td>{{ $serviceTypeLabels[$item->service_type] ?? $item->service_type }}</td>
                        <td><span class="status-badge">{{ $statusLabels[$item->status] ?? $item->status }}</span></td>
                        <td>{{ $item->assignee?->name ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Chưa có hồ sơ trong kỳ.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endif
@endsection
