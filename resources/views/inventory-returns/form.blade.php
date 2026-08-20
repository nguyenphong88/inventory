@extends('layouts.app')

@php
    $supplierReturn = $type === 'supplier';
    $title = $supplierReturn ? __('ui.inventory_returns.create_supplier') : __('ui.inventory_returns.create_customer');
@endphp

@section('title', $title)
@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">
@endpush

@section('content')
<div class="graphite-module graphite-operations-v2 graphite-inventory-returns">
<div class="topbar">
    <div>
        <h1>{{ $title }}</h1>
        <p class="muted">{{ __('ui.inventory_returns.source_document') }}: <strong>{{ $document->code }}</strong> · {{ $document->partner->name }}</p>
    </div>
    <div class="actions">
        <a class="button" href="{{ route('inventory-returns.index', ['type' => $supplierReturn ? 'supplier' : 'customer']) }}">{{ __('ui.inventory_returns.list_title') }}</a>
        <a class="button" href="{{ route('documents.show', [$document->type, $document]) }}">{{ __('ui.common.back') }}</a>
    </div>
</div>

<form id="inventory-return-form" class="panel stack" method="POST" action="{{ route('inventory-returns.store', [$type, $document]) }}">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

    <div class="form-grid">
        <label>{{ __('ui.inventory_returns.return_date') }}
            <x-date-control name="return_date" value="{{ old('return_date', now()->toDateString()) }}" required aria-label="{{ __('ui.inventory_returns.return_date') }}" />
        </label>
        <label>{{ __('ui.inventory_returns.reason') }}
            <input name="reason" maxlength="255" value="{{ old('reason') }}" required>
        </label>
        <label class="full">{{ __('ui.inventory_returns.note') }}
            <textarea name="note" rows="3" maxlength="5000">{{ old('note') }}</textarea>
        </label>
        @unless($supplierReturn)
            <label>{{ __('ui.inventory_returns.return_shipping_agreement') }}
                <select name="return_shipping_bearer" required>
                    <option value="store" @selected(old('return_shipping_bearer', 'store') === 'store')>{{ __('ui.inventory_returns.return_shipping_store_bears') }}</option>
                    <option value="customer" @selected(old('return_shipping_bearer') === 'customer')>{{ __('ui.inventory_returns.return_shipping_customer_bears') }}</option>
                </select>
                <small class="muted">{{ __('ui.inventory_returns.return_shipping_agreement_help') }}</small>
            </label>
            <label>{{ __('ui.inventory_returns.return_shipping_cost') }}
                <input type="number" name="return_shipping_amount" min="0" step="1" inputmode="numeric" value="{{ old('return_shipping_amount', 0) }}">
                <small class="muted">{{ __('ui.inventory_returns.return_shipping_cost_help') }}</small>
            </label>
        @endunless
    </div>

    <h2>{{ __('ui.inventory_returns.choose_items') }}</h2>
    <div class="alert warning">{{ $supplierReturn ? __('ui.inventory_returns.supplier_effect_notice') : __('ui.inventory_returns.customer_effect_notice') }}</div>
    <div class="stack">
        @foreach($document->items as $index => $item)
            @php
                $serials = $supplierReturn
                    ? $item->sourceSerials->where('status', 'available')
                    : $item->soldSerials->where('status', 'sold');
                $usesSerials = ($supplierReturn ? $item->sourceSerials : $item->soldSerials)->isNotEmpty();
                $selectable = ! $usesSerials || $serials->isNotEmpty();
                $oldItem = old("items.$index", []);
                $oldSerialIds = array_map('intval', (array) ($oldItem['serial_number_ids'] ?? []));
                $wasSelected = $oldItem !== [];
            @endphp
            <section class="panel return-item-card">
                <label class="return-item-toggle">
                    <input type="checkbox" data-return-toggle @checked($wasSelected) @disabled(! $selectable)>
                    <span class="return-item-summary">
                        <strong>{{ $item->product->name }}</strong>
                        <span class="muted">{{ $item->product->sku }} · {{ __('ui.inventory_returns.source_quantity', ['quantity' => $item->quantity]) }}</span>
                    </span>
                </label>
                @if(! $selectable)
                    <p class="muted">{{ __('ui.inventory_returns.no_eligible_serials') }}</p>
                @endif
                <fieldset data-return-fields disabled>
                    <input type="hidden" name="items[{{ $index }}][original_document_item_id]" value="{{ $item->id }}">
                    @if($serials->isNotEmpty())
                        <p class="muted">{{ __('ui.inventory_returns.choose_serials') }}</p>
                        <div class="return-serial-grid">
                            @foreach($serials as $serial)
                                <label>
                                    <input type="checkbox" name="items[{{ $index }}][serial_number_ids][]" value="{{ $serial->id }}" @checked(in_array((int) $serial->id, $oldSerialIds, true))>
                                    <span>{{ $serial->serial }}</span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <p class="field-error">{{ __('ui.inventory_returns.legacy_item_view_only') }}</p>
                    @endif
                    @unless($supplierReturn)
                        <p class="muted">{{ __('ui.inventory_returns.customer_return_quarantine_notice') }}</p>
                    @endunless
                    <label>{{ __('ui.inventory_returns.item_note') }}
                        <input name="items[{{ $index }}][note]" maxlength="1000" value="{{ $oldItem['note'] ?? '' }}">
                    </label>
                </fieldset>
            </section>
        @endforeach
    </div>

    <div class="actions">
        <button type="submit" name="action" value="draft" data-submit-label="{{ __('ui.inventory_returns.saving') }}">{{ __('ui.inventory_returns.save_draft') }}</button>
        <button class="primary" type="submit" name="action" value="post" data-confirm="{{ __('ui.inventory_returns.post_confirm') }}" data-submit-label="{{ __('ui.inventory_returns.posting') }}">{{ __('ui.inventory_returns.save_and_post') }}</button>
    </div>
