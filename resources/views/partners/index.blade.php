@extends('layouts.app')
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-catalog-v2.css') }}?v={{ filemtime(public_path('css/graphite-catalog-v2.css')) }}">@endpush
@section('title', __('ui.partners_page.title'))
@section('content')
@php
    $currentUser = auth()->user();
    $roleLabels = [
        'supplier' => __('ui.partners_page.role_supplier'),
        'customer' => __('ui.partners_page.role_customer'),
        'both' => __('ui.partners_page.role_both'),
    ];
@endphp
<div class="graphite-module graphite-partners">
<div class="topbar partner-topbar">
    <h1>{{ request('role') === 'customer' ? __('ui.partners_page.customers') : (request('role') === 'supplier' ? __('ui.partners_page.suppliers') : __('ui.partners_page.title')) }}</h1>
    @if($currentUser?->canDo('partners', 'create'))
        <div class="partner-header-actions">
            <a class="button primary" href="{{ route('partners.create') }}"><span aria-hidden="true">+</span> {{ __('ui.partners_page.create') }}</a>
        </div>
    @endif
</div>

<section class="panel partner-browser">
    <form class="partner-search" method="GET">
        @if(request('role'))<input type="hidden" name="role" value="{{ request('role') }}">@endif
        <label class="sr-only" for="partner-search-input">{{ __('ui.partners_page.search') }}</label>
        <div class="partner-search-input">
            <input id="partner-search-input" name="q" value="{{ request('q') }}" list="partner-suggestions" placeholder="{{ __('ui.partners_page.search_placeholder') }}" autocomplete="off">
            <button class="partner-search-button" type="submit" aria-label="{{ __('ui.partners_page.search') }}" title="{{ __('ui.partners_page.search') }}">&#8981;</button>
        </div>
        <datalist id="partner-suggestions">
            @foreach($suggestions as $item)
                <option value="{{ $item->name }}">{{ $item->phone }}</option>
                <option value="{{ $item->phone }}">{{ $item->name }}</option>
            @endforeach
        </datalist>
        @if(request('q'))
            <a class="button partner-reset" href="{{ route('partners.index', request('role') ? ['role' => request('role')] : []) }}">{{ __('ui.actions.reload') }}</a>
        @endif
    </form>

    <div class="list-tools">@include('partials.per-page')</div>

    <div class="partner-desktop-table">
        <table>
            <thead>
                <tr>
                    <th>{{ __('ui.partners_page.name') }}</th>
                    <th>{{ __('ui.partners_page.role') }}</th>
                    <th>{{ __('ui.partners_page.type') }}</th>
                    <th>{{ __('ui.partners_page.phone') }}</th>
                    <th>{{ __('ui.partners_page.address') }}</th>
                    <th>{{ __('ui.partners_page.sales_revenue') }}</th>
                    <th>{{ __('ui.actions.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($partners as $partner)
                    <tr>
                        <td>{{ $partner->name }}</td>
                        <td>{{ $roleLabels[$partner->role] ?? __('ui.common.not_available') }}</td>
                        <td>{{ $partner->type === 'company' ? __('ui.partners_page.company') : __('ui.partners_page.individual') }}</td>
                        <td>{{ $partner->phone }}</td>
                        <td>{{ $partner->address }}</td>
                        <td>{{ number_format($partner->sales_revenue ?? 0, 0, ',', '.') }}{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</td>
                        <td class="row-actions">
                            @if($currentUser?->canDo('partners', 'edit'))
                                <a class="button" href="{{ route('partners.edit', $partner) }}">{{ __('ui.actions.edit') }}</a>
                            @endif
                            @if($currentUser?->canDo('partners', 'delete'))
                                <form method="POST" action="{{ route('partners.destroy', $partner) }}" onsubmit="return confirm(@js(__('ui.partners_page.delete_confirm')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="danger-button">{{ __('ui.actions.delete') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">{{ __('ui.partners_page.no_results') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="partner-mobile-list">
        @forelse($partners as $partner)
            <article class="partner-mobile-item">
                <div class="partner-mobile-summary">
                    <button type="button" class="partner-expand" aria-expanded="false" aria-controls="partner-detail-{{ $partner->id }}" title="{{ __('ui.actions.view') }}">+</button>
                    <div class="partner-mobile-id">{{ $partner->id }}</div>
                    @if($currentUser?->canDo('partners', 'edit'))
                        <a class="partner-mobile-name" href="{{ route('partners.edit', $partner) }}">{{ $partner->name }}</a>
                    @else
                        <span class="partner-mobile-name">{{ $partner->name }}</span>
                    @endif
                    <div class="partner-mobile-actions">
                        @if($currentUser?->canDo('partners', 'edit'))
                            <a class="partner-icon-button edit" href="{{ route('partners.edit', $partner) }}" aria-label="{{ __('ui.partners_page.edit_partner', ['name' => $partner->name]) }}" title="{{ __('ui.actions.edit') }}">{{ __('ui.actions.edit') }}</a>
                        @endif
                        @if($currentUser?->canDo('partners', 'delete'))
                            <form method="POST" action="{{ route('partners.destroy', $partner) }}" onsubmit="return confirm(@js(__('ui.partners_page.delete_confirm')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="partner-icon-button delete" aria-label="{{ __('ui.partners_page.delete_partner', ['name' => $partner->name]) }}" title="{{ __('ui.actions.delete') }}">{{ __('ui.actions.delete') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
                <dl class="partner-mobile-detail" id="partner-detail-{{ $partner->id }}" hidden>
                    <div><dt>{{ __('ui.partners_page.role') }}</dt><dd>{{ $roleLabels[$partner->role] ?? __('ui.common.not_available') }}</dd></div>
                    <div><dt>{{ __('ui.partners_page.partner_type') }}</dt><dd>{{ $partner->type === 'company' ? __('ui.partners_page.company') : __('ui.partners_page.individual') }}</dd></div>
                    <div><dt>{{ __('ui.partners_page.phone') }}</dt><dd><a href="tel:{{ $partner->phone }}">{{ $partner->phone }}</a></dd></div>
                    <div><dt>{{ __('ui.partners_page.address') }}</dt><dd>{{ $partner->address }}</dd></div>
                    @if($partner->type === 'company')
                        <div><dt>{{ __('ui.partners_page.tax_code') }}</dt><dd>{{ $partner->tax_code ?: '-' }}</dd></div>
                        <div><dt>{{ __('ui.partners_page.representative') }}</dt><dd>{{ $partner->representative ?: '-' }}</dd></div>
                        <div><dt>{{ __('ui.partners_page.invoice_email') }}</dt><dd>{{ $partner->invoice_email ?: '-' }}</dd></div>
                        <div><dt>{{ __('ui.partners_page.tax_status') }}</dt><dd>{{ $partner->tax_status ?: __('ui.partners_page.not_looked_up') }}</dd></div>
                        <div><dt>{{ __('ui.partners_page.lookup_source') }}</dt><dd>{{ $partner->tax_lookup_source ?: '-' }}@if($partner->tax_lookup_at) - {{ $partner->tax_lookup_at->format('d/m/Y H:i') }}@endif</dd></div>
                    @endif
                    <div><dt>{{ __('ui.partners_page.sales_revenue') }}</dt><dd>{{ number_format($partner->sales_revenue ?? 0, 0, ',', '.') }}{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</dd></div>
                </dl>
            </article>
        @empty
            <p class="partner-empty">{{ __('ui.partners_page.no_results') }}</p>
        @endforelse
    </div>

    <div class="partner-pagination">{{ $partners->links() }}</div>
</section>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.partner-expand').forEach(button => button.addEventListener('click', () => {
    const detail = document.getElementById(button.getAttribute('aria-controls'));
    const open = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!open));
    button.textContent = open ? '+' : '-';
    detail.hidden = open;
}));
</script>
@endpush

