@extends('layouts.dashboard')

@section('title', 'Reputación - Misión Mascota')

@section('heading', 'Reputación')
@section('subheading', 'Huellas de confianza, restricciones y ajustes')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-2 gap-2 text-center sm:grid-cols-5">
        @foreach ($levels as $level)
            <div class="flex flex-col items-center gap-1 rounded-lg bg-base-200 p-3">
                <x-reputation.badge :level="$level" :staff="true" size="md" />
                <p class="text-lg font-semibold">{{ $counts[$level->value] ?? 0 }}</p>
                <p class="text-xs text-base-content/60">{{ $level->title() }}</p>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.reputation.index') }}" class="mt-6 flex gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="Buscar por email, nombre, usuario o id" class="dui-input dui-input-bordered dui-input-sm w-full max-w-md">
        <button type="submit" class="dui-btn dui-btn-sm">Buscar</button>
    </form>

    @if ($search !== '')
        <section class="mt-4">
            <div class="overflow-x-auto rounded-xl border border-base-300 bg-base-100">
                <table class="dui-table dui-table-sm">
                    <thead><tr><th>Cuenta</th><th>Nivel</th><th>Desde</th></tr></thead>
                    <tbody>
                        @forelse ($results as $result)
                            <tr>
                                <td><a href="{{ route('admin.reputation.show', $result) }}" class="dui-link">{{ $result->name }}</a> <span class="text-xs text-base-content/60">{{ $result->email }}</span></td>
                                <td class="flex items-center gap-2"><x-reputation.badge :user="$result" :staff="true" /> {{ $result->reputation_level->title() }}</td>
                                <td>{{ $result->reputation_level_at?->format('d/m/Y') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-base-content/60">Sin resultados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section>
            <h2 class="mb-2 font-semibold">Cuentas con restricciones</h2>
            <div class="overflow-x-auto rounded-xl border border-base-300 bg-base-100">
                <table class="dui-table dui-table-sm">
                    <thead><tr><th>Cuenta</th><th>Desde</th></tr></thead>
                    <tbody>
                        @forelse ($restricted as $account)
                            <tr>
                                <td><a href="{{ route('admin.reputation.show', $account) }}" class="dui-link">{{ $account->name }}</a> <span class="text-xs text-base-content/60">{{ $account->email }}</span></td>
                                <td>{{ $account->reputation_level_at?->format('d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-base-content/60">Ninguna.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <h2 class="mb-2 font-semibold">Niveles fijados a mano</h2>
            <div class="overflow-x-auto rounded-xl border border-base-300 bg-base-100">
                <table class="dui-table dui-table-sm">
                    <thead><tr><th>Cuenta</th><th>Nivel</th><th>Vence</th></tr></thead>
                    <tbody>
                        @forelse ($pins as $pin)
                            <tr>
                                <td><a href="{{ route('admin.reputation.show', $pin->user_id) }}" class="dui-link">{{ $pin->user?->name }}</a></td>
                                <td>{{ $pin->level->title() }}</td>
                                <td>{{ $pin->expires_at?->format('d/m/Y') ?? 'Nunca' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-base-content/60">Ninguno.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="mt-8">
        <h2 class="mb-2 font-semibold">Últimas señales del equipo</h2>
        <div class="overflow-x-auto rounded-xl border border-base-300 bg-base-100">
            <table class="dui-table dui-table-sm">
                <thead><tr><th>Fecha</th><th>Cuenta</th><th>Señal</th><th>Por</th></tr></thead>
                <tbody>
                    @forelse ($recent as $event)
                        <tr @class(['opacity-50' => $event->isVoided()])>
                            <td class="whitespace-nowrap">{{ $event->occurred_at->format('d/m/Y H:i') }}</td>
                            <td><a href="{{ route('admin.reputation.show', $event->user_id) }}" class="dui-link">{{ $event->user?->name }}</a></td>
                            <td>{{ $event->signal->label() }} @if ($event->isVoided())<span class="text-xs">(anulada)</span>@endif</td>
                            <td>{{ $event->actor?->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-base-content/60">Sin señales registradas todavía.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @can('system')
        <section class="mt-8">
            <h2 class="mb-2 font-semibold">Ajustes</h2>
            <form method="POST" action="{{ route('admin.reputation.settings') }}" class="flex flex-col gap-4 rounded-xl border border-base-300 bg-base-100 p-5">
                @csrf
                @method('PUT')
                @if ($errors->any())
                    <div role="alert" class="dui-alert dui-alert-error text-sm"><span>{{ $errors->first() }}</span></div>
                @endif

                <div class="grid gap-3 sm:grid-cols-3">
                    <label class="dui-form-control"><span class="dui-label-text text-xs">Puntaje para bronce</span><input type="number" name="bronze_score" value="{{ $settings->bronzeScore }}" class="dui-input dui-input-bordered dui-input-sm"></label>
                    <label class="dui-form-control"><span class="dui-label-text text-xs">Puntaje para plata</span><input type="number" name="silver_score" value="{{ $settings->silverScore }}" class="dui-input dui-input-bordered dui-input-sm"></label>
                    <label class="dui-form-control"><span class="dui-label-text text-xs">Umbral de restricción (negativo)</span><input type="number" name="restricted_score" value="{{ $settings->restrictedScore }}" class="dui-input dui-input-bordered dui-input-sm"></label>
                    <label class="dui-form-control"><span class="dui-label-text text-xs">Días de cuenta para plata</span><input type="number" name="silver_min_account_days" value="{{ $settings->silverMinAccountDays }}" class="dui-input dui-input-bordered dui-input-sm"></label>
                    <label class="dui-form-control"><span class="dui-label-text text-xs">Meses que cuenta lo positivo</span><input type="number" name="positive_months" value="{{ $settings->positiveMonths }}" class="dui-input dui-input-bordered dui-input-sm"></label>
                    <label class="dui-form-control"><span class="dui-label-text text-xs">Meses que cuenta lo negativo</span><input type="number" name="negative_months" value="{{ $settings->negativeMonths }}" class="dui-input dui-input-bordered dui-input-sm"></label>
                    <label class="dui-form-control"><span class="dui-label-text text-xs">Meses de "participa activamente"</span><input type="number" name="community_active_months" value="{{ $settings->communityActiveMonths }}" class="dui-input dui-input-bordered dui-input-sm"></label>
                    <label class="dui-form-control"><span class="dui-label-text text-xs">Bloqueos distintos que cuentan</span><input type="number" name="blocked_by_threshold" value="{{ $settings->blockedByThreshold }}" class="dui-input dui-input-bordered dui-input-sm"></label>
                    <label class="dui-form-control"><span class="dui-label-text text-xs">…dentro de estos días</span><input type="number" name="blocked_by_days" value="{{ $settings->blockedByDays }}" class="dui-input dui-input-bordered dui-input-sm"></label>
                </div>

                <details>
                    <summary class="cursor-pointer text-sm font-medium">Peso de cada señal</summary>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach ($signals as $signal)
                            @unless ($signal->hasCustomWeight())
                                <label class="flex items-center justify-between gap-2 text-sm">
                                    <span>{{ $signal->label() }} @if ($signal->cap())<span class="text-xs text-base-content/60">(máx. {{ $signal->cap() }})</span>@endif</span>
                                    <input type="number" name="weights[{{ $signal->value }}]" value="{{ $settings->weightOf($signal) }}" class="dui-input dui-input-bordered dui-input-xs w-20">
                                </label>
                            @endunless
                        @endforeach
                    </div>
                </details>

                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm self-start">Guardar ajustes</button>
            </form>
        </section>
    @endcan
@endsection
