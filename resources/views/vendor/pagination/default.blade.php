@if ($paginator->hasPages())
    <nav class="app-pagination" role="navigation" aria-label="Phân trang">
        <p class="app-pagination-summary">
            Hiển thị {{ $paginator->firstItem() }} đến {{ $paginator->lastItem() }} trong {{ $paginator->total() }} kết quả
        </p>
        <div class="app-pagination-links">
            @if ($paginator->onFirstPage())
                <span class="page-link disabled" aria-disabled="true">Trước</span>
            @else
                <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Trước</a>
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
                <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Sau</a>
            @else
                <span class="page-link disabled" aria-disabled="true">Sau</span>
            @endif
        </div>
    </nav>
@endif
