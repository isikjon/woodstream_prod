@if ($paginator->hasPages())
    @php
        $total = $paginator->lastPage();
        $current = $paginator->currentPage();
        $preserve = request()->except('page');
        
        $visiblePages = 10;
        $half = floor($visiblePages / 2);
        
        $start = max(1, $current - $half);
        $end = min($total, $start + $visiblePages - 1);
        
        if ($end - $start + 1 < $visiblePages) {
            $start = max(1, $end - $visiblePages + 1);
        }
        
        $pages = range($start, $end);
        
        $makeUrl = function ($page) use ($paginator, $preserve) {
            return $paginator->appends($preserve)->url($page);
        };
    @endphp

    <nav class="woodstream-pagination" role="navigation" aria-label="Пагинация">
        <div class="woodstream-pagination__info">
            Показано {{ $paginator->firstItem() }} – {{ $paginator->lastItem() }} из {{ $paginator->total() }} результатов
        </div>

        <div class="woodstream-pagination__nav">
            @if ($paginator->onFirstPage())
                <span class="woodstream-pagination__arrow woodstream-pagination__arrow--disabled" aria-disabled="true">
                    <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7 1L1 7L7 13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
            @else
                <a href="{{ $makeUrl($current - 1) }}" class="woodstream-pagination__arrow" aria-label="Предыдущая страница">
                    <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7 1L1 7L7 13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            @endif

            <div class="woodstream-pagination__logo">
                <div class="woodstream-pagination__brand">
                    <span class="woodstream-pagination__w">W</span>
                    @foreach($pages as $index => $page)
                        <span class="woodstream-pagination__o {{ $page == $current ? 'woodstream-pagination__o--active' : '' }}">o</span>
                    @endforeach
                    <span class="woodstream-pagination__rest">dstream</span>
                </div>
                <div class="woodstream-pagination__pages">
                    @foreach($pages as $page)
                        @if ($page == $current)
                            <span class="woodstream-pagination__page woodstream-pagination__page--active" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $makeUrl($page) }}" class="woodstream-pagination__page">{{ $page }}</a>
                        @endif
                    @endforeach
                </div>
            </div>

            @if ($paginator->hasMorePages())
                <a href="{{ $makeUrl($current + 1) }}" class="woodstream-pagination__arrow" aria-label="Следующая страница">
                    <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M1 1L7 7L1 13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            @else
                <span class="woodstream-pagination__arrow woodstream-pagination__arrow--disabled" aria-disabled="true">
                    <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M1 1L7 7L1 13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
