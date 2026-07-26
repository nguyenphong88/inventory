@extends('layouts.app')

@php
    $supplierReturn = $type === 'supplier';
    $title = $supplierReturn ? __('ui.inventory_returns.create_supplier') : __('ui.inventory_returns.create_customer');
@endphp

@section('title', $title)

@section('content')
<div class="topbar">
    <div>
        <h1>{{ $title }}</h1>
        <p class="muted">{{ __('ui.inventory_returns.source_document') }}: <strong>{{ $document->code }}</strong> · {{ $document->partner->name }}</p>
    </div>
    <a class="button" href="{{ route('documents.show', [$document->type, $document]) }}">{{ __('ui.common.back') }}</a>
</div>

@if($errors->any())
    <div class="alert error">{{ $errors->first() }}</div>
@endif

<form class="panel stack" method="POST" action="{{ route('inventory-returns.store', [$type, $document]) }}">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

    <div class="form-grid">
        <label>{{ __('ui.inventory_returns.return_date') }}
            <input type="date" name="return_date" value="{{ old('return_date', now()->toDateString()) }}" required>
        </label>
        <label>{{ __('ui.inventory_returns.reason') }}
            <input name="reason" maxlength="255" value="{{ old('reason') }}" required>
        </label>
        <label class="full">{{ __('ui.inventory_returns.note') }}
            <textarea name="note" rows="3" maxlength="5000">{{ old('note') }}</textarea>
        </label>
    </div>

    <h2>{{ __('ui.inventory_returns.choose_items') }}</h2>
    <div class="stack">
        @foreach($document->items as $index => $item)
            @php
                $serials = $supplierReturn
                    ? $item->sourceSerials->where('status', 'available')
                    : $item->soldSerials->where('status', 'sold');
                $usesSerials = ($supplierReturn ? $item->sourceSerials : $item->soldSerials)->isNotEmpty();
                $selectable = ! $usesSerials || $serials->isNotEmpty();
            @endphp
            <section class="panel return-item-card">
                <label class="return-item-toggle">
                    <input type="checkbox" data-return-toggle @disabled(! $selectable)>
                    <strong>{{ $item->product->name }}</strong>
                    <span class="muted">{{ $item->product->sku }} · {{ __('ui.inventory_returns.source_quantity', ['quantity' => $item->quantity]) }}</span>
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
                                    <input type="checkbox" name="items[{{ $index }}][serial_number_ids][]" value="{{ $serial->id }}">
                                    <span>{{ $serial->serial }}</span>
                                </label>
                            @endforeach
                        </div>
                    @elseif(! $usesSerials)
                        <label>{{ __('ui.inventory_returns.quantity') }}
                            <input type="number" name="items[{{ $index }}][quantity]" min="1" max="{{ min(200, (int) $item->quantity) }}" value="1">
                        </label>
                    @endif
                    @unless($supplierReturn)
                        <label>{{ __('ui.inventory_returns.disposition') }}
                            <select name="items[{{ $index }}][disposition]">
                                <option value="restock">{{ __('ui.inventory_returns.restock') }}</option>
                                @if($serials->isNotEmpty())
                                    <option value="quarantine">{{ __('ui.inventory_returns.quarantine') }}</option>
                                @endif
                            </select>
                        </label>
                    @endunless
                    <label>{{ __('ui.inventory_returns.item_note') }}
                        <input name="items[{{ $index }}][note]" maxlength="1000">
                    </label>
                </fieldset>
            </section>
        @endforeach
    </div>

    <div class="actions">
        <button type="submit" name="action" value="draft">{{ __('ui.inventory_returns.save_draft') }}</button>
        <button class="primary" type="submit" name="action" value="post">{{ __('ui.inventory_returns.save_and_post') }}</button>
    </div>
</form>

<style>
.return-item-card{display:grid;gap:14px}.return-item-toggle{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.return-item-toggle input{width:20px;height:20px}.return-item-card fieldset{border:0;padding:0;margin:0;display:grid;gap:12px}.return-serial-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px}.return-serial-grid label{display:flex;align-items:center;gap:8px;padding:10px;border:1px solid var(--border);border-radius:10px;overflow-wrap:anywhere}@media(max-width:700px){.return-serial-grid{grid-template-columns:1fr}.return-item-toggle{align-items:flex-start}.actions>*{width:100%}}
</style>
<script>
document.querySelectorAll('[data-return-toggle]').forEach(toggle => {
    const fields = toggle.closest('.return-item-card')?.querySelector('[data-return-fields]');
    const sync = () => { if (fields) fields.disabled = !toggle.checked; };
    toggle.addEventListener('change', sync);
    sync();
});
</script>
@endsection
