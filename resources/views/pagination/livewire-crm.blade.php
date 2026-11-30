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
                    <button type="button" class="crm-page-btn disabled" disabled aria-label="{{ __('Previous') }}">&lsaquo; {{ __('Prev') }}</button>
                @else
                    <button type="button" class="crm-page-btn" wire:click="previousPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" rel="prev" aria-label="{{ __('Previous') }}">&lsaquo; {{ __('Prev') }}</button>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="crm-page-ellipsis" aria-disabled="true">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <button type="button" class="crm-page-btn active" aria-current="page">{{ number_format($page) }}</button>
                            @else
                                <button type="button" class="crm-page-btn" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" wire:loading.attr="disabled">{{ number_format($page) }}</button>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <button type="button" class="crm-page-btn" wire:click="nextPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" rel="next" aria-label="{{ __('Next') }}">{{ __('Next') }} &rsaquo;</button>
                @else
                    <button type="button" class="crm-page-btn disabled" disabled aria-label="{{ __('Next') }}">{{ __('Next') }} &rsaquo;</button>
                @endif
            </div>
        </div>
    </nav>
@endif
