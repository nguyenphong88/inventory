@extends('layouts.app')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-catalog-v2.css') }}?v={{ filemtime(public_path('css/graphite-catalog-v2.css')) }}">
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">
@endpush
@section('title', __('ui.products.index.title'))
@section('content')
@php($currentUser = auth()->user())
<x-v2.page class="graphite-catalog graphite-products" :title="__('ui.products.index.title')">
<x-slot:actions>
    <x-v2.action-group class="product-header-actions">
        @if($currentUser?->canDo('products', 'import'))<a class="button product-import" href="{{ route('products.import') }}">{{ __('ui.products.index.import') }}</a>@endif
        @if($currentUser?->canDo('products', 'opening_stock') || $currentUser?->canDo('products', 'create'))<a class="button" href="{{ route('products.opening-stock') }}">{{ __('ui.products.index.opening_stock') }}</a>@endif
        @if($currentUser?->canDo('products', 'create'))<button type="button" class="button primary" id="open-product-create">{{ __('ui.products.index.create') }}</button>@endif
    </x-v2.action-group>
</x-slot:actions>

<x-v2.panel class="product-browser v2-table-panel">
    <div class="product-toolbar-v2">
    <form class="product-search v2-filter-bar" method="GET">
        @foreach(request()->except(['q', 'page']) as $key => $value)
            @if(! is_array($value) && $value !== null && $value !== '')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
        @endforeach
        <div class="v2-filter-bar__fields">
            <label class="sr-only" for="product-search-input">{{ __('ui.products.index.search_label') }}</label>
            <div class="product-search-input">
                <input id="product-search-input" name="q" value="{{ request('q') }}" list="product-suggestions" placeholder="{{ __('ui.products.index.search_placeholder') }}" autocomplete="off">
                <button class="product-search-button" aria-label="{{ __('ui.common.search') }}" title="{{ __('ui.common.search') }}">&#8981;</button>
            </div>
            <datalist id="product-suggestions">@foreach($suggestions as $item)<option value="{{ $item->name }}">{{ $item->sku }}</option><option value="{{ $item->sku }}">{{ $item->name }}</option>@endforeach</datalist>
        </div>
        @if(request('q'))<div class="v2-filter-bar__actions"><a class="button product-reset" href="{{ route('products.index', request()->except(['q', 'page'])) }}">{{ __('ui.common.reload') }}</a></div>@endif
    </form>
    <div class="product-toolbar-actions"><div class="list-tools v2-list-tools">@include('partials.per-page')</div><div class="product-layout-switch" role="group" aria-label="{{ __('ui.screen_copy.product_display_mode') }}"><button type="button" class="is-active" data-product-view="gallery" aria-pressed="true">▦</button><button type="button" data-product-view="table" aria-pressed="false">☷</button></div></div>
    </div>
    <div class="product-category-chips" aria-label="{{ __('ui.screen_copy.product_categories') }}">
        <a href="{{ route('products.index', request()->except(['category', 'page'])) }}" @class(['is-active' => ! request()->filled('category')]) aria-current="{{ request()->filled('category') ? 'false' : 'page' }}">{{ __('ui.common.all') }}</a>
        @foreach($categories->take(6) as $categoryId => $categoryName)
            <a href="{{ route('products.index', array_merge(request()->except(['category', 'page']), ['category' => $categoryId])) }}" @class(['is-active' => (int) request('category') === (int) $categoryId]) aria-current="{{ (int) request('category') === (int) $categoryId ? 'page' : 'false' }}">{{ $categoryName }}</a>
        @endforeach
    </div>

    <section class="product-showcase" aria-label="{{ __('ui.screen_copy.featured_products') }}">
        @forelse($products->getCollection()->take(5) as $product)
            <article class="product-showcase-card">
                <div class="product-showcase-image"><x-product-thumbnail :product="$product" :size="156" /></div>
                <div class="product-showcase-body">
                    <div class="product-showcase-heading"><strong title="{{ $product->name }}">{{ $product->name }}</strong><span>{{ $product->category?->display_name ?: __('ui.products.index.not_assigned') }}</span></div>
                    <small>{{ $product->sku }}</small>
                    <dl><div><dt>{{ __('ui.products.index.stock') }}</dt><dd>{{ $product->stock_quantity }}</dd></div><div><dt>{{ __('ui.products.index.available_serials') }}</dt><dd>{{ $product->available_serial_count }}</dd></div></dl>
                    @if($currentUser?->canDo('products', 'edit'))<div class="product-showcase-actions"><a class="button" href="{{ route('products.edit', $product) }}">{{ __('ui.common.detail') }}</a></div>@endif
                </div>
            </article>
        @empty
            <p class="product-empty">{{ __('ui.products.index.empty') }}</p>
        @endforelse
    </section>

    <div class="product-desktop-table v2-table-frame">
        <table>
            <thead><tr><th>{{ __('ui.products.fields.name') }}</th><th>{{ __('ui.products.fields.sku') }}</th><th>{{ __('ui.products.index.category_column') }}</th><th>{{ __('ui.products.fields.unit') }}</th><th>{{ __('ui.products.index.stock') }}</th><th>{{ __('ui.products.index.available_serials') }}</th><th>{{ __('ui.common.actions') }}</th></tr></thead>
            <tbody>
            @forelse($products as $product)
                <tr>
                    <td class="product-name-cell"><div class="product-name-with-image"><x-product-thumbnail :product="$product" :size="44" /><span class="text-clamp" title="{{ $product->name }}">{{ $product->name }}</span></div></td>
                    <td>{{ $product->sku }}</td>
                    <td>@include('partials.category-breadcrumb', ['category' => $product->category])</td>
                    <td>{{ $product->unit?->name ?: __('ui.products.index.not_assigned') }}</td>
                    <td>{{ $product->stock_quantity }}</td>
                    <td>{{ $product->available_serial_count }}</td>
                    <td class="product-actions-cell">
                        <div class="product-action-buttons v2-table-actions">
                        @if($currentUser?->canDo('products', 'edit'))<a class="button" href="{{ route('products.edit', $product) }}">{{ __('ui.common.edit') }}</a>@endif
                        @if($currentUser?->canDo('products', 'delete'))
                            <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm(@js(__('ui.products.index.delete_confirm')))">@csrf @method('DELETE')<button type="submit" class="danger-button">{{ __('ui.common.delete') }}</button></form>
                        @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">{{ __('ui.products.index.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="product-mobile-list">
        @forelse($products as $product)
            <article class="product-mobile-item">
                <div class="product-mobile-summary v2-mobile-row">
                    <button type="button" class="product-expand" aria-expanded="false" aria-controls="product-detail-{{ $product->id }}" title="{{ __('ui.common.detail') }}">&#9656;</button>
                    <x-product-thumbnail :product="$product" :size="42" />
                    @if($currentUser?->canDo('products', 'edit'))
                        <a class="product-mobile-name text-clamp v2-mobile-row__identity" href="{{ route('products.edit', $product) }}" title="{{ $product->name }}">{{ $product->name }}</a>
                    @else
                        <span class="product-mobile-name text-clamp v2-mobile-row__identity" title="{{ $product->name }}">{{ $product->name }}</span>
                    @endif
                    <div class="product-mobile-actions v2-mobile-row__actions">
                        @if($currentUser?->canDo('products', 'edit'))<a class="product-icon-button edit" href="{{ route('products.edit', $product) }}" aria-label="{{ __('ui.products.index.edit_aria', ['name' => $product->name]) }}" title="{{ __('ui.common.edit') }}">&#9998;</a>@endif
                        @if($currentUser?->canDo('products', 'delete'))<form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm(@js(__('ui.products.index.delete_confirm')))">@csrf @method('DELETE')<button type="submit" class="product-icon-button delete" aria-label="{{ __('ui.products.index.delete_aria', ['name' => $product->name]) }}" title="{{ __('ui.common.delete') }}">&#128465;</button></form>@endif
                    </div>
                </div>
                <dl class="product-mobile-detail" id="product-detail-{{ $product->id }}" hidden>
                    <div><dt>{{ __('ui.products.fields.category') }}</dt><dd>@include('partials.category-breadcrumb', ['category' => $product->category])</dd></div>
                    <div><dt>{{ __('ui.products.index.sku_code') }}</dt><dd>{{ $product->sku }}</dd></div>
                    <div><dt>{{ __('ui.products.fields.unit') }}</dt><dd>{{ $product->unit?->name ?: __('ui.products.index.not_assigned') }}</dd></div>
                    <div><dt>{{ __('ui.products.index.stock_quantity') }}</dt><dd>{{ $product->stock_quantity }}</dd></div>
                    <div><dt>{{ __('ui.products.index.available_serials') }}</dt><dd>{{ $product->available_serial_count }}</dd></div>
                </dl>
            </article>
        @empty
            <p class="product-empty">{{ __('ui.products.index.empty') }}</p>
        @endforelse
    </div>

    <div class="product-pagination">{{ $products->links() }}</div>
