@props([
    'pet',
    'progress' => null,
    'deletedRedirect' => null,
])

{{--
    Repairs a case's journey in one click: build the arc for a case that has
    none, lay it out again when it no longer matches the case, or remove it.
    Rebuild and delete throw away what the family ticked by hand, so both ask
    before acting.
--}}
<div
    x-data="journeyMaintenance({
        hasJourney: @js((bool) ($progress ?? $pet->journeyProgress)),
        deletedRedirect: @js($deletedRedirect),
        urls: {
            build: @js(route('admin.journeys.build', $pet)),
            rebuild: @js(route('admin.journeys.rebuild', $pet)),
            destroy: @js(route('admin.journeys.destroy', $pet)),
        },
    })"
    {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}>

    <button type="button" x-show="! hasJourney" x-cloak :disabled="busy"
            class="dui-btn dui-btn-sm dui-btn-primary gap-2"
            @click="build()">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
        <span x-text="busy ? 'Creando...' : 'Crear recorrido'"></span>
    </button>

    <button type="button" x-show="hasJourney" x-cloak :disabled="busy"
            class="dui-btn dui-btn-sm dui-btn-outline dui-btn-warning gap-2"
            @click="rebuild()">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
        <span x-text="busy ? 'Reconstruyendo...' : 'Reconstruir'"></span>
    </button>

    <button type="button" x-show="hasJourney" x-cloak :disabled="busy"
            class="dui-btn dui-btn-sm dui-btn-outline dui-btn-error gap-2"
            @click="destroy()">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
        <span x-text="busy ? 'Eliminando...' : 'Eliminar recorrido'"></span>
    </button>
</div>

@once
    @push('scripts')
        <script @cspNonce>
            function journeyMaintenance(config) {
                return {
                    busy: false,
                    hasJourney: config.hasJourney,
                    deletedRedirect: config.deletedRedirect,
                    urls: config.urls,

                    build() {
                        this.confirm({
                            title: '¿Crear el recorrido de este caso?',
                            text: 'Se arma la lista de pasos que le corresponde al caso y se marcan los que la plataforma ya puede dar por hechos.',
                            icon: 'question',
                            confirmButtonText: 'Sí, crear',
                        }, this.urls.build, 'POST');
                    },

                    rebuild() {
                        this.confirm({
                            title: '¿Reconstruir el recorrido?',
                            text: 'Se borran todos los pasos actuales y se arma la lista de nuevo con las fechas y los textos vigentes. Lo que la familia marcó a mano se pierde; solo se vuelve a marcar lo que la plataforma puede detectar sola.',
                            icon: 'warning',
                            confirmButtonText: 'Sí, reconstruir',
                        }, this.urls.rebuild, 'POST');
                    },

                    destroy() {
                        this.confirm({
                            title: '¿Eliminar el recorrido?',
                            text: 'Se borra el recorrido y todo su historial de forma permanente. No se puede deshacer. Si el caso sigue activo, el proceso nocturno va a volver a armarle uno desde cero.',
                            icon: 'warning',
                            confirmButtonText: 'Sí, eliminar',
                        }, this.urls.destroy, 'DELETE', this.deletedRedirect);
                    },

                    confirm(dialog, url, method, redirect = null) {
                        window.Swal.fire({
                            ...dialog,
                            showCancelButton: true,
                            cancelButtonText: 'Cancelar',
                            confirmButtonColor: '#3085d6',
                            cancelButtonColor: '#d33',
                        }).then((result) => {
                            if (result.isConfirmed) {
                                this.send(url, method, redirect);
                            }
                        });
                    },

                    send(url, method, redirect) {
                        this.busy = true;

                        fetch(url, {
                            method: method,
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            },
                        })
                            .then((response) => response.json().then((data) => ({ ok: response.ok, data })))
                            .then(({ ok, data }) => {
                                this.busy = false;

                                if (!ok || data.status !== 'success') {
                                    window.Swal.fire('Error', data.msg || 'No pudimos completar la operación.', 'error');
                                    return;
                                }

                                window.Swal.fire('Listo', data.msg, 'success').then(() => {
                                    if (redirect) {
                                        window.location.assign(redirect);
                                        return;
                                    }

                                    window.location.reload();
                                });
                            })
                            .catch(() => {
                                this.busy = false;
                                window.Swal.fire('Error', 'Ocurrió un problema al actualizar el recorrido.', 'error');
                            });
                    },
                };
            }
        </script>
    @endpush
@endonce
