<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\User;
use Illuminate\Support\Str;

class GlobalSearchService
{
    public function search(string $term, User $user): array
    {
        $term = trim($term);
        if ($term === '') {
            return [];
        }

        $results = $this->menuResults($term, $user);
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        if ($user->canDo('products', 'view')) {
            Product::query()
                ->where(fn ($query) => $query->where('name', 'like', $like)->orWhere('sku', 'like', $like))
                ->orderBy('name')
                ->limit(6)
                ->get(['id', 'name', 'sku'])
                ->each(function (Product $product) use (&$results, $user): void {
                    $results[] = [
                        'kind' => 'product',
                        'label' => $product->name,
                        'meta' => 'Sản phẩm · SKU: '.$product->sku,
                        'url' => $user->canDo('inventory', 'view')
                            ? route('inventory.show', $product)
                            : route('products.index', ['q' => $product->sku]),
                    ];
                });
        }

        if ($user->canDo('inventory', 'view')) {
            SerialNumber::query()
                ->with('product:id,name,sku')
                ->where('serial', 'like', $like)
                ->orderByDesc('id')
                ->limit(6)
                ->get(['id', 'product_id', 'serial', 'status'])
                ->each(function (SerialNumber $serial) use (&$results): void {
                    $results[] = [
                        'kind' => 'serial',
                        'label' => $serial->serial,
                        'meta' => 'Serial · '.($serial->product?->name ?? 'Sản phẩm không xác định'),
                        'url' => route('inventory.serial.show', $serial),
                    ];
                });
        }

        return array_slice($results, 0, 14);
    }

