@extends('layouts.dashboard')

@section('title', 'Pedidos a la API - Misión Mascota')

@section('heading', 'Pedidos a la API')
@section('subheading', 'Quién llama a MEIDAM-AR, la API pública, el MCP y los webhooks, cuánto tarda y qué falla')

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap items-center gap-2">
        @foreach ($windows as $key => $label)
            <a href="{{ route('admin.system.api.index', ['ventana' => $key, 'superficie' => $surface?->value]) }}" class="dui-btn dui-btn-sm {{ $window === $key ? 'dui-btn-primary' : 'dui-btn-ghost' }}">{{ $label }}</a>
        @endforeach
        <a href="{{ route('admin.system.api.requests') }}" class="dui-btn dui-btn-sm dui-btn-outline ml-auto">Ver todos los pedidos</a>
    </div>

    @unless ($settings->enabled)
        <div class="dui-alert dui-alert-warning text-sm">El registro está apagado: no se guardan pedidos nuevos.</div>
    @endunless

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($surfaces as $row)
            <x-dashboard.panel :title="$row['surface']->label()">
                <div class="flex flex-col gap-2 p-4 text-sm">
                    <p class="text-2xl font-bold">{{ number_format($row['requests'], 0, ',', '.') }} <span class="text-sm font-normal text-base-content/60">pedidos</span></p>
                    <dl class="grid grid-cols-2 gap-x-3 gap-y-1">
                        <dt class="text-base-content/60">p50 / p95</dt>
                        <dd>{{ $row['p50'] ?? '—' }} / {{ $row['p95'] ?? '—' }} ms</dd>
                        <dt class="text-base-content/60">Errores 5xx</dt>
                        <dd @class(['font-semibold text-error' => $row['server_errors'] > 0])>{{ $row['server_errors'] }}</dd>
                        <dt class="text-base-content/60">Errores 4xx</dt>
                        <dd>{{ $row['client_errors'] }}</dd>
                        <dt class="text-base-content/60">Rechazados 401/403</dt>
                        <dd @class(['font-semibold text-warning' => $row['rejected'] > 0])>{{ $row['rejected'] }}</dd>
                        <dt class="text-base-content/60">Frenados 429</dt>
                        <dd>{{ $row['throttled'] }}</dd>
                        <dt class="text-base-content/60">Quienes llamaron</dt>
                        <dd>{{ $row['callers'] }}</dd>
                    </dl>
                    <a href="{{ route('admin.system.api.requests', ['superficie' => $row['surface']->value]) }}" class="dui-link dui-link-primary text-xs">Ver pedidos</a>
                </div>
            </x-dashboard.panel>
        @endforeach
    </div>

    <x-dashboard.panel title="Últimos 30 días" subtitle="Pedidos por día: correctos, 4xx y 5xx. El día de hoy se cuenta en vivo.">
        <x-slot:action>
            <div class="flex flex-wrap gap-1">
                <a href="{{ route('admin.system.api.index', ['ventana' => $window]) }}" class="dui-btn dui-btn-xs {{ $surface === null ? 'dui-btn-primary' : 'dui-btn-ghost' }}">Todas</a>
                @foreach ($surfaces as $row)
                    <a href="{{ route('admin.system.api.index', ['ventana' => $window, 'superficie' => $row['surface']->value]) }}" class="dui-btn dui-btn-xs {{ $surface === $row['surface'] ? 'dui-btn-primary' : 'dui-btn-ghost' }}">{{ $row['surface']->label() }}</a>
                @endforeach
            </div>
        </x-slot:action>
        <div class="p-4">
            <svg viewBox="0 0 {{ $trend->count() * 10 }} 100" preserveAspectRatio="none" class="h-40 w-full" role="img" aria-label="Pedidos por día">
                @foreach ($trend as $index => $day)
                    <g>
                        <title>{{ $day['day']->format('d/m') }}: {{ $day['total'] }} pedidos ({{ $day['client_errors'] }} 4xx, {{ $day['server_errors'] }} 5xx)</title>
                        <rect x="{{ $index * 10 + 1 }}" width="8" y="{{ 100 - $day['total'] / $trendMax * 100 }}" height="{{ $day['ok'] / $trendMax * 100 }}" class="fill-success/70" />
                        <rect x="{{ $index * 10 + 1 }}" width="8" y="{{ 100 - ($day['client_errors'] + $day['server_errors']) / $trendMax * 100 }}" height="{{ $day['client_errors'] / $trendMax * 100 }}" class="fill-warning" />
                        <rect x="{{ $index * 10 + 1 }}" width="8" y="{{ 100 - $day['server_errors'] / $trendMax * 100 }}" height="{{ $day['server_errors'] / $trendMax * 100 }}" class="fill-error" />
                    </g>
                @endforeach
            </svg>
            <div class="mt-2 flex justify-between text-xs text-base-content/60">
                <span>{{ $trend->first()['day']->format('d/m') }}</span>
                <span class="flex gap-3">
                    <span><span class="inline-block h-2 w-2 rounded-sm bg-success/70"></span> correctos</span>
                    <span><span class="inline-block h-2 w-2 rounded-sm bg-warning"></span> 4xx</span>
                    <span><span class="inline-block h-2 w-2 rounded-sm bg-error"></span> 5xx</span>
                    <span>máx. {{ number_format($trendMax, 0, ',', '.') }}/día</span>
                </span>
                <span>hoy</span>
            </div>
        </div>
    </x-dashboard.panel>

    <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
        <x-dashboard.panel title="Rutas más lentas" subtitle="Por tiempo promedio en la ventana elegida">
            @if ($slowest->isEmpty())
                <x-dashboard.empty title="Sin pedidos" />
            @else
                <div class="overflow-x-auto">
                    <table class="dui-table dui-table-sm">
                        <thead><tr><th>Ruta</th><th class="text-right">Pedidos</th><th class="text-right">Prom.</th><th class="text-right">Máx.</th><th class="text-right">5xx</th></tr></thead>
                        <tbody>
                            @foreach ($slowest as $row)
                                <tr>
                                    <td><a href="{{ route('admin.system.api.requests', ['ruta' => $row->route]) }}" class="dui-link font-mono text-xs">{{ $row->route }}</a></td>
                                    <td class="text-right">{{ number_format($row->requests, 0, ',', '.') }}</td>
                                    <td class="text-right">{{ round($row->avg_ms) }} ms</td>
                                    <td class="text-right">{{ $row->max_ms }} ms</td>
                                    <td @class(['text-right', 'text-error font-semibold' => $row->server_errors > 0])>{{ $row->server_errors }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="IPs anónimas con más pedidos" subtitle="Sin clave de socio ni cuenta">
            @if ($noisiest->isEmpty())
                <x-dashboard.empty title="Sin pedidos anónimos" />
            @else
                <div class="overflow-x-auto">
                    <table class="dui-table dui-table-sm">
                        <thead><tr><th>IP</th><th class="text-right">Pedidos</th><th class="text-right">Con error</th><th>Último</th></tr></thead>
                        <tbody>
                            @foreach ($noisiest as $row)
                                <tr>
                                    <td>
                                        @if ($row->ip)
                                            <a href="{{ route('admin.system.api.requests', ['ip' => $row->ip]) }}" class="dui-link font-mono text-xs">{{ $row->ip }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="text-right">{{ number_format($row->requests, 0, ',', '.') }}</td>
                                    <td class="text-right">{{ $row->errors }}</td>
                                    <td class="text-xs text-base-content/60">{{ $row->last_seen->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-dashboard.panel>

        @foreach (['Rechazados (401/403)' => $rejected, 'Frenados por límite (429)' => $throttled] as $title => $rows)
            <x-dashboard.panel :title="$title" subtitle="Por clave de socio cuando la presentó; si no, por IP">
                @if ($rows->isEmpty())
                    <x-dashboard.empty title="Nadie" />
                @else
                    <div class="overflow-x-auto">
                        <table class="dui-table dui-table-sm">
                            <thead><tr><th>Quién</th><th class="text-right">Pedidos</th><th>Último</th></tr></thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <td>
                                            @if ($row['partner'])
                                                <a href="{{ route('admin.system.api.requests', ['socio' => $row['partner']->id]) }}" class="dui-link">{{ $row['partner']->name }}</a>
                                            @elseif ($row['ip'])
                                                <a href="{{ route('admin.system.api.requests', ['ip' => $row['ip']]) }}" class="dui-link font-mono text-xs">{{ $row['ip'] }}</a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="text-right">{{ number_format($row['requests'], 0, ',', '.') }}</td>
                                        <td class="text-xs text-base-content/60">{{ $row['last_seen']->diffForHumans() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-dashboard.panel>
        @endforeach
    </div>

    <form action="{{ route('admin.system.api.settings') }}" method="POST" class="flex flex-col gap-4">
        @csrf
        @method('PUT')

        <x-dashboard.panel title="Ajustes del registro" subtitle="Se guarda cada pedido después de responder, sin demorar a quien llama. Los cuerpos sólo en escrituras y en el MCP, sin claves ni datos de contacto.">
            <div class="flex flex-col gap-4 p-4">
                <x-dashboard.checkbox name="enabled" label="Registro encendido" hint="Apagado, no se guarda ningún pedido nuevo." :checked="$settings->enabled" submit-false />
                <x-dashboard.checkbox name="log_meidam" label="MEIDAM-AR (socios)" :checked="$settings->logMeidam" submit-false />
                <x-dashboard.checkbox name="log_public_api" label="API pública (/api/v1 y rutas inexistentes bajo /api)" :checked="$settings->logPublicApi" submit-false />
                <x-dashboard.checkbox name="log_mcp" label="MCP" :checked="$settings->logMcp" submit-false />
                <x-dashboard.checkbox name="log_webhooks" label="Webhooks entrantes" :checked="$settings->logWebhooks" submit-false />
                <x-dashboard.input name="retention_days" label="Días que se guarda cada pedido" hint="Después queda sólo el resumen diario, sin IPs." type="number" min="1" max="90" required class="w-40" :value="$settings->retentionDays" />
            </div>
        </x-dashboard.panel>

        <div>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar</button>
        </div>
    </form>
@endsection
