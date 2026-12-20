@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pages = collect(range(1, $last))->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= 1)->values();
    @endphp
    <nav class="page-register" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="page-step" aria-disabled="true">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="page-step" rel="prev">Previous</a>
        @endif

        <ol>
            @foreach ($pages as $index => $page)
                @if ($index > 0 && $page - $pages[$index - 1] > 1)
                    <li aria-hidden="true">…</li>
                @endif
                <li>
                    @if ($page === $current)
                        <span aria-current="page">{{ str_pad((string) $page, 2, '0', STR_PAD_LEFT) }}</span>
                    @else
                        <a href="{{ $paginator->url($page) }}" aria-label="Page {{ $page }}">{{ str_pad((string) $page, 2, '0', STR_PAD_LEFT) }}</a>
                    @endif
                </li>
            @endforeach
        </ol>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="page-step" rel="next">Next</a>
        @else
            <span class="page-step" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
