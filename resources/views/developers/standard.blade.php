@extends('layouts.landing')

@section('title', $standard['acronym'].' '.$standard['version'].' - Misión Mascota')

@push('head')
    @if ($standard['status'] === 'draft')
        <meta name="robots" content="noindex, nofollow">
    @endif
    <link rel="alternate" type="application/schema+json" href="{{ $schemaUrl }}" title="{{ $standard['acronym'] }} {{ $standard['version'] }} JSON Schema">
    <link rel="alternate" type="text/markdown" href="{{ $markdownUrl }}" title="{{ $standard['acronym'] }} {{ $standard['version'] }} Markdown">
@endpush

@section('content')

    @include('landing.header')

    <div class="min-h-screen bg-white py-16 text-gray-700 dark:bg-gray-900 dark:text-gray-300">
        <article class="mx-auto flex max-w-4xl flex-col gap-14 px-4 sm:px-6">

            @unless ($isLatest)
                <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200">
                    Estás viendo la versión {{ $standard['version'] }}.
                    <a href="{{ route('developers.standard') }}" class="underline">Ver la versión vigente</a>.
                </div>
            @endunless

            <header class="flex flex-col gap-6 border-b border-gray-200 pb-10 dark:border-gray-700">
                <div class="flex flex-col gap-3">
                    <a href="{{ route('developers.index') }}" class="font-mono text-xs uppercase tracking-widest text-gray-500 hover:underline dark:text-gray-400">Desarrolladores</a>
                    <h1 class="text-3xl font-semibold text-gray-900 dark:text-white">
                        {{ $standard['acronym'] }}
                    </h1>
                    <p class="text-lg text-gray-600 dark:text-gray-300">{{ $standard['title'] }}</p>
                </div>

                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 text-sm sm:grid-cols-3">
                    <div class="flex flex-col gap-1">
                        <dt class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Versión</dt>
                        <dd class="font-mono text-gray-900 dark:text-white">{{ $standard['version'] }}</dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Estado</dt>
                        <dd class="text-gray-900 dark:text-white">{{ $standard['status'] === 'draft' ? 'Borrador' : 'Publicado' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha de publicación</dt>
                        <dd class="font-mono text-gray-900 dark:text-white">{{ $standard['released_at'] }}</dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Editor</dt>
                        <dd class="text-gray-900 dark:text-white">{{ $standard['publisher'] }}</dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Licencia</dt>
                        <dd><a href="{{ $standard['license']['url'] }}" class="text-gray-900 underline dark:text-white" rel="license noopener" target="_blank">{{ $standard['license']['name'] }}</a></dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Formatos</dt>
                        <dd class="flex gap-3 font-mono">
                            <a href="{{ $schemaUrl }}" class="text-gray-900 underline dark:text-white">JSON Schema</a>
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
                @foreach ($standard['purpose'] as $paragraph)
                    <p class="leading-relaxed">{{ $paragraph }}</p>
                @endforeach
            </section>

            <section class="flex flex-col gap-4">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Convenciones</h2>
                <dl class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    @foreach ($standard['conventions'] as $convention)
                        <div class="grid gap-1 py-3 sm:grid-cols-4 sm:gap-4">
                            <dt class="font-mono text-gray-900 dark:text-white">{{ $convention['term'] }}</dt>
                            <dd class="sm:col-span-3">{{ $convention['text'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            @foreach ($standard['entities'] as $entity)
                <section class="flex flex-col gap-8" id="{{ $entity['key'] }}">
                    <div class="flex flex-col gap-2">
                        <h2 class="text-xl font-semibold text-gray-900 dark:text-white">
                            <span class="font-mono">{{ $entity['key'] }}</span>
                            <span class="font-normal text-gray-500 dark:text-gray-400">· {{ $entity['label'] }}</span>
                        </h2>
                        <p class="leading-relaxed">{{ $entity['description'] }}</p>
                        @if ($entity['embedded'] ?? false)
                            <p class="text-sm text-gray-500 dark:text-gray-400">Estructura anidada: no es una clave del documento.</p>
                        @endif
                        @if ($exclusive[$entity['key']])
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Excluyente: un documento no la lleva junto a
                                @foreach ($exclusive[$entity['key']] as $key)
                                    <a href="#{{ $key }}" class="font-mono text-gray-900 underline dark:text-white">{{ $key }}</a>{{ $loop->last ? '.' : ' ni' }}
                                @endforeach
                            </p>
                        @endif
                    </div>

                    @foreach ($entity['groups'] as $group)
                        <div class="flex flex-col gap-3">
                            <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $group['label'] }}</h3>
                            <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                                <table class="w-full min-w-[640px] text-left text-sm">
                                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                        <tr>
                                            <th class="px-4 py-2 font-medium">Campo</th>
                                            <th class="px-4 py-2 font-medium">Tipo</th>
                                            <th class="px-4 py-2 font-medium">Etiqueta</th>
                                            <th class="px-4 py-2 font-medium">Valores</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                        @foreach ($group['fields'] as $field)
                                            <tr class="align-top" id="{{ $entity['key'] }}-{{ $field['name'] }}">
                                                <td class="whitespace-nowrap px-4 py-3">
                                                    <code class="font-mono text-gray-900 dark:text-white {{ isset($field['deprecated']) ? 'line-through decoration-gray-400' : '' }}">{{ $field['name'] }}</code>
                                                    @if ($field['required'] ?? false)
                                                        <span class="ml-1 text-xs text-red-600 dark:text-red-400">requerido</span>
                                                    @endif
                                                    @isset($field['deprecated'])
                                                        <span class="mt-1 block text-xs text-amber-700 dark:text-amber-400">obsoleto · usar <code class="font-mono">{{ $field['deprecated'] }}</code></span>
                                                    @endisset
                                                </td>
                                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">
                                                    {{ $field['type'] }}@isset($field['format'])<span class="text-gray-500 dark:text-gray-400"> ({{ $field['format'] }})</span>@endisset
                                                    @isset($field['unit'])<span class="block text-gray-500 dark:text-gray-400">{{ $field['unit'] }}</span>@endisset
                                                    @isset($field['maxLength'])<span class="block text-gray-500 dark:text-gray-400">≤ {{ $field['maxLength'] }}</span>@endisset
                                                </td>
                                                <td class="px-4 py-3">{{ $field['label'] }}</td>
                                                <td class="px-4 py-3">
                                                    @isset($field['values'])
                                                        <ul class="flex flex-col gap-1">
                                                            @foreach ($field['values'] as $value)
                                                                <li><code class="inline-block min-w-[1.5rem] font-mono text-gray-900 dark:text-white">{{ $value['code'] }}</code> {{ $value['label'] }}</li>
                                                            @endforeach
                                                        </ul>
                                                    @endisset
                                                    @isset($field['palette'])
                                                        Paleta <a href="#palette-{{ $field['palette'] }}" class="font-mono underline">{{ $field['palette'] }}</a>
                                                    @endisset
                                                    @isset($field['ref'])
                                                        Estructura <a href="#{{ $field['ref'] }}" class="font-mono underline">{{ $field['ref'] }}</a>
                                                    @endisset
                                                    @isset($field['items'])
                                                        Lista de <a href="#{{ $field['items'] }}" class="font-mono underline">{{ $field['items'] }}</a>@isset($field['maxItems']), hasta {{ $field['maxItems'] }}@endisset
                                                    @endisset
                                                    @isset($field['notes'])
                                                        <p class="text-xs text-gray-500 dark:text-gray-400 {{ isset($field['values']) || isset($field['palette']) || isset($field['ref']) || isset($field['items']) ? 'mt-2' : '' }}">{{ $field['notes'] }}</p>
                                                    @endisset
                                                    @if (! isset($field['values']) && ! isset($field['palette']) && ! isset($field['ref']) && ! isset($field['items']) && ! isset($field['notes']))
                                                        <span class="text-gray-400 dark:text-gray-500">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endforeach

            <section class="flex flex-col gap-6">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Paletas de colores</h2>
                @foreach ($standard['palettes'] as $key => $colors)
                    <div class="flex flex-col gap-3" id="palette-{{ $key }}">
                        <h3 class="font-mono text-sm text-gray-900 dark:text-white">{{ $key }}</h3>
                        <ul class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2 md:grid-cols-3">
                            @foreach ($colors as $color)
                                <li class="flex items-center gap-3">
                                    <span class="h-5 w-5 shrink-0 rounded border border-gray-300 dark:border-gray-600" style="background-color: {{ $color['code'] }}"></span>
                                    <code class="font-mono text-xs text-gray-900 dark:text-white">{{ $color['code'] }}</code>
                                    <span>{{ $color['label'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </section>

            <section class="flex flex-col gap-6">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">{{ count($examples) === 1 ? 'Ejemplo' : 'Ejemplos' }}</h2>
                @foreach ($examples as $example)
                    <div class="flex flex-col gap-3">
                        @if ($example['label'])
                            <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $example['label'] }}</h3>
                        @endif
                        <pre class="overflow-x-auto rounded-lg bg-gray-50 p-4 font-mono text-xs leading-relaxed text-gray-800 dark:bg-gray-800 dark:text-gray-200">{{ $example['json'] }}</pre>
                    </div>
                @endforeach
            </section>

            @if ($standard['planned'])
                <section class="flex flex-col gap-4">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Previsto</h2>
                    <ul class="flex list-disc flex-col gap-1 pl-5">
                        @foreach ($standard['planned'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="flex flex-col gap-4">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Historial de versiones</h2>
                <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    @foreach ($standard['changelog'] as $entry)
                        <li class="grid gap-1 py-3 sm:grid-cols-4 sm:gap-4">
                            <span class="font-mono text-gray-900 dark:text-white">
                                @if ($versions->contains($entry['version']))
                                    <a href="{{ route('developers.standard', ['version' => $entry['version']]) }}" class="underline">{{ $entry['version'] }}</a>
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
