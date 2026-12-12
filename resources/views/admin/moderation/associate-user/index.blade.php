@extends('layouts.landing')

@section('title', 'Asociar publicación a usuario')

@section('content')
@include('landing.header')

<div class="max-w-2xl mx-auto mt-10">

    <div class="bg-white p-6 rounded shadow mb-6">
        <h1 class="text-3xl font-bold text-pink-600 mb-2">Asociar publicación a usuario</h1>
        <p class="text-gray-700">
            Esta herramienta te permite vincular una publicación existente con un usuario que se registró luego de haberla creado.
        </p>
        <p class="text-sm text-gray-500 mt-2">
            Asegurate de validar correctamente el <strong>email</strong>, el <strong>ID de la mascota</strong> (MMN), y confirmar que el <strong>nombre de la mascota</strong> coincida con el registro.
        </p>
    </div>

    <form id="associateForm" method="POST" class="bg-white p-6 rounded shadow">
        @csrf

        <x-input label="Email del usuario" name="email" type="email" placeholder="email@ejemplo.com" />

        <x-input label="ID de la mascota (MMN)" name="pet_id" type="number" placeholder="Ej: 1234" />

        <x-input label="Nombre de la mascota (para confirmar)" name="pet_name_check" type="text" placeholder="Ej: Coco" />

        <div class="mt-4">
            <button type="submit" id="submitBtn" class="dui-btn dui-btn-error dui-btn-sm">
                Asociar publicación
            </button>
        </div>
    </form>

    <div id="validationErrors" class="mt-4 text-red-600 hidden"></div>
</div>
@endsection

@push('scripts')
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('associateForm');
    const submitBtn = document.getElementById('submitBtn');
    const validationErrors = document.getElementById('validationErrors');

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        validationErrors.innerHTML = '';
        validationErrors.classList.add('hidden');

        const formData = new FormData(form);

        fetch('{{ route('moderation.associate-user.store') }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                'Accept': 'application/json'
            },
        })
        .then(response => {
            if (!response.ok) throw response;
            return response.json();
        })
        .then(data => {
            Swal.fire({
                title: '¡Hecho!',
                text: data.message || 'Formulario asociado correctamente.',
                icon: 'success',
                confirmButtonText: 'Ok'
            }).then(() => {
                form.reset();
            });
        })
        .catch(async errorResponse => {
            if (errorResponse.status === 422) {
                const errorData = await errorResponse.json();
                const errors = errorData.errors;

                let html = '<ul>';
                Object.values(errors).forEach(errorArray => {
                    errorArray.forEach(errorMsg => {
                        html += `<li>${errorMsg}</li>`;
                    });
                });
                html += '</ul>';

                validationErrors.innerHTML = html;
                validationErrors.classList.remove('hidden');

                Swal.fire({
                    title: 'Error de validación',
                    html: html,
                    icon: 'error',
                    confirmButtonText: 'Revisar'
                });
            } else {
                Swal.fire({
                    title: 'Error',
                    text: 'Ocurrió un error inesperado.',
                    icon: 'error',
                    confirmButtonText: 'Ok'
                });
            }
        });
    });
});
</script>
@endpush
