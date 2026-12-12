<span x-data="{ open: false }"
      @mouseenter="open = true" @mouseleave="open = false" @click.outside="open = false"
      {{ $attributes->merge(['class' => 'relative inline-flex align-middle']) }}
      data-reputation="{{ $shown->value }}">
    <button type="button"
            @click.stop.prevent="open = ! open"
            aria-label="{{ $shown->title() }}"
            title="{{ $shown->title() }}"
            class="inline-flex items-center justify-center rounded-full bg-base-100 ring-1 {{ $buttonClasses() }} {{ $colorClasses() }}">
        @if ($isRestricted())
            <svg viewBox="0 0 24 24" fill="currentColor" class="{{ $iconClasses() }}" aria-hidden="true"><path d="M12 2 1 21h22L12 2Zm1 15h-2v-2h2v2Zm0-4h-2V9h2v4Z"/></svg>
        @else
            <svg viewBox="0 0 24 24" fill="currentColor" class="{{ $iconClasses() }}" aria-hidden="true">
                <ellipse cx="6" cy="9.5" rx="2.2" ry="2.8"/><ellipse cx="10" cy="5.5" rx="2.2" ry="2.8"/><ellipse cx="14" cy="5.5" rx="2.2" ry="2.8"/><ellipse cx="18" cy="9.5" rx="2.2" ry="2.8"/>
                <path d="M12 11c-3 0-6.5 4.2-6.5 6.6 0 1.7 1.3 2.6 2.9 2.6 1.4 0 2.3-.8 3.6-.8s2.2.8 3.6.8c1.6 0 2.9-.9 2.9-2.6C18.5 15.2 15 11 12 11Z"/>
            </svg>
        @endif
    </button>
    <span x-show="open" x-cloak x-transition.opacity role="tooltip"
          class="absolute left-1/2 top-full z-30 mt-2 w-60 -translate-x-1/2 rounded-lg border border-base-300 bg-base-100 p-3 text-left text-xs font-normal normal-case text-base-content shadow-lg">
        <span class="block font-semibold">{{ $shown->title() }}</span>
        <span class="mt-1 block text-base-content/70">{{ $shown->explanation() }}</span>
        <span class="mt-2 block text-base-content/60">Nunca pagues por adelantado.</span>
    </span>
</span>
