@extends('layouts.app')

@section('title', __('ui.inventory_returns.list_title'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">
<style>
.return-list-mobile{display:none}.return-code{display:grid;gap:3px}.return-code small{color:var(--muted)}
.return-list-summary{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.return-status{white-space:nowrap}
@media(max-width:700px){.return-list-desktop{display:none}.return-list-mobile{display:grid;gap:10px}.return-list-card{display:grid;gap:10px;padding:14px;border:1px solid var(--border);border-radius:12px;background:var(--surface)}.return-list-card header{display:flex;justify-content:space-between;gap:10px}.return-list-card dl{display:grid;gap:7px;margin:0}.return-list-card dl div{display:grid;grid-template-columns:minmax(100px,38%) minmax(0,1fr);gap:8px}.return-list-card dt{font-weight:700;color:var(--muted)}.return-list-card dd{margin:0;overflow-wrap:anywhere}.return-list-card .button{width:100%}}
</style>
@endpush

@section('content')
<div class="graphite-module graphite-operations-v2 graphite-inventory-returns">
    <div class="topbar">
        <div>
            <h1>{{ __('ui.inventory_returns.list_title') }}</h1>
            <p class="muted">{{ __('ui.inventory_returns.list_help') }}</p>
        </div>
        <a class="button" href="{{ route('inventory.index') }}">{{ __('ui.common.back') }}</a>
    </div>

    <form class="panel filters" method="GET">
        <label>{{ __('ui.inventory_returns.search') }}
            <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('ui.inventory_returns.search_placeholder') }}">
        </label>
        <label>{{ __('ui.inventory_returns.type') }}
            <select name="type">
                <option value="">{{ __('ui.inventory_returns.all_types') }}</option>
                @if(in_array(\App\Models\InventoryReturn::TYPE_SUPPLIER, $allowedTypes, true))
                    <option value="supplier" @selected(($filters['type'] ?? '') === 'supplier')>{{ __('ui.inventory_returns.supplier_return') }}</option>
                @endif
                @if(in_array(\App\Models\InventoryReturn::TYPE_CUSTOMER, $allowedTypes, true))
                    <option value="customer" @selected(($filters['type'] ?? '') === 'customer')>{{ __('ui.inventory_returns.customer_return') }}</option>
                @endif
            </select>
        </label>
        <label>{{ __('ui.inventory_returns.status') }}
            <select name="status">
                <option value="">{{ __('ui.inventory_returns.all_statuses') }}</option>
                @foreach(['draft', 'posted', 'voided'] as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('ui.inventory_returns.status_'.$status) }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('ui.inventory_returns.from_date') }}<input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
        <label>{{ __('ui.inventory_returns.to_date') }}<input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
        <button class="primary">{{ __('ui.actions.filter') }}</button>
        @if(array_filter($filters))
            <a class="button" href="{{ route('inventory-returns.index') }}">{{ __('ui.documents.clear_filter') }}</a>
        @endif
    </form>

    <section class="panel">
        <div class="section-heading">
            <h2>{{ __('ui.inventory_returns.list_heading') }}</h2>
            <span>{{ __('ui.inventory_returns.records_count', ['count' => $returns->total()]) }}</span>
        </div>
        <div class="mobile-table return-list-desktop">
            <table>
                <thead><tr>
                    <th>{{ __('ui.documents.code') }}</th>
                    <th>{{ __('ui.inventory_returns.type') }}</th>
                    <th>{{ __('ui.inventory_returns.source_document') }}</th>
                    <th>{{ __('ui.inventory_returns.partner') }}</th>
                    <th>{{ __('ui.inventory_returns.return_date') }}</th>
                    <th>{{ __('ui.inventory_returns.quantity') }}</th>
                    <th>{{ __('ui.inventory_returns.status') }}</th>
                    <th>{{ __('ui.actions.actions') }}</th>
                </tr></thead>
                <tbody>
                @forelse($returns as $return)
                    <tr>
                        <td data-label="{{ __('ui.documents.code') }}"><strong>{{ $return->code }}</strong></td>
                        <td data-label="{{ __('ui.inventory_returns.type') }}">{{ $return->type === \App\Models\InventoryReturn::TYPE_SUPPLIER ? __('ui.inventory_returns.supplier_return') : __('ui.inventory_returns.customer_return') }}</td>
                        <td data-label="{{ __('ui.inventory_returns.source_document') }}">{{ $return->originalDocument?->code ?: '-' }}</td>
                        <td data-label="{{ __('ui.inventory_returns.partner') }}">{{ $return->partner?->name ?: '-' }}</td>
                        <td data-label="{{ __('ui.inventory_returns.return_date') }}">{{ $return->return_date?->format('d/m/Y') ?: '-' }}</td>
                        <td data-label="{{ __('ui.inventory_returns.quantity') }}">{{ (int) ($return->quantity_total ?? 0) }}</td>
                        <td data-label="{{ __('ui.inventory_returns.status') }}"><span class="status return-status {{ $return->isPosted() ? 'paid' : ($return->isVoided() ? 'overdue' : 'unpaid') }}">{{ __('ui.inventory_returns.status_'.$return->status) }}</span></td>
                        <td data-label="{{ __('ui.actions.actions') }}"><a class="button" href="{{ route('inventory-returns.show', $return) }}">{{ __('ui.actions.view') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8">{{ __('ui.inventory_returns.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="return-list-mobile">
            @forelse($returns as $return)
                <article class="return-list-card">
                    <header>
                        <strong>{{ $return->code }}</strong>
                        <span class="status {{ $return->isPosted() ? 'paid' : ($return->isVoided() ? 'overdue' : 'unpaid') }}">{{ __('ui.inventory_returns.status_'.$return->status) }}</span>
                    </header>
                    <dl>
                        <div><dt>{{ __('ui.inventory_returns.type') }}</dt><dd>{{ $return->type === \App\Models\InventoryReturn::TYPE_SUPPLIER ? __('ui.inventory_returns.supplier_return') : __('ui.inventory_returns.customer_return') }}</dd></div>
                        <div><dt>{{ __('ui.inventory_returns.source_document') }}</dt><dd>{{ $return->originalDocument?->code ?: '-' }}</dd></div>
                        <div><dt>{{ __('ui.inventory_returns.partner') }}</dt><dd>{{ $return->partner?->name ?: '-' }}</dd></div>
                        <div><dt>{{ __('ui.inventory_returns.return_date') }}</dt><dd>{{ $return->return_date?->format('d/m/Y') ?: '-' }}</dd></div>
                        <div><dt>{{ __('ui.inventory_returns.quantity') }}</dt><dd>{{ (int) ($return->quantity_total ?? 0) }}</dd></div>
                    </dl>
                    <a class="button" href="{{ route('inventory-returns.show', $return) }}">{{ __('ui.actions.view') }}</a>
                </article>
            @empty
                <p class="muted">{{ __('ui.inventory_returns.empty') }}</p>
            @endforelse
        </div>
        {{ $returns->links() }}
    </section>
</div>
@endsection
