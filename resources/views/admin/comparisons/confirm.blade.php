@extends('layouts.landing')

@section('title', 'Generar Comparativa')

@section('content')

@include('landing.header')

<div class="flex">
    <div class="m-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4">

        <div class="mt-5 mb-10 bg-white rounded-lg shadow">

            <div class="bg-white px-6 py-8 lg:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-base font-semibold leading-7 text-indigo-600">Comparativas</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-gray-600 sm:text-4xl">No existe comparativa</h2>
                    <p class="mt-4 text-lg leading-8 text-gray-600">
                        Todavía no hay una comparativa entre estos casos. ¿Querés generarla ahora?
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 px-6 pb-6">
                <div class="border border-gray-200 rounded-lg p-4 text-center">
                    <span class="inline-block mb-2 px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">Perdido</span>
                    <img src="{{ $lostPet->getThumbnailURL() }}" alt="{{ $lostPet->pet_name }}" class="w-32 h-32 object-cover rounded-lg mx-auto" />
                    <p class="mt-2 font-semibold text-gray-700">{{ $lostPet->pet_name }}</p>
                    <p class="text-sm text-gray-500">MMN {{ $lostPet->petable?->id }}</p>
                </div>

                <div class="border border-gray-200 rounded-lg p-4 text-center">
                    @if ($type === 'comparison')
                        <span class="inline-block mb-2 px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Encontrado</span>
                    @else
                        <span class="inline-block mb-2 px-3 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">Avistado</span>
                    @endif
                    <img src="{{ $counterpart->getThumbnailURL() }}" alt="{{ $counterpart->pet_name }}" class="w-32 h-32 object-cover rounded-lg mx-auto" />
                    <p class="mt-2 font-semibold text-gray-700">{{ $counterpart->pet_name }}</p>
                    <p class="text-sm text-gray-500">MMN {{ $counterpart->petable?->id }}</p>
                </div>
            </div>

            <div class="flex flex-row-reverse gap-3 p-6 border-t border-gray-100">
                <form method="post" action="{{ route('admin.comparisons.trigger') }}">
                    @csrf
                    <input type="hidden" name="mmn1" value="{{ $mmn1 }}" />
                    <input type="hidden" name="mmn2" value="{{ $mmn2 }}" />
                    <button type="submit" class="rounded-md border border-2 border-gray-900 hover:border-green-700 text-xl px-5 py-2.5 font-bold tracking-wide text-black hover:bg-green-200 hover:text-green-700 focus:outline-none transition duration-300 transform active:scale-95 ease-in-out">
                        Generar comparativa
                    </button>
                </form>
                <a href="{{ route('admin.comparisons.find.index') }}" class="rounded-md border border-2 border-gray-300 text-xl px-5 py-2.5 font-bold tracking-wide text-gray-600 hover:bg-gray-100 focus:outline-none transition duration-300 transform active:scale-95 ease-in-out">
                    Cancelar
                </a>
            </div>

        </div>
    </div>
</div>

@endsection
