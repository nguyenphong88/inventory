@extends('layouts.app')
@section('title', __('serial_metadata.page_title'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">
<style>
.metadata-selection-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}.metadata-context{display:grid;gap:4px}.metadata-context small{color:var(--muted)}.metadata-blocked{color:var(--danger);font-weight:700}.metadata-save-row{display:flex;align-items:center;justify-content:flex-end;gap:12px}.serial-metadata-list{margin-bottom:80px}
@media(max-width:700px){.metadata-save-row,.metadata-save-row button{width:100%}.graphite-serial-metadata .filters>*{width:100%;min-width:0}.metadata-context{max-width:100%;overflow-wrap:anywhere}}
</style>
@endpush
@section('content')
@php
    $selectedPurchase = $purchases->firstWhere('id', (int) ($filters['purchase_id'] ?? 0));
@endphp
<div class="graphite-module graphite-operations-v2 graphite-serial-metadata">
<div class="topbar">
    <h1>{{ __('serial_metadata.page_title') }}</h1>
    <div class="actions">
        <a class="button" href="{{ route('inventory-returns.index') }}">{{ __('ui.inventory_returns.list_title') }}</a>
        <a class="button" href="{{ route('inventory.index') }}">{{ __('ui.common.back') }}</a>
    </div>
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
        @php
            $applyField = in_array($field, (array) old('apply_fields', []), true);
        @endphp
        <div data-metadata-field>
            <label class="setting-check"><input type="checkbox" name="apply_fields[]" value="{{ $field }}" data-toggle-field @checked($applyField)><span>{{ __('serial_metadata.apply_field', ['field' => __('serial_metadata.'.$field)]) }}</span></label>
            <label data-field-control @if(! $applyField) hidden @endif>{{ __('serial_metadata.'.$field) }}
                @if($field === 'notes')<textarea name="{{ $field }}" maxlength="5000" @disabled(! $applyField)>{{ old($field) }}</textarea>
                @elseif($field === 'purchase_warranty_months')<input type="number" name="{{ $field }}" min="1" max="1200" value="{{ old($field) }}" @disabled(! $applyField)>
                @elseif(str_ends_with($field, '_at') || str_ends_with($field, '_until'))<input type="date" name="{{ $field }}" value="{{ old($field) }}" @disabled(! $applyField)>
                @else<input name="{{ $field }}" maxlength="255" value="{{ old($field) }}" @disabled(! $applyField)>@endif
            </label>
        </div>
    @endforeach
    <label class="full">{{ __('serial_metadata.reason') }}<textarea name="reason" maxlength="1000" required>{{ old('reason') }}</textarea></label>
    <div class="full metadata-save-row">
        <strong data-selection-count>{{ __('serial_metadata.selected_count', ['count' => count((array) old('serial_ids', []))]) }}</strong>
        <button class="primary" type="submit" data-save-metadata data-busy-text="{{ __('serial_metadata.saving') }}">{{ __('serial_metadata.save') }}</button>
    </div>
</form>
@else
<div class="alert warning">{{ __('serial_metadata.choose_product_help') }}</div>
@endif

<section class="panel mobile-table serial-metadata-list">
    <h2>{{ __('serial_metadata.list_heading') }}</h2>
    @if($selectedPurchase)
        <div class="metadata-selection-bar">
            <label class="setting-check"><input type="checkbox" data-select-all><span>{{ __('serial_metadata.select_all_eligible') }}</span></label>
            <span class="muted">{{ __('serial_metadata.active_warranty_block_help') }}</span>
        </div>
    @endif
    <table><thead><tr>
        @if($selectedPurchase)<th>{{ __('serial_metadata.select_serial') }}</th>@endif
        <th>Serial</th><th>{{ __('serial_metadata.product') }}</th><th>{{ __('serial_metadata.purchase_document') }}</th><th>{{ __('serial_metadata.lifecycle') }}</th><th>{{ __('serial_metadata.received_at') }}</th><th>{{ __('serial_metadata.notes') }}</th>
    </tr></thead><tbody>
    @forelse($serials as $serial)
        @php
            $activeWarranty = $activeWarrantyBySerialId->get((int) $serial->id);
            $serialReturns = $returnContexts->get((int) $serial->id, collect());
            $latestReturn = $serialReturns->first()?->inventoryReturn;
            $oldSelected = in_array((string) $serial->id, array_map('strval', (array) old('serial_ids', [])), true);
        @endphp
        <tr>
            @if($selectedPurchase)<td data-label="{{ __('serial_metadata.select_serial') }}"><input class="metadata-serial-choice" style="width:auto" form="serial-metadata-bulk" type="checkbox" name="serial_ids[]" value="{{ $serial->id }}" aria-label="{{ __('serial_metadata.select_serial') }} {{ $serial->serial }}" @checked($oldSelected && ! $activeWarranty) @disabled($activeWarranty)></td>@endif
            <td data-label="Serial"><a href="{{ route('inventory.serial.show', $serial) }}">{{ $serial->serial }}</a></td>
            <td data-label="{{ __('serial_metadata.product') }}"><strong>{{ $serial->product?->name }}</strong><small>{{ $serial->product?->sku ?: '-' }}</small></td>
            <td data-label="{{ __('serial_metadata.purchase_document') }}">{{ $serial->sourceItem?->document?->code ?: '-' }}</td>
            <td data-label="{{ __('serial_metadata.lifecycle') }}">
                <div class="metadata-context">
                    @if($serial->saleItem?->document)
                        <small>{{ __('serial_metadata.sold_via', ['code' => $serial->saleItem->document->code]) }}</small>
                    @else
                        <small>{{ __('serial_metadata.never_sold') }}</small>
                    @endif
                    @if($latestReturn)
                        <a href="{{ route('inventory-returns.show', $latestReturn) }}">{{ __('serial_metadata.return_via', ['code' => $latestReturn->code, 'status' => __('ui.inventory_returns.status_'.$latestReturn->status)]) }}</a>
                    @endif
                    @if($activeWarranty)
                        <a class="metadata-blocked" href="{{ route('warranty-cases.show', $activeWarranty) }}">{{ __('serial_metadata.active_warranty', ['code' => $activeWarranty->code]) }}</a>
                    @endif
                </div>
            </td>
            <td data-label="{{ __('serial_metadata.received_at') }}">{{ $serial->received_at?->format('d/m/Y') }}</td>
            <td data-label="{{ __('serial_metadata.notes') }}">{{ $serial->notes ?: '-' }}</td>
        </tr>
    @empty
        <tr><td colspan="{{ $selectedPurchase ? 7 : 6 }}">{{ __('serial_metadata.empty') }}</td></tr>
    @endforelse
    </tbody></table>
    {{ $serials->links() }}
</section>
<script>
const metadataForm = document.getElementById('serial-metadata-bulk');
const metadataChoices = [...document.querySelectorAll('.metadata-serial-choice:not(:disabled)')];
const metadataFields = [...document.querySelectorAll('[data-toggle-field]')];
const metadataSave = document.querySelector('[data-save-metadata]');
const metadataCount = document.querySelector('[data-selection-count]');
function syncMetadataForm(){
    const selected = metadataChoices.filter(choice => choice.checked).length;
    const hasField = metadataFields.some(field => field.checked);
    if(metadataCount) metadataCount.textContent = @json(__('serial_metadata.selected_count', ['count' => '__COUNT__'])).replace('__COUNT__', selected);
    if(metadataSave) metadataSave.disabled = selected === 0 || !hasField;
    const selectAll = document.querySelector('[data-select-all]');
    if(selectAll){selectAll.checked = metadataChoices.length > 0 && selected === metadataChoices.length;selectAll.indeterminate = selected > 0 && selected < metadataChoices.length;}
}
document.querySelectorAll('[data-metadata-field]').forEach(function(group){var toggle=group.querySelector('[data-toggle-field]'),control=group.querySelector('[data-field-control]'),input=control.querySelector('input,textarea');function sync(){control.hidden=!toggle.checked;input.disabled=!toggle.checked;syncMetadataForm();}toggle.addEventListener('change',sync);sync();});
metadataChoices.forEach(choice => choice.addEventListener('change', syncMetadataForm));
document.querySelector('[data-select-all]')?.addEventListener('change', event => {metadataChoices.forEach(choice => choice.checked = event.currentTarget.checked);syncMetadataForm();});
metadataForm?.addEventListener('submit', event => {if(metadataForm.dataset.submitting === '1'){event.preventDefault();return;}metadataForm.dataset.submitting='1';if(metadataSave){metadataSave.disabled=true;metadataSave.textContent=metadataSave.dataset.busyText||metadataSave.textContent;}});
syncMetadataForm();
</script>
</div>
@endsection
