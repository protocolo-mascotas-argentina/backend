@if($show)
    <section
        id="agrupaciones-selector"
        data-nav="Sumar ayuda"
        class="post-card dui-card rounded-2xl border-l-4 border-purple-500 bg-purple-500/10 p-4"
        x-data="gatheringSelector({
            indexUrl: @js(route('gatherings.index')),
            attachTemplate: @js($attachTemplate),
            assignedIds: @js($assignedIds),
            csrf: @js(csrf_token()),
        })"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                @if($isFoundCase)
                    <h2 class="text-base font-bold text-base-content">¿Necesitás ayuda para encontrar a su familia?</h2>
                @else
                    <h2 class="text-base font-bold text-base-content">¿Necesitás ayuda para encontrar a {{ $pet->name }}?</h2>
                @endif
                <p class="mt-1 text-sm text-base-content/70">
                    Sumá el apoyo de agrupaciones locales que ayudan a reunir mascotas con sus familias.
                </p>
            </div>
        </div>

        <button
            type="button"
            @click="openModal()"
            class="dui-btn dui-btn-sm mt-3 gap-2 border-0 bg-purple-500 text-white hover:bg-purple-600"
        >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            Agregar agrupación
        </button>

        {{-- Modal --}}
        <div
            x-cloak
            x-show="open"
            @keydown.escape.window="open = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        >
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-base-300 bg-base-100" @click.outside="open = false">
                <div class="flex items-center justify-between border-b border-base-300 p-4">
                    <h3 class="text-lg font-bold text-base-content">Seleccionar agrupación de apoyo</h3>
                    <button type="button" @click="open = false" class="dui-btn dui-btn-ghost dui-btn-sm dui-btn-circle" aria-label="Cerrar">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="overflow-y-auto p-4">
                    <input
                        type="text"
                        x-model="search"
                        placeholder="Buscar por nombre o zona..."
                        class="dui-input dui-input-bordered mb-4 w-full"
                    >

                    <div x-show="loading" class="py-8 text-center">
                        <svg class="mx-auto h-8 w-8 animate-spin text-purple-500" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        <p class="mt-2 text-base-content/60">Cargando agrupaciones...</p>
                    </div>

                    <div x-show="!loading && filtered.length === 0" class="py-8 text-center text-base-content/60">
                        No se encontraron agrupaciones.
                    </div>

                    <div x-show="!loading && filtered.length > 0" class="space-y-3">
                        <template x-for="g in filtered" :key="g.id">
                            <div class="rounded-lg border border-base-300 bg-base-200 p-3">
                                <div class="flex items-start gap-3">
                                    <img :src="g.avatar_url || '/images/default-gathering.png'" :alt="g.name" class="h-14 w-14 shrink-0 rounded-full object-cover">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <p class="flex items-center gap-1.5 font-bold text-base-content">
                                                    <span x-text="g.name" class="truncate"></span>
                                                    <span x-show="g.is_verified" class="dui-badge dui-badge-info dui-badge-sm shrink-0 text-[10px] font-medium">✓ Verificada</span>
                                                </p>
                                                <p x-show="g.zone" class="mt-0.5 text-sm text-base-content/60">📍 <span x-text="g.zone"></span></p>
                                                <p x-show="g.description" x-text="g.description" class="mt-1 line-clamp-2 text-sm text-base-content/70"></p>
                                            </div>
                                            <template x-if="isAssigned(g.id)">
                                                <span class="dui-badge dui-badge-success shrink-0 text-xs font-medium">Ya asignada</span>
                                            </template>
                                            <template x-if="!isAssigned(g.id)">
                                                <button type="button" @click="assign(g)" :disabled="busy" class="dui-btn dui-btn-sm shrink-0 border-0 bg-purple-500 text-white hover:bg-purple-600">Solicitar ayuda</button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @once
        @push('scripts')
            <script @cspNonce>
                function gatheringSelector(config) {
                    return {
                        open: false,
                        loading: false,
                        loaded: false,
                        busy: false,
                        search: '',
                        gatherings: [],
                        assignedIds: config.assignedIds || [],
                        get filtered() {
                            const term = this.search.trim().toLowerCase();
                            if (!term) {
                                return this.gatherings;
                            }
                            return this.gatherings.filter((g) =>
                                (g.name && g.name.toLowerCase().includes(term)) ||
                                (g.zone && g.zone.toLowerCase().includes(term))
                            );
                        },
                        openModal() {
                            this.open = true;
                            if (!this.loaded) {
                                this.load();
                            }
                        },
                        isAssigned(id) {
                            return this.assignedIds.includes(id);
                        },
                        async load() {
                            this.loading = true;
                            try {
                                const res = await fetch(config.indexUrl + '?format=json', {
                                    headers: { 'Accept': 'application/json' },
                                });
                                const data = await res.json();
                                this.gatherings = data.data || [];
                                this.loaded = true;
                            } catch (e) {
                                console.error('Error loading gatherings:', e);
                                this.gatherings = [];
                            } finally {
                                this.loading = false;
                            }
                        },
                        async assign(gathering) {
                            const notes = prompt('¿Querés agregar alguna nota para la agrupación? (opcional)');
                            if (notes === null) {
                                return;
                            }
                            this.busy = true;
                            try {
                                const url = config.attachTemplate.replace('__SLUG__', encodeURIComponent(gathering.slug));
                                const res = await fetch(url, {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': config.csrf,
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                    },
                                    body: JSON.stringify({ notes: notes }),
                                });
                                const data = await res.json();
                                if (res.ok) {
                                    window.Swal.fire({
                                        title: '¡Éxito!',
                                        text: 'La agrupación fue asignada al caso exitosamente.',
                                        icon: 'success',
                                    }).then(() => window.location.reload());
                                } else {
                                    window.Swal.fire('Error', data.message || 'Hubo un problema al asignar la agrupación.', 'error');
                                }
                            } catch (e) {
                                console.error('Error assigning gathering:', e);
                                window.Swal.fire('Error', 'Hubo un problema al asignar la agrupación.', 'error');
                            } finally {
                                this.busy = false;
                            }
                        },
                    };
                }
            </script>
        @endpush
    @endonce
@endif
