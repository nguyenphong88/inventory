@extends('layouts.app')
@php
    $editing = isset($document) && $document;
    $isQuotation = $type === 'quotation';
    $products = $products ?? collect();
    $categories = $categories ?? collect();
    $units = $units ?? collect();
    $warranties = $warranties ?? collect();
    $vatTaxes = $vatTaxes ?? collect();
    $warehouses = $warehouses ?? collect();
    $shippingMethods = $shippingMethods ?? collect();
    $users = $users ?? collect();
    $title = ($editing ? 'Sửa ' : 'Tạo ') . match($type) { 'purchase' => 'phiếu mua', 'quotation' => 'báo giá', default => 'phiếu bán' };
    $initialItems = old('items');
    if ($initialItems === null && $editing) {
        $initialItems = $document->items->map(function ($item) use ($type) {
            return [
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'serials' => ($type === 'purchase' ? $item->sourceSerials : $item->soldSerials)->pluck('serial')->join("\n"),
                'manufacturer_warranties' => $type === 'purchase' ? $item->sourceSerials->mapWithKeys(fn($serial) => [$serial->serial => ['provider' => $serial->manufacturer_warranty_provider, 'until' => $serial->manufacturer_warranty_until?->format('d/m/Y')]])->filter(fn($meta) => filled($meta['provider'] ?? null) || filled($meta['until'] ?? null))->toJson(JSON_UNESCAPED_UNICODE) : '',
                'warranty_id' => $item->warranty_id,
                'condition' => $item->condition,
                'manufacturer_warranty_provider' => $item->manufacturer_warranty_provider,
                'manufacturer_warranty_until' => $item->manufacturer_warranty_until?->format('d/m/Y'),
                'show_manufacturer_warranty' => $item->show_manufacturer_warranty,
                'unit_price' => $item->gross_unit_price,
                'vat_tax_id' => $item->vat_tax_id,
                'vat_rate' => $item->vat_rate,
            ];
        })->values()->all();
    }
    $initialItems = $initialItems ?: [[]];
    $initialShipments = old('shipments');
    if ($initialShipments === null && $editing) {
        $initialShipments = $document->shipments->map(fn($shipment) => [
            'shipping_method_id' => $shipment->shipping_method_id,
            'staff_id' => $shipment->staff_id,
            'stage' => $shipment->stage,
            'direction' => $shipment->direction,
            'method_name' => $shipment->method_name,
            'carrier_name' => $shipment->carrier_name,
            'tracking_code' => $shipment->tracking_code,
            'contact_name' => $shipment->contact_name,
            'contact_phone' => $shipment->contact_phone,
            'cost' => $shipment->cost,
            'charge_amount' => $shipment->charge_amount,
            'payer' => $shipment->payer,
            'status' => $shipment->status,
            'show_on_print' => $shipment->show_on_print,
            'note' => $shipment->note,
        ])->values()->all();
    }
    $initialShipments = array_slice($initialShipments ?: [], 0, 1);
    $initialDebtDays = old('debt_days');
    if ($initialDebtDays === null && $editing && $document->payment_method === 'debt' && $document->due_date) {
        $initialDebtDays = $document->document_date->diffInDays($document->due_date);
    }
    $initialDebtDays = $initialDebtDays ?? 30;
    $frontConfig = [
        'type' => $type,
        'isQuotation' => $isQuotation,
        'vatEnabled' => config('inventory.vat_enabled'),
        'documentId' => $document->id ?? null,
        'initialItems' => $initialItems,
        'initialShipments' => $initialShipments,
        'optionsUrl' => url('/transaction-options'),
        'partnerUrl' => route('partners.quick'),
        'productUrl' => route('products.quick'),
        'serialBatchUrl' => route('serials.quick-purchase'),
        'serialBatchDiscardUrl' => route('serials.quick-purchase.discard'),
        'serialLookupUrl' => route('documents.serial-lookup', $type),
        'csrf' => csrf_token(),
    ];
@endphp
@section('title', $title)
@section('content')
<div class="topbar"><h1>{{ $title }}</h1><div class="actions"><button type="button" id="clear-document-draft">Xóa nháp</button><a class="button document-cancel-link" href="{{ route('documents.index', $type) }}">Quay lại danh sách</a></div></div>
<form method="POST" action="{{ $editing ? route('documents.update', [$type, $document]) : route('documents.store', $type) }}" id="document-form" class="document-shell">
    @csrf @if($editing) @method('PUT') @endif
    <section class="form-section">
        <div class="section-heading"><h2>Thông tin phiếu</h2><button type="button" id="open-partner">+ Tạo đối tác nhanh</button></div>
        <div class="form-grid">
            <label>{{ $type === 'purchase' ? 'Nhà cung cấp' : 'Khách hàng' }}<select name="partner_id" id="partner-select" required><option value="">-- Chọn đối tác --</option>@foreach($partners as $partner)<option value="{{ $partner->id }}" @selected(old('partner_id',$document->partner_id??null)==$partner->id)>{{ $partner->name }} - {{ $partner->phone }}</option>@endforeach</select></label>
            <label>Ngày lập phiếu<input name="document_date" id="document-date" value="{{ old('document_date',$editing?$document->document_date->format('d/m/Y'):now()->format('d/m/Y')) }}" placeholder="dd/mm/yyyy" required></label>
            @if($isQuotation)
                <input type="hidden" name="payment_method" value="paid"><input type="hidden" name="payment_status" value="paid">
                <label>Số ngày báo giá có hiệu lực<input type="number" name="validity_days" id="validity-days" min="1" max="3650" value="{{ old('validity_days',$editing&&$document->valid_until?$document->document_date->diffInDays($document->valid_until):7) }}" required><small>Tính từ ngày tạo báo giá.</small></label>
                <label>Hiệu lực đến<input id="valid-until-preview" readonly></label>
            @else
            <div id="payment-fields" class="payment-fields full {{ old('payment_method',$document->payment_method??'paid')==='debt'?'debt-active':'' }}">
                <label class="payment-method-field">Hình thức thanh toán<select name="payment_method" id="payment-method"><option value="paid" @selected(old('payment_method',$document->payment_method??'paid')==='paid')>Thanh toán ngay</option><option value="debt" @selected(old('payment_method',$document->payment_method??'paid')==='debt')>Công nợ</option></select></label>
                @if(config('inventory.accounting_enabled'))<label id="payment-channel-field">Phương thức thanh toán<select name="payment_channel" id="payment-channel"><option value="cash" @selected(old('payment_channel',$document->payment_channel??'cash')==='cash')>Tiền mặt</option><option value="bank" @selected(old('payment_channel',$document->payment_channel??'cash')==='bank')>Chuyển khoản</option></select><small>Chỉ ghi vào sổ quỹ khi thanh toán ngay.</small></label>@endif
                <input type="hidden" name="payment_status" id="payment-status" value="{{ old('payment_method',$document->payment_method??'paid')==='debt'?'unpaid':'paid' }}">
                <label id="debt-days-field" @if(old('payment_method',$document->payment_method??'paid')!=='debt') hidden @endif>Số ngày được công nợ<input type="number" name="debt_days" id="debt-days" value="{{ $initialDebtDays }}" min="1" max="3650" inputmode="numeric"><small>Tính từ ngày lập phiếu.</small></label>
                <label id="due-date-field" @if(old('payment_method',$document->payment_method??'paid')!=='debt') hidden @endif>Ngày đến hạn trả nợ<input id="due-date" value="{{ old('due_date',$editing?$document->due_date?->format('d/m/Y'):null) }}" readonly><small>Tự động tính theo thời hạn công nợ.</small></label>
            </div>
            @endif
            <label>Mã chứng từ tham chiếu<input name="reference" value="{{ old('reference',$document->reference??'') }}"></label>
            @if(!$isQuotation && config('inventory.warehouses_enabled'))<label>Kho {{ $type==='purchase'?'nhập':'xuất' }}<select name="warehouse_id" id="warehouse-select" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(old('warehouse_id',$document->warehouse_id??$warehouses->first()?->id)===$warehouse->id)>{{ $warehouse->name }}{{ $warehouse->is_default?' · Mặc định':'' }}</option>@endforeach</select></label>@else<input type="hidden" name="warehouse_id" id="warehouse-select" value="{{ $warehouses->firstWhere('is_default',true)?->id??$warehouses->first()?->id }}">@endif
        </div>
    </section>

    @if(!$isQuotation && config('inventory.shipping_enabled'))
    <section class="form-section">
        <div class="section-heading"><h2>Vận chuyển</h2><button type="button" id="add-shipment">+ Thêm vận chuyển</button></div>
        <p class="muted">Chi phí thực trả là khoản cửa hàng phải trả cho giao hàng. Phí tính vào phiếu là khoản thu lại từ khách/nhà cung cấp và sẽ cộng vào tổng phiếu nếu có.</p>
        <div id="shipment-list"></div>
    </section>
    @endif

    <section class="form-section">
        <div class="section-heading"><h2>Sản phẩm trong phiếu: <span id="document-item-count">0</span></h2><button type="button" class="primary" id="add-item">+ Thêm sản phẩm</button></div>
        <div id="document-items"></div>
    </section>

    <section class="form-section form-grid">
        <label class="full">Ghi chú<textarea name="note" rows="3">{{ old('note',$document->note??'') }}</textarea></label>
        <div class="full actions"><button type="submit" class="primary" name="action" value="save">{{ $editing ? 'Cập nhật phiếu' : 'Lưu phiếu' }}</button><button type="submit" name="action" value="print">{{ $editing ? 'Cập nhật & In' : 'Lưu & In' }}</button><a class="button document-cancel-link" href="{{ route('documents.index',$type) }}">Hủy</a></div>
    </section>
    <div class="document-total" id="document-total-box" hidden>Tổng thanh toán sau VAT dự kiến: <span id="document-total">0đ</span></div>