    private function menuResults(string $term, User $user): array
    {
        $menus = [
            ['Bảng điều khiển', 'tổng quan dashboard', 'dashboard', [], $user->canDo('dashboard', 'view')],
            ['Hướng dẫn sử dụng', 'trợ giúp tài liệu hướng dẫn', 'guide.index', [], true],
            ['Sản phẩm', 'hàng hóa sku danh sách sản phẩm', 'products.index', [], $user->canDo('products', 'view')],
            ['Nhóm / loại sản phẩm', 'danh mục nhóm loại sản phẩm', 'master.index', ['categories'], $user->canDo('product_categories', 'view')],
            ['Thuế VAT sản phẩm', 'thuế suất vat', 'vat-taxes.index', [], config('inventory.vat_enabled') && $user->canDo('product_categories', 'view')],
            ['Đơn vị tính', 'đơn vị sản phẩm', 'master.index', ['units'], $user->canDo('units', 'view')],
            ['Bảo hành cửa hàng', 'thời hạn bảo hành sản phẩm', 'master.index', ['warranties'], $user->canDo('warranties', 'view')],
            ['Bảng giá', 'giá mua giá bán mức giá', 'prices.index', [], $user->canDo('prices', 'view')],
            ['Tất cả đối tác', 'đối tác khách hàng nhà cung cấp', 'partners.index', [], $user->canDo('partners', 'view')],
            ['Khách hàng', 'đối tác người mua', 'partners.index', ['role' => 'customer'], $user->canDo('partners', 'view')],
            ['Nhà cung cấp', 'đối tác người bán', 'partners.index', ['role' => 'supplier'], $user->canDo('partners', 'view')],
            ['Mua vào', 'phiếu nhập mua hàng', 'documents.purchase.index', [], $user->canDo('purchase', 'view')],
            ['Bán ra', 'phiếu xuất bán hàng', 'documents.sale.index', [], $user->canDo('sale', 'view')],
            ['Báo giá', 'phiếu báo giá', 'documents.quotation.index', [], $user->canDo('quotation', 'view')],
            ['Phương thức vận chuyển', 'vận chuyển giao hàng shipping', 'shipping.index', [], config('inventory.shipping_enabled') && $user->canDo('shipping', 'view')],
            ['Quản lý kho', 'danh sách kho hàng', 'warehouses.index', [], config('inventory.warehouses_enabled') && $user->canDo('warehouse', 'view')],
            ['Tồn kho', 'kho hàng sản phẩm serial', 'inventory.index', [], $user->canDo('inventory', 'view')],
            ['Bổ sung thông tin nguồn mua', 'metadata bảo hành serial còn tồn', 'inventory.serial.metadata.index', [], $user->canDo('inventory', 'edit')],
            ['Nhập tồn kho', 'tồn đầu kỳ opening stock', 'products.opening-stock', [], $user->canDo('products', 'create')],
            ['Chuyển kho', 'điều chuyển tồn kho serial', 'warehouse-transfers.index', [], config('inventory.warehouses_enabled') && $user->canDo('warehouse', 'view')],
            ['Vật tư sử dụng', 'thiết bị vật tư nội bộ', 'equipment.index', [], config('inventory.equipment_usage_enabled') && $user->canDo('equipment', 'view')],
            ['Báo cáo tồn kho', 'thống kê kho sản phẩm serial', 'reports.index', ['type' => 'inventory'], $user->canDo('reports', 'view') || $user->canDo('inventory', 'view')],
            ['Quản lý bảo hành', 'tiếp nhận sửa chữa dịch vụ', 'warranty-cases.index', [], config('inventory.warranty_management_enabled') && $user->canDo('warranty_cases', 'view')],
            ['Tra cứu bảo hành', 'kiểm tra lịch sử serial', 'warranty.index', [], config('inventory.warranty_management_enabled') && $user->canDo('warranty_cases', 'view')],
            ['Báo cáo bảo hành', 'thống kê sửa chữa dịch vụ', 'reports.index', ['type' => 'warranty'], config('inventory.warranty_management_enabled') && ($user->canDo('reports', 'view') || $user->canDo('warranty_cases', 'view'))],
            ['Công cụ tạo Serial / QR / Barcode', 'tạo mã tem serial qr barcode', 'serials.index', [], $user->canDo('products', 'create')],
            ['Nhập sản phẩm từ tệp', 'import excel danh sách sản phẩm', 'products.import', [], $user->canDo('products', 'import')],
            ['Quản lý tệp', 'file tài liệu đính kèm', 'files.index', [], $user->canDo('files', 'view')],
            ['Tổng quan kế toán', 'kế toán thu chi', 'accounting.index', [], config('inventory.accounting_enabled') && $user->canDo('accounting', 'view')],
            ['Thanh toán công nợ', 'công nợ phải thu phải trả', 'accounting.index', ['document' => 'debts'], config('inventory.accounting_enabled') && $user->canDo('accounting', 'view')],
            ['Báo cáo thu chi', 'dòng tiền cashflow', 'reports.index', ['type' => 'cashflow'], config('inventory.accounting_enabled') && $user->canDo('accounting', 'view')],
            ['Báo cáo VAT', 'thuế đầu vào đầu ra', 'tax-reports.index', [], config('inventory.accounting_enabled') && config('inventory.vat_enabled') && $user->canDo('accounting', 'view')],
            ['Cài đặt', 'thiết lập hệ thống cửa hàng', 'settings.edit', [], $user->canDo('settings', 'view')],
            ['Mẫu phiếu mua bán', 'template chứng từ', 'templates.edit', [], $user->canDo('templates', 'view')],
            ['Mẫu phiếu bảo hành', 'template tiếp nhận sửa chữa', 'warranty-templates.edit', [], $user->canDo('templates', 'view')],
            ['Tài khoản người dùng', 'user nhân viên phân quyền', 'users.index', [], $user->canDo('users', 'view')],
            ['Cập nhật hệ thống', 'update patch phiên bản', 'system.updates', [], $user->canDo('updates', 'view')],
            ['Nhật ký hoạt động', 'audit log thao tác', 'audit.activity', [], $user->canDo('logs', 'view')],
            ['Nhật ký đăng nhập', 'audit login phiên đăng nhập', 'audit.logins', [], $user->canDo('logs', 'view')],
            ['Thông tin hệ thống', 'phiên bản nền tảng', 'system.info', [], $user->canDo('updates', 'view')],
        ];
        $needle = $this->normalize($term);

        return collect($menus)
            ->filter(fn (array $menu): bool => $menu[4])
            ->filter(fn (array $menu): bool => str_contains($this->normalize($menu[0].' '.$menu[1]), $needle))
            ->take(8)
            ->map(fn (array $menu): array => [
                'kind' => 'menu',
                'label' => $menu[0],
                'meta' => 'Chức năng',
                'url' => route($menu[2], $menu[3]),
            ])
            ->values()
            ->all();
    }

    private function normalize(string $value): string
    {
        return Str::lower(Str::ascii($value));
    }
}
