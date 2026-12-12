@extends('layouts.landing')

@section('title', 'Buscador (beta) - Misión Mascota')

@section('content')

@include('landing.header')

<main class="min-h-screen bg-white px-4 py-10 dark:bg-gray-900">
    <div class="mx-auto max-w-2xl">
        <div class="text-center">
            <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">Beta</span>
            <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white sm:text-4xl">Buscador</h1>
            <p class="mt-3 text-base text-gray-600 dark:text-gray-300">
                Contanos con tus palabras qué pasó y te mostramos las publicaciones que más se parecen. Sin filtros.
            </p>
            <x-quick-search.scope-note class="mt-3 justify-center text-center" />
        </div>

        @if ($needsVerification)
            <div class="mt-8 rounded-xl border border-amber-200 bg-amber-50 p-6 text-center dark:border-amber-800 dark:bg-amber-950/40">
                <p class="text-lg font-bold text-gray-900 dark:text-white">Confirmá tu email para buscar</p>
                <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">Te mandamos un enlace al registrarte. Cuando lo confirmes, volvé a esta página.</p>
                <a href="{{ route('verification.notice') }}" class="mt-4 inline-block rounded-lg bg-indigo-600 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-700">Confirmar mi email</a>
            </div>
        @else
            @if ($draft && ! $isGuest)
                <div class="mt-8 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900 dark:border-green-800 dark:bg-green-950/40 dark:text-green-200" data-quick-search-draft>
                    <span class="font-bold">¡Ya casi!</span> Guardamos lo que escribiste. Revisalo y buscá.
                </div>
            @endif

            <form method="POST"
                  action="{{ $isGuest ? route('quick-search.draft') : route('quick-search.store') }}"
                  enctype="multipart/form-data"
                  class="mt-8"
                  x-data="{ submitting: false, preview: null, photoName: null }"
                  @submit="submitting = true">
                @csrf

                <div class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-lg shadow-gray-200/60 transition focus-within:border-indigo-400 focus-within:ring-4 focus-within:ring-indigo-100 dark:border-gray-700 dark:bg-gray-800 dark:shadow-none dark:focus-within:border-indigo-400 dark:focus-within:ring-indigo-900/60">
                    <div class="flex items-start gap-3 px-5 pt-5">
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-300" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.25" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.2-5.2m0 0A7.5 7.5 0 105.2 5.2a7.5 7.5 0 0010.6 10.6z"/>
                            </svg>
                        </span>
                        <label for="q" class="sr-only">¿Qué pasó?</label>
                        <textarea id="q" name="q" rows="3" maxlength="500" required x-ref="query"
                                  placeholder="Ej: perdí mi perra negra chiquita con collar rojo en Caballito el martes"
                                  @keydown.enter.prevent="if (! $event.shiftKey && $refs.query.value.trim().length >= 8) { submitting = true; $el.form.submit(); }"
                                  class="min-h-[5.5rem] w-full resize-none border-0 bg-transparent p-0 pt-1.5 text-lg leading-7 text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-0 dark:text-white dark:placeholder-gray-500">{{ old('q', $draft ?? '') }}</textarea>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-3 border-t border-gray-100 bg-gray-50/70 px-4 py-3 dark:border-gray-700 dark:bg-gray-900/40">
                        @unless ($isGuest)
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-gray-200 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 transition hover:border-indigo-300 hover:text-indigo-700 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:border-indigo-400 dark:hover:text-indigo-300"
                                   title="La foto ayuda a ordenar los resultados por parecido">
                                <img x-show="preview" x-cloak :src="preview" alt="" class="-ml-1 h-6 w-6 rounded-full object-cover">
                                <svg x-show="! preview" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/></svg>
                                <span x-text="preview ? 'Cambiar foto' : 'Sumar foto'">Sumar foto</span>
                                <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="sr-only"
                                       @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                            </label>
                        @endunless

                        <p class="min-w-0 flex-1 text-xs text-gray-500 dark:text-gray-400">
                            @if ($isGuest)
                                Te pedimos que ingreses a tu cuenta. Guardamos lo que escribiste.
                            @elseif ($remaining !== null)
                                {{ $remaining }} de {{ $dailyLimit }} búsquedas hoy
                                @if ($photosRemaining !== null)
                                    · {{ $photosRemaining }} con foto este mes
                                @endif
                            @endif
                        </p>

                        <button type="submit" :disabled="submitting"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-indigo-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                            <svg x-show="! submitting" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.2-5.2m0 0A7.5 7.5 0 105.2 5.2a7.5 7.5 0 0010.6 10.6z"/></svg>
                            <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                            <span x-show="! submitting">{{ $isGuest ? 'Ingresar y buscar' : 'Buscar' }}</span>
                            <span x-show="submitting" x-cloak>Buscando…</span>
                        </button>
                    </div>
                </div>

                @error('q')
                    <p class="mt-2 px-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                @error('photo')
                    <p class="mt-2 px-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror

                <div class="mt-4 flex flex-wrap items-center gap-2 px-1 text-sm">
                    <span class="text-gray-500 dark:text-gray-400">Probá con:</span>
                    @foreach ([
                        'Perdí mi gato naranja con collar en Palermo',
                        'Encontré una perra marrón mediana en Lanús ayer',
                        'Vi un perro negro suelto en Quilmes',
                    ] as $example)
                        <button type="button"
                                @click="$refs.query.value = @js($example); $refs.query.focus()"
                                class="rounded-full bg-gray-100 px-3 py-1 text-gray-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-indigo-950/50 dark:hover:text-indigo-200">{{ $example }}</button>
                    @endforeach
                </div>
            </form>

            <div class="mt-8 flex gap-3 rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm leading-6 text-sky-900 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-100">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-sky-600 dark:text-sky-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 10-7.517 0c.85.493 1.509 1.333 1.509 2.316V18"/>
                </svg>
                <p>
                    <span class="font-bold">Mejor si contás</span> qué animal es, cómo es (color, tamaño, señas), dónde y cuándo.
                    Y si tu caso no está publicado, publicalo: así la comunidad lo ve y el motor de coincidencias lo compara todos los días.
                </p>
            </div>

            @if ($recent->isNotEmpty())
                <section class="mt-10">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Mis búsquedas</h2>
                    <ul class="mt-3 divide-y divide-gray-100 rounded-xl border border-gray-200 dark:divide-gray-800 dark:border-gray-700">
                        @foreach ($recent as $item)
                            <li>
                                <a href="{{ route('quick-search.show', $item) }}" class="flex items-center justify-between gap-4 px-4 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
                                    <span class="flex min-w-0 items-center gap-3">
                                        <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span class="truncate text-gray-800 dark:text-gray-200">{{ $item->query }}</span>
                                    </span>
                                    <span class="shrink-0 text-xs text-gray-500 dark:text-gray-400">{{ $item->created_at->diffForHumans() }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif
    </div>
</main>

@endsection
