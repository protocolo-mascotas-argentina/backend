@extends('layouts.landing')

@section('title', 'Mosaico de Mascotas')

@push('head')
<style @cspNonce>
    .mm-pin-grid {
        column-count: 2;
        column-gap: 8px;
    }
    @media (min-width: 768px)  { .mm-pin-grid { column-count: 3; } }
    @media (min-width: 1024px) { .mm-pin-grid { column-count: 4; } }
    @media (min-width: 1440px) { .mm-pin-grid { column-count: 5; } }

    .mm-pin {
        break-inside: avoid;
        page-break-inside: avoid;
        -webkit-column-break-inside: avoid;
        margin-bottom: 8px;
    }

    @keyframes mm-shimmer {
        0% { background-position: -400px 0; }
        100% { background-position: 400px 0; }
    }
    .mm-skeleton {
        background: linear-gradient(90deg, #f6f6f3 0%, #ececdf 50%, #f6f6f3 100%);
        background-size: 800px 100%;
        animation: mm-shimmer 1.8s linear infinite;
    }
</style>
@endpush

@section('content')

@include('landing.header')

<div class="bg-[#fbfbf9] min-h-screen relative">
    <div class="max-w-[1280px] mx-auto px-6 py-10">

        <header class="mb-10 max-w-3xl">
            <h1 class="font-bold text-[#000] tracking-[-1.2px] leading-[1.1] text-4xl md:text-5xl lg:text-[70px]">
                Todos los casos
            </h1>
            <p class="mt-4 text-[#33332e] text-base md:text-lg">
                Mascotas perdidas, encontradas y avistadas. Todas los casos en una sola lista.
            </p>
        </header>

        {{-- Wireframe grid (decorative; visible-but-blurred behind CTA) --}}
        <div class="mm-pin-grid relative" aria-hidden="true">
            @php
                $heights = [220, 320, 280, 380, 240, 300, 360, 260, 220, 340, 290, 250, 380, 270, 310, 240, 360, 280, 220, 300, 340, 260, 290, 320];
                $kinds = ['lost', 'found', 'seen'];
                $kindStyles = [
                    'lost'  => ['dot' => '#e60023', 'label' => 'Se busca'],
                    'found' => ['dot' => '#103c25', 'label' => 'Encontrada'],
                    'seen'  => ['dot' => '#435ee5', 'label' => 'Avistada'],
                ];
            @endphp
            @foreach($heights as $i => $h)
                @php $kind = $kindStyles[$kinds[$i % 3]]; @endphp
                <div class="mm-pin">
                    <div class="relative overflow-hidden rounded-[16px] bg-[#f6f6f3]">
                        <div class="mm-skeleton w-full" style="height: {{ $h }}px;"></div>
                        <span class="absolute top-2 left-2 inline-flex items-center gap-1.5 bg-white/95 text-[#000] rounded-full px-3 py-1.5 text-xs font-bold">
                            <span class="w-2 h-2 rounded-full" style="background-color: {{ $kind['dot'] }};"></span>
                            {{ $kind['label'] }}
                        </span>
                        <span class="absolute bottom-2 right-2 bg-white/95 rounded-full px-2.5 py-1 text-[11px] font-bold font-mono">
                            MMN&nbsp;····
                        </span>
                    </div>
                    <div class="px-1 pt-2 pb-1">
                        <div class="h-3.5 w-3/4 rounded mm-skeleton"></div>
                        <div class="h-3 w-2/3 rounded mm-skeleton mt-2"></div>
                        <div class="h-3 w-1/2 rounded mm-skeleton mt-1.5"></div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Fade overlay (gradient mask growing from top) --}}
        <div class="pointer-events-none absolute inset-x-0 top-[420px] bottom-0 bg-gradient-to-b from-transparent via-[#fbfbf9]/85 to-[#fbfbf9]"></div>

        {{-- CTA card (sticky-feel, centered over the wireframe) --}}
        <div class="relative -mt-[480px] md:-mt-[520px] flex justify-center pointer-events-none">
            <div class="pointer-events-auto bg-white rounded-[32px] shadow-[0_16px_40px_rgba(0,0,0,0.08)] border border-[#e5e5e0] p-8 md:p-10 max-w-xl w-full text-center">

                <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-[#e60023]/10 mb-5">
                    <svg class="w-7 h-7 text-[#e60023]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                </div>

                <h2 class="text-[#000] font-bold text-2xl md:text-[28px] tracking-[-0.8px] leading-tight">
                    Sumate para ver el mosaico completo
                </h2>

                <p class="mt-3 text-[#33332e] text-base leading-[1.4]">
                    El mosaico de exploración es exclusivo para miembros de la comunidad. Registrate gratis para acceder a todos los casos activos y ayudar a reencontrar mascotas.
                </p>

                <ol class="mt-6 text-left space-y-3 text-sm text-[#33332e]">
                    <li class="flex gap-3">
                        <span class="flex-shrink-0 w-6 h-6 rounded-full bg-[#f6f6f3] text-[#000] font-bold text-xs flex items-center justify-center">1</span>
                        <span><span class="font-semibold">Creá tu cuenta gratis</span> con tu email — toma menos de un minuto.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex-shrink-0 w-6 h-6 rounded-full bg-[#f6f6f3] text-[#000] font-bold text-xs flex items-center justify-center">2</span>
                        <span><span class="font-semibold">Explorá el mosaico</span> de mascotas perdidas, encontradas y avistadas.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex-shrink-0 w-6 h-6 rounded-full bg-[#f6f6f3] text-[#000] font-bold text-xs flex items-center justify-center">3</span>
                        <span><span class="font-semibold">Reconocé a una mascota</span> y ayudá a contactar con su familia.</span>
                    </li>
                </ol>

                <div class="mt-7 flex flex-col sm:flex-row gap-3 justify-center">
                    <a href="{{ route('register') }}"
                       class="inline-flex items-center justify-center bg-[#e60023] hover:bg-[#cc001f] text-white font-bold text-sm rounded-[16px] px-6 h-10 transition-colors">
                        Registrate gratis
                    </a>
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center justify-center bg-[#e5e5e0] hover:bg-[#c8c8c1] text-[#000] font-bold text-sm rounded-[16px] px-6 h-10 transition-colors">
                        Ya tengo cuenta
                    </a>
                </div>

                <p class="mt-5 text-xs text-[#91918c]">
                    También podés
                    <a href="{{ route('browse-pets.index') }}" class="underline text-[#211922] font-semibold">explorar con filtros</a>
                    sin registrarte (limitado).
                </p>
            </div>
        </div>

    </div>
</div>

@endsection
