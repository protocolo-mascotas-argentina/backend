@extends('layouts.dashboard')

@section('title', 'Buscar por señas - Misión Mascota')

@section('heading', 'Buscar por señas')
@section('subheading', 'Escribí las señas que describe la familia o quien lo encontró, separadas por comas. Solo para el equipo.')

@section('content')
    @include('admin._flash')

    <form action="{{ route('admin.pet-features.search') }}" method="GET" class="flex flex-col gap-4">
        <x-dashboard.panel title="Señas">
            <div class="flex flex-col gap-4">
                <x-dashboard.textarea name="q" label="Señas" rows="3" :value="$text" hint="Ej.: oreja derecha con una muesca, mancha blanca en el pecho, punta de la cola blanca" />

                <div class="grid gap-4 sm:grid-cols-3">
                    <x-dashboard.select name="species" label="Especie" :selected="$species" :options="['D' => 'Perro', 'C' => 'Gato']" />
                    <x-dashboard.input name="place" label="Cerca de" :value="request('place')" placeholder="Barrio, localidad o dirección" />
                    <x-dashboard.input name="radius_km" label="Radio (km)" type="number" min="1" max="500" :value="request('radius_km')" hint="Vacío: según lo que encuentre el mapa." />
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <x-dashboard.input name="from" label="Desde" type="date" :value="request('from')" />
                    <x-dashboard.input name="until" label="Hasta" type="date" :value="request('until')" />
                    <div class="flex flex-col gap-2">
                        <span class="text-sm font-medium">Avisos</span>
                        @foreach ($allKinds as $kind)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="kinds[]" value="{{ $kind->value }}" class="dui-checkbox dui-checkbox-sm" @checked(in_array($kind, $kinds, true))>
                                {{ $kind->label() }}
                            </label>
                        @endforeach
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="closed" value="1" class="dui-checkbox dui-checkbox-sm" @checked(request()->boolean('closed'))>
                            Incluir cerrados
                        </label>
                    </div>
                </div>

                <div>
                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Buscar</button>
                </div>
            </div>
        </x-dashboard.panel>
    </form>

    @if ($outcome !== null)
        <x-dashboard.panel title="Resultados" :subtitle="'Se compararon '.$outcome['candidates'].' casos con señas'.($place ? ' cerca de '.($place['label'] ?? request('place')) : '').'.'">
            @if ($placeMissed)
                <div class="dui-alert dui-alert-warning mb-3">
                    <span>No encontramos "{{ request('place') }}" en el mapa: la búsqueda se hizo sin filtro de zona.</span>
                </div>
            @endif
            @if ($outcome['capped'])
                <div class="dui-alert dui-alert-info mb-3">
                    <span>Se llegó al máximo de casos por búsqueda: puede haber más. Acotá con zona o fechas.</span>
                </div>
            @endif
            @include('admin.pet-features._results', ['rows' => $rows])
        </x-dashboard.panel>
    @endif
@endsection
