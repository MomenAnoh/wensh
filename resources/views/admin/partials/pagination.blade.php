@if ($paginator->hasPages() || (($alwaysShow ?? false) && $paginator->total() > 0))
    <nav class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2" aria-label="{{ __('admin.pagination.label') }}">
        <p class="small text-muted mb-0">
            {{ __('admin.pagination.summary', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => number_format($paginator->total())]) }}
        </p>

        <ul class="pagination pagination-sm mb-0">
            @if ($paginator->onFirstPage())
                <li class="page-item disabled" aria-disabled="true"><span class="page-link" aria-label="{{ __('admin.pagination.previous') }}"><i class="bi bi-chevron-left flip-rtl" aria-hidden="true"></i></span></li>
            @else
                <li class="page-item"><a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('admin.pagination.previous') }}"><i class="bi bi-chevron-left flip-rtl" aria-hidden="true"></i></a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="page-item disabled" aria-disabled="true"><span class="page-link">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                        @else
                            <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li class="page-item"><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('admin.pagination.next') }}"><i class="bi bi-chevron-right flip-rtl" aria-hidden="true"></i></a></li>
            @else
                <li class="page-item disabled" aria-disabled="true"><span class="page-link" aria-label="{{ __('admin.pagination.next') }}"><i class="bi bi-chevron-right flip-rtl" aria-hidden="true"></i></span></li>
            @endif
        </ul>
    </nav>
@endif
