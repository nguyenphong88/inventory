@extends('layouts.app')

@section('title', $partner->exists ? __('ui.partners_page.edit_title') : __('ui.partners_page.create_title'))

@section('content')
<h1>@yield('title')</h1>

<form class="panel form-grid" method="POST" action="{{ $partner->exists ? route('partners.update', $partner) : route('partners.store') }}">
    @csrf
    @if($partner->exists)
        @method('PUT')
    @endif

    <label>
        {{ __('ui.partners_page.role') }}
        <select name="role">
            <option value="supplier" @selected(old('role', $partner->role) === 'supplier')>{{ __('ui.partners_page.role_supplier') }}</option>
            <option value="customer" @selected(old('role', $partner->role) === 'customer')>{{ __('ui.partners_page.role_customer') }}</option>
            <option value="both" @selected(old('role', $partner->role) === 'both')>{{ __('ui.partners_page.role_both') }}</option>
        </select>
    </label>

    <label>
        {{ __('ui.partners_page.partner_type') }}
        <select name="type" id="partner-type">
            <option value="individual" @selected(old('type', $partner->type) === 'individual')>{{ __('ui.partners_page.individual') }}</option>
            <option value="company" @selected(old('type', $partner->type) === 'company')>{{ __('ui.partners_page.company') }}</option>
        </select>
    </label>

    <label>
        {{ __('ui.partners_page.name') }}
        <input name="name" value="{{ old('name', $partner->name) }}" required>
    </label>

    <label>
        {{ __('ui.partners_page.phone') }}
        <input name="phone" inputmode="numeric" minlength="10" maxlength="11" pattern="(0[0-9]{9}|84[0-9]{9})" title="{{ __('ui.partners_page.phone_title') }}" value="{{ old('phone', $partner->phone) }}" required>
        <small>{{ __('ui.partners_page.phone_hint') }}</small>
    </label>

    <label class="full">
        {{ __('ui.partners_page.address') }}
        <textarea name="address" required>{{ old('address', $partner->address) }}</textarea>
    </label>

    <div class="company-field full business-lookup" data-lookup-url="{{ route('partners.business-lookup') }}" @if(old('type', $partner->type ?: 'individual') !== 'company') hidden @endif>
        <label>
            {{ __('ui.partners_page.tax_code') }}
            <div class="input-action">
                <input name="tax_code" value="{{ old('tax_code', $partner->tax_code) }}" inputmode="numeric" required>
                <button type="button" class="business-lookup-button">{{ __('ui.partners_page.lookup_tax_code') }}</button>
            </div>
            <small class="business-lookup-status">{{ __('ui.partners_page.tax_code_hint') }}</small>
        </label>
    </div>

    <label class="company-field" @if(old('type', $partner->type ?: 'individual') !== 'company') hidden @endif>
        {{ __('ui.partners_page.representative') }}
        <input name="representative" value="{{ old('representative', $partner->representative) }}">
    </label>

    <label class="company-field" @if(old('type', $partner->type ?: 'individual') !== 'company') hidden @endif>
        {{ __('ui.partners_page.invoice_email') }}
        <input type="email" name="invoice_email" value="{{ old('invoice_email', $partner->invoice_email) }}">
    </label>

    <label class="company-field" @if(old('type', $partner->type ?: 'individual') !== 'company') hidden @endif>
        {{ __('ui.partners_page.tax_status') }}
        <input name="tax_status" value="{{ old('tax_status', $partner->tax_status) }}" readonly>
    </label>

    <label class="company-field" @if(old('type', $partner->type ?: 'individual') !== 'company') hidden @endif>
        {{ __('ui.partners_page.tax_authority') }}
        <input name="tax_authority" value="{{ old('tax_authority', $partner->tax_authority) }}" readonly>
    </label>

    <input type="hidden" name="tax_lookup_source" value="{{ old('tax_lookup_source', $partner->tax_lookup_source) }}">
    <input type="hidden" name="tax_lookup_at" value="{{ old('tax_lookup_at', $partner->tax_lookup_at?->toIso8601String()) }}">

    <div class="full">
        <button class="primary">{{ __('ui.partners_page.save') }}</button>
        <a class="button" href="{{ route('partners.index') }}">{{ __('ui.common.cancel') }}</a>
    </div>
</form>

<script>
const type = document.getElementById('partner-type');
const refresh = () => document.querySelectorAll('.company-field').forEach(el => {
    const company = type.value === 'company';
    el.hidden = !company;
    el.querySelectorAll('input').forEach(input => {
        if (['tax_code', 'representative'].includes(input.name)) input.required = company;
        if (!company) input.value = '';
    });
});
type.addEventListener('change', refresh);
refresh();
</script>
@endsection
