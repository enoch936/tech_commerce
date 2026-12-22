@props([
    'label',
    'value',
    'currency' => null,
    'suffix' => null,
    'icon' => 'chart-bar',
    'delta' => null,
    'deltaType' => 'neutral',
    'hint' => null,
    'sparkline' => [],
])

@php
    $points = collect($sparkline)->map(fn ($v) => (float) $v)->values();
    $svgPoints = '';
    $areaPoints = '';
    $gradId = 'et-spark-'.substr(md5($label.(string) $value), 0, 8);

    if ($points->count() >= 2) {
        $min = (float) $points->min();
        $max = (float) $points->max();
        $range = max(1e-6, $max - $min);
        $count = $points->count();
        $width = 120.0;
        $height = 32.0;
        $pad = 3.0;
        $coords = [];
        foreach ($points as $idx => $val) {
            $x = $count > 1 ? ($idx / ($count - 1)) * $width : $width;
            $norm = $max === $min ? 0.5 : (($val - $min) / $range);
            $y = $height - $pad - ($norm * ($height - ($pad * 2)));
            $coords[] = round($x, 1).','.round($y, 1);
        }
        $svgPoints = implode(' ', $coords);
        $areaPoints = '0,'.$height.' '.$svgPoints.' '.$width.','.$height;
    }

    $strokeClass = match ($deltaType) {
        'success' => 'text-emerald-600 dark:text-emerald-400',
        'danger' => 'text-rose-600 dark:text-rose-400',
        'warning' => 'text-amber-600 dark:text-amber-400',
        default => 'text-zinc-700 dark:text-zinc-300',
    };
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col justify-between rounded-xl border border-zinc-200/90 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.04)] dark:border-zinc-800 dark:bg-zinc-950 dark:shadow-none']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-2 text-xs font-medium text-zinc-600 dark:text-zinc-400">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg border border-zinc-200/80 bg-zinc-50 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300">
                <x-icon :name="$icon" class="h-3.5 w-3.5" />
            </span>
            <span>{{ $label }}</span>
        </div>
        @if ($delta !== null)
            <x-badge :type="$deltaType">{{ $delta }}</x-badge>
        @endif
    </div>

    <div class="mt-4 flex items-end justify-between gap-3">
        <div class="min-w-0">
            <p class="truncate text-2xl font-semibold tracking-tight tabular-nums text-zinc-950 dark:text-zinc-50">
                @if ($currency)
                    <span class="mr-1 text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $currency }}</span>
                @endif
                {{ $value }}
                @if ($suffix)
                    <span class="ml-1 text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $suffix }}</span>
                @endif
            </p>
            @if ($hint)
                <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-400">{{ $hint }}</p>
            @endif
        </div>

        @if ($svgPoints !== '')
            <div class="w-24 shrink-0 {{ $strokeClass }}" role="img" aria-label="{{ $label }} trend sparkline">
                <svg viewBox="0 0 120 32" class="h-8 w-full overflow-visible" fill="none">
                    <defs>
                        <linearGradient id="{{ $gradId }}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="currentColor" stop-opacity="0.22" />
                            <stop offset="100%" stop-color="currentColor" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                    <polygon points="{{ $areaPoints }}" fill="url(#{{ $gradId }})" />
                    <polyline points="{{ $svgPoints }}" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>
        @endif
    </div>
</div>
