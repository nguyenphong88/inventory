@extends('layouts.app')
@section('title', $title)
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
@php
    $money = fn ($value) => number_format((int) $value, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix'));
    $query = request()->query();
    $categoryFilterUrl = fn ($categoryId) => route('reports.index', array_merge(
        request()->except(['category_id', 'page']),
        ['type' => 'inventory', 'category_id' => $categoryId]
    ));
@endphp

<x-v2.page
    :title="$title"
    eyebrow="Trung tâm báo cáo"
    description="Theo dõi chỉ số chính, lọc dữ liệu và mở chi tiết trong cùng một không gian làm việc."
    class="report-page graphite-reports"
>
    <x-slot:actions>
        <a class="button" target="_blank" href="{{ route('reports.print', array_merge(['type' => $type], $query)) }}">{{ __('ui.reports.print') }}</a>
        <a class="button primary" target="_blank" href="{{ route('reports.pdf', array_merge(['type' => $type], $query)) }}">{{ __('ui.reports.pdf') }}</a>
    </x-slot:actions>

<div class="reports-workspace">
<aside class="reports-catalog" aria-label="{{ __('ui.navigation.reports') }}">
    <div class="reports-catalog-head">
        <span class="operations-kicker">Danh m&#7909;c</span>
        <strong>{{ __('ui.navigation.reports') }}</strong>
    </div>
    <nav>
        @foreach(array_keys($reportTypes) as $reportType)
            <a href="{{ route('reports.index', ['type' => $reportType]) }}" class="{{ $type === $reportType ? 'is-active' : '' }}" @if($type === $reportType) aria-current="page" @endif>
                <span class="reports-catalog-icon" aria-hidden="true">{{ $reportType === 'inventory' ? '▦' : ($reportType === 'cashflow' ? '↕' : '✓') }}</span>
                <span><strong>{{ __('ui.reports.'.$reportType) }}</strong><small>{!! $reportType === 'inventory' ? 'SKU &middot; Serial &middot; Gi&#225; tr&#7883;' : ($reportType === 'cashflow' ? 'Thu &middot; Chi &middot; Ch&#234;nh l&#7879;ch' : 'Ti&#7871;p nh&#7853;n &middot; X&#7917; l&#253; &middot; Ho&#224;n t&#7845;t') !!}</small></span>
            </a>
        @endforeach
    </nav>
</aside>
<main class="reports-canvas">
<x-v2.filter-bar class="panel filters form-grid" method="GET" :action="route('reports.index')">
    <input type="hidden" name="type" value="{{ $type }}">
    @if($type === 'inventory')
        <x-v2.field :label="__('ui.reports.warehouse')" for="report-warehouse">
            <select id="report-warehouse" name="warehouse_id">
                <option value="">{{ __('ui.reports.all_warehouses') }}</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected((string) $filters['warehouse_id'] === (string) $warehouse->id)>{{ $warehouse->name }}</option>
                @endforeach
            </select>
        </x-v2.field>
        <x-v2.field :label="__('ui.reports.category')" for="report-category">
            <select id="report-category" name="category_id">
                <option value="">{{ __('ui.common.all') }}</option>
                @foreach($categories as $id => $name)
                    <option value="{{ $id }}" @selected((string) $filters['category_id'] === (string) $id)>{{ $name }}</option>
                @endforeach
            </select>
        </x-v2.field>
    @else
        <x-v2.field :label="__('ui.reports.from_date')" for="report-from">
            <input id="report-from" type="date" name="from" value="{{ $filters['from'] }}">
        </x-v2.field>
        <x-v2.field :label="__('ui.reports.to_date')" for="report-to">
            <input id="report-to" type="date" name="to" value="{{ $filters['to'] }}">
        </x-v2.field>
    @endif
    @if($type === 'warranty')
        <x-v2.field :label="__('ui.reports.status')" for="report-status">
            <select id="report-status" name="status">
                <option value="">{{ __('ui.common.all') }}</option>
                @foreach($statusLabels as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </x-v2.field>
        <x-v2.field :label="__('ui.reports.service_type')" for="report-service-type">
            <select id="report-service-type" name="service_type">
                <option value="">{{ __('ui.common.all') }}</option>
                @foreach($serviceTypeLabels as $value => $label)
                    <option value="{{ $value }}" @selected($filters['service_type'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </x-v2.field>
    @endif
    <x-slot:actions>
        <button class="primary" type="submit">{{ __('ui.reports.filter') }}</button>
        <a class="button" href="{{ route('reports.index', ['type' => $type]) }}">{{ __('ui.actions.clear_filter') }}</a>
    </x-slot:actions>
</x-v2.filter-bar>

@if($type === 'inventory')
    <section class="metrics">
        <div class="metric-card"><span>{{ __('ui.reports.product_count') }}</span><strong>{{ $data['summary']['products'] }}</strong></div>
        <div class="metric-card"><span>{{ __('ui.reports.total_stock') }}</span><strong>{{ number_format($data['summary']['quantity'], 0, ',', '.') }}</strong></div>
        <div class="metric-card"><span>{{ __('ui.reports.serial_available') }}</span><strong>{{ number_format($data['summary']['serial_count'], 0, ',', '.') }}</strong></div>
        <div class="metric-card"><span>{{ __('ui.reports.stock_value') }}</span><strong>{{ $money($data['summary']['stock_value']) }}</strong></div>
    </section>
    @php($inventoryChartMax = max(1, (int) collect($data['categoryTotals'])->max('quantity')))
    <x-v2.panel class="report-chart-card">
        <div class="operations-section-heading"><div><span class="operations-kicker">Ph&#226;n b&#7889;</span><h2>{{ __('ui.reports.stock_by_category') }}</h2></div><small>Top {{ min(8, count($data['categoryTotals'])) }}</small></div>
        <div class="report-bar-chart">
            @forelse(collect($data['categoryTotals'])->take(8) as $row)
                @if($row['category_id'])
                    <a href="{{ $categoryFilterUrl($row['category_id']) }}" class="report-bar-row report-category-filter @if((int) $filters['category_id'] === (int) $row['category_id']) is-active @endif" @if((int) $filters['category_id'] === (int) $row['category_id']) aria-current="true" @endif><span>{{ $row['category'] }}</span><div><i style="width:{{ max(3, round(($row['quantity'] / $inventoryChartMax) * 100, 1)) }}%"></i></div><strong>{{ number_format($row['quantity'], 0, ',', '.') }}</strong></a>
                @else
                    <div class="report-bar-row"><span>{{ $row['category'] }}</span><div><i style="width:{{ max(3, round(($row['quantity'] / $inventoryChartMax) * 100, 1)) }}%"></i></div><strong>{{ number_format($row['quantity'], 0, ',', '.') }}</strong></div>
                @endif
            @empty<p class="muted">{{ __('ui.reports.empty_inventory') }}</p>@endforelse
        </div>
    </x-v2.panel>

    <x-v2.panel class="report-table-panel" :title="__('ui.reports.stock_by_category')">
        <x-v2.responsive-list class="table-wrap report-table-wrap" :label="__('ui.reports.stock_by_category')">
            <table class="report-responsive-table">
                <thead><tr><th>{{ __('ui.reports.category') }}</th><th>{{ __('ui.reports.quantity') }}</th><th>{{ __('ui.reports.serial_available') }}</th><th>{{ __('ui.reports.stock_value') }}</th></tr></thead>
                <tbody>
                @forelse($data['categoryTotals'] as $row)
                    <tr>
                        <td data-label="{{ __('ui.reports.category') }}">
                            @if($row['category_id'])
                                <a href="{{ $categoryFilterUrl($row['category_id']) }}" class="category-chip report-category-chip @if((int) $filters['category_id'] === (int) $row['category_id']) is-active @endif" @if((int) $filters['category_id'] === (int) $row['category_id']) aria-current="true" @endif>{{ $row['category'] }}</a>
                            @else
                                <span class="category-chip">{{ $row['category'] }}</span>
                            @endif
                        </td>
                        <td data-label="{{ __('ui.reports.quantity') }}">{{ number_format($row['quantity'], 0, ',', '.') }}</td>
                        <td data-label="{{ __('ui.reports.serial_available') }}">{{ number_format($row['serial_count'], 0, ',', '.') }}</td>
                        <td data-label="{{ __('ui.reports.stock_value') }}">{{ $money($row['stock_value']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">{{ __('ui.reports.empty_inventory') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-v2.responsive-list>
    </x-v2.panel>

    <x-v2.panel class="report-table-panel" :title="__('ui.reports.inventory_detail')">
        <x-slot:actions>
            <form method="GET" action="{{ route('reports.index') }}" class="report-per-page-form">
                @foreach(request()->except(['per_page', 'page']) as $name => $value)
                    @if(is_scalar($value))<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
                @endforeach
                <label><span>{{ __('ui.pagination.per_page_label') }}</span>
                    <select name="per_page" onchange="this.form.submit()">
                        @foreach([10, 20, 50, 100] as $option)
                            <option value="{{ $option }}" @selected(($data['per_page'] ?? 20) === $option)>{{ __('ui.inventory_page.product_per_page', ['count' => $option]) }}</option>
                        @endforeach
                    </select>
                </label>
            </form>
        </x-slot:actions>
        <x-v2.responsive-list class="table-wrap report-table-wrap" :label="__('ui.reports.inventory_detail')">
            <table class="report-responsive-table">
                <thead><tr><th>{{ __('ui.reports.product') }}</th><th>{{ __('ui.reports.sku') }}</th><th>{{ __('ui.reports.category') }}</th><th>{{ __('ui.reports.unit') }}</th><th>{{ __('ui.reports.quantity') }}</th><th>{{ __('ui.reports.serial_available') }}</th><th>{{ __('ui.reports.stock_value') }}</th></tr></thead>
                <tbody>
                @forelse($data['items'] as $row)
                    <tr>
                        <td class="text-strong" data-label="{{ __('ui.reports.product') }}"><div class="graphite-product-cell"><x-product-thumbnail :product="$row['product']" :size="40" /><span>{{ $row['product']->name }}</span></div></td>
                        <td data-label="{{ __('ui.reports.sku') }}">{{ $row['product']->sku }}</td>
                        <td data-label="{{ __('ui.reports.category') }}"><span class="category-chip">{{ $row['category'] }}</span></td>
                        <td data-label="{{ __('ui.reports.unit') }}">{{ $row['unit'] }}</td>
                        <td data-label="{{ __('ui.reports.quantity') }}">{{ number_format($row['quantity'], 0, ',', '.') }}</td>
                        <td data-label="{{ __('ui.reports.serial_available') }}">{{ number_format($row['serial_count'], 0, ',', '.') }}</td>
                        <td data-label="{{ __('ui.reports.stock_value') }}">{{ $money($row['stock_value']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">{{ __('ui.reports.empty_inventory') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-v2.responsive-list>
        @if($data['items']->hasPages())
            <div class="report-pagination">{{ $data['items']->links() }}</div>
        @endif
    </x-v2.panel>
@elseif($type === 'cashflow')
    <section class="metrics">
        <div class="metric-card"><span>{{ __('ui.reports.income') }}</span><strong>{{ $money($data['summary']['income']) }}</strong></div>
        <div class="metric-card danger"><span>{{ __('ui.reports.expense') }}</span><strong>{{ $money($data['summary']['expense']) }}</strong></div>
        <div class="metric-card"><span>{{ __('ui.reports.balance') }}</span><strong>{{ $money($data['summary']['balance']) }}</strong></div>
        <div class="metric-card"><span>{{ __('ui.reports.transaction_count') }}</span><strong>{{ $data['summary']['count'] }}</strong></div>
    </section>
    @php($cashflowChartMax = max(1, (int) collect($data['byDate'])->map(fn ($row) => max($row['income'], $row['expense']))->max()))
    <x-v2.panel class="report-chart-card">
        <div class="operations-section-heading"><div><span class="operations-kicker">Xu h&#432;&#7899;ng</span><h2>{{ __('ui.reports.cashflow_by_date') }}</h2></div><small>{{ count($data['byDate']) }} ng&#224;y</small></div>
        <div class="report-bar-chart report-cashflow-chart">
            @forelse(collect($data['byDate'])->take(8) as $row)
                <div class="report-bar-row"><span>{{ $row['date'] !== 'unknown' ? \Illuminate\Support\Carbon::parse($row['date'])->format('d/m') : '-' }}</span><div><i class="income" style="width:{{ max(2, round(($row['income'] / $cashflowChartMax) * 100, 1)) }}%"></i><i class="expense" style="width:{{ max(2, round(($row['expense'] / $cashflowChartMax) * 100, 1)) }}%"></i></div><strong>{{ $money($row['income'] - $row['expense']) }}</strong></div>
            @empty<p class="muted">{{ __('ui.reports.empty_transactions') }}</p>@endforelse
        </div>
    </x-v2.panel>

    <x-v2.panel class="report-table-panel" :title="__('ui.reports.cashflow_by_date')">
        <x-v2.responsive-list class="table-wrap report-table-wrap" :label="__('ui.reports.cashflow_by_date')">
            <table class="report-responsive-table">
                <thead><tr><th>{{ __('ui.reports.date') }}</th><th>{{ __('ui.reports.receipt') }}</th><th>{{ __('ui.reports.payment') }}</th><th>{{ __('ui.reports.balance') }}</th><th>{{ __('ui.reports.transaction_count') }}</th></tr></thead>
                <tbody>
                @forelse($data['byDate'] as $row)
                    <tr>
                        <td data-label="{{ __('ui.reports.date') }}">{{ $row['date'] !== 'unknown' ? \Illuminate\Support\Carbon::parse($row['date'])->format('d/m/Y') : '-' }}</td>
                        <td data-label="{{ __('ui.reports.receipt') }}">{{ $money($row['income']) }}</td>
                        <td data-label="{{ __('ui.reports.payment') }}">{{ $money($row['expense']) }}</td>
                        <td data-label="{{ __('ui.reports.balance') }}">{{ $money($row['income'] - $row['expense']) }}</td>
                        <td data-label="{{ __('ui.reports.transaction_count') }}">{{ $row['count'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">{{ __('ui.reports.empty_transactions') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-v2.responsive-list>
    </x-v2.panel>

    <x-v2.panel class="report-table-panel" :title="__('ui.reports.cashflow_by_category')">
        <x-v2.responsive-list class="table-wrap report-table-wrap" :label="__('ui.reports.cashflow_by_category')">
            <table class="report-responsive-table">
                <thead><tr><th>{{ __('ui.reports.transaction_group') }}</th><th>{{ __('ui.reports.receipt') }}</th><th>{{ __('ui.reports.payment') }}</th><th>{{ __('ui.reports.balance') }}</th></tr></thead>
                <tbody>
                @forelse($data['byCategory'] as $row)
                    <tr><td data-label="{{ __('ui.reports.transaction_group') }}">{{ $row['category'] }}</td><td data-label="{{ __('ui.reports.receipt') }}">{{ $money($row['income']) }}</td><td data-label="{{ __('ui.reports.payment') }}">{{ $money($row['expense']) }}</td><td data-label="{{ __('ui.reports.balance') }}">{{ $money($row['income'] - $row['expense']) }}</td></tr>
                @empty
                    <tr><td colspan="4">{{ __('ui.reports.empty_transactions') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-v2.responsive-list>
    </x-v2.panel>

    <x-v2.panel class="report-table-panel" :title="__('ui.reports.cashflow_detail')">
        <x-v2.responsive-list class="table-wrap report-table-wrap" :label="__('ui.reports.cashflow_detail')">
            <table class="report-responsive-table">
                <thead><tr><th>{{ __('ui.reports.date') }}</th><th>{{ __('ui.reports.direction') }}</th><th>{{ __('ui.reports.account') }}</th><th>{{ __('ui.reports.partner') }}</th><th>{{ __('ui.reports.transaction_group') }}</th><th>{{ __('ui.reports.amount') }}</th><th>{{ __('ui.reports.creator') }}</th></tr></thead>
                <tbody>
                @forelse($data['items'] as $item)
                    <tr>
                        <td data-label="{{ __('ui.reports.date') }}">{{ optional($item->transaction_date)->format('d/m/Y') }}</td>
                        <td data-label="{{ __('ui.reports.direction') }}">{{ $item->direction === 'receipt' ? __('ui.reports.receipt') : __('ui.reports.payment') }}</td>
                        <td data-label="{{ __('ui.reports.account') }}">{{ $item->account?->name ?: '-' }}</td>
                        <td data-label="{{ __('ui.reports.partner') }}">{{ $item->partner?->name ?: '-' }}</td>
                        <td data-label="{{ __('ui.reports.transaction_group') }}">{{ $item->category ?: __('ui.reports.other') }}</td>
                        <td data-label="{{ __('ui.reports.amount') }}">{{ $money($item->amount) }}</td>
                        <td data-label="{{ __('ui.reports.creator') }}">{{ $item->creator?->name ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">{{ __('ui.reports.empty_transactions') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-v2.responsive-list>
    </x-v2.panel>
@else
    <section class="metrics">
        <div class="metric-card"><span>{{ __('ui.reports.case_count') }}</span><strong>{{ $data['summary']['count'] }}</strong></div>
        <div class="metric-card"><span>{{ __('ui.reports.open_cases') }}</span><strong>{{ $data['summary']['open'] }}</strong></div>
        <div class="metric-card"><span>{{ __('ui.reports.completed_cases') }}</span><strong>{{ $data['summary']['completed'] }}</strong></div>
        <div class="metric-card danger"><span>{{ __('ui.reports.rejected_cases') }}</span><strong>{{ $data['summary']['rejected'] }}</strong></div>
    </section>
    @php($warrantyChartMax = max(1, (int) collect($data['byStatus'])->max('count')))
    <x-v2.panel class="report-chart-card">
        <div class="operations-section-heading"><div><span class="operations-kicker">Ti&#7871;n &#273;&#7897;</span><h2>{{ __('ui.reports.warranty_stats') }}</h2></div><small>{{ $data['summary']['count'] }} h&#7891; s&#417;</small></div>
        <div class="report-bar-chart">
            @forelse($data['byStatus'] as $row)
                <div class="report-bar-row"><span>{{ $row['label'] }}</span><div><i style="width:{{ max(3, round(($row['count'] / $warrantyChartMax) * 100, 1)) }}%"></i></div><strong>{{ $row['count'] }}</strong></div>
            @empty<p class="muted">{{ __('ui.reports.empty_cases') }}</p>@endforelse
        </div>
    </x-v2.panel>

    <x-v2.panel class="report-table-panel" :title="__('ui.reports.warranty_stats')">
        <x-v2.responsive-list class="table-wrap report-table-wrap" :label="__('ui.reports.warranty_stats')">
            <table class="report-responsive-table">
                <thead><tr><th>{{ __('ui.reports.status') }}</th><th>{{ __('ui.reports.case_count') }}</th><th>{{ __('ui.reports.service_type') }}</th><th>{{ __('ui.reports.case_count') }}</th></tr></thead>
                <tbody>
                    @php($maxRows = max($data['byStatus']->count(), $data['byType']->count()))
                    @for($i = 0; $i < $maxRows; $i++)
                        <tr>
                            <td data-label="{{ __('ui.reports.status') }}">{{ $data['byStatus'][$i]['label'] ?? '' }}</td>
                            <td data-label="{{ __('ui.reports.case_count') }}">{{ $data['byStatus'][$i]['count'] ?? '' }}</td>
                            <td data-label="{{ __('ui.reports.service_type') }}">{{ $data['byType'][$i]['label'] ?? '' }}</td>
                            <td data-label="{{ __('ui.reports.case_count') }}">{{ $data['byType'][$i]['count'] ?? '' }}</td>
                        </tr>
                    @endfor
                    @if($maxRows === 0)
                        <tr><td colspan="4">{{ __('ui.reports.empty_cases') }}</td></tr>
                    @endif
                </tbody>
            </table>
        </x-v2.responsive-list>
    </x-v2.panel>

    <x-v2.panel class="report-table-panel" :title="__('ui.reports.case_detail')">
        <x-v2.responsive-list class="table-wrap report-table-wrap" :label="__('ui.reports.case_detail')">
            <table class="report-responsive-table">
                <thead><tr><th>{{ __('ui.reports.case_code') }}</th><th>{{ __('ui.reports.received_date') }}</th><th>{{ __('ui.reports.customer') }}</th><th>{{ __('ui.reports.product_serial') }}</th><th>{{ __('ui.reports.service_type') }}</th><th>{{ __('ui.reports.status') }}</th><th>{{ __('ui.reports.assignee') }}</th></tr></thead>
                <tbody>
                @forelse($data['items'] as $item)
                    <tr>
                        <td data-label="{{ __('ui.reports.case_code') }}">{{ $item->code }}</td>
                        <td data-label="{{ __('ui.reports.received_date') }}">{{ optional($item->received_date)->format('d/m/Y') }}</td>
                        <td data-label="{{ __('ui.reports.customer') }}">{{ $item->customer?->name ?: $item->customer_name }}</td>
                        <td data-label="{{ __('ui.reports.product_serial') }}"><div class="graphite-product-stack">@foreach($item->items as $caseItem)<div class="graphite-product-cell"><x-product-thumbnail :product="$caseItem->product" :size="36" /><span>{{ $caseItem->product?->name ?: '-' }}<small>{{ $caseItem->serial_text }}</small></span></div>@endforeach</div></td>
                        <td data-label="{{ __('ui.reports.service_type') }}">{{ $serviceTypeLabels[$item->service_type] ?? $item->service_type }}</td>
                        <td data-label="{{ __('ui.reports.status') }}"><span class="status-badge">{{ $statusLabels[$item->status] ?? $item->status }}</span></td>
                        <td data-label="{{ __('ui.reports.assignee') }}">{{ $item->assignee?->name ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">{{ __('ui.reports.empty_cases') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-v2.responsive-list>
    </x-v2.panel>
@endif
</main>
</div>
</x-v2.page>
@endsection
