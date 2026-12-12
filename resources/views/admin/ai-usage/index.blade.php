@extends('layouts.admin')

@section('title', 'Uso de la API / IA')

@section('content')
    <div class="container mx-auto p-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between mb-6">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Uso de la API pública / IA</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">Estadísticas aproximadas de la API pública y el servidor MCP.</p>
            </div>
            <div class="flex gap-2">
                @foreach([7 => '7 días', 30 => '30 días', 90 => '90 días'] as $value => $label)
                    <a href="{{ route('admin.ai-usage.index', ['days' => $value]) }}"
                       class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors {{ $days === $value ? 'bg-orange-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-orange-50 dark:hover:bg-orange-900/20' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            @foreach([
                ['label' => 'Llamadas totales', 'value' => $totalCalls],
                ['label' => 'API (JSON)', 'value' => $apiCalls],
                ['label' => 'MCP', 'value' => $mcpCalls],
                ['label' => 'Clientes únicos (IP)', 'value' => $uniqueIps],
            ] as $card)
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ $card['label'] }}</div>
                    <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ number_format($card['value']) }}</div>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Llamadas por acción</h2>
                @if($byAction->isEmpty())
                    <p class="text-gray-500 dark:text-gray-400 text-sm">Sin datos en el período.</p>
                @else
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                                <th class="py-2 pr-4 font-medium uppercase text-xs">Canal</th>
                                <th class="py-2 pr-4 font-medium uppercase text-xs">Acción</th>
                                <th class="py-2 font-medium uppercase text-xs text-right">Llamadas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($byAction as $row)
                                <tr class="border-b border-gray-100 dark:border-gray-700/50">
                                    <td class="py-2 pr-4">
                                        <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $row->channel === 'api' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300' : 'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300' }}">
                                            {{ strtoupper($row->channel) }}
                                        </span>
                                    </td>
                                    <td class="py-2 pr-4 text-gray-800 dark:text-gray-200 font-mono">{{ $row->action }}</td>
                                    <td class="py-2 text-right text-gray-900 dark:text-gray-100 font-semibold">{{ number_format($row->total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Filtros más usados</h2>
                @if(empty($topFilters))
                    <p class="text-gray-500 dark:text-gray-400 text-sm">Sin datos en el período.</p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($topFilters as $key => $values)
                            <div>
                                <h3 class="text-xs uppercase font-semibold text-gray-500 dark:text-gray-400 mb-1">{{ $key }}</h3>
                                <ul class="space-y-1">
                                    @foreach($values as $value => $count)
                                        <li class="flex justify-between text-sm text-gray-700 dark:text-gray-300">
                                            <span class="truncate pr-2">{{ $value }}</span>
                                            <span class="font-medium text-gray-900 dark:text-gray-100">{{ number_format($count) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5 mt-8">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Actividad diaria</h2>
            @if($daily->isEmpty())
                <p class="text-gray-500 dark:text-gray-400 text-sm">Sin datos en el período.</p>
            @else
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                            <th class="py-2 pr-4 font-medium uppercase text-xs">Día</th>
                            <th class="py-2 pr-4 font-medium uppercase text-xs text-right">API</th>
                            <th class="py-2 pr-4 font-medium uppercase text-xs text-right">MCP</th>
                            <th class="py-2 font-medium uppercase text-xs text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($daily as $day => $counts)
                            <tr class="border-b border-gray-100 dark:border-gray-700/50">
                                <td class="py-2 pr-4 text-gray-800 dark:text-gray-200">{{ $day }}</td>
                                <td class="py-2 pr-4 text-right text-gray-700 dark:text-gray-300">{{ number_format($counts['api']) }}</td>
                                <td class="py-2 pr-4 text-right text-gray-700 dark:text-gray-300">{{ number_format($counts['mcp']) }}</td>
                                <td class="py-2 text-right text-gray-900 dark:text-gray-100 font-semibold">{{ number_format($counts['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5 mt-8">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Búsquedas por coincidencia de agentes</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                {{ number_format($matchSearches) }} en el período, {{ number_format($matchSearchesWithResults) }} con resultados. Se guardan {{ config('biz.agent_search.log_days') }} días, sin datos de contacto y con coordenadas redondeadas.
                @unless(config('biz.agent_search.enabled'))
                    <span class="font-medium text-amber-600 dark:text-amber-400">Apagado (BIZ_AGENT_SEARCH_ENABLED).</span>
                @endunless
            </p>
            @if($recentMatches->isEmpty())
                <p class="text-gray-500 dark:text-gray-400 text-sm">Sin búsquedas en el período.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                                <th class="py-2 pr-4 font-medium uppercase text-xs">Fecha</th>
                                <th class="py-2 pr-4 font-medium uppercase text-xs">Canal</th>
                                <th class="py-2 pr-4 font-medium uppercase text-xs">Consulta</th>
                                <th class="py-2 pr-4 font-medium uppercase text-xs text-right">Resultados</th>
                                <th class="py-2 pr-4 font-medium uppercase text-xs text-right">Mejor</th>
                                <th class="py-2 font-medium uppercase text-xs">Agente</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentMatches as $match)
                                <tr class="border-b border-gray-100 dark:border-gray-700/50 align-top">
                                    <td class="py-2 pr-4 whitespace-nowrap text-gray-800 dark:text-gray-200">{{ $match['at'] }}</td>
                                    <td class="py-2 pr-4 uppercase text-gray-700 dark:text-gray-300">{{ $match['channel'] }}</td>
                                    <td class="py-2 pr-4 text-gray-700 dark:text-gray-300">{{ $match['summary'] }}</td>
                                    <td class="py-2 pr-4 text-right text-gray-900 dark:text-gray-100">{{ $match['results'] }}</td>
                                    <td class="py-2 pr-4 text-right text-gray-900 dark:text-gray-100">{{ $match['top_score'] ?? '—' }}</td>
                                    <td class="py-2 max-w-xs truncate text-gray-500 dark:text-gray-400" title="{{ $match['user_agent'] }}">{{ $match['user_agent'] ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
