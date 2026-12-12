<div class="overflow-hidden rounded-2xl bg-gray-100 dark:bg-gray-800">
    @if ($meetup->coverUrl())
        <img src="{{ $meetup->coverUrl() }}" alt="{{ $meetup->title }}" class="aspect-[1200/630] w-full object-cover">
    @else
        <div class="flex aspect-[1200/630] w-full items-center justify-center bg-gradient-to-br from-teal-100 to-cyan-100 text-7xl dark:from-teal-900/40 dark:to-cyan-900/30" aria-hidden="true">💬</div>
    @endif
</div>

<div class="flex flex-col gap-3">
    <p class="text-sm font-semibold uppercase tracking-wide text-teal-600 dark:text-teal-400">
        <a href="{{ route('meetups.index') }}" class="hover:underline">Charlas</a>
    </p>
    <h1 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-4xl">{{ $meetup->title }}</h1>

    <ul class="flex flex-col gap-2 text-gray-700 dark:text-gray-300">
        <li class="flex items-start gap-2">
            <span aria-hidden="true">🗓️</span>
            <time datetime="{{ $meetup->starts_at->toIso8601String() }}">{{ $meetup->scheduleLabel() }}</time>
        </li>
        <li class="flex items-start gap-2">
            <span aria-hidden="true">{{ $meetup->modality->emoji() }}</span>
            <span>{{ $meetup->modality->label() }}@if ($meetup->placeLabel()) · {{ $meetup->placeLabel() }}@endif</span>
        </li>
        @if ($meetup->attendeeCount() > 0)
            <li class="flex items-center gap-2">
                @if (filled($attendeeFaces ?? null))
                    <x-avatar-stack :faces="$attendeeFaces" :total="$meetup->attendeeCount()" />
                @else
                    <span aria-hidden="true">👥</span>
                @endif
                <span>{{ $meetup->attendeeCount() }} {{ $meetup->hasEnded() ? 'participaron' : ($meetup->attendeeCount() === 1 ? 'persona va' : 'personas van') }}</span>
            </li>
        @endif
    </ul>
</div>