</x-v2.panel>

@if($currentUser?->canDo('products', 'create'))
<dialog id="product-create-dialog" class="app-dialog">
    <div class="dialog-header">
        <h2>{{ __('ui.products.form.create_title') }}</h2>
        <button type="button" id="close-product-create" aria-label="{{ __('ui.common.close') }}">&times;</button>
    </div>
    <form id="product-create-form" class="dialog-body form-grid">
        <label>{{ __('ui.products.fields.name') }}
            <input name="name" required maxlength="255" autocomplete="off">
        </label>
        <label>{{ __('ui.products.fields.sku') }}
            <input name="sku" maxlength="120" placeholder="{{ __('ui.products.form.auto_sku_placeholder') }}">
        </label>
        <label>{{ __('ui.products.fields.category') }}
            <select name="product_category_id" required>
                <option value="">{{ __('ui.products.form.choose_category') }}</option>
                @foreach($categories as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('ui.products.fields.unit') }}
            <select name="unit_id" required>
                <option value="">{{ __('ui.products.form.choose_unit') }}</option>
                @foreach($units as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <label class="full">{{ __('product_images.field') }}
            <input type="file" name="image" accept="image/png,image/jpeg,image/webp">
            <small>{{ __('product_images.optional_help') }}</small>
        </label>
        <div id="product-create-errors" class="full field-error"></div>
        <div class="full actions">
            <button type="button" id="cancel-product-create">{{ __('ui.common.cancel') }}</button>
            <button type="submit" class="primary">{{ __('ui.products.form.save') }}</button>
        </div>
    </form>
</dialog>
@endif
</x-v2.page>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.product-expand').forEach(button => button.addEventListener('click', () => {
    const detail = document.getElementById(button.getAttribute('aria-controls'));
    const open = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!open));
    button.textContent = open ? '▸' : '▾';
    detail.hidden = open;
}));

