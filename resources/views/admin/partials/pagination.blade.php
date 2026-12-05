@if ($paginator->hasPages())
    @php $btn = 'flex h-[34px] min-w-[34px] items-center justify-center rounded-lg px-2 text-sm font-semibold transition'; @endphp
    <nav class="flex items-center gap-1.5" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="{{ $btn }} rounded-full bg-card text-muted" aria-disabled="true"><x-lucide-chevron-left class="size-4" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $btn }} rounded-full bg-card text-white hover:bg-card-hover" aria-label="Previous page"><x-lucide-chevron-left class="size-4" /></a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="{{ $btn }} bg-card text-text-secondary">…</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="{{ $btn }} bg-accent text-black">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="{{ $btn }} bg-card text-white hover:bg-card-hover">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $btn }} rounded-full bg-card text-white hover:bg-card-hover" aria-label="Next page"><x-lucide-chevron-right class="size-4" /></a>
        @else
            <span class="{{ $btn }} rounded-full bg-card text-muted" aria-disabled="true"><x-lucide-chevron-right class="size-4" /></span>
        @endif
    </nav>
@endif
