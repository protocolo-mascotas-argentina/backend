{{-- Active filter chips --}}
@if(count($activeFilters) > 1)
    <div class="flex flex-wrap items-center gap-2 mb-4">
        @foreach($activeFilters as $key => $label)
            @php
                $isColor = in_array($key, ['coat_color_1', 'coat_color_2', 'coat_color_3']);
                $colorHex = match($key) {
                    'coat_color_1' => $coatColor1 ?? null,
                    'coat_color_2' => $coatColor2 ?? null,
                    'coat_color_3' => $coatColor3 ?? null,
                    default => null,
                };
            @endphp
            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-medium bg-indigo-100 dark:bg-indigo-900/40 text-indigo-800 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-700">
                @if($isColor && $colorHex)
                    <span class="w-3 h-3 rounded-full border border-indigo-300" style="background-color: {{ $colorHex }}"></span>
                @endif
                {{ $label }}
            </span>
        @endforeach
        <a
            href="{{ route('browse-pets.index') }}"
            class="text-xs text-gray-400 dark:text-gray-500 hover:text-red-500 dark:hover:text-red-400 underline transition"
        >
            Limpiar filtros
        </a>
    </div>
@endif

{{-- Results header --}}
<div class="flex items-center justify-between mb-4">
    <div>
        <h1 class="text-xl font-bold text-gray-800 dark:text-gray-100">
            Mascotas
            @if($condition === 'lost') Perdidas (Buscadas)
            @elseif($condition === 'found') Encontradas (En Tránsito)
            @else Avistadas
            @endif
        </h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ number_format($pets->total()) }} resultado{{ $pets->total() !== 1 ? 's' : '' }}
            @if($state) en {{ $state }}@endif
        </p>
    </div>

    {{-- Search link --}}
    <a
        href="{{ route('search-pets.index', ['condition' => $condition, 'species' => $species ?? '']) }}"
        class="hidden sm:inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-indigo-600 dark:text-indigo-400 border border-indigo-300 dark:border-indigo-600 rounded-lg hover:bg-indigo-50 dark:hover:bg-indigo-900/30 transition"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        Búsqueda avanzada
    </a>
</div>

@if($pets->isEmpty())
    {{-- Empty state --}}
    <div class="text-center py-20">
        <svg class="w-20 h-20 text-gray-300 dark:text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-300 mb-2">Sin resultados</h3>
        <p class="text-gray-500 dark:text-gray-400 mb-6">Probá modificando los filtros para ver más publicaciones.</p>
        <a
            href="{{ route('browse-pets.index') }}"
            class="inline-block px-5 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm font-medium"
        >
            Ver todas las publicaciones
        </a>
    </div>
@else
    {{-- Pet grid --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6">
        @foreach($pets as $pet)
            @include('browse.partials._pet-card', ['pet' => $pet])
        @endforeach
    </div>

    {{-- Pagination --}}
    <div class="mt-8">
        {{ $pets->links() }}
    </div>
@endif
