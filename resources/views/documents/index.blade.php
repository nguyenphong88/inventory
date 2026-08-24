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
    $financialsHidden = $hideFinancials ?? false;
    $desktopColumnCount = 5 + ($type !== 'quotation' && config('inventory.warehouses_enabled') ? 1 : 0) + ($financialsHidden ? 0 : 2) + ($showFulfillmentUi ? 1 : 0);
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

@if(!$financialsHidden && $type === 'sale' && isset($saleUserStats) && $saleUserStats->isNotEmpty())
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
                    @if(!$financialsHidden)<th>{{ $type === 'quotation' ? __('ui.documents.validity') : __('ui.documents.payment') }}</th>@endif
                    @if($showFulfillmentUi)<th>{{ __('ui.warehouse_fulfillment.internal_status') }}</th>@endif
                    @if(!$financialsHidden)<th>{{ __('ui.documents.total_amount') }}</th>@endif
                    <th>{{ __('ui.documents.creator') }}</th>
                    <th>{{ __('ui.actions.actions') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse($documents as $document)
                @php
                    $paymentStatus = $type === 'quotation' ? null : $document->paymentStatusKey();
                    $statusText = '';
                    if (! $financialsHidden) {
                        $statusText = $type === 'quotation'
                            ? ($document->valid_until?->isPast() ? __('ui.documents.expired') : __('ui.documents.valid_until', ['date' => $document->valid_until?->format('d/m/Y')]))
                            : ($paymentStatus === 'paid'
                                ? __('ui.documents.paid')
                                : (($paymentStatus === 'overdue' || ($document->due_date && $document->due_date->isPast()))
                                    ? __('ui.documents.overdue')
                                    : __('ui.documents.remaining_debt', ['amount' => $money(max(0, $document->grand_total - $document->paid_amount))])));
                    }
                    $statusClass = $financialsHidden ? '' : ($type === 'quotation'
                        ? ($document->valid_until?->isPast() ? 'overdue' : 'paid')
                        : $paymentStatus);
                @endphp
                <tr>
                    <td>{{ $document->code }}</td>
                    <td>
                        {{ $document->document_date->format('d/m/Y') }}
                        <small class="document-updated-at">{{ __('ui.documents.latest_update', ['time' => $document->updated_at?->format('d/m/Y H:i:s')]) }}</small>
                    </td>
                    <td>{{ $document->partner?->name }}</td>
                    @if($type !== 'quotation' && config('inventory.warehouses_enabled'))<td>{{ $document->warehouse?->name ?: '-' }}</td>@endif
                    @if(!$financialsHidden)<td><span class="status {{ $statusClass }}">{{ $statusText }}</span></td>@endif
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
                    @if(!$financialsHidden)<td>
                        {{ $money($document->grand_total) }}
                        @if($type === 'sale')
                            <small class="document-commercial-status">{{ match($document->commercialSaleStatus()) { 'returned_full' => __('ui.documents.commercial_status_returned_full'), 'returned_partial' => __('ui.documents.commercial_status_returned_partial'), default => __('ui.documents.commercial_status_sold') } }}</small>
                        @endif
                    </td>@endif
                    <td>{{ $document->creator?->name }}</td>
                    <td class="row-actions document-actions">
                        <details class="action-menu" name="document-action-menu" data-document-action-menu data-document-id="{{ $document->id }}">
                            <summary role="button" aria-expanded="false" aria-haspopup="menu" aria-controls="document-action-menu-panel-desktop-{{ $document->id }}" data-document-action-trigger data-document-id="{{ $document->id }}" aria-label="{{ __('ui.actions.actions') }}: {{ $document->code }}">{{ __('ui.actions.actions') }}</summary>
                            <div id="document-action-menu-panel-desktop-{{ $document->id }}" class="action-menu-panel" role="menu" aria-label="{{ __('ui.actions.actions') }}: {{ $document->code }}" data-document-action-panel data-document-id="{{ $document->id }}">
                                @include('documents.partials.actions', ['document' => $document, 'type' => $type])
                            </div>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $desktopColumnCount }}">{{ __('ui.documents.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="compact-mobile-list">
        @forelse($documents as $document)
            @php
                $paymentStatus = $type === 'quotation' ? null : $document->paymentStatusKey();
                $statusText = '';
                if (! $financialsHidden) {
                    $statusText = $type === 'quotation'
                        ? ($document->valid_until?->isPast() ? __('ui.documents.expired') : __('ui.documents.valid_until', ['date' => $document->valid_until?->format('d/m/Y')]))
                        : ($paymentStatus === 'paid'
                            ? __('ui.documents.paid')
                            : (($paymentStatus === 'overdue' || ($document->due_date && $document->due_date->isPast()))
                                ? __('ui.documents.overdue')
                                : __('ui.documents.remaining_debt', ['amount' => $money(max(0, $document->grand_total - $document->paid_amount))])));
                }
                $statusClass = $financialsHidden ? '' : ($type === 'quotation'
                    ? ($document->valid_until?->isPast() ? 'overdue' : 'paid')
                    : $paymentStatus);
            @endphp
            <article class="compact-mobile-item document-mobile-card">
                <div class="compact-mobile-summary">
                    <button type="button" class="compact-expand" aria-expanded="false" aria-controls="document-detail-{{ $document->id }}">+</button>
                    <div class="compact-mobile-main">
                        <a class="compact-mobile-title" href="{{ route('documents.show', [$type, $document]) }}">{{ $document->code }}</a>
                        <small>{{ $document->document_date->format('d/m/Y') }} - {{ $document->partner?->name ?: '-' }}</small>
                        <small class="document-updated-at">{{ __('ui.documents.latest_update', ['time' => $document->updated_at?->format('d/m/Y H:i:s')]) }}</small>
                    </div>
                    @if(!$financialsHidden)<span class="status {{ $statusClass }} document-mobile-status">{{ $statusText }}</span>@endif
                    <details class="action-menu mobile-action-menu compact-mobile-action" name="document-action-menu" data-document-action-menu data-document-id="{{ $document->id }}">
                        <summary role="button" aria-expanded="false" aria-haspopup="menu" aria-controls="document-action-menu-panel-mobile-{{ $document->id }}" data-document-action-trigger data-document-id="{{ $document->id }}" aria-label="{{ __('ui.actions.actions') }}: {{ $document->code }}">&#8942;</summary>
                        <div id="document-action-menu-panel-mobile-{{ $document->id }}" class="action-menu-panel" role="menu" aria-label="{{ __('ui.actions.actions') }}: {{ $document->code }}" data-document-action-panel data-document-id="{{ $document->id }}">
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
                    @if(!$financialsHidden)<div><dt>{{ __('ui.documents.total_amount') }}</dt><dd>{{ $money($document->grand_total) }}</dd></div>@endif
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
const documentActionMenus = [...document.querySelectorAll('[data-document-action-menu]')];
const actionMenuSafeInset = 8;
const closeDocumentActionMenu = menu => {
    menu.open = false;
    menu.classList.remove('is-viewport-menu');
    menu.querySelector(':scope > summary')?.setAttribute('aria-expanded', 'false');
};
const placeDocumentActionMenu = menu => {
    if (!menu.open) return;
    const summary = menu.querySelector(':scope > summary');
    const panel = menu.querySelector(':scope > .action-menu-panel');
    if (!summary || !panel) return;
    menu.classList.add('is-viewport-menu');
    const summaryRect = summary.getBoundingClientRect();
    const viewportWidth = document.documentElement.clientWidth;
    const visualViewport = window.visualViewport;
    const viewportTop = visualViewport?.offsetTop || 0;
    const viewportHeight = visualViewport?.height || window.innerHeight;
    const viewportBottom = viewportTop + viewportHeight - actionMenuSafeInset;
    const mobileMenuMaxWidth = Math.max(164, viewportWidth - 192);
    menu.style.setProperty('--document-action-menu-max-width', `${Math.round(viewportWidth <= 700 ? mobileMenuMaxWidth : viewportWidth - 16)}px`);
    const panelWidth = Math.min(panel.offsetWidth || 164, viewportWidth - 16);
    const left = viewportWidth <= 700
        ? actionMenuSafeInset
        : Math.max(actionMenuSafeInset, Math.min(summaryRect.right - panelWidth, viewportWidth - panelWidth - actionMenuSafeInset));
    const viewportInnerHeight = Math.max(44, viewportBottom - viewportTop - actionMenuSafeInset);
    menu.style.setProperty('--document-action-menu-left', `${Math.round(left)}px`);
    menu.style.setProperty('--document-action-menu-max-height', `${Math.round(viewportInnerHeight)}px`);
    menu.style.setProperty('--document-action-menu-top', `${Math.round(Math.max(viewportTop + actionMenuSafeInset, summaryRect.bottom + 6))}px`);

    const panelHeight = panel.getBoundingClientRect().height;
    const belowTop = summaryRect.bottom + 6;
    const aboveSpace = summaryRect.top - viewportTop - actionMenuSafeInset - 6;
    const belowSpace = viewportBottom - belowTop;
    const opensAbove = panelHeight > belowSpace && aboveSpace >= belowSpace;
    const availableHeight = Math.max(44, opensAbove ? aboveSpace : belowSpace);
    const top = opensAbove
        ? Math.max(viewportTop + actionMenuSafeInset, summaryRect.top - Math.min(panelHeight, availableHeight) - 6)
        : Math.max(viewportTop + actionMenuSafeInset, belowTop);
    const finalAvailableHeight = Math.max(44, Math.floor(Math.min(availableHeight, viewportBottom - top)));
    menu.style.setProperty('--document-action-menu-max-height', `${finalAvailableHeight}px`);
    menu.style.setProperty('--document-action-menu-top', `${Math.floor(top)}px`);
    requestAnimationFrame(() => {
        if (!menu.open) return;
        const finalRect = panel.getBoundingClientRect();
        if (finalRect.bottom <= viewportBottom) return;
        const correctedTop = Math.max(viewportTop + actionMenuSafeInset, Math.floor(finalRect.top - (finalRect.bottom - viewportBottom) - 1));
        menu.style.setProperty('--document-action-menu-top', `${correctedTop}px`);
        menu.style.setProperty('--document-action-menu-max-height', `${Math.max(44, Math.floor(viewportBottom - correctedTop))}px`);
    });
};
documentActionMenus.forEach(menu => {
    const trigger = menu.querySelector(':scope > summary');
    trigger?.addEventListener('click', event => {
        event.preventDefault();
        menu.open = !menu.open;
    });
    menu.addEventListener('toggle', () => {
    trigger?.setAttribute('aria-expanded', String(menu.open));
    if (!menu.open) {
        menu.classList.remove('is-viewport-menu');
        return;
    }
    documentActionMenus.filter(other => other !== menu).forEach(closeDocumentActionMenu);
    requestAnimationFrame(() => requestAnimationFrame(() => placeDocumentActionMenu(menu)));
    });
});
document.addEventListener('click', event => documentActionMenus.forEach(menu => {
    if (menu.open && !menu.contains(event.target)) closeDocumentActionMenu(menu);
}));
document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    const openMenu = documentActionMenus.find(menu => menu.open);
    if (!openMenu) return;
    event.preventDefault();
    closeDocumentActionMenu(openMenu);
    openMenu.querySelector(':scope > summary')?.focus();
});
window.addEventListener('resize', () => documentActionMenus.filter(menu => menu.open).forEach(placeDocumentActionMenu));
document.addEventListener('scroll', () => documentActionMenus.filter(menu => menu.open).forEach(closeDocumentActionMenu), true);
window.visualViewport?.addEventListener('resize', () => documentActionMenus.filter(menu => menu.open).forEach(placeDocumentActionMenu));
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
