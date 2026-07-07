<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title','Inventory')</title>
    <?php $appIcon = asset(config('inventory.store_logo','images/store-logo.png')); ?>
    <link rel="icon" href="{{ $appIcon }}">
    <link rel="apple-touch-icon" href="{{ $appIcon }}">
    <script>document.documentElement.dataset.theme=localStorage.getItem('inventory-theme')||'light';</script>
    @php
        $assetVersion = static function (string $path): string {
            $fullPath = public_path($path);
            return is_file($fullPath) ? substr(sha1_file($fullPath), 0, 12) : (string) config('inventory.version');
        };
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $assetVersion('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}?v={{ $assetVersion('css/features.css') }}">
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
        @media (max-width: 700px) {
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
<body>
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
        || $currentUser->canDo('updates', 'view')
        || $currentUser->canDo('logs', 'view')
    );
@endphp
<aside class="sidebar" id="sidebar">
    <div class="brand">
        <img src="{{ asset(config('inventory.store_logo','images/store-logo.png')) }}" alt="Logo">
        <span>{{ config('inventory.store_name','Inventory') }}</span>
        <button type="button" class="icon-button sidebar-close" id="sidebar-close" aria-label="{{ __('ui.navigation.close_menu') }}">&times;</button>
    </div>

    <div class="mobile-nav-grid">
        @if($currentUser?->canDo('dashboard', 'view'))
            <button type="button" class="nav-tile" data-nav-panel="dashboard"><span>&#8962;</span>{{ __('ui.navigation.overview') }}</button>
        @endif
        <button type="button" class="nav-tile" data-nav-panel="products"><span>&#9638;</span>{{ __('ui.navigation.products') }}</button>
        <button type="button" class="nav-tile" data-nav-panel="partners"><span>&#9678;</span>{{ __('ui.navigation.partners') }}</button>
        <button type="button" class="nav-tile" data-nav-panel="trade"><span>&#8644;</span>{{ __('ui.navigation.trade') }}</button>
        @if(config('inventory.shipping_enabled'))
            <button type="button" class="nav-tile" data-nav-panel="shipping"><span>&#8610;</span>{{ __('ui.navigation.shipping') }}</button>
        @endif
        <button type="button" class="nav-tile" data-nav-panel="warehouse"><span>&#9633;</span>{{ __('ui.navigation.warehouse') }}</button>
        @if(config('inventory.warranty_management_enabled'))
            <button type="button" class="nav-tile" data-nav-panel="warranty"><span>&#10003;</span>{{ __('ui.navigation.warranty') }}</button>
        @endif
        <button type="button" class="nav-tile" data-nav-panel="tools"><span>&#9671;</span>{{ __('ui.navigation.tools') }}</button>
        @if(config('inventory.accounting_enabled') && $currentUser?->canDo('accounting', 'view'))
            <button type="button" class="nav-tile" data-nav-panel="accounting"><span>&#8363;</span>{{ __('ui.navigation.accounting') }}</button>
        @endif
        @if($canOpenSystem)
            <button type="button" class="nav-tile" data-nav-panel="system"><span>&#9881;</span>{{ __('ui.navigation.system') }}</button>
        @endif
    </div>

    <div class="mobile-nav-panels">
        @if($currentUser?->canDo('dashboard', 'view'))
            <div class="mobile-nav-panel" data-panel="dashboard">
                <a href="{{ route('dashboard') }}">{{ __('ui.navigation.dashboard') }}</a>
                <a href="{{ route('guide.index') }}">{{ __('ui.navigation.user_guide') }}</a>
            </div>
        @endif
        <div class="mobile-nav-panel" data-panel="products">
            @if($currentUser?->canDo('products', 'view'))<a href="{{ route('products.index') }}">{{ __('ui.navigation.products') }}</a>@endif
            @if($currentUser?->canDo('product_categories', 'view'))<a href="{{ route('master.index','categories') }}">{{ __('ui.navigation.product_categories') }}</a>@endif
            @if(config('inventory.vat_enabled') && $currentUser?->canDo('product_categories', 'view'))<a href="{{ route('vat-taxes.index') }}">{{ __('ui.navigation.vat_taxes') }}</a>@endif
            @if($currentUser?->canDo('units', 'view'))<a href="{{ route('master.index','units') }}">{{ __('ui.navigation.units') }}</a>@endif
            @if($currentUser?->canDo('warranties', 'view'))<a href="{{ route('master.index','warranties') }}">{{ __('ui.navigation.store_warranties') }}</a>@endif
            @if($currentUser?->canDo('prices', 'view'))<a href="{{ route('prices.index') }}">{{ __('ui.navigation.prices') }}</a>@endif
        </div>
        <div class="mobile-nav-panel" data-panel="partners">
            @if($currentUser?->canDo('partners', 'view'))
                <a href="{{ route('partners.index') }}">{{ __('ui.navigation.all_partners') }}</a>
                <a href="{{ route('partners.index',['role'=>'customer']) }}">{{ __('ui.navigation.customers') }}</a>
                <a href="{{ route('partners.index',['role'=>'supplier']) }}">{{ __('ui.navigation.suppliers') }}</a>
            @endif
        </div>
        <div class="mobile-nav-panel" data-panel="trade">
            @if($currentUser?->canDo('purchase', 'view'))<a href="{{ route('documents.purchase.index') }}">{{ __('ui.navigation.purchase') }}</a>@endif
            @if($currentUser?->canDo('sale', 'view'))<a href="{{ route('documents.sale.index') }}">{{ __('ui.navigation.sale') }}</a>@endif
            @if($currentUser?->canDo('quotation', 'view'))<a href="{{ route('documents.quotation.index') }}">{{ __('ui.navigation.quotation') }}</a>@endif
        </div>
        @if(config('inventory.shipping_enabled') && $currentUser?->canDo('shipping', 'view'))
            <div class="mobile-nav-panel" data-panel="shipping">
                <a href="{{ route('shipping.index') }}">{{ __('ui.navigation.shipping_methods') }}</a>
            </div>
        @endif
        <div class="mobile-nav-panel" data-panel="warehouse">
            @if(config('inventory.warehouses_enabled') && $currentUser?->canDo('warehouse', 'view'))
                <a href="{{ route('warehouses.index') }}">{{ __('ui.navigation.warehouse_management') }}</a>
            @endif
            @if($currentUser?->canDo('inventory', 'view'))<a href="{{ route('inventory.index') }}">{{ __('ui.navigation.inventory') }}</a>@endif
            @if($currentUser?->canDo('products', 'create'))<a href="{{ route('products.opening-stock') }}">{{ __('ui.navigation.opening_stock') }}</a>@endif
            @if(config('inventory.warehouses_enabled') && $currentUser?->canDo('warehouse', 'view'))
                <a href="{{ route('warehouse-transfers.index') }}">{{ __('ui.navigation.warehouse_transfers') }}</a>
            @endif
            @if(config('inventory.equipment_usage_enabled') && $currentUser?->canDo('equipment', 'view'))
                <a href="{{ route('equipment.index') }}">{{ __('ui.navigation.equipment') }}</a>
            @endif
            @if($currentUser?->canDo('reports', 'view') || $currentUser?->canDo('inventory', 'view'))<a href="{{ route('reports.index', ['type' => 'inventory']) }}">{{ __('ui.navigation.inventory_report') }}</a>@endif
        </div>
        @if(config('inventory.warranty_management_enabled') && $currentUser?->canDo('warranty_cases', 'view'))
            <div class="mobile-nav-panel" data-panel="warranty">
                @if($currentUser?->canDo('warranty_cases', 'view'))<a href="{{ route('warranty-cases.index') }}">{{ __('ui.navigation.warranty_management') }}</a>@endif
                @if($currentUser?->canDo('warranty_cases', 'view'))<a href="{{ route('warranty.index') }}">{{ __('ui.navigation.warranty_lookup') }}</a>@endif
                @if($currentUser?->canDo('reports', 'view') || $currentUser?->canDo('warranty_cases', 'view'))
                    <a href="{{ route('reports.index', ['type' => 'warranty']) }}">{{ __('ui.navigation.warranty_report') }}</a>
                @endif
            </div>
        @endif
        <div class="mobile-nav-panel" data-panel="tools">
            @if($currentUser?->canDo('products', 'create'))<a href="{{ route('serials.index') }}">{{ __('ui.navigation.serial_tools') }}</a>@endif
            @if($currentUser?->canDo('products', 'import'))<a href="{{ route('products.import') }}">{{ __('ui.navigation.product_import') }}</a>@endif
            @if($currentUser?->canDo('files', 'view'))<a href="{{ route('files.index') }}">{{ __('ui.navigation.files') }}</a>@endif
        </div>
        @if(config('inventory.accounting_enabled') && $currentUser?->canDo('accounting', 'view'))
            <div class="mobile-nav-panel" data-panel="accounting">
                <a href="{{ route('accounting.index') }}">{{ __('ui.navigation.accounting_overview') }}</a>
                <a href="{{ route('accounting.index',['document'=>'debts']) }}">{{ __('ui.navigation.debt_payments') }}</a>
                <a href="{{ route('reports.index', ['type' => 'cashflow']) }}">{{ __('ui.navigation.cashflow_report') }}</a>
                @if(config('inventory.vat_enabled'))<a href="{{ route('tax-reports.index') }}">{{ __('ui.navigation.vat_report') }}</a>@endif
            </div>
        @endif
        @if($canOpenSystem)
            <div class="mobile-nav-panel" data-panel="system">
                @if($currentUser?->canDo('settings', 'view'))<a href="{{ route('settings.edit') }}">{{ __('ui.navigation.settings') }}</a>@endif
                @if($currentUser?->canDo('templates', 'view'))<a href="{{ route('templates.edit') }}">{{ __('ui.navigation.trade_templates') }}</a>@endif
                @if($currentUser?->canDo('templates', 'view'))<a href="{{ route('warranty-templates.edit') }}">{{ __('ui.navigation.warranty_templates') }}</a>@endif
                @if($currentUser?->canDo('users', 'view'))<a href="{{ route('users.index') }}">{{ __('ui.navigation.accounts') }}</a>@endif
                @if($currentUser?->canDo('updates', 'view'))<a href="{{ route('system.updates') }}">{{ __('ui.navigation.system_updates') }}</a>@endif
                @if($currentUser?->canDo('logs', 'view'))<a href="{{ route('audit.activity') }}">{{ __('ui.navigation.activity_logs') }}</a>@endif
                @if($currentUser?->canDo('logs', 'view'))<a href="{{ route('audit.logins') }}">{{ __('ui.navigation.login_logs') }}</a>@endif
                @if($currentUser?->canDo('updates', 'view'))<a href="{{ route('system.info') }}">{{ __('ui.navigation.system_info') }}</a>@endif
            </div>
        @endif
    </div>

    <nav>
        @if($currentUser?->canDo('dashboard', 'view'))<a href="{{ route('dashboard') }}">{{ __('ui.navigation.dashboard') }}</a>@endif
        <a href="{{ route('guide.index') }}">{{ __('ui.navigation.user_guide') }}</a>
        <details class="nav-group" data-nav-group="products">
            <summary>{{ __('ui.navigation.products') }}</summary>
            @if($currentUser?->canDo('products', 'view'))<a href="{{ route('products.index') }}">{{ __('ui.navigation.products') }}</a>@endif
            @if($currentUser?->canDo('product_categories', 'view'))<a href="{{ route('master.index','categories') }}">{{ __('ui.navigation.product_categories') }}</a>@endif
            @if(config('inventory.vat_enabled') && $currentUser?->canDo('product_categories', 'view'))<a href="{{ route('vat-taxes.index') }}">{{ __('ui.navigation.vat_taxes') }}</a>@endif
            @if($currentUser?->canDo('units', 'view'))<a href="{{ route('master.index','units') }}">{{ __('ui.navigation.units') }}</a>@endif
            @if($currentUser?->canDo('warranties', 'view'))<a href="{{ route('master.index','warranties') }}">{{ __('ui.navigation.store_warranties') }}</a>@endif
            @if($currentUser?->canDo('prices', 'view'))<a href="{{ route('prices.index') }}">{{ __('ui.navigation.prices') }}</a>@endif
        </details>
        <details class="nav-group" data-nav-group="partners">
            <summary>{{ __('ui.navigation.partners') }}</summary>
            @if($currentUser?->canDo('partners', 'view'))
                <a href="{{ route('partners.index') }}">{{ __('ui.navigation.all_partners') }}</a>
                <a href="{{ route('partners.index',['role'=>'customer']) }}">{{ __('ui.navigation.customers') }}</a>
                <a href="{{ route('partners.index',['role'=>'supplier']) }}">{{ __('ui.navigation.suppliers') }}</a>
            @endif
        </details>
        <details class="nav-group" data-nav-group="trade">
            <summary>{{ __('ui.navigation.trade') }}</summary>
            @if($currentUser?->canDo('purchase', 'view'))<a href="{{ route('documents.purchase.index') }}">{{ __('ui.navigation.purchase') }}</a>@endif
            @if($currentUser?->canDo('sale', 'view'))<a href="{{ route('documents.sale.index') }}">{{ __('ui.navigation.sale') }}</a>@endif
            @if($currentUser?->canDo('quotation', 'view'))<a href="{{ route('documents.quotation.index') }}">{{ __('ui.navigation.quotation') }}</a>@endif
        </details>
        @if(config('inventory.shipping_enabled') && $currentUser?->canDo('shipping', 'view'))
            <details class="nav-group" data-nav-group="shipping">
                <summary>{{ __('ui.navigation.shipping') }}</summary>
                <a href="{{ route('shipping.index') }}">{{ __('ui.navigation.shipping_methods') }}</a>
            </details>
        @endif
        <details class="nav-group" data-nav-group="warehouse">
            <summary>{{ __('ui.navigation.warehouse') }}</summary>
            @if(config('inventory.warehouses_enabled') && $currentUser?->canDo('warehouse', 'view'))
                <a href="{{ route('warehouses.index') }}">{{ __('ui.navigation.warehouse_management') }}</a>
            @endif
            @if($currentUser?->canDo('inventory', 'view'))<a href="{{ route('inventory.index') }}">{{ __('ui.navigation.inventory') }}</a>@endif
            @if($currentUser?->canDo('products', 'create'))<a href="{{ route('products.opening-stock') }}">{{ __('ui.navigation.opening_stock') }}</a>@endif
            @if(config('inventory.warehouses_enabled') && $currentUser?->canDo('warehouse', 'view'))
                <a href="{{ route('warehouse-transfers.index') }}">{{ __('ui.navigation.warehouse_transfers') }}</a>
            @endif
            @if(config('inventory.equipment_usage_enabled') && $currentUser?->canDo('equipment', 'view'))
                <a href="{{ route('equipment.index') }}">{{ __('ui.navigation.equipment') }}</a>
            @endif
            @if($currentUser?->canDo('reports', 'view') || $currentUser?->canDo('inventory', 'view'))<a href="{{ route('reports.index', ['type' => 'inventory']) }}">{{ __('ui.navigation.inventory_report') }}</a>@endif
        </details>
        @if(config('inventory.warranty_management_enabled') && $currentUser?->canDo('warranty_cases', 'view'))
            <details class="nav-group" data-nav-group="warranty">
                <summary>{{ __('ui.navigation.warranty') }}</summary>
                @if($currentUser?->canDo('warranty_cases', 'view'))<a href="{{ route('warranty-cases.index') }}">{{ __('ui.navigation.warranty_management') }}</a>@endif
                @if($currentUser?->canDo('warranty_cases', 'view'))<a href="{{ route('warranty.index') }}">{{ __('ui.navigation.warranty_lookup') }}</a>@endif
                @if($currentUser?->canDo('reports', 'view') || $currentUser?->canDo('warranty_cases', 'view'))
                    <a href="{{ route('reports.index', ['type' => 'warranty']) }}">{{ __('ui.navigation.warranty_report') }}</a>
                @endif
            </details>
        @endif
        <details class="nav-group" data-nav-group="tools">
            <summary>{{ __('ui.navigation.tools') }}</summary>
            @if($currentUser?->canDo('products', 'create'))<a href="{{ route('serials.index') }}">{{ __('ui.navigation.serial_tools') }}</a>@endif
            @if($currentUser?->canDo('products', 'import'))<a href="{{ route('products.import') }}">{{ __('ui.navigation.product_import') }}</a>@endif
            @if($currentUser?->canDo('files', 'view'))<a href="{{ route('files.index') }}">{{ __('ui.navigation.files') }}</a>@endif
        </details>
        @if(config('inventory.accounting_enabled') && $currentUser?->canDo('accounting', 'view'))
            <details class="nav-group" data-nav-group="accounting">
                <summary>{{ __('ui.navigation.accounting') }}</summary>
                <a href="{{ route('accounting.index') }}">{{ __('ui.navigation.accounting_overview') }}</a>
                <a href="{{ route('accounting.index',['document'=>'debts']) }}">{{ __('ui.navigation.debt_payments') }}</a>
                <a href="{{ route('reports.index', ['type' => 'cashflow']) }}">{{ __('ui.navigation.cashflow_report') }}</a>
                @if(config('inventory.vat_enabled'))<a href="{{ route('tax-reports.index') }}">{{ __('ui.navigation.vat_report') }}</a>@endif
            </details>
        @endif
        @if($canOpenSystem)
            <details class="nav-group" data-nav-group="system">
                <summary>{{ __('ui.navigation.system') }}</summary>
                @if($currentUser?->canDo('settings', 'view'))<a href="{{ route('settings.edit') }}">{{ __('ui.navigation.settings') }}</a>@endif
                @if($currentUser?->canDo('templates', 'view'))<a href="{{ route('templates.edit') }}">{{ __('ui.navigation.trade_templates') }}</a>@endif
                @if($currentUser?->canDo('templates', 'view'))<a href="{{ route('warranty-templates.edit') }}">{{ __('ui.navigation.warranty_templates') }}</a>@endif
                @if($currentUser?->canDo('users', 'view'))<a href="{{ route('users.index') }}">{{ __('ui.navigation.accounts') }}</a>@endif
                @if($currentUser?->canDo('updates', 'view'))<a href="{{ route('system.updates') }}">{{ __('ui.navigation.system_updates') }}</a>@endif
                @if($currentUser?->canDo('logs', 'view'))<a href="{{ route('audit.activity') }}">{{ __('ui.navigation.activity_logs') }}</a>@endif
                @if($currentUser?->canDo('logs', 'view'))<a href="{{ route('audit.logins') }}">{{ __('ui.navigation.login_logs') }}</a>@endif
                @if($currentUser?->canDo('updates', 'view'))<a href="{{ route('system.info') }}">{{ __('ui.navigation.system_info') }}</a>@endif
            </details>
        @endif
    </nav>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="link-button">{{ __('ui.navigation.logout') }}</button>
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
            <button type="button" class="icon-button menu-toggle" id="menu-toggle" aria-label="{{ __('ui.navigation.open_menu') }}">&#9776;</button>
            <a class="icon-button back-button" id="back-button" href="{{ $backUrl ?? $homeUrl }}" aria-label="{{ __('ui.navigation.previous_feature') }}">&lsaquo;</a>
            <strong>@yield('title')</strong>
        </div>
        <div class="header-tools">
            <button type="button" class="theme-toggle" id="theme-toggle" aria-label="{{ __('ui.navigation.toggle_theme') }}" title="{{ __('ui.navigation.theme_title') }}">
                <span class="theme-icon">&#9679;</span><span class="theme-label">{{ __('ui.navigation.dark') }}</span>
            </button>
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
                            <a href="{{ route('notifications.open',$notice) }}"><strong>{{ $notice->title }}</strong><span>{{ $notice->message }}</span></a>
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

    <section class="workspace-tabs" id="workspace-tabs" data-current-title="@yield('title')" data-home-url="{{ $homeUrl }}" data-scope="{{ url('/') }}" aria-label="{{ __('ui.workspace.label') }}">
        <button type="button" class="workspace-tabs-mobile-toggle" id="workspace-tabs-mobile-toggle" aria-expanded="false">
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
    @if($errors->any())
        <div class="alert error"><strong>{{ __('ui.errors.cannot_save') }}</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>

@if($internalChatEnabled ?? config('inventory.internal_chat_enabled'))
    @include('chat.widget')
@endif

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
</script>
<script src="{{ asset('js/app.js') }}?v={{ $assetVersion('js/app.js') }}"></script>
<script>
(() => {
    const box = document.getElementById('workspace-tabs');
    if (!box) return;

    const list = document.getElementById('workspace-tabs-list');
    const row = document.getElementById('workspace-tabs-row');
    const clearButton = document.getElementById('workspace-tabs-clear');
    const toggle = document.getElementById('workspace-tabs-mobile-toggle');
    const count = document.getElementById('workspace-tabs-count');
    const maxTabs = 10;
    const scope = String(box.dataset.scope || location.origin).replace(/\/+$/, '');
    const storageKey = 'inventory-workspace-tabs-v2:' + scope;
    const legacyKey = 'inventory-workspace-tabs-v1';
    const currentUrl = location.pathname + location.search;
    const isMobile = () => window.matchMedia('(max-width: 700px)').matches;
    const normalize = value => String(value || '').replace(/\/+$/, '') || '/';
    const tabKey = value => {
        try {
            const url = new URL(String(value || '/'), location.origin);
            return normalize(url.pathname);
        } catch (_) {
            return normalize(String(value || '').split('?')[0]);
        }
    };
    const currentKey = tabKey(currentUrl);
    const excluded = ['/login', '/logout', '/session-conflict', '/documents/print', '/pdf'];
    const shouldTrack = !excluded.some(path => currentKey.includes(path));
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    const cleanTitle = value => String(value || '')
        .replace(/\s+/g, ' ')
        .replace(/\s+[|·-]\s+Inventory.*$/i, '')
        .trim();
    const title = cleanTitle(box.dataset.currentTitle)
        || cleanTitle(document.querySelector('.header-title strong')?.textContent)
        || cleanTitle(document.querySelector('h1')?.textContent)
        || cleanTitle(document.title)
        || @json(__('ui.workspace.current_page'));

    const cookieName = storageKey.replace(/[^a-zA-Z0-9_-]/g, '_');
    const readCookie = () => {
        const item = document.cookie.split('; ').find(row => row.startsWith(cookieName + '='));
        if (!item) return [];
        try { return JSON.parse(decodeURIComponent(item.slice(cookieName.length + 1))); } catch (_) { return []; }
    };
    const writeCookie = tabs => {
        document.cookie = cookieName + '=' + encodeURIComponent(JSON.stringify(tabs.slice(0, maxTabs)))
            + '; path=/; max-age=2592000; samesite=lax';
    };
    const readStorage = key => {
        try {
            const data = JSON.parse(localStorage.getItem(key));
            return Array.isArray(data) ? data.filter(item => item?.url && item?.title) : [];
        } catch (_) {
            return [];
        }
    };
    const writeStorage = tabs => {
        try {
            localStorage.setItem(storageKey, JSON.stringify(tabs.slice(0, maxTabs)));
            writeCookie(tabs);
        } catch (_) {
            writeCookie(tabs);
        }
    };
    const readTabs = () => {
        const scoped = readStorage(storageKey);
        if (scoped.length) return scoped;
        const legacy = readStorage(legacyKey);
        if (legacy.length) {
            writeStorage(legacy);
            return legacy;
        }
        return readCookie();
    };
    const renderTabs = tabs => {
        if (!list) return;
        const uniqueTabs = [];
        tabs.forEach(tab => {
            if (!uniqueTabs.some(item => tabKey(item.url) === tabKey(tab.url))) uniqueTabs.push(tab);
        });
        if (count) count.textContent = String(uniqueTabs.length);
        list.innerHTML = uniqueTabs.map(tab => {
            const url = escapeHtml(tab.url);
            const tabTitle = escapeHtml(tab.title);
            const active = tabKey(tab.url) === currentKey ? ' is-active' : '';
            return `<div class="workspace-tab${active}" role="listitem" data-url="${url}">
                <a href="${url}" title="${tabTitle}">${tabTitle}</a>
                <button type="button" class="workspace-tab-close" data-close-tab="${url}" aria-label="${@json(__('ui.workspace.close_tab_prefix'))} ${tabTitle}">&times;</button>
            </div>`;
        }).join('');
        if (clearButton) clearButton.hidden = uniqueTabs.length <= 1;
        box.hidden = uniqueTabs.length <= 1 && isMobile();
        if (row && isMobile() && box.dataset.open !== '1') row.hidden = true;
    };

    let tabs = readTabs();
    if (shouldTrack) {
        tabs = tabs.filter(item => tabKey(item.url) !== currentKey);
        tabs.unshift({url: currentUrl, title, at: Date.now()});
        tabs = tabs.slice(0, maxTabs);
        writeStorage(tabs);
    }
    renderTabs(tabs);
    box.dataset.ready = '1';

    list?.addEventListener('click', event => {
        const button = event.target.closest('[data-close-tab]');
        if (!button) return;
        event.preventDefault();
        event.stopPropagation();
        const closedUrl = tabKey(button.dataset.closeTab);
        tabs = readTabs().filter(item => tabKey(item.url) !== closedUrl);
        writeStorage(tabs);
        renderTabs(tabs);
        if (closedUrl === currentKey) location.href = tabs[0]?.url || box.dataset.homeUrl || '/';
    });
    clearButton?.addEventListener('click', () => {
        tabs = readTabs().filter(item => tabKey(item.url) === currentKey);
        writeStorage(tabs);
        renderTabs(tabs);
    });
    toggle?.addEventListener('click', () => {
        const open = box.dataset.open !== '1';
        box.dataset.open = open ? '1' : '0';
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (row) row.hidden = !open && isMobile();
    });
})();
</script>
@stack('scripts')
</body>
</html>
