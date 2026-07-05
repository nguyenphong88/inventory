<!doctype html>
<html lang="vi" data-theme="light">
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
        }
        .workspace-tabs-row {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }
        .workspace-tabs-list {
            display: flex;
            align-items: center;
            gap: 7px;
            min-width: 0;
            overflow-x: auto;
            padding: 2px 0 6px;
            flex: 1;
        }
        .workspace-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-width: 120px;
            max-width: 240px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--surface);
            overflow: hidden;
        }
        .workspace-tab a {
            display: block;
            min-width: 0;
            flex: 1;
            padding: 8px 3px 8px 11px;
            color: var(--text);
            font-weight: 700;
            text-decoration: none;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .workspace-tab-close {
            flex: 0 0 auto;
            width: 30px;
            height: 30px;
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
<aside class="sidebar" id="sidebar">
    <div class="brand">
        <img src="{{ asset(config('inventory.store_logo','images/store-logo.png')) }}" alt="Logo">
        <span>{{ config('inventory.store_name','Inventory') }}</span>
        <button type="button" class="icon-button sidebar-close" id="sidebar-close" aria-label="Đóng menu">&times;</button>
    </div>

    <div class="mobile-nav-grid">
        <button type="button" class="nav-tile" data-nav-panel="dashboard"><span>&#8962;</span>Tổng quan</button>
        <button type="button" class="nav-tile" data-nav-panel="products"><span>&#9638;</span>Sản phẩm</button>
        <button type="button" class="nav-tile" data-nav-panel="partners"><span>&#9678;</span>Đối tác</button>
        <button type="button" class="nav-tile" data-nav-panel="trade"><span>&#8644;</span>Mua - Bán</button>
        @if(config('inventory.shipping_enabled'))
            <button type="button" class="nav-tile" data-nav-panel="shipping"><span>&#8610;</span>Vận chuyển</button>
        @endif
        <button type="button" class="nav-tile" data-nav-panel="warehouse"><span>&#9633;</span>Kho</button>
        @if(config('inventory.warranty_management_enabled'))
            <button type="button" class="nav-tile" data-nav-panel="warranty"><span>&#10003;</span>Bảo hành</button>
        @endif
        <button type="button" class="nav-tile" data-nav-panel="reports"><span>&#9636;</span>Báo cáo</button>
        <button type="button" class="nav-tile" data-nav-panel="tools"><span>&#9671;</span>Công cụ</button>
        @if(auth()->user()->isAdmin() && config('inventory.accounting_enabled'))
            <button type="button" class="nav-tile" data-nav-panel="accounting"><span>&#8363;</span>Kế toán</button>
        @endif
        @if(auth()->user()->isAdmin())
            <button type="button" class="nav-tile" data-nav-panel="system"><span>&#9881;</span>Hệ thống</button>
        @endif
    </div>

    <div class="mobile-nav-panels">
        <div class="mobile-nav-panel" data-panel="dashboard">
            <a href="{{ route('dashboard') }}">Bảng điều khiển</a>
            <a href="{{ route('guide.index') }}">Hướng dẫn sử dụng</a>
        </div>
        <div class="mobile-nav-panel" data-panel="products">
            <a href="{{ route('products.index') }}">Sản phẩm</a>
            <a href="{{ route('master.index','categories') }}">Loại sản phẩm</a>
            @if(config('inventory.vat_enabled'))<a href="{{ route('vat-taxes.index') }}">Danh sách VAT</a>@endif
            <a href="{{ route('master.index','units') }}">Đơn vị tính</a>
            <a href="{{ route('master.index','warranties') }}">Bảo hành</a>
            <a href="{{ route('prices.index') }}">Bảng giá</a>
        </div>
        <div class="mobile-nav-panel" data-panel="partners">
            <a href="{{ route('partners.index') }}">Tất cả đối tác</a>
            <a href="{{ route('partners.index',['role'=>'customer']) }}">Khách hàng</a>
            <a href="{{ route('partners.index',['role'=>'supplier']) }}">Nhà cung cấp</a>
        </div>
        <div class="mobile-nav-panel" data-panel="trade">
            <a href="{{ route('documents.purchase.index') }}">Mua vào</a>
            <a href="{{ route('documents.sale.index') }}">Bán ra</a>
            <a href="{{ route('documents.quotation.index') }}">Báo giá</a>
        </div>
        @if(config('inventory.shipping_enabled'))
            <div class="mobile-nav-panel" data-panel="shipping">
                <a href="{{ route('shipping.index') }}">Hình thức & vận đơn</a>
            </div>
        @endif
        <div class="mobile-nav-panel" data-panel="warehouse">
            @if(config('inventory.warehouses_enabled') && auth()->user()->isAdmin())
                <a href="{{ route('warehouses.index') }}">Quản lý kho</a>
            @endif
            <a href="{{ route('inventory.index') }}">Tồn kho</a>
            <a href="{{ route('products.opening-stock') }}">Nhập tồn kho</a>
            @if(config('inventory.warehouses_enabled') && auth()->user()->isAdmin())
                <a href="{{ route('warehouse-transfers.index') }}">Chuyển kho</a>
            @endif
            @if(config('inventory.equipment_usage_enabled'))
                <a href="{{ route('equipment.index') }}">Vật tư sử dụng</a>
            @endif
        </div>
        @if(config('inventory.warranty_management_enabled'))
            <div class="mobile-nav-panel" data-panel="warranty">
                <a href="{{ route('warranty-cases.index') }}">Quản lý bảo hành</a>
                <a href="{{ route('warranty.index') }}">Tra cứu bảo hành</a>
            </div>
        @endif
        <div class="mobile-nav-panel" data-panel="reports">
            <a href="{{ route('reports.index', ['type' => 'inventory']) }}">Báo cáo tồn kho</a>
            @if(auth()->user()->isAdmin() && config('inventory.accounting_enabled'))
                <a href="{{ route('reports.index', ['type' => 'cashflow']) }}">Báo cáo thu chi</a>
            @endif
            @if(auth()->user()->isAdmin() && config('inventory.warranty_management_enabled'))
                <a href="{{ route('reports.index', ['type' => 'warranty']) }}">Báo cáo bảo hành</a>
            @endif
        </div>
        <div class="mobile-nav-panel" data-panel="tools">
            <a href="{{ route('serials.index') }}">Tạo Serial / QR</a>
            <a href="{{ route('products.import') }}">Import sản phẩm</a>
            @if(auth()->user()->isAdmin())<a href="{{ route('files.index') }}">Quản lý file</a>@endif
        </div>
        @if(auth()->user()->isAdmin() && config('inventory.accounting_enabled'))
            <div class="mobile-nav-panel" data-panel="accounting">
                <a href="{{ route('accounting.index') }}">Tổng quan & Sổ quỹ</a>
                <a href="{{ route('accounting.index',['document'=>'debts']) }}">Thu / chi công nợ</a>
                @if(config('inventory.vat_enabled'))<a href="{{ route('tax-reports.index') }}">Báo cáo thuế VAT</a>@endif
            </div>
        @endif
        @if(auth()->user()->isAdmin())
            <div class="mobile-nav-panel" data-panel="system">
                <a href="{{ route('settings.edit') }}">Cài đặt</a>
                <a href="{{ route('templates.edit') }}">Mẫu mua bán</a>
                <a href="{{ route('warranty-templates.edit') }}">Mẫu bảo hành</a>
                <a href="{{ route('users.index') }}">Tài khoản</a>
                <a href="{{ route('system.updates') }}">Cập nhật hệ thống</a>
                <a href="{{ route('audit.activity') }}">Nhật ký thao tác</a>
                <a href="{{ route('audit.logins') }}">Nhật ký đăng nhập</a>
                <a href="{{ route('system.info') }}">Thông tin hệ thống</a>
            </div>
        @endif
    </div>

    <nav>
        <a href="{{ route('dashboard') }}">Bảng điều khiển</a>
        <a href="{{ route('guide.index') }}">Hướng dẫn sử dụng</a>
        <details class="nav-group" data-nav-group="products">
            <summary>Sản phẩm</summary>
            <a href="{{ route('products.index') }}">Sản phẩm</a>
            <a href="{{ route('master.index','categories') }}">Loại sản phẩm</a>
            @if(config('inventory.vat_enabled'))<a href="{{ route('vat-taxes.index') }}">Danh sách VAT</a>@endif
            <a href="{{ route('master.index','units') }}">Đơn vị tính</a>
            <a href="{{ route('master.index','warranties') }}">Bảo hành</a>
            <a href="{{ route('prices.index') }}">Bảng giá</a>
        </details>
        <details class="nav-group" data-nav-group="partners">
            <summary>Đối tác</summary>
            <a href="{{ route('partners.index') }}">Tất cả đối tác</a>
            <a href="{{ route('partners.index',['role'=>'customer']) }}">Khách hàng</a>
            <a href="{{ route('partners.index',['role'=>'supplier']) }}">Nhà cung cấp</a>
        </details>
        <details class="nav-group" data-nav-group="trade">
            <summary>Mua - Bán</summary>
            <a href="{{ route('documents.purchase.index') }}">Mua vào</a>
            <a href="{{ route('documents.sale.index') }}">Bán ra</a>
            <a href="{{ route('documents.quotation.index') }}">Báo giá</a>
        </details>
        @if(config('inventory.shipping_enabled'))
            <details class="nav-group" data-nav-group="shipping">
                <summary>Vận chuyển</summary>
                <a href="{{ route('shipping.index') }}">Hình thức & vận đơn</a>
            </details>
        @endif
        <details class="nav-group" data-nav-group="warehouse">
            <summary>Kho</summary>
            @if(config('inventory.warehouses_enabled') && auth()->user()->isAdmin())
                <a href="{{ route('warehouses.index') }}">Quản lý kho</a>
            @endif
            <a href="{{ route('inventory.index') }}">Tồn kho</a>
            <a href="{{ route('products.opening-stock') }}">Nhập tồn kho</a>
            @if(config('inventory.warehouses_enabled') && auth()->user()->isAdmin())
                <a href="{{ route('warehouse-transfers.index') }}">Chuyển kho</a>
            @endif
            @if(config('inventory.equipment_usage_enabled'))
                <a href="{{ route('equipment.index') }}">Vật tư sử dụng</a>
            @endif
        </details>
        @if(config('inventory.warranty_management_enabled'))
            <details class="nav-group" data-nav-group="warranty">
                <summary>Bảo hành</summary>
                <a href="{{ route('warranty-cases.index') }}">Quản lý bảo hành</a>
                <a href="{{ route('warranty.index') }}">Tra cứu bảo hành</a>
            </details>
        @endif
        <details class="nav-group" data-nav-group="reports">
            <summary>Báo cáo</summary>
            <a href="{{ route('reports.index', ['type' => 'inventory']) }}">Báo cáo tồn kho</a>
            @if(auth()->user()->isAdmin() && config('inventory.accounting_enabled'))
                <a href="{{ route('reports.index', ['type' => 'cashflow']) }}">Báo cáo thu chi</a>
            @endif
            @if(auth()->user()->isAdmin() && config('inventory.warranty_management_enabled'))
                <a href="{{ route('reports.index', ['type' => 'warranty']) }}">Báo cáo bảo hành</a>
            @endif
        </details>
        <details class="nav-group" data-nav-group="tools">
            <summary>Công cụ</summary>
            <a href="{{ route('serials.index') }}">Tạo Serial / QR</a>
            <a href="{{ route('products.import') }}">Import sản phẩm</a>
            @if(auth()->user()->isAdmin())<a href="{{ route('files.index') }}">Quản lý file</a>@endif
        </details>
        @if(auth()->user()->isAdmin() && config('inventory.accounting_enabled'))
            <details class="nav-group" data-nav-group="accounting">
                <summary>Kế toán</summary>
                <a href="{{ route('accounting.index') }}">Tổng quan & Sổ quỹ</a>
                <a href="{{ route('accounting.index',['document'=>'debts']) }}">Thu / chi công nợ</a>
                @if(config('inventory.vat_enabled'))<a href="{{ route('tax-reports.index') }}">Báo cáo thuế VAT</a>@endif
            </details>
        @endif
        @if(auth()->user()->isAdmin())
            <details class="nav-group" data-nav-group="system">
                <summary>Hệ thống</summary>
                <a href="{{ route('settings.edit') }}">Cài đặt</a>
                <a href="{{ route('templates.edit') }}">Mẫu mua bán</a>
                <a href="{{ route('warranty-templates.edit') }}">Mẫu bảo hành</a>
                <a href="{{ route('users.index') }}">Tài khoản</a>
                <a href="{{ route('system.updates') }}">Cập nhật hệ thống</a>
                <a href="{{ route('audit.activity') }}">Nhật ký thao tác</a>
                <a href="{{ route('audit.logins') }}">Nhật ký đăng nhập</a>
                <a href="{{ route('system.info') }}">Thông tin hệ thống</a>
            </details>
        @endif
    </nav>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="link-button">Đăng xuất</button>
    </form>
</aside>

<main class="main">
    <header class="app-header">
        <?php
            $routeName = request()->route()?->getName();
            $routeParams = request()->route()?->parameters() ?? [];
            $backUrl = route('dashboard');
            if (str_starts_with((string) $routeName, 'documents.')) {
                $backUrl = route('documents.index', $routeParams['type'] ?? 'sale');
            } elseif (str_starts_with((string) $routeName, 'warranty-cases.')) {
                $backUrl = route('warranty-cases.index');
            } elseif (str_starts_with((string) $routeName, 'warranty-templates.')) {
                $backUrl = route('warranty-cases.index');
            } elseif (str_starts_with((string) $routeName, 'templates.')) {
                $backUrl = route('settings.edit');
            } elseif (str_starts_with((string) $routeName, 'guide.')) {
                $backUrl = route('dashboard');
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
            <button type="button" class="icon-button menu-toggle" id="menu-toggle" aria-label="Mở menu">&#9776;</button>
            <a class="icon-button back-button" id="back-button" href="{{ $backUrl ?? route('dashboard') }}" aria-label="Về chức năng trước">&lsaquo;</a>
            <strong>@yield('title')</strong>
        </div>
        <div class="header-tools">
            <button type="button" class="theme-toggle" id="theme-toggle" aria-label="Đổi giao diện" title="Giao diện sáng/tối">
                <span class="theme-icon">&#9679;</span><span class="theme-label">Tối</span>
            </button>
            <details class="notification">
                <summary title="Thông báo">Thông báo <b>{{ $unreadNotificationCount }}</b></summary>
                <div class="notification-menu">
                    <div class="notification-actions">
                        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf @method('PATCH')<button type="submit">Đọc tất cả</button></form>
                        @if(auth()->user()->isAdmin())
                            <form method="POST" action="{{ route('notifications.clear') }}" onsubmit="return confirm('Xóa toàn bộ thông báo hiện tại?')">@csrf<button type="submit">Xóa tất cả</button></form>
                        @endif
                    </div>
                    @forelse($systemNotifications as $notice)
                        <article class="notification-item {{ $notice->read_at ? '' : 'unread' }}">
                            <a href="{{ route('notifications.open',$notice) }}"><strong>{{ $notice->title }}</strong><span>{{ $notice->message }}</span></a>
                            <div class="notification-item-actions">
                                @unless($notice->read_at)
                                    <form method="POST" action="{{ route('notifications.read',$notice) }}">@csrf @method('PATCH')<button type="submit">Đã đọc</button></form>
                                @endunless
                                @if(auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('notifications.destroy',$notice) }}">@csrf<button type="submit">Xóa</button></form>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p>Không có cảnh báo mới.</p>
                    @endforelse
                </div>
            </details>
            <span class="user-summary">{{ auth()->user()->name }} · {{ auth()->user()->roleLabel() }}</span>
        </div>
    </header>

    <section class="workspace-tabs" id="workspace-tabs" data-current-title="@yield('title')" data-home-url="{{ route('dashboard') }}" data-scope="{{ url('/') }}" aria-label="Không gian làm việc">
        <button type="button" class="workspace-tabs-mobile-toggle" id="workspace-tabs-mobile-toggle" aria-expanded="false">
            Tab gần đây <span id="workspace-tabs-count">0</span>
        </button>
        <div class="workspace-tabs-row" id="workspace-tabs-row">
            <div class="workspace-tabs-list" id="workspace-tabs-list" role="list">
                <div class="workspace-tab is-active" role="listitem">
                    <a href="{{ request()->getRequestUri() }}" title="@yield('title')">@yield('title')</a>
                </div>
            </div>
            <button type="button" class="workspace-tabs-clear" id="workspace-tabs-clear" hidden>Đóng tab khác</button>
        </div>
    </section>

    @if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert error"><strong>Không thể lưu:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>

@if($internalChatEnabled ?? config('inventory.internal_chat_enabled'))
    @include('chat.widget')
@endif

<dialog id="session-conflict-dialog" class="session-conflict-dialog">
    <div class="dialog-header"><h2>Yêu cầu đăng nhập mới</h2></div>
    <div class="dialog-body">
        <p>Có phiên đăng nhập mới từ IP <strong id="conflict-ip"></strong>. Bạn có cho phép chuyển sang phiên mới không?</p>
        <p>Tự động cho phép sau <strong id="conflict-countdown">20</strong> giây.</p>
        <div class="actions">
            <button type="button" id="conflict-reject">Không, giữ phiên này</button>
            <button type="button" class="primary" id="conflict-approve">Có, chuyển phiên</button>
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
    const excluded = ['/login', '/logout', '/session-conflict', '/documents/print', '/pdf'];
    const shouldTrack = !excluded.some(path => normalize(currentUrl).includes(path));
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    const cleanTitle = value => String(value || '')
        .replace(/\s+/g, ' ')
        .replace(/\s+[|·-]\s+Inventory.*$/i, '')
        .trim();
    const title = cleanTitle(box.dataset.currentTitle)
        || cleanTitle(document.querySelector('.header-title strong')?.textContent)
        || cleanTitle(document.querySelector('h1')?.textContent)
        || cleanTitle(document.title)
        || 'Trang đang mở';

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
        const activeUrl = normalize(currentUrl);
        const uniqueTabs = [];
        tabs.forEach(tab => {
            if (!uniqueTabs.some(item => normalize(item.url) === normalize(tab.url))) uniqueTabs.push(tab);
        });
        if (count) count.textContent = String(uniqueTabs.length);
        list.innerHTML = uniqueTabs.map(tab => {
            const url = escapeHtml(tab.url);
            const tabTitle = escapeHtml(tab.title);
            const active = normalize(tab.url) === activeUrl ? ' is-active' : '';
            return `<div class="workspace-tab${active}" role="listitem" data-url="${url}">
                <a href="${url}" title="${tabTitle}">${tabTitle}</a>
                <button type="button" class="workspace-tab-close" data-close-tab="${url}" aria-label="Đóng tab ${tabTitle}">&times;</button>
            </div>`;
        }).join('');
        if (clearButton) clearButton.hidden = uniqueTabs.length <= 1;
        box.hidden = uniqueTabs.length <= 1 && isMobile();
        if (row && isMobile() && box.dataset.open !== '1') row.hidden = true;
    };

    let tabs = readTabs();
    if (shouldTrack) {
        tabs = tabs.filter(item => normalize(item.url) !== normalize(currentUrl));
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
        const closedUrl = normalize(button.dataset.closeTab);
        tabs = readTabs().filter(item => normalize(item.url) !== closedUrl);
        writeStorage(tabs);
        renderTabs(tabs);
        if (closedUrl === normalize(currentUrl)) location.href = tabs[0]?.url || box.dataset.homeUrl || '/';
    });
    clearButton?.addEventListener('click', () => {
        tabs = readTabs().filter(item => normalize(item.url) === normalize(currentUrl));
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
