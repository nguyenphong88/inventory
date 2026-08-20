@extends('layouts.app')
@php
    $pageTitle = match($type) {
        'purchase' => __('ui.documents.purchase_page_title'),
        'quotation' => __('ui.documents.quotation_page_title'),
        default => __('ui.documents.sale_page_title'),
    };
    $heading = match($type) {
        'purchase' => __('ui.documents.purchase_heading'),
        'quotation' => __('ui.documents.quotation_heading'),
        default => __('ui.documents.sale_heading'),
    };
    $partnerLabel = $type === 'purchase' ? __('ui.documents.supplier') : __('ui.documents.customer');
    $showFulfillmentUi = $type === 'sale'
        && config('inventory.sale_fulfillment_mode', 'direct') === 'warehouse';
    $currentUser = auth()->user();
    $warehouseProfile = !$currentUser?->isAdmin() && $currentUser?->permissionRole() === 'warehouse';
    $money = fn ($amount) => number_format((float) $amount, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix'));
    $dateDisplay = static function ($value): string {
        $value = (string) $value;
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts)
            ? "{$parts[3]}/{$parts[2]}/{$parts[1]}"
            : $value;
    };
@endphp
@section('title', $pageTitle)
@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">
@endpush
@section('content')
<x-v2.page :title="$heading">
<x-slot:actions>
    @if($currentUser?->canDo($type, 'create') && !($type === 'sale' && $warehouseProfile))
    <a class="button primary" href="{{ route('documents.create', $type) }}">+ {{ $type === 'quotation' ? __('ui.documents.create_quotation') : __('ui.documents.create_document') }}</a>
    @endif
</x-slot:actions>

<x-v2.filter-bar class="document-filter-bar" method="GET">
    <x-v2.field :label="__('ui.documents.from_date')" for="document-date-from">
        <x-date-control wrapper-class="date-input-pair filter-date-pair" data-filter-date-picker name="date_from" value="{{ request('date_from') }}" aria-label="{{ __('ui.documents.from_date') }}">
            <x-slot:display><input id="document-date-from" data-filter-date-display inputmode="numeric" placeholder="dd/mm/yyyy" value="{{ $dateDisplay(request('date_from')) }}"></x-slot:display>
        </x-date-control>
    </x-v2.field>
    <x-v2.field :label="__('ui.documents.to_date')" for="document-date-to">
        <x-date-control wrapper-class="date-input-pair filter-date-pair" data-filter-date-picker name="date_to" value="{{ request('date_to') }}" aria-label="{{ __('ui.documents.to_date') }}">
            <x-slot:display><input id="document-date-to" data-filter-date-display inputmode="numeric" placeholder="dd/mm/yyyy" value="{{ $dateDisplay(request('date_to')) }}"></x-slot:display>
        </x-date-control>
    </x-v2.field>
    <x-v2.field :label="__('ui.documents.search_document')" for="document-search">
        <input id="document-search" name="q" value="{{ request('q') }}" list="document-suggestions" placeholder="{{ __('ui.documents.search_placeholder') }}" autocomplete="off">
        <datalist id="document-suggestions">
            @foreach($suggestions as $item)
                <option value="{{ $item->code }}">{{ $item->partner?->name }}</option>
                <option value="{{ $item->partner?->name }}">{{ $item->code }}</option>
            @endforeach
        </datalist>
    </x-v2.field>
    @if($showFulfillmentUi)
        <x-v2.field :label="__('ui.warehouse_fulfillment.internal_status')" for="document-fulfillment-status"><select id="document-fulfillment-status" name="fulfillment_status"><option value="">{{ __('ui.common.all') }}</option>@foreach(['pending','picking','ready','returned','fulfilled'] as $fulfillmentStatus)<option value="{{ $fulfillmentStatus }}" @selected(request('fulfillment_status') === $fulfillmentStatus)>{{ __('ui.warehouse_fulfillment.status_'.$fulfillmentStatus) }}</option>@endforeach</select></x-v2.field>
    @endif
    <x-slot:actions>
        <button class="primary">{{ __('ui.documents.search') }}</button>
        @if(request('q') || request('status') || ($showFulfillmentUi && request('fulfillment_status')) || request('date_from') || request('date_to'))
            <a class="button" href="{{ route('documents.index', $type) }}">{{ __('ui.documents.clear_filter') }}</a>
        @endif
    </x-slot:actions>
</x-v2.filter-bar>