</form>

<dialog id="partner-dialog"><div class="dialog-header"><h2>Tạo đối tác mới</h2><button type="button" id="close-partner">×</button></div><form id="quick-partner-form" class="dialog-body form-grid"><input type="hidden" name="role" value="{{ $type==='purchase'?'supplier':'customer' }}"><label>Loại đối tác<select name="type" id="quick-type"><option value="individual">Cá nhân</option><option value="company">Công ty</option></select></label><label>Tên<input name="name" required></label><label>Số điện thoại<input name="phone" inputmode="numeric" maxlength="11" required></label><label class="full">Địa chỉ<textarea name="address" required></textarea></label><div class="company-only full business-lookup" data-lookup-url="{{ route('partners.business-lookup') }}" hidden><label>Mã số thuế<div class="input-action"><input name="tax_code" inputmode="numeric"><button type="button" class="business-lookup-button">Tra cứu MST</button></div><small class="business-lookup-status"></small></label></div><label class="company-only" hidden>Người đại diện<input name="representative"></label><label class="company-only" hidden>Email nhận hóa đơn<input type="email" name="invoice_email"></label><label class="company-only" hidden>Trạng thái MST<input name="tax_status" readonly></label><label class="company-only" hidden>Cơ quan thuế<input name="tax_authority" readonly></label><input type="hidden" name="tax_lookup_source"><input type="hidden" name="tax_lookup_at"><div id="quick-errors" class="full field-error"></div><div class="full actions"><button type="button" id="cancel-partner">Hủy</button><button type="submit" class="primary">Lưu đối tác</button></div></form></dialog>
<dialog id="product-dialog"><div class="dialog-header"><h2>Tạo sản phẩm nhanh</h2><button type="button" id="close-product">×</button></div><form id="quick-product-form" class="dialog-body form-grid"><label>Tên sản phẩm<input name="name" required></label><label>Loại sản phẩm<select name="product_category_id" required><option value="">Chọn loại sản phẩm</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->tree_label }}</option>@endforeach</select></label><label>Đơn vị tính<select name="unit_id" required><option value="">Chọn đơn vị</option>@foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></label><label>SKU<input name="sku" maxlength="120" placeholder="Để trống để tự tạo"></label><div id="quick-product-errors" class="full field-error"></div><div class="full actions"><button type="button" id="cancel-product">Hủy</button><button type="submit" class="primary">Lưu sản phẩm</button></div></form></dialog>

<dialog id="serial-dialog" class="serial-dialog"><div class="dialog-header"><div><h2>Nhập serial number</h2><small id="serial-dialog-product"></small></div><button type="button" id="serial-close">×</button></div><div class="dialog-body"><textarea id="serial-editor" placeholder="Quét hoặc nhập mỗi serial một dòng"></textarea><div class="dialog-status"><strong id="serial-dialog-count">0/0 serial</strong><span id="serial-dialog-message">Chưa nhập serial</span></div><div id="serial-duplicates" class="serial-summary"></div><div id="serial-invalid" class="serial-summary"></div><div id="purchase-serial-generator" class="opening-warranty-box" hidden><h3>Tạo nhanh serial cho phiếu mua</h3><p class="muted">Dùng khi hàng nhập chưa có serial từ nhà cung cấp. Serial sẽ được lưu thành batch trong Công cụ tạo Serial / QR / Barcode để in tem sau này.</p><div class="form-grid"><label>Số serial cần tạo<input id="purchase-serial-count" type="number" min="1" max="1000" value="1"></label><label>Loại tem<select id="purchase-serial-label-type"><option value="qr">QR + Serial</option><option value="barcode">Barcode + Serial</option></select></label></div><button type="button" class="button" id="purchase-serial-generate">Tạo batch và điền serial</button><p class="muted" id="purchase-serial-print-link" hidden></p></div><div id="serial-options" class="serial-dialog-list"></div><div id="purchase-warranty-box" class="opening-warranty-box" hidden><h3>Bảo hành Hãng/NPP theo từng serial</h3><p class="muted">Dùng cho phiếu mua hàng cũ. Có thể để trống nếu serial không còn bảo hành Hãng/NPP.</p><div id="purchase-warranty-list" class="opening-warranty-list"></div></div><div class="actions" style="margin-top:16px"><button type="button" id="serial-cancel">Hủy</button><button type="button" class="primary" id="serial-apply">Áp dụng serial</button></div></div></dialog>

