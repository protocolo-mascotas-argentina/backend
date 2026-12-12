@extends('layouts.dashboard')

@section('title', 'Listas de revisión - Misión Mascota')

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-col gap-2">
            <h1 class="text-2xl font-bold">Listas de revisión</h1>
            <p class="text-base-content/70">
                Pares de publicaciones que el equipo arma y envía a las familias para que digan si es su mascota.
                Cada lista vence y se borra sola.
            </p>
        </div>
        <a href="{{ route('admin.review-lists.create') }}" class="dui-btn dui-btn-primary">Nueva lista</a>
    </div>

    <form method="GET" action="{{ route('admin.review-lists.index') }}" class="flex flex-wrap items-end gap-2">
        @if ($status !== '')
            <input type="hidden" name="estado" value="{{ $status }}">
        @endif
        <div class="flex flex-col gap-1">
            <label for="buscar" class="text-xs uppercase tracking-wide text-base-content/60">Buscar</label>
            <input type="search" id="buscar" name="buscar" value="{{ $search }}" placeholder="MML 3, MMS 12, MMA 40, MMN 72 o título"
                   class="dui-input dui-input-bordered dui-input-sm w-72">
        </div>
        <button type="submit" class="dui-btn dui-btn-sm dui-btn-primary">Buscar</button>
        @if ($search !== '')
            <a href="{{ route('admin.review-lists.index', array_filter(['estado' => $status])) }}" class="dui-btn dui-btn-sm dui-btn-ghost">Limpiar</a>
        @endif
    </form>

    <div class="flex flex-wrap gap-2">
        @foreach (['' => 'Vigentes', 'borradores' => 'Borradores', 'enviadas' => 'Enviadas', 'vencidas' => 'Vencidas'] as $key => $label)
            <a href="{{ route('admin.review-lists.index', array_filter(['estado' => $key, 'buscar' => $search])) }}"
               class="dui-btn dui-btn-sm {{ $status === $key ? 'dui-btn-primary' : 'dui-btn-ghost' }}">
                {{ $label }}
                <span class="dui-badge dui-badge-sm">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </div>

    <x-dashboard.panel>
        <div class="overflow-x-auto">
            <table class="dui-table">
                <thead>
                    <tr>
                        <th>Referencia</th>
                        <th>Título</th>
                        <th>Estado</th>
                        <th>Pares</th>
                        <th>Familias</th>
                        <th>Respuestas</th>
                        <th>Vence</th>
                        <th>Creada por</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviewLists as $reviewList)
                        <tr>
                            <td class="font-mono text-xs">{{ $reviewList->reference() }}</td>
                            <td>
                                {{ $reviewList->title }}
                                @if ($reviewList->focusPet)
                                    <div class="text-xs text-base-content/50">Para {{ $reviewList->focusPet->reference() }}</div>
                                @endif
                            </td>
                            <td><span class="dui-badge {{ $reviewList->statusBadgeClass() }}">{{ $reviewList->statusLabel() }}</span></td>
                            <td>{{ $reviewList->entries_count }}</td>
                            <td>{{ $reviewList->recipients_count }}</td>
                            <td>
                                @if ($reviewList->answers_count > 0)
                                    <span class="dui-badge dui-badge-success dui-badge-sm">{{ $reviewList->answers_count }}</span>
                                @else
                                    <span class="text-base-content/40">—</span>
                                @endif
                            </td>
                            <td class="text-xs">{{ $reviewList->expires_at->format('d/m/Y') }}</td>
                            <td class="text-xs">{{ $reviewList->creator?->name ?? '—' }}</td>
                            <td class="flex justify-end gap-1">
                                @if ($reviewList->guest_view_enabled && $reviewList->isAlive())
                                    <a href="{{ $reviewList->guestUrl() }}" target="_blank" rel="noopener" class="dui-btn dui-btn-xs dui-btn-ghost">Invitado</a>
                                @endif
                                <a href="{{ route('admin.review-lists.show', $reviewList) }}" class="dui-btn dui-btn-xs dui-btn-primary">Abrir</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9"><x-dashboard.empty :title="$search !== '' ? 'Ninguna lista coincide con la búsqueda' : 'No hay listas en esta pestaña'" /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.panel>

    {{ $reviewLists->links() }}
@endsection
