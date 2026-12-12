@props([
    'tone' => 'caution',
    'title',
])

{{--
    Advice next to a pair's photos. It must be read without competing with
    them: a light tint, a coloured edge and an icon carry the severity, never a
    solid block. "urgent" is for time-critical advice (a sighting nobody kept),
    "caution" for a standing caveat (a pet in transit).
--}}
<aside aria-label="{{ $title }}"
    {{ $attributes->class([
        'flex gap-3 rounded-r-lg border-l-4 p-4',
        'border-red-600 bg-red-50 text-red-950 dark:border-red-400 dark:bg-red-950/40 dark:text-red-50' => $tone === 'urgent',
        'border-amber-500 bg-amber-50 text-amber-950 dark:border-amber-400 dark:bg-amber-950/40 dark:text-amber-50' => $tone !== 'urgent',
    ]) }}>
    @if ($tone === 'urgent')
        <svg aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0 text-red-600 dark:text-red-300" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
        </svg>
    @else
        <svg aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600 dark:text-amber-300" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd" />
        </svg>
    @endif
    <div class="flex min-w-0 flex-col gap-1">
        <p class="font-semibold leading-snug">{{ $title }}</p>
        <div class="text-sm leading-relaxed">{{ $slot }}</div>
    </div>
</aside>
