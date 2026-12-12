<header x-data="{
    mobileMenuOpen: false,
    submissionsOpen: false,
    systemOpen: false,
    dropdownOpen: null,
    toggleDropdown(name) {
        this.dropdownOpen = this.dropdownOpen === name ? null : name;
    },
    closeDropdown() {
        this.dropdownOpen = null;
    }
}" @click.away="closeDropdown()" class="sticky top-0 z-50">
    <nav class="bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-700 shadow-sm transition-colors duration-200">
        <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <div class="flex-shrink-0 flex items-center">
                    <a href="{{ url('/') }}" class="flex items-center group">
                        <img src="{{ asset('/img/logo/misionmascota-logo-horizontal.png') }}" class="h-8 sm:h-10 transition-transform duration-200 group-hover:scale-105" alt="Logo Misión Mascota Argentina">
                    </a>
                </div>

                <!-- Desktop Navigation -->
                <div class="hidden lg:flex lg:items-center lg:space-x-1">
                    @can('view dashboard')
                    <a href="{{ route('admin.dashboard') }}"
                       class="px-3 py-2 rounded-md text-sm font-medium transition-colors duration-150
                              {{ request()->routeIs('admin.dashboard')
                                  ? 'bg-orange-50 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400'
                                  : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400' }}">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            Panel
                        </div>
                    </a>
                    @endcan

                    @can('view form submissions')
                    <!-- Submissions Dropdown -->
                    <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                        <button @click="open = !open"
                                class="px-3 py-2 rounded-md text-sm font-medium transition-colors duration-150 flex items-center gap-1
                                       {{ request()->routeIs('admin.submissions.*') || request()->routeIs('submissions.index') || request()->routeIs('admin.quick-sightings.*') || request()->routeIs('admin.pets.*') || request()->routeIs('admin.sightseeings.*')
                                           ? 'bg-orange-50 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400'
                                           : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Formularios
                            <svg class="w-4 h-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="open"
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute left-0 mt-2 w-64 rounded-lg shadow-lg bg-white dark:bg-gray-800 ring-1 ring-black ring-opacity-5 divide-y divide-gray-100 dark:divide-gray-700"
                             style="display: none;">
                            <div class="py-1">
                                <a href="{{ route('submissions.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Perdidos y Encontrados
                                </a>
                                <a href="{{ route('admin.submissions.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Estado de Formularios
                                </a>
                                <a href="{{ route('admin.quick-sightings.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Avistamientos Rápidos
                                </a>
                                @can('compare form submissions')
                                <a href="{{ route('admin.submissions.diff.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Comparar Formularios
                                </a>
                                @endcan
                                @can('manage posts')
                                <a href="{{ route('admin.comparisons.find.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Buscar Comparativa
                                </a>
                                <a href="{{ route('admin.photo-similarity.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Similitud de Fotos
                                </a>
                                @endcan
                                <a href="{{ route('admin.pets.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Mascotas
                                </a>
                                <a href="{{ route('admin.pets.triage.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Triage de Mascotas
                                </a>
                                @can('view private pet details')
                                <a href="{{ route('admin.pet-features.search') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Buscar por señas
                                </a>
                                @endcan
                                <a href="{{ route('admin.sightseeings.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Motor Comparaciones
                                </a>
                                <a href="{{ route('admin.web-search-console.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Consola Búsqueda Web
                                </a>
                                <a href="{{ route('admin.web-sightings.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Búsqueda Web
                                </a>
                                <a href="{{ route('admin.web-search-runs.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Ejecuciones Búsqueda Web
                                </a>
                                <a href="{{ route('admin.external-posts.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Importaciones Instagram
                                </a>
                            </div>
                        </div>
                    </div>
                    @endcan

                    @can('view dashboard')
                    <a href="{{ route('admin.users.index') }}"
                       class="px-3 py-2 rounded-md text-sm font-medium transition-colors duration-150
                              {{ request()->routeIs('admin.users.*')
                                  ? 'bg-orange-50 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400'
                                  : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400' }}">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            Usuarios
                        </div>
                    </a>

                    <a href="{{ route('admin.contacts.index') }}"
                       class="px-3 py-2 rounded-md text-sm font-medium transition-colors duration-150
                              {{ request()->routeIs('admin.contacts.*')
                                  ? 'bg-orange-50 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400'
                                  : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400' }}">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            Contactos
                        </div>
                    </a>

                    <a href="{{ route('admin.testimonials.index') }}"
                       class="px-3 py-2 rounded-md text-sm font-medium transition-colors duration-150
                              {{ request()->routeIs('admin.testimonials.*')
                                  ? 'bg-orange-50 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400'
                                  : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400' }}">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                            </svg>
                            Testimonios
                        </div>
                    </a>
                    @endcan

                    @can('system')
                    <!-- System Dropdown -->
                    <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                        <button @click="open = !open"
                                class="px-3 py-2 rounded-md text-sm font-medium transition-colors duration-150 flex items-center gap-1
                                       {{ request()->routeIs('admin.tags.*') || request()->routeIs('admin.system.*') || request()->routeIs('system.announcements.*') || request()->routeIs('admin.yearly-report.*') || request()->routeIs('admin.phone-reports.*')
                                           ? 'bg-orange-50 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400'
                                           : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            Sistema
                            <svg class="w-4 h-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="open"
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-56 rounded-lg shadow-lg bg-white dark:bg-gray-800 ring-1 ring-black ring-opacity-5 divide-y divide-gray-100 dark:divide-gray-700"
                             style="display: none;">
                            <div class="py-1">
                                <a href="{{ route('admin.tags.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Etiquetas
                                </a>
                                @can('view system activity')
                                <a href="{{ route('admin.system.activity.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Actividad
                                </a>
                                @endcan
                                @can('system')
                                <a href="{{ route('admin.ai-usage.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Uso API/IA
                                </a>
                                <a href="{{ route('admin.mailgun-usage.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Uso de emails
                                </a>
                                <a href="{{ route('admin.form-timing.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Tiempos de carga
                                </a>
                                <a href="{{ route('admin.form-funnel.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Embudo de formularios
                                </a>
                                <a href="{{ route('admin.province-summary.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    MMN por provincia
                                </a>
                                <a href="{{ route('admin.matching.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Umbrales de comparación
                                </a>
                                <a href="{{ route('admin.instagram.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Publicar en Instagram
                                </a>
                                <a href="{{ route('admin.velitas.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Velitas
                                </a>
                                <a href="{{ route('admin.mobile-app.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    App móvil
                                </a>
                                <a href="{{ route('admin.push.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Avisos al celular
                                </a>
                                <a href="{{ route('admin.quick-post.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Publicación rápida
                                </a>
                                <a href="{{ route('admin.quick-sighting-settings.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Seguimiento de avistajes
                                </a>
                                <a href="{{ route('admin.pet-features.settings') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Señas particulares
                                </a>
                                <a href="{{ route('admin.intake.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Contanos sobre vos
                                </a>
                                @can('manage reputation')
                                    <a href="{{ route('admin.reputation.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                        Reputación
                                    </a>
                                @endcan
                                <a href="{{ route('admin.banned-identifiers.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Lista de bloqueo
                                </a>
                                <a href="{{ route('admin.general-notifications.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Avisos generales
                                </a>
                                <a href="{{ route('admin.community.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Comunidad de Telegram
                                </a>
                                <a href="{{ route('admin.newsletter.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Boletines (MailerLite)
                                </a>
                                @endcan
                                @can('manage meetups')
                                <a href="{{ route('admin.meetups.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Charlas
                                </a>
                                @endcan
                                @can('manage calco downloads')
                                <a href="{{ route('admin.calcos.requests.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Archivos de calcos
                                </a>
                                @endcan
                                @can('manage local networks')
                                <a href="{{ route('admin.local-networks.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Redes Locales
                                </a>
                                <a href="{{ route('admin.search-walks.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Caminatas solidarias
                                </a>
                                @endcan
                                @can('add links')
                                <a href="{{ route('admin.links.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Enlaces externos
                                </a>
                                @endcan
                                @can('manage social groups')
                                <a href="{{ route('admin.social-groups.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Directorio de grupos
                                </a>
                                <a href="{{ route('admin.social-groups.map') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Mapa de cobertura
                                </a>
                                <a href="{{ route('admin.outreach.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Planes de difusión
                                </a>
                                @endcan
                                @role('root')
                                <a href="{{ route('admin.orphaned-uploads.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Uploads huérfanos
                                </a>
                                @endrole
                                <a href="{{ route('system.announcements.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Anuncios
                                </a>
                                <a href="{{ route('admin.system.failed-jobs.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Jobs Fallidos
                                </a>
                                <a href="{{ route('admin.system.job-runs.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Ejecuciones de jobs
                                </a>
                                <a href="{{ route('admin.system.csp-violations.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Violaciones de CSP
                                </a>
                                <a href="{{ route('admin.system.api.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Pedidos a la API
                                </a>
                                <a href="{{ route('admin.system.tombstones.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Publicaciones archivadas
                                </a>
                                <a href="{{ route('admin.yearly-report.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Reporte Anual
                                </a>
                                @can('moderate app content')
                                <a href="{{ route('admin.app-reports.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Denuncias de la app
                                </a>
                                @endcan
                                <a href="{{ route('admin.phone-reports.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Reportes de Teléfonos
                                </a>
                                <a href="{{ route('admin.user-followup.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Seguimiento Usuarios
                                </a>
                                <a href="{{ route('admin.followup-app-clients.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Seguimiento Apps
                                </a>
                                @can('system')
                                <a href="{{ route('admin.journey.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Recorrido del Caso
                                </a>
                                @endcan
                                @can('manage orders')
                                <a href="{{ route('admin.poster-images.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    Carteles Generados
                                </a>
                                @endcan
                                @can('manage posts')
                                <a href="{{ route('admin.credentials.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    IDM
                                </a>
                                @endcan
                            </div>
                        </div>
                    </div>
                    @endcan
                </div>

                <!-- Right Side: User Menu & Search -->
                <div class="hidden lg:flex lg:items-center lg:gap-3">
                    @auth
                    <!-- MMN Quick Search (Desktop) -->
                    <div class="hidden lg:block">
                        <x-mmn-search.dropdown
                            formId="admin-pet-search-form"
                            inputId="admin-case-number"
                            errorId="admin-error-message"
                        />
                    </div>

                    <!-- User Dropdown -->
                    <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                        <button @click="open = !open"
                                class="flex items-center gap-2 px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors duration-150">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-orange-400 to-orange-600 flex items-center justify-center text-white font-semibold text-xs">
                                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                            </div>
                            <span class="hidden xl:inline">{{ Auth::user()->name }}</span>
                            <svg class="w-4 h-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="open"
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-56 rounded-lg shadow-lg bg-white dark:bg-gray-800 ring-1 ring-black ring-opacity-5 divide-y divide-gray-100 dark:divide-gray-700"
                             style="display: none;">
                            <div class="px-4 py-3">
                                <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ Auth::user()->name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ Auth::user()->email }}</p>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('dashboard') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                        </svg>
                                        Inicio
                                    </div>
                                </a>
                                <a href="{{ route('user.profile.edit') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                        Mi Perfil
                                    </div>
                                </a>
                                <a href="{{ route('gatherings.index', ['mine' => 1]) }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                        </svg>
                                        Mis Agrupaciones
                                    </div>
                                </a>
                            </div>
                            <div class="py-1">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors duration-150">
                                        <div class="flex items-center gap-2">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                            </svg>
                                            Cerrar Sesión
                                        </div>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @else
                    <a href="{{ route('register') }}" class="dui-btn dui-btn-primary dui-btn-sm">
                        Registrarme
                    </a>
                    @endauth
                </div>

                <!-- Mobile menu button -->
                <div class="flex lg:hidden">
                    <button @click="mobileMenuOpen = !mobileMenuOpen"
                            type="button"
                            class="inline-flex items-center justify-center p-2 rounded-md text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-orange-500 transition-colors duration-150"
                            :aria-expanded="mobileMenuOpen.toString()">
                        <span class="sr-only">Abrir menú</span>
                        <!-- Hamburger icon -->
                        <svg x-show="!mobileMenuOpen" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                        <!-- Close icon -->
                        <svg x-show="mobileMenuOpen" class="h-6 w-6" style="display: none;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile menu -->
        <div x-show="mobileMenuOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="transform opacity-0 scale-95"
             x-transition:enter-end="transform opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="transform opacity-100 scale-100"
             x-transition:leave-end="transform opacity-0 scale-95"
             class="lg:hidden border-t border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900"
             style="display: none;">
            <div class="px-2 pt-2 pb-3 space-y-1">
                @auth
                <!-- User info in mobile -->
                <div class="px-3 py-3 border-b border-gray-200 dark:border-gray-700 mb-2">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-orange-400 to-orange-600 flex items-center justify-center text-white font-semibold">
                            {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ Auth::user()->email }}</p>
                        </div>
                    </div>
                </div>

                <!-- MMN Quick Search (Mobile) -->
                <div class="px-3 pb-3 mb-2 border-b border-gray-200 dark:border-gray-700">
                    <x-mmn-search.mobile
                        formId="admin-mobile-pet-search-form"
                        inputId="admin-mobile-case-number"
                        errorId="admin-mobile-error-message"
                    />
                </div>
                @endauth

                @can('view dashboard')
                <a href="{{ route('admin.dashboard') }}"
                   class="block px-3 py-2 rounded-md text-base font-medium transition-colors duration-150
                          {{ request()->routeIs('admin.dashboard')
                              ? 'bg-orange-50 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400'
                              : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
                    Panel Administrativo
                </a>
                @endcan

                @can('view form submissions')
                <!-- Submissions Section -->
                <div class="space-y-1">
                    <button @click="submissionsOpen = !submissionsOpen"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-md text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors duration-150">
                        <span>Formularios</span>
                        <svg class="w-5 h-5 transition-transform duration-200" :class="submissionsOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="submissionsOpen" class="pl-4 space-y-1" style="display: none;">
                        <a href="{{ route('submissions.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Perdidos y Encontrados
                        </a>
                        <a href="{{ route('admin.submissions.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Estado de Formularios
                        </a>
                        <a href="{{ route('admin.quick-sightings.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Avistamientos Rápidos
                        </a>
                        @can('compare form submissions')
                        <a href="{{ route('admin.submissions.diff.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Comparar Formularios
                        </a>
                        @endcan
                        <a href="{{ route('admin.pets.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Mascotas
                        </a>
                        <a href="{{ route('admin.sightseeings.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Motor Comparaciones
                        </a>
                        <a href="{{ route('admin.web-search-console.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Consola Búsqueda Web
                        </a>
                        <a href="{{ route('admin.web-sightings.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Búsqueda Web
                        </a>
                        <a href="{{ route('admin.web-search-runs.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Ejecuciones Búsqueda Web
                        </a>
                    </div>
                </div>
                @endcan

                @can('view dashboard')
                <a href="{{ route('admin.users.index') }}"
                   class="block px-3 py-2 rounded-md text-base font-medium transition-colors duration-150
                          {{ request()->routeIs('admin.users.*')
                              ? 'bg-orange-50 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400'
                              : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
                    Usuarios
                </a>

                <a href="{{ route('admin.contacts.index') }}"
                   class="block px-3 py-2 rounded-md text-base font-medium transition-colors duration-150
                          {{ request()->routeIs('admin.contacts.*')
                              ? 'bg-orange-50 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400'
                              : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
                    Contactos
                </a>

                <a href="{{ route('admin.testimonials.index') }}"
                   class="block px-3 py-2 rounded-md text-base font-medium transition-colors duration-150
                          {{ request()->routeIs('admin.testimonials.*')
                              ? 'bg-orange-50 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400'
                              : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
                    Testimonios
                </a>
                @endcan

                @can('system')
                <!-- System Section -->
                <div class="space-y-1">
                    <button @click="systemOpen = !systemOpen"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-md text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors duration-150">
                        <span>Sistema</span>
                        <svg class="w-5 h-5 transition-transform duration-200" :class="systemOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="systemOpen" class="pl-4 space-y-1" style="display: none;">
                        <a href="{{ route('admin.tags.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Etiquetas
                        </a>
                        @can('view system activity')
                        <a href="{{ route('admin.system.activity.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Actividad
                        </a>
                        @endcan
                        @can('system')
                        <a href="{{ route('admin.ai-usage.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Uso API/IA
                        </a>
                        <a href="{{ route('admin.mailgun-usage.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Uso de emails
                        </a>
                        <a href="{{ route('admin.form-timing.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Tiempos de carga
                        </a>
                        <a href="{{ route('admin.form-funnel.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Embudo de formularios
                        </a>
                        <a href="{{ route('admin.province-summary.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            MMN por provincia
                        </a>
                        <a href="{{ route('admin.matching.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Umbrales de comparación
                        </a>
                        <a href="{{ route('admin.instagram.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Publicar en Instagram
                        </a>
                        <a href="{{ route('admin.velitas.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Velitas
                        </a>
                        <a href="{{ route('admin.mobile-app.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            App móvil
                        </a>
                        <a href="{{ route('admin.push.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Avisos al celular
                        </a>
                        <a href="{{ route('admin.quick-post.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Publicación rápida
                        </a>
                        <a href="{{ route('admin.quick-sighting-settings.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Seguimiento de avistajes
                        </a>
                        <a href="{{ route('admin.pet-features.settings') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Señas particulares
                        </a>
                        <a href="{{ route('admin.intake.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Contanos sobre vos
                        </a>
                        @can('manage reputation')
                            <a href="{{ route('admin.reputation.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                                Reputación
                            </a>
                        @endcan
                        <a href="{{ route('admin.banned-identifiers.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Lista de bloqueo
                        </a>
                        <a href="{{ route('admin.general-notifications.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Avisos generales
                        </a>
                        <a href="{{ route('admin.community.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Comunidad de Telegram
                        </a>
                        <a href="{{ route('admin.newsletter.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Boletines (MailerLite)
                        </a>
                        @endcan
                        @can('manage calco downloads')
                        <a href="{{ route('admin.calcos.requests.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Archivos de calcos
                        </a>
                        @endcan
                        @can('manage meetups')
                        <a href="{{ route('admin.meetups.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Charlas
                        </a>
                        @endcan
                        @role('root')
                        <a href="{{ route('admin.orphaned-uploads.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Uploads huérfanos
                        </a>
                        @endrole
                        <a href="{{ route('system.announcements.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Anuncios
                        </a>
                        <a href="{{ route('admin.system.failed-jobs.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Jobs Fallidos
                        </a>
                        <a href="{{ route('admin.system.job-runs.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Ejecuciones de jobs
                        </a>
                        <a href="{{ route('admin.system.csp-violations.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Violaciones de CSP
                        </a>
                        <a href="{{ route('admin.system.api.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Pedidos a la API
                        </a>
                        <a href="{{ route('admin.system.tombstones.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Publicaciones archivadas
                        </a>
                        <a href="{{ route('admin.yearly-report.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Reporte Anual
                        </a>
                        @can('moderate app content')
                        <a href="{{ route('admin.app-reports.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Denuncias de la app
                        </a>
                        @endcan
                        <a href="{{ route('admin.phone-reports.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Reportes de Teléfonos
                        </a>
                        <a href="{{ route('admin.user-followup.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Seguimiento Usuarios
                        </a>
                        <a href="{{ route('admin.followup-app-clients.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Seguimiento Apps
                        </a>
                        @can('system')
                        <a href="{{ route('admin.journey.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            Recorrido del Caso
                        </a>
                        @endcan
                        @can('manage posts')
                        <a href="{{ route('admin.credentials.index') }}" class="block px-3 py-2 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors duration-150">
                            IDM
                        </a>
                        @endcan
                    </div>
                </div>
                @endcan

                @auth
                <!-- User Actions -->
                <div class="pt-4 pb-3 border-t border-gray-200 dark:border-gray-700 space-y-1">
                    <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors duration-150">
                        Inicio
                    </a>
                    <a href="{{ route('user.profile.edit') }}" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors duration-150">
                        Mi Perfil
                    </a>
                    <a href="{{ route('gatherings.index', ['mine' => 1]) }}" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors duration-150">
                        Mis Agrupaciones
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left px-3 py-2 rounded-md text-base font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors duration-150">
                            Cerrar Sesión
                        </button>
                    </form>
                </div>
                @else
                <a href="{{ route('register') }}" class="dui-btn dui-btn-primary dui-btn-sm block">
                    Registrarme
                </a>
                @endauth
            </div>
        </div>
    </nav>
</header>

<!-- MMN Search Script -->
<x-mmn-search.script :formIds="[
    ['formId' => 'admin-pet-search-form', 'inputId' => 'admin-case-number', 'errorId' => 'admin-error-message'],
    ['formId' => 'admin-mobile-pet-search-form', 'inputId' => 'admin-mobile-case-number', 'errorId' => 'admin-mobile-error-message']
]" />
