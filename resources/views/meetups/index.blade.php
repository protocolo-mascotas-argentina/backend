@extends('layouts.landing')

@section('title', 'Charlas - Misión Mascota')

@section('content')

@include('landing.header')

<section class="bg-white py-12 dark:bg-gray-900 sm:py-16">
    <div class="mx-auto flex max-w-7xl flex-col gap-12 px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-base font-semibold leading-7 text-teal-600 dark:text-teal-400">Charlas</p>
            <h1 class="mt-2 text-4xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-5xl">Aprendé a usar las herramientas</h1>
            <p class="mt-4 text-lg leading-8 text-gray-600 dark:text-gray-300">
                Encuentros virtuales y presenciales para rescatistas, tránsitos y personas que quieren ayudar.
                Te contamos cómo funciona la plataforma y cómo sacarle el máximo provecho.
            </p>
            @guest
                <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                    <a href="{{ route('login') }}" class="font-semibold text-teal-600 hover:underline dark:text-teal-400">Ingresá</a>
                    para ver los detalles de cada charla y anotarte.
                </p>
            @endguest
            @can('manage meetups')
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('admin.meetups.create') }}" class="rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">Nueva charla</a>
                    <a href="{{ route('admin.meetups.index') }}" class="rounded-md border border-teal-600 px-4 py-2 text-sm font-semibold text-teal-700 hover:bg-teal-50 dark:text-teal-300 dark:hover:bg-teal-900/30">Administrar charlas</a>
                </div>
            @endcan
        </div>

        @if ($attending->isNotEmpty())
            <div class="rounded-2xl border border-teal-200 bg-teal-50 p-5 dark:border-teal-800 dark:bg-teal-900/20">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-teal-800 dark:text-teal-300">Te anotaste</h2>
                <ul class="mt-3 flex flex-col gap-2">
                    @foreach ($attending as $meetup)
                        <li>
                            <a href="{{ route('meetups.show', $meetup) }}" class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-gray-800 hover:underline dark:text-gray-200">
                                <span class="font-semibold">{{ $meetup->title }}</span>
                                <span class="text-gray-600 dark:text-gray-400">{{ $meetup->scheduleLabel() }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Próximas charlas</h2>

                @auth
                    <nav class="flex flex-wrap gap-2 text-sm" aria-label="Filtrar por público">
                        <a href="{{ route('meetups.index') }}" @class(['dui-badge dui-badge-lg', 'dui-badge-primary' => $selectedAudience === null, 'dui-badge-ghost' => $selectedAudience !== null])>Todas</a>
                        @foreach ($audiences as $audience)
                            <a href="{{ route('meetups.index', ['publico' => $audience->value]) }}" @class(['dui-badge dui-badge-lg', 'dui-badge-primary' => $selectedAudience === $audience, 'dui-badge-ghost' => $selectedAudience !== $audience])>{{ $audience->label() }}</a>
                        @endforeach
                    </nav>
                @endauth
            </div>

            @if ($upcoming->isEmpty())
                <p class="rounded-2xl border border-dashed border-gray-300 p-8 text-center text-gray-500 dark:border-gray-700 dark:text-gray-400">
                    No hay charlas programadas por ahora. ¡Volvé pronto!
                </p>
            @else
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($upcoming as $meetup)
                        @include('meetups._card')
                    @endforeach
                </div>
            @endif
        </div>

        @if ($past->isNotEmpty())
            <div class="flex flex-col gap-6">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Pasadas</h2>
                <div class="grid grid-cols-1 gap-6 opacity-90 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($past as $meetup)
                        @include('meetups._card')
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>

@endsection
