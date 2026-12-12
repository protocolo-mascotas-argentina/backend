@extends('layouts.admin')

@section('title', 'Editar datos de mascota')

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

<form id="editPetForm" method="post" action="{{ route('admin.pets.update', $pet) }}" enctype="multipart/form-data">
@csrf

<div class="flex min-h-screen bg-gray-100 dark:bg-gray-900">
    <div class="m-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/4">

        @if (session('status'))
            <div class="dui-alert dui-alert-info my-4">
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @include('_validation-errors')

        <div>
            <div class="mt-5 mb-10 bg-white dark:bg-gray-800 rounded-lg shadow-lg dark:shadow-gray-900/50">

            <div class="bg-white dark:bg-gray-800 px-6 py-24 sm:py-8 lg:px-8">
              <div class="mx-auto max-w-2xl text-center">
                <p class="text-base font-semibold leading-7 text-indigo-600 dark:text-indigo-400">Editar Datos de Mascota</p>
                <h2 class="mt-2 text-4xl font-bold tracking-tight text-red-900 dark:text-red-400 sm:text-6xl">Editar Mascota</h2>
                <p class="mt-6 text-lg leading-8 text-gray-600 dark:text-gray-300">Si sabés de un canino extraviado publicalo acá para buscarlo.</p>
              </div>
            </div>

                <div class="flex">
                    @if($pet?->lostPet)
                    <img alt="Foto de Mascota Perdida" src="{{ $pet?->lostPet?->getThumbnailURL() }}" alt="" class="aspect-[1/1] w-full rounded-2xl bg-gray-100 dark:bg-gray-700 object-contain sm:aspect-[1/1] lg:aspect-[1/1]">
                    @endif
                    @if($pet?->foundPet)
                    <img alt="Foto de Mascota Encontrada" src="{{ $pet?->foundPet?->getThumbnailURL() }}" alt="" class="aspect-[1/1] w-full rounded-2xl bg-gray-100 dark:bg-gray-700 object-contain sm:aspect-[1/1] lg:aspect-[1/1]">
                    @endif
                    @if($pet?->seenPet)
                    <img alt="Foto de Mascota Avistada" src="{{ $pet?->seenPet?->getThumbnailURL() }}" alt="" class="aspect-[1/1] w-full rounded-2xl bg-gray-100 dark:bg-gray-700 object-contain sm:aspect-[1/1] lg:aspect-[1/1]">
                    @endif
                </div>

                {{-- Photo Validation Link --}}
                <div class="px-6 py-4">
                    <a href="{{ route('admin.pets.photo-validation.edit', $pet) }}"
                       class="dui-btn dui-btn-warning dui-btn-sm">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"></path>
                        </svg>
                        @if($pet->hasInvalidPhoto())
                            <span class="font-bold">⚠ Foto Marcada como Inválida - Ver/Editar</span>
                        @else
                            Validar Foto
                        @endif
                    </a>
                    @if($pet->hasInvalidPhoto())
                        <p class="mt-2 text-sm text-yellow-700">
                            Razón: {{ Str::limit($pet->getPhotoInvalidReason(), 80) }}
                        </p>
                    @endif
                </div>

                @if($identifyingMarks !== null)
                    {{-- Señas particulares: team-only, never shown on the post. --}}
                    <div class="px-6 py-4">
                        <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Señas particulares <span class="font-normal text-gray-500 dark:text-gray-400">· solo equipo</span></h3>
                                <a href="{{ route('admin.pet-features.show', $pet) }}" class="text-sm text-orange-600 dark:text-orange-400 hover:underline">Ver y revisar</a>
                            </div>
                            @if($identifyingMarks->isEmpty())
                                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Sin señas cargadas.</p>
                            @else
                                <ul class="mt-2 flex flex-col gap-1 text-sm text-gray-700 dark:text-gray-300">
                                    @foreach($identifyingMarks as $feature)
                                        <li>{{ $feature->text }} <span class="text-xs text-gray-500 dark:text-gray-400">({{ $feature->region->label() }}@if($feature->side), {{ mb_strtolower($feature->side->label()) }}@endif · {{ $feature->status->label() }})</span></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden">
                        <svg class="inline align-text-top text-gray-900 dark:text-gray-100" height="24px" viewBox="0 0 24 24" width="24px" xmlns="http://www.w3.org/2000/svg" fill="currentColor">
                            <g>
                                <path d="m4.88889,2.07407l14.22222,0l0,20l-14.22222,0l0,-20z" fill="none" id="svg_1" stroke="null"></path>
                                <path d="m7.07935,0.05664c-3.87,0 -7,3.13 -7,7c0,5.25 7,13 7,13s7,-7.75 7,-13c0,-3.87 -3.13,-7 -7,-7zm-5,7c0,-2.76 2.24,-5 5,-5s5,2.24 5,5c0,2.88 -2.88,7.19 -5,9.88c-2.08,-2.67 -5,-7.03 -5,-9.88z" id="svg_2"></path>
                                <circle cx="7.04807" cy="6.97256" r="2.5" id="svg_3"></circle>
                            </g>
                        </svg>
                        <h1 class="inline text-2xl font-semibold leading-none text-gray-900 dark:text-gray-100">Datos de tu mascota</h1>

                        <x-info-paragraph>
                            A continuación completá los datos de tu mascota con la mayor precisión posible.
                            Los datos con asterisco rojo son necesarios.
                            Si hay datos que no recordás, podés dejarlos en blanco.
                        </x-info-paragraph>

                    </div>
                </div>
                <div class="px-5 pb-5">

                    <x-input id="name" label="Nombre de la mascota" name="name" placeholder="Nombre" default="{{ old('name', $pet->name) }}" />

                    <div class="my-4">
                        <label for="date_of_birth" class="block text-md font-medium leading-6 text-gray-900 dark:text-gray-100">
                            Fecha de Nacimiento
                        </label>
                        <input type="date" id="date_of_birth" label="Fecha de Nacimiento" name="date_of_birth" value="{{ old('date_of_birth', $pet->date_of_birth?->format('Y-m-d')) }}" class="text-black placeholder-gray-600 w-full px-4 py-2.5 mt-2 text-lg transition duration-500 ease-in-out transform border-transparent rounded-lg bg-gray-200 focus:border-blueGray-500 focus:bg-white dark:text-white dark:bg-gray-600 dark:focus:bg-gray-800 focus:outline-none focus:shadow-outline focus:ring-2 ring-offset-current ring-offset-2 ring-gray-400" />
                        <span class="text-sm text-gray-400 dark:text-gray-500 pt-2">Formato: mes / dia / año</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-1 gap-4">
                        <div>
                            <x-select id="breed_id" label="Raza" name="breed_id">
                                @foreach($breeds as $id => $name)
                                    <option value="{{ $id }}" {{ old('breed_id', $pet->breed_id) == $id ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                                <option value="" {{ old('breed_id', $pet->breed_id) == null ? 'selected' : '' }}>(Otra)</option>
                            </x-select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-1 gap-4" id="breed_other">
                        <x-select id="is_pure_bred" label="Es cruza?" name="is_pure_bred">
                            <option value="N" {{ old('is_pure_bred', $pet->is_pure_bred) == false ? 'selected' : '' }}>Es cruza</option>
                            <option value="Y" {{ old('is_pure_bred', $pet->is_pure_bred) == true ? 'selected' : '' }}>Es puro (pedigree)</option>
                        </x-select>
                    </div>

                    <x-input id="breed" label="Raza (otra)" name="breed" placeholder="Raza" default="{{ old('breed', $pet->breed) }}" />

                    <x-select id="gender" label="Sexo" name="gender" required>
                        <option value="" {{ old('gender', $pet->gender) == '' ? 'selected' : '' }}></option>
                        <option value="{{ \App\Utils\Enums\Gender::FEMALE->value }}" {{ old('gender', $pet->gender) == \App\Utils\Enums\Gender::FEMALE->value ? 'selected' : '' }}>Hembra</option>
                        <option value="{{ \App\Utils\Enums\Gender::MALE->value }}" {{ old('gender', $pet->gender) == \App\Utils\Enums\Gender::MALE->value ? 'selected' : '' }}>Macho</option>
                        @if ($isSeenPet)
                            <option value="{{ \App\Utils\Enums\Gender::UNDETERMINED->value }}" {{ old('gender', $pet->gender) == \App\Utils\Enums\Gender::UNDETERMINED->value ? 'selected' : '' }}>No sé</option>
                        @endif
                    </x-select>

                    <x-select id="neutered" label="¿Está castrada/esterilizada?" name="neutered">
                        <option value="" {{ old('neutered', $pet->is_neutered) == '' ? 'selected' : '' }}></option>
                        <option value="{{ 'Y' }}" {{ old('neutered', $pet->is_neutered) == 'Y' ? 'selected' : '' }}>Sí</option>
                        <option value="{{ 'N' }}" {{ old('neutered', $pet->is_neutered) == 'N' ? 'selected' : '' }}>No</option>
                        <option value="{{ 'U' }}" {{ old('neutered', $pet->is_neutered) == 'U' ? 'selected' : '' }}>No sé</option>
                    </x-select>

                    <x-select id="size" label="Porte" name="size" required>
                        <option value="" {{ old('size', $pet->size) == '' ? 'selected' : '' }}></option>
                        <option value="1" {{ old('size', $pet->size) == '1' ? 'selected' : '' }}>Mini / Toy</option>
                        <option value="2" {{ old('size', $pet->size) == '2' ? 'selected' : '' }}>Pequeño</option>
                        <option value="3" {{ old('size', $pet->size) == '3' ? 'selected' : '' }}>Mediano</option>
                        <option value="4" {{ old('size', $pet->size) == '4' ? 'selected' : '' }}>Grande</option>
                        <option value="5" {{ old('size', $pet->size) == '5' ? 'selected' : '' }}>Gigante</option>
                    </x-select>

                    <x-select id="coat_length" label="Largo del pelaje" name="coat_length" required>
                        <option value="" {{ old('coat_length', $pet->coat_length) == '' ? 'selected' : '' }}></option>
                        <option value="0" {{ old('coat_length', $pet->coat_length) == '0' ? 'selected' : '' }}>Sin pelo</option>
                        <option value="1" {{ old('coat_length', $pet->coat_length) == '1' ? 'selected' : '' }}>Pelo Corto</option>
                        <option value="2" {{ old('coat_length', $pet->coat_length) == '2' ? 'selected' : '' }}>Pelo Medio</option>
                        <option value="3" {{ old('coat_length', $pet->coat_length) == '3' ? 'selected' : '' }}>Pelo Largo</option>
                    </x-select>

                    <x-input id="colors" label="Colores del Pelaje" name="colors" placeholder="Colores del Pelaje" default="{{ old('colors', $pet->colors) }}" />

                    <hr class="my-8 border-gray-200 dark:border-gray-700">

                    <x-color-picker class="mt-6" label="Color Principal"  target="coat_color_1" :colors="$coatColors" default="{{ $pet->coat_color_1 ?? '#00ff00' }}"></x-color-picker>
                    <x-color-picker class="mt-6" label="Color Secundario" target="coat_color_2" :colors="$coatColors" default="{{ $pet->coat_color_2 ?? '#00ff00' }}"></x-color-picker>
                    <x-color-picker class="mt-6" label="Color Adicional"  target="coat_color_3" :colors="$coatColors" default="{{ $pet->coat_color_3 ?? '#00ff00' }}"></x-color-picker>

                    <x-select id="tail_length" label="Largo de Cola / Rabo" name="tail_length">
                        <option value="" {{ old('tail_length', $pet->tail_length) === null ? 'selected' : '' }}>No Sé</option>
                        <option value="0" {{ old('tail_length', $pet->tail_length) == '0' ? 'selected' : '' }}>Sin Cola (Cortada)</option>
                        <option value="1" {{ old('tail_length', $pet->tail_length) == '1' ? 'selected' : '' }}>Con Cola (Natural)</option>
                    </x-select>

                    <hr class="my-8 border-gray-200 dark:border-gray-700">

                    <x-color-picker label="Color de Ojos"  target="eyes_color" :colors="$eyesColors" default="{{ $pet->eyes_color ?? '#00ff00' }}"></x-color-picker>

                    <x-textarea id="description" name="description" label="Descripción" placeholder="descripción de la mascota" default="{{ old('description', $pet->description) }}" />

                </div>

                <div class="px-5 pb-5">

                @include('forms.partials._accessories', ['pet' => $pet, 'requireChoice' => true])

                </div>

                <hr class="mt-4 border-gray-200 dark:border-gray-700">
                <div class="p-3">
                    <p class="text-gray-800 dark:text-gray-200">Estás por editar los datos de esta <span class="text-green-600 dark:text-green-400 font-bold">mascota</span>.</p>
                    <p class="text-gray-800 dark:text-gray-200">Por favor revisá cuidadosamente los datos antes de enviar.</p>
                    <p class="text-gray-800 dark:text-gray-200">Tu publicación será revisada por colaboradores y el buscador automático comenzará a buscar coincidencias.</p>
                    <div id="validationErrors" class="hidden text-red-500 dark:text-red-400"></div>
                </div>
                <div class="flex flex-row-reverse p-3">
                    <div class="flex-initial">
                        <button id="submitForm" type="submit" class="rounded-md border border-2 border-gray-900 dark:border-gray-600 hover:border-blue-700 dark:hover:border-blue-500 flex items-center text-3xl px-5 py-2.5 font-bold tracking-wide text-black dark:text-white capitalize rounded-md hover:bg-blue-200 dark:hover:bg-blue-900 hover:fill-current hover:text-blue-600 dark:hover:text-blue-300 focus:outline-none transition duration-300 transform active:scale-95 ease-in-out">
                            <svg class="w-8 h-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                            </svg>
                            <span class="pl-2 mx-1">Actualizar Datos</span>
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

<div class="mx-auto mb-6 w-full px-4 sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/4">
    <x-review-lists.pet-lists :pet="$pet" />
</div>

@if($instagramPosts !== null)
<div class="mx-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/4 mb-6 px-4" data-admin-instagram>
    <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Instagram</h3>
            <a href="{{ route('admin.instagram.index', ['referencia' => $pet->reference()]) }}" class="dui-btn dui-btn-outline dui-btn-sm">
                {{ $instagramPosts->isEmpty() ? 'Publicar en Instagram' : 'Ver o publicar de nuevo' }}
            </a>
        </div>
        @if($instagramPosts->isEmpty())
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Todavía no se publicó en nuestra cuenta.</p>
        @else
            <ul class="mt-3 flex flex-col gap-2 text-sm text-gray-700 dark:text-gray-300">
                @foreach($instagramPosts as $instagramPost)
                    <li class="flex flex-wrap items-center gap-2">
                        <span class="dui-badge dui-badge-sm {{ $instagramPost->status->badgeClass() }}">{{ $instagramPost->status->label() }}</span>
                        <span>{{ ($instagramPost->published_at ?? $instagramPost->created_at)->format('d/m/Y H:i') }}</span>
                        <span class="text-gray-500 dark:text-gray-400">· {{ $instagramPost->user?->name ?? 'Consola' }}</span>
                        @if($instagramPost->permalink)
                            <a href="{{ $instagramPost->permalink }}" target="_blank" rel="noopener" class="text-orange-600 dark:text-orange-400 hover:underline">Ver en Instagram</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endif

@can('transfer post ownership')
<div class="mx-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/4 mb-6 px-4" data-admin-ownership-link>
    <div class="rounded-lg border border-amber-200 dark:border-amber-900/50 bg-amber-50 dark:bg-amber-900/10 p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h3 class="text-lg font-bold text-amber-700 dark:text-amber-400">Traspasar el aviso</h3>
                <p class="text-sm text-amber-600/80 dark:text-amber-400/70 mt-1">
                    Pasa la publicación a otra cuenta, con o sin esperar que acepte. Se hace desde la ficha, donde también está el historial.
                </p>
            </div>
            <a href="{{ route('pet.profile', $pet).'#traspaso-equipo' }}"
                class="dui-btn dui-btn-warning dui-btn-sm gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"></path>
                </svg>
                Traspasar
            </a>
        </div>
    </div>
</div>
@endcan

@can('manage posts')
<div class="mx-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/4 mb-6 px-4">
    <div class="rounded-lg border border-amber-200 dark:border-amber-900/50 bg-amber-50 dark:bg-amber-900/10 p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h3 class="text-lg font-bold text-amber-700 dark:text-amber-400">Renombrar mascota</h3>
                <p class="text-sm text-amber-600/80 dark:text-amber-400/70 mt-1">
                    Cambia el nombre que identifica a esta mascota en la ficha y en su publicación. Queda registrado en la auditoría.
                </p>
            </div>
            <a href="{{ route('admin.pets.rename-confirm', $pet) }}"
                class="dui-btn dui-btn-warning dui-btn-sm gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                </svg>
                Renombrar
            </a>
        </div>
    </div>
</div>
<div class="mx-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/4 mb-6 px-4">
    <div class="rounded-lg border border-amber-200 dark:border-amber-900/50 bg-amber-50 dark:bg-amber-900/10 p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h3 class="text-lg font-bold text-amber-700 dark:text-amber-400">Corregir especie</h3>
                <p class="text-sm text-amber-600/80 dark:text-amber-400/70 mt-1">
                    Pasa el caso de perro a gato (o al revés) en la ficha, la publicación y el formulario de origen. Queda registrado en la auditoría.
                </p>
            </div>
            <a href="{{ route('admin.pets.species-confirm', $pet) }}"
                class="dui-btn dui-btn-warning dui-btn-sm gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"></path>
                </svg>
                Corregir especie
            </a>
        </div>
    </div>
</div>
<div class="mx-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/4 mb-10 px-4">
    <div class="rounded-lg border border-red-200 dark:border-red-900/50 bg-red-50 dark:bg-red-900/10 p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h3 class="text-lg font-bold text-red-700 dark:text-red-400">Zona de peligro</h3>
                <p class="text-sm text-red-600/80 dark:text-red-400/70 mt-1">
                    Elimina permanentemente esta mascota y todo su contenido relacionado. No se puede deshacer.
                </p>
            </div>
            <a href="{{ route('admin.pets.destroy-confirm', $pet) }}"
                class="dui-btn dui-btn-error dui-btn-sm gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                </svg>
                Eliminar mascota
            </a>
        </div>
    </div>
</div>
@endcan
@endsection

@push('scripts')
<script @cspNonce>
function clearValidationErrors() {
    // Remove all previous error messages
    document.querySelectorAll('.invalid-feedback').forEach(el => el.remove());

    // Remove all highlights from previously invalid fields
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));

    // Hide the validation errors container
    validationErrors.classList.add('hidden');
    validationErrors.innerHTML = '';
}

