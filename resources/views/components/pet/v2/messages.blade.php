@if($canView)
    <section id="mensajes" data-nav="Mensajes" class="post-card">
        <x-pet.collapsible-section
            title="Mensajes recibidos"
            :defaultOpen="$threads->isNotEmpty()"
            :count="$threads->count()">
            <x-slot:icon>
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
            </x-slot:icon>

            <p class="mb-4 rounded-lg bg-base-200 p-3 text-xs text-base-content/60">
                Conversaciones privadas que iniciaron usuarios con información para aportar. Solo son visibles para la familia y el equipo de Misión Mascota. Se responden desde la bandeja de mensajes.
            </p>

            @forelse($threads as $thread)
                <div class="flex flex-col gap-2 py-4 @if(! $loop->last) border-b border-base-300 @endif" data-thread-id="{{ $thread->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-base-200 text-base-content/40">
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 20.993V24H0v-2.996A14.977 14.977 0 0 1 12.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 1 1-8 0 4 4 0 0 1 8 0z" /></svg>
                            </span>
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-base-content">{{ $thread->starter?->name ?: ($thread->latestMessage?->name ?: 'Anónimo') }}</p>
                                @if(! empty($thread->latestMessage?->instagram))
                                    <p class="truncate text-xs text-base-content/60">{{ $thread->latestMessage->instagram }}</p>
                                @endif
                            </div>
                        </div>
                        <span class="shrink-0 text-xs text-base-content/50" title="{{ $thread->last_message_at }}">
                            {{ $thread->last_message_at?->diffForHumans() }}
                        </span>
                    </div>

                    @if($canViewSensitive && $thread->isLegacy() && $thread->latestMessage)
                        @if(! empty($thread->latestMessage->mobile) || ! empty($thread->latestMessage->email) || ! empty($thread->latestMessage->nin))
                            <div class="flex flex-wrap gap-x-3 gap-y-1 pl-10 text-xs text-base-content/60">
                                @if(! empty($thread->latestMessage->mobile))
                                    <span>📱 {{ $thread->latestMessage->mobile }}</span>
                                @endif
                                @if(! empty($thread->latestMessage->email))
                                    <span>✉️ {{ $thread->latestMessage->email }}</span>
                                @endif
                                @if(! empty($thread->latestMessage->nin))
                                    <span>🪪 {{ $thread->latestMessage->nin }}</span>
                                @endif
                            </div>
                        @endif
                    @endif

                    @if($thread->latestMessage?->isFlagged())
                        <div class="ml-10 rounded-lg bg-warning/10 px-3 py-2 text-xs text-base-content">
                            ⚠ Revisá este mensaje con cuidado: tiene enlaces o habla de dinero.
                        </div>
                    @endif

                    <p class="ml-10 whitespace-pre-line break-words text-sm leading-relaxed text-base-content/90">{{ Str::limit($thread->latestMessage?->body, 280) }}</p>

                    @if($urlFor($thread))
                        <a href="{{ $urlFor($thread) }}" class="ml-10 text-xs font-medium text-primary hover:underline">
                            {{ $thread->isLegacy() ? 'Ver mensaje' : 'Abrir conversación' }} →
                        </a>
                    @endif
                </div>
            @empty
                <p class="py-6 text-center text-sm text-base-content/60">
                    Todavía no hay mensajes de usuarios. Cuando alguien te escriba, la conversación aparece acá y en tu bandeja.
                </p>
            @endforelse
        </x-pet.collapsible-section>
    </section>
@endif
