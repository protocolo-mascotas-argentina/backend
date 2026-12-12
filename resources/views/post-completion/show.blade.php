@extends('layouts.landing')

@section('title', 'Completá tu publicación')

@section('content')

@include('landing.header')

<div class="bg-gray-50 px-4 py-8 dark:bg-gray-900 sm:py-12">
    <div class="mx-auto flex w-full max-w-xl flex-col gap-6"
         x-data="postCompletion(@js($gaps))" @completion-saved="onSaved($event)">
        <header class="flex flex-col gap-2">
            <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">Completá el aviso de {{ $petName }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400" @if($gaps !== []) x-show="remaining === 0" x-cloak @endif>No falta nada. El buscador ya puede comparar este aviso con todos los casos cercanos.</p>
            @if($gaps !== [])
                <p class="text-sm text-gray-500 dark:text-gray-400" x-show="remaining > 0">
                    <span x-text="summary">{{ count($gaps) === 1 ? 'Falta un dato' : 'Faltan '.count($gaps).' datos' }}</span>. Cada uno ayuda a que el buscador lo compare mejor con otros casos. Tocá, guardá y listo.
                </p>
            @endif
        </header>

        @if($formSubmission)
            <x-quick-post.published-notice :form-submission="$formSubmission" />
        @endif

        @if(session('completed'))
            <div class="rounded-lg border border-green-200 bg-green-50 p-3 text-sm font-medium text-green-800 dark:border-green-800 dark:bg-green-900/20 dark:text-green-300">
                ¡Guardado!
            </div>
        @endif

        @foreach($gaps as $gap)
            @if($gap === 'photos')
                <section class="flex flex-col gap-3 rounded-2xl bg-white p-5 shadow-sm dark:bg-gray-800 sm:p-6">
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Sumá más fotos</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-300">Cara, cuerpo entero y cualquier marca: con más ángulos es más fácil reconocerlo.</p>
                    <a href="{{ route('pet.profile', $pet) }}#fotos" class="self-start rounded-full bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Agregar fotos</a>
                </section>
                @continue
            @endif

            <form method="post" action="{{ route('pet.completion.update', ['pet' => $pet, 'gap' => $gap]) }}"
                  class="flex flex-col gap-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-gray-800 sm:p-6"
                  x-data="completionCard(@js($gap === 'collar' ? ['idtag' => old('idtag')] : []))"
                  @submit.prevent="submit">
                @csrf
                @method('PUT')

                <p x-show="saved" x-cloak class="flex items-center gap-2 text-sm font-semibold text-green-700 dark:text-green-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    ¡Guardado!
                </p>

                <div x-show="!saved" class="flex flex-col gap-5">
                    @switch($gap)
                        @case('size')
                            <x-quick-post.choice name="size" label="¿De qué tamaño es?"
                                                 :options="['1' => 'Mini', '2' => 'Chico', '3' => 'Mediano', '4' => 'Grande', '5' => 'Gigante']"
                                                 :selected="$guesses['size']" />
                            @break
                        @case('coat_colors')
                            <x-quick-post.swatches name="coat_color_1" label="¿De qué color es, más que nada?" :colors="$coatPalette" :selected="$guesses['coat_color']" />
                            @break
                        @case('coat_length')
                            <x-quick-post.choice name="coat_length" label="¿Cómo tiene el pelo?"
                                                 :options="['0' => 'Sin pelo', '1' => 'Corto', '2' => 'Medio', '3' => 'Largo']"
                                                 :selected="$guesses['coat_length']" />
                            @break
                        @case('collar')
                            <p class="text-sm text-gray-600 dark:text-gray-300">Sólo lo ven quienes gestionan el aviso y el equipo: sirve para comprobar que es tu mascota.</p>
                            <x-quick-post.swatches name="collar_color" label="¿De qué color es el collar?" :colors="$collarPalette" />
                            <x-input id="collar_description" label="¿Cómo es el collar?" name="collar_description" placeholder="Material, tachas, hebilla..." required />
                            <x-quick-post.choice name="idtag" label="¿Tiene chapita con datos?" model="idtag" :options="['Y' => 'Sí', 'N' => 'No', 'U' => 'No sé']" />
                            <div x-show="idtag === 'Y'" x-cloak>
                                <x-input id="idtag_description" label="¿Qué dice la chapita?" name="idtag_description" placeholder="Nombre, teléfono..." />
                            </div>
                            @break
                        @case('age')
                            <x-quick-post.choice name="pet_age_estimate" label="¿Qué edad tiene, más o menos?"
                                                 :options="['P' => 'Cachorro', 'Y' => '1 a 3 años', 'A' => '3 a 6 años', 'M' => '6 a 9 años', 'S' => 'Más de 9']" />
                            @break
                        @case('breed')
                            <div class="flex flex-col gap-2">
                                <label for="breed_id" class="text-sm font-semibold text-gray-900 dark:text-gray-100">¿De qué raza es?</label>
                                <select id="breed_id" name="breed_id"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white px-4 py-3 text-base text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-indigo-400 dark:focus:ring-indigo-900">
                                    <option value=""></option>
                                    @foreach($breedOptions as $breedId => $breedName)
                                        <option value="{{ $breedId }}" @selected((string) old('breed_id') === (string) $breedId)>{{ $breedName }}</option>
                                    @endforeach
                                </select>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Si no sabés, elegí «Mestizo».</p>
                                @error('breed_id')
                                    <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                            @break
                    @endswitch

                    <button type="submit" :disabled="saving"
                            class="self-start rounded-full bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-indigo-200 disabled:cursor-wait disabled:opacity-60 dark:focus-visible:ring-indigo-900">
                        <span x-text="saving ? 'Guardando…' : 'Guardar'">Guardar</span>
                    </button>
                    <p x-show="failed" x-cloak class="text-sm font-medium text-red-600 dark:text-red-400">No pudimos guardar. Revisá tu conexión y probá de nuevo.</p>
                </div>
            </form>
        @endforeach

        <a href="{{ route('pet.profile', $pet) }}" class="text-center text-sm text-gray-500 underline hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
            @if($gaps === [])
                Ver el aviso
            @else
                <span x-text="remaining === 0 ? 'Ver el aviso' : 'Seguir más tarde e ir al aviso'">Seguir más tarde e ir al aviso</span>
            @endif
        </a>
    </div>
</div>

@endsection
