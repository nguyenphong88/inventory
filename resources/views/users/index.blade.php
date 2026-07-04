@extends('layouts.app')
@section('title','Tài khoản')
@section('content')
<div class="topbar">
    <h1>Tài khoản</h1>
    <a class="button primary" href="{{ route('users.create') }}">Tạo tài khoản</a>
</div>

<section class="panel mobile-table">
    <div class="list-tools">@include('partials.per-page')</div>
    <table>
        <thead>
            <tr>
                <th>Tên</th>
                <th>Email</th>
                <th>Vai trò</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
        @foreach($users as $user)
            <tr>
                <td data-label="Tên">{{ $user->name }}</td>
                <td data-label="Email">{{ $user->email }}</td>
                <td data-label="Vai trò">{{ $user->roleLabel() }}</td>
                <td data-label="Trạng thái"><span class="status {{ $user->active ? 'paid' : 'overdue' }}">{{ $user->active ? 'Đang hoạt động' : 'Đã khóa' }}</span></td>
                <td data-label="Thao tác" class="row-actions">
                    @if(! $user->isSuperAdmin() || auth()->user()->isSuperAdmin())
                        <a class="button" href="{{ route('users.edit',$user) }}">Sửa</a>
                    @endif
                    @if(auth()->user()->isSuperAdmin() && ! auth()->user()->is($user))
                        <form method="POST" action="{{ route('users.destroy',$user) }}" onsubmit="return confirm('Xóa hoặc khóa tài khoản {{ $user->name }}? Nếu tài khoản đã có lịch sử, hệ thống sẽ khóa thay vì xóa để bảo toàn dữ liệu.')">
                            @csrf
                            @method('DELETE')
                            <button class="danger-button">Xóa</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    {{ $users->links() }}
</section>
@endsection
