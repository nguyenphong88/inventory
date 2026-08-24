@extends('layouts.app')
@section('title', __('ui.settings.title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
<style>
.setting-check{display:grid!important;grid-template-columns:24px minmax(0,1fr)!important;align-items:start!important;column-gap:10px!important;row-gap:4px!important;min-height:48px!important;padding:10px 12px!important;border:1px solid var(--border)!important;border-radius:8px!important;background:var(--surface-2)!important;line-height:1.35!important}
.setting-check input[type=checkbox]{width:18px!important;height:18px!important;min-width:18px!important;margin:1px 0 0!important;padding:0!important;accent-color:var(--primary)!important;justify-self:start!important}
.setting-check span{display:block!important;min-width:0!important}
.setting-check strong{display:block!important;font-weight:700!important;white-space:normal!important}
.setting-check small{display:block!important;margin-top:4px!important;color:var(--muted)!important;font-weight:500!important;line-height:1.35!important}
</style>

<div class="graphite-module graphite-operations-v2 graphite-settings">
<div class="topbar"><h1>{{ __('ui.settings.title') }}</h1></div>
<form class="panel form-grid v2-form settings-form" method="POST" enctype="multipart/form-data" action="{{ route('settings.update') }}">
    @csrf
    @method('PUT')

    <label>{{ __('ui.settings.store_name') }}
        <input name="store_name" value="{{ old('store_name', $settings['store_name'] ?? 'Inventory Management') }}" data-assistant-target="settings.store_name" required>
    </label>
    <label>{{ __('ui.settings.store_phone') }}
        <input name="store_phone" value="{{ old('store_phone', $settings['store_phone'] ?? '') }}" data-assistant-target="settings.store_phone">
    </label>
    <label class="full">{{ __('ui.settings.store_address') }}
        <input name="store_address" value="{{ old('store_address', $settings['store_address'] ?? '') }}" data-assistant-target="settings.store_address">
    </label>
    <label class="full">{{ __('ui.settings.store_footer') }}
        <input name="store_footer" value="{{ old('store_footer', $settings['store_footer'] ?? '') }}">
    </label>
    <label>{{ __('ui.settings.currency_code') }}
        <input name="currency_code" value="{{ old('currency_code', $settings['currency_code'] ?? config('inventory.currency', 'VND')) }}" maxlength="10" required>
        <small>{{ __('ui.settings.currency_code_help') }}</small>
    </label>
    <label>{{ __('ui.settings.currency_suffix') }}
        <input name="currency_suffix" value="{{ old('currency_suffix', $settings['currency_suffix'] ?? config('inventory.currency_suffix', __('ui.common.currency_suffix'))) }}" maxlength="12" required>
        <small>{{ __('ui.settings.currency_suffix_help') }}</small>
    </label>

    <label class="full">{{ __('ui.settings.logo') }}
        <input type="file" name="store_logo" accept="image/png,image/jpeg,image/webp">
        <small>{{ __('ui.settings.logo_help') }}</small>
        <img src="{{ asset($settings['store_logo'] ?? 'images/store-logo.png') }}" alt="Logo" style="width:100px;height:80px;object-fit:contain;margin-top:8px">
    </label>

    <label class="full">{{ __('ui.settings.login_background') }}
        <input type="file" name="login_background" accept="image/png,image/jpeg,image/webp">
        <small>{{ __('ui.settings.login_background_help') }}</small>
        @if(!empty($settings['login_background']))
            <img src="{{ asset($settings['login_background']) }}" alt="{{ __('ui.settings.login_background') }}" style="width:min(360px,100%);height:130px;object-fit:cover;margin-top:8px;border-radius:8px;border:1px solid var(--border)">
        @endif
    </label>

    @if(!empty($settings['login_background']))
        <label class="check setting-check full">
            <input type="checkbox" name="clear_login_background" value="1">
            <span><strong>{{ __('ui.settings.restore_login_background') }}</strong></span>
        </label>
    @endif

    <label class="check setting-check full">
        <input type="checkbox" name="vat_enabled" value="1" @checked(($settings['vat_enabled'] ?? '0') === '1')>
        <span><strong>{{ __('ui.settings.enable_vat') }}</strong></span>
    </label>
    <label class="check setting-check full">
        <input type="checkbox" name="used_new_enabled" value="1" @checked(($settings['used_new_enabled'] ?? '0') === '1')>
        <span><strong>{{ __('ui.settings.enable_used_new') }}</strong></span>
    </label>
    <label class="check setting-check full">
        <input type="checkbox" name="warehouses_enabled" value="1" @checked(($settings['warehouses_enabled'] ?? '0') === '1')>
        <span><strong>{{ __('ui.settings.enable_warehouses') }}</strong></span>
    </label>
    <label class="check setting-check full">
        <input type="checkbox" name="warehouse_fulfillment_enabled" value="1"
            @checked(old('warehouse_fulfillment_enabled', ($settings['sale_fulfillment_mode'] ?? 'direct') === 'warehouse'))>
        <span>
            <strong>{{ __('ui.settings.sale_fulfillment_mode') }}</strong>
            <small>{{ __('ui.settings.sale_fulfillment_mode_help') }}</small>
        </span>
    </label>
    <label class="check setting-check full">
        <input type="checkbox" name="equipment_usage_enabled" value="1" @checked(($settings['equipment_usage_enabled'] ?? '0') === '1')>
        <span><strong>{{ __('ui.settings.enable_equipment') }}</strong></span>
    </label>
    <label class="check setting-check full">
        <input type="checkbox" name="shipping_enabled" value="1" @checked(($settings['shipping_enabled'] ?? '1') === '1')>
        <span><strong>{{ __('ui.settings.enable_shipping') }}</strong><small>{{ __('ui.settings.enable_shipping_help') }}</small></span>
    </label>
    <label class="check setting-check full">
        <input type="checkbox" name="internal_chat_enabled" value="1" @checked(($settings['internal_chat_enabled'] ?? '0') === '1')>
        <span><strong>{{ __('ui.settings.enable_chat') }}</strong><small>{{ __('ui.settings.enable_chat_help') }}</small></span>
    </label>
    <label class="check setting-check full">
        <input type="checkbox" name="accounting_enabled" value="1" @checked(($settings['accounting_enabled'] ?? '0') === '1')>
        <span><strong>{{ __('ui.settings.enable_accounting') }}</strong><small>{{ __('ui.settings.enable_accounting_help') }}</small></span>
    </label>

    <fieldset class="full">
        <legend>{{ __('ui.settings.warranty_settings') }}</legend>
        <div class="form-grid">
            <label class="check setting-check full">
                <input type="checkbox" name="warranty_management_enabled" value="1" @checked(($settings['warranty_management_enabled'] ?? '1') === '1')>
                <span><strong>{{ __('ui.settings.enable_warranty') }}</strong></span>
            </label>
            <label>{{ __('ui.settings.default_evidence_storage') }}
                <select name="warranty_storage_provider">
                    <option value="local" @selected(($settings['warranty_storage_provider'] ?? 'local') === 'local')>{{ __('ui.settings.storage_local') }}</option>
                    <option value="dropbox" @selected(($settings['warranty_storage_provider'] ?? '') === 'dropbox')>{{ __('ui.settings.storage_dropbox') }}</option>
                    <option value="box" @selected(($settings['warranty_storage_provider'] ?? '') === 'box')>{{ __('ui.settings.storage_box') }}</option>
                    <option value="external" @selected(($settings['warranty_storage_provider'] ?? '') === 'external')>{{ __('ui.settings.storage_external') }}</option>
                </select>
            </label>
            <label>{{ __('ui.settings.shared_cloud_folder') }}
                <input type="url" name="warranty_cloud_folder_url" value="{{ $settings['warranty_cloud_folder_url'] ?? '' }}" placeholder="https://...">
                <small>{{ __('ui.settings.shared_cloud_folder_help') }}</small>
            </label>

            <h3 class="full">{{ __('ui.settings.dropbox_connection') }}</h3>
            <label>{{ __('ui.settings.dropbox_key') }}
                <input name="warranty_dropbox_client_id" value="{{ $settings['warranty_dropbox_client_id'] ?? '' }}">
            </label>
            <label>{{ __('ui.settings.dropbox_secret') }}
                <input type="password" name="warranty_dropbox_client_secret" placeholder="{{ __('ui.settings.leave_blank_keep') }}">
            </label>
            <label>{{ __('ui.settings.dropbox_folder') }}
                <input name="warranty_dropbox_folder" value="{{ $settings['warranty_dropbox_folder'] ?? '/Inventory-Warranty' }}" placeholder="/Inventory-Warranty">
            </label>
            <div class="actions align-end">
                @if(!empty($settings['warranty_dropbox_connected_at']))
                    <span class="positive">{{ __('ui.settings.connected') }}</span>
                @else
                    <a class="button" href="{{ route('warranty-cloud.connect', 'dropbox') }}">{{ __('ui.settings.connect_dropbox') }}</a>
                @endif
            </div>

            <h3 class="full">{{ __('ui.settings.box_connection') }}</h3>
            <label>{{ __('ui.settings.box_client_id') }}
                <input name="warranty_box_client_id" value="{{ $settings['warranty_box_client_id'] ?? '' }}">
            </label>
            <label>{{ __('ui.settings.box_secret') }}
                <input type="password" name="warranty_box_client_secret" placeholder="{{ __('ui.settings.leave_blank_keep') }}">
            </label>
            <label>{{ __('ui.settings.box_folder_id') }}
                <input name="warranty_box_folder_id" value="{{ $settings['warranty_box_folder_id'] ?? '0' }}" placeholder="0">
                <small>{{ __('ui.settings.root_folder_hint') }}</small>
            </label>
            <div class="actions align-end">
                @if(!empty($settings['warranty_box_connected_at']))
                    <span class="positive">{{ __('ui.settings.connected') }}</span>
                @else
                    <a class="button" href="{{ route('warranty-cloud.connect', 'box') }}">{{ __('ui.settings.connect_box') }}</a>
                @endif
            </div>
            <small class="full">{{ __('ui.settings.cloud_callback_help') }}</small>
        </div>
    </fieldset>

    <label>{{ __('ui.settings.stock_alert_days') }}
        <input type="number" name="inventory_alert_days" value="{{ $settings['inventory_alert_days'] ?? 30 }}" min="1">
    </label>
    <label>{{ __('ui.settings.low_stock_threshold') }}
        <input type="number" name="inventory_alert_quantity" value="{{ $settings['inventory_alert_quantity'] ?? 5 }}" min="0">
    </label>

    <div class="full">
        <button class="primary" type="submit">{{ __('ui.settings.save_settings') }}</button>
    </div>
</form>
</div>
@endsection
