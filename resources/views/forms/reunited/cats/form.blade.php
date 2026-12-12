@extends('layouts.landing')

@section('title', 'Publicar un felino reencontrado')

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

<form id="reunitedCatForm" method="post" action="{{ route('reunited-cats.store') }}" enctype="multipart/form-data">
@csrf
<input type="hidden" name="event_id" value="{{ old('event_id', $eventId) }}" />
<input type="hidden" name="pet_species" value="{{ \App\Utils\Enums\Species::CAT->value }}" />

<div class="flex">
    <div class="m-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/4">

        @include('_validation-errors')

        <div>
            <div class="mt-5 mb-10 bg-white rounded-lg shadow">

            @include('_user-auth-reminder')

            <div class="bg-white px-6 py-24 sm:py-8 lg:px-8">
              <div class="mx-auto max-w-2xl text-center">
                <p class="text-base font-semibold leading-7 text-indigo-600">¿Se reencontró una mascota con su familia?</p>
                <h2 class="mt-2 text-4xl font-bold tracking-tight text-pink-600 sm:text-6xl">Mascota Reencontrada</h2>
                <p class="mt-6 text-lg leading-8 text-gray-600">Si sabés de un canino reencontrado publicalo acá para marcarlo como reencontrado.</p>
                <p class="mt-6 text-sm leading-8 text-indigo-600">Tus datos personales no serán publicados.</p>
              </div>
            </div>

                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden">
                        <svg class="inline align-text-top" width="21" height="20.5" xmlns="http://www.w3.org/2000/svg" fill="#000000">
                            <g>
                                <path d="m4.88889,2.07407l14.22222,0l0,20l-14.22222,0l0,-20z" fill="none" id="svg_1" stroke="null"></path>
                                <path d="m7.07935,0.05664c-3.87,0 -7,3.13 -7,7c0,5.25 7,13 7,13s7,-7.75 7,-13c0,-3.87 -3.13,-7 -7,-7zm-5,7c0,-2.76 2.24,-5 5,-5s5,2.24 5,5c0,2.88 -2.88,7.19 -5,9.88c-2.08,-2.67 -5,-7.03 -5,-9.88z" id="svg_2"></path>
                                <circle cx="7.04807" cy="6.97256" r="2.5" id="svg_3"></circle>
                            </g>
                        </svg>
                        <h1 class="inline text-2xl font-semibold leading-none">Tus datos de Contacto</h1>

                        <x-info-paragraph>
                            Primero te pedimos tus datos de contacto.
                            En el caso que necesitemos confirmar información de tu mascota, o notificarte de alguna novedad, te contactaremos por estos medios.
                        </x-info-paragraph>
                    </div>
                    <div class="flex-none pt-2.5 pr-2.5 pl-1"></div>
                </div>
                <div class="px-5 pb-5">

                    <x-privacy-level-selector />

                    <x-input id="contact_name" label="Tu Nombre Completo" name="contact_name" placeholder="Tu Nombre Completo" />

                    <x-input id="contact_phone" label="Teléfono" name="contact_phone" placeholder="Teléfono" />

                    <x-input id="contact_phone_confirmation" label="Confirmar Teléfono" name="contact_phone_confirmation" placeholder="Volvé a escribir tu teléfono" />

                    <x-input id="contact_email" label="Email" name="contact_email" placehemail="Email" />

                    <x-input id="contact_email_confirmation" label="Confirmá tu Email" name="contact_email_confirmation" placehemail="Volvé a escribir tu Email" />

                </div>

                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden">
                        <svg class="inline align-text-top" width="21" height="20.5" xmlns="http://www.w3.org/2000/svg" fill="#000000">
                            <g>
                                <path d="m4.88889,2.07407l14.22222,0l0,20l-14.22222,0l0,-20z" fill="none" id="svg_1" stroke="null"></path>
                                <path d="m7.07935,0.05664c-3.87,0 -7,3.13 -7,7c0,5.25 7,13 7,13s7,-7.75 7,-13c0,-3.87 -3.13,-7 -7,-7zm-5,7c0,-2.76 2.24,-5 5,-5s5,2.24 5,5c0,2.88 -2.88,7.19 -5,9.88c-2.08,-2.67 -5,-7.03 -5,-9.88z" id="svg_2"></path>
                                <circle cx="7.04807" cy="6.97256" r="2.5" id="svg_3"></circle>
                            </g>
                        </svg>
                        <h1 class="inline text-2xl font-semibold leading-none">Referencias</h1>

                        <x-info-paragraph>
                            A continuación te pedimos los códigos de referencia de los casos reportados como perdido y/o encontrado.
                            Si no hay código para uno de los casos (perdido/encontrado), puede publicarse sólo el código disponible.
                        </x-info-paragraph>
                    </div>
                    <div class="flex-none pt-2.5 pr-2.5 pl-1"></div>
                </div>
                <div class="px-5 pb-5">

                    <x-input id="lost_token" label="Código de Extravío de Canino" name="lost_token" placeholder="00000000-LD-AAAAAAAAAAAAAAAAAAAA" />

                    <x-input id="found_token" label="Código de Encuentro de Canino" name="found_token" placeholder="00000000-FD-AAAAAAAAAAAAAAAAAAAA" />

                    <x-input id="seen_token" label="Código de Avistaje de Canino" name="seen_token" placeholder="00000000-SD-AAAAAAAAAAAAAAAAAAAA" />

                </div>

                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden">
                        <svg class="inline align-text-top" height="24px" viewBox="0 0 24 24" width="24px" xmlns="http://www.w3.org/2000/svg" fill="#000000">
                            <g>
                                <path d="m4.88889,2.07407l14.22222,0l0,20l-14.22222,0l0,-20z" fill="none" id="svg_1" stroke="null"></path>
                                <path d="m7.07935,0.05664c-3.87,0 -7,3.13 -7,7c0,5.25 7,13 7,13s7,-7.75 7,-13c0,-3.87 -3.13,-7 -7,-7zm-5,7c0,-2.76 2.24,-5 5,-5s5,2.24 5,5c0,2.88 -2.88,7.19 -5,9.88c-2.08,-2.67 -5,-7.03 -5,-9.88z" id="svg_2"></path>
                                <circle cx="7.04807" cy="6.97256" r="2.5" id="svg_3"></circle>
                            </g>
                        </svg>
                        <h1 class="inline text-2xl font-semibold leading-none">Datos de la mascota recuperada</h1>

                        <x-info-paragraph>
                            A continuación completá los datos de tu mascota con la mayor precisión posible.
                            Los datos con asterisco rojo son necesarios.
                            Si hay datos que no recordás, podés dejarlos en blanco.
                        </x-info-paragraph>

                    </div>
                </div>
                <div class="px-5 pb-5">

                    <x-input id="pet_name" label="Nombre de la mascota" name="pet_name" placeholder="Nombre" />

                    <x-select id="pet_gender" label="Sexo" name="pet_gender" required>
                        <option value="" {{ old('pet_gender') == '' ? 'selected' : '' }}></option>
                        <option value="{{ \App\Utils\Enums\Gender::FEMALE->value }}" {{ old('pet_gender') == \App\Utils\Enums\Gender::FEMALE->value ? 'selected' : '' }}>Hembra</option>
                        <option value="{{ \App\Utils\Enums\Gender::MALE->value }}" {{ old('pet_gender') == \App\Utils\Enums\Gender::MALE->value ? 'selected' : '' }}>Macho</option>
                    </x-select>

                    <x-textarea id="story" name="story" label="Historia de Recuperación" placeholder="Contanos cómo fue la recuperación" />

                </div>

                <div class="px-5 pb-5">
                    <div class="col-span-full">
                        <label for="cover-photo" class="block text-sm font-medium leading-6 text-gray-900">Foto de Frente</label>
                        <div class="mt-2 flex justify-center rounded-lg border border-dashed border-gray-900/25 px-6 py-10">
                            <div class="text-center">
                                <svg class="mx-auto h-12 w-12 text-gray-300" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M1.5 6a2.25 2.25 0 012.25-2.25h16.5A2.25 2.25 0 0122.5 6v12a2.25 2.25 0 01-2.25 2.25H3.75A2.25 2.25 0 011.5 18V6zM3 16.06V18c0 .414.336.75.75.75h16.5A.75.75 0 0021 18v-1.94l-2.69-2.689a1.5 1.5 0 00-2.12 0l-.88.879.97.97a.75.75 0 11-1.06 1.06l-5.16-5.159a1.5 1.5 0 00-2.12 0L3 16.061zm10.125-7.81a1.125 1.125 0 112.25 0 1.125 1.125 0 01-2.25 0z" clip-rule="evenodd" />
                                </svg>
                                <div class="mt-4 flex text-sm leading-6 text-gray-600">
                                    <label for="photo-front" class="relative cursor-pointer rounded-md bg-white font-semibold text-indigo-600 focus-within:outline-none focus-within:ring-2 focus-within:ring-indigo-600 focus-within:ring-offset-2 hover:text-indigo-500">
                                        <span>Selecciona el archivo de foto</span>
                                        <input id="photo-front" name="photo-front" type="file" class="sr-only" accept=".jpg, .jpeg, .png">
                                    </label>
                                    <p class="pl-1"> aquí</p>
                                </div>
                                <p class="text-xs leading-5 text-gray-600">PNG o JPG hasta 10MB</p>

                                <!-- Error message -->
                                @if ($errors->has('photo-front'))
                                    <p class="text-red-500 text-md italic mt-2">
                                        {{ $errors->first('photo-front') }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden">
                        <svg class="inline align-text-top" height="24px" viewBox="0 0 24 24" width="24px" xmlns="http://www.w3.org/2000/svg" fill="#000000">
                            <g>
                                <path d="m4.88889,2.07407l14.22222,0l0,20l-14.22222,0l0,-20z" fill="none" id="svg_1" stroke="null"></path>
                                <path d="m7.07935,0.05664c-3.87,0 -7,3.13 -7,7c0,5.25 7,13 7,13s7,-7.75 7,-13c0,-3.87 -3.13,-7 -7,-7zm-5,7c0,-2.76 2.24,-5 5,-5s5,2.24 5,5c0,2.88 -2.88,7.19 -5,9.88c-2.08,-2.67 -5,-7.03 -5,-9.88z" id="svg_2"></path>
                                <circle cx="7.04807" cy="6.97256" r="2.5" id="svg_3"></circle>
                            </g>
                        </svg>
                        <h1 class="inline text-2xl font-semibold leading-none">Fecha y Hora</h1>

                        <x-info-paragraph>
                            ¿Cuándo se re-encontró esta mascota con su familia?.
                        </x-info-paragraph>
                    </div>
                </div>
                <div class="px-5 pb-5">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                    <x-input id="day" label="Día" name="day" placeholder="día" />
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

                    <x-input id="time" label="Hora" name="time" placeholder="Hora" />

                </div>

                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden">
                        <svg class="inline align-text-top" height="24px" viewBox="0 0 24 24" width="24px" xmlns="http://www.w3.org/2000/svg" fill="#000000">
                            <g>
                                <path d="m4.88889,2.07407l14.22222,0l0,20l-14.22222,0l0,-20z" fill="none" id="svg_1" stroke="null"></path>
                                <path d="m7.07935,0.05664c-3.87,0 -7,3.13 -7,7c0,5.25 7,13 7,13s7,-7.75 7,-13c0,-3.87 -3.13,-7 -7,-7zm-5,7c0,-2.76 2.24,-5 5,-5s5,2.24 5,5c0,2.88 -2.88,7.19 -5,9.88c-2.08,-2.67 -5,-7.03 -5,-9.88z" id="svg_2"></path>
                                <circle cx="7.04807" cy="6.97256" r="2.5" id="svg_3"></circle>
                            </g>
                        </svg>
                        <h1 class="inline text-2xl font-semibold leading-none">Enlaces</h1>

                        <x-info-paragraph>
                            Si tenés enlaces donde se documente el re-encuentro, pegalos a continuación. Un enlace por renglón.
                        </x-info-paragraph>

                    </div>
                </div>

                <div class="px-5 pb-5">

                    <x-textarea id="links" name="links" label="Enlaces" placeholder="Enlaces" />

                </div>

                <hr class="mt-4">

                @include('_user-auth-reminder')

                @include('_recaptcha')

                <div class="p-3">
                    <p class="text-gray-800">Estás por publicar a una <span class="text-pink-600 font-bold">mascota reencontrada</span>.</p>
                    <p class="text-gray-800">Por favor revisá cuidadosamente los datos antes de enviar.</p>
                    <p class="text-gray-800">Tu publicación será revisada por colaboradores.</p>
                    <div id="validationErrors" class="hidden text-red-500"></div>
                </div>
                <div class="flex flex-row-reverse p-3">
                    <div class="flex-initial">
                        <button id="submitForm" type="submit" class="rounded-md border border-2 border-gray-900 hover:border-pink-700 flex items-center text-3xl px-5 py-2.5 font-bold tracking-wide text-black capitalize rounded-md  hover:bg-pink-200 hover:fill-current hover:text-pink-600 focus:outline-none transition duration-300 transform active:scale-95 ease-in-out">
                            <svg class="w-8 h-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                            </svg>
                            <span class="pl-2 mx-1">Reportar Reencuentro</span>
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
    function clearValidationErrors() {
        // Remove all previous error messages
        document.querySelectorAll('.invalid-feedback').forEach(el => el.remove());

        // Remove all highlights from previously invalid fields
        document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));

        // Hide the validation errors container
        validationErrors.classList.add('hidden');
        validationErrors.innerHTML = '';
    }

    document.getElementById('submitForm').addEventListener('click', function(e) {
        e.preventDefault();
        clearValidationErrors();

        const form = document.getElementById('reunitedCatForm');
        const formData = new FormData(form);
        const validationErrors = document.getElementById('validationErrors');

        // Clear previous errors
        validationErrors.innerHTML = '';
        validationErrors.classList.add('hidden');

        fetch('{{ route('reunited-cats.store') }}', {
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
              title: 'Publicado',
              text: 'Enviamos tu publicación con éxito.',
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
