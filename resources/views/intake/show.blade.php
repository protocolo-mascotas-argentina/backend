@extends('layouts.landing')

@section('content')
    <main class="min-h-screen px-4 py-10 sm:py-16">
        <div class="mx-auto max-w-2xl">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-orange-600 dark:text-orange-400">
                Misión Mascota
            </a>

            <h1 class="mt-4 text-3xl font-bold text-gray-900 dark:text-gray-100">Contanos sobre vos</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-300">
                {{ $intake?->isAnswered() ? 'Podés cambiar tus respuestas cuando quieras.' : 'Es un minuto y nos ayuda a mostrarte lo que te sirve.' }}
            </p>

            @if (session('error'))
                <div class="mt-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-700 dark:bg-amber-900/30 dark:text-amber-200">
                    {{ session('error') }}
                </div>
            @endif

            <form method="POST" action="{{ route('intake.store') }}" class="mt-8 flex flex-col gap-8"
                  x-data="{
                      intents: @js(old('intents', $intake?->intents?->all() ?? [])),
                      identity: @js(old('identity', $intake?->identity?->value)),
                      businesses: @js($businessIdentities),
                  }">
                @csrf

                @include('intake.partials.fields')

                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Usamos esto para mejorar la plataforma y mostrarte lo que te sirve. No es público.
                </p>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="rounded-full bg-orange-600 px-6 py-3 font-semibold text-white transition hover:bg-orange-700">
                        {{ $intake?->isAnswered() ? 'Guardar cambios' : 'Listo' }}
                    </button>
                </div>
            </form>

            @if ($canSnooze)
                <form method="POST" action="{{ route('intake.snooze') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="text-sm font-semibold text-gray-500 underline hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                        Más tarde
                    </button>
                </form>
            @endif
        </div>
    </main>
@endsection
