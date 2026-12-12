@extends('layouts.dashboard')

@section('title', 'Reporte de teléfono #'.$phoneReport->id.' - Misión Mascota')

@section('heading', 'Reporte de teléfono #'.$phoneReport->id)
@section('subheading', 'Reportado el '.$phoneReport->created_at->format('d/m/Y H:i').' ('.$phoneReport->created_at->diffForHumans().')')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.phone-reports.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver a la lista
        </a>
    </div>

    <x-dashboard.panel title="Información del reporte">
        <dl class="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Teléfono reportado</dt>
                <dd class="mt-1">
                    <p class="font-mono text-lg font-bold">{{ $phoneReport->phone_raw }}</p>
                    <p class="font-mono text-sm text-base-content/40">Normalizado: {{ $phoneReport->phone_normalized }}</p>
                </dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Motivo</dt>
                <dd class="mt-1"><x-ui.phone-report-reason-badge :reason="$phoneReport->reason" /></dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Canal de contacto</dt>
                <dd class="mt-1 text-sm">{{ $phoneReport->channel?->label() ?? 'No especificado' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Fecha/hora del incidente</dt>
                <dd class="mt-1 text-sm">
                    {{ $phoneReport->call_datetime ? $phoneReport->call_datetime->format('d/m/Y H:i') : 'No especificada' }}
                </dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Reportado por</dt>
                <dd class="mt-1 text-sm">
                    @if ($phoneReport->user?->username)
                        <a href="{{ route('user.profile.public', ['username' => $phoneReport->user->username]) }}"
                           target="_blank" rel="noopener" class="font-medium text-primary hover:underline">
                            {{ $phoneReport->user->name }}
                        </a>
                        <span class="block text-xs text-base-content/40">{{ $phoneReport->user->email }}</span>
                    @elseif ($phoneReport->user)
                        <span class="font-medium">{{ $phoneReport->user->name }}</span>
                        <span class="block text-xs text-base-content/40">{{ $phoneReport->user->email }}</span>
                    @else
                        <span class="text-base-content/40">Usuario desconocido</span>
                    @endif
                </dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Fecha del reporte</dt>
                <dd class="mt-1 text-sm">
                    {{ $phoneReport->created_at->format('d/m/Y H:i') }}
                    <span class="text-base-content/40">({{ $phoneReport->created_at->diffForHumans() }})</span>
                </dd>
            </div>

            <div class="sm:col-span-2">
                <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Descripción</dt>
                <dd class="mt-1 whitespace-pre-wrap rounded-lg bg-base-200 p-4 text-sm">{{ $phoneReport->description }}</dd>
            </div>
        </dl>
    </x-dashboard.panel>

    @if ($relatedReports->isNotEmpty())
        <x-dashboard.panel :title="'Otros reportes del mismo número ('.$relatedReports->count().')'"
                           subtitle="Mismo teléfono normalizado, reportado por otras personas">
            <div class="overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Motivo</th>
                            <th class="hidden sm:table-cell">Fecha</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($relatedReports as $related)
                            <tr class="hover">
                                <td class="text-xs text-base-content/50">{{ $related->id }}</td>
                                <td class="text-sm">{{ $related->user?->name ?? 'Desconocido' }}</td>
                                <td><x-ui.phone-report-reason-badge :reason="$related->reason" /></td>
                                <td class="hidden text-xs sm:table-cell">{{ $related->created_at->format('d/m/Y') }}</td>
                                <td>
                                    <div class="flex items-center justify-end">
                                        <a href="{{ route('admin.phone-reports.show', $related) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Ver</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-dashboard.panel>
    @endif

    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('admin.phone-reports.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Volver a la lista</a>

        <form action="{{ route('admin.phone-reports.destroy', $phoneReport) }}" method="POST"
              data-confirm="¿Seguro que querés eliminar este reporte? Esta acción no se puede deshacer.">
            @csrf
            @method('DELETE')
            <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">Eliminar reporte</button>
        </form>
    </div>
@endsection
