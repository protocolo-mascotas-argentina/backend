@extends('layouts.dashboard')

@section('title', 'Registro de pedidos a la API - Misión Mascota')

@section('heading', 'Registro de pedidos a la API')
@section('subheading', 'Cada pedido de los últimos '.$retentionDays.' días, con los rechazados y los que fallaron')

@section('content')
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.system.api.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Resumen</a>
        @if ($partner)
            <a href="{{ route('admin.exchange-partners.show', $partner) }}" class="dui-btn dui-btn-ghost dui-btn-sm">Ficha de {{ $partner->name }}</a>
        @endif
    </div>

    @if ($callerSummary)
        <x-dashboard.panel :title="$partner ? 'Socio: '.$partner->name : 'IP: '.$filters['ip']" subtitle="Lo que hizo en el período guardado, con los filtros aplicados">
            <div class="flex flex-wrap gap-6 p-4 text-sm">
                <div><p class="text-2xl font-bold">{{ number_format($callerSummary['total'], 0, ',', '.') }}</p><p class="text-base-content/60">pedidos</p></div>
                @foreach ($callerSummary['by_class'] as $class => $total)
                    <div><p @class(['text-2xl font-bold', 'text-error' => $class === '5xx', 'text-warning' => $class === '4xx'])>{{ number_format($total, 0, ',', '.') }}</p><p class="text-base-content/60">{{ $class }}</p></div>
                @endforeach
                <div><p class="text-2xl font-bold">{{ $callerSummary['avg_ms'] }} ms</p><p class="text-base-content/60">promedio</p></div>
                @if ($callerSummary['first_seen'])
                    <div><p class="font-semibold">{{ $callerSummary['first_seen']->format('d/m/Y H:i') }} → {{ $callerSummary['last_seen']->format('d/m/Y H:i') }}</p><p class="text-base-content/60">primer y último pedido</p></div>
                @endif
            </div>
        </x-dashboard.panel>
    @endif

    <x-dashboard.panel title="Filtros">
        <form method="GET" action="{{ route('admin.system.api.requests') }}" class="grid grid-cols-2 gap-3 p-4 md:grid-cols-4 xl:grid-cols-8">
            <x-dashboard.select name="superficie" label="Superficie" placeholder="Todas" :selected="$filters['surface']?->value">
                @foreach ($surfaces as $option)
                    <option value="{{ $option->value }}" @selected($filters['surface'] === $option)>{{ $option->label() }}</option>
                @endforeach
            </x-dashboard.select>
            <x-dashboard.input name="ruta" label="Ruta" placeholder="meidam.cases.index o unmatched" :value="$filters['route']" />
            <x-dashboard.select name="clase" label="Resultado" placeholder="Todos" :selected="$filters['status_class']" :options="['2xx' => '2xx', '3xx' => '3xx', '4xx' => '4xx', '5xx' => '5xx']" />
            <x-dashboard.input name="estado" label="Código" type="number" min="100" max="599" :value="$filters['status']" />
            <x-dashboard.input name="ip" label="IP" :value="$filters['ip']" />
            <x-dashboard.input name="desde" label="Desde" type="date" :value="$filters['from']?->toDateString()" />
            <x-dashboard.input name="hasta" label="Hasta" type="date" :value="$filters['to']?->toDateString()" />
            @if ($filters['partner'])
                <input type="hidden" name="socio" value="{{ $filters['partner'] }}">
            @endif
            @if ($filters['user'])
                <input type="hidden" name="usuario" value="{{ $filters['user'] }}">
            @endif
            <div class="flex items-end gap-2">
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Filtrar</button>
                <a href="{{ route('admin.system.api.requests') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
            </div>
        </form>
    </x-dashboard.panel>

    <x-dashboard.panel>
        @if ($requests->isEmpty())
            <x-dashboard.empty title="Sin pedidos" description="Nada coincide con estos filtros en el período guardado." />
        @else
            <div class="overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr><th>Cuándo</th><th>Superficie</th><th>Pedido</th><th class="text-right">Estado</th><th class="text-right">Tiempo</th><th>Quién</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($requests as $row)
                            <tr>
                                <td class="whitespace-nowrap text-xs" title="{{ $row->created_at }}">{{ $row->created_at->format('d/m H:i:s') }}</td>
                                <td class="text-xs">{{ $row->surface->label() }}</td>
                                <td>
                                    <span class="font-mono text-xs"><span class="font-semibold">{{ $row->method }}</span> /{{ $row->path }}</span>
                                    @if ($row->operation)
                                        <span class="dui-badge dui-badge-ghost dui-badge-sm font-mono">{{ $row->operation }}</span>
                                    @endif
                                    @unless ($row->route)
                                        <span class="dui-badge dui-badge-warning dui-badge-sm">sin ruta</span>
                                    @endunless
                                </td>
                                <td @class(['text-right font-mono text-xs', 'text-error font-semibold' => $row->status >= 500, 'text-warning' => $row->status >= 400 && $row->status < 500])>{{ $row->status }}</td>
                                <td class="text-right text-xs">{{ $row->duration_ms }} ms</td>
                                <td class="text-xs">
                                    @if ($row->exchangePartner)
                                        <a href="{{ route('admin.system.api.requests', ['socio' => $row->exchange_partner_id]) }}" class="dui-link">{{ $row->exchangePartner->name }}</a>
                                    @elseif ($row->user)
                                        <a href="{{ route('admin.system.api.requests', ['usuario' => $row->user_id]) }}" class="dui-link">{{ $row->user->name }}</a>
                                    @elseif ($row->ip)
                                        <a href="{{ route('admin.system.api.requests', ['ip' => $row->ip]) }}" class="dui-link font-mono">{{ $row->ip }}</a>
                                    @endif
                                </td>
                                <td><a href="{{ route('admin.system.api.show', $row) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Ver</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $requests->links() }}</div>
        @endif
    </x-dashboard.panel>
@endsection
