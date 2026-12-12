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

    <!-- Resource Hints for Performance -->
    <link rel="preconnect" href="https://rsms.me" crossorigin>
    <link rel="dns-prefetch" href="https://rsms.me">

    <!-- Inter Font - preloaded and deferred to prevent render blocking -->
    <link rel="preload" href="https://rsms.me/inter/inter.css" as="style">
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @routes(nonce: app('csp-nonce'))

    @include('_google-analytics-script')

    @stack('head')
</head>

<body class="antialiased h-full md:overflow-y-auto overflow-hidden bg-gray-100 dark:bg-gray-900">
    <x-mobile-app.return-bar />

    <!-- Floating Back Button -->
    <a href="/"
       class="fixed top-4 left-4 z-50 flex items-center gap-2 px-4 py-2 bg-white dark:bg-gray-800
              text-gray-800 dark:text-gray-100 rounded-full shadow-lg hover:shadow-xl
              transition-all duration-200 hover:scale-105 border border-gray-200 dark:border-gray-700">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        <span class="text-sm font-medium hidden sm:inline">Volver</span>
    </a>

    <div class="h-full w-full">
        @yield('content')
    </div>

    @stack('scripts')

</body>

</html>
