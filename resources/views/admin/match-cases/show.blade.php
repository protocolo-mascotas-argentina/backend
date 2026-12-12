@extends('layouts.dashboard')

@section('title', "Coincidencia {$matchCase->reference()} - Misión Mascota")

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.match-cases.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver a la cola</a>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <h1 class="text-2xl font-bold">Coincidencia {{ $matchCase->reference() }}</h1>
        <span class="dui-badge {{ $matchCase->state->badgeClass() }}">{{ $matchCase->state->label() }}</span>
        @if ($matchCase->whitelist_source === 'admin')
            <span class="dui-badge dui-badge-ghost">habilitada a mano</span>
        @endif
        @if ($matchCase->abuse_reported_at)
            <span class="dui-badge dui-badge-error">problema reportado</span>
        @endif
        @unless ($contactsVisible)
            <span class="dui-badge dui-badge-warning">datos ocultos</span>
        @endunless
    </div>

    @if ($matchCase->petComparison)
        <x-review-lists.add-to-list :pair="$matchCase->petComparison" />
    @endif

    @include('match-cases._pets')

    @if ($errors->any())
        <div class="dui-alert dui-alert-error">
            <ul class="list-inside list-disc text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-2">
        <x-dashboard.panel title="Las dos partes">
            <div class="flex flex-col gap-4">
                @foreach ($matchCase->participants as $participant)
                    <div class="rounded-lg border border-base-300 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="text-xs uppercase tracking-wide text-base-content/60">{{ $participant->role->label() }}</p>
                                <p class="font-medium">{{ $participant->displayName() }}</p>
                                <p class="text-xs text-base-content/50">{{ $participant->email ?? 'sin email' }}</p>
                                <p class="text-xs text-base-content/50">
                                    {{ $contactCards[$participant->id]?->mobile ?? 'sin teléfono' }}
                                    @if ($participant->contacts_seen_at)
                                        · vio los datos el {{ $participant->contacts_seen_at->format('d/m/Y H:i') }}
                                    @endif
                                </p>
                            </div>
                            <span class="dui-badge {{ $participant->decision->badgeClass() }}">{{ $participant->decision->label() }}</span>
                        </div>

                        @if ($participant->decision_reason)
                            <p class="mt-2 text-sm">Motivo: {{ $participant->decision_reason->label() }}</p>
                        @endif
                        @if ($participant->decision_note)
                            <p class="text-sm text-base-content/70">“{{ $participant->decision_note }}”</p>
                        @endif
                        @unless ($participant->user_id)
                            <p class="mt-1 text-xs text-warning">Sin cuenta: hay que contactarla y registrar su respuesta.</p>
                        @endunless

                        @if ($matchCase->isOpen())
                            {{-- Respuesta que la familia dio por fuera del sitio: por teléfono, WhatsApp o mail. --}}
                            <form method="POST" action="{{ route('admin.match-cases.decide', [$matchCase, $participant]) }}"
                                  class="mt-3 flex flex-col gap-2 rounded-lg bg-base-200 p-3">
                                @csrf
                                <p class="text-xs font-medium uppercase tracking-wide text-base-content/60">
                                    Registrar su respuesta
                                </p>

                                <div class="flex flex-wrap gap-2">
                                    <select name="decision" required class="dui-select dui-select-bordered dui-select-sm">
                                        <option value="">¿Qué respondió?</option>
                                        @foreach ($decisions as $decision)
                                            <option value="{{ $decision->value }}"
                                                @selected(old('decision') === $decision->value)>{{ $decision->label() }}</option>
                                        @endforeach
                                    </select>

                                    <select name="reason" class="dui-select dui-select-bordered dui-select-sm">
                                        <option value="">Motivo (obligatorio si descarta)</option>
                                        @foreach ($discardReasons as $reason)
                                            <option value="{{ $reason->value }}"
                                                @selected(old('reason') === $reason->value)>{{ $reason->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <input type="text" name="note" maxlength="1000" value="{{ old('note') }}"
                                       placeholder="Cómo nos lo dijo (queda en el historial)"
                                       class="dui-input dui-input-bordered dui-input-sm">

                                <button class="dui-btn dui-btn-sm dui-btn-primary self-start">Registrar respuesta</button>

                                <p class="text-xs text-base-content/50">
                                    Queda asentado que la cargó el equipo, no la familia.
                                </p>
                            </form>
                        @endif

                        {{-- El primer WhatsApp, ya escrito: caso, por qué las cruzamos y el
                             enlace personal de esta parte. El equipo solo aprieta enviar. --}}
                        <div class="mt-3">
                            @if ($outreachLinks[$participant->id])
                                <a href="{{ $outreachLinks[$participant->id] }}" target="_blank" rel="noopener"
                                   class="dui-btn dui-btn-sm dui-btn-success gap-2">
                                    WhatsApp a {{ $participant->role->outreachLabel() }}
                                </a>
                            @elseif (! $participant->hasUsableToken())
                                <span class="text-xs text-base-content/50">Enlace revocado: no queda un link con el que pueda responder.</span>
                            @else
                                <span class="text-xs text-base-content/50">Sin teléfono: no se puede escribir por WhatsApp.</span>
                            @endif
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            @if ($participant->hasUsableToken())
                                <input type="text" readonly value="{{ $participant->tokenUrl() }}"
                                       class="dui-input dui-input-bordered dui-input-xs w-full max-w-xs">
                                <form method="POST" action="{{ route('admin.match-cases.revoke-token', [$matchCase, $participant]) }}"
                                      data-confirm="El enlace personal deja de funcionar para esta familia y habrá que contactarla por otro medio."
                                      data-confirm-title="¿Revocar el enlace?"
                                      data-confirm-button="Sí, revocar">
                                    @csrf
                                    <button class="dui-btn dui-btn-xs dui-btn-ghost">Revocar enlace</button>
                                </form>
                            @else
                                <span class="dui-badge dui-badge-ghost dui-badge-sm">enlace revocado</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </x-dashboard.panel>

        <x-dashboard.panel title="Acciones del equipo">
            <div class="flex flex-col gap-4">
                @if ($matchCase->state->value === 'reunion_pending')
                    <form method="POST" action="{{ route('admin.match-cases.finalize', $matchCase) }}"
                          data-confirm="Se crea el reencuentro y las dos publicaciones quedan cerradas."
                          data-confirm-title="¿Confirmar el reencuentro?"
                          data-confirm-button="Sí, confirmar"
                          data-confirm-icon="question">
                        @csrf
                        <button class="dui-btn dui-btn-success dui-btn-sm">Confirmar reencuentro</button>
                    </form>

                    <form method="POST" action="{{ route('admin.match-cases.reject-reunion', $matchCase) }}" class="flex flex-col gap-2">
                        @csrf
                        <input type="text" name="note" maxlength="500" placeholder="Por qué no se confirma"
                               class="dui-input dui-input-bordered dui-input-sm">
                        <button class="dui-btn dui-btn-warning dui-btn-sm self-start">Rechazar y volver a verificación</button>
                    </form>
                @endif

                @if ($matchCase->isOpen())
                    {{-- Las dos partes se ven los datos desde que se abre el caso; esto lo corta sin sacarles el acceso. --}}
                    <form method="POST" action="{{ route('admin.match-cases.contacts', $matchCase) }}" class="flex flex-col gap-2"
                          data-confirm="{{ $contactsVisible ? 'Las dos partes dejan de ver el teléfono y el correo de la otra.' : 'Las dos partes vuelven a ver el teléfono y el correo de la otra.' }}"
                          data-confirm-title="{{ $contactsVisible ? '¿Ocultar los datos de contacto?' : '¿Volver a mostrar los datos?' }}"
                          data-confirm-button="Sí, confirmar">
                        @csrf
                        <label class="text-sm font-medium">Datos de contacto</label>
                        @if ($contactsVisible)
                            <input type="text" name="note" maxlength="500" placeholder="Motivo (opcional)"
                                   class="dui-input dui-input-bordered dui-input-sm">
                            <button type="submit" class="dui-btn dui-btn-sm dui-btn-warning">Ocultar los datos</button>
                        @else
                            <button type="submit" class="dui-btn dui-btn-sm dui-btn-outline">Mostrar los datos</button>
                            @if ($matchCase->contacts_hidden_at)
                                <p class="text-xs text-base-content/50">Ocultos el {{ $matchCase->contacts_hidden_at->format('d/m/Y H:i') }}</p>
                            @endif
                        @endif
                    </form>
                @endif

                @if ($contactUnlocks->isNotEmpty())
                    <div class="flex flex-col gap-1 text-sm" data-contact-unlocks>
                        <span class="font-medium">Ya se vieron los datos por coincidencia</span>
                        @foreach ($contactUnlocks as $unlock)
                            <p class="text-xs text-base-content/70">{{ $unlock->user?->name ?? 'Cuenta borrada' }} · {{ $unlock->created_at->format('d/m/Y H:i') }}</p>
                        @endforeach
                    </div>
                @endif

                @if ($matchCase->isOpen())
                    <form method="POST" action="{{ route('admin.match-cases.whatsapp', $matchCase) }}" class="flex flex-col gap-2">
                        @csrf
                        <label class="text-sm font-medium">Grupo de WhatsApp (se envía al guardar)</label>
                        <input type="url" name="whatsapp_group_url" required maxlength="255"
                               value="{{ $matchCase->whatsapp_group_url }}"
                               placeholder="https://chat.whatsapp.com/..."
                               class="dui-input dui-input-bordered dui-input-sm">
                        <button class="dui-btn dui-btn-primary dui-btn-sm self-start">
                            {{ $matchCase->whatsapp_group_sent_at ? 'Reenviar el link' : 'Guardar y enviar' }}
                        </button>
                        @if ($matchCase->whatsapp_group_sent_at)
                            <p class="text-xs text-base-content/50">Enviado el {{ $matchCase->whatsapp_group_sent_at->format('d/m/Y H:i') }}</p>
                        @endif
                    </form>

                    <form method="POST" action="{{ route('admin.match-cases.cancel', $matchCase) }}" class="flex flex-col gap-2"
                          data-confirm="El caso se cierra para las dos familias y dejan de recibir avisos."
                          data-confirm-title="¿Cancelar el caso?"
                          data-confirm-button="Sí, cancelar el caso">
                        @csrf
                        <input type="text" name="note" maxlength="500" placeholder="Motivo (opcional)"
                               class="dui-input dui-input-bordered dui-input-sm">
                        <button class="dui-btn dui-btn-ghost dui-btn-sm self-start">Cancelar el caso</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.match-cases.reopen', $matchCase) }}"
                          data-confirm="Se borran las respuestas anteriores y el caso vuelve a estar pendiente."
                          data-confirm-title="¿Reabrir el caso?"
                          data-confirm-button="Sí, reabrir">
                        @csrf
                        <button class="dui-btn dui-btn-warning dui-btn-sm">Reabrir el caso</button>
                    </form>
                @endif
            </div>
        </x-dashboard.panel>
    </div>

    <x-dashboard.panel title="Conversación">
        @include('match-cases._thread')
    </x-dashboard.panel>

    <x-dashboard.panel title="Historial">
        @include('match-cases._timeline')
    </x-dashboard.panel>
@endsection
