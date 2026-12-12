@if($matches->isNotEmpty())
    <section
        id="coincidencias"
        data-nav="Coincidencias"
        class="post-card dui-card border border-base-300 bg-base-100 p-4"
        x-data="matchDeck({
            isAuth: {{ $isAuth ? 'true' : 'false' }},
            csrf: '{{ csrf_token() }}',
            voted: {{ Illuminate\Support\Js::from($votedInit) }},
        })"
    >
        <x-pet.v2.heading
            title="Posibles coincidencias"
            :subtitle="$subtitle">
            <x-slot:icon>
                <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-success opacity-75"></span>
                    <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-success"></span>
                </span>
            </x-slot:icon>
            <x-slot:trailing>
                <span class="dui-badge dui-badge-sm dui-badge-ghost font-semibold">{{ $matches->count() }}</span>
            </x-slot:trailing>
        </x-pet.v2.heading>

        {{-- Stacked on narrow screens: never a sideways scroll. --}}
        <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2 md:gap-4">
            @foreach($matches as $comparison)
                <x-pet.v2.match-card :comparison="$comparison" />
            @endforeach
        </div>

        <div class="mt-3 flex justify-end">
            <a href="{{ route('pet.comparisons.index', $pet) }}"
               class="dui-link dui-link-secondary shrink-0 text-xs font-semibold no-underline hover:underline">
                Ver todas las coincidencias →
            </a>
        </div>
    </section>

    @include('components.pet.v2._match-deck-script')
@endif
