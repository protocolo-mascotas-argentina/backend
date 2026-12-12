@extends('layouts.dashboard')

@section('title', 'Seguimiento de apps - Misión Mascota')

@section('heading', 'Seguimiento de apps')
@section('subheading', 'Instalaciones y suscripciones que reportan los clientes de la app de seguimiento')

@section('content')
    @include('admin._flash')

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <form method="GET" class="flex flex-wrap items-center gap-2 p-4 sm:p-5">
            <label for="days" class="text-sm">Ventana de actividad</label>
            <select id="days" name="days" data-autosubmit
                    class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                @foreach ([7, 30, 60, 90] as $option)
                    <option value="{{ $option }}" @selected($days === $option)>{{ $option }} días</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-3">
        <x-dashboard.stat
            label="Instaladas"
            :value="number_format($metrics['installed_total'])"
            hint="Total histórico"
            icon="grid"
            tone="primary" />

        <x-dashboard.stat
            label="Suscriptas"
            :value="number_format($metrics['subscribed_total'])"
            hint="Total histórico"
            icon="check"
            tone="success" />

        <x-dashboard.stat
            label="Activas"
            :value="number_format($metrics['active_clients'])"
            :hint="'Vistas en los últimos '.$days.' días'"
            icon="pulse"
            tone="info" />

        <x-dashboard.stat
            label="Instaladas activas"
            :value="number_format($metrics['active_installed'])"
            :hint="'Con la app puesta, últimos '.$days.' días'"
            icon="paw"
            tone="secondary" />

        <x-dashboard.stat
            label="Suscriptas activas"
            :value="number_format($metrics['active_subscribed'])"
            :hint="'Con suscripción, últimos '.$days.' días'"
            icon="sparkles"
            tone="warning" />

        <x-dashboard.stat
            label="Con usuario"
            :value="number_format($metrics['linked_users'])"
            hint="Clientes vinculados a una cuenta"
            icon="user"
            tone="info" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300 px-4 py-3 sm:px-5">
            <p class="text-sm text-base-content/60">{{ number_format($clients->total(), 0, ',', '.') }} clientes</p>
            @if ($clients->hasPages())
                <p class="text-xs text-base-content/40">Página {{ $clients->currentPage() }} de {{ $clients->lastPage() }}</p>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Client ID</th>
                        <th>Estado</th>
                        <th class="hidden sm:table-cell">Seguidos</th>
                        <th class="hidden lg:table-cell">Notificaciones</th>
                        <th class="hidden md:table-cell">Usuario</th>
                        <th class="hidden sm:table-cell">Última actividad</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clients as $client)
                        <tr class="hover">
                            <td class="font-mono text-xs">{{ $client->client_id }}</td>

                            <td>
                                <div class="flex flex-wrap gap-1">
                                    @if ($client->is_installed)
                                        <span class="dui-badge dui-badge-success dui-badge-sm">Instalada</span>
                                    @else
                                        <span class="dui-badge dui-badge-ghost dui-badge-sm">No instalada</span>
                                    @endif

                                    @if ($client->is_subscribed)
                                        <span class="dui-badge dui-badge-info dui-badge-sm">Suscripta</span>
                                    @else
                                        <span class="dui-badge dui-badge-ghost dui-badge-sm">Sin suscripción</span>
                                    @endif
                                </div>
                            </td>

                            <td class="hidden font-mono text-xs sm:table-cell">{{ $client->followed_count }}</td>

                            <td class="hidden text-xs lg:table-cell">
                                {{ $client->notifications_enabled ? 'Habilitadas' : 'Deshabilitadas' }}
                            </td>

                            <td class="hidden text-xs md:table-cell">
                                @if ($client->user)
                                    <p class="font-medium">{{ $client->user->name }}</p>
                                    <p class="text-base-content/50">{{ $client->user->email }}</p>
                                @else
                                    <span class="text-base-content/30">Anónimo</span>
                                @endif
                            </td>

                            <td class="hidden text-xs sm:table-cell">{{ $client->last_seen_at?->format('d/m/Y H:i') ?? 'N/D' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-dashboard.empty
                                    icon="grid"
                                    title="Sin clientes"
                                    description="Todavía no se registró ningún cliente de la app de seguimiento." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($clients->hasPages())
        <div>
            {{ $clients->links() }}
        </div>
    @endif
@endsection
