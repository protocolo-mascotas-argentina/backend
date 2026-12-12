@extends('layouts.landing')

@section('title', 'Suscripción confirmada')

@section('content')
@include('landing.header')

<section class="bg-gray-50 py-16">
    <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
        <div class="rounded-2xl bg-white p-8 shadow-lg text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-green-100">
                <svg class="h-7 w-7 text-green-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>

            <h1 class="mt-6 text-2xl font-bold text-gray-900">¡Listo! Confirmaste tu suscripción</h1>

            <p class="mt-3 text-gray-600">
                Vas a recibir el boletín <strong>{{ $subscription->audience->label() }}</strong> en
                <strong>{{ $subscription->email }}</strong>.
            </p>

            <p class="mt-2 text-sm text-gray-500">
                {{ $subscription->audience->description() }}
            </p>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-center">
                <a href="{{ route('user.profile.edit') }}#boletines"
                   class="rounded-lg bg-green-600 px-5 py-2.5 font-medium text-white shadow hover:bg-green-700">
                    Gestionar mis boletines
                </a>
                <a href="{{ url('/') }}"
                   class="rounded-lg border border-gray-300 px-5 py-2.5 font-medium text-gray-700 hover:bg-gray-50">
                    Ir al inicio
                </a>
            </div>

            <p class="mt-6 text-xs text-gray-500">
                Podés darte de baja cuando quieras desde tu perfil o con el enlace al pie de cada correo.
            </p>
        </div>
    </div>
</section>
@endsection
