@extends('layouts.app')
@section('title', ($item->exists ? 'Sửa ' : 'Thêm ') . $meta['title'])
@section('content')
<h1>@yield('title')</h1>
<form class="panel form-grid" method="POST" action="{{ $item->exists ? route('master.update', [$entity, $item->id]) : route('master.store', $entity) }}">
    @csrf
    @if($item->exists)@method('PUT')@endif
    <label>Tên<input name="name" value="{{ old('name', $item->name) }}" required></label>
    @if($entity === 'categories')
        <label>Nhóm cha
            <select name="parent_id">
                <option value="">Không chọn - đây là Nhóm sản phẩm cấp gốc</option>
                @foreach($parentCategories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('parent_id', $item->parent_id) === (string) $category->id)>{{ $category->tree_label }}</option>
                @endforeach
            </select>
            <small>Ví dụ: CPU là Nhóm sản phẩm; CPU Intel là Loại sản phẩm con của CPU; Socket 1200 là cấp con tiếp theo.</small>
        </label>
        @if(config('inventory.vat_enabled'))
            <label>VAT áp dụng
                <select name="vat_tax_id" @disabled(! auth()->user()->isAdmin())>
                    <option value="">Không áp dụng VAT</option>
                    @foreach($vatTaxes as $tax)
                        <option value="{{ $tax->id }}" @selected((string) old('vat_tax_id', $item->vat_tax_id) === (string) $tax->id)>{{ $tax->display_name }}</option>
                    @endforeach
                </select>
                <small>Mức mặc định cho hàng mới. Có thể chọn mức khác trên từng dòng phiếu.</small>
            </label>
        @else
            <label>VAT áp dụng<input value="Chức năng VAT đang tắt" readonly><small>Bật VAT trong Cài đặt để gán mức thuế cho loại sản phẩm.</small></label>
        @endif
    @else
        <label>{{ $meta['extra_label'] }}<input type="number" step="1" name="{{ $meta['extra'] }}" value="{{ old($meta['extra'], $item->{$meta['extra']} ?? 0) }}" required></label>
    @endif
    <div class="full"><button class="primary">Lưu</button> <a class="button" href="{{ route('master.index', $entity) }}">Hủy</a></div>
</form>
@endsection
