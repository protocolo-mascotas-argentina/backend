@extends('layouts.landing')

@section('title', "Estado de la búsqueda de {$pet->name}")

@section('content')

@include('landing.header')

<div class="bg-white dark:bg-gray-900">
    <div class="mx-auto max-w-3xl px-4 pt-10 text-center sm:px-6 lg:px-8">
        <a href="{{ route('pet.profile', $pet) }}" class="text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">&larr; Volver a la ficha</a>
        <h1 class="mt-4 text-3xl font-bold text-gray-900 dark:text-white sm:text-4xl">Estado de la búsqueda de {{ $pet->name ?? ($canManage ? 'tu mascota' : 'esta mascota') }}</h1>
        <p class="mt-3 text-lg text-gray-600 dark:text-gray-300">
            @if($canManage)
                Así cruzó el motor tu publicación con todas las mascotas encontradas y vistas: las que ya estaban publicadas y las que fueron llegando después, hasta hoy.
            @else
                Así cruzó el motor esta publicación con todas las mascotas encontradas y vistas, hasta el día del informe. Es un caso real: así trabaja la búsqueda de cada aviso.
            @endif
        </p>

        @if(session('error'))
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200">{{ session('error') }}</div>
        @endif

        @if($canManage)
            @if($report?->isBuilding())
                <div class="mt-6 flex items-center justify-center gap-3 rounded-xl border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-800 dark:border-indigo-900 dark:bg-indigo-950/30 dark:text-indigo-200"
                     x-data x-init="setTimeout(() => window.location.reload(), 20000)">
                    <span class="relative flex h-3 w-3"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-indigo-400 opacity-75"></span><span class="relative inline-flex h-3 w-3 rounded-full bg-indigo-500"></span></span>
                    Estamos armando el informe con los datos de hoy. Puede tardar unos minutos; esta página se actualiza sola.
                </div>
            @elseif($report?->build_error)
                <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200">
                    No pudimos armar el último informe: {{ $report->build_error }}
                </div>
            @endif
        @endif

        @include('pets.partials._visitors', ['class' => 'mt-6 justify-center text-gray-700 dark:text-gray-300'])

        <div class="mt-6 flex flex-col items-center gap-2">
            @if($report?->built_at && $snapshot)
                <p class="text-sm text-gray-500 dark:text-gray-400">Actualizado el {{ $report->built_at->translatedFormat('j \d\e F \d\e Y, H:i') }} h</p>
            @endif

            @if($canManage)
                @if($canRequest)
                    <form method="POST" action="{{ route('pet.search-report.store', $pet) }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-700">
                            {{ $snapshot ? 'Actualizar con los datos de hoy' : 'Armar el informe' }}
                        </button>
                    </form>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Podés pedir una actualización por semana.</p>
                @elseif($nextRequestAt)
                    <button type="button" disabled class="cursor-not-allowed rounded-lg bg-gray-100 px-5 py-3 text-sm font-bold text-gray-400 dark:bg-gray-800 dark:text-gray-500">
                        Próxima actualización: {{ $nextRequestAt->translatedFormat('j \d\e F') }}
                    </button>
                @endif
            @endif
        </div>
    </div>

    @if($snapshot)
        @include('how-it-works._matching-showcase', ['matchingShowcases' => [$snapshot], 'ownerReport' => true])
    @else
        <div class="pb-16"></div>
    @endif
</div>
@endsection
