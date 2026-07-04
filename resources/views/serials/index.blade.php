@extends('layouts.app')
@section('title','Tạo Serial / QR')
@section('content')
<h1>Công cụ tạo Serial / QR / Barcode</h1>
<form class="panel form-grid" method="POST">
    @csrf
    <label class="full">Sản phẩm và kho đang thiếu serial
        <select id="serial-target" required>
            @forelse($targets as $target)
                <option value="{{ $target['product']->id }}:{{ $target['warehouse']->id }}" data-product="{{ $target['product']->id }}" data-warehouse="{{ $target['warehouse']->id }}" data-missing="{{ $target['missing'] }}">
                    {{ $target['product']->name }} · {{ $target['warehouse']->name }} · thiếu {{ $target['missing'] }} serial
                </option>
            @empty
                <option value="">Tất cả tồn kho đã được gán đủ serial</option>
            @endforelse
        </select>
        <small>Tool chỉ gán serial nội bộ vào số lượng tồn đang thiếu, không làm tăng tồn kho.</small>
    </label>
    <input type="hidden" name="product_id" id="serial-product">
    <input type="hidden" name="warehouse_id" id="serial-warehouse">
    <label>Số lượng<input name="quantity" id="serial-quantity" type="number" min="1" max="1000" required></label>
    @if(config('inventory.used_goods_enabled'))
        <label>Tình trạng
            <select name="condition" id="serial-condition">
                <option value="new" @selected(old('condition','new')==='new')>Hàng mới</option>
                <option value="used" @selected(old('condition')==='used')>Hàng cũ không theo dõi bảo hành Hãng/NPP</option>
            </select>
            <small>Hàng cũ còn bảo hành Hãng/NPP cần nhập serial thật trong phiếu mua/nhập tồn để khai báo bảo hành theo từng serial.</small>
        </label>
    @else
        <input type="hidden" name="condition" value="new">
    @endif
    <label>Loại tem
        <select name="label_type">
            <option value="qr">QR + Serial</option>
            <option value="barcode">Barcode + Serial</option>
        </select>
    </label>
    <div class="full"><button class="primary" @disabled(empty($targets))>Tạo và gán serial</button></div>
</form>
<section class="panel responsive-card-table">
    <h2>Danh sách batch</h2>
    <div class="list-tools">@include('partials.per-page')</div>
    <table>
        <thead><tr><th>Ngày tạo</th><th>Sản phẩm</th><th>Số serial</th><th>Loại tem</th><th>Người tạo</th><th>Thao tác</th></tr></thead>
        <tbody>
            @forelse($batches as $batch)
                <tr>
                    <td data-label="Ngày tạo">{{ $batch->created_at->format('d/m/Y H:i') }}</td>
                    <td data-label="Sản phẩm">{{ $batch->product->name }}</td>
                    <td data-label="Số serial">{{ $batch->quantity }}</td>
                    <td data-label="Loại tem">{{ strtoupper($batch->label_type) }}</td>
                    <td data-label="Người tạo">{{ $batch->creator?->name }}</td>
                    <td data-label="Thao tác"><a class="button" target="_blank" href="{{ route('serials.print',$batch) }}">In tem</a></td>
                </tr>
            @empty
                <tr><td colspan="6">Chưa có batch serial.</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $batches->links() }}
</section>
@endsection
@push('scripts')
<script>
(()=>{const target=document.getElementById('serial-target'),product=document.getElementById('serial-product'),warehouse=document.getElementById('serial-warehouse'),quantity=document.getElementById('serial-quantity');const sync=()=>{const option=target.selectedOptions[0];product.value=option?.dataset.product||'';warehouse.value=option?.dataset.warehouse||'';quantity.max=option?.dataset.missing||1;quantity.value=option?.dataset.missing?1:''};target?.addEventListener('change',sync);sync()})();
</script>
@endpush
