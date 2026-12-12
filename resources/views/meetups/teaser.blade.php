@extends('layouts.landing')

@section('title', $meetup->title.' - Charlas - Misión Mascota')

@section('content')

@include('landing.header')

<section class="bg-white py-10 dark:bg-gray-900 sm:py-14">
    <div class="mx-auto flex max-w-3xl flex-col gap-6 px-4 sm:px-6">
        @include('meetups._cancelled-banner')
        @include('meetups._header')

        @unless ($meetup->isCancelled() || $meetup->hasEnded())
            <div class="flex flex-col items-center gap-3 rounded-2xl border border-teal-200 bg-teal-50 p-6 text-center dark:border-teal-800 dark:bg-teal-900/20">
                <p class="text-gray-800 dark:text-gray-200">Ingresá para ver los detalles y anotarte.</p>
                <div class="flex flex-wrap justify-center gap-2">
                    <a href="{{ route('meetups.login', $meetup) }}" class="dui-btn dui-btn-primary">Ingresar</a>
                    <a href="{{ route('meetups.signup', $meetup) }}" class="dui-btn dui-btn-ghost">Crear cuenta</a>
                </div>
            </div>
        @endunless
    </div>
</section>

@endsection
