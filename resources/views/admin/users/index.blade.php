@extends('layouts.dashboard')

@section('title', 'Usuarios - Misión Mascota')

@section('heading', 'Usuarios')
@section('subheading', 'Buscá, seguí y moderá las cuentas de la plataforma')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            label="Usuarios"
            :value="number_format($stats['total'], 0, ',', '.')"
            hint="Total registrados"
            icon="users"
            tone="primary" />

        <x-dashboard.stat
            label="Nuevos"
            :value="number_format($stats['recent'], 0, ',', '.')"
            hint="Últimos 7 días"
            icon="sparkles"
            tone="info" />

        <x-dashboard.stat
            label="Verificados"
            :value="number_format($stats['verified'], 0, ',', '.')"
            :hint="$stats['total'] > 0 ? round($stats['verified'] * 100 / $stats['total']).'% del total' : 'Sin datos'"
            icon="user"
            tone="success" />

        <x-dashboard.stat
            label="Bloqueados"
            :value="number_format($stats['banned'], 0, ',', '.')"
            hint="Cuentas sin acceso"
            icon="warning"
            :tone="$stats['banned'] > 0 ? 'error' : 'secondary'" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col gap-4 p-4 sm:p-5">
            @if ($sort)
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="dir" value="{{ $direction }}">
            @endif

            <div class="flex flex-col gap-2 sm:flex-row">
                <label class="dui-input dui-input-bordered dui-input-sm flex flex-1 items-center gap-2">
                    <x-dashboard.icon name="search" class="h-4 w-4 opacity-50" />
                    <input type="search"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="ID, nombre, email o alias"
                           class="grow border-0 bg-transparent focus:outline-none">
                </label>

                <div class="flex items-center gap-2">
                    <select name="preset" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                        <option value="">Todos los usuarios</option>
                        @foreach ($availablePresets as $preset)
                            <option value="{{ $preset->key() }}" @selected($currentPreset === $preset->key())>
                                {{ $preset->label() }}
                            </option>
                        @endforeach
                    </select>

                    <select name="per_page" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} por página</option>
                        @endforeach
                    </select>

                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Filtrar</button>

                    @if ($search || $currentPreset)
                        <a href="{{ route('admin.users.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.users.index', array_filter(['search' => $search])) }}"
                   @class([
                       'dui-btn dui-btn-xs',
                       'dui-btn-primary' => ! $currentPreset,
                       'dui-btn-ghost' => (bool) $currentPreset,
                   ])>Todos</a>

                @foreach ($availablePresets as $preset)
                    <a href="{{ route('admin.users.index', array_filter(['preset' => $preset->key(), 'search' => $search])) }}"
                       @class([
                           'dui-btn dui-btn-xs',
                           'dui-btn-primary' => $currentPreset === $preset->key(),
                           'dui-btn-ghost' => $currentPreset !== $preset->key(),
                       ])>{{ $preset->label() }}</a>
                @endforeach
            </div>
        </form>
    </div>

    <div x-data="{ banTarget: null }">
        <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300 px-4 py-3 sm:px-5">
                <p class="text-sm text-base-content/60">
                    {{ number_format($users->total(), 0, ',', '.') }} usuarios
                    @if ($search)
                        para “{{ $search }}”
                    @endif
                </p>
                @if ($users->hasPages())
                    <p class="text-xs text-base-content/40">Página {{ $users->currentPage() }} de {{ $users->lastPage() }}</p>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr>
                            <x-dashboard.table-sort column="id" :sort="$sort" :dir="$direction" class="hidden lg:table-cell">ID</x-dashboard.table-sort>
                            <x-dashboard.table-sort column="nombre" :sort="$sort" :dir="$direction">Usuario</x-dashboard.table-sort>
                            <th class="hidden md:table-cell">Rol</th>
                            <x-dashboard.table-sort column="estado" :sort="$sort" :dir="$direction">Estado</x-dashboard.table-sort>
                            <x-dashboard.table-sort column="ingreso" :sort="$sort" :dir="$direction" class="hidden md:table-cell">Actividad</x-dashboard.table-sort>
                            <x-dashboard.table-sort column="aportes" :sort="$sort" :dir="$direction" class="hidden sm:table-cell">Aportes</x-dashboard.table-sort>
                            @canany(['impersonate users', 'track users', 'ban users', 'manage messages'])
                                <th class="text-right">Acciones</th>
                            @endcanany
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr class="hover">
                                <td class="hidden text-xs text-base-content/50 lg:table-cell">{{ $user->id }}</td>

                                <td>
                                    <div class="flex items-center gap-3">
                                        @if ($user->avatar)
                                            <img src="{{ $user->avatar }}" alt="" loading="lazy"
                                                 class="h-9 w-9 shrink-0 rounded-full object-cover">
                                        @else
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-base-200 text-sm font-semibold uppercase text-base-content/60">
                                                {{ Str::substr($user->name, 0, 1) }}
                                            </span>
                                        @endif

                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                @if ($user->username)
                                                    <a href="{{ route('user.profile.public', ['username' => $user->username]) }}"
                                                       target="_blank" rel="noopener"
                                                       class="truncate font-medium hover:text-primary hover:underline">{{ $user->name }}</a>
                                                @else
                                                    <span class="truncate font-medium">{{ $user->name }}</span>
                                                @endif

                                                @if ($user->email_verified_at)
                                                    <span class="dui-tooltip text-success" data-tip="Email verificado">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75l2.25 2.25 4.5-4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                        </svg>
                                                    </span>
                                                @else
                                                    <span class="dui-tooltip text-base-content/30" data-tip="Email sin verificar">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                        </svg>
                                                    </span>
                                                @endif

                                                @if ($user->isOnline())
                                                    <span class="dui-tooltip h-2 w-2 shrink-0 rounded-full bg-success" data-tip="En línea"></span>
                                                @endif
                                            </div>
                                            <p class="truncate text-xs text-base-content/50">{{ $user->email }}</p>
                                            @if ($user->username)
                                                <p class="truncate text-xs text-base-content/40">&#64;{{ $user->username }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="hidden md:table-cell">
                                    @forelse ($user->getRoleNames() as $role)
                                        <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $role }}</span>
                                    @empty
                                        <span class="text-xs text-base-content/30">—</span>
                                    @endforelse
                                </td>

                                <td>
                                    @if ($user->isBanned())
                                        <span class="dui-badge dui-badge-error dui-badge-sm">Bloqueado</span>
                                        <p class="mt-1 max-w-[14rem] truncate text-xs text-base-content/50"
                                           title="{{ $user->ban_reason }}">
                                            {{ $user->banned_at?->diffForHumans() }}{{ $user->ban_reason ? ' · '.$user->ban_reason : '' }}
                                        </p>
                                    @else
                                        <span class="dui-badge dui-badge-success dui-badge-sm dui-badge-outline">Activo</span>
                                    @endif
                                </td>

                                <td class="hidden md:table-cell">
                                    <p class="text-xs text-base-content/70">
                                        {{ $user->last_seen ? 'Ingresó '.$user->last_seen->diffForHumans() : 'Nunca ingresó' }}
                                    </p>
                                    <p class="text-xs text-base-content/40">
                                        Alta {{ $user->created_at?->diffForHumans() ?? 's/d' }}
                                    </p>
                                </td>

                                <td class="hidden sm:table-cell">
                                    <div class="flex gap-1">
                                        <span class="dui-tooltip dui-badge dui-badge-ghost dui-badge-sm" data-tip="Formularios">
                                            {{ $user->form_submissions_count }}
                                        </span>
                                        <span class="dui-tooltip dui-badge dui-badge-ghost dui-badge-sm" data-tip="Perdidas">
                                            {{ $user->lost_pets_count }}
                                        </span>
                                        <span class="dui-tooltip dui-badge dui-badge-ghost dui-badge-sm" data-tip="Encontradas">
                                            {{ $user->found_pets_count }}
                                        </span>
                                        <span class="dui-tooltip dui-badge dui-badge-ghost dui-badge-sm" data-tip="Avistadas">
                                            {{ $user->seen_pets_count }}
                                        </span>
                                        <span class="dui-tooltip dui-badge dui-badge-sm {{ $user->free_lost_posts_count >= $user->free_lost_post_allowance ? 'dui-badge-warning' : 'dui-badge-ghost' }}"
                                              data-tip="Perdidas publicadas / cupo">
                                            🎁 {{ $user->free_lost_posts_count }}/{{ $user->free_lost_post_allowance }}
                                        </span>
                                    </div>

                                    @can('grant waiver')
                                        <form action="{{ route('admin.users.free-post-allowance.update', $user) }}" method="POST" class="mt-1">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="allowance" value="{{ $user->free_lost_post_allowance + 1 }}">
                                            <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">
                                                + Habilitar otra publicación
                                            </button>
                                        </form>
                                    @endcan
                                </td>

                                @canany(['impersonate users', 'track users', 'ban users', 'manage messages'])
                                    <td>
                                        <div class="flex items-center justify-end gap-1">
                                            @role('root')
                                                <a href="{{ route('admin.users.show', $user) }}"
                                                   class="dui-btn dui-btn-ghost dui-btn-xs">
                                                    Roles
                                                </a>
                                            @endrole

                                            @can('track users')
                                                <a href="{{ route('admin.users.activity', $user) }}"
                                                   class="dui-tooltip dui-tooltip-left dui-btn dui-btn-ghost dui-btn-xs dui-btn-square"
                                                   data-tip="Ver actividad">
                                                    <x-dashboard.icon name="pulse" class="h-4 w-4" />
                                                </a>
                                            @endcan

                                            @can('manage messages')
                                                @if (auth()->id() !== $user->id)
                                                    <form action="{{ route('admin.messages.start', $user) }}" method="POST">
                                                        @csrf
                                                        <button type="submit"
                                                                class="dui-tooltip dui-tooltip-left dui-btn dui-btn-ghost dui-btn-xs dui-btn-square"
                                                                data-tip="Escribirle como equipo">
                                                            <x-dashboard.icon name="mail" class="h-4 w-4" />
                                                        </button>
                                                    </form>
                                                @endif
                                            @endcan

                                            @can('impersonate users')
                                                @if (auth()->id() !== $user->id && ! $user->hasRole('root'))
                                                    <form action="{{ route('admin.users.impersonate', $user) }}" method="POST">
                                                        @csrf
                                                        <button type="submit"
                                                                class="dui-tooltip dui-tooltip-left dui-btn dui-btn-ghost dui-btn-xs dui-btn-square"
                                                                data-tip="Suplantar">
                                                            <x-dashboard.icon name="user" class="h-4 w-4" />
                                                        </button>
                                                    </form>
                                                @endif
                                            @endcan

                                            @can('ban users')
                                                @if (auth()->id() !== $user->id && ! $user->hasRole('root'))
                                                    @if ($user->isBanned())
                                                        <form action="{{ route('admin.users.ban.update', $user) }}" method="POST">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="is_banned" value="0">
                                                            <button type="submit" class="dui-btn dui-btn-success dui-btn-outline dui-btn-xs">
                                                                Desbloquear
                                                            </button>
                                                        </form>
                                                        @can('system')
                                                            <a href="{{ route('admin.users.prune.show', $user) }}"
                                                               class="dui-btn dui-btn-error dui-btn-outline dui-btn-xs">
                                                                Eliminar
                                                            </a>
                                                        @endcan
                                                    @else
                                                        <button type="button"
                                                                class="dui-tooltip dui-tooltip-left dui-btn dui-btn-ghost dui-btn-xs dui-btn-square text-error"
                                                                data-tip="Bloquear"
                                                                @click="banTarget = { name: @js($user->name), action: @js(route('admin.users.ban.update', $user)) }">
                                                            <x-dashboard.icon name="warning" class="h-4 w-4" />
                                                        </button>
                                                    @endif
                                                @endif
                                            @endcan
                                        </div>
                                    </td>
                                @endcanany
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <x-dashboard.empty
                                        icon="users"
                                        title="Sin usuarios"
                                        description="Ningún usuario coincide con la búsqueda o el filtro aplicado." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($users->hasPages())
            <div class="mt-4">
                {{ $users->links() }}
            </div>
        @endif

        <div class="dui-modal dui-modal-bottom sm:dui-modal-middle" :class="banTarget && 'dui-modal-open'" x-cloak>
            <div class="dui-modal-box">
                <h3 class="text-lg font-semibold">Bloquear usuario</h3>
                <p class="mt-1 text-sm text-base-content/60">
                    Vas a bloquear a <span class="font-medium text-base-content" x-text="banTarget?.name"></span>.
                    No podrá iniciar sesión ni publicar hasta que lo desbloquees, y su email y cuentas de Google o Facebook no podrán abrir otra cuenta.
                </p>

                <form method="POST" :action="banTarget?.action" class="mt-4 flex flex-col gap-3">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_banned" value="1">

                    <textarea name="ban_reason"
                              required
                              rows="3"
                              maxlength="2000"
                              placeholder="Motivo del bloqueo (queda registrado en la actividad)"
                              class="dui-textarea dui-textarea-bordered w-full"></textarea>

                    <div class="dui-modal-action mt-0">
                        <button type="button" class="dui-btn dui-btn-ghost dui-btn-sm" @click="banTarget = null">Cancelar</button>
                        <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">Bloquear</button>
                    </div>
                </form>
            </div>

            <div class="dui-modal-backdrop" @click="banTarget = null"></div>
        </div>
    </div>
@endsection
