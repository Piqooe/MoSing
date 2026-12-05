@props(['paginator', 'noun'])

<div class="mt-6 flex flex-wrap items-center justify-between gap-4">
    <p class="text-sm text-text-secondary">
        @if ($paginator->total() > 0)
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ number_format($paginator->total()) }} {{ $noun }}
        @else
            No {{ $noun }} found
        @endif
    </p>
    {{ $paginator->onEachSide(1)->links('admin.partials.pagination') }}
</div>
