@extends('layouts.admin')

@section('title', 'Casos Disponibles - ' . $gathering->name)

@section('content')
    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        {{-- Header --}}
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Casos Disponibles para Ayudar</h1>
                    <p class="text-gray-600 dark:text-gray-400 mt-2">
                        @if($isFoundList)
                            Mascotas encontradas que {{ $gathering->name }} puede ayudar a volver con su familia
                        @else
                            Mascotas perdidas que {{ $gathering->name }} puede ayudar a encontrar
                        @endif
                    </p>
                </div>
                <a href="{{ route('gatherings.show', $gathering) }}" class="text-purple-600 hover:text-purple-700 dark:text-purple-400 dark:hover:text-purple-300 font-medium">
                    ← Volver a {{ $gathering->name }}
                </a>
            </div>

            <nav class="mt-6 flex gap-2" aria-label="Tipo de caso">
                <a href="{{ route('gatherings.available-lost-pets', $gathering) }}" @class(['px-4 py-2 rounded-lg text-sm font-medium transition', 'bg-red-600 text-white' => ! $isFoundList, 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600' => $isFoundList]) @if(! $isFoundList) aria-current="page" @endif>
                    Perdidas
                </a>
                <a href="{{ route('gatherings.available-found-pets', $gathering) }}" @class(['px-4 py-2 rounded-lg text-sm font-medium transition', 'bg-green-600 text-white' => $isFoundList, 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600' => ! $isFoundList]) @if($isFoundList) aria-current="page" @endif>
                    Encontradas
                </a>
            </nav>
        </div>

        @if($posts->isEmpty())
            {{-- Empty State --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-12 text-center">
                <svg class="h-24 w-24 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">No hay casos disponibles</h3>
                <p class="text-gray-600 dark:text-gray-400">
                    @if($isFoundList)
                        Tu agrupación ya está ayudando con todas las mascotas encontradas activas.
                    @else
                        Todas las mascotas perdidas actualmente ya están siendo asistidas por tu agrupación o por otras.
                    @endif
                </p>
            </div>
        @else
            {{-- Lost Pets Grid --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($posts as $post)
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition">
                        {{-- Pet Image --}}
                        <div class="relative h-48 bg-gray-200 dark:bg-gray-700">
                            @if($post->getThumbnailURL())
                                <img src="{{ $post->getThumbnailURL() }}" alt="{{ $post->pet_name }}" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center">
                                    <svg class="h-20 w-20 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            @endif
                            <div class="absolute top-2 right-2">
                                @if($isFoundList)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                        Encontrado
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                        Perdido
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Pet Info --}}
                        <div class="p-4">
                            <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">{{ $post->pet_name ?: 'Sin nombre' }}</h3>

                            <div class="space-y-2 text-sm text-gray-600 dark:text-gray-400 mb-4">
                                <div class="flex items-center">
                                    <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    {{ $post->location->friendly_area ?? 'Ubicación no disponible' }}
                                </div>

                                <div class="flex items-center">
                                    <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                    @if($isFoundList)
                                        Encontrado: {{ $post->found_at?->format('d/m/Y') }}
                                        <span class="text-xs ml-1">({{ $post->found_at?->diffForHumans() }})</span>
                                    @else
                                        Perdido: {{ $post->lost_at->format('d/m/Y') }}
                                        <span class="text-xs ml-1">({{ $post->lost_at->diffForHumans() }})</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Actions --}}
                            <div class="flex items-center justify-between">
                                <a href="{{ route('pet.profile', $post->petable) }}" target="_blank" class="text-purple-600 hover:text-purple-700 dark:text-purple-400 dark:hover:text-purple-300 text-sm font-medium">
                                    Ver Detalles →
                                </a>

                                <form action="{{ $post->gatheringRoute('attach', $gathering->slug) }}" method="POST" class="inline" x-data @submit="confirmHelp($event, @js($post->pet_name ?: 'esta mascota'))">
                                    @csrf
                                    <input type="hidden" name="notes">
                                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition shadow-md hover:shadow-lg">
                                        <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                                        </svg>
                                        Ayudar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Pagination --}}
            <div class="mt-8">
                {{ $posts->links() }}
            </div>
        @endif
    </div>

    @push('scripts')
    <script @cspNonce>
    async function confirmHelp(event, petName) {
        event.preventDefault();
        const form = event.target;

        const result = await Swal.fire({
            title: 'Confirmar Apoyo',
            html: @if($isFoundList) `¿Tu agrupación <strong>{{ $gathering->name }}</strong> quiere ayudar a que <strong>${petName}</strong> vuelva con su familia?<br><br>` @else `¿Tu agrupación <strong>{{ $gathering->name }}</strong> quiere ayudar a encontrar a <strong>${petName}</strong>?<br><br>` @endif,
            input: 'textarea',
            inputLabel: 'Mensaje para la familia (opcional)',
            inputPlaceholder: 'Ej: Vamos a compartir este caso en nuestras redes y con nuestra red de voluntarios.',
            showCancelButton: true,
            confirmButtonText: 'Sí, ayudar con este caso',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2563eb',
        });

        if (result.isConfirmed) {
            form.querySelector('input[name="notes"]').value = result.value || '';

            // Submit the form
            form.submit();
        }

        return false;
    }
    </script>
    @endpush
@endsection
