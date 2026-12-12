<!DOCTYPE html>
<html lang="es-AR" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('_rollbar-script')

    {!! SEO::generate(true) !!}

    @include('layouts._favicon')
    <x-push.config />

    <!-- Inter Font -->
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @routes(nonce: app('csp-nonce'))

    @include('_google-analytics-script')

    @stack('head')
</head>

<body class="antialiased h-full">


    <div>
        @yield('content')
    </div>

    @stack('scripts')

</body>

</html>
