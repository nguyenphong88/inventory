@extends('layouts.app')
@section('title', $user->exists ? __('ui.users.edit_title') : __('ui.users.create_title'))
@section('content')
<style>
.permission-grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(240px,1fr))}
.permission-row{border:1px solid var(--border);border-radius:10px;padding:12px;background:var(--surface-2)}
.permission-row legend{padding:0 6px;font-weight:700}
.permission-options{display:grid;gap:8px;margin-top:8px}
.permission-options .check{display:flex;align-items:center;gap:8px;min-height:32px}
.permission-options input{width:16px;height:16px;min-width:16px}
</style>

<h1>@yield('title')</h1>
<form class="panel form-grid" method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
    @csrf
    @if($user->exists) @method('PUT') @endif

    <label>{{ __('ui.users.name') }}
        <input name="name" value="{{ old('name', $user->name) }}" required>
    </label>
    <label>{{ __('ui.users.email') }}
        <input type="email" name="email" value="{{ old('email', $user->email) }}" required>
    </label>
    <label>{{ __('ui.users.role') }}
        <select name="role" id="user-role">
            <option value="employee" @selected(old('role', $userPermissionRole) === 'employee')>{{ __('ui.users.role_employee') }}</option>
            <option value="accountant" @selected(old('role', $userPermissionRole) === 'accountant')>{{ __('ui.users.role_accountant') }}</option>
            <option value="technician" @selected(old('role', $userPermissionRole) === 'technician')>{{ __('ui.users.role_technician') }}</option>
            <option value="warranty" @selected(old('role', $userPermissionRole) === 'warranty')>{{ __('ui.users.role_warranty') }}</option>
            <option value="admin" @selected(old('role', $userPermissionRole) === 'admin')>{{ __('ui.users.role_admin') }}</option>
            @if(auth()->user()->isSuperAdmin())
                <option value="super_admin" @selected(old('role', $userPermissionRole) === 'super_admin')>{{ __('ui.users.role_super_admin') }}</option>
            @endif
        </select>
    </label>

    @if(auth()->user()->isSuperAdmin() && ! ($user->exists && auth()->user()->is($user)))
        <label class="check">{{ __('ui.users.status') }}
            <input type="hidden" name="active" value="0">
            <input type="checkbox" name="active" value="1" @checked(old('active', $user->exists ? $user->active : true))>
            {{ __('ui.users.active') }}
        </label>
    @elseif(auth()->user()->isSuperAdmin())
        <label>{{ __('ui.users.status') }}
            <input value="{{ __('ui.users.active') }}" disabled>
        </label>
    @else
        <div></div>
    @endif

    <label>{{ $user->exists ? __('ui.users.password_optional') : __('ui.users.password') }}
        <input type="password" name="password" @required(! $user->exists)>
    </label>
    <label>{{ __('ui.users.password_confirmation') }}
        <input type="password" name="password_confirmation" @required(! $user->exists)>
    </label>

    @if(auth()->user()->isSuperAdmin())
        <section class="full">
            <h2>{{ __('ui.users.permissions') }}</h2>
            <p class="muted">{{ __('ui.users.permissions_help') }}</p>
            <div class="permission-grid">
                @foreach($permissionModules as $module => $meta)
                    <fieldset class="permission-row">
                        <legend>{{ __($meta['label']) }}</legend>
                        <div class="permission-options">
                            @foreach(($meta['actions'] ?? []) as $key => $value)
                                @php($action = is_int($key) ? $value : $key)
                                @php($labelKey = is_int($key) ? ($permissionActions[$action] ?? 'ui.users.permission_'.$action) : $value)
                                @php($permissionKey = $module.'.'.$action)
                                <label class="check">
                                    <input type="checkbox" name="permissions[]" value="{{ $permissionKey }}" @checked(in_array($permissionKey, $userPermissionKeys, true))>
                                    <span>{{ __($labelKey) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>
        </section>
    @endif

    <div class="full actions">
        <button class="primary" type="submit">{{ __('ui.actions.save') }}</button>
        <a class="button" href="{{ route('users.index') }}">{{ __('ui.actions.cancel') }}</a>
    </div>
</form>
@if(auth()->user()->isSuperAdmin())
<script>
(() => {
    const presets = @json($rolePermissionPresets);
    const role = document.getElementById('user-role');
    const permissions = [...document.querySelectorAll('input[name="permissions[]"]')];
    role?.addEventListener('change', () => {
        const selected = new Set(presets[role.value] || []);
        permissions.forEach(input => { input.checked = selected.has(input.value); });
    });
})();
</script>
@endif
@endsection
