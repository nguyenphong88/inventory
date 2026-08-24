<?php

namespace App\Services;

use App\Models\SerialNumber;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AssistantReadinessService
{
    public function report(User $user): array
    {
        $states = [
            $this->state('store_profile', 'Lựa chọn nghiệp vụ', $this->settingExists(['vat_enabled','used_new_enabled','warehouses_enabled']), 'Chưa lưu lựa chọn nghiệp vụ của cửa hàng.', 'settings.edit'),
            $this->state('store_name', 'Tên cửa hàng', $this->settingsFilled(['store_name']), 'Chưa có tên cửa hàng.', 'settings.edit'),
            $this->state('store_phone', 'Số điện thoại cửa hàng', $this->settingsFilled(['store_phone']), 'Chưa có số điện thoại cửa hàng.', 'settings.edit'),
            $this->state('store_address', 'Địa chỉ cửa hàng', $this->settingsFilled(['store_address']), 'Chưa có địa chỉ cửa hàng.', 'settings.edit'),
            $this->state('warehouse', 'Kho vật lý', $this->count('warehouses', ['active'=>1]) > 0, 'Chưa có kho đang hoạt động.', 'warehouses.index'),
            $this->zoneState(),
            $this->catalogState(),
            $this->state('products', 'Sản phẩm', $this->count('products', ['active'=>1]) > 0, 'Chưa có sản phẩm đang hoạt động.', 'products.create'),
            $this->openingStockState(),
            $this->state('partners', 'Đối tác', $this->count('partners') > 0, 'Chưa có khách hàng hoặc nhà cung cấp.', 'partners.create'),
            $this->state('employee_accounts', 'Tài khoản nhân viên', $this->employeeCount() > 0, 'Chưa có tài khoản nhân viên hoạt động.', 'users.create'),
            $this->state('document_pdf', 'Mẫu phiếu và PDF', Schema::hasTable('document_templates') && DB::table('document_templates')->exists(), 'Chưa có cấu hình mẫu phiếu để kiểm tra bản in/PDF.', 'templates.edit'),
            $this->state('warranty_service', 'Bảo hành và dịch vụ', ! config('inventory.warranty_management_enabled') || Schema::hasTable('warranties'), 'Chức năng bảo hành đang bật nhưng dữ liệu nền chưa sẵn sàng.', 'warranty-cases.index'),
        ];
        $sellingDependencies = ['store_name','store_phone','store_address','warehouse','inventory_zones','catalog_basics','products','opening_stock','partners','document_pdf'];
        $readyMap = collect($states)->keyBy('key');
        $goLive = collect($sellingDependencies)->every(fn (string $key) => (bool) ($readyMap[$key]['ready'] ?? false));
        $states[] = $this->state('go_live', 'Sẵn sàng bắt đầu bán hàng', $goLive, 'Còn điều kiện bắt buộc cho bán hàng chưa hoàn tất.', 'assistant.setup');
        $presented = collect($states)->map(fn (array $state) => $this->present($user, $state))->values();
        $completed = $presented->where('ready', true)->count();

        return ['percentage' => $presented->count() ? (int) round($completed * 100 / $presented->count()) : 0, 'completed' => $completed, 'total' => $presented->count(), 'states' => $presented->all()];
    }

    public function stateFor(User $user, ?string $key): ?array
    {
        return collect($this->report($user)['states'])->firstWhere('key', $key);
    }

    private function zoneState(): array
    {
        $warehouses = $this->count('warehouses', ['active'=>1]);
        $zones = Schema::hasTable('inventory_zones') ? DB::table('inventory_zones')->where('active', true)->whereIn('code', ['sellable','quarantine','defective'])->count() : 0;
        return $this->state('inventory_zones', 'Khu tồn kho hệ thống', $warehouses > 0 && $zones === $warehouses * 3, 'Mỗi kho phải có đủ khu bán được, cách ly và hàng lỗi.', 'warehouses.index');
    }

    private function catalogState(): array
    {
        $basic = $this->count('product_categories') > 0 && $this->count('units') > 0;
        $vat = ! config('inventory.vat_enabled') || $this->count('vat_taxes') > 0;
        $prices = $this->count('products') === 0 || $this->count('product_prices') > 0;
        return $this->state('catalog_basics', 'Danh mục cơ bản', $basic && $vat && $prices, 'Cần loại sản phẩm, đơn vị và dữ liệu VAT/bảng giá khi chức năng tương ứng được dùng.', 'master.index', ['entity'=>'categories']);
    }

    private function openingStockState(): array
    {
        $opening = Schema::hasTable('stock_movements') ? (int) DB::table('stock_movements')->where('type', 'opening')->where('quantity_delta', '>', 0)->sum('quantity_delta') : 0;
        $storeSerials = Schema::hasTable('serial_numbers') && Schema::hasColumn('serial_numbers', 'ownership')
            ? SerialNumber::query()->where('ownership', 'store_stock')->whereNotNull('received_at')->count() : 0;
        $invalidSellable = Schema::hasTable('inventory_zones')
            ? SerialNumber::query()->where('status', 'available')->where(function ($query): void {
                $query->where('ownership', '!=', 'store_stock')->orWhereNotNull('disposition')->orWhereDoesntHave('inventoryZone', fn ($zone) => $zone->where('code', 'sellable'));
            })->count() : 1;
        $ready = $opening > 0 && $storeSerials >= $opening && $invalidSellable === 0;
        return $this->state('opening_stock', 'Tồn đầu kỳ và serial', $ready, 'Tồn đầu kỳ phải có đủ serial sở hữu cửa hàng; hiện có :opening đơn vị mở sổ và :serials serial hợp lệ.', 'products.opening-stock', [], ['opening' => $opening, 'serials' => $storeSerials]);
    }

    private function settingsFilled(array $keys): bool
    {
        if (! Schema::hasTable('settings')) return false;
        return DB::table('settings')->whereIn('key', $keys)->whereNotNull('value')->where('value', '!=', '')->distinct('key')->count('key') === count($keys);
    }

    private function settingExists(array $keys): bool
    {
        return Schema::hasTable('settings') && DB::table('settings')->whereIn('key', $keys)->distinct('key')->count('key') === count($keys);
    }

    private function employeeCount(): int
    {
        return Schema::hasTable('users') ? DB::table('users')->where('active', true)->whereNotIn('role', ['admin','super_admin'])->count() : 0;
    }

    private function count(string $table, array $where = []): int
    {
        if (! Schema::hasTable($table)) return 0;
        return DB::table($table)->where($where)->count();
    }

    private function state(string $key, string $label, bool $ready, string $reason, string $route, array $params = [], array $replacements = []): array
    {
        $label = $this->text('assistant.readiness.'.$key.'.label', $label, $replacements);
        $reason = $this->text('assistant.readiness.'.$key.'.reason', $reason, $replacements);
        return compact('key', 'label', 'ready', 'reason', 'route', 'params');
    }

    private function visible(User $user, string $route): bool
    {
        return match ($route) {
            'settings.edit' => $user->canDo('settings', 'view'), 'warehouses.index' => $user->canDo('warehouse', 'view'),
            'master.index' => $user->canDo('product_categories', 'view'),
            'products.create' => $user->canDo('products', 'create'), 'products.opening-stock' => $user->canDo('products', 'opening_stock'),
            'partners.create' => $user->canDo('partners', 'create'), 'users.create' => $user->canDo('users', 'create'),
            'templates.edit' => $user->canDo('templates', 'view'), 'warranty-cases.index' => $user->canDo('warranty_cases', 'view'),
            'assistant.setup' => $user->isAdmin() && $user->canDo('settings', 'view'),
            default => true,
        };
    }

    private function present(User $user, array $state): array
    {
        $actionable = $this->visible($user, $state['route']) && match ($state['key']) {
            'warehouse' => $user->canDo('warehouse', 'create'),
            'inventory_zones' => $user->canDo('warehouse', 'edit'),
            default => true,
        };
        if ($actionable) {
            return $state + ['actionable' => true];
        }

        return array_replace($state, [
            'route' => null,
            'params' => [],
            'actionable' => false,
            'reason' => $state['ready']
                ? __('assistant.readiness.ready_hidden')
                : $this->restrictedReason($state['key']),
        ]);
    }

    private function restrictedReason(string $key): string
    {
        return match ($key) {
            'warehouse', 'inventory_zones' => __('assistant.readiness.restricted.warehouse'),
            'opening_stock' => __('assistant.readiness.restricted.opening_stock'),
            default => __('assistant.readiness.restricted.default'),
        };
    }

    private function text(string $key, string $fallback, array $replacements = []): string
    {
        $translated = __($key, $replacements);

        return $translated === $key ? strtr($fallback, collect($replacements)->mapWithKeys(fn ($value, $name) => [':'.$name => $value])->all()) : $translated;
    }
}
