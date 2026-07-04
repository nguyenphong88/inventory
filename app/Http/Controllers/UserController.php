<?php

namespace App\Http\Controllers;

use App\Models\User;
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
        return view('users.index', ['users' => User::query()->orderBy('name')->paginate(Pagination::perPage($request))->withQueryString()]);
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User(['active' => true])]);
    }

    public function edit(Request $request, User $user): View
    {
        abort_if($user->isSuperAdmin() && ! $request->user()->isSuperAdmin(), 403);

        return view('users.form', compact('user'));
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
        abort_if($request->user()->is($user), 422, 'Không thể xóa chính tài khoản đang đăng nhập.');

        $before = $user->toArray();

        try {
            $user->delete();
            ActivityLogger::record('user.deleted', $user, $before, null);

            return redirect()->route('users.index')->with('success', 'Đã xóa tài khoản.');
        } catch (QueryException) {
            $user->forceFill(['active' => false, 'active_session_id' => null])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            ActivityLogger::record('user.locked', $user, $before, $user->fresh()->toArray());

            return redirect()->route('users.index')->with('success', 'Tài khoản đã có lịch sử nên đã khóa thay vì xóa.');
        }
    }

    private function save(Request $request, User $user): RedirectResponse
    {
        abort_if($user->exists && $user->isSuperAdmin() && ! $request->user()->isSuperAdmin(), 403);

        $roleRule = $request->user()->isSuperAdmin() ? 'in:super_admin,admin,employee' : 'in:admin,employee';
        $data = $request->validate([
            'name' => ['required', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user)],
            'role' => ['required', $roleRule],
            'active' => ['nullable', 'boolean'],
            'password' => [$user->exists ? 'nullable' : 'required', 'nullable', 'min:8', 'confirmed'],
        ]);

        if ($user->exists && $request->user()->is($user) && ($data['role'] ?? null) !== $user->role) {
            return back()->withErrors(['role' => 'Không thể tự đổi vai trò của chính tài khoản đang đăng nhập.'])->withInput();
        }

        if (! $request->user()->isSuperAdmin() && $user->exists && $user->isAdmin() && ($data['role'] ?? null) === 'employee') {
            return back()->withErrors(['role' => 'Chỉ super admin mới được hạ quyền tài khoản quản trị.'])->withInput();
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
            return back()->withErrors(['active' => 'Không thể tự khóa tài khoản đang đăng nhập.'])->withInput();
        }

        if (! ($data['password'] ?? null)) {
            unset($data['password']);
        }

        $before = $user->exists ? $user->toArray() : null;
        $user->fill($data)->save();

        if (array_key_exists('active', $data) && ! $data['active']) {
            $user->forceFill(['active_session_id' => null])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        ActivityLogger::record($before ? 'user.updated' : 'user.created', $user, $before, $user->fresh()->toArray());

        return redirect()->route('users.index')->with('success', 'Đã lưu tài khoản.');
    }
}
