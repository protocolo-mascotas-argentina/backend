@extends('layouts.landing')

@section('title', "Comparaciones con {$pet->name}")

@push('styles')
@endpush

@section('content')

@include('landing.header')
<div class="bg-white py-4 sm:py-10">
    <div class="mx-auto lg:px-2">
        <div class="mx-auto text-center py-12">
            <h2 class="text-3xl py-4 font-bold tracking-tight text-gray-900 sm:text-4xl">Comparaciones con {{ $pet->name ?? $pet->breed }}</h2>
            <p class="mt-2 text-lg leading-8 text-gray-600">Aquí se listan las comparaciones automáticas efectuadas por el buscador de Misión Mascota.</p>
        </div>

        <div class="mx-auto max-w-2xl lg:max-w-4xl">
            <div class="mt-2 space-y-6 lg:mt-6 lg:space-y-6">
                @foreach($petComparisons as $petComparison)
                <article class="relative isolate flex flex-col gap-2 lg:flex-row rounded-xl bg-gray-50 py-4 px-2">
                    <a href="{{ route('pet.profile', $petComparison->lostPet->petable) }}" target="lost_pet_{{ $petComparison->lostPet->petable->id }}">
                        <div class="relative aspect-[1/1] sm:aspect-[1/1] lg:aspect-square lg:w-64 lg:shrink-0">
                            <img class="h-64 w-64 absolute inset-0 h-full w-full rounded-2xl bg-gray-50 object-contain border border-2 border-red-500" src="{{ $petComparison->lostPet->getThumbnailURL() }}" alt="Foto de Mascota Extraviada">
                            <div class="absolute inset-0 rounded-2xl ring-1 ring-inset ring-gray-900/10"></div>
                        </div>
                    </a>
                    <a href="{{ route('pet.profile', $petComparison->foundPet->petable) }}" target="found_pet_{{ $petComparison->foundPet->petable->id }}">
                        <div class="relative aspect-[1/1] sm:aspect-[1/1] lg:aspect-square lg:w-64 lg:shrink-0">
                            <img class="h-64 w-64 absolute inset-0 h-full w-full rounded-2xl bg-gray-50 object-contain border border-2 border-emerald-500" src="{{ $petComparison->foundPet->getThumbnailURL() }}" alt="Foto de Mascota Encontrada">
                            <div class="absolute inset-0 rounded-2xl ring-1 ring-inset ring-gray-900/10"></div>
                        </div>
                    </a>
                    <div>
                        <div class="flex items-center gap-x-4 text-xs">
                            <div class="text-sm text-gray-900"><time datetime="{{ $petComparison->updated_at }}" class="text-gray-500">{{ $petComparison->updated_at->diffForHumans() }}</time></div>
                            <span class="relative z-10 rounded-full bg-gray-100 px-3 py-1.5 font-medium text-gray-600 hover:bg-gray-200">{{ $petComparison->score }} puntos</span>
                            <span class="relative z-10 rounded-full bg-gray-100 px-3 py-1.5 font-medium text-gray-600 hover:bg-gray-200">{{ $petComparison->match }} %</span>
                        </div>
                        <div class="group relative max-w-xl">
                            <h3 class="mt-3 text-lg font-semibold leading-6 text-gray-900 group-hover:text-gray-600">
                                <a href="{{ route('pet.matches.show', $petComparison->id) }}">
                                    <span class="absolute inset-0"></span>
                                    {{ $petComparison->lostPet->pet_name }} y encontrado
                                </a>
                            </h3>
                        </div>
                        <div class="mt-2 flex border-t border-gray-900/5 pt-2">
                            <div class="relative flex items-center gap-x-4">
                                <p class="mt-5 text-sm leading-6 text-gray-600">Distancia: {{ $petComparison->distance }} Kms</p>
                                <p class="mt-5 text-sm leading-6 text-gray-600">Tiempo en calle: {{ $petComparison->lostPet->lost_at->diffInDays($petComparison->foundPet->found_at) }} días</p>
                            </div>
                        </div>
                        <div class="mt-2 flex border-t border-gray-900/5 pt-2">
                            <div class="relative flex items-center gap-x-4">
                                <p class="mt-5 text-sm leading-6 text-gray-600">Razas: {{ $petComparison->lostPet->petable->breed }} vs {{ $petComparison->foundPet->petable->breed }}.</p>
                                <p class="mt-5 text-sm leading-6 text-gray-600">Votos: {{ $petComparison->votes_balance }}.</p>
                            </div>
                        </div>
                        <div class="mt-2 flex border-t border-gray-900/5 pt-2">
                        @if($petComparison->score < $scoreTreshold)
                        <div class="rounded-md bg-red-50 p-4">
                          <div class="flex">
                            <div class="flex-shrink-0">
                              <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                              </svg>
                            </div>
                            <div class="ml-3">
                              <h3 class="text-sm font-medium text-red-800">El motor de comparaciones determinó incompatibilidad.</h3>
                            </div>
                          </div>
                        </div>
                        @else
                        <div class="rounded-md bg-blue-50 p-4">
                          <div class="flex">
                            <div class="flex-shrink-0">
                              <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd" />
                              </svg>
                            </div>
                            <div class="ml-3 flex-1 md:flex md:justify-between">
                              <p class="text-sm text-blue-700">El motor de comparaciones determinó posible compatibilidad sujeta a escrutinio manual.</p>
                            </div>
                          </div>
                        </div>
                        @endif
                        </div>
                    </div>
                </article>
                @endforeach

            <div class="my-8">
            {{ $petComparisons->links() }}
            </div>

            </div>
        </div>
    </div>
</div>
@endsection
