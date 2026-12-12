@extends('layouts.landing')

@section('title', "Comparativa de {$lostPet->pet_name} vs avistaje")

@section('content')

@include('landing.header')

@php
    $matchThreshold = config('biz.match-treshold');
    $matchClass = $petSightseeing->match >= $matchThreshold
        ? 'text-green-700 bg-green-100 dark:text-green-300 dark:bg-green-900/40'
        : ($petSightseeing->match >= 60
            ? 'text-yellow-700 bg-yellow-100 dark:text-yellow-300 dark:bg-yellow-900/40'
            : 'text-gray-700 bg-gray-100 dark:text-gray-300 dark:bg-gray-700');
    $barColor = $petSightseeing->match >= $matchThreshold ? 'bg-green-500' : ($petSightseeing->match >= 60 ? 'bg-yellow-500' : 'bg-red-400');
@endphp

<div class="bg-white dark:bg-gray-900 py-8 sm:py-12">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">

        <!-- Back link -->
        <a href="{{ route('pet.sightseeings.index') }}" class="inline-flex items-center gap-1 text-sm text-indigo-600 dark:text-indigo-400 hover:underline mb-6">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Volver a avistajes
        </a>

        <!-- Header -->
        <div class="text-center mb-8">
            <p class="font-mono text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Similitud {{ $petSightseeing->reference() }}</p>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-gray-100">Informe de Similitud</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">
                Perdido {{ $lostPet->petable?->reference() }} vs Avistado {{ $seenPet->petable?->reference() }}
            </p>
        </div>

        <!-- Match Score Banner -->
        <div class="rounded-xl bg-gray-50 dark:bg-gray-800 p-6 mb-8">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <span class="inline-flex items-center rounded-full px-4 py-2 text-2xl font-bold {{ $matchClass }}">
                        {{ $petSightseeing->match }}%
                    </span>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        <div>Puntaje: {{ $petSightseeing->score }} pts</div>
                        <div>Votos: {{ $petSightseeing->votes_balance }}</div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-x-6 gap-y-1 text-sm text-center">
                    <div>
                        <div class="text-gray-500 dark:text-gray-400">Distancia</div>
                        <div class="font-semibold text-gray-900 dark:text-gray-100">{{ $petSightseeing->distance }} km</div>
                    </div>
                    <div>
                        <div class="text-gray-500 dark:text-gray-400">Tiempo en calle</div>
                        <div class="font-semibold text-gray-900 dark:text-gray-100">{{ $petSightseeing->lostPet->lost_at->diffInDays($petSightseeing->seenPet->seen_at) }} días</div>
                    </div>
                </div>
            </div>
            <div class="mt-4 w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3">
                <div class="{{ $barColor }} h-3 rounded-full transition-all duration-300" style="width: {{ $petSightseeing->match }}%"></div>
            </div>
        </div>

        <!-- Side by Side Photos -->
        <div class="grid grid-cols-2 gap-4 sm:gap-6 mb-8">
            <div class="text-center">
                <a href="{{ route('pet.profile', $lostPet->petable) }}" class="block">
                    <div
                        x-data="fadeCarousel({ images: {{ json_encode($lostPetImages) }}, interval: 4000 })"
                        x-init="start()"
                        class="relative overflow-hidden rounded-2xl border-3 border-red-500 bg-gray-100 dark:bg-gray-800 aspect-square group"
                        @mouseenter="pause()" @mouseleave="resume()"
                    >
                        <template x-for="(src, i) in images" :key="i">
                            <img
                                :src="src"
                                alt="Foto de {{ $lostPet->pet_name }}"
                                class="absolute inset-0 w-full h-full object-cover transition-opacity duration-1000 ease-in-out group-hover:scale-105 transform transition-transform duration-200"
                                :class="i === current ? 'opacity-100 z-10' : 'opacity-0 z-0'"
                            >
                        </template>
                        <template x-if="images.length > 1">
                            <div class="absolute bottom-2 left-1/2 -translate-x-1/2 flex gap-1.5 z-20">
                                <template x-for="(src, i) in images" :key="'dot-'+i">
                                    <button
                                        @click.prevent="show(i)"
                                        class="w-2 h-2 rounded-full transition-all duration-300"
                                        :class="i === current ? 'bg-white scale-125' : 'bg-white/50'"
                                    ></button>
                                </template>
                            </div>
                        </template>
                    </div>
                </a>
                <div class="mt-3">
                    <span class="inline-flex items-center rounded-full bg-red-100 dark:bg-red-900/30 px-3 py-1 text-sm font-semibold text-red-700 dark:text-red-300">Perdido</span>
                    <h3 class="mt-1 text-lg font-bold text-gray-900 dark:text-gray-100">{{ $lostPet->pet_name }}</h3>
                    @if($lostPet->lost_at)
                    <p class="text-sm text-gray-500 dark:text-gray-400">Perdido el {{ $lostPet->lost_at->translatedFormat('d M Y') }}</p>
                    @endif
                </div>
            </div>
            <div class="text-center">
                <a href="{{ route('pet.profile', $seenPet->petable) }}" class="block">
                    <div
                        x-data="fadeCarousel({ images: {{ json_encode($seenPetImages) }}, interval: 4000 })"
                        x-init="start()"
                        class="relative overflow-hidden rounded-2xl border-3 border-blue-500 bg-gray-100 dark:bg-gray-800 aspect-square group"
                        @mouseenter="pause()" @mouseleave="resume()"
                    >
                        <template x-for="(src, i) in images" :key="i">
                            <img
                                :src="src"
                                alt="Foto de mascota avistada"
                                class="absolute inset-0 w-full h-full object-cover transition-opacity duration-1000 ease-in-out group-hover:scale-105 transform transition-transform duration-200"
                                :class="i === current ? 'opacity-100 z-10' : 'opacity-0 z-0'"
                            >
                        </template>
                        <template x-if="images.length > 1">
                            <div class="absolute bottom-2 left-1/2 -translate-x-1/2 flex gap-1.5 z-20">
                                <template x-for="(src, i) in images" :key="'dot-'+i">
                                    <button
                                        @click.prevent="show(i)"
                                        class="w-2 h-2 rounded-full transition-all duration-300"
                                        :class="i === current ? 'bg-white scale-125' : 'bg-white/50'"
                                    ></button>
                                </template>
                            </div>
                        </template>
                    </div>
                </a>
                <div class="mt-3">
                    <span class="inline-flex items-center rounded-full bg-blue-100 dark:bg-blue-900/30 px-3 py-1 text-sm font-semibold text-blue-700 dark:text-blue-300">Avistado</span>
                    <h3 class="mt-1 text-lg font-bold text-gray-900 dark:text-gray-100">{{ $seenPet->pet_name ?: 'Sin nombre' }}</h3>
                    @if($seenPet->seen_at)
                    <p class="text-sm text-gray-500 dark:text-gray-400">Visto el {{ $seenPet->seen_at->translatedFormat('d M Y') }}</p>
                    @endif
                </div>
            </div>
        </div>

        <x-comparison.few-photos class="mb-8" :sides="[
            ['name' => $lostPet->pet_name ?: 'la mascota perdida', 'photos' => count($lostPetImages)],
            ['name' => $seenPet->pet_name ?: 'la mascota vista', 'photos' => count($seenPetImages)],
        ]" />

        <x-contact-unlock.card :pair="$petSightseeing" class="mb-8" />

        <!-- Comparison Table -->
        @if($lostPet->petable && $seenPet->petable)
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden mb-8">
            <div class="bg-gray-50 dark:bg-gray-800 px-4 py-3 border-b border-gray-200 dark:border-gray-700">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100">Comparación de Características</h3>
            </div>
            <div class="divide-y divide-gray-200 dark:divide-gray-700">
                <div class="grid grid-cols-5 text-sm">
                    <div class="col-span-2 bg-red-50/50 dark:bg-red-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        <x-gender-label :gender="$lostPet->petable->gender" />
                    </div>
                    <div class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 flex items-center justify-center">
                        Género
                    </div>
                    <div class="col-span-2 bg-blue-50/50 dark:bg-blue-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        <x-gender-label :gender="$seenPet->petable->gender" />
                    </div>
                </div>
                <div class="grid grid-cols-5 text-sm">
                    <div class="col-span-2 bg-red-50/50 dark:bg-red-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        {{ $lostPet->petable->breed ?? 'S/D' }}
                    </div>
                    <div class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 flex items-center justify-center">
                        Raza
                    </div>
                    <div class="col-span-2 bg-blue-50/50 dark:bg-blue-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        {{ $seenPet->petable->breed ?? 'S/D' }}
                    </div>
                </div>
                <div class="grid grid-cols-5 text-sm">
                    <div class="col-span-2 bg-red-50/50 dark:bg-red-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        <x-size-label :size="$lostPet->petable->size" />
                    </div>
                    <div class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 flex items-center justify-center">
                        Tamaño
                    </div>
                    <div class="col-span-2 bg-blue-50/50 dark:bg-blue-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        <x-size-label :size="$seenPet->petable->size" />
                    </div>
                </div>
                <div class="grid grid-cols-5 text-sm">
                    <div class="col-span-2 bg-red-50/50 dark:bg-red-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        {{ $lostPet->petable->age() }} años
                    </div>
                    <div class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 flex items-center justify-center">
                        Edad
                    </div>
                    <div class="col-span-2 bg-blue-50/50 dark:bg-blue-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        {{ $seenPet->petable->age() }} años
                    </div>
                </div>
                <div class="grid grid-cols-5 text-sm">
                    <div class="col-span-2 bg-red-50/50 dark:bg-red-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        <x-coat-length-label :coatLength="$lostPet->petable->coat_length" />
                    </div>
                    <div class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 flex items-center justify-center">
                        Largo pelo
                    </div>
                    <div class="col-span-2 bg-blue-50/50 dark:bg-blue-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        <x-coat-length-label :coatLength="$seenPet->petable->coat_length" />
                    </div>
                </div>
                <div class="grid grid-cols-5 text-sm">
                    <div class="col-span-2 bg-red-50/50 dark:bg-red-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        <x-tail-length-label :tailLength="$lostPet->petable->tail_length" />
                    </div>
                    <div class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 flex items-center justify-center">
                        Largo cola
                    </div>
                    <div class="col-span-2 bg-blue-50/50 dark:bg-blue-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        <x-tail-length-label :tailLength="$seenPet->petable->tail_length" />
                    </div>
                </div>
                <div class="grid grid-cols-5 text-sm">
                    <div class="col-span-2 bg-red-50/50 dark:bg-red-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        <x-neutered-label :neutered="$lostPet->petable->is_neutered" />
                    </div>
                    <div class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 flex items-center justify-center">
                        Castrado
                    </div>
                    <div class="col-span-2 bg-blue-50/50 dark:bg-blue-900/10 px-4 py-3 text-gray-900 dark:text-gray-100">
                        <x-neutered-label :neutered="$seenPet->petable->is_neutered" />
                    </div>
                </div>

                <!-- Colors row -->
                <div class="grid grid-cols-5 text-sm">
                    <div class="col-span-2 bg-red-50/50 dark:bg-red-900/10 px-4 py-3">
                        <x-coat-colors-label :coatColor1="$lostPet->petable->coat_color_1" :coatColor2="$lostPet->petable->coat_color_2" :coatColor3="$lostPet->petable->coat_color_3" />
                    </div>
                    <div class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 flex items-center justify-center">
                        Colores
                    </div>
                    <div class="col-span-2 bg-blue-50/50 dark:bg-blue-900/10 px-4 py-3">
                        <x-coat-colors-label :coatColor1="$seenPet->petable->coat_color_1" :coatColor2="$seenPet->petable->coat_color_2" :coatColor3="$seenPet->petable->coat_color_3" />
                    </div>
                </div>

                <!-- Tags row -->
                @if($lostPet->petable->visibleTags(auth()->user())->isNotEmpty() || $seenPet->petable->tags->isNotEmpty())
                <div class="grid grid-cols-5 text-sm">
                    <div class="col-span-2 bg-red-50/50 dark:bg-red-900/10 px-4 py-3">
                        <div class="flex flex-wrap gap-1">
                            @foreach($lostPet->petable->visibleTags(auth()->user()) as $tag)
                                <span class="inline-flex items-center rounded-full bg-red-100 dark:bg-red-900/30 px-2 py-0.5 text-xs font-medium text-red-700 dark:text-red-300">{{ $tag->name }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 flex items-center justify-center">
                        Etiquetas
                    </div>
                    <div class="col-span-2 bg-blue-50/50 dark:bg-blue-900/10 px-4 py-3">
                        <div class="flex flex-wrap gap-1">
                            @foreach($seenPet->petable->tags as $tag)
                                <span class="inline-flex items-center rounded-full bg-blue-100 dark:bg-blue-900/30 px-2 py-0.5 text-xs font-medium text-blue-700 dark:text-blue-300">{{ $tag->name }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- Description & Story -->
        @if(($lostPet->petable->description ?? null) || ($seenPet->petable->description ?? null) || $lostPet->getStory() || $seenPet->getStory())
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
            @if($lostPet->petable->description ?? null)
            <div class="rounded-xl border border-red-200 dark:border-red-800/50 p-4">
                <h4 class="text-sm font-semibold text-red-700 dark:text-red-400 mb-2">Descripción del perdido</h4>
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ $lostPet->petable->description }}</p>
            </div>
            @endif
            @if($seenPet->petable->description ?? null)
            <div class="rounded-xl border border-blue-200 dark:border-blue-800/50 p-4">
                <h4 class="text-sm font-semibold text-blue-700 dark:text-blue-400 mb-2">Descripción del avistaje</h4>
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ $seenPet->petable->description }}</p>
            </div>
            @endif
            @if($lostPet->getStory())
            <div class="rounded-xl border border-red-200 dark:border-red-800/50 p-4">
                <h4 class="text-sm font-semibold text-red-700 dark:text-red-400 mb-2">Historia</h4>
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ $lostPet->getStory() }}</p>
            </div>
            @endif
            @if($seenPet->getStory())
            <div class="rounded-xl border border-blue-200 dark:border-blue-800/50 p-4">
                <h4 class="text-sm font-semibold text-blue-700 dark:text-blue-400 mb-2">Relato del avistaje</h4>
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ $seenPet->getStory() }}</p>
            </div>
            @endif
        </div>
        @endif

        <!-- Case References -->
        <div class="grid grid-cols-2 gap-4 mb-8">
            <div class="rounded-lg bg-red-50 dark:bg-red-900/20 px-4 py-3">
                <div class="text-xs text-red-500 dark:text-red-400 mb-1">Caso perdido</div>
                <code class="text-sm font-mono text-red-700 dark:text-red-300 break-all">{{ $lostPet->token }}</code>
            </div>
            <div class="rounded-lg bg-blue-50 dark:bg-blue-900/20 px-4 py-3">
                <div class="text-xs text-blue-500 dark:text-blue-400 mb-1">Caso avistaje</div>
                <code class="text-sm font-mono text-blue-700 dark:text-blue-300 break-all">{{ $seenPet->token }}</code>
            </div>
        </div>

        @if ($petSightseeing->isOwnerDismissed())
            <div class="dui-alert dui-alert-warning mb-4 text-sm">La familia que busca revisó este avistaje y dijo que no es su mascota.</div>
        @endif

        <div class="mb-6 flex justify-center">
            <x-review-lists.add-to-list :pair="$petSightseeing" />
        </div>

        <!-- Voting -->
        <div class="flex flex-col items-center gap-3 mb-8">
            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300">¿Qué te parece esta comparativa?</h4>
            <div class="flex flex-wrap items-center justify-center gap-3">
                @if(! $petSightseeing->isUpVotedBy(auth()->user()))
                <button class="vote-button inline-flex items-center gap-x-1.5 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 transition-colors duration-150" data-pet-sightseeing-id="{{ $petSightseeing->id }}" data-vote-type="upvote">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.633 10.25c.806 0 1.533-.446 2.031-1.08a9.041 9.041 0 0 1 2.861-2.4c.723-.384 1.35-.956 1.653-1.715a4.498 4.498 0 0 0 .322-1.672V2.75a.75.75 0 0 1 .75-.75 2.25 2.25 0 0 1 2.25 2.25c0 1.152-.26 2.243-.723 3.218-.266.558.107 1.282.725 1.282m0 0h3.126c1.026 0 1.945.694 2.054 1.715.045.422.068.85.068 1.285a11.95 11.95 0 0 1-2.649 7.521c-.388.482-.987.729-1.605.729H13.48c-.483 0-.964-.078-1.423-.23l-3.114-1.04a4.501 4.501 0 0 0-1.423-.23H5.904m10.598-9.75H14.25M5.904 18.5c.083.205.173.405.27.602.197.4-.078.898-.523.898h-.908c-.889 0-1.713-.518-1.972-1.368a12 12 0 0 1-.521-3.507c0-1.553.295-3.036.831-4.398C3.387 9.953 4.167 9.5 5 9.5h1.053c.472 0 .745.556.5.96a8.958 8.958 0 0 0-1.302 4.665c0 1.194.232 2.333.654 3.375Z" />
                    </svg>
                    Se parecen
                </button>
                @endif
                @if(! $petSightseeing->isDownVotedBy(auth()->user()))
                <button class="vote-button inline-flex items-center gap-x-1.5 rounded-lg bg-gray-200 dark:bg-gray-600 px-4 py-2.5 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors duration-150" data-pet-sightseeing-id="{{ $petSightseeing->id }}" data-vote-type="downvote">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.498 15.25H4.372c-1.026 0-1.945-.694-2.054-1.715a12.137 12.137 0 0 1-.068-1.285c0-2.848.992-5.464 2.649-7.521C5.287 4.247 5.886 4 6.504 4h4.016a4.5 4.5 0 0 1 1.423.23l3.114 1.04a4.5 4.5 0 0 0 1.423.23h1.294M7.498 15.25c.618 0 .991.724.725 1.282A7.471 7.471 0 0 0 7.5 19.75 2.25 2.25 0 0 0 9.75 22a.75.75 0 0 0 .75-.75v-.633c0-.573.11-1.14.322-1.672.304-.76.93-1.33 1.653-1.715a9.04 9.04 0 0 0 2.86-2.4c.498-.634 1.226-1.08 2.032-1.08h.384m-10.253 1.5H9.7m8.075-9.75c.01.05.027.1.05.148.593 1.2.925 2.55.925 3.977 0 1.487-.36 2.89-.999 4.125m.023-8.25c-.076-.365.183-.75.575-.75h.908c.889 0 1.713.518 1.972 1.368.339 1.11.521 2.287.521 3.507 0 1.553-.295 3.036-.831 4.398-.306.774-1.086 1.227-1.918 1.227h-1.053c-.472 0-.745-.556-.5-.96a8.95 8.95 0 0 0 .303-.54" />
                    </svg>
                    No se parecen
                </button>
                @endif
            </div>
        </div>

        <!-- Timestamps -->
        <div class="text-center text-xs text-gray-400 dark:text-gray-500">
            <p>Similitud detectada {{ $petSightseeing->created_at->diffForHumans() }} &middot; Actualizada {{ $petSightseeing->updated_at->diffForHumans() }}</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script @cspNonce>