</form>

<style>
.return-item-card{display:grid;gap:14px}.return-item-toggle{display:grid;grid-template-columns:18px minmax(0,1fr);align-items:start;gap:10px;min-height:44px;padding:5px 0;cursor:pointer}.return-item-toggle input[type=checkbox],.return-serial-grid input[type=checkbox]{width:16px;height:16px;min-width:16px;margin:2px 0 0;padding:0;flex:0 0 16px}.return-item-summary{display:flex;align-items:baseline;gap:6px 10px;flex-wrap:wrap;min-width:0}.return-item-summary strong,.return-item-summary span{word-break:normal;overflow-wrap:break-word}.return-item-card fieldset{border:0;padding:0;margin:0;display:grid;gap:12px}.return-serial-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,260px),1fr));gap:8px}.return-serial-grid label{display:grid;grid-template-columns:18px minmax(0,1fr);align-items:start;gap:9px;min-height:44px;padding:10px 12px;border:1px solid var(--border);border-radius:10px;cursor:pointer}.return-serial-grid label>span{min-width:0;line-height:1.35;white-space:normal;word-break:normal;overflow-wrap:break-word}@media(max-width:700px){.return-serial-grid{grid-template-columns:minmax(0,1fr)}.return-item-summary{display:grid;gap:3px}.actions>*{width:100%}}
</style>
<script>
document.querySelectorAll('[data-return-toggle]').forEach(toggle => {
    const fields = toggle.closest('.return-item-card')?.querySelector('[data-return-fields]');
    const sync = () => { if (fields) fields.disabled = !toggle.checked; };
    toggle.addEventListener('change', sync);
    sync();
});
document.getElementById('inventory-return-form')?.addEventListener('submit', event => {
    const form = event.currentTarget;
    if (form.dataset.submitting === '1') {
        event.preventDefault();
        return;
    }
    const submitter = event.submitter;
    if (submitter?.dataset.confirm && !confirm(submitter.dataset.confirm)) {
        event.preventDefault();
        return;
    }
    if (submitter?.name) {
        const action = document.createElement('input');
        action.type = 'hidden';
        action.name = submitter.name;
        action.value = submitter.value;
        form.appendChild(action);
    }
    form.dataset.submitting = '1';
    if (submitter) {
        submitter.disabled = true;
        submitter.textContent = submitter.dataset.submitLabel || submitter.textContent;
    }
});
</script>
</div>
@endsection
