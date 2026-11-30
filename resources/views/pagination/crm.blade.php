@if ($paginator->hasPages())
    <nav class="crm-pagination" role="navigation" aria-label="{{ __('Pagination Navigation') }}">
        <div class="crm-pagination-info">
            @if ($paginator->total() > 0)
                {{ __('Showing') }} <strong>{{ number_format($paginator->firstItem() ?? 0) }}</strong>–<strong>{{ number_format($paginator->lastItem() ?? 0) }}</strong> {{ __('of') }} <strong>{{ number_format($paginator->total()) }}</strong>
            @endif
        </div>

        <div class="crm-pagination-controls">
            <div class="crm-pagination-pages">
                @if ($paginator->onFirstPage())
                    <span class="crm-page-btn disabled" aria-disabled="true" aria-label="{{ __('Previous') }}">&lsaquo; {{ __('Prev') }}</span>
                @else
                    <a class="crm-page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('Previous') }}">&lsaquo; {{ __('Prev') }}</a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="crm-page-ellipsis" aria-disabled="true">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="crm-page-btn active" aria-current="page">{{ number_format($page) }}</span>
                            @else
                                <a class="crm-page-btn" href="{{ $url }}">{{ number_format($page) }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a class="crm-page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('Next') }}">{{ __('Next') }} &rsaquo;</a>
                @else
                    <span class="crm-page-btn disabled" aria-disabled="true" aria-label="{{ __('Next') }}">{{ __('Next') }} &rsaquo;</span>
                @endif
            </div>
        </div>
    </nav>
@endif
