@if ($paginator->hasPages())
    <nav class="app-pagination simple" role="navigation" aria-label="{{ __('ui.pagination.nav_label') }}">
        <div class="app-pagination-links">
            @if ($paginator->onFirstPage())
                <span class="page-link disabled" aria-disabled="true">{{ __('ui.pagination.previous') }}</span>
            @else
                <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('ui.pagination.previous') }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('ui.pagination.next') }}</a>
            @else
                <span class="page-link disabled" aria-disabled="true">{{ __('ui.pagination.next') }}</span>
            @endif
        </div>
    </nav>
@endif
