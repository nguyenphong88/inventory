@extends('layouts.app')

@section('title', __('ui.inventory_returns.list_title'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">
@endpush

@section('content')
<div class="graphite-module graphite-operations-v2 graphite-inventory-returns graphite-list-page">
    <div class="topbar">
        <div>
            <h1>{{ __('ui.inventory_returns.list_title') }}</h1>
            <p class="muted">{{ __('ui.inventory_returns.list_help') }}</p>
        </div>
        <div class="actions">
            @if(auth()->user()?->canDo('inventory', 'view_quarantine') || auth()->user()?->canDo('inventory', 'manage_defective'))
                <a class="button primary" href="{{ route('inventory.dispositions.index') }}">{{ __('ui.inventory_returns.inspect_returns') }}</a>
            @endif
            <a class="button" href="{{ route('inventory.index') }}">{{ __('ui.common.back') }}</a>
        </div>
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
        <label>{{ __('ui.inventory_returns.from_date') }}
            <x-date-control name="date_from" value="{{ old('date_from', $filters['date_from'] ?? '') }}" aria-label="{{ __('ui.inventory_returns.from_date') }}" />
            @error('date_from')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label>{{ __('ui.inventory_returns.to_date') }}
            <x-date-control name="date_to" value="{{ old('date_to', $filters['date_to'] ?? '') }}" aria-label="{{ __('ui.inventory_returns.to_date') }}" />
            @error('date_to')<small class="field-error">{{ $message }}</small>@enderror
        </label>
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
                        <a class="return-list-card__action" href="{{ route('inventory-returns.show', $return) }}" aria-label="{{ __('ui.actions.view') }} {{ $return->code }}" title="{{ __('ui.actions.view') }}">&#8594;</a>
                    </header>
                    <dl>
                        <div><dt>{{ __('ui.inventory_returns.type') }}</dt><dd>{{ $return->type === \App\Models\InventoryReturn::TYPE_SUPPLIER ? __('ui.inventory_returns.supplier_return') : __('ui.inventory_returns.customer_return') }}</dd></div>
                        <div><dt>{{ __('ui.inventory_returns.source_document') }}</dt><dd>{{ $return->originalDocument?->code ?: '-' }}</dd></div>
                        <div><dt>{{ __('ui.inventory_returns.partner') }}</dt><dd>{{ $return->partner?->name ?: '-' }}</dd></div>
                        <div><dt>{{ __('ui.inventory_returns.return_date') }}</dt><dd>{{ $return->return_date?->format('d/m/Y') ?: '-' }}</dd></div>
                        <div><dt>{{ __('ui.inventory_returns.quantity') }}</dt><dd>{{ (int) ($return->quantity_total ?? 0) }}</dd></div>
                    </dl>
                </article>
            @empty
                <p class="muted">{{ __('ui.inventory_returns.empty') }}</p>
            @endforelse
        </div>
        {{ $returns->links() }}
    </section>
</div>
@endsection
