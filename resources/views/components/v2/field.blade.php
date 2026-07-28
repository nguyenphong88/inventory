@props([
    'label' => null,
    'for' => null,
    'hint' => null,
    'error' => null,
    'full' => false,
])

<div {{ $attributes->class(['v2-field', 'v2-field--full' => $full]) }}>
    @if($label)
        <label class="v2-field__label" @if($for) for="{{ $for }}" @endif>{{ $label }}</label>
    @endif
    <div class="v2-field__control">{{ $slot }}</div>
    @if($error)
        <p class="v2-field__error" role="alert">{{ $error }}</p>
    @elseif($hint)
        <p class="v2-field__hint">{{ $hint }}</p>
    @endif
</div>
