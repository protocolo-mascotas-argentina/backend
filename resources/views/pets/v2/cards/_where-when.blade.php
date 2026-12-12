<section id="donde-cuando" data-nav="Dónde y cuándo" class="post-card dui-card overflow-hidden border border-base-300 bg-base-100">
    <div class="p-4">
        <x-pet.v2.heading title="Dónde y cuándo" />

        <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm">
            @if($postModel->lost_at ?? null)
                <div>
                    <span class="block text-[11px] uppercase tracking-wide text-base-content/50">Se perdió</span>
                    <span class="font-semibold text-base-content">{{ $postModel->lost_at->translatedFormat('d \d\e F Y') }}</span>
                    <span class="text-base-content/60">· {{ $postModel->lost_at->diffForHumans() }}</span>
                </div>
            @elseif($postModel->found_at ?? null)
                <div>
                    <span class="block text-[11px] uppercase tracking-wide text-base-content/50">Se encontró</span>
                    <span class="font-semibold text-base-content">{{ $postModel->found_at->translatedFormat('d \d\e F Y') }}</span>
                    <span class="text-base-content/60">· {{ $postModel->found_at->diffForHumans() }}</span>
                </div>
            @elseif($postModel->seen_at ?? null)
                <div>
                    <span class="block text-[11px] uppercase tracking-wide text-base-content/50">Se vio</span>
                    <span class="font-semibold text-base-content">{{ $postModel->seen_at->translatedFormat('d \d\e F Y') }}</span>
                    <span class="text-base-content/60">· {{ $postModel->seen_at->diffForHumans() }}</span>
                </div>
            @endif
            @if($postModel->location?->friendly_area)
                <div>
                    <span class="block text-[11px] uppercase tracking-wide text-base-content/50">Zona</span>
                    <span class="font-semibold text-base-content">{{ $postModel->location->friendly_area }}</span>
                </div>
            @endif
        </div>
    </div>

    @if($postModel->location?->hasCoordinates())
        <x-google-map :coordinates="$postModel->location->getCoordinatesArray()" />
    @endif
</section>
