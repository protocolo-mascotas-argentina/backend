@extends('layouts.landing')

@section('title', 'Renovar IDM ' . $credential->reference())

@section('content')

@include('landing.header')

<div class="bg-gray-50 dark:bg-gray-900">
    <div class="mx-auto max-w-2xl px-4 py-10">

        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Renovar el IDM de {{ $credential->pet_name }}</h1>
        <p class="mt-2 text-gray-600 dark:text-gray-300">
            @if($credential->isInGrace())
                Está vencido y dentro del período de gracia: la nueva vigencia continúa desde
                {{ $startsAt->format('d/m/Y') }}.
            @else
                La nueva vigencia empieza el {{ $startsAt->format('d/m/Y') }}.
            @endif
            Queda vigente hasta el {{ $endsAt->format('d/m/Y') }}. Renovar no tiene costo.
        </p>

        @include('_validation-errors')

        <form method="post" action="{{ route('credential.renew.store', ['petCredential' => $credential->token]) }}" class="mt-8">
            @csrf

            <button type="submit" class="dui-btn dui-btn-primary w-full">Renovar por un año</button>
        </form>
    </div>
</div>
@endsection
