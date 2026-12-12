<!DOCTYPE html>
<html lang="es-AR">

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

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet">

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @routes(nonce: app('csp-nonce'))

    @stack('head')
</head>

<body class="font-sans antialiased">
    <x-mobile-app.return-bar />


    <div class="min-h-screen bg-gray-100 dark:bg-gray-900">
        @include('components.impersonation.banner')

        @include('layouts.navigation')

        <!-- Auto-renewal notification -->
        @if (session('auto_renewal_success'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
                <x-announcements.success>
                    {{ session('auto_renewal_success') }}
                </x-announcements.success>
            </div>
        @endif

        <!-- Page Heading -->
        @if (isset($header))
            <header class="bg-white dark:bg-gray-800 shadow">
                <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </header>
        @endif

        <!-- Page Content -->
        <main>
            {{ $slot }}
        </main>
    </div>

    @stack('scripts')
</body>

</html>
