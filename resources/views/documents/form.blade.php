@extends('layouts.app')
@php
    $editing = isset($document) && $document;
    $isQuotation = $type === 'quotation';
    $warehouseOperationMode = (bool) ($warehouseOperationMode ?? false);
    $canManageWarehouseFulfillment = (bool) ($canManageWarehouseFulfillment ?? false);
    $warehouseCanProcess = (bool) ($warehouseCanProcess ?? false);
    $products = $products ?? collect();
    $categories = $categories ?? collect();
    $units = $units ?? collect();
    $canQuickCreateProduct = auth()->user()?->canDo('products', 'create') ?? false;
    $canQuickCreateCategory = auth()->user()?->canDo('product_categories', 'create') ?? false;
    $canQuickCreateUnit = auth()->user()?->canDo('units', 'create') ?? false;
    $warranties = $warranties ?? collect();
    $vatTaxes = $vatTaxes ?? collect();
    $warehouses = $warehouses ?? collect();
    $shippingMethods = $shippingMethods ?? collect();
    $users = $users ?? collect();
    $titleKey = match ($type) {
        'purchase' => $editing ? 'ui.documents.edit_purchase_title' : 'ui.documents.create_purchase_title',
        'quotation' => $editing ? 'ui.documents.edit_quotation_title' : 'ui.documents.create_quotation_title',
        default => $editing ? 'ui.documents.edit_sale_title' : 'ui.documents.create_sale_title',
    };
    $title = __($titleKey);
    $initialItems = old('items');
    if ($initialItems === null && $editing) {
        $initialItems = $document->items->map(function ($item) use ($type, $warehouseOperationMode) {
            return [
                'document_item_id' => $item->id,
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'serials' => $warehouseOperationMode
                    ? $item->fulfillmentSerials->pluck('serialNumber.serial')->filter()->join("\n")
                    : ($type === 'purchase' ? $item->sourceSerials : $item->soldSerials)->pluck('serial')->join("\n"),
                'fulfillment_claims' => $warehouseOperationMode
                    ? $item->fulfillmentSerials->map(fn ($claim) => [
                        'id' => (int) $claim->id,
                        'serial' => (string) $claim->serialNumber?->serial,
                    ])->values()
                    : [],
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
    $documentDateInputValue = old('document_date', $editing ? $document->document_date->toDateString() : now()->toDateString());
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', (string) $documentDateInputValue, $documentDateParts)) {
        $documentDateInputValue = "{$documentDateParts[3]}-{$documentDateParts[2]}-{$documentDateParts[1]}";
    }
    $documentDateDisplayValue = implode('/', array_reverse(explode('-', $documentDateInputValue)));
    $fulfillmentMode = $editing
        ? ($document->fulfillment_mode ?? 'direct')
        : config('inventory.sale_fulfillment_mode', 'direct');
    $frontConfig = [
        'type' => $type,
        'isQuotation' => $isQuotation,
        'fulfillmentMode' => $fulfillmentMode,
        'warehouseOperationMode' => $warehouseOperationMode,
        'canManageWarehouseFulfillment' => $canManageWarehouseFulfillment,
        'warehouseCanProcess' => $warehouseCanProcess,
        'usedGoodsEnabled' => config('inventory.used_goods_enabled'),
        'vatEnabled' => config('inventory.vat_enabled'),
        'documentId' => $document->id ?? null,
        'initialItems' => $initialItems,
        'initialShipments' => $initialShipments,
        'optionsUrl' => url('/transaction-options'),
        'availabilityUrl' => route('transaction-options.availability'),
        'partnerUrl' => route('partners.quick'),
        'productUrl' => route('products.quick'),
        'productImageFallback' => asset(config('inventory.store_logo', 'images/store-logo.png')),
        'serialBatchUrl' => route('serials.quick-purchase'),
        'serialBatchDiscardUrl' => route('serials.quick-purchase.discard'),
        'serialLookupUrl' => route('documents.serial-lookup', $type),
        'serialReservationUrl' => route('serial-reservations.reserve'),
        'serialReservationStatusUrl' => route('serial-reservations.status'),
        'serialReservationReleaseUrl' => route('serial-reservations.release'),
        'csrf' => csrf_token(),
        'warehouseFulfillment' => $editing && $type === 'sale' && $fulfillmentMode === 'warehouse' ? [
            'status' => $document->fulfillment_status,
            'assignedTo' => $document->warehouse_assigned_to,
            'currentUserId' => auth()->id(),
            'claimUrl' => route('warehouse-fulfillment.claim', $document),
            'scanUrl' => route('warehouse-fulfillment.scan', $document),
            'syncItemUrl' => route('warehouse-fulfillment.items.serials.sync', [$document, '__ITEM__']),
            'removeUrl' => route('warehouse-fulfillment.serials.destroy', [$document, '__CLAIM__']),
            'fulfillUrl' => route('warehouse-fulfillment.fulfill', $document),
            'releaseUrl' => route('warehouse-fulfillment.release', $document),
            'showUrl' => route('documents.show', ['sale', $document]),
        ] : null,
        'i18n' => __('ui.documents'),
        'serverErrors' => $errors->messages(),
    ];
@endphp
@section('title', $title)
@push('styles')
@php
    $documentsCssPath = public_path('css/documents-v2.css');
@endphp
<link rel="stylesheet" href="{{ asset('css/documents-v2.css') }}?v={{ is_file($documentsCssPath) ? substr(sha1_file($documentsCssPath), 0, 12) : config('inventory.version') }}">
<style>
    .quick-product-choice { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 8px; align-items: end; }
    .quick-product-prerequisite .dialog-body { min-width: min(100%, 520px); }
    .quick-product-prerequisite-status { min-height: 1.25rem; margin: 0; }
    @media (max-width: 480px) { .quick-product-choice { grid-template-columns: 1fr; } }
</style>
@endpush
@section('content')
<div class="topbar"><h1>{{ $title }}</h1><div class="actions"><button type="button" id="clear-document-draft" @if($warehouseOperationMode) hidden disabled @endif>{{ __('ui.documents.clear_draft') }}</button><a class="button document-cancel-link" href="{{ route('documents.index', $type) }}">{{ __('ui.documents.back_to_list') }}</a></div></div>
<form method="POST" action="{{ $editing ? route('documents.update', [$type, $document]) : route('documents.store', $type) }}" id="document-form" @class(['document-shell', 'document-v2', 'warehouse-operation-mode' => $warehouseOperationMode]) data-document-type="{{ $type }}" novalidate>
    @csrf @if($editing) @method('PUT') @endif
    <input type="hidden" name="_items_expected_count" id="items-expected-count" value="{{ count($initialItems) }}">
    <input type="hidden" name="_shipments_expected_count" id="shipments-expected-count" value="{{ count($initialShipments) }}">
    <input type="hidden" name="_serial_reservation_token" id="serial-reservation-token">
    <section class="form-section document-header-band" @if($warehouseOperationMode) inert aria-disabled="true" @endif>
        <div class="section-heading"><h2>{{ __('ui.documents.document_info') }}</h2><button type="button" id="open-partner">+ {{ __('ui.documents.quick_partner') }}</button></div>
        <div class="form-grid document-header-grid">
            <label @class(['document-header-field', 'has-error' => $errors->has('partner_id')])><span>{{ $type === 'purchase' ? __('ui.documents.supplier') : __('ui.documents.customer') }}</span><select name="partner_id" id="partner-select" data-assistant-target="document-partner" required><option value="">-- {{ __('ui.documents.select_partner') }} --</option>@foreach($partners as $partner)<option value="{{ $partner->id }}" @selected(old('partner_id',$document->partner_id??null)==$partner->id)>{{ $partner->name }} - {{ $partner->phone }}</option>@endforeach</select>@error('partner_id')<small class="field-error">{{ $message }}</small>@else<small aria-hidden="true">&nbsp;</small>@enderror</label>
            <label @class(['document-header-field', 'has-error' => $errors->has('document_date')])><span>{{ __('ui.documents.document_date') }}</span><x-date-control wrapper-class="document-date-input-pair" id="document-date-picker" value="{{ $documentDateInputValue }}" aria-label="{{ __('ui.documents.document_date') }}"><x-slot:display><input type="text" id="document-date-display" data-assistant-target="document-date" value="{{ $documentDateDisplayValue }}" inputmode="numeric" autocomplete="off" placeholder="dd/mm/yyyy" required data-invalid-message="{{ __('ui.documents.document_date_format_help') }}"><input type="hidden" name="document_date" id="document-date" value="{{ $documentDateInputValue }}"></x-slot:display></x-date-control>@error('document_date')<small class="field-error">{{ $message }}</small>@else<small aria-hidden="true">&nbsp;</small>@enderror</label>
            @if($type === 'sale')
                <label class="document-header-field"><span>{{ __('ui.documents.salesperson') }}</span><select name="salesperson_id" id="salesperson-select" data-assistant-target="document-salesperson">@foreach($users as $user)<option value="{{ $user->id }}" @selected((int) old('salesperson_id', $document->salesperson_id ?? auth()->id()) === (int) $user->id)>{{ $user->name }}</option>@endforeach</select><small>{{ __('ui.documents.salesperson_help') }}</small></label>
                @if(config('inventory.sale_fulfillment_mode', 'direct') === 'warehouse')
                    <label class="document-header-field fulfillment-mode-field"><span>{{ __('ui.warehouse_fulfillment.mode_label') }}</span><span class="fulfillment-mode-display">{{ __('ui.warehouse_fulfillment.warehouse_mode') }}</span><input type="hidden" name="fulfillment_mode" id="fulfillment-mode" value="{{ $fulfillmentMode }}"><small id="fulfillment-mode-help">{{ __('ui.warehouse_fulfillment.warehouse_mode_help') }}</small></label>
                @else
                    <input type="hidden" name="fulfillment_mode" id="fulfillment-mode" value="{{ $fulfillmentMode }}">
                @endif
            @endif
            @if($isQuotation)
                <input type="hidden" name="payment_method" value="paid"><input type="hidden" name="payment_status" value="paid">
                <label class="document-header-field"><span>{{ __('ui.documents.quotation_validity_days') }}</span><input type="number" name="validity_days" id="validity-days" min="1" max="3650" value="{{ old('validity_days',$editing&&$document->valid_until?$document->document_date->diffInDays($document->valid_until):7) }}" required><small>{{ __('ui.documents.quotation_validity_help') }}</small></label>
                <label class="document-header-field"><span>{{ __('ui.documents.validity') }}</span><input id="valid-until-preview" readonly><small aria-hidden="true">&nbsp;</small></label>
            @endif
            <label class="document-header-field"><span>{{ __('ui.documents.reference') }}</span><input name="reference" value="{{ old('reference',$document->reference??'') }}"><small aria-hidden="true">&nbsp;</small></label>
            @if(!$isQuotation && config('inventory.warehouses_enabled'))<label class="document-header-field"><span>{{ $type==='purchase' ? __('ui.documents.warehouse_in') : __('ui.documents.warehouse_out') }}</span><select name="warehouse_id" id="warehouse-select" data-assistant-target="document-warehouse" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(old('warehouse_id',$document->warehouse_id??$warehouses->first()?->id)===$warehouse->id)>{{ $warehouse->name }}{{ $warehouse->is_default ? ' - ' . __('ui.documents.default_warehouse_suffix') : '' }}</option>@endforeach</select><small aria-hidden="true">&nbsp;</small></label>@else<input type="hidden" name="warehouse_id" id="warehouse-select" value="{{ $warehouses->firstWhere('is_default',true)?->id??$warehouses->first()?->id }}">@endif
        </div>
    </section>

    <div class="document-workspace">
        <main class="document-main-column">
            <section class="form-section document-items-section">
                <div class="section-heading document-items-toolbar"><div><h2>{{ __('ui.documents.items_count', ['count' => '']) }}<span id="document-item-count">0</span></h2><small>{{ __('ui.documents.items_helper') }}</small></div><button type="button" class="primary" id="add-item" @if($warehouseOperationMode) hidden disabled @endif>+ {{ __('ui.documents.add_product') }}</button></div>
                <div class="document-items-columns" aria-hidden="true">
                    <span>{{ __('ui.documents.product') }}</span>
                    <span>{{ __('ui.documents.quantity') }}</span>
                    <span>{{ __('ui.documents.condition') }}</span>
                    <span>{{ __('ui.documents.select_price') }}</span>
                    <span>{{ __('ui.documents.payment_unit_price') }}</span>
                    <span>{{ __('ui.documents.grand_total') }}</span>
                    <span></span>
                </div>
                <div id="document-items"></div>
                @if($canManageWarehouseFulfillment)
                <div id="warehouse-inline-workflow" class="warehouse-inline-workflow">
                    <div class="warehouse-inline-status">
                        <span>{{ __('ui.common.status') }}: <strong id="warehouse-inline-status">{{ __('ui.warehouse_fulfillment.status_'.$document->fulfillment_status) }}</strong></span>
                        <span>{{ __('ui.warehouse_fulfillment.progress') }}: <strong id="warehouse-inline-progress">{{ $document->items->sum(fn ($item) => $item->fulfillmentSerials->count()) }}/{{ $document->items->sum(fn ($item) => (int) $item->quantity * max(1, (int) $item->product?->unit?->serial_factor)) }}</strong></span>
                        <span>{{ __('ui.warehouse_fulfillment.assignee') }}: <strong>{{ $document->warehouseAssignee?->name ?: '-' }}</strong></span>
                    </div>
                    <p id="warehouse-inline-feedback" role="status" aria-live="polite"></p>
                    @if(!$document->warehouse_assigned_to && $document->fulfillment_status === 'pending')
                        <button type="button" class="primary" id="warehouse-inline-claim">{{ __('ui.warehouse_fulfillment.claim') }}</button>
                    @endif
                    @if($warehouseCanProcess)
                        <div class="warehouse-inline-actions">
                            <button type="button" class="primary" id="warehouse-inline-complete" @disabled($document->fulfillment_status !== 'ready')>{{ __('ui.warehouse_fulfillment.complete') }}</button>
                        </div>
                        <div class="warehouse-inline-cancel">
                            <label><span>{{ __('ui.warehouse_fulfillment.return_reason') }}</span><textarea id="warehouse-inline-reason" maxlength="500"></textarea></label>
                            <button type="button" class="danger-button" id="warehouse-inline-release">{{ __('ui.warehouse_fulfillment.return_to_sales') }}</button>
                        </div>
                    @endif
                </div>
                @endif
            </section>

            @if(!$isQuotation && config('inventory.shipping_enabled'))
            <details class="form-section document-secondary-section" @if(count($initialShipments)) open @endif @if($warehouseOperationMode) inert aria-disabled="true" @endif>
                <summary><span><strong>{{ __('ui.documents.shipping') }}</strong><small>{{ __('ui.documents.shipping_help') }}</small></span><button type="button" id="add-shipment">+ {{ __('ui.documents.shipping_add') }}</button></summary>
                <div id="shipment-list"></div>
            </details>
            @endif
        </main>

        <aside class="document-summary-rail" @if($warehouseOperationMode) inert aria-disabled="true" @endif>
            <section class="form-section document-summary-card">
                <h2>{{ __('ui.documents.document_summary') }}</h2>
                <dl class="document-summary-lines">
                    <div><dt>{{ __('ui.documents.subtotal') }}</dt><dd id="document-subtotal">0{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</dd></div>
                    <div><dt>{{ __('ui.documents.tax_total') }}</dt><dd id="document-tax-total">0{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</dd></div>
                    <div><dt>{{ __('ui.documents.shipping') }}</dt><dd id="document-shipping-total">0{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</dd></div>
                    <div class="document-summary-grand"><dt>{{ __('ui.documents.grand_total') }}</dt><dd id="document-total">0{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</dd></div>
                </dl>
            </section>

            @unless($isQuotation)
            <section id="payment-fields" class="form-section document-payment-card payment-fields {{ old('payment_method',$document->payment_method??'paid')==='debt'?'debt-active':'' }}">
                <h2>{{ __('ui.documents.payment_method') }}</h2>
                <label class="payment-method-field">{{ __('ui.documents.payment_method') }}<select name="payment_method" id="payment-method"><option value="paid" @selected(old('payment_method',$document->payment_method??'paid')==='paid')>{{ __('ui.documents.paid_payment') }}</option><option value="debt" @selected(old('payment_method',$document->payment_method??'paid')==='debt')>{{ __('ui.documents.debt_payment') }}</option></select></label>
                @if(config('inventory.accounting_enabled'))<label id="payment-channel-field">{{ __('ui.documents.payment_channel') }}<select name="payment_channel" id="payment-channel"><option value="cash" @selected(old('payment_channel',$document->payment_channel??'cash')==='cash')>{{ __('ui.documents.cash') }}</option><option value="bank" @selected(old('payment_channel',$document->payment_channel??'cash')==='bank')>{{ __('ui.documents.bank') }}</option></select><small>{{ __('ui.documents.payment_channel_help') }}</small></label>@endif
                <input type="hidden" name="payment_status" id="payment-status" value="{{ old('payment_method',$document->payment_method??'paid')==='debt'?'unpaid':'paid' }}">
                <label id="debt-days-field" @if(old('payment_method',$document->payment_method??'paid')!=='debt') hidden @endif>{{ __('ui.documents.debt_days') }}<input type="number" name="debt_days" id="debt-days" value="{{ $initialDebtDays }}" min="1" max="3650" inputmode="numeric"><small>{{ __('ui.documents.debt_days_help') }}</small></label>
                <label id="due-date-field" @if(old('payment_method',$document->payment_method??'paid')!=='debt') hidden @endif>{{ __('ui.documents.due_date') }}<input id="due-date" value="{{ old('due_date',$editing?$document->due_date?->format('d/m/Y'):null) }}" readonly><small>{{ __('ui.documents.due_date_help') }}</small></label>
            </section>
            @endunless

            <section class="form-section document-note-card">
                <label>{{ __('ui.documents.note') }}<textarea name="note" rows="5" placeholder="{{ __('ui.documents.note_placeholder') }}">{{ old('note',$document->note??'') }}</textarea></label>
            </section>
        </aside>
    </div>
    <footer class="document-action-bar" @if($warehouseOperationMode) hidden @endif>
        <div class="document-action-total"><small>{{ __('ui.documents.estimated_total_after_vat') }}</small><strong id="document-total-action">0{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</strong></div>
        <div class="actions document-submit-actions"><a class="button document-cancel-link" href="{{ route('documents.index',$type) }}">{{ __('ui.documents.cancel') }}</a><button type="submit" name="action" value="print">{{ $editing ? __('ui.documents.update_print') : __('ui.documents.save_print') }}</button><button type="submit" class="primary" name="action" value="save">{{ $editing ? __('ui.documents.update_document') : __('ui.documents.save_document') }}</button></div>
    </footer>
    <button type="button" class="primary document-floating-add-item is-toolbar-visible" id="floating-add-item" @if($warehouseOperationMode) hidden disabled @endif>+ {{ __('ui.documents.add_product') }}</button>
</form>

<dialog id="partner-dialog"><div class="dialog-header"><h2>{{ __('ui.documents.quick_partner_title') }}</h2><button type="button" id="close-partner" aria-label="{{ __('ui.common.close') }}">&times;</button></div><form id="quick-partner-form" class="dialog-body form-grid"><input type="hidden" name="role" value="{{ $type==='purchase'?'supplier':'customer' }}"><label>{{ __('ui.documents.partner_type') }}<select name="type" id="quick-type"><option value="individual">{{ __('ui.documents.individual') }}</option><option value="company">{{ __('ui.documents.company') }}</option></select></label><label>{{ __('ui.documents.name') }}<input name="name" required></label><label>{{ __('ui.documents.phone') }}<input name="phone" inputmode="numeric" maxlength="11" required></label><label class="full">{{ __('ui.documents.address') }}<textarea name="address" required></textarea></label><div class="company-only full business-lookup" data-lookup-url="{{ route('partners.business-lookup') }}" hidden><label>{{ __('ui.documents.tax_code') }}<div class="input-action"><input name="tax_code" inputmode="numeric"><button type="button" class="business-lookup-button">{{ __('ui.documents.lookup_tax_code') }}</button></div><small class="business-lookup-status"></small></label></div><label class="company-only" hidden>{{ __('ui.documents.representative') }}<input name="representative"></label><label class="company-only" hidden>{{ __('ui.documents.invoice_email') }}<input type="email" name="invoice_email"></label><label class="company-only" hidden>{{ __('ui.documents.tax_status') }}<input name="tax_status" readonly></label><label class="company-only" hidden>{{ __('ui.documents.tax_authority') }}<input name="tax_authority" readonly></label><input type="hidden" name="tax_lookup_source"><input type="hidden" name="tax_lookup_at"><div id="quick-errors" class="full field-error"></div><div class="full actions"><button type="button" id="cancel-partner">{{ __('ui.documents.cancel') }}</button><button type="submit" class="primary">{{ __('ui.documents.save_partner') }}</button></div></form></dialog>
@if($canQuickCreateProduct)
<dialog id="product-dialog"><div class="dialog-header"><h2>{{ __('ui.documents.quick_product_title') }}</h2><button type="button" id="close-product" aria-label="{{ __('ui.common.close') }}">&times;</button></div><form id="quick-product-form" class="dialog-body form-grid" enctype="multipart/form-data"><label>{{ __('ui.documents.product_name') }}<input name="name" required></label><div class="quick-product-choice"><label>{{ __('ui.documents.product_category') }}<select id="quick-product-category" name="product_category_id" required><option value="">{{ __('ui.documents.select_category') }}</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->tree_label }}</option>@endforeach</select></label>@if($canQuickCreateCategory)<button type="button" class="button" data-open-product-prerequisite="category">{{ __('ui.documents.quick_category') }}</button>@endif</div><div class="quick-product-choice"><label>{{ __('ui.documents.unit') }}<select id="quick-product-unit" name="unit_id" required><option value="">{{ __('ui.documents.select_unit') }}</option>@foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></label>@if($canQuickCreateUnit)<button type="button" class="button" data-open-product-prerequisite="unit">{{ __('ui.documents.quick_unit') }}</button>@endif</div><label>{{ __('ui.documents.sku') }}<input name="sku" maxlength="120" placeholder="{{ __('ui.documents.auto_sku_placeholder') }}"></label><label class="full">{{ __('product_images.field') }}<input type="file" name="image" accept="image/png,image/jpeg,image/webp"><small>{{ __('product_images.optional_help') }}</small></label><div id="quick-product-errors" class="full field-error" aria-live="polite"></div><div class="full actions"><button type="button" id="cancel-product">{{ __('ui.documents.cancel') }}</button><button type="submit" class="primary">{{ __('ui.documents.save_product') }}</button></div></form></dialog>
@endif
@if($canQuickCreateProduct && ($canQuickCreateCategory || $canQuickCreateUnit))
<dialog id="product-prerequisite-dialog" class="quick-product-prerequisite"><div class="dialog-header"><h2 id="product-prerequisite-title"></h2><button type="button" data-close-product-prerequisite aria-label="{{ __('ui.common.close') }}">&times;</button></div><form id="product-prerequisite-form" class="dialog-body form-grid"><label>{{ __('ui.products.form.quick_name') }}<input name="name" maxlength="255" required></label><label data-prerequisite-parent hidden>{{ __('ui.master_data.parent_group') }}<select name="parent_id"><option value="">{{ __('ui.master_data.parent_none') }}</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->tree_label }}</option>@endforeach</select><small>{{ __('ui.master_data.parent_help') }}</small></label>@if(config('inventory.vat_enabled'))<label data-prerequisite-vat hidden>{{ __('ui.master_data.applied_vat') }}<select name="vat_tax_id"><option value="">{{ __('ui.master_data.not_applicable_vat') }}</option>@foreach($vatTaxes as $tax)<option value="{{ $tax->id }}">{{ $tax->display_name }}</option>@endforeach</select><small>{{ __('ui.master_data.vat_help') }}</small></label>@endif<label data-prerequisite-factor hidden>{{ __('ui.master_data.units_extra_label') }}<input type="number" name="serial_factor" value="1" min="1" max="1000" step="1" required></label><p class="full field-error quick-product-prerequisite-status" data-product-prerequisite-status aria-live="polite"></p><div class="full actions"><button type="button" data-close-product-prerequisite>{{ __('ui.documents.cancel') }}</button><button type="submit" class="primary">{{ __('ui.products.form.quick_create_confirm') }}</button></div></form></dialog>
@endif

<dialog id="serial-dialog" class="serial-dialog"><div class="dialog-header"><div><h2>{{ __('ui.documents.serial_dialog_title') }}</h2><small id="serial-dialog-product"></small></div><button type="button" id="serial-close" aria-label="{{ __('ui.common.close') }}">&times;</button></div><div class="dialog-body"><textarea id="serial-editor" placeholder="{{ __('ui.documents.serial_placeholder') }}"></textarea><div class="serial-camera-tools"><button type="button" id="serial-camera-open">{{ __('ui.documents.scan_camera') }}</button><span id="serial-camera-status" role="status" aria-live="polite"></span></div><div id="serial-camera-panel" class="serial-camera-panel" hidden><video id="serial-camera-video" playsinline muted></video><div id="serial-camera-focus" aria-hidden="true" style="position:absolute;left:12%;top:22%;width:76%;height:56%;border:3px solid rgba(255,255,255,.9);border-radius:12px;box-shadow:0 0 0 999px rgba(0,0,0,.28);pointer-events:none"></div><canvas id="serial-camera-canvas" hidden></canvas><div id="serial-camera-controls" class="serial-camera-controls" hidden><label id="serial-camera-zoom-wrap" hidden>{{ __('ui.documents.camera_zoom') }}<input id="serial-camera-zoom" type="range" aria-label="{{ __('ui.documents.camera_zoom') }}"></label><button type="button" id="serial-camera-refocus" hidden>{{ __('ui.documents.refocus_camera') }}</button></div><button type="button" id="serial-camera-stop">{{ __('ui.documents.stop_camera') }}</button></div><div class="dialog-status"><strong id="serial-dialog-count">0/0 serial</strong><span id="serial-dialog-message">{{ __('ui.documents.serial_not_entered') }}</span></div><div id="serial-duplicates" class="serial-summary"></div><div id="serial-invalid" class="serial-summary"></div><div id="purchase-serial-generator" class="opening-warranty-box" hidden><h3>{{ __('ui.documents.quick_serial_for_purchase') }}</h3><p class="muted">{{ __('ui.documents.quick_serial_help') }}</p><div class="form-grid"><label>{{ __('ui.documents.serial_count_to_create') }}<input id="purchase-serial-count" type="number" min="1" max="1000" value="1"></label><label>{{ __('ui.documents.label_type') }}<select id="purchase-serial-label-type"><option value="qr">QR + Serial</option><option value="barcode">Barcode + Serial</option></select></label></div><button type="button" class="button" id="purchase-serial-generate">{{ __('ui.documents.create_batch_fill_serial') }}</button><p class="muted" id="purchase-serial-print-link" hidden></p></div><div id="serial-options" class="serial-dialog-list"></div><div id="purchase-warranty-box" class="opening-warranty-box" hidden><h3>{{ __('ui.documents.manufacturer_warranty_by_serial') }}</h3><p class="muted">{{ __('ui.documents.manufacturer_warranty_by_serial_help') }}</p><div id="purchase-warranty-list" class="opening-warranty-list"></div></div><div class="actions" style="margin-top:16px"><button type="button" id="serial-cancel">{{ __('ui.documents.cancel') }}</button><button type="button" class="primary" id="serial-apply">{{ __('ui.documents.apply_serial') }}</button></div></div></dialog>

<template id="item-template"><section class="document-row">
    <label class="product-field">{{ __('ui.documents.product') }}<div class="product-picker"><span class="product-row-thumbnail is-fallback"><img src="{{ asset(config('inventory.store_logo', 'images/store-logo.png')) }}" alt="{{ __('product_images.fallback_alt', ['name' => '']) }}"></span><div class="input-action"><select data-name="product_id" data-assistant-target="document-product" class="product-select" required><option value="" data-image-src="{{ asset(config('inventory.store_logo', 'images/store-logo.png')) }}" data-image-fallback="1">-- {{ __('ui.documents.select_product') }} --</option>@foreach($products as $product)@php $stockTotal = (int) ($product->stock_total ?? $product->stock_quantity ?? 0); $availableSerialCount = (int) ($product->available_serial_count ?? 0); $saleUnavailable = $type === 'sale' && $stockTotal <= 0 && $availableSerialCount <= 0; $productImagePath = trim((string) ($product->image_path ?? '')); @endphp<option value="{{ $product->id }}" @disabled($saleUnavailable) data-disabled="{{ $saleUnavailable ? '1' : '0' }}" data-image-src="{{ asset($productImagePath !== '' ? $productImagePath : config('inventory.store_logo', 'images/store-logo.png')) }}" data-image-fallback="{{ $productImagePath === '' ? '1' : '0' }}" data-image-alt="{{ $product->name }}">{{ $product->name }} - {{ $product->sku }}{{ $saleUnavailable ? ' (' . __('ui.documents.product_out_of_stock') . ')' : '' }}</option>@endforeach</select>@if($type !== 'sale' && $canQuickCreateProduct)<button type="button" class="quick-product-button">+ {{ __('ui.documents.quick_new') }}</button>@endif</div></div><small class="product-info">{{ __('ui.documents.product_info_hint') }}</small></label>
    <label class="quantity-field">{{ __('ui.documents.quantity') }}<input data-name="quantity" data-assistant-target="document-quantity" class="document-value-input" type="number" min="1" max="200" step="1" value="1" required data-required-message="{{ __('ui.documents.validation_item_quantity_required') }}" data-integer-message="{{ __('ui.documents.validation_item_quantity_integer') }}" data-min-message="{{ __('ui.documents.validation_item_quantity_min') }}" data-max-message="{{ __('ui.documents.validation_item_quantity_max') }}"><small class="quantity-availability" aria-live="polite"></small></label>
    <div class="item-details full-row">
        @if(config('inventory.used_goods_enabled'))
            @if($type === 'purchase' || $isQuotation)
                <label class="condition-field">{{ __('ui.documents.condition') }}<select data-name="condition" data-assistant-target="document-condition" class="condition"><option value="new">{{ __('ui.documents.condition_new') }}</option><option value="used">{{ __('ui.documents.condition_used') }}</option></select></label>
            @else
                <label class="condition-field">{{ __('ui.documents.condition') }}<span class="condition-display" role="status" aria-live="polite" title="{{ __('ui.documents.condition_by_serial') }}">{{ __('ui.documents.condition_by_serial') }}</span><select class="warehouse-condition" data-assistant-target="document-condition" @hidden($fulfillmentMode !== 'warehouse')><option value="new">{{ __('ui.documents.condition_new') }}</option><option value="used">{{ __('ui.documents.condition_used') }}</option></select><input type="hidden" data-name="condition" class="condition" value="new"></label>
            @endif
        @else<input type="hidden" data-name="condition" class="condition" value="new">@endif
        <label class="price-field">{{ __('ui.documents.select_price') }}<select class="price-options"><option value="">{{ __('ui.documents.select_price') }}</option></select></label>
        <label class="unit-price-field">{{ __('ui.documents.payment_unit_price') }}<input data-name="unit_price" data-assistant-target="document-unit-price" class="money-input document-value-input" inputmode="numeric" value="0" data-max-money="999999999" required data-required-message="{{ __('ui.documents.validation_item_price_required') }}" data-integer-message="{{ __('ui.documents.validation_item_price_integer') }}" data-min-message="{{ __('ui.documents.validation_item_price_min') }}" data-max-message="{{ __('ui.documents.validation_item_price_max') }}">@if(config('inventory.vat_enabled'))<small>{{ __('ui.documents.vat_price_help') }}</small>@endif</label>
    </div>
    <div class="line-total-cell"><span>{{ __('ui.documents.grand_total') }}</span><strong class="line-total-value">0{{ config('inventory.currency_suffix', __('ui.common.currency_suffix')) }}</strong></div>
    <details class="document-advanced full-row">
        <summary><span>{{ __('ui.documents.additional_information') }}</span><small>{{ __('ui.documents.additional_information_help') }}</small></summary>
        <div class="document-advanced-grid">
            @if($isQuotation)
                <input type="hidden" data-name="serials" class="serial-value" value="">
            @else
                <label class="serial-field"><span class="document-field-label">Serial number</span><input type="hidden" data-name="serials" class="serial-value"><input type="hidden" data-name="manufacturer_warranties" class="serial-warranty-value"><input type="hidden" data-name="quick_serial_batch_ids" class="quick-serial-batches"><button type="button" class="serial-launch" data-assistant-target="document-serials"><span>{{ __('ui.documents.serial_dialog_title') }}</span><span class="serial-count">0/0</span></button><span class="serial-summary document-field-help"></span>@if($type === 'purchase')<small class="document-field-help">{{ __('ui.documents.manufacturer_warranty_by_serial') }}</small>@endif</label>
            @endif
            <label class="source-warranty-field"><span class="document-field-label">{{ __(match ($type) { 'purchase' => 'ui.documents.purchase_warranty_label', 'sale' => 'ui.documents.sale_warranty_label', default => 'ui.documents.store_warranty' }) }}</span><select data-name="warranty_id"><option value="">{{ __('ui.documents.no_store_warranty') }}</option>@foreach($warranties as $warranty)<option value="{{ $warranty->id }}">{{ $warranty->name }}</option>@endforeach</select><small class="document-field-help" aria-hidden="true">&nbsp;</small></label>
            @if(config('inventory.used_goods_enabled'))
            @unless($isQuotation)
                @if($type === 'purchase')
                    <input type="hidden" data-name="manufacturer_warranty_provider">
                    <input type="hidden" data-name="manufacturer_warranty_until">
                    <input type="hidden" data-name="show_manufacturer_warranty" value="1">
                    <div class="manufacturer-managed-field" hidden>
                        <strong class="document-field-label">{{ __('ui.documents.manufacturer_warranty_at_provider') }}</strong>
                        <span class="document-readonly-control">{{ __('ui.documents.manufacturer_warranty_by_serial') }}</span>
                        <small class="document-field-help">{{ __('ui.documents.manufacturer_warranty_by_serial_help') }}</small>
                    </div>
                @else
                    <fieldset class="manufacturer-field" hidden>
                        <legend>{{ __('ui.documents.manufacturer_warranty_at_provider') }}</legend>
                        <label class="check manufacturer-print-choice"><input type="checkbox" class="manufacturer-print-toggle"><span>{{ __('ui.documents.show_manufacturer_warranty') }}</span></label>
                        <small>{{ __('ui.documents.manufacturer_warranty_source_help') }}</small>
                        <input type="hidden" data-name="manufacturer_warranty_provider">
                        <input type="hidden" data-name="manufacturer_warranty_until">
                        <input type="hidden" data-name="show_manufacturer_warranty" value="0">
                    </fieldset>
                @endif
            @endunless
            @endif
            @if(config('inventory.vat_enabled'))<label class="vat-field"><span class="document-field-label">{{ __('ui.documents.vat') }}</span><select data-name="vat_tax_id" class="vat-tax"><option value="">{{ __('ui.documents.vat_not_applicable') }}</option>@foreach($vatTaxes as $tax)<option value="{{ $tax->id }}" data-rate="{{ (float)$tax->rate }}">{{ $tax->display_name }}</option>@endforeach</select><small class="document-field-help">{{ __('ui.documents.vat_new_only_help') }}</small><input type="hidden" data-name="vat_rate" class="vat-rate" value="0"></label>@else<input type="hidden" data-name="vat_tax_id" value=""><input type="hidden" data-name="vat_rate" value="0">@endif
        </div>
    </details>
    <div class="row-footer document-row-action"><button type="button" class="remove-item danger-button" aria-label="{{ __('ui.documents.remove_line') }}" title="{{ __('ui.documents.remove_line') }}">&times;</button></div>
</section></template>

@if(!$isQuotation && config('inventory.shipping_enabled'))
<template id="shipment-template"><section class="document-row shipment-row">
    <label>{{ __('ui.documents.shipping_stage') }}<select data-ship-name="stage" class="shipment-stage">
        @if($type==='purchase')<option value="purchase_inbound">{{ __('ui.documents.shipping_stage_purchase_inbound') }}</option>@endif
        <option value="incoming">{{ __('ui.documents.shipping_stage_incoming') }}</option>
        <option value="outgoing">{{ __('ui.documents.shipping_stage_outgoing') }}</option>
    </select></label>
    <label>{{ __('ui.documents.shipping_method') }}<select data-ship-name="shipping_method_id" class="shipment-method"><option value="">-- {{ __('ui.documents.select_shipping_method') }} --</option>@foreach($shippingMethods as $method)<option value="{{ $method->id }}" data-name="{{ $method->name }}" data-type="{{ $method->type }}" data-contact="{{ $method->contact_name }}" data-phone="{{ $method->contact_phone }}" data-staff="{{ $method->requires_staff ? 1 : 0 }}" data-tracking="{{ $method->requires_tracking_code ? 1 : 0 }}">{{ $method->name }}</option>@endforeach</select><input type="hidden" data-ship-name="method_name" class="shipment-method-name"></label>
    <label class="shipment-staff-field" hidden>{{ __('ui.documents.shipping_staff') }}<select data-ship-name="staff_id"><option value="">{{ __('ui.documents.select_staff') }}</option>@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></label>
    <label>{{ __('ui.documents.tracking_code') }}<input data-ship-name="tracking_code" placeholder="{{ __('ui.documents.tracking_placeholder') }}"></label>
    <label>{{ __('ui.documents.shipping_contact_name') }}<input data-ship-name="contact_name"></label>
    <label>{{ __('ui.documents.shipping_contact_phone') }}<input data-ship-name="contact_phone"></label>
    <label>{{ __('ui.documents.actual_shipping_cost') }}<input data-ship-name="cost" class="money-input shipment-money" inputmode="numeric" value="0"><small>{{ __('ui.documents.actual_shipping_cost_help') }}</small></label>
    <label>{{ __('ui.documents.shipping_charge_on_document') }}<input data-ship-name="charge_amount" class="money-input shipment-charge shipment-money" inputmode="numeric" value="0"><small>{{ __('ui.documents.shipping_charge_help') }}</small></label>
    <label>{{ __('ui.documents.actual_fee_payer') }}<select data-ship-name="payer"><option value="store">{{ __('ui.documents.payer_store') }}</option><option value="{{ $type==='purchase'?'supplier':'customer' }}">{{ $type==='purchase'?__('ui.documents.payer_supplier'):__('ui.documents.payer_customer') }}</option><option value="partner">{{ __('ui.documents.payer_partner') }}</option></select></label>
    <label>{{ __('ui.documents.shipping_status') }}<select data-ship-name="status"><option value="pending">{{ __('ui.documents.shipping_status_pending') }}</option><option value="shipping">{{ __('ui.documents.shipping_status_shipping') }}</option><option value="received">{{ __('ui.documents.shipping_status_received') }}</option><option value="cancelled">{{ __('ui.documents.shipping_status_cancelled') }}</option><option value="lost">{{ __('ui.documents.shipping_status_lost') }}</option></select></label>
    <label class="check"><input type="checkbox" data-ship-name="show_on_print" value="1" checked> {{ __('ui.documents.show_on_print_pdf') }}</label>
    <label class="full-row">{{ __('ui.documents.note') }}<input data-ship-name="note"></label>
    <div class="full-row row-footer"><button type="button" class="remove-shipment danger-button">{{ __('ui.documents.shipping_remove') }}</button></div>
</section></template>
@endif
@endsection

@push('scripts')
<script src="{{ asset('js/third-party/zxing-browser/zxing-browser.min.js') }}?v=0.2.1"></script>
<script>
(() => {
    const config = @json($frontConfig);
    const t = config.i18n || {};
    const fulfillmentModeSelect = document.getElementById('fulfillment-mode');
    const isWarehouseSale = () => config.type === 'sale'
        && (fulfillmentModeSelect?.value || config.fulfillmentMode) === 'warehouse';
    const currencySuffix = @json(config('inventory.currency_suffix', __('ui.common.currency_suffix')));
    const list = document.getElementById('document-items');
    const template = document.getElementById('item-template');
    const shipmentList = document.getElementById('shipment-list');
    const shipmentTemplate = document.getElementById('shipment-template');
    const serialDialog = document.getElementById('serial-dialog');
    const serialEditor = document.getElementById('serial-editor');
    const serialApply = document.getElementById('serial-apply');
    const serialCameraOpen = document.getElementById('serial-camera-open');
    const serialCameraStop = document.getElementById('serial-camera-stop');
    const serialCameraPanel = document.getElementById('serial-camera-panel');
    const serialCameraVideo = document.getElementById('serial-camera-video');
    const serialCameraCanvas = document.getElementById('serial-camera-canvas');
    const serialCameraStatus = document.getElementById('serial-camera-status');
    const serialCameraControls = document.getElementById('serial-camera-controls');
    const serialCameraZoomWrap = document.getElementById('serial-camera-zoom-wrap');
    const serialCameraZoom = document.getElementById('serial-camera-zoom');
    const serialCameraRefocus = document.getElementById('serial-camera-refocus');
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
    let serialCameraStream = null;
    let serialCameraTimer = null;
    let serialCameraDecoderControls = null;
    let serialCameraGeneration = 0;
    let serialCameraCandidate = '';
    let serialCameraCandidateHits = 0;
    let serialCameraLockedUntil = 0;
    let serialCameraNativeMisses = 0;
    let serialCameraFallbackStarted = false;
    let serialScanAudioContext = null;
    let lastDuplicateSignature = '';
    let formSubmitting = false;
    const reservationInstance = crypto.randomUUID?.() || `${Date.now()}-${Math.random()}`;
    let reservationTabToken = sessionStorage.getItem('inventory-serial-tab-token') || (crypto.randomUUID?.().replaceAll('-', '') || `${Date.now()}${Math.random()}`.replace(/\D/g, ''));
    sessionStorage.setItem('inventory-serial-tab-token', reservationTabToken);
    document.getElementById('serial-reservation-token').value = reservationTabToken;
    let reservationEstablished = false;
    const reservationChannel = typeof BroadcastChannel === 'function' ? new BroadcastChannel('inventory-serial-reservations') : null;
    reservationChannel?.addEventListener('message', event => {
        const message = event.data || {};
        if (message.type === 'hello' && reservationEstablished && message.token === reservationTabToken && message.instance !== reservationInstance) {
            reservationChannel.postMessage({type:'token-in-use', target:message.instance});
        }
        if (message.type === 'token-in-use' && message.target === reservationInstance) {
            reservationTabToken = (crypto.randomUUID?.().replaceAll('-', '') || `${Date.now()}${Math.random()}`.replace(/\D/g, ''));
            sessionStorage.setItem('inventory-serial-tab-token', reservationTabToken);
            document.getElementById('serial-reservation-token').value = reservationTabToken;
        }
        if (message.type === 'claimed' && message.token !== reservationTabToken && config.type === 'sale') {
            const selected = new Set(allSelectedSerials());
            if ((message.serials || []).some(serial => selected.has(serial))) renewReservations();
        }
    });
    reservationChannel?.postMessage({type:'hello', token:reservationTabToken, instance:reservationInstance});
    setTimeout(() => { reservationEstablished = true; }, 200);
    const reservationRequest = async (url, serials) => {
        const response = await fetch(url, {
            method:'POST', keepalive:true,
            headers:{'X-CSRF-TOKEN':config.csrf, Accept:'application/json', 'Content-Type':'application/json'},
            body:JSON.stringify({serials, context:'sale', tab_token:reservationTabToken, warehouse_id:document.getElementById('warehouse-select')?.value||null, document_id:config.documentId||null})
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || (t.serial_check_sale || 'Serial is unavailable.'));
        return data;
    };
    const reserveSerials = async serials => {
        if (config.type !== 'sale' || config.warehouseOperationMode) return;
        const selected=unique(serials);
        if(!selected.length)return;
        for(let offset=0;offset<selected.length;offset+=100)await reservationRequest(config.serialReservationUrl, selected.slice(offset,offset+100));
        reservationChannel?.postMessage({type:'claimed', token:reservationTabToken, serials:selected});
    };
    const releaseSerials = serials => {
        if (config.type !== 'sale' || config.warehouseOperationMode || !serials.length) return Promise.resolve();
        return reservationRequest(config.serialReservationReleaseUrl, unique(serials)).catch(() => {});
    };
    const markReservedOptions = async options => {
        if (config.type !== 'sale' || config.warehouseOperationMode) return;
        const buttons = [...options.querySelectorAll('[data-serial]')];
        for (let offset=0; offset<buttons.length; offset+=100) {
            const chunk=buttons.slice(offset,offset+100);
            try {
                const response=await reservationRequest(config.serialReservationStatusUrl,chunk.map(button=>button.dataset.serial));
                chunk.forEach(button=>{const state=response.serials?.[button.dataset.serial];if(state?.reserved&&!state.mine){button.disabled=true;button.setAttribute('aria-disabled','true');button.classList.add('selected-elsewhere');button.title=t.serial_reserved_other;}});
            } catch (_) {}
        }
    };
    const allSelectedSerials = () => [...list.querySelectorAll('.serial-value')].flatMap(field => valuesOf(field.value));
    let reservationWarning = '';
    const renewReservations = async () => {
        if (config.type !== 'sale' || config.warehouseOperationMode || formSubmitting || document.hidden) return;
        const selected=unique(allSelectedSerials());
        if(!selected.length)return;
        try { await reserveSerials(selected); return; } catch (_) {}
        for (const serial of selected) {
            try { await reserveSerials([serial]); }
            catch (error) {
                document.querySelectorAll('.serial-value').forEach(field => {
                    const values = valuesOf(field.value);
                    if (values.includes(serial)) field.value = values.filter(value => value !== serial).join('\n');
                });
                refreshRows(true);
                if (reservationWarning !== `${serial}:${error.message}`) { reservationWarning = `${serial}:${error.message}`; alert(error.message); }
            }
        }
    };
    setInterval(renewReservations, 20000);
    setInterval(async()=>{if(config.type==='sale'&&serialDialog.open&&activeRow){await loadProduct(activeRow,true);renderSerialDialog();}},10000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            renewReservations();
            refreshProductAvailability?.();
        }
    });
    const valuesOf = value => String(value || '').split(/[\n,]+/).map(v => v.trim()).filter(Boolean);
    const unique = values => [...new Set(values)];
    const moneyValue = value => Number(String(value||'0').replace(/\D/g,''))||0;
    const formatMoney = value => moneyValue(value).toLocaleString('vi-VN');
    const localizeDocumentValue = field => {
        field.setCustomValidity('');
        if (field.validity.valueMissing) {
            field.setCustomValidity(field.dataset.requiredMessage || '');
        } else if (field.type === 'number') {
            if (field.validity.badInput || field.validity.stepMismatch) field.setCustomValidity(field.dataset.integerMessage || '');
            else if (field.validity.rangeUnderflow) field.setCustomValidity(field.dataset.minMessage || '');
            else if (field.validity.rangeOverflow) field.setCustomValidity(field.dataset.maxMessage || '');
        } else {
            const raw = String(field.value || '').trim();
            if (raw === '') field.setCustomValidity(field.dataset.requiredMessage || '');
            else if (raw.startsWith('-')) field.setCustomValidity(field.dataset.minMessage || '');
            else if (!/^\d{1,3}(?:\.\d{3})*$|^\d+$/.test(raw)) field.setCustomValidity(field.dataset.integerMessage || '');
            else if (moneyValue(raw) > Number(field.dataset.maxMoney || Number.MAX_SAFE_INTEGER)) field.setCustomValidity(field.dataset.maxMessage || '');
        }
        return field.validity.valid;
    };
    const beep = () => window.inventoryDuplicateBeep?.();
    const escapeHtml = value => String(value).replace(/[&<>"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[char]));
    const syncOpenComboViewport = wrapper => {
        const openWrapper = wrapper || document.querySelector('.document-v2 .combo-search[data-open="1"]');
        if (!openWrapper) return;
        const viewport = window.visualViewport;
        const viewportTop = viewport?.offsetTop || 0;
        const viewportBottom = viewportTop + (viewport?.height || window.innerHeight);
        const rect = openWrapper.getBoundingClientRect();
        const mobileFlow = window.matchMedia('(max-width: 480px)').matches;
        const availableHeight = mobileFlow
            ? Math.max(120, Math.min(240, (viewport?.height || window.innerHeight) * .38))
            : Math.max(96, Math.min(240, viewportBottom - rect.bottom - 12));
        openWrapper.style.setProperty('--document-combo-max-height', `${Math.round(availableHeight)}px`);
        if (mobileFlow
            && openWrapper.contains(document.activeElement)
            && (rect.top < viewportTop + 12 || rect.bottom + 112 > viewportBottom)) {
            openWrapper.scrollIntoView({behavior: 'smooth', block: 'center'});
        }
    };
    window.visualViewport?.addEventListener('resize', () => requestAnimationFrame(() => syncOpenComboViewport()));
    window.visualViewport?.addEventListener('scroll', () => requestAnimationFrame(() => syncOpenComboViewport()));
    const syncProductThumbnail = row => {
        const option = row.querySelector('.product-select')?.selectedOptions?.[0];
        const frame = row.querySelector('.product-row-thumbnail');
        const image = frame?.querySelector('img');
        if (!frame || !image) return;
        const fallback = !option?.value || option.dataset.imageFallback === '1';
        image.src = option?.dataset.imageSrc || config.productImageFallback;
        image.alt = option?.dataset.imageAlt || option?.textContent?.trim() || '';
        frame.classList.toggle('is-fallback', fallback);
    };
    const enhanceSelectSearch = (select, placeholder) => {
        if (!select || select.dataset.searchReady === '1') return;
        select.dataset.searchReady = '1';
        const isRequired = select.required;
        select.dataset.comboRequired = isRequired ? '1' : '0';
        if (isRequired) {
            select.required = false;
            select.removeAttribute('required');
        }
        select.classList.add('combo-native-select');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');
        select.hidden = true;
        select.style.display = 'none';
        const wrapper = document.createElement('div');
        wrapper.className = 'combo-search';
        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        const partnerHeaderBand = select.id === 'partner-select' ? select.closest('.document-header-band') : null;
        const syncPartnerHeaderLayer = () => partnerHeaderBand?.classList.toggle('partner-combo-active', wrapper.dataset.open === '1');
        const input = document.createElement('input');
        input.type = 'search';
        input.className = 'combo-filter';
        input.placeholder = placeholder;
        input.autocomplete = 'off';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        if (isRequired) input.setAttribute('aria-required', 'true');
        wrapper.insertBefore(input, select);
        const suggestions = document.createElement('div');
        suggestions.className = 'combo-suggestions';
        suggestions.id = `${select.id || `document-combo-${document.querySelectorAll('.combo-search').length}`}-suggestions`;
        suggestions.setAttribute('role', 'listbox');
        input.setAttribute('aria-controls', suggestions.id);
        wrapper.appendChild(suggestions);
        const error = document.createElement('small');
        error.className = 'combo-error field-error';
        error.hidden = true;
        wrapper.appendChild(error);
        const optionText = option => option?.textContent?.trim() || '';
        const isOptionDisabled = option => option?.disabled || option?.dataset?.disabled === '1' || option?.getAttribute('aria-disabled') === 'true';
        const syncLabel = () => { input.value = select.value ? optionText(select.selectedOptions[0]) : ''; };
        const clearError = () => {
            wrapper.classList.remove('is-invalid');
            error.hidden = true;
            error.textContent = '';
            input.setCustomValidity('');
        };
        wrapper.validateRequired = () => {
            if (select.dataset.comboRequired !== '1' || select.value) {
                clearError();
                return true;
            }
            const message = t.required_select;
            wrapper.classList.add('is-invalid');
            input.setCustomValidity(message);
            error.textContent = message;
            error.hidden = false;
            wrapper.scrollIntoView({behavior: 'smooth', block: 'center'});
            setTimeout(() => {
                input.focus({preventScroll: true});
                input.reportValidity?.();
            }, 250);
            return false;
        };
        const close = () => {
            wrapper.dataset.open = '0';
            input.setAttribute('aria-expanded', 'false');
            syncPartnerHeaderLayer();
        };
        const render = () => {
            const keyword = input.value.toLowerCase().trim();
            const options = [...select.options].filter(option => option.value && (!keyword || optionText(option).toLowerCase().includes(keyword))).slice(0, 10);
            suggestions.innerHTML = options.length
                ? options.map(option => {
                    const disabled = isOptionDisabled(option);
                    const classes = disabled ? ' class="is-disabled"' : '';
                    const disabledAttr = disabled ? ' disabled aria-disabled="true"' : '';
                    return `<button type="button" role="option" data-value="${escapeHtml(option.value)}"${classes}${disabledAttr}>${escapeHtml(optionText(option))}</button>`;
                }).join('')
                : `<span role="status">${escapeHtml(t.no_suggestion || 'No matching suggestions.')}</span>`;
            wrapper.dataset.open = options.length || keyword ? '1' : '0';
            wrapper.dataset.suggestionState = options.length ? 'results' : (keyword ? 'empty' : 'closed');
            input.setAttribute('aria-expanded', wrapper.dataset.open === '1' ? 'true' : 'false');
            syncPartnerHeaderLayer();
            if (wrapper.dataset.open === '1') requestAnimationFrame(() => syncOpenComboViewport(wrapper));
        };
        suggestions.addEventListener('click', event => {
            const button = event.target.closest('button[data-value]');
            if (!button || button.disabled || button.classList.contains('is-disabled')) return;
            select.value = button.dataset.value;
            syncLabel();
            clearError();
            close();
            select.dispatchEvent(new Event('change', {bubbles: true}));
        });
        input.addEventListener('input', () => {
            clearError();
            render();
        });
        input.addEventListener('focus', render);
        input.addEventListener('keydown', event => {
            if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && wrapper.dataset.open !== '1') render();
            const buttons = [...suggestions.querySelectorAll('button[data-value]:not(:disabled)')];
            const activeIndex = buttons.findIndex(button => button.dataset.active === '1');
            const setActive = index => {
                buttons.forEach(button => button.removeAttribute('data-active'));
                const button = buttons[index];
                if (!button) return;
                button.id ||= `${suggestions.id}-option-${index}`;
                button.dataset.active = '1';
                input.setAttribute('aria-activedescendant', button.id);
                button.scrollIntoView({block: 'nearest'});
            };
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                setActive(event.key === 'ArrowDown'
                    ? Math.min(buttons.length - 1, activeIndex + 1)
                    : Math.max(0, activeIndex - 1));
                return;
            }
            if (event.key === 'Enter' && activeIndex >= 0) {
                event.preventDefault();
                buttons[activeIndex].click();
                return;
            }
            if (event.key === 'Escape') {
                close();
                input.removeAttribute('aria-activedescendant');
                input.blur();
            }
        });
        select.addEventListener('change', () => {
            syncLabel();
            if (select.value) clearError();
        });
        document.addEventListener('click', event => { if (!wrapper.contains(event.target)) close(); });
        syncLabel();
    };
    enhanceSelectSearch(document.getElementById('partner-select'), t.type_partner_search || 'Type name or phone...');
    const normalizeDate = value => {
        const raw = String(value || '').trim();
        if (!raw) return '';
        const digits = raw.replace(/\D/g, '');
        if (!/[\/\-.]/.test(raw) && (digits.length === 6 || digits.length === 8)) {
            const day = digits.slice(0, 2);
            const month = digits.slice(2, 4);
            let year = digits.slice(4);
            if (year.length === 2) year = `${parseInt(year, 10) >= 70 ? '19' : '20'}${year}`;
            return `${day}/${month}/${year}`;
        }
        const parts = raw.includes('-') ? raw.slice(0,10).split('-').reverse() : raw.split(/[\/\-.]/);
        if (parts.length !== 3) return raw;
        let [day, month, year] = parts.map(part => String(part).trim());
        if (!day || !month || !year) return raw;
        if (year.length === 2) year = `${parseInt(year, 10) >= 70 ? '19' : '20'}${year}`;
        return `${day.padStart(2,'0')}/${month.padStart(2,'0')}/${year.padStart(4,'0')}`;
    };
    const dateToPickerValue = value => {
        const normalized = normalizeDate(value);
        const parts = normalized.split('/');
        return parts.length === 3 ? `${parts[2]}-${parts[1]}-${parts[0]}` : '';
    };
    const pickerToDate = value => {
        const parts = String(value || '').split('-');
        return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : '';
    };
    const bindWarrantyDateInputs = root => {
        root.querySelectorAll('[data-until]').forEach(input => {
            const picker = input.closest('label')?.querySelector('[data-until-picker]');
            const syncPicker = () => { if (picker) picker.value = dateToPickerValue(input.value); };
            input.addEventListener('blur', () => { input.value = normalizeDate(input.value); syncPicker(); });
            input.addEventListener('change', () => { input.value = normalizeDate(input.value); syncPicker(); });
            picker?.addEventListener('change', () => { input.value = pickerToDate(picker.value); });
            syncPicker();
        });
    };
    const dateForCompare = value => { const normalized = normalizeDate(value); const parts = normalized.split('/'); return parts.length === 3 ? `${parts[2]}-${parts[1]}-${parts[0]}` : String(value || '').slice(0,10); };
    const formatDate = value => normalizeDate(value);
    const isFutureDate = value => value && new Date(`${dateForCompare(value)}T23:59:59`) > new Date();
    const requiredFor = row => (parseInt(row.querySelector('[data-name="quantity"]').value || 0) || 0) * (parseInt(row.dataset.factor || 1) || 1);
    const availabilityCondition = row => isWarehouseSale()
        ? (row.querySelector('.warehouse-condition')?.value || 'new')
        : 'total';
    const availabilityForRow = row => {
        if (config.type !== 'sale' || !row._availability) return null;
        return Number(row._availability[availabilityCondition(row)] ?? 0);
    };
    const refreshAvailabilityState = () => {
        if (config.type !== 'sale') return true;
        const grouped = new Map();
        [...list.children].forEach(row => {
            const productId = row.querySelector('.product-select')?.value;
            if (!productId) return;
            const key = `${productId}:${availabilityCondition(row)}`;
            grouped.set(key, (grouped.get(key) || 0) + (parseInt(row.querySelector('[data-name="quantity"]')?.value || 0) || 0));
        });
        let valid = true;
        [...list.children].forEach(row => {
            const productId = row.querySelector('.product-select')?.value;
            const field = row.querySelector('[data-name="quantity"]');
            const feedback = row.querySelector('.quantity-availability');
            const available = availabilityForRow(row);
            if (!productId || available === null || !field || !feedback) {
                if (feedback) feedback.textContent = '';
                return;
            }
            const condition = availabilityCondition(row);
            const requested = grouped.get(`${productId}:${condition}`) || 0;
            const conditionText = condition === 'total'
                ? (t.product || 'product')
                : (condition === 'used' ? (t.condition_used || 'Used') : (t.condition_new || 'New'));
            const message = requested > available
                ? ((available > 0 ? t.availability_exceeded : t.availability_out) || 'Insufficient available stock')
                    .replace(':available', available)
                    .replace(':condition', conditionText.toLowerCase())
                : '';
            field.setCustomValidity(message);
            field.dataset.availabilityError = message;
            feedback.textContent = message || (t.availability_condition || 'Allocatable: :available').replace(':available', available);
            feedback.classList.toggle('field-error', !!message);
            row.classList.toggle('has-availability-error', !!message);
            valid = valid && !message;
        });
        return valid;
    };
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
    const collectPurchaseWarrantyRows = () => { if (!activeRow || !purchaseWarrantyList) return {}; const map=purchaseWarrantyMap(activeRow); purchaseWarrantyList.querySelectorAll('[data-serial]').forEach(row=>{const serial=row.dataset.serial,provider=row.querySelector('[data-provider]').value.trim(),until=normalizeDate(row.querySelector('[data-until]').value.trim()); if(provider||until) map[serial]={provider,until}; else delete map[serial];}); return map; };
    const renderPurchaseWarrantyRows = () => {
        if (!purchaseWarrantyBox || !purchaseWarrantyList || !activeRow) return;
        const condition = activeRow.querySelector('.condition')?.value || 'new';
        const values = unique(valuesOf(serialEditor.value));
        const usesGeneratedInternalSerials = batchIdsOf(activeRow).length > 0;
        purchaseWarrantyBox.hidden = config.type !== 'purchase' || condition !== 'used' || values.length === 0 || usesGeneratedInternalSerials;
        if (purchaseWarrantyBox.hidden) {
            purchaseWarrantyList.innerHTML = '';
            if (condition !== 'used' || usesGeneratedInternalSerials) {
                const field = activeRow.querySelector('.serial-warranty-value');
                if (field) field.value = '{}';
            }
            return;
        }
        const map = collectPurchaseWarrantyRows();
        purchaseWarrantyList.innerHTML = values.map(serial => { const meta=map[serial]||{}; const provider=meta.provider ?? ''; const until=normalizeDate(meta.until ?? ''); return `<section class="opening-warranty-row" data-serial="${escapeHtml(serial)}"><strong>${escapeHtml(serial)}</strong><label>${escapeHtml(t.provider_or_distributor || 'Provider/NPP')}<input data-provider value="${escapeHtml(provider)}" placeholder="${escapeHtml(t.provider_placeholder || 'Leave blank if none')}"></label><label>${escapeHtml(t.warranty_until || 'Warranty until')}<span class="date-control date-control--formatted date-input-pair"><input data-until value="${escapeHtml(until)}" inputmode="numeric" placeholder="dd/mm/yyyy"><input data-until-picker class="date-picker-native-target" type="date" value="${escapeHtml(dateToPickerValue(until))}"><svg class="date-picker-visual-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 2v3M17 2v3M3.5 9h17M5 4h14a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span></label></section>`; }).join('');
        bindWarrantyDateInputs(purchaseWarrantyList);
    };
    const savePurchaseWarrantyRows = () => { if(!activeRow)return; const active=new Set(unique(valuesOf(serialEditor.value))), clean={}; Object.entries(collectPurchaseWarrantyRows()).forEach(([serial,meta])=>{ if(active.has(serial) && (meta.provider || meta.until)) clean[serial]=meta; }); const field=activeRow.querySelector('.serial-warranty-value'); if(field) field.value=JSON.stringify(clean); };
    const refreshNames = () => {
        [...list.children].forEach((row,index) => row.querySelectorAll('[data-name]').forEach(field => field.name = `items[${index}][${field.dataset.name}]`));
        document.getElementById('document-item-count').textContent = list.children.length;
    };
    const shipmentChargeTotal = () => shipmentList ? [...shipmentList.querySelectorAll('.shipment-charge')].reduce((sum,input)=>sum+moneyValue(input.value),0) : 0;
    const calculateLineAmounts = (quantity, grossUnitPrice, vatRate) => {
        const safeQuantity = Math.max(0, Math.trunc(Number(quantity) || 0));
        const safeGrossUnitPrice = Math.max(0, moneyValue(grossUnitPrice));
        const safeVatRate = Math.max(0, Number(vatRate) || 0);
        const grossLine = safeGrossUnitPrice * safeQuantity;
        const netUnitPrice = safeVatRate > 0
            ? Math.round(safeGrossUnitPrice / (1 + safeVatRate / 100))
            : safeGrossUnitPrice;
        const netLine = netUnitPrice * safeQuantity;

        return {grossLine, netLine, taxLine: grossLine - netLine};
    };
    const refreshShipmentNames = () => {
        if (!shipmentList) return;
        [...shipmentList.children].forEach((row,index)=>row.querySelectorAll('[data-ship-name]').forEach(field=>{field.name=`shipments[${index}][${field.dataset.shipName}]`}));
        const button = document.getElementById('add-shipment');
        if (button) button.hidden = shipmentList.children.length >= 1;
    };
    const refreshTotal = () => {
        const rows = [...list.children];
        let subtotal = 0;
        let includedTaxTotal = 0;
        let grossTotal = 0;
        let hasInvalidValue = false;
        rows.forEach(row => {
            const quantityField = row.querySelector('[data-name="quantity"]');
            const priceField = row.querySelector('[data-name="unit_price"]');
            const quantityValid = localizeDocumentValue(quantityField);
            const priceValid = localizeDocumentValue(priceField);
            quantityField.toggleAttribute('aria-invalid', !quantityValid);
            priceField.toggleAttribute('aria-invalid', !priceValid);
            if (!quantityValid || !priceValid) {
                hasInvalidValue = true;
                const lineTotalNode = row.querySelector('.line-total-value');
                if (lineTotalNode) lineTotalNode.textContent = '—';
                return;
            }
            const amounts = calculateLineAmounts(
                quantityField.value,
                priceField.value,
                row.querySelector('.vat-rate')?.value || 0,
            );
            subtotal += amounts.netLine;
            includedTaxTotal += amounts.taxLine;
            grossTotal += amounts.grossLine;
            const lineTotalNode = row.querySelector('.line-total-value');
            if (lineTotalNode) lineTotalNode.textContent = Math.round(amounts.grossLine).toLocaleString('vi-VN') + currencySuffix;
        });
        const shippingTotal = shipmentChargeTotal();
        const grandTotal = grossTotal + shippingTotal;
        const totals = {
            'document-subtotal': subtotal,
            'document-tax-total': includedTaxTotal,
            'document-shipping-total': shippingTotal,
            'document-total': grandTotal,
            'document-total-action': grandTotal,
        };
        Object.entries(totals).forEach(([id, value]) => {
            const node = document.getElementById(id);
            if (node) node.textContent = hasInvalidValue ? '—' : Math.round(value).toLocaleString('vi-VN') + currencySuffix;
        });
    };
    const syncShipmentMethod = row => { const select=row.querySelector('.shipment-method');const option=select?.selectedOptions[0];row.querySelector('.shipment-method-name').value=option?.dataset.name||'';row.querySelector('.shipment-staff-field').hidden=option?.dataset.staff!=='1';const contact=row.querySelector('[data-ship-name="contact_name"]');const phone=row.querySelector('[data-ship-name="contact_phone"]');if(!contact.value)contact.value=option?.dataset.contact||'';if(!phone.value)phone.value=option?.dataset.phone||''; };
    const addShipment = (values = {}) => { if(!shipmentTemplate||!shipmentList)return;if(shipmentList.children.length>=1){shipmentList.firstElementChild?.scrollIntoView({behavior:'smooth',block:'center'});return;}const row=shipmentTemplate.content.firstElementChild.cloneNode(true);shipmentList.appendChild(row);Object.entries(values||{}).forEach(([key,value])=>{const field=row.querySelector(`[data-ship-name="${key}"]`);if(!field)return;if(field.type==='checkbox')field.checked=!!value;else field.value=key.includes('cost')||key==='charge_amount'?formatMoney(value):value;});row.querySelector('.shipment-method').addEventListener('change',()=>syncShipmentMethod(row));row.querySelectorAll('.shipment-money').forEach(input=>input.addEventListener('input',event=>{event.target.value=formatMoney(event.target.value);refreshTotal()}));row.querySelector('.remove-shipment').onclick=()=>{row.remove();refreshShipmentNames();refreshTotal();};syncShipmentMethod(row);refreshShipmentNames();refreshTotal(); };
    const serialState = (row, inputValue = null) => {
        const values = valuesOf(inputValue === null ? row.querySelector('.serial-value').value : inputValue);
        if (!config.warehouseOperationMode) syncQuantityFromSerials(row, values);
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
            if (isWarehouseSale()) {
                condition = row.querySelector('.warehouse-condition')?.value || condition || 'new';
                if (conditionField) conditionField.value = condition;
                const display = row.querySelector('.condition-display');
                if (display) display.hidden = true;
                const warehouseCondition = row.querySelector('.warehouse-condition');
                if (warehouseCondition) warehouseCondition.hidden = false;
            } else {
            const state = serialState(row);
            condition = state.conditions.length === 1 && !state.unknown.length ? state.conditions[0] : '';
            const record = state.records.find(item => item.condition === 'used' && isFutureDate(item.manufacturer_warranty_until)) || state.records[0];
            provider = record?.manufacturer_warranty_provider || '';
            until = record?.manufacturer_warranty_until || '';
            if (conditionField) conditionField.value = condition || 'new';
            const display = row.querySelector('.condition-display');
            if (display) {
                const conditionText = condition === 'used'
                    ? (t.used_by_serial || 'Used item (by serial)')
                    : (condition === 'new' ? (t.new_by_serial || 'New item (by serial)') : (t.condition_by_serial || 'Choose serial to determine'));
                display.textContent = conditionText;
                display.title = conditionText;
                display.setAttribute('aria-label', conditionText);
            }
            const warehouseCondition = row.querySelector('.warehouse-condition');
            if (warehouseCondition) warehouseCondition.hidden = true;
            const providerField = row.querySelector('[data-name="manufacturer_warranty_provider"]');
            const untilField = row.querySelector('[data-name="manufacturer_warranty_until"]');
            if (providerField) providerField.value = provider;
            if (untilField) untilField.value = formatDate(until);
            }
        }
        const stateForWarranty = config.type === 'sale' ? serialState(row) : null;
        const saleHasUsedSerial = stateForWarranty ? stateForWarranty.records.some(item => (item.condition || 'new') === 'used') : false;
        const saleHasWarrantyInfo = stateForWarranty ? stateForWarranty.records.some(item => (item.condition || 'new') === 'used' && (item.manufacturer_warranty_provider || item.manufacturer_warranty_until)) : false;
        const manufacturer = row.querySelector('.manufacturer-field');
        if (manufacturer) manufacturer.hidden = config.type === 'sale'
            ? (isWarehouseSale() ? condition !== 'used' : !saleHasUsedSerial)
            : condition !== 'used';
        const purchaseManufacturer = row.querySelector('.manufacturer-managed-field');
        const purchaseUsesManufacturerWarranty = config.type === 'purchase' && condition === 'used';
        if (purchaseManufacturer) purchaseManufacturer.hidden = !purchaseUsesManufacturerWarranty;
        if (config.type === 'purchase') {
            const serialWarrantyValue = row.querySelector('.serial-warranty-value');
            const providerField = row.querySelector('[data-name="manufacturer_warranty_provider"]');
            const untilField = row.querySelector('[data-name="manufacturer_warranty_until"]');
            [serialWarrantyValue, providerField, untilField].forEach(field => {
                if (!field) return;
                field.disabled = !purchaseUsesManufacturerWarranty;
                if (!purchaseUsesManufacturerWarranty) field.value = '';
            });
            if (!purchaseUsesManufacturerWarranty && activeRow === row && purchaseWarrantyBox) {
                purchaseWarrantyBox.hidden = true;
                if (purchaseWarrantyList) purchaseWarrantyList.innerHTML = '';
            }
        }
        const show = row.querySelector('[data-name="show_manufacturer_warranty"]');
        const printToggle = row.querySelector('.manufacturer-print-toggle');
        if (printToggle) {
            if (condition !== 'used' || (!isWarehouseSale() && !saleHasUsedSerial)) printToggle.checked = false;
            if (show) show.value = isWarehouseSale()
                ? (condition === 'used' && printToggle.checked ? '1' : '0')
                : (condition === 'used' && saleHasUsedSerial && saleHasWarrantyInfo && printToggle.checked ? '1' : '0');
        } else if (show) {
            show.value = config.type === 'purchase' && condition === 'used' ? '1' : '0';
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
            const invalid = !isWarehouseSale() && (values.length !== required || ownDuplicates.size > 0 || values.some(value => duplicateSet.has(value)) || state.unknown.length > 0 || state.incompatible);
            row.querySelector('.serial-launch').classList.toggle('invalid', invalid);
            row.querySelector('.serial-field').hidden = isWarehouseSale() && !config.warehouseOperationMode;
            row.querySelector('.serial-count').textContent = `${unique(values).length}/${required}`;
            row.querySelector('.serial-summary').innerHTML = unique(values).slice(0,6).map(value => `<span class="serial-tag ${duplicateSet.has(value)||ownDuplicates.has(value)||state.unknown.includes(value)?'duplicate':''}">${escapeHtml(value)}</span>`).join('') + (unique(values).length > 6 ? `<span class="serial-tag">+${unique(values).length-6}</span>` : '');
        });
        refreshAvailabilityState();
        refreshTotal();
    };
    const loadProduct = async (row, preserveSerials = false) => {
        const product = row.querySelector('.product-select');
        if (!preserveSerials) { const staleSerials=valuesOf(row.querySelector('.serial-value').value);if(staleSerials.length)releaseSerials(staleSerials);const staleBatchIds=batchIdsOf(row); if(staleBatchIds.length) discardPendingBatches(staleBatchIds); setBatchIds(row, []); row.querySelector('.serial-value').value = ''; row.dataset.vatTouched = ''; }
        row._serialOptions = [];
        row._availability = null;
        row.querySelector('.price-options').innerHTML = `<option value="">${escapeHtml(t.select_price || 'Select saved price')}</option>`;
        row.dataset.factor = 1;
        row.querySelector('.product-info').textContent = t.product_info_hint || 'Choose a product to view information';
        if (!product.value) return refreshRows();
        const query = new URLSearchParams({type:config.type,warehouse:document.getElementById('warehouse-select')?.value||''}); if(config.documentId) query.set('document',config.documentId);
        const response = await fetch(`${config.optionsUrl}/${product.value}?${query}`);
        const data = await response.json();
        row.dataset.factor = data.serial_factor;
        row.dataset.vatRate = data.vat_rate || 0;
        row.dataset.vatTaxId = data.vat_tax_id || '';
        row._availability = data.availability || null;
        const infoTemplate = config.type === 'sale' && data.availability
            ? (config.usedGoodsEnabled ? t.availability_info_line : t.availability_info_total)
            : t.product_info_line;
        row.querySelector('.product-info').textContent = (infoTemplate || ':sku - :unit - :factor serial/unit')
            .replace(':sku', data.sku)
            .replace(':unit', data.unit)
            .replace(':factor', data.serial_factor)
            .replace(':new', data.availability?.new ?? 0)
            .replace(':used', data.availability?.used ?? 0)
            .replace(':total', data.availability?.total ?? 0);
        row._serialOptions = data.serials || [];
        const price = row.querySelector('.price-options');
        data.prices.forEach(item => {
            const formattedPrice = Number(item.price).toLocaleString('vi-VN');
            const label = item.document_code
                ? (t.saved_price_purchase || ':price:currency - Document :code').replace(':price', formattedPrice).replace(':currency', currencySuffix).replace(':code', item.document_code)
                : (t.saved_price_configured || ':price:currency - Saved price').replace(':price', formattedPrice).replace(':currency', currencySuffix);
            price.add(new Option(label, item.price));
        });
        price.onchange = () => { if(price.value) row.querySelector('[data-name="unit_price"]').value = formatMoney(price.value); refreshTotal(); };
        refreshRows();
    };
    const refreshProductAvailability = async () => {
        if (config.type !== 'sale' || !config.availabilityUrl) return;
        const warehouse = document.getElementById('warehouse-select')?.value;
        const productIds = unique(
            [...document.querySelectorAll('.product-select option[value]')]
                .map(option => option.value)
                .filter(Boolean)
        );
        if (!warehouse || !productIds.length) return;
        try {
            const response = await fetch(config.availabilityUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': config.csrf,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    warehouse,
                    document: config.documentId || null,
                    product_ids: productIds,
                }),
            });
            if (!response.ok) throw new Error('availability');
            const data = await response.json();
            document.querySelectorAll('.product-select').forEach(select => {
                [...select.options].forEach(option => {
                    if (!option.value) return;
                    const item = data.availability?.[option.value];
                    if (!item) return;
                    option.dataset.baseLabel ||= option.textContent.replace(/\s+·\s+.*$/u, '');
                    const template = config.usedGoodsEnabled ? t.availability_option : t.availability_option_total;
                    option.textContent = (template || ':product · Available: :total')
                        .replace(':product', option.dataset.baseLabel)
                        .replace(':new', item.new)
                        .replace(':used', item.used)
                        .replace(':total', item.total);
                    option.disabled = item.total <= 0 && !option.selected;
                });
                const row = select.closest('.document-row');
                if (row && select.value && data.availability?.[select.value]) {
                    row._availability = data.availability[select.value];
                }
            });
            refreshRows();
        } catch (_) {
            document.querySelectorAll('.quantity-availability').forEach(feedback => {
                if (!feedback.textContent.trim()) feedback.textContent = t.availability_refresh_failed || '';
            });
        }
    };
    const addRow = async (values = {}) => {
        const row = template.content.firstElementChild.cloneNode(true);
        row.dataset.documentItemId = values.document_item_id || '';
        row._fulfillmentClaims = Array.isArray(values.fulfillment_claims) ? values.fulfillment_claims : [];
        row.dataset.factor = 1;
        row.dataset.conditionTouched = values.condition ? '1' : '';
        list.appendChild(row);
        row.querySelector('.remove-item').onclick = () => { if(config.warehouseOperationMode || list.children.length === 1) return; releaseSerials(valuesOf(row.querySelector('.serial-value').value));discardPendingBatches(batchIdsOf(row)); row.remove(); refreshNames(); refreshRows(); };
        row.querySelector('.product-select').value = values.product_id || '';
        syncProductThumbnail(row);
        row.querySelector('[data-name="quantity"]').value = values.quantity || 1;
        row.querySelector('.serial-value').value = values.serials || '';
        const serialWarrantyValue = row.querySelector('.serial-warranty-value'); if (serialWarrantyValue) serialWarrantyValue.value = values.manufacturer_warranties || '';
        const quickSerialBatches = row.querySelector('.quick-serial-batches'); if (quickSerialBatches) quickSerialBatches.value = values.quick_serial_batch_ids || '';
        row.querySelector('[data-name="warranty_id"]').value = values.warranty_id || '';
        const conditionField = row.querySelector('[data-name="condition"]'); if (conditionField) conditionField.value = values.condition || 'new';
        const warehouseCondition = row.querySelector('.warehouse-condition'); if (warehouseCondition) { warehouseCondition.value = values.condition || 'new'; warehouseCondition.onchange=()=>{if(conditionField)conditionField.value=warehouseCondition.value;row.dataset.conditionTouched='1';syncRowMetadata(row);mergeDuplicateProductRows();refreshRows();saveDraft();}; }
        row.querySelector('[data-name="unit_price"]').value = formatMoney(values.unit_price || 0);
        const vatTax=row.querySelector('.vat-tax');if(vatTax){vatTax.value=values.vat_tax_id||'';row.dataset.vatTouched=values.vat_tax_id!==undefined?'1':'';vatTax.onchange=()=>{row.dataset.vatTouched='1';syncRowMetadata(row);refreshRows();};}
        ['manufacturer_warranty_provider','manufacturer_warranty_until'].forEach(name => { const field=row.querySelector(`[data-name="${name}"]`); if(field) field.value=values[name]||''; });
        const show = row.querySelector('[data-name="show_manufacturer_warranty"]'); if(show) show.value = (values.show_manufacturer_warranty || config.type === 'purchase') ? '1' : '0';
        const printToggle = row.querySelector('.manufacturer-print-toggle'); if(printToggle){printToggle.checked=!!values.show_manufacturer_warranty;printToggle.onchange=()=>{syncRowMetadata(row);saveDraft();};}
        const advanced = row.querySelector('.document-advanced');
        if (advanced && (values.serials || values.warranty_id || values.vat_tax_id || values.manufacturer_warranty_provider || values.manufacturer_warranty_until)) advanced.open = true;
        const condition = row.querySelector('.condition'); if(condition && (config.type === 'purchase' || config.isQuotation)) condition.onchange=()=>{row.dataset.conditionTouched='1';syncRowMetadata(row);mergeDuplicateProductRows();refreshRows();saveDraft();};
        row.querySelector('[data-name="quantity"]').oninput = () => refreshRows();
        row.querySelector('[data-name="unit_price"]').oninput = event => { const cursor=event.target.selectionStart; event.target.value=formatMoney(event.target.value); event.target.setSelectionRange(event.target.value.length,event.target.value.length); refreshTotal(); };
        enhanceSelectSearch(row.querySelector('.product-select'), t.type_product_search || 'Type product name or SKU...');
        row.querySelector('.product-select').onchange = async () => { syncProductThumbnail(row); await loadProduct(row); refreshRows(); saveDraft(); };
        const quickProductButton = row.querySelector('.quick-product-button');
        if (quickProductButton) quickProductButton.onclick = () => { quickProductTarget = row; document.getElementById('product-dialog').showModal(); };
        if (!config.isQuotation) row.querySelector('.serial-launch').onclick = () => {
            if (!isWarehouseSale() || config.warehouseOperationMode) openSerial(row);
        };
        refreshNames();
        if (config.warehouseOperationMode) {
            row.querySelectorAll('input,select,textarea,button').forEach(control => control.disabled = true);
            row.querySelector('.serial-launch').disabled = !config.warehouseCanProcess;
            row.querySelector('.serial-launch').hidden = false;
            row.querySelector('.remove-item').hidden = true;
            row.querySelector('.document-advanced').open = true;
        }
        await loadProduct(row, true);
        if (config.warehouseOperationMode) {
            row.querySelectorAll('input,select,textarea,button').forEach(control => control.disabled = true);
            row.querySelector('.serial-launch').disabled = !config.warehouseCanProcess;
            row.querySelector('.serial-launch').hidden = false;
            row.querySelector('.remove-item').hidden = true;
            row.querySelector('.document-advanced').open = true;
            renderWarehouseClaims(row, row._fulfillmentClaims || []);
        }
    };
    const openSerial = row => {
        activeRow = row;
        serialEditor.value = row.querySelector('.serial-value').value;
        if (purchaseSerialGenerator) {
            purchaseSerialGenerator.hidden = config.type !== 'purchase';
            const currentCount = unique(valuesOf(serialEditor.value)).length;
            const missingCount = Math.max(0, requiredFor(row) - currentCount);
            purchaseSerialCount.value = Math.max(1, missingCount || requiredFor(row));
        }
        document.getElementById('serial-dialog-product').textContent = row.querySelector('.product-select').selectedOptions[0]?.textContent || (t.not_selected_product || 'No product selected');
        renderSerialDialog();
        serialDialog.showModal();
        setTimeout(() => serialEditor.focus(), 50);
    };
    const renderSerialDialog = (withSound = false) => {
        if (!activeRow) return;
        const values = valuesOf(serialEditor.value);
        const duplicateSet = new Set(values.filter((value,index)=>values.indexOf(value)!==index));
        const selectedInOtherRows = new Set();
        [...list.children].forEach(row => {
            if (row === activeRow) return;
            valuesOf(row.querySelector('.serial-value')?.value || '').forEach(value => selectedInOtherRows.add(value));
        });
        const state = serialState(activeRow, serialEditor.value);
        if (withSound && (duplicateSet.size || state.unknown.length)) beep();
        const required = requiredFor(activeRow);
        document.getElementById('serial-dialog-count').textContent = (t.serial_count_text || ':count/:required serial').replace(':count', unique(values).length).replace(':required', required);
        const valid = values.length === required && !duplicateSet.size && !state.unknown.length && !state.incompatible;
        document.getElementById('serial-dialog-message').textContent = state.unknown.length ? (t.serial_unknown_count || ':count serials not found in stock').replace(':count', state.unknown.length) : (state.incompatible ? (t.serial_mixed_condition || 'Used and new serials must be split into separate lines') : (duplicateSet.size ? (t.serial_duplicate_count || ':count duplicate serials').replace(':count', duplicateSet.size) : (values.length===required ? (t.serial_enough || 'Enough quantity') : (t.serial_missing || ':count serial missing').replace(':count', Math.max(0,required-values.length)))));
        document.getElementById('serial-duplicates').innerHTML = [...duplicateSet].map(value=>`<span class="serial-tag duplicate">${escapeHtml((t.serial_duplicate_badge || 'Duplicate: :serial').replace(':serial', value))}</span>`).join('');
        document.getElementById('serial-invalid').innerHTML = state.unknown.map(value=>`<span class="serial-tag duplicate">${escapeHtml((t.serial_unknown_badge || 'Not in stock: :serial').replace(':serial', value))}</span>`).join('');
        serialApply.disabled = !valid;
        const options = document.getElementById('serial-options');
        options.innerHTML = (activeRow._serialOptions||[]).map(item=>{
            const warranty=item.condition==='used'&&isFutureDate(item.manufacturer_warranty_until)
                ? ` - ${escapeHtml((t.serial_option_provider_warranty || 'Manufacturer/NPP warranty: :provider until :date')
                    .replace(':provider', item.manufacturer_warranty_provider || (t.provider_or_distributor || 'Provider/NPP'))
                    .replace(':date', formatDate(item.manufacturer_warranty_until)))}`
                : '';
            const conditionLabel = item.condition==='used' ? (t.serial_option_used || 'Used item') : (t.serial_option_new || 'New item');
            const usedElsewhere = selectedInOtherRows.has(item.serial);
            const elsewhereLabel = usedElsewhere ? ` - ${escapeHtml(t.serial_selected_other_line || 'Selected in another line')}` : '';
            return `<button type="button" class="serial-option ${values.includes(item.serial)?'selected':''} ${usedElsewhere?'selected-elsewhere':''}" data-serial="${escapeHtml(item.serial)}" ${usedElsewhere?'disabled aria-disabled="true"':''}>${escapeHtml(item.serial)} - ${escapeHtml(conditionLabel)}${warranty}${elsewhereLabel}</button>`;
        }).join('');
        options.querySelectorAll('button:not(:disabled)').forEach(button=>button.onclick=()=>{let selected=valuesOf(serialEditor.value);selected=selected.includes(button.dataset.serial)?selected.filter(value=>value!==button.dataset.serial):[...selected,button.dataset.serial];serialEditor.value=selected.join('\n');renderSerialDialog();});
        markReservedOptions(options);
        renderPurchaseWarrantyRows();
    };
    const normalizeSerialEditor = (finalizeAll = false) => {
        const raw = String(serialEditor.value || '');
        const completed = [];
        let lastIndex = 0;
        raw.replace(/([^,\n]*)([,\n]+)/g, (match, token, separator, offset) => {
            completed.push(token.trim());
            lastIndex = offset + match.length;
            return match;
        });
        const pending = raw.slice(lastIndex);
        if (finalizeAll && pending.trim()) completed.push(pending.trim());
        const seen = new Set();
        const clean = [];
        let removed = false;
        completed.filter(Boolean).forEach(value => {
            if (seen.has(value)) {
                removed = true;
                return;
            }
            seen.add(value);
            clean.push(value);
        });
        const suffix = finalizeAll ? '' : pending;
        const normalized = clean.join('\n') + (suffix ? `${clean.length ? '\n' : ''}${suffix}` : (raw.match(/[,\n]\s*$/) && clean.length ? '\n' : ''));
        if (removed || (finalizeAll && serialEditor.value !== normalized)) {
            serialEditor.value = normalized;
            serialEditor.selectionStart = serialEditor.selectionEnd = serialEditor.value.length;
            if (removed) beep();
        }
        return removed;
    };
    const prepareSerialScanAudio = () => {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) return;
        serialScanAudioContext ||= new AudioContextClass();
        serialScanAudioContext.resume?.().catch(() => {});
    };
    const playSerialScanTone = () => {
        if (!serialScanAudioContext) return;
        const now = serialScanAudioContext.currentTime;
        const oscillator = serialScanAudioContext.createOscillator();
        const gain = serialScanAudioContext.createGain();
        oscillator.frequency.setValueAtTime(880, now);
        gain.gain.setValueAtTime(0.12, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.09);
        oscillator.connect(gain).connect(serialScanAudioContext.destination);
        oscillator.start(now);
        oscillator.stop(now + 0.1);
    };
    const setSerialCameraStatus = (state, message) => {
        serialCameraStatus.textContent = message;
        serialCameraStatus.classList.toggle('is-success', state === 'success');
        serialCameraStatus.classList.toggle('is-error', state === 'error' || state === 'duplicate');
    };
    const acceptScannedSerial = serial => {
        if (!serial) return false;
        const current = unique(valuesOf(serialEditor.value));
        if (current.includes(serial)) {
            setSerialCameraStatus('duplicate', (t.camera_duplicate || 'Serial :serial is already in the list.').replace(':serial', serial));
            return false;
        }
        serialEditor.value = [...current, serial].join('\n') + '\n';
        serialEditor.selectionStart = serialEditor.selectionEnd = serialEditor.value.length;
        setSerialCameraStatus('success', (t.camera_scanned || 'Scanned serial: :serial').replace(':serial', serial));
        playSerialScanTone();
        lookupSerialProduct();
        renderSerialDialog();
        saveDraft();
        return true;
    };
    const considerScannedSerial = serial => {
        if (!serial || Date.now() < serialCameraLockedUntil) return;
        if (serial !== serialCameraCandidate) {
            serialCameraCandidate = serial;
            serialCameraCandidateHits = 1;
            return;
        }
        serialCameraCandidateHits += 1;
        if (serialCameraCandidateHits < 2) return;
        if (acceptScannedSerial(serial)) serialCameraLockedUntil = Date.now() + 1200;
        serialCameraCandidate = '';
        serialCameraCandidateHits = 0;
    };
    const stopSerialCamera = () => {
        serialCameraGeneration += 1;
        clearTimeout(serialCameraTimer);
        serialCameraTimer = null;
        try {
            Promise.resolve(serialCameraDecoderControls?.stop()).catch(() => {});
        } catch (_) {}
        serialCameraDecoderControls = null;
        serialCameraStream?.getTracks().forEach(track => track.stop());
        serialCameraStream = null;
        serialCameraVideo.pause();
        serialCameraVideo.srcObject = null;
        serialCameraPanel.hidden = true;
        serialCameraOpen.disabled = false;
        serialCameraCandidate = '';
        serialCameraCandidateHits = 0;
        serialCameraLockedUntil = 0;
        serialCameraNativeMisses = 0;
        serialCameraFallbackStarted = false;
        serialCameraControls.hidden = true;
        serialCameraZoomWrap.hidden = true;
        serialCameraRefocus.hidden = true;
    };
    const configureSerialCameraTrack = async track => {
        const capabilities = track?.getCapabilities?.() || {};
        const focusModes = Array.isArray(capabilities.focusMode) ? capabilities.focusMode : [];
        if (focusModes.includes('continuous')) {
            try {
                await track.applyConstraints({advanced:[{focusMode:'continuous'}]});
            } catch (_) {}
        }
        if (capabilities.zoom && Number.isFinite(capabilities.zoom.min) && Number.isFinite(capabilities.zoom.max)) {
            serialCameraZoom.min = String(capabilities.zoom.min);
            serialCameraZoom.max = String(capabilities.zoom.max);
            serialCameraZoom.step = String(capabilities.zoom.step || 0.1);
            serialCameraZoom.value = String(track.getSettings?.().zoom || capabilities.zoom.min);
            serialCameraZoomWrap.hidden = false;
        }
        serialCameraRefocus.hidden = !focusModes.some(mode => mode === 'continuous' || mode === 'single-shot');
        serialCameraControls.hidden = serialCameraZoomWrap.hidden && serialCameraRefocus.hidden;
    };
    const buildNativeSerialDetector = async () => {
        const preferredFormats = ['qr_code','data_matrix','aztec','code_128','code_39','ean_13','ean_8','upc_a','upc_e','itf','codabar'];
        if (typeof window.BarcodeDetector.getSupportedFormats === 'function') {
            const supportedFormats = await window.BarcodeDetector.getSupportedFormats();
            const formats = preferredFormats.filter(format => supportedFormats.includes(format));
            if (formats.length) return new window.BarcodeDetector({formats});
        }
        return new window.BarcodeDetector();
    };
    const loadSerialCameraFallback = async () => {
        if (typeof window.ZXingBrowser?.BrowserMultiFormatReader === 'function') return true;
        try {
            await window.InventoryMobileCodeScanner?.loadFallbackDecoder?.();
        } catch (_) {
            return false;
        }
        return typeof window.ZXingBrowser?.BrowserMultiFormatReader === 'function';
    };
    const switchSerialCameraToFallback = async generation => {
        if (serialCameraFallbackStarted || !await loadSerialCameraFallback()) return false;
        serialCameraFallbackStarted = true;
        clearTimeout(serialCameraTimer);
        serialCameraTimer = null;
        setSerialCameraStatus('scanning', t.camera_scanning || 'Scanning; place the code in the center of the frame.');
        try {
            await startFallbackSerialCamera(generation);
            return true;
        } catch (_) {
            serialCameraFallbackStarted = false;
            setSerialCameraStatus('error', t.camera_error || 'Could not open the camera. Please enter the serial manually.');
            return false;
        }
    };
    const scanSerialCameraFrame = async (detector, generation) => {
        if (!serialCameraStream || generation !== serialCameraGeneration) return;
        try {
            let source = serialCameraVideo;
            if (serialCameraVideo.readyState >= 2 && serialCameraVideo.videoWidth && serialCameraVideo.videoHeight) {
                const sourceWidth = Math.round(serialCameraVideo.videoWidth * 0.76);
                const sourceHeight = Math.round(serialCameraVideo.videoHeight * 0.56);
                const sourceX = Math.round((serialCameraVideo.videoWidth - sourceWidth) / 2);
                const sourceY = Math.round((serialCameraVideo.videoHeight - sourceHeight) / 2);
                serialCameraCanvas.width = Math.min(720, sourceWidth);
                serialCameraCanvas.height = Math.round(serialCameraCanvas.width * sourceHeight / sourceWidth);
                serialCameraCanvas.getContext('2d')?.drawImage(serialCameraVideo, sourceX, sourceY, sourceWidth, sourceHeight, 0, 0, serialCameraCanvas.width, serialCameraCanvas.height);
                source = serialCameraCanvas;
            }
            const codes = serialCameraVideo.readyState >= 2 ? await detector.detect(source) : [];
            if (!serialCameraStream || generation !== serialCameraGeneration) return;
            const serial = String(codes[0]?.rawValue || '').trim();
            serialCameraNativeMisses = serial ? 0 : serialCameraNativeMisses + 1;
            considerScannedSerial(serial);
            if (serialCameraNativeMisses >= 6 && await switchSerialCameraToFallback(generation)) return;
        } catch (_) {
            if (await switchSerialCameraToFallback(generation)) return;
        }
        if (!serialCameraFallbackStarted && serialCameraStream && generation === serialCameraGeneration) {
            serialCameraTimer = setTimeout(() => scanSerialCameraFrame(detector, generation), 250);
        }
    };
    const startFallbackSerialCamera = async generation => {
        const reader = new window.ZXingBrowser.BrowserMultiFormatReader(undefined, {
            delayBetweenScanAttempts: 250,
            delayBetweenScanSuccess: 500,
        });
        const controls = await reader.decodeFromVideoElement(serialCameraVideo, (result, _error, activeControls) => {
            if (!serialCameraStream || generation !== serialCameraGeneration || !serialDialog.open) {
                activeControls?.stop();
                return;
            }
            serialCameraDecoderControls = activeControls;
            considerScannedSerial(String(result?.getText?.() || '').trim());
        });
        if (!serialCameraStream || generation !== serialCameraGeneration || !serialDialog.open) {
            controls?.stop();
            return;
        }
        serialCameraDecoderControls = controls;
    };
    serialCameraOpen.addEventListener('click', async () => {
        if (serialCameraOpen.disabled) return;
        prepareSerialScanAudio();
        if (!window.isSecureContext) {
            setSerialCameraStatus('error', t.camera_requires_https || 'Camera access requires HTTPS.');
            return;
        }
        const hasNativeDetector = typeof window.BarcodeDetector === 'function';
        const hasFallbackDetector = typeof window.ZXingBrowser?.BrowserMultiFormatReader === 'function'
            || typeof window.InventoryMobileCodeScanner?.loadFallbackDecoder === 'function';
        if (!navigator.mediaDevices?.getUserMedia || (!hasNativeDetector && !hasFallbackDetector)) {
            setSerialCameraStatus('error', t.camera_unsupported || 'This browser cannot scan QR/barcodes directly. Please enter the serial manually.');
            return;
        }
        stopSerialCamera();
        const requestGeneration = serialCameraGeneration;
        serialCameraOpen.disabled = true;
        let requestedStream = null;
        try {
            requestedStream = await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'environment'},width:{ideal:1920},height:{ideal:1080}},audio:false});
            if (requestGeneration !== serialCameraGeneration || !serialDialog.open) {
                requestedStream.getTracks().forEach(track => track.stop());
                return;
            }
            serialCameraStream = requestedStream;
            await configureSerialCameraTrack(serialCameraStream.getVideoTracks()[0]);
            serialCameraVideo.srcObject = serialCameraStream;
            await serialCameraVideo.play();
            if (requestGeneration !== serialCameraGeneration || !serialDialog.open) {
                requestedStream.getTracks().forEach(track => track.stop());
                return;
            }
            serialCameraPanel.hidden = false;
            setSerialCameraStatus('scanning', t.camera_scanning || 'Scanning; place the code in the center of the frame.');
            if (hasNativeDetector) {
                try {
                    scanSerialCameraFrame(await buildNativeSerialDetector(), requestGeneration);
                } catch (_) {
                    await switchSerialCameraToFallback(requestGeneration);
                }
            } else {
                if (!await loadSerialCameraFallback()) throw new Error('fallback-unavailable');
                serialCameraFallbackStarted = true;
                await startFallbackSerialCamera(requestGeneration);
            }
        } catch (error) {
            if (requestGeneration !== serialCameraGeneration) return;
            stopSerialCamera();
            setSerialCameraStatus('error', error?.name === 'NotAllowedError'
                ? (t.camera_permission_denied || 'Camera permission was not granted.')
                : error?.name === 'NotFoundError'
                    ? (t.camera_not_found || 'No suitable camera was found on this device.')
                    : (t.camera_error || 'Could not open the camera. Please enter the serial manually.'));
        } finally {
            if (requestGeneration === serialCameraGeneration) serialCameraOpen.disabled = false;
        }
    });
    serialCameraZoom.addEventListener('input', async () => {
        const track = serialCameraStream?.getVideoTracks()[0];
        if (!track) return;
        try {
            await track.applyConstraints({advanced:[{zoom:Number(serialCameraZoom.value)}]});
        } catch (_) {
            setSerialCameraStatus('error', t.camera_error || 'Could not adjust the camera.');
        }
    });
    serialCameraRefocus.addEventListener('click', async () => {
        const track = serialCameraStream?.getVideoTracks()[0];
        const focusModes = track?.getCapabilities?.().focusMode || [];
        if (!track || !Array.isArray(focusModes)) return;
        try {
            if (focusModes.includes('single-shot')) await track.applyConstraints({advanced:[{focusMode:'single-shot'}]});
            if (focusModes.includes('continuous')) await track.applyConstraints({advanced:[{focusMode:'continuous'}]});
        } catch (_) {
            setSerialCameraStatus('error', t.camera_error || 'Could not refocus the camera.');
        }
    });
    serialCameraStop.addEventListener('click', stopSerialCamera);
    serialDialog.addEventListener('close', stopSerialCamera);
    window.addEventListener('pagehide', stopSerialCamera);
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
        if (!productId) { alert(t.select_product_before_serial || 'Please choose a product before creating serials.'); return; }
        const count = Math.max(1, Math.min(1000, parseInt(purchaseSerialCount.value || requiredFor(activeRow)) || 1));
        purchaseSerialGenerate.disabled = true;
        try {
            const response = await fetch(config.serialBatchUrl, {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': config.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json'},
                body: JSON.stringify({product_id: productId, quantity: count, label_type: purchaseSerialLabelType?.value || 'qr'})
            });
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(' ') || (t.serial_create_failed || 'Could not create serials.'));
            const mergedSerials = unique([...valuesOf(serialEditor.value), ...(data.serials || [])]);
            serialEditor.value = mergedSerials.join('\n');
            syncQuantityFromSerials(activeRow, mergedSerials);
            const warrantyField = activeRow.querySelector('.serial-warranty-value');
            if (warrantyField) warrantyField.value = '{}';
            if (data.batch_id) setBatchIds(activeRow, [...batchIdsOf(activeRow), data.batch_id]);
            if (purchaseSerialPrintLink && data.print_url) {
                purchaseSerialPrintLink.hidden = false;
                purchaseSerialPrintLink.innerHTML = `${escapeHtml(t.temp_batch_created || 'Temporary batch created.')} <a href="${data.print_url}" target="_blank">${escapeHtml(t.open_label_print || 'Open label print page')}</a>. ${escapeHtml(t.temp_batch_visible_after_save || 'The batch will appear in Serial tool after the purchase document is saved.')}`;
            }
            if (purchaseWarrantyList) purchaseWarrantyList.innerHTML = '';
            if (purchaseWarrantyBox) purchaseWarrantyBox.hidden = true;
            renderSerialDialog();
            saveDraft();
        } catch (error) {
            alert(error.message || (t.serial_create_failed || 'Could not create serials.'));
        } finally {
            purchaseSerialGenerate.disabled = false;
        }
    });
    const serialInputFinalizesToken = event => ['insertLineBreak','insertParagraph'].includes(event.inputType) || /[,\n]/.test(String(event.data || ''));
    serialEditor.addEventListener('input',event=>{const removed=serialInputFinalizesToken(event)?normalizeSerialEditor():false;lookupSerialProduct();renderSerialDialog(!removed);saveDraft();});
    serialEditor.addEventListener('blur',()=>{const removed=normalizeSerialEditor(true);renderSerialDialog(!removed);saveDraft();});
    const rowSerialCount = row => valuesOf(row.querySelector('.serial-value')?.value || '').length;
    const rowQuantityValue = row => parseInt(row.querySelector('[data-name="quantity"]')?.value || 0, 10) || 0;
    const rowUnitPriceValue = row => moneyValue(row.querySelector('[data-name="unit_price"]')?.value || 0);
    const rowMergeCondition = row => {
        if (config.type === 'sale') {
            if (isWarehouseSale()) return row.querySelector('.condition')?.value || 'new';
            const state = serialState(row);
            if (state.unknown.length || state.incompatible || state.conditions.length !== 1) return '';
            return state.conditions[0];
        }
        return row.querySelector('.condition')?.value || 'new';
    };
    const canMergeProductRow = row => {
        const productId = row.querySelector('.product-select')?.value || '';
        if (!productId) return false;
        if (config.type === 'purchase') {
            return row.dataset.conditionTouched === '1' && (rowSerialCount(row) > 0 || rowQuantityValue(row) > 1 || rowUnitPriceValue(row) > 0);
        }
        if (config.type === 'sale') return isWarehouseSale()
            ? rowQuantityValue(row) > 0 && !!rowMergeCondition(row)
            : rowSerialCount(row) > 0 && !!rowMergeCondition(row);
        return false;
    };
    const mergeDuplicateProductRows = () => {
        if (!['purchase','sale'].includes(config.type)) return;
        const seen = new Map();
        [...list.children].forEach(row => row.classList.remove('duplicate-product-row'));
        [...list.children].forEach(row => {
            if (!canMergeProductRow(row)) return;
            const productId = row.querySelector('.product-select')?.value || '';
            if (!productId) return;
            const condition = rowMergeCondition(row);
            if (!condition) return;
            const key = `${productId}|${condition}`;
            const first = seen.get(key);
            if (!first) {
                seen.set(key, row);
                return;
            }
            const targetSerials = unique([...valuesOf(first.querySelector('.serial-value')?.value), ...valuesOf(row.querySelector('.serial-value')?.value)]);
            const serialField = first.querySelector('.serial-value');
            if (serialField) serialField.value = targetSerials.join('\n');
            const targetWarranty = {...purchaseWarrantyMap(first), ...purchaseWarrantyMap(row)};
            const targetWarrantyField = first.querySelector('.serial-warranty-value');
            if (targetWarrantyField) targetWarrantyField.value = JSON.stringify(targetWarranty);
            setBatchIds(first, [...batchIdsOf(first), ...batchIdsOf(row)]);
            if (targetSerials.length) {
                syncQuantityFromSerials(first, targetSerials);
            } else {
                const firstQuantity = parseInt(first.querySelector('[data-name="quantity"]')?.value || 0, 10) || 0;
                const rowQuantity = parseInt(row.querySelector('[data-name="quantity"]')?.value || 0, 10) || 0;
                const field = first.querySelector('[data-name="quantity"]');
                if (field) field.value = Math.max(1, firstQuantity + rowQuantity);
            }
            row.remove();
        });
        refreshNames();
    };
    serialApply.onclick = async () => {
        if (serialApply.disabled) return;
        normalizeSerialEditor(true);
        const values = valuesOf(serialEditor.value);
        const previous = valuesOf(activeRow.querySelector('.serial-value').value);
        serialApply.disabled = true;
        try {
            if (config.warehouseOperationMode) {
                const url = config.warehouseFulfillment.syncItemUrl.replace('__ITEM__', String(activeRow.dataset.documentItemId));
                const data = await warehouseRequest(url, 'POST', {serials: values});
                applyWarehouseProgress(data.progress);
                warehouseFeedback.textContent = data.message || '';
                await loadProduct(activeRow, true);
            } else {
                await reserveSerials(values);
                await releaseSerials(previous.filter(value => !values.includes(value)));
                syncQuantityFromSerials(activeRow, values);
                savePurchaseWarrantyRows();
                activeRow.dataset.conditionTouched = '1';
                activeRow.querySelector('.serial-value').value = serialEditor.value;
                mergeDuplicateProductRows();
                saveDraft();
            }
            serialDialog.close();
            refreshRows(true);
        } catch (error) {
            beep();
            alert(error.message);
            await loadProduct(activeRow, true);
            renderSerialDialog();
        } finally {
            renderSerialDialog();
        }
    };
    document.getElementById('serial-cancel').onclick=document.getElementById('serial-close').onclick=()=>serialDialog.close();
    const addItemButton = document.getElementById('add-item');
    const handleAddItem = () => {
        addRow({}).then(() => {
            refreshRows();
            refreshManufacturerChoice();
            saveDraft();
        });
    };
    addItemButton.onclick = handleAddItem;
    const floatingAddItem = document.getElementById('floating-add-item');
    floatingAddItem.onclick = handleAddItem;
    const documentItemsToolbar = document.querySelector('.document-items-toolbar');
    const documentActionBar = document.querySelector('.document-action-bar');
    if ('IntersectionObserver' in window && documentItemsToolbar) {
        new IntersectionObserver(entries => {
            floatingAddItem.classList.toggle('is-toolbar-visible', entries[0]?.isIntersecting === true);
        }, {threshold:.2}).observe(documentItemsToolbar);
    }
    if ('IntersectionObserver' in window && documentActionBar) {
        new IntersectionObserver(entries => {
            const footerVisible = entries[0]?.isIntersecting === true;
            floatingAddItem.classList.toggle('is-footer-visible', footerVisible);
            if (footerVisible) {
                floatingAddItem.style.setProperty('--document-action-bar-height', `${Math.ceil(documentActionBar.getBoundingClientRect().height)}px`);
            }
        }, {threshold:.15}).observe(documentActionBar);
    }
    const manufacturerNoteChoice=document.getElementById('manufacturer-note-choice'),manufacturerNoteToggle=document.getElementById('show-manufacturer-warranty-note');const refreshManufacturerChoice=()=>{if(!manufacturerNoteChoice)return;manufacturerNoteChoice.hidden=![...list.children].some(row=>!row.querySelector('.manufacturer-field')?.hidden)};manufacturerNoteToggle?.addEventListener('change',()=>{[...list.children].forEach(syncRowMetadata);refreshManufacturerChoice()});
    const draftKey = `inventory-document-draft-${config.type}-${config.documentId || 'new'}`;
    const draftDateExplicitKey = `${draftKey}-document-date-explicit`;
    document.getElementById('clear-document-draft')?.addEventListener('click', () => {
        if (!confirm(t.clear_draft_confirm || 'Clear all information entered on this document?')) return;
        localStorage.removeItem(draftKey);
        sessionStorage.removeItem(draftDateExplicitKey);
        releaseSerials(allSelectedSerials()).finally(()=>discardPendingBatches().finally(() => window.location.reload()));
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
        ['partner_id','salesperson_id','document_date','payment_method','payment_channel','debt_days','reference','note','validity_days'].forEach(name => {
            const field = document.querySelector(`[name="${name}"]`);
            const restoreDraftDate = name !== 'document_date' || !config.isQuotation || sessionStorage.getItem(draftDateExplicitKey) === '1';
            if (field && draft[name] !== undefined && restoreDraftDate) {
                field.value = name === 'document_date' ? (dateToPickerValue(draft[name]) || field.value) : draft[name];
            }
        });
    }
    const warehouseFeedback = document.getElementById('warehouse-inline-feedback');
    const warehouseRequest = async (url, method = 'POST', payload = null) => {
        const options = {
            method,
            headers: {
                'X-CSRF-TOKEN': config.csrf,
                'Accept': 'application/json',
            },
        };
        if (payload) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(payload);
        }
        const response = await fetch(url, options);
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const message = Object.values(data.errors || {}).flat()[0] || data.message || t.generic_error;
            throw new Error(message);
        }
        return data;
    };
    const renderWarehouseClaims = (row, claims = []) => {
        row._fulfillmentClaims = claims;
        const serialField = row.querySelector('.serial-value');
        if (serialField) serialField.value = claims.map(claim => claim.serial).join('\n');
        const summary = row.querySelector('.serial-summary');
        if (!summary) return;
        summary.replaceChildren();
        summary.classList.add('warehouse-serial-tags');
        if (!claims.length) {
            summary.textContent = @json(__('ui.warehouse_fulfillment.no_serial_scanned'));
            return;
        }
        claims.forEach(claim => {
            const tag = document.createElement('span');
            tag.className = 'serial-tag';
            tag.append(document.createTextNode(claim.serial));
            if (config.warehouseOperationMode) {
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.setAttribute('aria-label', @json(__('ui.common.delete')));
                remove.textContent = '×';
                remove.addEventListener('click', async () => {
                    try {
                        const data = await warehouseRequest(config.warehouseFulfillment.removeUrl.replace('__CLAIM__', String(claim.id)), 'DELETE');
                        applyWarehouseProgress(data.progress);
                        warehouseFeedback.textContent = data.message || '';
                    } catch (error) {
                        warehouseFeedback.textContent = error.message;
                    }
                });
                tag.append(remove);
            }
            summary.append(tag);
        });
    };
    const applyWarehouseProgress = progress => {
        if (!progress) return;
        const status = document.getElementById('warehouse-inline-status');
        const total = document.getElementById('warehouse-inline-progress');
        if (status) status.textContent = progress.status_text || progress.status || '';
        if (total) total.textContent = `${progress.scanned}/${progress.required}`;
        (progress.items || []).forEach(item => {
            const row = [...list.children].find(candidate => Number(candidate.dataset.documentItemId) === Number(item.id));
            if (row) renderWarehouseClaims(row, item.claims || []);
        });
        const complete = document.getElementById('warehouse-inline-complete');
        if (complete) complete.disabled = progress.status !== 'ready';
    };
    const lockWarehouseCommercialFields = () => {
        if (!config.warehouseOperationMode) return;
        documentForm.querySelectorAll('input,select,textarea,button').forEach(control => {
            if (control.closest('#warehouse-inline-workflow')) return;
            control.disabled = true;
        });
        documentForm.querySelectorAll('.document-advanced').forEach(details => details.open = true);
        documentForm.querySelectorAll('.serial-launch').forEach(control => {
            control.disabled = false;
            control.hidden = false;
        });
        documentForm.querySelectorAll('.remove-item').forEach(control => control.hidden = true);
        documentForm.querySelectorAll('.document-row').forEach(row => renderWarehouseClaims(row, row._fulfillmentClaims || []));
    };
    Promise.all((draft?.items?.length ? draft.items : config.initialItems).map(addRow)).then(async()=>{
        await refreshProductAvailability();
        refreshRows();
        refreshManufacturerChoice();
        lockWarehouseCommercialFields();
    });
    document.getElementById('warehouse-inline-claim')?.addEventListener('click', async () => {
        try {
            await warehouseRequest(config.warehouseFulfillment.claimUrl);
            window.location.reload();
        } catch (error) {
            warehouseFeedback.textContent = error.message;
        }
    });
    document.getElementById('warehouse-inline-complete')?.addEventListener('click', async () => {
        try {
            const data = await warehouseRequest(config.warehouseFulfillment.fulfillUrl);
            window.location.href = data.redirect || config.warehouseFulfillment.showUrl;
        } catch (error) {
            warehouseFeedback.textContent = error.message;
        }
    });
    document.getElementById('warehouse-inline-release')?.addEventListener('click', async () => {
        const reason = document.getElementById('warehouse-inline-reason')?.value.trim() || '';
        if (!reason) {
            warehouseFeedback.textContent = @json(__('ui.warehouse_fulfillment.return_reason'));
            return;
        }
        try {
            const data = await warehouseRequest(config.warehouseFulfillment.releaseUrl, 'POST', {reason});
            window.location.href = data.redirect || config.warehouseFulfillment.showUrl;
        } catch (error) {
            warehouseFeedback.textContent = error.message;
        }
    });
    setInterval(()=>{ if (!document.hidden) refreshProductAvailability(); }, 30000);

    const paymentFields=document.getElementById('payment-fields'),payment=document.getElementById('payment-method'),channelField=document.getElementById('payment-channel-field'),channel=document.getElementById('payment-channel'),debtDaysField=document.getElementById('debt-days-field'),debtDays=document.getElementById('debt-days'),due=document.getElementById('due-date-field'),dueDate=document.getElementById('due-date'),documentDate=document.getElementById('document-date'),documentDateDisplay=document.getElementById('document-date-display'),documentDatePicker=document.getElementById('document-date-picker'),paymentStatus=document.getElementById('payment-status');
    const parseVietnameseDate=value=>{const raw=String(value||'');const iso=raw.match(/^(\d{4})-(\d{2})-(\d{2})$/);const parts=iso?[Number(iso[3]),Number(iso[2]),Number(iso[1])]:raw.split('/').map(Number);if(parts.length!==3||!parts[0]||!parts[1]||!parts[2])return null;const date=new Date(parts[2],parts[1]-1,parts[0]);return date.getFullYear()===parts[2]&&date.getMonth()===parts[1]-1&&date.getDate()===parts[0]?date:null;};
    const formatVietnameseDate=date=>`${String(date.getDate()).padStart(2,'0')}/${String(date.getMonth()+1).padStart(2,'0')}/${date.getFullYear()}`;
    const formatIsoDate=date=>`${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
    const syncDocumentDateFromDisplay=()=>{documentDateDisplay.value=normalizeDate(documentDateDisplay.value);const parsed=parseVietnameseDate(documentDateDisplay.value);documentDateDisplay.setCustomValidity(documentDateDisplay.value&&!parsed?documentDateDisplay.dataset.invalidMessage:'');documentDate.value=parsed?formatIsoDate(parsed):'';documentDatePicker.value=documentDate.value;documentDate.dispatchEvent(new Event('change'));};
    documentDateDisplay.addEventListener('input',()=>{if(config.isQuotation)sessionStorage.setItem(draftDateExplicitKey,'1');const parsed=parseVietnameseDate(documentDateDisplay.value);documentDateDisplay.setCustomValidity('');if(parsed){documentDate.value=formatIsoDate(parsed);documentDatePicker.value=documentDate.value;documentDate.dispatchEvent(new Event('change'));}});
    documentDateDisplay.addEventListener('change',syncDocumentDateFromDisplay);
    documentDateDisplay.addEventListener('blur',syncDocumentDateFromDisplay);
    documentDatePicker.addEventListener('change',()=>{if(config.isQuotation)sessionStorage.setItem(draftDateExplicitKey,'1');documentDate.value=documentDatePicker.value;documentDateDisplay.value=pickerToDate(documentDatePicker.value);documentDateDisplay.setCustomValidity('');documentDate.dispatchEvent(new Event('change'));});
    const initialDocumentDate=parseVietnameseDate(documentDate.value);if(initialDocumentDate){documentDateDisplay.value=formatVietnameseDate(initialDocumentDate);documentDatePicker.value=formatIsoDate(initialDocumentDate);}
    const refreshPayment=()=>{const isDebt=payment.value==='debt';paymentFields.classList.toggle('debt-active',isDebt);debtDaysField.hidden=due.hidden=!isDebt;if(channelField)channelField.hidden=isDebt;if(channel)channel.required=!isDebt;debtDays.required=isDebt;paymentStatus.value=isDebt?'unpaid':'paid';if(!isDebt){dueDate.value='';return;}const start=parseVietnameseDate(documentDate.value),days=parseInt(debtDays.value||0);dueDate.value=start&&days>0?formatVietnameseDate(new Date(start.getFullYear(),start.getMonth(),start.getDate()+days)):'';};
    if(payment){payment.onchange=refreshPayment;debtDays.oninput=refreshPayment;documentDate.oninput=refreshPayment;documentDate.onchange=refreshPayment;refreshPayment();}
    if(config.isQuotation){const days=document.getElementById('validity-days'),preview=document.getElementById('valid-until-preview');const refreshValidity=()=>{const start=parseVietnameseDate(documentDate.value),count=parseInt(days.value||0);preview.value=start&&count>0?formatVietnameseDate(new Date(start.getFullYear(),start.getMonth(),start.getDate()+count)):'';};days.oninput=refreshValidity;documentDate.oninput=refreshValidity;documentDate.onchange=refreshValidity;refreshValidity();}
    const partnerDialog=document.getElementById('partner-dialog'),quick=document.getElementById('quick-partner-form'),quickType=document.getElementById('quick-type');
    const quickTypeChanged=()=>document.querySelectorAll('.company-only').forEach(element=>{const company=quickType.value==='company';element.hidden=!company;element.querySelectorAll('input').forEach(input=>{if(['tax_code','representative'].includes(input.name))input.required=company;if(!company)input.value='';});});
    document.getElementById('open-partner').onclick=()=>partnerDialog.showModal();document.getElementById('close-partner').onclick=document.getElementById('cancel-partner').onclick=()=>partnerDialog.close();quickType.onchange=quickTypeChanged;quickTypeChanged();
    quick.onsubmit=async event=>{event.preventDefault();const response=await fetch(config.partnerUrl,{method:'POST',headers:{'X-CSRF-TOKEN':config.csrf,'Accept':'application/json'},body:new FormData(quick)});const data=await response.json();if(!response.ok){document.getElementById('quick-errors').textContent=Object.values(data.errors||{}).flat().join(' ');return}const partnerSelect=document.getElementById('partner-select');partnerSelect.add(new Option(`${data.name} - ${data.phone}`,data.id,true,true));partnerSelect.dispatchEvent(new Event('change',{bubbles:true}));partnerDialog.close();quick.reset();};
    const productDialog=document.getElementById('product-dialog'),quickProduct=document.getElementById('quick-product-form'),productPrerequisiteDialog=document.getElementById('product-prerequisite-dialog'),productPrerequisiteForm=document.getElementById('product-prerequisite-form');
    const quickProductError=document.getElementById('quick-product-errors');
    const productPrerequisiteCopy={category:{title:@json(__('ui.products.form.create_category')),url:@json(route('master.store','categories'))},unit:{title:@json(__('ui.products.form.create_unit')),url:@json(route('master.store','units'))}};
    let activeProductPrerequisite=null;
    const responseData=async response=>await response.json().catch(()=>({}));
    const validationMessage=data=>Object.values(data.errors||{}).flat().join(' ')||data.message||@json(__('ui.products.form.quick_create_failed'));
    const closeProductPrerequisite=()=>{productPrerequisiteDialog?.close();activeProductPrerequisite=null;};
    if(productDialog&&quickProduct){
        document.getElementById('close-product').onclick=document.getElementById('cancel-product').onclick=()=>productDialog.close();
        enhanceSelectSearch(document.getElementById('quick-product-category'),@json(__('ui.products.form.choose_category')));
        enhanceSelectSearch(document.getElementById('quick-product-unit'),@json(__('ui.products.form.choose_unit')));
        quickProduct.onsubmit=async event=>{event.preventDefault();if(![...quickProduct.querySelectorAll('.combo-search')].every(combo=>combo.validateRequired()))return;const response=await fetch(config.productUrl,{method:'POST',headers:{'X-CSRF-TOKEN':config.csrf,'Accept':'application/json'},body:new FormData(quickProduct)});const data=await responseData(response);if(!response.ok){quickProductError.textContent=validationMessage(data);return}document.querySelectorAll('.product-select').forEach(select=>{const option=new Option(`${data.name} - ${data.sku}`,data.id,false,false);option.dataset.imageSrc=data.image_url||config.productImageFallback;option.dataset.imageFallback=(data.uses_default_image??data.image_fallback??!data.image_path)?'1':'0';option.dataset.imageAlt=data.name||'';select.add(option);});if(quickProductTarget){const productSelect=quickProductTarget.querySelector('.product-select');productSelect.value=data.id;productSelect.dispatchEvent(new Event('change',{bubbles:true}));}productDialog.close();quickProduct.reset();quickProductError.textContent='';saveDraft();};
    }
    if(productPrerequisiteDialog&&productPrerequisiteForm){
        const status=productPrerequisiteForm.querySelector('[data-product-prerequisite-status]'),title=document.getElementById('product-prerequisite-title'),parent=productPrerequisiteForm.querySelector('[data-prerequisite-parent]'),vat=productPrerequisiteForm.querySelector('[data-prerequisite-vat]'),factor=productPrerequisiteForm.querySelector('[data-prerequisite-factor]');
        document.querySelectorAll('[data-open-product-prerequisite]').forEach(button=>button.addEventListener('click',()=>{activeProductPrerequisite=button.dataset.openProductPrerequisite;productPrerequisiteForm.reset();title.textContent=productPrerequisiteCopy[activeProductPrerequisite].title;parent.hidden=activeProductPrerequisite!=='category';if(vat)vat.hidden=activeProductPrerequisite!=='category';factor.hidden=activeProductPrerequisite!=='unit';status.textContent='';productPrerequisiteDialog.showModal();productPrerequisiteForm.elements.name.focus();}));
        productPrerequisiteDialog.querySelectorAll('[data-close-product-prerequisite]').forEach(button=>button.addEventListener('click',closeProductPrerequisite));
        productPrerequisiteForm.onsubmit=async event=>{event.preventDefault();if(!activeProductPrerequisite)return;const response=await fetch(productPrerequisiteCopy[activeProductPrerequisite].url,{method:'POST',headers:{'X-CSRF-TOKEN':config.csrf,'Accept':'application/json'},body:new FormData(productPrerequisiteForm)});const data=await responseData(response);if(!response.ok){status.textContent=validationMessage(data);return}const select=document.getElementById(activeProductPrerequisite==='category'?'quick-product-category':'quick-product-unit');const label=activeProductPrerequisite==='category'?(data.tree_label||data.name):data.name;select.add(new Option(label,data.id,true,true));if(activeProductPrerequisite==='category'){productPrerequisiteForm.elements.parent_id.add(new Option(label,data.id));}select.dispatchEvent(new Event('change',{bubbles:true}));closeProductPrerequisite();};
    }
    document.getElementById('warehouse-select')?.addEventListener('change',async()=>{
        await refreshProductAvailability();
        await Promise.all([...list.children].map(row=>loadProduct(row,false)));
    });
    document.getElementById('add-shipment')?.addEventListener('click',event=>{event.stopPropagation();addShipment({show_on_print:true,stage:config.type==='purchase'?'purchase_inbound':'outgoing'});});
    (draft?.shipments?.length ? draft.shipments : (config.initialShipments||[])).slice(0,1).forEach(addShipment);
    refreshShipmentNames();
    const revealInvalidField = target => {
        if (!target) return;
        const collapsedDetails = target.closest?.('details:not([open])');
        if (collapsedDetails) collapsedDetails.open = true;
        const wrapper = target.closest?.('.combo-search,.document-row,.form-section,label') || target;
        wrapper.scrollIntoView({behavior:'smooth',block:'center'});
        setTimeout(()=>{
            const focusTarget = wrapper.querySelector?.('.combo-filter,input:not([type="hidden"]),select,textarea,button') || target;
            focusTarget.focus?.({preventScroll:true});
            focusTarget.reportValidity?.();
        },250);
    };
    const firstFieldError = [...document.querySelectorAll('.field-error:not([hidden])')].find(element=>element.textContent.trim());
    const firstAlertError = [...document.querySelectorAll('.alert.error')].find(element=>element.textContent.trim());
    const firstItemErrorKey = Object.keys(config.serverErrors || {}).find(key => /^items\.\d+(?:\.|$)/.test(key));
    const firstItemErrorIndex = firstItemErrorKey ? Number(firstItemErrorKey.split('.')[1]) : -1;
    const firstItemErrorRow = firstItemErrorIndex >= 0 ? list.children[firstItemErrorIndex] : null;
    if (firstItemErrorRow) {
        firstItemErrorRow.classList.add('has-server-error');
        const inlineError = document.createElement('div');
        inlineError.className = 'field-error full-row document-row-server-error';
        inlineError.textContent = (config.serverErrors[firstItemErrorKey] || []).join(' ');
        firstItemErrorRow.prepend(inlineError);
    }
    const firstServerError = firstItemErrorRow || firstFieldError || firstAlertError;
    if (firstServerError) requestAnimationFrame(()=>revealInvalidField(firstServerError));
    document.getElementById('document-form').addEventListener('input', saveDraft);
    document.getElementById('document-form').addEventListener('change', saveDraft);
    fulfillmentModeSelect?.addEventListener('change', () => {
        document.getElementById('fulfillment-mode-help').textContent = isWarehouseSale()
            ? @json(__('ui.warehouse_fulfillment.warehouse_mode_help'))
            : '';
        [...list.children].forEach(row => {
            if (isWarehouseSale()) {
                releaseSerials(valuesOf(row.querySelector('.serial-value')?.value || ''));
                row.querySelector('.serial-value').value = '';
            }
            syncRowMetadata(row);
        });
        refreshRows();
        saveDraft();
    });
    const documentForm = document.getElementById('document-form');
    documentForm.addEventListener('invalid', event => {
        if (event.target.matches('.document-value-input')) localizeDocumentValue(event.target);
    }, true);
    documentForm.addEventListener('input', event => {
        if (event.target.matches('.document-value-input')) localizeDocumentValue(event.target);
    });
    documentForm.addEventListener('change', event => {
        if (event.target.matches('.document-value-input')) localizeDocumentValue(event.target);
    });
    const isActiveDocumentCombo = wrapper => {
        const select = wrapper.querySelector('select');
        return wrapper.getClientRects().length > 0 && select && !select.disabled;
    };
    documentForm.addEventListener('submit',event=>{if(config.warehouseOperationMode){event.preventDefault();return;}syncDocumentDateFromDisplay();list.querySelectorAll('.serial-value').forEach(field=>field.value=unique(valuesOf(field.value)).join('\n'));refreshRows();refreshShipmentNames();document.getElementById('items-expected-count').value=list.children.length;const shipmentExpected=document.getElementById('shipments-expected-count');if(shipmentExpected)shipmentExpected.value=document.querySelectorAll('#shipment-list .shipment-row').length;const invalidCombo=[...documentForm.querySelectorAll('.combo-search')].find(wrapper=>isActiveDocumentCombo(wrapper)&&typeof wrapper.validateRequired==='function'&&!wrapper.validateRequired());if(invalidCombo){event.preventDefault();revealInvalidField(invalidCombo);beep();return;}[...documentForm.querySelectorAll('.document-value-input')].forEach(localizeDocumentValue);refreshAvailabilityState();const nativeInvalid=documentForm.querySelector(':invalid');if(nativeInvalid){event.preventDefault();revealInvalidField(nativeInvalid);return;}const invalid=config.isQuotation||isWarehouseSale()?[]:[...list.querySelectorAll('.serial-launch.invalid')];if(invalid.length){event.preventDefault();revealInvalidField(invalid[0]);beep();alert(config.type==='sale'?(t.serial_check_sale || 'Please check serials before saving.'):(t.serial_check_purchase || 'Please check quantity or duplicate serials before saving.'));return;}formSubmitting=true;document.querySelectorAll('.money-input').forEach(input=>input.value=moneyValue(input.value));localStorage.removeItem(draftKey);});
    document.querySelectorAll('.document-cancel-link').forEach(link=>link.addEventListener('click',event=>{const ids=pendingBatchIds();if(!ids.length)return;event.preventDefault();discardPendingBatches(ids).finally(()=>{window.location.href=link.href;});}));
    window.addEventListener('pagehide',()=>{if(!formSubmitting)releaseSerials(allSelectedSerials());});
    window.addEventListener('beforeunload',()=>{if(!formSubmitting)discardPendingBatches();});
})();
</script>
@endpush
