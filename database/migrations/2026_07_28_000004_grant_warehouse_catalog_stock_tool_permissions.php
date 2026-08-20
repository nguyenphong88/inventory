<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $customMarker = config('permissions.custom_marker', ['module' => '__custom__', 'action' => 'permissions']);
        $warehouseUserIds = DB::table('user_permissions')
            ->where('module', config('permissions.profile_marker.module', '__role__'))
            ->where('action', 'warehouse')
            ->pluck('user_id');

        $legacyDefaults = [
            'dashboard.view', 'products.view',
            'purchase.view', 'purchase.print',
            'sale.view', 'sale.print',
            'inventory.view', 'inventory.edit', 'inventory.export',
            'warehouse.view', 'warehouse.create', 'warehouse.edit', 'warehouse.manage',
            'equipment.view', 'equipment.create', 'equipment.edit',
        ];
        $permissions = [
            'product_categories.view', 'product_categories.create', 'product_categories.edit',
            'units.view', 'units.create', 'units.edit',
            'warranties.view', 'warranties.create', 'warranties.edit',
            'products.import', 'products.opening_stock', 'products.serial_tools',
        ];

        foreach ($warehouseUserIds as $userId) {
            $storedPermissions = DB::table('user_permissions')
                ->where('user_id', $userId)
                ->whereNot('module', config('permissions.profile_marker.module', '__role__'))
                ->whereNot(function ($query) use ($customMarker): void {
                    $query->where('module', $customMarker['module'])
                        ->where('action', $customMarker['action']);
                })
                ->get(['module', 'action'])
                ->map(fn ($permission): string => $permission->module.'.'.$permission->action)
                ->sort()
                ->values()
                ->all();

            $expectedLegacyDefaults = $legacyDefaults;
            sort($expectedLegacyDefaults);
            if ($storedPermissions !== [] && $storedPermissions !== $expectedLegacyDefaults) {
                continue;
            }

            foreach ($permissions as $permission) {
                [$module, $action] = explode('.', $permission, 2);
                DB::table('user_permissions')->insertOrIgnore([
                    'user_id' => $userId,
                    'module' => $module,
                    'action' => $action,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Giữ nguyên quyền do Super Admin có thể đã tùy chỉnh sau khi cập nhật.
    }
};
