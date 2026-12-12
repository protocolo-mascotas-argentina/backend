@extends('layouts.landing')

@section('title', 'Buscar por foto (beta) - Misión Mascota')

@section('content')

@include('landing.header')

<main class="min-h-screen bg-white px-4 py-10 dark:bg-gray-900">
    <div class="mx-auto max-w-2xl">
        <div class="text-center">
            <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">Beta</span>
            <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white sm:text-4xl">Buscar por foto</h1>
            <p class="mt-3 text-base text-gray-600 dark:text-gray-300">
                Subí fotos de la mascota y te mostramos las publicaciones activas con fotos parecidas.
            </p>
        </div>

        @if ($limitReached)
            <div class="mt-8 rounded-xl border border-indigo-200 bg-indigo-50 p-6 text-center dark:border-indigo-800 dark:bg-indigo-950/40">
                <p class="text-lg font-bold text-gray-900 dark:text-white">Ya usaste tus búsquedas por foto de este mes</p>
                <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">
                    Mientras la búsqueda por foto está en beta, cada cuenta tiene {{ config('biz.photo_lookup.monthly_limit') }} por mes.
                    Lo que de verdad funciona es publicar el caso: así la comunidad lo ve y el motor de coincidencias lo compara todos los días.
                </p>
                <div class="mt-5 flex flex-col justify-center gap-3 sm:flex-row">
                    <a href="{{ route('lost-dogs.create') }}" class="rounded-lg bg-red-600 px-5 py-3 text-sm font-bold text-white hover:bg-red-700">Perdí a mi mascota</a>
                    <a href="{{ route('found-dogs.create') }}" class="rounded-lg bg-green-600 px-5 py-3 text-sm font-bold text-white hover:bg-green-700">Encontré una mascota</a>
                </div>
            </div>
        @elseif ($needsVerification)
            <div class="mt-8 rounded-xl border border-amber-200 bg-amber-50 p-6 text-center dark:border-amber-800 dark:bg-amber-950/40">
                <p class="text-lg font-bold text-gray-900 dark:text-white">Confirmá tu email para buscar</p>
                <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">Te mandamos un enlace al registrarte. Cuando lo confirmes, volvé a esta página.</p>
                <a href="{{ route('verification.notice') }}" class="mt-4 inline-block rounded-lg bg-indigo-600 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-700">Confirmar mi email</a>
            </div>
        @else
            @if ($draft && ! $isGuest)
                <div class="mt-8 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900 dark:border-green-800 dark:bg-green-950/40 dark:text-green-200">
                    <span class="font-bold">¡Ya casi!</span> Guardamos lo que escribiste. Volvé a elegir las fotos y buscamos.
                </div>
            @endif

            <div class="mt-8 flex gap-3 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-100" data-photo-lookup-recommendation>
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-sky-600 dark:text-sky-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 10-7.517 0c.85.493 1.509 1.333 1.509 2.316V18"/>
                </svg>
                <div class="leading-6">
                    <p>
                        <span class="font-bold">Te recomendamos:</span>
                        esta función es para darte un ejemplo real de cómo funciona el comparador con una búsqueda rápida.
                        Siempre subí tu caso a Misión Mascota para que tu búsqueda se sostenga activa en el tiempo y podamos acompañarte en el seguimiento, y para que podamos contactarte si fuera necesario.
                    </p>
                </div>
            </div>

            <form method="POST"
                  action="{{ $isGuest ? route('photo-lookup.draft') : route('photo-lookup.store') }}"
                  enctype="multipart/form-data"
                  class="mt-8 space-y-8"
                  x-data="photoLookupForm({ max: @js($maxImages), maxSizeMb: @js($maxImageMb) })"
                  @submit="submitting = true">
                @csrf

                <section>
                    <label class="block text-sm font-semibold text-gray-900 dark:text-gray-100">
                        Fotos de la mascota <span class="text-red-600 dark:text-red-400">*</span>
                        <span class="ml-1 text-xs font-normal text-gray-500 dark:text-gray-400">(de 1 a {{ $maxImages }})</span>
                    </label>

                    <div class="mt-3 grid grid-cols-3 gap-3">
                        <template x-for="(item, index) in items" :key="item.id">
                            <div class="relative aspect-square overflow-hidden rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800">
                                <img :src="item.preview" alt="" class="h-full w-full object-cover">
                                <button type="button" @click="remove(index)"
                                        class="absolute right-1 top-1 flex h-7 w-7 items-center justify-center rounded-full bg-black/60 text-white hover:bg-black/80"
                                        aria-label="Quitar foto">&times;</button>
                            </div>
                        </template>

                        <label x-show="items.length < max"
                               class="flex aspect-square cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-300 text-gray-500 transition-colors hover:border-indigo-400 hover:text-indigo-500 dark:border-gray-600 dark:text-gray-400 dark:hover:border-indigo-400">
                            <svg class="mb-1 h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            <span class="text-xs">Agregar foto</span>
                            <input type="file" accept=".jpg,.jpeg,.png,.webp" multiple class="sr-only" @change="add($event.target.files); $event.target.value = ''">
                        </label>
                    </div>

                    {{-- Only a logged-in search sends the photos; a guest just previews them. --}}
                    @unless ($isGuest)
                        <input type="file" name="images[]" multiple class="hidden" x-ref="payload" aria-hidden="true" tabindex="-1">
                    @endunless

                    <p x-show="error" x-text="error" class="mt-2 text-sm text-red-600 dark:text-red-400"></p>
                    @error('images')
                        <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    @error('images.*')
                        <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">JPG, PNG o WEBP de hasta {{ $maxImageMb }}MB. Mejor si se ve el animal entero, enfocado y sin texto encima.</p>
                </section>

                <section class="grid gap-6 sm:grid-cols-2">
                    <fieldset>
                        <legend class="text-sm font-semibold text-gray-900 dark:text-gray-100">Especie <span class="text-red-600 dark:text-red-400">*</span></legend>
                        <div class="mt-2 flex gap-2">
                            @foreach (['D' => '🐶 Perro', 'C' => '🐱 Gato'] as $value => $label)
                                <label class="flex flex-1 cursor-pointer items-center justify-center rounded-lg border-2 border-gray-300 px-3 py-3 text-sm font-semibold text-gray-700 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-700 dark:border-gray-600 dark:text-gray-200 dark:has-[:checked]:border-indigo-400 dark:has-[:checked]:bg-indigo-950/50 dark:has-[:checked]:text-indigo-200">
                                    <input type="radio" name="species" value="{{ $value }}" class="sr-only" required @checked(old('species', $draft['species'] ?? null) === $value)>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        @error('species')
                            <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <fieldset>
                        <legend class="text-sm font-semibold text-gray-900 dark:text-gray-100">Sexo <span class="text-red-600 dark:text-red-400">*</span></legend>
                        <div class="mt-2 flex gap-2">
                            @foreach (['M' => 'Macho', 'F' => 'Hembra'] as $value => $label)
                                <label class="flex flex-1 cursor-pointer items-center justify-center rounded-lg border-2 border-gray-300 px-3 py-3 text-sm font-semibold text-gray-700 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-700 dark:border-gray-600 dark:text-gray-200 dark:has-[:checked]:border-indigo-400 dark:has-[:checked]:bg-indigo-950/50 dark:has-[:checked]:text-indigo-200">
                                    <input type="radio" name="gender" value="{{ $value }}" class="sr-only" required @checked(old('gender', $draft['gender'] ?? null) === $value)>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        @error('gender')
                            <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </fieldset>
                </section>

                <section>
                    <label for="description" class="block text-sm font-semibold text-gray-900 dark:text-gray-100">
                        ¿Algo más que nos ayude? <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(opcional)</span>
                    </label>
                    <textarea id="description" name="description" rows="4" maxlength="2000"
                              placeholder="Collar, manchas, cicatrices, dónde y cuándo se perdió o la encontraste..."
                              class="mt-2 w-full rounded-lg border-2 border-gray-300 bg-white px-4 py-3 text-base text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-900">{{ old('description', $draft['description'] ?? '') }}</textarea>
                    @error('description')
                        <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </section>

                <div>
                    <button type="submit"
                            :disabled="items.length === 0 || submitting"
                            class="w-full rounded-lg bg-indigo-600 px-5 py-4 text-base font-bold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                        <span x-show="!submitting">Buscar mascotas parecidas</span>
                        <span x-show="submitting" x-cloak>Enviando…</span>
                    </button>
                    @if ($isGuest)
                        <p class="mt-3 text-center text-xs text-gray-500 dark:text-gray-400">Para buscar te vamos a pedir que crees tu cuenta gratuita.</p>
                    @endif
                </div>
            </form>
        @endif
    </div>
