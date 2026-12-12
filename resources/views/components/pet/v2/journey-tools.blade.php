@props(['pet'])

{{--
    The team's view of this case's journey from the case page itself: whether it
    has one, how far it got, and the controls to repair it.
--}}
<section id="recorrido-equipo" data-nav="Recorrido" class="post-card dui-card gap-4 border border-base-300 bg-base-100 p-4">
    <x-pet.v2.heading
        title="Recorrido del caso"
        subtitle="Los pasos que la familia va dando. Solo lo ve el equipo.">
        <x-slot:icon>
            <svg class="h-5 w-5 text-success" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
        </x-slot:icon>
    </x-pet.v2.heading>

    @if($pet->journeyProgress)
        <div class="flex flex-wrap items-center gap-3 text-sm">
            <span class="dui-badge dui-badge-outline">{{ $pet->journeyProgress->persona->label() }}</span>
            <span class="text-base-content/70">
                {{ $pet->journeyProgress->doneCount() }} de {{ $pet->journeyProgress->relevantCount() }} pasos
                ({{ $pet->journeyProgress->completionPercent() }}%)
            </span>
            <a href="{{ route('admin.journeys.show', $pet->journeyProgress) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Ver en el panel</a>
        </div>
    @else
        <p class="text-sm text-base-content/70">Este caso todavía no tiene recorrido armado.</p>
    @endif

    <x-journey.maintenance :pet="$pet" :progress="$pet->journeyProgress" />
</section>
