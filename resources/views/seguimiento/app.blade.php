<!DOCTYPE html>
<html lang="es-AR" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f97316">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $appInstallName }}">
    <meta name="mobile-web-app-capable" content="yes">

    {!! SEO::generate(true) !!}

    <link rel="manifest" href="/seguimiento/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-icon-180x180.png">
    <link rel="apple-touch-icon" sizes="152x152" href="/apple-icon-152x152.png">
    <link rel="apple-touch-icon" sizes="120x120" href="/apple-icon-120x120.png">

    @vite(['resources/css/seguimiento.css', 'resources/js/seguimiento/app.js', 'resources/js/seguimiento/sw-register.js'])
</head>
<body class="h-full bg-slate-50 text-slate-800 antialiased">
    <div
        id="seguimiento-root"
        x-data="seguimiento()"
        x-init="init(@js([
            'autoFollow' => $autoFollow,
            'buildHash' => $buildHash,
            'directFollowMmn' => $directFollowMmn,
            'isAuth' => auth()->check(),
            'userName' => auth()->user()?->name,
        ]))"
        class="min-h-screen flex flex-col"
    >
        <header class="bg-orange-500 text-white shadow">
            <div class="max-w-3xl mx-auto px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="text-xl">🐾</span>
                    <h1 class="font-semibold tracking-tight">Seguimiento</h1>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="view = 'settings'" class="p-2 rounded-md hover:bg-white/20" aria-label="Ajustes">
                        ⚙️
                    </button>
                </div>
            </div>
        </header>

        <div x-show="canInstall" x-cloak class="bg-indigo-50 border-b border-indigo-200 text-indigo-900">
            <div class="max-w-3xl mx-auto px-4 py-3 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-semibold">Instalá la app de Seguimiento</p>
                    <template x-if="installMode === 'prompt'">
                        <p class="text-xs text-indigo-700">Abrila más rápido desde tu pantalla de inicio y recibí novedades con una experiencia más fluida.</p>
                    </template>
                    <template x-if="installMode === 'ios'">
                        <p class="text-xs text-indigo-700">
                            En Safari tocá <span class="font-semibold">Compartir</span> (ícono de flecha hacia arriba) y elegí <span class="font-semibold">Agregar a pantalla de inicio</span>.
                        </p>
                    </template>
                    <template x-if="installMode === 'firefox-android'">
                        <p class="text-xs text-indigo-700">
                            En Firefox tocá el menú <span class="font-semibold">⋮</span> y elegí <span class="font-semibold">Instalar</span> o <span class="font-semibold">Agregar a pantalla principal</span>.
                        </p>
                    </template>
                </div>
                <div class="shrink-0 flex items-center gap-2">
                    <button x-show="installMode === 'prompt'" type="button" @click="installPrompt()" class="px-3 py-1.5 rounded-md bg-indigo-600 hover:bg-indigo-700 text-white text-sm">
                        Instalar app
                    </button>
                    <button type="button" @click="dismissInstallPrompt()" class="px-2 py-1.5 rounded-md text-indigo-700 hover:bg-indigo-100 text-sm" aria-label="Cerrar aviso de instalación">
                        ✕
                    </button>
                </div>
            </div>
        </div>

        <div x-show="updateAvailable" x-cloak class="bg-amber-100 border-b border-amber-300 text-amber-900">
            <div class="max-w-3xl mx-auto px-4 py-2 flex items-center justify-between text-sm">
                <span>Nueva versión disponible.</span>
                <button type="button" @click="applyUpdate()" class="font-semibold underline">Actualizar</button>
            </div>
        </div>

        @auth
            <div class="bg-emerald-50 border-b border-emerald-200 text-emerald-900">
                <div class="max-w-3xl mx-auto px-4 py-2 text-sm">
                    ✅ Sesión iniciada. Estás viendo la información completa.
                </div>
            </div>
        @else
            <div class="bg-amber-50 border-b border-amber-300 text-amber-900">
                <div class="max-w-3xl mx-auto px-4 py-2 flex items-center justify-between gap-3 text-sm">
                    <span>Estás como invitado, iniciá sesión para ver la información completa.</span>
                    <a href="{{ route('login') }}" class="shrink-0 px-3 py-1 rounded-md bg-amber-500 text-white hover:bg-amber-600">
                        Iniciar sesión
                    </a>
                </div>
            </div>
        @endauth

        <main class="flex-1 max-w-3xl w-full mx-auto px-4 py-4 pb-24">
            {{-- Dashboard view --}}
            <section x-show="view === 'dashboard'" x-cloak>
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h2 class="font-semibold text-lg">Tus mascotas seguidas</h2>
                        <p class="text-xs text-slate-500">Podés seguir hasta <span x-text="maxFollowups()"></span> casos.</p>
                    </div>
                    <button type="button" x-show="!hasReachedFollowupLimit()" @click="view = 'add'" class="px-3 py-1.5 rounded-md bg-orange-500 text-white text-sm">+ Agregar MMN</button>
                </div>

                <template x-if="followed.length === 0">
                    <div class="rounded-lg border border-dashed border-slate-300 p-8 text-center text-slate-600">
                        <p class="mb-3">Aún no seguís ningún caso.</p>
                        <button type="button" @click="view = 'add'" class="px-4 py-2 rounded-md bg-orange-500 text-white">Seguir un MMN</button>
                    </div>
                </template>

                <div class="grid gap-3">
                    <template x-for="pet in followed" :key="pet.mmn">
                        <article :id="'mmn-' + pet.mmn" class="rounded-lg bg-white border border-slate-200 shadow-sm overflow-hidden">
                            <div class="flex">
                                <div class="w-24 h-24 bg-slate-100 shrink-0">
                                    <template x-if="data[pet.mmn]?.summary?.thumbnail">
                                        <img :src="data[pet.mmn].summary.thumbnail" :alt="pet.label" class="w-full h-full object-cover">
                                    </template>
                                </div>
                                <div class="flex-1 p-3 min-w-0">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <h3 class="font-semibold truncate" x-text="pet.label || ('MMN ' + pet.mmn)"></h3>
                                            <p class="text-xs text-slate-500">
                                                <span class="font-mono text-slate-400" x-text="'MMN ' + pet.mmn"></span>
                                                · <span x-text="postTypeLabel(data[pet.mmn]?.summary?.post_type) + ' · ' + (data[pet.mmn]?.summary?.status_label || '—')"></span>
                                            </p>
                                        </div>
                                        <button type="button" @click="removeMmn(pet.mmn)" class="text-slate-400 hover:text-red-500 text-sm" aria-label="Quitar">✕</button>
                                    </div>
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        <template x-for="(count, key) in (data[pet.mmn]?.counts || {})" :key="key">
                                            <span x-show="count > 0" class="text-xs px-1.5 py-0.5 rounded bg-orange-100 text-orange-700">
                                                <span x-text="countLabel(key) + ': ' + count"></span>
                                            </span>
                                        </template>
                                    </div>
                                    <div class="mt-2">
                                        <div x-show="isActiveStatus(data[pet.mmn]?.summary?.status)" class="status-banner status-banner-active" x-cloak>
                                            <span aria-hidden="true">✅</span>
                                            <span>Tu publicación está activa</span>
                                            <span class="status-progress" aria-hidden="true"></span>
                                        </div>
                                        <div x-show="!isActiveStatus(data[pet.mmn]?.summary?.status)" class="status-banner status-banner-stopped" x-cloak>
                                            <span>Tu publicación está detenida</span>
                                        </div>
                                        <div x-show="data[pet.mmn]?.summary?.is_expired" class="mt-1 text-xs px-1.5 py-0.5 rounded bg-red-100 text-red-700 inline-block" x-cloak>
                                            ⏳ Expiró
                                        </div>
                                        <div x-show="data[pet.mmn]?.summary?.is_expiring_soon" class="mt-1 text-xs px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 inline-block" x-cloak>
                                            <span x-text="'⏳ Expira en ' + data[pet.mmn].summary.days_until_expiry + ' día(s)'"></span>
                                        </div>
                                    </div>
                                    <template x-if="data[pet.mmn]?.summary?.tracking">
                                        <div class="mt-2 grid grid-cols-2 gap-1 text-xs text-slate-600">
                                            <span>Visitas: <strong x-text="data[pet.mmn].summary.tracking.total.visits"></strong></span>
                                            <span>Clics: <strong x-text="data[pet.mmn].summary.tracking.total.clicks"></strong></span>
                                            <span>Visitas (semana): <strong x-text="data[pet.mmn].summary.tracking.week.visits"></strong></span>
                                            <span>Clics (semana): <strong x-text="data[pet.mmn].summary.tracking.week.clicks"></strong></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <div class="px-3 pb-3 space-y-1.5">
                                <template x-for="ev in (data[pet.mmn]?.events || []).slice(0, 3)" :key="(ev.at || '') + (ev.type || '')">
                                    <a :href="ev.url" target="_blank" rel="noopener" class="block text-sm hover:bg-slate-50 -mx-1 px-1 py-1 rounded">
                                        <span class="text-xs text-slate-500" x-text="eventTypeLabel(ev.type) + ' · ' + relativeTime(ev.at)"></span>
                                        <p class="text-slate-700 line-clamp-2" x-text="ev.preview"></p>
                                    </a>
                                </template>
                                <template x-if="(data[pet.mmn]?.events || []).length === 0">
                                    <p class="text-xs text-slate-400 italic">Sin novedades recientes.</p>
                                </template>
                                <div class="pt-1 flex items-center justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <a :href="data[pet.mmn]?.summary?.url" target="_blank" rel="noopener" class="text-xs text-orange-600 hover:underline">Ver ficha completa →</a>
                                        <button
                                            type="button"
                                            x-show="discardedTotal(pet.mmn) > 0"
                                            @click="openNoMatchView(pet.mmn)"
                                            class="text-xs text-slate-600 hover:text-slate-800 hover:underline"
                                        >
                                            Ver no coincidencias (<span x-text="discardedTotal(pet.mmn)"></span>)
                                        </button>
                                    </div>
                                    <button type="button" @click="markSeen(pet.mmn)" class="text-xs text-slate-500 hover:text-slate-700">Marcar leído</button>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>

                @if($announcements->isNotEmpty())
                    <section class="mt-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Avisos del sistema</h3>

                        <div class="mt-3 space-y-3">
                            @foreach($announcements as $announcement)
                                @switch($announcement->type)
                                    @case(\App\Utils\Enums\AnnouncementType::NOTE->value)
                                        <x-announcements.note created_at="{{ $announcement->created_at->diffForHumans() }}">{{ $announcement->message }}</x-announcements.note>
                                        @break
                                    @case(\App\Utils\Enums\AnnouncementType::INFO->value)
                                        <x-announcements.info created_at="{{ $announcement->created_at->diffForHumans() }}">{{ $announcement->message }}</x-announcements.info>
                                        @break
                                    @case(\App\Utils\Enums\AnnouncementType::WARN->value)
                                        <x-announcements.warn created_at="{{ $announcement->created_at->diffForHumans() }}">{{ $announcement->message }}</x-announcements.warn>
                                        @break
                                    @case(\App\Utils\Enums\AnnouncementType::SUCCESS->value)
                                        <x-announcements.success created_at="{{ $announcement->created_at->diffForHumans() }}">{{ $announcement->message }}</x-announcements.success>
                                        @break
                                    @case(\App\Utils\Enums\AnnouncementType::DANGER->value)
                                        <x-announcements.danger created_at="{{ $announcement->created_at->diffForHumans() }}">{{ $announcement->message }}</x-announcements.danger>
                                        @break
                                @endswitch
                            @endforeach
                        </div>
                    </section>
                @endif

                <div class="mt-4 text-xs text-slate-500 flex items-center justify-between">
                    <span x-show="lastPollAt">Última actualización: <span x-text="relativeTime(lastPollAt)"></span></span>
                    <button type="button" @click="poll(true)" :disabled="polling" class="underline disabled:no-underline disabled:text-slate-400">
                        <span x-show="!polling">Actualizar ahora</span>
                        <span x-show="polling">Actualizando…</span>
                    </button>
                </div>
            </section>

            {{-- No matches view --}}
            <section x-show="view === 'noMatches'" x-cloak class="rounded-lg bg-white border border-slate-200 p-4">
                <button type="button" @click="view = 'dashboard'" class="text-sm text-slate-500 mb-3">← Volver</button>
                <h2 class="font-semibold text-lg">Comparaciones descartadas</h2>
                <p class="text-sm text-slate-600 mt-1">
                    Estos casos ya fueron evaluados y están considerados como <strong>NO COINCIDENCIA</strong>.
                </p>

                <p class="text-xs text-slate-500 mt-2" x-show="selectedNoMatchMmn">
                    MMN <span x-text="selectedNoMatchMmn"></span> · <span x-text="noMatchItems().length"></span> registro(s)
                </p>

                <div class="mt-4 grid gap-3">
                    <template x-for="item in noMatchItems()" :key="item.id">
                        <article class="rounded-lg border border-slate-200 p-3">
                            <div class="flex items-start gap-3">
                                <div class="w-16 h-16 bg-slate-100 rounded-md overflow-hidden shrink-0">
                                    <template x-if="item.thumbnail">
                                        <img :src="item.thumbnail" :alt="item.title" class="w-full h-full object-cover">
                                    </template>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="px-1.5 py-0.5 rounded bg-red-100 text-red-700 font-semibold">NO COINCIDENCIA</span>
                                        <span class="text-slate-500" x-text="item.type === 'seen' ? 'Avistada' : 'Encontrada'"></span>
                                        <span class="text-slate-500" x-text="relativeTime(item.at)"></span>
                                    </div>
                                    <p class="mt-1 text-sm text-slate-800 truncate" x-text="item.title"></p>
                                    <p class="text-xs text-slate-500" x-text="'Similitud ' + item.match + '% · votos ' + item.votes"></p>

                                    <div class="mt-2 flex items-center gap-3 text-xs">
                                        <a :href="item.detail_url" target="_blank" rel="noopener" class="text-orange-600 hover:underline">Ver comparación</a>
                                        <a x-show="item.pet_url" :href="item.pet_url" target="_blank" rel="noopener" class="text-slate-600 hover:underline">Ver mascota</a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </template>

                    <p x-show="noMatchItems().length === 0" x-cloak class="text-sm text-slate-500">No hay comparaciones descartadas para este caso.</p>
                </div>
            </section>

            {{-- Add view --}}
            <section x-show="view === 'add'" x-cloak class="rounded-lg bg-white border border-slate-200 p-4">
                <button type="button" @click="view = 'dashboard'" class="text-sm text-slate-500 mb-3">← Volver</button>
                <h2 class="font-semibold text-lg mb-2">Seguir una mascota</h2>
                <p class="text-sm text-slate-600 mb-3">Ingresá el número de MMN o pegá el enlace de la ficha.</p>
                <p class="text-xs text-slate-500 mb-3">Podés seguir hasta <span x-text="maxFollowups()"></span> casos.</p>

                <p x-show="hasReachedFollowupLimit()" x-cloak class="text-sm text-amber-700 mb-3">
                    Ya alcanzaste el límite de casos para esta cuenta.
                </p>

                <div x-show="!hasReachedFollowupLimit()" class="flex gap-2">
                    <input
                        type="text"
                        inputmode="numeric"
                        x-model="addInput"
                        @keydown.enter.prevent="addMmn()"
                        placeholder="MMN o URL"
                        class="flex-1 rounded-md border-slate-300 focus:border-orange-500 focus:ring-orange-500"
                    >
                    <button type="button" @click="addMmn()" :disabled="adding" class="px-4 py-2 rounded-md bg-orange-500 text-white disabled:opacity-50">
                        <span x-show="!adding">Seguir</span>
                        <span x-show="adding">…</span>
                    </button>
                </div>
                <p x-show="addError" x-text="addError" x-cloak class="text-sm text-red-600 mt-2"></p>
            </section>

            {{-- Settings view --}}
            <section x-show="view === 'settings'" x-cloak class="rounded-lg bg-white border border-slate-200 p-4">
                <button type="button" @click="view = 'dashboard'" class="text-sm text-slate-500 mb-3">← Volver</button>
                <h2 class="font-semibold text-lg mb-3">Ajustes</h2>

                <div class="space-y-4">
                    <label class="flex items-center justify-between">
                        <span>Sonido al recibir novedades</span>
                        <input type="checkbox" x-model="settings.sound" @change="saveSettings(); if (settings.sound) playPing()" class="rounded text-orange-500">
                    </label>

                    <label class="flex items-center justify-between">
                        <span>Notificaciones del navegador</span>
                        <button type="button" @click="requestNotifications()" class="text-sm text-orange-600 underline" x-text="notifLabel()"></button>
                    </label>

                    <label class="block">
                        <span class="block mb-1">Frecuencia de actualización (minutos)</span>
                        <select x-model.number="settings.poll_minutes" @change="saveSettings(); restartPolling()" class="rounded-md border-slate-300">
                            <option :value="5">5</option>
                            <option :value="15">15</option>
                            <option :value="30">30</option>
                            <option :value="60">60</option>
                        </select>
                    </label>

                    <div class="pt-3 border-t border-slate-200 text-sm text-slate-600">
                        <p class="mb-1"><strong>Versión:</strong> <span x-text="buildHash"></span></p>
                        <p class="mb-1"><strong>Estado:</strong> <span x-text="isAuth ? ('conectado como ' + userName) : 'anónimo'"></span></p>
                        <button type="button" @click="checkForUpdate()" class="text-orange-600 underline">Buscar actualización</button>
                    </div>

                    <details class="text-sm text-slate-600">
                        <summary class="cursor-pointer">Cómo instalar en iPhone</summary>
                        <p class="mt-2">Tocá el botón Compartir de Safari y elegí <em>Agregar a Inicio</em>.</p>
                    </details>
                </div>
            </section>

            <section class="mt-6">
                <x-donate.small />
            </section>
        </main>

        @auth
            @if(config('biz.whatsapp_support_phone'))
                <a
                    href="https://wa.me/{{ config('biz.whatsapp_support_phone') }}?text={{ urlencode('Hola, necesito ayuda con la app de Seguimiento de Misión Mascota') }}"
                    target="_blank"
                    rel="noopener"
                    class="fixed bottom-4 left-1/2 z-40 -translate-x-1/2 rounded-full bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-emerald-800/20 hover:bg-emerald-700"
                >
                    💬 Soporte por WhatsApp
                </a>
            @endif
        @else
            <div class="fixed bottom-4 left-1/2 z-40 -translate-x-1/2 rounded-full border border-amber-300 bg-amber-50 px-4 py-2 text-center text-xs font-medium text-amber-900 shadow">
                El soporte por WhatsApp es exclusivo para miembros con sesión iniciada.
            </div>
        @endauth

        <footer class="text-center text-xs text-slate-400 py-4">
            Misión Mascota · Seguimiento
        </footer>
    </div>
</body>
</html>
