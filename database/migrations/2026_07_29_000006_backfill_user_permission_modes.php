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

        DB::table('users')
            ->where('role', '!=', 'super_admin')
            ->orderBy('id')
            ->get(['id', 'role'])
            ->each(function (object $user) use ($customMarker, $profileModule, $profiles): void {
                $hasCustomMarker = DB::table('user_permissions')
                    ->where('user_id', $user->id)
                    ->where('module', $customMarker['module'])
                    ->where('action', $customMarker['action'])
                    ->exists();

                if ($hasCustomMarker) {
                    return;
                }

                $profile = DB::table('user_permissions')
                    ->where('user_id', $user->id)
                    ->where('module', $profileModule)
                    ->value('action');
                $profile = is_string($profile) && array_key_exists($profile, $profiles)
                    ? $profile
                    : $user->role;
                $defaults = array_values(array_filter(
                    $profiles[$profile] ?? [],
                    fn (string $permission): bool => $permission !== '*'
                ));

                if ($defaults === []) {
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

                if ($stored === []) {
                    return;
                }

                sort($defaults);
                $historicalPresets = match ($profile) {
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
                    default => [],
                };
                $matchesPreset = $stored === $defaults;

                foreach ($historicalPresets as $historicalPreset) {
                    sort($historicalPreset);
                    $matchesPreset = $matchesPreset || $stored === $historicalPreset;
                }

                if ($matchesPreset) {
                    DB::table('user_permissions')
                        ->where('user_id', $user->id)
                        ->where('module', '!=', $profileModule)
                        ->delete();

                    return;
                }

                DB::table('user_permissions')->insertOrIgnore([
                    'user_id' => $user->id,
                    'module' => $customMarker['module'],
                    'action' => $customMarker['action'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        // Không xóa marker vì có thể đã được dùng để lưu quyền tùy chỉnh sau nâng cấp.
    }
};
