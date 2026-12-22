@props(['href' => '#', 'label' => '', 'active' => false, 'count' => null, 'countKey' => null, 'badge' => null, 'badgeKey' => null])

<a href="{{ $href }}" @class([
    'group flex items-center gap-2 rounded-md px-2 py-1.5 text-[13px] font-medium transition-colors',
    'bg-zinc-100 text-zinc-950 dark:bg-zinc-800/80 dark:text-zinc-50' => $active,
    'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-zinc-900 dark:hover:text-zinc-50' => ! $active,
]) @if ($active) aria-current="page" @endif {{ $attributes->except(['class']) }}>
    <span>{{ $label }}</span>
    <span class="ml-auto flex items-center gap-1.5">
        @if ($countKey)
            <span class="min-w-5 rounded px-1 text-center text-[10px] font-medium text-zinc-400 dark:text-zinc-500" x-text="counts['{{ $countKey }}'] ?? 0"></span>
        @elseif ($count !== null)
            <span class="min-w-5 rounded px-1 text-center text-[10px] font-medium text-zinc-400 dark:text-zinc-500">{{ $count }}</span>
        @endif
        @if ($badgeKey)
            <span x-show="(badges['{{ $badgeKey }}'] ?? 0) > 0" x-text="badges['{{ $badgeKey }}'] ?? 0" class="min-w-5 rounded-full bg-amber-100 px-1.5 text-center text-[10px] font-semibold text-amber-800 dark:bg-amber-400/15 dark:text-amber-300"></span>
        @elseif ($badge)
            <span class="min-w-5 rounded-full bg-amber-100 px-1.5 text-center text-[10px] font-semibold text-amber-800 dark:bg-amber-400/15 dark:text-amber-300">{{ $badge }}</span>
        @endif
    </span>
</a>