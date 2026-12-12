@extends('layouts.dashboard')

@section('title', 'Estadísticas de la app - Misión Mascota')

@section('heading', 'Estadísticas de la app')
@section('subheading', 'Lo que los teléfonos cuentan una vez por día. Son estimaciones: los reportes no van firmados.')

@php
    $bar = fn (int|float $v, int|float $max) => $max > 0 ? max(1, (int) round(100 * $v / $max)) : 0;
@endphp

@section('content')
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.mobile-app.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← App móvil</a>
        <a href="{{ route('admin.mobile-app.stats', array_filter(['confiables' => $trusted ? null : 1, 'semana' => request('semana')])) }}" class="dui-btn dui-btn-sm {{ $trusted ? 'dui-btn-primary' : 'dui-btn-outline' }}">
            {{ $trusted ? 'Solo teléfonos confiables' : 'Todos los teléfonos' }}
        </a>
        <span class="text-sm text-base-content/60">Confiables: con constancia del sitio, conocidos en persona por dos teléfonos o con un caso publicado.</span>
    </div>

    @unless ($settings->acceptStats)
        <div class="dui-alert dui-alert-warning">El sitio no está recibiendo estadísticas: se encienden en App móvil → Ajustes.</div>
    @endunless

    {{-- Growth --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-dashboard.stat label="Activos 7 días" :value="$growth['wau']" icon="users" />
        <x-dashboard.stat label="Activos 30 días" :value="$growth['mau']" icon="users" tone="secondary" />
        <x-dashboard.stat label="Nuevos (60 días)" :value="$growth['daily']->sum('fresh')" icon="sparkles" tone="success" />
        <x-dashboard.stat label="Casos en movimiento (última semana)" :value="$spread['weekly']->last()?->cases ?? 0" icon="chart" tone="info" />
    </div>

    <x-dashboard.panel title="Crecimiento" subtitle="Teléfonos activos y nuevos por día, últimos 60 días">
        @php $max = $growth['daily']->max('phones') ?: 0; @endphp
        <div class="flex h-40 items-end gap-px p-4" role="img" aria-label="Teléfonos activos por día">
            @foreach ($growth['daily'] as $d)
                <div class="flex flex-1 flex-col justify-end" title="{{ $d->day }}: {{ $d->phones }} activos, {{ $d->fresh }} nuevos" style="height: {{ $bar($d->phones, $max) }}%">
                    <div class="bg-primary/70" style="height: {{ $d->phones ? round(100 * ($d->phones - $d->fresh) / $d->phones) : 0 }}%"></div>
                    <div class="bg-success flex-1"></div>
                </div>
            @endforeach
        </div>
        <p class="px-4 pb-3 text-xs text-base-content/60"><span class="text-primary">■</span> activos que ya estaban · <span class="text-success">■</span> nuevos</p>

        <div class="grid gap-4 p-4 sm:grid-cols-3">
            <div>
                <h3 class="mb-2 text-sm font-semibold">Vuelven (por semana del primer reporte)</h3>
                <table class="dui-table dui-table-xs">
                    <thead><tr><th>Semana</th><th>Nuevos</th><th>A 7 días</th><th>A 30 días</th></tr></thead>
                    <tbody>
                        @forelse ($growth['cohorts'] as $week => $c)
                            <tr><td>{{ $week }}</td><td>{{ $c['new'] }}</td><td>{{ $c['d7'] === null ? '—' : $c['d7'].'%' }}</td><td>{{ $c['d30'] === null ? '—' : $c['d30'].'%' }}</td></tr>
                        @empty
                            <tr><td colspan="4">Sin datos todavía.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>
                <h3 class="mb-2 text-sm font-semibold">Versiones (7 días)</h3>
                <table class="dui-table dui-table-xs">
                    <tbody>
                        @foreach ($growth['versions'] as $v)<tr><td>{{ $v->version }}</td><td>{{ $v->phones }}</td></tr>@endforeach
                    </tbody>
                </table>
            </div>
            <div>
                <h3 class="mb-2 text-sm font-semibold">Plataformas (7 días)</h3>
                <table class="dui-table dui-table-xs">
                    <tbody>
                        @foreach ($growth['platforms'] as $p)<tr><td>{{ $p->os }}{{ $p->pwa ? ' · instalada' : ' · navegador' }}</td><td>{{ $p->phones }}</td></tr>@endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </x-dashboard.panel>

    {{-- Network --}}
    <x-dashboard.panel title="Red" subtitle="Intercambios por día y por medio, últimos 60 días">
        <div class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-4">
            <x-dashboard.stat label="Personas cruzadas por teléfono y día" :value="$network['peersPerPhone']" icon="users" />
            <x-dashboard.stat label="Con constancia del sitio" :value="$network['att'].'%'" icon="check" tone="success" />
            <x-dashboard.stat label="Conocidos en persona" :value="$network['met'].'%'" icon="check" tone="info" />
            <x-dashboard.stat label="Con un caso publicado" :value="$network['pub'].'%'" icon="check" tone="secondary" />
        </div>
        @php $max = $network['daily']->map(fn ($d) => $d->qr + $d->rtc + $d->file + $d->link)->max() ?: 0; @endphp
        <div class="flex h-32 items-end gap-px px-4" role="img" aria-label="Intercambios por día">
            @foreach ($network['daily'] as $d)
                @php $t = $d->qr + $d->rtc + $d->file + $d->link; @endphp
                <div class="flex flex-1 flex-col justify-end" title="{{ $d->day }}: {{ $d->rtc }} conexión directa, {{ $d->qr }} QR, {{ $d->file }} archivo, {{ $d->link }} enlace" style="height: {{ $bar($t, $max) }}%">
                    @foreach (['rtc' => 'bg-primary', 'qr' => 'bg-secondary', 'file' => 'bg-info', 'link' => 'bg-warning'] as $k => $cls)
                        @if ($t && $d->{$k})<div class="{{ $cls }}" style="height: {{ round(100 * $d->{$k} / $t) }}%"></div>@endif
                    @endforeach
                </div>
            @endforeach
        </div>
        <p class="px-4 py-3 text-xs text-base-content/60"><span class="text-primary">■</span> conexión directa · <span class="text-secondary">■</span> QR · <span class="text-info">■</span> archivo · <span class="text-warning">■</span> enlace</p>
    </x-dashboard.panel>

    {{-- Spread --}}
    <x-dashboard.panel title="Difusión de casos" subtitle="Casos que pasaron de teléfono en teléfono (sin contar importados del sitio ni creados), últimas 12 semanas">
        <div class="grid gap-4 p-4 sm:grid-cols-3">
            <div>
                <h3 class="mb-2 text-sm font-semibold">Por semana</h3>
                <table class="dui-table dui-table-xs">
                    <thead><tr><th>Semana</th><th>Casos</th><th>Llegadas</th><th>Teléfonos</th></tr></thead>
                    <tbody>
                        @forelse ($spread['weekly'] as $w)
                            <tr><td>{{ $w->week }}</td><td>{{ $w->cases }}</td><td>{{ $w->arrivals }}</td><td>{{ $w->phones }}</td></tr>
                        @empty
                            <tr><td colspan="4">Sin datos todavía.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>
                <h3 class="mb-2 text-sm font-semibold">Alcance {{ $spread['week'] ? '('.$spread['week'].')' : '' }}</h3>
                <p class="mb-2 text-xs text-base-content/60">{{ $spread['held'] }} casos activos; en cuántos teléfonos estaba cada uno.</p>
                @php $max = max($spread['buckets'] ?: [0]); @endphp
                @foreach ($spread['buckets'] as $label => $n)
                    <div class="mb-1 flex items-center gap-2 text-sm">
                        <span class="w-14 shrink-0 text-right">{{ $label }}</span>
                        <div class="h-3 bg-primary/70" style="width: {{ $bar($n, $max) }}%"></div>
                        <span>{{ $n }}</span>
                    </div>
                @endforeach
                <p class="mt-3 text-sm">
                    @if ($spread['toTen'] !== null)
                        Mediana para llegar a 10 teléfonos: <b>{{ $spread['toTen'] }} días</b> ({{ $spread['toTenCount'] }} casos).
                    @else
                        Ningún caso llegó todavía a 10 teléfonos.
                    @endif
                </p>
            </div>
            <div>
                <h3 class="mb-2 text-sm font-semibold">Más alcance</h3>
                <table class="dui-table dui-table-xs">
                    <tbody>
                        @forelse ($spread['top'] as $t)
                            <tr>
                                <td>
                                    @if ($t['name'] && $t['name']['pet'])
                                        <a class="dui-link" href="{{ url('/mascota/ficha/'.$t['name']['pet']) }}">{{ $t['name']['label'] }}</a>
                                    @else
                                        {{ $t['name']['label'] ?? 'Caso solo en teléfonos' }} <span class="font-mono text-xs text-base-content/50">{{ $t['hash'] }}</span>
                                    @endif
                                </td>
                                <td>{{ $t['phones'] }}</td>
                            </tr>
                        @empty
                            <tr><td>Sin datos todavía.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </x-dashboard.panel>

    {{-- Map --}}
    <x-dashboard.panel title="Mapa" subtitle="Por provincia y por área (geohash de 4 letras, unos 20 × 40 km)">
        <x-slot:action>
            <form method="GET" class="flex items-center gap-2">
                @if ($trusted)<input type="hidden" name="confiables" value="1">@endif
                <select name="semana" class="dui-select dui-select-sm" aria-label="Semana">
                    @foreach ($map['weeks'] as $w)<option value="{{ $w }}" @selected($w === $map['week'])>{{ $w }}</option>@endforeach
                </select>
                <button class="dui-btn dui-btn-sm">Ver</button>
            </form>
        </x-slot:action>
        <div class="grid gap-4 p-4 sm:grid-cols-2">
            <table class="dui-table dui-table-xs">
                <thead><tr><th>Provincia</th><th>Teléfonos</th><th>Llegadas</th><th>Casos</th></tr></thead>
                <tbody>
                    @php $max = $map['provinces']->max('phones') ?: 0; @endphp
                    @forelse ($map['provinces'] as $p)
                        <tr>
                            <td>{{ $p['province'] }}</td>
                            <td><div class="flex items-center gap-2"><div class="h-2 bg-primary/70" style="width: {{ $bar($p['phones'], $max) }}px; max-width: 100px"></div>{{ $p['phones'] }}</div></td>
                            <td>{{ $p['arrivals'] }}</td>
                            <td>{{ $p['cases'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Sin datos para esta semana.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <table class="dui-table dui-table-xs">
                <thead><tr><th>Área</th><th>Provincia</th><th>Llegadas</th><th>Teléfonos</th></tr></thead>
                <tbody>
                    @forelse ($map['cells'] as $c)
                        <tr><td class="font-mono">{{ $c->cell }}</td><td>{{ $c->province ?? '—' }}</td><td>{{ $c->arrivals }}</td><td>{{ $c->phones }}</td></tr>
                    @empty
                        <tr><td colspan="4">Sin datos para esta semana.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.panel>
@endsection
