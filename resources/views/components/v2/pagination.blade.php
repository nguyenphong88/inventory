@props([
    'paginator',
])

@if($paginator->hasPages())
    <nav {{ $attributes->class(['v2-pagination']) }} aria-label="{{ __('ui.common.pagination') }}">
        @if(trim((string) $slot) !== '')
            {{ $slot }}
        @else
            {{ $paginator->withQueryString()->links() }}
        @endif
    </nav>
@endif
