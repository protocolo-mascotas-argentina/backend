@extends('layouts.dashboard')

@section('title', 'IDM ' . $credential->reference())

@section('heading', 'IDM ' . $credential->reference())
@section('subheading', $credential->pet_name . ' · versión ' . $credential->version)

@section('content')
    @include('admin._flash')

    <div class="grid gap-4 lg:grid-cols-2">

        <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
            <div class="p-4 sm:p-5">
                <h2 class="text-lg font-semibold">Documento</h2>

                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-4"><dt class="opacity-60">Estado</dt><dd><span class="dui-badge {{ $credential->effectiveStatus()->badgeClass() }}">{{ $credential->effectiveStatus()->label() }}</span></dd></div>
                    <div class="flex justify-between gap-4"><dt class="opacity-60">Plan</dt><dd>{{ $credential->plan->label() }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="opacity-60">Emitido</dt><dd>{{ $credential->registered_at?->format('d/m/Y') }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="opacity-60">Vence</dt><dd>{{ $credential->expires_at?->format('d/m/Y') ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="opacity-60">Visibilidad</dt><dd>{{ $credential->exposure->label() }}{{ $credential->direct_access ? ' · acceso directo' : '' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="opacity-60">Microchip</dt><dd class="font-mono text-xs">{{ $credential->microchip_id ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="opacity-60">Notas internas</dt><dd class="text-right">{{ $credential->internal_notes }}</dd></div>
                </dl>

                <a href="{{ $credential->publicUrl() }}" class="dui-btn dui-btn-outline dui-btn-sm mt-4">Ver ficha pública</a>
            </div>
        </div>

        <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
            <div class="p-4 sm:p-5">
                <h2 class="text-lg font-semibold">Corrección sin cargo</h2>
                <p class="text-sm opacity-70">Para errores nuestros o excepciones autorizadas. Genera una nueva versión y guarda la anterior.</p>

                <form method="POST" action="{{ route('admin.credentials.correct', $credential) }}" class="mt-4 space-y-3">
                    @csrf

                    <label class="dui-form-control">
                        <span class="dui-label-text">Nombre</span>
                        <input type="text" name="pet_name" value="{{ old('pet_name', $credential->pet_name) }}" class="dui-input dui-input-bordered dui-input-sm">
                    </label>

                    <label class="dui-form-control">
                        <span class="dui-label-text">Sexo</span>
                        <select name="gender" class="dui-select dui-select-bordered dui-select-sm">
                            <option value="M" @selected($credential->gender === 'M')>Macho</option>
                            <option value="F" @selected($credential->gender === 'F')>Hembra</option>
                        </select>
                    </label>

                    <label class="dui-form-control">
                        <span class="dui-label-text">Microchip</span>
                        <input type="text" name="microchip_id" value="{{ old('microchip_id', $credential->microchip_id) }}" class="dui-input dui-input-bordered dui-input-sm">
                    </label>

                    <label class="dui-form-control">
                        <span class="dui-label-text">Motivo (queda registrado)</span>
                        <input type="text" name="reason" class="dui-input dui-input-bordered dui-input-sm" placeholder="Error de transcripción al prellenar, etc.">
                    </label>

                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Aplicar corrección</button>
                </form>
            </div>
        </div>

        <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
            <div class="p-4 sm:p-5">
                <h2 class="text-lg font-semibold">Estado y vigencia</h2>

                <form method="POST" action="{{ route('admin.credentials.status', $credential) }}" class="mt-4 flex flex-wrap items-end gap-3">
                    @csrf

                    <label class="dui-form-control">
                        <span class="dui-label-text">Estado</span>
                        <select name="status" class="dui-select dui-select-bordered dui-select-sm">
                            @foreach(\App\Utils\Enums\CredentialStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($credential->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="dui-form-control">
                        <span class="dui-label-text">Vence</span>
                        <input type="date" name="expires_at" value="{{ $credential->expires_at?->format('Y-m-d') }}" class="dui-input dui-input-bordered dui-input-sm">
                    </label>

                    <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm">Guardar</button>
                </form>
            </div>
        </div>

        <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
            <div class="p-4 sm:p-5">
                <h2 class="text-lg font-semibold">Historial</h2>

                <h3 class="mt-3 text-sm font-semibold opacity-70">Versiones anteriores</h3>
                <ul class="mt-2 space-y-2 text-sm">
                    @forelse($credential->revisions as $revision)
                        <li class="rounded-lg border border-base-300 p-3">
                            <span class="font-semibold">v{{ $revision->version }}</span>
                            · {{ $revision->created_at->format('d/m/Y') }}
                           
                            <div class="text-xs opacity-70">{{ $revision->reason ?? 'Reemisión solicitada por la familia' }}</div>
                            <div class="text-xs opacity-70">Reemplazó: {{ collect($revision->snapshot)->map(fn ($v, $k) => "{$k}: {$v}")->implode(' · ') }}</div>
                        </li>
                    @empty
                        <li class="opacity-60">Sin reemisiones.</li>
                    @endforelse
                </ul>

                <h3 class="mt-5 text-sm font-semibold opacity-70">Consultas de contacto</h3>
                <ul class="mt-2 space-y-2 text-sm">
                    @forelse($credential->reveals->take(10) as $reveal)
                        <li class="rounded-lg border border-base-300 p-3">
                            {{ $reveal->created_at->format('d/m/Y H:i') }} ·
                            {{ $reveal->kind === 'message' ? 'mensaje' : 'pidió contacto' }}
                            @if($reveal->message)
                                <div class="text-xs opacity-70">{{ \Illuminate\Support\Str::limit($reveal->message, 120) }}</div>
                            @endif
                        </li>
                    @empty
                        <li class="opacity-60">Nadie consultó esta ficha todavía.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
