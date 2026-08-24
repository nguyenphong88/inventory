@php
    $money = fn ($value) => number_format((int) $value, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix'));
    $periodText = ($filters['from'] ?? null) || ($filters['to'] ?? null)
        ? implode(' - ', array_filter([
            ($filters['from'] ?? null) ? \Illuminate\Support\Carbon::parse($filters['from'])->format('d/m/Y') : null,
            ($filters['to'] ?? null) ? \Illuminate\Support\Carbon::parse($filters['to'])->format('d/m/Y') : null,
        ]))
        : __('ui.reports.all_period');
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #111827; font-size: 11px; }
        img { max-width: 100%; }
        .page { margin: 0; padding: 0; }
        .header { display: table; width: 100%; table-layout: fixed; border-bottom: 1px solid #222; padding-bottom: 10px; margin-bottom: 18px; }
        .brand, .meta { display: table-cell; vertical-align: top; width: 50%; }
        .brand h1 { margin: 0 0 4px; font-size: 16px; }
        .brand, .meta, .meta div, .meta strong { white-space: normal; word-wrap: break-word; }
        .meta { text-align: right; line-height: 1.6; }
        h2 { text-align: center; margin: 0 0 14px; font-size: 20px; text-transform: uppercase; }
        h3 { margin: 16px 0 8px; font-size: 14px; }
        .summary { display: table; width: 100%; table-layout: fixed; border-collapse: collapse; margin-bottom: 12px; }
        .summary div { display: table-cell; border: 1px solid #777; padding: 8px; min-height: 45px; }
        .summary span { display: block; color: #4b5563; font-size: 10px; margin-bottom: 4px; }
        .summary strong { font-size: 14px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; page-break-inside: auto; }
        tr { page-break-inside: avoid; page-break-after: auto; }
        th, td { border: 1px solid #333; padding: 4px; vertical-align: top; white-space: normal; word-wrap: break-word; overflow-wrap: break-word; word-break: normal; }
        th { background: #f3f4f6; text-align: center; font-size: 9px; text-transform: uppercase; }
        td.num, th.num { text-align: right; }
        .note { margin-top: 10px; color: #4b5563; }
        .footer { margin-top: 8mm; padding-top: 16px; display: table; width: 100%; table-layout: fixed; text-align: center; font-weight: 700; }
        .footer div { display: table-cell; width: 50%; }
        .footer span { display: block; margin-top: 44px; font-weight: 400; }
        @media print { .no-print { display: none !important; } body { background: white; } }
    </style>
</head>
<body>
<div class="page">
    <div class="header">
        <div class="brand">
            <h1>{{ config('app.name', 'Inventory') }}</h1>
            <div>{{ __('ui.reports.generated_from') }}</div>
        </div>
        <div class="meta">
            <div>{{ __('ui.reports.generated_at') }}: <strong>{{ $generatedAt->format('d/m/Y H:i') }}</strong></div>
            @if($type !== 'inventory')
                <div>{{ __('ui.reports.period') }}: <strong>{{ $periodText }}</strong></div>
            @else
                <div>{{ __('ui.reports.warehouse') }}: <strong>{{ optional($warehouses->firstWhere('id', $filters['warehouse_id']))->name ?: __('ui.reports.all_warehouses') }}</strong></div>
            @endif
        </div>
    </div>

    <h2>{{ $title }}</h2>

    @if($type === 'inventory')
        <div class="summary">
            <div><span>{{ __('ui.reports.product_count') }}</span><strong>{{ $data['summary']['products'] }}</strong></div>
            <div><span>{{ __('ui.reports.total_stock') }}</span><strong>{{ number_format($data['summary']['quantity'], 0, ',', '.') }}</strong></div>
            <div><span>{{ __('ui.reports.serial_available') }}</span><strong>{{ number_format($data['summary']['serial_count'], 0, ',', '.') }}</strong></div>
            <div><span>{{ __('ui.reports.stock_value') }}</span><strong>{{ $money($data['summary']['stock_value']) }}</strong></div>
        </div>
        <h3>{{ __('ui.reports.stock_by_category') }}</h3>
        <table>
            <thead><tr><th>{{ __('ui.reports.category') }}</th><th class="num">{{ __('ui.reports.quantity') }}</th><th class="num">{{ __('ui.reports.serial_available') }}</th><th class="num">{{ __('ui.reports.stock_value') }}</th></tr></thead>
            <tbody>
            @forelse($data['categoryTotals'] as $row)
                <tr><td>{{ $row['category'] }}</td><td class="num">{{ number_format($row['quantity'], 0, ',', '.') }}</td><td class="num">{{ number_format($row['serial_count'], 0, ',', '.') }}</td><td class="num">{{ $money($row['stock_value']) }}</td></tr>
            @empty
                <tr><td colspan="4">{{ __('ui.reports.empty_inventory') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <h3>{{ __('ui.reports.inventory_detail') }}</h3>
        <table>
            <thead><tr><th>{{ __('ui.reports.product') }}</th><th>{{ __('ui.reports.sku') }}</th><th>{{ __('ui.reports.category') }}</th><th>{{ __('ui.reports.unit') }}</th><th class="num">{{ __('ui.reports.quantity') }}</th><th class="num">{{ __('ui.reports.serial_available') }}</th><th class="num">{{ __('ui.reports.stock_value') }}</th></tr></thead>
            <tbody>
            @forelse($data['items'] as $row)
                <tr>
                    <td>{{ $row['product']->name }}</td><td>{{ $row['product']->sku }}</td><td>{{ $row['category'] }}</td><td>{{ $row['unit'] }}</td>
                    <td class="num">{{ number_format($row['quantity'], 0, ',', '.') }}</td><td class="num">{{ number_format($row['serial_count'], 0, ',', '.') }}</td><td class="num">{{ $money($row['stock_value']) }}</td>
                </tr>
            @empty
                <tr><td colspan="7">{{ __('ui.reports.empty_inventory') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    @elseif($type === 'cashflow')
        <div class="summary">
            <div><span>{{ __('ui.reports.income') }}</span><strong>{{ $money($data['summary']['income']) }}</strong></div>
            <div><span>{{ __('ui.reports.expense') }}</span><strong>{{ $money($data['summary']['expense']) }}</strong></div>
            <div><span>{{ __('ui.reports.balance') }}</span><strong>{{ $money($data['summary']['balance']) }}</strong></div>
            <div><span>{{ __('ui.reports.transaction_count') }}</span><strong>{{ $data['summary']['count'] }}</strong></div>
        </div>
        <h3>{{ __('ui.reports.cashflow_by_date') }}</h3>
        <table>
            <thead><tr><th>{{ __('ui.reports.date') }}</th><th class="num">{{ __('ui.reports.receipt') }}</th><th class="num">{{ __('ui.reports.payment') }}</th><th class="num">{{ __('ui.reports.balance') }}</th><th class="num">{{ __('ui.reports.transaction_count') }}</th></tr></thead>
            <tbody>
            @forelse($data['byDate'] as $row)
                <tr>
                    <td>{{ $row['date'] !== 'unknown' ? \Illuminate\Support\Carbon::parse($row['date'])->format('d/m/Y') : '-' }}</td>
                    <td class="num">{{ $money($row['income']) }}</td>
                    <td class="num">{{ $money($row['expense']) }}</td>
                    <td class="num">{{ $money($row['income'] - $row['expense']) }}</td>
                    <td class="num">{{ $row['count'] }}</td>
                </tr>
            @empty
                <tr><td colspan="5">{{ __('ui.reports.empty_transactions') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <h3>{{ __('ui.reports.cashflow_detail') }}</h3>
        <table>
            <thead><tr><th>{{ __('ui.reports.date') }}</th><th>{{ __('ui.reports.direction') }}</th><th>{{ __('ui.reports.account') }}</th><th>{{ __('ui.reports.partner') }}</th><th>{{ __('ui.reports.transaction_group') }}</th><th class="num">{{ __('ui.reports.amount') }}</th></tr></thead>
            <tbody>
            @forelse($data['items'] as $item)
                <tr>
                    <td>{{ optional($item->transaction_date)->format('d/m/Y') }}</td>
                    <td>{{ $item->direction === 'receipt' ? __('ui.reports.receipt') : __('ui.reports.payment') }}</td>
                    <td>{{ $item->account?->name ?: '-' }}</td>
                    <td>{{ $item->partner?->name ?: '-' }}</td>
                    <td>{{ $item->category ?: __('ui.reports.other') }}</td>
                    <td class="num">{{ $money($item->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="6">{{ __('ui.reports.empty_transactions') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    @else
        <div class="summary">
            <div><span>{{ __('ui.reports.case_count') }}</span><strong>{{ $data['summary']['count'] }}</strong></div>
            <div><span>{{ __('ui.reports.open_cases') }}</span><strong>{{ $data['summary']['open'] }}</strong></div>
            <div><span>{{ __('ui.reports.completed_cases') }}</span><strong>{{ $data['summary']['completed'] }}</strong></div>
            <div><span>{{ __('ui.reports.rejected_cases') }}</span><strong>{{ $data['summary']['rejected'] }}</strong></div>
        </div>
        <h3>{{ __('ui.reports.warranty_stats') }}</h3>
        <table>
            <thead><tr><th>{{ __('ui.reports.status') }}</th><th class="num">{{ __('ui.reports.case_count') }}</th><th>{{ __('ui.reports.service_type') }}</th><th class="num">{{ __('ui.reports.case_count') }}</th></tr></thead>
            <tbody>
            @php $maxRows = max($data['byStatus']->count(), $data['byType']->count()); @endphp
            @for($i = 0; $i < $maxRows; $i++)
                <tr>
                    <td>{{ $data['byStatus'][$i]['label'] ?? '' }}</td>
                    <td class="num">{{ $data['byStatus'][$i]['count'] ?? '' }}</td>
                    <td>{{ $data['byType'][$i]['label'] ?? '' }}</td>
                    <td class="num">{{ $data['byType'][$i]['count'] ?? '' }}</td>
                </tr>
            @endfor
            @if($maxRows === 0)
                <tr><td colspan="4">{{ __('ui.reports.empty_cases') }}</td></tr>
            @endif
            </tbody>
        </table>
        <h3>{{ __('ui.reports.case_detail') }}</h3>
        <table>
            <thead><tr><th>{{ __('ui.reports.case_code') }}</th><th>{{ __('ui.reports.received_date') }}</th><th>{{ __('ui.reports.customer') }}</th><th>{{ __('ui.reports.product_serial') }}</th><th>{{ __('ui.reports.service_type') }}</th><th>{{ __('ui.reports.status') }}</th><th>{{ __('ui.reports.assignee') }}</th></tr></thead>
            <tbody>
            @forelse($data['items'] as $item)
                <tr>
                    <td>{{ $item->code }}</td>
                    <td>{{ optional($item->received_date)->format('d/m/Y') }}</td>
                    <td>{{ $item->customer?->name ?: $item->customer_name }}</td>
                    <td>@foreach($item->items as $caseItem){{ $caseItem->product?->name ?: '-' }}<br>{{ $caseItem->serial_text }}@if(!$loop->last)<br>@endif @endforeach</td>
                    <td>{{ $serviceTypeLabels[$item->service_type] ?? $item->service_type }}</td>
                    <td>{{ $statusLabels[$item->status] ?? $item->status }}</td>
                    <td>{{ $item->assignee?->name ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">{{ __('ui.reports.empty_cases') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    @endif

    <div class="note">{{ __('ui.reports.internal_note') }}</div>
    <div class="footer">
        <div>{{ __('ui.reports.prepared_by') }}<span>{{ auth()->user()->name ?? '' }}</span></div>
        <div>{{ __('ui.reports.checked_by') }}<span>&nbsp;</span></div>
    </div>
</div>
@if($autoPrint ?? false)
    <script>window.addEventListener('load', () => window.print());</script>
@endif
</body>
</html>
