@extends('layouts.landing')

@section('title', 'Extensión conectada - Misión Mascota')

@push('head')
    <meta name="robots" content="noindex">
    <meta name="misionmascota-extension-token" content="{{ $token }}">
@endpush

@section('content')

@include('landing.header')

<main class="min-h-screen bg-white px-4 py-10 dark:bg-gray-900">
    <div class="mx-auto max-w-xl text-center">
        <h1 class="text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">¡Listo!</h1>
        <p class="mt-3 text-base text-gray-600 dark:text-gray-300" data-extension-connected>
            Si tenés la extensión instalada, ya quedó conectada y esta pestaña se va a cerrar sola.
            Hacé clic derecho sobre la foto de una mascota y elegí <strong>Buscar en Misión Mascota</strong>.
        </p>
        <p class="mt-6 text-sm text-gray-500 dark:text-gray-400">
            Si la pestaña no se cierra, instalá la extensión y volvé a conectarla desde su botón.
            <a href="{{ route('extension.connect') }}" class="font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Ver navegadores conectados</a>
        </p>
    </div>
</main>

@endsection
