{{--
    Multi-photo staged uploader.
    Required: $eventId.
    Optional:
      $photoRulesExtra (array of extra rule lines shown in the rules card),
      $photoMin / $photoMax (override the site-wide policy — the IDM asks for
      more shots than a case does),
      $photoAngles (map of slot => label; when given, each photo can be tagged
      with the angle it shows, which is what makes a document identify an
      animal instead of merely picturing it),
      $stagedPhotos (list of {name, url} already sitting in the upload folder,
      e.g. carried over from a photo search; they show up as uploaded),
      $photoUploadBase (path the uploads go to, '/form-photos/' by default;
      the quick post form, open to guests, has its own).
    Emits: hidden inputs name="uploaded_photos[]" with staged filenames, and
    name="uploaded_photo_roles[<filename>]" when angles are in use.
    Exposes global: window.photoUploaderBusy() -> bool (for submit disable).
--}}

<div
    id="photo-uploader"
    class="space-y-4"
    x-data="photoUploader({
        eventId: @js($eventId),
        uploadUrl: @js(($photoUploadBase ?? '/form-photos/').$eventId),
        destroyUrlBase: @js(($photoUploadBase ?? '/form-photos/').$eventId.'/'),
        csrf: @js(csrf_token()),
        min: @js($photoMin ?? (int) config('biz.form_photos.min')),
        max: @js($photoMax ?? (int) config('biz.form_photos.max')),
        maxSizeMb: @js((int) config('biz.form_photos.max_size_mb')),
        optimizeOverMb: @js((int) config('biz.form_photos.optimize_over_mb')),
        staged: @js($stagedPhotos ?? []),
    })"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label class="block text-sm font-semibold leading-6 text-gray-900 dark:text-gray-100">
            Fotos de la mascota <span class="text-red-600 dark:text-red-400 text-lg font-bold ml-1">*</span>
            <span class="text-xs font-normal text-gray-500 dark:text-gray-400 ml-2">(mínimo {{ $photoMin ?? config('biz.form_photos.min') }}, máximo {{ $photoMax ?? config('biz.form_photos.max') }})</span>
        </label>

        <span
            class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
            :class="doneCount >= min ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200' : 'bg-amber-100 text-amber-900 dark:bg-amber-900/40 dark:text-amber-200'"
            x-text="doneCount >= min ? doneCount + ' de ' + max + ' fotos' : 'Te ' + (min - doneCount === 1 ? 'falta' : 'faltan') + ' ' + (min - doneCount) + ' de ' + min + ' fotos'"
        ></span>
    </div>

    <div
        class="rounded-xl border-2 border-dashed border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800/50 p-4 transition-colors"
        :class="dragOver ? 'border-indigo-500 dark:border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20' : 'hover:border-indigo-400 dark:hover:border-indigo-500'"
        @dragover.prevent="dragOver = true"
        @dragleave.prevent="dragOver = false"
        @drop.prevent="dragOver = false; handleFiles($event.dataTransfer.files)"
    >
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
            <template x-for="(tile, idx) in tiles" :key="tile.id">
                <div class="relative aspect-square rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 flex items-center justify-center">
                    <img x-show="tile.preview" :src="tile.preview" class="object-cover w-full h-full" alt="">

                    <div x-show="tile.status === 'uploading'" class="absolute inset-0 bg-black/40 flex flex-col items-center justify-center text-white text-xs">
                        <svg class="animate-spin w-6 h-6 mb-1" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                        <span x-text="tile.optimizing ? 'Optimizando...' : (tile.processing ? 'Procesando...' : (tile.indeterminate ? 'Subiendo...' : (tile.progress + '%')))"></span>
                    </div>

                    <div x-show="tile.status === 'error'" class="absolute inset-0 bg-red-600/70 flex flex-col items-center justify-center text-white text-xs p-2 text-center">
                        <span class="mb-1">Falló la carga</span>
                        <button type="button" @click="retry(tile)" class="underline">Reintentar</button>
                    </div>

                    <div x-show="tile.status === 'done'" class="absolute inset-0 pointer-events-none ring-2 ring-green-500/70 rounded-lg"></div>

                    <span x-show="idx === 0 && tile.status === 'done'" class="absolute top-1 left-1 bg-indigo-600 text-white text-[10px] font-semibold px-1.5 py-0.5 rounded">Principal</span>

                    <span x-show="tile.status === 'done'" class="absolute bottom-1 left-1 bg-green-600 text-white rounded-full w-5 h-5 flex items-center justify-center shadow" aria-label="Lista">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    </span>

                    <button
                        type="button"
                        x-show="tile.status !== 'uploading'"
                        @click="remove(tile)"
                        class="absolute bottom-1 right-1 bg-black/60 hover:bg-black/80 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs shadow"
                        aria-label="Quitar foto"
                    >&times;</button>

                    <template x-if="tile.status === 'done'">
                        <input type="hidden" name="uploaded_photos[]" :value="tile.name">
                    </template>

                    @if (! empty($photoAngles ?? []))
                        <template x-if="tile.status === 'done'">
                            <select
                                :name="'uploaded_photo_roles[' + tile.name + ']'"
                                x-model="tile.role"
                                class="absolute inset-x-1 bottom-8 rounded bg-white/95 px-1 py-0.5 text-[11px] text-gray-800 shadow dark:bg-gray-900/95 dark:text-gray-100"
                                aria-label="Ángulo de la foto"
                            >
                                <option value="">Sin indicar</option>
                                @foreach (($photoAngles ?? []) as $slot => $label)
                                    <option value="{{ $slot }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </template>
                    @endif
                </div>
            </template>

            <label
                x-show="tiles.length < max"
                class="aspect-square rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-600 flex flex-col items-center justify-center text-gray-500 dark:text-gray-400 cursor-pointer hover:border-indigo-400 hover:text-indigo-500 dark:hover:border-indigo-400 transition-colors"
            >
                <svg class="w-8 h-8 mb-1" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span class="text-xs">Agregar foto</span>
                <input type="file" accept=".jpg,.jpeg,.png,.webp" class="sr-only" @change="handleFiles($event.target.files); $event.target.value = ''" multiple>
            </label>
        </div>

        <p class="mt-3 text-xs text-gray-600 dark:text-gray-400">
            Arrastrá y soltá tus fotos acá, o tocá <span class="font-semibold">Agregar foto</span>.
        </p>

        <p x-show="globalError" x-text="globalError" class="mt-2 text-sm text-red-600 dark:text-red-400"></p>
    </div>

    <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-4 dark:border-indigo-900 dark:bg-indigo-950/40">
        <p class="text-sm font-bold text-gray-900 dark:text-gray-100">Reglas de las fotos</p>

        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-gray-700 dark:text-gray-200">
            <li><span class="font-semibold">Mínimo {{ $photoMin ?? config('biz.form_photos.min') }} fotos y máximo {{ $photoMax ?? config('biz.form_photos.max') }}.</span> Sin esas primeras no se puede continuar.</li>
            <li>Formato JPG, PNG o WEBP, hasta {{ config('biz.form_photos.max_size_mb') }}MB cada una. Si pesan más de {{ config('biz.form_photos.optimize_over_mb') }}MB las achicamos solas antes de subirlas.</li>
            <li>Un solo animal por foto, enfocado y con buena luz.</li>
            <li>Sin texto agregado, marcos ni edición.</li>
            <li>Sin rostros de personas ni datos de contacto a la vista.</li>
            @foreach (($photoRulesExtra ?? []) as $photoRule)
                <li>{{ $photoRule }}</li>
            @endforeach
            <li>La primera foto será la portada.</li>
        </ul>

        @if (! empty($photoAngles ?? []))
            <p class="mt-4 text-sm font-bold text-gray-900 dark:text-gray-100">Ángulos que más ayudan</p>
            <p class="mt-1 text-sm text-gray-700 dark:text-gray-200">
                Indicá el ángulo de cada foto con el selector. No hacen falta todos, pero cuantos más tengas,
                mejor identifica el documento a tu mascota.
            </p>
            <ul class="mt-2 flex flex-wrap gap-1.5">
                @foreach (($photoAngles ?? []) as $label)
                    <li class="rounded-full bg-white px-2 py-0.5 text-xs font-medium text-indigo-700 shadow-sm dark:bg-gray-800 dark:text-indigo-300">{{ $label }}</li>
                @endforeach
            </ul>
        @endif

        <a href="{{ route('help.photo-guidelines') }}" target="_blank" rel="noopener"
           class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-indigo-700 hover:text-indigo-900 dark:text-indigo-300 dark:hover:text-indigo-200">
            Ver la guía completa de fotos
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
        </a>
    </div>

    @if ($errors->has('uploaded_photos'))
        <p class="text-red-500 text-sm italic">{{ $errors->first('uploaded_photos') }}</p>
    @endif
    @if ($errors->has('uploaded_photos.*'))
        <p class="text-red-500 text-sm italic">{{ $errors->first('uploaded_photos.*') }}</p>
    @endif
