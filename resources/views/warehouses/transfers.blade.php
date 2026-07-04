@extends('layouts.app')
@section('title','Chuyển kho')
@section('content')
<div class="topbar"><h1>Chuyển kho</h1><a class="button" href="{{ route('warehouses.index') }}">Quản lý kho</a></div>
@if($warehouses->count()<2)<div class="alert error">Cần ít nhất hai kho đang hoạt động để thực hiện chuyển.</div>@endif
<form class="panel stock-picker" method="POST" action="{{ route('warehouse-transfers.store') }}" id="transfer-form">
    @csrf
    <div class="form-grid"><label>Kho nguồn<select name="from_warehouse_id" id="transfer-source" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach</select></label><label>Kho nhận<select name="to_warehouse_id" id="transfer-target" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach</select></label></div>
    <div class="picker-step"><label>Tìm sản phẩm còn tồn<input id="transfer-product-search" list="transfer-products" placeholder="Gõ tên hoặc SKU..." autocomplete="off"><datalist id="transfer-products"></datalist><input type="hidden" name="product_id" id="transfer-product-id" required></label><small id="transfer-product-help">Chọn kho nguồn để tải sản phẩm còn tồn.</small></div>
    <div class="picker-step"><div class="picker-heading"><label>Tìm serial<input id="transfer-serial-search" placeholder="Lọc serial trong danh sách..." autocomplete="off"></label><strong id="transfer-count">Đã chọn 0 serial</strong></div><div id="transfer-serials" class="serial-choice-grid"><p class="muted">Chọn sản phẩm để xem serial.</p></div></div>
    <label>Ghi chú<textarea name="note">{{ old('note') }}</textarea></label><button class="primary" @disabled($warehouses->count()<2)>Xác nhận chuyển</button>
</form>
<section class="panel mobile-table"><div class="list-tools">@include('partials.per-page')</div><table><thead><tr><th>Ngày</th><th>Sản phẩm</th><th>Từ kho</th><th>Đến kho</th><th>Số lượng</th><th>Người tạo</th></tr></thead><tbody>@forelse($transfers as $transfer)<tr><td data-label="Ngày">{{ $transfer->created_at->format('d/m/Y H:i') }}</td><td data-label="Sản phẩm">{{ $transfer->product->name }}</td><td data-label="Từ kho">{{ $transfer->fromWarehouse->name }}</td><td data-label="Đến kho">{{ $transfer->toWarehouse->name }}</td><td data-label="Số lượng">{{ $transfer->quantity }}</td><td data-label="Người tạo">{{ $transfer->creator->name }}</td></tr>@empty<tr><td colspan="6">Chưa có bản ghi nào.</td></tr>@endforelse</tbody></table>{{ $transfers->links() }}</section>
@endsection
@push('scripts')
<script>
(() => {
    const api=@json(route('warehouse-stock.options'));
    const source=document.getElementById('transfer-source'), target=document.getElementById('transfer-target');
    const search=document.getElementById('transfer-product-search'), productId=document.getElementById('transfer-product-id'), productsList=document.getElementById('transfer-products');
    const serialSearch=document.getElementById('transfer-serial-search'), serialBox=document.getElementById('transfer-serials'), count=document.getElementById('transfer-count'), help=document.getElementById('transfer-product-help');
    let products=[], factor=1;
    const escapeHtml=value=>String(value).replace(/[&<>"]/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[char]));
    const updateCount=()=>{const selected=serialBox.querySelectorAll('input:checked').length;count.textContent=`Đã chọn ${selected} serial · ${Math.floor(selected/factor)} đơn vị${selected%factor?' · Chưa đủ bộ':''}`;};
    const syncTargets=()=>{[...target.options].forEach(option=>{option.disabled=option.value===source.value;option.hidden=option.value===source.value;});if(target.value===source.value)target.value=[...target.options].find(option=>!option.disabled)?.value||'';};
    const reset=()=>{search.value='';productId.value='';factor=1;serialSearch.value='';serialBox.innerHTML='<p class="muted">Chọn sản phẩm để xem serial.</p>';updateCount();};
    const loadProducts=async()=>{syncTargets();reset();const data=await fetch(`${api}?warehouse_id=${source.value}`).then(response=>response.json());products=data.products||[];productsList.innerHTML=products.map(product=>`<option value="${escapeHtml(product.name+' - '+product.sku)}">Còn ${product.quantity} đơn vị · ${product.serial_count} serial</option>`).join('');help.textContent=products.length?`Có ${products.length} sản phẩm còn tồn trong kho nguồn.`:'Kho nguồn không còn sản phẩm có serial.';};
    const loadSerials=async product=>{productId.value=product.id;factor=product.serial_factor||1;const data=await fetch(`${api}?warehouse_id=${source.value}&product_id=${product.id}`).then(response=>response.json());serialBox.innerHTML=(data.serials||[]).map(value=>`<label class="serial-choice" data-value="${escapeHtml(value.toLowerCase())}"><input type="checkbox" name="serials[]" value="${escapeHtml(value)}"><span>${escapeHtml(value)}</span></label>`).join('')||'<p class="muted">Sản phẩm không còn serial trong kho này.</p>';serialBox.querySelectorAll('input').forEach(input=>input.onchange=updateCount);updateCount();};
    source.onchange=loadProducts; target.onchange=syncTargets;
    search.onchange=()=>{const product=products.find(item=>`${item.name} - ${item.sku}`===search.value);product?loadSerials(product):reset();};
    serialSearch.oninput=()=>serialBox.querySelectorAll('.serial-choice').forEach(item=>item.hidden=!item.dataset.value.includes(serialSearch.value.trim().toLowerCase()));
    document.getElementById('transfer-form').onsubmit=event=>{const selected=serialBox.querySelectorAll('input:checked').length;if(!productId.value||!selected||selected%factor!==0||source.value===target.value){event.preventDefault();alert('Vui lòng chọn kho khác nhau và đủ số serial theo đơn vị sản phẩm.');}};
    loadProducts();
})();
</script>
@endpush
