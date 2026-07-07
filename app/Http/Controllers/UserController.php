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

        $roleRule = Rule::in($request->user()->isSuperAdmin() ? ['super_admin', 'admin', 'employee'] : ['admin', 'employee']);
        $allowedPermissionKeys = $this->allowedPermissionKeys();
        $data = $request->validate([
            'name' => ['required', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user)],
            'role' => ['required', $roleRule],
            'active' => ['nullable', 'boolean'],
            'password' => [$user->exists ? 'nullable' : 'required', 'nullable', 'min:8', 'confirmed'],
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

        if ($user->exists && $request->user()->is($user) && ($data['role'] ?? null) !== $user->role) {
            return back()->withErrors(['role' => __('ui.users.cannot_change_self_role')])->withInput();
        }

        if (! $request->user()->isSuperAdmin() && $user->exists && $user->isAdmin() && ($data['role'] ?? null) === 'employee') {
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

        $permissions = $this->normalizePermissions($request->input('permissions', []));
        if ($request->user()->isSuperAdmin() && ! (($data['role'] ?? $user->role) === 'super_admin') && $permissions === []) {
            return back()->withErrors(['permissions' => __('ui.users.permissions_required')])->withInput();
        }
        unset($data['permissions']);

        if (! ($data['password'] ?? null)) {
            unset($data['password']);
        }

        $before = $user->exists ? $user->toArray() : null;

        DB::transaction(function () use ($data, $permissions, $request, $user): void {
            $user->fill($data)->save();

            if ($request->user()->isSuperAdmin() && ! $user->isSuperAdmin()) {
                $user->permissions()->delete();
                foreach ($permissions as $permission) {
                    [$module, $action] = explode('.', $permission, 2);
                    UserPermission::query()->create([
                        'user_id' => $user->id,
                        'module' => $module,
                        'action' => $action,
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
        $permissionKeys = old('permissions');
        if ($permissionKeys === null) {
            $permissionKeys = $user->exists ? $user->permissionKeys() : [];
            if ($permissionKeys === []) {
                $permissionKeys = $this->defaultPermissions($user->role ?: 'employee');
            }
        }

        return view('users.form', [
            'user' => $user,
            'permissionModules' => config('permissions.modules', []),
            'permissionActions' => config('permissions.actions', []),
            'userPermissionKeys' => $permissionKeys,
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
        if ($role === 'admin') {
            $permissions = [];
            foreach (config('permissions.modules', []) as $module => $meta) {
                foreach (($meta['actions'] ?? []) as $key => $value) {
                    $action = is_int($key) ? $value : $key;
                    $permissions[] = $module.'.'.$action;
                }
            }

            return $permissions;
        }

        return ['inventory.view'];
    }
}
