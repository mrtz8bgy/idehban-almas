@if($paginator->hasPages())
    <div class="tbl-f">
        <span>نمایش {{ to_fa($paginator->firstItem()) }} تا {{ to_fa($paginator->lastItem()) }} از {{ to_fa($paginator->total()) }} ردیف</span>
        <div class="pgn">
            @if($paginator->onFirstPage())
                <span class="dis">‹</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹</a>
            @endif

            @foreach($elements as $element)
                @if(is_string($element))
                    <span class="dis">…</span>
                @endif
                @if(is_array($element))
                    @foreach($element as $page => $url)
                        @if($page == $paginator->currentPage())
                            <span class="on">{{ to_fa($page) }}</span>
                        @else
                            <a href="{{ $url }}">{{ to_fa($page) }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">›</a>
            @else
                <span class="dis">›</span>
            @endif
        </div>
    </div>
@endif
