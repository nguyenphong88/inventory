@php
    $categoryNode = $category ?? null;
    $categoryParts = [];
    $guard = 0;

    while ($categoryNode && $guard < 20) {
        array_unshift($categoryParts, $categoryNode->name);
        $categoryNode = $categoryNode->parent;
        $guard++;
    }
@endphp

@if(count($categoryParts))
    <span class="category-breadcrumb" title="{{ implode(' / ', $categoryParts) }}">
        @foreach($categoryParts as $part)
            <span class="category-chip {{ $loop->first ? 'root' : '' }}">{{ $part }}</span>
            @if(! $loop->last)<span class="category-separator">/</span>@endif
        @endforeach
    </span>
@else
    <span class="muted">-</span>
@endif
