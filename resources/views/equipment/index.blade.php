@extends('layouts.app')
@section('title','Vật tư sử dụng')
@section('content')
@php($canManageEquipment = auth()->user()->isAdmin())
<h1>Vật tư sử dụng</h1>
@if($canManageEquipment)
<form class="panel stock-picker" method="POST" action="{{ route('equipment.store') }}" id="equipment-form">
    @csrf
    <div class="form-grid">
        @if(config('inventory.warehouses_enabled'))
            <label>Kho xuất<select name="warehouse_out_id" id="equipment-warehouse" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}{{ $warehouse->is_default?' · Mặc định':'' }}</option>@endforeach</select></label>
        @else
            <input type="hidden" id="equipment-warehouse" value="{{ $warehouses->firstWhere('is_default',true)?->id??$warehouses->first()?->id }}">
        @endif
        <label>Nhân viên sử dụng / quản lý<select name="assigned_to" required>@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></label>
    </div>
    <div class="form-grid picker-step">
        <label>Tìm sản phẩm còn tồn<input id="equipment-product-search" list="equipment-products" placeholder="Gõ tên hoặc SKU..." autocomplete="off"><datalist id="equipment-products"></datalist><input type="hidden" name="product_id" id="equipment-product-id" required><small id="equipment-product-help"></small></label>
        <label>Chọn serial còn tồn<select name="serial" id="equipment-serial" required disabled><option value="">Chọn sản phẩm trước</option></select><input id="equipment-serial-search" placeholder="Lọc nhanh serial..." autocomplete="off"></label>
    </div>
    <div class="form-grid"><label>Ngày mượn<input type="date" name="borrowed_at" value="{{ old('borrowed_at',now()->toDateString()) }}" required></label><label>Ngày dự kiến trả<input type="date" name="expected_return_at" value="{{ old('expected_return_at') }}"></label></div>
    <label>Ghi chú<textarea name="note">{{ old('note') }}</textarea></label><button class="primary">Xuất làm vật tư</button>
</form>
@else
<div class="panel muted">Tài khoản nhân viên chỉ được xem danh sách vật tư sử dụng.</div>
@endif
<section class="panel mobile-table"><div class="list-tools">@include('partials.per-page')</div><table><thead><tr><th>Sản phẩm</th><th>Loại</th><th>Serial</th><th>Nhân viên</th><th>Ngày mượn</th><th>Ngày trả</th>@if(config('inventory.warehouses_enabled'))<th>Kho</th>@endif<th>Trạng thái</th>@if($canManageEquipment)<th>Thao tác</th>@endif</tr></thead><tbody>
@forelse($items as $item)<tr><td data-label="Sản phẩm">{{ $item->product->name }}</td><td data-label="Loại">{{ $item->product->category?->display_name?:'-' }}</td><td data-label="Serial">{{ $item->serialNumber->serial }}</td><td data-label="Nhân viên">{{ $item->assignee->name }}</td><td data-label="Ngày mượn">{{ $item->borrowed_at->format('d/m/Y') }}</td><td data-label="Ngày trả">{{ $item->returned_at?->format('d/m/Y')?:($item->expected_return_at?->format('d/m/Y')?:'-') }}</td>@if(config('inventory.warehouses_enabled'))<td data-label="Kho">{{ $item->status==='in_use'?$item->warehouseOut->name:($item->warehouseReturn?->name?:'-') }}</td>@endif<td data-label="Trạng thái">{{ $item->status==='in_use'?'Đang sử dụng':'Đã trả kho' }}</td>@if($canManageEquipment)<td data-label="Thao tác">@if($item->status==='in_use')<form method="POST" action="{{ route('equipment.return',$item) }}">@csrf @method('PATCH')@if(config('inventory.warehouses_enabled'))<select name="warehouse_return_id" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">Trả về {{ $warehouse->name }}</option>@endforeach</select>@endif<input type="date" name="returned_at" value="{{ now()->toDateString() }}" required><button>Trả kho</button></form>@endif</td>@endif</tr>@empty<tr><td colspan="{{ 7 + (config('inventory.warehouses_enabled') ? 1 : 0) + ($canManageEquipment ? 1 : 0) }}">Chưa có vật tư sử dụng.</td></tr>@endforelse
</tbody></table>{{ $items->links() }}</section>
@endsection
@if($canManageEquipment)
@push('scripts')
<script>
(() => {
    const api = @json(route('warehouse-stock.options'));
    const warehouse = document.getElementById('equipment-warehouse');
    const search = document.getElementById('equipment-product-search');
    const productId = document.getElementById('equipment-product-id');
    const list = document.getElementById('equipment-products');
    const serial = document.getElementById('equipment-serial');
    const serialSearch = document.getElementById('equipment-serial-search');
    const help = document.getElementById('equipment-product-help');
    let products = [], serials = [];
    const escapeHtml = value => String(value).replace(/[&<>"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[char]));
    const renderSerials = () => {
        const term = serialSearch.value.trim().toLowerCase();
        const filtered = serials.filter(value => value.toLowerCase().includes(term));
        serial.innerHTML = '<option value="">-- Chọn serial --</option>' + filtered.map(value => `<option value="${escapeHtml(value)}">${escapeHtml(value)}</option>`).join('');
        serial.disabled = !filtered.length;
    };
    const reset = () => { search.value=''; productId.value=''; serials=[]; serialSearch.value=''; renderSerials(); };
    const loadProducts = async () => {
        reset();
        const data = await fetch(`${api}?warehouse_id=${warehouse.value}&purpose=equipment`).then(response => response.json());
        products = data.products || [];
        list.innerHTML = products.map(product => `<option value="${escapeHtml(product.name+' - '+product.sku)}">Còn ${product.quantity} đơn vị · ${product.serial_count} serial</option>`).join('');
        help.textContent = products.length ? `Có ${products.length} sản phẩm có thể xuất sử dụng.` : 'Kho này không còn sản phẩm phù hợp.';
    };
    const loadSerials = async product => {
        productId.value = product.id;
        const data = await fetch(`${api}?warehouse_id=${warehouse.value}&product_id=${product.id}`).then(response => response.json());
        serials = data.serials || []; serialSearch.value=''; renderSerials();
    };
    warehouse.onchange = loadProducts;
    search.onchange = () => { const product=products.find(item=>`${item.name} - ${item.sku}`===search.value); product ? loadSerials(product) : reset(); };
    serialSearch.oninput = renderSerials;
    document.getElementById('equipment-form').onsubmit = event => { if(!productId.value || !serial.value){ event.preventDefault(); alert('Vui lòng chọn sản phẩm và serial còn tồn từ danh sách.'); } };
    loadProducts();
})();
</script>
@endpush
@endif
