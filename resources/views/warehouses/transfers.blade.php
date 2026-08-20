@extends('layouts.app')
@section('title', __('ui.warehouse_transfer_page.title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
@php
    $currentUser = auth()->user();
    $canCreateTransfer = $currentUser?->canDo('warehouse', 'create') || $currentUser?->canDo('warehouse', 'manage');
@endphp
<x-v2.page :title="__('ui.warehouse_transfer_page.title')">
<x-slot:actions><a class="button" href="{{ route('warehouses.index') }}">{{ __('ui.warehouse_transfer_page.manage_warehouses') }}</a></x-slot:actions>
@if($warehouses->count()<2)<div class="alert error">{{ __('ui.warehouse_transfer_page.need_two_warehouses') }}</div>@endif
@if($canCreateTransfer)
<x-v2.panel as="form" class="stock-picker v2-form" method="POST" action="{{ route('warehouse-transfers.store') }}" id="transfer-form" novalidate>
    @csrf
    <div class="form-grid"><label>{{ __('ui.warehouse_transfer_page.source_warehouse') }}<select name="from_warehouse_id" id="transfer-source" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach</select></label><label>{{ __('ui.warehouse_transfer_page.target_warehouse') }}<select name="to_warehouse_id" id="transfer-target" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach</select></label></div>
    <div class="picker-step"><label>{{ __('ui.warehouse_transfer_page.product_search') }}<input id="transfer-product-search" list="transfer-products" placeholder="{{ __('ui.warehouse_transfer_page.product_search_placeholder') }}" autocomplete="off"><datalist id="transfer-products"></datalist><input type="hidden" name="product_id" id="transfer-product-id" required></label><small id="transfer-product-help">{{ __('ui.warehouse_transfer_page.product_help') }}</small></div>
    <div class="picker-step"><div class="picker-heading"><label>{{ __('ui.warehouse_transfer_page.serial_search') }}<input id="transfer-serial-search" placeholder="{{ __('ui.warehouse_transfer_page.serial_filter') }}" autocomplete="off"></label><strong id="transfer-count">{{ __('ui.warehouse_transfer_page.selected_serials', ['count' => 0]) }}</strong></div><div id="transfer-serials" class="serial-choice-grid"><p class="muted">{{ __('ui.warehouse_transfer_page.choose_product_first') }}</p></div></div>
    <label>{{ __('ui.warehouse_transfer_page.note') }}<textarea name="note">{{ old('note') }}</textarea></label><button type="submit" class="primary" @disabled($warehouses->count()<2)>{{ __('ui.warehouse_transfer_page.submit') }}</button>
</x-v2.panel>
@endif
<x-v2.panel>
    <div class="list-tools">@include('partials.per-page')</div>
    <x-v2.responsive-list :label="__('ui.warehouse_transfer_page.title')"><table><thead><tr><th>{{ __('ui.warehouse_transfer_page.date') }}</th><th>{{ __('ui.warehouse_transfer_page.product') }}</th><th>{{ __('ui.warehouse_transfer_page.from_warehouse') }}</th><th>{{ __('ui.warehouse_transfer_page.to_warehouse') }}</th><th>{{ __('ui.warehouse_transfer_page.quantity') }}</th><th>{{ __('ui.warehouse_transfer_page.creator') }}</th></tr></thead><tbody>@forelse($transfers as $transfer)<tr><td data-label="{{ __('ui.warehouse_transfer_page.date') }}">{{ $transfer->created_at->format('d/m/Y H:i') }}</td><td data-label="{{ __('ui.warehouse_transfer_page.product') }}">{{ $transfer->product->name }}</td><td data-label="{{ __('ui.warehouse_transfer_page.from_warehouse') }}">{{ $transfer->fromWarehouse->name }}</td><td data-label="{{ __('ui.warehouse_transfer_page.to_warehouse') }}">{{ $transfer->toWarehouse->name }}</td><td data-label="{{ __('ui.warehouse_transfer_page.quantity') }}" style="min-width:8ch;white-space:nowrap">{{ number_format((int) $transfer->quantity, 0, ',', '.') }}</td><td data-label="{{ __('ui.warehouse_transfer_page.creator') }}">{{ $transfer->creator->name }}</td></tr>@empty<tr><td colspan="6">{{ __('ui.warehouse_transfer_page.none') }}</td></tr>@endforelse</tbody></table></x-v2.responsive-list>
    <x-v2.pagination :paginator="$transfers" />
</x-v2.panel>
</x-v2.page>
@endsection
@if($canCreateTransfer)
@push('scripts')
@php
    $transferMessages = [
        'selectedUnits' => __('ui.warehouse_transfer_page.selected_units'),
        'incompleteUnit' => __('ui.warehouse_transfer_page.incomplete_unit'),
        'chooseProductFirst' => __('ui.warehouse_transfer_page.choose_product_first'),
        'productOptionSummary' => __('ui.warehouse_transfer_page.product_option_summary'),
        'availableProducts' => __('ui.warehouse_transfer_page.available_products'),
        'noAvailableProducts' => __('ui.warehouse_transfer_page.no_available_products'),
        'noAvailableSerials' => __('ui.warehouse_transfer_page.no_available_serials'),
        'validation' => __('ui.warehouse_transfer_page.validation'),
        'quantityLimit' => __('ui.warehouse_transfer_page.quantity_limit'),
    ];
@endphp
<script>
(() => {
    const api=@json(route('warehouse-stock.options'));
    const messages=@json($transferMessages);
    const source=document.getElementById('transfer-source'), target=document.getElementById('transfer-target');
    const search=document.getElementById('transfer-product-search'), productId=document.getElementById('transfer-product-id'), productsList=document.getElementById('transfer-products');
    const serialSearch=document.getElementById('transfer-serial-search'), serialBox=document.getElementById('transfer-serials'), count=document.getElementById('transfer-count'), help=document.getElementById('transfer-product-help');
    let products=[], factor=1;
    const escapeHtml=value=>String(value).replace(/[&<>"]/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[char]));
    const updateCount=()=>{const selected=serialBox.querySelectorAll('input:checked').length;count.textContent=messages.selectedUnits.replace(':serials', selected).replace(':units', Math.floor(selected/factor)) + (selected%factor ? ` · ${messages.incompleteUnit}` : '');};
    const syncTargets=()=>{[...target.options].forEach(option=>{option.disabled=option.value===source.value;option.hidden=option.value===source.value;});if(target.value===source.value)target.value=[...target.options].find(option=>!option.disabled)?.value||'';};
    const reset=()=>{search.value='';productId.value='';factor=1;serialSearch.value='';serialBox.innerHTML=`<p class="muted">${escapeHtml(messages.chooseProductFirst)}</p>`;updateCount();};
    const loadProducts=async()=>{syncTargets();reset();const data=await fetch(`${api}?warehouse_id=${source.value}`).then(response=>response.json());products=data.products||[];productsList.innerHTML=products.map(product=>{const summary=messages.productOptionSummary.replace(':quantity', product.quantity).replace(':serials', product.serial_count);return `<option value="${escapeHtml(product.name+' - '+product.sku)}">${escapeHtml(summary)}</option>`;}).join('');help.textContent=products.length?messages.availableProducts.replace(':count', products.length):messages.noAvailableProducts;};
    const loadSerials=async product=>{productId.value=product.id;factor=product.serial_factor||1;const data=await fetch(`${api}?warehouse_id=${source.value}&product_id=${product.id}`).then(response=>response.json());serialBox.innerHTML=(data.serials||[]).map(value=>`<label class="serial-choice" data-value="${escapeHtml(value.toLowerCase())}"><input type="checkbox" name="serials[]" value="${escapeHtml(value)}"><span>${escapeHtml(value)}</span></label>`).join('')||`<p class="muted">${escapeHtml(messages.noAvailableSerials)}</p>`;serialBox.querySelectorAll('input').forEach(input=>input.onchange=updateCount);updateCount();};
    source.onchange=loadProducts; target.onchange=syncTargets;
    search.onchange=()=>{const product=products.find(item=>`${item.name} - ${item.sku}`===search.value);product?loadSerials(product):reset();};
    serialSearch.oninput=()=>serialBox.querySelectorAll('.serial-choice').forEach(item=>item.hidden=!item.dataset.value.includes(serialSearch.value.trim().toLowerCase()));
    document.getElementById('transfer-form').onsubmit=event=>{const selected=serialBox.querySelectorAll('input:checked').length,quantity=Math.floor(selected/factor);if(!productId.value||!selected||selected%factor!==0||source.value===target.value){event.preventDefault();alert(messages.validation);return}if(quantity>200){event.preventDefault();alert(messages.quantityLimit);}};
    loadProducts();
})();
</script>
@endpush
@endif
