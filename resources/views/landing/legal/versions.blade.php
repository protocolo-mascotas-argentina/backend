@extends('layouts.landing')

@section('title', 'Versiones de '.$title.' - Misión Mascota')

@section('content')

    @include('landing.header')

    <section class="bg-gray-100 py-10 dark:bg-gray-900 sm:py-16">
        <div class="mx-auto max-w-2xl px-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100 sm:text-3xl">Versiones anteriores</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-300">{{ $intro }}</p>

            <div class="mt-8 space-y-3">
                <a href="{{ route($liveRoute) }}" class="block rounded-2xl bg-white p-5 shadow dark:bg-gray-800">
                    <span class="font-semibold text-gray-900 dark:text-gray-100">Versión vigente</span>
                    <span class="block text-sm text-gray-500 dark:text-gray-400">La que rige hoy</span>
                </a>

                @forelse ($versions as $version)
                    <a href="{{ route($versionRoute, ['version' => $version]) }}" class="block rounded-2xl bg-white p-5 shadow dark:bg-gray-800">
                        <span class="font-semibold text-gray-900 dark:text-gray-100">
                            {{ \Illuminate\Support\Carbon::parse($version)->format('d/m/Y') }}
                        </span>
                        <span class="block text-sm text-gray-500 dark:text-gray-400">Publicada ese día</span>
                    </a>
                @empty
                    <p class="rounded-2xl bg-white p-5 text-sm text-gray-600 shadow dark:bg-gray-800 dark:text-gray-300">
                        Todavía no hay versiones anteriores archivadas. Pedí la que necesites a
                        <a href="mailto:{{ config('biz.contact_email') }}" class="underline">{{ config('biz.contact_email') }}</a>.
                    </p>
                @endforelse
            </div>
        </div>
    </section>

@endsection
