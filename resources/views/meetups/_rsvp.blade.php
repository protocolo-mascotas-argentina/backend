<div class="flex flex-col gap-4 rounded-2xl border border-teal-200 bg-teal-50 p-6 dark:border-teal-800 dark:bg-teal-900/20">
    @if ($isAttending)
        <p class="font-semibold text-teal-800 dark:text-teal-200">✅ Estás anotado/a a esta charla.</p>
    @endif

    @if ($canSeeLinks)
        <div class="flex flex-col gap-3">
            <a href="{{ $meetup->whatsapp_url }}" target="_blank" rel="noopener" class="dui-btn dui-btn-success text-white">
                Unirme al grupo de WhatsApp
            </a>
            <p class="text-sm text-gray-600 dark:text-gray-400">Toda la coordinación de la charla pasa por el grupo.</p>

            @if ($meetup->modality->isOnline())
                @if ($meetup->virtual_url)
                    <p class="text-sm text-gray-800 dark:text-gray-200">
                        Link de la llamada:
                        <a href="{{ $meetup->virtual_url }}" target="_blank" rel="noopener" class="break-all font-semibold text-teal-700 hover:underline dark:text-teal-300">{{ $meetup->virtual_url }}</a>
                    </p>
                @else
                    <p class="text-sm text-gray-600 dark:text-gray-400">El link de la llamada se comparte en el grupo de WhatsApp.</p>
                @endif
            @endif

            @unless ($meetup->hasEnded() || $meetup->isCancelled())
                <div class="flex flex-wrap gap-2 text-sm">
                    <a href="{{ $googleCalendarUrl }}" target="_blank" rel="noopener" class="dui-btn dui-btn-sm dui-btn-ghost">📅 Agregar a Google Calendar</a>
                    <a href="{{ route('meetups.calendar', $meetup) }}" class="dui-btn dui-btn-sm dui-btn-ghost">⬇️ Descargar .ics</a>
                </div>
            @endunless
        </div>
    @endif

    @if ($meetup->acceptsRsvpChanges())
        @if ($isAttending)
            <form action="{{ route('meetups.withdraw', $meetup) }}" method="POST">
                @csrf
                @method('DELETE')
                <button type="submit" class="dui-btn dui-btn-ghost dui-btn-sm">Ya no puedo ir, desanotarme</button>
            </form>
        @elseif (! $hasVerifiedEmail)
            <p class="text-sm text-gray-800 dark:text-gray-200">
                <a href="{{ route('meetups.signup', $meetup) }}" class="font-semibold text-teal-700 underline dark:text-teal-300">Verificá tu email</a>
                para anotarte.
            </p>
        @elseif ($meetup->isFull())
            <p class="font-semibold text-gray-800 dark:text-gray-200">Cupo completo.</p>
        @else
            <form action="{{ route('meetups.attend', $meetup) }}" method="POST" class="flex flex-col gap-2">
                @csrf
                <button type="submit" class="dui-btn dui-btn-primary">Voy, anotarme</button>
                <p class="text-sm text-gray-600 dark:text-gray-400">Al anotarte ves el grupo de WhatsApp de la charla y te mandamos los datos por email.</p>
            </form>
        @endif
    @elseif ($meetup->hasEnded())
        <p class="text-sm text-gray-700 dark:text-gray-300">Esta charla ya finalizó.</p>
    @elseif ($meetup->isPublished() && $meetup->hasStarted())
        <p class="text-sm text-gray-700 dark:text-gray-300">Esta charla ya comenzó.</p>
    @endif
</div>
