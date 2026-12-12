<article class="group flex flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition-shadow hover:shadow-lg dark:border-gray-700 dark:bg-gray-800">
    <a href="{{ route('meetups.show', $meetup) }}" class="relative block aspect-[1200/630] overflow-hidden bg-gray-100 dark:bg-gray-700">
        @if ($meetup->coverUrl())
            <img src="{{ $meetup->coverUrl() }}" alt="{{ $meetup->title }}" loading="lazy"
                 class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
        @else
            <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-teal-100 to-cyan-100 text-5xl transition-transform duration-300 group-hover:scale-105 dark:from-teal-900/40 dark:to-cyan-900/30" aria-hidden="true">
                💬
            </div>
        @endif

        @if ($meetup->isCancelled())
            <span class="absolute left-3 top-3 rounded-full bg-red-600 px-3 py-1 text-xs font-bold uppercase tracking-wide text-white">Cancelada</span>
        @endif
    </a>

    <div class="flex flex-1 flex-col gap-3 p-5">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <time datetime="{{ $meetup->starts_at->toIso8601String() }}" class="rounded-full bg-teal-50 px-3 py-1 font-semibold text-teal-700 dark:bg-teal-900/30 dark:text-teal-300">{{ $meetup->shortDateLabel() }}</time>
            <span class="rounded-full bg-gray-100 px-3 py-1 font-medium text-gray-700 dark:bg-gray-700 dark:text-gray-300">{{ $meetup->modality->emoji() }} {{ $meetup->modality->label() }}</span>
            @if ($meetup->placeLabel())
                <span class="text-gray-500 dark:text-gray-400">{{ $meetup->placeLabel() }}</span>
            @endif
        </div>

        <h3 class="text-lg font-semibold leading-6 text-gray-900 dark:text-white">
            <a href="{{ route('meetups.show', $meetup) }}" class="hover:text-teal-600 dark:hover:text-teal-400">{{ $meetup->title }}</a>
        </h3>

        @auth
            <p class="text-sm text-gray-600 dark:text-gray-300">{{ $meetup->summary }}</p>

            @if ($meetup->audiences?->isNotEmpty())
                <div class="flex flex-wrap gap-1">
                    @foreach ($meetup->audiences as $audience)
                        <span class="dui-badge dui-badge-outline dui-badge-sm">{{ $audience->label() }}</span>
                    @endforeach
                </div>
            @endif
        @endauth

        @if ($meetup->attendeeCount() > 0)
            <div class="mt-auto flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                @if (filled($facesByMeetup[$meetup->id] ?? null))
                    <x-avatar-stack :faces="$facesByMeetup[$meetup->id]" :total="$meetup->attendeeCount()" :size="24" />
                @else
                    <span aria-hidden="true">👥</span>
                @endif
                <span>{{ $meetup->attendeeCount() }} {{ $meetup->hasEnded() ? 'participaron' : ($meetup->attendeeCount() === 1 ? 'persona va' : 'personas van') }}</span>
            </div>
        @endif
    </div>
</article>
