@extends('layouts.app')
@section('title', trim(($item->exists ? __('ui.master_data.edit_prefix') : __('ui.master_data.create_prefix')) . ' ' . $meta['title']))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
@php($canManageCategoryVat = auth()->user()?->canDo('product_categories', $item->exists ? 'edit' : 'create'))
<x-v2.page :title="trim($__env->yieldContent('title'))">
    <x-slot:actions>
        <a class="button" href="{{ route('master.index', $entity) }}">{{ __('ui.actions.cancel') }}</a>
    </x-slot:actions>

    <x-v2.panel as="form" class="v2-form" method="POST" action="{{ $item->exists ? route('master.update', [$entity, $item->id]) : route('master.store', $entity) }}">
        @csrf
        @if($item->exists)@method('PUT')@endif
        <div class="form-grid">
        <x-v2.field :label="__('ui.master_data.name')" :error="$errors->first('name')">
            <input name="name" value="{{ old('name', $item->name) }}" required>
        </x-v2.field>
        @if($entity === 'categories')
        <x-v2.field :label="__('ui.master_data.parent_group')" :hint="__('ui.master_data.parent_help')" :error="$errors->first('parent_id')">
            <select name="parent_id">
                <option value="">{{ __('ui.master_data.parent_none') }}</option>
                @foreach($parentCategories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('parent_id', $item->parent_id) === (string) $category->id)>{{ $category->tree_label }}</option>
                @endforeach
            </select>
        </x-v2.field>
        @if(config('inventory.vat_enabled'))
            <x-v2.field :label="__('ui.master_data.applied_vat')" :hint="__('ui.master_data.vat_help')" :error="$errors->first('vat_tax_id')">
                <select name="vat_tax_id" @disabled(! $canManageCategoryVat)>
                    <option value="">{{ __('ui.master_data.not_applicable_vat') }}</option>
                    @foreach($vatTaxes as $tax)
                        <option value="{{ $tax->id }}" @selected((string) old('vat_tax_id', $item->vat_tax_id) === (string) $tax->id)>{{ $tax->display_name }}</option>
                    @endforeach
                </select>
            </x-v2.field>
        @else
            <x-v2.field :label="__('ui.master_data.applied_vat')" :hint="__('ui.master_data.vat_disabled_help')">
                <input value="{{ __('ui.master_data.vat_disabled') }}" readonly>
            </x-v2.field>
        @endif
    @else
        <x-v2.field :label="$meta['extra_label']" :error="$errors->first($meta['extra'])">
            <input type="number" step="1" name="{{ $meta['extra'] }}" value="{{ old($meta['extra'], $item->{$meta['extra']} ?? 0) }}" required>
        </x-v2.field>
    @endif
        </div>
        <x-v2.action-group>
            <a class="button" href="{{ route('master.index', $entity) }}">{{ __('ui.actions.cancel') }}</a>
            <button class="primary">{{ __('ui.actions.save') }}</button>
        </x-v2.action-group>
    </x-v2.panel>
</x-v2.page>
@endsection
