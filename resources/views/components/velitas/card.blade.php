<section id="velitas" data-nav="Velitas" class="post-card dui-card gap-3 border border-base-300 bg-base-100 p-4">
    @if($summary->isReunited())
        @if($summary->total > 0)
            <p class="flex items-center gap-2 text-sm text-base-content/70">
                <span aria-hidden="true">🕯️</span>
                {{ trans_choice('{1} 1 velita encendida durante la búsqueda.|[2,*] :count velitas encendidas durante la búsqueda.', $summary->total, ['count' => $summary->total]) }}
            </p>
        @endif
        @if($summary->shouldShowNetwork())
            <p class="flex items-center gap-2 text-sm text-base-content/70">
                <span aria-hidden="true">📱</span>
                {{ trans_choice('{1} Pasó en persona por 1 teléfono durante la búsqueda.|[2,*] Pasó en persona por :count teléfonos durante la búsqueda.', $summary->networkTotal, ['count' => $summary->networkTotal]) }}
            </p>
        @endif
    @else
        <x-pet.v2.heading
            title="Velitas"
            :subtitle="$summary->shouldShowFlames() ? 'La familia sigue buscando.' : null" />

        @if($summary->shouldShowFlames())
            <div class="flex flex-col items-center gap-2 rounded-2xl bg-gradient-to-b from-amber-50 to-transparent px-3 pb-2 pt-4 dark:from-amber-400/10">
                <x-velitas.flames
                    size="lg"
                    :count="$summary->litCount()"
                    :heights="$summary->heights($maxShown)"
                    :max="$maxShown"
                    :ignite="(bool) session('velita_lit')" />

                <p class="text-center text-xs text-base-content/60">
                    {{ trans_choice('{1} 1 velita encendida|[2,*] :count velitas encendidas', $summary->litCount(), ['count' => $summary->litCount()]) }}
                    · la última hace {{ $summary->lastLitAt()?->diffForHumans(null, true) }}
                    @if($summary->showsTotal())
                        · {{ $summary->total }} en total
                    @endif
                </p>
            </div>
        @endif

        @if($summary->shouldShowNetwork())
            <div class="flex items-start gap-2 rounded-xl border border-sky-200 bg-sky-50/60 px-3 py-2 text-sm text-base-content/80 dark:border-sky-400/30 dark:bg-sky-400/10">
                <span aria-hidden="true">📱</span>
                <p>
                    @if($summary->networkLit > 0)
                        {{ trans_choice('{1} Velitas de la red: 1 teléfono lo pasó de mano en mano estos días.|[2,*] Velitas de la red: :count teléfonos lo pasaron de mano en mano estos días.', $summary->networkLit, ['count' => $summary->networkLit]) }}
                    @endif
                    @if($summary->canManage)
                        {{ trans_choice('{1} Tu caso llegó en persona a 1 teléfono.|[2,*] Tu caso llegó en persona a :count teléfonos.', $summary->networkTotal, ['count' => $summary->networkTotal]) }}
                        Pasalo con la app de teléfono a teléfono: cada teléfono nuevo lo sube en el muro.
                    @endif
                </p>
            </div>
        @endif

        @if($summary->canManage)
            @if($canLight())
                <form method="POST" action="{{ route('pet.velitas.store', $summary->post->petable_id) }}" class="flex flex-col gap-2">
                    @csrf
                    @unless($summary->shouldShowFlames())
                        <p class="text-sm text-base-content/70">
                            Encendé una velita para que {{ $summary->petName() }} encuentre el camino a casa.
                            Dura dos días y le muestra a la comunidad que la búsqueda sigue viva.
                        </p>
                    @endunless
                    @if($isExpired())
                        <p class="text-sm text-base-content/70">Tu aviso venció: encender una velita lo vuelve a activar.</p>
                    @endif
                    <button type="submit" class="dui-btn dui-btn-sm gap-2 border-amber-400/70 bg-amber-50 text-amber-900 hover:border-amber-500 hover:bg-amber-100 dark:bg-amber-400/10 dark:text-amber-200">
                        <span aria-hidden="true">🕯️</span>
                        {{ $summary->litCount() > 0 ? 'Sumar una velita' : 'Encender una velita' }}
                    </button>
                </form>
            @elseif($isCoolingDown())
                <p class="text-xs text-base-content/60">
                    Ya encendiste tu velita de hoy. Podés sumar otra {{ $summary->nextLightAt?->diffForHumans() }}.
                </p>
            @endif
        @endif
    @endif
</section>
