@extends('layouts.app')
@section('title', __('ui.warranty_intake.title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
@php
    $steps = [
        __('ui.warranty_intake.step_product'),
        __('ui.warranty_intake.step_customer'),
        __('ui.warranty_intake.step_condition'),
    ];
    if (config('inventory.shipping_enabled')) {
        $steps[] = __('ui.warranty_intake.step_shipping');
    }
    $steps[] = __('ui.warranty_intake.step_documents');
    $canQuickCreateProducts = auth()->user()?->canDo('warranty_cases', 'create') ?? false;
    $canCreatePartners = auth()->user()?->canDo('partners', 'create') ?? false;
    $oldWarrantyItems = old('items', [['serial_text'=>'','product_category_id'=>'','product_id'=>'','eligibility'=>'eligible','symptoms'=>'','physical_condition'=>'','accessories'=>'']]);
@endphp
<div class="graphite-module graphite-operations-v2 graphite-warranty graphite-warranty-intake">
<div class="topbar">
    <h1>{{ __('ui.warranty_intake.heading') }}</h1>
    <a class="button" href="{{ route('warranty-cases.index') }}">{{ __('ui.actions.back') }}</a>
</div>

<form class="document-shell warranty-wizard-frame" data-assistant-target="warranty.intake.details" method="POST" enctype="multipart/form-data" action="{{ route('warranty-cases.store') }}" id="warranty-intake" novalidate>
    @csrf
    <input type="hidden" name="_serial_reservation_token" id="warranty-serial-reservation-token">

    <nav class="warranty-step-nav" aria-label="{{ __('ui.warranty_intake.steps_label') }}">
        @foreach($steps as $index => $step)
            <button type="button" data-step-target="{{ $index }}"><span class="warranty-step-index">{{ $index + 1 }}</span><span class="warranty-step-label">{{ $step }}</span></button>
        @endforeach
    </nav>

    <div class="warranty-wizard-summary" aria-live="polite">
        <span class="operations-kicker">Quy tr&#236;nh ti&#7871;p nh&#7853;n</span>
        <strong>Ho&#224;n thi&#7879;n t&#7915;ng b&#432;&#7899;c, d&#7919; li&#7879;u s&#7869; &#273;&#432;&#7907;c gi&#7919; nguy&#234;n khi chuy&#7875;n tab.</strong>
    </div>
    <div id="warranty-wizard-validation" class="alert error" role="alert" aria-live="assertive" tabindex="-1" hidden></div>

    <section class="form-section warranty-step-panel" data-warranty-step>
        <div class="section-heading" data-assistant-target="warranty.intake.item"><h2>1. {{ __('ui.warranty_intake.product_section') }}</h2><button type="button" id="add-warranty-item">+ {{ __('ui.warranty_intake.add_product') }}</button></div>
        <p class="muted">{{ __('ui.warranty_intake.item_unique_notice') }}</p>
        <div id="warranty-item-list"></div>
    </section>

    <template id="warranty-item-template">
        <article class="document-row warranty-item-row">
            <div class="full-row warranty-item-title-wrap">
                <x-product-thumbnail :product="null" :size="48" data-item-thumbnail />
                <strong class="warranty-item-title"></strong>
            </div>
            <label class="third">{{ __('ui.warranty_intake.product_category') }}<select data-item-name="product_category_id" required><option value="">{{ __('ui.warranty_intake.select_product_category') }}</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->tree_label ?? $category->name }}</option>@endforeach</select></label>
            <label class="third">{{ __('ui.warranty_intake.store_or_manufacturer_serial') }}<div class="input-action"><input data-assistant-target="warranty.intake.serial" data-item-name="serial_text" placeholder="{{ __('ui.warranty_intake.serial_autogenerate_placeholder') }}"><button type="button" data-lookup>{{ __('ui.actions.check') }}</button></div></label>
            <label class="third">{{ __('ui.warranty_intake.product') }}<select data-item-name="product_id"><option value="">{{ __('ui.warranty_intake.select_external_serial_product') }}</option>@foreach($products as $product)<option value="{{ $product->id }}" data-category="{{ $product->product_category_id }}" data-image-url="{{ asset($product->image_path ?: config('inventory.store_logo', 'images/store-logo.png')) }}" data-image-fallback="{{ $product->image_path ? 0 : 1 }}">{{ $product->name }} · {{ $product->sku }}</option>@endforeach</select></label>
            <label class="third">{{ __('ui.warranty_intake.initial_assessment') }}<select data-item-name="eligibility" required><option value="eligible">{{ __('ui.warranty_intake.eligible') }}</option><option value="pending_inspection">{{ __('ui.warranty_intake.pending_inspection') }}</option><option value="expired">{{ __('ui.warranty_intake.expired') }}</option><option value="not_sold_here">{{ __('ui.warranty_intake.not_sold_here') }}</option><option value="user_damage">{{ __('ui.warranty_intake.user_damage') }}</option></select></label>
            <div class="full-row warranty-eligibility" data-result>{{ __('ui.warranty_intake.serial_lookup_hint') }}</div>
            <div class="full-row row-footer">
                @if($canQuickCreateProducts)
                    <button type="button" class="button" data-open-quick-product hidden>+ {{ __('ui.warranty_intake.quick_external_product') }}</button>
                @endif
                <button type="button" class="danger-button" data-remove>{{ __('ui.warranty_intake.remove_product') }}</button>
            </div>
        </article>
    </template>

    <section class="form-section warranty-step-panel" data-warranty-step>
        <h2>2. {{ __('ui.warranty_intake.customer_section') }}</h2>
        <div class="form-grid">
            <label>
                {{ __('ui.warranty_intake.existing_customer') }}
                <select name="customer_id" id="warranty-customer">
                    <option value="">{{ __('ui.warranty_intake.enter_customer_below') }}</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" data-name="{{ $customer->name }}" data-phone="{{ $customer->phone }}" @selected(old('customer_id') == $customer->id)>
                            {{ $customer->name }} · {{ $customer->phone }}
                        </option>
                    @endforeach
                </select>
            </label>

            @if($canCreatePartners)
                <div class="warranty-quick-customer-action">
                    <span aria-hidden="true">&nbsp;</span>
                    <button type="button" class="primary" id="open-quick-customer">+ {{ __('ui.warranty_intake.quick_customer') }}</button>
                </div>
            @endif

            <label data-assistant-target="warranty.intake.customer">{{ __('ui.warranty_intake.customer_name') }}<input name="customer_name" id="warranty-customer-name" value="{{ old('customer_name') }}" required></label>
            <label>
                {{ __('ui.warranty_intake.customer_phone') }}
                <input name="customer_phone" id="warranty-customer-phone" value="{{ old('customer_phone') }}" inputmode="numeric" minlength="10" maxlength="11" pattern="(0[0-9]{9}|84[0-9]{9})" title="{{ __('ui.validation.phone_10_or_84') }}" required>
            </label>
            <label>{{ __('ui.warranty_intake.received_date') }}<x-date-control name="received_date" id="received-date" value="{{ old('received_date', today()->toDateString()) }}" required /></label>
            <label>
                {{ __('ui.warranty_intake.service_type') }}
                <select name="service_type" id="warranty-service-type">
                    <option value="warranty" @selected(old('service_type') === 'warranty')>{{ __('ui.warranty_show.service_warranty') }}</option>
                    <option value="repair_service" @selected(old('service_type') === 'repair_service')>{{ __('ui.warranty_show.service_repair') }}</option>
                </select>
            </label>
            <label>
                {{ __('ui.warranty_intake.expected_duration') }}
                <select name="expected_return_days" id="expected-days">
                    <option value="">{{ __('ui.warranty_intake.no_due_date') }}</option>
                    @foreach([1,2,3,5,7,10,14,21,30] as $days)
                        <option value="{{ $days }}" @selected((string) old('expected_return_days') === (string) $days)>{{ __('ui.warranty_intake.days', ['days' => $days]) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('ui.warranty_intake.expected_return_date') }}<x-date-control name="expected_return_date" id="expected-date" value="{{ old('expected_return_date') }}" readonly aria-describedby="expected-date-hint" /><small id="expected-date-hint" class="muted" aria-live="polite"></small></label>
            <label>
                {{ __('ui.warranty_intake.assignee') }}
                <select name="assigned_to">
                    <option value="">{{ __('ui.warranty_intake.unassigned') }}</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" @selected(old('assigned_to') == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    </section>

    <section class="form-section warranty-step-panel" data-warranty-step>
        <h2>3. {{ __('ui.warranty_intake.condition_section') }}</h2>
        <div id="warranty-condition-list"></div>
        <label class="service-cost">{{ __('ui.warranty_intake.service_estimate') }}<input class="money-input" name="service_estimate" inputmode="numeric" value="{{ old('service_estimate', 0) }}"></label>
    </section>
    <template id="warranty-condition-template"><article class="document-row warranty-condition-row"><strong class="full-row warranty-condition-title"></strong><label class="full-row">{{ __('ui.warranty_intake.symptoms') }}<textarea data-item-name="symptoms" required></textarea></label><label class="half">{{ __('ui.warranty_intake.physical_condition') }}<textarea data-item-name="physical_condition" placeholder="{{ __('ui.warranty_intake.physical_condition_placeholder') }}"></textarea></label><label class="half">{{ __('ui.warranty_intake.accessories') }}<input data-item-name="accessories" placeholder="{{ __('ui.warranty_intake.accessories_placeholder') }}"></label></article></template>

    @if(config('inventory.shipping_enabled'))
        <section class="form-section warranty-step-panel" data-warranty-step>
            <div class="section-heading">
                <h2>4. {{ __('ui.warranty_intake.shipping_section') }}</h2>
                <button type="button" id="add-shipment">+ {{ __('ui.warranty_intake.add_shipping') }}</button>
            </div>
            <p class="muted">{{ __('ui.warranty_intake.shipping_hint') }}</p>
            <div id="shipment-list"></div>
        </section>

        <template id="shipment-template">
            <section class="document-row shipment-row">
                <label>
                    {{ __('ui.warranty_intake.shipping_stage') }}
                    <select data-ship-name="stage">
                        <option value="incoming">{{ __('ui.warranty_intake.stage_incoming') }}</option>
                        <option value="outgoing">{{ __('ui.warranty_intake.stage_outgoing') }}</option>
                        <option value="provider_out">{{ __('ui.warranty_intake.stage_provider_out') }}</option>
                        <option value="provider_in">{{ __('ui.warranty_intake.stage_provider_in') }}</option>
                    </select>
                </label>
                <label>
                    {{ __('ui.warranty_intake.shipping_method') }}
                    <select data-ship-name="shipping_method_id" class="shipment-method">
                        <option value="">{{ __('ui.warranty_intake.select_shipping_method') }}</option>
                        @foreach($shippingMethods as $method)
                            <option value="{{ $method->id }}" data-name="{{ $method->name }}" data-contact="{{ $method->contact_name }}" data-phone="{{ $method->contact_phone }}" data-staff="{{ $method->requires_staff ? 1 : 0 }}">{{ $method->name }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" data-ship-name="method_name" class="shipment-method-name">
                </label>
                <label class="shipment-staff-field" hidden>
                    {{ __('ui.warranty_intake.delivery_staff') }}
                    <select data-ship-name="staff_id">
                        <option value="">{{ __('ui.warranty_intake.select_staff') }}</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ __('ui.warranty_intake.tracking_code') }}<input data-ship-name="tracking_code"></label>
                <label>{{ __('ui.warranty_intake.contact_name') }}<input data-ship-name="contact_name"></label>
                <label>{{ __('ui.warranty_intake.contact_phone') }}<input data-ship-name="contact_phone"></label>
                <label class="shipment-store-cost">{{ __('ui.warranty_intake.store_cost') }}<input class="money-input shipment-money" data-ship-name="cost" value="0"></label>
                <label>{{ __('ui.warranty_intake.collect_from_customer') }}<input class="money-input shipment-money" data-ship-name="charge_amount" value="0"></label>
                <label>
                    {{ __('ui.warranty_intake.shipping_status') }}
                    <select data-ship-name="status">
                        <option value="pending">{{ __('ui.warranty_intake.shipping_pending') }}</option>
                        <option value="shipping">{{ __('ui.warranty_intake.shipping_in_transit') }}</option>
                        <option value="received">{{ __('ui.warranty_intake.shipping_received') }}</option>
                        <option value="cancelled">{{ __('ui.warranty_intake.shipping_cancelled') }}</option>
                        <option value="lost">{{ __('ui.warranty_intake.shipping_lost') }}</option>
                    </select>
                </label>
                <input type="hidden" data-ship-name="payer" value="customer">
                <label class="check"><input type="checkbox" data-ship-name="show_on_print" value="1" checked> {{ __('ui.warranty_intake.show_on_print') }}</label>
                <label class="full-row">{{ __('ui.warranty_intake.note') }}<input data-ship-name="note"></label>
                <div class="full-row row-footer"><button type="button" class="remove-shipment danger-button">{{ __('ui.warranty_intake.remove_shipping') }}</button></div>
            </section>
        </template>
    @endif

    <div class="warranty-step-panel warranty-step-attachments" data-warranty-step>
        @include('warranty-cases.attachments', ['stage' => 'intake'])
    </div>

    <div class="warranty-step-actions">
        <button type="button" id="warranty-step-back">{{ __('ui.warranty_intake.previous_step') }}</button>
        <div class="warranty-step-actions-primary">
            <a class="button" href="{{ route('warranty-cases.index') }}">{{ __('ui.actions.cancel') }}</a>
            <button type="button" class="primary" id="warranty-step-next">{{ __('ui.warranty_intake.next_step') }}</button>
            <button class="primary" id="warranty-step-submit" hidden>{{ __('ui.warranty_intake.create_case') }}</button>
        </div>
    </div>
