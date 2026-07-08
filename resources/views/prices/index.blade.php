@extends('layouts.app')
@section('title', __('ui.prices_page.title'))
@section('content')
@php($money = fn ($value) => number_format((float) $value, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix')))
@php($currentUser = auth()->user())
<div class="topbar"><h1>{{ __('ui.prices_page.title') }}</h1></div>

@if($currentUser?->canDo('prices', 'create'))
<form class="panel form-grid" method="POST" action="{{ route('prices.store') }}">
    @csrf
    <label>{{ __('ui.prices_page.product') }}
        <div class="combo-search price-product-combo">
            <input type="search" class="combo-filter" placeholder="{{ __('ui.documents.type_product_search') }}" autocomplete="off">
            <select name="product_id" required>
                <option value="">{{ __('ui.prices_page.choose_product') }}</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }} - {{ $product->sku }}</option>
                @endforeach
            </select>
            <div class="combo-suggestions"></div>
        </div>
    </label>
    <label>{{ __('ui.prices_page.price_type') }}<select name="type" required><option value="purchase">{{ __('ui.prices_page.purchase_price') }}</option><option value="sale">{{ __('ui.prices_page.sale_price') }}</option></select></label>
    <label>{{ __('ui.prices_page.price') }}<input type="number" name="price" min="0" step="1" required></label>
    <label>{{ __('ui.prices_page.effective_at') }}<input type="datetime-local" name="effective_at" value="{{ now()->format('Y-m-d\TH:i') }}" required></label>
    <div class="full"><button class="primary">{{ __('ui.prices_page.add_price') }}</button></div>
</form>
@endif

<form class="panel filters" method="GET">
    <label>{{ __('ui.prices_page.search') }}<input name="q" value="{{ request('q') }}" list="price-search-suggestions" placeholder="{{ __('ui.prices_page.search_placeholder') }}"></label>
    <datalist id="price-search-suggestions">@foreach($suggestions as $item)<option value="{{ $item->name }}">{{ $item->sku }}</option><option value="{{ $item->sku }}">{{ $item->name }}</option>@endforeach</datalist>
    <label>{{ __('ui.prices_page.product') }}<select name="product_id"><option value="">{{ __('ui.common.all') }}</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected(request('product_id')==$product->id)>{{ $product->name }}</option>@endforeach</select></label>
    <label>{{ __('ui.prices_page.price_type') }}<select name="type"><option value="">{{ __('ui.common.all') }}</option><option value="purchase" @selected(request('type')==='purchase')>{{ __('ui.prices_page.purchase_price') }}</option><option value="sale" @selected(request('type')==='sale')>{{ __('ui.prices_page.sale_price') }}</option></select></label>
    <button class="primary">{{ __('ui.actions.filter') }}</button><a class="button" href="{{ route('prices.index') }}">{{ __('ui.actions.clear_filter') }}</a>
</form>

<section class="panel responsive-card-table">
    <div class="list-tools">@include('partials.per-page')</div>
    <table>
        <thead><tr><th>{{ __('ui.prices_page.product') }}</th><th>{{ __('ui.prices_page.type') }}</th><th>{{ __('ui.prices_page.price') }}</th><th>{{ __('ui.prices_page.effective_time') }}</th><th>{{ __('ui.actions.actions') }}</th></tr></thead>
        <tbody>
            @forelse($prices as $price)
                <tr>
                    <td data-label="{{ __('ui.prices_page.product') }}">{{ $price->product?->name }}<small>{{ $price->product?->sku }}</small></td>
                    <td data-label="{{ __('ui.prices_page.type') }}">{{ $price->type === 'purchase' ? __('ui.prices_page.purchase_price') : __('ui.prices_page.sale_price') }}</td>
                    <td data-label="{{ __('ui.prices_page.price') }}">{{ $money($price->price) }}</td>
                    <td data-label="{{ __('ui.prices_page.effective_time') }}">{{ $price->effective_at->format('d/m/Y H:i') }}</td>
                    <td data-label="{{ __('ui.actions.actions') }}">
                        @if($currentUser?->canDo('prices', 'delete'))
                            <form method="POST" action="{{ route('prices.destroy', $price) }}" onsubmit="return confirm(@js(__('ui.prices_page.delete_confirm')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="danger-button">{{ __('ui.actions.delete') }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">{{ __('ui.common.no_data') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $prices->links() }}
</section>
<script>
(() => {
    const noSuggestionText = @js(__('ui.documents.no_suggestion'));
    const escapeHtml = value => String(value ?? '').replace(/[&<>"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[char]));
    document.querySelectorAll('.price-product-combo').forEach(wrapper => {
        const input = wrapper.querySelector('.combo-filter');
        const select = wrapper.querySelector('select');
        const suggestions = wrapper.querySelector('.combo-suggestions');
        if (!input || !select || !suggestions) return;
        select.classList.add('combo-native-select');
        const optionText = option => option?.textContent?.trim() || '';
        const close = () => { wrapper.dataset.open = '0'; };
        const syncLabel = () => { input.value = select.value ? optionText(select.selectedOptions[0]) : ''; };
        const render = () => {
            const keyword = input.value.toLowerCase().trim();
            const options = [...select.options].filter(option => option.value && (!keyword || optionText(option).toLowerCase().includes(keyword))).slice(0, 10);
            suggestions.innerHTML = options.length
                ? options.map(option => `<button type="button" data-value="${escapeHtml(option.value)}">${escapeHtml(optionText(option))}</button>`).join('')
                : `<span>${escapeHtml(noSuggestionText)}</span>`;
            wrapper.dataset.open = options.length || keyword ? '1' : '0';
        };
        input.addEventListener('input', render);
        input.addEventListener('focus', render);
        select.addEventListener('change', syncLabel);
        suggestions.addEventListener('click', event => {
            const button = event.target.closest('button[data-value]');
            if (!button) return;
            select.value = button.dataset.value;
            syncLabel();
            close();
            select.dispatchEvent(new Event('change', {bubbles: true}));
        });
        document.addEventListener('click', event => { if (!wrapper.contains(event.target)) close(); });
        syncLabel();
    });
})();
</script>
@endsection
