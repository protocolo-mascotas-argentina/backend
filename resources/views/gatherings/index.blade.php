@extends('layouts.admin')

@section('title', 'Agrupaciones de Rescate Animal')

@section('content')
    <div class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-4">Agrupaciones de Rescate Animal</h1>
            <p class="text-lg text-gray-600 dark:text-gray-300 max-w-3xl mx-auto">
                Conocé grupos locales que trabajan juntos para reunir mascotas perdidas con sus familias en toda Argentina.
            </p>
        </div>

        {{-- Filters --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-8">
            <form method="GET" action="{{ route('gatherings.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                {{-- Search --}}
                <div>
                    <label for="search" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Buscar por nombre
                    </label>
                    <input
                        type="text"
                        name="search"
                        id="search"
                        value="{{ request('search') }}"
                        placeholder="Nombre de la agrupación"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                    >
                </div>

                {{-- Zone Filter --}}
                <div>
                    <label for="zone" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Zona
                    </label>
                    <select
                        name="zone"
                        id="zone"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                    >
                        <option value="">Todas las zonas</option>
                        @foreach ($zones as $zoneOption)
                            <option value="{{ $zoneOption }}" {{ request('zone') == $zoneOption ? 'selected' : '' }}>
                                {{ $zoneOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Verified Filter --}}
                <div>
                    <label for="verified" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Verificadas
                    </label>
                    <select
                        name="verified"
                        id="verified"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                    >
                        <option value="">Todas</option>
                        <option value="1" {{ request('verified') == '1' ? 'selected' : '' }}>Solo verificadas</option>
                    </select>
                </div>

                {{-- Submit Button --}}
                <div class="flex items-end">
                    <button
                        type="submit"
                        class="w-full bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:bg-indigo-500 dark:hover:bg-indigo-600"
                    >
                        Filtrar
                    </button>
                </div>
            </form>
        </div>

        {{-- Create CTA for authenticated users --}}
        @auth
            <div class="mb-8 text-center">
                <a
                    href="{{ route('gatherings.create') }}"
                    class="inline-flex items-center px-6 py-3 bg-purple-600 text-white font-semibold rounded-lg hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 transition dark:bg-purple-500 dark:hover:bg-purple-600"
                >
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Crear Agrupación
                </a>
            </div>
        @endauth

        {{-- Gatherings Grid --}}
        @if ($gatherings->isEmpty())
            <div class="text-center py-12">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                <h3 class="mt-2 text-lg font-medium text-gray-900 dark:text-white">No hay agrupaciones</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    @auth
                        ¡Sé el primero en crear una agrupación!
                    @else
                        Regístrate para crear la primera agrupación.
                    @endauth
                </p>
                @auth
                    <div class="mt-6">
                        <a
                            href="{{ route('gatherings.create') }}"
                            class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white font-medium rounded-md hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600"
                        >
                            Crear Agrupación
                        </a>
                    </div>
                @endauth
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                @foreach ($gatherings as $gathering)
                    <a
                        href="{{ route('gatherings.show', $gathering) }}"
                        class="block bg-white dark:bg-gray-800 rounded-xl shadow-md hover:shadow-xl transition-shadow overflow-hidden group"
                    >
                        {{-- Avatar --}}
                        <div class="aspect-square bg-gradient-to-br from-purple-100 to-indigo-100 dark:from-purple-900 dark:to-indigo-900 flex items-center justify-center overflow-hidden">
                            @if ($gathering->hasMedia('avatar'))
                                <img
                                    src="{{ $gathering->getFirstMediaUrl('avatar', 'thumb') }}"
                                    alt="{{ $gathering->name }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                >
                            @else
                                <svg class="w-24 h-24 text-purple-400 dark:text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                            @endif
                        </div>

                        {{-- Content --}}
                        <div class="p-4">
                            <div class="flex items-start justify-between mb-2">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white line-clamp-2 flex-1">
                                    {{ $gathering->name }}
                                </h3>
                                @if ($gathering->is_verified)
                                    <svg class="w-5 h-5 text-blue-500 flex-shrink-0 ml-2" fill="currentColor" viewBox="0 0 20 20" title="Verificada">
                                        <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                    </svg>
                                @endif
                            </div>

                            @include('gatherings._instagram-mark', ['gathering' => $gathering])

                            @if ($gathering->zone)
                                <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">
                                    📍 {{ $gathering->zone }}
                                </p>
                            @endif

                            @if ($gathering->description)
                                <p class="text-sm text-gray-600 dark:text-gray-300 line-clamp-2 mb-3">
                                    {{ $gathering->description }}
                                </p>
                            @endif

                            <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                                <span>{{ $gathering->users->count() }} miembros</span>
                                <span>{{ $gathering->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            {{-- Pagination --}}
            <div class="mt-8">
                {{ $gatherings->links() }}
            </div>
        @endif
    </div>
@endsection
