@extends('layouts.landing')

@section('title', 'Código para vincular - Misión Mascota')

@section('content')

@include('landing.header')

<main class="min-h-screen bg-white px-4 py-10 dark:bg-gray-900">
    <div class="mx-auto max-w-xl text-center">
        <h1 class="text-2xl font-extrabold tracking-tight text-gray-900 dark:text-white">Tu código para vincular</h1>
        <p class="mt-3 text-base text-gray-600 dark:text-gray-300">
            Escribilo en la app: Ajustes → Tu cuenta de misionmascota.org → Vincular. Sirve una sola vez, durante {{ $minutes }} minutos. No se lo pases a nadie.
        </p>

        <p class="mt-8 select-all rounded-xl border-2 border-dashed border-indigo-300 bg-indigo-50 px-4 py-6 font-mono text-4xl font-bold tracking-[0.3em] text-indigo-900 dark:border-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-100"
           data-staff-code>{{ substr($code, 0, 4) }} {{ substr($code, 4) }}</p>

        <a href="{{ route('app-link.show') }}" class="mt-8 inline-block text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">← Volver a App del teléfono</a>
    </div>
</main>

@endsection
