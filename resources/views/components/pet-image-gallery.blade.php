<div
    x-data="slideshow({
        images: {{ Js::from($payload) }},
        canSetPrimary: {{ $canSetPrimary ? 'true' : 'false' }},
        canClassify: {{ $canClassify ? 'true' : 'false' }},
        categoryOptions: {{ Js::from($categoryOptions) }},
        visibilityOptions: {{ Js::from($visibilityOptions) }},
        classifyUrlTemplate: {{ Js::from($classifyUrlTemplate) }},
        petId: {{ $pet->id }},
        setPrimaryUrl: '{{ $canSetPrimary ? route('admin.pets.set-primary-photo', $pet) : '' }}',
        csrfToken: '{{ csrf_token() }}'
    })"
    x-init="start()"
    class="flex flex-col gap-6"
>
    <!-- If images are present -->
    <template x-if="images.length > 0">
        <div>
            <!-- Main Image + Arrows -->
            <div class="relative w-full aspect-video max-w-4xl mx-auto overflow-hidden rounded-xl group">

                <!-- Left arrow -->
                <button
                    @click="prev()"
                    class="hidden md:flex absolute left-0 top-1/2 -translate-y-1/2 bg-black/40 text-white px-3 py-2 rounded-r-xl hover:bg-black/60 transition z-10"
                >
                    &#8249;
                </button>

                <!-- Right arrow -->
                <button
                    @click="next()"
                    class="hidden md:flex absolute right-0 top-1/2 -translate-y-1/2 bg-black/40 text-white px-3 py-2 rounded-l-xl hover:bg-black/60 transition z-10"
                >
                    &#8250;
                </button>

                <img
                    :src="currentImage.url"
                    :alt="currentImage.name"
                    class="w-full h-full object-contain transition duration-500 cursor-zoom-in"
                    @mouseenter="pause()"
                    @mouseleave="resume()"
                    @click="zoom(currentImage.url)"
                />
                <div class="absolute bottom-2 right-4 bg-black/50 text-white text-xs px-3 py-1 rounded-md">
                    <span x-text="currentIndex + 1"></span> / <span x-text="images.length"></span>
                </div>

                <template x-if="currentImage && (canClassify || !currentImage.isPublic)">
                    <div class="absolute top-2 left-2 flex flex-wrap items-center gap-1">
                        <span class="dui-badge dui-badge-sm" :class="currentImage.visibilityBadge" x-text="currentImage.visibilityLabel"></span>
                        <span class="dui-badge dui-badge-sm dui-badge-ghost" x-text="currentImage.categoryLabel"></span>
                    </div>
                </template>
            </div>

            <!-- Clasificación: sólo para quien modera. -->
            <template x-if="canClassify && currentImage">
                <div class="mx-auto mt-3 flex max-w-4xl flex-col gap-2 rounded-xl border border-base-300 bg-base-200/60 p-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-base-content/60">Clasificación</span>
                        <template x-if="!currentImage.reviewed">
                            <span class="dui-badge dui-badge-sm dui-badge-ghost">Sin revisar</span>
                        </template>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <label class="sr-only" :for="'categoria-' + currentImage.id">Qué muestra</label>
                        <select
                            :id="'categoria-' + currentImage.id"
                            class="dui-select dui-select-bordered dui-select-sm w-full sm:w-auto"
                            x-model="draft.category"
                            @change="applyCategoryDefault()"
                        >
                            <template x-for="option in categoryOptions" :key="option.value">
                                <option :value="option.value" x-text="option.label"></option>
                            </template>
                        </select>

                        <label class="sr-only" :for="'visibilidad-' + currentImage.id">Quién puede verla</label>
                        <select
                            :id="'visibilidad-' + currentImage.id"
                            class="dui-select dui-select-bordered dui-select-sm w-full sm:w-auto"
                            x-model.number="draft.visibility"
                        >
                            <template x-for="option in visibilityOptions" :key="option.value">
                                <option :value="option.value" x-text="option.label"></option>
                            </template>
                        </select>

                        <button
                            type="button"
                            class="dui-btn dui-btn-sm dui-btn-primary"
                            :disabled="classifying || !isDirty"
                            @click="saveClassification()"
                        >
                            <span x-show="!classifying">Guardar</span>
                            <span x-show="classifying">Guardando…</span>
                        </button>
                    </div>

                    <p class="text-xs text-base-content/70" x-text="visibilityHint"></p>

                    <template x-if="coverMismatch">
                        <p class="text-xs text-warning">
                            La primera foto está restringida, así que afuera la publicación se muestra con
                            <span x-text="publicCoverLabel"></span>.
                        </p>
                    </template>
                </div>
            </template>

            <!-- Thumbnails -->
            <div class="flex flex-wrap justify-center gap-4 mt-4">
                <template x-for="(img, index) in images" :key="index">
                    <div class="flex flex-col items-center gap-1">
                        <img
                            :src="img.thumb"
                            :alt="img.name"
                            @click="show(index)"
                            class="w-20 h-20 object-cover rounded-lg border-2 transition cursor-pointer"
                            :class="{ 'border-blue-500 ring-2 ring-blue-300': index === currentIndex, 'border-transparent': index !== currentIndex }"
                        />
                        <template x-if="canClassify || !img.isPublic">
                            <span class="dui-badge dui-badge-xs" :class="img.visibilityBadge" x-text="img.visibilityLabel"></span>
                        </template>
                        <template x-if="canSetPrimary && index === 0">
                            <span class="text-xs font-medium text-green-600 dark:text-green-400 inline-flex items-center gap-1">
                                &#9733; Portada
                            </span>
                        </template>
                        <template x-if="canSetPrimary && index !== 0">
                            <button
                                @click="setPrimary(img.id)"
                                class="text-xs text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 hover:underline transition"
                                :disabled="settingPrimary"
                            >
                                Usar como portada
                            </button>
                        </template>
                    </div>
                </template>
            </div>

            <!-- Modal Zoom -->
            <div
                x-show="modalVisible"
                x-transition
                class="fixed inset-0 bg-black/70 flex items-center justify-center z-50"
                @click.self="close()"
            >
                <img :src="modalImage" class="max-w-full max-h-full rounded-lg shadow-lg border-2 border-white" />
                <button @click="close()" class="absolute top-4 right-4 text-white text-3xl font-bold">&times;</button>
            </div>
        </div>
    </template>

    <!-- If images are empty -->
    <template x-if="images.length === 0">
        <div class="bg-gray-50 dark:bg-gray-700 rounded-xl px-4 py-8 border border-2 border-dashed border-gray-500 dark:border-gray-600">
            <div class="text-center w-full max-w-md mx-auto">
                <svg class="h-24 w-24 text-gray-500 dark:text-gray-400 mx-auto mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
                </svg>
                <h3 class="text-xl font-semibold text-gray-500 dark:text-gray-400">Sin fotos por ahora</h3>
                <p class="text-gray-400 dark:text-gray-500 mt-2">Pod&eacute;s subir hasta 8 im&aacute;genes para ayudar a identificarla mejor.</p>
            </div>
        </div>
    </template>
