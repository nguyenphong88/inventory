@extends('layouts.app')
@section('title', __('ui.equipment_page.title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
@php
    $currentUser = auth()->user();
    $canCreateEquipment = $currentUser?->canDo('equipment', 'create');
    $canEditEquipment = $currentUser?->canDo('equipment', 'edit');
@endphp
<div class="graphite-module graphite-operations-v2 graphite-equipment">
<h1>{{ __('ui.equipment_page.title') }}</h1>
@if($canCreateEquipment)
<form class="panel stock-picker" method="POST" action="{{ route('equipment.store') }}" id="equipment-form">
    @csrf
    <div class="form-grid">
        @if(config('inventory.warehouses_enabled'))
            <label>{{ __('ui.equipment_page.warehouse_out') }}<select name="warehouse_out_id" id="equipment-warehouse" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}{{ $warehouse->is_default ? ' - ' . __('ui.warehouse_page.default') : '' }}</option>@endforeach</select></label>
        @else
            <input type="hidden" id="equipment-warehouse" value="{{ $warehouses->firstWhere('is_default',true)?->id??$warehouses->first()?->id }}">
        @endif
        <label>{{ __('ui.equipment_page.assigned_to') }}<select name="assigned_to" required>@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></label>
    </div>
    <div class="form-grid picker-step">
        <label>{{ __('ui.equipment_page.product_search') }}<input id="equipment-product-search" list="equipment-products" placeholder="{{ __('ui.equipment_page.product_search_placeholder') }}" autocomplete="off"><datalist id="equipment-products"></datalist><input type="hidden" name="product_id" id="equipment-product-id" required><small id="equipment-product-help"></small></label>
        <label>{{ __('ui.equipment_page.serial_select') }}<select name="serial" id="equipment-serial" required disabled><option value="">{{ __('ui.equipment_page.serial_before_product') }}</option></select><input id="equipment-serial-search" placeholder="{{ __('ui.equipment_page.serial_filter') }}" autocomplete="off"></label>
    </div>
    <div class="form-grid"><label>{{ __('ui.equipment_page.borrowed_at') }}<input type="date" name="borrowed_at" value="{{ old('borrowed_at',now()->toDateString()) }}" required></label><label>{{ __('ui.equipment_page.expected_return_at') }}<input type="date" name="expected_return_at" value="{{ old('expected_return_at') }}"></label></div>
    <label>{{ __('ui.equipment_page.note') }}<textarea name="note">{{ old('note') }}</textarea></label><button type="submit" class="primary">{{ __('ui.equipment_page.checkout') }}</button>
</form>
@else
<div class="panel muted">{{ __('ui.equipment_page.view_only') }}</div>
@endif
<section class="panel mobile-table"><div class="list-tools">@include('partials.per-page')</div><table><thead><tr><th>{{ __('ui.equipment_page.product') }}</th><th>{{ __('ui.equipment_page.category') }}</th><th>{{ __('ui.equipment_page.serial') }}</th><th>{{ __('ui.equipment_page.employee') }}</th><th>{{ __('ui.equipment_page.borrowed_at') }}</th><th>{{ __('ui.equipment_page.returned_at') }}</th>@if(config('inventory.warehouses_enabled'))<th>{{ __('ui.equipment_page.warehouse') }}</th>@endif<th>{{ __('ui.equipment_page.status') }}</th>@if($canEditEquipment)<th>{{ __('ui.actions.actions') }}</th>@endif</tr></thead><tbody>
@forelse($items as $item)<tr><td data-label="{{ __('ui.equipment_page.product') }}">{{ $item->product->name }}</td><td data-label="{{ __('ui.equipment_page.category') }}">{{ $item->product->category?->display_name?:'-' }}</td><td data-label="{{ __('ui.equipment_page.serial') }}">{{ $item->serialNumber->serial }}</td><td data-label="{{ __('ui.equipment_page.employee') }}">{{ $item->assignee->name }}</td><td data-label="{{ __('ui.equipment_page.borrowed_at') }}">{{ $item->borrowed_at->format('d/m/Y') }}</td><td data-label="{{ __('ui.equipment_page.returned_at') }}">{{ $item->returned_at?->format('d/m/Y')?:($item->expected_return_at?->format('d/m/Y')?:'-') }}</td>@if(config('inventory.warehouses_enabled'))<td data-label="{{ __('ui.equipment_page.warehouse') }}">{{ $item->status==='in_use'?$item->warehouseOut->name:($item->warehouseReturn?->name?:'-') }}</td>@endif<td data-label="{{ __('ui.equipment_page.status') }}">{{ $item->status==='in_use'?__('ui.equipment_page.in_use'):__('ui.equipment_page.returned') }}</td>@if($canEditEquipment)<td data-label="{{ __('ui.actions.actions') }}">@if($item->status==='in_use')<form method="POST" action="{{ route('equipment.return',$item) }}">@csrf @method('PATCH')@if(config('inventory.warehouses_enabled'))<select name="warehouse_return_id" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ __('ui.equipment_page.return_to', ['warehouse' => $warehouse->name]) }}</option>@endforeach</select>@endif<input type="date" name="returned_at" value="{{ now()->toDateString() }}" required><button type="submit">{{ __('ui.equipment_page.return_stock') }}</button></form>@endif</td>@endif</tr>@empty<tr><td colspan="{{ 7 + (config('inventory.warehouses_enabled') ? 1 : 0) + ($canEditEquipment ? 1 : 0) }}">{{ __('ui.equipment_page.none') }}</td></tr>@endforelse
</tbody></table>{{ $items->links() }}</section>
</div>
@endsection
@if($canCreateEquipment)
@php
    $equipmentStockApi = route('warehouse-stock.options');
    $equipmentMessages = [
        'chooseSerial' => __('ui.equipment_page.serial_select'),
        'availableProducts' => __('ui.equipment_page.available_products'),
        'noAvailableProducts' => __('ui.equipment_page.no_available_products'),
        'serialRequired' => __('ui.equipment_page.serial_required'),
        'productOptionSummary' => __('ui.equipment_page.product_option_summary'),
    ];
