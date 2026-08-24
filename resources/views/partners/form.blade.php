@extends('layouts.app')

@section('title', $partner->exists ? __('ui.partners_page.edit_title') : __('ui.partners_page.create_title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush

@section('content')
@php($salesProfile = !auth()->user()?->isAdmin() && auth()->user()?->permissionRole() === 'sales')
<x-v2.page :title="trim($__env->yieldContent('title'))">
    <x-slot:actions>
        <a class="button" href="{{ route('partners.index') }}">{{ __('ui.common.back') }}</a>
    </x-slot:actions>

    <x-v2.panel as="form" class="v2-form" method="POST" action="{{ $partner->exists ? route('partners.update', $partner) : route('partners.store') }}">
        @csrf
        @if($partner->exists)
            @method('PUT')
        @endif

        <div class="form-grid">
        <x-v2.field :label="__('ui.partners_page.role')" :error="$errors->first('role')">
        @if($salesProfile)
            <input type="hidden" name="role" value="customer">
            <span>{{ __('ui.partners_page.role_customer') }}</span>
        @else
        <select name="role">
            <option value="supplier" @selected(old('role', $partner->role) === 'supplier')>{{ __('ui.partners_page.role_supplier') }}</option>
            <option value="customer" @selected(old('role', $partner->role) === 'customer')>{{ __('ui.partners_page.role_customer') }}</option>
            <option value="both" @selected(old('role', $partner->role) === 'both')>{{ __('ui.partners_page.role_both') }}</option>
        </select>
        @endif
        </x-v2.field>

        <x-v2.field :label="__('ui.partners_page.partner_type')" :error="$errors->first('type')">
        <select name="type" id="partner-type">
            <option value="individual" @selected(old('type', $partner->type) === 'individual')>{{ __('ui.partners_page.individual') }}</option>
            <option value="company" @selected(old('type', $partner->type) === 'company')>{{ __('ui.partners_page.company') }}</option>
        </select>
        </x-v2.field>

        <x-v2.field :label="__('ui.partners_page.name')" :error="$errors->first('name')">
        <input name="name" value="{{ old('name', $partner->name) }}" required>
        </x-v2.field>

        <x-v2.field :label="__('ui.partners_page.phone')" :hint="__('ui.partners_page.phone_hint')" :error="$errors->first('phone')">
        <input name="phone" inputmode="numeric" minlength="10" maxlength="11" pattern="(0[0-9]{9}|84[0-9]{9})" title="{{ __('ui.partners_page.phone_title') }}" value="{{ old('phone', $partner->phone) }}" required>
        </x-v2.field>

        <x-v2.field :label="__('ui.partners_page.address')" :error="$errors->first('address')" full>
        <textarea name="address" required>{{ old('address', $partner->address) }}</textarea>
        </x-v2.field>

        <x-v2.field class="company-field business-lookup" :label="__('ui.partners_page.tax_code')" :error="$errors->first('tax_code')" data-lookup-url="{{ route('partners.business-lookup') }}" full :hidden="old('type', $partner->type ?: 'individual') !== 'company'">
            <div class="input-action">
                <input name="tax_code" value="{{ old('tax_code', $partner->tax_code) }}" inputmode="numeric" required>
                <button type="button" class="business-lookup-button">{{ __('ui.partners_page.lookup_tax_code') }}</button>
            </div>
            <small class="business-lookup-status">{{ __('ui.partners_page.tax_code_hint') }}</small>
        </x-v2.field>

        <x-v2.field class="company-field" :label="__('ui.partners_page.representative')" :error="$errors->first('representative')" :hidden="old('type', $partner->type ?: 'individual') !== 'company'">
        <input name="representative" value="{{ old('representative', $partner->representative) }}">
        </x-v2.field>

        <x-v2.field class="company-field" :label="__('ui.partners_page.invoice_email')" :error="$errors->first('invoice_email')" :hidden="old('type', $partner->type ?: 'individual') !== 'company'">
        <input type="email" name="invoice_email" value="{{ old('invoice_email', $partner->invoice_email) }}">
        </x-v2.field>

        <x-v2.field class="company-field" :label="__('ui.partners_page.tax_status')" :hidden="old('type', $partner->type ?: 'individual') !== 'company'">
        <input name="tax_status" value="{{ old('tax_status', $partner->tax_status) }}" readonly>
        </x-v2.field>

        <x-v2.field class="company-field" :label="__('ui.partners_page.tax_authority')" :hidden="old('type', $partner->type ?: 'individual') !== 'company'">
        <input name="tax_authority" value="{{ old('tax_authority', $partner->tax_authority) }}" readonly>
        </x-v2.field>

        <input type="hidden" name="tax_lookup_source" value="{{ old('tax_lookup_source', $partner->tax_lookup_source) }}">
        <input type="hidden" name="tax_lookup_at" value="{{ old('tax_lookup_at', $partner->tax_lookup_at?->toIso8601String()) }}">
        </div>

        <x-v2.action-group>
            <a class="button" href="{{ route('partners.index') }}">{{ __('ui.common.cancel') }}</a>
            <button class="primary">{{ __('ui.partners_page.save') }}</button>
        </x-v2.action-group>
    </x-v2.panel>
</x-v2.page>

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
