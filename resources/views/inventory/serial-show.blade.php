@extends('layouts.app')

@section('title', __('ui.inventory_page.serial_detail_title', ['serial' => $serialNumber->serial]))

@section('content')
@php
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
    $serialIn = 1;
    $serialOut = $serialNumber->status === 'available' ? 0 : 1;
    $serialBalance = $serialNumber->status === 'available' ? 1 : 0;
@endphp

<div class="topbar">
    <h1>{{ __('ui.inventory_page.serial_detail_heading') }} {{ $serialNumber->serial }}</h1>
    <div class="actions">
        <a class="button" href="{{ route('inventory.show', [$serialNumber->product, 'warehouse_id' => $serialNumber->warehouse_id]) }}">{{ __('ui.inventory_page.view_product_inventory') }}</a>
        <a class="button" href="{{ route('inventory.index', ['warehouse_id' => $serialNumber->warehouse_id]) }}">{{ __('ui.common.back') }}</a>
    </div>
</div>

<div class="metrics">
    <div><span>Nhập</span><strong>+{{ $serialIn }}</strong></div>
    <div><span>Xuất</span><strong>{{ $serialOut ? '-'.$serialOut : '0' }}</strong></div>
    <div><span>Tồn</span><strong>{{ $serialBalance }}</strong></div>
    <div><span>Serial</span><strong>{{ $serialNumber->serial }}</strong></div>
    <div><span>{{ __('ui.inventory_page.product') }}</span><strong>{{ $serialNumber->product?->name ?: '-' }}</strong></div>
    <div><span>SKU</span><strong>{{ $serialNumber->product?->sku ?: '-' }}</strong></div>
    <div><span>{{ __('ui.inventory_page.category') }}</span><strong>{{ $serialNumber->product?->category?->display_name ?: __('ui.inventory_page.uncategorized') }}</strong></div>
    <div><span>{{ __('ui.inventory_page.warehouse') }}</span><strong>{{ $serialNumber->warehouse?->name ?: '-' }}</strong></div>
    <div><span>{{ __('ui.inventory_page.status') }}</span><strong>{{ $serialStatuses[$serialNumber->status] ?? $serialNumber->status }}</strong></div>
    <div><span>{{ __('ui.inventory_page.item_condition') }}</span><strong>{{ $serialNumber->condition === 'used' ? __('ui.products.conditions.used') : __('ui.products.conditions.new') }}</strong></div>
    <div><span>{{ __('ui.inventory_page.received_date') }}</span><strong>{{ $serialNumber->received_at?->format('d/m/Y H:i') ?: '-' }}</strong></div>
    <div><span>{{ __('ui.inventory_page.sold_date') }}</span><strong>{{ $serialNumber->sold_at?->format('d/m/Y H:i') ?: '-' }}</strong></div>
    <div><span>{{ __('ui.inventory_page.manufacturer_warranty') }}</span><strong>{{ trim(($serialNumber->manufacturer_warranty_provider ?: '') . ' ' . ($serialNumber->manufacturer_warranty_until?->format('d/m/Y') ?: '')) ?: '-' }}</strong></div>
    <div class="serial-purchase-warranty">
        <span>{{ __('ui.inventory_page.purchase_warranty') }}</span>
        <strong>
            @if($serialWarranty->purchase->status === 'active')
                {{ __('ui.inventory_page.purchase_warranty_active', ['start' => $serialWarranty->purchase->startedAt->format('d/m/Y'), 'end' => $serialWarranty->purchase->endsAt->format('d/m/Y'), 'days' => $serialWarranty->purchase->remainingDays]) }}
            @elseif($serialWarranty->purchase->status === 'expired')
                {{ __('ui.inventory_page.purchase_warranty_expired', ['start' => $serialWarranty->purchase->startedAt->format('d/m/Y'), 'end' => $serialWarranty->purchase->endsAt->format('d/m/Y')]) }}
            @else
                {{ __('ui.inventory_page.purchase_warranty_none') }}
            @endif
        </strong>
    </div>
</div>

@if($serialNumber->status === 'sold' && $serialNumber->received_at && auth()->user()?->canDo('inventory', 'edit'))
<form class="panel form-grid" method="POST" action="{{ route('inventory.serial.metadata.update', $serialNumber) }}">
    @csrf
    @method('PATCH')
    <h2>{{ __('serial_metadata.single_heading') }}</h2>
    <label>{{ __('serial_metadata.purchase_warranty_months') }}<input type="number" name="purchase_warranty_months" min="1" max="1200" value="{{ old('purchase_warranty_months', $serialNumber->purchase_warranty_months) }}"></label>
    <label>{{ __('serial_metadata.purchase_warranty_started_at') }}<input type="date" name="purchase_warranty_started_at" value="{{ old('purchase_warranty_started_at', $serialNumber->purchase_warranty_started_at?->format('Y-m-d')) }}"></label>
    <label>{{ __('serial_metadata.manufacturer_warranty_provider') }}<input name="manufacturer_warranty_provider" maxlength="255" value="{{ old('manufacturer_warranty_provider', $serialNumber->manufacturer_warranty_provider) }}"></label>
    <label>{{ __('serial_metadata.manufacturer_warranty_until') }}<input type="date" name="manufacturer_warranty_until" value="{{ old('manufacturer_warranty_until', $serialNumber->manufacturer_warranty_until?->format('Y-m-d')) }}"></label>
    <label class="full">{{ __('serial_metadata.notes') }}<textarea name="notes" maxlength="5000">{{ old('notes', $serialNumber->notes) }}</textarea></label>
    <label class="full">{{ __('serial_metadata.reason') }}<textarea name="reason" maxlength="1000" required>{{ old('reason') }}</textarea></label>
    <button type="submit">{{ __('serial_metadata.save') }}</button>
