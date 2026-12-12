<!DOCTYPE html>
<html lang="es-AR" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('layouts._theme-script')

    @include('_rollbar-script')

    {!! SEO::generate(true) !!}

    @include('layouts._favicon')
    <x-push.config />
    @include('layouts._agent_discovery')

    <!-- PWA Manifest -->
    <meta name="theme-color" content="#f97316">

    <!-- Inter Font - preloaded and deferred to prevent render blocking -->
    <link rel="preconnect" href="https://rsms.me" crossorigin>
    <link rel="preload" href="https://rsms.me/inter/inter.css" as="style">
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @routes(nonce: app('csp-nonce'))

    @stack('head')
</head>

<body class="antialiased h-full">
    <x-mobile-app.return-bar />

    {{-- Deliberately bare chrome: nothing here should pull someone away from finishing the form. --}}
    <div class="flex min-h-full flex-col bg-base-200 text-base-content">
        <header class="border-b border-base-300 bg-base-100">
            <div class="mx-auto flex max-w-screen-xl items-center justify-between gap-4 px-4 py-2 lg:px-6">
                <a href="{{ url('/') }}" class="flex flex-shrink-0 items-center" aria-label="Misión Mascota - Inicio">
                    <img src="{{ asset('/img/logo/misionmascota-logo-horizontal.png') }}" class="h-9 sm:h-10" alt="Misión Mascota">
                </a>

                <a href="{{ url('/') }}" class="dui-link dui-link-hover inline-flex items-center gap-1 text-sm font-medium text-base-content/70">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
                    </svg>
                    Volver al inicio
                </a>
            </div>
        </header>

        <main class="flex flex-1 justify-center px-4 py-4 sm:items-center sm:py-8">
            <div @class(['w-full', 'max-w-md', 'lg:max-w-4xl' => isset($aside)])>
                <div class="mx-auto max-w-md">
                    {{ $before ?? '' }}
                </div>

                <div @class([
                    'overflow-hidden rounded-2xl border border-base-300 bg-base-100 shadow-sm',
                    'lg:grid lg:grid-cols-5' => isset($aside),
                ])>
                    @isset($aside)
                        {{-- Side panel only on wide screens: on a phone it would push the form down. --}}
                        <aside class="hidden bg-primary/5 p-8 lg:col-span-2 lg:flex lg:flex-col lg:justify-center">
                            {{ $aside }}
                        </aside>
                    @endisset

                    <div @class(['p-5 sm:p-7', 'lg:col-span-3' => isset($aside)])>
                        {{ $slot }}
                    </div>
                </div>

                <div class="mx-auto max-w-md">
                    {{ $after ?? '' }}
                </div>
            </div>
        </main>

        <footer class="px-4 pb-4 text-center text-xs text-base-content/60">
            <nav aria-label="Legal" class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1">
                <span>&copy; {{ now()->year }} Misión Mascota</span>
                <a href="{{ route('terms') }}" target="_tos" class="dui-link dui-link-hover">Términos</a>
                <a href="{{ route('privacy') }}" target="_privacy" class="dui-link dui-link-hover">Privacidad</a>
                <x-legal.powered-by />
            </nav>
        </footer>
    </div>

    @stack('scripts')
</body>

</html>
