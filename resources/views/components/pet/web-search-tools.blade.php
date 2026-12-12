@props(['pet'])

@php($post = $pet->getPostModel())
@php($enabled = (bool) config('biz.web_search.enabled'))

@if($post instanceof \App\Contracts\WebSearchable && count($post->webSearchIntents()))
    <section id="busqueda-web" data-nav="Búsqueda web" class="post-card dui-card gap-4 border border-base-300 bg-base-100 p-4">
        <x-pet.v2.heading
            title="Búsqueda web"
            subtitle="Buscar esta mascota en la web pública (redes y avisos).">
            <x-slot:icon>
                <svg class="h-5 w-5 text-info" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
            </x-slot:icon>
        </x-pet.v2.heading>

        @unless($enabled)
            <p class="flex items-start gap-2 rounded-xl border border-warning/40 bg-warning/10 p-3 text-sm leading-snug text-base-content">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-warning" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
                <span>La búsqueda web está deshabilitada globalmente. Las ejecuciones no se encolarán.</span>
            </p>
        @endunless

        <div class="flex flex-col gap-3">
            @foreach($post->webSearchIntents() as $intent)
                @php($schedule = $post->scheduleFor($intent))
                @php($latestRun = $post->webSearchRuns()->where('intent', $intent->value)->latest('started_at')->first())
                <div class="flex flex-col gap-3 rounded-xl border border-base-300 bg-base-200/50 p-4"
                     x-data="petWebSearchIntent({
                        enabled: {{ $schedule->enabled ? 'true' : 'false' }},
                        frequency: '{{ $schedule->frequency->value }}',
                        canRun: {{ $enabled ? 'true' : 'false' }},
                        csrf: '{{ csrf_token() }}',
                        urls: {
                            toggle: '{{ route('admin.pets.web-search.toggle', [$pet, $intent->value]) }}',
                            trigger: '{{ route('admin.pets.web-search.trigger', [$pet, $intent->value]) }}',
                            frequency: '{{ route('admin.pets.web-search.frequency', [$pet, $intent->value]) }}',
                        },
                     })">
                    {{-- Title + on/off. The switch replaces the old badge/button pair, which stated the same thing twice. --}}
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-base-content">{{ $intent->shortLabel() }}</p>
                            <p class="text-xs leading-snug text-base-content/60">{{ $intent->label() }}</p>
                        </div>
                        <label class="flex shrink-0 cursor-pointer items-center gap-2">
                            <span class="text-xs font-semibold"
                                  :class="enabled ? 'text-success' : 'text-base-content/50'"
                                  x-text="enabled ? 'Activada' : 'Desactivada'">{{ $schedule->enabled ? 'Activada' : 'Desactivada' }}</span>
                            <input type="checkbox" class="dui-toggle dui-toggle-sm dui-toggle-success"
                                   :checked="enabled" :disabled="busy" @change="toggle"
                                   aria-label="Activar o desactivar la búsqueda «{{ $intent->shortLabel() }}»">
                        </label>
                    </div>

                    <dl class="flex flex-col gap-2 border-t border-base-300 pt-3 text-xs">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-base-content/60">Última búsqueda</dt>
                            <dd class="font-medium text-base-content">
                                @if($schedule->last_run_at)
                                    <time datetime="{{ $schedule->last_run_at->toIso8601String() }}" title="{{ $schedule->last_run_at->translatedFormat('d/m/Y H:i') }}">{{ $schedule->last_run_at->diffForHumans() }}</time>
                                @else
                                    Nunca
                                @endif
                            </dd>
                        </div>

                        <div class="flex items-center justify-between gap-3" x-show="enabled" x-cloak>
                            <dt class="text-base-content/60">Frecuencia</dt>
                            <dd>
                                <select x-model="frequency" @change="saveFrequency" x-bind:disabled="busy"
                                    aria-label="Frecuencia de la búsqueda «{{ $intent->shortLabel() }}»"
                                    {{-- daisyUI sizes the select with `line-height` equal to its height, which clips the
                                         option text inside the component's own inline-flex; leading-none undoes that. --}}
                                    class="dui-select dui-select-bordered dui-select-sm w-auto items-center bg-base-100 font-medium leading-none disabled:opacity-50">
                                    @foreach(\App\Enums\WebSearchFrequency::options() as $value => $label)
                                        <option value="{{ $value }}" @selected($schedule->frequency->value === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </dd>
                        </div>
                    </dl>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="trigger" x-bind:disabled="busy || !canRun"
                            @unless($enabled) title="La búsqueda web está deshabilitada globalmente." @endunless
                            class="dui-btn dui-btn-info dui-btn-sm flex-1 gap-2">
                            <svg class="h-4 w-4" x-show="!busy" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                            <span class="dui-loading dui-loading-spinner dui-loading-xs" x-show="busy" x-cloak></span>
                            <span x-text="busy ? 'Buscando…' : 'Buscar ahora'">Buscar ahora</span>
                        </button>

                        @if($latestRun)
                            <a href="{{ route('admin.web-search-runs.show', $latestRun) }}"
                               class="dui-btn dui-btn-sm dui-btn-ghost gap-1.5 text-base-content/70">
                                Ver resultados
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" /></svg>
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    @once
        @push('scripts')
        <script @cspNonce>
            function petWsToast(icon, title) {
                if (window.Swal) {
                    window.Swal.fire({ toast: true, position: 'top-end', icon, title, showConfirmButton: false, timer: 3500, timerProgressBar: true });
                }
            }

            async function petWsPost(url, csrf, body = null) {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        ...(body ? { 'Content-Type': 'application/json' } : {}),
                    },
                    body: body ? JSON.stringify(body) : null,
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(data.message || 'Ocurrió un error.');
                }
                return data;
            }

            function petWebSearchIntent(config) {
                return {
                    enabled: config.enabled,
                    frequency: config.frequency,
                    canRun: config.canRun,
                    busy: false,
                    async trigger() {
                        if (this.busy || !this.canRun) return;
                        this.busy = true;
                        try {
                            const data = await petWsPost(config.urls.trigger, config.csrf);
                            petWsToast('success', data.message);
                        } catch (e) {
                            petWsToast('error', e.message);
                        } finally {
                            this.busy = false;
                        }
                    },
                    async toggle() {
                        if (this.busy) return;
                        this.busy = true;
                        // Flip optimistically so the switch always mirrors `enabled`; a failure puts it back.
                        const previous = this.enabled;
                        this.enabled = !previous;
                        try {
                            const data = await petWsPost(config.urls.toggle, config.csrf);
                            this.enabled = data.enabled;
                            petWsToast('success', data.message);
                        } catch (e) {
                            this.enabled = previous;
                            petWsToast('error', e.message);
                        } finally {
                            this.busy = false;
                        }
                    },
                    async saveFrequency() {
                        if (this.busy) return;
                        this.busy = true;
                        try {
                            const data = await petWsPost(config.urls.frequency, config.csrf, { web_search_frequency: this.frequency });
                            petWsToast('success', data.message);
                        } catch (e) {
                            petWsToast('error', e.message);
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
