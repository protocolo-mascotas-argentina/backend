@props(['petId', 'species'])

<div class="bg-blue-50 border border-blue-200 text-blue-800 text-sm rounded-xl p-4 flex items-start gap-3 shadow-sm mb-6 mt-6">
    <p>
        Sabemos que quizás no tengas una foto exacta de cada ángulo de tu mascota. ¡No te preocupes! Aunque es preferible contar con imágenes desde distintas vistas, no es obligatorio. Lo importante es que en las fotos se puedan apreciar todos los rasgos distintivos posibles para facilitar comparaciones.
        <strong>Cuantas más fotos tengamos, mejor.</strong>
    </p>
</div>

<div
    x-data="imageUploader({
        petId: '{{ $petId }}',
        species: '{{ $species }}',
        maxSizeMb: {{ (int) config('biz.form_photos.max_size_mb') }},
        optimizeOverMb: {{ (int) config('biz.form_photos.optimize_over_mb') }},
    })"
    class="grid grid-cols-2 gap-4"
>
    <template x-for="slot in slots" :key="slot.key">
        <div class="flex flex-col items-center gap-2 border-2 border-dashed bg-gray-50 border-gray-300 rounded-2xl p-4 relative group hover:border-gray-500 transition">
            <p class="text-md font-semibold text-gray-700 text-center" x-text="slot.label"></p>

            <template x-if="slot.preview">
                <img :src="slot.preview" class="w-32 h-32 object-cover rounded-xl shadow-sm" />
            </template>

            <template x-if="!slot.preview">
                <div class="relative w-32 h-32">
                    <img
                        :src="`/storage/site/placeholders/media/${species}/${slot.key}.webp`"
                        :alt="slot.label"
                        class="w-full h-full object-cover rounded-xl bg-gray-50"
                    />
                    <div class="absolute inset-0 flex items-center justify-center bg-black/60 text-white text-xs font-semibold rounded-xl text-center px-2 opacity-0 group-hover:opacity-100 transition-opacity">
                        Arrastrar o clic
                    </div>
                </div>
            </template>

            <input
                type="file"
                accept="image/*"
                class="absolute inset-0 opacity-0 cursor-pointer"
                @change="uploadFile($event, slot.key)"
            />
        </div>
    </template>
</div>

<script @cspNonce>
    function imageUploader({ petId, species, maxSizeMb, optimizeOverMb }) {
        return {
            petId,
            species,
            maxSizeMb,
            optimizeOverMb,
            slots: [
                { key: 'frente', label: 'Frente', preview: null },
                { key: 'lomo', label: 'Lomo', preview: null },
                { key: 'lateral-izquierdo', label: 'Lateral Izquierdo', preview: null },
                { key: 'lateral-derecho', label: 'Lateral Derecho', preview: null },
                { key: 'patas-delanteras', label: 'Patas Delanteras', preview: null },
                { key: 'patas-traseras', label: 'Patas Traseras', preview: null },
                { key: 'panza', label: 'Panza', preview: null },
                { key: 'cola', label: 'Cola', preview: null },
            ],
            async uploadFile(event, slotKey) {
                const original = event.target.files[0];
                if (!original) return;

                if (original.size > this.maxSizeMb * 1024 * 1024) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'La foto es demasiado pesada',
                        text: `Pesa ${(original.size / (1024 * 1024)).toFixed(1)}MB y el máximo es ${this.maxSizeMb}MB. Sacá la foto con menor resolución o achicala antes de subirla.`,
                        confirmButtonText: 'Entendido',
                    });

                    return;
                }

                const file = typeof window.optimizeImageFile === 'function'
                    ? await window.optimizeImageFile(original, { optimizeOverBytes: this.optimizeOverMb * 1024 * 1024 })
                    : original;

                const formData = new FormData();
                formData.append('image', file);
                formData.append('slot', slotKey);

                fetch(route('pets.upload-images', { pet: this.petId }, false), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    },
                    body: formData
                })
                .then(async res => {
                    if (!res.ok) throw new Error('Falló la subida. Intenta de nuevo.');
                    return res.json();
                })
                .then(data => {
                    const slot = this.slots.find(s => s.key === slotKey);
                    slot.preview = data.thumb_url;

                    Swal.fire({
                        icon: 'success',
                        title: '¡Imagen subida!',
                        showConfirmButton: false,
                        timer: 1500
                    });
                })
                .catch(() => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error al subir',
                        text: 'No se pudo subir la imagen. Intenta de nuevo.',
                    });
                });
            }
        }
    }
</script>
