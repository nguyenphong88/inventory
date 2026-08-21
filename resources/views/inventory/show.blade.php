@extends('layouts.app')

@section('title', __('ui.inventory_page.detail_title', ['name' => $product->name]))

@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ @filemtime(public_path('css/graphite-operations-v2.css')) ?: config('inventory.version') }}">
<link rel="stylesheet" href="{{ asset('css/inventory-v2.css') }}?v={{ @filemtime(public_path('css/inventory-v2.css')) ?: config('inventory.version') }}">
@endpush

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
        'quarantine' => __('ui.inventory_page.zone_quarantine'),
        'defective' => __('ui.inventory_page.zone_defective'),
    ];
@endphp

<div class="graphite-module graphite-inventory graphite-detail-page">
<div class="topbar">
    <div class="graphite-title-product">
        <x-product-thumbnail :product="$product" :size="54" loading="eager" />
        <div><h1>{{ $product->name }}</h1><small>{{ $product->sku }}</small></div>
    </div>
    <a class="button" href="{{ route('inventory.index', ['warehouse_id' => $warehouseId]) }}">{{ __('ui.common.back') }}</a>
</div>

@if(config('inventory.warehouses_enabled'))
    <x-v2.filter-bar class="inventory-filter-bar inventory-detail-filter inventory-detail-filter--auto">
        <label>{{ __('ui.inventory_page.warehouse') }}
            <select name="warehouse_id" onchange="this.form.submit()">
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected($warehouseId === $warehouse->id)>{{ $warehouse->name }}</option>
                @endforeach
            </select>
        </label>
    </x-v2.filter-bar>
@endif

<div class="metrics">
    <div><span>SKU</span><strong>{{ $product->sku }}</strong></div>
    <div><span>{{ __('ui.inventory_page.unit') }}</span><strong>{{ $product->unit?->name ?: __('ui.common.unassigned') }}</strong></div>
    <div><span>{{ __('ui.inventory_page.stock_quantity') }}</span><strong>{{ $warehouseStock }}</strong></div>
    <div><span>{{ __('ui.inventory_page.serial_available') }}</span><strong>{{ $warehouseSerialCount }}</strong></div>
</div>

<section class="panel mobile-table">
    <h2>{{ __('ui.inventory_page.movement_history') }}</h2>
    <x-v2.filter-bar class="inventory-filter-bar inventory-detail-filter">
        <input type="hidden" name="warehouse_id" value="{{ $warehouseId }}">
        <label>{{ __('ui.reports.from_date') }}
            <x-date-control name="from" value="{{ old('from', request('from')) }}" aria-label="{{ __('ui.reports.from_date') }}" />
            @error('from')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label>{{ __('ui.reports.to_date') }}
            <x-date-control name="to" value="{{ old('to', request('to')) }}" aria-label="{{ __('ui.reports.to_date') }}" />
            @error('to')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label>{{ __('ui.inventory_page.movement_type') }}
            <select name="type">
                <option value="">{{ __('ui.common.all') }}</option>
                @foreach($movementTypes as $value => $name)
                    <option value="{{ $value }}" @selected(request('type') === $value)>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <x-slot:actions>
            <button type="submit" class="primary">{{ __('ui.actions.filter') }}</button>
            <a class="button" href="{{ route('inventory.show', [$product, 'warehouse_id' => $warehouseId]) }}">{{ __('ui.actions.clear_filter') }}</a>
        </x-slot:actions>
    </x-v2.filter-bar>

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
                    <td data-label="{{ __('ui.inventory_page.quantity_delta') }}" class="inventory-number {{ $movement->quantity_delta < 0 ? 'negative' : 'positive' }}">
                        {{ $movement->quantity_delta > 0 ? '+' : '' }}{{ $movement->quantity_delta }}
                    </td>
                    <td data-label="{{ __('ui.inventory_page.unit_cost') }}" class="inventory-number">{{ number_format($movement->unit_cost, 0, ',', '.') }}{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</td>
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
    <x-v2.filter-bar class="inventory-filter-bar inventory-detail-filter">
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
        <x-slot:actions>
            <button type="submit" class="primary">{{ __('ui.actions.filter') }}</button>
            <a class="button" href="{{ route('inventory.show', [$product, 'warehouse_id' => $warehouseId]) }}">{{ __('ui.actions.clear_filter') }}</a>
        </x-slot:actions>
    </x-v2.filter-bar>

    <table>
        <thead>
            <tr>
                <th>Serial</th>
                @if(config('inventory.used_goods_enabled'))<th>{{ __('ui.inventory_page.item_condition') }}</th>@endif
                <th>{{ __('ui.inventory_page.status') }}</th>
                <th>{{ __('ui.inventory_page.zone') }}</th>
                <th>{{ __('ui.inventory_page.received_date') }}</th>
                @if(config('inventory.used_goods_enabled'))<th>{{ __('ui.inventory_page.manufacturer_warranty') }}</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse($serials as $serial)
                <tr>
                    <td data-label="Serial"><a href="{{ route('inventory.serial.show', $serial) }}">{{ $serial->serial }}</a></td>
                    @if(config('inventory.used_goods_enabled'))
                        <td data-label="{{ __('ui.inventory_page.item_condition') }}">
                            {{ $serial->condition === 'used' ? __('ui.products.conditions.used') : __('ui.products.conditions.new') }}
                        </td>
                    @endif
                    <td data-label="{{ __('ui.inventory_page.status') }}">{{ $serialStatuses[$serial->status] ?? $serial->status }}</td>
                    <td data-label="{{ __('ui.inventory_page.zone') }}">
                        @if($serial->inventoryZone?->code === 'defective')
                            <span class="status overdue">{{ $serial->inventoryZone->name }} · {{ __('ui.inventory_page.not_saleable') }}</span>
                        @elseif($serial->inventoryZone?->code === 'quarantine')
                            <span class="status unpaid">{{ $serial->inventoryZone->name }} · {{ __('ui.inventory_page.awaiting_inspection') }}</span>
                        @else
                            {{ $serial->inventoryZone?->name ?: ($serial->status === 'available' ? __('ui.inventory_page.saleable_zone') : '-') }}
                        @endif
                    </td>
                    <td data-label="{{ __('ui.inventory_page.received_date') }}">{{ $serial->received_at?->format('d/m/Y') }}</td>
                    @if(config('inventory.used_goods_enabled'))
                        <td data-label="{{ __('ui.inventory_page.manufacturer_warranty') }}">
                            {{ trim(($serial->manufacturer_warranty_provider ?: '') . ' ' . ($serial->manufacturer_warranty_until?->format('d/m/Y') ?: '')) ?: '-' }}
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ config('inventory.used_goods_enabled') ? 6 : 4 }}">{{ __('ui.inventory_page.no_serials') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $serials->links() }}
</section>
</div>
@endsection
