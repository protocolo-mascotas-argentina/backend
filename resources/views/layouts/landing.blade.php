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
    <link rel="preconnect" href="https://www.googletagmanager.com" crossorigin>
    <link rel="dns-prefetch" href="https://www.googletagmanager.com">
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

<body class="antialiased h-full">
    <x-mobile-app.return-bar />


    <div class="bg-base-200 text-base-content">
        @yield('content')
    </div>

    @stack('scripts')


    @include('landing._footer')
</body>

</html>
