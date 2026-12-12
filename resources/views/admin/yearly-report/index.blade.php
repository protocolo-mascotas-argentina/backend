@extends('layouts.admin')

@section('title', 'Reporte Anual')

@section('content')
<div class="bg-white dark:bg-gray-900 dark:text-white py-24 sm:py-32">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">

        <!-- Header -->
        <div class="mx-auto max-w-2xl text-center mb-16">
            <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-4xl">
                Reporte Anual
            </h2>
            <p class="mt-2 text-lg leading-8 text-gray-600 dark:text-gray-300">
                Genera reportes anuales con estadísticas e insights personalizados
            </p>
        </div>

        <!-- Success/Error Messages -->
        @if(session('success'))
        <div class="mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
            {{ session('success') }}
        </div>
        @endif

        @if(session('error'))
        <div class="mb-6 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            {{ session('error') }}
        </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

            <!-- Left Column: Insights Form -->
            <div class="bg-white dark:bg-gray-800 rounded-lg border-2 border-gray-200 dark:border-gray-700 p-6">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-4">
                    📝 Insights Personalizados
                </h3>
                <p class="text-sm text-gray-600 dark:text-gray-300 mb-6">
                    Escribe tus interpretaciones para cada sección del reporte. Estos textos aparecerán como análisis en los reportes generados.
                </p>

                <!-- Year Selector -->
                <div class="mb-6 p-4 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg border-2 border-indigo-200 dark:border-indigo-700">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <form method="GET" action="{{ route('admin.yearly-report.index') }}" class="flex items-center gap-3">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                📅 Año a editar:
                            </label>
                            <select
                                name="year"
                                data-autosubmit
                                class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:border-indigo-600 dark:bg-gray-700 dark:text-white"
                            >
                                @foreach($years as $year)
                                <option value="{{ $year }}" {{ $year == $selectedYear ? 'selected' : '' }}>
                                    {{ $year }}
                                </option>
                                @endforeach
                            </select>
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                (Editando insights para {{ $selectedYear }})
                            </span>
                        </form>

                        @if(file_exists(storage_path('app/reports/insights.json')))
                        <form method="GET" action="{{ route('admin.yearly-report.load-legacy') }}" class="flex-shrink-0">
                            <input type="hidden" name="year" value="{{ $selectedYear }}">
                            <button
                                type="submit"
                                class="dui-btn dui-btn-warning dui-btn-sm"
                                title="Cargar configuración del archivo insights.json antiguo"
                            >
                                📥 Cargar Config. Antigua
                            </button>
                        </form>
                        @endif
                    </div>
                    @if(file_exists(storage_path('app/reports/insights.json')))
                    <p class="text-xs text-amber-600 dark:text-amber-400">
                        💡 Hay configuración legacy disponible. Usa el botón "Cargar Config. Antigua" para importarla.
                    </p>
                    @endif
                </div>

                <form action="{{ route('admin.yearly-report.save-insights') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="year" value="{{ $selectedYear }}">

                    <!-- Proyecto Insight -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            🚀 Proyecto (Días funcionando)
                        </label>
                        <textarea
                            name="proyecto"
                            rows="3"
                            class="w-full px-3 py-2 border-2 border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:border-indigo-600 dark:bg-gray-700 dark:text-white"
                            placeholder="Tu análisis sobre el tiempo de vida del proyecto..."
                        >{{ $insights['proyecto'] ?? '' }}</textarea>
                    </div>

                    <!-- Comunidad Insight -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            👥 Comunidad (Usuarios y participación)
                        </label>
                        <textarea
                            name="comunidad"
                            rows="3"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md border-2 focus:outline-none focus:border-indigo-600 dark:bg-gray-700 dark:text-white"
                            placeholder="Tu interpretación sobre la comunidad de usuarios..."
                        >{{ $insights['comunidad'] ?? '' }}</textarea>
                    </div>

                    <!-- Publicaciones Insight -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            📝 Publicaciones (Perdidas, encontradas, reencuentros)
                        </label>
                        <textarea
                            name="publicaciones"
                            rows="3"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md border-2 focus:outline-none focus:border-indigo-600 dark:bg-gray-700 dark:text-white"
                            placeholder="Tu análisis de las publicaciones..."
                        >{{ $insights['publicaciones'] ?? '' }}</textarea>
                    </div>

                    <!-- Geografía Insight -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            🗺️ Geografía (Provincias con más publicaciones)
                        </label>
                        <textarea
                            name="geografia"
                            rows="3"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md border-2 focus:outline-none focus:border-indigo-600 dark:bg-gray-700 dark:text-white"
                            placeholder="Tu interpretación de la distribución geográfica..."
                        >{{ $insights['geografia'] ?? '' }}</textarea>
                    </div>

                    <!-- Mascotas Insight -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            🐾 Mascotas (Especies y tiempos de reporte)
                        </label>
                        <textarea
                            name="mascotas"
                            rows="3"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md border-2 focus:outline-none focus:border-indigo-600 dark:bg-gray-700 dark:text-white"
                            placeholder="Tu análisis sobre las mascotas..."
                        >{{ $insights['mascotas'] ?? '' }}</textarea>
                    </div>

                    <!-- Sostenibilidad Insight -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            🛟 Sostenibilidad (Donaciones y calcos)
                        </label>
                        <textarea
                            name="sostenibilidad"
                            rows="3"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md border-2 focus:outline-none focus:border-indigo-600 dark:bg-gray-700 dark:text-white"
                            placeholder="Tu interpretación sobre la sostenibilidad del proyecto..."
                        >{{ $insights['sostenibilidad'] ?? '' }}</textarea>
                    </div>

                    <!-- Cafecitos Recibidos -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            ☕ Cantidad de Cafecitos Recibidos
                        </label>
                        <input
                            type="number"
                            name="cafecitos_recibidos"
                            min="0"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md border-2 focus:outline-none focus:border-indigo-600 dark:bg-gray-700 dark:text-white"
                            placeholder="Ej: 150"
                            value="{{ $insights['cafecitos_recibidos'] ?? '' }}"
                        >
                    </div>

                    <!-- Locales con Calcos -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            🏪 Cantidad de Locales con Calcos
                        </label>
                        <input
                            type="number"
                            name="locales_con_calcos"
                            min="0"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md border-2 focus:outline-none focus:border-indigo-600 dark:bg-gray-700 dark:text-white"
                            placeholder="Ej: 35"
                            value="{{ $insights['locales_con_calcos'] ?? '' }}"
                        >
                    </div>

                    <hr class="border-gray-300 dark:border-gray-600 my-6">

                    <!-- Year Highlights Section -->
                    <div x-data="{
                        highlights: @js($insights['year_highlights'] ?? [])
                    }" x-init="if (highlights.length === 0) highlights = ['']">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            ✨ Highlights del Año (Mejoras Clave)
                        </label>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">
                            Lista las mejoras y logros más importantes del año
                        </p>

                        <template x-for="(highlight, index) in highlights" :key="index">
                            <div class="flex gap-2 mb-2">
                                <input
                                    type="text"
                                    :name="'year_highlights[' + index + ']'"
                                    x-model="highlights[index]"
                                    class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md border-2 focus:outline-none focus:border-indigo-600 dark:bg-gray-700 dark:text-white"
                                    placeholder="Ej: Lanzamiento del sistema de matching automático"
                                >
                                <button
                                    type="button"
                                    @click="highlights.splice(index, 1)"
                                    x-show="highlights.length > 1"
                                    class="dui-btn dui-btn-error dui-btn-sm"
                                >
                                    🗑️
                                </button>
                            </div>
                        </template>

                        <button
                            type="button"
                            @click="highlights.push('')"
                            class="dui-btn dui-btn-success dui-btn-sm mt-2"
                        >
                            ➕ Agregar Highlight
                        </button>
                    </div>

                    <hr class="border-gray-300 dark:border-gray-600 my-6">

                    <!-- Agradecimientos Section -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            🙏 Agradecimientos - Comentario General
                        </label>
                        <textarea
                            name="agradecimientos_comment"
                            rows="3"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md border-2 focus:outline-none focus:border-indigo-600 dark:bg-gray-700 dark:text-white"
                            placeholder="Mensaje de agradecimiento para la sección de sponsors..."
                        >{{ $insights['agradecimientos_comment'] ?? '' }}</textarea>
                    </div>

                    <!-- Sponsors Management -->
                    <div x-data="{
                        sponsors: @js($insights['sponsors'] ?? [])
                    }" x-init="if (sponsors.length === 0) sponsors = [{ name: '', logo: null }]">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            🤝 Sponsors
                        </label>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">
                            Agrega los sponsors con sus logos
                        </p>

                        <template x-for="(sponsor, index) in sponsors" :key="index">
                            <div class="p-4 mb-3 bg-gray-50 dark:bg-gray-700 rounded-md border border-gray-300 dark:border-gray-600">
                                <div class="space-y-3">
                                    <!-- Sponsor Name -->
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">
                                            Nombre del Sponsor
                                        </label>
                                        <input
                                            type="text"
                                            :name="'sponsors[' + index + '][name]'"
                                            x-model="sponsors[index].name"
                                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:border-indigo-600 dark:bg-gray-600 dark:text-white text-sm"
                                            placeholder="Ej: Empresa XYZ"
                                        >
                                    </div>

                                    <!-- Sponsor Logo -->
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">
                                            Logo (imagen)
                                        </label>
                                        <input
                                            type="file"
                                            :name="'sponsors[' + index + '][logo]'"
                                            accept="image/*"
                                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:border-indigo-600 dark:bg-gray-600 dark:text-white text-sm"
                                        >
                                        <input
                                            type="hidden"
                                            :name="'sponsors[' + index + '][existing_logo]'"
                                            :value="sponsors[index].logo || ''"
                                        >
                                        <p x-show="sponsors[index].logo" class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                            Logo actual: <span x-text="sponsors[index].logo"></span>
                                        </p>
                                    </div>

                                    <!-- Remove Button -->
                                    <button
                                        type="button"
                                        @click="sponsors.splice(index, 1)"
                                        x-show="sponsors.length > 1"
                                        class="dui-btn dui-btn-error dui-btn-sm w-full"
                                    >
                                        🗑️ Eliminar Sponsor
                                    </button>
                                </div>
                            </div>
                        </template>

                        <button
                            type="button"
                            @click="sponsors.push({ name: '', logo: null })"
                            class="dui-btn dui-btn-success dui-btn-sm mt-2"
                        >
                            ➕ Agregar Sponsor
                        </button>
                    </div>

                    <button
                        type="submit"
                        class="dui-btn dui-btn-secondary dui-btn-sm w-full"
                    >
                        💾 Guardar Insights
                    </button>
                </form>
            </div>

            <!-- Right Column: Generate Report & Reports List -->
            <div class="space-y-6">

                <!-- Generate Report Form -->
                <div class="bg-white dark:bg-gray-800 rounded-lg border-2 border-gray-200 dark:border-gray-700 p-6">
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">
                        🎉 Generar Reporte
                    </h3>

                    <form action="{{ route('admin.yearly-report.generate') }}" method="POST" class="space-y-4">
                        @csrf

                        <!-- Year Selection -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Año
                            </label>
                            <select
                                name="year"
                                required
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md border-2 focus:outline-none focus:border-indigo-600 dark:bg-gray-700 dark:text-white"
                            >
                                @foreach($years as $year)
                                <option value="{{ $year }}" {{ $year == now()->year ? 'selected' : '' }}>
                                    {{ $year }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Format Selection -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Formato
                            </label>
                            <select
                                name="format"
                                required
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md border-2 focus:outline-none focus:border-indigo-600 dark:bg-gray-700 dark:text-white"
                            >
                                <option value="html">HTML (Interactivo con gráficos)</option>
                                <option value="pdf">PDF (Para imprimir)</option>
                            </select>
                        </div>

                        <!-- Use Insights Checkbox -->
                        <div class="flex items-center">
                            <input
                                type="checkbox"
                                name="use_insights"
                                id="use_insights"
                                value="1"
                                checked
                                class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded"
                            >
                            <label for="use_insights" class="ml-2 block text-sm text-gray-700 dark:text-gray-300">
                                Incluir insights personalizados
                            </label>
                        </div>

                        <button
                            type="submit"
                            class="dui-btn dui-btn-success dui-btn-sm w-full"
                        >
                            🚀 Generar Reporte
                        </button>
                    </form>
                </div>

                <!-- Generated Reports List -->
                <div class="bg-white dark:bg-gray-800 rounded-lg border-2 border-gray-200 dark:border-gray-700 p-6">
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">
                        📚 Reportes Generados
                    </h3>

                    @if(empty($reports))
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        No hay reportes generados todavía.
                    </p>
                    @else
                    <div class="space-y-3">
                        @foreach($reports as $report)
                        <div class="p-3 bg-gray-50 dark:bg-gray-700 rounded-md">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $report['filename'] }}
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ number_format($report['size'] / 1024, 2) }} KB •
                                        {{ \Carbon\Carbon::createFromTimestamp($report['modified'])->diffForHumans() }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                @if($report['type'] === 'html' && $report['year'])
                                <a
                                    href="{{ route('yearly-report.public', $report['year']) }}"
                                    target="_blank"
                                    class="text-green-600 hover:text-green-800 dark:text-green-400 text-sm font-medium"
                                    title="Ver reporte público online"
                                >
                                    🌐 Ver Online
                                </a>
                                @endif

                                <a
                                    href="{{ route('admin.yearly-report.download', $report['filename']) }}"
                                    class="text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 text-sm font-medium"
                                >
                                    ⬇️ Descargar
                                </a>

                                @if($report['type'] === 'html' && $report['year'])
                                <button
                                    x-data @click="copyToClipboard(@js(route('yearly-report.public', $report['year'])))"
                                    class="text-blue-600 hover:text-blue-800 dark:text-blue-400 text-sm font-medium"
                                    title="Copiar URL pública"
                                >
                                    📋 Copiar URL
                                </button>
                                @endif

                                <form
                                    action="{{ route('admin.yearly-report.delete', $report['filename']) }}"
                                    method="POST"
                                    data-confirm="¿Estás seguro de eliminar este reporte?"
                                    class="inline"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="text-red-600 hover:text-red-800 dark:text-red-400 text-sm font-medium"
                                    >
                                        🗑️ Eliminar
                                    </button>
                                </form>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <script @cspNonce>
                    function copyToClipboard(text) {
                        navigator.clipboard.writeText(text).then(function() {
                            alert('URL copiada al portapapeles: ' + text);
                        }, function(err) {
                            console.error('Error al copiar: ', err);
                        });
                    }
                    </script>
                    @endif
                </div>

            </div>

        </div>

    </div>
</div>
@endsection