</div>

<script @cspNonce>
    function slideshow({ images, canSetPrimary, canClassify, categoryOptions, visibilityOptions, classifyUrlTemplate, petId, setPrimaryUrl, csrfToken }) {
        return {
            images,
            canSetPrimary,
            canClassify,
            categoryOptions,
            visibilityOptions,
            classifyUrlTemplate,
            petId,
            setPrimaryUrl,
            csrfToken,
            currentIndex: 0,
            interval: null,
            modalVisible: false,
            modalImage: null,
            settingPrimary: false,
            classifying: false,
            draft: { category: null, visibility: null },

            get currentImage() {
                return this.images[this.currentIndex];
            },

            get isDirty() {
                const image = this.currentImage;

                if (!image) {
                    return false;
                }

                return this.draft.category !== image.category || this.draft.visibility !== image.visibility;
            },

            get coverMismatch() {
                return this.images.length > 0 && !this.images[0].isPublic;
            },

            get publicCoverLabel() {
                const index = this.images.findIndex((image) => image.isPublic);

                return index === -1 ? 'una imagen genérica' : ('la foto ' + (index + 1));
            },

            get visibilityHint() {
                const option = this.visibilityOptions.find((item) => item.value === this.draft.visibility);

                return option ? option.hint : '';
            },

            syncDraft() {
                const image = this.currentImage;

                if (!image) {
                    return;
                }

                this.draft = { category: image.category, visibility: image.visibility };
            },

            applyCategoryDefault() {
                const option = this.categoryOptions.find((item) => item.value === this.draft.category);

                if (option) {
                    this.draft.visibility = option.defaultVisibility;
                }
            },

            async saveClassification() {
                const image = this.currentImage;

                if (!image || this.classifying) {
                    return;
                }

                this.classifying = true;

                try {
                    const response = await fetch(this.classifyUrlTemplate.replace('MEDIA_ID', image.id), {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ category: this.draft.category, visibility: this.draft.visibility }),
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        Swal.fire({ title: 'Error', text: data.message || 'No se pudo guardar.', icon: 'error' });

                        return;
                    }

                    image.category = data.category;
                    image.categoryLabel = data.category_label;
                    image.visibility = data.visibility;
                    image.visibilityLabel = data.visibility_label;
                    image.visibilityBadge = data.visibility_badge;
                    image.isPublic = data.visibility === 1;
                    image.reviewed = true;
                    image.url = data.url;
                    image.thumb = data.thumb;

                    this.syncDraft();
                } catch (error) {
                    Swal.fire({ title: 'Error', text: 'No se pudo conectar con el servidor.', icon: 'error' });
                } finally {
                    this.classifying = false;
                }
            },

            start() {
                this.syncDraft();
                this.interval = setInterval(() => this.next(), 3000);
            },

            pause() {
                clearInterval(this.interval);
                this.interval = null;
            },

            resume() {
                if (!this.interval) {
                    this.start();
                }
            },

            next() {
                this.pause();
                this.currentIndex = (this.currentIndex + 1) % this.images.length;
                this.syncDraft();
            },

            prev() {
                this.pause();
                this.currentIndex = (this.currentIndex - 1 + this.images.length) % this.images.length;
                this.syncDraft();
            },

            show(index) {
                this.currentIndex = index;
                this.pause();
                this.syncDraft();
            },

            zoom(url) {
                this.modalImage = url;
                this.modalVisible = true;
                this.pause();
            },

            close() {
                this.modalVisible = false;
                this.modalImage = null;
                this.resume();
            },

            async setPrimary(mediaId) {
                const result = await Swal.fire({
                    title: 'Cambiar foto principal',
                    text: 'Esta foto reemplazar\u00e1 la portada actual de la publicaci\u00f3n. La foto original se conservar\u00e1.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'S\u00ed, cambiar',
                    cancelButtonText: 'Cancelar',
                });

                if (!result.isConfirmed) {
                    return;
                }

                this.settingPrimary = true;

                try {
                    const response = await fetch(this.setPrimaryUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ media_id: mediaId }),
                    });

                    const data = await response.json();

                    if (response.ok) {
                        await Swal.fire({
                            title: 'Listo',
                            text: data.message,
                            icon: 'success',
                        });
                        window.location.reload();
                    } else {
                        Swal.fire({
                            title: 'Error',
                            text: data.message || 'Ocurri\u00f3 un error inesperado.',
                            icon: 'error',
                        });
                    }
                } catch (error) {
                    Swal.fire({
                        title: 'Error',
                        text: 'No se pudo conectar con el servidor.',
                        icon: 'error',
                    });
                } finally {
                    this.settingPrimary = false;
                }
            },
        };
    }
</script>
