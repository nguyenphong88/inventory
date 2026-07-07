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
        return match ($this->role) {
            'super_admin' => __('ui.users.role_super_admin'),
            'admin' => __('ui.users.role_admin'),
            default => __('ui.users.role_employee'),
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
            ->map(fn (UserPermission $permission): string => $permission->module.'.'.$permission->action)
            ->all();
    }

    public function canDo(string $module, string $action = 'view'): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (! $this->exists) {
            return false;
        }

        if (! $this->relationLoaded('permissions')) {
            $this->load('permissions');
        }

        if ($this->permissions->isEmpty()) {
            return $this->role === 'admin'
                || ($this->role === 'employee' && $module === 'inventory' && $action === 'view');
        }

        return $this->permissions->contains(
            fn (UserPermission $permission): bool => $permission->module === $module && $permission->action === $action
        );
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

        return null;
    }
}
