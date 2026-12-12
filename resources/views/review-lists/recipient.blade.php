@extends('layouts.landing')

@section('title', $recipient->headline().' - Misión Mascota')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')

@include('landing.header')

<div class="bg-base-200 py-8 sm:py-12">
    <div class="mx-auto flex max-w-4xl flex-col gap-6 px-4 sm:px-6 lg:px-8">

        @include('admin._flash')

        @if ($isPreview)
            <div class="dui-alert dui-alert-warning">
                Vista previa del equipo: así ve la lista {{ $recipient->displayName() }}. Las respuestas y los contactos están desactivados.
            </div>
        @endif

        <header class="flex flex-col gap-2 text-center">
            <h1 class="text-3xl font-bold sm:text-4xl">{{ $recipient->headline() }}</h1>
            <p class="text-xl font-semibold text-base-content/80">{{ $recipient->question() }}</p>
            <p class="mx-auto max-w-2xl text-base-content/70">
                {{ $recipient->greeting() }} estas publicaciones se parecen a la tuya. Para cada una decinos si es la misma
                mascota: si las dos familias dicen que sí, el equipo las acompaña enseguida para el reencuentro.
            </p>
            @if ($reviewList->public_note)
                <blockquote class="mx-auto max-w-2xl border-l-4 border-primary pl-3 text-left text-base-content/80">{{ $reviewList->public_note }}</blockquote>
            @endif
        </header>

        @forelse ($cards as $card)
            <section id="par-{{ $card->entry->id }}" class="dui-card bg-base-100 shadow">
                <div class="dui-card-body flex flex-col gap-6">
                    @include('review-lists._pair', ['card' => $card, 'hideSightingWarning' => $recipient->isSeenSide(), 'hideFoundDisclaimer' => $recipient->isFoundSide()])

                    @if ($card->isOpen && ! $isPreview)
                        <div class="flex flex-col gap-3 rounded-xl border border-base-300 p-4">
                            <h2 class="font-semibold">Datos de contacto de la otra familia</h2>
                            @if (isset($contactCards[$card->entry->id]))
                                @include('review-lists._contact', ['contactCard' => $contactCards[$card->entry->id]])
                            @elseif ($withheld[$card->entry->id] === null)
                                <form method="POST" action="{{ route('review-lists.recipient.reveal', [$reviewList, $recipient, $card->entry]) }}">
                                    @csrf
                                    <button type="submit" class="dui-btn dui-btn-outline dui-btn-primary">Ver contacto</button>
                                </form>
                                <p class="text-xs text-base-content/60">
                                    Usalos sólo para hablar de esta mascota. Por seguridad, queda registrado quién los consulta.
                                </p>
                            @else
                                <p class="text-sm text-base-content/70">{{ $withheld[$card->entry->id] }}</p>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('review-lists.recipient.decide', [$reviewList, $recipient, $card->entry]) }}"
                              class="flex flex-col gap-3" x-data="{ decision: @js($card->decision?->value) }">
                            @csrf
                            <h2 class="font-semibold">{{ $recipient->question() }}</h2>
                            @if ($card->decision)
                                <p class="text-sm">
                                    Tu respuesta: <span class="dui-badge {{ $card->decision->badgeClass() }}">{{ $card->decision->label() }}</span>
                                    · podés cambiarla.
                                </p>
                            @endif
                            <div class="flex flex-wrap gap-2">
                                @foreach ($decisions as $decision)
                                    <label class="dui-btn dui-btn-outline" :class="decision === @js($decision->value) && 'dui-btn-active'">
                                        <input type="radio" name="decision" value="{{ $decision->value }}" class="hidden" x-model="decision">
                                        {{ $decision->label() }}
                                    </label>
                                @endforeach
                            </div>
                            <div x-show="decision === 'discard'" x-cloak class="flex flex-col gap-2">
                                <select name="reason" class="dui-select dui-select-bordered">
                                    <option value="">¿Por qué?</option>
                                    @foreach ($discardReasons as $reason)
                                        <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <textarea name="note" rows="2" maxlength="1000" placeholder="¿Algo que quieras contarnos? (opcional)"
                                      class="dui-textarea dui-textarea-bordered w-full"></textarea>
                            <button type="submit" class="dui-btn dui-btn-primary self-start" :disabled="! decision">Enviar mi respuesta</button>
                        </form>
                    @endif
                </div>
            </section>
        @empty
            <div class="dui-alert">Esta lista ya no tiene coincidencias para mostrarte.</div>
        @endforelse

        <p class="text-center text-xs text-base-content/60">
            Tu enlace es personal y vence en {{ $linkDays }} {{ $linkDays === 1 ? 'día' : 'días' }}; después los datos de contacto vuelven a quedar protegidos.
            La lista está disponible hasta el {{ $reviewList->expires_at->format('d/m/Y') }}.
        </p>
    </div>
</div>
@endsection