function fadeCarousel({ images, interval }) {
    return {
        images,
        current: 0,
        timer: null,
        delay: interval || 4000,

        start() {
            if (this.images.length <= 1) return;
            this.timer = setInterval(() => this.next(), this.delay);
        },

        pause() {
            clearInterval(this.timer);
            this.timer = null;
        },

        resume() {
            if (!this.timer && this.images.length > 1) {
                this.start();
            }
        },

        next() {
            this.current = (this.current + 1) % this.images.length;
        },

        show(index) {
            this.current = index;
            this.pause();
            this.start();
        },
    };
}
</script>
@auth
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.vote-button').forEach(button => {
        button.addEventListener('click', function() {
            const petSightseeingId = this.getAttribute('data-pet-sightseeing-id');
            const voteType = this.getAttribute('data-vote-type');
            const route = (voteType === 'upvote' ? `{{ route('pet.sightseeings.upvote', ['petSightseeing' => '__ID__']) }}` : `{{ route('pet.sightseeings.downvote', ['petSightseeing' => '__ID__']) }}`).replace('__ID__', petSightseeingId);

            this.disabled = true;
            this.classList.add('opacity-50');

            fetch(route, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id: petSightseeingId })
            })
            .then(response => response.json())
            .then(data => {
                if(data.status == 'OK') {
                    this.innerHTML = voteType === 'upvote'
                        ? '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Votado'
                        : '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Desestimado';
                    this.classList.remove('opacity-50');
                    this.classList.add('bg-gray-400', 'dark:bg-gray-600', 'cursor-default');
                } else {
                    this.disabled = false;
                    this.classList.remove('opacity-50');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.disabled = false;
                this.classList.remove('opacity-50');
            });
        });
    });
});
</script>
@else
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.vote-button').forEach(button => {
        button.addEventListener('click', function() {
            Swal.fire({
              title: '¡También podés ayudar!',
              text: '¡Tu opinión es crucial! Registrate como colaborador y ayudanos a confirmar o descartar casos de similitudes entre animales. Hacete parte de nuestra comunidad y participá activamente en las comparativas de animales perdidos y encontrados. ¡Tu voto puede hacer la diferencia!',
              icon: 'warning',
              confirmButtonText: 'Ok'
            });
        });
    });
});
</script>
@endauth
@endpush
