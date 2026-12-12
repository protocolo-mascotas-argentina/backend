<header class="sticky top-0 z-30 border-b border-base-300 bg-base-100/95 backdrop-blur">
    <div class="dui-navbar min-h-16 gap-2 px-3 sm:px-4">
        <label for="dashboard-drawer" class="dui-btn dui-btn-ghost dui-btn-sm lg:hidden" aria-label="Abrir menú">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
        </label>

        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold sm:text-base">@yield('heading', 'Panel')</p>
            <p class="hidden truncate text-xs text-base-content/50 sm:block">@yield('subheading', $persona->tagline())</p>
        </div>

        <x-mmn-search.panel />

        <x-mobile-app.nav-link />
        <x-inbox.envelope />
        <x-notifications.bell />

        @if (count($availablePersonas) > 1)
            <div class="dui-dropdown dui-dropdown-end" x-data>
                <label tabindex="0" class="dui-btn dui-btn-ghost dui-btn-sm flex-nowrap gap-2">
                    <x-dashboard.icon name="grid" class="h-4 w-4" />
                    <span class="hidden sm:inline">{{ $persona->label() }}</span>
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </label>
                <ul tabindex="0" class="dui-menu dui-dropdown-content z-40 mt-2 w-60 rounded-box border border-base-300 bg-base-100 p-2 shadow-lg">
                    <li class="dui-menu-title">Cambiar vista</li>
                    @foreach ($availablePersonas as $option)
                        <li>
                            <a href="{{ route('dashboard', ['vista' => $option->value]) }}"
                               @class(['dui-active' => $option === $persona])>
                                {{ $option->label() }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <button type="button"
                class="dui-btn dui-btn-ghost dui-btn-sm dui-btn-circle"
                aria-label="Cambiar tema"
                x-data
                @click="document.documentElement.classList.toggle('dark'); document.documentElement.dataset.theme = document.documentElement.classList.contains('dark') ? 'mmdark' : 'mm'">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
            </svg>
        </button>

        <div class="dui-dropdown dui-dropdown-end">
            <label tabindex="0" class="dui-btn dui-btn-ghost dui-btn-sm flex-nowrap gap-2 px-2">
                <img src="{{ auth()->user()->avatarUrl() }}" alt="Tu foto de perfil" class="h-8 w-8 shrink-0 rounded-full object-cover" data-topbar-avatar>
                <span class="hidden max-w-[10rem] truncate text-sm md:inline">{{ auth()->user()->name }}</span>
            </label>
            <ul tabindex="0" class="dui-menu dui-dropdown-content z-40 mt-2 w-56 rounded-box border border-base-300 bg-base-100 p-2 shadow-lg">
                <li><a href="{{ route('profile.edit') }}">Mi cuenta</a></li>
                <li><a href="{{ route('user.profile.edit') }}">Perfil público</a></li>
                <li><a href="{{ route('inbox.index') }}">Mensajes</a></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left text-error">Cerrar sesión</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

<x-mmn-search.script :formIds="[
    ['formId' => 'panel-mmn-search-form', 'inputId' => 'panel-mmn-case-number', 'errorId' => 'panel-mmn-error-message'],
]" />
