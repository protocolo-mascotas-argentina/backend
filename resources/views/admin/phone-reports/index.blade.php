@extends('layouts.dashboard')

@section('title', 'Reportes de teléfonos - Misión Mascota')

@section('heading', 'Reportes de teléfonos')
@section('subheading', 'Números denunciados por estafas, phishing y suplantación de identidad')

@section('content')
    @include('admin._flash')

    @if (session('import_errors'))
        <div class="dui-alert dui-alert-warning">
            <details>
                <summary class="cursor-pointer">Ver errores de importación ({{ count(session('import_errors')) }})</summary>
                <ul class="mt-2 list-inside list-disc text-sm">
                    @foreach (session('import_errors') as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </details>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            label="Reportes"
            :value="number_format($stats['total'], 0, ',', '.')"
            hint="Total recibidos"
            icon="inbox"
            tone="primary" />

        <x-dashboard.stat
            label="Números"
            :value="number_format($stats['numbers'], 0, ',', '.')"
            hint="Distintos, ya normalizados"
            icon="user"
            tone="info" />

        <x-dashboard.stat
            label="Reincidentes"
            :value="number_format($stats['repeated'], 0, ',', '.')"
            hint="Con más de un reporte"
            icon="warning"
            :tone="$stats['repeated'] > 0 ? 'warning' : 'success'" />

        <x-dashboard.stat
            label="Nuevos"
            :value="number_format($stats['recent'], 0, ',', '.')"
            hint="Últimos 7 días"
            icon="sparkles"
            tone="secondary" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <form method="GET" action="{{ route('admin.phone-reports.index') }}" class="flex flex-1 flex-col gap-2 sm:flex-row">
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="dir" value="{{ $direction }}">

                <label class="dui-input dui-input-bordered dui-input-sm flex flex-1 items-center gap-2">
                    <x-dashboard.icon name="search" class="h-4 w-4 opacity-50" />
                    <input type="search" name="search" value="{{ $search ?? '' }}"
                           placeholder="Teléfono o descripción"
                           class="grow border-0 bg-transparent focus:outline-none">
                </label>

                <div class="flex flex-wrap items-center gap-2">
                    <select name="reason" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                        <option value="">Todos los motivos</option>
                        @foreach ($reasons as $reason)
                            <option value="{{ $reason->value }}" @selected($currentReason === $reason)>{{ $reason->label() }}</option>
                        @endforeach
                    </select>

                    <select name="per_page" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} por página</option>
                        @endforeach
                    </select>

                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Filtrar</button>

                    @if ($search || $currentReason)
                        <a href="{{ route('admin.phone-reports.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
                    @endif
                </div>
            </form>

            <a href="{{ route('admin.phone-reports.import.form') }}" class="dui-btn dui-btn-secondary dui-btn-sm">
                Importar CSV
            </a>
        </div>
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300 px-4 py-3 sm:px-5">
            <p class="text-sm text-base-content/60">
                {{ number_format($phoneReports->total(), 0, ',', '.') }} reportes
                @if ($search)
                    para “{{ $search }}”
                @endif
            </p>
            @if ($phoneReports->hasPages())
                <p class="text-xs text-base-content/40">Página {{ $phoneReports->currentPage() }} de {{ $phoneReports->lastPage() }}</p>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <x-dashboard.table-sort column="id" :sort="$sort" :dir="$direction" class="hidden lg:table-cell">ID</x-dashboard.table-sort>
                        <x-dashboard.table-sort column="telefono" :sort="$sort" :dir="$direction">Teléfono</x-dashboard.table-sort>
                        <x-dashboard.table-sort column="motivo" :sort="$sort" :dir="$direction">Motivo</x-dashboard.table-sort>
                        <x-dashboard.table-sort column="canal" :sort="$sort" :dir="$direction" class="hidden lg:table-cell">Canal</x-dashboard.table-sort>
                        <th class="hidden md:table-cell">Usuario</th>
                        <th class="hidden xl:table-cell">Descripción</th>
                        <x-dashboard.table-sort column="fecha" :sort="$sort" :dir="$direction" class="hidden sm:table-cell">Fecha</x-dashboard.table-sort>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($phoneReports as $report)
                        <tr class="hover">
                            <td class="hidden text-xs text-base-content/50 lg:table-cell">{{ $report->id }}</td>

                            <td>
                                <p class="font-mono font-medium">{{ $report->phone_raw }}</p>
                                <p class="font-mono text-xs text-base-content/40">{{ $report->phone_normalized }}</p>
                            </td>

                            <td><x-ui.phone-report-reason-badge :reason="$report->reason" /></td>

                            <td class="hidden text-xs lg:table-cell">{{ $report->channel?->label() ?? '—' }}</td>

                            <td class="hidden text-xs md:table-cell">
                                @if ($report->user?->username)
                                    <a href="{{ route('user.profile.public', ['username' => $report->user->username]) }}"
                                       target="_blank" rel="noopener" class="text-primary hover:underline">
                                        {{ $report->user->name }}
                                    </a>
                                @elseif ($report->user)
                                    {{ $report->user->name }}
                                @else
                                    <span class="text-base-content/30">—</span>
                                @endif
                            </td>

                            <td class="hidden max-w-xs truncate text-xs text-base-content/60 xl:table-cell"
                                title="{{ $report->description }}">
                                {{ Str::limit($report->description, 50) }}
                            </td>

                            <td class="hidden text-xs sm:table-cell" title="{{ $report->created_at }}">
                                {{ $report->created_at->diffForHumans() }}
                            </td>

                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.phone-reports.show', $report) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Ver</a>

                                    <form action="{{ route('admin.phone-reports.destroy', $report) }}" method="POST"
                                          data-confirm="¿Seguro que querés eliminar este reporte?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs text-error">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-dashboard.empty
                                    icon="inbox"
                                    title="Sin reportes"
                                    description="Ningún reporte coincide con la búsqueda o el filtro aplicado." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($phoneReports->hasPages())
        <div>
            {{ $phoneReports->links() }}
        </div>
    @endif
@endsection
