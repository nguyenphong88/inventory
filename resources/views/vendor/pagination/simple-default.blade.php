@if ($paginator->hasPages())
    <nav class="app-pagination simple" role="navigation" aria-label="Phân trang">
        <div class="app-pagination-links">
            @if ($paginator->onFirstPage())
                <span class="page-link disabled" aria-disabled="true">Trước</span>
            @else
                <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Trước</a>
            @endif

            @if ($paginator->hasMorePages())
                <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Sau</a>
            @else
                <span class="page-link disabled" aria-disabled="true">Sau</span>
            @endif
        </div>
    </nav>
@endif
