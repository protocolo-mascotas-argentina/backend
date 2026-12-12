@extends('layouts.landing')

@section('title', 'Cómo Funciona - Misión Mascota')

@push('head')
<style @cspNonce>
    @keyframes float {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-12px); }
    }
    @keyframes float-slow {
        0%, 100% { transform: translateY(0px) rotate(0deg); }
        50% { transform: translateY(-8px) rotate(2deg); }
    }
    @keyframes shimmer {
        0% { background-position: -200% center; }
        100% { background-position: 200% center; }
    }
    @keyframes fade-in-up {
        from { opacity: 0; transform: translateY(24px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes scale-in {
        from { opacity: 0; transform: scale(0.9); }
        to { opacity: 1; transform: scale(1); }
    }
    @keyframes glow-pulse {
        0%, 100% { box-shadow: 0 0 8px rgba(249, 115, 22, 0.3); }
        50% { box-shadow: 0 0 24px rgba(249, 115, 22, 0.6); }
    }
    @keyframes dash-flow {
        to { stroke-dashoffset: -20; }
    }
    .animate-float { animation: float 4s ease-in-out infinite; }
    .animate-float-slow { animation: float-slow 6s ease-in-out infinite; }
    .animate-float-delay { animation: float 4s ease-in-out 1s infinite; }
    .animate-shimmer {
        background: linear-gradient(90deg, transparent 30%, rgba(249,115,22,0.15) 50%, transparent 70%);
        background-size: 200% 100%;
        animation: shimmer 3s ease-in-out infinite;
    }
    .animate-fade-in-up { animation: fade-in-up 0.8s ease-out both; }
    .animate-fade-in-up-d1 { animation: fade-in-up 0.8s ease-out 0.15s both; }
    .animate-fade-in-up-d2 { animation: fade-in-up 0.8s ease-out 0.3s both; }
    .animate-fade-in-up-d3 { animation: fade-in-up 0.8s ease-out 0.5s both; }
    .animate-scale-in { animation: scale-in 0.6s ease-out both; }
    .animate-glow-pulse { animation: glow-pulse 2.5s ease-in-out infinite; }
    .animate-dash-flow { animation: dash-flow 1.5s linear infinite; }

    /* Renewal section animations */
    @keyframes ring-bell {
        0%, 100% { transform: rotate(0deg); }
        10% { transform: rotate(14deg); }
        20% { transform: rotate(-12deg); }
        30% { transform: rotate(10deg); }
        40% { transform: rotate(-6deg); }
        50% { transform: rotate(0deg); }
    }
    @keyframes orbit-top {
        0%, 100% { transform: translate(-50%, 0px); }
        50% { transform: translate(-50%, -10px); }
    }
    @keyframes orbit-right {
        0%, 100% { transform: translate(0px, -50%); }
        50% { transform: translate(8px, -50%); }
    }
    @keyframes orbit-bottom {
        0%, 100% { transform: translate(-50%, 0px); }
        50% { transform: translate(-50%, 10px); }
    }
    @keyframes pulse-scale {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.1); }
    }
    @keyframes dash-rotate {
        to { transform: rotate(360deg); transform-origin: center; }
    }
</style>
@endpush

@section('content')

@include('landing.header')

<div class="bg-white dark:bg-gray-900 transition-colors duration-300 overflow-x-hidden">

    {{-- Hero Section --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-orange-50 via-white to-amber-50 dark:from-gray-900 dark:via-gray-900 dark:to-gray-800 py-16 sm:py-24">
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <div class="absolute -top-40 -right-40 w-80 h-80 bg-orange-200/30 dark:bg-orange-900/20 rounded-full blur-3xl animate-float-slow"></div>
            <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-amber-200/30 dark:bg-amber-900/20 rounded-full blur-3xl animate-float-delay"></div>
        </div>

        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="inline-flex items-center gap-2 px-4 py-2 bg-white dark:bg-gray-800 rounded-full shadow-md border border-orange-200 dark:border-orange-900 mb-8 animate-fade-in-up">
                <span class="relative flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-orange-500"></span>
                </span>
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Red Solidaria Mascotera</span>
            </div>

            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight mb-6 animate-fade-in-up-d1">
                <span class="text-gray-900 dark:text-white">Así funciona</span>
                <span class="block bg-gradient-to-r from-orange-600 to-amber-600 dark:from-orange-500 dark:to-amber-500 bg-clip-text text-transparent">
                    Misión Mascota
                </span>
            </h1>

            <p class="text-lg sm:text-xl text-gray-600 dark:text-gray-300 max-w-2xl mx-auto animate-fade-in-up-d2">
                No somos una red social más. Somos una <span class="font-semibold text-orange-600 dark:text-orange-500">red solidaria con herramientas inteligentes</span> que trabaja activamente para reunir mascotas con sus familias.
            </p>

            {{-- Scroll indicator --}}
            <div class="mt-12 animate-fade-in-up-d3">
                <svg class="w-8 h-8 mx-auto text-orange-500 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                </svg>
            </div>
        </div>
    </section>

    {{-- Our Mission --}}
    <section class="relative py-20 sm:py-28 overflow-hidden bg-gray-900 dark:bg-black"
             x-data="{ showMission: false }" x-init="
                const obsMission = new IntersectionObserver(([e]) => { if (e.isIntersecting) { showMission = true; obsMission.disconnect(); } }, { threshold: 0.2 });
                $nextTick(() => obsMission.observe($el));
             ">
        {{-- Background glow --}}
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-orange-500/10 rounded-full blur-[120px] animate-float-slow"></div>
        </div>

        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div :class="showMission ? 'opacity-100 scale-100' : 'opacity-0 scale-95'"
                 class="transition-all duration-1000 ease-out">
                <p class="text-orange-400 font-semibold tracking-widest uppercase text-sm mb-6 animate-fade-in-up">Nuestra misión</p>
                <h2 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-white leading-tight mb-8">
                    Menos mascotas<br>
                    <span class="bg-gradient-to-r from-orange-400 to-amber-400 bg-clip-text text-transparent">sufriendo en la calle.</span>
                </h2>
                <p class="text-xl sm:text-2xl text-gray-300 max-w-2xl mx-auto leading-relaxed mb-10">
                    Las mascotas perdidas sufren. Y sus familias también. Merecen volver a casa, y nosotros existimos para <span class="text-white font-semibold">acortar esa distancia</span>.
                </p>
                <div class="flex justify-center gap-3"
                     :class="showMission ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4'"
                     style="transition: all 0.7s ease-out 0.5s;">
                    <span class="text-4xl animate-float" style="animation-delay: 0s;">&#128054;</span>
                    <span class="text-4xl animate-float" style="animation-delay: 0.3s;">&#128049;</span>
                    <span class="text-4xl animate-float" style="animation-delay: 0.6s;">&#128062;</span>
                </div>
            </div>
        </div>
    </section>

    <div class="py-6 sm:py-10 bg-gray-50 dark:bg-gray-950">
        @include('widgets.marquee.index')
    </div>

    {{-- Human Message --}}
    <section class="py-16 bg-white dark:bg-gray-900" x-data="{ visible: false }" x-init="
        const obs = new IntersectionObserver(([e]) => { if (e.isIntersecting) { visible = true; obs.disconnect(); } }, { threshold: 0.3 });
        $nextTick(() => obs.observe($el));
    ">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-gradient-to-br from-orange-50 to-amber-50 dark:from-gray-800 dark:to-gray-800 rounded-2xl p-8 sm:p-10 border border-orange-200 dark:border-orange-900 shadow-lg transition-all duration-700 ease-out"
                 :class="visible ? 'opacity-100 scale-100' : 'opacity-0 scale-95'">
                <div class="flex items-start gap-5">
                    <div class="w-14 h-14 bg-orange-500 rounded-full flex items-center justify-center text-white text-2xl flex-shrink-0 shadow-md animate-glow-pulse">
                        🧡
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mb-3">
                            Antes de empezar, queremos que sepas algo
                        </h2>
                        <p class="text-gray-700 dark:text-gray-300 mb-4">
                            Somos un equipo de personas, de carne y hueso, que ama a los animales tanto como vos. <span class="font-semibold text-orange-600 dark:text-orange-500">Sabemos lo que estás pasando.</span> Sabemos la angustia, la desesperación y las ganas de hacer todo lo posible para que tu mascota vuelva a casa.
                        </p>
                        <p class="text-gray-700 dark:text-gray-300 mb-4">
                            Por eso creamos Misión Mascota. Y por eso te pedimos que <span class="font-semibold text-orange-600 dark:text-orange-500">leas con atención lo que sigue</span>. Entender cómo funciona nuestra plataforma te va a dar mejores herramientas para la búsqueda. Tomarte unos minutos para leer esto puede hacer una gran diferencia.
                        </p>
                        <div class="flex items-center gap-2 text-sm text-orange-700 dark:text-orange-400 font-medium">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Lectura de 5 minutos que vale la pena</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Animated Steps --}}
    <section class="py-16 sm:py-24" x-data="stepsAnimator()">

        {{-- Step 1: You Post --}}
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 mb-24"
             data-step="step1">
            <div class="grid md:grid-cols-2 gap-12 items-center">
                <div class="order-2 md:order-1"
                     :class="step1 ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0'"
                     class="transition-all duration-700 ease-out">
                    <div class="inline-flex items-center gap-2 px-3 py-1 bg-orange-100 dark:bg-orange-900/30 rounded-full text-orange-700 dark:text-orange-400 text-sm font-semibold mb-4">
                        Paso 1
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                        Publicás tu caso
                    </h2>
                    <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                        Completás un formulario con los datos de tu mascota: fotos, características físicas, zona de pérdida, fecha, y todo dato que pueda ayudar. Tu publicación queda como un <span class="font-semibold text-orange-600 dark:text-orange-500">registro organizado</span> listo para ser comparado, y recibís tu <span class="font-semibold text-orange-600 dark:text-orange-500">número de caso MMN</span> único.
                    </p>
                    <div class="flex items-start gap-3 p-4 bg-amber-50 dark:bg-amber-900/20 rounded-xl border border-amber-200 dark:border-amber-800">
                        <svg class="w-6 h-6 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                        </svg>
                        <p class="text-sm text-amber-800 dark:text-amber-200">
                            <span class="font-semibold">Dato importante:</span> No es como publicar en redes sociales. Cada detalle que cargás se usa para buscar coincidencias automáticamente.
                        </p>
                    </div>
                </div>
                <div class="order-1 md:order-2 flex justify-center"
                     :class="step1 ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                     class="transition-all duration-700 ease-out delay-200">
                    {{-- Animated form illustration --}}
                    <div class="relative w-72 sm:w-80 animate-float-slow">
                        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-6 border border-gray-200 dark:border-gray-700 hover:shadow-3xl transition-shadow duration-500">
                            <div class="flex items-center gap-3 mb-6">
                                <div class="w-10 h-10 bg-orange-500 rounded-full flex items-center justify-center text-white text-lg">
                                    🐕
                                </div>
                                <div>
                                    <div class="h-3 w-24 bg-gray-200 dark:bg-gray-700 rounded-full"></div>
                                    <div class="h-2 w-16 bg-gray-100 dark:bg-gray-600 rounded-full mt-2"></div>
                                </div>
                            </div>
                            <div class="space-y-4">
                                <div class="h-32 bg-gradient-to-br from-orange-100 to-amber-100 dark:from-orange-900/30 dark:to-amber-900/30 rounded-xl flex items-center justify-center text-4xl">
                                    📸
                                </div>
                                <div class="space-y-2">
                                    <div class="h-3 w-full bg-gray-200 dark:bg-gray-700 rounded-full"
                                         :class="step1 ? 'bg-orange-200 dark:bg-orange-800' : ''"
                                         class="transition-colors duration-1000 delay-700"></div>
                                    <div class="h-3 w-3/4 bg-gray-200 dark:bg-gray-700 rounded-full"
                                         :class="step1 ? 'bg-orange-200 dark:bg-orange-800' : ''"
                                         class="transition-colors duration-1000 delay-1000"></div>
                                    <div class="h-3 w-5/6 bg-gray-200 dark:bg-gray-700 rounded-full"
                                         :class="step1 ? 'bg-orange-200 dark:bg-orange-800' : ''"
                                         class="transition-colors duration-1000 delay-[1300ms]"></div>
                                </div>
                            </div>
                            <div class="mt-6 h-10 bg-gradient-to-r from-orange-500 to-orange-600 rounded-lg flex items-center justify-center"
                                 :class="step1 ? 'scale-100' : 'scale-95'"
                                 class="transition-transform duration-500 delay-[1500ms]">
                                <span class="text-white text-sm font-semibold">Publicar</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Step 1b: MMN Case Number Importance --}}
        <div class="bg-gradient-to-br from-indigo-50 via-white to-purple-50 dark:from-gray-800 dark:via-gray-900 dark:to-gray-800 py-24"
             data-step="stepMMN">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid md:grid-cols-2 gap-12 items-center">
                    <div class="flex justify-center order-2 md:order-1"
                         :class="stepMMN ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out">
                        {{-- MMN card illustration --}}
                        <div class="relative animate-float">
                            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-8 border border-indigo-200 dark:border-indigo-800 max-w-xs hover:shadow-indigo-200/50 dark:hover:shadow-indigo-900/50 hover:shadow-3xl transition-shadow duration-500">
                                {{-- Case number display --}}
                                <div class="text-center mb-6">
                                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">Número de caso</p>
                                    <div class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-xl shadow-lg"
                                         :class="stepMMN ? 'scale-100 animate-glow-pulse' : 'scale-75'"
                                         class="transition-transform duration-500 delay-300"
                                         style="--tw-shadow-color: rgba(99, 102, 241, 0.4);">
                                        <span class="text-2xl font-extrabold text-white tracking-wider">MMN 2835</span>
                                    </div>
                                </div>

                                {{-- Benefits list --}}
                                <div class="space-y-3">
                                    <div class="flex items-center gap-3 p-2 rounded-lg"
                                         :class="stepMMN ? 'bg-indigo-50 dark:bg-indigo-900/20' : 'bg-transparent'"
                                         class="transition-colors duration-500 delay-500">
                                        <svg class="w-5 h-5 text-indigo-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        <span class="text-sm text-gray-700 dark:text-gray-300">1 caso = 1 número</span>
                                    </div>
                                    <div class="flex items-center gap-3 p-2 rounded-lg"
                                         :class="stepMMN ? 'bg-indigo-50 dark:bg-indigo-900/20' : 'bg-transparent'"
                                         class="transition-colors duration-500 delay-700">
                                        <svg class="w-5 h-5 text-indigo-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        <span class="text-sm text-gray-700 dark:text-gray-300">Válido en todo el país</span>
                                    </div>
                                    <div class="flex items-center gap-3 p-2 rounded-lg"
                                         :class="stepMMN ? 'bg-indigo-50 dark:bg-indigo-900/20' : 'bg-transparent'"
                                         class="transition-colors duration-500 delay-[900ms]">
                                        <svg class="w-5 h-5 text-indigo-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        <span class="text-sm text-gray-700 dark:text-gray-300">Identificación única e inconfundible</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Decorative floating elements --}}
                            <div class="absolute -top-3 -right-3 w-10 h-10 bg-indigo-100 dark:bg-indigo-900/40 rounded-full flex items-center justify-center text-lg shadow-md"
                                 :class="stepMMN ? 'scale-100 opacity-100' : 'scale-0 opacity-0'"
                                 class="transition-all duration-500 delay-[1100ms]">
                                🇦🇷
                            </div>
                        </div>
                    </div>

                    <div class="order-1 md:order-2"
                         :class="stepMMN ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out delay-200">
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-indigo-100 dark:bg-indigo-900/30 rounded-full text-indigo-700 dark:text-indigo-400 text-sm font-semibold mb-4">
                            Tu identificador
                        </div>
                        <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                            El número MMN: un caso, un código, todo el país
                        </h2>
                        <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                            Tu número de caso MMN es un <span class="font-semibold text-indigo-600 dark:text-indigo-400">identificador único a nivel nacional</span>. Toda la información de tu mascota queda reunida en una sola ficha accesible para tu familia y para cualquier persona que pueda ayudar a encontrarla.
                        </p>

                        <ul class="space-y-4 mb-6">
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-indigo-100 dark:bg-indigo-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white">Un solo expediente</p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Fotos, detalles, avistajes, coincidencias y mensajes: todo reunido en una única ficha.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-indigo-100 dark:bg-indigo-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white">Fácil de encontrar</p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Cualquier persona puede buscar tu caso al instante usando el número MMN.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-indigo-100 dark:bg-indigo-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white">Sin duplicados</p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Evita la confusión que se genera cuando un mismo caso aparece fragmentado en múltiples grupos y páginas.</p>
                                </div>
                            </li>
                        </ul>

                        <div class="flex items-start gap-3 p-4 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl border border-indigo-200 dark:border-indigo-800">
                            <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                            </svg>
                            <p class="text-sm text-indigo-800 dark:text-indigo-200">
                                Cuando alguien te pregunte por tu mascota perdida, solo tenés que decirle: <span class="font-bold">"Buscá el caso MMN 2835 en Misión Mascota"</span>. Así de simple.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Step 2: Search Begins --}}
        <div class="bg-gradient-to-r from-orange-50 to-amber-50 dark:from-gray-800 dark:to-gray-800 py-24"
             data-step="step2">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid md:grid-cols-2 gap-12 items-center">
                    <div class="flex justify-center">
                        {{-- Animated search illustration --}}
                        <div class="relative w-72 sm:w-80">
                            {{-- Central node --}}
                            <div class="relative flex items-center justify-center">
                                <div class="w-20 h-20 bg-gradient-to-br from-orange-500 to-amber-500 rounded-full flex items-center justify-center text-3xl shadow-xl z-10"
                                     :class="step2 ? 'scale-100 animate-glow-pulse' : 'scale-0'"
                                     class="transition-transform duration-500"
                                     style="--tw-shadow-color: rgba(249, 115, 22, 0.4);">
                                    🔍
                                </div>
                                {{-- Expanding rings --}}
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <div class="w-20 h-20 rounded-full border-2 border-orange-400/50 dark:border-orange-500/50"
                                         :class="step2 ? 'animate-ping' : 'opacity-0'"
                                         class="transition-opacity"></div>
                                </div>
                            </div>

                            {{-- Connected nodes --}}
                            <div class="flex justify-between mt-8">
                                <div :class="step2 ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                                     class="transition-all duration-500 delay-500">
                                    <div class="w-14 h-14 bg-green-100 dark:bg-green-900/40 rounded-xl flex items-center justify-center text-2xl shadow-lg border border-green-200 dark:border-green-800">
                                        🐾
                                    </div>
                                    <p class="text-xs text-center mt-2 text-gray-600 dark:text-gray-400 font-medium">Encontrados</p>
                                </div>
                                <div :class="step2 ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                                     class="transition-all duration-500 delay-700">
                                    <div class="w-14 h-14 bg-blue-100 dark:bg-blue-900/40 rounded-xl flex items-center justify-center text-2xl shadow-lg border border-blue-200 dark:border-blue-800">
                                        👀
                                    </div>
                                    <p class="text-xs text-center mt-2 text-gray-600 dark:text-gray-400 font-medium">Avistados</p>
                                </div>
                                <div :class="step2 ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                                     class="transition-all duration-500 delay-900">
                                    <div class="w-14 h-14 bg-purple-100 dark:bg-purple-900/40 rounded-xl flex items-center justify-center text-2xl shadow-lg border border-purple-200 dark:border-purple-800">
                                        📍
                                    </div>
                                    <p class="text-xs text-center mt-2 text-gray-600 dark:text-gray-400 font-medium">Zonas</p>
                                </div>
                            </div>

                            {{-- Match score --}}
                            <div class="mt-8 bg-white dark:bg-gray-700 rounded-xl shadow-lg p-4 border border-gray-200 dark:border-gray-600"
                                 :class="step2 ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                                 class="transition-all duration-500 delay-[1200ms]">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Coincidencia detectada</span>
                                    <span class="text-sm font-bold text-green-600 dark:text-green-400">87%</span>
                                </div>
                                <div class="w-full bg-gray-200 dark:bg-gray-600 rounded-full h-2.5">
                                    <div class="bg-gradient-to-r from-green-400 to-green-600 h-2.5 rounded-full transition-all duration-1000 delay-[1500ms]"
                                         :style="step2 ? 'width: 87%' : 'width: 0%'"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div :class="step2 ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out delay-300">
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-orange-100 dark:bg-orange-900/30 rounded-full text-orange-700 dark:text-orange-400 text-sm font-semibold mb-4">
                            Paso 2
                        </div>
                        <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                            Comienza la búsqueda automática
                        </h2>
                        <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                            En el momento en que tu publicación se procesa, la plataforma compara la información con <span class="font-semibold text-orange-600 dark:text-orange-500">todos los casos que hayamos recibido</span> de mascotas encontradas y avistadas en todo el país.
                        </p>
                        <ul class="space-y-4">
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-green-100 dark:bg-green-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <p class="text-gray-700 dark:text-gray-300">Compara <span class="font-semibold">raza, tamaño, colores, pelaje y sexo</span></p>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-green-100 dark:bg-green-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <p class="text-gray-700 dark:text-gray-300">Calcula <span class="font-semibold">proximidad geográfica</span> entre ubicaciones</p>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-green-100 dark:bg-green-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <p class="text-gray-700 dark:text-gray-300">Verifica <span class="font-semibold">coincidencia temporal</span> de fechas</p>
                            </li>
                        </ul>
                        <div class="mt-6 flex items-center gap-3 p-4 bg-green-50 dark:bg-green-900/20 rounded-xl border border-green-200 dark:border-green-800">
                            <div class="text-2xl">&#9889;</div>
                            <p class="text-sm text-green-800 dark:text-green-200 font-medium">
                                Si alguien publicó haber encontrado a tu mascota, podemos detectar la coincidencia en <span class="font-bold">minutos</span>.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if (! empty($matchingShowcases))
            @include('how-it-works._matching-showcase')
        @endif

        {{-- Geography: Nationwide Coverage --}}
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-24"
             data-step="stepGeo">
            <div class="grid md:grid-cols-2 gap-12 items-center">
                <div :class="stepGeo ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0'"
                     class="transition-all duration-700 ease-out">
                    <div class="inline-flex items-center gap-2 px-3 py-1 bg-emerald-100 dark:bg-emerald-900/30 rounded-full text-emerald-700 dark:text-emerald-400 text-sm font-semibold mb-4">
                        Cobertura geográfica
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                        Toda Argentina, sin fronteras provinciales
                    </h2>
                    <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                        La plataforma opera en <span class="font-semibold text-orange-600 dark:text-orange-500">todo el territorio nacional</span> y compara información entre provincias. Esto es clave en zonas turísticas o rutas donde las mascotas pueden ser trasladadas por personas a otras regiones, a veces a cientos de kilómetros de donde se perdieron.
                    </p>
                    <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                        Gracias a nuestras capacidades de geolocalización, la búsqueda <span class="font-semibold text-orange-600 dark:text-orange-500">no se limita a divisiones políticas</span> de provincias ni barrios. El sistema trabaja con distancias reales, detectando coincidencias que en grupos de Facebook o páginas vecinales requieren múltiples interacciones entre comunidades, perdiendo un tiempo valioso. Nosotros te damos la herramienta para cruzar esas fronteras fácilmente.
                    </p>

                    <ul class="space-y-4">
                        <li class="flex items-start gap-3">
                            <div class="w-8 h-8 bg-emerald-100 dark:bg-emerald-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white">Búsqueda por distancia real</p>
                                <p class="text-sm text-gray-600 dark:text-gray-400">No importa si el avistaje es en otra provincia; si la distancia y las características coinciden, lo detectamos.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <div class="w-8 h-8 bg-emerald-100 dark:bg-emerald-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white">Zonas turísticas cubiertas</p>
                                <p class="text-sm text-gray-600 dark:text-gray-400">Costa atlántica, sierras, norte, sur: donde haya gente de vacaciones con mascotas, estamos presentes.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <div class="w-8 h-8 bg-emerald-100 dark:bg-emerald-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                                </svg>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white">Sin límites de barrio o localidad</p>
                                <p class="text-sm text-gray-600 dark:text-gray-400">Una mascota perdida en un barrio puede aparecer en la localidad vecina. Nuestra búsqueda no tiene fronteras internas.</p>
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="flex justify-center"
                     :class="stepGeo ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                     class="transition-all duration-700 ease-out delay-200">
                    {{-- Map illustration --}}
                    <div class="relative w-72 sm:w-80 animate-float-slow">
                        <div class="bg-gradient-to-br from-emerald-50 to-green-50 dark:from-emerald-900/20 dark:to-green-900/20 rounded-2xl p-6 border-2 border-emerald-200 dark:border-emerald-800 shadow-xl hover:shadow-emerald-200/50 dark:hover:shadow-emerald-900/50 hover:shadow-3xl transition-shadow duration-500">
                            {{-- Argentina silhouette placeholder with pins --}}
                            <div class="relative flex items-center justify-center h-64">
                                <div class="text-8xl opacity-30">🇦🇷</div>

                                {{-- Animated pins --}}
                                <div class="absolute top-6 left-10"
                                     :class="stepGeo ? 'scale-100 opacity-100' : 'scale-0 opacity-0'"
                                     class="transition-all duration-500 delay-300">
                                    <div class="w-4 h-4 bg-red-500 rounded-full shadow-lg border-2 border-white dark:border-gray-800"></div>
                                    <div class="w-4 h-4 bg-red-500 rounded-full absolute top-0 left-0 animate-ping opacity-50"></div>
                                </div>
                                <div class="absolute top-16 right-12"
                                     :class="stepGeo ? 'scale-100 opacity-100' : 'scale-0 opacity-0'"
                                     class="transition-all duration-500 delay-500">
                                    <div class="w-4 h-4 bg-green-500 rounded-full shadow-lg border-2 border-white dark:border-gray-800"></div>
                                    <div class="w-4 h-4 bg-green-500 rounded-full absolute top-0 left-0 animate-ping opacity-50"></div>
                                </div>
                                <div class="absolute bottom-20 left-16"
                                     :class="stepGeo ? 'scale-100 opacity-100' : 'scale-0 opacity-0'"
                                     class="transition-all duration-500 delay-700">
                                    <div class="w-4 h-4 bg-amber-500 rounded-full shadow-lg border-2 border-white dark:border-gray-800"></div>
                                    <div class="w-4 h-4 bg-amber-500 rounded-full absolute top-0 left-0 animate-ping opacity-50"></div>
                                </div>
                                <div class="absolute bottom-10 right-16"
                                     :class="stepGeo ? 'scale-100 opacity-100' : 'scale-0 opacity-0'"
                                     class="transition-all duration-500 delay-900">
                                    <div class="w-4 h-4 bg-blue-500 rounded-full shadow-lg border-2 border-white dark:border-gray-800"></div>
                                    <div class="w-4 h-4 bg-blue-500 rounded-full absolute top-0 left-0 animate-ping opacity-50"></div>
                                </div>

                                {{-- Connection lines (dashed, animated) --}}
                                <svg class="absolute inset-0 w-full h-full pointer-events-none"
                                     :class="stepGeo ? 'opacity-100' : 'opacity-0'"
                                     class="transition-opacity duration-1000 delay-[1100ms]">
                                    <line x1="48" y1="32" x2="210" y2="72" stroke="currentColor" stroke-dasharray="4 4" class="text-emerald-400/50 animate-dash-flow" stroke-width="1.5"/>
                                    <line x1="72" y1="172" x2="210" y2="72" stroke="currentColor" stroke-dasharray="4 4" class="text-emerald-400/50 animate-dash-flow" stroke-width="1.5" style="animation-delay: 0.5s"/>
                                    <line x1="48" y1="32" x2="72" y2="172" stroke="currentColor" stroke-dasharray="4 4" class="text-emerald-400/50 animate-dash-flow" stroke-width="1.5" style="animation-delay: 1s"/>
                                </svg>
                            </div>

                            {{-- Legend --}}
                            <div class="flex flex-wrap items-center gap-4 mt-4 pt-4 border-t border-emerald-200 dark:border-emerald-800">
                                <div class="flex items-center gap-1.5">
                                    <div class="w-3 h-3 bg-red-500 rounded-full"></div>
                                    <span class="text-xs text-gray-600 dark:text-gray-400">Perdido</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <div class="w-3 h-3 bg-green-500 rounded-full"></div>
                                    <span class="text-xs text-gray-600 dark:text-gray-400">Encontrado</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <div class="w-3 h-3 bg-amber-500 rounded-full"></div>
                                    <span class="text-xs text-gray-600 dark:text-gray-400">Avistado</span>
                                </div>
                            </div>
                        </div>

                        {{-- Cross-province badge --}}
                        <div class="absolute -bottom-4 -right-4 bg-white dark:bg-gray-800 rounded-xl shadow-lg px-4 py-2 border border-emerald-200 dark:border-emerald-700"
                             :class="stepGeo ? 'scale-100 opacity-100' : 'scale-0 opacity-0'"
                             class="transition-all duration-500 delay-[1300ms]">
                            <p class="text-xs font-bold text-emerald-700 dark:text-emerald-400">24 provincias</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">conectadas</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Step 2b: Human Team Behind the System --}}
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-24"
             data-step="stepTeam">
            <div class="grid md:grid-cols-2 gap-12 items-center">
                <div :class="stepTeam ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0'"
                     class="transition-all duration-700 ease-out">
                    <div class="inline-flex items-center gap-2 px-3 py-1 bg-indigo-100 dark:bg-indigo-900/30 rounded-full text-indigo-700 dark:text-indigo-400 text-sm font-semibold mb-4">
                        Detrás de la plataforma
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                        Personas reales revisando cada caso
                    </h2>
                    <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                        Detrás de toda esta tecnología hay un <span class="font-semibold text-orange-600 dark:text-orange-500">pequeño equipo de voluntarios</span> que ama a los animales. No somos una empresa, ni una gran organización. Somos personas que dedican su tiempo a verificar los detalles de cada caso.
                    </p>
                    <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                        Vamos a intentar confirmar que podamos comunicarnos con vos por los canales que indicaste (WhatsApp, teléfono, email, etc.). Por eso, <span class="font-semibold text-orange-600 dark:text-orange-500">es fundamental que nos respondas</span> cuando te contactemos.
                    </p>
                </div>
                <div class="flex justify-center"
                     :class="stepTeam ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                     class="transition-all duration-700 ease-out delay-200">
                    <div class="space-y-4 max-w-sm w-full">
                        {{-- Volunteer team card --}}
                        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-6 border border-gray-200 dark:border-gray-700 hover:shadow-2xl transition-shadow duration-500"
                             :class="stepTeam ? 'translate-y-0 opacity-100 animate-float-slow' : 'translate-y-8 opacity-0'"
                             class="transition-all duration-500 delay-300">
                            <div class="flex items-center gap-3 mb-4">
                                <div class="flex -space-x-3">
                                    <div class="w-10 h-10 bg-orange-500 rounded-full flex items-center justify-center text-white text-sm font-bold border-2 border-white dark:border-gray-800">🧑</div>
                                    <div class="w-10 h-10 bg-amber-500 rounded-full flex items-center justify-center text-white text-sm font-bold border-2 border-white dark:border-gray-800">👩</div>
                                    <div class="w-10 h-10 bg-indigo-500 rounded-full flex items-center justify-center text-white text-sm font-bold border-2 border-white dark:border-gray-800">🧑</div>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white text-sm">Equipo Voluntario</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Revisando cada caso a mano</p>
                                </div>
                            </div>
                            <div class="space-y-2">
                                <div class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                    <svg class="w-4 h-4 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    Verificando contacto...
                                </div>
                                <div class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                    <svg class="w-4 h-4 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    Revisando detalles del caso...
                                </div>
                                <div class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                    <div class="w-4 h-4 border-2 border-orange-400 rounded-full flex-shrink-0 animate-pulse"></div>
                                    Confirmando datos de ubicación...
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        {{-- Security & Privacy Protection --}}
        <div class="bg-gradient-to-r from-gray-900 to-gray-800 dark:from-gray-950 dark:to-gray-900 py-24"
             data-step="stepSecurity">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16"
                     :class="stepSecurity ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                     class="transition-all duration-700">
                    <div class="inline-flex items-center gap-2 px-3 py-1 bg-red-500/20 rounded-full text-red-400 text-sm font-semibold mb-4">
                        Protección
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-bold text-white mb-4">
                        Protegemos tus datos de contacto
                    </h2>
                    <p class="text-lg text-gray-400 max-w-2xl mx-auto">
                        En 2026 el phishing y el robo de datos bancarios y telefónicos van en aumento. Lo primero que pasa cuando publicás tu teléfono en redes sociales es que quedás expuesto. Nosotros creamos herramientas para que puedas ser contactado <span class="text-orange-400 font-semibold">sin exponer tu información</span>.
                    </p>
                </div>

                <div class="grid md:grid-cols-2 gap-8 mb-10">
                    {{-- Left: The problem --}}
                    <div class="bg-red-500/10 rounded-2xl p-8 border border-red-500/20"
                         :class="stepSecurity ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0'"
                         class="transition-all duration-700 delay-300">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-10 h-10 bg-red-500/20 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <h3 class="text-xl font-bold text-red-400">El riesgo real</h3>
                        </div>
                        <ul class="space-y-3">
                            <li class="flex items-start gap-3 text-gray-400">
                                <svg class="w-5 h-5 text-red-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                                <span>Estafadores que dicen tener a tu mascota para pedir dinero</span>
                            </li>
                            <li class="flex items-start gap-3 text-gray-400">
                                <svg class="w-5 h-5 text-red-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                                <span>Robo de información bancaria mediante engaños</span>
                            </li>
                            <li class="flex items-start gap-3 text-gray-400">
                                <svg class="w-5 h-5 text-red-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                                <span>Phishing vía WhatsApp usando tu número público</span>
                            </li>
                            <li class="flex items-start gap-3 text-gray-400">
                                <svg class="w-5 h-5 text-red-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                                <span>Familias vulnerables que son el blanco más fácil</span>
                            </li>
                        </ul>
                    </div>

                    {{-- Right: Our protection --}}
                    <div class="bg-gradient-to-br from-green-500/10 to-emerald-500/10 rounded-2xl p-8 border border-green-500/20"
                         :class="stepSecurity ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                         class="transition-all duration-700 delay-500">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-10 h-10 bg-green-500/20 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 1.944A11.954 11.954 0 012.166 5C2.056 5.649 2 6.319 2 7c0 5.225 3.34 9.67 8 11.317C14.66 16.67 18 12.225 18 7c0-.682-.057-1.35-.166-2.001A11.954 11.954 0 0110 1.944zM11 14a1 1 0 11-2 0 1 1 0 012 0zm0-7a1 1 0 10-2 0v3a1 1 0 102 0V7z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <h3 class="text-xl font-bold text-green-400">Nuestra protección</h3>
                        </div>
                        <ul class="space-y-3">
                            <li class="flex items-start gap-3 text-gray-300">
                                <svg class="w-5 h-5 text-green-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <span>Niveles de privacidad para controlar quién ve tu información de contacto</span>
                            </li>
                            <li class="flex items-start gap-3 text-gray-300">
                                <svg class="w-5 h-5 text-green-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <span>Mensajería interna para contactarte sin exponer tu teléfono</span>
                            </li>
                            <li class="flex items-start gap-3 text-gray-300">
                                <svg class="w-5 h-5 text-green-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <span>Lista negra de teléfonos reportados por la comunidad</span>
                            </li>
                            <li class="flex items-start gap-3 text-gray-300">
                                <svg class="w-5 h-5 text-green-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <span>Nunca te pedimos códigos, tokens ni pagos por fuera</span>
                            </li>
                        </ul>
                    </div>
                </div>

                {{-- Blacklist feature highlight --}}
                <div class="bg-gray-800/60 dark:bg-gray-800/80 rounded-2xl p-8 border border-gray-700"
                     :class="stepSecurity ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                     class="transition-all duration-700 delay-700">
                    <div class="flex flex-col sm:flex-row items-start gap-6">
                        <div class="flex-shrink-0">
                            <div class="w-14 h-14 bg-gradient-to-br from-red-500 to-orange-500 rounded-2xl flex items-center justify-center shadow-lg">
                                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-lg font-bold text-white mb-2">Lista negra comunitaria de teléfonos</h3>
                            <p class="text-gray-400 mb-4">
                                Si recibís un contacto sospechoso, podés reportar el número. Nosotros lo verificamos y, de confirmarse, queda en una lista negra compartida que <span class="text-orange-400 font-semibold">protege a toda la comunidad</span>.
                            </p>
                            <div class="flex items-center gap-4">
                                <div class="flex items-center gap-2 px-3 py-1.5 bg-red-500/10 rounded-lg border border-red-500/20">
                                    <div class="w-2 h-2 bg-red-500 rounded-full"></div>
                                    <span class="text-xs text-red-400 font-medium">Número reportado</span>
                                </div>
                                <div class="flex items-center gap-2 px-3 py-1.5 bg-green-500/10 rounded-lg border border-green-500/20">
                                    <div class="w-2 h-2 bg-green-500 rounded-full"></div>
                                    <span class="text-xs text-green-400 font-medium">Comunidad protegida</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Time Urgency --}}
        <div class="bg-gradient-to-br from-red-50 via-orange-50 to-amber-50 dark:from-gray-800 dark:via-gray-900 dark:to-gray-800 py-24"
             data-step="stepUrgency">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid md:grid-cols-2 gap-12 items-center">
                    <div class="flex justify-center order-2 md:order-1"
                         :class="stepUrgency ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out">
                        {{-- Clock/urgency illustration --}}
                        <div class="relative w-72 sm:w-80 animate-float">
                            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-6 border border-red-200 dark:border-red-800 hover:shadow-red-200/30 dark:hover:shadow-red-900/30 hover:shadow-3xl transition-shadow duration-500">
                                <div class="text-center mb-4">
                                    <div class="text-5xl mb-2">&#9200;</div>
                                    <p class="text-sm font-bold text-red-600 dark:text-red-400">El tránsito es un recurso limitado</p>
                                </div>

                                {{-- Scenarios --}}
                                <div class="space-y-3">
                                    <div class="flex items-center gap-3 p-3 bg-red-50 dark:bg-red-900/20 rounded-lg"
                                         :class="stepUrgency ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-300">
                                        <span class="text-lg">🏠</span>
                                        <span class="text-xs text-gray-700 dark:text-gray-300">"No puedo tenerlo, mi edificio no permite mascotas"</span>
                                    </div>
                                    <div class="flex items-center gap-3 p-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg"
                                         :class="stepUrgency ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-500">
                                        <span class="text-lg">🐕</span>
                                        <span class="text-xs text-gray-700 dark:text-gray-300">"Ya tengo 3 animales, no puedo sumar otro"</span>
                                    </div>
                                    <div class="flex items-center gap-3 p-3 bg-amber-50 dark:bg-amber-900/20 rounded-lg"
                                         :class="stepUrgency ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-700">
                                        <span class="text-lg">✈️</span>
                                        <span class="text-xs text-gray-700 dark:text-gray-300">"Me voy de viaje la semana que viene"</span>
                                    </div>
                                    <div class="flex items-center gap-3 p-3 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg"
                                         :class="stepUrgency ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-[900ms]">
                                        <span class="text-lg">👶</span>
                                        <span class="text-xs text-gray-700 dark:text-gray-300">"Con un bebé en casa se me complica mucho"</span>
                                    </div>
                                    <div class="flex items-center gap-3 p-3 bg-lime-50 dark:bg-lime-900/20 rounded-lg"
                                         :class="stepUrgency ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-[1100ms]">
                                        <span class="text-lg">💰</span>
                                        <span class="text-xs text-gray-700 dark:text-gray-300">"No tengo recursos para mantenerlo"</span>
                                    </div>
                                    <div class="flex items-center gap-3 p-3 bg-green-50 dark:bg-green-900/20 rounded-lg"
                                         :class="stepUrgency ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-[1300ms]">
                                        <span class="text-lg">🤧</span>
                                        <span class="text-xs text-gray-700 dark:text-gray-300">"Alguien en mi familia es alérgico"</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="order-1 md:order-2"
                         :class="stepUrgency ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out delay-200">
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-orange-100 dark:bg-orange-900/30 rounded-full text-orange-700 dark:text-orange-400 text-sm font-semibold mb-4">
                            El tiempo importa
                        </div>
                        <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                            Cuanto antes, mejor
                        </h2>
                        <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                            Las personas que encuentran mascotas en la calle (tránsitos) hacen un esfuerzo enorme al rescatarlas, pero en la mayoría de los casos <span class="font-semibold text-orange-600 dark:text-orange-500">no pueden quedárselas por mucho tiempo</span>. Si no aparece la familia pronto, el animal puede terminar en un refugio, ser dado en adopción prematuramente a otra familia, o incluso escaparse nuevamente del tránsito y volver a la calle.
                        </p>
                        <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                            Por eso, publicar temprano te da <span class="font-semibold text-orange-600 dark:text-orange-500">más chances de cruzarte con ese tránsito</span> que tiene a tu mascota mientras todavía puede cuidarla.
                        </p>

                        <div class="flex items-start gap-3 p-4 bg-green-50 dark:bg-green-900/20 rounded-xl border border-green-200 dark:border-green-800">
                            <svg class="w-6 h-6 text-green-600 dark:text-green-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <div>
                                <p class="font-semibold text-green-800 dark:text-green-200 mb-1">¿Tu caso ya tiene tiempo? ¡Publicalo igual!</p>
                                <p class="text-sm text-green-700 dark:text-green-300">
                                    No importa si pasaron semanas o meses. Mientras tu mascota siga perdida, vale la pena cargar el caso. Nuevos avistamientos y encuentros se publican todos los días, y tu caso se compara con todos ellos desde el momento en que lo cargás.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Step 3: Time and Patience --}}
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-24"
             data-step="step3">
            <div class="grid md:grid-cols-2 gap-12 items-center">
                <div :class="step3 ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0'"
                     class="transition-all duration-700 ease-out">
                    <div class="inline-flex items-center gap-2 px-3 py-1 bg-orange-100 dark:bg-orange-900/30 rounded-full text-orange-700 dark:text-orange-400 text-sm font-semibold mb-4">
                        Paso 3
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                        La paciencia es clave
                    </h2>
                    <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                        Cada caso es diferente. Puede llevar horas, días, semanas o incluso meses. Pero <span class="font-semibold text-orange-600 dark:text-orange-500">nunca dejamos de buscar</span>. Mientras tu caso esté activo, cada nuevo avistamiento o mascota encontrada se compara automáticamente con tu publicación.
                    </p>

                    {{-- Timeline --}}
                    <div class="space-y-4">
                        <div class="flex items-center gap-4"
                             :class="step3 ? 'translate-x-0 opacity-100' : '-translate-x-8 opacity-0'"
                             class="transition-all duration-500 delay-300">
                            <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900/30 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-sm font-bold text-orange-600 dark:text-orange-400">1d</span>
                            </div>
                            <div class="flex-1 h-1 bg-gradient-to-r from-orange-400 to-orange-200 dark:from-orange-500 dark:to-orange-800 rounded-full"></div>
                        </div>
                        <div class="flex items-center gap-4"
                             :class="step3 ? 'translate-x-0 opacity-100' : '-translate-x-8 opacity-0'"
                             class="transition-all duration-500 delay-500">
                            <div class="w-12 h-12 bg-amber-100 dark:bg-amber-900/30 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-sm font-bold text-amber-600 dark:text-amber-400">1m</span>
                            </div>
                            <div class="flex-1 h-1 bg-gradient-to-r from-amber-400 to-amber-200 dark:from-amber-500 dark:to-amber-800 rounded-full"></div>
                        </div>
                        <div class="flex items-center gap-4"
                             :class="step3 ? 'translate-x-0 opacity-100' : '-translate-x-8 opacity-0'"
                             class="transition-all duration-500 delay-700">
                            <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-sm font-bold text-green-600 dark:text-green-400">1a+</span>
                            </div>
                            <div class="flex-1 h-1 bg-gradient-to-r from-green-400 to-green-200 dark:from-green-500 dark:to-green-800 rounded-full"></div>
                        </div>
                    </div>

                    <div class="mt-6 p-4 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl border border-indigo-200 dark:border-indigo-800">
                        <p class="text-sm text-indigo-800 dark:text-indigo-200">
                            <span class="font-bold">Hay casos reales</span> donde mascotas fueron recuperadas luego de <span class="font-semibold">más de un año</span> de estar perdidas. La clave es no bajar los brazos.
                        </p>
                    </div>
                </div>
                <div class="flex justify-center"
                     :class="step3 ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                     class="transition-all duration-700 ease-out delay-200">
                    {{-- Calendar/clock illustration --}}
                    <div class="relative animate-float-slow">
                        <div class="w-56 h-56 sm:w-64 sm:h-64 bg-gradient-to-br from-orange-100 to-amber-100 dark:from-orange-900/30 dark:to-amber-900/30 rounded-full flex items-center justify-center border-4 border-orange-200 dark:border-orange-800 hover:shadow-orange-200/50 dark:hover:shadow-orange-900/50 hover:shadow-3xl transition-shadow duration-500">
                            <div class="text-center">
                                <div class="text-6xl mb-2">&#128336;</div>
                                <p class="text-lg font-bold text-gray-900 dark:text-white">Cada minuto</p>
                                <p class="text-sm text-gray-600 dark:text-gray-400">buscando con vos</p>
                            </div>
                        </div>
                        {{-- Orbiting dots --}}
                        <div class="absolute -top-2 left-1/2 -translate-x-1/2"
                             :class="step3 ? 'opacity-100' : 'opacity-0'"
                             class="transition-opacity duration-500 delay-500">
                            <div class="w-4 h-4 bg-orange-500 rounded-full shadow-lg animate-pulse"></div>
                        </div>
                        <div class="absolute top-1/2 -right-2 -translate-y-1/2"
                             :class="step3 ? 'opacity-100' : 'opacity-0'"
                             class="transition-opacity duration-500 delay-700">
                            <div class="w-4 h-4 bg-amber-500 rounded-full shadow-lg animate-pulse"></div>
                        </div>
                        <div class="absolute -bottom-2 left-1/2 -translate-x-1/2"
                             :class="step3 ? 'opacity-100' : 'opacity-0'"
                             class="transition-opacity duration-500 delay-900">
                            <div class="w-4 h-4 bg-green-500 rounded-full shadow-lg animate-pulse"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Step 3b: Post Renewal --}}
        <div class="bg-gradient-to-br from-rose-50 via-pink-50 to-orange-50 dark:from-gray-800 dark:via-gray-900 dark:to-gray-800 py-24"
             data-step="stepRenewal">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid md:grid-cols-2 gap-12 items-center">
                    <div :class="stepRenewal ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out">
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-rose-100 dark:bg-rose-900/30 rounded-full text-rose-700 dark:text-rose-400 text-sm font-semibold mb-4">
                            Renovar tu publicación
                        </div>
                        <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                            Decinos que seguís buscando
                        </h2>
                        <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                            Cada publicación tiene una <span class="font-semibold text-rose-600 dark:text-rose-400">duración determinada</span> que podés ver en la ficha de tu mascota. Cuando se acerca el vencimiento, te pedimos que la renueves. Es un solo click y significa mucho.
                        </p>
                        <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                            Al renovar, nos estás diciendo: <span class="font-semibold text-rose-600 dark:text-rose-400">"Seguimos acá. Queremos que vuelva a casa."</span> Y lo mejor: no necesitás volver a cargar todo de nuevo. Con un solo click tu publicación <span class="font-semibold text-rose-600 dark:text-rose-400">se renueva y recupera visibilidad</span>, como si fuera recién publicada.
                        </p>

                        <div class="mt-4 p-4 bg-rose-50 dark:bg-rose-900/20 rounded-xl border border-rose-200 dark:border-rose-800">
                            <p class="font-semibold text-rose-800 dark:text-rose-200 mb-2">¿Por qué necesitamos esto?</p>
                            <p class="text-sm text-rose-700 dark:text-rose-300">
                                Lamentablemente, hay muchos casos en los que encontramos información valiosa sobre una mascota y al contactar a la familia nos responden <span class="italic">"ya no la buscamos"</span>. Para nosotros eso es muy triste. Por eso priorizamos a las familias comprometidas que realmente quieren el reencuentro.
                            </p>
                        </div>

                        <div class="mt-4 p-4 bg-amber-50 dark:bg-amber-900/20 rounded-xl border border-amber-200 dark:border-amber-800">
                            <p class="font-semibold text-amber-800 dark:text-amber-200 mb-2">¿Tenés poco tiempo?</p>
                            <p class="text-sm text-amber-700 dark:text-amber-300">
                                Sabemos que la vida sigue y a veces cuesta estar pendiente. Por eso ofrecemos medios para <span class="font-semibold">facilitar y automatizar</span> este simple paso para las personas con agendas ocupadas.
                            </p>
                        </div>
                    </div>
                    <div class="flex justify-center"
                         :class="stepRenewal ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out delay-200">
                        {{-- Renewal illustration with orbiting icons --}}
                        <div class="relative animate-float-slow">
                            <div class="w-56 h-56 sm:w-64 sm:h-64 bg-gradient-to-br from-rose-100 to-pink-100 dark:from-rose-900/30 dark:to-pink-900/30 rounded-full flex items-center justify-center border-4 border-rose-200 dark:border-rose-800 hover:shadow-rose-200/50 dark:hover:shadow-rose-900/50 hover:shadow-3xl transition-shadow duration-500">
                                <div class="text-center">
                                    <div class="text-6xl mb-2">&#128260;</div>
                                    <p class="text-lg font-bold text-gray-900 dark:text-white">Un click</p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">que dice "seguimos acá"</p>
                                </div>
                            </div>

                            {{-- Orbiting Bell --}}
                            <div class="absolute -top-4 left-1/2 -translate-x-1/2"
                                 :class="stepRenewal ? 'opacity-100' : 'opacity-0'"
                                 class="transition-opacity duration-500 delay-500"
                                 style="animation: orbit-top 4s ease-in-out infinite;">
                                <div class="w-14 h-14 bg-white dark:bg-gray-800 rounded-2xl shadow-lg border-2 border-rose-200 dark:border-rose-700 flex items-center justify-center"
                                     style="animation: ring-bell 2s ease-in-out infinite;">
                                    <svg class="w-7 h-7 text-rose-500 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                    </svg>
                                </div>
                            </div>

                            {{-- Orbiting Calendar --}}
                            <div class="absolute top-1/2 -right-6 -translate-y-1/2"
                                 :class="stepRenewal ? 'opacity-100' : 'opacity-0'"
                                 class="transition-opacity duration-500 delay-700"
                                 style="animation: orbit-right 5s ease-in-out 1s infinite;">
                                <div class="w-14 h-14 bg-white dark:bg-gray-800 rounded-2xl shadow-lg border-2 border-amber-200 dark:border-amber-700 flex items-center justify-center"
                                     style="animation: pulse-scale 3s ease-in-out infinite;">
                                    <svg class="w-7 h-7 text-amber-500 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                            </div>

                            {{-- Orbiting Email --}}
                            <div class="absolute -bottom-4 left-1/2 -translate-x-1/2"
                                 :class="stepRenewal ? 'opacity-100' : 'opacity-0'"
                                 class="transition-opacity duration-500 delay-900"
                                 style="animation: orbit-bottom 4.5s ease-in-out 0.5s infinite;">
                                <div class="w-14 h-14 bg-white dark:bg-gray-800 rounded-2xl shadow-lg border-2 border-pink-200 dark:border-pink-700 flex items-center justify-center"
                                     style="animation: pulse-scale 3s ease-in-out 1.5s infinite;">
                                    <svg class="w-7 h-7 text-pink-500 dark:text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                            </div>

                            {{-- Connecting lines (decorative) --}}
                            <div class="absolute inset-0 pointer-events-none"
                                 :class="stepRenewal ? 'opacity-40' : 'opacity-0'"
                                 class="transition-opacity duration-1000 delay-1000">
                                <svg class="w-full h-full" viewBox="0 0 256 256" fill="none">
                                    <circle cx="128" cy="128" r="110" stroke="currentColor" stroke-width="1" stroke-dasharray="6 6" class="text-rose-300 dark:text-rose-700" style="animation: dash-rotate 20s linear infinite;"/>
                                    <circle cx="128" cy="128" r="95" stroke="currentColor" stroke-width="0.5" stroke-dasharray="4 8" class="text-pink-300 dark:text-pink-700" style="animation: dash-rotate 30s linear infinite reverse;"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Safe Reunions --}}
        <div class="bg-gradient-to-br from-green-50 via-emerald-50 to-teal-50 dark:from-gray-800 dark:via-gray-900 dark:to-gray-800 py-24"
             data-step="stepReunion">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid md:grid-cols-2 gap-12 items-center">
                    <div :class="stepReunion ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out">
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-green-100 dark:bg-green-900/30 rounded-full text-green-700 dark:text-green-400 text-sm font-semibold mb-4">
                            Reencuentros seguros
                        </div>
                        <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                            Te acompañamos hasta el reencuentro
                        </h2>
                        <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                            Cuando aparece una posible coincidencia, sabemos que la emoción es enorme. Pero también sabemos que es un momento delicado. Estamos acá para <span class="font-semibold text-green-600 dark:text-green-400">caminar este camino con vos</span>.
                        </p>
                        <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                            Si lo necesitás, te ofrecemos <span class="font-semibold text-green-600 dark:text-green-400">asistencia, orientación y recomendaciones</span> para que puedas contactar a la persona que tiene a tu mascota en tránsito y coordinar la recuperación de la mejor manera posible.
                        </p>

                        <ul class="space-y-4">
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-green-100 dark:bg-green-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white">Guía y orientación</p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Te damos recomendaciones sobre cómo comunicarte, qué preguntar y qué tener en cuenta al contactar a quien encontró a tu mascota.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-green-100 dark:bg-green-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white">Consejos de seguridad</p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Te brindamos recomendaciones para que el encuentro sea seguro: elegir un lugar público, ir acompañado, y verificar la identidad de tu mascota.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-green-100 dark:bg-green-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white">Acompañamiento humano</p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">No estás solo en esto. Si necesitás ayuda, estamos disponibles para asistirte y aconsejarte en cada paso hasta que tu mascota esté de vuelta en casa.</p>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <div class="flex justify-center"
                         :class="stepReunion ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out delay-200">
                        {{-- Reunion journey illustration --}}
                        <div class="relative max-w-xs w-full animate-float-slow">
                            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-8 border border-green-200 dark:border-green-800 hover:shadow-green-200/50 dark:hover:shadow-green-900/50 hover:shadow-3xl transition-shadow duration-500">
                                <div class="space-y-6">
                                    {{-- Step indicators --}}
                                    <div class="flex items-center gap-4"
                                         :class="stepReunion ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-300">
                                        <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center text-white font-bold text-sm flex-shrink-0">1</div>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900 dark:text-white">Coincidencia detectada</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Encontramos una posible coincidencia</p>
                                        </div>
                                    </div>
                                    <div class="ml-5 h-6 border-l-2 border-dashed border-green-300 dark:border-green-700"></div>
                                    <div class="flex items-center gap-4"
                                         :class="stepReunion ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-500">
                                        <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center text-white font-bold text-sm flex-shrink-0">2</div>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900 dark:text-white">Te contactamos</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Verificamos todo y coordinamos</p>
                                        </div>
                                    </div>
                                    <div class="ml-5 h-6 border-l-2 border-dashed border-green-300 dark:border-green-700"></div>
                                    <div class="flex items-center gap-4"
                                         :class="stepReunion ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-700">
                                        <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center text-white font-bold text-sm flex-shrink-0">3</div>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900 dark:text-white">Encuentro seguro</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Te guiamos para la recuperación</p>
                                        </div>
                                    </div>
                                    <div class="ml-5 h-6 border-l-2 border-dashed border-green-300 dark:border-green-700"></div>
                                    <div class="flex items-center gap-4"
                                         :class="stepReunion ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-[900ms]">
                                        <div class="w-10 h-10 bg-gradient-to-br from-green-400 to-emerald-500 rounded-full flex items-center justify-center text-white text-lg flex-shrink-0 shadow-lg">
                                            🐾
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-green-600 dark:text-green-400">¡De vuelta en casa!</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">El mejor final posible</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Step 4: Not a Social Network --}}
        <div class="bg-gradient-to-r from-gray-900 to-gray-800 dark:from-gray-950 dark:to-gray-900 py-24"
             data-step="step4">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16"
                     :class="step4 ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                     class="transition-all duration-700">
                    <div class="inline-flex items-center gap-2 px-3 py-1 bg-orange-500/20 rounded-full text-orange-400 text-sm font-semibold mb-4">
                        La diferencia
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-bold text-white mb-4">
                        Publicá primero acá, después compartí en redes
                    </h2>
                    <p class="text-lg text-gray-400 max-w-2xl mx-auto">
                        No te decimos que no publiques en redes sociales. Te decimos que <span class="text-orange-400 font-semibold">publiques primero en Misión Mascota</span> para obtener tu número de caso, y después compartí en todas las redes que quieras con una búsqueda organizada.
                    </p>
                </div>

                <div class="grid md:grid-cols-2 gap-8">
                    {{-- Social Networks alone --}}
                    <div class="bg-gray-800/50 dark:bg-gray-800/80 rounded-2xl p-8 border border-gray-700"
                         :class="step4 ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0'"
                         class="transition-all duration-700 delay-300">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-10 h-10 bg-yellow-500/20 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <h3 class="text-xl font-bold text-yellow-400">Solo redes sociales</h3>
                        </div>
                        <ul class="space-y-3">
                            <li class="flex items-start gap-3 text-gray-400">
                                <svg class="w-5 h-5 text-yellow-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                                <span>Tu publicación se pierde entre miles de posteos</span>
                            </li>
                            <li class="flex items-start gap-3 text-gray-400">
                                <svg class="w-5 h-5 text-yellow-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                                <span>Depende de que alguien vea y recuerde</span>
                            </li>
                            <li class="flex items-start gap-3 text-gray-400">
                                <svg class="w-5 h-5 text-yellow-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                                <span>No hay comparación automática de casos</span>
                            </li>
                            <li class="flex items-start gap-3 text-gray-400">
                                <svg class="w-5 h-5 text-yellow-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                                <span>Sin búsqueda por características físicas</span>
                            </li>
                        </ul>
                    </div>

                    {{-- Misión Mascota + Redes --}}
                    <div class="bg-gradient-to-br from-orange-500/10 to-amber-500/10 rounded-2xl p-8 border border-orange-500/30"
                         :class="step4 ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                         class="transition-all duration-700 delay-500">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-10 h-10 bg-green-500/20 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <h3 class="text-xl font-bold text-orange-400">Misión Mascota + Redes</h3>
                        </div>
                        <ul class="space-y-3">
                            <li class="flex items-start gap-3 text-gray-300">
                                <svg class="w-5 h-5 text-green-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <span>Comparación automática las 24 horas, los 7 días</span>
                            </li>
                            <li class="flex items-start gap-3 text-gray-300">
                                <svg class="w-5 h-5 text-green-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <span>Detección de coincidencias en minutos</span>
                            </li>
                            <li class="flex items-start gap-3 text-gray-300">
                                <svg class="w-5 h-5 text-green-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <span>Número de caso para compartir en redes</span>
                            </li>
                            <li class="flex items-start gap-3 text-gray-300">
                                <svg class="w-5 h-5 text-green-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <span>Casos activos que se comparan permanentemente</span>
                            </li>
                        </ul>
                    </div>
                </div>

                {{-- Social sharing tip --}}
                <div class="mt-10 bg-gradient-to-r from-indigo-500/10 to-purple-500/10 rounded-2xl p-8 border border-indigo-500/20"
                     :class="step4 ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                     class="transition-all duration-700 delay-700">
                    <div class="flex flex-col sm:flex-row items-start gap-6">
                        <div class="flex-shrink-0">
                            <div class="w-14 h-14 bg-gradient-to-br from-indigo-500 to-purple-500 rounded-2xl flex items-center justify-center text-white text-2xl shadow-lg">
                                📢
                            </div>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-lg font-bold text-white mb-3">Compartí en redes con tu caso MMN</h3>
                            <p class="text-gray-400 mb-4">
                                Una vez que tengas tu número de caso, compartilo en todas las redes que quieras. Incluí siempre tu número MMN para que quien vea la publicación pueda seguir el caso en la plataforma.
                            </p>
                            <div class="bg-gray-800 dark:bg-gray-900 rounded-xl p-4 border border-gray-700">
                                <p class="text-sm text-gray-400 mb-2 font-medium">Ejemplo de publicación:</p>
                                <p class="text-sm text-gray-300 italic">
                                    "Se perdió mi perrito en zona de Palermo. Si lo ves, por favor reportá al caso <span class="text-orange-400 font-semibold">MMN 2835</span> en {{ config('biz.site_host') }} 🐾"
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Step 5: Community Power --}}
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-24"
             data-step="step5">
            <div class="text-center mb-16"
                 :class="step5 ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                 class="transition-all duration-700">
                <div class="inline-flex items-center gap-2 px-3 py-1 bg-orange-100 dark:bg-orange-900/30 rounded-full text-orange-700 dark:text-orange-400 text-sm font-semibold mb-4">
                    La comunidad
                </div>
                <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                    Juntos somos más fuertes
                </h2>
                <p class="text-lg text-gray-600 dark:text-gray-300 max-w-2xl mx-auto">
                    Para que la búsqueda funcione al máximo, necesitamos que más familias reporten avistamientos frescos y confiables de mascotas en la calle. Así construimos una <span class="font-semibold text-orange-600 dark:text-orange-500">comunidad de confianza</span>.
                </p>
            </div>

            <div class="grid sm:grid-cols-3 gap-8">
                {{-- Community card 1 --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-8 border border-gray-200 dark:border-gray-700 text-center hover:-translate-y-2 hover:shadow-2xl hover:border-orange-300 dark:hover:border-orange-700 transition-all duration-300"
                     :class="step5 ? 'translate-y-0 opacity-100' : 'translate-y-12 opacity-0'"
                     class="transition-all duration-500 delay-300">
                    <div class="w-16 h-16 bg-orange-100 dark:bg-orange-900/30 rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4 group-hover:scale-110 transition-transform duration-300">
                        👀
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Reportá avistamientos</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Si ves una mascota sola en la calle, reportala. Tu avistaje puede ser la pieza que falta para un reencuentro.
                    </p>
                </div>

                {{-- Community card 2 --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-8 border border-gray-200 dark:border-gray-700 text-center hover:-translate-y-2 hover:shadow-2xl hover:border-green-300 dark:hover:border-green-700 transition-all duration-300"
                     :class="step5 ? 'translate-y-0 opacity-100' : 'translate-y-12 opacity-0'"
                     class="transition-all duration-500 delay-500">
                    <div class="w-16 h-16 bg-green-100 dark:bg-green-900/30 rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4">
                        📸
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Compartí fotos claras</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Información fresca y confiable hace la diferencia. Cuanto más clara, mejor funciona la búsqueda.
                    </p>
                </div>

                {{-- Community card 3 --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-8 border border-gray-200 dark:border-gray-700 text-center hover:-translate-y-2 hover:shadow-2xl hover:border-blue-300 dark:hover:border-blue-700 transition-all duration-300"
                     :class="step5 ? 'translate-y-0 opacity-100' : 'translate-y-12 opacity-0'"
                     class="transition-all duration-500 delay-700">
                    <div class="w-16 h-16 bg-blue-100 dark:bg-blue-900/30 rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4">
                        🤝
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Sumá tu granito</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Cada persona que participa fortalece la red. Más ojos en la calle, más chances de un final feliz.
                    </p>
                </div>
            </div>
        </div>

        {{-- Gatherings & Registration --}}
        <div class="bg-gradient-to-r from-gray-900 to-gray-800 dark:from-gray-950 dark:to-gray-900 py-24"
             data-step="stepGatherings">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid md:grid-cols-2 gap-12 items-center">
                    <div :class="stepGatherings ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out">
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-purple-500/20 rounded-full text-purple-400 text-sm font-semibold mb-4">
                            Agrupaciones
                        </div>
                        <h2 class="text-3xl sm:text-4xl font-bold text-white mb-4">
                            Para rescatistas, grupos y agrupaciones
                        </h2>
                        <p class="text-lg text-gray-400 mb-6">
                            Si sos parte de un grupo de búsqueda, una agrupación de rescate o una red vecinal, podés <span class="text-orange-400 font-semibold">registrar tu agrupación</span> en la plataforma. Así tu equipo puede seguir de cerca los casos que ya están ayudando, con todas las herramientas que ofrecemos.
                        </p>
                        <p class="text-lg text-gray-400 mb-6">
                            La plataforma y sus herramientas <span class="text-orange-400 font-semibold">no son para unos pocos, son para todos</span>. Rescatistas, voluntarios, familias, vecinos: todos pueden usar Misión Mascota para organizar mejor la búsqueda de mascotas perdidas.
                        </p>

                        <ul class="space-y-4 mb-8">
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-purple-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-white">Registrá tu agrupación</p>
                                    <p class="text-sm text-gray-400">Dale visibilidad a tu grupo y accedé a herramientas para coordinar búsquedas de forma más eficiente.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-purple-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-white">Seguí los casos que ya ayudás</p>
                                    <p class="text-sm text-gray-400">Vinculá los casos existentes a tu agrupación para hacer seguimiento y recibir novedades.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-purple-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-white">Sumá miembros a tu equipo</p>
                                    <p class="text-sm text-gray-400">Invitá a otros rescatistas y voluntarios a unirse a tu agrupación dentro de la plataforma.</p>
                                </div>
                            </li>
                        </ul>

                        <a href="{{ route('gatherings.index') }}"
                           class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-purple-500 to-purple-600 hover:from-purple-600 hover:to-purple-700 text-white font-semibold rounded-xl shadow-lg hover:shadow-xl hover:scale-105 transition-all duration-300">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            Ver agrupaciones
                        </a>
                    </div>

                    <div class="flex justify-center"
                         :class="stepGatherings ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out delay-200">
                        <div class="space-y-5 max-w-sm w-full">
                            {{-- Registration importance card --}}
                            <div class="bg-gradient-to-br from-orange-500/10 to-amber-500/10 rounded-2xl p-6 border border-orange-500/20"
                                 :class="stepGatherings ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                                 class="transition-all duration-500 delay-400">
                                <div class="flex items-center gap-3 mb-4">
                                    <div class="w-10 h-10 bg-orange-500/20 rounded-full flex items-center justify-center">
                                        <svg class="w-6 h-6 text-orange-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 1.944A11.954 11.954 0 012.166 5C2.056 5.649 2 6.319 2 7c0 5.225 3.34 9.67 8 11.317C14.66 16.67 18 12.225 18 7c0-.682-.057-1.35-.166-2.001A11.954 11.954 0 0110 1.944zM11 14a1 1 0 11-2 0 1 1 0 012 0zm0-7a1 1 0 10-2 0v3a1 1 0 102 0V7z" clip-rule="evenodd"/>
                                        </svg>
                                    </div>
                                    <h3 class="text-lg font-bold text-orange-400">¿Por qué registrarse?</h3>
                                </div>
                                <p class="text-gray-400 mb-4">
                                    El registro es la única forma de garantizar una <span class="text-orange-400 font-semibold">comunidad de confianza</span>. Necesitamos saber quién está detrás de cada reporte y cada mensaje para proteger tanto a las familias como a las mascotas.
                                </p>
                                <ul class="space-y-2">
                                    <li class="flex items-center gap-2 text-sm text-gray-300">
                                        <svg class="w-4 h-4 text-green-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        Evita reportes falsos o malintencionados
                                    </li>
                                    <li class="flex items-center gap-2 text-sm text-gray-300">
                                        <svg class="w-4 h-4 text-green-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        Permite contacto seguro entre usuarios
                                    </li>
                                    <li class="flex items-center gap-2 text-sm text-gray-300">
                                        <svg class="w-4 h-4 text-green-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        Te permite hacer seguimiento de tu caso
                                    </li>
                                    <li class="flex items-center gap-2 text-sm text-gray-300">
                                        <svg class="w-4 h-4 text-green-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        Protege a la comunidad de estafas
                                    </li>
                                </ul>
                            </div>

                            {{-- Register CTA --}}
                            @guest
                            <a href="{{ url('/register') }}"
                               class="flex items-center gap-4 p-4 bg-indigo-500/10 rounded-xl border border-indigo-500/30 hover:bg-indigo-500/20 transition-all duration-300"
                               :class="stepGatherings ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                               class="transition-all duration-500 delay-700">
                                <div class="w-12 h-12 bg-indigo-500 rounded-xl flex items-center justify-center text-white flex-shrink-0">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-white">Crear mi cuenta</p>
                                    <p class="text-sm text-gray-400">Registrate gratis y sumate a la comunidad</p>
                                </div>
                                <svg class="w-5 h-5 text-gray-400 ml-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                            @endguest
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Step 6: Stay in Touch --}}
        <div class="bg-gradient-to-br from-orange-50 via-white to-amber-50 dark:from-gray-800 dark:via-gray-900 dark:to-gray-800 py-24"
             data-step="step6">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid md:grid-cols-2 gap-12 items-center">
                    <div :class="step6 ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out">
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-orange-100 dark:bg-orange-900/30 rounded-full text-orange-700 dark:text-orange-400 text-sm font-semibold mb-4">
                            Compromiso
                        </div>
                        <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                            Mantené el contacto semanal
                        </h2>
                        <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                            Te pedimos que estés en contacto con nosotros semanalmente a través de @if(config('biz.whatsapp_channel.enabled'))nuestro canal de WhatsApp y @endif nuestro grupo de Telegram. Así vemos el compromiso de cada familia con la búsqueda, y <span class="font-semibold text-orange-600 dark:text-orange-500">nosotros los vamos a acompañar</span>.
                        </p>

                        <div class="space-y-4">
                            {{-- WhatsApp --}}
                            @if(config('biz.whatsapp_channel.enabled'))
                            @auth
                            <a href="{{ config('biz.whatsapp_channel.url') }}" target="_blank"
                               class="flex items-center gap-4 p-4 bg-white dark:bg-gray-800 rounded-xl shadow-md border border-gray-200 dark:border-gray-700 hover:border-green-300 dark:hover:border-green-700 hover:-translate-y-0.5 transition-all duration-300">
                                <div class="w-12 h-12 bg-green-500 rounded-xl flex items-center justify-center text-white text-xl flex-shrink-0">
                                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white">WhatsApp</p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Canal de comunicación directa</p>
                                </div>
                                <svg class="w-5 h-5 text-gray-400 ml-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                            @else
                            <div class="flex items-center gap-4 p-4 bg-white dark:bg-gray-800 rounded-xl shadow-md border border-gray-200 dark:border-gray-700 opacity-75">
                                <div class="w-12 h-12 bg-green-500 rounded-xl flex items-center justify-center text-white text-xl flex-shrink-0">
                                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white">WhatsApp</p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400"><a href="{{ url('/login') }}" class="text-orange-600 dark:text-orange-400 hover:underline">Iniciá sesión</a> para acceder al canal</p>
                                </div>
                            </div>
                            @endauth
                            @endif

                            {{-- Telegram --}}
                            @if(config('services.telegram-bot-api.community_group_url'))
                            @auth
                            <a href="{{ config('services.telegram-bot-api.community_group_url') }}" target="_blank"
                               class="flex items-center gap-4 p-4 bg-white dark:bg-gray-800 rounded-xl shadow-md border border-gray-200 dark:border-gray-700 hover:border-blue-300 dark:hover:border-blue-700 hover:-translate-y-0.5 transition-all duration-300">
                                <div class="w-12 h-12 bg-gradient-to-br from-blue-400 to-blue-600 rounded-xl flex items-center justify-center text-white text-xl flex-shrink-0">
                                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.479.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white">Telegram</p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Grupo comunitario de apoyo</p>
                                </div>
                                <svg class="w-5 h-5 text-gray-400 ml-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                            @else
                            <div class="flex items-center gap-4 p-4 bg-white dark:bg-gray-800 rounded-xl shadow-md border border-gray-200 dark:border-gray-700 opacity-75">
                                <div class="w-12 h-12 bg-gradient-to-br from-blue-400 to-blue-600 rounded-xl flex items-center justify-center text-white text-xl flex-shrink-0">
                                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.479.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white">Telegram</p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400"><a href="{{ url('/login') }}" class="text-orange-600 dark:text-orange-400 hover:underline">Iniciá sesión</a> para acceder al grupo</p>
                                </div>
                            </div>
                            @endauth
                            @endif
                        </div>
                    </div>

                    <div class="flex justify-center"
                         :class="step6 ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out delay-300">
                        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-8 border border-gray-200 dark:border-gray-700 max-w-sm animate-float-slow">
                            <div class="flex items-center gap-3 mb-6">
                                <div class="w-3 h-3 bg-green-500 rounded-full animate-pulse"></div>
                                <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Seguimiento activo</span>
                            </div>
                            <div class="space-y-4">
                                <div class="flex items-center gap-3 p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                                    <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                    <span class="text-sm text-green-800 dark:text-green-200">Semana 1 - Contacto inicial</span>
                                </div>
                                <div class="flex items-center gap-3 p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                                    <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                    <span class="text-sm text-green-800 dark:text-green-200">Semana 2 - Actualización</span>
                                </div>
                                <div class="flex items-center gap-3 p-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg">
                                    <div class="w-5 h-5 border-2 border-orange-400 rounded-full flex-shrink-0 animate-pulse"></div>
                                    <span class="text-sm text-orange-800 dark:text-orange-200">Semana 3 - Seguimiento...</span>
                                </div>
                                <div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                    <div class="w-5 h-5 border-2 border-gray-300 dark:border-gray-600 rounded-full flex-shrink-0"></div>
                                    <span class="text-sm text-gray-500 dark:text-gray-400">Semana 4</span>
                                </div>
                            </div>
                            <p class="mt-4 text-xs text-gray-500 dark:text-gray-400 text-center">
                                Tu compromiso impulsa la búsqueda
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Step 7: Small Contribution --}}
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-24"
             data-step="step7">
            <div class="max-w-3xl mx-auto text-center"
                 :class="step7 ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                 class="transition-all duration-700">
                <div class="inline-flex items-center gap-2 px-3 py-1 bg-orange-100 dark:bg-orange-900/30 rounded-full text-orange-700 dark:text-orange-400 text-sm font-semibold mb-4">
                    Colaboración
                </div>
                <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                    Voluntarios con un sueño en común
                </h2>
                <p class="text-lg text-gray-600 dark:text-gray-300 mb-8">
                    No somos una empresa ni una gran organización. Somos un <span class="font-semibold text-orange-600 dark:text-orange-500">equipo de voluntarios que ama a los animales</span> y da lo mejor de sí para que vuelvan a casa. Todo nuestro servicio es <span class="font-semibold text-orange-600 dark:text-orange-500">gratuito</span>. Lo que más nos importa es tu mascota.
                </p>

                <div class="grid sm:grid-cols-2 gap-6 mb-8">
                    <div class="p-6 bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 hover:-translate-y-1 hover:shadow-xl hover:border-orange-300 dark:hover:border-orange-700 transition-all duration-300"
                         :class="step7 ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                         class="transition-all duration-500 delay-300">
                        <div class="text-3xl mb-3">🐖</div>
                        <h3 class="font-bold text-gray-900 dark:text-white mb-2">Sin costo</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Publicar, buscar y usar las herramientas no cuesta nada. Si querés, podés donar para sostener la plataforma.
                        </p>
                    </div>
                    <div class="p-6 bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 hover:-translate-y-1 hover:shadow-xl hover:border-orange-300 dark:hover:border-orange-700 transition-all duration-300"
                         :class="step7 ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                         class="transition-all duration-500 delay-500">
                        <div class="text-3xl mb-3">🤗</div>
                        <h3 class="font-bold text-gray-900 dark:text-white mb-2">Siempre cerca</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Si tenés una situación particular, contactanos. Lo primero siempre es la mascota.
                        </p>
                    </div>
                </div>
            </div>
        </div>
        {{-- Still Not Sure / Trust Section --}}
        <div class="bg-gradient-to-br from-slate-50 via-gray-50 to-slate-100 dark:from-gray-800 dark:via-gray-900 dark:to-gray-800 py-24"
             data-step="stepTrust">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid md:grid-cols-2 gap-12 items-center">
                    <div :class="stepTrust ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out">
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-slate-200 dark:bg-slate-700 rounded-full text-slate-700 dark:text-slate-300 text-sm font-semibold mb-4">
                            Es válido dudar
                        </div>
                        <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                            ¿Todavía no confiás?
                        </h2>
                        <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                            Te entendemos. Son tiempos difíciles y en internet es complicado saber en quién confiar. Sobre todo cuando estás pasando por un momento tan vulnerable como perder a tu mascota. <span class="font-semibold text-orange-600 dark:text-orange-500">No te pedimos fe ciega</span>, te pedimos una oportunidad de mostrarte quiénes somos.
                        </p>
                        <p class="text-lg text-gray-600 dark:text-gray-300 mb-6">
                            Te invitamos a escribirnos por WhatsApp. Preguntanos lo que quieras: cómo funciona, quiénes somos, qué hacemos con tus datos, cuánto cuesta. <span class="font-semibold text-orange-600 dark:text-orange-500">Respondemos personalmente</span>. Y si con eso no alcanza, podemos hablar por teléfono. Sí, somos personas reales del otro lado.
                        </p>

                        <div class="space-y-4">
                            @if(config('biz.whatsapp_support_phone'))
                            <a href="https://wa.me/{{ config('biz.whatsapp_support_phone') }}?text={{ urlencode('Hola, tengo dudas sobre cómo funciona Misión Mascota') }}"
                               target="_blank"
                               class="flex items-center gap-4 p-4 bg-white dark:bg-gray-800 rounded-xl shadow-md border-2 border-green-200 dark:border-green-800 hover:border-green-400 dark:hover:border-green-600 hover:-translate-y-0.5 hover:shadow-lg transition-all duration-300">
                                <div class="w-12 h-12 bg-green-500 rounded-xl flex items-center justify-center text-white flex-shrink-0 shadow-md">
                                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                </div>
                                <div class="flex-1">
                                    <p class="font-bold text-gray-900 dark:text-white">Escribinos por WhatsApp</p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Respondemos personalmente todas tus dudas</p>
                                </div>
                                <svg class="w-5 h-5 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                            @endif

                            <div class="flex items-center gap-4 p-4 bg-white dark:bg-gray-800 rounded-xl shadow-md border-2 border-blue-200 dark:border-blue-800">
                                <div class="w-12 h-12 bg-blue-500 rounded-xl flex items-center justify-center text-white flex-shrink-0 shadow-md">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                </div>
                                <div class="flex-1">
                                    <p class="font-bold text-gray-900 dark:text-white">¿Preferís hablar por teléfono?</p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Sí, somos humanos. Escribinos y coordinamos una llamada.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-center"
                         :class="stepTrust ? 'translate-x-0 opacity-100' : 'translate-x-12 opacity-0'"
                         class="transition-all duration-700 ease-out delay-200">
                        <div class="relative max-w-sm w-full">
                            {{-- Trust building card --}}
                            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-8 border border-gray-200 dark:border-gray-700 animate-float-slow">
                                <div class="text-center mb-6">
                                    <div class="w-16 h-16 bg-gradient-to-br from-slate-100 to-gray-200 dark:from-gray-700 dark:to-gray-600 rounded-full flex items-center justify-center text-3xl mx-auto mb-3 shadow-inner">
                                        🤝
                                    </div>
                                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">Confianza que se construye</h3>
                                </div>

                                <div class="space-y-4">
                                    <div class="flex items-start gap-3"
                                         :class="stepTrust ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-300">
                                        <div class="w-8 h-8 bg-green-100 dark:bg-green-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                            <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900 dark:text-white">Respondemos en persona</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">No somos un bot, ni un formulario</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3"
                                         :class="stepTrust ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-500">
                                        <div class="w-8 h-8 bg-green-100 dark:bg-green-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                            <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900 dark:text-white">Sin compromisos</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Preguntá antes de decidir, sin presión</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3"
                                         :class="stepTrust ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-700">
                                        <div class="w-8 h-8 bg-green-100 dark:bg-green-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                            <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900 dark:text-white">Llamada telefónica</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Si necesitás escuchar una voz, estamos</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3"
                                         :class="stepTrust ? 'translate-x-0 opacity-100' : '-translate-x-4 opacity-0'"
                                         class="transition-all duration-500 delay-[900ms]">
                                        <div class="w-8 h-8 bg-green-100 dark:bg-green-900/40 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                                            <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900 dark:text-white">Nunca pedimos datos sensibles</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Ni claves, ni códigos, ni transferencias</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- Testimonials --}}
        @if($testimonials->isNotEmpty())
        <div class="bg-gradient-to-br from-amber-50 via-orange-50 to-yellow-50 dark:from-gray-800 dark:via-gray-900 dark:to-gray-800 py-24"
             data-step="stepTestimonials">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-12"
                     :class="stepTestimonials ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                     class="transition-all duration-700 ease-out">
                    <div class="inline-flex items-center gap-2 px-3 py-1 bg-amber-100 dark:bg-amber-900/30 rounded-full text-amber-700 dark:text-amber-400 text-sm font-semibold mb-4">
                        Quienes ya confiaron
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                        Lo que dicen las familias
                    </h2>
                    <p class="text-lg text-gray-600 dark:text-gray-300 max-w-2xl mx-auto">
                        Estas son palabras reales de personas que pasaron por lo mismo que vos.
                    </p>
                </div>

                <div class="grid md:grid-cols-3 gap-8">
                    @foreach($testimonials as $index => $testimonial)
                    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6 hover:-translate-y-1 hover:shadow-xl hover:border-amber-300 dark:hover:border-amber-700 transition-all duration-300"
                         :class="stepTestimonials ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                         style="transition-delay: {{ 200 + ($index * 200) }}ms;">
                        {{-- Quote icon --}}
                        <div class="absolute -top-4 left-6">
                            <div class="w-8 h-8 bg-amber-400 dark:bg-amber-500 rounded-full flex items-center justify-center shadow-md">
                                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983z"/>
                                </svg>
                            </div>
                        </div>

                        {{-- Hearts --}}
                        @if($testimonial->rating)
                        <div class="flex gap-1 mb-4 mt-2">
                            @for($i = 1; $i <= 5; $i++)
                            <svg class="w-4 h-4 {{ $i <= $testimonial->rating ? 'text-rose-400' : 'text-gray-300 dark:text-gray-600' }}" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                            </svg>
                            @endfor
                        </div>
                        @endif

                        {{-- Message --}}
                        <p class="text-gray-600 dark:text-gray-300 text-sm leading-relaxed mb-6 italic">
                            "{{ $testimonial->public_message }}"
                        </p>

                        {{-- Author --}}
                        <div class="flex items-center justify-between pt-4 border-t border-gray-100 dark:border-gray-700">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gradient-to-br from-amber-200 to-orange-200 dark:from-amber-800 dark:to-orange-800 rounded-full flex items-center justify-center flex-shrink-0">
                                    <span class="text-sm font-bold text-amber-800 dark:text-amber-200">{{ mb_strtoupper(mb_substr($testimonial->person_name, 0, 1)) }}</span>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $testimonial->person_name }}</p>
                                    @if($testimonial->pet_name)
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Mascota: {{ $testimonial->pet_name }}</p>
                                    @endif
                                </div>
                            </div>
                            @if($testimonial->case_number)
                            <div class="flex-shrink-0 px-2.5 py-1 bg-gradient-to-r from-indigo-500 to-indigo-600 dark:from-indigo-600 dark:to-indigo-700 rounded-lg shadow-sm">
                                <p class="text-[10px] font-bold text-indigo-200 uppercase tracking-wider leading-none">MMN</p>
                                <p class="text-sm font-extrabold text-white leading-tight tracking-wide">{{ $testimonial->case_number }}</p>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

    </section>

    @include('widgets.marquee.index')

    {{-- Final CTA --}}
    <section class="relative bg-gradient-to-br from-orange-500 to-amber-500 dark:from-orange-600 dark:to-amber-600 py-20 overflow-hidden">
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-2xl animate-float-slow"></div>
            <div class="absolute -bottom-20 -left-20 w-60 h-60 bg-white/10 rounded-full blur-2xl animate-float-delay"></div>
        </div>

        <div class="relative max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center" x-data="{ show: false }" x-init="
            const obs = new IntersectionObserver(([e]) => { if (e.isIntersecting) { show = true; obs.disconnect(); } }, { threshold: 0.3 });
            $nextTick(() => obs.observe($el));
        ">
            <h2 class="text-3xl sm:text-4xl font-extrabold text-white mb-6 transition-all duration-700"
                :class="show ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'">
                El reencuentro empieza con un primer paso
            </h2>
            <p class="text-xl text-orange-100 mb-10 max-w-xl mx-auto transition-all duration-700 delay-200"
               :class="show ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'">
                No tenés que hacer esto solo/a. Publicá tu caso y sumá nuestras herramientas a tu búsqueda. Si viste una mascota en la calle, tu reporte puede ser el que cambie todo.
            </p>

            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                @auth
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center justify-center px-8 py-4 bg-white text-orange-600 font-bold rounded-xl shadow-xl hover:shadow-2xl hover:scale-105 transition-all duration-300 text-lg">
                    <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    Ir a mi panel
                </a>
                @else
                <a href="{{ url('/register') }}"
                   class="inline-flex items-center justify-center px-8 py-4 bg-white text-orange-600 font-bold rounded-xl shadow-xl hover:shadow-2xl hover:scale-105 transition-all duration-300 text-lg">
                    <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                    Registrarme para publicar
                </a>
                @endauth
                <a href="{{ route('quick-sighting.create') }}"
                   class="inline-flex items-center justify-center px-8 py-4 bg-transparent text-white font-bold rounded-xl border-2 border-white/50 hover:border-white hover:bg-white/10 transition-all duration-300 text-lg">
                    <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    Reportar avistamiento
                </a>
            </div>
        </div>
    </section>
</div>

@endsection

@push('scripts')
<script @cspNonce>
    document.addEventListener('alpine:init', () => {
        Alpine.data('stepsAnimator', () => ({
            step1: false,
            stepMMN: false,
            step2: false,
            stepGeo: false,
            stepTeam: false,
            stepSecurity: false,
            stepUrgency: false,
            step3: false,
            stepRenewal: false,
            stepReunion: false,
            step4: false,
            step5: false,
            stepGatherings: false,
            step6: false,
            step7: false,
            stepTrust: false,
            stepTestimonials: false,
            init() {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const step = entry.target.dataset.step;
                            if (step) {
                                this[step] = true;
                            }
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.3 });

                this.$nextTick(() => {
                    this.$root.querySelectorAll('[data-step]').forEach(el => {
                        observer.observe(el);
                    });
                });
            }
        }));
    });
</script>
@endpush
