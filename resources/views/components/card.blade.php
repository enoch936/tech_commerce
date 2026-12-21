@props(['title' => null, 'description' => null])

<section {{ $attributes->merge(['class' => 'rounded-xl border border-zinc-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] dark:border-zinc-800 dark:bg-zinc-950 dark:shadow-none']) }}>
    @if ($title)
        <div class="border-b border-zinc-200/80 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-[13px] font-semibold tracking-tight text-zinc-950 dark:text-zinc-50">{{ $title }}</h2>
            @if ($description)
                <p class="mt-1 text-[13px] text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
            @endif
        </div>
    @endif

    <div class="p-5">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-zinc-200/80 bg-zinc-50/50 px-5 py-3 dark:border-zinc-800 dark:bg-zinc-900/30">
            {{ $footer }}
        </div>
    @endisset
</section>