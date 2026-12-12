@extends('layouts.admin')

@section('title', 'Búsquedas por foto')

@section('content')
    <div class="container mx-auto p-6">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Búsquedas por foto <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 align-middle text-xs font-bold uppercase text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">Beta</span></h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Lo que buscaron las personas con sus fotos y qué les devolvimos. Las búsquedas con pocas coincidencias son las que prometimos seguir: podés avisarle a la persona por las notificaciones de su cuenta.
            </p>
        </div>

        <div class="mb-6">
            @include('admin._flash')
        </div>

        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach([
                ['label' => 'Búsquedas', 'value' => number_format($stats['total'])],
                ['label' => 'Completadas este mes', 'value' => number_format($stats['month'])],
                ['label' => 'Con pocas coincidencias', 'value' => number_format($stats['few'])],
                ['label' => 'Costo de IA (USD)', 'value' => number_format($stats['cost'], 4)],
            ] as $card)
                <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ $card['label'] }}</div>
                    <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $card['value'] }}</div>
                </div>
            @endforeach
        </div>

        <div class="mb-4 flex gap-2 text-sm">
            <a href="{{ route('admin.photo-lookups.index') }}"
               @class(['rounded-full px-3 py-1', 'bg-indigo-600 text-white' => ! $onlyFew, 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' => $onlyFew])>Todas</a>
            <a href="{{ route('admin.photo-lookups.index', ['pocas' => 1]) }}"
               @class(['rounded-full px-3 py-1', 'bg-indigo-600 text-white' => $onlyFew, 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' => ! $onlyFew])>Pocas coincidencias</a>
        </div>

        <div class="overflow-x-auto rounded-lg bg-white shadow dark:bg-gray-800">
            @if ($lookups->isEmpty())
                <p class="p-6 text-sm text-gray-500 dark:text-gray-400">Todavía no hay búsquedas.</p>
            @else
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-700 dark:text-gray-400">
                            <th class="px-4 py-2 text-xs font-medium uppercase">Cuándo</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Persona</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Fotos</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Datos</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Estado</th>
                            <th class="px-4 py-2 text-right text-xs font-medium uppercase">Resultados</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach ($lookups as $lookup)
                            <tr class="align-top text-gray-800 dark:text-gray-200">
                                <td class="whitespace-nowrap px-4 py-3">{{ $lookup->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    {{ $lookup->user?->name }}
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $lookup->user?->email }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($lookup->hasImages())
                                        <div class="flex gap-1">
                                            @foreach ($lookup->images as $index => $path)
                                                <img src="{{ route('photo-lookup.image', [$lookup, $index]) }}" alt="" loading="lazy" class="h-12 w-12 rounded object-cover">
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">Eliminadas</span>
                                    @endif
                                </td>
                                <td class="max-w-xs px-4 py-3">
                                    {{ $lookup->species->label() }} · {{ $lookup->gender === \App\Utils\Enums\Gender::MALE ? 'Macho' : 'Hembra' }}
                                    @if ($lookup->description)
                                        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::limit($lookup->description, 160) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    {{ $lookup->status->label() }}
                                    @if ($lookup->error)
                                        <div class="mt-1 text-xs text-red-600 dark:text-red-400">{{ \Illuminate\Support\Str::limit($lookup->error, 120) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('photo-lookup.show', $lookup) }}" class="font-semibold text-indigo-600 hover:underline dark:text-indigo-300">{{ $lookup->results_count }}</a>
                                    @if ($lookup->hasFewResults())
                                        <div class="text-xs text-amber-700 dark:text-amber-300">pocas</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($lookup->notified_at)
                                        <span class="text-xs text-gray-500 dark:text-gray-400">Avisado {{ $lookup->notified_at->format('d/m') }}</span>
                                    @elseif ($lookup->status === \App\Enums\PhotoLookupStatus::Completed)
                                        <form method="POST" action="{{ route('admin.photo-lookups.notify', $lookup) }}" class="flex flex-col gap-1">
                                            @csrf
                                            <input type="text" name="message" maxlength="500" placeholder="Mensaje (opcional)"
                                                   class="w-48 rounded-md border-gray-300 text-xs dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                                            <button type="submit" class="rounded-md bg-indigo-600 px-3 py-1 text-xs font-medium text-white hover:bg-indigo-700">Notificar</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="mt-4">
            {{ $lookups->links() }}
        </div>
    </div>
@endsection
