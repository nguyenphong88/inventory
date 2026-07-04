@extends('layouts.app')
@section('title','Bảng giá')
@section('content')
<div class="topbar"><h1>Bảng giá</h1></div>
<form class="panel form-grid" method="POST" action="{{ route('prices.store') }}">@csrf
    <label>Sản phẩm<select name="product_id" required><option value="">-- Chọn --</option>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }} - {{ $product->sku }}</option>@endforeach</select></label>
    <label>Loại giá<select name="type" required><option value="purchase">Giá mua</option><option value="sale">Giá bán</option></select></label>
    <label>Giá<input type="number" name="price" min="0" step="1" required></label>
    <label>Áp dụng từ<input type="datetime-local" name="effective_at" value="{{ now()->format('Y-m-d\TH:i') }}" required></label>
    <div class="full"><button class="primary">Thêm mức giá</button></div>
</form>
<form class="panel filters" method="GET">
    <label>Tìm kiếm<input name="q" value="{{ request('q') }}" list="price-search-suggestions" placeholder="Tên sản phẩm hoặc SKU..."></label><datalist id="price-search-suggestions">@foreach($suggestions as $item)<option value="{{ $item->name }}">{{ $item->sku }}</option><option value="{{ $item->sku }}">{{ $item->name }}</option>@endforeach</datalist>
    <label>Sản phẩm<select name="product_id"><option value="">Tất cả</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected(request('product_id')==$product->id)>{{ $product->name }}</option>@endforeach</select></label>
    <label>Loại giá<select name="type"><option value="">Tất cả</option><option value="purchase" @selected(request('type')==='purchase')>Giá mua</option><option value="sale" @selected(request('type')==='sale')>Giá bán</option></select></label>
    <button class="primary">Lọc</button><a class="button" href="{{ route('prices.index') }}">Xóa lọc</a>
</form>
<section class="panel responsive-card-table"><div class="list-tools">@include('partials.per-page')</div><table><thead><tr><th>Sản phẩm</th><th>Loại</th><th>Giá</th><th>Thời điểm áp dụng</th><th>Thao tác</th></tr></thead><tbody>
@forelse($prices as $price)<tr><td data-label="Sản phẩm">{{ $price->product?->name }}<small>{{ $price->product?->sku }}</small></td><td data-label="Loại">{{ $price->type==='purchase'?'Giá mua':'Giá bán' }}</td><td data-label="Giá">{{ number_format($price->price,0,',','.') }}đ</td><td data-label="Áp dụng">{{ $price->effective_at->format('d/m/Y H:i') }}</td><td data-label="Thao tác">@if(auth()->user()->isAdmin())<form method="POST" action="{{ route('prices.destroy',$price) }}" onsubmit="return confirm('Xóa mức giá này?')">@csrf @method('DELETE')<button class="danger-button">Xóa</button></form>@endif</td></tr>@empty<tr><td colspan="5">Chưa có dữ liệu.</td></tr>@endforelse
</tbody></table>{{ $prices->links() }}</section>
@endsection

