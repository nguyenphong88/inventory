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
<style>
.compact-browser{padding:14px}
.compact-mobile-list{display:none}
.compact-mobile-item{border-bottom:1px solid var(--border)}
.compact-mobile-summary{display:grid;grid-template-columns:22px minmax(0,1fr) auto;align-items:center;gap:9px;min-height:58px;padding:9px 4px}
.compact-expand{border:0;background:transparent;color:var(--muted);padding:4px 0;font-size:15px}
.compact-mobile-main{min-width:0;display:grid;gap:3px}
.compact-mobile-title{min-width:0;color:var(--primary);text-decoration:none;line-height:1.35;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.compact-mobile-main small{color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.compact-mobile-detail{margin:0;padding:4px 8px 12px 38px}
.compact-mobile-detail>div{display:grid;grid-template-columns:minmax(112px,38%) minmax(0,1fr);gap:8px;padding:7px 0;border-bottom:1px solid var(--border)}
.compact-mobile-detail>div:last-child{border-bottom:0}
.compact-mobile-detail dt{font-weight:700;color:var(--muted);font-size:12px;text-transform:uppercase}
.compact-mobile-detail dd{margin:0;min-width:0;overflow-wrap:break-word}
.compact-mobile-detail-actions dd{display:block}
.sales-user-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;margin-top:10px}
.sales-user-card{border:1px solid var(--border);border-radius:8px;background:var(--surface-2);padding:12px;display:grid;gap:5px;color:inherit;text-decoration:none;transition:border-color .15s ease,box-shadow .15s ease,transform .15s ease}
.sales-user-card:hover,.sales-user-card:focus-visible{border-color:var(--primary);box-shadow:0 5px 16px rgba(15,23,42,.09);transform:translateY(-1px)}
.sales-user-card.is-active{border-color:var(--primary);box-shadow:0 0 0 2px color-mix(in srgb,var(--primary) 18%,transparent)}
.sales-user-card span{color:var(--muted)}
.sales-user-card strong{font-size:20px}
.document-updated-at{display:block;margin-top:3px;color:var(--muted);font-size:11px;font-style:italic;line-height:1.35;white-space:normal}
@media(max-width:700px){
    .document-filter-bar label,
    .document-filter-bar input[type="date"]{
        width:100%;
        min-width:0;
        max-width:100%;
        box-sizing:border-box;
    }
    .compact-browser .compact-desktop-table{display:none!important}
    .compact-browser .compact-mobile-list{display:block!important;border-top:1px solid var(--border)}
    .compact-browser table{display:table}
    .compact-browser .compact-mobile-summary{
        display:grid!important;
        grid-template-columns:22px minmax(0,1fr) auto;
        align-items:center;
        gap:9px;
        min-height:58px;
        padding:9px 4px;
    }
    .compact-browser .compact-mobile-title,
    .compact-browser .compact-mobile-main small{
        display:block;
        max-width:100%;
        overflow:hidden;
        text-overflow:ellipsis;
        white-space:nowrap;
        word-break:normal;
    }
    .compact-browser .compact-mobile-detail-actions dd>*{width:100%;min-width:0}
}
@media(min-width:701px){
    .compact-browser .compact-desktop-table{display:block!important}
    .compact-browser .compact-mobile-list{display:none!important}
}
</style>
@endpush
@section('content')
<div class="topbar document-topbar">
    <h1>{{ $heading }}</h1>
    <a class="button primary" href="{{ route('documents.create', $type) }}">+ {{ $type === 'quotation' ? __('ui.documents.create_quotation') : __('ui.documents.create_document') }}</a>
</div>

<form class="panel search-bar document-filter-bar" method="GET">
    <label>{{ __('ui.documents.from_date') }}
        <span class="date-input-pair filter-date-pair">
            <input data-filter-date-display inputmode="numeric" placeholder="dd/mm/yyyy" value="{{ $dateDisplay(request('date_from')) }}">
            <input data-filter-date-picker type="date" name="date_from" value="{{ request('date_from') }}" aria-label="{{ __('ui.documents.from_date') }}">
        </span>
    </label>
    <label>{{ __('ui.documents.to_date') }}
        <span class="date-input-pair filter-date-pair">
            <input data-filter-date-display inputmode="numeric" placeholder="dd/mm/yyyy" value="{{ $dateDisplay(request('date_to')) }}">
            <input data-filter-date-picker type="date" name="date_to" value="{{ request('date_to') }}" aria-label="{{ __('ui.documents.to_date') }}">
        </span>
    </label>
    <label>{{ __('ui.documents.search_document') }}
        <input name="q" value="{{ request('q') }}" list="document-suggestions" placeholder="{{ __('ui.documents.search_placeholder') }}" autocomplete="off">
        <datalist id="document-suggestions">
            @foreach($suggestions as $item)
                <option value="{{ $item->code }}">{{ $item->partner?->name }}</option>
                <option value="{{ $item->partner?->name }}">{{ $item->code }}</option>
            @endforeach
        </datalist>
    </label>
    <button class="primary">{{ __('ui.documents.search') }}</button>
    @if(request('q') || request('status') || request('date_from') || request('date_to'))
        <a class="button" href="{{ route('documents.index', $type) }}">{{ __('ui.documents.clear_filter') }}</a>
    @endif
</form>

@if($type === 'sale' && isset($saleUserStats) && $saleUserStats->isNotEmpty())
    <section class="panel sales-user-stats">
        <h2>{{ __('ui.documents.sales_by_user') }}</h2>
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
    </section>
@endif

<section class="panel compact-browser">
    <div class="list-tools">@include('partials.per-page')</div>

    <div class="compact-desktop-table">
        <table>
            <thead>
                <tr>
                    <th>{{ __('ui.documents.code') }}</th>
                    <th>{{ __('ui.documents.date') }}</th>
                    <th>{{ $partnerLabel }}</th>
                    @if($type !== 'quotation' && config('inventory.warehouses_enabled'))<th>{{ __('ui.documents.warehouse') }}</th>@endif
                    <th>{{ $type === 'quotation' ? __('ui.documents.validity') : __('ui.documents.payment') }}</th>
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
                    <td>{{ $money($document->grand_total) }}</td>
                    <td>{{ $document->creator?->name }}</td>
                    <td class="row-actions document-actions">
                        <details class="action-menu">
                            <summary>{{ __('ui.actions.actions') }}</summary>
                            <div class="action-menu-panel">
                                @include('documents.partials.actions', ['document' => $document, 'type' => $type])
                            </div>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">{{ __('ui.documents.empty') }}</td></tr>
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
                </div>
                <dl class="compact-mobile-detail" id="document-detail-{{ $document->id }}" hidden>
                    <div><dt>{{ $partnerLabel }}</dt><dd>{{ $document->partner?->name ?: '-' }}</dd></div>
                    @if($type !== 'quotation' && config('inventory.warehouses_enabled'))<div><dt>{{ __('ui.documents.warehouse') }}</dt><dd>{{ $document->warehouse?->name ?: '-' }}</dd></div>@endif
                    <div><dt>{{ __('ui.documents.total_amount') }}</dt><dd>{{ $money($document->grand_total) }}</dd></div>
                    <div><dt>{{ __('ui.documents.creator') }}</dt><dd>{{ $document->creator?->name ?: '-' }}</dd></div>
                    <div class="compact-mobile-detail-actions">
                        <dt>{{ __('ui.actions.actions') }}</dt>
                        <dd>
                            <details class="action-menu mobile-action-menu">
                                <summary>{{ __('ui.actions.actions') }}</summary>
                                <div class="action-menu-panel">
                                    @include('documents.partials.actions', ['document' => $document, 'type' => $type])
                                </div>
                            </details>
                        </dd>
                    </div>
                </dl>
            </article>
        @empty
            <p class="compact-empty">{{ __('ui.documents.empty') }}</p>
        @endforelse
    </div>

    {{ $documents->links() }}
</section>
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