</form>

@if($canQuickCreateProducts)
<dialog id="quick-product-dialog">
    <div class="dialog-header"><h2>{{ __('ui.warranty_intake.quick_product_title') }}</h2><button type="button" data-close>×</button></div>
    <form id="quick-product-form" class="dialog-body form-grid" enctype="multipart/form-data">
        <label>{{ __('ui.warranty_intake.product_name') }}<input name="name" required></label>
        <label>
            {{ __('ui.warranty_intake.product_category') }}
            <select name="product_category_id" required>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->tree_label ?? $category->name }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('ui.warranty_intake.sku_optional') }}<input name="sku" maxlength="100" placeholder="{{ __('ui.warranty_intake.sku_autogenerate_placeholder') }}"></label>
        <label>
            {{ __('ui.warranty_intake.unit') }}
            <select name="unit_id" required>
                @foreach($units as $unit)
                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="full">
            {{ __('product_images.field') }}
            <input type="file" name="image" accept="image/png,image/jpeg,image/webp">
            <small>{{ __('product_images.optional_help') }}</small>
        </label>
        <label class="full">{{ __('ui.warranty_intake.description') }}<textarea name="description"></textarea></label>
        <input type="hidden" name="serial_text">
        <input type="hidden" name="eligibility">
        <input type="hidden" name="service_type">
        <div class="full field-error" data-errors></div>
        <div class="full actions">
            <button type="button" data-close>{{ __('ui.actions.cancel') }}</button>
            <button class="primary">{{ __('ui.warranty_intake.create_product') }}</button>
        </div>
    </form>
