@extends('layouts.landing')

@section('content')

@include('landing.header')

<div class="bg-white dark:bg-gray-900">

    {{-- Hero Section --}}
    <div class="bg-gradient-to-br from-orange-500 via-orange-600 to-amber-600 py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-4xl flex flex-col lg:flex-row items-center gap-12">

                {{-- Image Slider --}}
                @if(count($images) > 0)
                <div
                    x-data="{ active: 0, total: {{ count($images) }} }"
                    x-init="setInterval(() => active = (active + 1) % total, 3000)"
                    class="flex-shrink-0"
                >
                    <div class="relative w-72 h-72 sm:w-80 sm:h-80 rounded-2xl overflow-hidden shadow-2xl border-4 border-white/30">
                        @foreach($images as $index => $imageUrl)
                            <img
                                src="{{ $imageUrl }}"
                                x-show="active === {{ $index }}"
                                x-transition:enter="transition ease-out duration-500"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-300"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                class="absolute inset-0 w-full h-full object-cover"
                                alt="Calco adhesiva Misión Mascota"
                            >
                        @endforeach
                    </div>

                    {{-- Dot Indicators --}}
                    @if(count($images) > 1)
                    <div class="flex justify-center gap-2 mt-4">
                        @foreach($images as $index => $imageUrl)
                            <div
                                class="h-2 rounded-full cursor-pointer transition-all duration-300"
                                :class="active === {{ $index }} ? 'w-8 bg-white' : 'w-2 bg-white/40 hover:bg-white/60'"
                                @click="active = {{ $index }}"
                            ></div>
                        @endforeach
                    </div>
                    @endif
                </div>
                @endif

                {{-- Hero Text --}}
                <div class="text-center lg:text-left">
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-tight">
                        Calcos Adhesivas<br>
                        <span class="text-orange-200">Misión Mascota</span>
                    </h1>
                    <p class="mt-6 text-lg sm:text-xl text-orange-100 leading-relaxed max-w-xl">
                        Pensadas para <strong class="text-white">veterinarias, pet shops, espacios pet friendly y vehículos</strong>.
                        Ayudan a que más personas sepan qué hacer cuando ven una mascota perdida y puedan aportar información útil para encontrarla.
                    </p>
                    <div class="mt-8">
                        <a
                            href="{{ $whatsAppLink }}"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center gap-3 rounded-full bg-green-500 hover:bg-green-600 px-8 py-4 text-lg font-bold text-white shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1"
                        >
                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                            Pedí tus calcos por WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- How It Works --}}
    <div class="py-16 sm:py-24 bg-gray-50 dark:bg-gray-800">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center mb-16">
                <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-4xl">
                    Cómo funciona
                </h2>
                <p class="mt-4 text-lg text-gray-600 dark:text-gray-300">
                    En tres simples pasos podés tener tus calcos y colaborar con la causa.
                </p>
            </div>

            <div class="mx-auto max-w-5xl grid grid-cols-1 gap-8 sm:grid-cols-3">
                {{-- Step 1 --}}
                <div class="relative bg-white dark:bg-gray-700 rounded-2xl p-8 shadow-lg text-center">
                    <div class="mx-auto w-14 h-14 bg-orange-100 dark:bg-orange-900 rounded-full flex items-center justify-center mb-6">
                        <span class="text-2xl font-extrabold text-orange-600 dark:text-orange-400">1</span>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-3">Elegí tu pack</h3>
                    <p class="text-gray-600 dark:text-gray-300">Seleccioná el pack de 5, 10 o 15 calcos adhesivas que más se ajuste a lo que necesitás.</p>
                </div>

                {{-- Step 2 --}}
                <div class="relative bg-white dark:bg-gray-700 rounded-2xl p-8 shadow-lg text-center">
                    <div class="mx-auto w-14 h-14 bg-orange-100 dark:bg-orange-900 rounded-full flex items-center justify-center mb-6">
                        <span class="text-2xl font-extrabold text-orange-600 dark:text-orange-400">2</span>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-3">Pedilo por WhatsApp</h3>
                    <p class="text-gray-600 dark:text-gray-300">Contactanos por WhatsApp, coordinamos el envío y el pago de manera simple y rápida.</p>
                </div>

                {{-- Step 3 --}}
                <div class="relative bg-white dark:bg-gray-700 rounded-2xl p-8 shadow-lg text-center">
                    <div class="mx-auto w-14 h-14 bg-orange-100 dark:bg-orange-900 rounded-full flex items-center justify-center mb-6">
                        <span class="text-2xl font-extrabold text-orange-600 dark:text-orange-400">3</span>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-3">Recibilas por correo</h3>
                    <p class="text-gray-600 dark:text-gray-300">Te las enviamos por correo postal a la dirección que nos indiques, a cualquier punto del país.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Pricing Bundles --}}
    <div class="py-16 sm:py-24 bg-white dark:bg-gray-900">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center mb-16">
                <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-4xl">
                    Packs disponibles
                </h2>
                <p class="mt-4 text-lg text-gray-600 dark:text-gray-300">
                    Cada calco adhesiva ayuda a dar visibilidad al sitio. A más calcos, mayor difusión.
                </p>
            </div>

            <div class="mx-auto max-w-5xl grid grid-cols-1 gap-8 sm:grid-cols-3">
                {{-- Pack 5 --}}
                <div class="relative bg-white dark:bg-gray-800 rounded-2xl border-2 border-gray-200 dark:border-gray-700 p-8 shadow-md hover:shadow-xl transition-shadow duration-300 text-center">
                    <div class="text-sm font-semibold text-orange-600 dark:text-orange-400 uppercase tracking-wider mb-2">Inicial</div>
                    <div class="text-5xl font-extrabold text-gray-900 dark:text-white mb-1">5</div>
                    <div class="text-lg text-gray-500 dark:text-gray-400 mb-2">calcos adhesivas</div>
                    <div class="text-2xl font-bold text-orange-600 dark:text-orange-400 mb-1">$ 15.000</div>
                    <div class="text-xs text-gray-400 dark:text-gray-500 mb-4">$ 3.000 c/u</div>
                    <p class="text-gray-600 dark:text-gray-300 mb-8">Ideal para tu auto, moto o bici y regalar a conocidos.</p>
                    <a
                        href="{{ $whatsAppLink5 }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-2 rounded-full bg-green-500 hover:bg-green-600 px-6 py-3 text-base font-bold text-white shadow-md hover:shadow-lg transition-all duration-300"
                    >
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        Quiero 5 calcos
                    </a>
                </div>

                {{-- Pack 10 --}}
                <div class="relative bg-white dark:bg-gray-800 rounded-2xl border-2 border-orange-400 dark:border-orange-500 p-8 shadow-xl hover:shadow-2xl transition-shadow duration-300 text-center ring-2 ring-orange-400/50">
                    <div class="absolute -top-4 left-1/2 -translate-x-1/2 bg-orange-500 text-white text-xs font-bold px-4 py-1 rounded-full uppercase tracking-wider shadow-md">
                        Popular
                    </div>
                    <div class="text-sm font-semibold text-orange-600 dark:text-orange-400 uppercase tracking-wider mb-2">Recomendado</div>
                    <div class="text-5xl font-extrabold text-gray-900 dark:text-white mb-1">10</div>
                    <div class="text-lg text-gray-500 dark:text-gray-400 mb-2">calcos adhesivas</div>
                    <div class="text-2xl font-bold text-orange-600 dark:text-orange-400 mb-1">$ 25.000</div>
                    <div class="text-xs text-gray-400 dark:text-gray-500 mb-4">$ 2.500 c/u</div>
                    <p class="text-gray-600 dark:text-gray-300 mb-8">Perfecto para repartir en tu veterinaria, petshop o entre amigos.</p>
                    <a
                        href="{{ $whatsAppLink10 }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-2 rounded-full bg-green-500 hover:bg-green-600 px-6 py-3 text-base font-bold text-white shadow-md hover:shadow-lg transition-all duration-300"
                    >
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        Quiero 10 calcos
                    </a>
                </div>

                {{-- Pack 15 --}}
                <div class="relative bg-white dark:bg-gray-800 rounded-2xl border-2 border-gray-200 dark:border-gray-700 p-8 shadow-md hover:shadow-xl transition-shadow duration-300 text-center">
                    <div class="text-sm font-semibold text-orange-600 dark:text-orange-400 uppercase tracking-wider mb-2">Máxima Difusión</div>
                    <div class="text-5xl font-extrabold text-gray-900 dark:text-white mb-1">15</div>
                    <div class="text-lg text-gray-500 dark:text-gray-400 mb-2">calcos adhesivas</div>
                    <div class="text-2xl font-bold text-orange-600 dark:text-orange-400 mb-1">$ 30.000</div>
                    <div class="text-xs text-gray-400 dark:text-gray-500 mb-4">$ 2.000 c/u</div>
                    <p class="text-gray-600 dark:text-gray-300 mb-8">Para locales pet friendly, agrupaciones o quienes quieran máxima difusión.</p>
                    <a
                        href="{{ $whatsAppLink15 }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-2 rounded-full bg-green-500 hover:bg-green-600 px-6 py-3 text-base font-bold text-white shadow-md hover:shadow-lg transition-all duration-300"
                    >
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        Quiero 15 calcos
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Print it yourself --}}
    @if($hasPrintableCalcos)
    <div class="bg-[#0b1d3a] py-12">
        <div class="mx-auto flex max-w-5xl flex-col items-start gap-6 px-6 sm:flex-row sm:items-center lg:px-8">
            <div class="flex-1">
                <p class="font-mono text-xs uppercase tracking-[0.25em] text-sky-300">Archivos para imprenta</p>
                <h2 class="mt-2 text-2xl font-bold text-white">¿Preferís imprimirlas vos?</h2>
                <p class="mt-2 text-sky-100/90">Pedí acceso al archivo original y a la ficha técnica, y tu imprenta hace calcos idénticas cerca tuyo.</p>
            </div>
            <a href="{{ route('store.calcos.print') }}" class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-white px-6 py-3 font-semibold text-[#0b1d3a] shadow-sm transition hover:bg-sky-50">
                Ver medidas y acabado
            </a>
        </div>
    </div>
    @endif

    {{-- Why Section --}}
    <div class="py-16 sm:py-24 bg-gray-50 dark:bg-gray-800">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-3xl text-center">
                <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-4xl mb-12">
                    Por qué sumar calcos
                </h2>

                <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 text-left">
                    <div class="flex gap-4">
                        <div class="flex-shrink-0 w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900 dark:text-white mb-1">Mayor visibilidad</h3>
                            <p class="text-gray-600 dark:text-gray-300 text-sm">Cada calco es un punto de difusión permanente que llega a personas que quizás no conocen la plataforma.</p>
                        </div>
                    </div>

                    <div class="flex gap-4">
                        <div class="flex-shrink-0 w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900 dark:text-white mb-1">Apoyás la causa</h3>
                            <p class="text-gray-600 dark:text-gray-300 text-sm">Tu compra ayuda a sostener el buscador solidario de mascotas perdidas, manteniendo el servicio gratuito.</p>
                        </div>
                    </div>

                    <div class="flex gap-4">
                        <div class="flex-shrink-0 w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900 dark:text-white mb-1">Comunidad solidaria</h3>
                            <p class="text-gray-600 dark:text-gray-300 text-sm">Formás parte de una red de personas y comercios comprometidos con el bienestar animal.</p>
                        </div>
                    </div>

                    <div class="flex gap-4">
                        <div class="flex-shrink-0 w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900 dark:text-white mb-1">Envío a todo el país</h3>
                            <p class="text-gray-600 dark:text-gray-300 text-sm">Recibí tus calcos cómodamente por correo postal en cualquier punto de Argentina.</p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Final CTA --}}
    <div class="py-16 sm:py-20 bg-gradient-to-r from-orange-500 via-orange-600 to-amber-600">
        <div class="mx-auto max-w-4xl px-6 lg:px-8 text-center">
            <h2 class="text-2xl sm:text-3xl font-bold text-white mb-4">
                Sumate a la difusión
            </h2>
            <p class="text-lg text-orange-100 mb-8 max-w-2xl mx-auto">
                Cada calco cuenta. Contactanos por WhatsApp y coordinamos todo de manera simple y rápida.
            </p>
            <a
                href="{{ $whatsAppLink }}"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-3 rounded-full bg-white hover:bg-gray-100 px-8 py-4 text-lg font-bold text-orange-600 shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1"
            >
                <svg class="w-6 h-6 text-green-500" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                Escribinos por WhatsApp
            </a>
            <p class="mt-6 text-orange-200">
                ¿Querés llevarlas a los comercios de tu barrio?
                <a href="{{ route('store.calcos.difusion') }}" class="text-white font-semibold hover:underline">Mirá la guía de difusión</a>
            </p>
            <p class="mt-2 text-orange-200">
                Ya recibiste tus calcos?
                <a href="{{ route('store.calcos.instrucciones') }}" class="text-white font-semibold hover:underline">
                    Mirá las instrucciones de uso
                </a>
            </p>
        </div>
    </div>

</div>

@endsection
