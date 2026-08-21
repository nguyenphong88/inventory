@extends('layouts.app')
@section('title', __('ui.inventory_page.title'))

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory-v2.css') }}?v={{ @filemtime(public_path('css/inventory-v2.css')) ?: config('inventory.version') }}">
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ @filemtime(public_path('css/graphite-operations-v2.css')) ?: config('inventory.version') }}">
@endpush
@section('content')
@php
    $baseFilters = [
        'q' => request('q'),
        'warehouse_id' => $warehouseId,
        'category_id' => request('category_id'),
        'stock_status' => request('stock_status'),
        'selected_product_id' => request('selected_product_id'),
    ];
    $serialStatuses = [
        'available' => __('ui.inventory_page.serial_status_available'),
        'sold' => __('ui.inventory_page.serial_status_sold'),
        'in_use' => __('ui.inventory_page.serial_status_in_use'),
    ];
    $movementTypes = [
        'opening' => __('ui.inventory_page.movement_opening'),
        'purchase' => __('ui.inventory_page.movement_purchase'),
        'sale' => __('ui.inventory_page.movement_sale'),
        'adjustment' => __('ui.inventory_page.movement_adjustment'),
        'transfer_out' => __('ui.inventory_page.movement_transfer_out'),
        'transfer_in' => __('ui.inventory_page.movement_transfer_in'),
        'usage_out' => __('ui.inventory_page.movement_usage_out'),
        'usage_return' => __('ui.inventory_page.movement_usage_return'),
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

<div class="graphite-module graphite-operations-v2 graphite-list-page graphite-inventory {{ $salesInventoryRestricted ? 'is-sales-restricted' : '' }}">
<div class="topbar">
    <h1>{{ __('ui.inventory_page.title') }}</h1>
    <div class="actions">
        @if(config('inventory.warehouses_enabled') && auth()->user()?->canDo('warehouse', 'view'))
            <a class="button" href="{{ route('warehouses.index') }}">{{ __('ui.navigation.warehouse_management') }}</a>
            <a class="button primary" href="{{ route('warehouse-transfers.index') }}">{{ __('ui.navigation.warehouse_transfers') }}</a>
        @endif
        @unless($salesInventoryRestricted)
            <a class="button" href="{{ route('reports.index', ['type' => 'inventory', 'warehouse_id' => $warehouseId]) }}">{{ __('ui.navigation.inventory_report') }}</a>
        @endunless
    </div>
</div>

<x-v2.filter-bar class="inventory-filter-bar inventory-index-filter">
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
                    <option value="{{ $warehouse->id }}" @selected($warehouseId === $warehouse->id)>{{ $warehouse->display_name }}</option>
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
            @unless($salesInventoryRestricted)
                <option value="out" @selected(request('stock_status') === 'out')>{{ __('ui.inventory_page.stock_status_out') }}</option>
                <option value="aged" @selected(request('stock_status') === 'aged')>{{ __('ui.inventory_page.stock_status_aged', ['days' => config('inventory.stock_age_warning_days')]) }}</option>
            @endunless
        </select>
    </label>
    <input type="hidden" name="per_page" value="{{ $productPerPage }}">
    <input type="hidden" name="category_per_page" value="{{ $categoryPerPage }}">
    <x-slot:actions>
        <button class="primary" type="submit">{{ __('ui.actions.filter') }}</button>
        <a class="button" href="{{ route('inventory.index') }}">{{ __('ui.actions.clear_filter') }}</a>
    </x-slot:actions>
</x-v2.filter-bar>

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
                    <td data-label="Serial">
                        @if($salesInventoryRestricted)
                            {!! $highlightSerial($serial->serial, trim((string) request('q'))) !!}
                        @else
                            <a class="serial-result-link" href="{{ route('inventory.serial.show', $serial) }}">{!! $highlightSerial($serial->serial, trim((string) request('q'))) !!}</a>
                        @endif
                    </td>
                    <td data-label="{{ __('ui.inventory_page.product') }}">{{ $serial->product?->name ?: '-' }}</td>
                    <td data-label="SKU">{{ $serial->product?->sku ?: '-' }}</td>
                    <td data-label="{{ __('ui.inventory_page.status') }}">{{ $serialStatuses[$serial->status] ?? $serial->status }}</td>
                    <td data-label="{{ __('ui.inventory_page.warehouse') }}">{{ $serial->warehouse?->display_name ?: '-' }}</td>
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

<section class="inventory-kpi-strip" aria-label="{{ __('ui.inventory_page.title') }}">
    <div class="inventory-kpi-card"><span>{{ __('ui.inventory_page.kpi_total_stock') }}</span><strong>{{ number_format($inventorySummary['quantity'], 0, ',', '.') }}</strong><small>{{ __('ui.inventory_page.kpi_available_quantity') }}</small></div>
    <div class="inventory-kpi-card"><span>{{ __('ui.inventory_page.kpi_serial_in_stock') }}</span><strong>{{ number_format($inventorySummary['serial_count'], 0, ',', '.') }}</strong><small>{{ __('ui.inventory_page.kpi_serial_sellable') }}</small></div>
    @unless($salesInventoryRestricted)
        <div class="inventory-kpi-card"><span>{{ __('ui.inventory_page.kpi_stock_value') }}</span><strong>{{ number_format($inventorySummary['stock_value'], 0, ',', '.') }}{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</strong><small>{{ __('ui.inventory_page.kpi_estimated_cost') }}</small></div>
    @endunless
</section>

<p class="inventory-scope-label"><span>{{ __('ui.inventory_page.warehouse') }}:</span> <strong>{{ $warehouses->firstWhere('id', $warehouseId)?->display_name ?: __('ui.common.all') }}</strong><small>{{ __('ui.screen_copy.inventory_scope') }}</small></p>

<section class="inventory-category-strip" aria-labelledby="inventory-category-title">
    <details class="inventory-category-disclosure" @if(request()->filled('category_id')) open @endif>
        <summary>
            <span><strong id="inventory-category-title">{{ __('ui.inventory_page.category_total_title') }}</strong><small>{{ __('ui.inventory_page.category_total_help') }}</small></span>
            <b>{{ __('ui.inventory_page.category_count', ['count' => number_format($categoryTotals->total(), 0, ',', '.')]) }}</b>
        </summary>
        <div class="inventory-category-expanded">
            <div class="inventory-category-heading">
                <p>{{ __('ui.screen_copy.choose_category_to_narrow_products') }}</p>
                <form class="per-page-form" method="GET">
                    @foreach($baseFilters as $name => $value) @if($value !== null && $value !== '')<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif @endforeach
                    <input type="hidden" name="per_page" value="{{ $productPerPage }}">
                    <label><span class="sr-only">{{ __('ui.pagination.per_page_label') }}</span>
                        <select name="category_per_page" onchange="this.form.submit()">
                            @foreach([4, 8, 12, 20] as $option)<option value="{{ $option }}" @selected($categoryPerPage === $option)>{{ __('ui.inventory_page.category_per_page', ['count' => $option]) }}</option>@endforeach
                        </select>
                    </label>
                </form>
            </div>
            <div class="inventory-category-list">
                @forelse($categoryTotals as $total)
                    @if($total['category_id'])
                        @php
                            $categoryFilterUrl = route('inventory.index', array_merge(
                                request()->except(['category_id', 'page', 'category_page', 'serial_page', 'selected_product_id']),
                                ['category_id' => $total['category_id']]
                            ));
                            $isActiveCategory = request()->integer('category_id') === (int) $total['category_id'];
                        @endphp
                        <a
                            class="inventory-category-card {{ $isActiveCategory ? 'is-active' : '' }}"
                            href="{{ $categoryFilterUrl }}"
                            data-category-id="{{ $total['category_id'] }}"
                            @if($isActiveCategory) aria-current="page" @endif
                        >
                            <span>{{ $total['name'] }}</span>
                            <strong>{{ number_format($total['quantity'], 0, ',', '.') }}</strong>
                            <small>{{ number_format($total['serial_count'], 0, ',', '.') }} serial</small>
                        </a>
                    @else
                        <article><span>{{ $total['name'] }}</span><strong>{{ number_format($total['quantity'], 0, ',', '.') }}</strong><small>{{ number_format($total['serial_count'], 0, ',', '.') }} serial</small></article>
                    @endif
                @empty
                    <p>{{ __('ui.inventory_page.no_stock') }}</p>
                @endforelse
            </div>
            @if($categoryTotals->hasPages())<div class="inventory-pagination">{{ $categoryTotals->links() }}</div>@endif
        </div>
    </details>
</section>

<section class="inventory-workspace">
    <div class="inventory-master-panel">
        <div class="inventory-workspace-head">
            <div><h2>{{ __('ui.inventory_page.product_list_title') }}</h2><small>{{ __('ui.inventory_page.product_list_help', ['count' => number_format($products->total(), 0, ',', '.')]) }}</small></div>
            <form class="per-page-form" method="GET">
                @foreach($baseFilters as $name => $value) @if($value !== null && $value !== '')<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif @endforeach
                <input type="hidden" name="category_per_page" value="{{ $categoryPerPage }}">
                <label><span class="sr-only">{{ __('ui.pagination.per_page_label') }}</span>
                    <select name="per_page" onchange="this.form.submit()">
                        @foreach([10, 20, 50, 100] as $option)<option value="{{ $option }}" @selected($productPerPage === $option)>{{ __('ui.inventory_page.product_per_page', ['count' => $option]) }}</option>@endforeach
                    </select>
                </label>
            </form>
        </div>

        <div class="inventory-master-list">
            @forelse($products as $product)
                @php
                    $unitCost = $product->stock_quantity > 0 ? intdiv($product->stock_value, $product->stock_quantity) : 0;
                    $selectionUrl = route('inventory.index', array_merge(request()->except(['page', 'selected_product_id']), ['selected_product_id' => $product->id]));
                @endphp
                <article class="inventory-master-item {{ $selectedProduct?->id === $product->id ? 'is-selected' : '' }}" data-inventory-product-id="{{ $product->id }}">
                    <a class="inventory-master-select" href="{{ $selectionUrl }}" data-inventory-detail-url="{{ $selectionUrl }}" aria-label="Xem nhanh {{ $product->name }}"></a>
                    <x-product-thumbnail :product="$product" :size="48" />
                    <div class="inventory-master-identity">
                        <strong title="{{ $product->name }}">{{ $product->name }}</strong>
                        <small>{{ $product->sku }} &middot; {{ $product->unit?->name ?: __('ui.common.unassigned') }}</small>
                        <div>@include('partials.category-breadcrumb', ['category' => $product->category])</div>
                    </div>
                    <div class="inventory-master-quantity"><span>{{ __('ui.inventory_page.stock_quantity') }}</span><strong>{{ number_format($product->warehouse_stock_quantity, 0, ',', '.') }}</strong><small>{{ number_format($product->warehouse_serial_count, 0, ',', '.') }} serial</small></div>
                    @unless($salesInventoryRestricted)
                        <div class="inventory-master-value"><span>{{ __('ui.inventory_page.stock_value') }}</span><strong>{{ number_format(max(0, $product->warehouse_stock_quantity) * $unitCost, 0, ',', '.') }}{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</strong></div>
                    @endunless
                    @unless($salesInventoryRestricted)<a class="inventory-mobile-detail-link" href="{{ route('inventory.show', [$product, 'warehouse_id' => $warehouseId]) }}" aria-label="{{ __('ui.screen_copy.open_product_details', ['product' => $product->name]) }}">›</a>@endunless
                </article>
            @empty
                <p class="compact-empty">{{ __('ui.inventory_page.no_matching_products') }}</p>
            @endforelse
        </div>
        @if($products->hasPages())<div class="inventory-pagination">{{ $products->links() }}</div>@endif
    </div>

    <aside class="inventory-context-panel" data-inventory-context aria-live="polite">
        @if($selectedProduct)
            <div class="inventory-context-head">
                <div class="graphite-title-product">
                    <x-product-thumbnail :product="$selectedProduct" :size="58" loading="eager" />
                    <div><h2>{{ $selectedProduct->name }}</h2><small>{{ $selectedProduct->sku }}</small></div>
                </div>
                @unless($salesInventoryRestricted)<a class="button" href="{{ route('inventory.show', [$selectedProduct, 'warehouse_id' => $warehouseId]) }}">{{ __('ui.screen_copy.open_details') }}</a>@endunless
            </div>
            <div class="inventory-context-tabs" role="tablist" aria-label="{{ __('ui.screen_copy.inventory_product_information') }}">
                <button type="button" class="is-active" role="tab" aria-selected="true" data-inventory-tab="overview">{{ __('ui.screen_copy.overview') }}</button>
                <button type="button" role="tab" aria-selected="false" data-inventory-tab="serials">Serial</button>
                @unless($salesInventoryRestricted)<button type="button" role="tab" aria-selected="false" data-inventory-tab="movements">{{ __('ui.screen_copy.in_out') }}</button>@endunless
            </div>
            <div class="inventory-context-content is-active" data-inventory-panel="overview">
                <dl class="inventory-overview-grid">
                    <div><dt>{{ __('ui.inventory_page.stock_quantity') }}</dt><dd>{{ number_format($selectedProduct->warehouse_stock_quantity, 0, ',', '.') }}</dd></div>
                    <div><dt>{{ __('ui.inventory_page.serial_available') }}</dt><dd>{{ number_format($selectedProduct->warehouse_serial_count, 0, ',', '.') }}</dd></div>
                    <div><dt>{{ __('ui.inventory_page.category') }}</dt><dd>{{ $selectedProduct->category?->display_name ?: __('ui.inventory_page.uncategorized') }}</dd></div>
                    <div><dt>{{ __('ui.inventory_page.unit') }}</dt><dd>{{ $selectedProduct->unit?->name ?: __('ui.common.unassigned') }}</dd></div>
                    @if(config('inventory.warehouses_enabled'))<div class="wide"><dt>{{ __('ui.inventory_page.warehouse') }}</dt><dd>{{ $warehouses->firstWhere('id', $warehouseId)?->display_name ?: '-' }}</dd></div>@endif
                </dl>
                <p class="inventory-context-hint">{{ __('ui.screen_copy.select_tab_for_recent_data') }}</p>
            </div>
            <div class="inventory-context-content" data-inventory-panel="serials" hidden>
                <div class="inventory-context-list">
                    @forelse($selectedSerials as $serial)
                        @if($salesInventoryRestricted)
                            <div><span>{{ $serial->serial }}</span><small>{{ $serialStatuses[$serial->status] ?? $serial->status }}@if(config('inventory.used_goods_enabled')) · <span class="status">{{ __('ui.conditions.'.$serial->condition) }}</span>@endif</small></div>
                        @else
                            <a href="{{ route('inventory.serial.show', $serial) }}"><span>{{ $serial->serial }}</span><small>{{ $serialStatuses[$serial->status] ?? $serial->status }}@if(config('inventory.used_goods_enabled')) · <span class="status">{{ __('ui.conditions.'.$serial->condition) }}</span>@endif</small></a>
                        @endif
                    @empty
                        <p>{{ __('ui.inventory_page.no_serials') }}</p>
                    @endforelse
                </div>
                @unless($salesInventoryRestricted)<a class="inventory-context-more" href="{{ route('inventory.show', [$selectedProduct, 'warehouse_id' => $warehouseId, 'serial_status' => 'available']) }}">{{ __('ui.screen_copy.view_all_serials') }}</a>@endunless
            </div>
            @unless($salesInventoryRestricted)
            <div class="inventory-context-content" data-inventory-panel="movements" hidden>
                <div class="inventory-context-list movement-list">
                    @forelse($selectedMovements as $movement)
                        <div><span><strong>{{ $movementTypes[$movement->type] ?? $movement->type }}</strong><small>{{ $movement->created_at?->format('d/m/Y H:i') }} &middot; {{ $movement->reference ?: '-' }}</small></span><b class="{{ $movement->quantity_delta < 0 ? 'negative' : 'positive' }}">{{ $movement->quantity_delta > 0 ? '+' : '' }}{{ $movement->quantity_delta }}</b></div>
                    @empty
                        <p>{{ __('ui.inventory_page.no_movements') }}</p>
                    @endforelse
                </div>
                <a class="inventory-context-more" href="{{ route('inventory.show', [$selectedProduct, 'warehouse_id' => $warehouseId]) }}">{{ __('ui.screen_copy.view_all_history') }}</a>
            </div>
            @endunless
        @else
            <div class="inventory-context-empty"><h2>{{ __('ui.inventory_page.no_matching_products') }}</h2><p>{{ __('ui.screen_copy.change_filter_to_select_product') }}</p></div>
        @endif
    </aside>
</section>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const contextPanel = document.querySelector('[data-inventory-context]');
    const detailLinks = () => document.querySelectorAll('[data-inventory-detail-url]');
    let activeRequest;

    const bindTabs = () => contextPanel?.querySelectorAll('[data-inventory-tab]').forEach(button => {
        button.addEventListener('click', () => {
            const target = button.dataset.inventoryTab;
            contextPanel.querySelectorAll('[data-inventory-tab]').forEach(tab => {
                const active = tab === button;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', String(active));
            });
            contextPanel.querySelectorAll('[data-inventory-panel]').forEach(panel => {
                const active = panel.dataset.inventoryPanel === target;
                panel.classList.toggle('is-active', active);
                panel.hidden = !active;
            });
        });
    });

    const selectProduct = async (targetUrl, updateHistory = true) => {
        if (!contextPanel) return;
        const pageUrl = new URL(targetUrl, window.location.href);
        const detailUrl = new URL(pageUrl);
        detailUrl.searchParams.set('detail_fragment', '1');
        activeRequest?.abort();
        const request = new AbortController();
        activeRequest = request;
        contextPanel.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(detailUrl, {
                credentials: 'same-origin',
                signal: request.signal,
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) throw new Error('inventory-detail');
            const payload = await response.json();
            if (!payload.html) throw new Error('inventory-detail');
            contextPanel.innerHTML = payload.html;
            contextPanel.querySelectorAll('[data-inventory-tab]').forEach(tab => tab.setAttribute('tabindex', '0'));
            document.querySelectorAll('[data-inventory-product-id]').forEach(item => {
                item.classList.toggle('is-selected', String(item.dataset.inventoryProductId) === String(payload.selected_product_id));
            });
            bindTabs();
            if (updateHistory) {
                history.pushState({inventoryDetail: true}, '', pageUrl.pathname + pageUrl.search + pageUrl.hash);
            }
        } catch (error) {
            if (error.name !== 'AbortError') window.location.assign(pageUrl.href);
        } finally {
            if (activeRequest === request) contextPanel.removeAttribute('aria-busy');
        }
    };

    bindTabs();
    detailLinks().forEach(link => link.addEventListener('click', event => {
        if (window.matchMedia('(max-width: 700px)').matches || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        selectProduct(link.dataset.inventoryDetailUrl);
    }));
    window.addEventListener('popstate', () => {
        if (!window.matchMedia('(max-width: 700px)').matches) selectProduct(window.location.href, false);
    });
})();
</script>
@endpush
