@extends('layouts.dashboard')

@section('title', 'Recorridos - Misión Mascota')

@section('heading', 'Recorridos')
@section('subheading', 'Cómo va cada caso con los pasos que le propusimos')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ($stats as $stat)
            <x-dashboard.stat
                :label="$stat['label']"
                :value="$stat['value']"
                :hint="$stat['hint']"
                icon="check"
                :tone="$stat['tone']" />
        @endforeach
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <form method="GET" action="{{ route('admin.journeys.index') }}" class="flex flex-col gap-2 p-4 sm:flex-row sm:p-5">
            <label class="dui-input dui-input-bordered dui-input-sm flex flex-1 items-center gap-2">
                <x-dashboard.icon name="search" class="h-4 w-4 opacity-50" />
                <input type="search" name="buscar" value="{{ $filters['search'] ?? '' }}"
                       placeholder="Número MMN o nombre de la mascota"
                       class="grow border-0 bg-transparent focus:outline-none">
            </label>

            <select name="recorrido" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                <option value="">Todos los recorridos</option>
                @foreach ($personas as $persona)
                    <option value="{{ $persona->value }}" @selected(($filters['persona'] ?? null) === $persona->value)>
                        {{ $persona->label() }}
                    </option>
                @endforeach
            </select>

            <select name="estado" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                <option value="">Cualquier estado</option>
                @foreach ($states as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['state'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Filtrar</button>
            <a href="{{ route('admin.journeys.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
        </form>
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="overflow-x-auto">
            <table class="dui-table dui-table-zebra">
                <thead>
                    <tr>
                        <th>Caso</th>
                        <th>Recorrido</th>
                        <th>Días</th>
                        <th>Avance</th>
                        <th>Vencidos</th>
                        <th>Último avance</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr @class(['bg-error/5' => $row['isStalled']])>
                            <td>
                                <div class="font-bold">MMN {{ $row['mmn'] }}</div>
                                <div class="text-xs text-base-content/60">{{ $row['petName'] }}</div>
                            </td>
                            <td>
                                <span class="dui-badge dui-badge-sm {{ $row['persona']->accent() }}">{{ $row['persona']->label() }}</span>
                                @if ($row['isStalled'])
                                    <span class="dui-badge dui-badge-error dui-badge-sm mt-1">Estancado</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">{{ $row['daysRunning'] ?? '—' }}</td>
                            <td class="min-w-40">
                                <div class="flex items-center gap-2">
                                    <progress class="dui-progress dui-progress-primary w-20" value="{{ $row['percent'] }}" max="100"></progress>
                                    <span class="text-xs text-base-content/70">{{ $row['done'] }}/{{ $row['total'] }}</span>
                                </div>
                            </td>
                            <td>
                                @if ($row['overdue'] > 0)
                                    <span class="dui-badge dui-badge-warning dui-badge-sm">{{ $row['overdue'] }}</span>
                                @else
                                    <span class="text-base-content/40">—</span>
                                @endif
                            </td>
                            <td class="text-xs text-base-content/70">
                                @if ($row['lastDoneAt'])
                                    <div>{{ $row['lastDoneAt']->diffForHumans() }}</div>
                                    <div class="text-base-content/50">{{ Str::limit($row['lastDoneTitle'], 34) }}</div>
                                @else
                                    <span class="text-base-content/40">Sin empezar</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <a href="{{ route('admin.journeys.show', $row['id']) }}" class="dui-btn dui-btn-xs">Ver</a>
                                <a href="{{ $row['caseUrl'] }}" class="dui-btn dui-btn-ghost dui-btn-xs">Aviso</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-base-content/60">
                                No hay recorridos que coincidan con este filtro.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($progresses->hasPages())
            <div class="border-t border-base-300 p-4">
                {{ $progresses->links() }}
            </div>
        @endif
    </div>

    <p class="text-xs text-base-content/50">
        Un caso figura como estancado cuando debe algún paso desde hace {{ $stalledDays }} días o más y no marcó nada en ese tiempo.
    </p>
@endsection
