@extends('layouts.dashboard')

@section('title', "Recorrido MMN {$pet->id} - Misión Mascota")

@section('heading', "Recorrido del caso MMN {$pet->id}")
@section('subheading', $summary['petName'].' · '.$summary['persona']->label())

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.journeys.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver a recorridos</a>
        <a href="{{ $summary['caseUrl'] }}" class="dui-btn dui-btn-outline dui-btn-sm">Ver el aviso</a>
        <a href="{{ route('pet.followup', $pet) }}" class="dui-btn dui-btn-outline dui-btn-sm">Panel de seguimiento</a>
        <a href="{{ $progress->signedUrl() }}" class="dui-btn dui-btn-outline dui-btn-sm">Abrir como la familia</a>

        <x-journey.maintenance
            :pet="$pet"
            :progress="$progress"
            :deleted-redirect="route('admin.journeys.index')" />
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            label="Avance"
            :value="$summary['percent'].'%'"
            :hint="$summary['done'].' de '.$summary['total'].' pasos'"
            icon="check"
            :tone="$summary['percent'] >= 60 ? 'success' : 'primary'" />

        <x-dashboard.stat
            label="Días de caso"
            :value="(string) ($summary['daysRunning'] ?? '—')"
            :hint="$summary['anchorAt'] ? 'desde el '.$summary['anchorAt']->format('d/m/Y') : 'sin fecha de referencia'"
            icon="clock"
            tone="info" />

        <x-dashboard.stat
            label="Pasos vencidos"
            :value="(string) $summary['overdue']"
            hint="pendientes con fecha pasada"
            icon="warning"
            :tone="$summary['overdue'] > 0 ? 'warning' : 'success'" />

        <x-dashboard.stat
            label="Último avance"
            :value="$summary['lastDoneAt'] ? $summary['lastDoneAt']->diffForHumans(syntax: true, short: true) : '—'"
            :hint="$summary['isStalled'] ? 'el caso está estancado' : ($summary['lastDoneTitle'] ?? 'todavía sin marcar nada')"
            icon="pulse"
            :tone="$summary['isStalled'] ? 'error' : 'secondary'" />
    </div>

    @if ($summary['isStalled'])
        <div class="dui-alert dui-alert-error">
            <span>
                Este caso debe pasos desde hace tiempo y no marcó ninguno.
                @if ($summary['contactEmail'])
                    Conviene contactar a <strong>{{ $summary['contactEmail'] }}</strong>.
                @else
                    No tenemos un correo de contacto para este caso.
                @endif
            </span>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="flex flex-col gap-4 lg:col-span-2">
            @foreach ($journey['phases'] as $group)
                <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
                    <div class="border-b border-base-300 p-4">
                        <span class="dui-badge {{ $group['phase']->accent() }}">{{ $group['phase']->label() }}</span>
                    </div>

                    <ul class="divide-y divide-base-300">
                        @foreach ($group['steps'] as $step)
                            <li @class(['flex items-start justify-between gap-3 p-4', 'opacity-50' => ! $step['isDue']])>
                                <div class="min-w-0">
                                    <p class="font-medium text-base-content" @class(['line-through' => $step['isDone']])>
                                        {{ $step['title'] }}
                                    </p>
                                    <p class="mt-1 text-xs text-base-content/60">
                                        Día {{ $step['dayOffset'] }}
                                        @if ($step['dueAt'])
                                            · {{ $step['isDue'] ? 'vigente desde' : 'se habilita el' }} {{ $step['dueAt']->format('d/m/Y') }}
                                        @endif
                                        @if ($step['wasAutoDetected'])
                                            · detectado por la plataforma
                                        @endif
                                    </p>
                                </div>
                                <span @class([
                                    'dui-badge dui-badge-sm shrink-0',
                                    'dui-badge-success' => $step['isDone'],
                                    'dui-badge-ghost' => ! $step['isDone'],
                                ])>{{ $step['statusLabel'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        <div class="dui-card h-fit border border-base-300 bg-base-100 shadow-sm">
            <div class="border-b border-base-300 p-4">
                <h2 class="font-bold text-base-content">Actividad</h2>
                <p class="text-xs text-base-content/60">Qué se le mandó y qué fue marcando</p>
            </div>

            <ul class="divide-y divide-base-300">
                @forelse ($timeline as $event)
                    <li class="flex items-start gap-3 p-4">
                        <span @class([
                            'dui-badge dui-badge-xs mt-1 shrink-0',
                            'dui-badge-success' => $event['kind'] === 'done',
                            'dui-badge-info' => $event['kind'] === 'emailed',
                        ])></span>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-base-content">{{ $event['title'] }}</p>
                            <p class="text-xs text-base-content/60">
                                {{ $event['label'] }}
                                @if ($event['by'])
                                    · {{ $event['by'] }}
                                @endif
                            </p>
                            <p class="text-xs text-base-content/40">{{ $event['at']->format('d/m/Y H:i') }}</p>
                        </div>
                    </li>
                @empty
                    <li class="p-4 text-sm text-base-content/60">
                        Todavía no hay actividad registrada en este recorrido.
                    </li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
