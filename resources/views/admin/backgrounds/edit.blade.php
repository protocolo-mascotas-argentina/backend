@extends('layouts.admin')

@section('title', 'Editar fondo')

@push('head')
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

<form id="editBgForm" method="post" action="{{ route('admin.backgrounds.update', $background) }}" enctype="multipart/form-data">
@csrf

<div class="flex h-screen bg-gray-100">
    <div class="m-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/4">

        @include('_validation-errors')

        <div>
            <div class="mt-5 mb-10 bg-white rounded-lg shadow">

            <div class="bg-white px-6 py-24 sm:py-8 lg:px-8">
              <div class="mx-auto max-w-2xl text-center">
                <p class="text-base font-semibold leading-7 text-indigo-600">Editar Datos de Fondo</p>
                <h2 class="mt-2 text-4xl font-bold tracking-tight text-red-900 sm:text-6xl">Editar Fondo</h2>
                <p class="mt-6 text-lg leading-8 text-gray-600">Editá la información del fondo de pantalla.</p>
              </div>
            </div>

                <div class="px-5 pb-5">

                    <img alt="Fondo" src="{{ $background->getThumbnailURL() }}" alt="" class="aspect-[1/1] w-full rounded-2xl bg-gray-100 object-contain sm:aspect-[1/1] lg:aspect-[1/1]">

                    <x-input id="species" label="Especie" name="species" placeholder="Especie" default="{{ old('species', $background->species) }}" />
                    <x-input id="collection" label="Colección" name="collection" placeholder="Colección" default="{{ old('collection', $background->collection) }}" />
                    <x-input id="name" label="Nombre del fondo" name="name" placeholder="Nombre del fondo" default="{{ old('name', $background->name) }}" />
                    <x-input id="filename" label="Nombre del archivo" name="filename" placeholder="Nombre del archivo" default="{{ old('filename', $background->filename) }}" />
                    <x-input id="keyword" label="Palabra Clave" name="keyword" placeholder="Palabra clave" default="{{ old('keyword', $background->keyword) }}" />
                    <x-input id="enabled" label="Activo" name="enabled" placeholder="Nombre del archivo" default="{{ old('enabled', $background->enabled) }}" />

                </div>

                <hr class="mt-4">
                <div class="p-3">
                    <p class="text-gray-800">Estás por editar los datos de este <span class="text-green-600 font-bold">fondo</span>.</p>
                    <div id="validationErrors" class="hidden text-red-500"></div>
                </div>
                <div class="flex flex-row-reverse p-3">
                    <div class="flex-initial">
                        <button id="submitForm" type="submit" class="rounded-md border border-2 border-gray-900 hover:border-blue-700 flex items-center text-3xl px-5 py-2.5 font-bold tracking-wide text-black capitalize rounded-md  hover:bg-blue-200 hover:fill-current hover:text-blue-600  focus:outline-none  transition duration-300 transform active:scale-95 ease-in-out">
                            <svg class="w-8 h-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                            </svg>
                            <span class="pl-2 mx-1">Actualizar Datos</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</form>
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

        const form = document.getElementById('editBgForm');
        const formData = new FormData(form);
        const validationErrors = document.getElementById('validationErrors');

        // Clear previous errors
        validationErrors.innerHTML = '';
        validationErrors.classList.add('hidden');

        fetch('{{ route('admin.backgrounds.update', $background) }}', {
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
                text: 'Actualizamos los datos del fondo con éxito.',
                icon: 'success',
                confirmButtonText: 'Ok'
            }).then((result) => {
                if (result.isConfirmed && data.redirect) {
                    window.location.href = data.redirect;
                } else {
                    alert('Error al redireccionar');
                }
            });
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
