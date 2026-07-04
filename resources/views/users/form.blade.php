@extends('layouts.app')
@section('title',$user->exists?'Sửa tài khoản':'Tạo tài khoản')
@section('content')
<h1>@yield('title')</h1>
<form class="panel form-grid" method="POST" action="{{ $user->exists ? route('users.update',$user) : route('users.store') }}">
    @csrf
    @if($user->exists) @method('PUT') @endif

    <label>Họ tên
        <input name="name" value="{{ old('name',$user->name) }}" required>
    </label>
    <label>Email
        <input type="email" name="email" value="{{ old('email',$user->email) }}" required>
    </label>
    <label>Vai trò
        <select name="role">
            <option value="employee" @selected(old('role',$user->role ?: 'employee')==='employee')>Nhân viên</option>
            <option value="admin" @selected(old('role',$user->role)==='admin')>Quản trị</option>
            @if(auth()->user()->isSuperAdmin())
                <option value="super_admin" @selected(old('role',$user->role)==='super_admin')>Super Admin</option>
            @endif
        </select>
    </label>

    @if(auth()->user()->isSuperAdmin() && ! ($user->exists && auth()->user()->is($user)))
        <label class="check">Trạng thái
            <input type="hidden" name="active" value="0">
            <input type="checkbox" name="active" value="1" @checked(old('active',$user->exists ? $user->active : true))>
            Đang hoạt động
        </label>
    @elseif(auth()->user()->isSuperAdmin())
        <label>Trạng thái
            <input value="Đang hoạt động" disabled>
        </label>
    @else
        <div></div>
    @endif

    <label>Mật khẩu {{ $user->exists ? '(để trống nếu không đổi)' : '' }}
        <input type="password" name="password" @required(! $user->exists)>
    </label>
    <label>Xác nhận mật khẩu
        <input type="password" name="password_confirmation" @required(! $user->exists)>
    </label>

    <div class="full actions">
        <button class="primary">Lưu</button>
        <a class="button" href="{{ route('users.index') }}">Hủy</a>
    </div>
</form>
@endsection
