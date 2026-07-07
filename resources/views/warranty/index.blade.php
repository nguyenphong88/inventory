@extends('layouts.app')
@section('title', __('ui.warranty_lookup.title'))
@section('content')
<h1>{{ __('ui.warranty_lookup.title') }}</h1>

<form class="panel filters" method="GET">
    <label>{{ __('ui.warranty_lookup.serial') }}
        <input name="serial" value="{{ request('serial') }}" placeholder="{{ __('ui.warranty_lookup.serial_placeholder') }}" required autofocus>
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
            @endphp
            <article class="lookup-card">
                <h2>{{ $serial->product?->name ?: __('ui.warranty_lookup.missing_product') }}</h2>
                <div class="form-grid">
                    <p>{{ __('ui.warranty_lookup.serial') }}: <strong>{{ $serial->serial }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.category') }}: <strong>{{ $serial->product?->category?->display_name ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.condition') }}: <strong>{{ $serial->condition === 'used' ? __('ui.conditions.used') : __('ui.conditions.new') }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.sale_document') }}: <strong>{{ $sale?->code ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.original_buyer') }}: <strong>{{ $sale?->partner?->name ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.phone') }}: <strong>{{ $sale?->partner?->phone ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.purchase_date') }}: <strong>{{ $serial->sold_at?->format('d/m/Y') ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.store_warranty') }}: <strong>{{ $serial->saleItem?->warranty?->name ?: __('ui.warranty_lookup.no_warranty') }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.expires_at') }}: <strong>{{ $expires?->format('d/m/Y') ?: '-' }}</strong></p>
                    <p>{{ __('ui.warranty_lookup.status') }}: <strong class="{{ $active ? 'positive' : 'negative' }}">{{ $active ? __('ui.warranty_lookup.active') : __('ui.warranty_lookup.expired') }}</strong></p>
                    <p class="full">{{ __('ui.warranty_lookup.provider_warranty') }}: <strong>{{ $serial->manufacturer_warranty_provider ?: '-' }} {{ $serial->manufacturer_warranty_until?->format('d/m/Y') }}</strong></p>
                </div>
            </article>
        @empty
            <p>{{ __('ui.warranty_lookup.empty') }}</p>
        @endforelse
    </section>
@endif
@endsection
