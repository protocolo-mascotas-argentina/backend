@extends('layouts.dashboard')

@section('title', 'IDM - Misión Mascota')

@section('heading', 'IDM')
@section('subheading', 'Identificaciones de Mascota emitidas, sus vigencias y las solicitudes pendientes')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat label="Vigentes" :value="number_format($stats['active'], 0, ',', '.')" hint="Documentos en curso" icon="shopping" tone="success" />
        <x-dashboard.stat label="En gracia" :value="number_format($stats['grace'], 0, ',', '.')" hint="Vencidos hace menos de 30 días" icon="clock" :tone="$stats['grace'] > 0 ? 'warning' : 'success'" />
        <x-dashboard.stat label="Vencidos" :value="number_format($stats['expired'], 0, ',', '.')" hint="Fuera del período de gracia" icon="warning" tone="secondary" />
        <x-dashboard.stat label="Vencen en 30 días" :value="number_format($stats['expiring'], 0, ',', '.')" hint="Se les avisa solos" icon="mail" tone="info" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <form method="GET" action="{{ route('admin.credentials.index') }}" class="flex flex-col gap-4 p-4 sm:p-5">
            <label class="dui-input dui-input-bordered dui-input-sm flex flex-1 items-center gap-2">
                <x-dashboard.icon name="search" class="h-4 w-4 opacity-50" />
                <input type="search" name="search" value="{{ request('search') }}"
                       placeholder="Nombre, IDM 123, token o microchip"
                       class="grow border-0 bg-transparent focus:outline-none">
            </label>

            <div class="flex flex-wrap items-center gap-2">
                <select name="status" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                    <option value="">Todos los estados</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>

                <select name="plan" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                    <option value="">Todos los planes</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->value }}" @selected(request('plan') === $plan->value)>{{ $plan->label() }}</option>
                    @endforeach
                </select>

                <label class="dui-label cursor-pointer gap-2">
                    <input type="checkbox" name="expiring" value="1" class="dui-checkbox dui-checkbox-sm" @checked(request()->boolean('expiring'))>
                    <span class="dui-label-text">Vencen en 30 días</span>
                </label>

                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Filtrar</button>
                <a href="{{ route('admin.credentials.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>IDM</th>
                        <th>Mascota</th>
                        <th>Familia</th>
                        <th>Plan</th>
                        <th>Vence</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($credentials as $credential)
                        <tr>
                            <td class="font-mono">{{ $credential->reference() }}</td>
                            <td>{{ $credential->pet_name }}</td>
                            <td>
                                {{ $credential->contact?->firstname }}
                                <span class="block text-xs opacity-60">{{ $credential->contact?->email }}</span>
                            </td>
                            <td>{{ $credential->plan->label() }}</td>
                            <td>{{ $credential->expires_at?->format('d/m/Y') ?? '—' }}</td>
                            <td><span class="dui-badge {{ $credential->effectiveStatus()->badgeClass() }}">{{ $credential->effectiveStatus()->label() }}</span></td>
                            <td class="text-right">
                                <a href="{{ route('admin.credentials.show', $credential) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Ver</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center opacity-60">Todavía no hay IDM emitidos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4">{{ $credentials->links() }}</div>
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="p-4 sm:p-5">
            <h2 class="text-lg font-semibold">Solicitudes sin emitir</h2>
            <p class="text-sm opacity-70">
                Formularios de IDM que todavía no tienen documento, por ejemplo porque su procesamiento falló.
            </p>

            <div class="mt-4 overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr><th>Solicitud</th><th>Mascota</th><th>Fecha</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingSubmissions as $submission)
                            <tr>
                                <td class="font-mono text-xs">{{ $submission->event_id }}</td>
                                <td>{{ $submission->fromPayload('pet_name') }}</td>
                                <td>{{ $submission->created_at->format('d/m/Y') }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('admin.credentials.issue', $submission) }}" class="flex items-center justify-end gap-2">
                                        @csrf
                                        <button type="submit" class="dui-btn dui-btn-outline dui-btn-xs">Emitir</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center opacity-60">No hay solicitudes pendientes.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
