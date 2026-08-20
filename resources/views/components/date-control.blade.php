@props([
    'wrapperClass' => null,
])

<span @class([
    'date-control',
    'date-control--formatted' => isset($display),
    $wrapperClass => filled($wrapperClass),
])>
    @isset($display)
        {{ $display }}
    @endisset
    <input type="date" {{ $attributes->class(['date-picker-native-target']) }}>
    <svg class="date-picker-visual-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <path d="M7 2v3M17 2v3M3.5 9h17M5 4h14a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
</span>
