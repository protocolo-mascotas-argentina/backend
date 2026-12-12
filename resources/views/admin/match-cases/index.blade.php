@extends('layouts.dashboard')

@section('title', 'Coincidencias en proceso - Misión Mascota')

@section('content')
    @include('admin._flash')

    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-bold">Coincidencias en proceso</h1>
        <p class="text-base-content/70">
            Casos habilitados como “vale la pena revisar”. Las familias sin cuenta se atienden desde acá:
            el equipo registra su respuesta.
        </p>
    </div>

    <form method="GET" action="{{ route('admin.match-cases.index') }}" class="flex flex-wrap items-end gap-2">
        <div class="flex flex-col gap-1">
            <label for="ref" class="text-xs uppercase tracking-wide text-base-content/60">Buscar por referencia</label>
            <input type="text" id="ref" name="ref" value="{{ $currentReference }}" placeholder="MMC 217, MMS 1930 o MMN 4821"
                   class="dui-input dui-input-bordered dui-input-sm w-64">
        </div>
        <button type="submit" class="dui-btn dui-btn-sm dui-btn-primary">Buscar</button>
        @if ($currentReference !== '')
            <a href="{{ route('admin.match-cases.index') }}" class="dui-btn dui-btn-sm dui-btn-ghost">Limpiar</a>
        @endif
    </form>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.match-cases.index') }}"
           class="dui-btn dui-btn-sm {{ $currentState === '' ? 'dui-btn-primary' : 'dui-btn-ghost' }}">Abiertos</a>
        @foreach ($states as $state)
            <a href="{{ route('admin.match-cases.index', ['estado' => $state->value]) }}"
               class="dui-btn dui-btn-sm {{ $currentState === $state->value ? 'dui-btn-primary' : 'dui-btn-ghost' }}">
                {{ $state->label() }}
                <span class="dui-badge dui-badge-sm">{{ $counts[$state->value] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <x-dashboard.panel>
        <div class="overflow-x-auto">
            <table class="dui-table">
                <thead>
                    <tr>
                        <th>Referencia</th>
                        <th>Estado</th>
                        <th>Perdido ↔ Encontrado</th>
                        <th>Respuestas</th>
                        <th>Habilitada</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cases as $matchCase)
                        <tr>
                            <td class="font-mono text-xs">{{ $matchCase->reference() }}</td>
                            <td>
                                <span class="dui-badge {{ $matchCase->state->badgeClass() }}">{{ $matchCase->state->label() }}</span>
                                @if ($matchCase->isAwaitingCounterpart())
                                    <span class="dui-badge dui-badge-warning dui-badge-sm">falta la otra parte</span>
                                @endif
                            </td>
                            <td>
                                {{ $matchCase->lostPet?->pet_name ?? '—' }} ↔ {{ $matchCase->foundPet?->pet_name ?? '—' }}
                                <div class="text-xs text-base-content/50">{{ $matchCase->match_percent }}% · {{ $matchCase->distance }} km</div>
                            </td>
                            <td>
                                @foreach ($matchCase->participants as $participant)
                                    <div class="text-xs">
                                        {{ $participant->role->label() }}:
                                        <span class="font-medium">{{ $participant->decision->label() }}</span>
                                        @unless ($participant->user_id)
                                            <span class="dui-badge dui-badge-ghost dui-badge-xs">sin cuenta</span>
                                        @endunless
                                    </div>
                                @endforeach
                            </td>
                            <td class="text-xs">{{ $matchCase->whitelisted_at?->format('d/m/Y') }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.match-cases.show', $matchCase) }}" class="dui-btn dui-btn-xs dui-btn-primary">Abrir</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-base-content/60">No hay casos con este estado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.panel>

    {{ $cases->links() }}
@endsection
