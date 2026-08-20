<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'active', 'active_session_id'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'active' => 'boolean'];
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin'], true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function roleLabel(): string
    {
        return match ($this->permissionRole()) {
            'super_admin' => __('ui.users.role_super_admin'),
            'admin' => __('ui.users.role_admin'),
            'sales' => __('ui.users.role_sales'),
            'warehouse' => __('ui.users.role_warehouse'),
            'accountant' => __('ui.users.role_accountant'),
            'technician' => __('ui.users.role_technician'),
            'warranty' => __('ui.users.role_warranty'),
            default => __('ui.users.role_sales'),
        };
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(UserPermission::class);
    }

    public function permissionKeys(): array
    {
        if (! $this->exists) {
            return [];
        }

        if (! $this->relationLoaded('permissions')) {
            $this->load('permissions');
        }

        return $this->permissions
            ->reject(fn (UserPermission $permission): bool => $this->isInternalPermissionMarker($permission))
            ->map(fn (UserPermission $permission): string => $permission->module.'.'.$permission->action)
            ->values()
            ->all();
    }

    public function hasCustomPermissions(): bool
    {
        if (! $this->exists) {
            return false;
        }

        if (! $this->relationLoaded('permissions')) {
            $this->load('permissions');
        }

        return $this->permissions->contains(
            fn (UserPermission $permission): bool => ! $this->isProfileMarker($permission)
        );
    }

    public function hasCustomizedPermissionSet(): bool
    {
        if (! $this->hasCustomPermissions() || $this->isSuperAdmin()) {
            return false;
        }

        $assigned = $this->permissionKeys();
        $defaults = config('permissions.role_defaults.'.$this->permissionRole(), []);
        sort($assigned);
        sort($defaults);

        return $assigned !== $defaults;
    }

    public function permissionRole(): string
    {
        if (! $this->exists) {
            return $this->role ?: 'employee';
        }

        if (! $this->relationLoaded('permissions')) {
            $this->load('permissions');
        }

        $profile = $this->permissions->first(
            fn (UserPermission $permission): bool => $this->isProfileMarker($permission)
        )?->action;

        return is_string($profile) && array_key_exists($profile, config('permissions.role_defaults', []))
            ? $profile
            : $this->role;
    }

    public function canDo(string $module, string $action = 'view'): bool
    {
        if (! $this->exists) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        if (! $this->relationLoaded('permissions')) {
            $this->load('permissions');
        }

        if (! $this->hasCustomPermissions()) {
            $defaults = config('permissions.role_defaults.'.$this->permissionRole(), []);

            return in_array('*', $defaults, true)
                || in_array($module.'.'.$action, $defaults, true);
        }

        return $this->permissions->contains(
            fn (UserPermission $permission): bool => $permission->module === $module && $permission->action === $action
        );
    }

    public function isSalesProfile(): bool
    {
        if ($this->isAdmin()) {
            return false;
        }

        $permissionRole = $this->permissionRole();

        return $permissionRole === 'sales'
            || ($permissionRole === 'employee' && ! $this->hasCustomPermissions());
    }

    public function canAccessDocumentRecord(InventoryDocument $document): bool
    {
        if (! $this->isSalesProfile() || ! in_array($document->type, ['sale', 'quotation'], true)) {
            return true;
        }

        $ownerId = $document->type === 'sale'
            ? ($document->salesperson_id ?: $document->created_by)
            : $document->created_by;

        return (int) $ownerId === (int) $this->id;
    }

    private function isInternalPermissionMarker(UserPermission $permission): bool
    {
        $marker = config('permissions.custom_marker', []);

        return ($permission->module === ($marker['module'] ?? '__custom__')
                && $permission->action === ($marker['action'] ?? 'permissions'))
            || $this->isProfileMarker($permission);
    }

    private function isProfileMarker(UserPermission $permission): bool
    {
        return $permission->module === config('permissions.profile_marker.module', '__role__');
    }

    public function homeRouteName(): ?string
    {
        foreach ([
            ['dashboard', 'view', 'dashboard'],
            ['inventory', 'view', 'inventory.index'],
            ['products', 'view', 'products.index'],
            ['partners', 'view', 'partners.index'],
            ['purchase', 'view', 'documents.purchase.index'],
            ['sale', 'view', 'documents.sale.index'],
            ['quotation', 'view', 'documents.quotation.index'],
            ['warranty_cases', 'view', 'warranty-cases.index'],
            ['accounting', 'view', 'accounting.index'],
            ['settings', 'view', 'settings.edit'],
        ] as [$module, $action, $routeName]) {
            if ($this->canDo($module, $action)) {
                return $routeName;
            }
        }

        return 'guide.index';
    }
}
