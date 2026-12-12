@extends('layouts.landing')

@section('title', $protocol['acronym'].' '.$protocol['version'].' - Misión Mascota')

@push('head')
    @if ($protocol['status'] === 'draft')
        <meta name="robots" content="noindex, nofollow">
    @endif
    <link rel="alternate" type="application/json" href="{{ $openApiUrl }}" title="{{ $protocol['acronym'] }} {{ $protocol['version'] }} OpenAPI">
    <link rel="alternate" type="text/markdown" href="{{ $markdownUrl }}" title="{{ $protocol['acronym'] }} {{ $protocol['version'] }} Markdown">
@endpush

@section('content')

    @include('landing.header')

    <div class="min-h-screen bg-white py-16 text-gray-700 dark:bg-gray-900 dark:text-gray-300">
        <article class="mx-auto flex max-w-4xl flex-col gap-14 px-4 sm:px-6">

            @unless ($isLatest)
                <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200">
                    Estás viendo la versión {{ $protocol['version'] }}.
                    <a href="{{ route('developers.exchange') }}" class="underline">Ver la versión vigente</a>.
                </div>
            @endunless

            <header class="flex flex-col gap-6 border-b border-gray-200 pb-10 dark:border-gray-700">
                <div class="flex flex-col gap-3">
                    <a href="{{ route('developers.index') }}" class="font-mono text-xs uppercase tracking-widest text-gray-500 hover:underline dark:text-gray-400">Desarrolladores</a>
                    <h1 class="text-3xl font-semibold text-gray-900 dark:text-white">{{ $protocol['acronym'] }}</h1>
                    <p class="text-lg text-gray-600 dark:text-gray-300">{{ $protocol['title'] }}</p>
                </div>

                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 text-sm sm:grid-cols-3">
                    <div class="flex flex-col gap-1">
                        <dt class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Versión</dt>
                        <dd class="font-mono text-gray-900 dark:text-white">{{ $protocol['version'] }}</dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Estado</dt>
                        <dd class="text-gray-900 dark:text-white">{{ $protocol['status'] === 'draft' ? 'Borrador' : 'Publicado' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha de publicación</dt>
                        <dd class="font-mono text-gray-900 dark:text-white">{{ $protocol['released_at'] }}</dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Datos</dt>
                        <dd><a href="{{ $dataUrl }}" class="font-mono text-gray-900 underline dark:text-white">MEIDAM-AR {{ $protocol['data_version'] }}</a></dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Licencia</dt>
                        <dd><a href="{{ $protocol['license']['url'] }}" class="text-gray-900 underline dark:text-white" rel="license noopener" target="_blank">{{ $protocol['license']['name'] }}</a></dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Formatos</dt>
                        <dd class="flex gap-3 font-mono">
                            <a href="{{ $openApiUrl }}" class="text-gray-900 underline dark:text-white">OpenAPI</a>
                            <a href="{{ $markdownUrl }}" class="text-gray-900 underline dark:text-white">Markdown</a>
                        </dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Fuente</dt>
                        <dd><a href="{{ $repositoryUrl }}" class="text-gray-900 underline dark:text-white" rel="noopener" target="_blank">GitHub</a></dd>
                    </div>
                </dl>
            </header>

            <section class="flex flex-col gap-4">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Propósito</h2>
                @foreach ($protocol['purpose'] as $paragraph)
                    <p class="leading-relaxed">{{ $paragraph }}</p>
                @endforeach
            </section>

            <section class="flex flex-col gap-4">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Convenciones</h2>
                <dl class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    @foreach ($protocol['conventions'] as $convention)
                        <div class="grid gap-1 py-3 sm:grid-cols-4 sm:gap-4">
                            <dt class="font-mono text-gray-900 dark:text-white">{{ $convention['term'] }}</dt>
                            <dd class="sm:col-span-3">{{ $convention['text'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="flex flex-col gap-4">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Permisos</h2>
                <dl class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    @foreach ($protocol['abilities'] as $ability)
                        <div class="grid gap-1 py-3 sm:grid-cols-4 sm:gap-4">
                            <dt><code class="font-mono text-gray-900 dark:text-white">{{ $ability['code'] }}</code></dt>
                            <dd class="sm:col-span-3">{{ $ability['label'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="flex flex-col gap-6" id="discovery">
                <div class="flex flex-col gap-2">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white">
                        Descubrimiento
                        <code class="ml-2 font-mono text-base font-normal text-gray-500 dark:text-gray-400">GET {{ $protocol['discovery']['path'] }}</code>
                    </h2>
                    <p class="leading-relaxed">{{ $protocol['discovery']['description'] }}</p>
                </div>
                <x-developers.field-table :fields="$protocol['discovery']['fields']" />
                <x-developers.json-example :value="$protocol['discovery']['example']" />
            </section>

            @foreach ($protocol['endpoints'] as $endpoint)
                <section class="flex flex-col gap-6" id="{{ $endpoint['key'] }}">
                    <div class="flex flex-col gap-2">
                        <h2 class="flex flex-wrap items-baseline gap-x-3 gap-y-1 text-xl font-semibold text-gray-900 dark:text-white">
                            <code class="font-mono">
                                <span class="{{ match ($endpoint['method']) { 'GET' => 'text-sky-700 dark:text-sky-400', 'DELETE' => 'text-red-700 dark:text-red-400', default => 'text-emerald-700 dark:text-emerald-400' } }}">{{ $endpoint['method'] }}</span>
                                {{ $protocol['base_path'] }}{{ $endpoint['path'] }}
                            </code>
                            <span class="font-normal text-gray-500 dark:text-gray-400">· {{ $endpoint['summary'] }}</span>
                        </h2>
                        <p class="text-sm">
                            Permiso <code class="font-mono text-gray-900 dark:text-white">{{ $endpoint['ability'] }}</code>
                            @if ($endpoint['optional'] ?? false)
                                · <span class="font-semibold">Opcional</span>: quien lo atiende lo anuncia en <code class="font-mono">capabilities</code>.
                            @endif
                        </p>
                        <p class="leading-relaxed">{{ $endpoint['description'] }}</p>
                    </div>

                    @if ($endpoint['parameters'] ?? [])
                        <div class="flex flex-col gap-3">
                            <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Parámetros</h3>
                            <x-developers.field-table :fields="$endpoint['parameters']" with-location />
                        </div>
                    @endif

                    @isset($endpoint['request'])
                        <div class="flex flex-col gap-3">
                            <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Solicitud</h3>
                            @isset($endpoint['request']['notes'])
                                <p class="text-sm">{{ $endpoint['request']['notes'] }}</p>
                            @endisset
                            <x-developers.json-example :value="$endpoint['request']['example']" />
                        </div>
                    @endisset

                    <div class="flex flex-col gap-3">
                        <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Respuesta {{ $endpoint['response']['status'] }}</h3>
                        <x-developers.json-example :value="$endpoint['response']['example']" />
                    </div>

                    <p class="flex flex-wrap gap-2 text-sm">
                        <span class="text-gray-500 dark:text-gray-400">Errores</span>
                        @foreach ($endpoint['errors'] as $code)
                            <a href="#error-{{ $code }}" class="font-mono text-gray-900 underline dark:text-white">{{ $code }}</a>
                        @endforeach
                    </p>
                </section>
            @endforeach

            <section class="flex flex-col gap-6" id="errors">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Errores</h2>
                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-2 font-medium">Tipo</th>
                                <th class="px-4 py-2 font-medium">Estado</th>
                                <th class="px-4 py-2 font-medium">Título</th>
                                <th class="px-4 py-2 font-medium">Detalle</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($protocol['errors'] as $error)
                                <tr class="align-top" id="error-{{ $error['code'] }}">
                                    <td class="whitespace-nowrap px-4 py-3"><code class="font-mono text-xs text-gray-900 dark:text-white">{{ $error['type'] }}</code></td>
                                    <td class="px-4 py-3 font-mono">{{ $error['status'] }}</td>
                                    <td class="px-4 py-3">{{ $error['title'] }}</td>
                                    <td class="px-4 py-3">{{ $error['text'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-developers.json-example :value="$protocol['problem_example']" />
            </section>

            <section class="flex flex-col gap-4" id="obligaciones">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Obligaciones</h2>
                <ul class="flex list-disc flex-col gap-2 pl-5">
                    @foreach ($protocol['obligations'] as $rule)
                        <li>{{ $rule }}</li>
                    @endforeach
                </ul>
            </section>

            @isset($protocol['comparison'])
                @include('developers.exchange-comparison', ['comparison' => $protocol['comparison']])
            @endisset

            @if ($protocol['planned'] ?? [])
                <section class="flex flex-col gap-4" id="previsto">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Previsto</h2>
                    <ul class="flex list-disc flex-col gap-2 pl-5">
                        @foreach ($protocol['planned'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="flex flex-col gap-4">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Historial de versiones</h2>
                <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    @foreach ($protocol['changelog'] as $entry)
                        <li class="grid gap-1 py-3 sm:grid-cols-4 sm:gap-4">
                            <span class="font-mono text-gray-900 dark:text-white">
                                @if ($versions->contains($entry['version']))
                                    <a href="{{ route('developers.exchange', ['version' => $entry['version']]) }}" class="underline">{{ $entry['version'] }}</a>
                                @else
                                    {{ $entry['version'] }}
                                @endif
                                <span class="text-gray-500 dark:text-gray-400">· {{ $entry['date'] }}</span>
                            </span>
                            <span class="sm:col-span-3">{{ $entry['text'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

        </article>
    </div>

@endsection
