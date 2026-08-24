@extends('layouts.app')
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}"><link rel="stylesheet" href="{{ asset('css/graphite-catalog-v2.css') }}?v={{ filemtime(public_path('css/graphite-catalog-v2.css')) }}">@endpush
@section('title', __('ui.dashboard_page.title'))
@section('content')
@php
    $grossRevenue ??= $revenue;
    $returnRevenueOffset ??= 0;
    $money = fn ($value) => number_format((float) $value, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix'));
    $movementLabels = [
        'opening' => __('ui.inventory_page.movement_opening'),
        'sale' => __('ui.inventory_page.movement_sale'),
        'customer_return' => __('ui.inventory_page.movement_customer_return'),
        'inspection_release' => __('ui.inventory_page.movement_inspection_release'),
    ];
@endphp
<x-v2.page class="graphite-dashboard" :title="__('ui.dashboard_page.title')">
    <x-slot:actions>
        <x-v2.action-group>
            <a class="button primary" href="{{ route('guide.index') }}">{{ __('ui.dashboard_page.detailed_guide') }}</a>
            <button type="button" id="show-onboarding" hidden>{{ __('ui.dashboard_page.show_onboarding') }}</button>
        </x-v2.action-group>
    </x-slot:actions>

@if($dashboardVisibility['onboarding'])
<section class="panel onboarding">
    <div>
        <h2>{{ __('ui.dashboard_page.onboarding_title') }}</h2>
        <p>{{ __('ui.dashboard_page.onboarding_help') }}</p>
    </div>
    <div class="onboarding-steps">
        <a class="{{ $setup['categories'] ? 'done' : '' }}" href="{{ route('master.index', 'categories') }}">
            <strong>1. {{ __('ui.dashboard_page.setup_categories_vat') }}</strong>
            <span>{{ $setup['categories'] ? __('ui.dashboard_page.setup_done') : __('ui.dashboard_page.setup_needed') }}</span>
        </a>
        <a class="{{ $setup['units'] ? 'done' : '' }}" href="{{ route('master.index', 'units') }}">
            <strong>2. {{ __('ui.dashboard_page.setup_units_serials') }}</strong>
            <span>{{ $setup['units'] ? __('ui.dashboard_page.setup_done') : __('ui.dashboard_page.setup_needed') }}</span>
        </a>
        <a class="{{ $setup['partners'] ? 'done' : '' }}" href="{{ route('partners.index') }}">
            <strong>3. {{ __('ui.dashboard_page.setup_partners') }}</strong>
            <span>{{ $setup['partners'] ? __('ui.dashboard_page.setup_done') : __('ui.dashboard_page.setup_needed') }}</span>
        </a>
        <a class="{{ $setup['products'] ? 'done' : '' }}" href="{{ route('products.index') }}">
            <strong>4. {{ __('ui.dashboard_page.setup_products_stock') }}</strong>
            <span>{{ $setup['products'] ? __('ui.dashboard_page.setup_done') : __('ui.dashboard_page.setup_needed') }}</span>
        </a>
        <a href="{{ route('documents.create', 'purchase') }}">
            <strong>5. {{ __('ui.dashboard_page.setup_trade') }}</strong>
            <span>{{ __('ui.dashboard_page.start_transaction') }}</span>
        </a>
    </div>
</section>
@endif

<div class="dashboard-primary-kpis">
    @if($dashboardVisibility['sales'])
    <a class="dashboard-kpi" href="{{ route('documents.sale.index') }}"><span class="dashboard-kpi-icon" aria-hidden="true">↗</span><span>{{ __('ui.dashboard_page.sale_orders') }}</span><strong>{{ $saleCount }}</strong><small>{{ __('ui.dashboard_page.revenue_by_time') }}: {{ $money($revenue) }}</small></a>
    @endif
    @if($dashboardVisibility['purchases'])
    <a class="dashboard-kpi" href="{{ route('documents.purchase.index') }}"><span class="dashboard-kpi-icon" aria-hidden="true">↙</span><span>{{ __('ui.dashboard_page.purchase_orders') }}</span><strong>{{ $purchaseCount }}</strong><small>{{ __('ui.dashboard_page.payable') }}: {{ $money($payable) }}</small></a>
    @endif
    @if($dashboardVisibility['sales'])
    <a class="dashboard-kpi" href="{{ route('documents.index', ['type' => 'sale', 'status' => 'unpaid']) }}"><span class="dashboard-kpi-icon" aria-hidden="true">₫</span><span>{{ __('ui.dashboard_page.receivable') }}</span><strong>{{ $money($receivable) }}</strong><small>{{ __('ui.dashboard_page.due_receivable') }}: {{ $money($dueReceivable) }}</small></a>
    @endif
    @if($dashboardVisibility['inventory'])
    <a class="dashboard-kpi" href="{{ route('inventory.index') }}"><span class="dashboard-kpi-icon" aria-hidden="true">□</span><span>{{ __('ui.dashboard_page.low_stock') }}</span><strong>{{ $lowStock }}</strong><small>{{ __('ui.dashboard_page.out_of_stock') }}: {{ $outOfStock }}</small></a>
    @endif
</div>

<div class="dashboard-insight-grid">
@if($dashboardVisibility['sales'])
<section class="panel dashboard-chart-panel">
    <div class="topbar">
        <h2>{{ __('ui.dashboard_page.revenue_by_time') }}</h2>
        <form class="filters">
            <a class="button" href="{{ route('dashboard', ['period' => 'week']) }}">{{ __('ui.dashboard_page.this_week') }}</a>
            <a class="button" href="{{ route('dashboard', ['period' => 'month']) }}">{{ __('ui.dashboard_page.this_month') }}</a>
            <label>{{ __('ui.dashboard_page.from_date') }}
                <x-date-control wrapper-class="date-input-pair dashboard-date-control" name="from" value="{{ $from->format('Y-m-d') }}" aria-label="{{ __('ui.dashboard_page.from_date') }}">
                    <x-slot:display><input class="dashboard-date-display" value="{{ $from->format('d/m/Y') }}" readonly tabindex="-1" aria-hidden="true"></x-slot:display>
                </x-date-control>
            </label>
            <label>{{ __('ui.dashboard_page.to_date') }}
                <x-date-control wrapper-class="date-input-pair dashboard-date-control" name="to" value="{{ $to->format('Y-m-d') }}" aria-label="{{ __('ui.dashboard_page.to_date') }}">
                    <x-slot:display><input class="dashboard-date-display" value="{{ $to->format('d/m/Y') }}" readonly tabindex="-1" aria-hidden="true"></x-slot:display>
                </x-date-control>
            </label>
            <button class="primary">{{ __('ui.dashboard_page.filter') }}</button>
        </form>
    </div>
    <div class="revenue-total">{{ $money($revenue) }}</div>
    <p class="muted">{{ __('ui.dashboard_page.revenue_net_summary', ['gross' => $money($grossRevenue), 'returns' => $money($returnRevenueOffset), 'net' => $money($revenue)]) }}</p>
    <div class="bar-chart">
        @forelse($daily as $date => $total)
            <div class="bar-column">
                <div class="bar-value">{{ number_format($total / 1000000, 1, ',', '.') }}tr</div>
                <div class="bar" style="height:{{ max(4, round($total / $maxDaily * 180)) }}px"></div>
                <small>{{ date('d/m', strtotime($date)) }}</small>
            </div>
        @empty
            <p>{{ __('ui.dashboard_page.no_revenue') }}</p>
        @endforelse
    </div>
</section>
@endif

@if($dashboardVisibility['inventory'])
<section class="panel mobile-table">
    <h2>{{ __('ui.dashboard_page.recent_movements') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('ui.dashboard_page.time') }}</th>
                <th>{{ __('ui.dashboard_page.product') }}</th>
                <th>{{ __('ui.dashboard_page.type') }}</th>
                <th>{{ __('ui.dashboard_page.quantity') }}</th>
                <th>{{ __('ui.dashboard_page.reference') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($recentMovements as $movement)
                <tr>
                    <td data-label="{{ __('ui.dashboard_page.time') }}">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                    <td data-label="{{ __('ui.dashboard_page.product') }}">{{ $movement->product?->name }}</td>
                    <td data-label="{{ __('ui.dashboard_page.type') }}">{{ $movementLabels[$movement->type] ?? $movement->type }}</td>
                    <td data-label="{{ __('ui.dashboard_page.quantity') }}">{{ $movement->quantity_delta }}</td>
                    <td data-label="{{ __('ui.dashboard_page.reference') }}">{{ $movement->reference }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="dashboard-mobile-movements">
        @forelse($recentMovements as $movement)
            <article class="dashboard-movement-card">
                <div class="dashboard-movement-head">
                    <strong>{{ $movement->product?->name ?: __('ui.common.not_available') }}</strong>
                    <span class="status {{ $movement->quantity_delta >= 0 ? 'paid' : 'unpaid' }}">{{ $movement->quantity_delta >= 0 ? '+' : '' }}{{ $movement->quantity_delta }}</span>
                </div>
                <dl>
                    <div><dt>{{ __('ui.dashboard_page.time') }}</dt><dd>{{ $movement->created_at->format('d/m/Y H:i') }}</dd></div>
                    <div><dt>{{ __('ui.dashboard_page.type') }}</dt><dd>{{ $movementLabels[$movement->type] ?? $movement->type }}</dd></div>
                    <div><dt>{{ __('ui.dashboard_page.reference') }}</dt><dd>{{ $movement->reference ?: '-' }}</dd></div>
                </dl>
            </article>
        @empty
            <p class="dashboard-empty-state">{{ __('ui.common.no_data') }}</p>
        @endforelse
    </div>
</section>

<aside class="panel dashboard-risk-panel">
    <div class="dashboard-section-heading"><div><h2>{{ __('ui.dashboard_page.low_stock') }}</h2><small>{{ __('ui.dashboard_page.out_of_stock') }} · {{ __('ui.dashboard_page.aged_stock', ['days' => config('inventory.stock_age_warning_days')]) }}</small></div><a href="{{ route('inventory.index') }}">{{ __('ui.common.detail') }} →</a></div>
    <div class="dashboard-alert-list">
        <a class="danger" href="{{ route('inventory.index', ['stock_status' => 'out']) }}"><span>{{ __('ui.dashboard_page.out_of_stock') }}</span><strong>{{ $outOfStock }}</strong></a>
        <a class="warning" href="{{ route('inventory.index', ['stock_status' => 'low']) }}"><span>{{ __('ui.dashboard_page.low_stock') }}</span><strong>{{ $lowStock }}</strong></a>
        <a class="warning" href="{{ route('inventory.index', ['stock_status' => 'aged']) }}"><span>{{ __('ui.dashboard_page.aged_stock', ['days' => config('inventory.stock_age_warning_days')]) }}</span><strong>{{ $agedStock }}</strong></a>
        @if($dashboardVisibility['sales'])
        <a class="danger" href="{{ route('documents.index', ['type' => 'sale', 'status' => 'overdue']) }}"><span>{{ __('ui.dashboard_page.due_receivable') }}</span><strong>{{ $money($dueReceivable) }}</strong></a>
        @endif
        @if($dashboardVisibility['purchases'])
        <a class="danger" href="{{ route('documents.index', ['type' => 'purchase', 'status' => 'overdue']) }}"><span>{{ __('ui.dashboard_page.due_payable') }}</span><strong>{{ $money($duePayable) }}</strong></a>
        @endif
    </div>
</aside>
@endif
</div>
</x-v2.page>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.dashboard-date-control').forEach(control => {
    const picker = control.querySelector('input[type="date"]');
    const display = control.querySelector('.dashboard-date-display');
    if (!picker || !display) return;
    const syncDisplay = () => {
        const match = String(picker.value || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
        display.value = match ? `${match[3]}/${match[2]}/${match[1]}` : '';
    };
    picker.addEventListener('change', syncDisplay);
    syncDisplay();
});

(() => {
    const key = 'inventory-hide-onboarding';
    const panel = document.querySelector('.onboarding');
    const show = document.getElementById('show-onboarding');
    if (!panel || !show) return;
    const hide = document.createElement('button');
    hide.type = 'button';
    hide.textContent = @json(__('ui.dashboard_page.hide'));
    hide.className = 'onboarding-hide';
    panel.firstElementChild.appendChild(hide);
    const sync = () => {
        const hidden = localStorage.getItem(key) === '1';
        panel.hidden = hidden;
        show.hidden = !hidden;
    };
    hide.addEventListener('click', () => {
        localStorage.setItem(key, '1');
        sync();
    });
    show.addEventListener('click', () => {
        localStorage.removeItem(key);
        sync();
    });
    sync();
})();
</script>
@endpush