</dialog>
@endif

@if($canCreatePartners)
<dialog id="quick-customer-dialog">
    <div class="dialog-header"><h2>{{ __('ui.warranty_intake.quick_customer_title') }}</h2><button type="button" data-close>×</button></div>
    <form id="quick-customer-form" class="dialog-body form-grid">
        <input type="hidden" name="role" value="customer">
        <input type="hidden" name="type" value="individual">
        <label>{{ __('ui.warranty_intake.customer_name_short') }}<input name="name" required></label>
        <label>{{ __('ui.warranty_intake.customer_phone') }}<input name="phone" inputmode="numeric" minlength="10" maxlength="11" pattern="(0[0-9]{9}|84[0-9]{9})" title="{{ __('ui.validation.phone_10_or_84') }}" required></label>
        <label class="full">{{ __('ui.warranty_intake.address') }}<textarea name="address" required></textarea></label>
        <div class="full field-error" data-errors></div>
        <div class="full actions">
            <button type="button" data-close>{{ __('ui.actions.cancel') }}</button>
            <button class="primary">{{ __('ui.warranty_intake.create_customer') }}</button>
        </div>
    </form>
</dialog>
@endif
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('warranty-intake');
    const sections = [...form.querySelectorAll(':scope > [data-warranty-step]')];
    const back = document.getElementById('warranty-step-back');
    const next = document.getElementById('warranty-step-next');
    const submit = document.getElementById('warranty-step-submit');
    const validation = document.getElementById('warranty-wizard-validation');
    const serverErrorKeys = @json($errors->keys());
    let current = 0;
    let allowValidatedSubmit = false;

    const render = () => {
        sections.forEach((section, index) => section.hidden = index !== current);
        form.querySelectorAll('[data-step-target]').forEach(button => {
            const active = Number(button.dataset.stepTarget) === current;
            button.classList.toggle('active', active);
            if (active) button.setAttribute('aria-current', 'step');
            else button.removeAttribute('aria-current');
        });
        back.hidden = current === 0;
        next.hidden = current === sections.length - 1;
        submit.hidden = current !== sections.length - 1;
    };

    const firstInvalidBefore = limit => {
        for (let index = 0; index < Math.min(limit, sections.length); index += 1) {
            const field = sections[index].querySelector('input:invalid, select:invalid, textarea:invalid');
            if (field) return { index, field };
        }
        return null;
    };

    const revealInvalid = (invalid, message = 'Vui lòng hoàn thiện trường bắt buộc trước khi tiếp tục.') => {
        current = invalid.index;
        render();
        validation.hidden = false;
        validation.textContent = message;
        if (!invalid.field.isConnected) return;
        invalid.field.setAttribute('aria-describedby', 'warranty-wizard-validation');
        invalid.field.focus({ preventScroll: true });
        invalid.field.scrollIntoView({ block: 'center', behavior: 'smooth' });
        invalid.field.reportValidity();
    };

    const navigateTo = target => {
        const destination = Math.max(0, Math.min(sections.length - 1, target));
        if (destination > current) {
            const invalid = firstInvalidBefore(destination);
            if (invalid) {
                revealInvalid(invalid);
                return;
            }
        }
        current = destination;
        render();
    };

    back.onclick = () => { current = Math.max(0, current - 1); render(); };
    next.onclick = () => navigateTo(current + 1);
    form.querySelectorAll('[data-step-target]').forEach(button => button.onclick = () => {
        navigateTo(Number(button.dataset.stepTarget));
    });
    form.addEventListener('submit', event => {
        if (allowValidatedSubmit) return;
        event.preventDefault();
        const invalid = firstInvalidBefore(sections.length);
        if (invalid) {
            revealInvalid(invalid);
            return;
        }
        allowValidatedSubmit = true;
        form.requestSubmit(submit);
    });
    render();
    const serverInvalid = serverErrorKeys.map(name => {
        const field = form.querySelector(`[name="${CSS.escape(name)}"]`);
        const index = field ? sections.findIndex(section => section.contains(field)) : -1;
        return index >= 0 ? { index, field } : null;
    }).find(Boolean);
    if (serverInvalid) revealInvalid(serverInvalid, 'Vui lòng xem và sửa trường được đánh dấu trước khi tạo hồ sơ.');
})();
</script>
@endpush

