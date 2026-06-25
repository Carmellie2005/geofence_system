@if ($paginator->hasPages())
    <nav class="campus-pagination campus-pagination--simple" role="navigation" aria-label="{{ __('Pagination Navigation') }}">
        <ul class="campus-pagination__list">
            @if ($paginator->onFirstPage())
                <li class="is-disabled" aria-disabled="true" aria-label="{{ __('Previous') }}">
                    <span>&lsaquo; Previous</span>
                </li>
            @else
                <li>
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('Previous') }}">&lsaquo; Previous</a>
                </li>
            @endif

            @if ($paginator->hasMorePages())
                <li>
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('Next') }}">Next &rsaquo;</a>
                </li>
            @else
                <li class="is-disabled" aria-disabled="true" aria-label="{{ __('Next') }}">
                    <span>Next &rsaquo;</span>
                </li>
            @endif
        </ul>
    </nav>
@endif
