@props(['paginator'])

@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = method_exists($paginator, 'lastPage') ? $paginator->lastPage() : $current;
        $end = min($last, max(1, $current + 2));
        $start = max(1, $end - 4);
    @endphp

    <nav class="mt-4 flex flex-col gap-3 border-t border-zinc-200/80 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800" aria-label="Pagination">
        <p class="text-[12px] text-zinc-500 dark:text-zinc-400">
            Showing {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}
        </p>

        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-8 items-center rounded-md border border-zinc-200 px-2.5 text-[12px] text-zinc-400 dark:border-zinc-800 dark:text-zinc-600">Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-8 items-center rounded-md border border-zinc-200 bg-white px-2.5 text-[12px] text-zinc-700 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900">Previous</a>
            @endif

            @foreach ($paginator->getUrlRange($start, $end) as $page => $url)
                @if ($page === $current)
                    <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-md bg-zinc-900 px-2 text-[12px] font-medium text-white dark:bg-zinc-50 dark:text-zinc-900" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-zinc-200 bg-white px-2 text-[12px] text-zinc-600 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-400 dark:hover:bg-zinc-900">{{ $page }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-8 items-center rounded-md border border-zinc-200 bg-white px-2.5 text-[12px] text-zinc-700 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900">Next</a>
            @else
                <span class="inline-flex h-8 items-center rounded-md border border-zinc-200 px-2.5 text-[12px] text-zinc-400 dark:border-zinc-800 dark:text-zinc-600">Next</span>
            @endif
        </div>
    </nav>
@endif