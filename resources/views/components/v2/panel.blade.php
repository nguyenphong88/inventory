@props([
    'as' => 'section',
    'title' => null,
    'description' => null,
    'bodyClass' => null,
])

<{{ $as }} {{ $attributes->class(['v2-panel']) }}>
    @if($title || $description || isset($actions))
        <div class="v2-panel__header">
            <div class="v2-panel__heading">
                @if($title)
                    <h2 class="v2-panel__title">{{ $title }}</h2>
                @endif
                @if($description)
                    <p class="v2-panel__description">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="v2-panel__actions">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div @class(['v2-panel__body', $bodyClass])>
        {{ $slot }}
    </div>
</{{ $as }}>
