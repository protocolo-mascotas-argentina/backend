@extends('layouts.landing')

@section('title', 'Avistamiento archivado')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    @include('landing.header')

    <div class="mx-auto flex max-w-xl flex-col items-center gap-4 rounded-lg bg-white p-8 text-center shadow dark:bg-gray-800">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">Este avistamiento fue archivado</h1>

        <p class="text-gray-600 dark:text-gray-300">
            {{ $tombstone->reference() ? 'El caso '.$tombstone->reference() : 'Este caso' }}{{ $details ? " ({$details})" : '' }}
            ya no está publicado: pasaron varios meses sin novedades y el animal seguramente ya no está en esa zona.
        </p>

        <p class="text-sm text-gray-500 dark:text-gray-400">Si buscás a tu mascota, mirá los avistamientos recientes.</p>

        <a href="{{ route('listing.seen.index') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Ver avistamientos recientes</a>
    </div>
@endsection
