<section id="vale-la-pena" data-nav="Para revisar" class="post-card dui-card gap-3 border border-base-300 bg-base-100 p-4">
    <x-pet.v2.heading
        title="Vale la pena revisar"
        subtitle="Publicaciones en redes que alguien cree que pueden ser sobre este caso. Solo las ven la familia y el equipo." />

    <p class="text-xs text-base-content/60">
        Las encontraron personas que usan la extensión de Misión Mascota. Pueden no ser tu caso: miralas con calma y no compartas tus datos con desconocidos.
    </p>

    @if($open->isEmpty())
        <p class="text-sm text-base-content/70">No quedan publicaciones para revisar.</p>
    @endif

    <ul class="flex flex-col gap-2">
        @foreach($open as $lead)
            @include('components.social-leads._lead', ['lead' => $lead])
        @endforeach
    </ul>

    @if($dismissed->isNotEmpty())
        <details class="text-sm">
            <summary class="cursor-pointer text-base-content/60">
                {{ trans_choice('{1} 1 que marcaste como que no es|[2,*] :count que marcaste como que no son', $dismissed->count(), ['count' => $dismissed->count()]) }}
            </summary>
            <ul class="mt-2 flex flex-col gap-2 opacity-70">
                @foreach($dismissed as $lead)
                    @include('components.social-leads._lead', ['lead' => $lead])
                @endforeach
            </ul>
        </details>
    @endif
</section>
