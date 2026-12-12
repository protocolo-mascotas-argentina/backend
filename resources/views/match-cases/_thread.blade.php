{{-- Conversación entre las dos partes. Nunca muestra datos de contacto: el
     intercambio pasa por acá o por el grupo que arma el equipo. --}}
<div class="flex flex-col gap-4">
    @forelse ($matchCase->messages->sortBy('created_at') as $message)
        <div class="dui-chat {{ $actor->participant && $message->participant_id === $actor->participant->id ? 'dui-chat-end' : 'dui-chat-start' }}">
            <div class="dui-chat-header text-xs opacity-70">
                {{ $message->authorLabel() }}
                <time class="ml-1 opacity-60">{{ $message->created_at?->format('d/m H:i') }}</time>
            </div>
            <div class="dui-chat-bubble">{{ $message->body }}</div>
        </div>
    @empty
        <p class="text-sm text-base-content/60">
            Todavía no hay mensajes. Podés empezar contando algún detalle que solo conozca
            quien vive con la mascota: una cicatriz, una manía, el collar que llevaba.
        </p>
    @endforelse

    @if ($matchCase->isOpen() && $actor->canAct())
        <form method="POST" action="{{ route('match-cases.messages.store', $matchCase) }}" class="flex flex-col gap-2">
            @csrf
            @if ($token)
                <input type="hidden" name="token" value="{{ $token }}">
            @endif

            @if (! $actor->isParticipant() && $actor->isModerator)
                <select name="on_behalf_of" class="dui-select dui-select-bordered dui-select-sm">
                    <option value="">Escribir como equipo</option>
                    @foreach ($matchCase->participants as $participant)
                        <option value="{{ $participant->id }}">En nombre de {{ $participant->displayName() }} ({{ $participant->role->label() }})</option>
                    @endforeach
                </select>
            @endif

            <textarea name="body" rows="3" required maxlength="2000"
                      class="dui-textarea dui-textarea-bordered w-full"
                      placeholder="Escribí tu mensaje"></textarea>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm self-start">Enviar mensaje</button>
        </form>
    @endif
</div>
