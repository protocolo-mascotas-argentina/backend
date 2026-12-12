@extends('layouts.landing')

@section('title', 'No te vamos a invitar más')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    <div class="max-w-xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        <div class="rounded-xl bg-white dark:bg-gray-800 shadow p-8">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Listo, no te vamos a invitar más</h1>
            <p class="mt-3 text-gray-600 dark:text-gray-300">
                No vas a recibir más invitaciones a Redes Locales. Si algún día querés sumarte a
                {{ $network->name }} u otra red, podés hacerlo desde su página.
            </p>
        </div>
    </div>
@endsection
