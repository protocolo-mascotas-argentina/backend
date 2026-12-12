@extends('layouts.landing')

@section('title', 'Editar IDM ' . $credential->reference())

@section('content')

@include('landing.header')

<div class="bg-gray-50 dark:bg-gray-900">
    <div class="mx-auto max-w-2xl px-4 py-10">

        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Editar el IDM de {{ $credential->pet_name }}</h1>
        <p class="mt-2 text-gray-600 dark:text-gray-300">
            La historia, la salud y el carácter los cambiás gratis, cuando quieras. Los datos que identifican
            a la mascota son lo que el documento certifica: corregirlos implica reemitir la credencial.
        </p>

        @include('_validation-errors')

        @if(session('success'))
            <div class="dui-alert dui-alert-success my-6">{{ session('success') }}</div>
        @endif

        <form method="post" action="{{ route('credential.update', ['petCredential' => $credential->token]) }}" class="mt-8">
            @csrf
            @method('PUT')

            <div class="rounded-2xl bg-white p-6 shadow dark:bg-gray-800">
                <h2 class="mb-4 text-lg font-bold text-gray-900 dark:text-white">Ficha (gratis)</h2>

                <x-textarea id="story" name="story" label="Su historia" rows="4" :default="$credential->story" />
                <x-textarea id="health_notes" name="health_notes" label="Salud" rows="3" :default="$credential->health_notes" />
                <x-textarea id="personality_notes" name="personality_notes" label="Carácter" rows="3" :default="$credential->personality_notes" />
                <x-textarea id="additional_notes" name="additional_notes" label="Notas adicionales" rows="2" :default="$credential->additional_notes" />

                <div class="mt-6 border-t border-gray-100 pt-6 dark:border-gray-700">
                    <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">Señas que cambian con los años</h3>
                    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
                        El peso, la altura y las marcas cambian a lo largo de la vida de una mascota. Actualizalos cuando quieras, sin cargo.
                    </p>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <x-input id="pet_weight_kg" label="Peso (kg)" name="pet_weight_kg" type="number" step="0.1" :default="$pet?->weight_kg" />
                        <x-input id="pet_height_cm" label="Altura a la cruz (cm)" name="pet_height_cm" type="number" :default="$pet?->height_cm" />
                    </div>

                    <x-input id="pet_tail_notes" label="Detalle de la cola" name="pet_tail_notes" :default="$pet?->tail_notes" />

                    <x-textarea id="pet_remarks" name="pet_remarks" label="Marcas distintivas" rows="4" :default="$pet?->description" />
                </div>

                <div class="mt-6 border-t border-gray-100 pt-6 dark:border-gray-700">
                    <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">Registros sanitarios</h3>

                    <x-input id="sterilized_at" label="Fecha de castración" name="sterilized_at" type="date" :default="$credential->sterilized_at?->format('Y-m-d')" />
                    <x-input id="sterilized_by" label="Veterinaria" name="sterilized_by" :default="$credential->sterilized_by" />
                    <x-input id="health_book_number" label="N° de libreta sanitaria" name="health_book_number" :default="$credential->health_book_number" />
                    <x-input id="rabies_vaccinated_at" label="Última antirrábica" name="rabies_vaccinated_at" type="date" :default="$credential->rabies_vaccinated_at?->format('Y-m-d')" />
                </div>
            </div>

            <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-6 dark:border-amber-800 dark:bg-amber-900/20">
                <h2 class="text-lg font-bold text-amber-900 dark:text-amber-100">Datos de identidad</h2>
                <p class="mt-1 text-sm text-amber-900/80 dark:text-amber-100/80">
                    Cambiar cualquiera de estos campos genera una nueva versión del IDM al guardar. La versión anterior queda registrada.
                </p>

                <div class="mt-4">
                    <x-input id="pet_name" label="Nombre" name="pet_name" :default="$credential->pet_name" />

                    <x-select id="gender" label="Sexo" name="gender">
                        <option value="M" {{ $credential->gender === 'M' ? 'selected' : '' }}>Macho</option>
                        <option value="F" {{ $credential->gender === 'F' ? 'selected' : '' }}>Hembra</option>
                    </x-select>

                    <x-input id="microchip_id" label="Microchip" name="microchip_id" :default="$credential->microchip_id" />
                    <x-input id="microchip_provider" label="Proveedor de microchip" name="microchip_provider" :default="$credential->microchip_provider" />
                    <x-input id="tattoo_code" label="Tatuaje identificatorio" name="tattoo_code" :default="$credential->tattoo_code" />
                </div>
            </div>

            <button type="submit" class="dui-btn dui-btn-primary mt-6 w-full">Guardar cambios</button>
        </form>
    </div>
</div>
@endsection
