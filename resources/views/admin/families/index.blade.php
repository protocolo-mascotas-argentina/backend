@extends('layouts.dashboard')

@section('title', 'Familias de avisos - Misión Mascota')

@section('heading', 'Familias de avisos')
@section('subheading', 'Quiénes gestionan cada aviso junto a quien lo publicó')

@section('content')
    @include('admin._flash')

    <section class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-xl border border-base-300 bg-base-100 p-4">
            <p class="text-3xl font-bold tabular-nums">{{ $stats['families'] }}</p>
            <p class="text-sm text-base-content/70">Avisos con familia</p>
        </div>
        <div class="rounded-xl border border-base-300 bg-base-100 p-4">
            <p class="text-3xl font-bold tabular-nums">{{ $stats['members'] }}</p>
            <p class="text-sm text-base-content/70">Co-gestores activos</p>
        </div>
        <div class="rounded-xl border border-base-300 bg-base-100 p-4">
            <p class="text-3xl font-bold tabular-nums">{{ $stats['pendingLinks'] + $stats['pendingAccounts'] }}</p>
            <p class="text-sm text-base-content/70">Invitaciones pendientes</p>
            <p class="text-xs text-base-content/50">{{ $stats['pendingLinks'] }} links · {{ $stats['pendingAccounts'] }} por email</p>
        </div>
        <div class="rounded-xl border border-base-300 bg-base-100 p-4">
            <p class="text-3xl font-bold tabular-nums">{{ $stats['handovers'] }}</p>
            <p class="text-sm text-base-content/70">Avisos que cambiaron de titular</p>
        </div>
    </section>

    <p class="text-sm text-base-content/60">
        Últimos 30 días: {{ $stats['invitedRecently'] }} {{ $stats['invitedRecently'] === 1 ? 'invitación' : 'invitaciones' }},
        {{ $stats['acceptedRecently'] }} {{ $stats['acceptedRecently'] === 1 ? 'aceptada' : 'aceptadas' }},
        {{ $stats['joinedRecently'] }} {{ $stats['joinedRecently'] === 1 ? 'persona se sumó' : 'personas se sumaron' }}.
    </p>

    <form method="GET" action="{{ route('admin.families.index') }}" class="flex gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="MMN o email del titular o de un miembro"
               class="dui-input dui-input-bordered dui-input-sm w-full max-w-md">
        <button type="submit" class="dui-btn dui-btn-sm">Buscar</button>
        @if($search !== '')
            <a href="{{ route('admin.families.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
        @endif
    </form>

    <div class="flex flex-col gap-3">
        @forelse($families as $family)
            <article class="flex flex-wrap items-center gap-3 rounded-xl border border-base-300 bg-base-100 p-4" data-family-row="{{ $family['type'] }}-{{ $family['id'] }}">
                <div class="min-w-0 flex-1">
                    @if($family['post'])
                        <p class="font-semibold">
                            <a href="{{ route('admin.families.show', [$family['type'], $family['id']]) }}" class="hover:underline">
                                MMN {{ $family['post']->petable_id }} · {{ $family['post']->pet_name ?: 'sin nombre' }}
                            </a>
                            <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $family['type'] === 'perdido' ? 'Perdido' : 'Encontrado' }}</span>
                        </p>
                        <p class="text-sm text-base-content/70">Titular: {{ $family['post']->user?->name ?? 'sin cuenta' }}</p>
                    @else
                        <p class="font-semibold">Aviso eliminado</p>
                    @endif
                    <p class="text-sm text-base-content/60">
                        {{ $family['members'] }} {{ $family['members'] === 1 ? 'co-gestor' : 'co-gestores' }}
                        · {{ $family['pending'] }} {{ $family['pending'] === 1 ? 'invitación pendiente' : 'invitaciones pendientes' }}
                        · último movimiento {{ $family['lastAt']->diffForHumans() }}
                    </p>
                </div>
                @if($family['post'])
                    <a href="{{ route('admin.families.show', [$family['type'], $family['id']]) }}" class="dui-btn dui-btn-outline dui-btn-sm">Ver familia</a>
                @endif
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-base-300 p-8 text-center text-base-content/60">
                {{ $search !== '' ? 'No encontramos familias con esa búsqueda.' : 'Todavía ningún aviso sumó familia.' }}
            </p>
        @endforelse
    </div>

    {{ $families->links() }}
@endsection
