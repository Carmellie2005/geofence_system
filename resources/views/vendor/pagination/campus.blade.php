@if ($paginator->hasPages())
    <nav class="campus-pagination" role="navigation" aria-label="{{ __('Pagination Navigation') }}">
        <div class="campus-pagination__summary">
            @if ($paginator->firstItem())
                Showing <strong>{{ $paginator->firstItem() }}</strong> to <strong>{{ $paginator->lastItem() }}</strong> of <strong>{{ $paginator->total() }}</strong> results
            @else
                Showing <strong>{{ $paginator->count() }}</strong> results
            @endif
        </div>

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

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="is-disabled" aria-disabled="true"><span>{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="is-active" aria-current="page"><span>{{ $page }}</span></li>
                        @else
                            <li><a href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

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
