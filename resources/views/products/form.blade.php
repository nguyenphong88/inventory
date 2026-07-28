@extends('layouts.app')
@section('title', $product->exists ? __('ui.products.form.edit_title') : __('ui.products.form.create_title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
<x-v2.page :title="$product->exists ? __('ui.products.form.edit_title') : __('ui.products.form.create_title')">
    <x-slot:actions>
        <a class="button" href="{{ route('products.index') }}">{{ __('ui.common.back') }}</a>
    </x-slot:actions>

    @if($product->exists && $assignedSerialCount > 0)
        <div class="alert success">
            <strong>{{ __('ui.products.form.assigned_serials', ['count' => $assignedSerialCount]) }}</strong>
            {{ __('ui.products.form.available_serials_notice', ['count' => $availableSerialCount]) }}
        </div>
    @endif

<x-v2.panel as="form" class="v2-form" method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}">
    @csrf
    @if($product->exists)@method('PUT')@endif
    <div class="form-grid">
    <label>{{ __('ui.products.fields.name') }}<input name="name" value="{{ old('name', $product->name) }}" required></label>
    <label>{{ __('ui.products.fields.sku') }}<input name="sku" value="{{ old('sku', $product->sku) }}" placeholder="{{ __('ui.products.form.auto_sku_placeholder') }}"></label>
    <label>{{ __('ui.products.fields.category') }}
        <select name="product_category_id" required>
            <option value="">{{ __('ui.products.form.choose_category') }}</option>
            @foreach($categories as $id => $name)
                <option value="{{ $id }}" @selected(old('product_category_id', $product->product_category_id) == $id)>{{ $name }}</option>
            @endforeach
        </select>
    </label>
    <label>{{ __('ui.products.fields.unit') }}
        <select name="unit_id" id="unit-id" required>
            <option value="">{{ __('ui.products.form.choose_unit') }}</option>
            @foreach($units as $id => $name)
                <option value="{{ $id }}" data-factor="{{ $unitFactors[$id] }}" @selected(old('unit_id', $product->unit_id) == $id)>{{ __('ui.products.form.unit_serial_factor', ['name' => $name, 'factor' => $unitFactors[$id]]) }}</option>
            @endforeach
        </select>
    </label>
    <label class="full">{{ __('ui.products.fields.description') }}<textarea name="description" rows="4">{{ old('description', $product->description) }}</textarea></label>
    <div class="full" style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
        <x-product-thumbnail :product="$product" :size="88" loading="eager" />
        <label style="flex:1;min-width:min(100%,280px)">{{ __('product_images.field') }}
            <input type="file" name="image" accept="image/png,image/jpeg,image/webp">
            <small>{{ __('product_images.optional_help') }}</small>
        </label>
        @if($product->image_path)
            <label style="display:flex;align-items:center;gap:8px;flex-basis:100%">
                <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                <span>{{ __('product_images.remove') }}</span>
            </label>
        @endif
    </div>
    <div class="full alert info">
        {!! __('ui.products.form.opening_stock_notice') !!}
    </div>
    </div>
    <x-v2.action-group>
        <a class="button" href="{{ route('products.index') }}">{{ __('ui.common.cancel') }}</a>
        <button class="primary">{{ __('ui.products.form.save') }}</button>
    </x-v2.action-group>
</x-v2.panel>
</x-v2.page>
@endsection
