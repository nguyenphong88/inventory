@extends('layouts.app')

@section('title', __('ui.warranty_index.title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush

@section('content')
<div class="graphite-module graphite-operations-v2 graphite-warranty graphite-list-page">
<div class="topbar">
    <h1>{{ __('ui.warranty_index.title') }}</h1>
    <div class="actions">
        <a class="button" href="{{ route('reports.index', ['type' => 'warranty']) }}">{{ __('ui.warranty_index.report') }}</a>
        <a class="button primary" href="{{ route('warranty-cases.create') }}">{{ __('ui.warranty_index.create') }}</a>
    </div>
</div>

<form class="panel search-bar" method="GET">
    <label>
        {{ __('ui.warranty_index.search_label') }}
        <input name="q" value="{{ request('q') }}" placeholder="{{ __('ui.warranty_index.search_placeholder') }}">
    </label>
    <label>
        {{ __('ui.warranty_index.status') }}
        <select name="status">
            <option value="">{{ __('ui.common.all') }}</option>
            @foreach($statuses as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <button type="submit" class="primary">{{ __('ui.actions.filter') }}</button>
</form>

<section class="panel mobile-table">
    <div class="list-tools">
        @include('partials.per-page')
    </div>
    <table>
        <thead>
            <tr>
                <th>{{ __('ui.warranty_index.code') }}</th>
                <th>{{ __('ui.warranty_index.received_date') }}</th>
                <th>{{ __('ui.warranty_index.product_serial') }}</th>
                <th>{{ __('ui.warranty_index.customer') }}</th>
                <th>{{ __('ui.warranty_index.type') }}</th>
                <th>{{ __('ui.warranty_index.status') }}</th>
                <th>{{ __('ui.warranty_index.assignee') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($cases as $case)
                <tr>
                    <td data-label="{{ __('ui.warranty_index.code') }}">
                        <a href="{{ route('warranty-cases.show', $case) }}">{{ $case->code }}</a>
                    </td>
                    <td data-label="{{ __('ui.warranty_index.received_date') }}">{{ $case->received_date->format('d/m/Y') }}</td>
                    <td data-label="{{ __('ui.warranty_index.product_serial') }}">
                        <div class="graphite-product-stack">
                            @foreach($case->items as $item)
                                <div class="graphite-product-cell">
                                    <x-product-thumbnail :product="$item->product" :size="40" />
                                    <span>{{ $item->product?->name }}<small>{{ $item->serial_text }}</small></span>
                                </div>
                            @endforeach
                        </div>
                    </td>
                    <td data-label="{{ __('ui.warranty_index.customer') }}">
                        {{ $case->customer_name }}
                        <small>{{ $case->customer_phone }}</small>
                    </td>
                    <td data-label="{{ __('ui.warranty_index.type') }}">
                        {{ $case->service_type === 'warranty' ? __('ui.warranty_show.service_warranty') : __('ui.warranty_show.service_repair') }}
                    </td>
                    <td data-label="{{ __('ui.warranty_index.status') }}">
                        <span class="status {{ in_array($case->status, ['returned', 'refunded']) ? 'paid' : (in_array($case->status, ['rejected', 'provider_rejected']) ? 'overdue' : 'unpaid') }}">
                            {{ $case->status === 'rejected' && $case->service_type === 'repair_service' ? __('ui.warranty_cases.status_repair_rejected') : ($statuses[$case->status] ?? $case->status) }}
                        </span>
                    </td>
                    <td data-label="{{ __('ui.warranty_index.assignee') }}">{{ $case->assignee?->name ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">{{ __('ui.warranty_index.empty') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    {{ $cases->links() }}
</section>
</div>
@endsection
