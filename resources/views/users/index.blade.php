@extends('layouts.app')
@section('title', __('ui.users.index_title'))
@section('content')
<div class="topbar">
    <h1>{{ __('ui.users.index_title') }}</h1>
    @if(auth()->user()->canDo('users', 'create'))
        <a class="button primary" href="{{ route('users.create') }}">{{ __('ui.users.create_title') }}</a>
    @endif
</div>

<section class="panel mobile-table">
    <div class="list-tools">@include('partials.per-page')</div>
    <table>
        <thead>
            <tr>
                <th>{{ __('ui.users.name') }}</th>
                <th>{{ __('ui.users.email') }}</th>
                <th>{{ __('ui.users.role') }}</th>
                <th>{{ __('ui.users.status') }}</th>
                <th>{{ __('ui.actions.actions') }}</th>
            </tr>
        </thead>
        <tbody>
        @foreach($users as $user)
            <tr>
                <td data-label="{{ __('ui.users.name') }}">{{ $user->name }}</td>
                <td data-label="{{ __('ui.users.email') }}">{{ $user->email }}</td>
                <td data-label="{{ __('ui.users.role') }}">{{ $user->roleLabel() }}</td>
                <td data-label="{{ __('ui.users.status') }}">
                    <span class="status {{ $user->active ? 'paid' : 'overdue' }}">
                        {{ $user->active ? __('ui.users.active') : __('ui.users.locked_status') }}
                    </span>
                </td>
                <td data-label="{{ __('ui.actions.actions') }}" class="row-actions">
                    @if(auth()->user()->canDo('users', 'edit') && (! $user->isSuperAdmin() || auth()->user()->isSuperAdmin()))
                        <a class="button" href="{{ route('users.edit',$user) }}">{{ __('ui.actions.edit') }}</a>
                    @endif
                    @if(auth()->user()->canDo('users', 'delete') && auth()->user()->isSuperAdmin() && ! auth()->user()->is($user))
                        <form method="POST" action="{{ route('users.destroy',$user) }}" onsubmit="return confirm(@js(__('ui.users.delete_or_lock_confirm', ['name' => $user->name])))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="danger-button">{{ __('ui.actions.delete') }}</button>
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
