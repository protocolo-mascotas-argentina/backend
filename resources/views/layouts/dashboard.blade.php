<!DOCTYPE html>
<html lang="es-AR" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('layouts._theme-script')

    @include('_rollbar-script')

    <title>@yield('title', 'Panel - Misión Mascota')</title>

    @include('layouts._favicon')
    <x-push.config />

    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @routes(nonce: app('csp-nonce'))

    @include('_google-analytics-script')

    @stack('head')
</head>

<body class="h-full antialiased @yield('bodyBackground', 'bg-base-200') text-base-content">

    <x-mobile-app.return-bar />
    @include('components.impersonation.banner')

    <div class="dui-drawer lg:dui-drawer-open">
        <input id="dashboard-drawer" type="checkbox" class="dui-drawer-toggle" />

        <div class="dui-drawer-content flex min-h-screen flex-col">
            @include('dashboard._topbar')

            @include('_announcements')

            <main class="flex-1 @yield('mainPadding', 'p-4 sm:p-6 lg:p-8')">
                <div class="mx-auto flex @yield('containerWidth', 'max-w-7xl') flex-col gap-6">
                    @yield('content')
                </div>
            </main>
        </div>

        <div class="dui-drawer-side z-40">
            <label for="dashboard-drawer" aria-label="Cerrar menú" class="dui-drawer-overlay"></label>
            @include('dashboard._sidebar')
        </div>
    </div>

    @stack('scripts')
</body>

</html>
