@include('dashboard._stats')

<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <x-dashboard.panel
        class="lg:col-span-2"
        title="Salud del sistema"
        subtitle="Trabajos que fallaron en la cola">
        <x-slot:action>
            <a href="{{ route('admin.system.failed-jobs.index') }}" class="dui-btn dui-btn-ghost dui-btn-xs">Ver todos</a>
        </x-slot:action>

        @if ($queueBacklog !== null)
            <div class="mb-3 flex items-center justify-between rounded-lg bg-base-200 px-3 py-2 text-sm">
                <span class="text-base-content/70">Trabajos en cola</span>
                <span class="font-semibold">{{ $queueBacklog }}</span>
            </div>
        @endif

        @if ($failedJobs === [])
            <x-dashboard.empty
                icon="pulse"
                title="Sin trabajos fallidos"
                description="La cola procesó todo sin errores." />
        @else
            <div class="overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr>
                            <th>Job</th>
                            <th>Cola</th>
                            <th>Falló</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($failedJobs as $job)
                            <tr>
                                <td class="font-mono text-xs">{{ $job['name'] }}</td>
                                <td class="text-base-content/60">{{ $job['queue'] }}</td>
                                <td class="text-base-content/60">{{ $job['failedAt'] }}</td>
                                <td class="text-right">
                                    <a href="{{ $job['url'] }}" class="dui-btn dui-btn-outline dui-btn-xs">Ver</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($failedJobsCount > count($failedJobs))
                <p class="mt-3 text-xs text-base-content/50">
                    Mostrando {{ count($failedJobs) }} de {{ $failedJobsCount }} trabajos fallidos.
                </p>
            @endif
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Motor de matching" subtitle="Umbrales vigentes">
        <div class="flex flex-col gap-4">
            <div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-base-content/70">Umbral de comparación</span>
                    <span class="font-semibold">{{ $matching['comparisonThreshold'] }}</span>
                </div>
                <progress class="dui-progress dui-progress-primary mt-1 w-full"
                          value="{{ $matching['comparisonThreshold'] }}" max="100"></progress>
            </div>

            <div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-base-content/70">Umbral de coincidencia</span>
                    <span class="font-semibold">{{ $matching['matchThreshold'] }}</span>
                </div>
                <progress class="dui-progress dui-progress-secondary mt-1 w-full"
                          value="{{ $matching['matchThreshold'] }}" max="100"></progress>
            </div>

            <div class="dui-stats dui-stats-vertical border border-base-300">
                <div class="dui-stat px-4 py-3">
                    <div class="dui-stat-title text-xs">Comparaciones hoy</div>
                    <div class="dui-stat-value text-2xl">{{ $matching['comparisonsToday'] }}</div>
                    <div class="dui-stat-desc text-xs">{{ $matching['aboveThresholdToday'] }} sobre el umbral de coincidencia</div>
                </div>
            </div>

            <a href="{{ route('admin.matching.index') }}" class="dui-btn dui-btn-outline dui-btn-sm">Ajustar umbrales</a>
        </div>
    </x-dashboard.panel>
</div>

<div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
    <x-dashboard.panel title="Crecimiento" subtitle="Publicaciones nuevas por semana">
        <div class="flex h-40 items-end gap-2">
            @foreach ($growth as $week)
                <div class="flex h-full flex-1 flex-col justify-end" title="{{ $week['label'] }}: {{ $week['value'] }}">
                    <span class="mb-1 text-center text-[10px] text-base-content/50">{{ $week['value'] }}</span>
                    <div class="rounded-t bg-primary" style="height: {{ max($week['percentage'], 2) }}%"></div>
                </div>
            @endforeach
        </div>

        <div class="mt-2 flex gap-2">
            @foreach ($growth as $week)
                <span class="flex-1 text-center text-[10px] text-base-content/40">{{ $week['label'] }}</span>
            @endforeach
        </div>
    </x-dashboard.panel>

    <x-dashboard.panel title="Alertas" subtitle="Requieren atención">
        <div class="flex flex-col gap-1">
            @if ($failedJobsCount > 0)
                <x-dashboard.row
                    icon="warning"
                    :title="$failedJobsCount.' '.($failedJobsCount === 1 ? 'trabajo fallido' : 'trabajos fallidos')"
                    meta="en la cola"
                    badge="Crítico"
                    badge-tone="error"
                    :href="route('admin.system.failed-jobs.index')" />
            @endif


            @if ($failedJobsCount === 0)
                <x-dashboard.empty
                    icon="pulse"
                    title="Sin alertas"
                    description="No hay trabajos fallidos ni órdenes pendientes." />
            @endif
        </div>
    </x-dashboard.panel>
</div>
