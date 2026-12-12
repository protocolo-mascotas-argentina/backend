@extends('layouts.dashboard')

@section('title', 'Mis coincidencias - Misión Mascota')

@section('content')
    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-bold">Mis coincidencias</h1>
        <p class="text-base-content/70">
            Cada coincidencia acá listada fue marcada como digna de revisión. Tu respuesta la cierra
            o la hace avanzar.
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        @forelse ($cases as $matchCase)
            <a href="{{ route('match-cases.show', $matchCase) }}"
               class="dui-card border border-base-300 bg-base-100 p-4 transition hover:border-primary">
                <p class="font-mono text-xs uppercase tracking-wide text-base-content/50">{{ $matchCase->reference() }}</p>
                <div class="mt-1 flex items-center justify-between gap-2">
                    <span class="dui-badge {{ $matchCase->state->badgeClass() }}">{{ $matchCase->state->label() }}</span>
                    @if ($matchCase->match_percent)
                        <span class="text-sm font-semibold">{{ $matchCase->match_percent }}%</span>
                    @endif
                </div>
                <p class="mt-2 font-medium">
                    {{ $matchCase->lostPet?->pet_name ?? 'Perdido' }}
                    <span class="text-base-content/50">↔</span>
                    {{ $matchCase->foundPet?->pet_name ?? 'Encontrado' }}
                </p>
                <p class="text-sm text-base-content/60">{{ $matchCase->state->description() }}</p>
                @if ($matchCase->isOpen() && $matchCase->expires_at)
                    <p class="mt-2 text-xs text-base-content/50">
                        Vence {{ $matchCase->expires_at->diffForHumans() }}
                    </p>
                @endif
            </a>
        @empty
            <x-dashboard.panel class="sm:col-span-2">
                <p class="text-base-content/70">
                    Todavía no tenés coincidencias para revisar. Cuando el sistema encuentre una
                    mascota parecida a la tuya y la comunidad la respalde, te avisamos.
                </p>
            </x-dashboard.panel>
        @endforelse
    </div>

    {{ $cases->links() }}
@endsection
