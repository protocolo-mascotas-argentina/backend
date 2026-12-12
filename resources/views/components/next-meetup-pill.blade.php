<span x-data="{ dismissed: localStorage.getItem('meetup_pill_dismissed_{{ $meetup->id }}') === 'true' }"
      x-show="!dismissed"
      x-cloak
      {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full border border-teal-300 bg-white py-1 pl-3 pr-1 text-xs font-medium text-gray-700 shadow-sm dark:border-teal-800 dark:bg-gray-800 dark:text-gray-300']) }}>
    <a href="{{ route('meetups.show', $meetup) }}" class="group inline-flex items-center gap-1.5 hover:text-teal-700 dark:hover:text-teal-300">
        <span aria-hidden="true">💬</span>
        <span>Próxima charla: <span class="font-semibold text-gray-900 dark:text-white">{{ $meetup->title }}</span> · {{ $meetup->shortDateLabel() }}</span>
    </a>
    <button type="button"
            @click="localStorage.setItem('meetup_pill_dismissed_{{ $meetup->id }}', 'true'); dismissed = true"
            class="rounded-full p-1 text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-700 dark:hover:text-gray-200"
            title="Cerrar"
            aria-label="Cerrar">
        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
        </svg>
    </button>
</span>
