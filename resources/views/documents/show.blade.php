@extends('layouts.app')

@section('title', $document->code)
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush

@section('content')
@php
    $currentUser = auth()->user();
    $warehouseOnlyView = (bool) ($warehouseOnlyView ?? false);
    $money = fn ($amount) => number_format((float) $amount, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix'));
    $title = match ($type) {
        'purchase' => __('ui.documents.view_title_purchase'),
        'quotation' => __('ui.documents.view_title_quotation'),
        default => __('ui.documents.view_title_sale'),
    };
    $paymentMethodLabel = $document->payment_method === 'debt' ? __('ui.documents.debt_payment') : __('ui.documents.paid_payment');
    $paymentStatus = $document->paymentStatusKey();
    $paymentChannelLabel = $document->payment_channel === 'bank' ? __('ui.documents.bank') : __('ui.documents.cash');
    $shippingStageLabels = [
        'incoming' => __('ui.documents.shipping_stage_incoming'),
        'outgoing' => __('ui.documents.shipping_stage_outgoing'),
        'purchase_inbound' => __('ui.documents.shipping_stage_purchase_inbound'),
    ];
    $shippingStatusLabels = [
        'pending' => __('ui.documents.shipping_status_pending'),
        'shipping' => __('ui.documents.shipping_status_shipping'),
        'received' => __('ui.documents.shipping_status_received'),
        'cancelled' => __('ui.documents.shipping_status_cancelled'),
        'lost' => __('ui.documents.shipping_status_lost'),
    ];
    $postedReturns = $document->inventoryReturns->where('status', \App\Models\InventoryReturn::STATUS_POSTED);
    $returnItems = $postedReturns->flatMap->items->filter(fn ($item) => $type === 'purchase' || $item->commercial_confirmed_at !== null);
    $returnedQuantityByItem = $returnItems->groupBy('original_document_item_id')
        ->map(fn ($items) => (int) $items->sum('quantity'));
    $returnedSerialIds = $returnItems->pluck('serial_number_id')->filter()->map(fn ($id) => (int) $id)->all();
    $hasRemainingReturnable = $type !== 'quotation' && $document->items->contains(function ($item) use ($type, $returnedQuantityByItem, $returnedSerialIds) {
        $serials = $type === 'purchase' ? $item->sourceSerials : $item->soldSerials;
        if ($serials->isNotEmpty()) {
            $eligibleStatus = $type === 'purchase' ? 'available' : 'sold';
            return $serials->contains(fn ($serial) => $serial->status === $eligibleStatus && ! in_array((int) $serial->id, $returnedSerialIds, true));
        }
        return (int) $item->quantity > (int) ($returnedQuantityByItem[$item->id] ?? 0);
    });
    $postedReturnCount = $postedReturns->count();
    $returnStatusLabel = $hasRemainingReturnable
        ? __('ui.inventory_returns.origin_partially_returned')
        : __('ui.inventory_returns.origin_fully_returned');
    $commercialSaleStatus = $type === 'sale'
        ? match ($document->commercialSaleStatus()) {
            'returned_full' => __('ui.documents.commercial_status_returned_full'),
            'returned_partial' => __('ui.documents.commercial_status_returned_partial'),
            default => __('ui.documents.commercial_status_sold'),
        }
        : null;
    $warehouseSale = $type === 'sale' && $document->fulfillment_mode === 'warehouse';
    $warehouseProfile = !$currentUser?->isAdmin() && $currentUser?->permissionRole() === 'warehouse';
    $businessEditable = !$warehouseProfile && ($currentUser?->canDo($type, 'edit') ?? false);
    $businessDeletable = !$warehouseProfile && ($currentUser?->canDo($type, 'delete') ?? false);
    $warehouseEditable = !$warehouseSale || in_array($document->fulfillment_status, ['pending', 'returned'], true);
    $customerReady = !$warehouseSale || $document->fulfillment_status === 'fulfilled';
    $canWarehouseOperate = $warehouseSale
        && ($currentUser?->canDo('warehouse', 'manage') ?? false)
        && in_array($document->fulfillment_status, ['pending', 'picking', 'ready'], true);
@endphp

<x-v2.page :title="$title . ' ' . $document->code">
    <x-slot:actions>
    @unless($warehouseOnlyView)
    <div class="row-actions">
        @if(($businessEditable && $warehouseEditable) || $canWarehouseOperate)
            <a class="button primary" href="{{ route('documents.edit', [$type, $document]) }}">
                {{ $canWarehouseOperate
                    ? ($document->fulfillment_status === 'ready'
                        ? __('ui.warehouse_fulfillment.complete')
                        : __('ui.warehouse_fulfillment.update_serials'))
                    : __('ui.actions.edit') }}
            </a>
        @endif
        @if($type === 'purchase' && $currentUser?->canDo('inventory', 'edit'))
            <a class="button" href="{{ route('inventory.serial.metadata.index', ['purchase_id' => $document->id]) }}">{{ __('serial_metadata.open_purchase_metadata') }}</a>
        @endif
        @if($type === 'purchase' && $currentUser?->canDo('purchase', 'create') && $hasRemainingReturnable)
            <a class="button" href="{{ route('inventory-returns.create', ['supplier', $document]) }}">{{ __('ui.inventory_returns.start_supplier') }}</a>
        @elseif($type === 'sale' && $currentUser?->canDo('sale', 'create') && $hasRemainingReturnable)
            <a class="button" href="{{ route('inventory-returns.create', ['customer', $document]) }}">{{ __('ui.inventory_returns.start_customer') }}</a>
        @endif
        @if($type !== 'quotation' && $postedReturnCount > 0 && $currentUser?->canDo($type, 'view'))
            <a class="button" href="{{ route('inventory-returns.index', ['type' => $type === 'purchase' ? 'supplier' : 'customer', 'q' => $document->code]) }}">{{ __('ui.inventory_returns.view_returns') }}</a>
        @endif
        @if($currentUser?->canDo($type, 'print') && $customerReady)
            <a class="button" target="_blank" href="{{ route('documents.print', [$type, $document]) }}">{{ __('ui.documents.print') }}</a>
            <a class="button" target="_blank" href="{{ route('documents.pdf', [$type, $document]) }}">PDF</a>
        @endif
        @if($type !== 'quotation' && $paymentStatus !== 'paid' && $businessEditable && $customerReady)
            <form method="POST" action="{{ route('documents.payment', [$type, $document]) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="payment_status" value="paid">
                <button type="submit" class="primary">{{ __('ui.documents.confirm_paid') }}</button>
            </form>
        @endif
        @if($businessDeletable && $warehouseEditable && (int) ($document->inventory_returns_count ?? 0) === 0)
            <form method="POST" action="{{ route('documents.destroy', [$type, $document]) }}" onsubmit="return confirm(@js(__('ui.documents.delete_confirm_full')))">
                @csrf
                @method('DELETE')
                <button type="submit" class="danger-button">{{ __('ui.actions.delete') }}</button>
            </form>
        @endif
    </div>
    @endunless
    </x-slot:actions>

<x-v2.panel>
<div class="form-grid">
    <div><strong>{{ __('ui.documents.partner') }}:</strong> {{ $document->partner->name }}</div>
    <div><strong>{{ __('ui.documents.date') }}:</strong> {{ $document->document_date->format('d/m/Y') }}</div>
    @if($warehouseOnlyView)
        <div><strong>{{ __('ui.documents.warehouse') }}:</strong> {{ $document->warehouse?->name ?: '-' }}</div>
        <div class="full"><small>{{ __('ui.warehouse_fulfillment.warehouse_only_notice') }}</small></div>
    @else
    @if($type === 'quotation')
        <div><strong>{{ __('ui.documents.validity') }}:</strong> {{ $document->valid_until?->format('d/m/Y') }}</div>
        <div><strong>{{ __('ui.documents.valid_status') }}:</strong> {{ $document->valid_until?->isPast() ? __('ui.documents.expired') : __('ui.documents.valid') }}</div>
    @else
        <div>
            <strong>{{ __('ui.documents.payment_method') }}:</strong> {{ $paymentMethodLabel }}
            @if($document->payment_method === 'paid' && $document->payment_channel)
                - {{ $paymentChannelLabel }}
            @endif
        </div>
        <div>
            <strong>{{ __('ui.documents.payment_status') }}:</strong>
            {{ $paymentStatus === 'paid'
                ? __('ui.documents.paid')
                : ($paymentStatus === 'overdue'
                    ? __('ui.documents.overdue')
                    : __('ui.documents.remaining_debt', ['amount' => $money(max(0, $document->grand_total - $document->paid_amount))])) }}
        </div>
        @if(config('inventory.accounting_enabled'))
            <div><strong>{{ __('ui.documents.paid_amount') }}:</strong> {{ $money($document->paid_amount) }}</div>
        @endif
        @if($commercialSaleStatus)
            <div><strong>{{ __('ui.documents.commercial_status') }}:</strong> {{ $commercialSaleStatus }}</div>
        @endif
    @endif
    <div class="full"><strong>{{ __('ui.documents.note') }}:</strong> {{ $document->note ?: '-' }}</div>
    @if($type !== 'quotation' && $postedReturnCount > 0)
        <div class="full">
            <strong>{{ __('ui.inventory_returns.return_status') }}:</strong>
            <span class="status {{ $hasRemainingReturnable ? 'unpaid' : 'paid' }}">{{ $returnStatusLabel }}</span>
        </div>
    @endif
    @endif
</div>
</x-v2.panel>

@unless($warehouseOnlyView)
@if($type !== 'quotation' && $document->inventoryReturns->isNotEmpty())
<x-v2.panel class="mobile-table">
    <div class="section-heading">
        <h2>{{ __('ui.inventory_returns.history_heading') }}</h2>
        <span>{{ __('ui.inventory_returns.records_count', ['count' => $document->inventoryReturns->count()]) }}</span>
    </div>
    <table>
        <thead><tr>
            <th>{{ __('ui.documents.code') }}</th>
            <th>{{ __('ui.inventory_returns.return_date') }}</th>
            <th>{{ __('ui.inventory_returns.quantity') }}</th>
            <th>{{ __('ui.inventory_returns.status') }}</th>
            <th>{{ __('ui.actions.actions') }}</th>
        </tr></thead>
        <tbody>
        @foreach($document->inventoryReturns as $inventoryReturn)
            <tr>
                <td data-label="{{ __('ui.documents.code') }}"><strong>{{ $inventoryReturn->code }}</strong></td>
                <td data-label="{{ __('ui.inventory_returns.return_date') }}">{{ $inventoryReturn->return_date?->format('d/m/Y') ?: '-' }}</td>
                <td data-label="{{ __('ui.inventory_returns.quantity') }}">{{ $inventoryReturn->items->sum('quantity') }}</td>
                <td data-label="{{ __('ui.inventory_returns.status') }}"><span class="status {{ $inventoryReturn->isPosted() ? 'paid' : ($inventoryReturn->isVoided() ? 'overdue' : 'unpaid') }}">{{ __('ui.inventory_returns.status_'.$inventoryReturn->status) }}</span></td>
                <td data-label="{{ __('ui.actions.actions') }}"><a class="button" href="{{ route('inventory-returns.show', $inventoryReturn) }}">{{ __('ui.actions.view') }}</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</x-v2.panel>
@endif

<x-v2.panel class="mobile-table">
    <table>
        <thead>
            <tr>
                <th>{{ __('ui.documents.product') }}</th>
                @if($type !== 'quotation')<th>{{ __('ui.documents.serial') }}</th>@endif
                <th>{{ __('ui.documents.warranty') }}</th>
                <th>{{ __('ui.documents.condition') }}</th>
                <th>{{ __('ui.documents.quantity') }}</th>
                <th>{{ __('ui.documents.unit_price_net') }}</th>
                @if(config('inventory.vat_enabled'))<th>{{ __('ui.documents.vat') }}</th>@endif
                <th>{{ __('ui.documents.line_total_net') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($document->items as $item)
                <tr>
                    <td data-label="{{ __('ui.documents.product') }}">
                        <strong>{{ $item->product->name }}</strong>
                        <small>{{ $item->product->category?->display_name ?: __('ui.documents.uncategorized') }}</small>
                        @php
                            $returnedForItem = (int) ($returnedQuantityByItem[$item->id] ?? 0);
                        @endphp
                        @if($returnedForItem > 0)
                            <small class="status paid">{{ __('ui.inventory_returns.line_returned_quantity', ['count' => $returnedForItem]) }}</small>
                        @endif
                    </td>
                    @if($type !== 'quotation')
                        <td data-label="{{ __('ui.documents.serial') }}">
                            @foreach(($type === 'purchase' ? $item->sourceSerials : $item->soldSerials) as $serial)
                                <span @class(['status paid' => in_array((int) $serial->id, $returnedSerialIds, true)])>{{ $serial->serial }}@if(in_array((int) $serial->id, $returnedSerialIds, true)) · {{ __('ui.inventory_returns.serial_returned') }}@endif</span>@if(! $loop->last), @endif
                            @endforeach
                        </td>
                    @endif
                    <td data-label="{{ __('ui.documents.warranty') }}">{{ $item->warranty?->name ?: '-' }}</td>
                    <td data-label="{{ __('ui.documents.condition') }}">{{ $item->condition === 'used' ? __('ui.documents.used') : __('ui.documents.new') }}</td>
                    <td data-label="{{ __('ui.documents.quantity') }}">{{ $item->quantity }}</td>
                    <td data-label="{{ __('ui.documents.unit_price_net') }}">{{ $money($item->net_unit_price) }}</td>
                    @if(config('inventory.vat_enabled'))
                        <td data-label="{{ __('ui.documents.vat') }}">{{ $item->vat_rate > 0 ? (($item->vat_name ?: 'VAT') . ' ' . $item->vat_rate . '%') : '-' }}</td>
                    @endif
                    <td data-label="{{ __('ui.documents.line_total_net') }}">{{ $money($item->net_unit_price * $item->quantity) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="total-line">
        {{ __('ui.documents.subtotal') }}: <strong>{{ $money($document->subtotal) }}</strong>
        - {{ __('ui.documents.tax_total') }}: <strong>{{ $money($document->tax_total) }}</strong>
        - {{ __('ui.documents.grand_total') }}: <strong>{{ $money($document->grand_total) }}</strong>
    </div>
</x-v2.panel>

@if(config('inventory.shipping_enabled') && $document->shipments->isNotEmpty())
    <x-v2.panel class="mobile-table">
        <h2>{{ __('ui.documents.shipping') }}</h2>
        <table>
            <thead>
                <tr>
                    <th>{{ __('ui.documents.shipping_stage') }}</th>
                    <th>{{ __('ui.documents.shipping_method') }}</th>
                    <th>{{ __('ui.documents.tracking_code') }}</th>
                    <th>{{ __('ui.documents.shipping_contact') }}</th>
                    <th>{{ __('ui.documents.store_shipping_cost') }}</th>
                    <th>{{ __('ui.documents.shipping_charge') }}</th>
                    <th>{{ __('ui.documents.shipping_status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($document->shipments as $shipment)
                    <tr>
                        <td data-label="{{ __('ui.documents.shipping_stage') }}">{{ $shippingStageLabels[$shipment->stage] ?? $shipment->stage }}</td>
                        <td data-label="{{ __('ui.documents.shipping_method') }}">{{ $shipment->method_name }}</td>
                        <td data-label="{{ __('ui.documents.tracking_code') }}">{{ $shipment->tracking_code ?: '-' }}</td>
                        <td data-label="{{ __('ui.documents.shipping_contact') }}">{{ trim(($shipment->contact_name ?: '') . ' ' . $shipment->contact_phone) ?: '-' }}</td>
                        <td data-label="{{ __('ui.documents.store_shipping_cost') }}">{{ $money($shipment->cost) }}</td>
                        <td data-label="{{ __('ui.documents.shipping_charge') }}">{{ $money($shipment->charge_amount) }}</td>
                        <td data-label="{{ __('ui.documents.shipping_status') }}">{{ $shippingStatusLabels[$shipment->status] ?? $shipment->status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-v2.panel>
@endif
@endunless
</x-v2.page>
@endsection
