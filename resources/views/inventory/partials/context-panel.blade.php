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
            @if(config('inventory.warehouses_enabled'))<div class="wide"><dt>{{ __('ui.inventory_page.warehouse') }}</dt><dd>{{ $warehouses->firstWhere('id', $warehouseId)?->name ?: '-' }}</dd></div>@endif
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
                <div><span><strong>{{ $movementTypes[$movement->type] ?? $movement->type }}</strong><small>{{ $movement->created_at?->format('d/m/Y H:i') }} · {{ $movement->reference ?: '-' }}</small></span><b class="{{ $movement->quantity_delta < 0 ? 'negative' : 'positive' }}">{{ $movement->quantity_delta > 0 ? '+' : '' }}{{ $movement->quantity_delta }}</b></div>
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
