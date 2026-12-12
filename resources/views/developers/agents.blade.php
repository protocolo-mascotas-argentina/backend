@extends('layouts.landing')

@section('title', 'Agentes de IA - Desarrolladores - Misión Mascota')

@push('head')
    <meta name="description" content="Cómo los asistentes y agentes de IA buscan mascotas perdidas, encontradas y avistadas en Misión Mascota: servidor MCP, API pública JSON, OpenAPI y llms.txt.">
@endpush

@section('content')

    @include('landing.header')

    <div class="min-h-screen bg-white py-16 dark:bg-gray-900">
        <div class="mx-auto flex max-w-3xl flex-col gap-12 px-4 sm:px-6">

            <header class="flex flex-col gap-3">
                <p class="font-mono text-xs uppercase tracking-widest text-gray-500 dark:text-gray-400">
                    <a href="{{ route('developers.index') }}" class="hover:underline">Desarrolladores</a> / Agentes de IA
                </p>
                <h1 class="text-3xl font-semibold text-gray-900 dark:text-white">Misión Mascota para agentes de IA</h1>
                <p class="text-gray-600 dark:text-gray-300">
                    Cualquier asistente o agente de IA puede buscar en los casos públicos de Misión Mascota en nombre de una persona:
                    sin clave, sin registro y sin datos de contacto. Los resultados siempre llevan el enlace a la publicación,
                    que es desde donde la persona actúa.
                </p>
            </header>

            <section class="flex flex-col gap-4">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Servidor MCP</h2>
                <p class="text-gray-600 dark:text-gray-300">
                    Para Claude, ChatGPT y otros clientes compatibles con Model Context Protocol. Transporte HTTP, sin autenticación.
                </p>
                <code class="block overflow-x-auto rounded-lg bg-gray-100 px-4 py-3 font-mono text-sm text-gray-900 dark:bg-gray-800 dark:text-gray-100">{{ $mcpUrl }}</code>
                <dl class="flex flex-col gap-3 text-sm">
                    @if ($matchEnabled)
                        <div>
                            <dt><code class="font-mono font-semibold text-gray-900 dark:text-white">find_matching_pets</code></dt>
                            <dd class="text-gray-600 dark:text-gray-300">Ordena los casos públicos que pueden ser la mascota que la persona describe, con el mismo motor de coincidencias del sitio, y explica por qué.</dd>
                        </div>
                    @endif
                    <div>
                        <dt><code class="font-mono font-semibold text-gray-900 dark:text-white">search_pets</code></dt>
                        <dd class="text-gray-600 dark:text-gray-300">Lista publicaciones por filtros: tipo, especie, sexo, provincia, ciudad, fechas o radio.</dd>
                    </div>
                    <div>
                        <dt><code class="font-mono font-semibold text-gray-900 dark:text-white">get_pet</code></dt>
                        <dd class="text-gray-600 dark:text-gray-300">El detalle público de una publicación.</dd>
                    </div>
                    <div>
                        <dt><code class="font-mono font-semibold text-gray-900 dark:text-white">list_vocabulary</code></dt>
                        <dd class="text-gray-600 dark:text-gray-300">Los valores válidos: provincias, especies y los códigos de rasgos.</dd>
                    </div>
                </dl>
                <div class="flex flex-col gap-2 rounded-lg border border-gray-200 p-4 text-sm text-gray-600 dark:border-gray-700 dark:text-gray-300">
                    <p class="font-semibold text-gray-900 dark:text-white">Cómo sumarlo</p>
                    <p><span class="font-medium">Claude:</span> Configuración → Conectores → Agregar conector personalizado, con la URL de arriba.</p>
                    <p><span class="font-medium">ChatGPT:</span> en modo desarrollador, agregá un conector con la misma URL.</p>
                    <p>Después, pedile algo como: <em>“Perdí mi perro el sábado en Quilmes, es mediano, negro y blanco. ¿Está en Misión Mascota?”</em> o <em>“Encontré una perrita en Bernal, ¿quién la busca?”</em></p>
                </div>
            </section>

            <section class="flex flex-col gap-4">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">API pública JSON</h2>
                <p class="text-gray-600 dark:text-gray-300">
                    Los mismos datos para agentes que navegan la web o integraciones propias. Todo por GET, así funciona con cualquier herramienta de lectura de páginas.
                </p>
                <dl class="flex flex-col gap-3 text-sm">
                    @if ($matchEnabled)
                        <div>
                            <dt><code class="font-mono text-gray-900 dark:text-white">GET|POST /api/v1/pets/match</code></dt>
                            <dd class="text-gray-600 dark:text-gray-300">
                                Coincidencias para una mascota descripta: <code class="font-mono">kind</code>, <code class="font-mono">species</code>, <code class="font-mono">date</code>,
                                <code class="font-mono">lat</code>+<code class="font-mono">lng</code> o <code class="font-mono">province</code>, y al menos {{ $vocabulary['min_traits'] }} rasgos
                                (<code class="font-mono">sex</code>, <code class="font-mono">size</code>, <code class="font-mono">coat_length</code>, <code class="font-mono">coat_colors</code>, <code class="font-mono">breed</code>).
                                Hasta 20 resultados con puntaje y motivos.
                            </dd>
                            <dd class="mt-1 text-gray-600 dark:text-gray-300">
                                <code class="font-mono">kind</code> es la situación de la persona, no la lista donde buscar: <code class="font-mono">lost</code> si perdió su mascota (busca entre encontrados y avistados),
                                <code class="font-mono">found</code> si encontró una y quiere saber quién la busca (busca entre perdidos), <code class="font-mono">seen</code> si la vio suelta sin retenerla (busca entre perdidos).
                                La respuesta dice dónde buscó en <code class="font-mono">searched.among</code>.
                            </dd>
                            <dd class="mt-1 text-gray-600 dark:text-gray-300">
                                Por POST también acepta un documento <a href="{{ route('developers.standard') }}" class="underline">MEIDAM-AR</a> tal cual:
                                <code class="font-mono">meidam_version</code>, <code class="font-mono">pet</code> y un caso (<code class="font-mono">lost_pet</code>, <code class="font-mono">found_pet</code> o <code class="font-mono">seen_pet</code>)
                                con su fecha y <code class="font-mono">location.state</code>; <code class="font-mono">origin</code> y <code class="font-mono">status</code> son opcionales.
                                Sus rasgos extra (ojos, cola, castración, collar) mejoran el puntaje. En MCP va como <code class="font-mono">meidam_document</code>.
                            </dd>
                            <dd class="mt-2"><a href="{{ $matchExample }}" class="break-all font-mono text-xs text-gray-500 underline dark:text-gray-400">{{ $matchExample }}</a></dd>
                        </div>
                    @endif
                    <div>
                        <dt><code class="font-mono text-gray-900 dark:text-white">GET /api/v1/pets</code></dt>
                        <dd class="text-gray-600 dark:text-gray-300">Publicaciones por filtros, paginadas.</dd>
                    </div>
                    <div>
                        <dt><code class="font-mono text-gray-900 dark:text-white">GET /api/v1/pets/{id}</code></dt>
                        <dd class="text-gray-600 dark:text-gray-300">Una publicación.</dd>
                    </div>
                    <div>
                        <dt><code class="font-mono text-gray-900 dark:text-white">GET /api/v1/meta</code></dt>
                        <dd class="text-gray-600 dark:text-gray-300">Vocabulario de filtros y códigos.</dd>
                    </div>
                </dl>
                @if ($matchEnabled)
                    <div class="flex flex-col gap-1 text-sm text-gray-600 dark:text-gray-300">
                        <p class="font-semibold text-gray-900 dark:text-white">Códigos de rasgos</p>
                        <p><span class="font-medium">size:</span> <span class="font-mono">{{ implode(', ', $vocabulary['sizes']) }}</span></p>
                        <p><span class="font-medium">coat_length:</span> <span class="font-mono">{{ implode(', ', $vocabulary['coat_lengths']) }}</span></p>
                        <p><span class="font-medium">coat_colors:</span> <span class="font-mono">{{ implode(', ', $vocabulary['coat_colors']) }}</span></p>
                        <p><span class="font-medium">sex:</span> <span class="font-mono">{{ implode(', ', $vocabulary['sexes']) }}</span></p>
                    </div>
                @endif
                <div class="flex flex-wrap gap-3 text-sm">
                    <a href="{{ url('/api/v1/openapi.json') }}" class="rounded border border-gray-300 px-3 py-1.5 font-mono text-gray-900 hover:border-gray-500 dark:border-gray-600 dark:text-gray-100">openapi.json</a>
                    <a href="{{ url('/llms.txt') }}" class="rounded border border-gray-300 px-3 py-1.5 font-mono text-gray-900 hover:border-gray-500 dark:border-gray-600 dark:text-gray-100">llms.txt</a>
                </div>
            </section>

            <section class="flex flex-col gap-3">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Qué se comparte y qué no</h2>
                <ul class="flex list-disc flex-col gap-2 pl-5 text-sm text-gray-600 dark:text-gray-300">
                    <li>Solo publicaciones públicas, activas o reencontradas.</li>
                    <li>Nunca datos de contacto: teléfonos, correos y enlaces se ocultan también dentro de los textos.</li>
                    <li>Ubicaciones aproximadas a un kilómetro.</li>
                    <li>Fotos públicas del animal; nunca afiches ni fotos con personas.</li>
                    <li>Los detalles de collar y chapita de perdidos y encontrados quedan reservados a la familia.</li>
                    <li>Límite por dirección IP{{ $matchEnabled ? ': '.$perMinute.' búsquedas de coincidencias por minuto y '.$perDay.' por día' : '' }}.</li>
                </ul>
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Si un agente muestra una mascota, tiene que enlazar a su publicación y no afirmar que es la de la persona: la confirmación la hacen las familias.
                    Tiene que mostrar solo la foto que trae cada resultado (las herramientas MCP la adjuntan como imagen): nunca buscar en la web ni generar una, porque la foto de otro animal confunde a las familias.
                </p>
            </section>

        </div>
    </div>

@endsection
