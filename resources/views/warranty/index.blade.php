@extends('layouts.app')
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-catalog-v2.css') }}?v={{ filemtime(public_path('css/graphite-catalog-v2.css')) }}">@endpush
@section('title', __('ui.warranty_lookup.title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
<x-v2.page class="graphite-warranty-lookup" :title="__('ui.warranty_lookup.title')">

<x-v2.filter-bar id="warranty-lookup-form" method="GET">
    <x-v2.field :label="__('ui.warranty_lookup.serial')" for="warranty-lookup-serial">
        <span class="mobile-code-input-row">
            <input id="warranty-lookup-serial" data-assistant-target="warranty.lookup.serial" name="serial" value="{{ request('serial') }}" placeholder="{{ __('ui.warranty_lookup.serial_placeholder') }}" required autofocus>
            <button type="button" class="mobile-code-scan-trigger" id="warranty-lookup-camera" aria-label="{{ __('ui.warranty_lookup.scan_serial_aria') }}" title="{{ __('ui.screen_copy.scan_qr_barcode') }}"></button>
        </span>
    </x-v2.field>
    <x-slot:actions>
        <button class="primary" type="submit">{{ __('ui.actions.lookup') }}</button>
        <a class="button" href="{{ route('warranty.index') }}">{{ __('ui.actions.clear_filter') }}</a>
    </x-slot:actions>
</x-v2.filter-bar>

@if($searched)
    <x-v2.panel>
        @forelse($results as $serial)
            @php
                $sale = $serial->saleItem?->document;
                $months = $serial->saleItem?->warranty?->months ?? 0;
                $expires = $serial->sold_at && $months > 0 ? $serial->sold_at->copy()->addMonths($months) : null;
                $active = $expires?->isFuture() ?? false;
                $contract = $warranties->get($serial->id);
                $sold = $contract?->saleStatus === \App\Services\SerialWarrantyLookup::SOLD;
                $customerAsset = $contract?->saleStatus === \App\Services\SerialWarrantyLookup::CUSTOMER_ASSET;
                $inventoryStatus = $contract?->inventoryStatus ?: $serial->status;
                $inventoryStatusText = __('ui.warranty_lookup.inventory_status_'.$inventoryStatus);
                $returnDisposition = $contract?->recentCustomerReturnDisposition;
                $zoneText = $contract?->zoneCode
                    ? __('ui.warranty_lookup.inventory_zone_'.$contract->zoneCode)
                    : ($contract?->zoneName ?: __('ui.warranty_lookup.zone_none'));
                if ($contract?->zoneCode && $zoneText === 'ui.warranty_lookup.inventory_zone_'.$contract->zoneCode) $zoneText = $contract?->zoneName ?: __('ui.warranty_lookup.zone_none');
                $periodText = function ($period, bool $showStart = false) {
                    if (!$period || $period->status === \App\Services\SerialWarrantyLookup::NONE) return __('ui.warranty_lookup.warranty_none');
                    if ($period->status === \App\Services\SerialWarrantyLookup::EXPIRED) return __('ui.warranty_lookup.warranty_expired_on', ['end' => $period->endsAt?->format('d/m/Y')]);
                    $key = $showStart && $period->startedAt ? 'warranty_active_period' : 'warranty_active_until';
                    return __('ui.warranty_lookup.'.$key, ['start' => $period->startedAt?->format('d/m/Y'), 'end' => $period->endsAt?->format('d/m/Y'), 'days' => $period->remainingDays]);
                };
            @endphp
            <article class="lookup-card">
                <h2>{{ $serial->product?->name ?: __('ui.warranty_lookup.missing_product') }}</h2>
                <div class="form-grid">
                    <p>{{ __('ui.warranty_lookup.serial') }}: <strong>{{ $serial->serial }}</strong></p>
                    @if($serial->manufacturer_serial)<p>{{ __('ui.warranty_lookup.manufacturer_serial') }}: <strong>{{ $serial->manufacturer_serial }}</strong></p>@endif
                    <p>{{ __('ui.warranty_lookup.category') }}: <strong>{{ $serial->product?->category?->display_name ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.condition') }}: <strong>{{ $serial->condition === 'used' ? __('ui.conditions.used') : __('ui.conditions.new') }}</strong></p>
                    @if($customerAsset)
                        <p>{{ __('ui.warranty_lookup.asset_type') }}: <strong>{{ __('ui.warranty_lookup.customer_owned_asset') }}</strong></p>
                    @else
                        <p>{{ __('ui.warranty_lookup.sale_status') }}: <strong class="{{ $sold ? 'positive' : '' }}">{{ $sold ? __('ui.warranty_lookup.sold') : __('ui.warranty_lookup.unsold') }}</strong></p>
                        <p>{{ __('ui.warranty_lookup.commercial_lifecycle') }}: <strong>{{ $sold && $contract?->hasCustomerReturn ? __('ui.warranty_lookup.sold_returned') : ($sold ? __('ui.warranty_lookup.sold') : __('ui.warranty_lookup.unsold')) }}</strong></p>
                    @endif
                    <p>{{ __('ui.warranty_lookup.inventory_status') }}: <strong>{{ $inventoryStatusText === 'ui.warranty_lookup.inventory_status_'.$inventoryStatus ? $inventoryStatus : $inventoryStatusText }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.inventory_location') }}: <strong>{{ $contract?->warehouseName ?: __('ui.warranty_lookup.warehouse_none') }} · {{ $zoneText }}</strong></p>
                    @if($contract?->recentCustomerReturnCode)
                    <p class="full">{{ __('ui.warranty_lookup.recent_customer_return') }}: <strong>{{ __('ui.warranty_lookup.recent_customer_return_value', ['code' => $contract->recentCustomerReturnCode, 'date' => $contract->recentCustomerReturnDate, 'disposition' => __('ui.warranty_lookup.return_disposition_'.$returnDisposition)]) }}</strong></p>
                    @endif
                    @if($sold)
                    <p>{{ __('ui.warranty_lookup.sale_document') }}: <strong>{{ $sale?->code ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.original_buyer') }}: <strong>{{ $sale?->partner?->name ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.phone') }}: <strong>{{ $sale?->partner?->phone ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.purchase_date') }}: <strong>{{ $serial->sold_at?->format('d/m/Y') ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.store_warranty') }}: <strong>{{ $serial->saleItem?->warranty?->name ?: __('ui.warranty_lookup.no_warranty') }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.expires_at') }}: <strong>{{ $expires?->format('d/m/Y') ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.status') }}: <strong class="{{ $expires ? ($active ? 'positive' : 'negative') : '' }}">{{ !$expires ? __('ui.warranty_lookup.warranty_none') : ($active ? __('ui.warranty_lookup.active') : __('ui.warranty_lookup.expired')) }}</strong></p>
                    @endif
                    @unless($customerAsset)
                    <p class="full">{{ __('ui.warranty_lookup.supplier') }}: <strong>{{ $contract?->supplierName ?: __('ui.warranty_lookup.supplier_none') }}</strong></p>
                    <p class="full">{{ __('ui.warranty_lookup.purchase_warranty') }}: <strong>{{ $periodText($contract?->purchase, true) }}</strong></p>
                    @endunless
                    <p class="full">{{ __('ui.warranty_lookup.provider_warranty') }}: <strong>{{ $periodText($contract?->manufacturer) }}@if($contract?->manufacturer?->provider) · {{ __('ui.warranty_lookup.provider', ['provider' => $contract->manufacturer->provider]) }}@endif</strong></p>
                </div>
            </article>
        @empty
            <p>{{ __('ui.warranty_lookup.empty') }}</p>
        @endforelse
    </x-v2.panel>
@endif
</x-v2.page>
@endsection

@push('scripts')
<script>
window.InventoryMobileCodeScanner?.attach({
    trigger: document.getElementById('warranty-lookup-camera'),
    input: document.getElementById('warranty-lookup-serial'),
    title: @json(__('ui.warranty_lookup.scan_serial')),
    onScan: value => {
        const input = document.getElementById('warranty-lookup-serial');
        input.value = value;
        input.form.requestSubmit();
        return {accepted: true, status: 'success', message: @json(__('ui.warranty_lookup.lookup_in_progress', ['serial' => ':serial'])).replace(':serial', value), keepOpen: false};
    },
});
</script>
@endpush
