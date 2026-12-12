@extends('layouts.landing')

@section('title', 'Buscar Mascota')

@push('head')

<script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>

<style @cspNonce>
.is-invalid {
    border-color: #dc3545 !important; /* Red border to highlight invalid fields */
}

.invalid-feedback {
    color: #dc3545; /* Red text for error messages */
    font-size: 0.875em;
    margin-top: 0.25rem;
}
</style>
@endpush

@section('content')

@include('landing.header')

<form id="findPetForm" method="get" action="{{ route('find-pets.execute') }}">
@csrf

<div class="flex bg-gray-100">
    <div class="m-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/4">

        @include('_validation-errors')

        <div>
            <div class="mt-5 mb-10 bg-white rounded-lg shadow">

            <div class="bg-white px-6 py-24 sm:py-8 lg:px-8">
              <div class="mx-auto max-w-2xl text-center">
                <p class="text-base font-semibold leading-7 text-indigo-600">Buscador Manual</p>
                <h2 class="mt-2 text-4xl font-bold tracking-tight text-pink-600 sm:text-6xl">Buscar Caninos</h2>
                <p class="mt-6 text-lg leading-8 text-gray-600">El siguiente formulario permite hacer búsquedas amplias por criterios básicos.</p>
                <p class="mt-6 text-lg leading-8 text-gray-600">Esta función es nueva y por el momento sólo permite búsquedas por criterios básicos como sexo, largo aproximado de pelaje, color aproximado de pelaje, ubicación y fecha. Pronto habrán más herramientas para acotar la búsqueda con otros criterios.</p>
              </div>
            </div>

                <div class="px-5 pb-5">

                    <x-info-paragraph>
                        Busco mascotas en el registro de ...
                    </x-info-paragraph>

                    <x-select id="pet_species" label="Especie" name="pet_species" required>
                        <option value="{{ \App\Utils\Enums\Species::DOG->value }}" {{ old('pet_species') == \App\Utils\Enums\Species::DOG->value ? 'selected' : '' }}>Caninos</option>
                        <option value="{{ \App\Utils\Enums\Species::CAT->value }}" {{ old('pet_species') == \App\Utils\Enums\Species::CAT->value ? 'selected' : '' }}>Felinos</option>
                    </x-select>

                    <x-select id="condition" label="Registro" name="condition" required>
                        <option value="lost" {{ old('condition') == 'lost' ? 'selected' : '' }}>Perdidos</option>
                        <option value="found" {{ old('condition') == 'found' ? 'selected' : '' }}>Encontrados</option>
                        <option value="seen" {{ old('condition') == 'seen' ? 'selected' : '' }}>Avistados</option>
                    </x-select>

                </div>

                <div class="px-5 pb-5">

                    <x-info-paragraph>
                        ... de nombre...
                    </x-info-paragraph>

                    <x-input id="name" label="Nombre" name="name" placeholder="" default="{{ old('name') }}" />

                    <span class="lost-info hidden">
                    <x-info-paragraph>
                        ... perdido cerca de...
                    </x-info-paragraph>
                    </span>


                    <span class="found-info hidden">
                    <x-info-paragraph>
                        ... encontrado cerca de...
                    </x-info-paragraph>
                    </span>

                    <x-input id="city" label="Ciudad" name="city" placeholder="" />

                    <x-select id="state" label="Provincia" name="state" required>
                        <option value="Ciudad Autónoma de Buenos Aires" {{ old('state') == 'Ciudad Autónoma de Buenos Aires' ? 'selected' : '' }}>Ciudad Autónoma de Buenos Aires</option>
                        <option value="Buenos Aires" {{ old('state') == 'Buenos Aires' ? 'selected' : '' }}>Buenos Aires</option>
                        <option value="Catamarca" {{ old('state') == 'Catamarca' ? 'selected' : '' }}>Catamarca</option>
                        <option value="Chaco" {{ old('state') == 'Chaco' ? 'selected' : '' }}>Chaco</option>
                        <option value="Chubut" {{ old('state') == 'Chubut' ? 'selected' : '' }}>Chubut</option>
                        <option value="Córdoba" {{ old('state') == 'Córdoba' ? 'selected' : '' }}>Córdoba</option>
                        <option value="Corrientes" {{ old('state') == 'Corrientes' ? 'selected' : '' }}>Corrientes</option>
                        <option value="Entre Ríos" {{ old('state') == 'Entre Ríos' ? 'selected' : '' }}>Entre Ríos</option>
                        <option value="Formosa" {{ old('state') == 'Formosa' ? 'selected' : '' }}>Formosa</option>
                        <option value="Jujuy" {{ old('state') == 'Jujuy' ? 'selected' : '' }}>Jujuy</option>
                        <option value="La Pampa" {{ old('state') == 'La Pampa' ? 'selected' : '' }}>La Pampa</option>
                        <option value="La Rioja" {{ old('state') == 'La Rioja' ? 'selected' : '' }}>La Rioja</option>
                        <option value="Mendoza" {{ old('state') == 'Mendoza' ? 'selected' : '' }}>Mendoza</option>
                        <option value="Misiones" {{ old('state') == 'Misiones' ? 'selected' : '' }}>Misiones</option>
                        <option value="Neuquén" {{ old('state') == 'Neuquén' ? 'selected' : '' }}>Neuquén</option>
                        <option value="Río Negro" {{ old('state') == 'Río Negro' ? 'selected' : '' }}>Río Negro</option>
                        <option value="Salta" {{ old('state') == 'Salta' ? 'selected' : '' }}>Salta</option>
                        <option value="San Juan" {{ old('state') == 'San Juan' ? 'selected' : '' }}>San Juan</option>
                        <option value="San Luis" {{ old('state') == 'San Luis' ? 'selected' : '' }}>San Luis</option>
                        <option value="Santa Cruz" {{ old('state') == 'Santa Cruz' ? 'selected' : '' }}>Santa Cruz</option>
                        <option value="Santa Fe" {{ old('state') == 'Santa Fe' ? 'selected' : '' }}>Santa Fe</option>
                        <option value="Santiago del Estero" {{ old('state') == 'Santiago del Estero' ? 'selected' : '' }}>Santiago del Estero</option>
                        <option value="Tierra del Fuego" {{ old('state') == 'Tierra del Fuego' ? 'selected' : '' }}>Tierra del Fuego</option>
                        <option value="Tucumán" {{ old('state') == 'Tucumán' ? 'selected' : '' }}>Tucumán</option>
                    </x-select>

                    <x-info-paragraph>
                        ... de sexo ...
                    </x-info-paragraph>

                    <x-select id="pet_gender" label="Sexo" name="pet_gender">
                        <option value="" {{ old('pet_gender') == '' ? 'selected' : '' }}></option>
                        <option value="{{ \App\Utils\Enums\Gender::FEMALE->value }}" {{ old('pet_gender') == \App\Utils\Enums\Gender::FEMALE->value ? 'selected' : '' }}>Hembra</option>
                        <option value="{{ \App\Utils\Enums\Gender::MALE->value }}" {{ old('pet_gender') == \App\Utils\Enums\Gender::MALE->value ? 'selected' : '' }}>Macho</option>
                        <option value="{{ \App\Utils\Enums\Gender::UNDETERMINED->value }}" {{ old('pet_gender') == \App\Utils\Enums\Gender::UNDETERMINED->value ? 'selected' : '' }}>Indistinto</option>
                    </x-select>

                    <x-info-paragraph>
                        ... de porte ...
                    </x-info-paragraph>

                    <x-select id="size" label="Porte" name="size">
                        <option value="" {{ old('size') == '' ? 'selected' : '' }}>Indistinto</option>
                        <option value="1" {{ old('size') == '1' ? 'selected' : '' }}>Mini / Toy</option>
                        <option value="2" {{ old('size') == '2' ? 'selected' : '' }}>Pequeño</option>
                        <option value="3" {{ old('size') == '3' ? 'selected' : '' }}>Mediano</option>
                        <option value="4" {{ old('size') == '4' ? 'selected' : '' }}>Grande</option>
                        <option value="5" {{ old('size') == '5' ? 'selected' : '' }}>Gigante</option>
                    </x-select>

                    <x-info-paragraph>
                        ... con pelaje ...
                    </x-info-paragraph>

                    <x-select id="coat_length" label="Largo del pelaje" name="coat_length">
                        <option value="" {{ old('coat_length') == '' ? 'selected' : '' }}></option>
                        <option value="0" {{ old('coat_length') == '0' ? 'selected' : '' }}>Sin pelo</option>
                        <option value="1" {{ old('coat_length') == '1' ? 'selected' : '' }}>Pelo Corto</option>
                        <option value="2" {{ old('coat_length') == '2' ? 'selected' : '' }}>Pelo Medio</option>
                        <option value="3" {{ old('coat_length') == '3' ? 'selected' : '' }}>Pelo Largo</option>
                    </x-select>

                    <x-color-picker label="Color Principal"  target="coat_color_1" :colors="$coatColors"></x-color-picker>
                    <x-color-picker label="Color Secundario"  target="coat_color_2" :colors="$coatColors"></x-color-picker>

                </div>

                <span class="lost-info hidden">
                <x-info-paragraph>
                        ... perdido con fecha igual o anterior a ...
                </x-info-paragraph>
                </span>

                <span class="found-info hidden">
                <x-info-paragraph>
                        ... encontrado con fecha igual o posterior a ...
                </x-info-paragraph>
                </span>

                <div class="px-5 pb-5">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                    <x-input id="day" label="Día" name="day" placeholder="día" default="{{ date('d') }}" />
                    <x-select id="month" label="Mes" name="month" required>
                        <option value="" {{ old('month', date('n')) == '' ? 'selected' : '' }}></option>
                        <option value="1" {{ old('month', date('n')) == '1' ? 'selected' : '' }}>Enero</option>
                        <option value="2" {{ old('month', date('n')) == '2' ? 'selected' : '' }}>Febrero</option>
                        <option value="3" {{ old('month', date('n')) == '3' ? 'selected' : '' }}>Marzo</option>
                        <option value="4" {{ old('month', date('n')) == '4' ? 'selected' : '' }}>Abril</option>
                        <option value="5" {{ old('month', date('n')) == '5' ? 'selected' : '' }}>Mayo</option>
                        <option value="6" {{ old('month', date('n')) == '6' ? 'selected' : '' }}>Junio</option>
                        <option value="7" {{ old('month', date('n')) == '7' ? 'selected' : '' }}>Julio</option>
                        <option value="8" {{ old('month', date('n')) == '8' ? 'selected' : '' }}>Agosto</option>
                        <option value="9" {{ old('month', date('n')) == '9' ? 'selected' : '' }}>Septiembre</option>
                        <option value="10" {{ old('month', date('n')) == '10' ? 'selected' : '' }}>Octubre</option>
                        <option value="11" {{ old('month', date('n')) == '11' ? 'selected' : '' }}>Noviembre</option>
                        <option value="12" {{ old('month', date('n')) == '12' ? 'selected' : '' }}>Diciembre</option>
                    </x-select>

                    <x-input id="year" label="Año" name="year" placeholder="Año" default="{{ date('Y') }}" />

                    </div>

                </div>

                <hr class="mt-4">
                <div class="p-3">
                    <p class="text-gray-800"></p>
                    <div id="validationErrors" class="hidden text-red-500"></div>
                </div>
                <div class="flex flex-row-reverse p-3">
                    <div class="flex-initial">
                        <button id="submitForm" type="submit" class="rounded-md border border-2 border-gray-900 hover:border-pink-700 flex items-center text-3xl px-5 py-2.5 font-bold tracking-wide text-black capitalize rounded-md  hover:bg-pink-200 hover:fill-current hover:text-pink-600 focus:outline-none transition duration-300 transform active:scale-95 ease-in-out">
                            <svg class="w-8 h-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                            </svg>
                            <span class="pl-2 mx-1">Buscar</span>
                        </button>
                    </div>
                </div>
            </div>
{{--
            <div class="mt-5 bg-white shadow cursor-pointer rounded-xl">
                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden">
                        <ul>
                            <li class="text-xs text-gray-600 uppercase ">Receiver</li>
                            <li>Max Mustermann</li>
                            <li>Musterstrasse 1</li>
                            <li>4020 Linz</li>
                        </ul>
                    </div>
                    <div class="flex-1 py-5 pl-1 overflow-hidden">
                        <ul>
                            <li class="text-xs text-gray-600 uppercase">Sender</li>
                            <li>Rick Astley</li>
                            <li>Rickrolled 11</li>
                            <li>1000 Vienna</li>
                        </ul>
                    </div>
                    <div class="flex-none pt-2.5 pr-2.5 pl-1">
                        <button type="button" class="px-2 py-2 font-medium tracking-wide text-black capitalize transition duration-300 ease-in-out transform rounded-xl hover:bg-gray-300 focus:outline-none active:scale-95">
                            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 0 24 24" width="24px" fill="#000000">
                                <path d="M0 0h24v24H0V0z" fill="none"></path>
                                <path d="M5 18.08V19h.92l9.06-9.06-.92-.92z" opacity=".3"></path>
                                <path d="M20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.2-.2-.45-.29-.71-.29s-.51.1-.7.29l-1.83 1.83 3.75 3.75 1.83-1.83zM3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM5.92 19H5v-.92l9.06-9.06.92.92L5.92 19z"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
--}}
        </div>
    </div>
</div>
</form>
@endsection

@push('scripts')
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function() {
    const conditionSelector = document.getElementById('condition');

    function toggleElements(condition) {
        const lostElements = document.querySelectorAll('.lost-info');
        const foundElements = document.querySelectorAll('.found-info');

        // Hide all elements first
        lostElements.forEach(el => el.classList.add('hidden'));
        foundElements.forEach(el => el.classList.add('hidden'));

        // Then show elements based on the condition
        if (condition === 'lost') {
            lostElements.forEach(el => el.classList.remove('hidden'));
        } else if (condition === 'found' || condition === 'seen') {
            foundElements.forEach(el => el.classList.remove('hidden'));
        }
    }

    conditionSelector.addEventListener('change', function() {
        toggleElements(this.value);
    });

    // Run once on page load in case there's a pre-selected value
    toggleElements(conditionSelector.value);
});
</script>
@endpush
