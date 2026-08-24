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
    $refundTransaction = $return->accountingTransactions->firstWhere('source', 'return');
    $isSupplierReturn = $type === 'supplier';
    $financialLabel = match (true) {
        $return->financial_status === 'voided' => __('ui.inventory_returns.financial_status_voided'),
        $return->financial_status === 'refund_due' && $isSupplierReturn => __('ui.inventory_returns.supplier_refund_pending'),
        $return->financial_status === 'refund_due' => __('ui.inventory_returns.customer_refund_pending'),
        $refundTransaction && $isSupplierReturn => __('ui.inventory_returns.supplier_refund_received'),
        (bool) $refundTransaction => __('ui.inventory_returns.customer_refund_paid'),
        $return->financial_status === 'settled' => __('ui.inventory_returns.debt_offset_completed'),
        default => __('ui.inventory_returns.financial_status_pending'),
    };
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
        <div><strong>{{ __('ui.inventory_returns.accounting_status') }}:</strong> <span class="status {{ $return->financial_status === 'settled' ? 'paid' : ($return->financial_status === 'voided' ? 'overdue' : 'unpaid') }}">{{ $financialLabel }}</span></div>
        <div><strong>{{ __('ui.inventory_returns.debt_offset') }}:</strong> {{ $money($return->debt_offset) }}</div>
        <div><strong>{{ __('ui.inventory_returns.refund_due') }}:</strong> {{ $money($return->refund_due) }}</div>
        @if($type === 'customer')
            <div><strong>{{ __('ui.inventory_returns.commercial_confirmation') }}:</strong> {{ $return->commercial_confirmed_at?->format('d/m/Y H:i') ?: __('ui.inventory_returns.commercial_confirmation_pending') }}</div>
            <div><strong>{{ __('ui.inventory_returns.return_shipping_agreement_label') }}:</strong> {{ $return->return_shipping_bearer === 'customer' ? __('ui.inventory_returns.return_shipping_customer_bears_label') : __('ui.inventory_returns.return_shipping_store_bears_label') }} · {{ $money($return->return_shipping_amount) }}</div>
            <div class="full muted">{{ __('ui.inventory_returns.return_shipping_agreement_help') }}</div>
        @endif
        <div class="full"><strong>{{ __('ui.inventory_returns.reason') }}:</strong> {{ $return->reason }}</div>
        @if($return->note)<div class="full"><strong>{{ __('ui.inventory_returns.note') }}:</strong> {{ $return->note }}</div>@endif
    </section>

    @if($return->isPosted() && ($return->refund_due > 0 || $refundTransaction))
        <section class="panel">
            <div class="section-heading">
                <h2>{{ $isSupplierReturn ? __('ui.inventory_returns.supplier_refund_heading') : __('ui.inventory_returns.customer_refund_heading') }}</h2>
                <span class="status {{ $refundTransaction ? 'paid' : 'unpaid' }}">{{ $financialLabel }}</span>
            </div>
            @if($refundTransaction)
                <dl class="form-grid">
                    <div><dt>{{ __('ui.inventory_returns.refund_amount') }}</dt><dd><strong>{{ $money($refundTransaction->amount) }}</strong></dd></div>
                    <div><dt>{{ __('ui.inventory_returns.refund_transaction_date') }}</dt><dd>{{ $refundTransaction->transaction_date?->format('d/m/Y') ?: '-' }}</dd></div>
                    <div><dt>{{ __('ui.inventory_returns.refund_channel_account') }}</dt><dd>{{ $refundTransaction->account?->type === 'bank' ? __('ui.accounting_page.bank') : __('ui.accounting_page.cash') }} · {{ $refundTransaction->account?->name ?: '-' }}</dd></div>
                    <div><dt>{{ __('ui.inventory_returns.refund_recorded_by') }}</dt><dd>{{ $refundTransaction->creator?->name ?: '-' }}</dd></div>
                    <div><dt>{{ __('ui.inventory_returns.refund_reference') }}</dt><dd>{{ $refundTransaction->reference ?: '-' }}</dd></div>
                    <div class="full"><dt>{{ __('ui.inventory_returns.refund_note') }}</dt><dd>{{ $refundTransaction->note ?: '-' }}</dd></div>
                </dl>
            @else
                <p class="alert warning">{{ $isSupplierReturn ? __('ui.inventory_returns.supplier_refund_pending_notice', ['amount' => $money($return->refund_due)]) : __('ui.inventory_returns.customer_refund_pending_notice', ['amount' => $money($return->refund_due)]) }}</p>
                @if($canSettleRefund)
                    @if($refundAccounts->isNotEmpty())
                        <form class="form-grid return-mutation-form" method="POST" action="{{ route('inventory-returns.settle-refund', $return) }}" data-confirm="{{ $isSupplierReturn ? __('ui.inventory_returns.supplier_refund_confirm') : __('ui.inventory_returns.customer_refund_confirm') }}">
                            @csrf
                            <input type="hidden" name="expected_refund_due" value="{{ $return->refund_due }}">
                            <label>{{ __('ui.inventory_returns.refund_amount') }}<input value="{{ $money($return->refund_due) }}" disabled></label>
                            <label>{{ __('ui.inventory_returns.refund_transaction_date') }}<x-date-control name="transaction_date" value="{{ old('transaction_date', today()->toDateString()) }}" required aria-label="{{ __('ui.inventory_returns.refund_transaction_date') }}" /></label>
                            <label>{{ __('ui.inventory_returns.refund_channel_account') }}
                                <select name="account_id" required>
                                    @foreach($refundAccounts as $account)
                                        <option value="{{ $account->id }}" @selected((string) old('account_id') === (string) $account->id)>{{ $account->type === 'bank' ? __('ui.accounting_page.bank') : __('ui.accounting_page.cash') }} · {{ $account->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>{{ __('ui.inventory_returns.refund_reference') }}<input name="reference" maxlength="100" value="{{ old('reference', $return->code) }}"></label>
                            <label class="full">{{ __('ui.inventory_returns.refund_note') }}<textarea name="note" rows="2" maxlength="1000">{{ old('note') }}</textarea></label>
                            <div class="full actions"><button class="primary" type="submit" data-busy-text="{{ __('ui.inventory_returns.refund_recording') }}">{{ $isSupplierReturn ? __('ui.inventory_returns.record_supplier_refund') : __('ui.inventory_returns.record_customer_refund') }}</button></div>
                        </form>
                    @else
                        <p class="alert error">{{ __('ui.inventory_returns.no_active_refund_account') }}</p>
                    @endif
                @endif
            @endif
        </section>
    @endif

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
                <thead><tr><th>{{ __('ui.inventory_returns.product') }}</th><th>Serial</th><th>{{ __('ui.inventory_returns.quantity') }}</th><th>{{ __('ui.inventory_returns.initial_disposition') }}</th><th>{{ __('ui.inventory_returns.current_status') }}</th><th>{{ __('ui.inventory_returns.current_location') }}</th><th>{{ __('ui.inventory_returns.amount') }}</th><th>{{ __('ui.inventory_returns.line_total') }}</th></tr></thead>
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
                        <td data-label="{{ __('ui.inventory_returns.initial_disposition') }}">{{ __('ui.inventory_returns.disposition_'.$item->disposition) }}</td>
                        <td data-label="{{ __('ui.inventory_returns.current_status') }}">
                            @if($state = ($returnItemLocations[$item->getKey()] ?? null))
                                <span data-return-status>{{ __('ui.inventory_returns.serial_status_'.$state['status']) }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="{{ __('ui.inventory_returns.current_location') }}">
                            @if(($location = ($returnItemLocations[$item->getKey()] ?? null)) && $location['warehouse'])
                                <span class="return-item-location" data-return-location><strong>{{ __('ui.inventory_returns.current_warehouse') }}:</strong> {{ $location['warehouse'] }}@if($location['zone'])<br><strong>{{ __('ui.inventory_returns.current_zone') }}:</strong> {{ $location['zone'] }}@endif</span>
                            @else
                                —
                            @endif
                        </td>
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
