@extends('layouts.dashboard')

@section('title', 'Mensajes - Misión Mascota')

@section('heading', 'Mensajes')
@section('subheading', 'Bandeja del equipo y conversaciones privadas entre miembros')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            label="Equipo sin responder"
            :value="number_format($stats['pending'], 0, ',', '.')"
            hint="Consultas de miembros"
            icon="inbox"
            :tone="$stats['pending'] > 0 ? 'warning' : 'success'" />

        <x-dashboard.stat
            label="Reportes abiertos"
            :value="number_format($stats['reported'], 0, ',', '.')"
            hint="Mensajes reportados"
            icon="warning"
            :tone="$stats['reported'] > 0 ? 'error' : 'success'" />

        <x-dashboard.stat
            label="Sospechosos"
            :value="number_format($stats['flagged'], 0, ',', '.')"
            hint="Enlaces o dinero, últimos 7 días"
            icon="sparkles"
            tone="secondary" />

        <x-dashboard.stat
            label="Conversaciones"
            :value="number_format($stats['threads'], 0, ',', '.')"
            hint="Total"
            icon="mail"
            tone="primary" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <form method="GET" action="{{ route('admin.messages.index') }}" class="flex flex-col gap-4 p-4 sm:p-5">
            <div class="flex flex-col gap-2 sm:flex-row">
                <label class="dui-input dui-input-bordered dui-input-sm flex flex-1 items-center gap-2">
                    <x-dashboard.icon name="search" class="h-4 w-4 opacity-50" />
                    <input type="search"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Nombre, email, teléfono, Instagram o texto de un mensaje"
                           class="grow border-0 bg-transparent focus:outline-none">
                </label>

                <div class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="filter" value="{{ $filter ?? '' }}">

                    <select name="per_page" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} por página</option>
                        @endforeach
                    </select>

                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Buscar</button>

                    @if ($search || $filter)
                        <a href="{{ route('admin.messages.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.messages.index', array_filter(['search' => $search])) }}"
                   @class(['dui-btn dui-btn-xs', 'dui-btn-primary' => ! $filter, 'dui-btn-ghost' => (bool) $filter])>Todos</a>

                @foreach ($availableFilters as $filterKey => $filterLabel)
                    <a href="{{ route('admin.messages.index', array_filter(['filter' => $filterKey, 'search' => $search])) }}"
                       @class([
                           'dui-btn dui-btn-xs',
                           'dui-btn-primary' => $filter === $filterKey,
                           'dui-btn-ghost' => $filter !== $filterKey,
                       ])>{{ $filterLabel }}</a>
                @endforeach
            </div>
        </form>
    </div>

    <p class="text-sm text-base-content/60">
        {{ number_format($conversations->total(), 0, ',', '.') }} conversaciones
        @if ($search)
            para “{{ $search }}”
        @endif
    </p>

    <div class="dui-card overflow-hidden border border-base-300 bg-base-100 shadow-sm">
        <ul class="divide-y divide-base-300">
            @forelse ($rows as $row)
                <li>
                    <a href="{{ $row->url }}" @class(['flex gap-3 px-4 py-3 transition hover:bg-base-200', 'bg-primary/5' => $row->unread])>
                        @if ($row->thumbnail)
                            <img src="{{ $row->thumbnail }}" alt="" loading="lazy" class="h-12 w-12 shrink-0 rounded-lg border border-base-300 object-cover">
                        @else
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-base-200 text-base-content/50">
                                <x-dashboard.icon :name="$row->conversation->isStaffThread() ? 'inbox' : 'paw'" class="h-5 w-5" />
                            </span>
                        @endif

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span @class(['truncate text-sm', 'font-bold' => $row->unread, 'font-medium' => ! $row->unread])>{{ $row->title }}</span>
                                <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $row->conversation->kind->label() }}</span>
                                @if ($row->conversation->open_reports_count > 0)
                                    <span class="dui-badge dui-badge-error dui-badge-sm">Reportado</span>
                                @endif
                                @if ($row->conversation->latestMessage?->isFlagged())
                                    <span class="dui-badge dui-badge-warning dui-badge-sm">Sospechoso</span>
                                @endif
                                @if ($row->unread)
                                    <span class="dui-badge dui-badge-primary dui-badge-sm">Sin responder</span>
                                @endif
                            </div>
                            @if ($row->context)
                                <p class="truncate text-xs text-base-content/60">{{ $row->context }}</p>
                            @endif
                            <p class="truncate text-sm text-base-content/80">{{ $row->snippet }}</p>
                        </div>

                        <span class="shrink-0 text-xs text-base-content/50" title="{{ $row->lastAt }}">{{ $row->lastAt?->diffForHumans() }}</span>
                    </a>
                </li>
            @empty
                <li>
                    <x-dashboard.empty
                        icon="mail"
                        title="Sin conversaciones"
                        description="Ninguna conversación coincide con la búsqueda o el filtro aplicado." />
                </li>
            @endforelse
        </ul>
    </div>

    @if ($conversations->hasPages())
        <div>
            {{ $conversations->links() }}
        </div>
    @endif
@endsection
