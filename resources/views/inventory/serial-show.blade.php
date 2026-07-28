@extends('layouts.app')

@section('title', __('ui.inventory_page.serial_detail_title', ['serial' => $serialNumber->serial]))

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory-v2.css') }}?v={{ @filemtime(public_path('css/inventory-v2.css')) ?: config('inventory.version') }}">
@endpush

@section('content')
@php
    $serialStatuses = [
        'available' => __('ui.inventory_page.serial_status_available'),
        'sold' => __('ui.inventory_page.serial_status_sold'),
        'in_use' => __('ui.inventory_page.serial_status_in_use'),
        'reserved' => __('ui.inventory_page.serial_status_reserved'),
        'returned_supplier' => __('ui.inventory_page.serial_status_returned_supplier'),
        'quarantine' => __('ui.inventory_page.serial_status_quarantine'),
        'void' => __('ui.inventory_page.serial_status_void'),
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
        'supplier_return' => __('ui.inventory_page.movement_supplier_return'),
        'supplier_return_void' => __('ui.inventory_page.movement_supplier_return_void'),
        'customer_return' => __('ui.inventory_page.movement_customer_return'),
        'customer_return_void' => __('ui.inventory_page.movement_customer_return_void'),
    ];
    $serialIn = ($serialNumber->received_at ? 1 : 0) + (int) $serialReturnMovements->where('quantity_delta', '>', 0)->sum('quantity_delta');
    $serialOut = ($serialNumber->saleItem ? 1 : 0) + abs((int) $serialReturnMovements->where('quantity_delta', '<', 0)->sum('quantity_delta'));
    $serialBalance = $serialIn - $serialOut;
@endphp

<div class="graphite-module graphite-inventory graphite-serial-page">
<div class="topbar">
    <div class="graphite-title-product">
        <x-product-thumbnail :product="$serialNumber->product" :size="54" loading="eager" />
        <div><h1>{{ __('ui.inventory_page.serial_detail_heading') }} {{ $serialNumber->serial }}</h1><small>{{ $serialNumber->product?->name ?: '-' }}</small></div>
    </div>
    <div class="actions">
        <a class="button" href="{{ route('inventory.show', [$serialNumber->product, 'warehouse_id' => $serialNumber->warehouse_id]) }}">{{ __('ui.inventory_page.view_product_inventory') }}</a>
        <a class="button" href="{{ route('inventory.index', ['warehouse_id' => $serialNumber->warehouse_id]) }}">{{ __('ui.common.back') }}</a>
    </div>
</div>

<div class="metrics serial-ledger-summary" aria-label="Tổng hợp nhập xuất tồn serial">
    <div><span>Nhập</span><strong class="positive">+{{ $serialIn }}</strong></div>
    <div><span>Xuất</span><strong class="{{ $serialOut ? 'negative' : '' }}">{{ $serialOut ? '-'.$serialOut : '0' }}</strong></div>
    <div><span>Tồn</span><strong>{{ $serialBalance }}</strong></div>
</div>

<section class="panel serial-context-panel">
    <div class="inventory-section-head">
        <div>
            <h2>{{ __('ui.inventory_page.serial_detail_heading') }}</h2>
            <small>{{ $serialNumber->product?->name ?: '-' }}</small>
        </div>
        <strong class="serial-context-code">{{ $serialNumber->serial }}</strong>
    </div>
    <dl class="serial-context-grid">
        <div><dt>{{ __('ui.inventory_page.product') }}</dt><dd>{{ $serialNumber->product?->name ?: '-' }}</dd></div>
        <div><dt>SKU</dt><dd>{{ $serialNumber->product?->sku ?: '-' }}</dd></div>
        <div><dt>{{ __('ui.inventory_page.category') }}</dt><dd>{{ $serialNumber->product?->category?->display_name ?: __('ui.inventory_page.uncategorized') }}</dd></div>
        <div><dt>{{ __('ui.inventory_page.warehouse') }}</dt><dd>{{ $serialNumber->warehouse?->name ?: '-' }}</dd></div>
        <div><dt>{{ __('ui.inventory_page.status') }}</dt><dd>{{ $serialStatuses[$serialNumber->status] ?? $serialNumber->status }}</dd></div>
        <div><dt>{{ __('ui.inventory_page.item_condition') }}</dt><dd>{{ $serialNumber->condition === 'used' ? __('ui.products.conditions.used') : __('ui.products.conditions.new') }}</dd></div>
        <div><dt>{{ __('ui.inventory_page.received_date') }}</dt><dd>{{ $serialNumber->received_at?->format('d/m/Y H:i') ?: '-' }}</dd></div>
        <div><dt>{{ __('ui.inventory_page.sold_date') }}</dt><dd>{{ $serialNumber->sold_at?->format('d/m/Y H:i') ?: '-' }}</dd></div>
        <div class="serial-context-wide"><dt>{{ __('ui.inventory_page.manufacturer_warranty') }}</dt><dd>{{ trim(($serialNumber->manufacturer_warranty_provider ?: '') . ' ' . ($serialNumber->manufacturer_warranty_until?->format('d/m/Y') ?: '')) ?: '-' }}</dd></div>
        <div class="serial-context-wide">
        <dt>{{ __('ui.inventory_page.purchase_warranty') }}</dt>
        <dd>
            @if($serialWarranty->purchase->status === 'active')
                {{ __('ui.inventory_page.purchase_warranty_active', ['start' => $serialWarranty->purchase->startedAt->format('d/m/Y'), 'end' => $serialWarranty->purchase->endsAt->format('d/m/Y'), 'days' => $serialWarranty->purchase->remainingDays]) }}
            @elseif($serialWarranty->purchase->status === 'expired')
                {{ __('ui.inventory_page.purchase_warranty_expired', ['start' => $serialWarranty->purchase->startedAt->format('d/m/Y'), 'end' => $serialWarranty->purchase->endsAt->format('d/m/Y')]) }}
            @else
                {{ __('ui.inventory_page.purchase_warranty_none') }}
            @endif
        </dd>
        </div>
    </dl>
