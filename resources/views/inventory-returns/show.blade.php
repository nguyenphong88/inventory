@extends('layouts.app')

@section('title', $return->code)
@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">
<style>
.return-status-card{display:grid;gap:6px}.return-status-card strong{font-size:22px}.return-void-panel{border-color:var(--danger)}
@media(max-width:700px){.return-actions,.return-actions>*{width:100%}.return-metrics{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
@php
    $money = fn ($amount) => number_format((float) $amount, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix'));
    $quantityTotal = (int) $return->items->sum('quantity');
    $serialCount = $return->items->whereNotNull('serial_number_id')->count();
    $referenceTotal = (int) $return->items->sum(fn ($item) => $item->unit_amount * $item->quantity);
    $commercialTotal = (int) ($return->commercial_total ?: $referenceTotal);
    $statusClass = $return->isPosted() ? 'paid' : ($return->isVoided() ? 'overdue' : 'unpaid');
@endphp
<div class="graphite-module graphite-operations-v2 graphite-inventory-returns">
    <div class="topbar">
        <div>
            <h1>{{ __('ui.inventory_returns.document') }} {{ $return->code }}</h1>
            <p class="muted">{{ __('ui.inventory_returns.source_document') }}:
                <a href="{{ route('documents.show', [$return->originalDocument->type, $return->originalDocument]) }}">{{ $return->originalDocument->code }}</a>
            </p>
        </div>
        <div class="actions return-actions">
            <a class="button" href="{{ route('inventory-returns.index', ['type' => $type]) }}">{{ __('ui.inventory_returns.list_title') }}</a>
            <a class="button" href="{{ route('documents.show', [$return->originalDocument->type, $return->originalDocument]) }}">{{ __('ui.common.back') }}</a>
        </div>
    </div>

    <div class="metrics return-metrics" aria-label="{{ __('ui.inventory_returns.summary') }}">
        <section class="metric-card return-status-card"><span>{{ __('ui.inventory_returns.status') }}</span><strong><span class="status {{ $statusClass }}">{{ __('ui.inventory_returns.status_'.$return->status) }}</span></strong></section>
        <section class="metric-card"><span>{{ __('ui.inventory_returns.quantity_total') }}</span><strong>{{ $quantityTotal }}</strong></section>
        <section class="metric-card"><span>{{ __('ui.inventory_returns.serial_count') }}</span><strong>{{ $serialCount }}</strong></section>
        <section class="metric-card"><span>{{ __('ui.inventory_returns.commercial_total') }}</span><strong>{{ $money($commercialTotal) }}</strong></section>
    </div>

    <section class="panel form-grid">
        <div><strong>{{ __('ui.inventory_returns.type') }}:</strong> {{ $type === 'supplier' ? __('ui.inventory_returns.supplier_return') : __('ui.inventory_returns.customer_return') }}</div>
        <div><strong>{{ __('ui.inventory_returns.partner') }}:</strong> {{ $return->partner->name }}</div>
        <div><strong>{{ __('ui.inventory_returns.warehouse') }}:</strong> {{ $return->warehouse->name }}</div>
        <div><strong>{{ __('ui.inventory_returns.return_date') }}:</strong> {{ $return->return_date->format('d/m/Y') }}</div>
        <div><strong>{{ __('ui.inventory_returns.creator') }}:</strong> {{ $return->creator->name }}</div>
        <div><strong>{{ __('ui.inventory_returns.created_at') }}:</strong> {{ $return->created_at?->format('d/m/Y H:i') ?: '-' }}</div>
        <div><strong>{{ __('ui.inventory_returns.posted_at') }}:</strong> {{ $return->posted_at?->format('d/m/Y H:i') ?: '-' }}</div>
        <div><strong>{{ __('ui.inventory_returns.accounting_status') }}:</strong> <span class="status {{ $return->financial_status === 'settled' ? 'paid' : ($return->financial_status === 'voided' ? 'overdue' : 'unpaid') }}">{{ __('ui.inventory_returns.financial_status_'.($return->financial_status ?: 'pending')) }}</span></div>
        <div><strong>{{ __('ui.inventory_returns.debt_offset') }}:</strong> {{ $money($return->debt_offset) }}</div>
        <div><strong>{{ __('ui.inventory_returns.refund_due') }}:</strong> {{ $money($return->refund_due) }}</div>
        <div class="full"><strong>{{ __('ui.inventory_returns.reason') }}:</strong> {{ $return->reason }}</div>
        @if($return->note)<div class="full"><strong>{{ __('ui.inventory_returns.note') }}:</strong> {{ $return->note }}</div>@endif
    </section>

    @if($return->isVoided())
        <section class="panel form-grid return-void-panel">
            <h2 class="full">{{ __('ui.inventory_returns.void_information') }}</h2>
            <div><strong>{{ __('ui.inventory_returns.voided_at') }}:</strong> {{ $return->voided_at?->format('d/m/Y H:i') ?: '-' }}</div>
            <div><strong>{{ __('ui.inventory_returns.voider') }}:</strong> {{ $return->voider?->name ?: '-' }}</div>
            <div class="full"><strong>{{ __('ui.inventory_returns.void_reason') }}:</strong> {{ $return->void_reason ?: '-' }}</div>
        </section>
    @endif

    <section class="panel">
        <div class="section-heading"><h2>{{ __('ui.inventory_returns.items') }}</h2><span>{{ __('ui.inventory_returns.records_count', ['count' => $return->items->count()]) }}</span></div>
        <div class="mobile-table">
            <table>
                <thead><tr><th>{{ __('ui.inventory_returns.product') }}</th><th>Serial</th><th>{{ __('ui.inventory_returns.quantity') }}</th><th>{{ __('ui.inventory_returns.disposition') }}</th><th>{{ __('ui.inventory_returns.amount') }}</th><th>{{ __('ui.inventory_returns.line_total') }}</th></tr></thead>
                <tbody>
                @foreach($return->items as $item)
                    <tr>
                        <td data-label="{{ __('ui.inventory_returns.product') }}">{{ $item->product->name }}</td>
                        <td data-label="Serial">
                            @if($item->serialNumber)
                                <a href="{{ route('inventory.serial.show', $item->serialNumber) }}">{{ $item->serialNumber->serial }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="{{ __('ui.inventory_returns.quantity') }}">{{ $item->quantity }}</td>
                        <td data-label="{{ __('ui.inventory_returns.disposition') }}">{{ __('ui.inventory_returns.disposition_'.$item->disposition) }}</td>
                        <td data-label="{{ __('ui.inventory_returns.amount') }}">{{ $money($item->unit_amount) }}</td>
                        <td data-label="{{ __('ui.inventory_returns.line_total') }}">{{ $money($item->unit_amount * $item->quantity) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if($return->isDraft() && auth()->user()?->canDo($type === 'supplier' ? 'purchase' : 'sale', 'edit'))
        <form class="panel actions return-mutation-form" method="POST" action="{{ route('inventory-returns.post', $return) }}" data-confirm="{{ __('ui.inventory_returns.post_confirm') }}">
            @csrf
            <p class="muted">{{ __('ui.inventory_returns.post_effect_notice') }}</p>
            <button class="primary" type="submit" data-busy-text="{{ __('ui.inventory_returns.posting') }}">{{ __('ui.inventory_returns.post') }}</button>
        </form>
    @endif
    @if(! $return->isVoided() && auth()->user()?->isAdmin() && auth()->user()?->canDo($type === 'supplier' ? 'purchase' : 'sale', 'delete'))
        <form class="panel form-grid return-mutation-form" method="POST" action="{{ route('inventory-returns.void', $return) }}" data-confirm="{{ __('ui.inventory_returns.void_confirm') }}">
            @csrf
            <label class="full">{{ __('ui.inventory_returns.void_reason') }}<input name="void_reason" maxlength="255" value="{{ old('void_reason') }}" required></label>
            <p class="full muted">{{ __('ui.inventory_returns.void_effect_notice') }}</p>
            <div class="full actions"><button class="danger-button" type="submit" data-busy-text="{{ __('ui.inventory_returns.voiding') }}">{{ __('ui.inventory_returns.void') }}</button></div>
        </form>
    @endif
</div>
@push('scripts')
<script>
document.querySelectorAll('.return-mutation-form').forEach(form => form.addEventListener('submit', event => {
    if (form.dataset.submitting === '1' || !confirm(form.dataset.confirm || '')) {
        event.preventDefault();
        return;
    }
    form.dataset.submitting = '1';
    const button = event.submitter;
    if (button) {
        button.disabled = true;
        button.textContent = button.dataset.busyText || button.textContent;
    }
}));
</script>
@endpush
@endsection
