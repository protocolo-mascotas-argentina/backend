@extends('layouts.landing')

@section('title', 'Explorar Mosaico')

@push('head')
<style @cspNonce>
    .mm-pin-grid {
        column-count: 1;
        column-gap: 8px;
    }
    @media (min-width: 480px)  { .mm-pin-grid { column-count: 2; } }
    @media (min-width: 768px)  { .mm-pin-grid { column-count: 3; } }
    @media (min-width: 1024px) { .mm-pin-grid { column-count: 4; } }
    @media (min-width: 1440px) { .mm-pin-grid { column-count: 5; } }
    @media (min-width: 1920px) { .mm-pin-grid { column-count: 6; } }

    .mm-pin {
        break-inside: avoid;
        page-break-inside: avoid;
        -webkit-column-break-inside: avoid;
        margin-bottom: 8px;
    }
</style>
@endpush

@section('content')

@include('landing.header')

<div
    class="bg-[#fbfbf9] min-h-screen"
    x-data="masonryFeed({
        endpoint: '{{ route('browse-pets.masonry.fetch') }}',
        initialCursor: @js($nextCursor),
    })"
>
    <div class="max-w-[1280px] mx-auto px-6 py-10">

        <header class="mb-10">
            <h1 class="font-bold text-[#000] tracking-[-1.2px] leading-[1.1] text-4xl md:text-5xl lg:text-[70px]">
                Explorá todos los casos
            </h1>
            <p class="mt-4 text-[#33332e] text-base md:text-lg">
                Mascotas perdidas, encontradas y avistadas — toda la comunidad en un solo mosaico.
            </p>
        </header>

        @if($pets->isEmpty())
            <div class="bg-white rounded-[16px] p-16 text-center">
                <h2 class="text-[#000] font-semibold text-xl">Sin publicaciones activas</h2>
                <p class="mt-2 text-[#62625b]">Volvé en un rato — la comunidad publica constantemente.</p>
            </div>
        @else
            <div id="mm-grid" class="mm-pin-grid">
                @foreach($pets as $pet)
                    @include('browse.partials._masonry-pin', ['pet' => $pet])
                @endforeach
            </div>

            {{-- Sentinel + status --}}
            <div class="py-10 text-center">
                <div x-show="loading" x-cloak class="inline-flex items-center gap-2 text-[#62625b] text-sm">
                    <svg class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    Cargando más…
                </div>
                <div x-show="error" x-cloak class="text-[#9e0a0a] text-sm">
                    No pudimos cargar más resultados.
                    <button type="button" @click="loadMore()" class="underline font-semibold">Reintentar</button>
                </div>
                <div x-show="done && !loading" x-cloak class="text-[#91918c] text-sm">
                    Llegaste al final.
                </div>
                <div x-ref="sentinel" class="h-1"></div>
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script @cspNonce>
    document.addEventListener('alpine:init', () => {
        Alpine.data('masonryFeed', ({ endpoint, initialCursor }) => ({
            endpoint,
            cursor: initialCursor ?? null,
            loading: false,
            error: false,
            done: initialCursor === null,
            observer: null,

            init() {
                if (this.done) return;

                this.observer = new IntersectionObserver((entries) => {
                    if (entries[0].isIntersecting) {
                        this.loadMore();
                    }
                }, { rootMargin: '600px 0px' });

                this.observer.observe(this.$refs.sentinel);
            },

            async loadMore() {
                if (this.loading || this.done) return;
                this.loading = true;
                this.error = false;

                try {
                    const url = `${this.endpoint}?cursor=${encodeURIComponent(this.cursor ?? '')}`;
                    const resp = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!resp.ok) throw new Error('HTTP ' + resp.status);
                    const data = await resp.json();

                    if (data.html) {
                        document.getElementById('mm-grid').insertAdjacentHTML('beforeend', data.html);
                    }
                    this.cursor = data.cursor;
                    this.done = !!data.done;

                    if (this.done && this.observer) {
                        this.observer.disconnect();
                    }
                } catch (e) {
                    this.error = true;
                } finally {
                    this.loading = false;
                }
            },
        }));
    });
</script>
@endpush

@endsection
