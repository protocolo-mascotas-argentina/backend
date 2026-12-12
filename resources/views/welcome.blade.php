@extends('layouts.landing')

@section('title', 'Mascotas Buscadas y Encontradas - Misión Mascota')

@section('content')

    @include('landing.header')

    @include('landing.hero')

    <x-widgets.seguimiento-app />

    <x-telegram-community-banner />

    <x-widgets.whatsapp-channel heading="Canal de Encontrados y Avistados" text="Ver en WhatsApp" />

    @include('widgets.marquee.index')

    <x-ads.ad-rotator placement="landing_top" />

    @include('banners._community')

    @include('banners._gatherings')

    @include('landing._recent-activities')

    @include('banners._ad-calcos')

    @include('landing._explore-catalog')

    @include('banners._shortcuts')

    @include('banners._find-case')

    @if (in_array(now()->month, [12, 1]))
        @include('widgets.festive.index')
    @endif

    @include('widgets.found.index')

    @include('widgets.reunited.index')

    <section class="bg-white dark:bg-gray-900">
        <div class="bg-white py-24 sm:py-32">
            <div class="mx-auto max-w-7xl px-6 lg:px-8">
                @include('_faq')
            </div>
        </div>

        @include('landing._stats')

        <div class="w-full mx-auto px-0 sm:px-0">
            <div class="text-gray-500 mt-6  text-center w-full">¿Amás a las mascotas? Ayudanos a ayudarlas llegando a más familias.</div>
            <x-donate-cta />
        </div>

    </section>

    <x-emergency-report-button />

@endsection
