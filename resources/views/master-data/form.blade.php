@extends('layouts.app')
@section('title', ($item->exists ? __('ui.master_data.edit_prefix') : __('ui.master_data.create_prefix')) . $meta['title'])
@section('content')
@php($canManageCategoryVat = auth()->user()?->canDo('product_categories', $item->exists ? 'edit' : 'create'))
<h1>@yield('title')</h1>
<form class="panel form-grid" method="POST" action="{{ $item->exists ? route('master.update', [$entity, $item->id]) : route('master.store', $entity) }}">
    @csrf
    @if($item->exists)@method('PUT')@endif
    <label>{{ __('ui.master_data.name') }}<input name="name" value="{{ old('name', $item->name) }}" required></label>
    @if($entity === 'categories')
        <label>{{ __('ui.master_data.parent_group') }}
            <select name="parent_id">
                <option value="">{{ __('ui.master_data.parent_none') }}</option>
                @foreach($parentCategories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('parent_id', $item->parent_id) === (string) $category->id)>{{ $category->tree_label }}</option>
                @endforeach
            </select>
            <small>{{ __('ui.master_data.parent_help') }}</small>
        </label>
        @if(config('inventory.vat_enabled'))
            <label>{{ __('ui.master_data.applied_vat') }}
                <select name="vat_tax_id" @disabled(! $canManageCategoryVat)>
                    <option value="">{{ __('ui.master_data.not_applicable_vat') }}</option>
                    @foreach($vatTaxes as $tax)
                        <option value="{{ $tax->id }}" @selected((string) old('vat_tax_id', $item->vat_tax_id) === (string) $tax->id)>{{ $tax->display_name }}</option>
                    @endforeach
                </select>
                <small>{{ __('ui.master_data.vat_help') }}</small>
            </label>
        @else
            <label>{{ __('ui.master_data.applied_vat') }}<input value="{{ __('ui.master_data.vat_disabled') }}" readonly><small>{{ __('ui.master_data.vat_disabled_help') }}</small></label>
        @endif
    @else
        <label>{{ $meta['extra_label'] }}<input type="number" step="1" name="{{ $meta['extra'] }}" value="{{ old($meta['extra'], $item->{$meta['extra']} ?? 0) }}" required></label>
    @endif
    <div class="full"><button class="primary">{{ __('ui.actions.save') }}</button> <a class="button" href="{{ route('master.index', $entity) }}">{{ __('ui.actions.cancel') }}</a></div>
</form>
@endsection