@endphp
@push('scripts')
<script>
(() => {
    const api = @json($equipmentStockApi);
    const messages = @json($equipmentMessages);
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
        serial.innerHTML = `<option value="">-- ${escapeHtml(messages.chooseSerial)} --</option>` + filtered.map(value => `<option value="${escapeHtml(value)}">${escapeHtml(value)}</option>`).join('');
        serial.disabled = !filtered.length;
    };
    const reset = () => { search.value=''; productId.value=''; serials=[]; serialSearch.value=''; renderSerials(); };
    const loadProducts = async () => {
        reset();
        const data = await fetch(`${api}?warehouse_id=${warehouse.value}&purpose=equipment`).then(response => response.json());
        products = data.products || [];
        list.innerHTML = products.map(product => {
            const summary = messages.productOptionSummary.replace(':quantity', product.quantity).replace(':serials', product.serial_count);
            return `<option value="${escapeHtml(product.name+' - '+product.sku)}">${escapeHtml(summary)}</option>`;
        }).join('');
        help.textContent = products.length ? messages.availableProducts.replace(':count', products.length) : messages.noAvailableProducts;
    };
    const loadSerials = async product => {
        productId.value = product.id;
        const data = await fetch(`${api}?warehouse_id=${warehouse.value}&product_id=${product.id}`).then(response => response.json());
        serials = data.serials || []; serialSearch.value=''; renderSerials();
    };
    warehouse.onchange = loadProducts;
    search.onchange = () => { const product=products.find(item=>`${item.name} - ${item.sku}`===search.value); product ? loadSerials(product) : reset(); };
    serialSearch.oninput = renderSerials;
    document.getElementById('equipment-form').onsubmit = event => { if(!productId.value || !serial.value){ event.preventDefault(); alert(messages.serialRequired); } };
    loadProducts();
})();
</script>
@endpush
@endif
