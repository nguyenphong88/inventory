@props([
    'label' => null,
])

<div
    {{ $attributes->class(['v2-responsive-list', 'mobile-table']) }}
    @if($label) role="region" aria-label="{{ $label }}" tabindex="0" @endif
>
    {{ $slot }}
</div>
