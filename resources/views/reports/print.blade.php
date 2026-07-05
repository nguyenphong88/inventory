@php
    $money = fn ($value) => number_format((int) $value, 0, ',', '.').'đ';
    $dateText = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : '-';
@endphp
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, Arial, sans-serif; color: #111827; font-size: 12px; }
        .page { width: 190mm; min-height: 277mm; margin: 0 auto; padding: 6mm; border: 1px solid #222; display: flex; flex-direction: column; }
        .header { display: flex; justify-content: space-between; gap: 16px; border-bottom: 1px solid #222; padding-bottom: 10px; margin-bottom: 18px; }
        .brand h1 { margin: 0 0 4px; font-size: 16px; }
        .meta { text-align: right; line-height: 1.6; }
        h2 { text-align: center; margin: 0 0 14px; font-size: 20px; text-transform: uppercase; }
        h3 { margin: 16px 0 8px; font-size: 14px; }
        .summary { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 12px; }
        .summary div { border: 1px solid #777; padding: 8px; min-height: 45px; }
        .summary span { display: block; color: #4b5563; font-size: 10px; margin-bottom: 4px; }
        .summary strong { font-size: 14px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #333; padding: 5px; vertical-align: top; overflow-wrap: break-word; word-break: normal; }
        th { background: #f3f4f6; text-align: center; font-size: 10px; text-transform: uppercase; }
        td.num, th.num { text-align: right; }
        .note { margin-top: 10px; color: #4b5563; }
        .footer { margin-top: auto; padding-top: 16px; display: flex; justify-content: space-around; text-align: center; font-weight: 700; }
        .footer span { display: block; margin-top: 44px; font-weight: 400; }
        @media print { .no-print { display: none !important; } body { background: white; } }
    </style>
</head>
<body>
<div class="page">
    <div class="header">
        <div class="brand">
            <h1>{{ config('app.name', 'Inventory') }}</h1>
            <div>Báo cáo được tạo từ hệ thống quản lý kho</div>
        </div>
        <div class="meta">
            <div>Ngày lập: <strong>{{ $generatedAt->format('d/m/Y H:i') }}</strong></div>
            @if($type !== 'inventory')
                <div>Kỳ báo cáo: <strong>{{ $dateText($filters['from']) }} - {{ $dateText($filters['to']) }}</strong></div>
            @else
                <div>Kho: <strong>{{ optional($warehouses->firstWhere('id', $filters['warehouse_id']))->name ?: 'Tất cả kho' }}</strong></div>
            @endif
        </div>
    </div>

    <h2>{{ $title }}</h2>

    @if($type === 'inventory')
        <div class="summary">
            <div><span>Sản phẩm</span><strong>{{ $data['summary']['products'] }}</strong></div>
            <div><span>Tổng tồn</span><strong>{{ number_format($data['summary']['quantity'], 0, ',', '.') }}</strong></div>
            <div><span>Serial còn tồn</span><strong>{{ number_format($data['summary']['serial_count'], 0, ',', '.') }}</strong></div>
            <div><span>Giá trị tồn</span><strong>{{ $money($data['summary']['stock_value']) }}</strong></div>
        </div>
        <h3>Tổng tồn theo nhóm / loại sản phẩm</h3>
        <table>
            <thead><tr><th>Nhóm / loại sản phẩm</th><th class="num">Tồn kho</th><th class="num">Serial còn tồn</th><th class="num">Giá trị tồn</th></tr></thead>
            <tbody>
            @forelse($data['categoryTotals'] as $row)
                <tr><td>{{ $row['category'] }}</td><td class="num">{{ number_format($row['quantity'], 0, ',', '.') }}</td><td class="num">{{ number_format($row['serial_count'], 0, ',', '.') }}</td><td class="num">{{ $money($row['stock_value']) }}</td></tr>
            @empty
                <tr><td colspan="4">Chưa có dữ liệu tồn kho.</td></tr>
            @endforelse
            </tbody>
        </table>
        <h3>Chi tiết tồn kho</h3>
        <table>
            <thead><tr><th>Sản phẩm</th><th>SKU</th><th>Nhóm / loại</th><th>Đơn vị</th><th class="num">Tồn</th><th class="num">Serial</th><th class="num">Giá trị</th></tr></thead>
            <tbody>
            @forelse($data['items'] as $row)
                <tr>
                    <td>{{ $row['product']->name }}</td><td>{{ $row['product']->sku }}</td><td>{{ $row['category'] }}</td><td>{{ $row['unit'] }}</td>
                    <td class="num">{{ number_format($row['quantity'], 0, ',', '.') }}</td><td class="num">{{ number_format($row['serial_count'], 0, ',', '.') }}</td><td class="num">{{ $money($row['stock_value']) }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Chưa có dữ liệu tồn kho.</td></tr>
            @endforelse
            </tbody>
        </table>
    @elseif($type === 'cashflow')
        <div class="summary">
            <div><span>Tổng thu</span><strong>{{ $money($data['summary']['income']) }}</strong></div>
            <div><span>Tổng chi</span><strong>{{ $money($data['summary']['expense']) }}</strong></div>
            <div><span>Chênh lệch</span><strong>{{ $money($data['summary']['balance']) }}</strong></div>
            <div><span>Số giao dịch</span><strong>{{ $data['summary']['count'] }}</strong></div>
        </div>
        <h3>Chi tiết thu chi</h3>
        <table>
            <thead><tr><th>Ngày</th><th>Loại</th><th>Tài khoản</th><th>Đối tác</th><th>Nhóm</th><th class="num">Số tiền</th></tr></thead>
            <tbody>
            @forelse($data['items'] as $item)
                <tr>
                    <td>{{ optional($item->transaction_date)->format('d/m/Y') }}</td>
                    <td>{{ $item->direction === 'in' ? 'Thu' : 'Chi' }}</td>
                    <td>{{ $item->account?->name ?: '-' }}</td>
                    <td>{{ $item->partner?->name ?: '-' }}</td>
                    <td>{{ $item->category ?: 'Khác' }}</td>
                    <td class="num">{{ $money($item->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Chưa có giao dịch trong kỳ.</td></tr>
            @endforelse
            </tbody>
        </table>
    @else
        <div class="summary">
            <div><span>Tổng hồ sơ</span><strong>{{ $data['summary']['count'] }}</strong></div>
            <div><span>Đang xử lý</span><strong>{{ $data['summary']['open'] }}</strong></div>
            <div><span>Đã hoàn tất</span><strong>{{ $data['summary']['completed'] }}</strong></div>
            <div><span>Từ chối</span><strong>{{ $data['summary']['rejected'] }}</strong></div>
        </div>
        <h3>Chi tiết hồ sơ bảo hành</h3>
        <table>
            <thead><tr><th>Mã hồ sơ</th><th>Ngày nhận</th><th>Khách hàng</th><th>Sản phẩm / serial</th><th>Loại</th><th>Trạng thái</th><th>Phụ trách</th></tr></thead>
            <tbody>
            @forelse($data['items'] as $item)
                <tr>
                    <td>{{ $item->code }}</td>
                    <td>{{ optional($item->received_date)->format('d/m/Y') }}</td>
                    <td>{{ $item->customer?->name ?: $item->customer_name }}</td>
                    <td>{{ $item->product?->name ?: '-' }}<br>{{ $item->serial_text ?: $item->serialNumber?->serial }}</td>
                    <td>{{ $serviceTypeLabels[$item->service_type] ?? $item->service_type }}</td>
                    <td>{{ $statusLabels[$item->status] ?? $item->status }}</td>
                    <td>{{ $item->assignee?->name ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Chưa có hồ sơ trong kỳ.</td></tr>
            @endforelse
            </tbody>
        </table>
    @endif

    <div class="note">Báo cáo dùng để đối soát nội bộ. Số liệu phụ thuộc dữ liệu đã được nhập và cập nhật trong hệ thống tại thời điểm lập báo cáo.</div>
    <div class="footer">
        <div>Người lập báo cáo<span>{{ auth()->user()->name ?? '' }}</span></div>
        <div>Người kiểm tra<span>&nbsp;</span></div>
    </div>
</div>
@if($autoPrint ?? false)
    <script>window.addEventListener('load', () => window.print());</script>
@endif
</body>
</html>
