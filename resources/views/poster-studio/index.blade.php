@extends('layouts.landing')

@section('title', 'Generá un cartel para tu mascota - Misión Mascota')

@push('head')
    <style @cspNonce>[x-cloak] { display: none !important; }</style>
    @if (config('recaptcha.enabled'))
        <script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>
    @endif
@endpush

@section('content')
    <div x-data="posterStudio({
            templates: @js($templates),
            csrf: @js(csrf_token()),
            generateUrl: @js(route('poster-studio.generate')),
            refineUrl: @js(route('poster-studio.refine')),
            provinces: @js($provinces),
            prefillUrl: @js(auth()->user()?->can('system') ? route('poster-studio.prefill', ['pet' => '__MMN__']) : null),
            limitReached: @js($limitReached),
            communityUrl: @js(config('services.telegram-bot-api.community_group_url')),
            whatsappUrl: @js(config('biz.whatsapp_support_phone') ? 'https://wa.me/'.config('biz.whatsapp_support_phone') : null),
        })"
         class="min-h-screen bg-gray-50 dark:bg-gray-900 pb-16">

        <div class="bg-gradient-to-r from-emerald-500 to-emerald-600 text-white">
            <div class="max-w-3xl mx-auto px-4 py-2 flex items-center justify-between gap-3 text-[13px]">
                <span class="font-semibold uppercase tracking-wide">Generador de carteles</span>
                <div class="flex items-center gap-4">
                    <a href="{{ route('autogestion') }}"
                       class="inline-flex items-center gap-1.5 font-semibold hover:underline">
                        Autogestion
                    </a>
                    @if(config('biz.whatsapp_support_phone'))
                    <a href="https://wa.me/{{ config('biz.whatsapp_support_phone') }}"
                       class="inline-flex items-center gap-1.5 font-semibold hover:underline">
                        ¿Asistencia por WhatsApp?
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4">
                            <path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.586-5.946C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 018.413 3.488 11.824 11.824 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24z"/>
                        </svg>
                    </a>
                    @endif
                </div>
            </div>
        </div>

        <header class="max-w-3xl mx-auto px-4 pt-10 pb-6 text-center">
            <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                Generador de Cartel de Mascota para Redes en un minuto
            </h1>
            <p class="mt-3 text-base sm:text-lg text-gray-600 dark:text-gray-300">
                Subí fotos, escribí los datos y descargá tu cartel para Instagram, Facebook y WhatsApp. Gratis.
            </p>
            <p class="mt-3 text-base sm:text-lg text-gray-600 dark:text-gray-300 font-bold">
                Argentina
            </p>
        </header>

        <main class="max-w-3xl mx-auto px-4 space-y-6">
            @can('system')
                <section class="bg-amber-50 dark:bg-amber-900/20 rounded-2xl border-2 border-dashed border-amber-300 dark:border-amber-700 p-5 sm:p-6">
                    <h2 class="text-sm font-bold text-amber-800 dark:text-amber-300 uppercase tracking-wide">
                        Admin · Precargar desde MMN
                    </h2>
                    <p class="mt-1 text-sm text-amber-700 dark:text-amber-400">
                        Ingresá un MMN para completar el formulario con los datos del caso.
                    </p>
                    <div class="mt-3 flex gap-2">
                        <input type="number" min="1" inputmode="numeric" x-model="prefillMmn"
                               @keydown.enter.prevent="loadFromMmn()" placeholder="1234"
                               class="w-full rounded-xl border-amber-300 dark:border-amber-700 dark:bg-gray-700 dark:text-white px-4 py-3 shadow-sm focus:border-amber-500 focus:ring-amber-500 transition">
                        <button type="button" @click="loadFromMmn()"
                                :disabled="prefilling || !String(prefillMmn || '').trim()"
                                :class="(prefilling || !String(prefillMmn || '').trim())
                                    ? 'bg-amber-300 dark:bg-amber-800 text-amber-700 dark:text-amber-300 cursor-not-allowed'
                                    : 'bg-amber-600 hover:bg-amber-700 text-white'"
                                class="flex-shrink-0 rounded-xl px-5 py-3 font-extrabold transition">
                            <span x-text="prefilling ? 'Cargando...' : 'Cargar'"></span>
                        </button>
                    </div>
                    <p x-show="prefillError" x-text="prefillError" x-cloak
                       class="mt-2 text-sm font-semibold text-red-600 dark:text-red-400"></p>
                    <p x-show="prefillLoaded" x-cloak
                       class="mt-2 text-sm font-semibold text-emerald-700 dark:text-emerald-400">
                        ✓ Formulario precargado con el caso MMN <span x-text="form.mmn"></span>.
                    </p>
                    <p x-show="prefillNote" x-text="prefillNote" x-cloak
                       class="mt-2 text-sm font-semibold text-amber-700 dark:text-amber-400"></p>
                </section>
            @endcan

            <section x-data="{ showExample: true }"
                     class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
                <button type="button" @click="showExample = !showExample"
                        class="w-full flex items-center justify-between px-5 sm:px-6 py-4 text-left">
                    <span class="text-sm font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                        Así queda tu cartel
                    </span>
                    <svg :class="showExample ? 'rotate-180' : ''" class="w-4 h-4 text-gray-400 transition-transform"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="showExample" x-collapse class="px-5 sm:px-6 pb-5 sm:pb-6">
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">
                        Cada foto genera dos versiones listas para publicar. Este es un ejemplo del resultado:
                    </p>
                    <div class="grid grid-cols-2 gap-4">
                        <figure>
                            <img src="{{ asset('img/poster-studio/ejemplo-cuadrado.jpg') }}"
                                 alt="Ejemplo de cartel cuadrado para feed"
                                 loading="lazy"
                                 class="w-full rounded-lg shadow border border-gray-200 dark:border-gray-700">
                            <figcaption class="mt-2 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase text-center">
                                Cuadrado (feed)
                            </figcaption>
                        </figure>
                        <figure>
                            <img src="{{ asset('img/poster-studio/ejemplo-vertical.jpg') }}"
                                 alt="Ejemplo de cartel vertical para historia o reel"
                                 loading="lazy"
                                 class="w-full rounded-lg shadow border border-gray-200 dark:border-gray-700">
                            <figcaption class="mt-2 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase text-center">
                                Vertical (historia / reel)
                            </figcaption>
                        </figure>
                    </div>
                </div>
            </section>

            @guest
                <section class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-emerald-200 dark:border-emerald-800 p-6 sm:p-8 text-center">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="h-7 w-7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
                        </svg>
                    </span>
                    <h2 class="mt-4 text-xl font-extrabold text-gray-900 dark:text-white">
                        El generador de carteles es para usuarios registrados
                    </h2>
                    <p class="mt-2 text-base text-gray-600 dark:text-gray-300">
                        Creá tu cuenta gratis o ingresá para generar carteles listos para Instagram, Facebook y WhatsApp.
                    </p>
                    <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
                        <a href="{{ route('register') }}"
                           class="w-full sm:w-auto rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold px-6 py-3 transition">
                            Registrarme gratis
                        </a>
                        <a href="{{ route('login') }}"
                           class="w-full sm:w-auto rounded-xl border border-gray-300 dark:border-gray-600 text-gray-800 dark:text-gray-100 font-semibold px-6 py-3 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                            Ya tengo cuenta
                        </a>
                    </div>
                </section>
            @endguest

            @auth
            @unless ($hasPost)
                <section class="rounded-2xl border border-sky-300 dark:border-sky-700 bg-sky-50 dark:bg-sky-900/20 p-5 sm:p-6">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-sky-100 dark:bg-sky-500/10 text-sky-600 dark:text-sky-300">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="h-6 w-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold text-sky-900 dark:text-sky-200">
                                Todavía no tenés un reporte publicado
                            </h2>
                            <p class="mt-1 text-sm text-sky-900/90 dark:text-sky-200/90">
                                El cartel sirve para difundir en redes, pero <strong>no inicia una búsqueda</strong>.
                                Publicá tu reporte en Misión Mascota para mantener la búsqueda activa: aparecés en la cartelera,
                                el sistema compara automáticamente con mascotas perdidas y encontradas, y recibís avisos de posibles coincidencias.
                            </p>
                            <a href="{{ route('autogestion') }}"
                               class="mt-3 inline-flex items-center gap-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-extrabold px-5 py-2.5 transition">
                                Publicar mi reporte
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </section>
            @endunless

            <section class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-5 sm:p-6">
                <h2 class="text-sm font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-3">
                    1. Tipo de cartel
                </h2>
                <div class="grid grid-cols-3 gap-3">
                    <template x-for="t in templates" :key="t.value">
                        <button type="button"
                                @click="selectTemplate(t.value)"
                                :class="form.template === t.value
                                    ? 'ring-4 ring-offset-2 ring-offset-white dark:ring-offset-gray-800 scale-[1.02]'
                                    : 'opacity-75 hover:opacity-100'"
                                :style="`background-color: ${t.palette.primary}; --tw-ring-color: ${t.palette.primary};`"
                                class="text-white font-extrabold text-sm sm:text-base rounded-xl py-4 transition transform">
                            <span x-text="t.label"></span>
                        </button>
                    </template>
                </div>
                <div x-show="currentTemplate?.intent"
                     class="mt-3 flex items-start gap-2 rounded-lg bg-gray-50 dark:bg-gray-700/40 border border-gray-200 dark:border-gray-700 p-3">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                         :style="`color: ${currentTemplate?.palette.primary}`"
                         class="w-5 h-5 flex-shrink-0 mt-0.5">
                        <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm8.706-1.442c1.146-.573 2.437.463 2.126 1.706l-.709 2.836.042-.02a.75.75 0 01.67 1.34l-.04.022c-1.147.573-2.438-.463-2.127-1.706l.71-2.836-.042.02a.75.75 0 11-.671-1.34l.041-.022zM12 9a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/>
                    </svg>
                    <p class="text-sm text-gray-700 dark:text-gray-200" x-text="currentTemplate?.intent"></p>
                </div>
            </section>

            <section class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-5 sm:p-6">
                <h2 class="text-sm font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-3">
                    2. Foto <span class="font-normal text-gray-400">(hasta 3 fotos)</span>
                </h2>
                <label @dragover.prevent="dragging = true"
                       @dragleave.prevent="dragging = false"
                       @drop.prevent="onPhotosDrop($event)"
                       :class="dragging
                           ? 'border-orange-500 bg-orange-50 dark:bg-orange-900/20'
                           : 'border-gray-300 dark:border-gray-600 hover:border-orange-400 hover:bg-orange-50/60 dark:hover:bg-orange-900/10'"
                       class="flex flex-col items-center justify-center gap-2 w-full cursor-pointer rounded-xl border-2 border-dashed px-6 py-8 text-center transition">
                    <input type="file" accept="image/jpeg,image/png,image/webp" multiple
                           @change="onPhotosChange($event)"
                           class="sr-only">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                         stroke-width="1.8" stroke="currentColor" class="w-10 h-10 text-orange-500">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 7.5 12 3m0 0L7.5 7.5M12 3v13.5"/>
                    </svg>
                    <span class="text-base font-bold text-gray-800 dark:text-gray-100"
                          x-text="photos.length > 0
                              ? `${photos.length} foto${photos.length > 1 ? 's' : ''} seleccionada${photos.length > 1 ? 's' : ''} — tocá para cambiar`
                              : 'Subí acá las fotos de tu mascota'"></span>
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        Tocá para elegir desde tu celular o computadora, o arrastrá las fotos hasta acá
                    </span>
                    <span class="mt-1 inline-flex items-center gap-2 rounded-lg bg-orange-600 px-5 py-2.5 text-sm font-extrabold text-white shadow-sm">
                        Elegir fotos
                    </span>
                    <span class="text-xs text-gray-400">Hasta 3 fotos · JPG, PNG o WEBP</span>
                </label>
                <div class="mt-2 flex items-start gap-2 rounded-lg bg-gray-50 dark:bg-gray-700/40 border border-gray-200 dark:border-gray-700 p-3">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5 flex-shrink-0 mt-0.5 text-gray-400">
                        <path fill-rule="evenodd" d="M1.5 6a2.25 2.25 0 0 1 2.25-2.25h16.5A2.25 2.25 0 0 1 22.5 6v12a2.25 2.25 0 0 1-2.25 2.25H3.75A2.25 2.25 0 0 1 1.5 18V6zM3 16.06V18c0 .414.336.75.75.75h16.5A.75.75 0 0 0 21 18v-1.94l-2.69-2.689a1.5 1.5 0 0 0-2.12 0l-.88.879.97.97a.75.75 0 1 1-1.06 1.06l-5.16-5.159a1.5 1.5 0 0 0-2.12 0L3 16.061zm10.125-7.81a1.125 1.125 0 1 1 2.25 0 1.125 1.125 0 0 1-2.25 0z" clip-rule="evenodd"/>
                    </svg>
                    <p class="text-sm text-gray-700 dark:text-gray-200">
                        Subí hasta <strong>3 fotos</strong>, con <strong>una sola mascota por foto</strong> y <strong>sin texto encima</strong>. Vamos a generar un cartel por cada imagen.
                    </p>
                </div>
                <div x-show="optimizing" x-cloak
                     class="mt-2 flex items-center gap-2 text-sm font-semibold text-orange-600 dark:text-orange-400">
                    <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"></circle>
                        <path fill="currentColor" class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span>Optimizando las fotos para que suban más rápido…</span>
                </div>
                <div class="mt-4" x-show="photoPreviews.length > 0 && !optimizing">
                    <template x-for="(src, idx) in photoPreviews" :key="idx">
                        <div class="relative aspect-square max-w-xs overflow-hidden rounded-lg bg-gray-100 dark:bg-gray-700 cursor-crosshair"
                             @click="setFocusFromEvent($event, idx)">
                            <img :src="src" class="w-full h-full object-cover" alt=""
                                 @load="photoDims[idx] = { w: $event.target.naturalWidth, h: $event.target.naturalHeight }">
                            <div class="absolute pointer-events-none -translate-x-1/2 -translate-y-1/2"
                                 :style="`left: ${(focusPoints[idx]?.x ?? 0.5) * 100}%; top: ${(focusPoints[idx]?.y ?? 0.5) * 100}%;`">
                                <div class="w-7 h-7 rounded-full border-2 border-white shadow bg-black/20"></div>
                                <div class="absolute top-1/2 left-0 w-7 h-0.5 -translate-y-1/2 bg-white/90"></div>
                                <div class="absolute left-1/2 top-0 h-7 w-0.5 -translate-x-1/2 bg-white/90"></div>
                            </div>
                            <button type="button" @click="removePhoto(idx)"
                                    class="absolute top-1 right-1 bg-black/60 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs font-bold hover:bg-black/80">
                                ×
                            </button>
                        </div>
                    </template>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Tip: tocá la nariz de tu mascota en cada foto para fijar ahí el punto de enfoque. Así centramos mejor el recorte, sobre todo en formato cuadrado.</p>
                </div>
            </section>

            <section class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-5 sm:p-6">
                <h2 class="text-sm font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                    3. Datos
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Completá lo que sepas: solo la foto es obligatoria. Cuantos más datos, mejor queda el cartel.
                </p>
                <div class="mt-5 space-y-5">
                    <label class="block">
                        <span class="block text-sm font-semibold text-gray-800 dark:text-gray-200">
                            Nombre de la mascota
                            <span x-show="!currentTemplate?.requiresName" class="text-gray-400 font-normal">(opcional, si tenía chapita)</span>
                        </span>
                        <input type="text" x-model="form.name" maxlength="60" placeholder="Toby"
                               class="mt-1.5 w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 transition">
                    </label>

                    <div class="block">
                        <span class="block text-sm font-semibold text-gray-800 dark:text-gray-200">Sexo</span>
                        <div class="mt-1.5 grid grid-cols-3 gap-2">
                            <button type="button" @click="form.gender = (form.gender === 'F' ? null : 'F')"
                                    :class="form.gender === 'F'
                                        ? 'ring-2 ring-pink-500 bg-pink-100 dark:bg-pink-900/40 text-pink-700 dark:text-pink-300'
                                        : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600'"
                                    class="border border-gray-200 dark:border-gray-600 rounded-xl py-3 font-semibold flex items-center justify-center gap-2">
                                <span>♀</span><span>Hembra</span>
                            </button>
                            <button type="button" @click="form.gender = (form.gender === 'M' ? null : 'M')"
                                    :class="form.gender === 'M'
                                        ? 'ring-2 ring-blue-500 bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300'
                                        : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600'"
                                    class="border border-gray-200 dark:border-gray-600 rounded-xl py-3 font-semibold flex items-center justify-center gap-2">
                                <span>♂</span><span>Macho</span>
                            </button>
                            <button type="button" @click="form.gender = (form.gender === 'U' ? null : 'U')"
                                    :class="form.gender === 'U'
                                        ? 'ring-2 ring-gray-500 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-200'
                                        : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600'"
                                    class="border border-gray-200 dark:border-gray-600 rounded-xl py-3 font-semibold flex items-center justify-center gap-2">
                                <span>?</span><span>No sé</span>
                            </button>
                        </div>
                    </div>
                    <label class="block">
                        <span class="block text-sm font-semibold text-gray-800 dark:text-gray-200">Zona / Barrio y Ciudad</span>
                        <input type="text" x-model="form.zone" maxlength="80" placeholder="Palermo"
                               class="mt-1.5 w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 transition">
                    </label>
                    <label class="block">
                        <span class="block text-sm font-semibold text-gray-800 dark:text-gray-200">Provincia <span class="text-gray-400 font-normal">(opcional pero recomendado)</span></span>
                        <select x-model="form.province"
                                class="mt-1.5 w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 transition">
                            <option value="">— Elegí la provincia —</option>
                            <template x-for="prov in provinces" :key="prov">
                                <option :value="prov" x-text="prov"></option>
                            </template>
                        </select>
                        <div x-show="!form.province" x-cloak
                             class="mt-2 flex items-start gap-2 rounded-lg border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-900/30 p-3 text-sm text-amber-900 dark:text-amber-200">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5 flex-shrink-0 mt-0.5">
                                <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 0 1 .75.75v3.75a.75.75 0 0 1-1.5 0V9a.75.75 0 0 1 .75-.75zm0 8.25a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5z" clip-rule="evenodd"/>
                            </svg>
                            <span><strong>Sumá la provincia.</strong> Sin la provincia, mascoteros de otras zonas no van a saber si tu caso queda cerca y se pierde alcance.</span>
                        </div>
                    </label>
                    <label class="block">
                        <span class="block text-sm font-semibold text-gray-800 dark:text-gray-200"
                              x-text="currentTemplate?.dateLabel ?? 'Fecha'"></span>
                        <input type="date" x-model="form.date"
                               class="mt-1.5 w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 transition">
                    </label>
                    <label class="block">
                        <span class="block text-sm font-semibold text-gray-800 dark:text-gray-200">Teléfono / WhatsApp</span>
                        <input type="tel" x-model="form.phone" maxlength="40" placeholder="11-1234-5678"
                               class="mt-1.5 w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 transition">

                        <x-safety-warning x-show="(form.phone || '').trim().length > 0" x-cloak class="mt-2">
                            tu número de WhatsApp quedará visible públicamente en el cartel. Compartilo solo si te sentís cómodo/a y desconfiá de contactos sospechosos.
                        </x-safety-warning>
                    </label>
                    <label class="block">
                        <span class="block text-sm font-semibold text-gray-800 dark:text-gray-200">Cuenta de Instagram <span class="text-gray-400 font-normal">(opcional)</span></span>
                        <div class="mt-1.5 flex rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 shadow-sm overflow-hidden focus-within:ring-2 focus-within:ring-emerald-500 focus-within:border-emerald-500 transition">
                            <span class="inline-flex items-center px-3.5 text-gray-500 dark:text-gray-300 bg-gray-50 dark:bg-gray-600 font-semibold">@</span>
                            <input type="text" x-model="form.instagram" maxlength="80" placeholder="tuusuario"
                                   class="w-full border-0 bg-transparent dark:text-white px-4 py-3 focus:ring-0">
                        </div>
                    </label>
                    <div class="block" x-show="currentTemplate?.allowsReward" x-cloak>
                        <button type="button"
                                @click="showRewardField = !showRewardField"
                                class="inline-flex items-center gap-2 rounded-lg border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-900/30 px-4 py-2 text-sm font-semibold text-amber-900 dark:text-amber-200 hover:bg-amber-100 dark:hover:bg-amber-900/40 transition">
                            <span x-text="showRewardField ? 'Ocultar recompensa' : 'Agregar recompensa (opcional)'"></span>
                        </button>

                        <div x-show="showRewardField" x-cloak class="mt-3">
                            <label class="block">
                                <span class="block text-sm font-semibold text-gray-800 dark:text-gray-200">Recompensa <span class="text-gray-400 font-normal">(opcional)</span></span>
                                <input type="text" x-model="form.reward" maxlength="40" placeholder="$50.000"
                                       class="mt-1.5 w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 transition">
                            </label>

                            <x-safety-warning class="mt-2">
                                ofrecer una recompensa puede atraer estafadores. Verificá siempre la información y nunca pagues por adelantado; ante cualquier duda, escribinos por WhatsApp.
                            </x-safety-warning>
                        </div>
                    </div>
                    <div class="block">
                        <button type="button"
                                @click="showMmnField = !showMmnField"
                                class="inline-flex items-center gap-2 rounded-lg border border-sky-300 dark:border-sky-700 bg-sky-50 dark:bg-sky-900/30 px-4 py-2 text-sm font-semibold text-sky-900 dark:text-sky-200 hover:bg-sky-100 dark:hover:bg-sky-900/40 transition">
                            <span x-text="showMmnField ? 'Ocultar MMN' : 'Agregar MMN (opcional)'"></span>
                        </button>

                        <div x-show="showMmnField" x-cloak class="mt-3">
                            <label class="block">
                                <span class="block text-sm font-semibold text-gray-800 dark:text-gray-200">MMN <span class="text-gray-400 font-normal">(opcional)</span></span>
                                <input type="number" x-model="form.mmn" min="1" inputmode="numeric" placeholder="1234"
                                       class="mt-1.5 w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 transition">
                            </label>

                            <div class="mt-2 flex items-start gap-2 rounded-lg border border-sky-300 dark:border-sky-700 bg-sky-50 dark:bg-sky-900/30 p-3 text-sm text-sky-900 dark:text-sky-200">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5 flex-shrink-0 mt-0.5">
                                    <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zM12 8.25a.75.75 0 0 1 .75.75v3.75a.75.75 0 0 1-1.5 0V9a.75.75 0 0 1 .75-.75zm0 8.25a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5z" clip-rule="evenodd"/>
                                </svg>
                                <span>El MMN es tu número de caso si ya lo creaste. Si todavía no tenés MMN, podés pedirlo por WhatsApp y lo gestionamos con vos.</span>
                            </div>
                        </div>
                    </div>
                    <div class="block">
                        <label class="block">
                            <span class="block text-sm font-semibold text-gray-800 dark:text-gray-200">Descripción corta <span class="text-gray-400 font-normal">(opcional)</span></span>
                            <textarea x-model="form.description" rows="2" maxlength="200"
                                      placeholder="Color marrón, mancha blanca en el pecho, sin collar"
                                      class="mt-1.5 w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 transition"></textarea>
                        </label>

                        <button type="button"
                                @click="refineDescription()"
                                :disabled="refining || (form.description || '').trim().length < 3"
                                :class="(refining || (form.description || '').trim().length < 3)
                                    ? 'bg-gray-200 dark:bg-gray-700 text-gray-400 cursor-not-allowed'
                                    : 'bg-indigo-600 hover:bg-indigo-700 text-white'"
                                class="mt-2 inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition">
                            <svg x-show="refining" class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"></circle>
                                <path fill="currentColor" class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span x-text="refining ? 'Revisando...' : 'Revisar y mejorar con IA'"></span>
                        </button>
                        <div x-show="refining" x-cloak class="mt-2">
                            <div class="w-full h-2 rounded-full bg-gray-200 dark:bg-gray-700 overflow-hidden">
                                <div class="h-full rounded-full bg-indigo-600 transition-all duration-200 ease-linear"
                                     :style="`width: ${refineProgress}%`"></div>
                            </div>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                               x-text="`Analizando con IA… ${Math.round(refineProgress)}%`"></p>
                        </div>
                        <p x-show="refineError" x-text="refineError" x-cloak
                           class="mt-2 text-sm font-semibold text-red-600 dark:text-red-400"></p>
                        <a x-show="refineBlockedUrl" x-cloak :href="refineBlockedUrl"
                           class="mt-1 inline-block text-sm font-semibold text-indigo-600 underline hover:text-indigo-800 dark:text-indigo-400">Ver mis créditos</a>

                        <div x-show="refineResult" x-cloak
                             class="mt-3 rounded-lg border border-indigo-200 dark:border-indigo-800 bg-indigo-50 dark:bg-indigo-900/20 p-4">
                            <div class="flex items-center justify-between gap-3 mb-3">
                                <span class="text-sm font-bold text-gray-700 dark:text-gray-200">Calidad del cartel</span>
                                <span x-text="`${refineResult?.score ?? 0}/10`"
                                      :class="scoreColorClass"
                                      class="text-lg font-extrabold rounded-lg px-3 py-0.5"></span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-gray-200 dark:bg-gray-700 overflow-hidden mb-3">
                                <div class="h-full rounded-full transition-all"
                                     :class="scoreBarClass"
                                     :style="`width: ${(refineResult?.score ?? 0) * 10}%`"></div>
                            </div>

                            <div x-show="refineResult?.ai_used && refineResult?.improved_description"
                                 class="mb-3">
                                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase mb-1">Versión sugerida</p>
                                <p x-text="refineResult?.improved_description"
                                   class="text-sm text-gray-800 dark:text-gray-100 bg-white dark:bg-gray-800 rounded-lg p-3 border border-gray-200 dark:border-gray-700"></p>
                                <button type="button" @click="applyRefinedDescription()"
                                        x-show="form.description !== refineResult?.improved_description"
                                        class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-3 py-1.5">
                                    Usar esta versión
                                </button>
                                <span x-show="form.description === refineResult?.improved_description"
                                      class="mt-2 inline-block text-sm font-semibold text-emerald-700 dark:text-emerald-400">
                                    ✓ Versión aplicada
                                </span>
                            </div>

                            <div x-show="(refineResult?.feedback ?? []).length > 0">
                                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase mb-1">Sugerencias</p>
                                <ul class="space-y-1 text-sm text-gray-700 dark:text-gray-200 list-disc list-inside">
                                    <template x-for="tip in (refineResult?.feedback ?? [])" :key="tip">
                                        <li x-text="tip"></li>
                                    </template>
                                </ul>
                            </div>
                        </div>

                        <div x-show="(currentTemplate?.descriptionHints ?? []).length > 0"
                             class="mt-2 rounded-lg border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 overflow-hidden">
                            <button type="button" @click="showHints = !showHints"
                                    class="w-full flex items-center justify-between px-4 py-2.5 text-left">
                                <span class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                                    💡 Datos clave que la foto no muestra
                                </span>
                                <svg :class="showHints ? 'rotate-180' : ''" class="w-4 h-4 text-amber-700 dark:text-amber-300 transition-transform"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <ul x-show="showHints" x-cloak
                                class="px-4 pb-3 pt-1 space-y-1 text-sm text-amber-900 dark:text-amber-200 list-disc list-inside">
                                <template x-for="hint in (currentTemplate?.descriptionHints ?? [])" :key="hint">
                                    <li x-text="hint"></li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </div>
            </section>

            <section class="sticky bottom-4 z-10">
                <div x-show="limitReached" x-ref="limitPanel" x-cloak
                     class="rounded-xl bg-white dark:bg-gray-800 border border-sky-200 dark:border-sky-900/40 shadow-lg p-5 text-center">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-sky-100 dark:bg-sky-900/40">
                        <svg class="h-6 w-6 text-sky-600 dark:text-sky-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">Llegaste al máximo de {{ $generationsLimit }} carteles gratis</h3>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300 max-w-md mx-auto">
                        Hay otras formas —y mejores— de que tu mascota llegue a más gente. Sumate a nuestra comunidad y contactanos:
                        te acompañamos para potenciar la búsqueda.
                    </p>
                    <div class="mt-4 flex flex-col sm:flex-row items-stretch justify-center gap-3">
                        <template x-if="communityUrl">
                            <a :href="communityUrl" target="_blank" rel="noopener"
                               class="inline-flex items-center justify-center gap-2 rounded-lg bg-sky-600 hover:bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white transition">
                                Unirme a Telegram
                            </a>
                        </template>
                        <template x-if="whatsappUrl">
                            <a :href="whatsappUrl" target="_blank" rel="noopener"
                               class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 dark:border-gray-600 px-4 py-2.5 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                WhatsApp
                            </a>
                        </template>
                    </div>
                </div>
                <button type="button"
                        x-show="!limitReached"
                        @click="generate()"
                        :disabled="!canGenerate || generating"
                        :class="canGenerate && !generating
                            ? 'bg-orange-600 hover:bg-orange-700 text-white shadow-lg'
                            : 'bg-gray-300 dark:bg-gray-700 text-gray-500 cursor-not-allowed'"
                        class="w-full rounded-xl py-4 font-extrabold text-lg transition flex items-center justify-center gap-2">
                    <svg x-show="generating" class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"></circle>
                        <path fill="currentColor" class="opacity-75"
                              d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-text="generating ? 'Generando...' : 'Generar cartel GRATIS'"></span>
                </button>
                <div x-show="generating" x-cloak
                     class="mt-3 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-lg p-3">
                    <div class="w-full h-2.5 rounded-full bg-gray-200 dark:bg-gray-700 overflow-hidden">
                        <div class="h-full rounded-full bg-orange-500 transition-all duration-200 ease-linear"
                             :style="`width: ${generateProgress}%`"></div>
                    </div>
                    <p class="mt-1.5 text-center text-xs text-gray-500 dark:text-gray-400"
                       x-text="`Generando tu cartel… ${Math.round(generateProgress)}% — esto puede tardar hasta un minuto y medio, no cierres la página`"></p>
                </div>
                <p x-show="error" x-text="error" class="mt-2 text-center text-sm font-semibold text-red-600 dark:text-red-400"></p>
            </section>

            @if (config('recaptcha.enabled'))
                <section class="flex justify-center">
                    @include('_recaptcha')
                </section>
            @endif

            <section x-show="results.length > 0" x-cloak
                     class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-5 sm:p-6">
                <h2 class="text-sm font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wide mb-4">
                    ¡Cartel listo!
                </h2>

                <div class="mb-6 rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-900/20 p-4 sm:p-5">
                    <p class="text-sm font-bold text-emerald-800 dark:text-emerald-300 uppercase tracking-wide mb-3">
                        Compartí tu cartel en 2 pasos
                    </p>
                    <ol class="space-y-3">
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-7 h-7 rounded-full bg-emerald-600 text-white font-bold text-sm flex items-center justify-center">1</span>
                            <span class="text-sm text-gray-700 dark:text-gray-200">
                                <strong class="block text-gray-900 dark:text-white">Descargá el cartel y copiá el texto</strong>
                                Bajá la imagen a tu dispositivo y copiá el texto sugerido para redes.
                            </span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex-shrink-0 w-7 h-7 rounded-full bg-emerald-600 text-white font-bold text-sm flex items-center justify-center">2</span>
                            <span class="text-sm text-gray-700 dark:text-gray-200">
                                <strong class="block text-gray-900 dark:text-white">Publicá en tus redes</strong>
                                Subilo a Instagram, Facebook, WhatsApp y todos los grupos que puedas.
                            </span>
                        </li>
                    </ol>
                </div>

                @unless ($hasPost)
                    <div class="mb-6 rounded-xl border-2 border-sky-300 dark:border-sky-700 bg-sky-50 dark:bg-sky-900/20 p-4 sm:p-5">
                        <p class="text-sm font-bold text-sky-800 dark:text-sky-300 uppercase tracking-wide">
                            Que la búsqueda no termine acá
                        </p>
                        <p class="mt-2 text-sm text-sky-900/90 dark:text-sky-200/90">
                            Compartir el cartel ayuda hoy, pero se pierde en el scroll. Publicá tu reporte en Misión Mascota
                            para que tu caso quede en la cartelera, se compare automáticamente con otras mascotas y te avisemos
                            ante posibles coincidencias. Es la forma de sostener la búsqueda en el tiempo.
                        </p>
                        <a href="{{ route('autogestion') }}"
                           class="mt-3 inline-flex items-center gap-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-extrabold px-5 py-2.5 transition">
                            Publicar mi reporte ahora
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                @endunless

                <div class="space-y-6">
                    <template x-for="(poster, posterIdx) in results" :key="poster.id ?? posterIdx">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border border-gray-200 dark:border-gray-700 rounded-xl p-4">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase mb-2" x-text="`Cartel ${posterIdx + 1} - Cuadrado (feed)`"></p>
                        <img :src="poster?.square_url" class="w-full rounded-lg shadow"
                             alt="Cartel cuadrado">
                        <a :href="poster?.square_url" download="cartel-cuadrado.jpg"
                           class="mt-3 block text-center bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg py-2.5">
                            Descargar cuadrado
                        </a>
                        <a :href="poster?.square_url"
                           @click.prevent="shareToInstagram(poster?.square_url, 'feed')"
                           class="mt-2 block text-center bg-pink-600 hover:bg-pink-700 text-white font-semibold rounded-lg py-2.5">
                            Compartir en Instagram
                        </a>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase mb-2" x-text="`Cartel ${posterIdx + 1} - Vertical (historia / reel)`"></p>
                        <img :src="poster?.vertical_url" class="w-full rounded-lg shadow"
                             alt="Cartel vertical">
                        <a :href="poster?.vertical_url" download="cartel-vertical.jpg"
                           class="mt-3 block text-center bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg py-2.5">
                            Descargar vertical
                        </a>
                        <a :href="poster?.vertical_url"
                           @click.prevent="shareToInstagram(poster?.vertical_url, 'story')"
                           class="mt-2 block text-center bg-pink-600 hover:bg-pink-700 text-white font-semibold rounded-lg py-2.5">
                            Compartir en Instagram
                        </a>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase mb-2">Texto sugerido para redes</p>
                        <textarea :value="poster?.caption_text || ''" readonly rows="8"
                                  class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm"></textarea>
                        <button type="button"
                                @click="copyCaptionText(poster?.caption_text || '')"
                                class="mt-2 inline-flex items-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2 text-sm">
                            Copiar texto
                        </button>
                    </div>
                        </div>
                    </template>
                </div>
                <a href="{{ config('donations.url') }}" target="_blank" rel="noopener"
                   class="mt-4 block text-center bg-amber-600 hover:bg-amber-700 text-white font-semibold rounded-lg py-3">
                    Si esta herramienta te fue útil, considerá invitarnos un Cafecito (donaciones)
                </a>
            </section>
            @endauth
        </main>
    </div>

    @push('scripts')
        <script @cspNonce>
            function posterStudio(config) {
                return {
                    templates: config.templates,
                    csrf: config.csrf,
                    generateUrl: config.generateUrl,
                    refineUrl: config.refineUrl,
                    provinces: config.provinces || [],
                    prefillUrl: config.prefillUrl || null,
                    limitReached: config.limitReached || false,
                    communityUrl: config.communityUrl || null,
                    whatsappUrl: config.whatsappUrl || null,
                    prefillMmn: '',
                    prefilling: false,
                    prefillError: null,
                    prefillNote: null,
                    prefillLoaded: false,
                    photos: [],
                    photoPreviews: [],
                    dragging: false,
                    optimizing: false,
                    generating: false,
                    generateProgress: 0,
                    _generateTimer: null,
                    error: null,
                    results: [],
                    showHints: true,
                    showRewardField: false,
                    showMmnField: false,
                    focusPoints: [],
                    photoDims: [],
                    refining: false,
                    refineProgress: 0,
                    _refineTimer: null,
                    refineError: null,
                    refineBlockedUrl: null,
                    refineResult: null,
                    form: {
                        template: 'perdido',
                        name: '',
                        gender: null,
                        zone: '',
                        province: '',
                        date: new Date().toLocaleDateString('en-CA', { timeZone: 'America/Argentina/Buenos_Aires' }),
                        phone: '',
                        instagram: '',
                        mmn: '',
                        reward: '',
                        description: '',
                    },
                    get currentTemplate() {
                        return this.templates.find(t => t.value === this.form.template);
                    },
                    get canGenerate() {
                        if (this.limitReached) return false;
                        if (this.optimizing) return false;
                        if (!this.form.template || this.photos.length === 0 || this.photos.length > 3) return false;
                        if (this.currentTemplate?.requiresName && !this.form.name.trim()) return false;
                        return true;
                    },
                    get scoreColorClass() {
                        const s = this.refineResult?.score ?? 0;
                        if (s >= 8) return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300';
                        if (s >= 5) return 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300';
                        return 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300';
                    },
                    get scoreBarClass() {
                        const s = this.refineResult?.score ?? 0;
                        if (s >= 8) return 'bg-emerald-500';
                        if (s >= 5) return 'bg-amber-500';
                        return 'bg-red-500';
                    },
                    async fetchPhotoFiles(urls) {
                        const files = [];
                        for (const url of (urls || []).slice(0, 3)) {
                            try {
                                const res = await fetch(url);
                                if (!res.ok) continue;
                                const blob = await res.blob();
                                if (!/^image\//.test(blob.type)) continue;
                                const ext = blob.type === 'image/png' ? 'png'
                                    : (blob.type === 'image/webp' ? 'webp' : 'jpg');
                                files.push(new File([blob], `mmn-foto-${files.length + 1}.${ext}`, { type: blob.type }));
                            } catch (_) {
                                // skip unreachable photo (e.g. CORS on external media disk)
                            }
                        }
                        return files;
                    },
                    async loadFromMmn() {
                        const id = String(this.prefillMmn || '').trim();
                        if (!id || this.prefilling || !this.prefillUrl) return;
                        this.prefilling = true;
                        this.prefillError = null;
                        this.prefillNote = null;
                        this.prefillLoaded = false;
                        try {
                            const res = await fetch(this.prefillUrl.replace('__MMN__', encodeURIComponent(id)), {
                                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                            });
                            if (!res.ok) {
                                throw new Error(res.status === 404
                                    ? 'No encontramos un caso con ese MMN.'
                                    : 'No pudimos cargar el caso. Probá de nuevo.');
                            }
                            const data = await res.json();
                            if (data.template) this.selectTemplate(data.template);
                            this.form.name = data.name || '';
                            this.form.gender = data.gender || null;
                            this.form.zone = data.zone || '';
                            this.form.province = data.province || '';
                            this.form.date = data.date || this.form.date;
                            this.form.phone = data.phone || '';
                            this.form.description = data.description || '';
                            this.form.mmn = data.mmn ? String(data.mmn) : '';
                            if (this.form.mmn) this.showMmnField = true;
                            if (Array.isArray(data.photo_urls) && data.photo_urls.length > 0) {
                                const files = await this.fetchPhotoFiles(data.photo_urls);
                                if (files.length > 0) {
                                    await this.loadPhotos(files);
                                } else {
                                    this.prefillNote = 'No pudimos cargar las fotos del caso, subilas manualmente.';
                                }
                            }
                            this.prefillLoaded = true;
                        } catch (e) {
                            this.prefillError = e.message;
                        } finally {
                            this.prefilling = false;
                        }
                    },
                    selectTemplate(value) {
                        this.form.template = value;
                        if (!this.currentTemplate?.allowsReward) {
                            this.showRewardField = false;
                            this.form.reward = '';
                        }
                    },
                    onPhotosChange(event) {
                        this.loadPhotos(event.target.files);
                    },
                    onPhotosDrop(event) {
                        this.dragging = false;
                        const files = Array.from(event.dataTransfer?.files || [])
                            .filter(f => /^image\/(jpeg|png|webp)$/.test(f.type));
                        if (files.length === 0) {
                            this.error = 'Soltá solo imágenes JPG, PNG o WEBP.';
                            return;
                        }
                        this.loadPhotos(files);
                    },
                    async loadPhotos(fileList) {
                        const files = Array.from(fileList || []).slice(0, 3);
                        if (files.length === 0) return;
                        this.error = null;
                        this.optimizing = true;
                        try {
                            const prepared = await Promise.all(files.map(f => this.optimizeImage(f)));
                            this.photos = prepared;
                            this.focusPoints = prepared.map(() => ({ x: 0.5, y: 0.5 }));
                            this.photoDims = prepared.map(() => null);
                            this.photoPreviews = prepared.map(() => '');
                            prepared.forEach((file, idx) => {
                                const reader = new FileReader();
                                reader.onload = e => { this.photoPreviews[idx] = e.target.result; };
                                reader.readAsDataURL(file);
                            });
                        } catch (e) {
                            this.error = 'No pudimos procesar las imágenes. Probá con otras fotos.';
                        } finally {
                            this.optimizing = false;
                        }
                    },
                    async optimizeImage(file) {
                        const MAX_BYTES = 1.5 * 1024 * 1024;
                        const MAX_DIMENSION = 2000;
                        const JPEG_QUALITY = 0.82;
                        if (!/^image\/(jpeg|png|webp)$/.test(file.type) || file.size <= MAX_BYTES) {
                            return file;
                        }
                        try {
                            const dataUrl = await new Promise((resolve, reject) => {
                                const reader = new FileReader();
                                reader.onload = () => resolve(reader.result);
                                reader.onerror = reject;
                                reader.readAsDataURL(file);
                            });
                            const img = await new Promise((resolve, reject) => {
                                const image = new Image();
                                image.onload = () => resolve(image);
                                image.onerror = reject;
                                image.src = dataUrl;
                            });
                            let width = img.naturalWidth;
                            let height = img.naturalHeight;
                            if (width > MAX_DIMENSION || height > MAX_DIMENSION) {
                                const scale = MAX_DIMENSION / Math.max(width, height);
                                width = Math.round(width * scale);
                                height = Math.round(height * scale);
                            }
                            const canvas = document.createElement('canvas');
                            canvas.width = width;
                            canvas.height = height;
                            const ctx = canvas.getContext('2d');
                            ctx.drawImage(img, 0, 0, width, height);
                            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', JPEG_QUALITY));
                            if (!blob || blob.size >= file.size) {
                                return file;
                            }
                            const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                            return new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() });
                        } catch (_) {
                            return file;
                        }
                    },
                    removePhoto(idx) {
                        this.photos.splice(idx, 1);
                        this.photoPreviews.splice(idx, 1);
                        this.focusPoints.splice(idx, 1);
                        this.photoDims.splice(idx, 1);
                    },
                    setFocusFromEvent(event, idx) {
                        const rect = event.currentTarget.getBoundingClientRect();
                        const x = (event.clientX - rect.left) / rect.width;
                        const y = (event.clientY - rect.top) / rect.height;
                        this.focusPoints[idx] = {
                            x: Math.min(1, Math.max(0, x)),
                            y: Math.min(1, Math.max(0, y)),
                        };
                    },
                    sourceFocus(idx) {
                        const fp = this.focusPoints[idx] || { x: 0.5, y: 0.5 };
                        const dim = this.photoDims[idx];
                        let x = fp.x;
                        let y = fp.y;
                        if (dim && dim.w > 0 && dim.h > 0) {
                            if (dim.w >= dim.h) {
                                x = ((dim.w - dim.h) / 2 + fp.x * dim.h) / dim.w;
                            } else {
                                y = ((dim.h - dim.w) / 2 + fp.y * dim.w) / dim.h;
                            }
                        }
                        return {
                            x: Math.min(1, Math.max(0, x)),
                            y: Math.min(1, Math.max(0, y)),
                        };
                    },
                    startFakeProgress(field, timerField, durationMs = 90000) {
                        this.stopFakeProgress(timerField);
                        this[field] = 0;
                        const start = performance.now();
                        this[timerField] = setInterval(() => {
                            const ratio = Math.min((performance.now() - start) / durationMs, 1);
                            this[field] = (1 - Math.pow(1 - ratio, 2)) * 96;
                            if (ratio >= 1) {
                                this.stopFakeProgress(timerField);
                            }
                        }, 200);
                    },
                    stopFakeProgress(timerField) {
                        if (this[timerField]) {
                            clearInterval(this[timerField]);
                            this[timerField] = null;
                        }
                    },
                    completeFakeProgress(field, timerField) {
                        this.stopFakeProgress(timerField);
                        this[field] = 100;
                    },
                    async refineDescription() {
                        if (this.refining || (this.form.description || '').trim().length < 3) return;
                        this.refining = true;
                        this.startFakeProgress('refineProgress', '_refineTimer');
                        this.refineError = null;
                        this.refineResult = null;
                        try {
                            const res = await fetch(this.refineUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': this.csrf,
                                    'Accept': 'application/json',
                                },
                                body: JSON.stringify({
                                    template: this.form.template,
                                    description: this.form.description,
                                    name: this.form.name || null,
                                    gender: this.form.gender || null,
                                    zone: this.form.zone || null,
                                    province: this.form.province || null,
                                    date: this.form.date || null,
                                    has_phone: !!(this.form.phone || '').trim(),
                                    photo_count: this.photos.length,
                                }),
                            });
                            if (!res.ok) {
                                const body = await res.json().catch(() => ({}));
                                this.refineBlockedUrl = body.blocked ? body.url : null;
                                throw new Error(body.message || body.errors?.description?.[0] || 'No pudimos revisar la descripción. Probá de nuevo.');
                            }
                            this.refineBlockedUrl = null;
                            this.refineResult = await res.json();
                        } catch (e) {
                            this.refineError = e.message;
                        } finally {
                            this.completeFakeProgress('refineProgress', '_refineTimer');
                            this.refining = false;
                        }
                    },
                    applyRefinedDescription() {
                        if (this.refineResult?.improved_description) {
                            this.form.description = this.refineResult.improved_description;
                        }
                    },
                    async generate() {
                        if (!this.canGenerate || this.generating) return;
                        this.generating = true;
                        this.startFakeProgress('generateProgress', '_generateTimer');
                        this.error = null;
                        this.results = [];
                        const data = new FormData();
                        data.append('template', this.form.template);
                        this.photos.forEach(f => data.append('photos[]', f));
                        ['name','gender','zone','province','date','phone','instagram','mmn','reward','description'].forEach(k => {
                            if (this.form[k]) data.append(k, this.form[k]);
                        });
                        if (typeof this.refineResult?.score === 'number') {
                            data.append('ai_score', this.refineResult.score);
                        }
                        this.focusPoints.forEach((point, idx) => {
                            const src = this.sourceFocus(idx);
                            data.append('focus_x[]', src.x.toFixed(4));
                            data.append('focus_y[]', src.y.toFixed(4));
                        });
                        const recaptchaResponse = document.querySelector('[name="g-recaptcha-response"]')?.value;
                        if (recaptchaResponse) {
                            data.append('g-recaptcha-response', recaptchaResponse);
                        }
                        try {
                            const res = await fetch(this.generateUrl, {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                                body: data,
                            });
                            if (!res.ok) {
                                const body = await res.json().catch(() => ({}));
                                if (res.status === 429 && body.limit_reached) {
                                    this.limitReached = true;
                                    this.$nextTick(() => {
                                        document.querySelector('[x-ref="limitPanel"]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                    });
                                    return;
                                }
                                const msg = body.message || body.errors?.photos?.[0] || 'No pudimos generar el cartel. Probá de nuevo.';
                                throw new Error(msg);
                            }
                            const body = await res.json();
                            this.results = body?.posters || [];
                            this.$nextTick(() => {
                                document.querySelector('[x-show="results.length > 0"]')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            });
                        } catch (e) {
                            this.error = e.message;
                        } finally {
                            this.completeFakeProgress('generateProgress', '_generateTimer');
                            this.generating = false;
                        }
                    },
                    async shareToInstagram(imageUrl, type) {
                        if (!imageUrl) return;

                        const shareText = type === 'story'
                            ? 'Historia de mascota perdida - compartila para ampliar el alcance.'
                            : 'Cartel de mascota perdida - compartilo para ampliar el alcance.';

                        if (navigator.share) {
                            try {
                                await navigator.share({
                                    title: 'Cartel de mascota',
                                    text: shareText,
                                    url: imageUrl,
                                });
                                return;
                            } catch (error) {
                                if (error?.name === 'AbortError') return;
                            }
                        }

                        window.open('https://www.instagram.com/', '_blank', 'noopener');
                        this.error = 'Abrimos Instagram. Si no se adjunta automaticamente, descargá la imagen y subila manualmente.';
                    },
                    async copyCaptionText(text) {
                        if (!text) return;
                        try {
                            await navigator.clipboard.writeText(text);
                        } catch (_) {
                            this.error = 'No pudimos copiar automaticamente. Copiá el texto manualmente.';
                        }
                    },
                };
            }
        </script>
    @endpush
@endsection
