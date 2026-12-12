@extends('layouts.dashboard')

@section('title', 'Señas particulares - Misión Mascota')

@section('heading', 'Señas particulares')
@section('subheading', 'Rasgos distintivos que la IA lee de las fotos públicas. Solo los ve y los busca el equipo.')

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.dashboard') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver al panel</a>
        <a href="{{ route('admin.pet-features.search') }}" class="dui-btn dui-btn-outline dui-btn-sm">Buscar por señas</a>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
        <x-dashboard.panel title="Mascotas leídas">
            <p class="text-2xl font-bold">{{ $stats['extracted'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Con señas">
            <p class="text-2xl font-bold">{{ $stats['withFeatures'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Sugeridas">
            <p class="text-2xl font-bold">{{ $stats['suggested'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Confirmadas">
            <p class="text-2xl font-bold">{{ $stats['confirmed'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Descartadas">
            <p class="text-2xl font-bold">{{ $stats['rejected'] }}</p>
        </x-dashboard.panel>
    </div>

    <form action="{{ route('admin.pet-features.settings.update') }}" method="POST" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <x-dashboard.panel title="Ajustes" subtitle="La extracción corre solo cuando alguien del equipo la pide, desde la ficha de señas o con app:extract-pet-features.">
            <div class="flex flex-col gap-4">
                <x-dashboard.checkbox
                    name="enabled"
                    label="Señas particulares activas"
                    hint="Apagado, no se extraen señas nuevas. Lo ya guardado se sigue viendo y buscando."
                    :checked="$settings->enabled"
                    submit-false />

                <x-dashboard.input name="min_confidence" label="Confianza mínima para guardar (1 a 10)" type="number" min="1" max="10" required class="w-40" :value="$settings->minConfidence" />
                <x-dashboard.input name="max_features" label="Máximo de señas por mascota" type="number" min="1" max="12" required class="w-40" :value="$settings->maxFeatures" />
                <x-dashboard.input name="max_photos" label="Máximo de fotos por extracción" type="number" min="1" max="8" required class="w-40" :value="$settings->maxPhotos" />
                <x-dashboard.input name="candidate_cap" label="Máximo de casos comparados por búsqueda" type="number" min="100" max="20000" required class="w-40" :value="$settings->candidateCap" />
            </div>
        </x-dashboard.panel>

        <div>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar</button>
        </div>
    </form>
@endsection
