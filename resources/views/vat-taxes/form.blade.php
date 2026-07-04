@extends('layouts.app')
@section('title', $tax->exists?'Sửa VAT':'Tạo VAT mới')
@section('content')
<h1>@yield('title')</h1><form class="panel form-grid" method="POST" action="{{ $tax->exists?route('vat-taxes.update',$tax):route('vat-taxes.store') }}">@csrf @if($tax->exists)@method('PUT')@endif
<label>Tên VAT<input name="name" value="{{ old('name',$tax->name) }}" placeholder="Ví dụ: VAT tiêu chuẩn" required></label>
<label>Thuế suất (%)<input type="number" name="rate" value="{{ old('rate',$tax->rate) }}" min="0.01" max="100" step="0.01" required></label>
<label class="check full"><input type="checkbox" name="active" value="1" @checked(old('active',$tax->exists?$tax->active:true))> Cho phép chọn trên phiếu và loại sản phẩm</label>
<fieldset class="full"><legend>Áp dụng mặc định vào loại sản phẩm</legend><div class="checkbox-grid">@foreach($categories as $category)<label class="check"><input type="checkbox" name="category_ids[]" value="{{ $category->id }}" @checked(in_array($category->id,old('category_ids',$selectedCategoryIds)))> {{ $category->tree_label }}@if($category->vatTax && $category->vat_tax_id!==$tax->id)<small>Hiện tại: {{ $category->vatTax->display_name }}</small>@endif</label>@endforeach</div><small>Chọn mức VAT mặc định cho từng nhóm. Khi lập phiếu vẫn có thể đổi VAT trên từng sản phẩm mới.</small></fieldset>
<div class="full actions"><button class="primary">Lưu VAT</button><a class="button" href="{{ route('vat-taxes.index') }}">Hủy</a></div></form>
@endsection
