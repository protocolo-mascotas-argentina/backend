@if(($pet->lostPet ?? $pet->foundPet)?->activeGatherings->isNotEmpty())
    <section id="encuentros" data-nav="Encuentros" class="post-card">
        @include('pets._gatherings', ['casePost' => $pet->lostPet ?? $pet->foundPet])
    </section>
@endif
