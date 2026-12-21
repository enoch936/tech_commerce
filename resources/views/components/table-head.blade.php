@props(['columns' => []])

<thead {{ $attributes->merge(['class' => 'border-b border-zinc-200/80 dark:border-zinc-800']) }}>
    <tr>
        @foreach ($columns as $column)
            <th scope="col" class="h-10 px-4 text-left align-middle text-[12px] font-medium text-zinc-500 dark:text-zinc-400">
                {{ $column }}
            </th>
        @endforeach
        {{ $slot }}
    </tr>
</thead>