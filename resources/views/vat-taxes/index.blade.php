@extends('layouts.app')
@section('title','Danh sách VAT')
@section('content')
<div class="topbar"><div><h1>Danh sách VAT</h1><p>Quản lý các mức VAT dùng cho hàng mới trên phiếu mua và bán.</p></div>@if(auth()->user()->isAdmin())<a class="button primary" href="{{ route('vat-taxes.create') }}">+ Tạo VAT mới</a>@endif</div>
<section class="panel"><div class="list-tools">@include('partials.per-page')</div><table><thead><tr><th>Tên VAT</th><th>Thuế suất</th><th>Loại sản phẩm áp dụng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($taxes as $tax)<tr><td>{{ $tax->name }}</td><td>{{ rtrim(rtrim(number_format((float)$tax->rate,2,',','.'),'0'),',') }}%</td><td>{{ $tax->categories_count }}</td><td>{{ $tax->active?'Đang dùng':'Tạm ngừng' }}</td><td class="row-actions">@if(auth()->user()->isAdmin())<a class="button" href="{{ route('vat-taxes.edit',$tax) }}">Sửa</a><form method="POST" action="{{ route('vat-taxes.destroy',$tax) }}" onsubmit="return confirm('Xóa mức VAT này?')">@csrf @method('DELETE')<button class="danger-button">Xóa</button></form>@endif</td></tr>@empty<tr><td colspan="5">Chưa có mức VAT. Hãy tạo VAT 8%, VAT 10% hoặc mức phù hợp.</td></tr>@endforelse
</tbody></table>{{ $taxes->links() }}</section>
@endsection

