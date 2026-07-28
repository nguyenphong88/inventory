@extends('layouts.app')

@section('title', $tax->exists ? __('ui.vat_taxes.edit_title') : __('ui.vat_taxes.create_title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush

@section('content')
<x-v2.page :title="trim($__env->yieldContent('title'))">
    <x-slot:actions>
        <a class="button" href="{{ route('vat-taxes.index') }}">{{ __('ui.common.back') }}</a>
    </x-slot:actions>

    <x-v2.panel as="form" class="v2-form" method="POST" action="{{ $tax->exists ? route('vat-taxes.update', $tax) : route('vat-taxes.store') }}">
        @csrf
        @if($tax->exists)
            @method('PUT')
        @endif

        <div class="form-grid">
        <x-v2.field :label="__('ui.vat_taxes.name')" :error="$errors->first('name')">
        <input name="name" value="{{ old('name', $tax->name) }}" placeholder="{{ __('ui.vat_taxes.name_placeholder') }}" required>
        </x-v2.field>

        <x-v2.field :label="__('ui.vat_taxes.rate')" :error="$errors->first('rate')">
        <input type="number" name="rate" value="{{ old('rate', $tax->rate) }}" min="0.01" max="100" step="0.01" required>
        </x-v2.field>

        <x-v2.field full :error="$errors->first('active')">
            <label class="check">
                <input type="checkbox" name="active" value="1" @checked(old('active', $tax->exists ? $tax->active : true))>
                {{ __('ui.vat_taxes.active_checkbox') }}
            </label>
        </x-v2.field>

        <fieldset class="full">
        <legend>{{ __('ui.vat_taxes.default_categories') }}</legend>
        <div class="checkbox-grid">
            @foreach($categories as $category)
                <label class="check">
                    <input type="checkbox" name="category_ids[]" value="{{ $category->id }}" @checked(in_array($category->id, old('category_ids', $selectedCategoryIds)))>
                    {{ $category->tree_label }}
                    @if($category->vatTax && $category->vat_tax_id !== $tax->id)
                        <small>{{ __('ui.vat_taxes.current_vat', ['vat' => $category->vatTax->display_name]) }}</small>
                    @endif
                </label>
            @endforeach
        </div>
        <small>{{ __('ui.vat_taxes.default_categories_hint') }}</small>
        @error('category_ids')<p class="v2-field__error" role="alert">{{ $message }}</p>@enderror
        </fieldset>
        </div>

        <x-v2.action-group>
            <a class="button" href="{{ route('vat-taxes.index') }}">{{ __('ui.common.cancel') }}</a>
            <button class="primary">{{ __('ui.vat_taxes.save') }}</button>
        </x-v2.action-group>
    </x-v2.panel>
</x-v2.page>
@endsection
