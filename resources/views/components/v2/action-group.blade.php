@props([
    'align' => 'end',
    'stackMobile' => true,
])

<div {{ $attributes->class([
    'v2-action-group',
    'v2-action-group--start' => $align === 'start',
    'v2-action-group--center' => $align === 'center',
    'v2-action-group--stack-mobile' => $stackMobile,
]) }}>
    {{ $slot }}
</div>
