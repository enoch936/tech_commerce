@props(['columns' => [], 'sticky' => true])

@php
    $currentSort = request()->query('sort');
    $currentDir = strtolower((string) request()->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
@endphp

<thead {{ $attributes->merge(['class' => ($sticky ? 'sticky top-0 z-10 ' : '').'border-b border-zinc-200/80 bg-zinc-50/95 backdrop-blur-sm dark:border-zinc-800 dark:bg-zinc-900/95']) }}>
    <tr>
        @foreach ($columns as $column)
            @php
                $isConfig = is_array($column);
                $label = $isConfig ? ($column['label'] ?? '') : (string) $column;
                $sortKey = $isConfig ? ($column['sort'] ?? null) : null;
                $align = $isConfig ? ($column['align'] ?? 'left') : 'left';
                $alignClass = match ($align) {
                    'right' => 'text-right',
                    'center' => 'text-center',
                    default => 'text-left',
                };
                $isActiveSort = $sortKey && $currentSort === $sortKey;
                $nextDir = $isActiveSort && $currentDir === 'asc' ? 'desc' : 'asc';
                $sortUrl = $sortKey ? request()->fullUrlWithQuery(['sort' => $sortKey, 'dir' => $nextDir]) : null;
            @endphp
            <th scope="col" class="h-10 whitespace-nowrap bg-inherit px-4 align-middle text-xs font-medium text-zinc-600 dark:text-zinc-300 {{ $alignClass }}">
                @if ($sortUrl)
                    <a href="{{ $sortUrl }}" class="inline-flex items-center gap-1 hover:text-zinc-950 dark:hover:text-zinc-50">
                        <span>{{ $label }}</span>
                        @if ($isActiveSort)
                            <x-icon :name="$currentDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="h-3.5 w-3.5 text-zinc-900 dark:text-zinc-100" />
                        @else
                            <x-icon name="arrows-up-down" class="h-3.5 w-3.5 opacity-50" />
                        @endif
                    </a>
                @else
                    {{ $label }}
                @endif
            </th>
        @endforeach
        {{ $slot }}
    </tr>
</thead>