</form>
@endif

<section class="panel">
    <h2>{{ __('serial_metadata.history') }}</h2>
    @php
    $metadataLabels = [
        'purchase_warranty_months' => __('serial_metadata.purchase_warranty_months'),
        'purchase_warranty_started_at' => __('serial_metadata.purchase_warranty_started_at'),
        'manufacturer_warranty_provider' => __('serial_metadata.manufacturer_warranty_provider'),
        'manufacturer_warranty_until' => __('serial_metadata.manufacturer_warranty_until'),
        'notes' => __('serial_metadata.notes'),
    ];
    @endphp
    @forelse($metadataHistory as $entry)
        <article class="document-row">
            <strong>{{ __('serial_metadata.actor_time', ['actor' => $entry->user?->name ?: __('serial_metadata.unknown_actor'), 'time' => $entry->created_at->format('d/m/Y H:i')]) }}</strong>
            <p>{{ $entry->reason }}</p>
            <ul>
                @foreach($metadataLabels as $field => $label)
                    @if(($entry->before[$field] ?? null) !== ($entry->after[$field] ?? null))
                        <li>{{ __('serial_metadata.change', ['field' => $label, 'before' => $entry->before[$field] ?? __('serial_metadata.empty_value'), 'after' => $entry->after[$field] ?? __('serial_metadata.empty_value')]) }}</li>
                    @endif
                @endforeach
            </ul>
        </article>
    @empty
        <p class="muted">{{ __('serial_metadata.history_empty') }}</p>
    @endforelse
</section>

<section class="panel form-grid">
    <div>
        <strong>{{ __('ui.inventory_page.source_document') }}:</strong>
        @if($serialNumber->sourceItem?->document)
            <a href="{{ route('documents.show', [$serialNumber->sourceItem->document->type, $serialNumber->sourceItem->document]) }}">{{ $serialNumber->sourceItem->document->code }}</a>
            · {{ $serialNumber->sourceItem->document->partner?->name ?: '-' }}
        @else
            {{ __('ui.inventory_page.opening_or_manual_source') }}
        @endif
    </div>
    <div>
        <strong>{{ __('ui.inventory_page.sale_document') }}:</strong>
        @if($serialNumber->saleItem?->document)
            <a href="{{ route('documents.show', [$serialNumber->saleItem->document->type, $serialNumber->saleItem->document]) }}">{{ $serialNumber->saleItem->document->code }}</a>
            · {{ $serialNumber->saleItem->document->partner?->name ?: '-' }}
        @else
            -
        @endif
    </div>
</section>

<section class="panel mobile-table">
    <h2>{{ __('ui.inventory_page.product_warehouse_movement_history') }}</h2>
    <table>
        <thead><tr><th>{{ __('ui.inventory_page.date') }}</th><th>{{ __('ui.inventory_page.type') }}</th><th>{{ __('ui.inventory_page.reference') }}</th><th>{{ __('ui.inventory_page.quantity_delta') }}</th><th>{{ __('ui.inventory_page.operator') }}</th></tr></thead>
        <tbody>
            @forelse($movements as $movement)
                <tr>
                    <td data-label="{{ __('ui.inventory_page.date') }}">{{ $movement->created_at?->format('d/m/Y H:i:s') }}</td>
                    <td data-label="{{ __('ui.inventory_page.type') }}">{{ $movementTypes[$movement->type] ?? $movement->type }}</td>
                    <td data-label="{{ __('ui.inventory_page.reference') }}">{{ $movement->reference ?: '-' }}</td>
                    <td data-label="{{ __('ui.inventory_page.quantity_delta') }}" class="{{ $movement->quantity_delta < 0 ? 'negative' : 'positive' }}">{{ $movement->quantity_delta > 0 ? '+' : '' }}{{ $movement->quantity_delta }}</td>
                    <td data-label="{{ __('ui.inventory_page.operator') }}">{{ $movement->user?->name ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">{{ __('ui.inventory_page.no_movements') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</section>

@if($warrantyCases->isNotEmpty())
<section class="panel mobile-table">
    <h2>{{ __('ui.inventory_page.warranty_cases') }}</h2>
    <table>
        <thead><tr><th>{{ __('ui.documents.code') }}</th><th>{{ __('ui.inventory_page.received_date') }}</th><th>{{ __('ui.documents.customer') }}</th><th>{{ __('ui.inventory_page.status') }}</th></tr></thead>
        <tbody>
            @foreach($warrantyCases as $case)
                <tr>
                    <td data-label="{{ __('ui.documents.code') }}"><a href="{{ route('warranty-cases.show', $case) }}">{{ $case->code }}</a></td>
                    <td data-label="{{ __('ui.inventory_page.received_date') }}">{{ $case->received_date?->format('d/m/Y') }}</td>
                    <td data-label="{{ __('ui.documents.customer') }}">{{ $case->customer_name }}</td>
                    <td data-label="{{ __('ui.inventory_page.status') }}">{{ $case->status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
@endif
@endsection
