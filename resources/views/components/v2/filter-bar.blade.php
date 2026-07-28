@props([
    'method' => 'GET',
    'action' => null,
])

<form
    method="{{ strtoupper($method) === 'GET' ? 'GET' : 'POST' }}"
    @if($action) action="{{ $action }}" @endif
    {{ $attributes->class(['v2-filter-bar']) }}
>
    @if(strtoupper($method) !== 'GET')
        @csrf
    @endif
    <div class="v2-filter-bar__fields">{{ $slot }}</div>
    @isset($actions)
        <div class="v2-filter-bar__actions">{{ $actions }}</div>
    @endisset
</form>
