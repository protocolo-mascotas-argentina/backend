@extends('layouts.admin')

@section('title', 'Búsquedas rápidas')

@section('content')
    <div class="container mx-auto p-6">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Búsquedas rápidas <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 align-middle text-xs font-bold uppercase text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">Beta</span></h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Lo que escribieron las personas (sin datos de contacto), cómo lo interpretó el modelo, cuánto tardó y qué resultados valoraron. Sirve para ajustar el prompt y los pesos.
            </p>
        </div>

        <div class="mb-6">
            @include('admin._flash')
        </div>

        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach([
                ['label' => 'Búsquedas', 'value' => number_format($stats['total'])],
                ['label' => 'Hoy', 'value' => number_format($stats['today'])],
                ['label' => 'Simplificadas', 'value' => number_format($stats['fallback'])],
                ['label' => 'Latencia media (ms)', 'value' => number_format($stats['avg_latency'])],
                ['label' => 'Publicaciones indexadas', 'value' => number_format($stats['documents'])],
                ['label' => 'Con embedding', 'value' => number_format($stats['embedded'])],
                ['label' => 'Costo de IA (USD)', 'value' => number_format($stats['cost'], 4)],
            ] as $card)
                <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ $card['label'] }}</div>
                    <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $card['value'] }}</div>
                </div>
            @endforeach
        </div>

        <form method="POST" action="{{ route('admin.quick-searches.settings') }}" class="mb-8 rounded-lg bg-white p-6 shadow dark:bg-gray-800">
            @csrf
            @method('PUT')
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Ajustes</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Los pesos son relativos: una señal sin dato (sin foto, sin lugar) se deja afuera y el resto se reparte su peso. La foto solo cuenta cuando la búsqueda trae una.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-4 lg:grid-cols-7">
                <label class="block text-sm">
                    <span class="text-gray-700 dark:text-gray-300">Quién la ve</span>
                    <select name="audience" class="mt-1 w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                        <option value="staff" @selected(old('audience', $settings->audience) === 'staff')>Solo staff</option>
                        <option value="verified" @selected(old('audience', $settings->audience) === 'verified')>Cuentas verificadas</option>
                    </select>
                </label>
                @foreach ([
                    'weight_attributes' => ['Rasgos', $settings->weightAttributes],
                    'weight_text' => ['Texto', $settings->weightText],
                    'weight_distance' => ['Distancia', $settings->weightDistance],
                    'weight_recency' => ['Fecha', $settings->weightRecency],
                    'weight_photo' => ['Foto', $settings->weightPhoto],
                    'weight_accessories' => ['Accesorios', $settings->weightAccessories],
                ] as $field => [$label, $value])
                    <label class="block text-sm">
                        <span class="text-gray-700 dark:text-gray-300">{{ $label }}</span>
                        <input type="number" name="{{ $field }}" min="0" max="100" value="{{ old($field, $value) }}" class="mt-1 w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                        @error($field)
                            <span class="text-xs text-red-600 dark:text-red-400">{{ $message }}</span>
                        @enderror
                    </label>
                @endforeach
            </div>
            <button type="submit" class="mt-4 rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Guardar</button>
        </form>

        <div class="overflow-x-auto rounded-lg bg-white shadow dark:bg-gray-800">
            @if ($searches->isEmpty())
                <p class="p-6 text-sm text-gray-500 dark:text-gray-400">Todavía no hay búsquedas.</p>
            @else
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-700 dark:text-gray-400">
                            <th class="px-4 py-2 text-xs font-medium uppercase">Cuándo</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Persona</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Búsqueda</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Estado</th>
                            <th class="px-4 py-2 text-right text-xs font-medium uppercase">Resultados</th>
                            <th class="px-4 py-2 text-right text-xs font-medium uppercase">ms</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach ($searches as $search)
                            <tr class="align-top text-gray-800 dark:text-gray-200">
                                <td class="whitespace-nowrap px-4 py-3">{{ $search->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">{{ $search->user?->name }}</td>
                                <td class="max-w-md px-4 py-3">
                                    <a href="{{ route('admin.quick-searches.show', $search) }}" class="text-indigo-600 hover:underline dark:text-indigo-300">{{ \Illuminate\Support\Str::limit($search->query, 120) }}</a>
                                    @if ($search->usedPhoto())
                                        <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">📷</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($search->fallback)
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">Simplificada</span>
                                    @elseif ($search->charged)
                                        <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800 dark:bg-green-900/40 dark:text-green-200">Interpretada</span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700 dark:bg-gray-700 dark:text-gray-200">En caché</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">{{ $search->results_count }}</td>
                                <td class="px-4 py-3 text-right">{{ $search->latency_ms }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="p-4">{{ $searches->links() }}</div>
            @endif
        </div>
    </div>
@endsection
