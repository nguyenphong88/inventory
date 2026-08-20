@extends('layouts.app')
@section('title', $product->exists ? __('ui.products.form.edit_title') : __('ui.products.form.create_title'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">
@endpush
@section('content')
@php
    $selectedCategoryId = (string) old('product_category_id', $product->product_category_id);
    $selectedUnitId = (string) old('unit_id', $product->unit_id);
    $selectedCategory = $categories->firstWhere('id', (int) $selectedCategoryId);
    $selectedUnit = $units->firstWhere('id', (int) $selectedUnitId);
    $autocompleteOptions = [
        'category' => $categories->map(fn ($category) => ['id' => (int) $category->id, 'label' => (string) $category->tree_label])->values(),
        'unit' => $units->map(fn ($unit) => ['id' => (int) $unit->id, 'label' => __('ui.products.form.unit_serial_factor', ['name' => $unit->name, 'factor' => $unit->serial_factor]), 'serial_factor' => (int) $unit->serial_factor])->values(),
    ];
@endphp
<x-v2.page :title="$product->exists ? __('ui.products.form.edit_title') : __('ui.products.form.create_title')">
    <x-slot:actions>
        <a class="button" href="{{ route('products.index') }}">{{ __('ui.common.back') }}</a>
    </x-slot:actions>

    @if($product->exists && $assignedSerialCount > 0)
        <div class="alert success">
            <strong>{{ __('ui.products.form.assigned_serials', ['count' => $assignedSerialCount]) }}</strong>
            {{ __('ui.products.form.available_serials_notice', ['count' => $availableSerialCount]) }}
        </div>
    @endif

<x-v2.panel as="form" class="v2-form" method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}">
    @csrf
    @if($product->exists)@method('PUT')@endif
    <div class="form-grid">
    <label>{{ __('ui.products.fields.name') }}<input name="name" value="{{ old('name', $product->name) }}" required></label>
    <label>{{ __('ui.products.fields.sku') }}<input name="sku" value="{{ old('sku', $product->sku) }}" placeholder="{{ __('ui.products.form.auto_sku_placeholder') }}"></label>
    <div class="product-prerequisite-field">
        <label for="product-category-id">{{ __('ui.products.fields.category') }}</label>
        <div class="product-prerequisite-control product-autocomplete" data-product-autocomplete="category">
        <input id="product-category-id" type="text" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="product-category-options" autocomplete="off" placeholder="{{ __('ui.products.form.choose_category') }}" value="{{ $selectedCategory?->tree_label }}" required>
        <input type="hidden" name="product_category_id" value="{{ $selectedCategoryId }}">
        <ul id="product-category-options" role="listbox" hidden></ul>
        @if($canQuickCreateCategory)
            <button type="button" class="button" data-quick-prerequisite-trigger="category" aria-haspopup="dialog">{{ __('ui.products.form.create_category') }}</button>
        @endif
        </div>
        @if($categories->isEmpty())<small class="muted">{{ $canQuickCreateCategory ? __('ui.products.form.category_missing') : __('ui.products.form.category_permission_required') }}</small>@endif
        @error('product_category_id')<small class="error">{{ $message }}</small>@enderror
    </div>
    <div class="product-prerequisite-field">
        <label for="unit-id">{{ __('ui.products.fields.unit') }}</label>
        <div class="product-prerequisite-control product-autocomplete" data-product-autocomplete="unit">
        <input id="unit-id" type="text" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="unit-options" autocomplete="off" placeholder="{{ __('ui.products.form.choose_unit') }}" value="{{ $selectedUnit ? __('ui.products.form.unit_serial_factor', ['name' => $selectedUnit->name, 'factor' => $selectedUnit->serial_factor]) : '' }}" required>
        <input type="hidden" name="unit_id" value="{{ $selectedUnitId }}">
        <ul id="unit-options" role="listbox" hidden></ul>
        @if($canQuickCreateUnit)
            <button type="button" class="button" data-quick-prerequisite-trigger="unit" aria-haspopup="dialog">{{ __('ui.products.form.create_unit') }}</button>
        @endif
        </div>
        @if($units->isEmpty())<small class="muted">{{ $canQuickCreateUnit ? __('ui.products.form.unit_missing') : __('ui.products.form.unit_permission_required') }}</small>@endif
        @error('unit_id')<small class="error">{{ $message }}</small>@enderror
    </div>
    <label class="full">{{ __('ui.products.fields.description') }}<textarea name="description" rows="4">{{ old('description', $product->description) }}</textarea></label>
    <div class="full" style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
        <x-product-thumbnail :product="$product" :size="88" loading="eager" />
        <label style="flex:1;min-width:min(100%,280px)">{{ __('product_images.field') }}
            <input type="file" name="image" accept="image/png,image/jpeg,image/webp">
            <small>{{ __('product_images.optional_help') }}</small>
        </label>
        @if($product->image_path)
            <label style="display:flex;align-items:center;gap:8px;flex-basis:100%">
                <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                <span>{{ __('product_images.remove') }}</span>
            </label>
        @endif
    </div>
    <div class="full alert info">
        {!! __('ui.products.form.opening_stock_notice') !!}
    </div>
    </div>
    <x-v2.action-group>
        <a class="button" href="{{ route('products.index') }}">{{ __('ui.common.cancel') }}</a>
        <button class="primary">{{ __('ui.products.form.save') }}</button>
    </x-v2.action-group>
</x-v2.panel>
<div class="product-prerequisite-modal" data-quick-prerequisite-modal hidden aria-hidden="true">
    <section class="product-prerequisite-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="quick-prerequisite-title" tabindex="-1">
        <div class="product-prerequisite-modal__header">
            <h2 id="quick-prerequisite-title"></h2>
            <button type="button" class="button" data-quick-prerequisite-close aria-label="{{ __('ui.common.close') }}">×</button>
        </div>
        <p data-quick-prerequisite-help></p>
        <form data-quick-prerequisite-form>
            <div class="product-prerequisite-modal__fields">
                <label>{{ __('ui.products.form.quick_name') }}<input name="name" maxlength="255" required></label>
                <label data-quick-prerequisite-factor hidden>{{ __('ui.master_data.units_extra_label') }}<input type="number" name="serial_factor" value="1" min="1" max="1000" step="1"></label>
                <p class="product-prerequisite-status" aria-live="polite"></p>
                <x-v2.action-group>
                    <button type="button" class="button" data-quick-prerequisite-close>{{ __('ui.common.cancel') }}</button>
                    <button type="submit" class="primary" data-quick-prerequisite-submit>{{ __('ui.products.form.quick_create_confirm') }}</button>
                </x-v2.action-group>
            </div>
        </form>
    </section>
</div>
</x-v2.page>
@endsection

@php
    $quickPrerequisiteCopy = [
        'category' => ['title' => __('ui.products.form.create_category'), 'help' => __('ui.products.form.category_modal_help'), 'url' => route('master.store', 'categories')],
        'unit' => ['title' => __('ui.products.form.create_unit'), 'help' => __('ui.products.form.unit_modal_help'), 'url' => route('master.store', 'units')],
        'failed' => __('ui.products.form.quick_create_failed'),
        'success' => __('ui.products.form.quick_create_success'),
        'unitTemplate' => __('ui.products.form.unit_serial_factor'),
        'chooseOption' => __('ui.products.form.autocomplete_choose_option'),
        'noResults' => __('ui.products.form.autocomplete_no_results'),
    ];
    $quickPrerequisiteCopy['options'] = $autocompleteOptions;
@endphp
@push('scripts')
<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const modal = document.querySelector('[data-quick-prerequisite-modal]');
    if (!modal) return;
    const dialog = modal.querySelector('[role="dialog"]');
    const form = modal.querySelector('[data-quick-prerequisite-form]');
    const name = form.elements.name;
    const factor = modal.querySelector('[data-quick-prerequisite-factor]');
    const factorInput = form.elements.serial_factor;
    const status = form.querySelector('.product-prerequisite-status');
    const title = modal.querySelector('#quick-prerequisite-title');
    const help = modal.querySelector('[data-quick-prerequisite-help]');
    const copy = @json($quickPrerequisiteCopy);
    const autocompletes = {};
    const normalize = value => String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    document.querySelectorAll('[data-product-autocomplete]').forEach(root => {
        const kind = root.dataset.productAutocomplete;
        const input = root.querySelector('[role="combobox"]');
        const hidden = root.querySelector('input[type="hidden"]');
        const list = root.querySelector('[role="listbox"]');
        let options = [...(copy.options[kind] || [])];
        let matches = [];
        let active = -1;
        const closeList = () => {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
        };
        const validity = () => input.setCustomValidity(hidden.value ? '' : copy.chooseOption);
        const choose = option => {
            hidden.value = String(option.id);
            input.value = option.label;
            validity();
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
            closeList();
        };
        const render = () => {
            const needle = normalize(input.value);
            matches = options.filter(option => normalize(option.label).includes(needle));
            list.replaceChildren();
            if (!matches.length) {
                const empty = document.createElement('li');
                empty.setAttribute('role', 'option');
                empty.setAttribute('aria-disabled', 'true');
                empty.textContent = copy.noResults;
                list.append(empty);
            } else {
                matches.forEach((option, index) => {
                    const item = document.createElement('li');
                    item.id = `${kind}-option-${option.id}`;
                    item.setAttribute('role', 'option');
                    item.setAttribute('aria-selected', String(index === active));
                    item.textContent = option.label;
                    item.addEventListener('mousedown', event => { event.preventDefault(); choose(option); input.focus(); });
                    list.append(item);
                });
            }
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        };
        const move = direction => {
            if (!matches.length) return;
            active = (active + direction + matches.length) % matches.length;
            render();
            input.setAttribute('aria-activedescendant', `${kind}-option-${matches[active].id}`);
        };
        input.addEventListener('focus', () => { render(); validity(); });
        input.addEventListener('input', () => { hidden.value = ''; validity(); active = -1; render(); });
        input.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown') { event.preventDefault(); move(1); }
            else if (event.key === 'ArrowUp') { event.preventDefault(); move(-1); }
            else if (event.key === 'Enter' && active >= 0) { event.preventDefault(); choose(matches[active]); }
            else if (event.key === 'Escape') { event.preventDefault(); closeList(); }
        });
        input.addEventListener('blur', () => window.setTimeout(closeList, 120));
        validity();
        autocompletes[kind] = {
            add(data) {
                const option = { id: Number(data.id), label: kind === 'unit' ? copy.unitTemplate.replace(':name', data.name).replace(':factor', data.serial_factor) : data.name, serial_factor: data.serial_factor };
                options = [...options.filter(item => Number(item.id) !== option.id), option];
                choose(option);
            },
            focus: () => input.focus(),
        };
    });
    let current = null;
    let returnFocus = null;
    const close = () => {
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        form.reset();
        factorInput.value = '1';
        status.textContent = '';
        returnFocus?.focus();
    };
    document.querySelectorAll('[data-quick-prerequisite-trigger]').forEach(trigger => trigger.addEventListener('click', () => {
        current = trigger.dataset.quickPrerequisiteTrigger;
        returnFocus = trigger;
        title.textContent = copy[current].title;
        help.textContent = copy[current].help;
        factor.hidden = current !== 'unit';
        factorInput.required = current === 'unit';
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        name.focus();
    }));
    modal.querySelectorAll('[data-quick-prerequisite-close]').forEach(button => button.addEventListener('click', close));
    modal.addEventListener('click', event => { if (event.target === modal) close(); });
    dialog.addEventListener('keydown', event => { if (event.key === 'Escape') { event.preventDefault(); close(); } });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!current || !form.checkValidity()) {
            form.reportValidity();
            return;
        }
        const submit = modal.querySelector('[data-quick-prerequisite-submit]');
            status.textContent = '';
            submit.disabled = true;
            try {
                const response = await fetch(copy[current].url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: new FormData(form),
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(Object.values(data.errors || {})[0]?.[0] || data.message || copy.failed);
                const autocomplete = autocompletes[current];
                if (!autocomplete) throw new Error(copy.failed);
                autocomplete.add(data);
                status.textContent = copy.success;
                close();
                autocomplete.focus();
            } catch (error) {
                status.textContent = error.message;
            } finally {
                submit.disabled = false;
            }
    });
})();
</script>
@endpush
