<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class SystemDataResetService
{
    /** Child-to-parent order. Reset must never disable foreign keys globally. */
    private const DELETE_ORDER = [
        'assistant_events', 'assistant_sessions',
        'chat_messages', 'chat_participants', 'chat_conversations',
        'warranty_attachments', 'warranty_case_events', 'warranty_case_items', 'customer_assets',
        'warehouse_fulfillment_serials', 'serial_reservations',
        'stock_movements', 'serial_state_transitions', 'serial_terminal_dispositions',
        'accounting_transactions', 'inventory_return_quantity_claims',
        'inventory_return_items', 'inventory_returns',
        'shipments', 'equipment_usages', 'warehouse_transfers',
        'serial_batches', 'warranty_cases', 'serial_numbers',
        'product_prices', 'document_items', 'documents',
        'managed_files', 'user_notifications', 'login_session_requests', 'user_permissions',
        'login_logs', 'activity_logs', 'jobs', 'failed_jobs', 'job_batches',
        'password_reset_tokens', 'cache_locks', 'cache',
        'shipping_methods', 'accounting_accounts',
        'products', 'partners', 'warranties', 'units', 'product_categories', 'vat_taxes',
        'inventory_zones', 'warehouses', 'document_templates', 'settings',
    ];

    public function counts(): array
    {
        return collect(self::DELETE_ORDER)
            ->filter(fn (string $table) => Schema::hasTable($table))
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])
            ->all();
    }

    public function reset(int $currentUserId, ?string $currentSessionId): void
    {
        if (! Schema::hasTable('users') || ! DB::table('users')->where('id', $currentUserId)->exists()) {
            throw new RuntimeException('The current Super Admin must exist before data can be reset.');
        }

        $files = $this->collectUploadedFiles();
        $deleted = $this->counts();
        $tables = array_values(array_filter(self::DELETE_ORDER, fn (string $table) => Schema::hasTable($table)));

        DB::transaction(function () use ($tables, $currentUserId, $currentSessionId, $deleted): void {
            foreach ($tables as $table) {
                DB::table($table)->delete();
            }

            $this->clearOtherSessions($currentSessionId);
            $this->clearOtherUsers($currentUserId);
            $bootstrap = $this->bootstrap($currentUserId);

            if (Schema::hasTable('activity_logs')) {
                DB::table('activity_logs')->insert([
                    'user_id' => $currentUserId,
                    'action' => 'system.data_reset',
                    'subject_type' => 'system',
                    'subject_id' => null,
                    'before' => json_encode(['deleted' => $deleted], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'after' => json_encode([
                        'retained' => ['current_super_admin', 'current_session'],
                        'bootstrap' => $bootstrap,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'reason' => 'System data reset completed.',
                    'ip_address' => request()?->ip(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        // MySQL DDL is deliberately outside the transaction.
        foreach ($tables as $table) {
            $this->resetIncrement($table);
        }

        Cache::flush();
        foreach ($files as $file) {
            $this->deletePublicUpload($file);
        }
    }

    private function clearOtherSessions(?string $currentSessionId): void
    {
        if (! Schema::hasTable('sessions')) {
            return;
        }

        $sessions = DB::table('sessions');
        $currentSessionId ? $sessions->where('id', '!=', $currentSessionId)->delete() : $sessions->delete();
    }

    private function clearOtherUsers(int $currentUserId): void
    {
        if (Schema::hasColumn('users', 'active_session_id')) {
            DB::table('users')->where('id', '!=', $currentUserId)->update(['active_session_id' => null]);
        }
        DB::table('users')->where('id', '!=', $currentUserId)->delete();
    }

    /** @return array<string, int|array<int, string>> */
    private function bootstrap(int $currentUserId): array
    {
        $now = now();
        $warehouseId = $this->bootstrapWarehouse($now);
        $zoneCodes = $this->bootstrapZones($warehouseId, $now);
        $this->bootstrapSettings($now, $warehouseId);
        $this->bootstrapTemplates($now);
        $this->bootstrapShippingMethods($now);
        $this->bootstrapAccountingAccounts($now);

        return [
            'super_admin_id' => $currentUserId,
            'default_warehouse_id' => $warehouseId,
            'inventory_zones' => $zoneCodes,
            'settings' => ['app_locale', 'store_name', 'currency_code'],
            'document_templates' => 2,
            'shipping_methods' => 5,
            'accounting_accounts' => 2,
        ];
    }

    private function bootstrapWarehouse($now): int
    {
        if (! Schema::hasTable('warehouses')) {
            return 0;
        }

        return (int) DB::table('warehouses')->insertGetId([
            'name' => __('ui.system_reset.default_warehouse'),
            'location' => null,
            'is_default' => true,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** @return array<int, string> */
    private function bootstrapZones(int $warehouseId, $now): array
    {
        if ($warehouseId === 0 || ! Schema::hasTable('inventory_zones')) {
            return [];
        }

        $zones = [
            'sellable' => 'Khu hàng có thể bán',
            'quarantine' => 'Hàng chờ kiểm tra',
            'defective' => 'Kho hàng lỗi',
        ];
        foreach ($zones as $code => $name) {
            DB::table('inventory_zones')->insert([
                'warehouse_id' => $warehouseId, 'code' => $code, 'name' => $name,
                'is_system' => true, 'active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        return array_keys($zones);
    }

    private function bootstrapSettings($now, int $warehouseId): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $settings = [
            'store_name' => 'Inventory Management', 'store_address' => '', 'store_phone' => '', 'store_footer' => '',
            'system_default_warehouse_id' => (string) $warehouseId,
            'app_locale' => 'en', 'currency_code' => 'VND', 'currency_suffix' => 'đ', 'vat_enabled' => '0',
            'used_new_enabled' => '0', 'warehouses_enabled' => '1', 'sale_fulfillment_mode' => 'direct',
            'equipment_usage_enabled' => '1', 'shipping_enabled' => '1', 'internal_chat_enabled' => '1',
            'accounting_enabled' => '1', 'warranty_management_enabled' => '1', 'warranty_storage_provider' => 'local',
            'inventory_alert_days' => '30', 'inventory_alert_quantity' => '5',
        ];
        foreach ($settings as $key => $value) {
            DB::table('settings')->insert(['key' => $key, 'value' => $value, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    private function bootstrapTemplates($now): void
    {
        if (! Schema::hasTable('document_templates')) {
            return;
        }

        foreach (['purchase' => 'Purchase document', 'sale' => 'Sale document'] as $type => $name) {
            DB::table('document_templates')->insert([
                'name' => 'Default template - '.$name, 'document_type' => $type,
                'html' => '<section class="document"><header>{{ store.name }}</header><h1>{{ document.title }}</h1><div>{{ document.code }}</div><table>{{ document.items }}</table><footer>{{ store.footer }}</footer></section>',
                'settings' => json_encode(['paper' => 'A4', 'footer_fixed' => true], JSON_UNESCAPED_UNICODE),
                'is_default' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    private function bootstrapShippingMethods($now): void
    {
        if (! Schema::hasTable('shipping_methods')) {
            return;
        }

        DB::table('shipping_methods')->insert([
            ['name' => 'Khách tự mang đến / tự đến lấy', 'type' => 'self', 'contact_name' => null, 'contact_phone' => null, 'tracking_url_template' => null, 'requires_staff' => false, 'requires_tracking_code' => false, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Tự giao', 'type' => 'staff', 'contact_name' => null, 'contact_phone' => null, 'tracking_url_template' => null, 'requires_staff' => true, 'requires_tracking_code' => false, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Grab', 'type' => 'third_party', 'contact_name' => null, 'contact_phone' => null, 'tracking_url_template' => null, 'requires_staff' => false, 'requires_tracking_code' => false, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Viettel Post', 'type' => 'carrier', 'contact_name' => null, 'contact_phone' => null, 'tracking_url_template' => null, 'requires_staff' => false, 'requires_tracking_code' => true, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'J&T Express', 'type' => 'carrier', 'contact_name' => null, 'contact_phone' => null, 'tracking_url_template' => null, 'requires_staff' => false, 'requires_tracking_code' => true, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    private function bootstrapAccountingAccounts($now): void
    {
        if (! Schema::hasTable('accounting_accounts')) {
            return;
        }

        DB::table('accounting_accounts')->insert([
            ['name' => 'Quỹ tiền mặt', 'type' => 'cash', 'opening_balance' => 0, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Tài khoản ngân hàng', 'type' => 'bank', 'opening_balance' => 0, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    private function collectUploadedFiles(): array
    {
        $paths = [];
        if (Schema::hasTable('managed_files')) $paths = array_merge($paths, DB::table('managed_files')->pluck('path')->all());
        if (Schema::hasTable('warranty_attachments')) $paths = array_merge($paths, DB::table('warranty_attachments')->where('storage_provider', 'local')->pluck('path')->all());
        if (Schema::hasTable('settings')) $paths = array_merge($paths, DB::table('settings')->whereIn('key', ['store_logo', 'login_background'])->pluck('value')->all());

        return array_values(array_unique(array_filter($paths, 'is_string')));
    }

    private function deletePublicUpload(string $relativePath): void
    {
        $normalized = str_replace('\\', '/', ltrim($relativePath, '/'));
        if (! str_starts_with($normalized, 'uploads/') && ! preg_match('#^images/store-logo-custom\.(png|jpe?g|webp)$#i', $normalized)) return;

        $publicRoot = realpath(public_path());
        $path = public_path($normalized);
        $directory = realpath(dirname($path));
        if ($publicRoot && $directory && str_starts_with($directory, $publicRoot) && is_file($path)) File::delete($path);
    }

    protected function resetIncrement(string $table): void
    {
        if (! Schema::hasColumn($table, 'id')) return;

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
        elseif ($driver === 'sqlite' && Schema::hasTable('sqlite_sequence')) DB::table('sqlite_sequence')->where('name', $table)->delete();
        elseif ($driver === 'pgsql') DB::statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), 1, false)");
    }
}
