@extends('layouts.admin')

@section('title', 'Caminatas solidarias')

@section('content')
    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Caminatas solidarias</h1>
                <p class="mt-2 text-gray-600 dark:text-gray-300">
                    Quiénes se anotaron para caminar, por zona. Una zona con {{ $minGroup }} o más personas está lista para organizar.
                </p>
            </div>
            <a href="{{ route('admin.search-walks.export', request()->query()) }}" class="dui-btn dui-btn-sm">Exportar CSV</a>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-lg bg-red-100 dark:bg-red-900 px-4 py-3 text-red-800 dark:text-red-100">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="GET" action="{{ route('admin.search-walks.index') }}" class="mb-6 flex flex-wrap items-end gap-3 rounded-lg bg-white dark:bg-gray-800 shadow p-4">
            @if ($filters['zone'])
                <input type="hidden" name="zone" value="{{ $filters['zone'] }}">
            @endif
            <label class="block">
                <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tipo</span>
                <select name="type" class="mt-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                    <option value="">Todos</option>
                    <option value="lost" @selected($filters['type'] === 'lost')>Perdidos</option>
                    <option value="found" @selected($filters['type'] === 'found')>Encontrados</option>
                    <option value="volunteer" @selected($filters['type'] === 'volunteer')>Vecinos</option>
                </select>
            </label>
            <label class="block">
                <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">Especie</span>
                <select name="species" class="mt-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                    <option value="">Todas</option>
                    @foreach ($species as $option)
                        <option value="{{ $option->value }}" @selected($filters['species'] === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">Estado del caso</span>
                <select name="status" class="mt-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                    @foreach ($statuses as $option)
                        <option value="{{ $option->value }}" @selected($filters['status'] === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                    <option value="all" @selected($filters['status'] === 'all')>Todos</option>
                </select>
            </label>
            <button type="submit" class="dui-btn dui-btn-success dui-btn-sm">Filtrar</button>
            <p class="w-full text-xs text-gray-500 dark:text-gray-400">El estado aplica a los casos; los vecinos sin caso siempre se listan, salvo al filtrar por especie.</p>
        </form>

        <div class="mb-8 bg-white dark:bg-gray-800 rounded-lg shadow overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Zona</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Personas</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Perdidos · Encontrados · Vecinos</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">En Red Local</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Último anotado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($groups as $group)
                        <tr @class(['bg-emerald-50 dark:bg-emerald-950/40' => $group['ready'], 'ring-2 ring-inset ring-orange-400' => $filters['zone'] === $group['key']])>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.search-walks.index', [...request()->except('page', 'zone'), 'zone' => $group['key']]) }}" class="font-medium text-gray-900 dark:text-white hover:underline">{{ $group['label'] }}</a>
                                @if ($group['source'] === 'catalog')
                                    <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">catálogo</span>
                                @elseif ($group['source'] === 'text')
                                    <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">texto libre</span>
                                @endif
                                @if ($group['ready'])
                                    <span class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200">lista para organizar</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-900 dark:text-white font-semibold">{{ $group['people'] }}</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $group['lost'] }} · {{ $group['found'] }} · {{ $group['volunteers'] }}</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $group['in_network'] }}/{{ $group['people'] }}</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $group['latest']->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">Nadie se anotó con estos filtros.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white">
                Personas
                @if ($filters['zone'])
                    en {{ $zoneLabel ?? 'esta zona' }}
                @endif
                <span class="text-gray-500 dark:text-gray-400 font-normal">({{ $people->total() }})</span>
            </h2>
            @if ($filters['zone'])
                <a href="{{ route('admin.search-walks.index', request()->except('page', 'zone')) }}" class="text-sm text-green-600 hover:text-green-700">Ver todas las zonas</a>
            @endif
        </div>

        @if (session('success'))
            <div class="mb-6 rounded-lg bg-green-100 dark:bg-green-900 px-4 py-3 text-green-800 dark:text-green-100">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Persona</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Motivos</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Zona</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Red Local</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Anotado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($people as $person)
                        <tr class="align-top">
                            <td class="px-4 py-3 text-sm">
                                @if ($person['user_id'] && $person['email'] && auth()->user()->can('view dashboard'))
                                    <a href="{{ route('admin.users.index', ['search' => $person['email']]) }}" class="block font-medium text-gray-900 dark:text-white hover:underline">{{ $person['name'] ?? 'Sin nombre' }}</a>
                                @else
                                    <span class="block font-medium text-gray-900 dark:text-white">{{ $person['name'] ?? 'Sin nombre' }}</span>
                                @endif
                                @if ($person['user_id'])
                                    @can('track users')
                                        <a href="{{ route('admin.users.activity', $person['user_id']) }}" class="text-xs text-green-600 hover:text-green-700">Ver actividad</a>
                                    @endcan
                                @else
                                    <span class="text-xs text-gray-400">sin cuenta</span>
                                @endif
                                @if ($person['email'])
                                    <a href="mailto:{{ $person['email'] }}" class="block text-gray-500 dark:text-gray-400 hover:underline">{{ $person['email'] }}</a>
                                @endif
                                @if ($person['phone'])
                                    <span class="block text-gray-500 dark:text-gray-400">{{ $person['phone'] }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <ul class="space-y-1">
                                    @foreach ($person['reasons'] as $reason)
                                        <li class="text-gray-700 dark:text-gray-200">
                                            {{ $reason['label'] }}
                                            @if ($reason['pet'])
                                                <a href="{{ route('pet.profile', $reason['pet']->id) }}" target="_blank" class="text-green-600 hover:text-green-700">{{ $reason['pet']->reference() }}</a>
                                                <span class="text-gray-500 dark:text-gray-400">{{ $reason['pet']->name }}</span>
                                            @endif
                                            @if ($reason['status'] && $reason['status'] !== \App\Utils\Enums\PostStatus::ACTIVE)
                                                <span class="dui-badge dui-badge-sm {{ $reason['status']->badgeClass() }}">{{ $reason['status']->label() }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">
                                <span class="block">{{ $person['group']['label'] }}</span>
                                @if ($person['location'])
                                    <span class="block text-xs text-gray-500 dark:text-gray-400">{{ collect([$person['location']->zone, $person['location']->city])->filter()->implode(', ') }}</span>
                                    @unless ($person['location']->hasCoordinates())
                                        <span class="block text-xs text-amber-600 dark:text-amber-400">sin coordenadas</span>
                                    @endunless
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm">
                                @if ($person['network'])
                                    <a href="{{ route('admin.local-networks.show', $person['network']) }}" class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800 hover:underline dark:bg-emerald-900/60 dark:text-emerald-200">{{ $person['network']->name }}</a>
                                @elseif ($person['case_pet'])
                                    <form method="POST" action="{{ route('admin.local-networks.from-case') }}">
                                        @csrf
                                        <input type="hidden" name="mmn" value="{{ $person['case_pet']->reference() }}">
                                        <button type="submit" class="text-green-600 hover:text-green-700 text-xs font-medium">Crear Red Local desde este caso</button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $person['opted_in_at']->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">Nadie se anotó con estos filtros.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $people->links() }}
        </div>
    </div>
@endsection
