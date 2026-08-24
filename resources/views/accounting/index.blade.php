@extends('layouts.app')
@section('title', __('ui.accounting_page.title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}"><link rel="stylesheet" href="{{ asset('css/graphite-catalog-v2.css') }}?v={{ filemtime(public_path('css/graphite-catalog-v2.css')) }}">@endpush
@section('content')
@php($money = fn ($value) => number_format((float) $value, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix')))
@php($currentUser = auth()->user())
@php($canCreateAccounting = $currentUser?->canDo('accounting', 'create'))
@php($canEditAccounting = $currentUser?->canDo('accounting', 'edit'))
@php($canDeleteAccounting = $currentUser?->canDo('accounting', 'delete'))
@php($openDebtTotal = $debts->sum(fn ($debt) => max(0, $debt->grand_total - $debt->paid_amount)))
<x-v2.page class="graphite-accounting graphite-list-page" :title="__('ui.accounting_page.heading')" :description="__('ui.accounting_page.subtitle')">
    <x-slot:actions>
        <x-v2.action-group><a class="button" href="{{ route('reports.index', ['type' => 'cashflow', 'from' => $from, 'to' => $to]) }}">{{ __('ui.accounting_page.cashflow_report') }}</a></x-v2.action-group>
    </x-slot:actions>

<div class="accounting-summary">
    <section class="metric-card"><span class="accounting-metric-icon" aria-hidden="true">↗</span><span>{{ __('ui.accounting_page.period_receipts') }}</span><strong>{{ $money($receiptTotal) }}</strong></section>
    <section class="metric-card"><span class="accounting-metric-icon" aria-hidden="true">↙</span><span>{{ __('ui.accounting_page.period_payments') }}</span><strong>{{ $money($paymentTotal) }}</strong></section>
    <section class="metric-card"><span class="accounting-metric-icon" aria-hidden="true">≈</span><span>{{ __('ui.accounting_page.balance_diff') }}</span><strong>{{ $money($receiptTotal - $paymentTotal) }}</strong></section>
    <section class="metric-card"><span class="accounting-metric-icon" aria-hidden="true">!</span><span>{{ __('ui.accounting_page.debts_to_process') }}</span><strong>{{ $money($openDebtTotal) }}</strong></section>
</div>

<div class="accounting-workspace-v2">
<div class="accounting-entry-stack">
<section class="panel">
    <h2>{{ __('ui.accounting_page.accounts') }}</h2>
    <div class="account-grid">
        @foreach($accounts as $account)
            @php($balance = (int) $account->opening_balance + (int) $account->receipts - (int) $account->payments)
            <form method="POST" action="{{ route('accounting.accounts.update', $account) }}" class="account-card">
                @csrf
                @method('PUT')
                <strong>{{ $account->type === 'cash' ? __('ui.accounting_page.cash') : __('ui.accounting_page.bank') }}</strong>
                <label>{{ __('ui.accounting_page.name') }}<input name="name" value="{{ $account->name }}" required @disabled(! $canEditAccounting)></label>
                <label>{{ __('ui.accounting_page.opening_balance') }}<input class="money-input" name="opening_balance" inputmode="numeric" value="{{ $account->opening_balance }}" required @disabled(! $canEditAccounting)></label>
                <div>{{ __('ui.accounting_page.current_balance') }}: <strong>{{ $money($balance) }}</strong></div>
                <label class="check"><input type="checkbox" name="active" value="1" @checked($account->active) @disabled(! $canEditAccounting)> {{ __('ui.accounting_page.active') }}</label>
                @if($canEditAccounting)
                    <button>{{ __('ui.actions.save') }}</button>
                @endif
            </form>
        @endforeach
    </div>
    @if($canCreateAccounting)
        <details>
            <summary>+ {{ __('ui.accounting_page.add_account') }}</summary>
            <form method="POST" action="{{ route('accounting.accounts.store') }}" class="form-grid compact-form">
                @csrf
                <label>{{ __('ui.accounting_page.name') }}<input name="name" required></label>
                <label>{{ __('ui.accounting_page.type') }}<select name="type"><option value="cash">{{ __('ui.accounting_page.cash') }}</option><option value="bank">{{ __('ui.accounting_page.bank') }}</option></select></label>
                <label>{{ __('ui.accounting_page.opening_balance') }}<input class="money-input" name="opening_balance" value="0" inputmode="numeric" required></label>
                <div class="actions"><button class="primary">{{ __('ui.accounting_page.create_account') }}</button></div>
            </form>
        </details>
    @endif
</section>

@if($canCreateAccounting)
    <section class="panel">
        <h2>{{ __('ui.accounting_page.record_transaction') }}</h2>
        <form method="POST" action="{{ route('accounting.transactions.store') }}" class="form-grid">
            @csrf
            <label>{{ __('ui.accounting_page.transaction_type') }}<select name="direction"><option value="receipt">{{ __('ui.accounting_page.receipt') }}</option><option value="payment">{{ __('ui.accounting_page.payment') }}</option></select></label>
            <label>{{ __('ui.accounting_page.account') }}<select name="account_id" required>@foreach($accounts->where('active', true) as $account)<option value="{{ $account->id }}">{{ $account->name }}</option>@endforeach</select></label>
            <label>{{ __('ui.accounting_page.transaction_date') }}<x-date-control name="transaction_date" value="{{ today()->toDateString() }}" required /></label>
            <label>{{ __('ui.accounting_page.amount') }}<input class="money-input" inputmode="numeric" name="amount" required></label>
            <label>{{ __('ui.accounting_page.category') }}<input name="category" list="account-categories" placeholder="{{ config('inventory.shipping_enabled') ? __('ui.accounting_page.shipping_cost_example') : __('ui.accounting_page.other_cost_example') }}" required><datalist id="account-categories"><option value="{{ __('ui.accounting_page.other_receipt') }}">@if(config('inventory.shipping_enabled'))<option value="{{ __('ui.accounting_page.shipping_cost') }}">@endif<option value="{{ __('ui.accounting_page.utility_cost') }}"><option value="{{ __('ui.accounting_page.salary_cost') }}"><option value="{{ __('ui.accounting_page.other_cost') }}"></datalist></label>
            <label>{{ __('ui.accounting_page.partner') }}<select name="partner_id"><option value="">{{ __('ui.common.unassigned') }}</option>@foreach($partners as $partner)<option value="{{ $partner->id }}">{{ $partner->name }}</option>@endforeach</select></label>
            <label>{{ __('ui.accounting_page.reference') }}<input name="reference"></label>
            <label>{{ __('ui.accounting_page.note') }}<input name="note"></label>
            <div class="full actions"><button class="primary">{{ __('ui.accounting_page.post_transaction') }}</button></div>
        </form>
    </section>
@endif

</div>

<section class="panel">
    <div class="section-heading"><h2>{{ __('ui.accounting_page.return_refunds_heading') }}</h2><span>{{ __('ui.accounting_page.return_refunds_count', ['count' => $refundReturns->count()]) }}</span></div>
    <div class="debt-list">
        @forelse($refundReturns as $return)
            @php($supplierRefund = $return->type === \App\Models\InventoryReturn::TYPE_SUPPLIER)
            <details class="debt-card" @if(request('return') == $return->id) open @endif>
                <summary>
                    <strong><a href="{{ route('inventory-returns.show', $return) }}">{{ $return->code }}</a> - {{ $return->partner?->name }}</strong>
                    <span>{{ $supplierRefund ? __('ui.inventory_returns.supplier_refund_pending') : __('ui.inventory_returns.customer_refund_pending') }}: {{ $money($return->refund_due) }}</span>
                </summary>
                <p class="muted">{{ __('ui.inventory_returns.source_document') }}: {{ $return->originalDocument?->code }} · {{ $return->return_date?->format('d/m/Y') }}</p>
                @if($canCreateAccounting)
                    @if($accounts->where('active', true)->isNotEmpty())
                        <form method="POST" action="{{ route('inventory-returns.settle-refund', $return) }}" class="form-grid compact-form">
                            @csrf
                            <input type="hidden" name="expected_refund_due" value="{{ $return->refund_due }}">
                            <label>{{ __('ui.inventory_returns.refund_amount') }}<input value="{{ $money($return->refund_due) }}" disabled></label>
                            <label>{{ __('ui.inventory_returns.refund_transaction_date') }}<x-date-control name="transaction_date" value="{{ today()->toDateString() }}" required /></label>
                            <label>{{ __('ui.inventory_returns.refund_channel_account') }}<select name="account_id" required>@foreach($accounts->where('active', true) as $account)<option value="{{ $account->id }}">{{ $account->type === 'bank' ? __('ui.accounting_page.bank') : __('ui.accounting_page.cash') }} · {{ $account->name }}</option>@endforeach</select></label>
                            <label>{{ __('ui.inventory_returns.refund_reference') }}<input name="reference" maxlength="100" value="{{ $return->code }}"></label>
                            <label class="full">{{ __('ui.inventory_returns.refund_note') }}<input name="note" maxlength="1000"></label>
                            <div class="full actions"><button class="primary">{{ $supplierRefund ? __('ui.inventory_returns.record_supplier_refund') : __('ui.inventory_returns.record_customer_refund') }}</button></div>
                        </form>
                    @else
                        <p class="alert error">{{ __('ui.inventory_returns.no_active_refund_account') }}</p>
                    @endif
                @endif
            </details>
        @empty
            <p>{{ __('ui.accounting_page.no_return_refunds') }}</p>
        @endforelse
    </div>
</section>

<section class="panel">
    <div class="section-heading"><h2>{{ __('ui.accounting_page.debts_to_process') }}</h2><span>{{ __('ui.accounting_page.documents_count', ['count' => $debts->count()]) }}</span></div>
    <div class="debt-list">
        @forelse($debts as $debt)
            @php($remaining = max(0, $debt->grand_total - $debt->paid_amount))
            <details class="debt-card" @if(request('document') == $debt->id) open @endif>
                <summary><strong>{{ $debt->code }} - {{ $debt->partner?->name }}</strong><span>{{ $debt->type === 'sale' ? __('ui.accounting_page.receivable') : __('ui.accounting_page.payable') }}: {{ $money($remaining) }}</span></summary>
                @if($canCreateAccounting)
                    <form method="POST" action="{{ route('accounting.debts.settle', $debt) }}" class="form-grid compact-form">
                        @csrf
                        <label>{{ __('ui.accounting_page.account') }}<select name="account_id" required>@foreach($accounts->where('active', true) as $account)<option value="{{ $account->id }}">{{ $account->name }}</option>@endforeach</select></label>
                        <label>{{ $debt->type === 'sale' ? __('ui.accounting_page.receipt_date') : __('ui.accounting_page.payment_date') }}<x-date-control name="transaction_date" value="{{ today()->toDateString() }}" required /></label>
                        <label>{{ __('ui.accounting_page.amount') }}<input class="money-input" inputmode="numeric" name="amount" value="{{ $remaining }}" required></label>
                        <label>{{ __('ui.accounting_page.reference') }}<input name="reference" value="{{ $debt->code }}"></label>
                        <label class="full">{{ __('ui.accounting_page.note') }}<input name="note"></label>
                        <div class="full actions"><button class="primary">{{ $debt->type === 'sale' ? __('ui.accounting_page.confirm_receipt') : __('ui.accounting_page.confirm_payment') }}</button></div>
                    </form>
                @endif
            </details>
        @empty
            <p>{{ __('ui.accounting_page.no_open_debts') }}</p>
        @endforelse
    </div>
</section>
</div>

<section class="panel mobile-table accounting-table">
    <div class="section-heading"><h2>{{ __('ui.accounting_page.ledger') }}</h2><form method="GET" class="filter-inline"><x-date-control name="from" value="{{ $from }}" aria-label="{{ __('ui.accounting_page.from_date') }}" /><x-date-control name="to" value="{{ $to }}" aria-label="{{ __('ui.accounting_page.to_date') }}" /><button>{{ __('ui.actions.filter') }}</button></form></div>
    <div class="list-tools">@include('partials.per-page')</div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('ui.accounting_page.date') }}</th><th>{{ __('ui.accounting_page.type') }}</th><th>{{ __('ui.accounting_page.account') }}</th><th>{{ __('ui.accounting_page.content') }}</th><th>{{ __('ui.accounting_page.partner_reference') }}</th><th>{{ __('ui.accounting_page.amount') }}</th><th>{{ __('ui.actions.actions') }}</th></tr></thead>
            <tbody>
                @forelse($transactions as $transaction)
                    <tr>
                        <td data-label="{{ __('ui.accounting_page.date') }}">{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                        <td data-label="{{ __('ui.accounting_page.type') }}"><span class="status {{ $transaction->direction === 'receipt' ? 'paid' : 'overdue' }}">{{ $transaction->direction === 'receipt' ? __('ui.accounting_page.receipt_short') : __('ui.accounting_page.payment_short') }}</span></td>
                        <td data-label="{{ __('ui.accounting_page.account') }}">{{ $transaction->account?->name }}</td>
                        <td data-label="{{ __('ui.accounting_page.content') }}">{{ $transaction->category }}<small>{{ $transaction->note }}</small></td>
                        <td data-label="{{ __('ui.accounting_page.partner_reference') }}">{{ $transaction->partner?->name }}<small>{{ $transaction->reference }}</small></td>
                        <td data-label="{{ __('ui.accounting_page.amount') }}"><strong>{{ $money($transaction->amount) }}</strong></td>
                        <td data-label="{{ __('ui.actions.actions') }}">@if($transaction->source === 'manual' && $canDeleteAccounting)<form method="POST" action="{{ route('accounting.transactions.destroy', $transaction) }}" onsubmit="return confirm(@js(__('ui.accounting_page.delete_transaction_confirm')))">@csrf @method('DELETE')<button class="danger-button">{{ __('ui.actions.delete') }}</button></form>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7">{{ __('ui.accounting_page.no_transactions') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="accounting-mobile-ledger">
        @forelse($transactions as $transaction)
            <article class="accounting-ledger-card">
                <div class="accounting-ledger-head"><strong>{{ $transaction->category }}</strong><span class="status {{ $transaction->direction === 'receipt' ? 'paid' : 'overdue' }}">{{ $transaction->direction === 'receipt' ? __('ui.accounting_page.receipt_short') : __('ui.accounting_page.payment_short') }}</span></div>
                <div class="accounting-ledger-amount">{{ $money($transaction->amount) }}</div>
                <dl><div><dt>{{ __('ui.accounting_page.date') }}</dt><dd>{{ $transaction->transaction_date->format('d/m/Y') }}</dd></div><div><dt>{{ __('ui.accounting_page.account') }}</dt><dd>{{ $transaction->account?->name ?: '-' }}</dd></div><div><dt>{{ __('ui.accounting_page.partner_reference') }}</dt><dd>{{ $transaction->partner?->name ?: '-' }} · {{ $transaction->reference ?: '-' }}</dd></div></dl>
                @if($transaction->source === 'manual' && $canDeleteAccounting)<form method="POST" action="{{ route('accounting.transactions.destroy', $transaction) }}" onsubmit="return confirm(@js(__('ui.accounting_page.delete_transaction_confirm')))">@csrf @method('DELETE')<button class="danger-button">{{ __('ui.actions.delete') }}</button></form>@endif
            </article>
        @empty
            <p>{{ __('ui.accounting_page.no_transactions') }}</p>
        @endforelse
    </div>
    {{ $transactions->links() }}
</section>
</x-v2.page>
@endsection
@push('scripts')<script>document.querySelectorAll('form').forEach(form=>form.addEventListener('submit',()=>form.querySelectorAll('.money-input').forEach(input=>input.value=String(input.value||'').replace(/\D/g,''))));document.querySelectorAll('.money-input').forEach(input=>{const format=()=>{const value=String(input.value||'').replace(/\D/g,'');input.value=value?Number(value).toLocaleString('vi-VN'):'';};input.addEventListener('input',format);format();});</script>@endpush
