<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $profileModule = config('permissions.profile_marker.module', '__role__');
        $customMarker = config('permissions.custom_marker', [
            'module' => '__custom__',
            'action' => 'permissions',
        ]);
        $profiles = config('permissions.role_defaults', []);
        $historicalPresets = $this->historicalPresets();

        DB::table('users')
            ->where('role', '!=', 'super_admin')
            ->orderBy('id')
            ->get(['id', 'role'])
            ->each(function (object $user) use ($customMarker, $historicalPresets, $profileModule, $profiles): void {
                $hasCustomMarker = DB::table('user_permissions')
                    ->where('user_id', $user->id)
                    ->where('module', $customMarker['module'])
                    ->where('action', $customMarker['action'])
                    ->exists();

                if (! $hasCustomMarker) {
                    return;
                }

                $profile = DB::table('user_permissions')
                    ->where('user_id', $user->id)
                    ->where('module', $profileModule)
                    ->value('action');
                $profile = is_string($profile) && array_key_exists($profile, $profiles)
                    ? $profile
                    : $user->role;
                $presets = $historicalPresets[$profile] ?? [];

                if ($presets === []) {
                    return;
                }

                $stored = DB::table('user_permissions')
                    ->where('user_id', $user->id)
                    ->where('module', '!=', $profileModule)
                    ->where(function ($query) use ($customMarker): void {
                        $query->where('module', '!=', $customMarker['module'])
                            ->orWhere('action', '!=', $customMarker['action']);
                    })
                    ->get(['module', 'action'])
                    ->map(fn (object $permission): string => $permission->module.'.'.$permission->action)
                    ->sort()
                    ->values()
                    ->all();

                $matchesHistoricalPreset = collect($presets)->contains(function (array $preset) use ($stored): bool {
                    sort($preset);

                    return $stored === $preset;
                });

                if (! $matchesHistoricalPreset) {
                    return;
                }

                DB::table('user_permissions')
                    ->where('user_id', $user->id)
                    ->where('module', '!=', $profileModule)
                    ->delete();
            });
    }

    public function down(): void
    {
        // Không thể khôi phục chắc chắn marker custom đã được tạo nhầm bởi bản nâng cấp cũ.
    }

    private function historicalPresets(): array
    {
        return [
            'employee' => [[
                'inventory.view', 'partners.view', 'products.view',
                'quotation.create', 'quotation.print', 'quotation.view',
                'sale.create', 'sale.print', 'sale.view',
                'warranty_cases.create', 'warranty_cases.view',
            ]],
            'sales' => [[
                'dashboard.view', 'inventory.view',
                'partners.create', 'partners.edit', 'partners.view', 'products.view',
                'quotation.create', 'quotation.edit', 'quotation.print', 'quotation.view',
                'sale.create', 'sale.edit', 'sale.print', 'sale.view',
            ]],
            'warehouse' => [[
                'dashboard.view', 'equipment.create', 'equipment.edit', 'equipment.view',
                'inventory.edit', 'inventory.export', 'inventory.view',
                'product_categories.create', 'product_categories.edit', 'product_categories.view',
                'products.import', 'products.opening_stock', 'products.serial_tools', 'products.view',
                'purchase.print', 'purchase.view', 'sale.print', 'sale.view',
                'units.create', 'units.edit', 'units.view',
                'warehouse.create', 'warehouse.edit', 'warehouse.manage', 'warehouse.view',
                'warranties.create', 'warranties.edit', 'warranties.view',
            ]],
            'accountant' => [[
                'accounting.create', 'accounting.edit', 'accounting.export', 'accounting.view',
                'dashboard.view', 'inventory.view', 'partners.view',
                'purchase.print', 'purchase.view', 'quotation.print', 'quotation.view',
                'reports.export', 'reports.print', 'reports.view', 'sale.print', 'sale.view',
            ]],
            'technician' => [[
                'dashboard.view', 'equipment.create', 'equipment.edit', 'equipment.view',
                'inventory.view', 'products.view', 'warranties.view',
                'warranty_cases.create', 'warranty_cases.edit', 'warranty_cases.print', 'warranty_cases.view',
            ]],
            'warranty' => [[
                'dashboard.view', 'inventory.view', 'partners.view', 'products.view', 'warranties.view',
                'warranty_cases.create', 'warranty_cases.edit', 'warranty_cases.print', 'warranty_cases.view',
            ]],
        ];
    }
};
