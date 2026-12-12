@extends('layouts.landing')

@section('title', 'Baja de boletín')

@section('content')
@include('landing.header')

<section class="bg-gray-50 py-16">
    <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
        <div class="rounded-2xl bg-white p-8 shadow-lg text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-gray-100">
                <svg class="h-7 w-7 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </div>

            <h1 class="mt-6 text-2xl font-bold text-gray-900">Te diste de baja</h1>

            @if ($all)
                <p class="mt-3 text-gray-600">
                    No vamos a enviarte más boletines a <strong>{{ $subscription->email }}</strong>.
                </p>
            @else
                <p class="mt-3 text-gray-600">
                    Dejaste de recibir el boletín <strong>{{ $subscription->audience->label() }}</strong> en
                    <strong>{{ $subscription->email }}</strong>.
                </p>
                <p class="mt-4 text-sm text-gray-500">
                    ¿Preferís no recibir ningún boletín?
                    <a href="{{ $subscription->unsubscribeAllUrl() }}" class="text-blue-600 underline">Darme de baja de todos</a>.
                </p>
            @endif

            <p class="mt-4 text-sm text-gray-500">
                Esto no afecta los avisos sobre tus publicaciones ni el funcionamiento de tu cuenta.
            </p>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-center">
                @if ($isCurrentUser)
                    <a href="{{ route('user.profile.edit') }}#boletines"
                       class="rounded-lg bg-blue-600 px-5 py-2.5 font-medium text-white shadow hover:bg-blue-700">
                        Gestionar mis boletines
                    </a>
                @endif
                <a href="{{ url('/') }}"
                   class="rounded-lg border border-gray-300 px-5 py-2.5 font-medium text-gray-700 hover:bg-gray-50">
                    Ir al inicio
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
