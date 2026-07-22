@extends('layouts.app')
@section('title', __('serial_metadata.page_title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
@php($selectedPurchase = $purchases->firstWhere('id', (int) ($filters['purchase_id'] ?? 0)))
<div class="graphite-module graphite-operations-v2 graphite-serial-metadata">
<div class="topbar">
    <h1>{{ __('serial_metadata.page_title') }}</h1>
    <a class="button" href="{{ route('inventory.index') }}">{{ __('ui.common.back') }}</a>
</div>

<form class="panel filters" method="GET">
    <label>{{ __('serial_metadata.search') }}<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('serial_metadata.search_placeholder') }}"></label>
    <label>{{ __('serial_metadata.product_filter') }}
        <select name="product_id">
            <option value="">{{ __('serial_metadata.choose_product') }}</option>
            @foreach($products as $product)<option value="{{ $product->id }}" @selected((int) ($filters['product_id'] ?? 0) === $product->id)>{{ $product->name }}{{ $product->sku ? ' · '.$product->sku : '' }}</option>@endforeach
        </select>
    </label>
    <label>{{ __('serial_metadata.purchase_filter') }}
        <select name="purchase_id">
            <option value="">{{ __('serial_metadata.choose_purchase') }}</option>
            @foreach($purchases as $purchase)<option value="{{ $purchase->id }}" @selected((int) ($filters['purchase_id'] ?? 0) === $purchase->id)>{{ $purchase->code }}{{ $purchase->partner ? ' · '.$purchase->partner->name : '' }}</option>@endforeach
        </select>
    </label>
    <button type="submit">{{ __('ui.actions.filter') }}</button>
</form>

@if($selectedPurchase)
<form id="serial-metadata-bulk" class="panel form-grid" method="POST" action="{{ route('inventory.serial.metadata.bulk-update', $selectedPurchase) }}">
    @csrf @method('PATCH')
    <h2>{{ __('serial_metadata.bulk_heading') }} — {{ $selectedPurchase->code }}</h2>
    <p class="muted full">{{ __('serial_metadata.safety_notice') }}</p>
    @foreach(['purchase_warranty_months', 'purchase_warranty_started_at', 'manufacturer_warranty_provider', 'manufacturer_warranty_until', 'notes'] as $field)
        <div data-metadata-field>
            <label class="setting-check"><input type="checkbox" name="apply_fields[]" value="{{ $field }}" data-toggle-field><span>{{ __('serial_metadata.apply_field', ['field' => __('serial_metadata.'.$field)]) }}</span></label>
            <label data-field-control hidden>{{ __('serial_metadata.'.$field) }}
                @if($field === 'notes')<textarea name="{{ $field }}" maxlength="5000" disabled></textarea>
                @elseif($field === 'purchase_warranty_months')<input type="number" name="{{ $field }}" min="1" max="1200" disabled>
                @elseif(str_ends_with($field, '_at') || str_ends_with($field, '_until'))<input type="date" name="{{ $field }}" disabled>
                @else<input name="{{ $field }}" maxlength="255" disabled>@endif
            </label>
        </div>
    @endforeach
    <label class="full">{{ __('serial_metadata.reason') }}<textarea name="reason" maxlength="1000" required></textarea></label>
    <button type="submit">{{ __('serial_metadata.save') }}</button>
</form>
@else
<div class="alert warning">{{ __('serial_metadata.choose_product_help') }}</div>
@endif

<section class="panel mobile-table" style="margin-bottom:80px">
    <h2>{{ __('serial_metadata.list_heading') }}</h2>
    <table><thead><tr>
        @if($selectedPurchase)<th>{{ __('serial_metadata.select_serial') }}</th>@endif
        <th>Serial</th><th>{{ __('serial_metadata.product') }}</th><th>SKU</th><th>{{ __('serial_metadata.purchase_document') }}</th><th>{{ __('serial_metadata.received_at') }}</th><th>{{ __('serial_metadata.notes') }}</th>
    </tr></thead><tbody>
    @forelse($serials as $serial)<tr>
        @if($selectedPurchase)<td data-label="{{ __('serial_metadata.select_serial') }}"><input style="width:auto" form="serial-metadata-bulk" type="checkbox" name="serial_ids[]" value="{{ $serial->id }}" aria-label="{{ __('serial_metadata.select_serial') }} {{ $serial->serial }}"></td>@endif
        <td data-label="Serial"><a href="{{ route('inventory.serial.show', $serial) }}">{{ $serial->serial }}</a></td>
        <td data-label="{{ __('serial_metadata.product') }}">{{ $serial->product?->name }}</td>
        <td data-label="SKU">{{ $serial->product?->sku ?: '-' }}</td>
        <td data-label="{{ __('serial_metadata.purchase_document') }}">{{ $serial->sourceItem?->document?->code ?: '-' }}</td>
        <td data-label="{{ __('serial_metadata.received_at') }}">{{ $serial->received_at?->format('d/m/Y') }}</td>
        <td data-label="{{ __('serial_metadata.notes') }}">{{ $serial->notes ?: '-' }}</td>
    </tr>@empty<tr><td colspan="{{ $selectedPurchase ? 7 : 6 }}">{{ __('serial_metadata.empty') }}</td></tr>@endforelse
    </tbody></table>
    {{ $serials->links() }}
</section>
<script>
document.querySelectorAll('[data-metadata-field]').forEach(function(group){var toggle=group.querySelector('[data-toggle-field]'),control=group.querySelector('[data-field-control]'),input=control.querySelector('input,textarea');function sync(){control.hidden=!toggle.checked;input.disabled=!toggle.checked;}toggle.addEventListener('change',sync);sync();});
</script>
</div>
@endsection
