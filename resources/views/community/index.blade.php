@extends('layouts.landing')

@section('title', 'Comunidad')

@section('content')

@include('landing.header')

<div class="mx-auto max-w-6xl px-4 py-10 sm:py-14">

    {{-- Encabezado --}}
    <div class="mx-auto max-w-3xl text-center">
        <div class="dui-badge dui-badge-primary dui-badge-outline gap-2">
            <img src="https://twemoji.maxcdn.com/v/latest/svg/1f1e6-1f1f7.svg" alt="Bandera de Argentina" class="h-4 w-4">
            Argentina
        </div>

        <h1 class="mt-4 text-3xl font-bold sm:text-4xl">Miembros de la comunidad</h1>

        <p class="mt-4 text-base text-base-content/70">
            En Misión Mascota creemos en las personas con corazón. Nuestra comunidad está formada por quienes eligen
            comprometerse, tender una mano y estar presentes cuando más se los necesita. Acá podés conocer a quienes
            están detrás de las publicaciones, los reencuentros y las historias que inspiran. Juntos somos más fuertes,
            y gracias a este espacio solidario seguimos construyendo confianza, cuidado y conexión entre personas reales.
        </p>

        <div class="dui-stats mt-6 border border-base-300 bg-base-100 shadow-sm">
            <div class="dui-stat place-items-center">
                <div class="dui-stat-title">Miembros</div>
                <div class="dui-stat-value text-primary">{{ number_format($totalMembers, 0, ',', '.') }}</div>
                <div class="dui-stat-desc">Personas que ya son parte</div>
            </div>
        </div>
    </div>

    @guest
        <div class="dui-alert dui-alert-info mt-8 border border-info/30 bg-info/10 text-base-content">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-6 w-6 shrink-0">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <span>
                Para cuidar la privacidad de nuestros miembros, los datos de cada perfil solo se muestran a personas
                registradas.
            </span>
            <a href="{{ route('login') }}" class="dui-btn dui-btn-sm dui-btn-primary">Ingresar</a>
        </div>
    @endguest

    {{-- Grilla de miembros --}}
    @if ($users->isEmpty())
        <p class="mt-10 text-center text-base-content/60">Aún no hay usuarios registrados.</p>
    @else
        <div class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($users as $user)
                <x-community.member-card :member="$user" :show-details="$showDetails" />
            @endforeach
        </div>

        @if ($users->hasPages())
            <div class="mt-10">
                {{ $users->links() }}
            </div>
        @endif
    @endif

    {{-- Llamado a la acción --}}
    @guest
        <div class="dui-card mt-12 border border-base-300 bg-base-100 shadow-sm">
            <div class="dui-card-body items-center gap-4 text-center">
                <h2 class="dui-card-title text-2xl">¿Querés ser parte?</h2>
                <p class="max-w-xl text-base-content/70">
                    Sumate a la red solidaria que ayuda a reunir mascotas perdidas con sus familias.
                </p>
                <a href="{{ url('/register') }}" class="dui-btn dui-btn-primary dui-btn-lg uppercase">Quiero ser parte</a>
            </div>
        </div>
    @endguest
</div>

@endsection
