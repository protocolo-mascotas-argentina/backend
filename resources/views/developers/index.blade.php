@extends('layouts.landing')

@section('title', 'Desarrolladores - Misión Mascota')

@if ($standard && $standard['status'] === 'draft')
    @push('head')
        <meta name="robots" content="noindex, nofollow">
    @endpush
@endif

@section('content')

    @include('landing.header')

    <div class="min-h-screen bg-white py-16 dark:bg-gray-900">
        <div class="mx-auto flex max-w-3xl flex-col gap-12 px-4 sm:px-6">

            <header class="flex flex-col gap-3">
                <p class="font-mono text-xs uppercase tracking-widest text-gray-500 dark:text-gray-400">Desarrolladores</p>
                <h1 class="text-3xl font-semibold text-gray-900 dark:text-white">Datos abiertos de mascotas</h1>
                <p class="text-gray-600 dark:text-gray-300">
                    Recursos para quienes construyen herramientas que registran, buscan o intercambian
                    información de mascotas y de sus casos.
                </p>
            </header>

            <a href="{{ route('developers.agents') }}"
               class="group flex flex-col gap-2 rounded-lg border border-gray-200 p-6 transition hover:border-gray-400 dark:border-gray-700 dark:hover:border-gray-500">
                <div class="flex flex-wrap items-center gap-2 font-mono text-xs text-gray-500 dark:text-gray-400">
                    <span>MCP</span>
                    <span>·</span>
                    <span>API JSON</span>
                    <span>·</span>
                    <span>OpenAPI</span>
                </div>
                <h2 class="text-lg font-semibold text-gray-900 group-hover:underline dark:text-white">Agentes de IA</h2>
                <p class="text-sm text-gray-600 dark:text-gray-300">Cómo Claude, ChatGPT y otros asistentes buscan en los casos públicos en nombre de una persona.</p>
            </a>

            @if ($standard)
                <a href="{{ route('developers.standard') }}"
                   class="group flex flex-col gap-2 rounded-lg border border-gray-200 p-6 transition hover:border-gray-400 dark:border-gray-700 dark:hover:border-gray-500">
                    <div class="flex flex-wrap items-center gap-2 font-mono text-xs text-gray-500 dark:text-gray-400">
                        <span>{{ $standard['acronym'] }}</span>
                        <span>·</span>
                        <span>v{{ $standard['version'] }}</span>
                        @if ($standard['status'] === 'draft')
                            <span class="rounded border border-amber-300 px-1.5 py-0.5 text-amber-700 dark:border-amber-600 dark:text-amber-400">borrador</span>
                        @endif
                    </div>
                    <h2 class="text-lg font-semibold text-gray-900 group-hover:underline dark:text-white">{{ $standard['title'] }}</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-300">{{ $standard['purpose'][0] }}</p>
                </a>
            @endif

            @if ($exchange)
                <a href="{{ route('developers.exchange') }}"
                   class="group flex flex-col gap-2 rounded-lg border border-gray-200 p-6 transition hover:border-gray-400 dark:border-gray-700 dark:hover:border-gray-500">
                    <div class="flex flex-wrap items-center gap-2 font-mono text-xs text-gray-500 dark:text-gray-400">
                        <span>{{ $exchange['acronym'] }}</span>
                        <span>·</span>
                        <span>v{{ $exchange['version'] }}</span>
                        @if ($exchange['status'] === 'draft')
                            <span class="rounded border border-amber-300 px-1.5 py-0.5 text-amber-700 dark:border-amber-600 dark:text-amber-400">borrador</span>
                        @endif
                    </div>
                    <h2 class="text-lg font-semibold text-gray-900 group-hover:underline dark:text-white">{{ $exchange['title'] }}</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-300">{{ $exchange['purpose'][0] }}</p>
                </a>

                <p class="text-sm text-gray-600 dark:text-gray-300">
                    ¿Tenés una plataforma de búsqueda de mascotas? <a href="{{ route('developers.keys.index') }}" class="underline">Pedí una clave de intercambio</a>.
                </p>
            @endif

            @if ($sourceRepositories)
                <section class="flex flex-col gap-3 rounded-lg border border-gray-200 p-6 dark:border-gray-700" data-source-repositories>
                    <div class="flex flex-wrap items-center gap-2 font-mono text-xs text-gray-500 dark:text-gray-400">
                        <span>AGPL-3.0</span>
                        <span>·</span>
                        <span>GitHub</span>
                    </div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Código abierto</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        La app y el sitio de Misión Mascota son software libre: podés leer el código, proponer cambios o montar tu propia instancia.
                    </p>
                    <ul class="flex flex-col gap-1 text-sm">
                        @foreach ($sourceRepositories as $repository)
                            <li>
                                <span class="text-gray-600 dark:text-gray-300">{{ $repository['label'] }}:</span>
                                <a href="{{ $repository['url'] }}" class="font-mono text-gray-900 underline dark:text-white" rel="noopener" target="_blank">{{ $repository['display'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <p class="text-xs text-gray-500 dark:text-gray-400">
                Las especificaciones se desarrollan en abierto en <a href="{{ $repositoryUrl }}" class="underline" rel="noopener" target="_blank">GitHub</a>.
            </p>

        </div>
    </div>

@endsection
