@extends('layouts.landing')

@section('title', 'Buscar Comparativa')

@section('content')

@include('landing.header')

<form id="findComparison" method="get" action="{{ route('admin.comparisons.find.result') }}">
@csrf

<div class="flex">
    <div class="m-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/4">

        @include('_validation-errors')

        <div>
            <div class="mt-5 mb-10 bg-white rounded-lg shadow">

                <div class="bg-white px-6 py-24 sm:py-8 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="text-base font-semibold leading-7 text-indigo-600">Comparativas</p>
                        <h2 class="mt-2 text-4xl font-bold tracking-tight text-gray-600 sm:text-6xl">Buscar Comparativa</h2>
                        <p class="mt-6 text-lg leading-8 text-gray-600">Ingresá dos MMN (Perdido + Encontrado o Perdido + Avistado) para ver la comparativa. Si no existe, se puede generar.</p>
                    </div>
                </div>

                <div class="px-5 pb-5">
                    <x-input id="mmn1" label="MMN 1" name="mmn1" type="number" placeholder="Ej: 12345" required />
                    <x-input id="mmn2" label="MMN 2" name="mmn2" type="number" placeholder="Ej: 67890" required />
                </div>

                <div class="flex flex-row-reverse p-3">
                    <div class="flex-initial">
                        <button id="submitFind" type="submit" class="rounded-md border border-2 border-gray-900 hover:border-blue-700 flex items-center text-2xl px-5 py-2.5 font-bold tracking-wide text-black capitalize hover:bg-blue-200 hover:text-blue-600 focus:outline-none transition duration-300 transform active:scale-95 ease-in-out">
                            <span class="mx-1">Buscar</span>
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

</form>
@endsection
