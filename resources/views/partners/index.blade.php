@extends('layouts.app')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">
<link rel="stylesheet" href="{{ asset('css/graphite-catalog-v2.css') }}?v={{ filemtime(public_path('css/graphite-catalog-v2.css')) }}">
@endpush
@section('title', __('ui.partners_page.title'))
@section('content')
@php
    $currentUser = auth()->user();
    $salesProfile = !$currentUser?->isAdmin() && $currentUser?->permissionRole() === 'sales';
    $roleLabels = [
        'supplier' => __('ui.partners_page.role_supplier'),
        'customer' => __('ui.partners_page.role_customer'),
        'both' => __('ui.partners_page.role_both'),
    ];
@endphp
@php($pagePartners = $partners->getCollection())
<x-v2.page class="graphite-partners graphite-list-page" :title="request('role') === 'customer' ? __('ui.partners_page.customers') : (request('role') === 'supplier' ? __('ui.partners_page.suppliers') : __('ui.partners_page.title'))">
    @if($currentUser?->canDo('partners', 'create'))
        <x-slot:actions>
        <x-v2.action-group>
            <a class="button primary" href="{{ route('partners.create') }}"><span aria-hidden="true">+</span> {{ __('ui.partners_page.create') }}</a>
        </x-v2.action-group>
        </x-slot:actions>
    @endif

<x-v2.panel class="partner-browser" body-class="partner-browser__body">
    <nav class="partner-role-tabs" aria-label="{{ __('ui.screen_copy.partner_role_filter') }}">
        <a class="{{ !request('role') ? 'is-active' : '' }}" href="{{ route('partners.index') }}">{{ __('ui.common.all') }}</a>
        <a class="{{ request('role') === 'customer' ? 'is-active' : '' }}" href="{{ route('partners.index', ['role' => 'customer']) }}">{{ __('ui.partners_page.customers') }}</a>
        <a class="{{ request('role') === 'supplier' ? 'is-active' : '' }}" href="{{ route('partners.index', ['role' => 'supplier']) }}">{{ __('ui.partners_page.suppliers') }}</a>
    </nav>
    <x-v2.filter-bar class="partner-search" method="GET">
        @if(request('role'))<input type="hidden" name="role" value="{{ request('role') }}">@endif
        <x-v2.field :label="__('ui.partners_page.search')" for="partner-search-input">
            <input id="partner-search-input" name="q" value="{{ request('q') }}" list="partner-suggestions" placeholder="{{ __('ui.partners_page.search_placeholder') }}" autocomplete="off">
        </x-v2.field>
        <datalist id="partner-suggestions">
            @foreach($suggestions as $item)
                <option value="{{ $item->name }}">{{ $item->phone }}</option>
                <option value="{{ $item->phone }}">{{ $item->name }}</option>
            @endforeach
        </datalist>
        <x-slot:actions>
            <button class="primary" type="submit">{{ __('ui.partners_page.search') }}</button>
        @if(request('q'))
            <a class="button partner-reset" href="{{ route('partners.index', request('role') ? ['role' => request('role')] : []) }}">{{ __('ui.actions.reload') }}</a>
        @endif
        </x-slot:actions>
    </x-v2.filter-bar>

    <div class="partner-workspace-v2">
    <aside class="partner-overview-v2">
        <div><h2>{{ __('ui.screen_copy.partner_overview') }}</h2><small>{{ __('ui.screen_copy.data_on_current_page') }}</small></div>
        <div class="partner-overview-grid"><div><span>{{ __('ui.screen_copy.total_results') }}</span><strong>{{ $partners->total() }}</strong></div><div><span>{{ __('ui.screen_copy.currently_shown') }}</span><strong>{{ $pagePartners->count() }}</strong></div><div><span>{{ __('ui.partners_page.customers') }}</span><strong>{{ $pagePartners->whereIn('role', ['customer', 'both'])->count() }}</strong></div><div><span>{{ __('ui.partners_page.suppliers') }}</span><strong>{{ $pagePartners->whereIn('role', ['supplier', 'both'])->count() }}</strong></div></div>
        <div class="partner-role-bars"><span><i style="--partner-width:{{ max(8, round($pagePartners->whereIn('role', ['customer', 'both'])->count() / max(1, $pagePartners->count()) * 100)) }}%"></i>{{ __('ui.partners_page.customers') }}</span><span><i style="--partner-width:{{ max(8, round($pagePartners->whereIn('role', ['supplier', 'both'])->count() / max(1, $pagePartners->count()) * 100)) }}%"></i>{{ __('ui.partners_page.suppliers') }}</span></div>
    </aside>
    <div class="partner-results-v2">
    <div class="list-tools">@include('partials.per-page')</div>

    <div class="partner-desktop-table v2-table-frame">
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
                            @if($currentUser?->canDo('partners', 'edit') && (!$salesProfile || !in_array($partner->role, ['supplier', 'both'], true)))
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
                <div class="partner-mobile-summary v2-mobile-row">
                    <button type="button" class="partner-expand" aria-expanded="false" aria-controls="partner-detail-{{ $partner->id }}" title="{{ __('ui.actions.view') }}">+</button>
                    <div class="partner-mobile-id">{{ $partner->id }}</div>
                    @if($currentUser?->canDo('partners', 'edit') && (!$salesProfile || !in_array($partner->role, ['supplier', 'both'], true)))
                        <a class="partner-mobile-name v2-mobile-row__identity" href="{{ route('partners.edit', $partner) }}">{{ $partner->name }}</a>
                    @else
                        <span class="partner-mobile-name v2-mobile-row__identity">{{ $partner->name }}</span>
                    @endif
                    <div class="partner-mobile-actions v2-mobile-row__actions">
                        @if($currentUser?->canDo('partners', 'edit') && (!$salesProfile || !in_array($partner->role, ['supplier', 'both'], true)))
                            <a class="partner-icon-button edit" href="{{ route('partners.edit', $partner) }}" aria-label="{{ __('ui.partners_page.edit_partner', ['name' => $partner->name]) }}" title="{{ __('ui.actions.edit') }}"><span aria-hidden="true">&#9998;</span></a>
                        @endif
                        @if($currentUser?->canDo('partners', 'delete'))
                            <form method="POST" action="{{ route('partners.destroy', $partner) }}" onsubmit="return confirm(@js(__('ui.partners_page.delete_confirm')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="partner-icon-button delete" aria-label="{{ __('ui.partners_page.delete_partner', ['name' => $partner->name]) }}" title="{{ __('ui.actions.delete') }}"><span aria-hidden="true">&#128465;</span></button>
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
    </div>
    </div>
</x-v2.panel>
</x-v2.page>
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

