@extends('layouts.app')

@section('title', $tax->exists ? __('ui.vat_taxes.edit_title') : __('ui.vat_taxes.create_title'))

@section('content')
<h1>@yield('title')</h1>

<form class="panel form-grid" method="POST" action="{{ $tax->exists ? route('vat-taxes.update', $tax) : route('vat-taxes.store') }}">
    @csrf
    @if($tax->exists)
        @method('PUT')
    @endif

    <label>
        {{ __('ui.vat_taxes.name') }}
        <input name="name" value="{{ old('name', $tax->name) }}" placeholder="{{ __('ui.vat_taxes.name_placeholder') }}" required>
    </label>

    <label>
        {{ __('ui.vat_taxes.rate') }}
        <input type="number" name="rate" value="{{ old('rate', $tax->rate) }}" min="0.01" max="100" step="0.01" required>
    </label>

    <label class="check full">
        <input type="checkbox" name="active" value="1" @checked(old('active', $tax->exists ? $tax->active : true))>
        {{ __('ui.vat_taxes.active_checkbox') }}
    </label>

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
    </fieldset>

    <div class="full actions">
        <button class="primary">{{ __('ui.vat_taxes.save') }}</button>
        <a class="button" href="{{ route('vat-taxes.index') }}">{{ __('ui.common.cancel') }}</a>
    </div>
</form>
@endsection
