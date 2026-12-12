@include('dashboard._stats')

<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <x-dashboard.panel
        class="lg:col-span-2"
        title="Cola de trabajo"
        subtitle="Formularios que el proceso automático todavía no convirtió en publicación">
        <x-slot:action>
            <a href="{{ route('admin.submissions.index') }}" class="dui-btn dui-btn-ghost dui-btn-xs">Ver todos</a>
        </x-slot:action>

        @if ($queue === [])
            <x-dashboard.empty
                icon="inbox"
                title="No hay formularios pendientes"
                description="Todo lo recibido ya se procesó." />
        @else
            <div class="overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Referencia</th>
                            <th>Espera</th>
                            <th>Intentos</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($queue as $item)
                            <tr>
                                <td>
                                    <span @class([
                                        'dui-badge dui-badge-sm',
                                        'dui-badge-error' => $item['tone'] === 'error',
                                        'dui-badge-success' => $item['tone'] === 'success',
                                        'dui-badge-info' => $item['tone'] === 'info',
                                        'dui-badge-secondary' => $item['tone'] === 'secondary',
                                        'dui-badge-ghost' => $item['tone'] === 'neutral',
                                    ])>{{ $item['type'] }}</span>
                                </td>
                                <td class="font-mono text-xs">{{ $item['reference'] }}</td>
                                <td class="text-base-content/60">{{ $item['wait'] }}</td>
                                <td>
                                    @if ($item['stuck'])
                                        <span class="dui-badge dui-badge-error dui-badge-sm">{{ $item['attempts'] }}</span>
                                    @else
                                        <span class="text-base-content/60">{{ $item['attempts'] }}</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <a href="{{ $item['url'] }}" class="dui-btn dui-btn-primary dui-btn-xs">Revisar</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Accesos rápidos">
        <div class="flex flex-col gap-3">
            @can('view pet')
                <x-dashboard.action-tile
                    title="Triage de mascotas"
                    description="Publicaciones con datos incompletos"
                    icon="paw"
                    tone="warning"
                    :href="route('admin.pets.triage.index')" />
            @endcan

            @can('view reunited')
                <x-dashboard.action-tile
                    title="Reencuentros"
                    description="Formularios a confirmar"
                    icon="heart"
                    tone="success"
                    :href="route('admin.reunited.index')" />
            @endcan

            @can('view form submissions')
                <x-dashboard.action-tile
                    title="Avistamientos rápidos"
                    description="Reportes a vincular"
                    icon="eye"
                    tone="info"
                    :href="route('admin.quick-sightings.index')" />
            @endcan

            @can('view dashboard')
                <x-dashboard.action-tile
                    title="Usuarios"
                    description="Buscar y gestionar cuentas"
                    icon="users"
                    tone="secondary"
                    :href="route('admin.users.index')" />
            @endcan
        </div>
    </x-dashboard.panel>
</div>

<div class="grid grid-cols-1 gap-4 @can('view system activity') lg:grid-cols-2 @endcan">
    <x-dashboard.panel
        title="Recordatorios por enviar"
        subtitle="Publicaciones vencidas que todavía no recibieron aviso">
        <x-slot:action>
            <a href="{{ route('admin.expiry-reminders.index') }}?filter=pending" class="dui-btn dui-btn-ghost dui-btn-xs">Ver todas</a>
        </x-slot:action>

        <div class="flex flex-col gap-1">
            @forelse ($expiring as $post)
                <x-dashboard.row icon="clock" :title="$post['title']" :meta="$post['meta']" :href="$post['url']" />
            @empty
                <x-dashboard.empty
                    icon="clock"
                    title="Sin recordatorios pendientes"
                    description="Ninguna publicación vencida en los últimos 15 días espera aviso." />
            @endforelse
        </div>
    </x-dashboard.panel>

    @can('view system activity')
        <x-dashboard.panel title="Actividad reciente" subtitle="Últimas acciones registradas">
            <x-slot:action>
                <a href="{{ route('admin.system.activity.index') }}" class="dui-btn dui-btn-ghost dui-btn-xs">Ver todo</a>
            </x-slot:action>

            <div class="flex flex-col gap-1">
                @forelse ($activity as $entry)
                    <x-dashboard.row icon="pulse" :title="$entry['title']" :meta="$entry['meta']" />
                @empty
                    <x-dashboard.empty icon="pulse" title="Sin actividad registrada" />
                @endforelse
            </div>
        </x-dashboard.panel>
    @endcan
</div>
