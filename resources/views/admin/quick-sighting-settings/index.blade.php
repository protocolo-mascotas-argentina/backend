@extends('layouts.dashboard')

@section('title', 'Seguimiento de avistajes - Misión Mascota')

@section('heading', 'Seguimiento de avistajes')
@section('subheading', 'La página que ve quien reporta un avistaje rápido mientras buscamos a la familia')

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.dashboard') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver al panel</a>
        <a href="{{ route('admin.quick-sightings.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Avistamientos rápidos</a>
    </div>

    <x-quick-sighting.funnel :funnel="$funnel" />

    <form action="{{ route('admin.quick-sighting-settings.update') }}" method="POST" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <x-dashboard.panel title="Ajustes" subtitle="Encendido, todos los enlaces de seguimiento (también los viejos) muestran la página nueva.">
            <div class="flex flex-col gap-4">
                <x-dashboard.checkbox
                    name="live_followup_v2"
                    label="Seguimiento nuevo encendido"
                    hint="Pasos claros, aviso antes de enviar, comparación marcada como terminada y demoras avisadas al equipo."
                    :checked="$settings->liveFollowupV2"
                    submit-false />

                <x-dashboard.input name="delay_minutes" label="Minutos sin procesar antes de avisar la demora" type="number" min="1" max="60" required class="w-40" :value="$settings->delayMinutes" />
            </div>
        </x-dashboard.panel>

        <div>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar</button>
        </div>
    </form>
@endsection
