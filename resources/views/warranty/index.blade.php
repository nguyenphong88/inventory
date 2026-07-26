@extends('layouts.app')
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-catalog-v2.css') }}?v={{ filemtime(public_path('css/graphite-catalog-v2.css')) }}">@endpush
@section('title', __('ui.warranty_lookup.title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
<div class="graphite-module graphite-operations-v2 graphite-warranty-lookup">
<h1>{{ __('ui.warranty_lookup.title') }}</h1>

<form class="panel filters" id="warranty-lookup-form" method="GET">
    <label>{{ __('ui.warranty_lookup.serial') }}
        <span class="mobile-code-input-row">
            <input id="warranty-lookup-serial" name="serial" value="{{ request('serial') }}" placeholder="{{ __('ui.warranty_lookup.serial_placeholder') }}" required autofocus>
            <button type="button" class="mobile-code-scan-trigger" id="warranty-lookup-camera" aria-label="Quét QR hoặc barcode chứa serial" title="Quét QR / barcode"></button>
        </span>
    </label>
    <button class="primary" type="submit">{{ __('ui.actions.lookup') }}</button>
    <a class="button" href="{{ route('warranty.index') }}">{{ __('ui.actions.clear_filter') }}</a>
</form>

@if($searched)
    <section class="panel">
        @forelse($results as $serial)
            @php
                $sale = $serial->saleItem?->document;
                $months = $serial->saleItem?->warranty?->months ?? 0;
                $expires = $serial->sold_at && $months > 0 ? $serial->sold_at->copy()->addMonths($months) : null;
                $active = $expires?->isFuture() ?? false;
                $contract = $warranties->get($serial->id);
                $sold = $contract?->saleStatus === \App\Services\SerialWarrantyLookup::SOLD;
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
                    <p>{{ __('ui.warranty_lookup.category') }}: <strong>{{ $serial->product?->category?->display_name ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.condition') }}: <strong>{{ $serial->condition === 'used' ? __('ui.conditions.used') : __('ui.conditions.new') }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.sale_status') }}: <strong class="{{ $sold ? 'positive' : '' }}">{{ $sold ? __('ui.warranty_lookup.sold') : __('ui.warranty_lookup.unsold') }}</strong></p>
                    @if($sold)
                    <p>{{ __('ui.warranty_lookup.sale_document') }}: <strong>{{ $sale?->code ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.original_buyer') }}: <strong>{{ $sale?->partner?->name ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.phone') }}: <strong>{{ $sale?->partner?->phone ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.purchase_date') }}: <strong>{{ $serial->sold_at?->format('d/m/Y') ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.store_warranty') }}: <strong>{{ $serial->saleItem?->warranty?->name ?: __('ui.warranty_lookup.no_warranty') }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.expires_at') }}: <strong>{{ $expires?->format('d/m/Y') ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.status') }}: <strong class="{{ $expires ? ($active ? 'positive' : 'negative') : '' }}">{{ !$expires ? __('ui.warranty_lookup.warranty_none') : ($active ? __('ui.warranty_lookup.active') : __('ui.warranty_lookup.expired')) }}</strong></p>
                    @endif
                    <p class="full">{{ __('ui.warranty_lookup.supplier') }}: <strong>{{ $contract?->supplierName ?: __('ui.warranty_lookup.supplier_none') }}</strong></p>
                    <p class="full">{{ __('ui.warranty_lookup.purchase_warranty') }}: <strong>{{ $periodText($contract?->purchase, true) }}</strong></p>
                    <p class="full">{{ __('ui.warranty_lookup.provider_warranty') }}: <strong>{{ $periodText($contract?->manufacturer) }}@if($contract?->manufacturer?->provider) · {{ __('ui.warranty_lookup.provider', ['provider' => $contract->manufacturer->provider]) }}@endif</strong></p>
                </div>
            </article>
        @empty
            <p>{{ __('ui.warranty_lookup.empty') }}</p>
        @endforelse
    </section>
@endif
</div>
@endsection

@push('scripts')
<script>
window.InventoryMobileCodeScanner?.attach({
    trigger: document.getElementById('warranty-lookup-camera'),
    input: document.getElementById('warranty-lookup-serial'),
    title: 'Quét serial bảo hành',
    onScan: value => {
        const input = document.getElementById('warranty-lookup-serial');
        input.value = value;
        input.form.requestSubmit();
        return {accepted: true, status: 'success', message: `Đang tra cứu serial ${value}…`, keepOpen: false};
    },
});
</script>
@endpush
