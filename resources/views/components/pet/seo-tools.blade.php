@props(['pet'])

@php
    $post = $pet->getPostModel();
@endphp

@if ($post)
    <section id="seo" data-nav="SEO" class="post-card dui-card border border-base-300 bg-base-100 p-4">
        <div class="flex items-start gap-3 mb-4">
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-success" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
            </svg>
            <div>
                <h3 class="text-lg font-semibold text-base-content">Descripción SEO</h3>
                <p class="text-sm text-base-content/70">
                    Genera con IA el título, la meta descripción y el texto por secciones para buscadores.
                </p>
            </div>
        </div>

        @if ($post->hasSeoContent())
            <p class="mb-3 text-xs text-base-content/60">
                Última generación: {{ $post->seo_generated_at->translatedFormat('d/m/Y H:i') }}
            </p>

            @if ($post->hasEditedSeoContent())
                <p class="mb-3 flex items-center gap-2 text-xs text-warning">
                    <span class="dui-badge dui-badge-warning dui-badge-sm">Editado a mano</span>
                    {{ $post->seo_edited_at->translatedFormat('d/m/Y H:i') }} — regenerar descarta la corrección.
                </p>
            @endif

            <dl class="flex flex-col gap-3 mb-4">
                <div class="flex flex-col gap-1">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-base-content/60">
                        Título
                    </dt>
                    <dd class="text-sm text-base-content">{{ $post->seoTitle() }}</dd>
                </div>
                <div class="flex flex-col gap-1">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-base-content/60">
                        Meta descripción
                    </dt>
                    <dd class="text-sm text-base-content">{{ $post->seoDescription() }}</dd>
                </div>
            </dl>
        @else
            <p class="mb-3 text-xs text-base-content/60">Todavía no se generó una descripción SEO.</p>
        @endif

        <div x-data="{ loading: false, editing: false, saving: false }" class="flex flex-col gap-3">
            <button
                type="button"
                :disabled="loading || saving"
                class="dui-btn dui-btn-success dui-btn-block"
                @click="
                    Swal.fire({
                        title: '{{ $post->hasSeoContent() ? '¿Regenerar descripción SEO?' : '¿Generar descripción SEO?' }}',
                        text: '{{ $post->hasEditedSeoContent() ? 'Se descartará la corrección manual y se volverá a escribir con IA.' : 'Se usará la IA con los datos estructurados de la mascota. Puede tardar unos segundos.' }}',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, generar',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            loading = true;
                            fetch('{{ route('pet.seo.generate', $pet) }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                }
                            })
                            .then(async (response) => ({ ok: response.ok, body: await response.json() }))
                            .then(({ ok, body }) => {
                                loading = false;
                                if (ok && body.status === 'success') {
                                    Swal.fire('Listo', body.msg, 'success').then(() => location.reload());
                                } else {
                                    Swal.fire('Error', body.msg || 'No se pudo generar la descripción.', 'error');
                                }
                            })
                            .catch((error) => {
                                loading = false;
                                Swal.fire('Error', 'Ocurrió un problema al generar la descripción.', 'error');
                                console.error(error);
                            });
                        }
                    });
                "
            >
                <span x-show="!loading">{{ $post->hasSeoContent() ? 'Regenerar descripción SEO' : 'Generar descripción SEO' }}</span>
                <span x-show="loading" x-cloak>Generando...</span>
            </button>

            <button type="button" class="dui-btn dui-btn-outline dui-btn-block" @click="editing = !editing">
                <span x-show="!editing">Editar a mano</span>
                <span x-show="editing" x-cloak>Cerrar edición</span>
            </button>

            <form x-show="editing" x-cloak class="flex flex-col gap-3" @submit.prevent="
                saving = true;
                fetch('{{ route('pet.seo.update', $pet) }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json' },
                    body: new FormData($event.target)
                })
                .then(async (response) => ({ ok: response.ok, body: await response.json() }))
                .then(({ ok, body }) => {
                    saving = false;
                    if (ok && body.status === 'success') {
                        Swal.fire('Listo', body.msg, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Error', body.msg || Object.values(body.errors || {}).flat().join(' ') || 'No se pudo guardar la descripción.', 'error');
                    }
                })
                .catch((error) => {
                    saving = false;
                    Swal.fire('Error', 'Ocurrió un problema al guardar la descripción.', 'error');
                    console.error(error);
                });
            ">
                @csrf
                @method('PUT')

                <label class="flex flex-col gap-1">
                    <span class="text-xs font-semibold uppercase tracking-wide text-base-content/60">Título (máx. 60)</span>
                    <input type="text" name="seo_title" maxlength="60" value="{{ $post->seo_title }}"
                        class="dui-input dui-input-bordered w-full text-sm" />
                </label>

                <label class="flex flex-col gap-1">
                    <span class="text-xs font-semibold uppercase tracking-wide text-base-content/60">Meta descripción (máx. 155)</span>
                    <textarea name="seo_description" rows="2" maxlength="155"
                        class="dui-textarea dui-textarea-bordered w-full text-sm">{{ $post->seo_description }}</textarea>
                </label>

                <label class="flex flex-col gap-1">
                    <span class="text-xs font-semibold uppercase tracking-wide text-base-content/60">Texto de la página (máx. 1200)</span>
                    <textarea name="seo_body" rows="12" maxlength="1200"
                        class="dui-textarea dui-textarea-bordered w-full font-mono text-xs">{{ $post->seo_body }}</textarea>
                    <span class="text-xs text-base-content/60">
                        Un encabezado por línea: Descripción, Características distintivas, Zona, Fecha. El texto de cada sección va en las líneas siguientes.
                    </span>
                </label>

                <button type="submit" :disabled="saving" class="dui-btn dui-btn-primary dui-btn-block">
                    <span x-show="!saving">Guardar cambios</span>
                    <span x-show="saving" x-cloak>Guardando...</span>
                </button>
            </form>
        </div>
    </section>
@endif
