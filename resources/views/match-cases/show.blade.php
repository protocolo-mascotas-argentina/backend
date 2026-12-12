@extends('layouts.landing')

@section('title', 'Seguimiento de una coincidencia - Misión Mascota')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')

@include('landing.header')

<div class="bg-base-200 py-8 sm:py-12">
    <div class="mx-auto flex max-w-4xl flex-col gap-6 px-4 sm:px-6 lg:px-8">

        @if (session('success'))
            <div class="dui-alert dui-alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="dui-alert dui-alert-error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="dui-alert dui-alert-error">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <header class="flex flex-col gap-2 text-center">
            <p class="text-sm uppercase tracking-wide text-base-content/60">Coincidencia {{ $matchCase->reference() }}</p>
            <h1 class="text-3xl font-bold sm:text-4xl">¿Es la misma mascota?</h1>
            <div>
                <span class="dui-badge {{ $matchCase->state->badgeClass() }}">{{ $matchCase->state->label() }}</span>
                @if ($matchCase->match_percent)
                    <span class="dui-badge dui-badge-ghost">{{ $matchCase->match_percent }}% de similitud</span>
                @endif
            </div>
            <p class="mx-auto max-w-2xl text-base-content/70">{{ $matchCase->state->description() }}</p>
        </header>

        {{-- La comparativa, en una sola imagen: es lo que se ve al compartir este
             enlace, y lleva al informe público con los dos casos lado a lado. --}}
        @if ($petComparison)
            <x-comparison.preview :pet-comparison="$petComparison" />
        @endif

        @include('match-cases._pets')

        @include('match-cases._contacts')

        @if ($matchCase->whatsapp_group_url)
            <div class="dui-alert dui-alert-info">
                <span>El equipo armó un grupo de WhatsApp para coordinar la verificación.</span>
                <a href="{{ $matchCase->whatsapp_group_url }}" target="_blank" rel="noopener"
                   class="dui-btn dui-btn-sm dui-btn-success">Entrar al grupo</a>
            </div>
        @endif

        <x-dashboard.panel title="Qué querés hacer"
                           subtitle="Tu respuesta define cómo sigue el caso">
            @if (! $matchCase->isOpen())
                <p class="text-sm text-base-content/70">
                    Este caso está cerrado ({{ $matchCase->state->label() }}). Si creés que fue un error,
                    escribinos y lo revisamos.
                </p>
            @elseif (! $actor->canAct())
                <p class="text-sm text-base-content/70">No tenés acceso para responder en este caso.</p>
            @else
                <div class="flex flex-col gap-6" x-data="{ decision: null }">
                    <div class="grid gap-3 sm:grid-cols-3">
                        <button type="button" class="dui-btn dui-btn-outline dui-btn-error"
                                :class="decision === 'discard' && 'dui-btn-active'"
                                @click="decision = 'discard'">
                            No es mi mascota
                        </button>
                        <button type="button" class="dui-btn dui-btn-outline dui-btn-info"
                                :class="decision === 'verify' && 'dui-btn-active'"
                                @click="decision = 'verify'">
                            Quiero verificar
                        </button>
                        <button type="button" class="dui-btn dui-btn-outline dui-btn-success"
                                :class="decision === 'confirm' && 'dui-btn-active'"
                                @click="decision = 'confirm'">
                            Es la misma mascota
                        </button>
                    </div>

                    <form method="POST" action="{{ route('match-cases.decide', $matchCase) }}"
                          class="flex flex-col gap-3" x-show="decision" x-cloak
                          :data-confirm="{
                              discard: 'Cerramos el caso salvo que la otra parte ya haya pedido avanzar.',
                              verify: 'Se abre la conversación con la otra parte para que puedan verificarlo.',
                              confirm: 'Si las dos partes confirman, un moderador cierra el reencuentro.',
                          }[decision]"
                          :data-confirm-title="{
                              discard: '¿Descartar la coincidencia?',
                              verify: '¿Pedir verificación?',
                              confirm: '¿Confirmás que es la misma mascota?',
                          }[decision]"
                          data-confirm-button="Sí, registrar mi respuesta">
                        @csrf
                        <input type="hidden" name="decision" :value="decision">
                        @if ($token)
                            <input type="hidden" name="token" value="{{ $token }}">
                        @endif

                        @if (! $actor->isParticipant() && $actor->isModerator)
                            <label class="text-sm font-medium">Registrar la respuesta de:</label>
                            <select name="participant_id" required class="dui-select dui-select-bordered">
                                @foreach ($matchCase->participants as $participant)
                                    <option value="{{ $participant->id }}">{{ $participant->displayName() }} — {{ $participant->role->label() }}</option>
                                @endforeach
                            </select>
                        @endif

                        <div x-show="decision === 'discard'" x-cloak class="flex flex-col gap-2">
                            <label class="text-sm font-medium">¿Por qué la descartás?</label>
                            <select name="reason" class="dui-select dui-select-bordered">
                                @foreach ($discardReasons as $reason)
                                    <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label class="text-sm font-medium">Algo que quieras agregar (opcional)</label>
                            <textarea name="note" rows="2" maxlength="1000"
                                      class="dui-textarea dui-textarea-bordered w-full"></textarea>
                        </div>

                        <p class="text-sm text-base-content/60" x-show="decision === 'confirm'" x-cloak>
                            Cuando las dos partes confirman, un moderador cierra el reencuentro y las acompaña
                            en la entrega. No cerramos nada automáticamente.
                        </p>

                        <button type="submit" class="dui-btn dui-btn-primary self-start">Registrar mi respuesta</button>
                    </form>
                </div>
            @endif

            <div class="mt-6 grid gap-2 sm:grid-cols-2">
                @foreach ($matchCase->participants as $participant)
                    <div class="rounded-lg border border-base-300 p-3">
                        <p class="text-xs uppercase tracking-wide text-base-content/60">{{ $participant->role->label() }}</p>
                        <p class="font-medium">{{ $participant->displayName() }}</p>
                        <span class="dui-badge dui-badge-sm {{ $participant->decision->badgeClass() }}">{{ $participant->decision->label() }}</span>
                        @if ($participant->acted_by_user_id)
                            <p class="mt-1 text-xs text-base-content/50">Respuesta registrada por el equipo</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-dashboard.panel>

        <x-dashboard.panel title="Conversación"
                           subtitle="Queda registrada en el caso: útil si preferís no usar el teléfono">
            @include('match-cases._thread')
        </x-dashboard.panel>

        <x-dashboard.panel title="Historial del caso">
            @include('match-cases._timeline')
        </x-dashboard.panel>

        <p class="text-center text-xs text-base-content/50">
            Nunca pagues por recuperar a tu mascota ni compartas datos bancarios. Si alguien te lo pide,
            reportalo desde el panel de datos de contacto.
        </p>
    </div>
</div>
@endsection
