@extends('layouts.dashboard')

@section('title', 'Vincular avistamiento - Misión Mascota')

@section('heading', 'Vincular avistamiento rápido')
@section('subheading', 'Asociá el reporte con la publicación de la mascota perdida que corresponda')

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.quick-sightings.show', $formSubmission) }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver al avistamiento
        </a>
        <code class="rounded bg-base-200 px-2 py-1 text-xs text-base-content/60">{{ $formSubmission->event_id }}</code>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-dashboard.panel title="Avistamiento rápido" subtitle="Lo que reportó quien vio a la mascota" class="lg:col-span-1">
            <dl class="flex flex-col gap-3 text-sm">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Especie</dt>
                    <dd>{{ $summary['species'] }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Sexo</dt>
                    <dd>{{ $summary['gender'] }}</dd>
                </div>

                @if ($summary['seenAt'])
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Visto el</dt>
                        <dd>{{ $summary['seenAt'] }}</dd>
                    </div>
                @endif

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Descripción</dt>
                    <dd class="whitespace-pre-wrap text-xs text-base-content/80">{{ $summary['description'] }}</dd>
                </div>
            </dl>

            <div class="mt-4 border-t border-base-300 pt-4">
                <a href="{{ route('admin.quick-sightings.show', $formSubmission) }}" class="text-sm text-primary hover:underline">
                    Ver detalles completos →
                </a>
            </div>
        </x-dashboard.panel>

        <x-dashboard.panel title="Vincular con mascota perdida" subtitle="La especie y el sexo se validan automáticamente" class="lg:col-span-2">
            <form method="POST" action="{{ route('admin.quick-sightings.link.store', $formSubmission) }}" class="flex flex-col gap-4">
                @csrf

                <label class="dui-form-control w-full max-w-sm">
                    <span class="dui-label-text mb-1 block text-sm font-medium">ID de la mascota (Pet ID)</span>
                    <input type="number"
                           name="pet_id"
                           id="pet_id"
                           value="{{ old('pet_id') }}"
                           placeholder="Ej: 1234"
                           required
                           @class([
                               'dui-input dui-input-bordered dui-input-sm w-full',
                               'dui-input-error' => $errors->has('pet_id'),
                           ])>
                </label>

                <p class="text-sm text-base-content/60">
                    Ingresá el ID de la mascota (Pet ID) asociada a la publicación de perdido que querés vincular con
                    este avistamiento.
                </p>

                <div class="flex items-center justify-between gap-2 border-t border-base-300 pt-4">
                    <a href="{{ route('admin.quick-sightings.show', $formSubmission) }}" class="dui-btn dui-btn-ghost dui-btn-sm">
                        Cancelar
                    </a>

                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">
                        🔗 Vincular avistamiento
                    </button>
                </div>
            </form>
        </x-dashboard.panel>
    </div>
@endsection
