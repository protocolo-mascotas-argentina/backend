@extends('layouts.landing')

@section('title', "Chequeo de {$petName}")

@section('content')

@include('landing.header')

<div class="bg-base-100 py-6">
    <div class="mx-auto flex max-w-2xl flex-col gap-6 px-4 lg:px-8">

        <div class="text-center">
            @if ($pet)
                <p class="text-sm uppercase tracking-wide text-base-content/60">Caso MMN {{ $pet->id }}</p>
            @endif
            <h1 class="mt-1 text-3xl font-bold text-base-content">{{ $question }}</h1>
        </div>

        @if (session('success'))
            <div class="dui-alert dui-alert-success"><span>{{ session('success') }}</span></div>
        @endif
        @if (session('error'))
            <div class="dui-alert dui-alert-error"><span>{{ session('error') }}</span></div>
        @endif
        @if ($errors->any())
            <div class="dui-alert dui-alert-error">
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div class="dui-card flex flex-col items-center gap-3 border border-base-300 bg-base-100 p-4 sm:flex-row sm:items-start">
            <img src="{{ $post->getThumbnailURL() }}" alt="{{ $petName }}"
                class="h-24 w-24 shrink-0 rounded-full bg-base-200 object-cover">
            <div class="text-center sm:text-left">
                <p class="text-lg font-bold text-base-content">{{ $petName }}</p>
                <p class="text-sm text-base-content/70">{{ $intro }}</p>
                @if ($pet)
                    <a href="{{ route('pet.profile', $pet->id) }}" class="dui-link text-sm">Ver la publicación</a>
                @endif
            </div>
        </div>

        @if ($checkin->isAnswered())
            <div class="dui-card border border-success/40 bg-success/10 p-4 text-center">
                <p class="text-base font-bold text-base-content">Ya recibimos tu respuesta</p>
                <p class="mt-1 text-sm text-base-content/70">
                    El {{ $checkin->responded_at->format('d/m/Y') }} nos dijiste:
                    <span class="dui-badge {{ $checkin->answer->badgeClass() }} dui-badge-sm">{{ $checkin->answer->label() }}</span>
                </p>
                @if ($checkin->note)
                    <p class="mt-3 rounded-xl bg-base-200 p-3 text-left text-sm text-base-content/80">{{ $checkin->note }}</p>
                @endif
                <p class="mt-3 text-sm text-base-content/70">
                    Si algo cambió, escribinos y lo actualizamos.
                </p>
            </div>
        @elseif ($checkin->isExpired())
            <div class="dui-card border border-warning/40 bg-warning/10 p-4 text-center">
                <p class="text-base font-bold text-base-content">Este enlace venció</p>
                <p class="mt-1 text-sm text-base-content/70">
                    Escribinos y te mandamos uno nuevo para que puedas contarnos cómo sigue el caso.
                </p>
            </div>
        @else
            <form method="POST" action="{{ route('post-checkin.answer', $checkin) }}" class="flex flex-col gap-4">
                @csrf

                <fieldset class="flex flex-col gap-2">
                    <legend class="sr-only">{{ $question }}</legend>

                    {{-- The native radio is hidden and the whole row is the control, so the
                         selected option reads as a filled card and not just a small dot. --}}
                    @foreach ($options as $option)
                        <label class="group flex cursor-pointer items-start gap-3 rounded-xl border-2 border-base-300 bg-base-100 p-3 transition-colors hover:border-primary/50 hover:bg-base-200/50 has-[:checked]:border-primary has-[:checked]:bg-primary/10 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary/40">
                            <input type="radio" name="answer" value="{{ $option['value'] }}"
                                class="sr-only"
                                @checked($preselected === $option['value'])>

                            <span aria-hidden="true"
                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 border-base-300 bg-base-100 group-has-[:checked]:border-primary group-has-[:checked]:bg-primary">
                                <span class="h-2 w-2 rounded-full bg-primary-content opacity-0 group-has-[:checked]:opacity-100"></span>
                            </span>

                            <span>
                                <span class="block font-bold text-base-content group-has-[:checked]:text-primary">{{ $option['label'] }}</span>
                                <span class="block text-sm text-base-content/70">{{ $option['hint'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </fieldset>

                <label class="flex flex-col gap-1">
                    <span class="text-sm font-semibold text-base-content">{{ $notePrompt }}</span>
                    <textarea name="note" rows="3" maxlength="2000"
                        class="dui-textarea dui-textarea-bordered w-full"
                        placeholder="Opcional">{{ old('note') }}</textarea>
                </label>

                <button type="submit" class="dui-btn dui-btn-primary">Enviar mi respuesta</button>

                <p class="text-center text-xs text-base-content/60">
                    Tu respuesta la ve el equipo de Misión Mascota. No se publica en el aviso.
                </p>
            </form>
        @endif

    </div>
</div>

@endsection
