@extends('layouts.landing')

@section('title', 'Armá una Red Local para ' . ($pet->name ?? 'tu caso'))

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
@include('landing.header')

<section class="bg-gray-50 dark:bg-gray-900 py-10">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <a href="{{ route('pet.profile', $pet) }}" class="text-sm text-gray-500 dark:text-gray-400 hover:underline">&larr; Volver al aviso de {{ $pet->name ?? 'tu mascota' }}</a>

        <h1 class="mt-3 text-3xl font-extrabold text-green-700 dark:text-green-400">
            Armá una red de vecinos para {{ $pet->name ?? 'tu caso' }}
        </h1>
        <p class="mt-2 text-gray-600 dark:text-gray-300">
            Es gratis. Invitamos a vecinos de tu zona que ya ayudaron antes y les damos tareas chicas y concretas para tu caso.
        </p>

        @if (session('error'))
            <div class="mt-6 rounded-lg bg-red-100 dark:bg-red-900/40 px-4 py-3 text-red-800 dark:text-red-200">{{ session('error') }}</div>
        @endif

        @if ($error)
            <div class="mt-6 rounded-lg bg-amber-100 dark:bg-amber-900/40 px-4 py-3 text-amber-900 dark:text-amber-100">{{ $error }}</div>
        @else
            <div class="mt-6 rounded-2xl bg-white dark:bg-gray-800 shadow p-6">
                @if ($seed->coveringNetwork)
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">Ya hay una red en tu zona: {{ $seed->coveringNetwork->name }}</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                        @if ($membership)
                            Ya formás parte. Vamos a sumar tu caso a la red para que sus integrantes reciban misiones para {{ $pet->name ?? 'tu mascota' }}.
                        @else
                            En lugar de armar otra, sumamos tu caso a esa red y te sumamos a vos.
                        @endif
                    </p>
                @else
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $seed->name }}</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                        Zona: <strong>{{ $seed->areaLabel }}</strong> · radio de {{ $seed->radiusKm }} km alrededor de donde
                        {{ $seed->isLost() ? 'se perdió' : 'fue encontrada' }}.
                        El equipo de Misión Mascota revisa cada red nueva, pero las misiones de tu caso empiezan ya.
                    </p>
                @endif

                <form method="POST" action="{{ route('pet.local-network.store', $pet) }}" class="mt-6">
                    @csrf

                    @if ($helpers->isEmpty() && $beneficiaries->isEmpty())
                        <p class="rounded-lg bg-gray-50 dark:bg-gray-900/40 p-4 text-sm text-gray-600 dark:text-gray-300">
                            Todavía no conocemos vecinos para invitar en esta zona. Igual podés armar la red y compartir tu link por WhatsApp:
                            cada persona que se sume con tu link queda en la red.
                        </p>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="rounded-lg bg-green-50 dark:bg-green-900/20 p-4">
                                <p class="text-3xl font-extrabold text-green-700 dark:text-green-400">{{ $helpers->count() }}</p>
                                <p class="text-sm text-gray-700 dark:text-gray-200">vecinos que ya ayudaron en la zona</p>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $helpers->where('reunited', true)->count() }} reencontraron a su mascota ·
                                    {{ $helpers->where('sightings', '>', 0)->count() }} reportaron avistamientos
                                </p>
                            </div>
                            <div class="rounded-lg bg-blue-50 dark:bg-blue-900/20 p-4">
                                <p class="text-3xl font-extrabold text-blue-700 dark:text-blue-400">{{ $beneficiaries->count() }}</p>
                                <p class="text-sm text-gray-700 dark:text-gray-200">familias que también están buscando cerca</p>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Juntos se ayudan entre todos.</p>
                            </div>
                        </div>

                        <details class="mt-4 rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                            <summary class="cursor-pointer text-sm font-medium text-gray-800 dark:text-gray-100">Ver a quiénes vamos a invitar</summary>
                            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                Por privacidad solo ves nombre y barrio. La invitación la mandamos nosotros por email, y cada persona decide si se suma.
                            </p>
                            <div class="mt-3 space-y-1 max-h-72 overflow-y-auto">
                                @foreach ($helpers->concat($beneficiaries) as $person)
                                    <label class="flex items-center gap-3 rounded-md p-2 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                        <input type="checkbox" name="user_ids[]" value="{{ $person['user_id'] }}" checked class="rounded border-gray-300 dark:border-gray-600">
                                        <span class="text-sm text-gray-800 dark:text-gray-100">
                                            {{ $person['first_name'] }}
                                            <span class="text-gray-500 dark:text-gray-400">· {{ $person['area'] ?? 'tu zona' }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </details>
                    @endif

                    <button type="submit" class="mt-6 w-full sm:w-auto px-6 py-3 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg">
                        @if ($helpers->isEmpty() && $beneficiaries->isEmpty())
                            {{ $seed->coveringNetwork ? 'Sumar mi caso a la red' : 'Armar la red' }}
                        @else
                            {{ $seed->coveringNetwork ? 'Sumar mi caso e invitar a todos' : 'Armar la red e invitar a todos' }}
                        @endif
                    </button>
                </form>
            </div>
        @endif

        <x-local-network.about class="mt-6" title="Cómo funciona una Red Local" />
    </div>
</section>
@endsection
