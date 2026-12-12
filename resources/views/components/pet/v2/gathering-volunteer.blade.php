@if($show)
    <section
        id="agrupaciones-volunteer"
        data-nav="Ofrecer ayuda"
        class="post-card dui-card rounded-2xl border-l-4 border-info bg-info/10 p-4"
        x-data="gatheringVolunteer({
            attachTemplate: @js($attachTemplate),
            detachTemplate: @js($detachTemplate),
            gatherings: @js($gatherings),
            csrf: @js(csrf_token()),
        })"
    >
        <div class="min-w-0">
            <h2 class="text-base font-bold text-base-content">¿Tu agrupación puede ayudar con este caso?</h2>
            <p class="mt-1 text-sm text-base-content/70">
                @if($isFoundCase)
                    Seguí el caso con tu agrupación para ayudar a encontrar a la familia de esta mascota.
                @else
                    Seguí el caso con tu agrupación para ayudar a encontrar a {{ $pet->name }}.
                @endif
                Te avisamos en la campanita cada vez que la familia lo actualice.
            </p>
        </div>

        <ul class="mt-3 flex flex-col gap-2">
            <template x-for="g in gatherings" :key="g.slug">
                <li class="flex items-center gap-3 rounded-lg border border-base-300 bg-base-100 p-2">
                    <img :src="g.avatar" :alt="g.name" class="h-9 w-9 shrink-0 rounded-full object-cover">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-base-content" x-text="g.name"></p>
                        <p class="truncate text-xs text-base-content/60" x-show="g.following">Siguiendo este caso</p>
                        <p class="truncate text-xs text-base-content/60" x-show="!g.following && g.zone" x-text="'📍 ' + g.zone"></p>
                    </div>
                    <button
                        type="button"
                        x-show="!g.following"
                        @click="follow(g)"
                        :disabled="busy === g.slug"
                        class="dui-btn dui-btn-info dui-btn-sm shrink-0 gap-1"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                        Seguir
                    </button>
                    <button
                        type="button"
                        x-show="g.following"
                        x-cloak
                        @click="unfollow(g)"
                        :disabled="busy === g.slug"
                        class="dui-btn dui-btn-ghost dui-btn-sm shrink-0 gap-1"
                        :aria-label="'Dejar de seguir con ' + g.name"
                    >
                        <svg class="h-4 w-4 text-success" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                        Siguiendo
                    </button>
                </li>
            </template>
        </ul>

        <p x-show="error" x-cloak x-text="error" class="mt-2 text-xs text-error" role="alert"></p>
    </section>

    @once
        @push('scripts')
            <script @cspNonce>
                function gatheringVolunteer(config) {
                    return {
                        gatherings: config.gatherings || [],
                        busy: null,
                        error: '',
                        async send(g, template, method) {
                            this.busy = g.slug;
                            this.error = '';
                            try {
                                const res = await fetch(template.replace('__SLUG__', encodeURIComponent(g.slug)), {
                                    method: method,
                                    headers: {
                                        'X-CSRF-TOKEN': config.csrf,
                                        'Accept': 'application/json',
                                    },
                                });
                                if (!res.ok) {
                                    const data = await res.json().catch(() => ({}));
                                    throw new Error(data.message || 'No pudimos actualizar el seguimiento. Probá de nuevo.');
                                }
                                return true;
                            } catch (e) {
                                this.error = e.message;
                                return false;
                            } finally {
                                this.busy = null;
                            }
                        },
                        async follow(g) {
                            if (await this.send(g, config.attachTemplate, 'POST')) {
                                g.following = true;
                            }
                        },
                        async unfollow(g) {
                            if (await this.send(g, config.detachTemplate, 'DELETE')) {
                                g.following = false;
                            }
                        },
                    };
                }
            </script>
        @endpush
    @endonce
@endif
