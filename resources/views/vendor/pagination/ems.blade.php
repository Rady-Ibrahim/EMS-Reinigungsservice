@if ($paginator->total() > 0)
<nav class="pagination" role="navigation" aria-label="Pagination">
    <span class="pagination-info">
        @if ($paginator->firstItem())
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} / {{ $paginator->total() }}
        @else
            0 / {{ $paginator->total() }}
        @endif
    </span>

    @if ($paginator->onFirstPage())
        <span class="page-btn disabled" aria-disabled="true">&lsaquo;</span>
    @else
        <a class="page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo;</a>
    @endif

    @foreach ($elements as $element)
        @if (is_string($element))
            <span class="page-btn disabled dots" aria-disabled="true">{{ $element }}</span>
        @endif

        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if (is_int($page) && $page == $paginator->currentPage())
                    <span class="page-btn active" aria-current="page">{{ $page }}</span>
                @else
                    <a class="page-btn" href="{{ $url }}" aria-label="Seite {{ $page }}">{{ $page }}</a>
                @endif
            @endforeach
        @endif
    @endforeach

    @if ($paginator->hasMorePages())
        <a class="page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">&rsaquo;</a>
    @else
        <span class="page-btn disabled" aria-disabled="true">&rsaquo;</span>
    @endif
</nav>
@endif
