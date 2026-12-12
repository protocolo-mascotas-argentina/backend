@if($sightings->isNotEmpty())
    <section class="mx-auto max-w-[975px] pb-5" aria-labelledby="mm-recent-title" data-recent-sightings>
        <div class="flex items-baseline gap-2 px-4 pb-2 sm:px-0">
            <h3 id="mm-recent-title" class="text-sm font-semibold">Vistos en los últimos 3 días</h3>
            <span class="text-xs text-base-content/60">{{ $sightings->count() }}</span>
        </div>
        <div class="flex snap-x gap-[2px] overflow-x-auto px-4 [scrollbar-width:none] sm:gap-1 sm:px-0">
            @foreach($sightings as $post)
                <div class="w-28 shrink-0 snap-start sm:w-40">
                    <x-pet-wall-tile :post="$post" />
                </div>
            @endforeach
        </div>
    </section>
@endif
