@extends('layouts.dashboard')

@section('title', 'Reservados por familias - Misión Mascota')

@section('content')
    @include('admin._flash')

    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-bold">Reservados por familias</h1>
        <p class="text-base-content/70">
            Casos que alguien apartó en el repaso caso por caso porque algo no le cerraba. Al pasarlo a posible coincidencia se crea
            la posible coincidencia (o el avistaje) aunque el motor lo haya descartado y, si es un encontrado, se abre el proceso entre las dos familias.
        </p>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach ($statuses as $option)
            <a href="{{ route('admin.case-review-spares.index', ['estado' => $option->value]) }}"
               class="dui-btn dui-btn-sm {{ $status === $option ? 'dui-btn-primary' : 'dui-btn-ghost' }}">
                {{ $option->label() }}
                <span class="dui-badge dui-badge-sm">{{ $counts[$option->value] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <x-dashboard.panel>
        <div class="overflow-x-auto">
            <table class="dui-table">
                <thead>
                    <tr>
                        <th>Caso</th>
                        <th>Reservado</th>
                        <th>Motivos del descarte</th>
                        <th>Quién</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($spares as $spare)
                        <tr>
                            <td>
                                @if ($spare->lostPet?->petable)
                                    <a href="{{ route('pet.case-review.show', $spare->lostPet->petable) }}" class="dui-link font-semibold">
                                        {{ $spare->lostPet->petable->name ?: 'Sin nombre' }}
                                    </a>
                                @endif
                                @if ($spare->lostPet?->petable)
                                    <span class="block font-mono text-xs text-base-content/60">{{ $spare->lostPet->petable->reference() }}</span>
                                @endif
                                @if ($familyChecks->has($spare->lost_pet_id))
                                    <span class="block text-xs {{ $familyChecks[$spare->lost_pet_id]['current'] ? 'text-success' : 'text-base-content/60' }}">
                                        ✓ La familia repasó todo el {{ $familyChecks[$spare->lost_pet_id]['completed_at']->translatedFormat('j M') }}{{ $familyChecks[$spare->lost_pet_id]['current'] ? '' : ' (hay casos nuevos)' }}
                                    </span>
                                @else
                                    <span class="block text-xs text-base-content/50">La familia no completó el repaso</span>
                                @endif
                            </td>
                            <td>
                                @if ($spare->urgent)
                                    <span class="dui-badge dui-badge-error dui-badge-sm">urgente</span>
                                @endif
                                @if ($counterparts->get($spare->kind->value.':'.$spare->counterpart_id)?->petable)
                                    <a href="{{ route('pet.profile', $counterparts->get($spare->kind->value.':'.$spare->counterpart_id)->petable) }}" target="_blank" class="dui-link">
                                        <span class="font-mono">{{ $counterparts->get($spare->kind->value.':'.$spare->counterpart_id)->petable->reference() }}</span>
                                    </a>
                                    <span class="block text-xs text-base-content/60">{{ $spare->kind->label() }}</span>
                                @else
                                    <span class="text-base-content/60">{{ $spare->kind->label() }} #{{ $spare->counterpart_id }} (ya no disponible)</span>
                                @endif
                            </td>
                            <td class="text-sm">
                                @forelse ($spare->item?->reasonCodes() ?? [] as $reason)
                                    <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $reason->label() }}</span>
                                @empty
                                    <span class="text-base-content/60">En seguimiento</span>
                                @endforelse
                                @if ($spare->item?->photo_score !== null)
                                    <span class="block text-xs text-base-content/60">Fotos: {{ number_format($spare->item->photo_score, 2) }}</span>
                                @endif
                            </td>
                            <td class="text-sm">
                                {{ $spare->user?->name }}
                                <span class="block text-xs text-base-content/60">{{ $spare->by_staff ? 'equipo' : 'familia' }} · {{ $spare->created_at?->diffForHumans() }}</span>
                                @if ($spare->handledBy)
                                    <span class="block text-xs text-base-content/60">resuelto por {{ $spare->handledBy->name }}</span>
                                @endif
                            </td>
                            <td class="text-right">
                                @if ($spare->isOpen())
                                    <div class="flex justify-end gap-2">
                                        <form method="POST" action="{{ route('admin.case-review-spares.promote', $spare) }}">
                                            @csrf
                                            <button type="submit" class="dui-btn dui-btn-primary dui-btn-xs">Pasar a posible coincidencia</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.case-review-spares.dismiss', $spare) }}">
                                            @csrf
                                            <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">Cerrar</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-base-content/60">No hay reservados en esta lista.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $spares->links() }}</div>
    </x-dashboard.panel>
@endsection
