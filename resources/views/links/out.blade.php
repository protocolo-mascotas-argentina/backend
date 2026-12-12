@extends('layouts.landing')

@section('title', 'Estás saliendo de Misión Mascota')

@push('head')
<meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
<div class="mx-auto flex max-w-xl flex-col gap-4 px-4 py-10">

    <div class="dui-card border border-base-300 bg-base-100 p-6">
        <h1 class="text-xl font-bold text-base-content">Estás saliendo de Misión Mascota</h1>

        <p class="mt-2 text-sm text-base-content/70">
            Este enlace lo publicó
            {{ $link->source?->label() ?? 'el aviso' }}@if($pet) en la ficha de {{ $pet->name }}@endif.
            No administramos el sitio de destino ni respondemos por su contenido.
        </p>

        <div class="mt-5 rounded-lg border border-base-300 bg-base-200 p-4">
            <p class="text-xs uppercase tracking-wide text-base-content/50">Vas a ir a</p>
            <div class="mt-1 flex items-center gap-3">
                <x-link.icon :platform="$link->platform" class="h-7 w-7 shrink-0 text-base-content/70" />
                <p class="text-lg font-semibold break-all text-base-content">{{ $destination }}</p>
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $link->platformLabel() }}</span>
                <span class="dui-badge {{ $link->status->badgeClass() }} dui-badge-sm">{{ $link->status->label() }}</span>
            </div>
            <p class="mt-3 text-xs break-all text-base-content/60">{{ $link->url }}</p>
        </div>

        @unless($isPublished)
            <div class="mt-4 rounded-lg border border-warning/40 bg-warning/10 p-3 text-sm text-base-content">
                Este enlace todavía no fue verificado por el equipo. Solo vos podés verlo: no aparece en la ficha pública.
            </div>
        @endunless

        <div class="mt-6 flex flex-col gap-2 sm:flex-row">
            <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer nofollow ugc"
               class="dui-btn dui-btn-primary flex-1">
                Continuar a {{ $destination }}
            </a>
            @if($pet)
                <a href="{{ route('pet.profile', $pet) }}#enlaces" class="dui-btn dui-btn-ghost flex-1">
                    Volver a la ficha
                </a>
            @else
                <a href="{{ url('/') }}" class="dui-btn dui-btn-ghost flex-1">Volver al inicio</a>
            @endif
        </div>

        <p class="mt-4 text-xs text-base-content/50">
            Nunca te vamos a pedir contraseñas ni datos de tarjeta fuera de Misión Mascota.
            Si el sitio de destino te los pide, cerrá la pestaña y avisanos.
        </p>
    </div>

</div>
@endsection
