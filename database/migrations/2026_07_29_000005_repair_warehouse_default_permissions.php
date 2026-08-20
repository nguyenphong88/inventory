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
        $defaultPermissions = array_values(array_filter(
            config('permissions.role_defaults.warehouse', []),
            fn (string $permission): bool => $permission !== '*'
        ));

        $warehouseUserIds = DB::table('user_permissions')
            ->where('module', $profileModule)
            ->where('action', 'warehouse')
            ->whereNotExists(function ($query) use ($customMarker): void {
                $query->selectRaw('1')
                    ->from('user_permissions as custom_permissions')
                    ->whereColumn('custom_permissions.user_id', 'user_permissions.user_id')
                    ->where('custom_permissions.module', $customMarker['module'])
                    ->where('custom_permissions.action', $customMarker['action']);
            })
            ->pluck('user_id');

        foreach ($warehouseUserIds as $userId) {
            foreach ($defaultPermissions as $permission) {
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
        // Giữ nguyên quyền vì người quản trị có thể đã tùy chỉnh tài khoản sau khi cập nhật.
    }
};
