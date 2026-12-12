@if(($quickSightseeings ?? collect())->isNotEmpty())
    <section id="avistajes" data-nav="Mapa" class="post-card dui-card overflow-hidden border border-base-300 bg-base-100">
        <x-quick-sightseeings-map :sightings="$quickSightseeings" />
    </section>
@endif
