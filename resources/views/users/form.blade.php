@extends('layouts.app')
@section('title', $user->exists ? __('ui.users.edit_title') : __('ui.users.create_title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush

@section('content')
<x-v2.page :title="$user->exists ? __('ui.users.edit_title') : __('ui.users.create_title')" class="graphite-users graphite-form-page">
<x-v2.panel as="form" class="v2-form" body-class="form-grid" method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
    @csrf
    @if($user->exists) @method('PUT') @endif

    <label>{{ __('ui.users.name') }}
        <input name="name" data-assistant-target="user.name" value="{{ old('name', $user->name) }}" required>
    </label>
    <label>{{ __('ui.users.email') }}
        <input type="email" name="email" data-assistant-target="user.email" value="{{ old('email', $user->email) }}" required>
    </label>
    <label>{{ __('ui.users.role') }}
        <select name="role" id="user-role" data-assistant-target="user.role" required>
            <option value="sales" @selected(old('role', $userPermissionRole) === 'sales')>{{ __('ui.users.role_sales') }}</option>
            <option value="warehouse" @selected(old('role', $userPermissionRole) === 'warehouse')>{{ __('ui.users.role_warehouse') }}</option>
            <option value="accountant" @selected(old('role', $userPermissionRole) === 'accountant')>{{ __('ui.users.role_accountant') }}</option>
            <option value="warranty" @selected(old('role', $userPermissionRole) === 'warranty')>{{ __('ui.users.role_warranty') }}</option>
            <option value="admin" @selected(old('role', $userPermissionRole) === 'admin')>{{ __('ui.users.role_admin') }}</option>
            @if(auth()->user()->isSuperAdmin())
                <option value="super_admin" @selected(old('role', $userPermissionRole) === 'super_admin')>{{ __('ui.users.role_super_admin') }}</option>
            @endif
        </select>
    </label>

    @if(auth()->user()->isSuperAdmin() && ! ($user->exists && auth()->user()->is($user)))
        <label class="check" data-assistant-target="user.active">{{ __('ui.users.status') }}
            <input type="hidden" name="active" value="0">
            <input type="checkbox" name="active" value="1" @checked(old('active', $user->exists ? $user->active : true))>
            {{ __('ui.users.active') }}
        </label>
    @elseif(auth()->user()->isSuperAdmin())
        <label data-assistant-target="user.active">{{ __('ui.users.status') }}
            <input value="{{ __('ui.users.active') }}" disabled>
        </label>
    @else
        <div></div>
    @endif

    <label>{{ $user->exists ? __('ui.users.password_optional') : __('ui.users.password') }}
        <input type="password" name="password" data-assistant-target="user.password" minlength="8" @required(! $user->exists)>
    </label>
    <label>{{ __('ui.users.password_confirmation') }}
        <input type="password" name="password_confirmation" data-assistant-target="user.password_confirmation" minlength="8" @required(! $user->exists)>
    </label>

    @if(auth()->user()->isSuperAdmin())
        <section class="full" data-assistant-target="user.permissions">
            <input type="hidden" name="permissions_mode" id="permissions-mode"
                value="{{ old('permissions_mode', $user->exists && $user->hasCustomPermissions() ? 'custom' : 'profile') }}">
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

    <div class="full actions" data-assistant-target="user.submit">
        <button class="primary" type="submit">{{ __('ui.actions.save') }}</button>
        <a class="button" href="{{ route('users.index') }}">{{ __('ui.actions.cancel') }}</a>
    </div>
</x-v2.panel>
</x-v2.page>
@if(auth()->user()->isSuperAdmin())
<script>
(() => {
    const presets = @json($rolePermissionPresets);
    const role = document.getElementById('user-role');
    const mode = document.getElementById('permissions-mode');
    const permissions = [...document.querySelectorAll('input[name="permissions[]"]')];
    permissions.forEach(input => input.addEventListener('change', () => {
        if (mode) mode.value = 'custom';
    }));
    role?.addEventListener('change', () => {
        const selected = new Set(presets[role.value] || []);
        permissions.forEach(input => { input.checked = selected.has(input.value); });
        if (mode) mode.value = 'profile';
    });
})();
</script>
@endif
@endsection
