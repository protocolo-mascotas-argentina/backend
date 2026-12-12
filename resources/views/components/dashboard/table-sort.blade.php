@props([
    'column',
    'sort' => null,
    'dir' => 'desc',
])

<th {{ $attributes->merge(['class' => 'whitespace-nowrap']) }}>
    <a href="{{ request()->fullUrlWithQuery(['sort' => $column, 'dir' => $sort === $column && $dir === 'asc' ? 'desc' : 'asc', 'page' => 1]) }}"
       @class([
           'inline-flex items-center gap-1 hover:text-base-content',
           'text-base-content' => $sort === $column,
           'text-base-content/50' => $sort !== $column,
       ])>
        <span>{{ $slot }}</span>
        @if ($sort === $column)
            <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $dir === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7' }}" />
            </svg>
        @else
            <svg class="h-3 w-3 opacity-30" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
            </svg>
        @endif
    </a>
</th>
