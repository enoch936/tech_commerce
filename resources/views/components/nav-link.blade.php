@props([
    'href' => '#',
    'label' => '',
    'icon' => null,
    'active' => false,
    'count' => null,
    'countKey' => null,
    'badge' => null,
    'badgeKey' => null,
])

<a href="{{ $href }}"
    data-rail-tooltip="{{ $label }}"
    @mouseenter="showTooltip"
    @mouseleave="hideTooltip"
    @focus="showTooltip"
    @blur="hideTooltip"
    @class([
        'et-rail-center group relative flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-sm font-medium transition-colors',
        'bg-zinc-900 text-zinc-50 shadow-sm dark:bg-zinc-100 dark:text-zinc-950' => $active,
        'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-zinc-50' => ! $active,
    ])
    @if ($active) aria-current="page" @endif
    {{ $attributes->except(['class']) }}>
    @if ($icon)
        <x-icon :name="$icon" @class([
            'h-4 w-4 shrink-0 transition-colors',
            'text-zinc-50 dark:text-zinc-950' => $active,
            'text-zinc-500 group-hover:text-zinc-900 dark:text-zinc-400 dark:group-hover:text-zinc-100' => ! $active,
        ]) />
    @endif
    <span class="et-rail-hide truncate">{{ $label }}</span>
    <span class="et-rail-hide ml-auto flex shrink-0 items-center gap-1.5">
        @if ($countKey)
            <span @class([
                'min-w-5 rounded px-1 text-center text-[11px] font-medium tabular-nums',
                'text-zinc-300 dark:text-zinc-700' => $active,
                'text-zinc-500 dark:text-zinc-400' => ! $active,
            ]) x-text="counts.{{ $countKey }}">{{ $count ?? 0 }}</span>
        @elseif ($count !== null)
            <span @class([
                'min-w-5 rounded px-1 text-center text-[11px] font-medium tabular-nums',
                'text-zinc-300 dark:text-zinc-700' => $active,
                'text-zinc-500 dark:text-zinc-400' => ! $active,
            ])>{{ $count }}</span>
        @endif
        @if ($badgeKey)
            <span x-show="badgeVisible.{{ $badgeKey }}" x-text="badges.{{ $badgeKey }}" class="min-w-5 rounded-full bg-amber-100 px-1.5 text-center text-[10px] font-semibold text-amber-900 dark:bg-amber-400/20 dark:text-amber-300">{{ $badge ?? 0 }}</span>
        @elseif ($badge)
            <span class="min-w-5 rounded-full bg-amber-100 px-1.5 text-center text-[10px] font-semibold text-amber-900 dark:bg-amber-400/20 dark:text-amber-300">{{ $badge }}</span>
        @endif
    </span>
</a>
