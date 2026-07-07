@if ($paginator->hasPages())
    <nav class="app-pagination" role="navigation" aria-label="{{ __('ui.pagination.nav_label') }}">
        <p class="app-pagination-summary">
            {{ __('ui.pagination.summary', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) }}
        </p>
        <div class="app-pagination-links">
            @if ($paginator->onFirstPage())
                <span class="page-link disabled" aria-disabled="true">{{ __('ui.pagination.previous') }}</span>
            @else
                <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('ui.pagination.previous') }}</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="page-link disabled" aria-disabled="true">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="page-link active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('ui.pagination.next') }}</a>
            @else
                <span class="page-link disabled" aria-disabled="true">{{ __('ui.pagination.next') }}</span>
            @endif
        </div>
    </nav>
@endif
