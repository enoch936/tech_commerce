@props([
    'selectable' => false,
    'stickyFirst' => false,
])

<div @if ($selectable) x-data="dataTable" @endif {{ $attributes->merge(['class' => 'space-y-3']) }}>
    @if ($selectable && isset($bulk))
        <div x-show="hasSelection" x-cloak class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-2.5 dark:border-zinc-800 dark:bg-zinc-900/70" role="region" aria-label="Bulk actions">
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1.5 text-sm font-medium text-zinc-950 dark:text-zinc-50">
                    <x-icon name="check-circle" class="h-4 w-4 text-zinc-700 dark:text-zinc-300" />
                    <span x-text="selectionSummary">0 selected</span>
                </span>
                <button type="button" @click="clearSelection" class="text-xs font-medium text-zinc-600 underline hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-100">Clear</button>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                {{ $bulk }}
            </div>
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-zinc-200/90 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] dark:border-zinc-800 dark:bg-zinc-950 dark:shadow-none">
        <div @class([
            'overflow-x-auto',
            'et-table-sticky' => $stickyFirst,
        ])>
            <table class="w-full min-w-[600px] border-collapse text-left text-sm">
                {{ $slot }}
            </table>
        </div>

        @isset($footer)
            <div class="border-t border-zinc-200/80 px-5 py-3 dark:border-zinc-800">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
