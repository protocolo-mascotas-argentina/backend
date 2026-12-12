@extends('layouts.dashboard')

@section('title', 'Publicaciones archivadas - Misión Mascota')

@section('heading', 'Publicaciones archivadas')
@section('subheading', 'Lo que queda de cada publicación vieja que se borró: sigue contando en las estadísticas, sin datos personales')

@section('content')
    @include('admin._flash')

    @unless ($settings->enabled)
        <div class="dui-alert dui-alert-warning text-sm">El archivado automático está apagado. Probalo antes con <code>app:prune-pet-posts --dry-run</code>.</div>
    @endunless

    <x-dashboard.panel title="Filtros" :subtitle="number_format($total, 0, ',', '.').' archivadas en total'">
        <form method="GET" action="{{ route('admin.system.tombstones.index') }}" class="grid grid-cols-2 gap-3 p-4 md:grid-cols-4">
            <x-dashboard.select name="tipo" label="Tipo" placeholder="Todos" :selected="$kind?->value">
                @foreach ($kinds as $option)
                    <option value="{{ $option->value }}" @selected($kind === $option)>{{ $option->label() }}</option>
                @endforeach
            </x-dashboard.select>
            <x-dashboard.select name="provincia" label="Provincia" placeholder="Todas" :selected="$province" :options="array_combine($provinces, $provinces)" />
            <x-dashboard.input name="mes" label="Archivadas en" type="month" :value="$month" />
            <div class="flex items-end gap-2">
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Filtrar</button>
                <a href="{{ route('admin.system.tombstones.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
            </div>
        </form>
    </x-dashboard.panel>

    <x-dashboard.panel>
        @if ($tombstones->isEmpty())
            <x-dashboard.empty title="Sin publicaciones archivadas" description="Nada coincide con estos filtros." />
        @else
            <div class="overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr><th>Foto</th><th>Caso</th><th>Tipo</th><th>Especie</th><th>Zona</th><th>Ocurrió</th><th>Estado final</th><th>Archivada</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($tombstones as $tombstone)
                            <tr>
                                <td>
                                    @if ($tombstone->photo_path)
                                        <img src="{{ route('admin.system.tombstones.photo', $tombstone) }}" alt="" loading="lazy" class="h-14 w-14 rounded object-cover">
                                    @else
                                        <span class="text-base-content/40">—</span>
                                    @endif
                                </td>
                                <td class="font-mono">{{ $tombstone->reference() ?? '#'.$tombstone->post_id }}</td>
                                <td>{{ $tombstone->kind->label() }}</td>
                                <td>{{ $tombstone->species ?? '—' }}</td>
                                <td>{{ collect([$tombstone->city, $tombstone->province])->filter()->implode(', ') ?: '—' }}</td>
                                <td>{{ $tombstone->occurred_at?->format('d/m/Y') ?? '—' }}</td>
                                <td>{{ $tombstone->status ?? '—' }}</td>
                                <td>{{ $tombstone->pruned_at->format('d/m/Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $tombstones->links() }}</div>
        @endif
    </x-dashboard.panel>

    <form action="{{ route('admin.system.tombstones.settings') }}" method="POST" class="flex flex-col gap-4">
        @csrf
        @method('PUT')

        <x-dashboard.panel title="Archivado automático" subtitle="Todos los días a las 03:50. Una publicación se archiva si estuvo quieta el tiempo indicado y no tiene una coincidencia abierta ni un reencuentro.">
            <div class="flex flex-col gap-4 p-4">
                <x-dashboard.checkbox name="enabled" label="Archivado encendido" hint="Apagado, no se borra nada." :checked="$settings->enabled" submit-false />
                <x-dashboard.input name="seen_after_days" label="Días sin actividad (avistados)" type="number" min="30" max="3650" required class="w-40" :value="$settings->seenAfterDays" />
                <x-dashboard.input name="daily_limit" label="Tope por día" type="number" min="1" max="5000" required class="w-40" :value="$settings->dailyLimit" />
            </div>
        </x-dashboard.panel>

        <div>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar</button>
        </div>
    </form>
@endsection
