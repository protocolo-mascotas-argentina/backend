@if($sightings->isNotEmpty())
    <section
        id="avistajes-posibles"
        data-nav="Avistajes"
        class="post-card dui-card border border-base-300 bg-base-100 p-4"
        x-data="matchDeck({
            isAuth: {{ $isAuth ? 'true' : 'false' }},
            csrf: '{{ csrf_token() }}',
            voted: {{ Illuminate\Support\Js::from($votedInit) }},
        })"
    >
        <x-pet.v2.heading
            title="Avistajes posibles"
            :subtitle="$subtitle">
            <x-slot:icon>
                <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-error opacity-75"></span>
                    <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-error"></span>
                </span>
            </x-slot:icon>
            <x-slot:trailing>
                <span class="dui-badge dui-badge-sm dui-badge-ghost font-semibold">{{ $total }}</span>
            </x-slot:trailing>
        </x-pet.v2.heading>

        <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2 md:gap-4">
            @foreach($sightings as $sighting)
                <x-pet.v2.sighting-card :sighting="$sighting" />
            @endforeach
        </div>
    </section>

    @include('components.pet.v2._match-deck-script')
@endif
