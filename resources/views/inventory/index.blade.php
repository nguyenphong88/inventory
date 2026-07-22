@extends('layouts.app')
@section('title', __('ui.inventory_page.title'))

@push('styles')
<style>
.inventory-section-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:14px}
.inventory-section-head h2{margin:0 0 4px}
.inventory-total-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px}
.inventory-total-card{display:grid;gap:8px;border:1px solid var(--border);border-radius:8px;background:var(--surface-2);padding:14px;min-width:0}
.inventory-total-card span{overflow-wrap:anywhere}
.inventory-total-card strong{font-size:21px}
.per-page-form{display:flex;align-items:end;gap:8px;margin:0}
.per-page-form label{min-width:160px}
.inventory-pagination{margin-top:14px}
.inventory-pagination nav{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.inventory-pagination a,.inventory-pagination span{max-width:100%}
.product-name-cell{max-width:260px}
.text-clamp{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;line-height:1.35;word-break:normal;overflow-wrap:anywhere}
.product-name-link{max-width:100%}
.category-breadcrumb{display:flex;align-items:center;gap:5px;flex-wrap:wrap;min-width:0}
.category-chip{display:inline-flex;align-items:center;max-width:180px;padding:3px 7px;border:1px solid var(--border);border-radius:999px;background:var(--surface-2);font-size:12px;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.category-chip.root{border-color:color-mix(in srgb,var(--primary) 45%,var(--border));background:color-mix(in srgb,var(--primary) 10%,var(--surface))}
.category-separator{color:var(--muted);font-size:12px}
.compact-browser{padding:clamp(12px,1.5vw,18px)}
.compact-mobile-list{display:none}
.compact-mobile-item{border-bottom:1px solid var(--border)}
.compact-mobile-summary{display:grid;grid-template-columns:22px 42px minmax(0,1fr) auto;align-items:center;gap:9px;min-height:58px;padding:9px 4px}
.compact-expand{border:0;background:transparent;color:var(--muted);padding:4px 0;font-size:15px}
.compact-mobile-main{min-width:0;display:grid;gap:3px}
.compact-mobile-title{min-width:0;color:var(--primary);text-decoration:none;line-height:1.35;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.compact-mobile-main small{color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.compact-mobile-number{font-size:18px;white-space:nowrap}
.compact-mobile-detail{margin:0;padding:4px 8px 12px 38px}
.compact-mobile-detail>div{display:grid;grid-template-columns:minmax(112px,38%) minmax(0,1fr);gap:8px;padding:7px 0;border-bottom:1px solid var(--border)}
.compact-mobile-detail>div:last-child{border-bottom:0}
.compact-mobile-detail dt{font-weight:700;color:var(--muted);font-size:12px;text-transform:uppercase}
.compact-mobile-detail dd{margin:0;min-width:0;overflow-wrap:break-word}
.serial-search-results mark{border-radius:3px;background:#fde68a;color:#713f12;padding:0 2px;font-weight:800}
.serial-result-link{font-weight:700}
.inventory-number{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
.inventory-stock-quantity{font-size:1.05rem;font-weight:750}
@media(max-width:700px){.inventory-section-head{display:grid}.per-page-form,.per-page-form label{width:100%;min-width:0}.inventory-total-grid{grid-template-columns:1fr}.inventory-summary-panel{padding:12px}.inventory-pagination nav{font-size:13px}}
@media(max-width:700px){.product-name-cell{max-width:none}.text-clamp{-webkit-line-clamp:3}.category-chip{max-width:140px}.category-breadcrumb{gap:4px}}
@media(max-width:700px){
    .compact-browser{padding-bottom:72px}
    .compact-browser .compact-desktop-table{display:none!important}
    .compact-browser .compact-mobile-list{display:block!important;border-top:1px solid var(--border)}
    .compact-browser .compact-mobile-summary{
        display:grid!important;
        grid-template-columns:22px 42px minmax(0,1fr) auto;
        align-items:center;
        gap:9px;
        min-height:58px;
        padding:9px 4px;
    }
    .compact-browser .compact-mobile-title,
    .compact-browser .compact-mobile-main small{
        display:block;
        max-width:100%;
        overflow:hidden;
        text-overflow:ellipsis;
        white-space:nowrap;
        word-break:normal;
    }
    .compact-browser .compact-mobile-number{white-space:nowrap}
}
@media(min-width:701px){
    .compact-browser .compact-desktop-table{display:block!important}
    .compact-browser .compact-mobile-list{display:none!important}
}
</style>
@endpush
@section('content')
@php
    $baseFilters = [
        'q' => request('q'),
        'warehouse_id' => $warehouseId,
        'category_id' => request('category_id'),
        'stock_status' => request('stock_status'),
    ];
    $serialStatuses = [
        'available' => __('ui.inventory_page.serial_status_available'),
        'sold' => __('ui.inventory_page.serial_status_sold'),
        'in_use' => __('ui.inventory_page.serial_status_in_use'),
    ];
    $highlightSerial = static function (string $serial, string $term): \Illuminate\Support\HtmlString {
        $position = mb_stripos($serial, $term);
        if ($term === '' || $position === false) {
            return new \Illuminate\Support\HtmlString(e($serial));
        }
        $before = mb_substr($serial, 0, $position);
        $match = mb_substr($serial, $position, mb_strlen($term));
        $after = mb_substr($serial, $position + mb_strlen($term));
        return new \Illuminate\Support\HtmlString(e($before) . '<mark>' . e($match) . '</mark>' . e($after));
    };
@endphp

<div class="graphite-module graphite-inventory">
<div class="topbar">
    <h1>{{ __('ui.inventory_page.title') }}</h1>
    <div class="actions">
        @if(config('inventory.warehouses_enabled'))
            <a class="button" href="{{ route('warehouses.index') }}">{{ __('ui.navigation.warehouse_management') }}</a>
            <a class="button primary" href="{{ route('warehouse-transfers.index') }}">{{ __('ui.navigation.warehouse_transfers') }}</a>
        @endif
        <a class="button" href="{{ route('reports.index', ['type' => 'inventory', 'warehouse_id' => $warehouseId]) }}">{{ __('ui.navigation.inventory_report') }}</a>
    </div>
</div>

<form class="panel filters" method="GET">
    <label>{{ __('ui.inventory_page.search_label') }}
        <input name="q" value="{{ request('q') }}" list="inventory-suggestions" placeholder="{{ __('ui.inventory_page.search_placeholder') }}" autocomplete="off">
        <datalist id="inventory-suggestions">
            @foreach($suggestions as $item)
                <option value="{{ $item->name }}">{{ $item->sku }}</option>
                <option value="{{ $item->sku }}">{{ $item->name }}</option>
            @endforeach
        </datalist>
    </label>
    @if(config('inventory.warehouses_enabled'))
        <label>{{ __('ui.inventory_page.warehouse') }}
            <select name="warehouse_id">
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected($warehouseId === $warehouse->id)>{{ $warehouse->name }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <label>{{ __('ui.inventory_page.category') }}
        <select name="category_id">
            <option value="">{{ __('ui.common.all') }}</option>
            @foreach($categories as $id => $name)
                <option value="{{ $id }}" @selected(request('category_id') == $id)>{{ $name }}</option>
            @endforeach
        </select>
    </label>
    <label>{{ __('ui.inventory_page.stock_status') }}
        <select name="stock_status">
            <option value="">{{ __('ui.common.all') }}</option>
            <option value="in" @selected(request('stock_status') === 'in')>{{ __('ui.inventory_page.stock_status_in', ['quantity' => config('inventory.low_stock_quantity')]) }}</option>
            <option value="low" @selected(request('stock_status') === 'low')>{{ __('ui.inventory_page.stock_status_low', ['quantity' => config('inventory.low_stock_quantity')]) }}</option>
            <option value="out" @selected(request('stock_status') === 'out')>{{ __('ui.inventory_page.stock_status_out') }}</option>
            <option value="aged" @selected(request('stock_status') === 'aged')>{{ __('ui.inventory_page.stock_status_aged', ['days' => config('inventory.stock_age_warning_days')]) }}</option>
        </select>
    </label>
    <input type="hidden" name="per_page" value="{{ $productPerPage }}">
    <input type="hidden" name="category_per_page" value="{{ $categoryPerPage }}">
    <button class="primary" type="submit">{{ __('ui.actions.filter') }}</button>
    <a class="button" href="{{ route('inventory.index') }}">{{ __('ui.actions.clear_filter') }}</a>
</form>

@if(request()->filled('q') && $serialMatches->isNotEmpty())
<section class="panel mobile-table serial-search-results">
    <div class="inventory-section-head">
        <div>
            <h2>{{ __('ui.inventory_page.serial_search_results') }}</h2>
            <small>{{ __('ui.inventory_page.serial_search_count', ['count' => number_format($serialMatches->total(), 0, ',', '.')]) }}</small>
        </div>
    </div>
    <table>
        <thead><tr><th>Serial</th><th>{{ __('ui.inventory_page.product') }}</th><th>SKU</th><th>{{ __('ui.inventory_page.status') }}</th><th>{{ __('ui.inventory_page.warehouse') }}</th></tr></thead>
        <tbody>
            @foreach($serialMatches as $serial)
                <tr>
                    <td data-label="Serial"><a class="serial-result-link" href="{{ route('inventory.serial.show', $serial) }}">{!! $highlightSerial($serial->serial, trim((string) request('q'))) !!}</a></td>
                    <td data-label="{{ __('ui.inventory_page.product') }}">{{ $serial->product?->name ?: '-' }}</td>
                    <td data-label="SKU">{{ $serial->product?->sku ?: '-' }}</td>
                    <td data-label="{{ __('ui.inventory_page.status') }}">{{ $serialStatuses[$serial->status] ?? $serial->status }}</td>
                    <td data-label="{{ __('ui.inventory_page.warehouse') }}">{{ $serial->warehouse?->name ?: '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @if($serialMatches->hasPages())
        <div class="inventory-pagination">
            {{ $serialMatches->links() }}
        </div>
    @endif
</section>
@endif

<section class="panel inventory-summary-panel">
    <div class="inventory-section-head">
        <div>
            <h2>{{ __('ui.inventory_page.category_total_title') }}</h2>
            <small>{{ __('ui.inventory_page.category_total_help') }}</small>
        </div>
        <form class="per-page-form" method="GET">
            @foreach($baseFilters as $name => $value)
                @if($value !== null && $value !== '')
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endif
            @endforeach
            <input type="hidden" name="per_page" value="{{ $productPerPage }}">
            <label>{{ __('ui.pagination.per_page_label') }}
                <select name="category_per_page" onchange="this.form.submit()">
                    @foreach([4, 8, 12, 20] as $option)
                        <option value="{{ $option }}" @selected($categoryPerPage === $option)>{{ __('ui.inventory_page.category_per_page', ['count' => $option]) }}</option>
                    @endforeach
                </select>
            </label>
        </form>
    </div>

    <div class="inventory-total-grid">
        @forelse($categoryTotals as $total)
            <article class="inventory-total-card">
                <span>{{ $total['name'] }}</span>
                <strong>{{ number_format($total['quantity'], 0, ',', '.') }}</strong>
                <small>{{ __('ui.inventory_page.serial_available_count', ['count' => number_format($total['serial_count'], 0, ',', '.')]) }}</small>
            </article>
        @empty
            <p>{{ __('ui.inventory_page.no_stock') }}</p>
        @endforelse
    </div>

    @if($categoryTotals->hasPages())
        <div class="inventory-pagination">
            {{ $categoryTotals->links() }}
        </div>
    @endif
</section>

<section class="panel compact-browser">
    <div class="inventory-section-head">
        <div>
            <h2>{{ __('ui.inventory_page.product_list_title') }}</h2>
            <small>{{ __('ui.inventory_page.product_list_help', ['count' => number_format($products->total(), 0, ',', '.')]) }}</small>
        </div>
        <form class="per-page-form" method="GET">
            @foreach($baseFilters as $name => $value)
                @if($value !== null && $value !== '')
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endif
            @endforeach
            <input type="hidden" name="category_per_page" value="{{ $categoryPerPage }}">
            <label>{{ __('ui.pagination.per_page_label') }}
                <select name="per_page" onchange="this.form.submit()">
                    @foreach([10, 20, 50, 100] as $option)
                        <option value="{{ $option }}" @selected($productPerPage === $option)>{{ __('ui.inventory_page.product_per_page', ['count' => $option]) }}</option>
                    @endforeach
                </select>
            </label>
        </form>
    </div>

    <div class="compact-desktop-table">
    <table>
        <thead>
            <tr>
                <th>{{ __('ui.inventory_page.product') }}</th>
                <th>SKU</th>
                <th>{{ __('ui.inventory_page.category') }}</th>
                <th>{{ __('ui.inventory_page.unit') }}</th>
                @if(config('inventory.warehouses_enabled'))<th>{{ __('ui.inventory_page.warehouse') }}</th>@endif
                <th class="inventory-number">{{ __('ui.inventory_page.stock_quantity') }}</th>
                <th class="inventory-number">{{ __('ui.inventory_page.serial_available') }}</th>
                <th class="inventory-number">{{ __('ui.inventory_page.stock_value') }}</th>
            </tr>
        </thead>
        <tbody>
        @forelse($products as $product)
            @php($unitCost = $product->stock_quantity > 0 ? intdiv($product->stock_value, $product->stock_quantity) : 0)
            <tr>
                <td data-label="{{ __('ui.inventory_page.product') }}" class="product-name-cell">
                    <div class="graphite-product-cell">
                        <x-product-thumbnail :product="$product" :size="44" />
                        <a class="text-clamp product-name-link" href="{{ route('inventory.show', [$product, 'warehouse_id' => $warehouseId]) }}" title="{{ $product->name }}">{{ $product->name }}</a>
                    </div>
                </td>
                <td data-label="SKU">{{ $product->sku }}</td>
                <td data-label="{{ __('ui.inventory_page.category') }}">@include('partials.category-breadcrumb', ['category' => $product->category])</td>
                <td data-label="{{ __('ui.inventory_page.unit') }}">{{ $product->unit?->name ?: __('ui.common.unassigned') }}</td>
                @if(config('inventory.warehouses_enabled'))<td data-label="{{ __('ui.inventory_page.warehouse') }}">{{ $warehouses->firstWhere('id', $warehouseId)?->name }}</td>@endif
                <td data-label="{{ __('ui.inventory_page.stock_quantity') }}" class="inventory-number inventory-stock-quantity">{{ number_format($product->warehouse_stock_quantity, 0, ',', '.') }}</td>
                <td data-label="{{ __('ui.inventory_page.serial_available') }}" class="inventory-number">{{ number_format($product->warehouse_serial_count, 0, ',', '.') }}</td>
                <td data-label="{{ __('ui.inventory_page.stock_value') }}" class="inventory-number">{{ number_format(max(0, $product->warehouse_stock_quantity) * $unitCost, 0, ',', '.') }}{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="{{ config('inventory.warehouses_enabled') ? 8 : 7 }}">{{ __('ui.inventory_page.no_matching_products') }}</td>
            </tr>
        @endforelse
        </tbody>
    </table>
    </div>

    <div class="compact-mobile-list">
        @forelse($products as $product)
            @php($unitCost = $product->stock_quantity > 0 ? intdiv($product->stock_value, $product->stock_quantity) : 0)
            <article class="compact-mobile-item">
                <div class="compact-mobile-summary">
                    <button type="button" class="compact-expand" aria-expanded="false" aria-controls="inventory-detail-{{ $product->id }}">&#9656;</button>
                    <x-product-thumbnail :product="$product" :size="42" />
                    <div class="compact-mobile-main">
                        <a class="compact-mobile-title text-clamp" href="{{ route('inventory.show', [$product, 'warehouse_id' => $warehouseId]) }}" title="{{ $product->name }}">{{ $product->name }}</a>
                        <small>{{ $product->sku }} &middot; {{ $product->unit?->name ?: __('ui.common.unassigned') }}</small>
                    </div>
                    <strong class="compact-mobile-number">{{ number_format($product->warehouse_stock_quantity, 0, ',', '.') }}</strong>
                </div>
                <dl class="compact-mobile-detail" id="inventory-detail-{{ $product->id }}" hidden>
                    <div><dt>{{ __('ui.inventory_page.category') }}</dt><dd>@include('partials.category-breadcrumb', ['category' => $product->category])</dd></div>
                    @if(config('inventory.warehouses_enabled'))<div><dt>{{ __('ui.inventory_page.warehouse') }}</dt><dd>{{ $warehouses->firstWhere('id', $warehouseId)?->name }}</dd></div>@endif
                    <div><dt>{{ __('ui.inventory_page.serial_available') }}</dt><dd>{{ number_format($product->warehouse_serial_count, 0, ',', '.') }}</dd></div>
                    <div><dt>{{ __('ui.inventory_page.stock_value') }}</dt><dd>{{ number_format(max(0, $product->warehouse_stock_quantity) * $unitCost, 0, ',', '.') }}{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</dd></div>
                </dl>
            </article>
        @empty
            <p class="compact-empty">{{ __('ui.inventory_page.no_matching_products') }}</p>
        @endforelse
    </div>

    @if($products->hasPages())
        <div class="inventory-pagination">
            {{ $products->links() }}
        </div>
    @endif
</section>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.compact-expand').forEach(button => button.addEventListener('click', () => {
    const detail = document.getElementById(button.getAttribute('aria-controls'));
    const open = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!open));
    button.textContent = open ? '\u25B6' : '\u25BE';
    detail.hidden = open;
}));
</script>
@endpush
