@extends('layouts.landing')

@section('content')
    <main class="min-h-screen px-4 py-10 sm:py-16">
        <div class="mx-auto max-w-2xl">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-orange-600 dark:text-orange-400">
                Misión Mascota
            </a>

            <h1 class="mt-4 text-3xl font-bold text-gray-900 dark:text-gray-100">¡Gracias por contarnos!</h1>

            <section class="mt-8 rounded-2xl bg-white p-6 shadow-sm dark:bg-gray-900" data-step="{{ $primary['key'] }}">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $primary['title'] }}</h2>
                <p class="mt-2 text-gray-600 dark:text-gray-300">{{ $primary['description'] }}</p>

                <div class="mt-5 flex flex-wrap gap-3">
                    @foreach ($primary['actions'] as $action)
                        <a href="{{ $action['url'] }}" class="rounded-full bg-orange-600 px-6 py-3 font-semibold text-white transition hover:bg-orange-700">
                            {{ $action['label'] }}
                        </a>
                    @endforeach
                </div>
            </section>

            @if (count($secondary) > 0)
                <section class="mt-6">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">También te puede servir</h3>
                    <ul class="mt-3 flex flex-col gap-2">
                        @foreach ($secondary as $step)
                            <li class="flex flex-wrap items-baseline gap-x-3 gap-y-1 text-sm">
                                <span class="font-medium text-gray-800 dark:text-gray-200">{{ $step['title'] }}:</span>
                                @foreach ($step['actions'] as $action)
                                    <a href="{{ $action['url'] }}" class="font-semibold text-orange-600 underline hover:text-orange-700 dark:text-orange-400">{{ $action['label'] }}</a>
                                @endforeach
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <div class="mt-10 flex flex-wrap gap-4 text-sm">
                <a href="{{ route('intake.continue') }}" class="font-semibold text-gray-600 underline hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100">Seguir a donde iba</a>
                <a href="{{ route('intake.show') }}" class="font-semibold text-gray-600 underline hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100">Cambiar mis respuestas</a>
            </div>
        </div>
    </main>
@endsection