@push('scripts')
<script>
(() => {
    if (!document.getElementById('warranty-category')) return;
    const i18n = @json(__('ui.warranty_intake'));
    const productSearchText = {
        placeholder: @json(__('ui.documents.type_product_search')),
        empty: @json(__('ui.documents.no_suggestion')),
    };
    const categoryDescendants = @json($categoryDescendants);
    const category = document.getElementById('warranty-category');
    const serial = document.getElementById('warranty-serial');
    const product = document.getElementById('warranty-product');
    const result = document.getElementById('warranty-serial-result');
    const customer = document.getElementById('warranty-customer');
    const customerName = document.getElementById('warranty-customer-name');
    const customerPhone = document.getElementById('warranty-customer-phone');
    let customerPhoneEdited = customerPhone.value.trim() !== '';
    customerPhone.addEventListener('input', () => { customerPhoneEdited = true; });
    const serviceType = document.getElementById('warranty-service-type');

    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    const enhanceProductSearch = select => {
        const wrapper = document.createElement('div');
        wrapper.className = 'combo-search';
        select.classList.add('combo-native-select');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');
        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        const input = document.createElement('input');
        input.type = 'search';
        input.className = 'combo-filter';
        input.placeholder = productSearchText.placeholder;
        input.autocomplete = 'off';
        wrapper.insertBefore(input, select);
        const suggestions = document.createElement('div');
        suggestions.className = 'combo-suggestions';
        wrapper.appendChild(suggestions);
        const optionText = option => option?.textContent?.trim() || '';
        const close = () => wrapper.dataset.open = '0';
        const render = () => {
            const keyword = input.value.toLowerCase().trim();
            const options = [...select.options]
                .filter(option => option.value && !option.hidden && (!keyword || optionText(option).toLowerCase().includes(keyword)))
                .slice(0, 10);
            suggestions.innerHTML = options.length
                ? options.map(option => `<button type="button" data-value="${escapeHtml(option.value)}">${escapeHtml(optionText(option))}</button>`).join('')
                : `<span>${escapeHtml(productSearchText.empty)}</span>`;
            wrapper.dataset.open = options.length || keyword ? '1' : '0';
        };
        suggestions.addEventListener('click', event => {
            const button = event.target.closest('button[data-value]');
            if (!button) return;
            select.value = button.dataset.value;
            input.value = optionText(select.selectedOptions[0]);
            close();
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
        input.addEventListener('input', () => {
            select.value = '';
            render();
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
        input.addEventListener('focus', render);
        document.addEventListener('click', event => { if (!wrapper.contains(event.target)) close(); });
        select.syncCombo = () => input.value = select.value ? optionText(select.selectedOptions[0]) : '';
        select.syncCombo();
    };

    enhanceProductSearch(product);

    const filterProducts = () => [...product.options].forEach((option, index) => {
        const allowed = categoryDescendants[category.value] || [];
        option.hidden = index > 0 && category.value && !allowed.map(String).includes(String(option.dataset.category));
    });

    category.onchange = () => {
        product.value = '';
        product.syncCombo?.();
        filterProducts();
    };

    customer.onchange = () => {
        const option = customer.selectedOptions[0];
        if (option?.value) {
            customerName.value = option.dataset.name || '';
            if (!customerPhoneEdited) customerPhone.value = option.dataset.phone || '';
        }
    };

    document.getElementById('lookup-warranty-serial').onclick = async () => {
        if (!category.value) {
            result.textContent = i18n.select_category_before_lookup;
            return;
        }
        result.textContent = i18n.checking;
        const params = new URLSearchParams({ serial: serial.value, category_id: category.value });
        if (product.value) {
            params.set('product_id', product.value);
        }

        const response = await fetch(@json(route('warranty-cases.serial')) + '?' + params, { headers: { Accept: 'application/json' } });
        const data = await response.json();

        if (data.ambiguous) {
            result.textContent = i18n.serial_ambiguous;
            return;
        }

        if (data.exists) {
            result.textContent = i18n.serial_conflict;
            return;
        }

        if (!data.found) {
            result.innerHTML = `<strong>${i18n.serial_not_found}</strong> ${i18n.serial_not_found_service_hint}`;
            serviceType.value = 'repair_service';
            document.getElementById('warranty-eligibility').value = 'not_sold_here';
            return;
        }

        product.value = data.product_id;
        product.syncCombo?.();
        document.getElementById('warranty-eligibility').value = data.eligible ? 'eligible' : 'expired';
        document.getElementById('original-customer').textContent = `${data.customer || '-'} · ${data.phone || '-'} · ${i18n.document_prefix} ${data.sale_code}`;
        document.getElementById('original-customer-box').hidden = false;
        result.innerHTML = `<strong>${data.product}</strong> · ${data.category || ''} · ${i18n.sold_at} ${data.sold_at} · ${data.warranty} · ${i18n.expires_at} ${data.expires_at || '-'}<br>${data.open_case ? '<b class="negative">' + i18n.open_case + ' ' + data.open_case + '</b>' : (data.eligible ? '<b class="positive">' + i18n.warranty_valid + '</b>' : '<b class="negative">' + i18n.warranty_expired + '</b>')}`;
    };

    const received = document.getElementById('received-date');
    const days = document.getElementById('expected-days');
    const expected = document.getElementById('expected-date');
    const dateOnlyAfterDays = (value, count) => {
        const [year, month, day] = value.split('-').map(Number);
        const date = new Date(year, month - 1, day + Number(count));
        return [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
    };
    const calculateDate = () => {
        if (!received.value || !days.value) {
            return;
        }
        expected.value = dateOnlyAfterDays(received.value, days.value);
    };
    received.onchange = days.onchange = calculateDate;

    const bindQuick = (dialogId, buttonId, formId, url, onCreated) => {
        const dialog = document.getElementById(dialogId);
        const quickForm = document.getElementById(formId);
        const button = document.getElementById(buttonId);
        if (!dialog || !quickForm || !button) {
            return;
        }
        button.onclick = () => dialog.showModal();
        dialog.querySelectorAll('[data-close]').forEach(button => button.onclick = () => dialog.close());
        quickForm.onsubmit = async event => {
            event.preventDefault();
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': @json(csrf_token()), Accept: 'application/json' },
                body: new FormData(quickForm),
            });
            const data = await response.json();
            if (!response.ok) {
                quickForm.querySelector('[data-errors]').textContent = Object.values(data.errors || {}).flat().join(' ');
                return;
            }
            onCreated(data);
            dialog.close();
            quickForm.reset();
        };
    };

    bindQuick('quick-product-dialog', 'open-quick-product', 'quick-product-form', @json(route('warranty-cases.quick-product')), data => {
        const option = new Option(`${data.name} · ${data.sku}`, data.id, true, true);
        option.dataset.category = data.category_id;
        product.add(option);
        category.value = String(data.category_id);
        filterProducts();
        product.syncCombo?.();
    });
    bindQuick('quick-customer-dialog', 'open-quick-customer', 'quick-customer-form', @json(route('partners.quick')), data => {
        const option = new Option(`${data.name} · ${data.phone}`, data.id, true, true);
        option.dataset.name = data.name;
        option.dataset.phone = data.phone;
        customer.add(option);
        customerName.value = data.name;
        customerPhone.value = data.phone;
        customerPhoneEdited = false;
    });

    serviceType.onchange = () => document.querySelector('.service-cost').hidden = serviceType.value !== 'repair_service';
    serviceType.onchange();
    filterProducts();

    document.querySelectorAll('.money-input').forEach(input => input.addEventListener('input', () => {
        const value = input.value.replace(/\D/g, '');
        input.value = value ? Number(value).toLocaleString('vi-VN') : '';
    }));
    document.getElementById('warranty-intake').addEventListener('submit', () => {
        document.querySelectorAll('.money-input').forEach(input => input.value = input.value.replace(/\D/g, ''));
    });
})();
</script>
@endpush

@push('scripts')
<script>
(() => {
    const list = document.getElementById('warranty-item-list');
    const conditions = document.getElementById('warranty-condition-list');
    const template = document.getElementById('warranty-item-template');
    const conditionTemplate = document.getElementById('warranty-condition-template');
    const oldItems = @json($oldWarrantyItems);
    const descendants = @json($categoryDescendants);
    const lookupUrl = @json(route('warranty-cases.serial'));
    const reservationUrl = @json(route('serial-reservations.reserve'));
    const reservationReleaseUrl = @json(route('serial-reservations.release'));
    const csrf = @json(csrf_token());
    const i18n = @json(__('ui.warranty_intake'));
    const defaultProductImage = @json(asset(config('inventory.store_logo', 'images/store-logo.png')));
    const productImageAlt = @json(__('product_images.preview_alt', ['name' => ':name']));
    const fallbackImageAlt = @json(__('product_images.fallback_alt', ['name' => ':name']));
    const customerPhone = document.getElementById('warranty-customer-phone');
    let customerPhoneEdited = customerPhone.value.trim() !== '';
    customerPhone.addEventListener('input', () => { customerPhoneEdited = true; });
    const shouldHydrateCustomerPhone = (edited, phone) => !edited && Boolean(phone);
    const hydrateCustomerPhone = phone => {
        if (shouldHydrateCustomerPhone(customerPhoneEdited, phone)) customerPhone.value = phone;
    };
    const instanceId = crypto.randomUUID?.() || `${Date.now()}-${Math.random()}`;
    let tabToken = sessionStorage.getItem('inventory-warranty-serial-tab-token') || (crypto.randomUUID?.().replaceAll('-', '') || `${Date.now()}${Math.random()}`.replace(/\D/g, ''));
    sessionStorage.setItem('inventory-warranty-serial-tab-token', tabToken);
    document.getElementById('warranty-serial-reservation-token').value = tabToken;
    let channelReady = false;
    const channel = typeof BroadcastChannel === 'function' ? new BroadcastChannel('inventory-serial-reservations') : null;
    channel?.addEventListener('message', event => {
        const message = event.data || {};
        if (message.type === 'hello' && channelReady && message.token === tabToken && message.instance !== instanceId) channel.postMessage({type:'token-in-use', target:message.instance});
        if (message.type === 'token-in-use' && message.target === instanceId) {
            tabToken = (crypto.randomUUID?.().replaceAll('-', '') || `${Date.now()}${Math.random()}`.replace(/\D/g, ''));
            sessionStorage.setItem('inventory-warranty-serial-tab-token', tabToken);
            document.getElementById('warranty-serial-reservation-token').value = tabToken;
        }
        if (message.type === 'claimed' && message.token !== tabToken && (message.serials || []).some(serial => reservedSerials().includes(serial))) renew();
    });
    channel?.postMessage({type:'hello', token:tabToken, instance:instanceId});
    setTimeout(() => { channelReady = true; }, 200);
    const reservationRequest = async (url, serials) => {
        const response = await fetch(url, {method:'POST', keepalive:true, headers:{'X-CSRF-TOKEN':csrf, Accept:'application/json', 'Content-Type':'application/json'}, body:JSON.stringify({serials, context:'warranty', tab_token:tabToken})});
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || i18n.serial_locked_elsewhere);
        return data;
    };
    const reserve = async serial => {
        await reservationRequest(reservationUrl, [serial]);
        channel?.postMessage({type:'claimed', token:tabToken, serials:[serial]});
    };
    const release = serials => serials.length ? reservationRequest(reservationReleaseUrl, serials).catch(() => {}) : Promise.resolve();
    const reservedSerials = () => [...list.children].map(row => row.dataset.reservedSerial || '').filter(Boolean);
    const renew = async () => {
        if (document.hidden) return;
        const rows=[...list.children].filter(row=>row.dataset.reservedSerial);
        if(!rows.length)return;
        try { await reservationRequest(reservationUrl,rows.map(row=>row.dataset.reservedSerial)); channel?.postMessage({type:'claimed',token:tabToken,serials:rows.map(row=>row.dataset.reservedSerial)}); return; } catch (_) {}
        for (const row of rows) {
            if (!row.dataset.reservedSerial) continue;
            try { await reserve(row.dataset.reservedSerial); }
            catch (error) { row.dataset.reservedSerial=''; row.querySelector('[data-result]').textContent=error.message; row.querySelector('[data-result]').classList.add('negative'); }
        }
    };
    setInterval(renew, 20000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) renew(); });

    const reindex = () => {
        [...list.children].forEach((row, index) => {
            row.dataset.index = index;
            row.querySelector('.warranty-item-title').textContent = i18n.item_title.replace(':number', index + 1);
            row.querySelectorAll('[data-item-name]').forEach(input => input.name = `items[${index}][${input.dataset.itemName}]`);
        });
        [...conditions.children].forEach((row, index) => {
            row.dataset.index = index;
            const productRow = list.children[index];
            const serial = productRow?.querySelector('[data-item-name="serial_text"]')?.value;
            const productSelect = productRow?.querySelector('[data-item-name="product_id"]');
            const product = productSelect?.value ? productSelect.selectedOptions[0]?.textContent?.trim() : '';
            row.querySelector('.warranty-condition-title').textContent = i18n.item_reference.replace(':number', index + 1).replace(':reference', product || serial || i18n.item_unselected);
            row.querySelectorAll('[data-item-name]').forEach(input => input.name = `items[${index}][${input.dataset.itemName}]`);
        });
        list.querySelectorAll('[data-remove]').forEach(button => button.disabled = list.children.length === 1);
    };

    const quickProductDialog=document.getElementById('quick-product-dialog');
    const quickProductForm=document.getElementById('quick-product-form');
    let quickProductTargetRow=null;
    const syncQuickProductButton=row=>{
        const button=row.querySelector('[data-open-quick-product]');
        if(!button)return;
        const serial=row.querySelector('[data-item-name="serial_text"]').value.trim();
        const product=row.querySelector('[data-item-name="product_id"]').value;
        const eligibility=row.querySelector('[data-item-name="eligibility"]').value;
        const repairService=document.getElementById('warranty-service-type').value==='repair_service';
        const confirmedExternal=row.dataset.externalSerial===serial;
        button.hidden=!serial||!!product||!(confirmedExternal||(repairService&&eligibility==='not_sold_here'));
    };
    const openQuickProduct=row=>{
        if(!quickProductDialog||!quickProductForm)return;
        quickProductTargetRow=row;
        quickProductForm.querySelector('[name="serial_text"]').value=row.querySelector('[data-item-name="serial_text"]').value.trim();
        quickProductForm.querySelector('[name="eligibility"]').value=row.querySelector('[data-item-name="eligibility"]').value;
        quickProductForm.querySelector('[name="service_type"]').value=document.getElementById('warranty-service-type').value;
        const category=row.querySelector('[data-item-name="product_category_id"]').value;
        if(category)quickProductForm.querySelector('[name="product_category_id"]').value=category;
        quickProductForm.querySelector('[data-errors]').textContent='';
        quickProductDialog.showModal();
    };

    const addItem = (values = {}) => {
        const row = template.content.firstElementChild.cloneNode(true);
        const condition = conditionTemplate.content.firstElementChild.cloneNode(true);
        list.append(row); conditions.append(condition);
        row.querySelectorAll('[data-item-name]').forEach(input => input.value = values[input.dataset.itemName] ?? input.value);
        condition.querySelectorAll('[data-item-name]').forEach(input => input.value = values[input.dataset.itemName] ?? '');
        const category = row.querySelector('[data-item-name="product_category_id"]');
        const product = row.querySelector('[data-item-name="product_id"]');
        const thumbnail = row.querySelector('[data-item-thumbnail]');
        const thumbnailImage = thumbnail?.querySelector('img');
        const syncProductThumbnail = () => {
            const option = product.selectedOptions[0];
            const usesFallback = option?.dataset.imageFallback !== '0';
            const name = option?.textContent?.trim() || '';
            if (!thumbnail || !thumbnailImage) return;
            thumbnail.classList.toggle('is-fallback', usesFallback);
            thumbnailImage.src = option?.dataset.imageUrl || defaultProductImage;
            thumbnailImage.style.opacity = usesFallback ? '0.5' : '1';
            thumbnailImage.alt = (usesFallback ? fallbackImageAlt : productImageAlt).replace(':name', name);
        };
        const productSearch = document.createElement('input'); productSearch.type='search'; productSearch.placeholder=@json(__('ui.documents.type_product_search')); productSearch.autocomplete='off'; product.before(productSearch);
        const serial = row.querySelector('[data-item-name="serial_text"]');
        const eligibility = row.querySelector('[data-item-name="eligibility"]');
        const result = row.querySelector('[data-result]');
        const filterProducts = () => {
            const allowed = (descendants[category.value] || []).map(String);
            const keyword=productSearch.value.trim().toLocaleLowerCase();
            [...product.options].forEach((option, index) => option.hidden = index > 0 && ((category.value && !allowed.includes(String(option.dataset.category))) || (keyword && !option.textContent.toLocaleLowerCase().includes(keyword))));
            if (product.selectedOptions[0]?.hidden) product.value = '';
            syncQuickProductButton(row);
            reindex();
        };
        category.addEventListener('change', filterProducts);
        productSearch.addEventListener('input', filterProducts);
        product.addEventListener('change', () => { syncProductThumbnail(); reindex(); syncQuickProductButton(row); });
        eligibility.addEventListener('change',()=>syncQuickProductButton(row));
        serial.addEventListener('input',()=>{if(row.dataset.externalSerial!==serial.value.trim())delete row.dataset.externalSerial;if(row.dataset.reservedSerial&&row.dataset.reservedSerial!==serial.value.trim()){release([row.dataset.reservedSerial]);row.dataset.reservedSerial='';result.textContent=i18n.serial_lookup_hint;}syncQuickProductButton(row);reindex();});
        row.querySelector('[data-open-quick-product]')?.addEventListener('click',()=>openQuickProduct(row));
        row.querySelector('[data-remove]').onclick = () => { if(row.dataset.reservedSerial)release([row.dataset.reservedSerial]);if(quickProductTargetRow===row){quickProductTargetRow=null;quickProductDialog?.close();}condition.remove(); row.remove(); reindex(); };
        row.querySelector('[data-lookup]').onclick = async () => {
            if (!category.value) { result.textContent = i18n.select_category_before_lookup; return; }
            const nextSerial=serial.value.trim();
            if (!nextSerial) {
                delete row.dataset.externalSerial;
                eligibility.value='not_sold_here';
                const service=document.getElementById('warranty-service-type');service.value='repair_service';service.dispatchEvent(new Event('change'));
                result.classList.remove('negative');
                result.textContent=i18n.no_manufacturer_serial;
                return;
            }
            const duplicate = [...list.querySelectorAll('[data-item-name="serial_text"]')].some(input => input !== serial && input.value.trim().toLocaleLowerCase() === serial.value.trim().toLocaleLowerCase());
            if (duplicate) { result.textContent = i18n.duplicate_serial_in_case; result.classList.add('negative'); return; }
            result.classList.remove('negative'); result.textContent = i18n.checking;
            try { await reserve(nextSerial); }
            catch(error) { result.textContent=error.message; result.classList.add('negative'); return; }
            if(row.dataset.reservedSerial&&row.dataset.reservedSerial!==nextSerial)await release([row.dataset.reservedSerial]);
            row.dataset.reservedSerial=nextSerial;
            const params = new URLSearchParams({serial: serial.value, category_id: category.value}); if (product.value) params.set('product_id', product.value);
            const response = await fetch(`${lookupUrl}?${params}`, {headers:{Accept:'application/json'}}); const data = await response.json();
            if (data.ambiguous) { delete row.dataset.externalSerial; syncQuickProductButton(row); result.textContent = i18n.serial_ambiguous; return; }
            if (data.exists) { delete row.dataset.externalSerial; syncQuickProductButton(row); result.textContent = i18n.serial_conflict; return; }
            if (!data.found) { row.dataset.externalSerial=serial.value.trim();result.textContent = `${i18n.serial_not_found} ${i18n.serial_not_found_service_hint}`; eligibility.value='not_sold_here'; const service=document.getElementById('warranty-service-type');service.value='repair_service';service.dispatchEvent(new Event('change'));syncQuickProductButton(row); return; }
            delete row.dataset.externalSerial;
            product.value=String(data.product_id); eligibility.value=data.eligible?'eligible':'expired'; filterProducts(); syncProductThumbnail();
            result.textContent = `${data.product} · ${data.category || ''} · ${data.warranty} · ${i18n.expires_at} ${data.expires_at || '-'}`;
            const customerName=document.getElementById('warranty-customer-name');
            if (!customerName.value) customerName.value=data.customer||'';
            hydrateCustomerPhone(data.phone||'');
        };
        filterProducts(); syncProductThumbnail(); syncQuickProductButton(row); reindex();
    };
    oldItems.forEach(addItem);
    document.getElementById('add-warranty-item').onclick = () => addItem();
    const bindQuick=(dialogId,buttonId,formId,url,onCreated)=>{const dialog=document.getElementById(dialogId),quickForm=document.getElementById(formId),button=document.getElementById(buttonId);if(!dialog||!quickForm||!button)return;button.onclick=()=>dialog.showModal();dialog.querySelectorAll('[data-close]').forEach(close=>close.onclick=()=>dialog.close());quickForm.onsubmit=async event=>{event.preventDefault();const response=await fetch(url,{method:'POST',headers:{'X-CSRF-TOKEN':@json(csrf_token()),Accept:'application/json'},body:new FormData(quickForm)});const data=await response.json();if(!response.ok){quickForm.querySelector('[data-errors]').textContent=Object.values(data.errors||{}).flat().join(' ');return;}onCreated(data);dialog.close();quickForm.reset();};};
    if(quickProductDialog&&quickProductForm){
        quickProductDialog.querySelectorAll('[data-close]').forEach(close=>close.addEventListener('click',()=>quickProductDialog.close()));
        quickProductDialog.addEventListener('close',()=>{quickProductTargetRow=null});
        quickProductForm.addEventListener('submit',async event=>{
            event.preventDefault();
            const target=quickProductTargetRow;
            if(!target?.isConnected){quickProductForm.querySelector('[data-errors]').textContent=i18n.item_row_missing;return}
            const response=await fetch(@json(route('warranty-cases.quick-product')),{method:'POST',headers:{'X-CSRF-TOKEN':@json(csrf_token()),Accept:'application/json'},body:new FormData(quickProductForm)});
            const data=await response.json();
            if(!response.ok){quickProductForm.querySelector('[data-errors]').textContent=Object.values(data.errors||{}).flat().join(' ');return}
            list.querySelectorAll('[data-item-name="product_id"]').forEach(select=>{
                const option=new Option(`${data.name} · ${data.sku}`,data.id);
                option.dataset.category=data.category_id;
                option.dataset.imageUrl=data.image_url||defaultProductImage;
                option.dataset.imageFallback=data.uses_default_image||data.image_fallback?'1':'0';
                select.add(option);
            });
            const targetCategory=target.querySelector('[data-item-name="product_category_id"]');
            const targetProduct=target.querySelector('[data-item-name="product_id"]');
            targetCategory.value=String(data.category_id);
            targetCategory.dispatchEvent(new Event('change'));
            targetProduct.value=String(data.id);
            targetProduct.dispatchEvent(new Event('change'));
            quickProductDialog.close();
            quickProductForm.reset();
            reindex();
        });
    }
    bindQuick('quick-customer-dialog','open-quick-customer','quick-customer-form',@json(route('partners.quick')),data=>{const customer=document.getElementById('warranty-customer');const option=new Option(`${data.name} · ${data.phone}`,data.id,true,true);option.dataset.name=data.name;option.dataset.phone=data.phone;customer.add(option);document.getElementById('warranty-customer-name').value=data.name;customerPhoneEdited=false;hydrateCustomerPhone(data.phone||'');});
    document.getElementById('warranty-customer').onchange = event => { const option=event.target.selectedOptions[0]; if(option?.value){document.getElementById('warranty-customer-name').value=option.dataset.name||'';hydrateCustomerPhone(option.dataset.phone||'');} };
    const serviceType=document.getElementById('warranty-service-type'); const toggleCost=()=>{document.querySelector('.service-cost').hidden=serviceType.value!=='repair_service';list.querySelectorAll('.warranty-item-row').forEach(syncQuickProductButton)}; serviceType.addEventListener('change',toggleCost);toggleCost();
    const received=document.getElementById('received-date'), days=document.getElementById('expected-days'), expected=document.getElementById('expected-date'), expectedHint=document.getElementById('expected-date-hint');
    const dateOnlyAfterDays = (value, count) => { const [year, month, day] = value.split('-').map(Number); const date = new Date(year, month - 1, day + Number(count)); return [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-'); };
    const calculate=()=>{if(received.value&&days.value){expected.value=dateOnlyAfterDays(received.value,days.value);expectedHint.textContent=@json(__('ui.warranty_intake.expected_return_after_days', ['days' => ':days'])).replace(':days',days.value);}else{expected.value='';expectedHint.textContent='';}};received.addEventListener('change',calculate);days.addEventListener('change',calculate);calculate();
    document.querySelectorAll('.money-input').forEach(input=>input.addEventListener('input',()=>{const value=input.value.replace(/\D/g,'');input.value=value?Number(value).toLocaleString('vi-VN'):'';}));
    document.getElementById('warranty-intake').addEventListener('submit',()=>document.querySelectorAll('.money-input').forEach(input=>input.value=input.value.replace(/\D/g,'')));
    window.addEventListener('pagehide',()=>release(reservedSerials()));
})();
</script>
@endpush

@if(config('inventory.shipping_enabled'))
@push('scripts')
<script>
(() => {
    const list = document.getElementById('shipment-list');
    const template = document.getElementById('shipment-template');
    const add = document.getElementById('add-shipment');
    const oldShipments = @json(old('shipments', []));
    const moneyValue = value => Number(String(value || '0').replace(/\D/g, '')) || 0;
    const formatMoney = value => moneyValue(value).toLocaleString('vi-VN');

    const refreshNames = () => [...list.children].forEach((row, index) => {
        row.querySelectorAll('[data-ship-name]').forEach(field => field.name = `shipments[${index}][${field.dataset.shipName}]`);
    });

    const syncMethod = row => {
        const option = row.querySelector('.shipment-method')?.selectedOptions[0];
        row.querySelector('.shipment-method-name').value = option?.dataset.name || '';
        row.querySelector('.shipment-staff-field').hidden = option?.dataset.staff !== '1';
        const contact = row.querySelector('[data-ship-name="contact_name"]');
        const phone = row.querySelector('[data-ship-name="contact_phone"]');
        if (!contact.value) {
            contact.value = option?.dataset.contact || '';
        }
        if (!phone.value) {
            phone.value = option?.dataset.phone || '';
        }
    };

    const addRow = (values = {}) => {
        const row = template.content.firstElementChild.cloneNode(true);
        list.appendChild(row);
        Object.entries(values).forEach(([key, value]) => {
            const field = row.querySelector(`[data-ship-name="${key}"]`);
            if (!field) {
                return;
            }
            if (field.type === 'checkbox') {
                field.checked = !!value;
            } else {
                field.value = key === 'cost' || key === 'charge_amount' ? formatMoney(value) : value;
            }
        });
        row.querySelector('.shipment-method').addEventListener('change', () => syncMethod(row));
        row.querySelectorAll('.shipment-money').forEach(input => input.addEventListener('input', () => input.value = formatMoney(input.value)));
        row.querySelector('.remove-shipment').onclick = () => {
            row.remove();
            refreshNames();
        };
        syncMethod(row);
        refreshNames();
    };

    add?.addEventListener('click', () => addRow({ stage: 'incoming', status: 'pending', show_on_print: true }));
    if (oldShipments.length) {
        oldShipments.forEach(addRow);
    } else {
        addRow({ stage: 'incoming', status: 'pending', show_on_print: true });
    }
    document.getElementById('warranty-intake').addEventListener('submit', refreshNames);
})();
</script>
@endpush
@endif
