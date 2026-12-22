@props([
    'title' => null,
    'description' => null,
    'icon' => null,
    'padding' => true,
])

<section {{ $attributes->merge(['class' => 'rounded-xl border border-zinc-200/90 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] dark:border-zinc-800 dark:bg-zinc-950 dark:shadow-none']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-zinc-200/80 px-5 py-3.5 dark:border-zinc-800">
            <div class="flex min-w-0 items-start gap-2.5">
                @if ($icon)
                    <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-zinc-200/80 bg-zinc-50 text-zinc-700 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300">
                        <x-icon :name="$icon" class="h-4 w-4" />
                    </span>
                @endif
                <div class="min-w-0">
                    @if ($title)
                        <h2 class="text-sm font-semibold tracking-tight text-zinc-950 dark:text-zinc-50">{{ $title }}</h2>
                    @endif
                    @if ($description)
                        <p class="mt-0.5 text-xs leading-5 text-zinc-600 dark:text-zinc-400">{{ $description }}</p>
                    @endif
                </div>
            </div>
            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div @class(['p-5' => $padding])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-zinc-200/80 bg-zinc-50/60 px-5 py-3 dark:border-zinc-800 dark:bg-zinc-900/40">
            {{ $footer }}
        </div>
    @endisset
</section>
