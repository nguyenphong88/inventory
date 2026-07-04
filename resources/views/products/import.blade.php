@extends('layouts.app')
@section('title','Import sản phẩm')
@section('content')
<div class="topbar">
    <h1>Import sản phẩm</h1>
    <a class="button" href="{{ route('products.index') }}">Quay lại</a>
</div>

<section class="panel">
    <h2>Cách import mới</h2>
    <p class="muted">
        File import có thể dùng một dòng cho một sản phẩm, hoặc nhiều dòng cho cùng một sản phẩm với nhiều serial khác nhau.
        Hệ thống sẽ gom các dòng trùng SKU hoặc trùng tên sản phẩm thành một sản phẩm và nhập tồn theo tổng số serial/số lượng.
    </p>
    <ul>
        <li>Nếu một sản phẩm có 10 serial ở 10 dòng, điền cùng tên hoặc cùng SKU; mỗi dòng đặt một serial.</li>
        <li>Cột Loại sản phẩm có thể nhập dạng <strong>CPU / CPU AMD</strong> để tự tạo loại cha và loại con.</li>
        <li>Nếu bỏ trống cột Tồn đầu, hệ thống tự lấy số lượng bằng số serial đã nhập trong nhóm đó.</li>
        <li>Mỗi sản phẩm trong một lần import chỉ được nhập tồn tối đa 1.000 sản phẩm.</li>
    </ul>
</section>

<form class="panel" method="POST" enctype="multipart/form-data" action="{{ route('products.import.preview') }}">
    @csrf
    <label>File CSV/XLSX
        <input type="file" name="file" accept=".csv,.xlsx,.xls" required>
    </label>
    <div class="actions">
        <button class="primary">Upload và map cột</button>
        <a class="button" href="{{ route('products.import.template') }}">Tải file mẫu</a>
    </div>
</form>

@if($path)
<form class="panel" method="POST" action="{{ route('products.import.store') }}">
    @csrf
    <h2>Map cột dữ liệu</h2>
    <p class="muted">
        Tồn đầu được ghi nhận là một lần nhập kho ban đầu. Hãy xác định rõ hàng mới/cũ để serial được phân loại đúng.
    </p>
    @php($fields=[
        'name_col'=>'Tên sản phẩm *',
        'sku_col'=>'SKU',
        'category_col'=>'Loại sản phẩm',
        'unit_col'=>'Đơn vị',
        'stock_col'=>'Tồn đầu',
        'serial_col'=>'Serial',
        'condition_col'=>'Tình trạng',
        'buy_col'=>'Giá mua',
        'sale_col'=>'Giá bán',
        'description_col'=>'Mô tả'
    ])
    <div class="form-grid">
        @foreach($fields as $field=>$label)
            <label>{{ $label }}
                <select name="{{ $field }}" {{ $field==='name_col'?'required':'' }}>
                    <option value="">-- Bỏ qua --</option>
                    @foreach($headers as $i=>$header)
                        <option value="{{ $i }}" @selected(mb_stripos($header,str_replace(' *','',$label))!==false)>{{ $header }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        @if(config('inventory.used_goods_enabled'))
            <label>Tình trạng mặc định *
                <select name="default_condition" required>
                    <option value="">-- Chọn tình trạng --</option>
                    <option value="new" @selected(old('default_condition')==='new')>Hàng mới</option>
                    <option value="used" @selected(old('default_condition')==='used')>Hàng cũ</option>
                </select>
                <small>Áp dụng khi file không có cột Tình trạng hoặc ô của dòng đó để trống.</small>
            </label>
        @else
            <input type="hidden" name="default_condition" value="new">
        @endif
    </div>

    <h3>Preview 5 dòng đầu</h3>
    <div class="table-wrap">
        <table>
            <thead><tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach($preview as $row)
                    <tr>@foreach($headers as $i=>$h)<td>{{ $row[$i]??'' }}</td>@endforeach</tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="actions">
        <button class="primary">Bắt đầu import</button>
    </div>
</form>
@endif
@endsection
