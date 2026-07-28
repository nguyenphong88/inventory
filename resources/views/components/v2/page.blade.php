@props([
    'title',
    'description' => null,
    'eyebrow' => null,
])

<div {{ $attributes->class(['graphite-module', 'graphite-operations-v2', 'v2-page']) }}>
    <header class="v2-page__header">
        <div class="v2-page__heading">
            @if($eyebrow)
                <p class="v2-page__eyebrow">{{ $eyebrow }}</p>
            @endif
            <h1 class="v2-page__title">{{ $title }}</h1>
            @if($description)
                <p class="v2-page__description">{{ $description }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="v2-page__actions">{{ $actions }}</div>
        @endisset
    </header>

    <div class="v2-page__content">
        {{ $slot }}
    </div>
</div>
