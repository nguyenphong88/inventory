@extends('layouts.app')

@section('title', __('ui.vat_taxes.page_title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush

@section('content')
@php($currentUser = auth()->user())

<x-v2.page class="graphite-vat-taxes graphite-list-page" :title="__('ui.vat_taxes.page_title')" :description="__('ui.vat_taxes.description')">
    @if($currentUser?->canDo('product_categories', 'create'))
        <x-slot:actions><x-v2.action-group><a class="button primary" href="{{ route('vat-taxes.create') }}">{{ __('ui.vat_taxes.create') }}</a></x-v2.action-group></x-slot:actions>
    @endif

<x-v2.panel class="vat-tax-list">
    <div class="list-tools">
        @include('partials.per-page')
    </div>

    <x-v2.responsive-list :label="__('ui.vat_taxes.page_title')">
    <table>
        <thead>
            <tr>
                <th>{{ __('ui.vat_taxes.name') }}</th>
                <th>{{ __('ui.vat_taxes.rate') }}</th>
                <th>{{ __('ui.vat_taxes.applied_categories') }}</th>
                <th>{{ __('ui.vat_taxes.status') }}</th>
                <th>{{ __('ui.common.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($taxes as $tax)
                <tr>
                    <td data-label="{{ __('ui.vat_taxes.name') }}"><strong>{{ $tax->name }}</strong></td>
                    <td data-label="{{ __('ui.vat_taxes.rate') }}">{{ rtrim(rtrim(number_format((float) $tax->rate, 2, ',', '.'), '0'), ',') }}%</td>
                    <td data-label="{{ __('ui.vat_taxes.applied_categories') }}">{{ $tax->categories_count }}</td>
                    <td data-label="{{ __('ui.vat_taxes.status') }}"><span class="status {{ $tax->active ? 'paid' : '' }}">{{ $tax->active ? __('ui.vat_taxes.active') : __('ui.vat_taxes.inactive') }}</span></td>
                    <td class="row-actions" data-label="{{ __('ui.common.actions') }}">
                        @if($currentUser?->canDo('product_categories', 'edit'))
                            <a class="button vat-tax-icon-button edit" href="{{ route('vat-taxes.edit', $tax) }}" aria-label="{{ __('ui.common.edit') }} {{ $tax->name }}" title="{{ __('ui.common.edit') }}"><span aria-hidden="true">&#9998;</span><span class="vat-tax-action-label">{{ __('ui.common.edit') }}</span></a>
                        @endif
                        @if($currentUser?->canDo('product_categories', 'delete'))
                            <form method="POST" action="{{ route('vat-taxes.destroy', $tax) }}" onsubmit="return confirm('{{ __('ui.vat_taxes.delete_confirm') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="danger-button vat-tax-icon-button delete" aria-label="{{ __('ui.common.delete') }} {{ $tax->name }}" title="{{ __('ui.common.delete') }}"><span aria-hidden="true">&#128465;</span><span class="vat-tax-action-label">{{ __('ui.common.delete') }}</span></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">{{ __('ui.vat_taxes.empty') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </x-v2.responsive-list>

    {{ $taxes->links() }}
</x-v2.panel>
</x-v2.page>
@endsection
