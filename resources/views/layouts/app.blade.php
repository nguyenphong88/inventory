<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="dark" class="inventory-v111">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title','Inventory')</title>
    <?php $appIcon = asset(config('inventory.store_logo','images/store-logo.png')); ?>
    <link rel="icon" href="{{ $appIcon }}">
    <link rel="apple-touch-icon" href="{{ $appIcon }}">
    <script>document.documentElement.dataset.theme=localStorage.getItem('inventory-theme')||'dark';</script>
    @php
        $assetVersion = static function (string $path): string {
            $fullPath = public_path($path);
            return is_file($fullPath) ? substr(sha1_file($fullPath), 0, 12) : (string) config('inventory.version');
        };
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $assetVersion('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}?v={{ $assetVersion('css/features.css') }}">
    <link rel="stylesheet" href="{{ asset('css/graphite-modules.css') }}?v={{ $assetVersion('css/graphite-modules.css') }}">
    <link rel="stylesheet" href="{{ asset('css/assistant.css') }}?v={{ $assetVersion('css/assistant.css') }}">
    <style>
        table td.row-actions,
        table td.document-actions {
            display: table-cell !important;
            vertical-align: middle !important;
            text-align: left !important;
            white-space: normal;
        }
        table td.row-actions > .button,
        table td.row-actions > button,
        table td.row-actions > form,
        table td.document-actions > .button,
        table td.document-actions > button,
        table td.document-actions > form {
            display: inline-flex !important;
            align-items: center !important;
            vertical-align: middle !important;
            margin: 3px 6px 3px 0 !important;
        }
        table td.row-actions > .button,
        table td.row-actions > button,
        table td.row-actions > form > button,
        table td.document-actions > .button,
        table td.document-actions > button,
        table td.document-actions > form > button {
            min-height: 40px !important;
            line-height: 1 !important;
        }
        table td.row-actions > form,
        table td.document-actions > form {
            padding: 0 !important;
        }
        table td.row-actions > .action-menu,
        table td.document-actions > .action-menu {
            display: inline-block !important;
            vertical-align: middle !important;
            margin: 0 !important;
        }
        .action-menu:not([open]) > .action-menu-panel {
            display: none !important;
        }
        .action-menu-panel > form {
            margin: 0 !important;
            padding: 0 !important;
        }
        .workspace-tabs {
            margin: -8px 0 18px;
            border-bottom: 1px solid var(--border);
        }
        .workspace-tabs-row {
            display: flex;
            align-items: flex-end;
            gap: 10px;
            min-width: 0;
        }
        .workspace-tabs-list {
            display: flex;
            align-items: flex-end;
            gap: 0;
            min-width: 0;
            overflow-x: auto;
            padding: 0;
            flex: 1;
        }
        .workspace-tab {
            display: inline-flex;
            align-items: center;
            gap: 0;
            min-width: 120px;
            max-width: 240px;
            border: 1px solid var(--border);
            border-bottom: 0;
            border-radius: 10px 10px 0 0;
            background: var(--surface-2);
            overflow: hidden;
            margin-right: -1px;
            opacity: .86;
        }
        .workspace-tab.is-active {
            position: relative;
            z-index: 1;
            border-color: var(--primary);
            background: var(--surface);
            opacity: 1;
            box-shadow: inset 0 3px 0 var(--primary);
        }
        .workspace-tab a {
            display: block;
            min-width: 0;
            flex: 1;
            padding: 9px 6px 9px 12px;
            color: var(--text);
            font-weight: 700;
            text-decoration: none;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .workspace-tab.is-active a {
            color: var(--primary);
        }
        .workspace-tab-close {
            flex: 0 0 auto;
            width: 30px;
            height: 34px;
            border: 0;
            border-left: 1px solid var(--border);
            border-radius: 0;
            background: transparent;
            color: var(--muted);
            padding: 0;
            font-size: 18px;
            line-height: 1;
        }
        .workspace-tabs-clear,
        .workspace-tabs-mobile-toggle {
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            border-radius: 9px;
            padding: 8px 11px;
            font-weight: 700;
            white-space: nowrap;
            margin-bottom: 6px;
        }
        .workspace-tabs-mobile-toggle {
            display: none;
        }
        .mobile-code-scan-trigger {
            display: none;
        }
        .mobile-code-input-row {
            display: block;
            min-width: 0;
        }
        .mobile-code-input-row > input {
            width: 100%;
        }
        .mobile-code-scanner-dialog {
            width: min(92vw, 430px);
            max-width: 430px;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 14px;
            background: var(--surface);
            color: var(--text);
            box-shadow: var(--shadow);
        }
        .mobile-code-scanner-dialog::backdrop {
            background: rgba(0, 0, 0, .72);
        }
        .mobile-code-scanner-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }
        .mobile-code-scanner-close {
            width: 38px;
            height: 38px;
            padding: 0;
            font-size: 25px;
            line-height: 1;
        }
        .mobile-code-scanner-frame {
            position: relative;
            overflow: hidden;
            width: 100%;
            aspect-ratio: 4 / 3;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: #050505;
        }
        .mobile-code-scanner-frame video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .mobile-code-scanner-guide {
            position: absolute;
            left: 7%;
            top: 33%;
            width: 86%;
            height: 34%;
            border: 2px solid var(--primary);
            border-radius: 10px;
            box-shadow: 0 0 0 999px rgba(0, 0, 0, .42);
            pointer-events: none;
        }
        .mobile-code-scanner-status {
            min-height: 24px;
            margin: 10px 0;
            color: var(--muted);
        }
        .mobile-code-scanner-status.is-success {
            color: #22c55e;
            font-weight: 700;
        }
        .mobile-code-scanner-status.is-error {
            color: #ef4444;
            font-weight: 700;
        }
        .mobile-code-scanner-controls {
            display: grid;
            gap: 8px;
            margin-top: 10px;
        }
        .mobile-code-scanner-zoom {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) 42px;
            align-items: center;
            gap: 8px;
        }
        .mobile-code-scanner-zoom[hidden],
        .mobile-code-scanner-refocus[hidden] {
            display: none;
        }
        .mobile-code-scanner-zoom input {
            min-width: 0;
            width: 100%;
        }
        .mobile-code-scanner-hint {
            color: var(--muted);
        }
        .mobile-code-scanner-stop {
            width: 100%;
        }
        @media (max-width: 700px) {
            .mobile-code-input-row {
                display: grid;
                grid-template-columns: minmax(0, 1fr) 44px;
                gap: 8px;
            }
            .mobile-code-scan-trigger {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 44px;
                height: 44px;
                min-width: 44px;
                padding: 10px;
            }
            .mobile-code-scan-trigger svg {
                width: 22px;
                height: 22px;
                fill: none;
                stroke: currentColor;
                stroke-width: 1.8;
                stroke-linecap: round;
                stroke-linejoin: round;
            }
            .shell-search .mobile-code-scan-trigger {
                position: absolute;
                z-index: 2;
                top: 50%;
                right: 5px;
                width: 34px;
                height: 34px;
                min-width: 34px;
                padding: 7px;
                transform: translateY(-50%);
            }
            .shell-search.mobile-open input {
                padding-right: 46px !important;
            }
            .workspace-tabs {
                margin: -4px 0 14px;
            }
            .workspace-tabs-mobile-toggle {
                display: flex;
                align-items: center;
                justify-content: space-between;
                width: 100%;
            }
            .workspace-tabs-row {
                display: grid;
                gap: 8px;
                margin-top: 8px;
            }
            .workspace-tabs-row[hidden] {
                display: none !important;
            }
            .workspace-tabs-list {
                display: grid;
                gap: 7px;
                padding: 0;
                max-height: 260px;
                overflow: auto;
            }
            .workspace-tab {
                max-width: none;
                width: 100%;
            }
            .workspace-tabs-clear {
                width: 100%;
            }
            .mobile-table td.row-actions,
            .mobile-table td.document-actions {
                display: flex !important;
                flex-wrap: wrap;
                gap: 7px;
            }
            .mobile-table td.row-actions > .action-menu,
            .mobile-table td.document-actions > .action-menu {
                flex: 1 1 100%;
                margin: 0 !important;
            }
            .mobile-table td.row-actions > .button,
            .mobile-table td.row-actions > button,
            .mobile-table td.row-actions > form,
            .mobile-table td.document-actions > .button,
            .mobile-table td.document-actions > button,
            .mobile-table td.document-actions > form {
                margin: 0 !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body @class(['has-internal-chat' => ($internalChatEnabled ?? config('inventory.internal_chat_enabled')), 'app-shell-v1200'])>
<div class="mobile-backdrop" id="mobile-backdrop"></div>
@php
    $currentUser = auth()->user();
    $homeRouteName = $currentUser?->homeRouteName() ?? 'dashboard';
    $homeUrl = route($homeRouteName);
    $canOpenSystem = $currentUser && (
        $currentUser->canDo('settings', 'view')
        || $currentUser->canDo('templates', 'view')
        || $currentUser->canDo('users', 'view')
        || $currentUser->canDo('files', 'view')
        || $currentUser->isSuperAdmin()
        || $currentUser->canDo('logs', 'view')
    );
    $canOpenProducts = $currentUser && (
        $currentUser->canDo('products', 'view')
        || $currentUser->canDo('product_categories', 'view')
        || $currentUser->canDo('units', 'view')
        || $currentUser->canDo('warranties', 'view')
        || $currentUser->canDo('prices', 'view')
    );
    $canOpenPartners = $currentUser?->canDo('partners', 'view') ?? false;
    $canOpenTrade = $currentUser && (
        $currentUser->canDo('purchase', 'view')
        || $currentUser->canDo('sale', 'view')
        || $currentUser->canDo('quotation', 'view')
    );
    $canOpenShipping = config('inventory.shipping_enabled') && ($currentUser?->canDo('shipping', 'view') ?? false);
    $canOpenInventoryDispositions = $currentUser && (
        $currentUser->canDo('inventory', 'view_quarantine')
        || $currentUser->canDo('inventory', 'manage_defective')
    );
    $inventoryDispositionParameters = array_filter([
        'warehouse_id' => request()->integer('warehouse_id') ?: null,
    ]);
    $canOpenWarehouse = $currentUser && (
        (config('inventory.warehouses_enabled') && $currentUser->canDo('warehouse', 'view'))
        || $currentUser->canDo('inventory', 'view')
        || $currentUser->canDo('inventory', 'edit')
        || $canOpenInventoryDispositions
        || $currentUser->canDo('purchase', 'view')
        || $currentUser->canDo('sale', 'view')
        || $currentUser->canDo('products', 'opening_stock')
        || $currentUser->canDo('products', 'create')
        || (config('inventory.equipment_usage_enabled') && $currentUser->canDo('equipment', 'view'))
        || (! $currentUser->isSalesProfile() && ($currentUser->canDo('reports', 'view') || $currentUser->canDo('inventory', 'view')))
    );
    $canOpenWarranty = config('inventory.warranty_management_enabled')
        && ($currentUser?->canDo('warranty_cases', 'view') ?? false);
    $canOpenTools = $currentUser && (
        $currentUser->canDo('products', 'serial_tools')
        || $currentUser->canDo('products', 'create')
        || $currentUser->canDo('products', 'import')
        || $currentUser->canDo('files', 'view')
    );
    $canOpenAccounting = config('inventory.accounting_enabled')
        && ($currentUser?->canDo('accounting', 'view') ?? false);
@endphp
<aside class="sidebar" id="sidebar" aria-label="{{ __('ui.navigation.primary_navigation') }}">
    <div class="brand">
        <img src="{{ asset(config('inventory.store_logo','images/store-logo.png')) }}" alt="Logo">
        <span>{{ config('inventory.store_name','Inventory') }}</span>
        <button type="button" class="icon-button sidebar-collapse" id="sidebar-collapse" aria-controls="sidebar" aria-expanded="true" aria-label="{{ __('ui.navigation.collapse_navigation') }}" title="{{ __('ui.navigation.collapse_navigation') }}"><x-nav-icon name="menu" /></button>
        <button type="button" class="icon-button sidebar-close" id="sidebar-close" aria-label="{{ __('ui.navigation.close_menu') }}">&times;</button>
    </div>

    <div class="mobile-nav-grid">
        @if($currentUser?->canDo('dashboard', 'view'))
            <button type="button" class="nav-tile" data-nav-panel="dashboard"><span class="nav-tile-icon"><x-nav-icon name="home" /></span><span>{{ __('ui.navigation.overview') }}</span></button>
        @endif
        @if($canOpenProducts)
            <button type="button" class="nav-tile" data-nav-panel="products"><span class="nav-tile-icon"><x-nav-icon name="products" /></span><span>{{ __('ui.navigation.products') }}</span></button>
        @endif
        @if($canOpenPartners)
            <button type="button" class="nav-tile" data-nav-panel="partners"><span class="nav-tile-icon"><x-nav-icon name="partners" /></span><span>{{ __('ui.navigation.partners') }}</span></button>
        @endif
        @if($canOpenTrade)
            <button type="button" class="nav-tile" data-nav-panel="trade"><span class="nav-tile-icon"><x-nav-icon name="trade" /></span><span>{{ __('ui.navigation.trade') }}</span></button>
        @endif
        @if($canOpenShipping)
            <button type="button" class="nav-tile" data-nav-panel="shipping"><span class="nav-tile-icon"><x-nav-icon name="shipping" /></span><span>{{ __('ui.navigation.shipping') }}</span></button>
        @endif
        @if($canOpenWarehouse)
            <button type="button" @class(['nav-tile', 'active' => request()->routeIs('inventory.dispositions.*')]) data-nav-panel="warehouse" aria-expanded="{{ request()->routeIs('inventory.dispositions.*') ? 'true' : 'false' }}"><span class="nav-tile-icon"><x-nav-icon name="warehouse" /></span><span>{{ __('ui.navigation.warehouse') }}</span></button>
        @endif
        @if($canOpenWarranty)
            <button type="button" class="nav-tile" data-nav-panel="warranty"><span class="nav-tile-icon"><x-nav-icon name="warranty" /></span><span>{{ __('ui.navigation.warranty') }}</span></button>
        @endif
        @if($canOpenTools)
            <button type="button" class="nav-tile" data-nav-panel="tools"><span class="nav-tile-icon"><x-nav-icon name="tools" /></span><span>{{ __('ui.navigation.tools') }}</span></button>
        @endif
        @if($canOpenAccounting)
            <button type="button" class="nav-tile" data-nav-panel="accounting"><span class="nav-tile-icon"><x-nav-icon name="accounting" /></span><span>{{ __('ui.navigation.accounting') }}</span></button>
        @endif
        @if($canOpenSystem)
            <button type="button" class="nav-tile" data-nav-panel="system"><span class="nav-tile-icon"><x-nav-icon name="system" /></span><span>{{ __('ui.navigation.system') }}</span></button>
        @endif
    </div>

    <div class="mobile-nav-panels">
        @if($currentUser?->canDo('dashboard', 'view'))
            <div class="mobile-nav-panel" data-panel="dashboard">
                <a href="{{ route('dashboard') }}">{{ __('ui.navigation.dashboard') }}</a>
                <a href="{{ route('guide.index') }}">{{ __('ui.navigation.user_guide') }}</a>
            </div>
        @endif
        @if($canOpenProducts)
        <div class="mobile-nav-panel" data-panel="products">
            @if($currentUser?->canDo('products', 'view'))<a href="{{ route('products.index') }}">{{ __('ui.navigation.products') }}</a>@endif
            @if($currentUser?->canDo('product_categories', 'view'))<a href="{{ route('master.index','categories') }}">{{ __('ui.navigation.product_categories') }}</a>@endif
            @if(config('inventory.vat_enabled') && $currentUser?->canDo('product_categories', 'view'))<a href="{{ route('vat-taxes.index') }}">{{ __('ui.navigation.vat_taxes') }}</a>@endif
            @if($currentUser?->canDo('units', 'view'))<a href="{{ route('master.index','units') }}">{{ __('ui.navigation.units') }}</a>@endif
            @if($currentUser?->canDo('warranties', 'view'))<a href="{{ route('master.index','warranties') }}">{{ __('ui.navigation.store_warranties') }}</a>@endif
            @if($currentUser?->canDo('prices', 'view'))<a href="{{ route('prices.index') }}">{{ __('ui.navigation.prices') }}</a>@endif
        </div>
        @endif
        @if($canOpenPartners)
        <div class="mobile-nav-panel" data-panel="partners">
            @if($currentUser?->canDo('partners', 'view'))
                <a href="{{ route('partners.index') }}">{{ __('ui.navigation.all_partners') }}</a>
                <a href="{{ route('partners.index',['role'=>'customer']) }}">{{ __('ui.navigation.customers') }}</a>
                <a href="{{ route('partners.index',['role'=>'supplier']) }}">{{ __('ui.navigation.suppliers') }}</a>
            @endif
        </div>
        @endif
        @if($canOpenTrade)
        <div class="mobile-nav-panel" data-panel="trade">
            @if($currentUser?->canDo('purchase', 'view'))<a href="{{ route('documents.purchase.index') }}">{{ __('ui.navigation.purchase') }}</a>@endif
            @if($currentUser?->canDo('sale', 'view'))<a href="{{ route('documents.sale.index') }}">{{ __('ui.navigation.sale') }}</a>@endif
            @if($currentUser?->canDo('quotation', 'view'))<a href="{{ route('documents.quotation.index') }}">{{ __('ui.navigation.quotation') }}</a>@endif
        </div>
        @endif
        @if($canOpenShipping)
            <div class="mobile-nav-panel" data-panel="shipping">
                <a href="{{ route('shipping.index') }}">{{ __('ui.navigation.shipping_methods') }}</a>
            </div>
        @endif
        @if($canOpenWarehouse)
        <div @class(['mobile-nav-panel', 'active' => request()->routeIs('inventory.dispositions.*')]) data-panel="warehouse">
            @if(config('inventory.warehouses_enabled') && $currentUser?->canDo('warehouse', 'view'))
                <a href="{{ route('warehouses.index') }}">{{ __('ui.navigation.warehouse_management') }}</a>
            @endif
            @if($currentUser?->canDo('inventory', 'view'))<a href="{{ route('inventory.index') }}">{{ __('ui.navigation.inventory') }}</a>@endif
            @if($canOpenInventoryDispositions)<a href="{{ route('inventory.dispositions.index', $inventoryDispositionParameters) }}" @if(request()->routeIs('inventory.dispositions.*')) aria-current="page" @endif>{{ __('ui.navigation.inspection_and_defective_stock') }}</a>@endif
            @if($currentUser?->canDo('inventory', 'edit'))<a href="{{ route('inventory.serial.metadata.index') }}">{{ __('serial_metadata.open_page') }}</a>@endif
            @if($currentUser?->canDo('purchase', 'view') || $currentUser?->canDo('sale', 'view'))<a href="{{ route('inventory-returns.index') }}">{{ __('ui.inventory_returns.list_title') }}</a>@endif
            @if($currentUser?->canDo('products', 'opening_stock') || $currentUser?->canDo('products', 'create'))<a href="{{ route('products.opening-stock') }}">{{ __('ui.navigation.opening_stock') }}</a>@endif
            @if(config('inventory.warehouses_enabled') && $currentUser?->canDo('warehouse', 'view'))
                <a href="{{ route('warehouse-transfers.index') }}">{{ __('ui.navigation.warehouse_transfers') }}</a>
            @endif
            @if(config('inventory.equipment_usage_enabled') && $currentUser?->canDo('equipment', 'view'))
                <a href="{{ route('equipment.index') }}">{{ __('ui.navigation.equipment') }}</a>
            @endif
            @if(! $currentUser?->isSalesProfile() && ($currentUser?->canDo('reports', 'view') || $currentUser?->canDo('inventory', 'view')))<a href="{{ route('reports.index', ['type' => 'inventory']) }}">{{ __('ui.navigation.inventory_report') }}</a>@endif
        </div>
        @endif
        @if($canOpenWarranty)
            <div class="mobile-nav-panel" data-panel="warranty">
                @if($currentUser?->canDo('warranty_cases', 'view'))<a href="{{ route('warranty-cases.index') }}">{{ __('ui.navigation.warranty_management') }}</a>@endif
                @if($currentUser?->canDo('warranty_cases', 'view'))<a href="{{ route('warranty.index') }}">{{ __('ui.navigation.warranty_lookup') }}</a>@endif
                @if($currentUser?->canDo('warranty_cases', 'view'))
                    <a href="{{ route('reports.index', ['type' => 'warranty']) }}">{{ __('ui.navigation.warranty_report') }}</a>
                @endif
            </div>
        @endif
        @if($canOpenTools)
        <div class="mobile-nav-panel" data-panel="tools">
            @if($currentUser?->canDo('products', 'serial_tools') || $currentUser?->canDo('products', 'create'))<a href="{{ route('serials.index') }}">{{ __('ui.navigation.serial_tools') }}</a>@endif
            @if($currentUser?->canDo('products', 'import'))<a href="{{ route('products.import') }}">{{ __('ui.navigation.product_import') }}</a>@endif
            @if($currentUser?->canDo('files', 'view'))<a href="{{ route('files.index') }}">{{ __('ui.navigation.files') }}</a>@endif
        </div>
        @endif
        @if($canOpenAccounting)
            <div class="mobile-nav-panel" data-panel="accounting">
                <a href="{{ route('accounting.index') }}">{{ __('ui.navigation.accounting_overview') }}</a>
                <a href="{{ route('accounting.index',['document'=>'debts']) }}">{{ __('ui.navigation.debt_payments') }}</a>
                @if($currentUser?->canDo('accounting', 'view'))<a href="{{ route('reports.index', ['type' => 'cashflow']) }}">{{ __('ui.navigation.cashflow_report') }}</a>@endif
                @if(config('inventory.vat_enabled'))<a href="{{ route('tax-reports.index') }}">{{ __('ui.navigation.vat_report') }}</a>@endif
            </div>
        @endif
        @if($canOpenSystem)
            <div class="mobile-nav-panel" data-panel="system">
                @if($currentUser?->canDo('settings', 'view'))<a href="{{ route('settings.edit') }}">{{ __('ui.navigation.settings') }}</a>@endif
                @if($currentUser?->canDo('templates', 'view'))<a href="{{ route('templates.edit') }}">{{ __('ui.navigation.trade_templates') }}</a>@endif
                @if($currentUser?->canDo('templates', 'view'))<a href="{{ route('warranty-templates.edit') }}">{{ __('ui.navigation.warranty_templates') }}</a>@endif
                @if($currentUser?->canDo('users', 'view'))<a href="{{ route('users.index') }}">{{ __('ui.navigation.accounts') }}</a>@endif
                @if($currentUser?->isSuperAdmin())<a href="{{ route('system.updates') }}">{{ __('ui.navigation.system_updates') }}</a>@endif
                @if($currentUser?->canDo('logs', 'view'))<a href="{{ route('audit.activity') }}">{{ __('ui.navigation.activity_logs') }}</a>@endif
                @if($currentUser?->canDo('logs', 'view'))<a href="{{ route('audit.logins') }}">{{ __('ui.navigation.login_logs') }}</a>@endif
                @if($currentUser?->canDo('updates', 'view'))<a href="{{ route('system.info') }}">{{ __('ui.navigation.system_info') }}</a>@endif
            </div>
        @endif
    </div>

    <nav>
        @if($currentUser?->canDo('dashboard', 'view'))<a class="nav-direct" href="{{ route('dashboard') }}"><x-nav-icon name="home" /><span>{{ __('ui.navigation.dashboard') }}</span></a>@endif
        <a class="nav-direct" href="{{ route('guide.index') }}"><x-nav-icon name="help" /><span>{{ __('ui.navigation.user_guide') }}</span></a>
        @if($canOpenProducts)
        <details class="nav-group" data-nav-group="products">
            <summary><x-nav-icon name="products" /><span>{{ __('ui.navigation.products') }}</span><span class="nav-chevron" aria-hidden="true"></span></summary>
            @if($currentUser?->canDo('products', 'view'))<a href="{{ route('products.index') }}">{{ __('ui.navigation.products') }}</a>@endif
            @if($currentUser?->canDo('product_categories', 'view'))<a href="{{ route('master.index','categories') }}">{{ __('ui.navigation.product_categories') }}</a>@endif
            @if(config('inventory.vat_enabled') && $currentUser?->canDo('product_categories', 'view'))<a href="{{ route('vat-taxes.index') }}">{{ __('ui.navigation.vat_taxes') }}</a>@endif
            @if($currentUser?->canDo('units', 'view'))<a href="{{ route('master.index','units') }}">{{ __('ui.navigation.units') }}</a>@endif
            @if($currentUser?->canDo('warranties', 'view'))<a href="{{ route('master.index','warranties') }}">{{ __('ui.navigation.store_warranties') }}</a>@endif
            @if($currentUser?->canDo('prices', 'view'))<a href="{{ route('prices.index') }}">{{ __('ui.navigation.prices') }}</a>@endif
        </details>
        @endif
        @if($canOpenPartners)
        <details class="nav-group" data-nav-group="partners">
            <summary><x-nav-icon name="partners" /><span>{{ __('ui.navigation.partners') }}</span><span class="nav-chevron" aria-hidden="true"></span></summary>
            @if($currentUser?->canDo('partners', 'view'))
                <a href="{{ route('partners.index') }}">{{ __('ui.navigation.all_partners') }}</a>
                <a href="{{ route('partners.index',['role'=>'customer']) }}">{{ __('ui.navigation.customers') }}</a>
                <a href="{{ route('partners.index',['role'=>'supplier']) }}">{{ __('ui.navigation.suppliers') }}</a>
            @endif
        </details>
        @endif
        @if($canOpenTrade)
        <details class="nav-group" data-nav-group="trade">
            <summary><x-nav-icon name="trade" /><span>{{ __('ui.navigation.trade') }}</span><span class="nav-chevron" aria-hidden="true"></span></summary>
            @if($currentUser?->canDo('purchase', 'view'))<a href="{{ route('documents.purchase.index') }}">{{ __('ui.navigation.purchase') }}</a>@endif
            @if($currentUser?->canDo('sale', 'view'))<a href="{{ route('documents.sale.index') }}">{{ __('ui.navigation.sale') }}</a>@endif
            @if($currentUser?->canDo('quotation', 'view'))<a href="{{ route('documents.quotation.index') }}">{{ __('ui.navigation.quotation') }}</a>@endif
        </details>
        @endif
        @if($canOpenShipping)
            <details class="nav-group" data-nav-group="shipping">
                <summary><x-nav-icon name="shipping" /><span>{{ __('ui.navigation.shipping') }}</span><span class="nav-chevron" aria-hidden="true"></span></summary>
                <a href="{{ route('shipping.index') }}">{{ __('ui.navigation.shipping_methods') }}</a>
            </details>
        @endif
        @if($canOpenWarehouse)
        <details class="nav-group" data-nav-group="warehouse" @if(request()->routeIs('inventory.dispositions.*')) open @endif>
            <summary><x-nav-icon name="warehouse" /><span>{{ __('ui.navigation.warehouse') }}</span><span class="nav-chevron" aria-hidden="true"></span></summary>
            @if(config('inventory.warehouses_enabled') && $currentUser?->canDo('warehouse', 'view'))
                <a href="{{ route('warehouses.index') }}">{{ __('ui.navigation.warehouse_management') }}</a>
            @endif
            @if($currentUser?->canDo('inventory', 'view'))<a href="{{ route('inventory.index') }}">{{ __('ui.navigation.inventory') }}</a>@endif
            @if($canOpenInventoryDispositions)<a href="{{ route('inventory.dispositions.index', $inventoryDispositionParameters) }}" @if(request()->routeIs('inventory.dispositions.*')) aria-current="page" @endif>{{ __('ui.navigation.inspection_and_defective_stock') }}</a>@endif
            @if($currentUser?->canDo('inventory', 'edit'))<a href="{{ route('inventory.serial.metadata.index') }}">{{ __('serial_metadata.open_page') }}</a>@endif
            @if($currentUser?->canDo('purchase', 'view') || $currentUser?->canDo('sale', 'view'))<a href="{{ route('inventory-returns.index') }}">{{ __('ui.inventory_returns.list_title') }}</a>@endif
            @if($currentUser?->canDo('products', 'opening_stock') || $currentUser?->canDo('products', 'create'))<a href="{{ route('products.opening-stock') }}">{{ __('ui.navigation.opening_stock') }}</a>@endif
            @if(config('inventory.warehouses_enabled') && $currentUser?->canDo('warehouse', 'view'))
                <a href="{{ route('warehouse-transfers.index') }}">{{ __('ui.navigation.warehouse_transfers') }}</a>
            @endif
            @if(config('inventory.equipment_usage_enabled') && $currentUser?->canDo('equipment', 'view'))
                <a href="{{ route('equipment.index') }}">{{ __('ui.navigation.equipment') }}</a>
            @endif
            @if(! $currentUser?->isSalesProfile() && ($currentUser?->canDo('reports', 'view') || $currentUser?->canDo('inventory', 'view')))<a href="{{ route('reports.index', ['type' => 'inventory']) }}">{{ __('ui.navigation.inventory_report') }}</a>@endif
        </details>
        @endif
        @if($canOpenWarranty)
            <details class="nav-group" data-nav-group="warranty">
                <summary><x-nav-icon name="warranty" /><span>{{ __('ui.navigation.warranty') }}</span><span class="nav-chevron" aria-hidden="true"></span></summary>
                @if($currentUser?->canDo('warranty_cases', 'view'))<a href="{{ route('warranty-cases.index') }}">{{ __('ui.navigation.warranty_management') }}</a>@endif
                @if($currentUser?->canDo('warranty_cases', 'view'))<a href="{{ route('warranty.index') }}">{{ __('ui.navigation.warranty_lookup') }}</a>@endif
                @if($currentUser?->canDo('warranty_cases', 'view'))
                    <a href="{{ route('reports.index', ['type' => 'warranty']) }}">{{ __('ui.navigation.warranty_report') }}</a>
                @endif
            </details>
        @endif
        @if($canOpenTools)
        <details class="nav-group" data-nav-group="tools">
            <summary><x-nav-icon name="tools" /><span>{{ __('ui.navigation.tools') }}</span><span class="nav-chevron" aria-hidden="true"></span></summary>
            @if($currentUser?->canDo('products', 'serial_tools') || $currentUser?->canDo('products', 'create'))<a href="{{ route('serials.index') }}">{{ __('ui.navigation.serial_tools') }}</a>@endif
            @if($currentUser?->canDo('products', 'import'))<a href="{{ route('products.import') }}">{{ __('ui.navigation.product_import') }}</a>@endif
            @if($currentUser?->canDo('files', 'view'))<a href="{{ route('files.index') }}">{{ __('ui.navigation.files') }}</a>@endif
        </details>
        @endif
        @if($canOpenAccounting)
            <details class="nav-group" data-nav-group="accounting">
                <summary><x-nav-icon name="accounting" /><span>{{ __('ui.navigation.accounting') }}</span><span class="nav-chevron" aria-hidden="true"></span></summary>
                <a href="{{ route('accounting.index') }}">{{ __('ui.navigation.accounting_overview') }}</a>
                <a href="{{ route('accounting.index',['document'=>'debts']) }}">{{ __('ui.navigation.debt_payments') }}</a>
                @if($currentUser?->canDo('accounting', 'view'))<a href="{{ route('reports.index', ['type' => 'cashflow']) }}">{{ __('ui.navigation.cashflow_report') }}</a>@endif
                @if(config('inventory.vat_enabled'))<a href="{{ route('tax-reports.index') }}">{{ __('ui.navigation.vat_report') }}</a>@endif
            </details>
        @endif
        @if($canOpenSystem)
            <details class="nav-group" data-nav-group="system">
                <summary><x-nav-icon name="system" /><span>{{ __('ui.navigation.system') }}</span><span class="nav-chevron" aria-hidden="true"></span></summary>
                @if($currentUser?->canDo('settings', 'view'))<a href="{{ route('settings.edit') }}">{{ __('ui.navigation.settings') }}</a>@endif
                @if($currentUser?->canDo('templates', 'view'))<a href="{{ route('templates.edit') }}">{{ __('ui.navigation.trade_templates') }}</a>@endif
                @if($currentUser?->canDo('templates', 'view'))<a href="{{ route('warranty-templates.edit') }}">{{ __('ui.navigation.warranty_templates') }}</a>@endif
                @if($currentUser?->canDo('users', 'view'))<a href="{{ route('users.index') }}">{{ __('ui.navigation.accounts') }}</a>@endif
                @if($currentUser?->isSuperAdmin())<a href="{{ route('system.updates') }}">{{ __('ui.navigation.system_updates') }}</a>@endif
                @if($currentUser?->canDo('logs', 'view'))<a href="{{ route('audit.activity') }}">{{ __('ui.navigation.activity_logs') }}</a>@endif
                @if($currentUser?->canDo('logs', 'view'))<a href="{{ route('audit.logins') }}">{{ __('ui.navigation.login_logs') }}</a>@endif
                @if($currentUser?->canDo('updates', 'view'))<a href="{{ route('system.info') }}">{{ __('ui.navigation.system_info') }}</a>@endif
            </details>
        @endif
    </nav>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="link-button nav-logout"><x-nav-icon name="logout" /><span>{{ __('ui.navigation.logout') }}</span></button>
    </form>
</aside>

<main class="main">
    <header class="app-header">
        <?php
            $routeName = request()->route()?->getName();
            $routeParams = request()->route()?->parameters() ?? [];
            $backUrl = $homeUrl;
            if (str_starts_with((string) $routeName, 'documents.')) {
                $backUrl = route('documents.index', $routeParams['type'] ?? 'sale');
            } elseif (str_starts_with((string) $routeName, 'warranty-cases.')) {
                $backUrl = route('warranty-cases.index');
            } elseif (str_starts_with((string) $routeName, 'warranty-templates.')) {
                $backUrl = route('warranty-cases.index');
            } elseif (str_starts_with((string) $routeName, 'templates.')) {
                $backUrl = route('settings.edit');
            } elseif (str_starts_with((string) $routeName, 'guide.')) {
                $backUrl = $homeUrl;
            } elseif (str_starts_with((string) $routeName, 'partners.')) {
                $backUrl = route('partners.index');
            } elseif (str_starts_with((string) $routeName, 'products.')) {
                $backUrl = route('products.index');
            } elseif (str_starts_with((string) $routeName, 'inventory.')) {
                $backUrl = route('inventory.index');
            } elseif (str_starts_with((string) $routeName, 'warehouse-transfers.')) {
                $backUrl = route('warehouse-transfers.index');
            } elseif (str_starts_with((string) $routeName, 'shipping.')) {
                $backUrl = route('shipping.index');
            } elseif (str_starts_with((string) $routeName, 'equipment.')) {
                $backUrl = route('equipment.index');
            }
        ?>
        <div class="header-title">
            <button type="button" class="icon-button menu-toggle" id="menu-toggle" aria-label="{{ __('ui.navigation.open_menu') }}" aria-controls="sidebar" aria-expanded="false"><x-nav-icon name="menu" /></button>
            <a class="icon-button back-button" id="back-button" href="{{ $backUrl ?? $homeUrl }}" aria-label="{{ __('ui.navigation.previous_feature') }}"><x-nav-icon name="back" /></a>
            <strong class="header-page-title" title="@yield('title')" aria-label="@yield('title')"><span class="header-page-title-text">@yield('title')</span></strong>
        </div>
        <form class="shell-search" id="global-search" role="search" data-search-url="{{ route('global-search') }}">
            <label class="sr-only" for="global-search-input">{{ __('ui.screen_copy.global_search_label') }}</label>
                <span class="shell-search-icon" aria-hidden="true"><x-nav-icon name="search" /></span>
            <input id="global-search-input" name="q" type="search" placeholder="{{ __('ui.screen_copy.global_search_placeholder') }}" aria-label="{{ __('ui.screen_copy.global_search_label') }}" aria-controls="global-search-results" aria-expanded="false" autocomplete="off">
            <button type="button" class="mobile-code-scan-trigger" id="global-search-camera" aria-label="{{ __('ui.screen_copy.scan_qr_barcode') }}" title="{{ __('ui.screen_copy.scan_qr_barcode') }}"></button>
            <div class="shell-search-results" id="global-search-results" role="listbox" aria-label="{{ __('ui.screen_copy.search_results') }}" hidden></div>
        </form>
        <div class="header-tools">
            @php($nextLocale = app()->getLocale() === 'vi' ? 'en' : 'vi')
            <button type="button" class="icon-button mobile-search-toggle" id="mobile-search-toggle" aria-label="{{ __('ui.screen_copy.global_search_label') }}" aria-controls="global-search" aria-expanded="false"><x-nav-icon name="search" /></button>
            <div class="header-utility-menu" data-open="0">
                <button type="button" class="header-utility-toggle" id="header-utility-toggle" aria-label="{{ __('ui.navigation.more_header_actions') }}" title="{{ __('ui.navigation.more_header_actions') }}" aria-controls="header-utility-content" aria-expanded="false"><span aria-hidden="true">&#8942;</span></button>
                <div class="header-utility-content" id="header-utility-content">
                    <button type="button" class="theme-toggle" id="theme-toggle" aria-label="{{ __('ui.navigation.toggle_theme') }}" title="{{ __('ui.navigation.theme_title') }}">
                        <span class="theme-icon">&#9679;</span><span class="theme-label">{{ __('ui.navigation.dark') }}</span>
                    </button>
                    <form method="POST" action="{{ route('locale.update') }}" class="header-locale-form">
                        @csrf
                        <input type="hidden" name="locale" value="{{ $nextLocale }}">
                        <input type="hidden" name="return_to" value="{{ url()->full() }}">
                        <button type="submit" class="locale-toggle" lang="{{ $nextLocale }}" aria-label="{{ __('ui.navigation.switch_language_to', ['language' => $nextLocale === 'vi' ? __('ui.navigation.language_vietnamese') : __('ui.navigation.language_english')]) }}" title="{{ __('ui.navigation.switch_language_to', ['language' => $nextLocale === 'vi' ? __('ui.navigation.language_vietnamese') : __('ui.navigation.language_english')]) }}">{{ strtoupper($nextLocale) }}</button>
                    </form>
                    <button type="button" class="icon-button notification-sound-toggle" id="notification-sound-toggle"
                            aria-pressed="true"
                            aria-label="{{ __('ui.notifications.disable_sound') }}"
                            title="{{ __('ui.notifications.sound_on') }}">
                        <span aria-hidden="true" id="notification-sound-icon">&#128266;</span>
                    </button>
                </div>
            </div>
            <details class="notification">
                <summary title="{{ __('ui.notifications.title') }}">{{ __('ui.notifications.title') }} <b>{{ $unreadNotificationCount }}</b></summary>
                <div class="notification-menu">
                    <div class="notification-actions">
                        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf @method('PATCH')<button type="submit">{{ __('ui.notifications.mark_all_read') }}</button></form>
                        @if($currentUser?->canDo('logs', 'delete'))
                            <form method="POST" action="{{ route('notifications.clear') }}" onsubmit="return confirm(@js(__('ui.notifications.clear_confirm')))">@csrf<button type="submit">{{ __('ui.notifications.clear_old') }}</button></form>
                        @endif
                    </div>
                    @forelse($systemNotifications as $notice)
                        <article class="notification-item {{ $notice->read_at ? '' : 'unread' }}">
                            <a href="{{ route('notifications.open',$notice) }}" data-workspace-target="{{ $notice->url }}"><strong>{{ $notice->title }}</strong><span>{{ $notice->message }}</span></a>
                            <div class="notification-item-actions">
                                @unless($notice->read_at)
                                    <form method="POST" action="{{ route('notifications.read',$notice) }}">@csrf @method('PATCH')<button type="submit">{{ __('ui.notifications.mark_read') }}</button></form>
                                @endunless
                                @if($currentUser?->canDo('logs', 'delete'))
                                    <form method="POST" action="{{ route('notifications.destroy',$notice) }}">@csrf<button type="submit">{{ __('ui.actions.delete') }}</button></form>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p>{{ __('ui.notifications.empty') }}</p>
                    @endforelse
                </div>
            </details>
            <span class="user-summary">{{ auth()->user()->name }} · {{ auth()->user()->roleLabel() }}</span>
        </div>
    </header>

    <section class="workspace-tabs" id="workspace-tabs" data-current-title="@yield('title')" data-home-url="{{ $homeUrl }}" data-scope="{{ url('/') }}" data-user-id="{{ auth()->id() }}" data-reopen-url="{{ session('workspace_reopen_url') }}" aria-label="{{ __('ui.workspace.label') }}">
        <button type="button" class="workspace-tabs-mobile-toggle" id="workspace-tabs-mobile-toggle" aria-controls="workspace-tabs-row" aria-expanded="false">
            {{ __('ui.workspace.recent_tabs') }} <span id="workspace-tabs-count">0</span>
        </button>
        <div class="workspace-tabs-row" id="workspace-tabs-row">
            <div class="workspace-tabs-list" id="workspace-tabs-list" role="list">
                <div class="workspace-tab is-active" role="listitem">
                    <a href="{{ request()->getRequestUri() }}" title="@yield('title')">@yield('title')</a>
                </div>
            </div>
            <button type="button" class="workspace-tabs-clear" id="workspace-tabs-clear" hidden>{{ __('ui.workspace.close_other_tabs') }}</button>
        </div>
    </section>

    @if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="alert error">{{ session('warning') }}</div>@endif
    @if($errors->any())
        <div class="alert error"><strong>{{ __('ui.errors.cannot_save') }}</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('content')

</main>

<div class="mobile-floating-dock" id="mobile-floating-dock" data-user-id="{{ auth()->id() }}" aria-label="{{ __('ui.screen_copy.quick_navigation') }}">
    @if($internalChatEnabled ?? config('inventory.internal_chat_enabled'))
        @include('chat.widget')
    @endif
    @include('assistant.widget')
</div>

<nav class="mobile-bottom-nav" aria-label="{{ __('ui.screen_copy.quick_navigation') }}">
    @if($currentUser?->canDo('dashboard', 'view'))
        <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><x-nav-icon name="home" /><span>{{ __('ui.navigation.home') }}</span></a>
    @endif
    @if($currentUser?->canDo('sale', 'view'))
        <a href="{{ route('documents.sale.index') }}" @if(request()->routeIs('documents.sale.*')) aria-current="page" @endif><x-nav-icon name="trade" /><span>{{ __('ui.navigation.sales_short') }}</span></a>
    @endif
    @if($currentUser?->canDo('inventory', 'view'))
        <a href="{{ route('inventory.index') }}" @if(request()->routeIs('inventory.*')) aria-current="page" @endif><x-nav-icon name="warehouse" /><span>{{ __('ui.navigation.inventory_short') }}</span></a>
    @endif
    @if(config('inventory.warranty_management_enabled') && $currentUser?->canDo('warranty_cases', 'view'))
        <a href="{{ route('warranty-cases.index') }}" @if(request()->routeIs('warranty-cases.*')) aria-current="page" @endif><x-nav-icon name="warranty" /><span>{{ __('ui.navigation.warranty_short') }}</span></a>
    @endif
    <button type="button" id="mobile-bottom-menu" aria-label="{{ __('ui.navigation.open_menu') }}" aria-controls="sidebar" aria-expanded="false"><x-nav-icon name="menu" /><span>{{ __('ui.navigation.menu') }}</span></button>
</nav>

<dialog id="session-conflict-dialog" class="session-conflict-dialog">
    <div class="dialog-header"><h2>{{ __('ui.session_conflict.title') }}</h2></div>
    <div class="dialog-body">
        <p>{!! __('ui.session_conflict.message', ['ip' => '<strong id="conflict-ip"></strong>']) !!}</p>
        <p>{!! __('ui.session_conflict.countdown', ['seconds' => '<strong id="conflict-countdown">20</strong>']) !!}</p>
        <div class="actions">
            <button type="button" id="conflict-reject">{{ __('ui.session_conflict.reject') }}</button>
            <button type="button" class="primary" id="conflict-approve">{{ __('ui.session_conflict.approve') }}</button>
        </div>
    </div>
</dialog>
<script>
window.sessionConflictConfig = {
    pendingUrl: @json(route('session-conflict.pending')),
    approveBase: @json(url('/session-conflict')),
    csrf: @json(csrf_token()),
    loginUrl: @json(route('login'))
};
window.inventoryNotificationI18n = <?php echo json_encode([
    'soundOn' => __('ui.notifications.sound_on'),
    'soundOff' => __('ui.notifications.sound_off'),
    'enableSound' => __('ui.notifications.enable_sound'),
    'disableSound' => __('ui.notifications.disable_sound'),
    'chat' => __('ui.chat.title'),
    'newLogin' => __('ui.session_conflict.title'),
], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG); ?>;
window.inventoryUiI18n = <?php echo json_encode([
    'themeLight' => __('ui.screen_copy.theme_light'),
    'themeDark' => __('ui.screen_copy.theme_dark'),
    'expandNavigation' => __('ui.screen_copy.expand_navigation'),
    'collapseNavigation' => __('ui.screen_copy.collapse_navigation'),
    'openGlobalSearch' => __('ui.screen_copy.open_global_search'),
    'closeGlobalSearch' => __('ui.screen_copy.close_global_search'),
    'globalSearchEmpty' => __('ui.screen_copy.global_search_empty'),
    'globalSearchError' => __('ui.screen_copy.global_search_error'),
    'closeTab' => __('ui.screen_copy.close_tab', ['title' => ':title']),
    'phoneNumberInvalid' => __('ui.screen_copy.phone_number_invalid'),
    'scanCodeSearch' => __('ui.screen_copy.scan_code_search'),
    'searchingCode' => __('ui.screen_copy.searching_code', ['value' => ':value']),
    'currentPage' => __('ui.screen_copy.current_page'),
    'taxCodeInvalid' => __('ui.screen_copy.tax_code_invalid'),
    'taxLookupLoading' => __('ui.screen_copy.tax_lookup_loading'),
    'taxLookupSource' => __('ui.screen_copy.tax_lookup_source', ['source' => ':source']),
    'taxLookupSourceFallback' => __('ui.screen_copy.tax_lookup_source_fallback'),
    'taxLookupOfficial' => __('ui.screen_copy.tax_lookup_official'),
    'taxLookupFailed' => __('ui.screen_copy.tax_lookup_failed'),
], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG); ?>;
window.inventoryScannerI18n = @json(__('ui.scanner'), JSON_UNESCAPED_UNICODE);
</script>
<script src="{{ asset('js/mobile-code-scanner.js') }}?v={{ $assetVersion('js/mobile-code-scanner.js') }}"
        data-zxing-url="{{ asset('vendor/zxing-browser/zxing-browser.min.js') }}?v={{ $assetVersion('vendor/zxing-browser/zxing-browser.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}?v={{ $assetVersion('js/app.js') }}"></script>
<script src="{{ asset('js/assistant.js') }}?v={{ $assetVersion('js/assistant.js') }}" defer></script>
@stack('scripts')
</body>
</html>
