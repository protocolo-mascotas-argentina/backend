@extends('layouts.dashboard')

@section('title', 'Contanos sobre vos - Misión Mascota')

@section('heading', 'Contanos sobre vos')
@section('subheading', 'Qué nos cuentan las cuentas que todavía no publicaron')

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.dashboard') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver al panel</a>

        <div class="dui-join">
            <a href="{{ route('admin.intake.index', ['period' => 'all', 'identity' => $identityFilter?->value]) }}"
               class="dui-btn dui-btn-sm dui-join-item {{ $period === 'all' ? 'dui-btn-active' : '' }}">Todo</a>
            <a href="{{ route('admin.intake.index', ['period' => '30d', 'identity' => $identityFilter?->value]) }}"
               class="dui-btn dui-btn-sm dui-join-item {{ $period === '30d' ? 'dui-btn-active' : '' }}">Últimos 30 días</a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-2 text-center sm:grid-cols-4">
        <div class="rounded-lg bg-base-200 p-3">
            <p class="text-lg font-semibold">{{ $rates['asked'] }}</p>
            <p class="text-xs text-base-content/60">vieron el formulario</p>
        </div>
        <div class="rounded-lg bg-success/10 p-3">
            <p class="text-lg font-semibold">{{ $rates['answered'] }}</p>
            <p class="text-xs text-base-content/60">respondieron</p>
        </div>
        <div class="rounded-lg bg-info/10 p-3">
            <p class="text-lg font-semibold">{{ $rates['answered_after_snooze'] }}</p>
            <p class="text-xs text-base-content/60">respondieron después de posponer</p>
        </div>
        <div class="rounded-lg bg-warning/10 p-3">
            <p class="text-lg font-semibold">{{ $rates['snoozing'] }}</p>
            <p class="text-xs text-base-content/60">pospusieron y todavía no respondieron</p>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <x-dashboard.panel title="¿Para qué se sumaron?" subtitle="Una persona puede elegir varios motivos.">
            <dl class="flex flex-col gap-2 text-sm">
                @foreach ($intents as $intent)
                    <div class="flex items-center justify-between gap-4">
                        <dt>{{ $intent->label() }}</dt>
                        <dd class="font-semibold">{{ $intentCounts[$intent->value] }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-dashboard.panel>

        <x-dashboard.panel title="¿Quiénes son?" subtitle="Autodeclarado, sin verificar.">
            <dl class="flex flex-col gap-2 text-sm">
                @foreach ($identities as $identity)
                    <div class="flex items-center justify-between gap-4">
                        <dt>{{ $identity->label() }}</dt>
                        <dd class="font-semibold">{{ $identityCounts[$identity->value] }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-dashboard.panel>
    </div>

    <x-dashboard.panel title="Contactos de veterinarias, comercios y organizaciones" subtitle="Para contactar desde el equipo. No se muestran en ningún lado.">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.intake.index', ['period' => $period]) }}"
               class="dui-btn dui-btn-xs {{ $identityFilter === null ? 'dui-btn-active' : 'dui-btn-ghost' }}">Todos</a>
            @foreach ($businessIdentities as $business)
                <a href="{{ route('admin.intake.index', ['period' => $period, 'identity' => $business->value]) }}"
                   class="dui-btn dui-btn-xs {{ $identityFilter === $business ? 'dui-btn-active' : 'dui-btn-ghost' }}">{{ $business->label() }}</a>
            @endforeach
            <a href="{{ route('admin.intake.export', ['identity' => $identityFilter?->value]) }}" class="dui-btn dui-btn-sm ml-auto">Exportar CSV</a>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Rubro</th>
                        <th>Nombre</th>
                        <th>Localidad</th>
                        <th>Contacto</th>
                        <th>Cuenta</th>
                        <th>Respondió</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leads as $lead)
                        <tr>
                            <td>{{ $lead->identity->label() }}</td>
                            <td>{{ $lead->business_name ?: '—' }}</td>
                            <td>{{ $lead->business_locality ?: '—' }}</td>
                            <td>{{ $lead->business_contact ?: '—' }}</td>
                            <td><a href="{{ route('admin.users.show', $lead->user) }}" class="dui-link">{{ $lead->user->email }}</a></td>
                            <td>{{ $lead->answered_at->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-base-content/50">Todavía no hay contactos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $leads->links() }}</div>
    </x-dashboard.panel>

    <x-dashboard.panel title="Lo que contaron al registrarse" subtitle="Con sus palabras, quiénes son y para qué se registraron. Solo lo ve el equipo.">
        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Cuenta</th>
                        <th>Quién es</th>
                        <th>Lo que escribió</th>
                        <th>Se registró</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($statements as $statement)
                        <tr>
                            <td>
                                <a href="{{ route('admin.users.show', $statement->user) }}" class="dui-link">{{ $statement->user->email }}</a>
                                @if ($statement->user->isBanned())
                                    <span class="dui-badge dui-badge-error dui-badge-sm">Bloqueado</span>
                                @endif
                            </td>
                            <td>{{ $statement->identity?->label() ?? '—' }}</td>
                            <td class="max-w-md whitespace-pre-line">{{ $statement->about }}</td>
                            <td>{{ $statement->answered_at?->format('d/m/Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-base-content/50">Todavía nadie completó el registro nuevo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $statements->links() }}</div>
    </x-dashboard.panel>

    <x-dashboard.panel title="Seguimiento por email" subtitle="Dijeron que perdieron o encontraron una mascota y todavía no publicaron. Se envía una sola vez y solo desde acá.">
        <form method="POST" action="{{ route('admin.intake.followups') }}" x-data="{ selected: [] }" class="flex flex-col gap-4">
            @csrf

            <div class="overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Cuenta</th>
                            <th>Motivos</th>
                            <th>Respondió</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($candidates as $candidate)
                            <tr>
                                <td>
                                    <input type="checkbox" name="intake_ids[]" value="{{ $candidate->id }}" x-model="selected"
                                           class="dui-checkbox dui-checkbox-sm" aria-label="Elegir a {{ $candidate->user->email }}">
                                </td>
                                <td><a href="{{ route('admin.users.show', $candidate->user) }}" class="dui-link">{{ $candidate->user->email }}</a></td>
                                <td>{{ $candidate->intentCases()->map->label()->implode(' · ') }}</td>
                                <td>{{ $candidate->answered_at->diffForHumans() }}</td>
                                <td>
                                    <button type="submit" name="intake_ids[]" value="{{ $candidate->id }}" formnovalidate
                                            class="dui-btn dui-btn-xs" x-bind:disabled="selected.length > 0">Enviar</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-base-content/50">Nadie pendiente de seguimiento.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($candidates->isNotEmpty())
                <div>
                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm" x-bind:disabled="selected.length === 0">
                        Enviar a seleccionados (<span x-text="selected.length">0</span>)
                    </button>
                </div>
            @endif
        </form>
        <div class="mt-4">{{ $candidates->links() }}</div>
    </x-dashboard.panel>

    <form action="{{ route('admin.intake.settings') }}" method="POST" class="flex flex-col gap-4">
        @csrf
        @method('PUT')

        <x-dashboard.panel title="Ajustes" subtitle="Cuándo y cuánto insistimos.">
            <div class="flex flex-col gap-4">
                <x-dashboard.checkbox
                    name="enabled"
                    label="Pedir que respondan"
                    hint="Apagado, nadie ve el formulario salvo que entre desde su perfil."
                    :checked="$settings->enabled"
                    submit-false />

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-dashboard.input name="grace_days" label="Días desde el registro" type="number" min="0" max="365" required :value="$settings->graceDays" />
                    <x-dashboard.input name="sighting_grace_days" label="Días desde el registro si solo cargó avistajes" type="number" min="0" max="365" required :value="$settings->sightingGraceDays" />
                    <x-dashboard.input name="snooze_days" label="Días que dura cada posposición" type="number" min="1" max="90" required :value="$settings->snoozeDays" />
                    <x-dashboard.input name="max_snoozes" label="Veces que pueden posponer" type="number" min="0" max="10" required :value="$settings->maxSnoozes" />
                </div>
            </div>
        </x-dashboard.panel>

        <div>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar ajustes</button>
        </div>
    </form>
@endsection
