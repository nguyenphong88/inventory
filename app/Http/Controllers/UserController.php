<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserPermission;
use App\Services\ActivityLogger;
use App\Support\Pagination;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        return view('users.index', [
            'users' => User::query()
                ->with('permissions')
                ->orderBy('name')
                ->paginate(Pagination::perPage($request))
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->formView(new User(['active' => true]));
    }

    public function edit(Request $request, User $user): View
    {
        abort_if($user->isSuperAdmin() && ! $request->user()->isSuperAdmin(), 403);

        return $this->formView($user);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new User());
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        return $this->save($request, $user);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        abort_if($request->user()->is($user), 422, __('ui.users.cannot_delete_self'));

        $before = $user->toArray();

        try {
            $user->delete();
            ActivityLogger::record('user.deleted', $user, $before, null);

            return redirect()->route('users.index')->with('success', __('ui.users.deleted'));
        } catch (QueryException) {
            $user->forceFill(['active' => false, 'active_session_id' => null])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            ActivityLogger::record('user.locked', $user, $before, $user->fresh()->toArray());

            return redirect()->route('users.index')->with('success', __('ui.users.locked'));
        }
    }

    private function save(Request $request, User $user): RedirectResponse
    {
        abort_if($user->exists && $user->isSuperAdmin() && ! $request->user()->isSuperAdmin(), 403);

        $assignableRoles = ['admin', 'sales', 'warehouse', 'accountant', 'warranty'];
        if ($request->user()->isSuperAdmin()) {
            array_unshift($assignableRoles, 'super_admin');
        }
        $roleRule = Rule::in($assignableRoles);
        $allowedPermissionKeys = $this->allowedPermissionKeys();
        $data = $request->validate([
            'name' => ['required', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user)],
            'role' => ['required', $roleRule],
            'active' => ['nullable', 'boolean'],
            'password' => [$user->exists ? 'nullable' : 'required', 'nullable', 'min:8', 'confirmed'],
            'permissions_mode' => ['nullable', Rule::in(['profile', 'custom'])],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($allowedPermissionKeys)],
        ], [
            'role.in' => __('ui.users.validation_role_invalid'),
            'permissions.array' => __('ui.users.validation_permissions_array'),
            'permissions.*.in' => __('ui.users.validation_permission_invalid'),
            'password.required' => __('ui.users.validation_password_required'),
            'password.confirmed' => __('ui.users.validation_password_confirmed'),
            'password.min' => __('ui.users.validation_password_min', ['min' => 8]),
        ], [
            'name' => __('ui.users.name'),
            'email' => __('ui.users.email'),
            'role' => __('ui.users.role'),
            'active' => __('ui.users.status'),
            'password' => __('ui.users.password'),
            'password_confirmation' => __('ui.users.password_confirmation'),
            'permissions' => __('ui.users.permissions'),
            'permissions.*' => __('ui.users.permission_selected'),
        ]);
        $permissionRole = $data['role'];
        $data['role'] = in_array($permissionRole, ['sales', 'warehouse', 'accountant', 'warranty'], true)
            ? 'employee'
            : $permissionRole;

        if ($user->exists && $request->user()->is($user) && $permissionRole !== $user->permissionRole()) {
            return back()->withErrors(['role' => __('ui.users.cannot_change_self_role')])->withInput();
        }

        if (! $request->user()->isSuperAdmin() && $user->exists && $user->isAdmin() && ! in_array($permissionRole, ['admin', 'super_admin'], true)) {
            return back()->withErrors(['role' => __('ui.users.only_super_admin_can_demote')])->withInput();
        }

        if ($request->user()->isSuperAdmin()) {
            if ($user->exists && $request->user()->is($user)) {
                unset($data['active']);
            } else {
                $data['active'] = $request->boolean('active');
            }
        } else {
            unset($data['active']);
        }

        if ($user->exists && $request->user()->is($user) && array_key_exists('active', $data) && ! $data['active']) {
            return back()->withErrors(['active' => __('ui.users.cannot_lock_self')])->withInput();
        }

        $existingPermissionsMode = $user->exists && $user->hasCustomPermissions() ? 'custom' : 'profile';
        $permissionsMode = $request->user()->isSuperAdmin()
            ? $request->input('permissions_mode', $existingPermissionsMode)
            : 'profile';
        $permissions = $this->normalizePermissions($request->input('permissions', []));
        unset($data['permissions']);

        if (! ($data['password'] ?? null)) {
            unset($data['password']);
        }

        $before = $user->exists ? $user->toArray() : null;
        $previousPermissionRole = $user->exists ? $user->permissionRole() : null;

        DB::transaction(function () use ($data, $permissionRole, $permissions, $permissionsMode, $previousPermissionRole, $request, $user): void {
            $user->fill($data)->save();

            if ($request->user()->isSuperAdmin()) {
                $user->permissions()->delete();
                if ($permissionsMode === 'custom') {
                    $marker = config('permissions.custom_marker', ['module' => '__custom__', 'action' => 'permissions']);
                    UserPermission::query()->create([
                        'user_id' => $user->id,
                        'module' => $marker['module'],
                        'action' => $marker['action'],
                    ]);
                }
                if ($permissionRole !== $data['role']) {
                    UserPermission::query()->create([
                        'user_id' => $user->id,
                        'module' => config('permissions.profile_marker.module', '__role__'),
                        'action' => $permissionRole,
                    ]);
                }
                if ($permissionsMode === 'custom') {
                    foreach ($permissions as $permission) {
                        [$module, $action] = explode('.', $permission, 2);
                        UserPermission::query()->create([
                            'user_id' => $user->id,
                            'module' => $module,
                            'action' => $action,
                        ]);
                    }
                }
            } elseif ($previousPermissionRole !== $permissionRole) {
                $user->permissions()->delete();
                if ($permissionRole !== $data['role']) {
                    UserPermission::query()->create([
                        'user_id' => $user->id,
                        'module' => config('permissions.profile_marker.module', '__role__'),
                        'action' => $permissionRole,
                    ]);
                }
            }

            if (array_key_exists('active', $data) && ! $data['active']) {
                $user->forceFill(['active_session_id' => null])->save();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        });

        ActivityLogger::record($before ? 'user.updated' : 'user.created', $user, $before, $user->fresh()->toArray());

        return redirect()->route('users.index')->with('success', __('ui.users.saved'));
    }

    private function formView(User $user): View
    {
        $permissionRole = $user->exists ? $user->permissionRole() : 'sales';
        $permissionKeys = old('permissions');
        if ($permissionKeys === null) {
            $permissionKeys = $user->exists && $user->hasCustomPermissions()
                ? $user->permissionKeys()
                : $this->defaultPermissions($permissionRole);
        }

        $rolePermissionPresets = [];
        foreach (array_keys(config('permissions.role_defaults', [])) as $role) {
            $rolePermissionPresets[$role] = $this->defaultPermissions($role);
        }

        return view('users.form', [
            'user' => $user,
            'permissionModules' => config('permissions.modules', []),
            'permissionActions' => config('permissions.actions', []),
            'userPermissionKeys' => $permissionKeys,
            'rolePermissionPresets' => $rolePermissionPresets,
            'userPermissionRole' => $permissionRole,
        ]);
    }

    private function normalizePermissions(array $permissions): array
    {
        return array_values(array_intersect(array_unique($permissions), $this->allowedPermissionKeys()));
    }

    private function allowedPermissionKeys(): array
    {
        $allowed = [];
        foreach (config('permissions.modules', []) as $module => $meta) {
            foreach (($meta['actions'] ?? []) as $key => $value) {
                $action = is_int($key) ? $value : $key;
                $allowed[] = $module.'.'.$action;
            }
        }

        return $allowed;
    }

    private function defaultPermissions(string $role): array
    {
        $defaults = config('permissions.role_defaults.'.$role, []);
        if (in_array('*', $defaults, true)) {
            return $this->allowedPermissionKeys();
        }

        return array_values(array_intersect($defaults, $this->allowedPermissionKeys()));
    }
}
