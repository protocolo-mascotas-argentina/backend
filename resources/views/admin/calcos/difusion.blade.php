@extends('layouts.dashboard')

@section('title', 'Difusión de calcos - Misión Mascota')

@section('heading', 'Archivos de calcos')
@section('subheading', 'Difusores por zona y locales con calco')

@section('content')
    @include('admin._flash')
    @include('admin.calcos._tabs')

    <div class="grid grid-cols-2 gap-2 text-center sm:grid-cols-4">
        <div class="rounded-lg bg-base-200 p-3"><p class="text-lg font-semibold">{{ $counts['locales'] }}</p><p class="text-xs text-base-content/60">locales registrados</p></div>
        <div class="rounded-lg bg-warning/10 p-3"><p class="text-lg font-semibold">{{ $counts['pendientes'] }}</p><p class="text-xs text-base-content/60">pendientes de agradecer</p></div>
        <div class="rounded-lg bg-base-200 p-3"><p class="text-lg font-semibold">{{ $counts['difusores'] }}</p><p class="text-xs text-base-content/60">difusores</p></div>
        <div class="rounded-lg bg-info/10 p-3"><p class="text-lg font-semibold">{{ $counts['necesitan'] }}</p><p class="text-xs text-base-content/60">necesitan calcos</p></div>
    </div>

    <div class="dui-join">
        <a href="{{ route('admin.calcos.difusion.index') }}" class="dui-btn dui-btn-sm dui-join-item {{ $view === 'locales' ? 'dui-btn-active' : '' }}">Locales</a>
        <a href="{{ route('admin.calcos.difusion.index', ['vista' => 'difusores']) }}" class="dui-btn dui-btn-sm dui-join-item {{ $view === 'difusores' ? 'dui-btn-active' : '' }}">Difusores</a>
    </div>

    @if($view === 'locales')
        <form method="GET" action="{{ route('admin.calcos.difusion.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="search" name="ciudad" value="{{ $filters['ciudad'] ?? '' }}" placeholder="Localidad" class="dui-input dui-input-bordered dui-input-sm w-48">
            <select name="tipo" class="dui-select dui-select-bordered dui-select-sm">
                <option value="">Todos los tipos</option>
                @foreach($types as $type)
                    <option value="{{ $type->value }}" @selected(($filters['tipo'] ?? '') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            <select name="estado" class="dui-select dui-select-bordered dui-select-sm">
                <option value="">Visibles</option>
                <option value="pendientes" @selected(($filters['estado'] ?? '') === 'pendientes')>Pendientes de agradecer</option>
                <option value="duplicados" @selected(($filters['estado'] ?? '') === 'duplicados')>Posibles duplicados</option>
                <option value="ocultos" @selected(($filters['estado'] ?? '') === 'ocultos')>Ocultos</option>
            </select>
            <button type="submit" class="dui-btn dui-btn-sm">Filtrar</button>
        </form>

        <div class="overflow-x-auto rounded-xl border border-base-300">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr><th>Local</th><th>Dónde</th><th>Registró</th><th>Redes / calco</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($venues as $venue)
                        <tr @class(['opacity-50' => $venue->hidden_at])>
                            <td>
                                <p class="font-semibold">{{ $venue->name }}</p>
                                <p class="text-xs text-base-content/60">{{ $venue->type->label() }} · {{ $venue->created_at->format('d/m/Y') }}</p>
                                @if($duplicateKeys->has($venue->dedupe_key))
                                    <span class="dui-badge dui-badge-warning dui-badge-sm">posible duplicado</span>
                                @endif
                            </td>
                            <td>
                                <p>{{ $venue->address }}</p>
                                <p class="text-xs text-base-content/60">{{ $venue->city }}, {{ $venue->province }}</p>
                            </td>
                            <td>
                                <p>{{ $venue->registeredBy?->name ?? 'Cuenta eliminada' }}</p>
                                <p class="text-xs text-base-content/60">{{ $venue->registrant->label() }}</p>
                            </td>
                            <td>
                                <p>{{ $venue->social ?? '—' }}</p>
                                @if($venue->calco_reference)<p class="font-mono text-xs text-base-content/60">{{ $venue->calco_reference }}</p>@endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <form method="POST" action="{{ route('admin.calcos.difusion.venues.thank', $venue) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="dui-btn dui-btn-xs {{ $venue->thanked_at ? 'dui-btn-success' : 'dui-btn-outline' }}">
                                        {{ $venue->thanked_at ? 'Agradecido '.$venue->thanked_at->format('d/m') : 'Marcar agradecido' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.calcos.difusion.venues.hide', $venue) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">{{ $venue->hidden_at ? 'Mostrar' : 'Ocultar' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.calcos.difusion.venues.destroy', $venue) }}" class="inline" data-confirm="¿Eliminar este local?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs text-error">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-base-content/60">No hay locales con este filtro.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $venues->links() }}
    @else
        <form method="GET" action="{{ route('admin.calcos.difusion.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="vista" value="difusores">
            <input type="search" name="ciudad" value="{{ $filters['ciudad'] ?? '' }}" placeholder="Localidad" class="dui-input dui-input-bordered dui-input-sm w-48">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="necesita" value="1" class="dui-checkbox dui-checkbox-sm" @checked($filters['necesita'] ?? false)> Solo quienes necesitan calcos
            </label>
            <button type="submit" class="dui-btn dui-btn-sm">Filtrar</button>
        </form>

        <div class="overflow-x-auto rounded-xl border border-base-300">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr><th>Zona</th><th>Persona</th><th>Contacto</th><th class="text-right">Locales</th><th>Desde</th></tr>
                </thead>
                <tbody>
                    @forelse($difusores as $difusor)
                        <tr>
                            <td>
                                <p class="font-semibold">{{ $difusor->zone }}</p>
                                <p class="text-xs text-base-content/60">{{ $difusor->city }}, {{ $difusor->province }}</p>
                                @if($difusor->needs_calcos)
                                    <span class="dui-badge dui-badge-info dui-badge-sm">necesita calcos</span>
                                @endif
                            </td>
                            <td>{{ $difusor->user->name }}</td>
                            <td>
                                <p>{{ $difusor->user->email }}</p>
                                @if($difusor->phone)<p class="text-xs text-base-content/60">{{ $difusor->phone }}</p>@endif
                            </td>
                            <td class="text-right">{{ $difusor->venues_count }}</td>
                            <td>{{ $difusor->created_at->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-base-content/60">No hay difusores con este filtro.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $difusores->links() }}
    @endif
@endsection
