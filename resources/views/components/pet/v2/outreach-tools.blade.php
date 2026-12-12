<section id="difusion-moderacion" data-nav="Difusión" class="post-card dui-card gap-4 border border-base-300 bg-base-100 p-4">
    <x-pet.v2.heading
        title="Plan de difusión"
        subtitle="Armá la lista de grupos comunitarios donde la familia tiene que publicar el caso.">
        <x-slot:icon>
            <x-social-group.icon class="h-5 w-5 shrink-0 text-base-content/70" />
        </x-slot:icon>
    </x-pet.v2.heading>

    @unless ($hasCasePost)
        <p class="rounded-xl border border-warning/40 bg-warning/10 p-3 text-sm leading-snug text-base-content">
            Este MMN no tiene una publicación asociada, así que todavía no se le puede armar un plan de difusión.
        </p>
    @else
        @if ($hasPlan())
            <div class="flex flex-wrap items-center gap-2 text-sm text-base-content/70">
                <span class="dui-badge dui-badge-sm">
                    {{ trans_choice(':count grupo|:count grupos', $plan->targets_count) }}
                </span>
                <span class="dui-badge dui-badge-sm {{ $plan->published_targets_count > 0 ? 'dui-badge-success' : 'dui-badge-ghost' }}">
                    {{ trans_choice(':count publicado|:count publicados', $plan->published_targets_count) }}
                </span>
                @if ($plan->wasNotified())
                    <span>Enviado a {{ $plan->notified_email }} el {{ $plan->notified_at->format('d/m/Y') }}.</span>
                @else
                    <span>Todavía no se le envió a la familia.</span>
                @endif
            </div>
        @else
            <p class="text-sm text-base-content/70">
                Este caso todavía no tiene plan. Al armarlo se agregan los grupos del directorio que cubren su zona
                y su especie; después podés sumar o quitar grupos a mano.
            </p>
        @endif

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.outreach.store') }}">
                @csrf
                <input type="hidden" name="mmn" value="{{ $pet->id }}">
                <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm gap-2">
                    <x-social-group.icon class="h-4 w-4 shrink-0" />
                    {{ $hasPlan() ? 'Actualizar con grupos de la zona' : 'Armar plan de difusión' }}
                </button>
            </form>

            @if ($hasPlan())
                <a href="{{ route('pet.outreach.show', $pet) }}"
                    class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                    Abrir el plan
                </a>
            @endif
        </div>
    @endunless
</section>