function disableSubmitButton(disable = true) {
    const submitButton = document.getElementById('submitForm');
    submitButton.disabled = disable;
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('submitForm').addEventListener('click', function(e) {
        e.preventDefault();
        clearValidationErrors();
        disableSubmitButton();

        const form = document.getElementById('editPetForm');
        const formData = new FormData(form);
        const validationErrors = document.getElementById('validationErrors');

        // Clear previous errors
        validationErrors.innerHTML = '';
        validationErrors.classList.add('hidden');

        fetch('{{ route('admin.pets.update', $pet) }}', {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json', // Expecting JSON response
                'X-Requested-With': 'XMLHttpRequest', // To simulate AJAX call
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value // CSRF token
            },
        })
        .then(response => {
            if (!response.ok) {
                throw response;
            }
            return response.json();
        })
        .then(data => {

            Swal.fire({
              title: 'Actualizado',
              text: 'Actualizamos los datos de mascota con éxito.',
              icon: 'success',
              confirmButtonText: 'Ok'
            });

            if (data.redirect) {
                window.location.href = data.redirect;
            } else {
                alert('Error al redireccionar');
            }
        })
        .catch(errorResponse => {
            if (errorResponse.status === 422) { // Validation error

                disableSubmitButton(false);

                Swal.fire({
                  title: 'Por favor verifica los datos',
                  text: 'Hay datos que necesitan revisión para poder publicar, por favor verificar.',
                  icon: 'warning',
                  confirmButtonText: 'Ok'
                });

                errorResponse.json().then(errors => {
                    displayValidationErrors(errors.errors);
                });
            } else {
                alert('An error occurred. Please try again.');
            }
        });

        function displayValidationErrors(errors) {
            validationErrors.classList.remove('hidden');
            let errorsHtml = '<ul>';

            Object.keys(errors).forEach(key => {
                // Find the form field that has the error
                const inputField = document.querySelector(`[name="${key}"]`);
                if (inputField) {
                    inputField.classList.add('is-invalid'); // Add a class to highlight the field

                    // Optionally, create and insert an error message element near the input field
                    const errorMessage = document.createElement('div');
                    errorMessage.classList.add('invalid-feedback'); // Use a class for error messages
                    errorMessage.textContent = errors[key][0]; // Show the first error message
                    if (inputField.nextSibling) {
                        inputField.parentNode.insertBefore(errorMessage, inputField.nextSibling);
                    } else {
                        inputField.parentNode.appendChild(errorMessage);
                    }
                }

                errors[key].forEach(error => {
                    errorsHtml += `<li>${error}</li>`;
                });
            });

            errorsHtml += '</ul>';
            validationErrors.innerHTML = errorsHtml;
        }

    });
});
</script>
@endpush
