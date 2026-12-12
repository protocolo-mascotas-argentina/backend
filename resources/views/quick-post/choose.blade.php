@extends('layouts.landing')

@section('title', $isLost ? 'Publicar mascota perdida' : 'Publicar mascota encontrada')

@section('content')

@include('landing.header')

<div class="bg-gray-50 px-4 py-10 dark:bg-gray-900 sm:py-16">
    <div class="mx-auto flex max-w-lg flex-col gap-6 text-center">
        <div class="flex flex-col gap-2">
            <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">
                {{ $isLost ? '¿Qué mascota perdiste?' : '¿Qué mascota encontraste?' }}
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Publicás en un minuto. Después te ayudamos a completar el aviso.</p>
        </div>

        <div class="grid grid-cols-2 gap-4">
            @foreach(['perro' => ['Perro', '🐶'], 'gato' => ['Gato', '🐱']] as $species => [$label, $emoji])
                <a href="{{ route('quick-post.'.$kind->value.'.create', ['species' => $species]) }}"
                   class="flex flex-col items-center gap-2 rounded-2xl border-2 border-gray-200 bg-white px-4 py-8 text-lg font-bold text-gray-900 shadow-sm transition hover:border-indigo-500 hover:shadow-md focus:outline-none focus-visible:ring-4 focus-visible:ring-indigo-200 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:hover:border-indigo-400 dark:focus-visible:ring-indigo-900">
                    <span class="text-5xl" aria-hidden="true">{{ $emoji }}</span>
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>
</div>

@endsection
