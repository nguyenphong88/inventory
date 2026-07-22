@extends('layouts.app')

@section('title', __('ui.inventory_page.detail_title', ['name' => $product->name]))

@section('content')
@php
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

    $serialStatuses = [
        'available' => __('ui.inventory_page.serial_status_available'),
        'sold' => __('ui.inventory_page.serial_status_sold'),
        'in_use' => __('ui.inventory_page.serial_status_in_use'),
    ];
    $canEditSerialMetadata = auth()->user()?->canDo('inventory', 'edit') ?? false;
@endphp

<div class="topbar">
    <h1>{{ $product->name }}</h1>
    <a class="button" href="{{ route('inventory.index', ['warehouse_id' => $warehouseId]) }}">{{ __('ui.common.back') }}</a>
</div>

@if(config('inventory.warehouses_enabled'))
    <form class="panel filters" method="GET">
        <label>{{ __('ui.inventory_page.warehouse') }}
            <select name="warehouse_id" onchange="this.form.submit()">
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected($warehouseId === $warehouse->id)>{{ $warehouse->name }}</option>
                @endforeach
            </select>
        </label>
    </form>
@endif

<div class="metrics">
    <div><span>SKU</span><strong>{{ $product->sku }}</strong></div>
    <div><span>{{ __('ui.inventory_page.unit') }}</span><strong>{{ $product->unit?->name ?: __('ui.common.unassigned') }}</strong></div>
    <div><span>{{ __('ui.inventory_page.stock_quantity') }}</span><strong>{{ $warehouseStock }}</strong></div>
    <div><span>{{ __('ui.inventory_page.serial_available') }}</span><strong>{{ $warehouseSerialCount }}</strong></div>
</div>

