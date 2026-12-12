<header x-data="{ mobileMenuOpen: false }"
        x-effect="document.body.classList.toggle('overflow-hidden', mobileMenuOpen); document.body.classList.toggle('mobile-menu-open', mobileMenuOpen)"
        class="sticky top-0 z-50 border-b border-base-300 bg-base-100/95 text-base-content shadow-sm backdrop-blur supports-[backdrop-filter]:bg-base-100/80">
    <div class="dui-navbar mx-auto min-h-0 max-w-screen-xl gap-2 px-4 py-2 lg:px-6">
        <!-- Brand -->
        <div class="dui-navbar-start w-auto flex-none lg:flex-1">
            <a href="{{ route('home.full') }}" class="flex flex-shrink-0 items-center" aria-label="Misión Mascota - Inicio">
                <img src="{{ asset('/img/logo/misionmascota-logo-horizontal.png') }}"
                     class="h-10 sm:h-12 lg:h-14"
                     alt="Misión Mascota">
            </a>
        </div>

        <!-- Primary navigation (desktop) -->
        <div class="dui-navbar-center hidden lg:flex">
            <ul class="dui-menu dui-menu-horizontal gap-1 px-0 font-medium">
                <li>
                    <a href="{{ route('maps') }}" @class(['dui-active' => request()->routeIs('maps')])>Mapa</a>
                </li>
                <x-quick-search.visible>
                    <li>
                        <a href="{{ route('quick-search.create') }}" @class(['dui-active' => request()->routeIs('quick-search.*')])>Buscador</a>
                    </li>
                </x-quick-search.visible>
                <li>
                    <a href="{{ route('search-pets.index') }}" @class(['dui-active' => request()->routeIs('search-pets.*')])>Filtros</a>
                </li>
                <li>
                    <a href="{{ route('quick-sightseeings.index') }}" @class(['dui-active' => request()->routeIs('quick-sightseeings.*')])>Avistajes</a>
                </li>
                <li>
                    <a href="{{ route('blog.index') }}" @class(['dui-active' => request()->routeIs('blog.*')])>Blog</a>
                </li>

                <!-- Secondary links live here so the bar stays readable -->
                <li tabindex="0" class="dui-dropdown dui-dropdown-end">
                    <span role="button" class="gap-1">
                        Más
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </span>
                    <ul class="dui-dropdown-content dui-menu z-50 mt-2 w-60 rounded-box border border-base-300 bg-base-100 p-2 shadow-lg">
                        <li><a href="{{ route('autogestion') }}">Autogestión</a></li>
                        <li>
                            <a href="{{ route('credential.landing') }}" @class(['dui-active' => request()->routeIs('credential.*')])>
                                IDM · Identificación de Mascota
                            </a>
                        </li>
                        <li><a href="{{ route('poster-studio.index') }}">Generador de Carteles</a></li>
                        <li><a href="{{ route('how-it-works') }}">Cómo Funciona</a></li>
                        <li><a href="{{ route('gatherings.index') }}">Agrupaciones</a></li>
                        <li><a href="{{ route('local-network.index') }}">Redes Locales</a></li>
                        <li><a href="{{ route('search-walks.index') }}">Caminatas Solidarias</a></li>
                        <li><a href="{{ route('testimonials.index') }}">Testimonios</a></li>
                        @can('view form submissions')
                            <li><a href="{{ route('submissions.index') }}">Publicaciones</a></li>
                        @endcan
                    </ul>
                </li>
            </ul>
        </div>

        <!-- Actions -->
        <div class="dui-navbar-end w-auto flex-1 gap-2">
            <x-mobile-app.nav-link />

            @auth
                <x-inbox.envelope />
                <x-notifications.bell />

                <div class="hidden lg:block">
                    <x-mmn-search.dropdown
                        formId="landing-mmn-search-form"
                        inputId="landing-mmn-case-number"
                        errorId="landing-mmn-error-message"
                    />
                </div>

                <!-- User menu -->
                <div class="relative hidden lg:block" x-data="{ open: false }" @click.away="open = false">
                    <button @click="open = !open"
                            type="button"
                            class="dui-btn dui-btn-ghost dui-btn-sm flex-nowrap gap-2 font-medium"
                            :aria-expanded="open">
                        <img src="{{ Auth::user()->avatarUrl() }}" alt="Tu foto de perfil" class="h-8 w-8 shrink-0 rounded-full object-cover" data-header-avatar>
                        <span class="max-w-[10rem] truncate">{{ Auth::user()->name }}</span>
                        <svg class="h-4 w-4 shrink-0 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="open"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute right-0 z-50 mt-2 w-64 overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xl"
                         style="display: none;">

                        <div class="border-b border-base-300 bg-base-200 px-4 py-3">
                            <div class="truncate text-sm font-medium">{{ Auth::user()->name }}</div>
                            <div class="truncate text-xs text-base-content/60">{{ Auth::user()->email }}</div>
                        </div>

                        <a href="{{ route('reputation.show') }}" class="flex items-center justify-between gap-2 border-b border-base-300 px-4 py-2 text-sm hover:bg-base-200">
                            <span>Mi confianza</span>
                            <x-reputation.badge :user="Auth::user()" />
                        </a>

                        <ul class="dui-menu w-full p-2 text-sm">
                            <li class="dui-menu-title text-xs uppercase tracking-wider">Configuración de Cuenta</li>
                            <li>
                                <a href="{{ route('dashboard') }}" class="gap-2">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                    </svg>
                                    Mi panel
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('profile.edit') }}" class="gap-2">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                    Mi cuenta
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('browsing.history') }}" class="gap-2">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    Mi Historial
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('reunions.index') }}" class="gap-2">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                    </svg>
                                    Reencuentros
                                </a>
                            </li>

                            @can('view dashboard')
                            <li class="mt-1 border-t border-base-300 pt-1">
                                <a href="{{ route('admin.dashboard') }}" class="gap-2">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                    </svg>
                                    Panel Admin
                                </a>
                            </li>
                            @endcan

                            <li class="mt-1 border-t border-base-300 pt-1">
                                <form method="POST" action="{{ route('logout') }}" class="p-0">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center gap-2 rounded-btn px-4 py-2 text-error hover:bg-error/10">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                        </svg>
                                        Cerrar Sesión
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            @else
                <a href="{{ url('/login') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
                    Ingresar
                </a>
                <a href="{{ url('/register') }}" class="dui-btn dui-btn-secondary dui-btn-sm hidden lg:inline-flex">
                    Registrarme
                </a>
            @endauth

            <a href="{{ config('donations.url') }}"
               target="_blank"
               rel="noopener"
               class="dui-btn dui-btn-primary dui-btn-sm hidden gap-2 lg:inline-flex">
                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z"/>
                </svg>
                Donar
            </a>

            <!-- Mobile menu toggle -->
            <button @click="mobileMenuOpen = !mobileMenuOpen"
                    class="dui-btn dui-btn-ghost dui-btn-square lg:hidden"
                    :aria-expanded="mobileMenuOpen"
                    aria-label="Abrir menú">
                <svg x-show="!mobileMenuOpen" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <svg x-show="mobileMenuOpen" class="h-6 w-6" style="display: none;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- Mobile menu: teleported out of the header because its backdrop-blur would trap a fixed child -->
    <template x-teleport="body">
        <div id="mobile-menu"
             x-show="mobileMenuOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-2"
             @keydown.escape.window="mobileMenuOpen = false"
             x-data="{ report: null }"
             class="fixed inset-0 z-[70] flex h-dvh flex-col bg-base-100 text-base-content lg:hidden"
             role="dialog"
             aria-modal="true"
             aria-label="Menú"
             style="display: none;">

            <!-- Sheet header -->
            <div class="flex flex-none items-center justify-between border-b border-base-300 px-4 py-2">
                <a href="{{ route('home.full') }}" class="flex items-center" aria-label="Misión Mascota - Inicio">
                    <img src="{{ asset('/img/logo/misionmascota-logo-horizontal.png') }}" class="h-10" alt="Misión Mascota">
                </a>
                <button @click="mobileMenuOpen = false" type="button" class="dui-btn dui-btn-ghost dui-btn-square" aria-label="Cerrar menú">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Sheet body -->
            <div class="flex-1 space-y-4 overflow-y-auto overscroll-contain px-4 py-4">
                @auth
                    <div class="flex items-center gap-3 rounded-box bg-base-200 px-4 py-3">
                        <img src="{{ Auth::user()->avatarUrl() }}" alt="Tu foto de perfil" class="h-10 w-10 shrink-0 rounded-full object-cover">
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium">{{ Auth::user()->name }}</div>
                            <div class="truncate text-xs text-base-content/60">{{ Auth::user()->email }}</div>
                        </div>
                    </div>
                @endauth

                <x-mmn-search.mobile
                    compact
                    formId="landing-mmn-mobile-search-form"
                    inputId="landing-mmn-mobile-case-number"
                    errorId="landing-mmn-mobile-error-message"
                />

                <!-- Report actions -->
                <div class="space-y-2">
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button"
                                @click="report = report === 'lost' ? null : 'lost'"
                                :aria-expanded="report === 'lost'"
                                class="dui-btn dui-btn-error h-auto min-h-[3.5rem] flex-col gap-1 py-2 text-white">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            Perdí mi mascota
                        </button>
                        <button type="button"
                                @click="report = report === 'found' ? null : 'found'"
                                :aria-expanded="report === 'found'"
                                class="dui-btn dui-btn-success h-auto min-h-[3.5rem] flex-col gap-1 py-2 text-white">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                            </svg>
                            Encontré una mascota
                        </button>
                    </div>

                    <div x-show="report === 'lost'" x-transition class="grid grid-cols-2 gap-2" style="display: none;">
                        <a href="{{ route('lost-dogs.create') }}" class="dui-btn dui-btn-outline dui-btn-error">Es un perro</a>
                        <a href="{{ route('lost-cats.create') }}" class="dui-btn dui-btn-outline dui-btn-error">Es un gato</a>
                    </div>
                    <div x-show="report === 'found'" x-transition class="grid grid-cols-2 gap-2" style="display: none;">
                        <a href="{{ route('found-dogs.create') }}" class="dui-btn dui-btn-outline dui-btn-success">Es un perro</a>
                        <a href="{{ route('found-cats.create') }}" class="dui-btn dui-btn-outline dui-btn-success">Es un gato</a>
                    </div>

                    <a href="{{ route('quick-sighting.create') }}" class="dui-btn dui-btn-ghost dui-btn-sm w-full gap-2 border border-base-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        Vi una mascota suelta
                    </a>
                </div>

                <ul class="dui-menu w-full gap-1 px-0 font-medium">
                    <li>
                        <a href="{{ route('maps') }}" @class(['gap-3', 'dui-active' => request()->routeIs('maps')])>
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                            </svg>
                            Mapa
                        </a>
                    </li>
                    <x-quick-search.visible>
                        <li>
                            <a href="{{ route('quick-search.create') }}" @class(['gap-3', 'dui-active' => request()->routeIs('quick-search.*')])>
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                Buscador
                            </a>
                        </li>
                    </x-quick-search.visible>
                    <li>
                        <a href="{{ route('search-pets.index') }}" @class(['gap-3', 'dui-active' => request()->routeIs('search-pets.*')])>
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4.5h18M6.75 12h10.5M10.5 19.5h3"/>
                            </svg>
                            Filtros
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('quick-sightseeings.index') }}" @class(['gap-3', 'dui-active' => request()->routeIs('quick-sightseeings.*')])>
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            Avistajes
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('poster-studio.index') }}" @class(['gap-3', 'dui-active' => request()->routeIs('poster-studio.*')])>
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            Generador de Carteles
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('credential.landing') }}" @class(['gap-3', 'dui-active' => request()->routeIs('credential.*')])>
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                            </svg>
                            IDM · Identificación de Mascota
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('blog.index') }}" @class(['gap-3', 'dui-active' => request()->routeIs('blog.*')])>
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                            </svg>
                            Blog
                        </a>
                    </li>
                    @can('view dashboard')
                        <li>
                            <a href="{{ route('admin.dashboard') }}" class="gap-3">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                </svg>
                                Panel Administrativo
                            </a>
                        </li>
                    @endcan

                    @auth
                        <li class="dui-menu-title text-xs uppercase tracking-wider">Mi cuenta</li>
                        <li>
                            <a href="{{ route('reputation.show') }}" class="gap-3">
                                <span aria-hidden="true" class="w-5 text-center">🐾</span>
                                Mi confianza
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('dashboard') }}" class="gap-3">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                </svg>
                                Mi panel
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('notifications.index') }}" class="gap-3">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                                Avisos
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('profile.edit') }}" class="gap-3">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                Mi cuenta
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('reunions.index') }}" @class(['gap-3', 'dui-active' => request()->routeIs('reunions.*')])>
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                </svg>
                                Reencuentros
                            </a>
                        </li>
                    @endauth
                </ul>
            </div>

            <!-- Sheet footer: always on screen, whatever the body scroll -->
            <div class="flex-none space-y-3 border-t border-base-300 bg-base-100 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dui-btn dui-btn-ghost dui-btn-sm w-full gap-2 text-error hover:bg-error/10">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            Cerrar Sesión
                        </button>
                    </form>
                @else
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ url('/login') }}" class="dui-btn dui-btn-secondary dui-btn-outline">Ingresar</a>
                        <a href="{{ url('/register') }}" class="dui-btn dui-btn-secondary">Registrarme</a>
                    </div>
                @endauth

                <div class="flex items-center justify-center gap-4 text-sm">
                    <a href="{{ config('donations.url') }}" target="_blank" rel="noopener" class="dui-link dui-link-hover inline-flex items-center gap-1">
                        <svg class="h-4 w-4 text-error" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z"/>
                        </svg>
                        Donar
                    </a>
                    @guest
                        <a href="{{ route('how-it-works') }}" class="dui-link dui-link-hover">Cómo funciona</a>
                    @endguest
                </div>
            </div>
        </div>
    </template>
</header>

<!-- MMN Search Script -->
<x-mmn-search.script :formIds="[
    ['formId' => 'landing-mmn-search-form', 'inputId' => 'landing-mmn-case-number', 'errorId' => 'landing-mmn-error-message'],
    ['formId' => 'landing-mmn-mobile-search-form', 'inputId' => 'landing-mmn-mobile-case-number', 'errorId' => 'landing-mmn-mobile-error-message']
]" />
