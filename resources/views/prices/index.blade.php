@extends('layouts.app')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">
<link rel="stylesheet" href="{{ asset('css/graphite-catalog-v2.css') }}?v={{ filemtime(public_path('css/graphite-catalog-v2.css')) }}">
@endpush
@section('title', __('ui.prices_page.title'))
@section('content')
@php($money = fn ($value) => number_format((float) $value, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix')))
@php($currentUser = auth()->user())
<x-v2.page class="graphite-catalog graphite-prices graphite-list-page" :title="__('ui.prices_page.title')">

@if($currentUser?->canDo('prices', 'create'))
<x-v2.panel as="form" class="price-create-panel" method="POST" action="{{ route('prices.store') }}" id="price-create-form">
    @csrf
    <div class="price-create-grid">
    <x-v2.field :label="__('ui.prices_page.product')" for="price-product">
        <div class="combo-search price-product-combo">
            <input type="search" class="combo-filter" placeholder="{{ __('ui.documents.type_product_search') }}" autocomplete="off">
            <select id="price-product" name="product_id" required data-required-message="{{ __('ui.prices_page.product_required') }}" @error('product_id') aria-invalid="true" aria-describedby="price-product-error" @enderror>
                <option value="">{{ __('ui.prices_page.choose_product') }}</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}" @selected((string) old('product_id') === (string) $product->id)>{{ $product->name }} - {{ $product->sku }}</option>
                @endforeach
            </select>
            <div class="combo-suggestions"></div>
        </div>
        @error('product_id')<small class="field-error" id="price-product-error" role="alert">{{ $message }}</small>@enderror
    </x-v2.field>
    <x-v2.field :label="__('ui.prices_page.price_type')" for="price-type">
        <select id="price-type" name="type" required data-required-message="{{ __('ui.prices_page.type_required') }}" @error('type') aria-invalid="true" aria-describedby="price-type-error" @enderror>
            <option value="purchase" @selected(old('type', 'purchase') === 'purchase')>{{ __('ui.prices_page.purchase_price') }}</option>
            <option value="sale" @selected(old('type') === 'sale')>{{ __('ui.prices_page.sale_price') }}</option>
        </select>
        @error('type')<small class="field-error" id="price-type-error" role="alert">{{ $message }}</small>@enderror
    </x-v2.field>
    <x-v2.field :label="__('ui.prices_page.price')" for="price-value">
        <input id="price-value" type="number" name="price" value="{{ old('price') }}" min="0" max="999999999999" step="1" required data-required-message="{{ __('ui.prices_page.price_required') }}" data-invalid-message="{{ __('ui.prices_page.price_invalid') }}" @error('price') aria-invalid="true" aria-describedby="price-value-error" @enderror>
        @error('price')<small class="field-error" id="price-value-error" role="alert">{{ $message }}</small>@enderror
    </x-v2.field>
    <x-v2.field :label="__('ui.prices_page.effective_at')" for="price-effective-at">
        <input id="price-effective-at" type="datetime-local" name="effective_at" value="{{ old('effective_at', now()->format('Y-m-d\TH:i')) }}" required data-required-message="{{ __('ui.prices_page.effective_at_required') }}" data-invalid-message="{{ __('ui.prices_page.effective_at_invalid') }}" @error('effective_at') aria-invalid="true" aria-describedby="price-effective-at-error" @enderror>
        @error('effective_at')<small class="field-error" id="price-effective-at-error" role="alert">{{ $message }}</small>@enderror
    </x-v2.field>
    <x-v2.action-group class="price-create-actions" align="start"><button class="primary">{{ __('ui.prices_page.add_price') }}</button></x-v2.action-group>
    </div>
</x-v2.panel>
@endif

<x-v2.filter-bar class="price-filter-bar" method="GET">
    <x-v2.field :label="__('ui.prices_page.search')" for="price-search"><input id="price-search" name="q" value="{{ request('q') }}" list="price-search-suggestions" placeholder="{{ __('ui.prices_page.search_placeholder') }}"></x-v2.field>
    <datalist id="price-search-suggestions">@foreach($suggestions as $item)<option value="{{ $item->name }}">{{ $item->sku }}</option><option value="{{ $item->sku }}">{{ $item->name }}</option>@endforeach</datalist>
    <x-v2.field :label="__('ui.prices_page.product')" for="price-filter-product"><select id="price-filter-product" name="product_id"><option value="">{{ __('ui.common.all') }}</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected(request('product_id')==$product->id)>{{ $product->name }}</option>@endforeach</select></x-v2.field>
    <x-v2.field :label="__('ui.prices_page.price_type')" for="price-filter-type"><select id="price-filter-type" name="type"><option value="">{{ __('ui.common.all') }}</option><option value="purchase" @selected(request('type')==='purchase')>{{ __('ui.prices_page.purchase_price') }}</option><option value="sale" @selected(request('type')==='sale')>{{ __('ui.prices_page.sale_price') }}</option></select></x-v2.field>
    <x-slot:actions><button class="primary">{{ __('ui.actions.filter') }}</button><a class="button" href="{{ route('prices.index') }}">{{ __('ui.actions.clear_filter') }}</a></x-slot:actions>
</x-v2.filter-bar>

<x-v2.panel class="responsive-card-table price-results-panel">
    <div class="list-tools">@include('partials.per-page')</div>
    <div class="price-desktop-table v2-table-frame"><table>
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
    </table></div>
    <div class="price-mobile-list">
        @forelse($prices as $price)
            <article class="price-mobile-card">
                <div class="price-mobile-head v2-mobile-row">
                    <div class="v2-mobile-row__identity">
                        <strong>{{ $price->product?->name ?: __('ui.common.not_available') }}</strong>
                        <small>{{ $price->product?->sku ?: '-' }}</small>
                    </div>
                    <span class="price-type-badge">{{ $price->type === 'purchase' ? __('ui.prices_page.purchase_price') : __('ui.prices_page.sale_price') }}</span>
                    @if($currentUser?->canDo('prices', 'delete'))
                        <div class="v2-mobile-row__actions">
                            <form method="POST" action="{{ route('prices.destroy', $price) }}" onsubmit="return confirm(@js(__('ui.prices_page.delete_confirm')))">
                                @csrf @method('DELETE')
                                <button type="submit" class="danger-button price-mobile-delete" aria-label="{{ __('ui.actions.delete') }} {{ $price->product?->name }}" title="{{ __('ui.actions.delete') }}"><span aria-hidden="true">&#128465;</span></button>
                            </form>
                        </div>
                    @endif
                </div>
                <dl>
                    <div><dt>{{ __('ui.prices_page.price') }}</dt><dd><strong>{{ $money($price->price) }}</strong></dd></div>
                    <div><dt>{{ __('ui.prices_page.effective_time') }}</dt><dd>{{ $price->effective_at->format('d/m/Y H:i') }}</dd></div>
                </dl>
            </article>
        @empty
            <p class="price-empty-state">{{ __('ui.common.no_data') }}</p>
        @endforelse
    </div>
    {{ $prices->links() }}
</x-v2.panel>
<script>
(() => {
    const noSuggestionText = @js(__('ui.documents.no_suggestion'));
    const escapeHtml = value => String(value ?? '').replace(/[&<>"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[char]));
    const createForm = document.getElementById('price-create-form');

    if (createForm) {
        const validationFields = createForm.querySelectorAll('[data-required-message]');
        const localizeValidity = field => {
            field.setCustomValidity('');
            if (field.validity.valueMissing) {
                field.setCustomValidity(field.dataset.requiredMessage || '');
            } else if (!field.validity.valid) {
                field.setCustomValidity(field.dataset.invalidMessage || field.dataset.requiredMessage || '');
            }
        };

        createForm.addEventListener('invalid', event => {
            if (event.target.matches('[data-required-message]')) localizeValidity(event.target);
        }, true);
        validationFields.forEach(field => {
            field.addEventListener('input', () => field.setCustomValidity(''));
            field.addEventListener('change', () => field.setCustomValidity(''));
        });
    }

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
</x-v2.page>
@endsection
