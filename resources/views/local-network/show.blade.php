@extends('layouts.landing')

@section('title', 'Red Local: ' . $network->name)

@if ($network->isForming())
    @push('head')
        <meta name="robots" content="noindex, nofollow">
    @endpush
@endif

@section('content')
@include('landing.header')

<section class="bg-gray-50 py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <a href="{{ route('local-network.index') }}" class="text-sm text-gray-500 hover:underline">&larr; Todas las Redes Locales</a>

        <div class="mt-3 flex items-center gap-3">
            <h1 class="text-3xl sm:text-4xl font-extrabold text-green-700">{{ $network->name }}</h1>
            <span class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                {{ $network->status->label() }}
            </span>
        </div>
        @if ($network->area_label)
            <p class="mt-2 text-gray-600">📍 Zona de colaboración: <strong>{{ $network->area_label }}</strong> · radio {{ $network->radius_km }} km</p>
        @endif

        @if (session('success'))
            <div class="mt-6 rounded-lg bg-green-100 dark:bg-green-900/40 px-4 py-3 text-green-800 dark:text-green-100">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-6 rounded-lg bg-red-100 dark:bg-red-900/40 px-4 py-3 text-red-800 dark:text-red-100">{{ session('error') }}</div>
        @endif

        @if ($membership)
            @include('local-network._member-panel')
        @else
            <div class="mt-6 rounded-2xl bg-green-600 p-6 text-white shadow">
                <h2 class="text-xl font-bold">¿Sos de {{ $network->area_label ?? 'la zona' }}?</h2>
                <p class="mt-1 text-green-50">Sumate y ayudá con misiones chicas, cuando puedas.</p>
                <a href="{{ $network->joinUrl() }}" class="mt-4 inline-block rounded-lg bg-white px-5 py-2.5 font-semibold text-green-700 hover:bg-green-50">Quiero sumarme</a>
            </div>
        @endif

        @if ($network->description)
            <div class="mt-6 bg-white rounded-2xl shadow p-6">
                <h2 class="text-lg font-bold text-gray-900">Propósito de esta red</h2>
                <p class="mt-2 text-gray-700">{{ $network->description }}</p>
            </div>
        @endif

        <div class="mt-6 bg-white rounded-2xl shadow p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Zona aproximada</h2>
            @include('local-network._map', [
                'lat' => $network->center_lat,
                'lng' => $network->center_lng,
                'radiusKm' => $network->radius_km,
                'apiKey' => $mapApiKey,
            ])
            <p class="mt-3 text-xs text-gray-500">
                El área es aproximada e indica dónde la red está dispuesta a colaborar. No representa el domicilio de ninguna persona.
            </p>
        </div>

        <div class="mt-6 bg-white rounded-2xl shadow p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Casos de la red</h2>
            @if ($cases->isEmpty())
                <p class="text-sm text-gray-500">Esta red todavía no tiene casos públicos asociados.</p>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($cases as $case)
                        <a href="{{ $case['url'] }}"
                            class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 hover:border-green-400 hover:bg-green-50 transition-colors">
                            <span class="text-gray-800 font-medium">
                                {{ $case['name'] ?? 'Mascota' }}
                                <span class="block text-xs text-gray-500">MMN {{ $case['mmn'] }}</span>
                            </span>
                            <span class="text-xs font-semibold uppercase tracking-wide
                                {{ $case['type'] === 'lost' ? 'text-red-600' : ($case['type'] === 'found' ? 'text-blue-600' : 'text-amber-600') }}">
                                {{ ['lost' => 'Perdido', 'found' => 'Encontrado', 'seen' => 'Avistado'][$case['type']] ?? '' }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <x-local-network.about class="mt-6" title="Cómo funcionan las Redes Locales" />

        <x-local-network.join-interest class="mt-6" />
    </div>
</section>
@endsection
