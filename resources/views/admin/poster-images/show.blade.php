@extends('layouts.dashboard')

@section('title', 'Cartel #'.$poster->id.' - Misión Mascota')

@section('heading', 'Cartel #'.$poster->id)
@section('subheading', $poster->template->label().' · creado el '.$poster->created_at->format('d/m/Y H:i'))

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.poster-images.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver a carteles generados
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-dashboard.panel title="Datos del caso">
            <dl class="flex flex-col gap-2 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-base-content/50">Tipo</dt>
                    <dd>{{ $poster->template->label() }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-base-content/50">Lote (submission)</dt>
                    <dd class="font-mono text-xs">{{ $poster->submission_uuid ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-base-content/50">Caso</dt>
                    <dd class="font-mono text-xs">{{ $poster->case_key ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-base-content/50">Nombre</dt>
                    <dd>{{ $poster->payload['name'] ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-base-content/50">Zona</dt>
                    <dd>{{ $poster->payload['zone'] ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-base-content/50">Provincia</dt>
                    <dd>{{ $poster->payload['province'] ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-base-content/50">Fecha</dt>
                    <dd>{{ $poster->payload['date'] ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-base-content/50">Teléfono</dt>
                    <dd>{{ $poster->payload['phone'] ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-base-content/50">Recompensa</dt>
                    <dd>{{ $poster->payload['reward'] ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-base-content/50">Usuario</dt>
                    <dd>{{ $poster->user?->email ?? 'Invitado' }}</dd>
                </div>
            </dl>
        </x-dashboard.panel>

        <x-dashboard.panel title="Descripción">
            <p class="whitespace-pre-wrap text-sm">{{ $poster->payload['description'] ?? 'Sin descripción.' }}</p>
        </x-dashboard.panel>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @if ($originalUrl)
            <x-dashboard.panel title="Foto original">
                <img src="{{ $originalUrl }}" alt="Foto original" loading="lazy" class="w-full rounded-lg border border-base-300">
                <a href="{{ $originalUrl }}" target="_blank" rel="noopener" class="mt-3 inline-block text-sm text-primary hover:underline">
                    Abrir original
                </a>
            </x-dashboard.panel>
        @endif

        <x-dashboard.panel title="Formato cuadrado">
            <img src="{{ $poster->squareUrl() }}" alt="Cartel cuadrado" loading="lazy" class="w-full rounded-lg border border-base-300">
            <a href="{{ $poster->squareUrl() }}" target="_blank" rel="noopener" class="mt-3 inline-block text-sm text-primary hover:underline">
                Abrir imagen
            </a>
        </x-dashboard.panel>

        <x-dashboard.panel title="Formato vertical">
            <img src="{{ $poster->verticalUrl() }}" alt="Cartel vertical" loading="lazy" class="w-full rounded-lg border border-base-300">
            <a href="{{ $poster->verticalUrl() }}" target="_blank" rel="noopener" class="mt-3 inline-block text-sm text-primary hover:underline">
                Abrir imagen
            </a>
        </x-dashboard.panel>
    </div>
@endsection
