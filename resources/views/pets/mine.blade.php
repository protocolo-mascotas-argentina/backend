@extends('layouts.dashboard')

@section('title', 'Mis mascotas - Misión Mascota')
@section('containerWidth', 'max-w-5xl')

@section('content')
    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-bold">Mis mascotas</h1>
        <p class="text-base-content/70">
            Cada mascota con su IDM: vigencia, quién puede ver la ficha, la credencial para descargar
            y el aviso de extravío listo por si alguna vez hace falta.
        </p>
    </div>

    @if (session('success'))
        <div class="dui-alert dui-alert-success">
            <x-dashboard.icon name="check" class="h-5 w-5" />
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($credentials->isNotEmpty())
        <div class="grid gap-4 sm:grid-cols-3">
            <x-dashboard.stat label="Mascotas documentadas" :value="$credentials->count()" icon="paw" tone="primary" />
            <x-dashboard.stat label="Con IDM vigente" :value="$validCount" icon="check" tone="success" />
            <x-dashboard.stat
                label="Necesitan renovación"
                :value="$attentionCount"
                icon="clock"
                :tone="$attentionCount > 0 ? 'warning' : 'info'" />
        </div>
    @endif

    <div class="flex flex-col gap-4">
        @forelse ($credentials as $credential)
            <x-credential.pet-card :credential="$credential" />
        @empty
            <x-dashboard.panel>
                <x-dashboard.empty
                    icon="paw"
                    title="Todavía no tenés mascotas documentadas"
                    description="El IDM es la identificación de tu mascota: ficha con QR para que quien la encuentre te avise, credencial en PDF y aviso de extravío listo para publicar.">
                    <a href="{{ route('credential.landing') }}" class="dui-btn dui-btn-primary dui-btn-sm">
                        Conocer el IDM
                    </a>
                </x-dashboard.empty>
            </x-dashboard.panel>
        @endforelse
    </div>

    @if ($credentials->isNotEmpty())
        <x-dashboard.action-tile
            href="{{ route('credential.landing') }}"
            icon="sparkles"
            tone="secondary"
            title="Documentar otra mascota"
            description="Si ya tenés una con IDM, la siguiente lleva descuento." />
    @endif
@endsection
