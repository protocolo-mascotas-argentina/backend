@extends('layouts.landing')

@section('content')

@include('landing.header')

<div class="min-h-screen bg-gray-100 dark:bg-gray-900 py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Mi Historial de Navegación</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">Mascotas que visitaste recientemente</p>
        </div>

        <div x-data="{
                visits: [],
                init() {
                    this.visits = $store.petHistory.getAllVisits();
                },
                clearHistory() {
                    if (confirm('¿Estás seguro de que querés borrar todo tu historial de navegación?')) {
                        $store.petHistory.clearHistory();
                        this.visits = [];
                    }
                },
                removeVisit(id, type) {
                    if (confirm('¿Querés eliminar esta mascota del historial?')) {
                        $store.petHistory.removeVisit(id, type);
                        this.visits = $store.petHistory.getAllVisits();
                    }
                },
                formatDate(dateString) {
                    const date = new Date(dateString);
                    return date.toLocaleDateString('es-AR', {
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                },
                getTypeLabel(type) {
                    return type === 'lost' ? 'Perdido' : (type === 'found' ? 'Encontrado' : 'Avistado');
                },
                getTypeBadgeClass(type) {
                    return type === 'lost' ? 'bg-red-100 text-red-800' : (type === 'found' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800');
                }
            }">
                <!-- Header with Clear Button -->
                <div class="mb-6 flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white">
                            Publicaciones Visitadas
                        </h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400" x-show="visits.length > 0">
                            <span x-text="visits.length"></span> publicación<span x-text="visits.length === 1 ? '' : 'es'"></span> en tu historial
                        </p>
                    </div>

                    <button
                        x-show="visits.length > 0"
                        @click="clearHistory()"
                        type="button"
                        class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition"
                    >
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Limpiar Historial
                    </button>
                </div>

                <!-- Empty State -->
                <div x-show="visits.length === 0" class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <svg class="w-24 h-24 text-gray-300 dark:text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <h3 class="text-xl font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            No hay publicaciones en tu historial
                        </h3>
                        <p class="text-gray-500 dark:text-gray-400 mb-6">
                            Cuando visites fichas de mascotas perdidas o encontradas, aparecerán aquí.
                        </p>
                        <a
                            href="{{ route('maps') }}"
                            class="inline-flex items-center px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg transition"
                        >
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            Explorar Mascotas
                        </a>
                    </div>
                </div>

                <!-- History Grid -->
                <div x-show="visits.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    <template x-for="visit in visits" :key="`${visit.type}-${visit.id}`">
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden hover:shadow-lg transition group">
                            <!-- Image -->
                            <div class="relative aspect-square bg-gray-100 dark:bg-gray-700">
                                <img
                                    :src="visit.thumbnail"
                                    :alt="visit.title"
                                    class="w-full h-full object-cover"
                                />

                                <!-- Type Badge -->
                                <div
                                    class="absolute top-2 left-2 px-2 py-1 rounded-md text-xs font-semibold"
                                    :class="getTypeBadgeClass(visit.type)"
                                    x-text="getTypeLabel(visit.type)"
                                ></div>

                                <!-- Remove Button -->
                                <button
                                    @click.prevent="removeVisit(visit.id, visit.type)"
                                    type="button"
                                    class="absolute top-2 right-2 bg-red-500 hover:bg-red-600 text-white rounded-full p-1.5 opacity-0 group-hover:opacity-100 transition"
                                    title="Eliminar del historial"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>

                                <!-- Overlay Link -->
                                <a
                                    :href="`/mascota/ficha/${visit.id}`"
                                    class="absolute inset-0 z-10"
                                    :title="`Ver ficha de ${visit.title}`"
                                >
                                    <span class="sr-only" x-text="`Ver ficha de ${visit.title}`"></span>
                                </a>
                            </div>

                            <!-- Content -->
                            <div class="p-4">
                                <h4 class="font-semibold text-gray-900 dark:text-white mb-1 truncate" x-text="visit.title"></h4>

                                <p class="text-sm text-gray-500 dark:text-gray-400 mb-2 flex items-center">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span x-text="visit.location || 'Ubicación no disponible'"></span>
                                </p>

                                <div class="flex items-center justify-between text-xs text-gray-400 dark:text-gray-500">
                                    <span x-text="formatDate(visit.visitedAt)"></span>
                                    <span x-show="visit.visitCount > 1">
                                        <span x-text="visit.visitCount"></span> visitas
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Info Box -->
                <div x-show="visits.length > 0" class="mt-8 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-blue-600 dark:text-blue-400 mr-3 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div class="flex-1">
                            <h4 class="text-sm font-semibold text-blue-900 dark:text-blue-300 mb-1">
                                Acerca de tu historial
                            </h4>
                            <p class="text-sm text-blue-800 dark:text-blue-400">
                                Tu historial de navegación se guarda localmente en tu navegador y no se comparte con nadie.
                                Se mantienen las últimas 100 publicaciones visitadas. Podés limpiar tu historial en cualquier momento.
                            </p>
                        </div>
                    </div>
                </div>
        </div>
    </div>
</div>

@endsection
