@extends('layouts.app')

@section('title', $return->code)

@section('content')
<div class="topbar">
    <div>
        <h1>{{ __('ui.inventory_returns.document') }} {{ $return->code }}</h1>
        <p class="muted">{{ __('ui.inventory_returns.source_document') }}:
            <a href="{{ route('documents.show', [$return->originalDocument->type, $return->originalDocument]) }}">{{ $return->originalDocument->code }}</a>
        </p>
    </div>
    <a class="button" href="{{ route('documents.show', [$return->originalDocument->type, $return->originalDocument]) }}">{{ __('ui.common.back') }}</a>
</div>

@if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif

<section class="panel form-grid">
    <div><strong>{{ __('ui.inventory_returns.type') }}:</strong> {{ $type === 'supplier' ? __('ui.inventory_returns.supplier_return') : __('ui.inventory_returns.customer_return') }}</div>
    <div><strong>{{ __('ui.inventory_returns.status') }}:</strong> {{ __('ui.inventory_returns.status_'.$return->status) }}</div>
    <div><strong>{{ __('ui.inventory_returns.partner') }}:</strong> {{ $return->partner->name }}</div>
    <div><strong>{{ __('ui.inventory_returns.warehouse') }}:</strong> {{ $return->warehouse->name }}</div>
    <div><strong>{{ __('ui.inventory_returns.return_date') }}:</strong> {{ $return->return_date->format('d/m/Y') }}</div>
    <div><strong>{{ __('ui.inventory_returns.creator') }}:</strong> {{ $return->creator->name }}</div>
    <div class="full"><strong>{{ __('ui.inventory_returns.reason') }}:</strong> {{ $return->reason }}</div>
    @if($return->note)<div class="full"><strong>{{ __('ui.inventory_returns.note') }}:</strong> {{ $return->note }}</div>@endif
</section>

<section class="panel">
    <h2>{{ __('ui.inventory_returns.items') }}</h2>
    <div class="mobile-table">
        <table>
            <thead><tr><th>{{ __('ui.inventory_returns.product') }}</th><th>Serial</th><th>{{ __('ui.inventory_returns.quantity') }}</th><th>{{ __('ui.inventory_returns.disposition') }}</th><th>{{ __('ui.inventory_returns.amount') }}</th></tr></thead>
            <tbody>
            @foreach($return->items as $item)
                <tr>
                    <td data-label="{{ __('ui.inventory_returns.product') }}">{{ $item->product->name }}</td>
                    <td data-label="Serial">{{ $item->serialNumber?->serial ?? '—' }}</td>
                    <td data-label="{{ __('ui.inventory_returns.quantity') }}">{{ $item->quantity }}</td>
                    <td data-label="{{ __('ui.inventory_returns.disposition') }}">{{ __('ui.inventory_returns.disposition_'.$item->disposition) }}</td>
                    <td data-label="{{ __('ui.inventory_returns.amount') }}">{{ number_format($item->unit_amount, 0, ',', '.') }}{{ config('inventory.currency_suffix') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

@if($return->isDraft() && auth()->user()?->canDo($type === 'supplier' ? 'purchase' : 'sale', 'edit'))
    <form class="panel actions" method="POST" action="{{ route('inventory-returns.post', $return) }}">
        @csrf
        <button class="primary" type="submit">{{ __('ui.inventory_returns.post') }}</button>
    </form>
@endif
@if(! $return->isVoided() && auth()->user()?->isAdmin() && auth()->user()?->canDo($type === 'supplier' ? 'purchase' : 'sale', 'delete'))
    <form class="panel form-grid" method="POST" action="{{ route('inventory-returns.void', $return) }}">
        @csrf
        <label class="full">{{ __('ui.inventory_returns.void_reason') }}<input name="void_reason" maxlength="255" required></label>
        <div class="full actions"><button class="danger-button" type="submit">{{ __('ui.inventory_returns.void') }}</button></div>
    </form>
@endif
@endsection
