@if($pet->seenPet)
    <section id="coincidencias" data-nav="Coincidencias" class="post-card dui-card overflow-hidden border border-base-300 bg-base-100">
        @include('pets._sightseeings', ['petSightseeings' => $seenMatches])
    </section>
@endif
