@extends('layouts.app')
@section('title', 'Nhập tồn kho')
@section('content')
<div class="topbar">
    <h1>Nhập tồn kho</h1>
    <a class="button" href="{{ route('inventory.index') }}">Quay lại tồn kho</a>
</div>

<section class="panel">
    <p class="muted">Dùng màn này để nhập tồn đầu kỳ hoặc bổ sung tồn sau kiểm kê. Mỗi dòng là một lần nhập tồn cho một sản phẩm; số lượng tối đa mỗi dòng là 1.000.</p>
    <p class="muted">Serial không bắt buộc khi nhập tồn, có thể gán sau bằng công cụ Serial / QR. Với hàng cũ còn bảo hành Hãng/NPP, hãy quét serial mỗi dòng rồi nhập bảo hành ở bảng tự hiện bên dưới, không cần gõ dấu phân tách thủ công.</p>
</section>

<form class="panel" method="POST" action="{{ route('products.opening-stock.store') }}" id="opening-stock-form">
    @csrf
    <div id="opening-stock-rows"></div>
    <div class="actions">
        <button type="button" class="button" id="add-opening-row">+ Thêm dòng nhập tồn</button>
        <button type="submit" class="primary">Lưu nhập tồn</button>
    </div>
</form>

<section class="panel mobile-table">
    <h2>Danh sách nhập tồn gần đây</h2>
    <table>
        <thead><tr><th>Ngày</th><th>Sản phẩm</th><th>Loại</th><th>Kho</th><th>Tình trạng</th><th>Số lượng</th><th>Người nhập</th></tr></thead>
        <tbody>
            @forelse($openingMovements as $movement)
                <tr>
                    <td data-label="Ngày">{{ $movement->created_at?->format('d/m/Y H:i') }}</td>
                    <td data-label="Sản phẩm">{{ $movement->product?->name }}</td>
                    <td data-label="Loại">{{ $movement->product?->category?->display_name ?? '-' }}</td>
                    <td data-label="Kho">{{ $movement->warehouse?->name ?? '-' }}</td>
                    <td data-label="Tình trạng">{{ $movement->condition === 'used' ? 'Hàng cũ' : 'Hàng mới' }}</td>
                    <td data-label="Số lượng">{{ number_format((int) $movement->quantity_delta, 0, ',', '.') }}</td>
                    <td data-label="Người nhập">{{ $movement->user?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Chưa có lần nhập tồn nào.</td></tr>
            @endforelse
        </tbody>
    </table>
</section>

<template id="opening-stock-template">
    <section class="document-item opening-stock-row">
        <div class="form-grid opening-stock-grid">
            <label class="full">Sản phẩm
                <select data-name="product_id" class="opening-product" required>
                    <option value="">-- Chọn sản phẩm --</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" data-sku="{{ $product->sku }}" data-category="{{ $product->category?->display_name ?? '-' }}" data-factor="{{ max(1, (int) $product->unit?->serial_factor) }}">
                            {{ $product->name }} - {{ $product->sku }}
                        </option>
                    @endforeach
                </select>
                <small class="opening-product-info">Chọn sản phẩm để tự hiện SKU và loại sản phẩm.</small>
            </label>
            <label>SKU<input class="opening-sku" readonly></label>
            <label>Loại sản phẩm<input class="opening-category" readonly></label>
            <label>Số lượng<input data-name="quantity" class="opening-quantity" type="number" min="1" max="1000" value="1" required></label>
            @if(config('inventory.warehouses_enabled'))
                <label>Kho nhận tồn
                    <select data-name="warehouse_id" required>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}">{{ $warehouse->name }}{{ $warehouse->is_default ? ' - Mặc định' : '' }}</option>
                        @endforeach
                    </select>
                </label>
            @else
                <input type="hidden" data-name="warehouse_id" value="{{ $warehouses->firstWhere('is_default', true)?->id ?? $warehouses->first()?->id }}">
            @endif
            @if(config('inventory.used_goods_enabled'))
                <label>Tình trạng
                    <select data-name="condition" class="opening-condition">
                        <option value="new">Hàng mới</option>
                        <option value="used">Hàng cũ</option>
                    </select>
                </label>
            @else
                <input type="hidden" data-name="condition" value="new">
            @endif
            <label>Giá vốn / đơn vị<input data-name="unit_cost" class="money-input opening-money" inputmode="numeric" value="0"></label>
        </div>

        <div class="opening-fast-entry full">
            <label class="opening-serial-panel">Serial number
                <textarea data-name="serials" class="opening-serials" rows="8" placeholder="Quét hoặc nhập mỗi serial một dòng"></textarea>
                <input type="hidden" data-name="manufacturer_warranties" class="opening-warranties-value">
                <small class="opening-serial-count">0/1 serial.</small>
            </label>

            <fieldset class="manufacturer-only opening-manufacturer-panel">
                <legend>Bảo hành Hãng/NPP cho hàng cũ</legend>
                <p class="muted">Nếu nhiều serial cùng bảo hành, nhập một lần ở đây rồi bấm áp dụng. Nếu mỗi serial khác nhau, quét serial trước rồi sửa nhanh trong bảng bên dưới.</p>
                <div class="manufacturer-grid">
                    <label>Hãng/NPP mặc định<input data-name="manufacturer_warranty_provider" class="opening-default-provider" placeholder="Bỏ trống nếu không có"></label>
                    <label>Còn bảo hành tới<input data-name="manufacturer_warranty_until" class="opening-default-until" placeholder="dd/mm/yyyy"></label>
                </div>
                <div class="actions opening-warranty-actions">
                    <button type="button" class="button apply-opening-warranty">Áp dụng cho serial đã quét</button>
                </div>
            </fieldset>
        </div>

        <section class="opening-warranty-box full" hidden>
            <h3>Bảo hành Hãng/NPP theo từng serial</h3>
            <p class="muted">Chỉ cần nhập cho serial còn bảo hành Hãng/NPP. Có thể để trống từng dòng nếu serial đó không còn bảo hành.</p>
            <div class="opening-warranty-list"></div>
        </section>

        <label class="full">Ghi chú / mã tham chiếu<input data-name="note" placeholder="Ví dụ: kiểm kê ngày..., nhập bổ sung..."></label>
        <div class="full row-footer"><button type="button" class="danger-button remove-opening-row">Xóa dòng</button></div>
    </section>
</template>
@endsection

@push('scripts')
<script>
(()=>{
    const list=document.getElementById('opening-stock-rows'),tpl=document.getElementById('opening-stock-template'),add=document.getElementById('add-opening-row'),form=document.getElementById('opening-stock-form');
    const moneyValue=value=>Number(String(value||'0').replace(/\D/g,''))||0;
    const formatMoney=value=>moneyValue(value).toLocaleString('vi-VN');
    const serials=value=>String(value||'').split(/[\r\n]+/).map(line=>line.trim()).filter(Boolean);
    const beep=()=>window.inventoryDuplicateBeep?.();
    const escapeHtml=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    const warrantyMap=row=>{try{return JSON.parse(row.querySelector('.opening-warranties-value')?.value||'{}')||{}}catch(_){return{}}};
    const saveWarrantyRows=row=>{
        const map={};
        const active=new Set(serials(row.querySelector('.opening-serials').value).map(value=>value.split(/[|;]/,1)[0].trim()).filter(Boolean));
        row.querySelectorAll('.opening-warranty-row').forEach(item=>{
            const serial=item.dataset.serial;
            if(!active.has(serial))return;
            const provider=item.querySelector('[data-provider]').value.trim();
            const until=item.querySelector('[data-until]').value.trim();
            if(provider||until)map[serial]={provider,until};
        });
        row.querySelector('.opening-warranties-value').value=JSON.stringify(map);
    };
    const refreshNames=()=>[...list.children].forEach((row,index)=>row.querySelectorAll('[data-name]').forEach(field=>field.name=`rows[${index}][${field.dataset.name}]`));
    const normalizeSerials=field=>{
        const clean=[],seen=new Set();let removed=false;
        serials(field.value).forEach(value=>{
            const serial=value.split(/[|;]/,1)[0].trim();
            if(!serial)return;
            if(seen.has(serial)){removed=true;return}
            seen.add(serial);clean.push(serial);
        });
        if(removed){field.value=clean.join('\n')+(clean.length?'\n':'');beep()}
    };
    const renderWarrantyRows=row=>{
        const used=row.querySelector('.opening-condition')?.value==='used';
        const box=row.querySelector('.opening-warranty-box');
        const listBox=row.querySelector('.opening-warranty-list');
        const values=serials(row.querySelector('.opening-serials').value).map(value=>value.split(/[|;]/,1)[0].trim()).filter(Boolean);
        box.hidden=!used||values.length===0;
        if(box.hidden){listBox.innerHTML='';row.querySelector('.opening-warranties-value').value='{}';return}
        const map=warrantyMap(row);
        const defaultProvider=row.querySelector('.opening-default-provider')?.value||'';
        const defaultUntil=row.querySelector('.opening-default-until')?.value||'';
        listBox.innerHTML=values.map(serial=>{
            const meta=map[serial]||{};
            const provider=meta.provider??defaultProvider;
            const until=meta.until??defaultUntil;
            return `<section class="opening-warranty-row" data-serial="${escapeHtml(serial)}"><strong>${escapeHtml(serial)}</strong><label>Hãng/NPP<input data-provider value="${escapeHtml(provider)}" placeholder="Bỏ trống nếu không có"></label><label>Còn bảo hành tới<input data-until value="${escapeHtml(until)}" placeholder="dd/mm/yyyy"></label></section>`;
        }).join('');
        listBox.querySelectorAll('input').forEach(input=>input.addEventListener('input',()=>saveWarrantyRows(row)));
        saveWarrantyRows(row);
    };
    const refreshRow=row=>{
        const option=row.querySelector('.opening-product')?.selectedOptions[0];
        row.querySelector('.opening-sku').value=option?.dataset.sku||'';
        row.querySelector('.opening-category').value=option?.dataset.category||'';
        const factor=Number(option?.dataset.factor||1),quantity=Number(row.querySelector('.opening-quantity').value||0),field=row.querySelector('.opening-serials'),count=serials(field.value).length;
        row.querySelector('.opening-serial-count').textContent=`${count}/${quantity*factor} serial. Trùng lặp chính xác sẽ bị chặn; 123 và 1234 là hai serial khác nhau.`;
        const used=row.querySelector('.opening-condition')?.value==='used';
        row.querySelectorAll('.manufacturer-only').forEach(el=>el.hidden=!used);
        renderWarrantyRows(row);
    };
    const addRow=()=>{
        const row=tpl.content.firstElementChild.cloneNode(true);
        list.appendChild(row);
        row.querySelector('.opening-product').onchange=()=>refreshRow(row);
        row.querySelector('.opening-quantity').oninput=()=>refreshRow(row);
        row.querySelector('.opening-serials').oninput=event=>{normalizeSerials(event.target);refreshRow(row)};
        row.querySelector('.opening-condition')?.addEventListener('change',()=>refreshRow(row));
        row.querySelectorAll('.opening-money').forEach(input=>input.addEventListener('input',()=>input.value=formatMoney(input.value)));
        row.querySelectorAll('.opening-default-provider,.opening-default-until').forEach(input=>input.addEventListener('input',()=>refreshRow(row)));
        row.querySelector('.apply-opening-warranty').onclick=()=>{row.querySelector('.opening-warranties-value').value='{}';renderWarrantyRows(row)};
        row.querySelector('.remove-opening-row').onclick=()=>{row.remove();refreshNames();if(!list.children.length)addRow()};
        refreshNames();
        refreshRow(row);
    };
    add.onclick=addRow;
    form.addEventListener('submit',()=>{[...list.children].forEach(saveWarrantyRows);document.querySelectorAll('.money-input').forEach(input=>input.value=String(moneyValue(input.value)));refreshNames()});
    addRow();
})();
</script>
@endpush
