@extends('layouts.landing')

@section('title', 'Publicar un animal avistado')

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

.warning-message {
    background-color: #ffcccc;
    color: #b30000;
    padding: 10px;
    border: 1px solid #b30000;
    border-radius: 5px;
    margin-top: 10px;
    display: none;
}

.ok-message {
    background-color: #e1ffcc;
    color: #00b31b;
    padding: 10px;
    border: 1px solid #00b31b;
    border-radius: 5px;
    margin-top: 10px;
    display: none;
}
</style>
@endpush

@section('content')

@include('landing.header')

<form id="seenPetForm" method="post" action="{{ route('seen-pets.store') }}" enctype="multipart/form-data">
@csrf
<input type="hidden" name="event_id" value="{{ old('event_id', $eventId) }}" />

<div class="flex justify-center">
    <div class="w-full sm:w-3/4 md:w-2/3 lg:w-2/4 xl:w-1/4">

        @include('banners._whatsapp-seen')

        @include('_validation-errors')

        <div class="bg-white rounded-lg shadow">

            <div class="bg-white px-6 py-6 sm:py-8 lg:px-8">
              <div class="mx-auto max-w-2xl text-center">
                <img class="text-base mx-auto w-12 h-12 mb-2 inline" src="{{ asset('/storage/site/icons/perro.png') }}" alt="Publicar Perro Perdido" title="Publicar Perro Perdido">
                <img class="text-base mx-auto w-12 h-12 mb-2 inline" src="{{ asset('/storage/site/icons/gato.png') }}" alt="Publicar Gato Perdido" title="Publicar Gato Perdido">
                <p class="text-base font-semibold leading-7 text-indigo-600">FORMULARIO MA</p>
                <h2 class="mt-1 text-4xl font-bold tracking-tight text-blue-900 sm:text-4xl">Mascota Avistada</h2>
                <p class="mt-4 text-lg leading-8 text-gray-600">Si viste un canino o un felino en la calle y no pudiste retenerlo, publicalo acá para ayudar a su familia en la búsqueda.</p>
                <p class="mt-4 text-md leading-8 text-gray-600">Es gratis, no necesitás dejar tus datos de contacto.</p>
                <p class="mt-4 text-md leading-8 text-gray-600">🇦🇷 Válido para todo Argentina.</p>
              </div>
                <x-help-icon id="simplified-form" />
                <x-help-text id="simplified-form" title="Formulario Simplificado de Mascota Avistada">Este formulario es muy fácil de usar. Para asegurarte de que tu publicación sea efectiva, por favor subí la foto directamente desde tu celular sin ningún tipo de edición. Las fotos editadas no serán útiles y lamentablemente tendremos que descartarlas. Tu cooperación es esencial para ayudar a reunir a las mascotas con sus familias.</x-help-text>
            </div>

            <div class="px-5">
                <div class="col-span-full">
                    <div class="flex-1 py-5 pl-5 overflow-hidden dark:bg-gray-800 dark:text-gray-200 bg-white text-gray-800">
                        <svg class="inline align-text-middle w-8 h-8 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                          <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
                        </svg>
                        <h1 class="inline text-2xl font-semibold leading-none">Foto de la mascota</h1>

                        <x-info-paragraph>
                            A continuación te pedimos una foto de buena calidad del animal avistado.
                            Es importante que sea el archivo original de la cámara y no tenga ediciones posteriores.
                        </x-info-paragraph>
                    </div>

                    <label for="cover-photo" class="block text-sm font-medium leading-6 text-gray-900">Foto de la mascota avistada</label>
                    <div class="mt-2 flex justify-center rounded-lg border border-dashed border-gray-900/25 px-6 py-10">
                        <div class="text-center">
                            <img class="w-full h-56 mt-2 border border-1 border-gray-500 rounded" id="preview" src="#" alt="Image Preview" style="display:none;">
                            <svg id="previewIcon" class="mx-auto h-12 w-12 text-gray-300" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M1.5 6a2.25 2.25 0 012.25-2.25h16.5A2.25 2.25 0 0122.5 6v12a2.25 2.25 0 01-2.25 2.25H3.75A2.25 2.25 0 011.5 18V6zM3 16.06V18c0 .414.336.75.75.75h16.5A.75.75 0 0021 18v-1.94l-2.69-2.689a1.5 1.5 0 00-2.12 0l-.88.879.97.97a.75.75 0 11-1.06 1.06l-5.16-5.159a1.5 1.5 0 00-2.12 0L3 16.061zm10.125-7.81a1.125 1.125 0 112.25 0 1.125 1.125 0 01-2.25 0z" clip-rule="evenodd" />
                            </svg>
                            <div class="mt-4 flex text-sm leading-6 text-gray-600">
                                <label for="photo-front" class="relative cursor-pointer rounded-md bg-white font-semibold text-indigo-600 focus-within:outline-none focus-within:ring-2 focus-within:ring-indigo-600 focus-within:ring-offset-2 hover:text-indigo-500">
                                    <span>Selecciona el archivo de foto</span>
                                    <input id="photo-front" name="photo-front" type="file" class="sr-only" accept=".jpg, .jpeg, .png">
                                <input type="hidden" name="gps_latitude" id="gps_latitude">
                                <input type="hidden" name="gps_longitude" id="gps_longitude">
                                </label>
                                <p class="pl-1"> aquí</p>
                            </div>
                            <p class="text-xs leading-5 text-gray-600">PNG o JPG hasta {{ (int) config('biz.form_photos.max_size_mb') }}MB. Si pesa más de {{ (int) config('biz.form_photos.optimize_over_mb') }}MB la achicamos sola antes de enviarla.</p>

                            <!-- Error message -->
                            @if ($errors->has('photo-front'))
                                <p class="text-red-500 text-md italic mt-2">
                                    {{ $errors->first('photo-front') }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <div id="okMessage" class="ok-message">
                        <p class="font-bold">OK</p>
                        Esta foto contiene la información necesaria de geolocalización. ¡Tu publicación puede salvar vidas!
                    </div>

                    <div id="warningMessage" class="warning-message">
                        <p class="font-bold">ATENCIÓN</p>
                        Esta foto no contiene la información necesaria de geolocalización. Para que tu reporte sea efectivo necesitamos que adjuntes una foto tomada con la cámara de tu teléfono y subida directamente a este formulario sin ediciones.
                        No sirven para este formulario: capturas de pantalla, archivos descargados de redes sociales, fotos editadas.
                        Si no tenés otra opción, te pedimos que uses el formulario clásico para poder facilitarnos todos los datos necesarios.
                        <div><a href="{{ route('seen-dogs.create') }}" class="underline font-bold">Canino Avistado</a></div>
                        <div><a href="{{ route('seen-cats.create') }}" class="underline font-bold">Felino Avistado</a></div>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4">
                <x-select-pet-gender :includeUnknown="true"/>

                <div class="mb-4">
                    <label for="sighting_datetime" class="block text-sm font-medium leading-6 text-gray-900 mb-2">
                        Fecha y hora del avistamiento
                    </label>
                    <input
                        type="datetime-local"
                        id="sighting_datetime"
                        name="sighting_datetime"
                        class="block w-full rounded-md border-0 py-1.5 px-3 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6"
                        required
                    />
                    <p class="text-xs text-gray-500 mt-1">
                        Se completó automáticamente con la fecha de la foto. Ajústala si es necesario.
                    </p>
                    @if ($errors->has('sighting_datetime'))
                        <p class="text-red-500 text-sm italic mt-1">
                            {{ $errors->first('sighting_datetime') }}
                        </p>
                    @endif
                </div>

                <x-textarea id="pet_remarks" name="pet_remarks" label="Información Adicional" placeholder="Marcas distintivas, ubicación, etc..." />
                <p class="text-sm text-gray-500 mb-4">Por favor dejanos la información más detallada que puedas para poder rastrear a la mascota. Su descripción completa y el tiempo es crítico para poder localizarla.</p>

                <ul class="list-inside list-disc">
                    <li>¿De dónde venía? ¿Para dónde iba?</li>
                    <li>¿Tenía collar cuando lo viste? ¿Color? ¿Chapita?</li>
                    <li>¿Estaba herida?</li>
                    <li>¿Alguna mancha de color distintiva en su pecho, patas, etc?</li>
                    <li>¿Cómo es su comportamiento? Amigable, Temeroso</li>
                </ul>
            </div>

            <hr class="mt-4">

            <div class="p-3">
                @include('forms.partials._exchange-optin')
            </div>

            @include('_user-auth-reminder')

            <div class="p-3">
                <p class="text-gray-800">Estás por reportar una <span class="text-blue-600 font-bold">mascota avistada y no retenido</span>.</p>
                <p class="text-gray-800">Tu publicación es totalmente GRATUITA.</p>
                <p class="text-gray-800">Tu publicación será revisada por colaboradores y el buscador automático comenzará a buscar coincidencias.</p>
                <div id="validationErrors" class="hidden text-red-500"></div>
            </div>
            <div class="flex flex-row-reverse p-3">
                <div class="flex-initial">
                    <button id="submitForm" type="submit" class="rounded-md border border-2 border-gray-900 hover:border-blue-700 flex items-center text-3xl px-5 py-2.5 font-bold tracking-wide text-black capitalize rounded-md  hover:bg-blue-200 hover:fill-current hover:text-blue-600  focus:outline-none  transition duration-300 transform active:scale-95 ease-in-out">
                        <svg class="w-8 h-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                        </svg>
                        <span class="pl-2 mx-1">Enviar</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
</form>
@endsection

@push('scripts')
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function() {
    // Function to refresh CSRF token
    async function refreshCsrfToken() {
        try {
            const response = await fetch('{{ route('api.csrf-token') }}');
            const data = await response.json();
            const tokenInput = document.querySelector('input[name="_token"]');
            if (tokenInput && data.token) {
                tokenInput.value = data.token;
                console.log('CSRF token refreshed');
            }
        } catch (error) {
            console.error('Error refreshing CSRF token:', error);
        }
    }

    // Refresh token when page becomes visible (handles mobile app switching)
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            refreshCsrfToken();
        }
    });

    // Also refresh on page focus (additional safety)
    window.addEventListener('focus', function() {
        refreshCsrfToken();
    });

    function handleGlobalErrors(error) {
        console.error('Error caught by global handler:', error);
        Swal.fire({
            title: 'Disculpas!',
            text: 'Algo salió mal mientras procesamos tu aviso. No te preocupes, envianos un mensaje por Instagram y nos encargamos de resolverlo a la brevedad.',
            icon: 'warning',
            confirmButtonText: 'Ok'
        });
    }
    window.onerror = function(message, source, lineno, colno, error) {
        handleGlobalErrors(error);
        return true;
    };
    window.onunhandledrejection = function(event) {
        handleGlobalErrors(event.reason);
    };

    function clearValidationErrors() {
        document.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
        document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        validationErrors.classList.add('hidden');
        validationErrors.innerHTML = '';
    }

    function disableSubmitButton(disable = true) {
        const submitButton = document.getElementById('submitForm');
        submitButton.disabled = disable;
    }

    function submitting(submitting = true) {
        const submitButton = document.getElementById('submitForm');
        submitButton.textContent = submitting ? "Enviando..." : "Enviar";
    }

    document.getElementById('photo-front').addEventListener('change', handleFileChange);

    document.getElementById('submitForm').addEventListener('click', handleSubmit);

    // Set current datetime as fallback
    function setCurrentDateTime() {
        const datetimeInput = document.getElementById('sighting_datetime');
        if (datetimeInput && !datetimeInput.value) {
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            datetimeInput.value = `${year}-${month}-${day}T${hours}:${minutes}`;
        }
    }

    // Set current datetime on page load as fallback
    setCurrentDateTime();

    var fileInput = document.getElementById('photo-front');

    // Function to detect browser
    function detectBrowser() {
        var userAgent = navigator.userAgent;
        if (userAgent.indexOf('Chrome') > -1) {
            return 'Chrome';
        } else if (userAgent.indexOf('Firefox') > -1) {
            return 'Firefox';
        } else {
            return 'Other';
        }
    }

    // Adjust accept attribute based on browser
    var browser = detectBrowser();
    if (browser === 'Chrome') {
        fileInput.setAttribute('accept', '');
    } else if (browser === 'Firefox' || browser === 'Other') {
        fileInput.setAttribute('accept', '.jpg, .jpeg, .png');
    }

    console.log('Browser detected:', browser);
    console.log('File input accept attribute:', fileInput.getAttribute('accept'));

    function handleFileChange(event) {
        var file = event.target.files[0];
        if (!file) {
            return;
        }

        var reader = new FileReader();
        reader.onload = function(e) {
            var imgElement = document.getElementById('preview');
            imgElement.src = e.target.result;
            imgElement.style.display = 'block';
            document.getElementById('previewIcon').style.display = 'none';
        };
        reader.readAsDataURL(file);
    }

    /*
     * The date and the coordinates are copied out of the photo before it is
     * re-encoded: shrinking it drops EXIF, so reading them afterwards would
     * find nothing.
     */
    if (typeof window.preparePhotoField === 'function') {
        window.preparePhotoField(fileInput, {
            maxSizeMb: {{ (int) config('biz.form_photos.max_size_mb') }},
            optimizeOverMb: {{ (int) config('biz.form_photos.optimize_over_mb') }},
            latitudeField: 'gps_latitude',
            longitudeField: 'gps_longitude',
            takenAtField: 'sighting_datetime',
            onExif: function(exif) {
                const complete = exif.takenAt && exif.latitude !== null && exif.longitude !== null;

                document.getElementById('warningMessage').style.display = complete ? 'none' : 'block';
                document.getElementById('okMessage').style.display = complete ? 'block' : 'none';
                disableSubmitButton(! complete);
            },
        });
    }

    async function handleSubmit(e) {
        e.preventDefault();
        clearValidationErrors();
        disableSubmitButton();
        submitting(true);

        if (typeof window.photoFieldReady === 'function') {
            await window.photoFieldReady();
        }

        const form = document.getElementById('seenPetForm');
        const formData = new FormData(form);
        const validationErrors = document.getElementById('validationErrors');

        fetch('{{ route('seen-pets.store') }}', {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json', // Expecting JSON response
                'X-Requested-With': 'XMLHttpRequest', // To simulate AJAX call
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value // CSRF token
            },
        })
        .then(handleResponse)
        .catch(handleErrorResponse);

        function handleResponse(response) {
            if (!response.ok) {
                throw response;
            }
            return response.json().then(data => {
                Swal.fire({
                    title: 'Publicado',
                    text: 'Enviamos tu publicación con éxito.',
                    icon: 'success',
                    confirmButtonText: 'Ok'
                }).then(result => {
                    if (result.value && data.redirect) {
                        window.location.href = data.redirect;
                    }
                });
            });
        }

        async function handleErrorResponse(errorResponse) {
            /*
                Publishing needs a verified account. A session that lapsed
                mid-form comes back as 401/403, so send the family where they
                can fix it instead of showing a generic failure.
            */
            if (errorResponse.status === 401 || errorResponse.status === 403) {
                Swal.fire({
                    title: 'Sesión requerida',
                    text: errorResponse.status === 403
                        ? 'Necesitás verificar tu email antes de publicar.'
                        : 'Tu sesión expiró. Volvé a iniciar sesión para publicar.',
                    icon: 'warning',
                    confirmButtonText: 'Continuar',
                }).then(() => {
                    window.location.href = errorResponse.status === 403
                        ? @js(route('verification.notice'))
                        : window.location.pathname;
                });
                return;
            }

            // Handle CSRF token expiration (419 error)
            if (errorResponse.status === 419) {
                console.log('CSRF token expired, refreshing and retrying...');
                try {
                    // Refresh the CSRF token
                    await refreshCsrfToken();

                    // Retry the submission with the new token
                    const form = document.getElementById('seenPetForm');
                    const formData = new FormData(form);

                    fetch('{{ route('seen-pets.store') }}', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value
                        },
                    })
                    .then(handleResponse)
                    .catch(error => {
                        // If retry also fails, show error message
                        disableSubmitButton(false);
                        submitting(false);
                        Swal.fire({
                            title: 'Error de sesión',
                            text: 'Tu sesión expiró. Por favor, recarga la página e intenta nuevamente.',
                            icon: 'error',
                            confirmButtonText: 'Recargar página'
                        }).then(() => {
                            window.location.reload();
                        });
                    });
                    return;
                } catch (error) {
                    console.error('Error refreshing token:', error);
                }
            }

            disableSubmitButton(false);
            submitting(false);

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
                Swal.fire({
                  title: 'Error',
                  text: 'An error occurred. Please try again.',
                  icon: 'error',
                  confirmButtonText: 'Ok'
                });
            }
        }
    }

    function displayValidationErrors(errors) {
        validationErrors.classList.remove('hidden');
        let errorsHtml = '<ul>';

        Object.keys(errors).forEach(key => {
            const inputField = document.querySelector(`[name="${key}"]`);
            if (inputField) {
                inputField.classList.add('is-invalid');
                const errorMessage = document.createElement('div');
                errorMessage.classList.add('invalid-feedback');
                errorMessage.textContent = errors[key][0];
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
</script>
@endpush
