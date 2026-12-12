@extends('layouts.dashboard')

@section('title', $user->name.' - Usuarios - Misión Mascota')

@section('heading', $user->name)
@section('subheading', 'Ficha de la cuenta y roles asignados')

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.users.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver a usuarios
        </a>

        <a href="{{ route('admin.users.activity', $user) }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            <x-dashboard.icon name="pulse" class="h-4 w-4" />
            Ver actividad
        </a>

        @if ($user->username)
            <a href="{{ route('user.profile.public', ['username' => $user->username]) }}"
               target="_blank" rel="noopener" class="dui-btn dui-btn-ghost dui-btn-sm">
                <x-dashboard.icon name="user" class="h-4 w-4" />
                Perfil público
            </a>
        @endif
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <x-dashboard.panel title="La cuenta" class="lg:col-span-1">
            <div class="flex items-center gap-3">
                @if ($user->avatar)
                    <img src="{{ $user->avatar }}" alt="" class="h-12 w-12 shrink-0 rounded-full object-cover">
                @else
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-base-200 text-lg font-semibold uppercase text-base-content/60">
                        {{ Str::substr($user->name, 0, 1) }}
                    </span>
                @endif

                <div class="min-w-0">
                    <p class="truncate font-medium">{{ $user->name }}</p>
                    <p class="truncate text-xs text-base-content/50">{{ $user->email }}</p>
                    @if ($user->username)
                        <p class="truncate text-xs text-base-content/40">&#64;{{ $user->username }}</p>
                    @endif
                </div>
            </div>

            <dl class="mt-4 flex flex-col gap-2 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-base-content/60">Estado</dt>
                    <dd>
                        @if ($user->isBanned())
                            <span class="dui-badge dui-badge-error dui-badge-sm">Bloqueado</span>
                        @else
                            <span class="dui-badge dui-badge-success dui-badge-sm dui-badge-outline">Activo</span>
                        @endif
                    </dd>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <dt class="text-base-content/60">Email</dt>
                    <dd class="text-xs">
                        {{ $user->email_verified_at ? 'Verificado' : 'Sin verificar' }}
                    </dd>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <dt class="text-base-content/60">Alta</dt>
                    <dd class="text-xs">{{ $user->created_at?->format('d/m/Y') ?? 's/d' }}</dd>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <dt class="text-base-content/60">Último ingreso</dt>
                    <dd class="text-xs">{{ $user->last_seen?->diffForHumans() ?? 'Nunca' }}</dd>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <dt class="text-base-content/60">Aportes</dt>
                    <dd class="flex gap-1">
                        <span class="dui-tooltip dui-badge dui-badge-ghost dui-badge-sm" data-tip="Formularios">{{ $user->form_submissions_count }}</span>
                        <span class="dui-tooltip dui-badge dui-badge-ghost dui-badge-sm" data-tip="Perdidas">{{ $user->lost_pets_count }}</span>
                        <span class="dui-tooltip dui-badge dui-badge-ghost dui-badge-sm" data-tip="Encontradas">{{ $user->found_pets_count }}</span>
                        <span class="dui-tooltip dui-badge dui-badge-ghost dui-badge-sm" data-tip="Avistadas">{{ $user->seen_pets_count }}</span>
                    </dd>
                </div>
            </dl>
        </x-dashboard.panel>

        <x-dashboard.panel
            title="Roles"
            subtitle="Definen qué puede hacer esta cuenta dentro del panel."
            class="lg:col-span-2">

            <div class="flex flex-wrap gap-1">
                @forelse ($currentRoles as $role)
                    <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $role }}</span>
                @empty
                    <span class="text-sm text-base-content/50">Sin roles asignados.</span>
                @endforelse
            </div>

            @if ($isProtected)
                <div class="dui-alert dui-alert-warning mt-4 text-sm">
                    <x-dashboard.icon name="warning" class="h-4 w-4" />
                    <span>Los roles de un usuario root sólo se cambian por consola con <code>app:assign-user-role</code>.</span>
                </div>
            @else
                <form action="{{ route('admin.users.roles.update', $user) }}" method="POST" class="mt-4 flex flex-col gap-4">
                    @csrf
                    @method('PUT')

                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($assignableRoles as $role)
                            <label class="flex items-start gap-3 rounded-lg border border-base-300 p-3 transition-colors hover:bg-base-200">
                                <input type="checkbox"
                                       name="roles[]"
                                       value="{{ $role['name'] }}"
                                       @checked(in_array($role['name'], old('roles', $currentRoles->all()), true))
                                       class="dui-checkbox dui-checkbox-sm mt-0.5">
                                <span class="text-sm">
                                    <span class="font-medium">{{ $role['name'] }}</span>
                                    <span class="block text-xs text-base-content/60">{{ $role['description'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    @error('roles.*')
                        <p class="text-xs font-medium text-error">{{ $message }}</p>
                    @enderror

                    <p class="text-xs text-base-content/50">
                        Destildar un rol se lo quita a la cuenta. El rol <code>root</code> no se asigna desde acá.
                    </p>

                    <div class="flex gap-2">
                        <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar roles</button>
                        <a href="{{ route('admin.users.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Cancelar</a>
                    </div>
                </form>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel
            title="Contanos sobre vos"
            subtitle="Lo que la cuenta dijo sobre sí. Autodeclarado, sin verificar."
            class="lg:col-span-3">

            @if ($intake?->isAnswered())
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-base-content/60">Motivos</dt>
                        <dd class="mt-1 flex flex-wrap gap-1">
                            @foreach ($intake->intentCases() as $intent)
                                <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $intent->label() }}</span>
                            @endforeach
                        </dd>
                        @if ($intake->intent_other)
                            <dd class="mt-1 text-xs text-base-content/60">{{ $intake->intent_other }}</dd>
                        @endif
                    </div>

                    <div>
                        <dt class="text-base-content/60">Quién es</dt>
                        <dd class="mt-1">{{ $intake->identity->label() }}{{ $intake->identity_other ? ': '.$intake->identity_other : '' }}</dd>
                        @if ($intake->identity->isBusiness())
                            <dd class="mt-1 text-xs text-base-content/60">
                                {{ collect([$intake->business_name, $intake->business_locality, $intake->business_contact])->filter()->implode(' · ') ?: 'Sin datos del espacio' }}
                            </dd>
                        @endif
                    </div>

                    <div>
                        <dt class="text-base-content/60">Respondió</dt>
                        <dd class="mt-1 text-xs">{{ $intake->answered_at->format('d/m/Y H:i') }}{{ $intake->snooze_count > 0 ? ' · pospuso '.$intake->snooze_count.' '.($intake->snooze_count === 1 ? 'vez' : 'veces') : '' }}</dd>
                    </div>

                    <div>
                        <dt class="text-base-content/60">Seguimiento</dt>
                        <dd class="mt-1 text-xs">{{ $intake->followup_sent_at?->format('d/m/Y H:i') ?? 'No enviado' }}</dd>
                    </div>
                </dl>
            @elseif ($intake)
                <p class="text-sm text-base-content/60">
                    Todavía no respondió. Pospuso {{ $intake->snooze_count }} {{ $intake->snooze_count === 1 ? 'vez' : 'veces' }}{{ $intake->snoozed_until?->isFuture() ? ', hasta el '.$intake->snoozed_until->format('d/m/Y') : '' }}.
                </p>
            @else
                <p class="text-sm text-base-content/50">No se le preguntó todavía.</p>
            @endif
        </x-dashboard.panel>
    </div>
@endsection
