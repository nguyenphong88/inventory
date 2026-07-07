@extends('layouts.app')

@section('title', __('ui.vat_taxes.page_title'))

@section('content')
@php($currentUser = auth()->user())

<div class="topbar">
    <div>
        <h1>{{ __('ui.vat_taxes.page_title') }}</h1>
        <p>{{ __('ui.vat_taxes.description') }}</p>
    </div>
    @if($currentUser?->canDo('product_categories', 'create'))
        <a class="button primary" href="{{ route('vat-taxes.create') }}">{{ __('ui.vat_taxes.create') }}</a>
    @endif
</div>

<section class="panel">
    <div class="list-tools">
        @include('partials.per-page')
    </div>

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
                    <td>{{ $tax->name }}</td>
                    <td>{{ rtrim(rtrim(number_format((float) $tax->rate, 2, ',', '.'), '0'), ',') }}%</td>
                    <td>{{ $tax->categories_count }}</td>
                    <td>{{ $tax->active ? __('ui.vat_taxes.active') : __('ui.vat_taxes.inactive') }}</td>
                    <td class="row-actions">
                        @if($currentUser?->canDo('product_categories', 'edit'))
                            <a class="button" href="{{ route('vat-taxes.edit', $tax) }}">{{ __('ui.common.edit') }}</a>
                        @endif
                        @if($currentUser?->canDo('product_categories', 'delete'))
                            <form method="POST" action="{{ route('vat-taxes.destroy', $tax) }}" onsubmit="return confirm('{{ __('ui.vat_taxes.delete_confirm') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="danger-button">{{ __('ui.common.delete') }}</button>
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

    {{ $taxes->links() }}
</section>
@endsection
