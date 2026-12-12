@extends('layouts.admin')

@section('title', 'Tiempos de carga de formularios')

@section('content')
    <div class="container mx-auto p-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between mb-6">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Tiempos de carga de formularios</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Cuánto tarda una familia desde que abre el formulario hasta que publica el aviso.
                </p>
                @if($measuringSince)
                    <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">
                        Midiendo desde el {{ $measuringSince->translatedFormat('d/m/Y H:i') }}.
                        @if($clamped)
                            Los envíos anteriores quedan fuera de estas cuentas.
                        @endif
                    </p>
                @endif
            </div>
            <div class="flex gap-2">
                @foreach($periods as $period)
                    <a href="{{ route('admin.form-timing.index', ['days' => $period]) }}"
                       class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors {{ $days === $period ? 'bg-orange-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20' }}">
                        {{ $period }} días
                    </a>
                @endforeach
            </div>
        </div>

        @if($tracked === 0)
            <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-4 mb-8">
                <p class="text-sm text-amber-800 dark:text-amber-300">
                    Todavía no hay formularios con tiempo medido en el período.
                    El reloj arranca cuando se sirve la página del formulario, así que sólo cuentan
                    los envíos posteriores a esta medición.
                </p>
            </div>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400">Mediana</div>
                <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100"><x-duration :seconds="$median" /></div>
                <div class="mt-1 text-xs text-gray-400 dark:text-gray-500">La mitad tarda menos que esto</div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400">Percentil 90</div>
                <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100"><x-duration :seconds="$p90" /></div>
                <div class="mt-1 text-xs text-gray-400 dark:text-gray-500">Los casos más lentos</div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400">Formularios medidos</div>
                <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ number_format($tracked) }}</div>
                <div class="mt-1 text-xs text-gray-400 dark:text-gray-500">
                    {{ $coverage }}% de {{ number_format($total) }} envíos medibles
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400">Extremos</div>
                <div class="mt-1 text-xl font-bold text-gray-900 dark:text-gray-100">
                    <x-duration :seconds="$fastest" /> – <x-duration :seconds="$slowest" />
                </div>
                <div class="mt-1 text-xs text-gray-400 dark:text-gray-500">Más rápido y más lento</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Por tipo de formulario</h2>
                @if(empty($byType))
                    <p class="text-gray-500 dark:text-gray-400 text-sm">Sin datos en el período.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                                    <th class="py-2 pr-4 font-medium uppercase text-xs">Formulario</th>
                                    <th class="py-2 pr-4 font-medium uppercase text-xs text-right">Envíos</th>
                                    <th class="py-2 pr-4 font-medium uppercase text-xs text-right">Mediana</th>
                                    <th class="py-2 font-medium uppercase text-xs text-right">P90</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($byType as $row)
                                    <tr class="border-b border-gray-100 dark:border-gray-700/50">
                                        <td class="py-2 pr-4 text-gray-800 dark:text-gray-200">{{ $row['label'] }}</td>
                                        <td class="py-2 pr-4 text-right text-gray-600 dark:text-gray-400">{{ number_format($row['count']) }}</td>
                                        <td class="py-2 pr-4 text-right font-semibold text-gray-900 dark:text-gray-100"><x-duration :seconds="$row['median']" /></td>
                                        <td class="py-2 text-right text-gray-600 dark:text-gray-400"><x-duration :seconds="$row['p90']" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Por dispositivo</h2>
                @if(empty($byDevice))
                    <p class="text-gray-500 dark:text-gray-400 text-sm">Sin datos en el período.</p>
                @else
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                                <th class="py-2 pr-4 font-medium uppercase text-xs">Dispositivo</th>
                                <th class="py-2 pr-4 font-medium uppercase text-xs text-right">Envíos</th>
                                <th class="py-2 font-medium uppercase text-xs text-right">Mediana</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($byDevice as $row)
                                <tr class="border-b border-gray-100 dark:border-gray-700/50">
                                    <td class="py-2 pr-4 text-gray-800 dark:text-gray-200">{{ $row['label'] }}</td>
                                    <td class="py-2 pr-4 text-right text-gray-600 dark:text-gray-400">{{ number_format($row['count']) }}</td>
                                    <td class="py-2 text-right font-semibold text-gray-900 dark:text-gray-100"><x-duration :seconds="$row['median']" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5 mb-8">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Por paso del asistente</h2>
                <span class="text-xs text-gray-400 dark:text-gray-500">
                    Medido en el navegador · {{ number_format($stepSamples) }} formularios lo reportaron
                </span>
            </div>
            @if(empty($steps))
                <p class="text-gray-500 dark:text-gray-400 text-sm">
                    Sin datos en el período. Sólo los formularios de perdidos y encontrados reportan el tiempo por paso.
                </p>
            @else
                <div class="space-y-3">
                    @foreach($steps as $row)
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="text-gray-700 dark:text-gray-300">{{ $row['label'] }}</span>
                                <span class="text-gray-900 dark:text-gray-100 font-medium">
                                    <x-duration :seconds="$row['median']" />
                                    <span class="text-gray-400 dark:text-gray-500 font-normal">· P90 <x-duration :seconds="$row['p90']" /></span>
                                </span>
                            </div>
                            <div class="h-2 rounded bg-gray-100 dark:bg-gray-700">
                                <div class="h-2 rounded bg-orange-500" style="width: {{ $row['share'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Evolución diaria</h2>
            @if(empty($daily))
                <p class="text-gray-500 dark:text-gray-400 text-sm">Sin datos en el período.</p>
            @else
                <div class="space-y-2">
                    @foreach($daily as $row)
                        <div class="flex items-center gap-3 text-sm">
                            <span class="w-24 shrink-0 text-gray-500 dark:text-gray-400 font-mono text-xs">{{ $row['day'] }}</span>
                            <div class="flex-1 h-2 rounded bg-gray-100 dark:bg-gray-700">
                                <div class="h-2 rounded bg-indigo-500" style="width: {{ $row['share'] }}%"></div>
                            </div>
                            <span class="w-24 shrink-0 text-right text-gray-900 dark:text-gray-100 font-medium"><x-duration :seconds="$row['median']" /></span>
                            <span class="w-16 shrink-0 text-right text-gray-400 dark:text-gray-500 text-xs">{{ $row['count'] }} env.</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