<template id="item-template"><section class="document-row">
    <label class="product-field">Sản phẩm<div class="input-action"><select data-name="product_id" class="product-select" required><option value="">-- Chọn sản phẩm --</option>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }} - {{ $product->sku }}</option>@endforeach</select>@if($type !== 'sale')<button type="button" class="quick-product-button">+ Mới</button>@endif</div><small class="product-info">Chọn sản phẩm để xem thông tin</small></label>
    <label class="quantity-field">Số lượng<input data-name="quantity" type="number" min="1" max="99999" value="1" required></label>
    @if($isQuotation)<input type="hidden" data-name="serials" class="serial-value" value="">@else<label class="serial-field">Serial number<input type="hidden" data-name="serials" class="serial-value"><input type="hidden" data-name="manufacturer_warranties" class="serial-warranty-value"><input type="hidden" data-name="quick_serial_batch_ids" class="quick-serial-batches"><button type="button" class="serial-launch"><span>Nhập / chọn serial</span><span class="serial-count">0/0</span></button><span class="serial-summary"></span></label>@endif
    <div class="item-details full-row">
        <label>Bảo hành cửa hàng<select data-name="warranty_id"><option value="">Không bảo hành</option>@foreach($warranties as $warranty)<option value="{{ $warranty->id }}">{{ $warranty->name }}</option>@endforeach</select></label>
        @if(config('inventory.used_goods_enabled'))
            @if($type === 'purchase' || $isQuotation)
                <label>Tình trạng<select data-name="condition" class="condition"><option value="new">Hàng mới</option><option value="used">Hàng cũ</option></select></label>
            @else
                <label>Tình trạng<input class="condition-display" value="Chọn serial để xác định" readonly><input type="hidden" data-name="condition" class="condition" value="new"></label>
            @endif
        @else<input type="hidden" data-name="condition" class="condition" value="new">@endif
        <label>Giá tham khảo<select class="price-options"><option value="">Chọn giá có sẵn</option></select></label>
        <label>Đơn giá thanh toán<input data-name="unit_price" class="money-input" inputmode="numeric" value="0" data-max-money="999999999999" required>@if(config('inventory.vat_enabled'))<small>Nếu chọn VAT, nhập giá đã gồm VAT; phiếu in sẽ tự tách đơn giá chưa VAT.</small>@endif</label>
        @if(config('inventory.vat_enabled'))<label class="vat-field">Thuế VAT<select data-name="vat_tax_id" class="vat-tax"><option value="">Không áp dụng VAT</option>@foreach($vatTaxes as $tax)<option value="{{ $tax->id }}" data-rate="{{ (float)$tax->rate }}">{{ $tax->display_name }}</option>@endforeach</select><input type="hidden" data-name="vat_rate" class="vat-rate" value="0"><small>Chỉ áp dụng cho hàng mới. Mặc định theo loại sản phẩm.</small></label>@else<input type="hidden" data-name="vat_tax_id" value=""><input type="hidden" data-name="vat_rate" value="0">@endif
    </div>
    @if(config('inventory.used_goods_enabled'))
    @unless($isQuotation)
        <fieldset class="manufacturer-field full-row" hidden>
            <legend>{{ $type==='purchase'?'Bảo hành Hãng/NPP trên phiếu in/PDF':'Bảo hành tại Hãng/NPP' }}</legend>
            <label class="check manufacturer-print-choice"><input type="checkbox" class="manufacturer-print-toggle"> Hiển thị thông tin còn bảo hành Hãng/NPP của từng serial hàng cũ trên phiếu in/PDF</label>
            <small>Dữ liệu Hãng/NPP và ngày còn bảo hành được lấy theo từng serial trong popup Serial number.</small>
            <input type="hidden" data-name="manufacturer_warranty_provider">
            <input type="hidden" data-name="manufacturer_warranty_until">
            <input type="hidden" data-name="show_manufacturer_warranty" value="0">
        </fieldset>
    @endunless
    @endif
    <div class="full-row row-footer"><button type="button" class="remove-item danger-button">Xóa dòng</button></div>
</section></template>

@if(!$isQuotation && config('inventory.shipping_enabled'))
<template id="shipment-template"><section class="document-row shipment-row">
    <label>Chặng vận chuyển<select data-ship-name="stage" class="shipment-stage">
        @if($type==='purchase')<option value="purchase_inbound">Nhập hàng về kho</option>@endif
        <option value="incoming">Mang đến / nhận vào</option>
        <option value="outgoing">Gửi đi / giao trả</option>
    </select></label>
    <label>Hình thức<select data-ship-name="shipping_method_id" class="shipment-method"><option value="">-- Chọn hình thức --</option>@foreach($shippingMethods as $method)<option value="{{ $method->id }}" data-name="{{ $method->name }}" data-type="{{ $method->type }}" data-contact="{{ $method->contact_name }}" data-phone="{{ $method->contact_phone }}" data-staff="{{ $method->requires_staff ? 1 : 0 }}" data-tracking="{{ $method->requires_tracking_code ? 1 : 0 }}">{{ $method->name }}</option>@endforeach</select><input type="hidden" data-ship-name="method_name" class="shipment-method-name"></label>
    <label class="shipment-staff-field" hidden>Nhân viên giao<select data-ship-name="staff_id"><option value="">Chọn nhân viên</option>@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></label>
    <label>Mã vận đơn<input data-ship-name="tracking_code" placeholder="Mã đơn vị chuyển phát / mã chuyến"></label>
    <label>Người liên hệ<input data-ship-name="contact_name"></label>
    <label>SĐT liên hệ<input data-ship-name="contact_phone"></label>
    <label>Chi phí thực trả<input data-ship-name="cost" class="money-input shipment-money" inputmode="numeric" value="0"><small>Cửa hàng đã/ sẽ trả cho đơn vị giao hàng.</small></label>
    <label>Phí tính vào phiếu<input data-ship-name="charge_amount" class="money-input shipment-charge shipment-money" inputmode="numeric" value="0"><small>Khoản thu lại, cộng vào tổng phiếu nếu có.</small></label>
    <label>Người trả phí thực tế<select data-ship-name="payer"><option value="store">Cửa hàng trả</option><option value="{{ $type==='purchase'?'supplier':'customer' }}">{{ $type==='purchase'?'Nhà cung cấp trả':'Khách hàng trả' }}</option><option value="partner">Đối tác khác trả</option></select></label>
    <label>Trạng thái<select data-ship-name="status"><option value="pending">Chờ gửi</option><option value="shipping">Đang vận chuyển</option><option value="received">Đã nhận</option><option value="cancelled">Đã hủy</option><option value="lost">Thất lạc</option></select></label>
    <label class="check"><input type="checkbox" data-ship-name="show_on_print" value="1" checked> Hiện trên phiếu/PDF</label>
    <label class="full-row">Ghi chú<input data-ship-name="note"></label>
    <div class="full-row row-footer"><button type="button" class="remove-shipment danger-button">Xóa vận chuyển</button></div>
</section></template>
@endif
@endsection

