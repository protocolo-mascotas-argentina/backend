@extends('layouts.landing')

@section('title', 'Buscar Mascota')

@push('head')
<style @cspNonce type="text/css">
#foundPetsGrid a:visited {
    color: #cacaca;
    background-color: #f4e1f7;
}

#foundPetsGrid a:visited div {
    border: 2px solid #9b59b6;
}
</style>
@endpush

@section('content')

@include('landing.header')
    <!-- Hero Section -->
    <header class="bg-green-600 text-white py-12">
        <div class="container mx-auto text-center">
            <h2 class="text-sm uppercase mb-4">Banco de Casos</h2>
            <h1 class="text-4xl font-bold mb-4">Mascotas Encontradas y Retenidas</h1>
            <p class="text-xl">
                Se busca a sus familias. Listado Completo. Ordenado por cronología.
            </p>
        </div>
    </header>

    <!-- Content Section -->
    <main class="container mx-auto py-8 px-4">

        @csrf

        <div class="mb-6 flex justify-end">
            @include('home.partials._wall-filters')
        </div>

        <!-- Loader -->
        <div id="loader" class="text-center">
            <p class="text-gray-600 dark:text-gray-400">Cargando...</p>
        </div>

        <!-- Found Pets Grid -->
        <div id="foundPetsGrid" class="hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6">
            <!-- Cards will be dynamically loaded here -->
        </div>

        <!-- Error Message -->
        <div id="errorMessage" class="hidden text-center text-red-500 dark:text-red-400">
            No pudimos cargar la lista.
        </div>
    </main>
@endsection

@push('scripts')
<script @cspNonce>
document.addEventListener("DOMContentLoaded", () => {
    const loader = document.getElementById("loader");
    const grid = document.getElementById("foundPetsGrid");
    const errorMessage = document.getElementById("errorMessage");

    let currentPage = 1;
    let isLoading = false;
    let hasMorePets = true;
    let generation = 0; // bumped on every filter change, so late answers are dropped

    // Fetch Pets Data
    async function fetchPets() {
        if (isLoading || !hasMorePets) return;

        console.log("Feching Page " + currentPage);

        loader.classList.remove("hidden");
        errorMessage.classList.add("hidden");
        isLoading = true;
        const requestGeneration = generation;

        try {
            const response = await fetch("{{ route('api.listing.found.fetch') }}", {
                method: "POST",
                headers: {
                    "Accept": "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector("meta[name='csrf-token']").content,
                },
                body: JSON.stringify({
                    page: currentPage,
                }),
            });

            if (!response.ok) throw new Error("Failed to fetch");

            const data = await response.json();

            if (requestGeneration !== generation) return;

            if (data.success && data.pets.length > 0) {
                renderPets(data.pets);
                currentPage++;
                if (data.pets.length < data.page_size) {
                    hasMorePets = false; // No more pets to load
                }
                grid.classList.remove("hidden");
            } else {
                if (currentPage === 1) {
                    grid.innerHTML = emptyStateHtml();
                    grid.classList.remove("hidden");
                }
                hasMorePets = false;
            }
        } catch (error) {
            console.error(error);
            if (requestGeneration === generation && currentPage === 1) {
                errorMessage.classList.remove("hidden");
            }
        } finally {
            if (requestGeneration === generation) {
                loader.classList.add("hidden");
                isLoading = false;
            }
        }
    }

    // Render Pets
    function renderPets(pets) {
        const petCards = pets.map(pet => {
            const heartbeatsHtml = (pet.heartbeats && pet.heartbeats > 0) ? `
                <div class="absolute top-3 right-3 bg-white/90 dark:bg-gray-800/90 px-2 py-1 rounded-full text-xs font-semibold flex items-center gap-1">
                    <span class="text-red-500">❤️</span>
                    <span class="dark:text-white">${pet.heartbeats}</span>
                </div>
            ` : '';

            const careFlagStyles = {
                adoption: "bg-sky-600 text-white",
                transit: "bg-orange-500 text-white",
            };

            const careFlagsHtml = (pet.care_flags || []).map(flag => `
                <span class="${careFlagStyles[flag.flag] || 'bg-gray-700 text-white'} px-2 py-1 rounded-full text-[10px] font-bold tracking-wide">${flag.label}</span>
            `).join("");

            return `
                <a href="${pet.link}" target="_pet-${pet.id}" class="block group relative">
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-md hover:shadow-xl transition-all duration-300 overflow-hidden border-2 border-transparent hover:border-green-500">
                        <div class="relative overflow-hidden aspect-square">
                            <img src="${pet.thumbnail}" alt="${pet.name}" loading="lazy" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300">
                            <div class="absolute top-3 left-3 bg-green-600 text-white px-3 py-1 rounded-full text-xs font-bold">
                                🟢 ENCONTRADO
                            </div>
                            ${heartbeatsHtml}
                            ${careFlagsHtml ? `<div class="absolute bottom-3 left-3 right-3 flex flex-wrap gap-1">${careFlagsHtml}</div>` : ''}
                        </div>
                        <div class="p-4 space-y-2">
                            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100 line-clamp-1 group-hover:text-green-600">Caso MMN ${pet.id}: ${pet.name}</h2>
                            <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2">${pet.story}</p>
                            <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                <span class="bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded">${pet.details}</span>
                                ${pet.area ? `<span class="bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded flex items-center gap-1">📍 ${pet.area.substring(0, 20)}${pet.area.length > 20 ? '...' : ''}</span>` : ''}
                                ${pet.runtime !== undefined ? `<span class="bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded">⏱️ Hace ${pet.runtime} días</span>` : ''}
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1">${pet.collarDescription}</p>
                        </div>
                    </div>
                </a>
            `;
        }).join("");

        grid.insertAdjacentHTML("beforeend", petCards);
    }

    // Empty list: say why when a filter is on, and offer to widen it
    function emptyStateHtml() {
        const filters = document.querySelector("[data-wall-filters]");
        const state = filters ? Alpine.$data(filters) : null;
        const filtered = state && (state.nearby || state.species !== "");
        const message = !filtered
            ? "No encontramos más resultados por ahora!"
            : (state.nearby ? "No hay avisos activos cerca tuyo." : "No hay avisos activos de esta especie.");

        return `
            <div class="col-span-full text-center text-gray-600 dark:text-gray-400">
                <p>${message}</p>
                ${filtered ? `<button type="button" data-widen-filters class="mt-2 text-sm font-semibold text-primary underline-offset-2 hover:underline">Ver todos</button>` : ""}
            </div>
        `;
    }

    grid.addEventListener("click", (event) => {
        if (!event.target.closest("[data-widen-filters]")) return;

        grid.closest("main").dispatchEvent(new CustomEvent("wall-filters-widen"));
    });

    // Filters changed (species or zone): start over from the first page
    document.addEventListener("wall-filters-changed", () => {
        generation++;
        currentPage = 1;
        hasMorePets = true;
        isLoading = false;
        grid.innerHTML = "";
        fetchPets();
    });

    // Infinite Scroll
    let debounceTimer; // Timer for debounce

    window.addEventListener("scroll", () => {
        clearTimeout(debounceTimer); // Clear any previously set timer
        debounceTimer = setTimeout(() => {
            if (
                window.scrollY + window.innerHeight >= grid.offsetTop + grid.offsetHeight && // Bottom of the grid
                !isLoading
            ) {
                fetchPets();
            }
        }, 500);
    });


    // Initial Fetch
    fetchPets();
});
</script>
@endpush

