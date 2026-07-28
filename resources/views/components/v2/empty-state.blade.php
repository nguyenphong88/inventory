@props([
    'title',
    'description' => null,
])

<div {{ $attributes->class(['v2-empty-state']) }}>
    <strong class="v2-empty-state__title">{{ $title }}</strong>
    @if($description)
        <p class="v2-empty-state__description">{{ $description }}</p>
    @endif
    @if(trim((string) $slot) !== '')
        <div class="v2-empty-state__content">{{ $slot }}</div>
    @endif
    @isset($actions)
        <div class="v2-empty-state__actions">{{ $actions }}</div>
    @endisset
</div>
