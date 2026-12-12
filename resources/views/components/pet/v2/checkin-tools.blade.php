<section id="chequeo-estado" data-nav="Chequeo" class="post-card dui-card gap-4 border border-base-300 bg-base-100 p-4">
    <x-pet.v2.heading
        title="Chequeo de estado"
        subtitle="Preguntale al responsable del caso si sigue en la misma situación.">
        <x-slot:icon>
            <svg class="h-5 w-5 shrink-0 text-base-content/70" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" /></svg>
        </x-slot:icon>
    </x-pet.v2.heading>

    @if ($post === null)
        <p class="rounded-xl border border-warning/40 bg-warning/10 p-3 text-sm leading-snug text-base-content">
            Este MMN no tiene una publicación asociada, así que no hay a quién chequearle el estado.
        </p>
    @else
        <p class="text-sm text-base-content/70">
            Le mandamos un email con la pregunta <strong>“{{ $question }}”</strong> y un enlace personal para
            responder sin iniciar sesión. Según lo que conteste se cierra el aviso o queda como caso activo.
        </p>

        @if ($recipientEmail === null)
            <p class="rounded-xl border border-error/40 bg-error/10 p-3 text-sm leading-snug text-base-content">
                Este caso no tiene email de contacto (ni en la cuenta ni en el formulario). Cargá uno para poder chequearlo.
            </p>
        @endif

        @if ($lastCheckin)
            <div class="flex flex-col gap-2">
                @foreach ($checkins as $checkin)
                    <div class="flex flex-wrap items-center gap-2 rounded-xl border border-base-300 bg-base-200/40 p-3 text-sm">
                        @if ($checkin->isAnswered())
                            <span class="dui-badge dui-badge-sm {{ $checkin->answer->badgeClass() }}">{{ $checkin->answer->label() }}</span>
                            <span class="text-base-content/70">
                                respondió el {{ $checkin->responded_at->format('d/m/Y') }}
                            </span>
                        @elseif ($checkin->isExpired())
                            <span class="dui-badge dui-badge-sm dui-badge-ghost">Venció sin respuesta</span>
                        @else
                            <span class="dui-badge dui-badge-sm dui-badge-warning">Esperando respuesta</span>
                        @endif

                        <span class="text-base-content/60">
                            enviado {{ $checkin->sent_at?->format('d/m/Y H:i') ?? '—' }} a {{ $checkin->email }}
                            @if ($checkin->sentBy)
                                por {{ $checkin->sentBy->name }}
                            @endif
                            @if ($checkin->opened_at)
                                · abierto {{ $checkin->opened_at->format('d/m/Y') }}
                            @endif
                        </span>

                        @if ($checkin->note)
                            <p class="w-full rounded-lg bg-base-100 p-2 text-base-content/80">“{{ $checkin->note }}”</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-base-content/70">Todavía no le hicimos ningún chequeo a este caso.</p>
        @endif

        @if ($canSend())
            <form method="POST" action="{{ route('admin.pets.checkin.send', $pet) }}" class="flex flex-wrap items-center gap-2">
                @csrf
                @if ($isAwaitingAnswer())
                    <input type="hidden" name="force" value="1">
                @endif
                <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm gap-2">
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
                    {{ $isAwaitingAnswer() ? 'Reenviar de todos modos' : 'Enviar chequeo' }}
                </button>
                <span class="text-xs text-base-content/60">Se envía a {{ $recipientEmail }}</span>
            </form>
        @endif

        @if ($lastCheckin && $lastCheckin->isPending())
            <p class="text-xs text-base-content/60">
                Enlace de respuesta: <a href="{{ $lastCheckin->url() }}" class="dui-link break-all">{{ $lastCheckin->url() }}</a>
            </p>
        @endif
    @endif
</section>
