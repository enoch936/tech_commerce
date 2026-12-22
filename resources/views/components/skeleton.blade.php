@props(['variant' => 'rows', 'rows' => 4])

@if ($variant === 'card')
    <div {{ $attributes->merge(['class' => 'space-y-3 rounded-xl border border-zinc-200/80 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950']) }} aria-hidden="true">
        <div class="h-4 w-28 animate-pulse rounded bg-zinc-200/80 dark:bg-zinc-800"></div>
        <div class="h-7 w-36 animate-pulse rounded bg-zinc-200/80 dark:bg-zinc-800"></div>
        <div class="h-3 w-48 animate-pulse rounded bg-zinc-200/60 dark:bg-zinc-800/70"></div>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'space-y-3']) }} aria-hidden="true">
        @for ($i = 0; $i < (int) $rows; $i++)
            <div class="flex items-center gap-3 px-4 py-2">
                <div class="h-3 w-3 shrink-0 animate-pulse rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                <div class="min-w-0 flex-1 space-y-2">
                    <div class="h-3 w-3/4 animate-pulse rounded bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="h-2.5 w-1/2 animate-pulse rounded bg-zinc-200/70 dark:bg-zinc-800/70"></div>
                </div>
            </div>
        @endfor
    </div>
@endif
