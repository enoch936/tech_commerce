@props([
    'title' => '',
    'description' => null,
    'maxWidth' => 'md',
    'open' => false,
    'icon' => null,
])

@php
    $widths = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
    ];
    $widthClass = $widths[$maxWidth] ?? $widths['md'];
@endphp

<div x-data="modalDialog" data-initial-open="{{ $open ? '1' : '0' }}" class="inline-block">
    @isset($trigger)
        <span @click="openModal">
            {{ $trigger }}
        </span>
    @endisset

    <div x-show="open" x-cloak @keydown.escape.window="closeModal" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="{{ $title ?: 'Dialog' }}">
        <button type="button" @click="closeModal" class="fixed inset-0 bg-zinc-950/50 backdrop-blur-[2px]" aria-label="Close dialog"></button>

        <div class="relative z-10 w-full {{ $widthClass }} overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-800 dark:bg-zinc-950">
            <div class="flex items-start justify-between gap-3 border-b border-zinc-200/80 px-5 py-4 dark:border-zinc-800">
                <div class="flex min-w-0 items-start gap-2.5">
                    @if ($icon)
                        <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-zinc-200 bg-zinc-50 text-zinc-700 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300">
                            <x-icon :name="$icon" class="h-4 w-4" />
                        </span>
                    @endif
                    <div class="min-w-0">
                        @if ($title)
                            <h3 class="text-sm font-semibold text-zinc-950 dark:text-zinc-50">{{ $title }}</h3>
                        @endif
                        @if ($description)
                            <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-400">{{ $description }}</p>
                        @endif
                    </div>
                </div>
                <button type="button" @click="closeModal" class="rounded-lg p-1 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-900 dark:hover:text-zinc-50" aria-label="Close dialog" title="Close">
                    <x-icon name="x-mark" class="h-4 w-4" />
                </button>
            </div>

            <div class="p-5 text-sm text-zinc-700 dark:text-zinc-300">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-zinc-200/80 bg-zinc-50/70 px-5 py-3 dark:border-zinc-800 dark:bg-zinc-900/40">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
