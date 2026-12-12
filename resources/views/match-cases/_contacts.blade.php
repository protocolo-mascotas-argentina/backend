<x-dashboard.panel title="Datos de contacto"
                   subtitle="Para que puedan hablar hoy mismo, sin esperar al equipo">

    @if (! $contactsVisible && $matchCase->contacts_hidden_at)
        <div class="dui-alert dui-alert-warning">
            <span>El equipo dejó de mostrar los datos de contacto de este caso. Podés seguir coordinando por la conversación de abajo.</span>
        </div>
    @elseif (! $contactsVisible)
        <div class="dui-alert dui-alert-info">
            <span>El caso está cerrado ({{ $matchCase->state->label() }}), así que ya no mostramos los datos de contacto.</span>
        </div>
    @elseif ($actor->isParticipant() && ! $counterpartCard?->isReachable())
        <div class="dui-alert dui-alert-warning">
            <span>Todavía no tenemos teléfono ni correo de la otra parte. El equipo la está contactando.</span>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($actor->isParticipant() ? [$counterpartCard] : $contactCards as $card)
                @continue($card === null)
                <div class="rounded-lg border border-base-300 p-4">
                    <p class="text-xs uppercase tracking-wide text-base-content/60">
                        {{ $actor->isParticipant() ? 'La otra parte' : 'Parte del caso' }}
                    </p>
                    <p class="text-lg font-semibold">{{ $card->name }}</p>
                    <div class="mt-2 flex flex-col gap-1 text-sm">
                        @if ($card->mobile)
                            <a href="tel:{{ $card->mobile }}" class="dui-link">{{ $card->mobile }}</a>
                        @endif
                        @if ($card->email)
                            <a href="mailto:{{ $card->email }}" class="dui-link break-all">{{ $card->email }}</a>
                        @endif
                        @if (! $card->isReachable())
                            <span class="text-base-content/60">Sin datos de contacto cargados</span>
                        @endif
                    </div>
                    @if ($card->whatsappUrl)
                        <a href="{{ $card->whatsappUrl }}" target="_blank" rel="noopener"
                           class="dui-btn dui-btn-success dui-btn-sm mt-3">Escribir por WhatsApp</a>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($actor->isParticipant() && $ownCard)
            <div class="mt-4 rounded-lg bg-base-200 p-3 text-sm text-base-content/70">
                <p class="font-medium">Esto es lo que compartimos de vos</p>
                <p>{{ $ownCard->name }}@if ($ownCard->mobile) · {{ $ownCard->mobile }}@endif @if ($ownCard->email) · {{ $ownCard->email }}@endif</p>
                <p class="mt-1 text-xs">Si algún dato está desactualizado, corregilo en tu publicación.</p>
            </div>
        @endif

        <div class="mt-4 rounded-lg border border-warning/40 bg-warning/10 p-3 text-sm">
            <p class="font-medium">Antes de encontrarte</p>
            <ul class="mt-1 list-inside list-disc text-base-content/80">
                <li>Nunca pagues por adelantado ni hagas transferencias, y no compartas datos bancarios.</li>
                <li>Encontrate en un lugar público y, si podés, acompañada o acompañado.</li>
                <li>Pedí pruebas concretas: fotos, libreta veterinaria, una cicatriz o una seña que solo ustedes conozcan.</li>
            </ul>
        </div>
    @endif

    @if ($actor->canAct())
        <div class="mt-4" x-data="{ open: false }">
            <button type="button" class="dui-btn dui-btn-ghost dui-btn-xs" @click="open = ! open">
                Reportar un problema
            </button>
            <form method="POST" action="{{ route('match-cases.report', $matchCase) }}"
                  class="mt-2 flex flex-col gap-2" x-show="open" x-cloak
                  data-confirm="El equipo va a revisar este caso."
                  data-confirm-title="¿Reportar un problema?"
                  data-confirm-button="Sí, reportar">
                @csrf
                @if ($token)
                    <input type="hidden" name="token" value="{{ $token }}">
                @endif
                <label class="text-sm font-medium">¿Qué pasó?</label>
                <textarea name="note" rows="3" required minlength="10" maxlength="1000"
                          class="dui-textarea dui-textarea-bordered w-full"
                          placeholder="Contanos qué pasó: te pidieron plata, el trato fue agresivo, los datos no corresponden…"></textarea>
                <button type="submit" class="dui-btn dui-btn-outline dui-btn-error dui-btn-sm self-start">
                    Enviar el reporte
                </button>
            </form>
        </div>
    @endif
</x-dashboard.panel>