@if($type === 'sale' && isset($saleUserStats) && $saleUserStats->isNotEmpty())
    <x-v2.panel class="sales-user-stats" :title="__('ui.documents.sales_by_user')">
        <div class="sales-user-grid">
            @php
                $sellerBaseQuery = request()->except(['page', 'created_by']);
                $allSellerDocumentCount = $saleUserStats->sum('document_count');
                $allSellerAmount = $saleUserStats->sum('total_amount');
            @endphp
            <a class="sales-user-card {{ empty($selectedSellerId) ? 'is-active' : '' }}"
               href="{{ route('documents.index', ['type' => $type] + $sellerBaseQuery) }}"
               @if(empty($selectedSellerId)) aria-current="page" @endif>
                <span>{{ __('ui.documents.all_sellers') }}</span>
                <strong>{{ __('ui.documents.orders_count', ['count' => number_format($allSellerDocumentCount, 0, ',', '.')]) }}</strong>
                <small>{{ $money($allSellerAmount) }}</small>
            </a>
            @foreach($saleUserStats as $stat)
                <a class="sales-user-card {{ (int) $selectedSellerId === (int) $stat->user_id ? 'is-active' : '' }}"
                   href="{{ route('documents.index', ['type' => $type] + $sellerBaseQuery + ['created_by' => $stat->user_id]) }}"
                   @if((int) $selectedSellerId === (int) $stat->user_id) aria-current="page" @endif>
                    <span>{{ $stat->user_name ?: __('ui.documents.unknown_user') }}</span>
                    <strong>{{ __('ui.documents.orders_count', ['count' => number_format($stat->document_count, 0, ',', '.')]) }}</strong>
                    <small>{{ $money($stat->total_amount) }}</small>
                </a>
            @endforeach
        </div>
    </x-v2.panel>
@endif

