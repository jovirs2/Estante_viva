@if ($paginator->hasPages())
    <nav class="pager" role="navigation" aria-label="Paginação">
        @if ($paginator->onFirstPage())
            <span class="pager__btn is-disabled" aria-disabled="true">‹ Anterior</span>
        @else
            <a class="pager__btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Anterior</a>
        @endif

        @if (isset($elements))
            <div class="pager__pages">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="pager__gap">{{ $element }}</span>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="pager__page is-current" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="pager__page" href="{{ $url }}" aria-label="Ir para a página {{ $page }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>
        @endif

        @if ($paginator->hasMorePages())
            <a class="pager__btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Próxima ›</a>
        @else
            <span class="pager__btn is-disabled" aria-disabled="true">Próxima ›</span>
        @endif
    </nav>
@endif