</main>
@endsection

@push('scripts')
<script @cspNonce>
function photoLookupForm(opts) {
    return {
        max: opts.max,
        maxSizeMb: opts.maxSizeMb,
        items: [],
        error: '',
        submitting: false,

        add(fileList) {
            this.error = '';

            for (const file of Array.from(fileList || [])) {
                if (this.items.length >= this.max) {
                    this.error = `Podés subir hasta ${this.max} fotos.`;
                    break;
                }
                if (!/^image\/(jpe?g|png|webp)$/i.test(file.type)) {
                    this.error = `"${file.name}" no es una foto JPG, PNG o WEBP.`;
                    continue;
                }
                if (file.size > this.maxSizeMb * 1024 * 1024) {
                    this.error = `"${file.name}" pesa más de ${this.maxSizeMb}MB.`;
                    continue;
                }
                this.items.push({ id: Math.random().toString(36).slice(2), file, preview: URL.createObjectURL(file) });
            }

            this.sync();
        },

        remove(index) {
            URL.revokeObjectURL(this.items[index].preview);
            this.items.splice(index, 1);
            this.sync();
        },

        sync() {
            if (!this.$refs.payload) {
                return;
            }
            const transfer = new DataTransfer();
            this.items.forEach(item => transfer.items.add(item.file));
            this.$refs.payload.files = transfer.files;
        },
    };
}
</script>
@endpush