<x-v2.panel class="compact-browser document-list-panel v2-table-panel">
    <div class="list-tools v2-list-tools">@include('partials.per-page')</div>

    <div class="compact-desktop-table v2-table-frame">
        <table>
            <thead>
                <tr>
                    <th>{{ __('ui.documents.code') }}</th>
                    <th>{{ __('ui.documents.date') }}</th>
                    <th>{{ $partnerLabel }}</th>
                    @if($type !== 'quotation' && config('inventory.warehouses_enabled'))<th>{{ __('ui.documents.warehouse') }}</th>@endif
                    <th>{{ $type === 'quotation' ? __('ui.documents.validity') : __('ui.documents.payment') }}</th>
                    @if($showFulfillmentUi)<th>{{ __('ui.warehouse_fulfillment.internal_status') }}</th>@endif
                    <th>{{ __('ui.documents.total_amount') }}</th>
                    <th>{{ __('ui.documents.creator') }}</th>
                    <th>{{ __('ui.actions.actions') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse($documents as $document)
                @php
                    $statusText = $type === 'quotation'
                        ? ($document->valid_until?->isPast() ? __('ui.documents.expired') : __('ui.documents.valid_until', ['date' => $document->valid_until?->format('d/m/Y')]))
                        : ($document->payment_status === 'paid'
                            ? __('ui.documents.paid')
                            : (($document->due_date && $document->due_date->isPast())
                                ? __('ui.documents.overdue')
                                : __('ui.documents.remaining_debt', ['amount' => $money(max(0, $document->grand_total - $document->paid_amount))])));
                    $statusClass = $type === 'quotation'
                        ? ($document->valid_until?->isPast() ? 'overdue' : 'paid')
                        : $document->payment_status;
                @endphp
                <tr>
                    <td>{{ $document->code }}</td>
                    <td>
                        {{ $document->document_date->format('d/m/Y') }}
                        <small class="document-updated-at">{{ __('ui.documents.latest_update', ['time' => $document->updated_at?->format('d/m/Y H:i:s')]) }}</small>
                    </td>
                    <td>{{ $document->partner?->name }}</td>
                    @if($type !== 'quotation' && config('inventory.warehouses_enabled'))<td>{{ $document->warehouse?->name ?: '-' }}</td>@endif
                    <td><span class="status {{ $statusClass }}">{{ $statusText }}</span></td>
                    @if($showFulfillmentUi)
                        <td>
                            @if($document->fulfillment_mode === 'warehouse')
                                <span class="status fulfillment-{{ $document->fulfillment_status }}">
                                    {{ __('ui.warehouse_fulfillment.status_'.$document->fulfillment_status) }}
                                </span>
                            @else
                                {{ __('ui.warehouse_fulfillment.direct_mode') }}
                            @endif
                        </td>
                    @endif
                    <td>
                        {{ $money($document->grand_total) }}
                        @if($type === 'sale')
                            <small class="document-commercial-status">{{ match($document->commercialSaleStatus()) { 'returned_full' => __('ui.documents.commercial_status_returned_full'), 'returned_partial' => __('ui.documents.commercial_status_returned_partial'), default => __('ui.documents.commercial_status_sold') } }}</small>
                        @endif
                    </td>
                    <td>{{ $document->creator?->name }}</td>
                    <td class="row-actions document-actions">
                        <details class="action-menu" name="document-action-menu">
                            <summary>{{ __('ui.actions.actions') }}</summary>
                            <div class="action-menu-panel">
                                @include('documents.partials.actions', ['document' => $document, 'type' => $type])
                            </div>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ 8 + ($showFulfillmentUi ? 1 : 0) }}">{{ __('ui.documents.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="compact-mobile-list">
        @forelse($documents as $document)
            @php
                $statusText = $type === 'quotation'
                    ? ($document->valid_until?->isPast() ? __('ui.documents.expired') : __('ui.documents.valid_until', ['date' => $document->valid_until?->format('d/m/Y')]))
                    : ($document->payment_status === 'paid'
                        ? __('ui.documents.paid')
                        : (($document->due_date && $document->due_date->isPast())
                            ? __('ui.documents.overdue')
                            : __('ui.documents.remaining_debt', ['amount' => $money(max(0, $document->grand_total - $document->paid_amount))])));
                $statusClass = $type === 'quotation'
                    ? ($document->valid_until?->isPast() ? 'overdue' : 'paid')
                    : $document->payment_status;
            @endphp
            <article class="compact-mobile-item">
                <div class="compact-mobile-summary">
                    <button type="button" class="compact-expand" aria-expanded="false" aria-controls="document-detail-{{ $document->id }}">+</button>
                    <div class="compact-mobile-main">
                        <a class="compact-mobile-title" href="{{ route('documents.show', [$type, $document]) }}">{{ $document->code }}</a>
                        <small>{{ $document->document_date->format('d/m/Y') }} - {{ $document->partner?->name ?: '-' }}</small>
                        <small class="document-updated-at">{{ __('ui.documents.latest_update', ['time' => $document->updated_at?->format('d/m/Y H:i:s')]) }}</small>
                    </div>
                    <span class="status {{ $statusClass }}">{{ $statusText }}</span>
                    <details class="action-menu mobile-action-menu compact-mobile-action" name="document-action-menu">
                        <summary aria-label="{{ __('ui.actions.actions') }}">&#8942;</summary>
                        <div class="action-menu-panel">
                            @include('documents.partials.actions', ['document' => $document, 'type' => $type])
                        </div>
                    </details>
                </div>
                <dl class="compact-mobile-detail" id="document-detail-{{ $document->id }}" hidden>
                    <div><dt>{{ $partnerLabel }}</dt><dd>{{ $document->partner?->name ?: '-' }}</dd></div>
                    @if($type !== 'quotation' && config('inventory.warehouses_enabled'))<div><dt>{{ __('ui.documents.warehouse') }}</dt><dd>{{ $document->warehouse?->name ?: '-' }}</dd></div>@endif
                    @if($showFulfillmentUi)
                        <div>
                            <dt>{{ __('ui.warehouse_fulfillment.internal_status') }}</dt>
                            <dd>
                                @if($document->fulfillment_mode === 'warehouse')
                                    <span class="status fulfillment-{{ $document->fulfillment_status }}">
                                        {{ __('ui.warehouse_fulfillment.status_'.$document->fulfillment_status) }}
                                    </span>
                                @else
                                    {{ __('ui.warehouse_fulfillment.direct_mode') }}
                                @endif
                            </dd>
                        </div>
                    @endif
                    <div><dt>{{ __('ui.documents.total_amount') }}</dt><dd>{{ $money($document->grand_total) }}</dd></div>
                    @if($type === 'sale')
                        <div><dt>{{ __('ui.documents.commercial_status') }}</dt><dd>{{ match($document->commercialSaleStatus()) { 'returned_full' => __('ui.documents.commercial_status_returned_full'), 'returned_partial' => __('ui.documents.commercial_status_returned_partial'), default => __('ui.documents.commercial_status_sold') } }}</dd></div>
                    @endif
                    <div><dt>{{ __('ui.documents.creator') }}</dt><dd>{{ $document->creator?->name ?: '-' }}</dd></div>
                </dl>
            </article>
        @empty
            <p class="compact-empty">{{ __('ui.documents.empty') }}</p>
        @endforelse
    </div>

    <x-v2.pagination :paginator="$documents" />
</x-v2.panel>
</x-v2.page>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.compact-expand').forEach(button => button.addEventListener('click', () => {
    const detail = document.getElementById(button.getAttribute('aria-controls'));
    const open = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!open));
    button.textContent = open ? '+' : '-';
    detail.hidden = open;
}));
document.querySelectorAll('.filter-date-pair').forEach(pair => {
    const display = pair.querySelector('[data-filter-date-display]');
    const picker = pair.querySelector('[data-filter-date-picker]');
    if (!display || !picker) return;
    const toDisplay = value => {
        const match = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
        return match ? `${match[3]}/${match[2]}/${match[1]}` : '';
    };
    const toPicker = value => {
        const match = String(value || '').trim().match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
        return match ? `${match[3]}-${match[2]}-${match[1]}` : '';
    };
    picker.addEventListener('change', () => { display.value = toDisplay(picker.value); });
    const syncPicker = () => { picker.value = toPicker(display.value); };
    display.addEventListener('change', syncPicker);
    display.addEventListener('blur', syncPicker);
});
</script>
@endpush
