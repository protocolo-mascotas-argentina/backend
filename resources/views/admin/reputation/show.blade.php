@extends('layouts.dashboard')

@section('title', 'Reputación de '.$user->name.' - Misión Mascota')

@section('heading', 'Reputación')
@section('subheading', $user->name.' · '.$user->email)

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('admin.reputation.index') }}" class="dui-link text-sm">Volver a reputación</a>
        <div class="flex gap-2">
            <a href="{{ route('admin.users.show', $user) }}" class="dui-btn dui-btn-ghost dui-btn-sm">Ficha de la cuenta</a>
            <form method="POST" action="{{ route('admin.reputation.refresh', $user) }}">
                @csrf
                <button type="submit" class="dui-btn dui-btn-sm">Recalcular</button>
            </form>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="dui-alert dui-alert-error mt-4 text-sm"><span>{{ $errors->first() }}</span></div>
    @endif

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="rounded-xl border border-base-300 bg-base-100 p-5" data-standing="{{ $standing->level->value }}">
            <div class="flex items-center gap-3">
                <x-reputation.badge :level="$standing->level" :staff="true" size="lg" />
                <div>
                    <p class="text-lg font-semibold">{{ $standing->level->title() }}</p>
                    <p class="text-sm text-base-content/60">Puntaje interno: <span class="tabular-nums">{{ $standing->score }}</span></p>
                </div>
            </div>
            <ul class="mt-4 flex flex-col gap-1 text-sm">
                <li>{{ $standing->hasConfirmedSignal ? '✓' : '○' }} Tiene una señal confirmada por otra persona</li>
                <li>{{ $standing->isOldEnoughForSilver ? '✓' : '○' }} Antigüedad suficiente para plata</li>
                <li>{{ $standing->hasInPerson ? '✓' : '○' }} La conocimos en persona</li>
                <li>{{ $standing->hasStaffNegative ? '⚠ Tiene una sanción vigente del equipo' : '✓ Sin sanciones vigentes' }}</li>
            </ul>
            @if ($standing->isPinned())
                <p class="mt-3 rounded-lg bg-warning/10 p-2 text-xs">
                    Nivel fijado a mano. Sin el nivel fijo sería: <strong>{{ $standing->computedLevel->title() }}</strong>.
                </p>
            @endif
        </div>

        <form method="POST" action="{{ route('admin.reputation.events.store', $user) }}" class="flex flex-col gap-3 rounded-xl border border-base-300 bg-base-100 p-5" x-data="{ signal: '{{ old('signal', $manualSignals[0]->value) }}' }">
            @csrf
            <h2 class="font-semibold">Registrar una señal</h2>
            <select name="signal" x-model="signal" class="dui-select dui-select-bordered dui-select-sm">
                <optgroup label="Suman">
                    @foreach ($manualSignals as $signal)
                        @unless ($signal->isNegative())
                            <option value="{{ $signal->value }}">{{ $signal->label() }}</option>
                        @endunless
                    @endforeach
                </optgroup>
                <optgroup label="Restan">
                    @foreach ($manualSignals as $signal)
                        @if ($signal->isNegative())
                            <option value="{{ $signal->value }}">{{ $signal->label() }}</option>
                        @endif
                    @endforeach
                </optgroup>
            </select>
            <input type="number" name="weight" min="1" max="50" placeholder="Peso (solo reconocimiento o sanción)"
                   x-show="signal === 'staff_bonus' || signal === 'staff_penalty'" class="dui-input dui-input-bordered dui-input-sm">
            <input type="text" name="reason" required maxlength="500" placeholder="Motivo (queda en el historial)" class="dui-input dui-input-bordered dui-input-sm">
            <label class="flex items-center gap-2 text-xs" x-show="['message_report_upheld','scam_phone','fraudulent_post','spam_posts','community_removed','payment_dispute','staff_penalty'].includes(signal)">
                <input type="checkbox" name="permanent" value="1" class="dui-checkbox dui-checkbox-xs"> Que no venza nunca
            </label>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm self-start">Registrar</button>
        </form>

        <div class="flex flex-col gap-3 rounded-xl border border-base-300 bg-base-100 p-5">
            <h2 class="font-semibold">Fijar nivel</h2>
            @if ($pin)
                <p class="text-sm">
                    Fijado en <strong>{{ $pin->level->title() }}</strong> por {{ $pin->pinner?->name ?? 'el equipo' }}
                    · {{ $pin->expires_at ? 'vence '.$pin->expires_at->format('d/m/Y') : 'sin vencimiento' }}
                </p>
                <p class="text-xs text-base-content/60">“{{ $pin->reason }}”</p>
                <form method="POST" action="{{ route('admin.reputation.unpin', $user) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="dui-btn dui-btn-sm">Quitar nivel fijo</button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.reputation.pin', $user) }}" class="flex flex-col gap-3">
                    @csrf
                    <select name="level" class="dui-select dui-select-bordered dui-select-sm">
                        @foreach ($levels as $level)
                            <option value="{{ $level->value }}">{{ $level->title() }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="pin_reason" required maxlength="500" placeholder="Motivo" class="dui-input dui-input-bordered dui-input-sm">
                    <label class="text-xs">Vence (opcional)
                        <input type="date" name="expires_at" class="dui-input dui-input-bordered dui-input-sm w-full">
                    </label>
                    <button type="submit" class="dui-btn dui-btn-sm self-start">Fijar</button>
                </form>
            @endif
        </div>
    </div>

    <section class="mt-8">
        <h2 class="mb-2 font-semibold">Historial</h2>
        <div class="overflow-x-auto rounded-xl border border-base-300 bg-base-100">
            <table class="dui-table dui-table-sm">
                <thead><tr><th>Fecha</th><th>Señal</th><th>Detalle</th><th class="text-right">Peso</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                    @forelse ($events as $event)
                        <tr @class(['opacity-50' => ! isset($counted[$event->id])]) data-event="{{ $event->id }}">
                            <td class="whitespace-nowrap">{{ $event->occurred_at->format('d/m/Y') }}</td>
                            <td>{{ $event->signal->label() }}</td>
                            <td class="text-xs">
                                {{ $event->reason }}
                                @if ($event->actor)
                                    <span class="text-base-content/60">· por {{ $event->actor->name }}</span>
                                @else
                                    <span class="text-base-content/60">· automática ({{ class_basename((string) $event->source_type) }} #{{ $event->source_id }})</span>
                                @endif
                                @if ($event->permanent)
                                    <span class="text-base-content/60">· permanente</span>
                                @endif
                                @if ($event->isVoided())
                                    <span class="block text-base-content/60">Anulada {{ $event->voided_at->format('d/m/Y') }}{{ $event->voider ? ' por '.$event->voider->name : '' }}: {{ $event->void_reason }}</span>
                                @endif
                            </td>
                            <td class="text-right tabular-nums">{{ $scorer->weightOf($event) }}</td>
                            <td class="text-xs">
                                @if ($event->isVoided())
                                    Anulada
                                @elseif (isset($counted[$event->id]))
                                    Cuenta
                                @else
                                    Vencida o sobre el tope
                                @endif
                            </td>
                            <td>
                                @unless ($event->isVoided())
                                    <form method="POST" action="{{ route('admin.reputation.events.void', [$user, $event]) }}" class="flex gap-1">
                                        @csrf
                                        <input type="text" name="void_reason" required maxlength="500" placeholder="Motivo" class="dui-input dui-input-bordered dui-input-xs w-28">
                                        <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">Anular</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-base-content/60">Sin señales.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