@push('scripts')
<script>
(() => {
    const config = @json($frontConfig);
    const list = document.getElementById('document-items');
    const template = document.getElementById('item-template');
    const shipmentList = document.getElementById('shipment-list');
    const shipmentTemplate = document.getElementById('shipment-template');
    const serialDialog = document.getElementById('serial-dialog');
    const serialEditor = document.getElementById('serial-editor');
    const serialApply = document.getElementById('serial-apply');
    const purchaseWarrantyBox = document.getElementById('purchase-warranty-box');
    const purchaseWarrantyList = document.getElementById('purchase-warranty-list');
    const purchaseSerialGenerator = document.getElementById('purchase-serial-generator');
    const purchaseSerialCount = document.getElementById('purchase-serial-count');
    const purchaseSerialLabelType = document.getElementById('purchase-serial-label-type');
    const purchaseSerialGenerate = document.getElementById('purchase-serial-generate');
    const purchaseSerialPrintLink = document.getElementById('purchase-serial-print-link');
    let activeRow = null;
    let quickProductTarget = null;
    let serialLookupTimer = null;
    let lastDuplicateSignature = '';
    let formSubmitting = false;
    const valuesOf = value => String(value || '').split(/[\n,]+/).map(v => v.trim()).filter(Boolean);
    const unique = values => [...new Set(values)];
    const moneyValue = value => Number(String(value||'0').replace(/\D/g,''))||0;
    const formatMoney = value => moneyValue(value).toLocaleString('vi-VN');
    const beep = () => window.inventoryDuplicateBeep?.();
    const escapeHtml = value => String(value).replace(/[&<>"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[char]));
    const normalizeDate = value => {
        const raw = String(value || '').trim();
        if (!raw) return '';
        const parts = raw.includes('-') ? raw.slice(0,10).split('-').reverse() : raw.split(/[\/\-.]/);
        if (parts.length !== 3) return raw;
        let [day, month, year] = parts.map(part => String(part).trim());
        if (!day || !month || !year) return raw;
        if (year.length === 2) year = `${parseInt(year, 10) >= 70 ? '19' : '20'}${year}`;
        return `${day.padStart(2,'0')}/${month.padStart(2,'0')}/${year.padStart(4,'0')}`;
    };
    const dateForCompare = value => { const normalized = normalizeDate(value); const parts = normalized.split('/'); return parts.length === 3 ? `${parts[2]}-${parts[1]}-${parts[0]}` : String(value || '').slice(0,10); };
    const formatDate = value => normalizeDate(value);
    const isFutureDate = value => value && new Date(`${dateForCompare(value)}T23:59:59`) > new Date();
    const requiredFor = row => (parseInt(row.querySelector('[data-name="quantity"]').value || 0) || 0) * (parseInt(row.dataset.factor || 1) || 1);
    const syncQuantityFromSerials = (row, values) => {
        if (!['sale','purchase'].includes(config.type) || !row || !values.length) return;
        const factor = parseInt(row.dataset.factor || 1) || 1;
        const quantity = Math.max(1, Math.ceil(values.length / factor));
        const field = row.querySelector('[data-name="quantity"]');
        if (field && String(field.value) !== String(quantity)) {
            field.value = quantity;
        }
    };
    const allDuplicateValues = () => { const all = [...list.querySelectorAll('.serial-value')].flatMap(field => valuesOf(field.value)); return new Set(all.filter((value,index) => all.indexOf(value) !== index)); };
    const purchaseWarrantyMap = row => { try { return JSON.parse(row.querySelector('.serial-warranty-value')?.value || '{}') || {}; } catch (_) { return {}; } };
    const batchIdsOf = row => String(row.querySelector('.quick-serial-batches')?.value || '').split(',').map(value => parseInt(value, 10)).filter(Boolean);
    const setBatchIds = (row, ids) => { const field = row.querySelector('.quick-serial-batches'); if (field) field.value = [...new Set(ids.filter(Boolean))].join(','); };
    const pendingBatchIds = () => unique([...list.querySelectorAll('.quick-serial-batches')].flatMap(field => String(field.value || '').split(',').map(value => value.trim()).filter(Boolean))).map(value => parseInt(value, 10)).filter(Boolean);
    const discardPendingBatches = async (ids = pendingBatchIds()) => {
        ids = [...new Set((ids || []).map(value => parseInt(value, 10)).filter(Boolean))];
        if (!ids.length || !config.serialBatchDiscardUrl) return;
        try {
            await fetch(config.serialBatchDiscardUrl, {
                method: 'DELETE',
                headers: {'X-CSRF-TOKEN': config.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json'},
                body: JSON.stringify({batch_ids: ids}),
                keepalive: true
            });
        } catch (_) {}
    };
    const collectPurchaseWarrantyRows = () => { if (!activeRow || !purchaseWarrantyList) return {}; const map=purchaseWarrantyMap(activeRow); purchaseWarrantyList.querySelectorAll('[data-serial]').forEach(row=>{const serial=row.dataset.serial,provider=row.querySelector('[data-provider]').value.trim(),until=row.querySelector('[data-until]').value.trim(); if(provider||until) map[serial]={provider,until}; else delete map[serial];}); return map; };
    const renderPurchaseWarrantyRows = () => {
        if (!purchaseWarrantyBox || !purchaseWarrantyList || !activeRow) return;
        const condition = activeRow.querySelector('.condition')?.value || 'new';
        const values = unique(valuesOf(serialEditor.value));
        purchaseWarrantyBox.hidden = config.type !== 'purchase' || condition !== 'used' || values.length === 0;
        if (purchaseWarrantyBox.hidden) { purchaseWarrantyList.innerHTML = ''; return; }
        const map = collectPurchaseWarrantyRows();
        purchaseWarrantyList.innerHTML = values.map(serial => { const meta=map[serial]||{}; const provider=meta.provider ?? ''; const until=meta.until ?? ''; return `<section class="opening-warranty-row" data-serial="${escapeHtml(serial)}"><strong>${escapeHtml(serial)}</strong><label>Hãng/NPP<input data-provider value="${escapeHtml(provider)}" placeholder="Bỏ trống nếu không có"></label><label>Còn bảo hành tới<input data-until value="${escapeHtml(until)}" placeholder="dd/mm/yyyy"></label></section>`; }).join('');
    };
    const savePurchaseWarrantyRows = () => { if(!activeRow)return; const active=new Set(unique(valuesOf(serialEditor.value))), clean={}; Object.entries(collectPurchaseWarrantyRows()).forEach(([serial,meta])=>{ if(active.has(serial) && (meta.provider || meta.until)) clean[serial]=meta; }); const field=activeRow.querySelector('.serial-warranty-value'); if(field) field.value=JSON.stringify(clean); };
    const refreshNames = () => {
        [...list.children].forEach((row,index) => row.querySelectorAll('[data-name]').forEach(field => field.name = `items[${index}][${field.dataset.name}]`));
        document.getElementById('document-item-count').textContent = list.children.length;
    };
    const shipmentChargeTotal = () => shipmentList ? [...shipmentList.querySelectorAll('.shipment-charge')].reduce((sum,input)=>sum+moneyValue(input.value),0) : 0;
    const refreshShipmentNames = () => {
        if (!shipmentList) return;
        [...shipmentList.children].forEach((row,index)=>row.querySelectorAll('[data-ship-name]').forEach(field=>{field.name=`shipments[${index}][${field.dataset.shipName}]`}));
        const button = document.getElementById('add-shipment');
        if (button) button.hidden = shipmentList.children.length >= 1;
    };
    const refreshTotal = () => { const rows=[...list.children];const total=rows.reduce((sum,row)=>sum+(Number(row.querySelector('[data-name="quantity"]').value)||0)*moneyValue(row.querySelector('[data-name="unit_price"]').value),0)+shipmentChargeTotal();const hasVat=config.vatEnabled&&rows.some(row=>Number(row.querySelector('.vat-rate')?.value||0)>0);document.getElementById('document-total').textContent=total.toLocaleString('vi-VN')+'đ';document.getElementById('document-total-box').hidden=!hasVat; };
    const syncShipmentMethod = row => { const select=row.querySelector('.shipment-method');const option=select?.selectedOptions[0];row.querySelector('.shipment-method-name').value=option?.dataset.name||'';row.querySelector('.shipment-staff-field').hidden=option?.dataset.staff!=='1';const contact=row.querySelector('[data-ship-name="contact_name"]');const phone=row.querySelector('[data-ship-name="contact_phone"]');if(!contact.value)contact.value=option?.dataset.contact||'';if(!phone.value)phone.value=option?.dataset.phone||''; };
    const addShipment = (values = {}) => { if(!shipmentTemplate||!shipmentList)return;if(shipmentList.children.length>=1){shipmentList.firstElementChild?.scrollIntoView({behavior:'smooth',block:'center'});return;}const row=shipmentTemplate.content.firstElementChild.cloneNode(true);shipmentList.appendChild(row);Object.entries(values||{}).forEach(([key,value])=>{const field=row.querySelector(`[data-ship-name="${key}"]`);if(!field)return;if(field.type==='checkbox')field.checked=!!value;else field.value=key.includes('cost')||key==='charge_amount'?formatMoney(value):value;});row.querySelector('.shipment-method').addEventListener('change',()=>syncShipmentMethod(row));row.querySelectorAll('.shipment-money').forEach(input=>input.addEventListener('input',event=>{event.target.value=formatMoney(event.target.value);refreshTotal()}));row.querySelector('.remove-shipment').onclick=()=>{row.remove();refreshShipmentNames();refreshTotal();};syncShipmentMethod(row);refreshShipmentNames();refreshTotal(); };
    const serialState = (row, inputValue = null) => {
        const values = valuesOf(inputValue === null ? row.querySelector('.serial-value').value : inputValue);
        syncQuantityFromSerials(row, values);
        const options = row._serialOptions || [];
        const records = values.map(value => options.find(item => item.serial === value)).filter(Boolean);
        const unknown = config.type === 'sale' ? unique(values.filter(value => !options.some(item => item.serial === value))) : [];
        const conditions = unique(records.map(item => item.condition || 'new'));
        return {values, records, unknown, conditions, incompatible: config.type === 'sale' && conditions.length > 1};
    };
    const purchaseWarrantyHasFuture = row => Object.values(purchaseWarrantyMap(row)).some(meta => isFutureDate(meta?.until || ''));
    const syncRowMetadata = row => {
        const conditionField = row.querySelector('.condition');
        let condition = conditionField?.value || 'new';
        let provider = row.querySelector('[data-name="manufacturer_warranty_provider"]')?.value || '';
        let until = row.querySelector('[data-name="manufacturer_warranty_until"]')?.value || '';
        if (config.type === 'sale') {
            const state = serialState(row);
            condition = state.conditions.length === 1 && !state.unknown.length ? state.conditions[0] : '';
            const record = state.records.find(item => item.condition === 'used' && isFutureDate(item.manufacturer_warranty_until)) || state.records[0];
            provider = record?.manufacturer_warranty_provider || '';
            until = record?.manufacturer_warranty_until || '';
            if (conditionField) conditionField.value = condition || 'new';
            const display = row.querySelector('.condition-display');
            if (display) display.value = condition === 'used' ? 'Hàng cũ (theo serial)' : (condition === 'new' ? 'Hàng mới (theo serial)' : 'Chọn serial để xác định');
            const providerField = row.querySelector('[data-name="manufacturer_warranty_provider"]');
            const untilField = row.querySelector('[data-name="manufacturer_warranty_until"]');
            if (providerField) providerField.value = provider;
            if (untilField) untilField.value = formatDate(until);
        }
        const warrantyValid = condition === 'used' && (config.type === 'sale' ? serialState(row).records.some(item => item.condition === 'used' && isFutureDate(item.manufacturer_warranty_until)) : purchaseWarrantyHasFuture(row));
        const manufacturer = row.querySelector('.manufacturer-field');
        if (manufacturer) manufacturer.hidden = config.type === 'sale' ? !warrantyValid : condition !== 'used';
        const show = row.querySelector('[data-name="show_manufacturer_warranty"]');
        const printToggle = row.querySelector('.manufacturer-print-toggle');
        if (printToggle) {
            if (condition !== 'used') printToggle.checked = false;
            if (show) show.value = condition === 'used' && warrantyValid && printToggle.checked ? '1' : '0';
        } else if (show) {
            show.value = warrantyValid && document.getElementById('show-manufacturer-warranty-note')?.checked ? '1' : '0';
            if (!warrantyValid) show.value = '0';
        }
        const vat = row.querySelector('.vat-rate');
        const vatTax = row.querySelector('.vat-tax');
        if (vatTax) {
            if (!config.vatEnabled || condition !== 'new') vatTax.value = '';
            else if (!row.dataset.vatTouched) vatTax.value = row.dataset.vatTaxId || '';
            vatTax.disabled = condition !== 'new';
            vat.value = vatTax.selectedOptions[0]?.dataset.rate || 0;
        }
        const vatField = row.querySelector('.vat-field');
        if (vatField) vatField.hidden = condition !== 'new';
    };
    const refreshRows = (withSound = false) => {
        if (config.isQuotation) { [...list.children].forEach(syncRowMetadata); refreshTotal(); return; }
        const duplicateSet = allDuplicateValues();
        const signature = [...duplicateSet].sort().join('|');
        if (withSound && signature && signature !== lastDuplicateSignature) beep();
        lastDuplicateSignature = signature;
        [...list.children].forEach(row => {
            syncRowMetadata(row);
            const state = serialState(row);
            const values = state.values;
            const required = requiredFor(row);
            const ownDuplicates = new Set(values.filter((value,index) => values.indexOf(value) !== index));
            const invalid = values.length !== required || ownDuplicates.size > 0 || values.some(value => duplicateSet.has(value)) || state.unknown.length > 0 || state.incompatible;
            row.querySelector('.serial-launch').classList.toggle('invalid', invalid);
            row.querySelector('.serial-count').textContent = `${unique(values).length}/${required}`;
            row.querySelector('.serial-summary').innerHTML = unique(values).slice(0,6).map(value => `<span class="serial-tag ${duplicateSet.has(value)||ownDuplicates.has(value)||state.unknown.includes(value)?'duplicate':''}">${escapeHtml(value)}</span>`).join('') + (unique(values).length > 6 ? `<span class="serial-tag">+${unique(values).length-6}</span>` : '');
        });
        refreshTotal();
    };
    const loadProduct = async (row, preserveSerials = false) => {
        const product = row.querySelector('.product-select');
        if (!preserveSerials) { const staleBatchIds=batchIdsOf(row); if(staleBatchIds.length) discardPendingBatches(staleBatchIds); setBatchIds(row, []); row.querySelector('.serial-value').value = ''; row.dataset.vatTouched = ''; }
        row._serialOptions = [];
        row.querySelector('.price-options').innerHTML = '<option value="">Chọn giá có sẵn</option>';
        row.dataset.factor = 1;
        row.querySelector('.product-info').textContent = 'Chọn sản phẩm để xem thông tin';
        if (!product.value) return refreshRows();
        const query = new URLSearchParams({type:config.type,warehouse:document.getElementById('warehouse-select')?.value||''}); if(config.documentId) query.set('document',config.documentId);
        const response = await fetch(`${config.optionsUrl}/${product.value}?${query}`);
        const data = await response.json();
        row.dataset.factor = data.serial_factor;
        row.dataset.vatRate = data.vat_rate || 0;
        row.dataset.vatTaxId = data.vat_tax_id || '';
        row.querySelector('.product-info').textContent = `${data.sku} · ${data.unit} · ${data.serial_factor} serial/đơn vị`;
        row._serialOptions = data.serials || [];
        const price = row.querySelector('.price-options');
        data.prices.forEach(item => price.add(new Option(`${Number(item.price).toLocaleString('vi-VN')}đ${item.document_code?' · Phiếu '+item.document_code:' · Giá thiết lập'}`,item.price)));
        price.onchange = () => { if(price.value) row.querySelector('[data-name="unit_price"]').value = formatMoney(price.value); refreshTotal(); };
        refreshRows();
    };
    const addRow = async (values = {}) => {
        const row = template.content.firstElementChild.cloneNode(true);
        row.dataset.factor = 1;
        list.appendChild(row);
        row.querySelector('.remove-item').onclick = () => { if(list.children.length === 1) return; discardPendingBatches(batchIdsOf(row)); row.remove(); refreshNames(); refreshRows(); };
        row.querySelector('.product-select').value = values.product_id || '';
        row.querySelector('[data-name="quantity"]').value = values.quantity || 1;
        row.querySelector('.serial-value').value = values.serials || '';
        const serialWarrantyValue = row.querySelector('.serial-warranty-value'); if (serialWarrantyValue) serialWarrantyValue.value = values.manufacturer_warranties || '';
        const quickSerialBatches = row.querySelector('.quick-serial-batches'); if (quickSerialBatches) quickSerialBatches.value = values.quick_serial_batch_ids || '';
        row.querySelector('[data-name="warranty_id"]').value = values.warranty_id || '';
        const conditionField = row.querySelector('[data-name="condition"]'); if (conditionField) conditionField.value = values.condition || 'new';
        row.querySelector('[data-name="unit_price"]').value = formatMoney(values.unit_price || 0);
        const vatTax=row.querySelector('.vat-tax');if(vatTax){vatTax.value=values.vat_tax_id||'';row.dataset.vatTouched=values.vat_tax_id!==undefined?'1':'';vatTax.onchange=()=>{row.dataset.vatTouched='1';syncRowMetadata(row);refreshRows();};}
        ['manufacturer_warranty_provider','manufacturer_warranty_until'].forEach(name => { const field=row.querySelector(`[data-name="${name}"]`); if(field) field.value=values[name]||''; });
        const show = row.querySelector('[data-name="show_manufacturer_warranty"]'); if(show) show.value = values.show_manufacturer_warranty ? '1' : '0';
        const printToggle = row.querySelector('.manufacturer-print-toggle'); if(printToggle){printToggle.checked=!!values.show_manufacturer_warranty;printToggle.onchange=()=>{syncRowMetadata(row);saveDraft();};}
        const condition = row.querySelector('.condition'); if(condition && (config.type === 'purchase' || config.isQuotation)) condition.onchange=()=>{syncRowMetadata(row);refreshRows();};
        row.querySelector('[data-name="quantity"]').oninput = () => refreshRows();
        row.querySelector('[data-name="unit_price"]').oninput = event => { const cursor=event.target.selectionStart; event.target.value=formatMoney(event.target.value); event.target.setSelectionRange(event.target.value.length,event.target.value.length); refreshTotal(); };
        row.querySelector('.product-select').onchange = () => loadProduct(row);
        const quickProductButton = row.querySelector('.quick-product-button');
        if (quickProductButton) quickProductButton.onclick = () => { quickProductTarget = row; document.getElementById('product-dialog').showModal(); };
        if (!config.isQuotation) row.querySelector('.serial-launch').onclick = () => openSerial(row);
        refreshNames();
        await loadProduct(row, true);
    };
    const openSerial = row => {
        activeRow = row;
        serialEditor.value = row.querySelector('.serial-value').value;
        if (purchaseSerialGenerator) {
            purchaseSerialGenerator.hidden = config.type !== 'purchase';
            purchaseSerialCount.value = Math.max(1, requiredFor(row));
        }
        document.getElementById('serial-dialog-product').textContent = row.querySelector('.product-select').selectedOptions[0]?.textContent || 'Chưa chọn sản phẩm';
        renderSerialDialog();
        serialDialog.showModal();
        setTimeout(() => serialEditor.focus(), 50);
    };
    const renderSerialDialog = (withSound = false) => {
        if (!activeRow) return;
        const values = valuesOf(serialEditor.value);
        const duplicateSet = new Set(values.filter((value,index)=>values.indexOf(value)!==index));
        const state = serialState(activeRow, serialEditor.value);
        if (withSound && (duplicateSet.size || state.unknown.length)) beep();
        const required = requiredFor(activeRow);
        document.getElementById('serial-dialog-count').textContent = `${unique(values).length}/${required} serial`;
        const valid = values.length === required && !duplicateSet.size && !state.unknown.length && !state.incompatible;
        document.getElementById('serial-dialog-message').textContent = state.unknown.length ? `Không tìm thấy ${state.unknown.length} serial còn tồn kho` : (state.incompatible ? 'Serial hàng cũ và hàng mới phải tách thành dòng riêng' : (duplicateSet.size ? `Có ${duplicateSet.size} serial trùng` : (values.length===required ? 'Đã đủ số lượng' : `Còn thiếu ${Math.max(0,required-values.length)} serial`)));
        document.getElementById('serial-duplicates').innerHTML = [...duplicateSet].map(value=>`<span class="serial-tag duplicate">Trùng: ${escapeHtml(value)}</span>`).join('');
        document.getElementById('serial-invalid').innerHTML = state.unknown.map(value=>`<span class="serial-tag duplicate">Không tồn tại trong kho: ${escapeHtml(value)}</span>`).join('');
        serialApply.disabled = !valid;
        const options = document.getElementById('serial-options');
        options.innerHTML = (activeRow._serialOptions||[]).map(item=>{const warranty=item.condition==='used'&&isFutureDate(item.manufacturer_warranty_until)?` · BH Hãng/NPP: ${escapeHtml(item.manufacturer_warranty_provider||'Hãng/NPP')} tới ${escapeHtml(formatDate(item.manufacturer_warranty_until))}`:'';return `<button type="button" class="serial-option ${values.includes(item.serial)?'selected':''}" data-serial="${escapeHtml(item.serial)}">${escapeHtml(item.serial)} · ${item.condition==='used'?'Hàng cũ':'Hàng mới'}${warranty}</button>`}).join('');
        options.querySelectorAll('button').forEach(button=>button.onclick=()=>{let selected=valuesOf(serialEditor.value);selected=selected.includes(button.dataset.serial)?selected.filter(value=>value!==button.dataset.serial):[...selected,button.dataset.serial];serialEditor.value=selected.join('\n');renderSerialDialog();});
        renderPurchaseWarrantyRows();
    };
    const normalizeSerialEditor = () => {
        const lines = String(serialEditor.value || '').split(/\n+/).map(value => value.trim()).filter(Boolean);
        const seen = new Set();
        const clean = [];
        let removed = false;
        lines.forEach(value => {
            if (seen.has(value)) {
                removed = true;
                return;
            }
            seen.add(value);
            clean.push(value);
        });
        if (removed) {
            serialEditor.value = clean.join('\n') + (clean.length ? '\n' : '');
            serialEditor.selectionStart = serialEditor.selectionEnd = serialEditor.value.length;
            beep();
        }
        return removed;
    };
    const lookupSerialProduct = () => {
        if (!activeRow || config.type !== 'sale' || activeRow.querySelector('.product-select').value) return;
        const firstSerial = valuesOf(serialEditor.value)[0];
        if (!firstSerial) return;
        clearTimeout(serialLookupTimer);
        serialLookupTimer = setTimeout(async () => {
            try {
                const query = new URLSearchParams({serial:firstSerial,warehouse_id:document.getElementById('warehouse-select')?.value||''});
                const response = await fetch(`${config.serialLookupUrl}?${query}`, {headers:{'Accept':'application/json'}});
                if (!response.ok) return;
                const data = await response.json();
                if (!data.found || !data.product_id) return;
                const select = activeRow.querySelector('.product-select');
                select.value = data.product_id;
                if (select.value) {
                    document.getElementById('serial-dialog-product').textContent = `${data.product} - ${data.sku}`;
                    await loadProduct(activeRow, true);
                    renderSerialDialog();
                    saveDraft();
                }
            } catch (_) {}
        }, 180);
    };
    purchaseSerialGenerate?.addEventListener('click', async () => {
        if (!activeRow || config.type !== 'purchase') return;
        const productId = activeRow.querySelector('.product-select')?.value;
        if (!productId) { alert('Vui lòng chọn sản phẩm trước khi tạo serial.'); return; }
        const count = Math.max(1, Math.min(1000, parseInt(purchaseSerialCount.value || requiredFor(activeRow)) || 1));
        purchaseSerialGenerate.disabled = true;
        try {
            const response = await fetch(config.serialBatchUrl, {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': config.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json'},
                body: JSON.stringify({product_id: productId, quantity: count, label_type: purchaseSerialLabelType?.value || 'qr'})
            });
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(' ') || 'Không tạo được serial.');
            serialEditor.value = (data.serials || []).join('\n');
            if (data.batch_id) setBatchIds(activeRow, [...batchIdsOf(activeRow), data.batch_id]);
            if (purchaseSerialPrintLink && data.print_url) {
                purchaseSerialPrintLink.hidden = false;
                purchaseSerialPrintLink.innerHTML = `Đã tạo batch tạm. <a href="${data.print_url}" target="_blank">Mở trang in tem</a>. Batch sẽ chỉ hiện trong Công cụ Serial sau khi phiếu mua được lưu.`;
            }
            renderSerialDialog();
            saveDraft();
        } catch (error) {
            alert(error.message || 'Không tạo được serial.');
        } finally {
            purchaseSerialGenerate.disabled = false;
        }
    });
    serialEditor.addEventListener('input',()=>{const removed=normalizeSerialEditor();lookupSerialProduct();renderSerialDialog(!removed);saveDraft();});
    serialApply.onclick=()=>{if(serialApply.disabled)return;const values=valuesOf(serialEditor.value);syncQuantityFromSerials(activeRow,values);savePurchaseWarrantyRows();activeRow.querySelector('.serial-value').value=serialEditor.value;serialDialog.close();refreshRows(true);saveDraft();};
    document.getElementById('serial-cancel').onclick=document.getElementById('serial-close').onclick=()=>serialDialog.close();
    document.getElementById('add-item').onclick=()=>addRow({});
    const manufacturerNoteChoice=document.getElementById('manufacturer-note-choice'),manufacturerNoteToggle=document.getElementById('show-manufacturer-warranty-note');const refreshManufacturerChoice=()=>{if(!manufacturerNoteChoice)return;manufacturerNoteChoice.hidden=![...list.children].some(row=>!row.querySelector('.manufacturer-field')?.hidden)};manufacturerNoteToggle?.addEventListener('change',()=>{[...list.children].forEach(syncRowMetadata);refreshManufacturerChoice()});
    const draftKey = `inventory-document-draft-${config.type}-${config.documentId || 'new'}`;
    document.getElementById('clear-document-draft')?.addEventListener('click', () => {
        if (!confirm('Xóa toàn bộ thông tin đang nhập trên phiếu này?')) return;
        localStorage.removeItem(draftKey);
        discardPendingBatches().finally(() => window.location.reload());
    });
    const collectRows = () => [...list.children].map(row => ({
        product_id: row.querySelector('.product-select')?.value || '',
        quantity: row.querySelector('[data-name="quantity"]')?.value || 1,
        serials: row.querySelector('.serial-value')?.value || '',
        manufacturer_warranties: row.querySelector('.serial-warranty-value')?.value || '',
        quick_serial_batch_ids: row.querySelector('.quick-serial-batches')?.value || '',
        warranty_id: row.querySelector('[data-name="warranty_id"]')?.value || '',
        condition: row.querySelector('.condition')?.value || 'new',
        unit_price: moneyValue(row.querySelector('[data-name="unit_price"]')?.value || 0),
        vat_tax_id: row.querySelector('.vat-tax')?.value || '',
        manufacturer_warranty_provider: row.querySelector('[data-name="manufacturer_warranty_provider"]')?.value || '',
        manufacturer_warranty_until: row.querySelector('[data-name="manufacturer_warranty_until"]')?.value || '',
        show_manufacturer_warranty: row.querySelector('[data-name="show_manufacturer_warranty"]')?.value === '1',
    }));
    const collectShipments = () => shipmentList ? [...shipmentList.children].map(row => {
        const data = {};
        row.querySelectorAll('[data-ship-name]').forEach(field => data[field.dataset.shipName] = field.type === 'checkbox' ? field.checked : field.value);
        return data;
    }) : [];
    const saveDraft = () => {
        if (config.documentId) return;
        const form = document.getElementById('document-form');
        const data = Object.fromEntries(new FormData(form).entries());
        data.items = collectRows();
        data.shipments = collectShipments();
        localStorage.setItem(draftKey, JSON.stringify(data));
    };
    const loadDraft = () => {
        if (config.documentId) return null;
        try { return JSON.parse(localStorage.getItem(draftKey) || 'null'); } catch (_) { return null; }
    };
    const draft = loadDraft();
    if (draft) {
        ['partner_id','document_date','payment_method','payment_channel','debt_days','reference','note','validity_days'].forEach(name => {
            const field = document.querySelector(`[name="${name}"]`);
            if (field && draft[name] !== undefined) field.value = draft[name];
        });
    }
    Promise.all((draft?.items?.length ? draft.items : config.initialItems).map(addRow)).then(()=>{refreshRows();refreshManufacturerChoice()});

    const paymentFields=document.getElementById('payment-fields'),payment=document.getElementById('payment-method'),channelField=document.getElementById('payment-channel-field'),channel=document.getElementById('payment-channel'),debtDaysField=document.getElementById('debt-days-field'),debtDays=document.getElementById('debt-days'),due=document.getElementById('due-date-field'),dueDate=document.getElementById('due-date'),documentDate=document.getElementById('document-date'),paymentStatus=document.getElementById('payment-status');
    const parseVietnameseDate=value=>{const parts=String(value||'').split('/').map(Number);if(parts.length!==3||!parts[0]||!parts[1]||!parts[2])return null;const date=new Date(parts[2],parts[1]-1,parts[0]);return date.getFullYear()===parts[2]&&date.getMonth()===parts[1]-1&&date.getDate()===parts[0]?date:null;};
    const formatVietnameseDate=date=>`${String(date.getDate()).padStart(2,'0')}/${String(date.getMonth()+1).padStart(2,'0')}/${date.getFullYear()}`;
    const refreshPayment=()=>{const isDebt=payment.value==='debt';paymentFields.classList.toggle('debt-active',isDebt);debtDaysField.hidden=due.hidden=!isDebt;if(channelField)channelField.hidden=isDebt;if(channel)channel.required=!isDebt;debtDays.required=isDebt;paymentStatus.value=isDebt?'unpaid':'paid';if(!isDebt){dueDate.value='';return;}const start=parseVietnameseDate(documentDate.value),days=parseInt(debtDays.value||0);dueDate.value=start&&days>0?formatVietnameseDate(new Date(start.getFullYear(),start.getMonth(),start.getDate()+days)):'';};
    if(payment){payment.onchange=refreshPayment;debtDays.oninput=refreshPayment;documentDate.oninput=refreshPayment;documentDate.onchange=refreshPayment;refreshPayment();}
    if(config.isQuotation){const days=document.getElementById('validity-days'),preview=document.getElementById('valid-until-preview');const refreshValidity=()=>{const start=parseVietnameseDate(documentDate.value),count=parseInt(days.value||0);preview.value=start&&count>0?formatVietnameseDate(new Date(start.getFullYear(),start.getMonth(),start.getDate()+count)):'';};days.oninput=refreshValidity;documentDate.oninput=refreshValidity;documentDate.onchange=refreshValidity;refreshValidity();}
    const partnerDialog=document.getElementById('partner-dialog'),quick=document.getElementById('quick-partner-form'),quickType=document.getElementById('quick-type');
    const quickTypeChanged=()=>document.querySelectorAll('.company-only').forEach(element=>{const company=quickType.value==='company';element.hidden=!company;element.querySelectorAll('input').forEach(input=>{if(['tax_code','representative'].includes(input.name))input.required=company;if(!company)input.value='';});});
    document.getElementById('open-partner').onclick=()=>partnerDialog.showModal();document.getElementById('close-partner').onclick=document.getElementById('cancel-partner').onclick=()=>partnerDialog.close();quickType.onchange=quickTypeChanged;quickTypeChanged();
    quick.onsubmit=async event=>{event.preventDefault();const response=await fetch(config.partnerUrl,{method:'POST',headers:{'X-CSRF-TOKEN':config.csrf,'Accept':'application/json'},body:new FormData(quick)});const data=await response.json();if(!response.ok){document.getElementById('quick-errors').textContent=Object.values(data.errors||{}).flat().join(' ');return}document.getElementById('partner-select').add(new Option(`${data.name} - ${data.phone}`,data.id,true,true));partnerDialog.close();quick.reset();};
    const productDialog=document.getElementById('product-dialog'),quickProduct=document.getElementById('quick-product-form');
    document.getElementById('close-product').onclick=document.getElementById('cancel-product').onclick=()=>productDialog.close();
    quickProduct.onsubmit=async event=>{event.preventDefault();const response=await fetch(config.productUrl,{method:'POST',headers:{'X-CSRF-TOKEN':config.csrf,'Accept':'application/json'},body:new FormData(quickProduct)});const data=await response.json();if(!response.ok){document.getElementById('quick-product-errors').textContent=Object.values(data.errors||{}).flat().join(' ');return}document.querySelectorAll('.product-select').forEach(select=>select.add(new Option(`${data.name} - ${data.sku}`,data.id,false,false)));if(quickProductTarget){quickProductTarget.querySelector('.product-select').value=data.id;await loadProduct(quickProductTarget);}productDialog.close();quickProduct.reset();document.getElementById('quick-product-errors').textContent='';saveDraft();};
    document.getElementById('warehouse-select')?.addEventListener('change',()=>[...list.children].forEach(row=>loadProduct(row,false)));
    document.getElementById('add-shipment')?.addEventListener('click',()=>addShipment({show_on_print:true,stage:config.type==='purchase'?'purchase_inbound':'outgoing'}));
    (draft?.shipments?.length ? draft.shipments : (config.initialShipments||[])).slice(0,1).forEach(addShipment);
    refreshShipmentNames();
    document.getElementById('document-form').addEventListener('input', saveDraft);
    document.getElementById('document-form').addEventListener('change', saveDraft);
    document.getElementById('document-form').addEventListener('submit',event=>{refreshRows();refreshShipmentNames();const invalid=config.isQuotation?[]:[...list.querySelectorAll('.serial-launch.invalid')];if(invalid.length){event.preventDefault();invalid[0].scrollIntoView({behavior:'smooth',block:'center'});beep();alert(config.type==='sale'?'Vui lòng kiểm tra serial: chỉ được xuất serial còn tồn kho, đúng sản phẩm, đúng kho và cùng tình trạng.':'Vui lòng kiểm tra số lượng hoặc serial bị trùng trước khi lưu.');return;}formSubmitting=true;document.querySelectorAll('.money-input').forEach(input=>input.value=moneyValue(input.value));localStorage.removeItem(draftKey);});
    document.querySelectorAll('.document-cancel-link').forEach(link=>link.addEventListener('click',event=>{const ids=pendingBatchIds();if(!ids.length)return;event.preventDefault();discardPendingBatches(ids).finally(()=>{window.location.href=link.href;});}));
    window.addEventListener('beforeunload',()=>{if(!formSubmitting)discardPendingBatches();});
})();
</script>
@endpush