document.querySelectorAll('[data-product-view]').forEach(button => button.addEventListener('click', () => {
    const browser = button.closest('.product-browser');
    const view = button.dataset.productView;
    browser.dataset.productView = view;
    browser.querySelectorAll('[data-product-view]').forEach(item => {
        const active = item === button;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', String(active));
    });
}));

(() => {
    const dialog = document.getElementById('product-create-dialog');
    if (!dialog) return;
    const form = document.getElementById('product-create-form');
    const errors = document.getElementById('product-create-errors');
    const openButton = document.getElementById('open-product-create');
    const close = () => {
        dialog.close();
        form.reset();
        errors.textContent = '';
    };

    openButton?.addEventListener('click', () => dialog.showModal());
    document.getElementById('close-product-create')?.addEventListener('click', close);
    document.getElementById('cancel-product-create')?.addEventListener('click', close);

    form?.addEventListener('submit', async event => {
        event.preventDefault();
        errors.textContent = '';
        const submit = form.querySelector('button[type="submit"]');
        submit.disabled = true;
        try {
            const response = await fetch(@json(route('products.quick')), {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json'},
                body: new FormData(form)
            });
            const data = await response.json();
            if (!response.ok) {
                errors.textContent = Object.values(data.errors || {}).flat().join(' ') || @json(__('ui.products.index.quick_save_failed'));
                return;
            }
            window.location.href = @json(route('products.index')) + '?q=' + encodeURIComponent(data.sku || data.name || '');
        } catch (error) {
            errors.textContent = @json(__('ui.products.index.server_connect_failed'));
        } finally {
            submit.disabled = false;
        }
    });
})();
</script>
@endpush
