@extends('layouts.admin')

@section('title', 'Gestión de Mascotas')

@section('content')
    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Gestión de Mascotas</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-300">
                Administra todas las mascotas registradas en el sistema.
            </p>
        </div>

        {{-- Stats --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0 bg-indigo-500 rounded-md p-3">
                        <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-5">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Mascotas</p>
                        <p class="text-2xl font-semibold text-gray-900 dark:text-white">{{ $totalPets }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0 bg-blue-500 rounded-md p-3">
                        <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                        </svg>
                    </div>
                    <div class="ml-5">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Asignadas a Agrupaciones</p>
                        <p class="text-2xl font-semibold text-gray-900 dark:text-white">{{ $assignedPetsCount }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0 bg-green-500 rounded-md p-3">
                        <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div class="ml-5">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">En esta página</p>
                        <p class="text-2xl font-semibold text-gray-900 dark:text-white">{{ $petsCount }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filters --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('admin.pets.index') }}" id="filters-form">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                    {{-- Local Filter --}}
                    <div class="flex items-center">
                        <label class="flex items-center cursor-pointer">
                            <input
                                type="checkbox"
                                name="local"
                                value="1"
                                {{ request('local') ? 'checked' : '' }}
                                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600"
                                data-autosubmit
                            >
                            <span class="ml-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                                Solo mi zona
                            </span>
                        </label>
                    </div>

                    {{-- Assigned Filter --}}
                    <div class="flex items-center">
                        <label class="flex items-center cursor-pointer">
                            <input
                                type="checkbox"
                                name="assigned"
                                value="1"
                                {{ request('assigned') ? 'checked' : '' }}
                                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600"
                                data-autosubmit
                            >
                            <span class="ml-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                                Solo asignadas
                            </span>
                        </label>
                    </div>

                    {{-- Expired Filter --}}
                    <div class="flex items-center">
                        <label class="flex items-center cursor-pointer">
                            <input
                                type="checkbox"
                                name="expired"
                                value="1"
                                {{ request('expired') ? 'checked' : '' }}
                                class="rounded border-gray-300 text-red-600 shadow-sm focus:border-red-500 focus:ring-red-500 dark:bg-gray-700 dark:border-gray-600"
                                data-autosubmit
                            >
                            <span class="ml-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                                Expiradas
                            </span>
                        </label>
                    </div>

                    {{-- Expires Soon Filter --}}
                    <div class="flex items-center">
                        <label class="flex items-center cursor-pointer">
                            <input
                                type="checkbox"
                                name="expires_soon"
                                value="1"
                                {{ request('expires_soon') ? 'checked' : '' }}
                                class="rounded border-gray-300 text-orange-600 shadow-sm focus:border-orange-500 focus:ring-orange-500 dark:bg-gray-700 dark:border-gray-600"
                                data-autosubmit
                            >
                            <span class="ml-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                                Expiran pronto (3 días)
                            </span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    {{-- Status Filter --}}
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Estado
                        </label>
                        <select
                            name="status"
                            id="status"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                            data-autosubmit
                        >
                            <option value="">Todos los estados</option>
                            <option value="A" {{ request('status') === 'A' ? 'selected' : '' }}>Activo</option>
                            <option value="E" {{ request('status') === 'E' ? 'selected' : '' }}>Expirado</option>
                            <option value="R" {{ request('status') === 'R' ? 'selected' : '' }}>Reunido</option>
                            <option value="T" {{ request('status') === 'T' ? 'selected' : '' }}>Adoptado</option>
                            <option value="D" {{ request('status') === 'D' ? 'selected' : '' }}>Fallecido</option>
                            <option value="I" {{ request('status') === 'I' ? 'selected' : '' }}>Desistido</option>
                            <option value="U" {{ request('status') === 'U' ? 'selected' : '' }}>No contactable</option>
                        </select>
                    </div>

                    {{-- Clear Filters --}}
                    <div class="flex items-end">
                        @if(request()->hasAny(['local', 'assigned', 'expired', 'expires_soon', 'status']))
                        <a
                            href="{{ route('admin.pets.index') }}"
                            class="dui-btn dui-btn-neutral dui-btn-xs"
                        >
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                            Limpiar filtros
                        </a>
                        @endif
                    </div>

                    {{-- Export Button --}}
                    <div class="flex items-end justify-end">
                        <a
                            href="{{ route('admin.pets.index', array_merge(request()->query(), ['export' => 1])) }}"
                            class="dui-btn dui-btn-success dui-btn-xs"
                        >
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            Exportar Excel
                        </a>
                    </div>
                </div>
            </form>
        </div>

        {{-- Pets Table --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700 sticky top-0">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Mascota
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Tipo
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Raza / Porte
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Edad / Sexo
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Colores
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Zona
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Estado
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Fecha
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Acciones
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse($pets as $pet)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            {{-- Mascota --}}
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-12 w-12">
                                        @php
                                            $thumbnailUrl = $pet->getPostModel()?->getThumbnailURL();
                                        @endphp
                                        @if($thumbnailUrl)
                                            <img src="{{ $thumbnailUrl }}" alt="{{ $pet->name }}" class="h-12 w-12 rounded-full object-cover border-2 border-gray-200 dark:border-gray-700">
                                        @else
                                            <div class="h-12 w-12 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center">
                                                <span class="text-xl">{{ $pet->getPetEmoji() }}</span>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white">
                                            {{ $pet->name ?? 'S/N' }}
                                        </div>
                                        <div class="text-sm text-gray-500 dark:text-gray-400">
                                            @if($pet->species)
                                                <x-species-label :species="$pet->species" size="4" />
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Tipo --}}
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($pet->lostPet)
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                        Perdido
                                    </span>
                                @endif
                                @if($pet->foundPet)
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                        Encontrado
                                    </span>
                                @endif
                                @if($pet->seenPet)
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                        Avistado
                                    </span>
                                @endif
                            </td>

                            {{-- Raza / Porte --}}
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900 dark:text-white">
                                    {{ $pet->breed ?? 'S/D' }}
                                </div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                    Porte: {{ $pet->size ?? 'S/D' }}
                                </div>
                            </td>

                            {{-- Edad / Sexo --}}
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900 dark:text-white">
                                    {{ $pet->age() ? $pet->age() . ' años' : 'S/D' }}
                                </div>
                                <div class="text-sm">
                                    @if($pet->gender === \App\Utils\Enums\Gender::MALE->value)
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                            ♂ Macho
                                        </span>
                                    @elseif($pet->gender === \App\Utils\Enums\Gender::FEMALE->value)
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-pink-100 text-pink-800 dark:bg-pink-900 dark:text-pink-200">
                                            ♀ Hembra
                                        </span>
                                    @else
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">
                                            Indeterminado
                                        </span>
                                    @endif
                                </div>
                            </td>

                            {{-- Colores --}}
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <div class="flex gap-1" title="Pelaje: {{ $pet->colors }}">
                                        @if($pet->coat_color_1)
                                        <div class="w-6 h-6 border border-gray-300 dark:border-gray-600 rounded-full shadow-sm" style="background-color: {{ $pet->coat_color_1 }}"></div>
                                        @endif
                                        @if($pet->coat_color_2)
                                        <div class="w-6 h-6 border border-gray-300 dark:border-gray-600 rounded-full shadow-sm" style="background-color: {{ $pet->coat_color_2 }}"></div>
                                        @endif
                                        @if($pet->coat_color_3)
                                        <div class="w-6 h-6 border border-gray-300 dark:border-gray-600 rounded-full shadow-sm" style="background-color: {{ $pet->coat_color_3 }}"></div>
                                        @endif
                                    </div>
                                    @if($pet->eyes_color)
                                    <div class="flex gap-1" title="Ojos">
                                        <div class="w-4 h-4 border border-gray-300 dark:border-gray-600 rounded-full shadow-sm" style="background-color: {{ $pet->eyes_color }}"></div>
                                    </div>
                                    @endif
                                </div>
                            </td>

                            {{-- Zona --}}
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900 dark:text-white max-w-xs truncate" title="{{ $pet?->lostPet?->location?->friendly_area ?? $pet?->foundPet?->location?->friendly_area }}">
                                    {{ $pet?->lostPet?->location?->friendly_area ?? $pet?->foundPet?->location?->friendly_area ?? 'S/D' }}
                                </div>
                            </td>

                            {{-- Estado --}}
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">
                                    {{ $pet?->lostPet?->status ?? $pet?->foundPet?->status ?? 'S/D' }}
                                </span>
                            </td>

                            {{-- Fecha --}}
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $pet->created_at->format('d/m/Y') }}
                            </td>

                            {{-- Acciones --}}
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('pet.profile', $pet) }}" target="_blank" class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400 dark:hover:text-indigo-300" title="Ver perfil">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                    @can('edit pet')
                                    <a href="{{ route('admin.pets.edit', $pet) }}" class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300" title="Editar">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </a>
                                    @endcan
                                    @can('manage posts')
                                    <a href="{{ route('admin.pets.destroy-confirm', $pet) }}" class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300" title="Eliminar">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                <div class="flex flex-col items-center justify-center">
                                    <svg class="w-12 h-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                    </svg>
                                    <p class="text-lg font-medium">No hay mascotas para mostrar</p>
                                    <p class="text-sm mt-1">Prueba ajustando los filtros</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if ($pets->hasPages())
                <div class="bg-white dark:bg-gray-800 px-4 py-3 border-t border-gray-200 dark:border-gray-700">
                    {{ $pets->appends(request()->query())->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