<section class="panel mobile-table">
    <h2>{{ __('ui.inventory_page.movement_history') }}</h2>
    <form class="filters" method="GET">
        <input type="hidden" name="warehouse_id" value="{{ $warehouseId }}">
        <label>{{ __('ui.reports.from_date') }}
            <input type="date" name="from" value="{{ request('from') }}">
        </label>
        <label>{{ __('ui.reports.to_date') }}
            <input type="date" name="to" value="{{ request('to') }}">
        </label>
        <label>{{ __('ui.inventory_page.movement_type') }}
            <select name="type">
                <option value="">{{ __('ui.common.all') }}</option>
                @foreach($movementTypes as $value => $name)
                    <option value="{{ $value }}" @selected(request('type') === $value)>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit">{{ __('ui.actions.filter') }}</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>{{ __('ui.inventory_page.date') }}</th>
                <th>{{ __('ui.inventory_page.type') }}</th>
                <th>{{ __('ui.inventory_page.reference') }}</th>
                <th>{{ __('ui.inventory_page.quantity_delta') }}</th>
                <th>{{ __('ui.inventory_page.unit_cost') }}</th>
                <th>{{ __('ui.inventory_page.operator') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($movements as $movement)
                <tr>
                    <td data-label="{{ __('ui.inventory_page.date') }}">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                    <td data-label="{{ __('ui.inventory_page.type') }}">{{ $movementTypes[$movement->type] ?? $movement->type }}</td>
                    <td data-label="{{ __('ui.inventory_page.reference') }}">{{ $movement->reference }}</td>
                    <td data-label="{{ __('ui.inventory_page.quantity_delta') }}" class="{{ $movement->quantity_delta < 0 ? 'negative' : 'positive' }}">
                        {{ $movement->quantity_delta > 0 ? '+' : '' }}{{ $movement->quantity_delta }}
                    </td>
                    <td data-label="{{ __('ui.inventory_page.unit_cost') }}">{{ number_format($movement->unit_cost, 0, ',', '.') }}{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</td>
                    <td data-label="{{ __('ui.inventory_page.operator') }}">{{ $movement->user?->name ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6">{{ __('ui.inventory_page.no_movements') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $movements->links() }}
</section>

<section class="panel mobile-table">
    <h2>{{ __('ui.inventory_page.serial_list') }}</h2>
    <form class="filters" method="GET">
        <input type="hidden" name="warehouse_id" value="{{ $warehouseId }}">
        @if(config('inventory.used_goods_enabled'))
            <label>{{ __('ui.inventory_page.item_condition') }}
                <select name="condition">
                    <option value="">{{ __('ui.common.all') }}</option>
                    <option value="new" @selected(request('condition') === 'new')>{{ __('ui.products.conditions.new') }}</option>
                    <option value="used" @selected(request('condition') === 'used')>{{ __('ui.products.conditions.used') }}</option>
                </select>
            </label>
        @endif
        <label>{{ __('ui.inventory_page.serial_status') }}
            <select name="serial_status">
                <option value="">{{ __('ui.common.all') }}</option>
                @foreach($serialStatuses as $value => $name)
                    <option value="{{ $value }}" @selected(request('serial_status') === $value)>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit">{{ __('ui.actions.filter') }}</button>
    </form>

    @if($canEditSerialMetadata)
    <form id="serial-metadata-bulk" class="panel form-grid" method="POST" action="{{ route('inventory.serial.metadata.bulk-update', $product) }}">
        @csrf
        @method('PATCH')
        <h3>{{ __('serial_metadata.bulk_heading') }}</h3>
        <label>{{ __('serial_metadata.mode') }}
            <select name="mode" required>
                <option value="selected">{{ __('serial_metadata.selected') }}</option>
                <option value="all_sold">{{ __('serial_metadata.all_sold') }}</option>
            </select>
        </label>
        <div><label class="setting-check"><input type="checkbox" name="apply_fields[]" value="purchase_warranty_months"><span>{{ __('serial_metadata.purchase_warranty_months') }}</span></label><label>{{ __('serial_metadata.purchase_warranty_months') }}<input type="number" name="purchase_warranty_months" min="1" max="1200"></label></div>
        <div><label class="setting-check"><input type="checkbox" name="apply_fields[]" value="purchase_warranty_started_at"><span>{{ __('serial_metadata.purchase_warranty_started_at') }}</span></label><label>{{ __('serial_metadata.purchase_warranty_started_at') }}<input type="date" name="purchase_warranty_started_at"></label></div>
        <div><label class="setting-check"><input type="checkbox" name="apply_fields[]" value="manufacturer_warranty_provider"><span>{{ __('serial_metadata.manufacturer_warranty_provider') }}</span></label><label>{{ __('serial_metadata.manufacturer_warranty_provider') }}<input name="manufacturer_warranty_provider" maxlength="255"></label></div>
        <div><label class="setting-check"><input type="checkbox" name="apply_fields[]" value="manufacturer_warranty_until"><span>{{ __('serial_metadata.manufacturer_warranty_until') }}</span></label><label>{{ __('serial_metadata.manufacturer_warranty_until') }}<input type="date" name="manufacturer_warranty_until"></label></div>
        <div class="full"><label class="setting-check"><input type="checkbox" name="apply_fields[]" value="notes"><span>{{ __('serial_metadata.notes') }}</span></label><label>{{ __('serial_metadata.notes') }}<textarea name="notes" maxlength="5000"></textarea></label></div>
        <label class="full">{{ __('serial_metadata.reason') }}<textarea name="reason" maxlength="1000" required></textarea></label>
        <button type="submit">{{ __('serial_metadata.save') }}</button>
    </form>
    @endif

    <table>
        <thead>
            <tr>
                @if($canEditSerialMetadata)<th>{{ __('serial_metadata.select_serial') }}</th>@endif
                <th>Serial</th>
                @if(config('inventory.used_goods_enabled'))<th>{{ __('ui.inventory_page.item_condition') }}</th>@endif
                <th>{{ __('ui.inventory_page.status') }}</th>
                <th>{{ __('ui.inventory_page.received_date') }}</th>
                @if(config('inventory.used_goods_enabled'))<th>{{ __('ui.inventory_page.manufacturer_warranty') }}</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse($serials as $serial)
                <tr>
                    @if($canEditSerialMetadata)
                        <td data-label="{{ __('serial_metadata.select_serial') }}">
                            @if($serial->status === 'sold' && $serial->received_at)<input style="width:auto" form="serial-metadata-bulk" type="checkbox" name="serial_ids[]" value="{{ $serial->id }}" aria-label="{{ __('serial_metadata.select_serial') }} {{ $serial->serial }}">@else - @endif
                        </td>
                    @endif
                    <td data-label="Serial"><a href="{{ route('inventory.serial.show', $serial) }}">{{ $serial->serial }}</a></td>
                    @if(config('inventory.used_goods_enabled'))
                        <td data-label="{{ __('ui.inventory_page.item_condition') }}">
                            {{ $serial->condition === 'used' ? __('ui.products.conditions.used') : __('ui.products.conditions.new') }}
                        </td>
                    @endif
                    <td data-label="{{ __('ui.inventory_page.status') }}">{{ $serialStatuses[$serial->status] ?? $serial->status }}</td>
                    <td data-label="{{ __('ui.inventory_page.received_date') }}">{{ $serial->received_at?->format('d/m/Y') }}</td>
                    @if(config('inventory.used_goods_enabled'))
                        <td data-label="{{ __('ui.inventory_page.manufacturer_warranty') }}">
                            {{ trim(($serial->manufacturer_warranty_provider ?: '') . ' ' . ($serial->manufacturer_warranty_until?->format('d/m/Y') ?: '')) ?: '-' }}
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ (config('inventory.used_goods_enabled') ? 5 : 3) + ($canEditSerialMetadata ? 1 : 0) }}">{{ __('ui.inventory_page.no_serials') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $serials->links() }}
</section>
@endsection
