@extends('layouts.app')
@section('title', $product->exists ? 'Sửa sản phẩm' : 'Tạo sản phẩm')
@section('content')
<div class="topbar">
    <h1>@yield('title')</h1>
    <a class="button" href="{{ route('products.index') }}">Quay lại</a>
</div>
@if($product->exists && $assignedSerialCount > 0)
    <div class="alert success"><strong>Sản phẩm đã được gán {{ $assignedSerialCount }} serial.</strong> Hiện còn {{ $availableSerialCount }} serial trong kho. Không cần nhập lại serial từ tool QR/Serial; hệ thống đã ghi nhận để tránh trùng lặp.</div>
@endif
<form class="panel form-grid" method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}">
    @csrf
    @if($product->exists)@method('PUT')@endif
    <label>Tên sản phẩm<input name="name" value="{{ old('name', $product->name) }}" required></label>
    <label>SKU<input name="sku" value="{{ old('sku', $product->sku) }}" placeholder="Để trống để tạo tự động"></label>
    <label>Loại sản phẩm
        <select name="product_category_id" required>
            <option value="">Chọn loại sản phẩm</option>
            @foreach($categories as $id => $name)
                <option value="{{ $id }}" @selected(old('product_category_id', $product->product_category_id) == $id)>{{ $name }}</option>
            @endforeach
        </select>
    </label>
    <label>Đơn vị tính
        <select name="unit_id" id="unit-id" required>
            <option value="">Chọn đơn vị</option>
            @foreach($units as $id => $name)
                <option value="{{ $id }}" data-factor="{{ $unitFactors[$id] }}" @selected(old('unit_id', $product->unit_id) == $id)>{{ $name }} ({{ $unitFactors[$id] }} serial/đơn vị)</option>
            @endforeach
        </select>
    </label>
    <label class="full">Mô tả<textarea name="description" rows="4">{{ old('description', $product->description) }}</textarea></label>
    <div class="full alert info">
        Tồn đầu kỳ được nhập ở màn riêng để tránh nhầm lẫn khi chỉ muốn tạo tên sản phẩm/SKU. Sau khi lưu sản phẩm, vào <strong>Kho -> Nhập tồn kho</strong> để nhập số lượng và serial.
    </div>
    <div class="full actions"><button class="primary">Lưu sản phẩm</button><a class="button" href="{{ route('products.index') }}">Hủy</a></div>
</form>
@endsection