</section>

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

@if($serialReturnItems->isNotEmpty())
<section class="panel mobile-table">
    <h2>{{ __('ui.inventory_page.return_history') }}</h2>
    <table>
        <thead><tr><th>{{ __('ui.documents.code') }}</th><th>{{ __('ui.inventory_returns.type') }}</th><th>{{ __('ui.inventory_returns.return_date') }}</th><th>{{ __('ui.inventory_returns.disposition') }}</th><th>{{ __('ui.inventory_returns.status') }}</th></tr></thead>
        <tbody>
        @foreach($serialReturnItems->sortByDesc('id') as $returnItem)
            @php
                $inventoryReturn = $returnItem->inventoryReturn;
            @endphp
            <tr>
                <td data-label="{{ __('ui.documents.code') }}"><a href="{{ route('inventory-returns.show', $inventoryReturn) }}">{{ $inventoryReturn->code }}</a></td>
                <td data-label="{{ __('ui.inventory_returns.type') }}">{{ $inventoryReturn->type === \App\Models\InventoryReturn::TYPE_SUPPLIER ? __('ui.inventory_returns.supplier_return') : __('ui.inventory_returns.customer_return') }}</td>
                <td data-label="{{ __('ui.inventory_returns.return_date') }}">{{ $inventoryReturn->return_date?->format('d/m/Y') ?: '-' }}</td>
                <td data-label="{{ __('ui.inventory_returns.disposition') }}">{{ __('ui.inventory_returns.disposition_'.$returnItem->disposition) }}</td>
                <td data-label="{{ __('ui.inventory_returns.status') }}"><span class="status {{ $inventoryReturn->isPosted() ? 'paid' : ($inventoryReturn->isVoided() ? 'overdue' : 'unpaid') }}">{{ __('ui.inventory_returns.status_'.$inventoryReturn->status) }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</section>
@endif

<section class="panel mobile-table">
    <h2>{{ __('ui.inventory_page.product_warehouse_movement_history') }}</h2>
    <table>
        <thead><tr><th>{{ __('ui.inventory_page.date') }}</th><th>{{ __('ui.inventory_page.type') }}</th><th>{{ __('ui.inventory_page.reference') }}</th><th>{{ __('ui.inventory_page.quantity_delta') }}</th><th>{{ __('ui.inventory_page.operator') }}</th></tr></thead>
        <tbody>
            @forelse($movements as $movement)
                <tr>
                    <td data-label="{{ __('ui.inventory_page.date') }}">{{ $movement->created_at?->format('d/m/Y H:i:s') }}</td>
                    <td data-label="{{ __('ui.inventory_page.type') }}">{{ $movementTypes[$movement->type] ?? $movement->type }}</td>
                    <td data-label="{{ __('ui.inventory_page.reference') }}">
                        @if($movement->inventoryReturnItem?->inventoryReturn)
                            <a href="{{ route('inventory-returns.show', $movement->inventoryReturnItem->inventoryReturn) }}">{{ $movement->reference ?: $movement->inventoryReturnItem->inventoryReturn->code }}</a>
                        @else
                            {{ $movement->reference ?: '-' }}
                        @endif
                    </td>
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
                    <td data-label="{{ __('ui.inventory_page.status') }}"><span class="status {{ in_array($case->status, ['returned', 'refunded']) ? 'paid' : (in_array($case->status, ['rejected', 'provider_rejected']) ? 'overdue' : 'unpaid') }}">{{ __('ui.warranty_cases.status_'.$case->status) }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
@endif
</div>
@endsection
