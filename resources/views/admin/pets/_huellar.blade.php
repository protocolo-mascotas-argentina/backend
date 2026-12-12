<h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100 mb-4">Huellar</h2>

@php
    $defaultPatch = array_key_first($huellarPatches ?? []);
@endphp

<div x-data="{
    loading: false,
    editing: false,
    saving: false,
    patching: false,
    selectedPatch: @js($defaultPatch),
    patches: @js($huellarPatches ?? []),
    jsonText: @js($pet->huellar_details ? json_encode($pet->huellar_details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '')
}">
    @if($pet->huellar_details)
    <div class="mb-4">
        <p class="text-sm text-gray-600 dark:text-gray-300 mb-2">Datos obtenidos de Huellar:</p>
        <pre class="bg-gray-100 dark:bg-gray-700 rounded p-3 text-sm text-gray-800 dark:text-gray-200 overflow-x-auto">{{ json_encode($pet->huellar_details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
    </div>
    @else
    <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">No se consultaron detalles en Huellar todavía.</p>
    @endif

    <button
        type="button"
        :disabled="loading"
        class="dui-btn dui-btn-secondary dui-btn-lg w-full"
        @click="
            Swal.fire({
                title: '{{ $pet->huellar_details ? 'Actualizar datos de Huellar?' : 'Consultar Huellar?' }}',
                text: '{{ $pet->huellar_details ? 'Los datos anteriores serán reemplazados.' : 'Se enviarán las fotos de la mascota a Huellar para su análisis.' }}',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, consultar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    loading = true;
                    fetch('{{ route('pet.huellar.fetch', $pet) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        loading = false;
                        if (data.status === 'success') {
                            Swal.fire('Listo', data.msg, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error', data.msg, 'error');
                        }
                    })
                    .catch(error => {
                        loading = false;
                        Swal.fire('Error', 'Ocurrió un problema al consultar Huellar.', 'error');
                        console.error(error);
                    });
                }
            });
        "
    >
        <span x-show="!loading">{{ $pet->huellar_details ? 'Actualizar Huellar' : 'Consultar Huellar' }}</span>
        <span x-show="loading" x-cloak>Consultando...</span>
    </button>

    <div class="mt-4 border border-sky-200 dark:border-sky-800 rounded-lg bg-sky-50/60 dark:bg-sky-900/20 p-4 space-y-4">
        <div>
            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Parches de Huellar</h3>
            <p class="text-sm text-gray-600 dark:text-gray-300">Aplicá mejoras puntuales sobre la mascota usando datos ya obtenidos de Huellar.</p>
        </div>

        <div class="space-y-3">
            <label for="huellar_patch" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Parche disponible</label>
            <select
                id="huellar_patch"
                x-model="selectedPatch"
                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-sky-500 focus:ring-sky-500 text-sm"
            >
                @foreach(($huellarPatches ?? []) as $patchKey => $patch)
                    <option value="{{ $patchKey }}">{{ $patch['name'] }}</option>
                @endforeach
            </select>
        </div>

        <div x-show="selectedPatch && patches[selectedPatch]" x-cloak class="rounded-md border border-sky-200 dark:border-sky-700 bg-white dark:bg-gray-800 p-3 text-sm">
            <p class="text-gray-700 dark:text-gray-200" x-text="patches[selectedPatch] ? patches[selectedPatch].description : ''"></p>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                Origen: <span class="font-mono" x-text="patches[selectedPatch] ? patches[selectedPatch].source : ''"></span>
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Destino: <span class="font-mono" x-text="patches[selectedPatch] ? patches[selectedPatch].target : ''"></span>
            </p>
        </div>

        <button
            type="button"
            :disabled="patching || !selectedPatch || {{ $pet->huellar_details ? 'false' : 'true' }}"
            class="dui-btn dui-btn-info dui-btn-sm w-full"
            @click="
                Swal.fire({
                    title: 'Aplicar parche de Huellar?',
                    text: 'Solo se aplicarán cambios seguros según las reglas del parche.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, aplicar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        patching = true;
                        fetch('{{ route('pet.huellar.patch', $pet) }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ patch: selectedPatch })
                        })
                        .then(response => response.json().then(data => ({ ok: response.ok, data })))
                        .then(({ ok, data }) => {
                            patching = false;
                            if (ok && data.status === 'applied') {
                                Swal.fire('Parche aplicado', data.msg, 'success').then(() => location.reload());
                                return;
                            }
                            if (ok && data.status === 'skipped') {
                                Swal.fire('Sin cambios', data.msg, 'info');
                                return;
                            }
                            Swal.fire('Error', data.msg || 'No se pudo aplicar el parche.', 'error');
                        })
                        .catch(error => {
                            patching = false;
                            Swal.fire('Error', 'Ocurrió un problema al aplicar el parche.', 'error');
                            console.error(error);
                        });
                    }
                });
            "
        >
            <span x-show="!patching">Aplicar parche</span>
            <span x-show="patching" x-cloak>Aplicando...</span>
        </button>

        @if(! $pet->huellar_details)
            <p class="text-xs text-amber-700 dark:text-amber-300">Necesitás consultar Huellar primero para habilitar parches.</p>
        @endif
    </div>

    @if($pet->huellar_details)
    <div class="mt-4">
        <button
            type="button"
            @click="editing = !editing"
            class="text-sm text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 dark:hover:text-indigo-300 font-medium"
        >
            <span x-show="!editing">Editar JSON manualmente</span>
            <span x-show="editing" x-cloak>Cancelar edición</span>
        </button>

        <div x-show="editing" x-cloak class="mt-3">
            <textarea
                x-model="jsonText"
                rows="12"
                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm font-mono"
            ></textarea>

            <button
                type="button"
                :disabled="saving"
                class="dui-btn dui-btn-warning dui-btn-sm mt-2 w-full"
                @click="
                    Swal.fire({
                        title: 'Guardar cambios en Huellar?',
                        text: 'Se reemplazarán los datos actuales con el JSON editado.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, guardar',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            saving = true;
                            fetch('{{ route('pet.huellar.update', $pet) }}', {
                                method: 'PUT',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({ huellar_details: jsonText })
                            })
                            .then(response => response.json().then(data => ({ ok: response.ok, data })))
                            .then(({ ok, data }) => {
                                saving = false;
                                if (ok && data.status === 'success') {
                                    Swal.fire('Guardado', data.msg, 'success').then(() => location.reload());
                                } else {
                                    Swal.fire('Error', data.msg || 'Error al guardar', 'error');
                                }
                            })
                            .catch(error => {
                                saving = false;
                                Swal.fire('Error', 'Ocurrió un problema al guardar.', 'error');
                                console.error(error);
                            });
                        }
                    });
                "
            >
                <span x-show="!saving">Guardar cambios</span>
                <span x-show="saving" x-cloak>Guardando...</span>
            </button>
        </div>
    </div>
    @endif
</div>