</div>

@push('scripts')
<script @cspNonce>
function photoUploader(opts) {
    return {
        eventId: opts.eventId,
        uploadUrl: opts.uploadUrl,
        destroyUrlBase: opts.destroyUrlBase,
        csrf: opts.csrf,
        min: opts.min,
        max: opts.max,
        maxSizeMb: opts.maxSizeMb,
        optimizeOverMb: opts.optimizeOverMb,
        tiles: [],
        dragOver: false,
        globalError: '',

        init() {
            window.photoUploaderBusy = () => this.tiles.some(t => t.status === 'uploading');

            for (const photo of (opts.staged || []).slice(0, this.max)) {
                if (this.tiles.some(t => t.name === photo.name)) {
                    continue;
                }
                this.tiles.push({
                    id: Math.random().toString(36).slice(2),
                    signature: 'staged|' + photo.name,
                    file: null,
                    preview: photo.url,
                    name: photo.name,
                    role: '',
                    progress: 100,
                    indeterminate: false,
                    optimizing: false,
                    processing: false,
                    status: 'done',
                    xhr: null,
                });
            }
        },

        get doneCount() {
            return this.tiles.filter(t => t.status === 'done').length;
        },

        findTile(id) {
            return this.tiles.find(t => t.id === id);
        },

        notify(title, text) {
            this.globalError = text;
            if (window.Swal) {
                window.Swal.fire({
                    icon: 'warning',
                    title,
                    text,
                    confirmButtonText: 'Entendido',
                });
            }
        },

        humanSize(bytes) {
            return (bytes / (1024 * 1024)).toFixed(1).replace('.', ',') + 'MB';
        },

        async handleFiles(fileList) {
            this.globalError = '';
            const files = Array.from(fileList || []);
            for (const file of files) {
                if (this.tiles.length >= this.max) {
                    this.notify('Llegaste al máximo', `Podés subir hasta ${this.max} fotos.`);
                    break;
                }
                if (!/^image\/(jpe?g|png|webp)$/i.test(file.type)) {
                    this.notify('Formato no admitido', `"${file.name}" no es una imagen JPG, PNG o WEBP. Probá con otro archivo.`);
                    continue;
                }
                if (file.size > this.maxSizeMb * 1024 * 1024) {
                    this.notify(
                        'La foto es demasiado pesada',
                        `"${file.name}" pesa ${this.humanSize(file.size)} y el máximo es ${this.maxSizeMb}MB. Sacá la foto con menor resolución o achicala antes de subirla.`
                    );
                    continue;
                }
                const signature = [file.name, file.size, file.lastModified].join('|');
                if (this.tiles.some(t => t.signature === signature)) {
                    this.notify('Esa foto ya está cargada', `"${file.name}" ya está entre tus fotos. Cada foto tiene que ser distinta.`);
                    continue;
                }
                const id = Math.random().toString(36).slice(2);
                this.tiles.push({
                    id,
                    signature,
                    file,
                    preview: URL.createObjectURL(file),
                    name: '',
                    role: '',
                    progress: 0,
                    indeterminate: true,
                    optimizing: false,
                    processing: false,
                    status: 'uploading',
                    xhr: null,
                });
                this.prepareAndUpload(id);
            }
        },

        /**
         * Phone photos weigh 4-6MB, which crawls over a mobile uplink and ends
         * up re-encoded by the server anyway. Shrinking here is what keeps the
         * upload from timing out.
         */
        async prepareAndUpload(id) {
            const tile = this.findTile(id);
            if (!tile) return;

            if (tile.file.size > this.optimizeOverMb * 1024 * 1024) {
                tile.optimizing = true;
                const optimized = await this.optimizeImage(tile.file);
                const stillHere = this.findTile(id);
                if (!stillHere) return;
                stillHere.file = optimized;
                stillHere.optimizing = false;
            }

            this.upload(id);
        },

        async optimizeImage(file) {
            if (typeof window.optimizeImageFile !== 'function') {
                return file;
            }

            return window.optimizeImageFile(file, {
                optimizeOverBytes: this.optimizeOverMb * 1024 * 1024,
            });
        },

        upload(id) {
            const tile = this.findTile(id);
            if (!tile) return;
            tile.status = 'uploading';
            tile.progress = 0;
            tile.indeterminate = true;
            tile.processing = false;
            const fd = new FormData();
            fd.append('photo', tile.file);

            const xhr = new XMLHttpRequest();
            xhr.open('POST', this.uploadUrl);
            xhr.setRequestHeader('X-CSRF-TOKEN', this.csrf);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.timeout = 120000;
            /*
             * The bar only ever moves forward: the transfer drives it up to
             * 100%, and from there the tile says "Procesando..." while the
             * server re-encodes, instead of rewinding.
             */
            xhr.upload.onprogress = (e) => {
                const t = this.findTile(id);
                if (!t || !e.lengthComputable) return;
                const percent = Math.round((e.loaded / e.total) * 100);
                t.indeterminate = false;
                t.progress = Math.max(t.progress, percent);
                if (t.progress >= 100) {
                    t.processing = true;
                }
            };
            xhr.onload = () => {
                const t = this.findTile(id);
                if (!t) return;
                t.processing = false;
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        const data = JSON.parse(xhr.responseText);
                        t.name = data.name;
                        t.progress = 100;
                        t.indeterminate = false;
                        t.status = 'done';
                    } catch (e) {
                        t.indeterminate = false;
                        t.status = 'error';
                    }
                } else {
                    t.indeterminate = false;
                    t.status = 'error';
                    if (xhr.status === 422) {
                        let message = 'No pudimos aceptar esa foto. Probá con otra.';
                        try {
                            const err = JSON.parse(xhr.responseText);
                            if (err.error === 'max_photos_reached') {
                                message = `Podés subir hasta ${this.max} fotos.`;
                            } else if (err.error === 'duplicate_photo') {
                                message = err.message;
                                this.remove(t);
                            } else if (err.message) {
                                message = err.message;
                            }
                        } catch (e) {}
                        this.notify('No pudimos subir la foto', message);
                    } else if (xhr.status === 403) {
                        this.notify('La sesión expiró', 'La sesión del formulario expiró. Recargá la página para continuar.');
                    } else {
                        this.notify('No pudimos subir la foto', 'Ocurrió un problema al subirla. Intentá nuevamente.');
                    }
                }
            };
            xhr.onerror = () => {
                const t = this.findTile(id);
                if (!t) return;
                t.indeterminate = false;
                t.processing = false;
                t.status = 'error';
                this.globalError = 'Error de red durante la carga. Verificá tu conexión e intentá nuevamente.';
            };
            xhr.ontimeout = () => {
                const t = this.findTile(id);
                if (!t) return;
                t.indeterminate = false;
                t.processing = false;
                t.status = 'error';
                this.globalError = 'La carga tardó demasiado. Revisá tu conexión e intentá nuevamente.';
            };
            xhr.send(fd);
            tile.xhr = xhr;
        },

        retry(tile) {
            this.prepareAndUpload(tile.id);
        },

        remove(tile) {
            if (tile.xhr && tile.status === 'uploading') {
                tile.xhr.abort();
            }
            if (tile.preview) {
                URL.revokeObjectURL(tile.preview);
            }
            if (tile.name) {
                fetch(this.destroyUrlBase + encodeURIComponent(tile.name), {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': this.csrf,
                        'Accept': 'application/json',
                    },
                }).catch(() => {});
            }
            this.tiles = this.tiles.filter(t => t.id !== tile.id);
        },
    };
}
</script>
@endpush
