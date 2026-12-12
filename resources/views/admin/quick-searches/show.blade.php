@extends('layouts.admin')

@section('title', 'Búsqueda rápida #'.$search->id)

@section('content')
    <div class="container mx-auto max-w-4xl p-6">
        <a href="{{ route('admin.quick-searches.index') }}" class="text-sm text-indigo-600 hover:underline dark:text-indigo-300">← Búsquedas rápidas</a>
        <h1 class="mt-2 text-2xl font-semibold text-gray-900 dark:text-gray-100">“{{ $search->query }}”</h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            {{ $search->user?->name }} · {{ $search->created_at->format('d/m/Y H:i') }} · {{ $search->latency_ms }} ms
            · {{ $search->fallback ? 'simplificada' : ($search->charged ? 'interpretada' : 'en caché') }}
        </p>

        <div class="mt-6 grid gap-6 md:grid-cols-2">
            <section class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                <h2 class="text-sm font-semibold uppercase text-gray-500 dark:text-gray-400">Interpretación</h2>
                <pre class="mt-2 overflow-x-auto whitespace-pre-wrap text-xs text-gray-800 dark:text-gray-200">{{ json_encode($search->parsed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                @if ($search->image_attributes)
                    <h3 class="mt-4 text-sm font-semibold uppercase text-gray-500 dark:text-gray-400">De la foto</h3>
                    <pre class="mt-2 overflow-x-auto whitespace-pre-wrap text-xs text-gray-800 dark:text-gray-200">{{ json_encode($search->image_attributes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                @endif
            </section>

            <section class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                <h2 class="text-sm font-semibold uppercase text-gray-500 dark:text-gray-400">Lugar</h2>
                <p class="mt-2 text-sm text-gray-800 dark:text-gray-200">
                    @if ($search->center_lat !== null)
                        {{ $search->place_label }} ({{ $search->center_lat }}, {{ $search->center_lng }}) · radio {{ $search->radius_km }} km
                    @else
                        Sin lugar
                    @endif
                </p>
                <h2 class="mt-4 text-sm font-semibold uppercase text-gray-500 dark:text-gray-400">Valoraciones</h2>
                @if ($ratings->isEmpty())
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Sin valoraciones.</p>
                @else
                    <ul class="mt-2 space-y-1 text-sm text-gray-800 dark:text-gray-200">
                        @foreach ($ratings as $key => $value)
                            <li>{{ $value > 0 ? '👍' : '👎' }} {{ $key }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <section class="mt-6 rounded-lg bg-white p-4 shadow dark:bg-gray-800">
            <h2 class="text-sm font-semibold uppercase text-gray-500 dark:text-gray-400">Resultados al momento de buscar ({{ $search->results_count }})</h2>
            @if (empty($search->results))
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Sin resultados.</p>
            @else
                <table class="mt-2 min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase text-gray-500 dark:text-gray-400">
                            <th class="py-1">#</th><th class="py-1">Tipo</th><th class="py-1">Post</th><th class="py-1">Mascota</th><th class="py-1 text-right">Puntaje</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-800 dark:divide-gray-700 dark:text-gray-200">
                        @foreach ($search->results as $index => $result)
                            <tr>
                                <td class="py-1">{{ $index + 1 }}</td>
                                <td class="py-1">{{ $result['kind'] }}</td>
                                <td class="py-1">{{ $result['post_id'] }}</td>
                                <td class="py-1">{{ $result['pet_id'] }}</td>
                                <td class="py-1 text-right">{{ number_format($result['score'], 3) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>
@endsection
