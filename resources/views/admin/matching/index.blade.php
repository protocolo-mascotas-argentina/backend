@extends('layouts.dashboard')

@section('title', 'Umbrales de comparación - Misión Mascota')

@section('heading', 'Umbrales de comparación')
@section('subheading', 'Ajustá de a poco para bajar los falsos positivos sin perder coincidencias reales')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.dashboard') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver al panel</a>
    </div>

    <div class="dui-alert dui-alert-info">
        <span>Los cambios se aplican a las comparaciones que se procesen a partir de ahora.</span>
    </div>

    <form action="{{ route('admin.matching.update') }}" method="POST" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <x-dashboard.panel title="Umbral de comparación (creación)"
                           subtitle="Puntaje mínimo para que se cree una comparación entre perdido y encontrado">
            <div class="flex flex-col gap-4">
                <x-dashboard.input
                    name="comparison_threshold"
                    label="Puntaje"
                    type="number"
                    min="0"
                    max="10000"
                    required
                    class="w-40"
                    :value="$settings->comparisonThreshold" />

                <p class="text-sm text-base-content/60">
                    <strong>Subilo</strong> para crear menos comparaciones (menos falsos positivos, más riesgo de perder
                    coincidencias reales). <strong>Bajalo</strong> para lo contrario.
                </p>

                <div class="grid grid-cols-2 gap-2 text-center sm:grid-cols-4">
                    <div class="rounded-lg bg-base-200 p-3">
                        <p class="text-lg font-semibold">{{ $scoreDistribution['below'] }}</p>
                        <p class="text-xs text-base-content/60">muy por debajo</p>
                    </div>
                    <div class="rounded-lg bg-warning/10 p-3">
                        <p class="text-lg font-semibold">{{ $scoreDistribution['near_below'] }}</p>
                        <p class="text-xs text-base-content/60">justo debajo</p>
                    </div>
                    <div class="rounded-lg bg-success/10 p-3">
                        <p class="text-lg font-semibold">{{ $scoreDistribution['near_above'] }}</p>
                        <p class="text-xs text-base-content/60">justo encima</p>
                    </div>
                    <div class="rounded-lg bg-base-200 p-3">
                        <p class="text-lg font-semibold">{{ $scoreDistribution['above'] }}</p>
                        <p class="text-xs text-base-content/60">muy por encima</p>
                    </div>
                </div>

                <p class="text-xs text-base-content/40">
                    Comparaciones existentes agrupadas ±30 puntos alrededor del umbral actual.
                </p>
            </div>
        </x-dashboard.panel>

        <x-dashboard.panel title="Umbral de coincidencia (visualización)"
                           subtitle="Porcentaje mínimo para mostrar una comparación como coincidencia a los usuarios">
            <div class="flex flex-col gap-4">
                <x-dashboard.input
                    name="match_threshold"
                    label="Porcentaje"
                    type="number"
                    min="0"
                    max="100"
                    required
                    class="w-40"
                    :value="$settings->matchThreshold" />

                <p class="text-sm text-base-content/60">
                    <strong>Bajalo</strong> para mostrar más coincidencias (detectás más reales, pero también más falsos
                    positivos). <strong>Subilo</strong> para lo contrario.
                </p>

                <div class="grid grid-cols-2 gap-2 text-center sm:grid-cols-4">
                    <div class="rounded-lg bg-base-200 p-3">
                        <p class="text-lg font-semibold">{{ $matchDistribution['below'] }}</p>
                        <p class="text-xs text-base-content/60">muy por debajo</p>
                    </div>
                    <div class="rounded-lg bg-warning/10 p-3">
                        <p class="text-lg font-semibold">{{ $matchDistribution['near_below'] }}</p>
                        <p class="text-xs text-base-content/60">justo debajo</p>
                    </div>
                    <div class="rounded-lg bg-success/10 p-3">
                        <p class="text-lg font-semibold">{{ $matchDistribution['near_above'] }}</p>
                        <p class="text-xs text-base-content/60">justo encima</p>
                    </div>
                    <div class="rounded-lg bg-base-200 p-3">
                        <p class="text-lg font-semibold">{{ $matchDistribution['above'] }}</p>
                        <p class="text-xs text-base-content/60">muy por encima</p>
                    </div>
                </div>

                <p class="text-xs text-base-content/40">
                    Comparaciones existentes agrupadas ±10 puntos alrededor del umbral actual.
                </p>
            </div>
        </x-dashboard.panel>

        <x-dashboard.panel title="Alertas de avistajes y escalado por fotos"
                           subtitle="Cuándo un avistaje es urgente y cuánto pueden empujar las fotos una coincidencia">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-dashboard.input
                    name="urgent_sighting_hours"
                    label="Horas que un avistaje es urgente"
                    type="number"
                    min="1"
                    max="720"
                    required
                    :value="$settings->urgentSightingHours" />

                <x-dashboard.input
                    name="photo_escalation_score"
                    label="Parecido de fotos para escalar (0 a 1)"
                    type="number"
                    step="0.01"
                    min="0.5"
                    max="1"
                    required
                    :value="$settings->photoEscalationScore" />

                <x-dashboard.input
                    name="sighting_photo_daily_cap"
                    label="Tope diario de fotos: avistajes"
                    type="number"
                    min="0"
                    max="5000"
                    required
                    :value="$settings->sightingPhotoDailyCap" />

                <x-dashboard.input
                    name="comparison_photo_daily_cap"
                    label="Tope diario de fotos: comparaciones"
                    type="number"
                    min="0"
                    max="5000"
                    required
                    :value="$settings->comparisonPhotoDailyCap" />
            </div>

            <p class="mt-3 text-sm text-base-content/60">
                Un par con coincidencia de al menos el 80% del umbral alerta igual si sus fotos superan el parecido
                indicado. Las fotos solo suman: nunca frenan una alerta. Al llegar al tope diario, el motor sigue solo
                con los datos y avisa una vez por Telegram.
            </p>
        </x-dashboard.panel>

        <x-dashboard.panel title="Repaso caso por caso"
                           subtitle="Qué descartes vuelven a mostrarse completos porque las fotos se parecen">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-dashboard.input
                    name="rescue_species_score"
                    label="Parecido para una segunda mirada: otra especie (0 a 1)"
                    type="number"
                    step="0.01"
                    min="0.5"
                    max="1"
                    required
                    :value="$settings->rescueSpeciesScore" />

                <x-dashboard.input
                    name="rescue_strict_score"
                    label="Parecido para una segunda mirada: sexo, fechas, distancia, sin ubicación o cerrados (0 a 1)"
                    type="number"
                    step="0.01"
                    min="0.5"
                    max="1"
                    required
                    :value="$settings->rescueStrictScore" />
            </div>

            <x-dashboard.checkbox
                class="mt-4"
                name="case_review_for_owners"
                label="Abrir el repaso a las familias"
                hint="Mientras esté apagado, solo moderación puede verlo."
                :checked="$settings->caseReviewForOwners"
                submit-false />
        </x-dashboard.panel>

        <div>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar umbrales</button>
        </div>
    </form>
@endsection
