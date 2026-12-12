@if ($meetup->isCancelled())
    <div role="alert" class="rounded-2xl border-2 border-red-300 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200">
        <p class="font-bold">Esta charla fue cancelada.</p>
        @if ($meetup->cancellation_reason)
            <p class="mt-1">Motivo: {{ $meetup->cancellation_reason }}</p>
        @endif
        <p class="mt-1"><a href="{{ route('meetups.index') }}" class="font-semibold underline">Ver otras charlas</a></p>
    </div>
@endif
