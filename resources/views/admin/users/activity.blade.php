@extends('layouts.dashboard')

@section('title', 'Actividad de '.$user->name.' - Misión Mascota')

@section('heading', 'Actividad de '.$user->name)
@section('subheading', 'Publicaciones, formularios y eventos registrados de la cuenta')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.users.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Volver a usuarios
        </a>
    </div>

    @if ($user->isBanned())
        <div class="dui-alert dui-alert-error">
            <div>
                <p class="font-semibold">Cuenta bloqueada {{ $user->banned_at?->diffForHumans() }}</p>
                @if ($user->ban_reason)
                    <p class="text-sm opacity-80">{{ $user->ban_reason }}</p>
                @endif
            </div>
        </div>
    @endif

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center gap-4 p-4 sm:p-5">
            @if ($user->avatar)
                <img src="{{ $user->avatar }}" alt="" class="h-14 w-14 shrink-0 rounded-full object-cover">
            @else
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-base-200 text-xl font-semibold uppercase text-base-content/60">
                    {{ Str::substr($user->name, 0, 1) }}
                </span>
            @endif

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-lg font-semibold">{{ $user->name }}</p>
                    @foreach ($user->getRoleNames() as $role)
                        <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $role }}</span>
                    @endforeach
                    @if ($user->email_verified_at)
                        <span class="dui-badge dui-badge-success dui-badge-outline dui-badge-sm">Email verificado</span>
                    @else
                        <span class="dui-badge dui-badge-ghost dui-badge-sm">Email sin verificar</span>
                    @endif
                </div>

                <p class="mt-1 text-sm text-base-content/60">
                    {{ $user->email }} · ID {{ $user->id }}{{ $user->username ? ' · @'.$user->username : '' }}
                </p>
                <p class="text-xs text-base-content/40">
                    Alta {{ $user->created_at?->format('d/m/Y H:i') ?? 's/d' }}
                    · {{ $user->last_seen ? 'último ingreso '.$user->last_seen->diffForHumans() : 'nunca ingresó' }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($user->username)
                    <a href="{{ route('user.profile.public', ['username' => $user->username]) }}"
                       target="_blank" rel="noopener"
                       class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">Ver perfil</a>
                @endif

                @can('manage messages')
                    @if (auth()->id() !== $user->id)
                        <form action="{{ route('admin.messages.start', $user) }}" method="POST">
                            @csrf
                            <button type="submit" class="dui-btn dui-btn-primary dui-btn-outline dui-btn-sm">Escribirle como equipo</button>
                        </form>
                    @endif
                @endcan

                @can('impersonate users')
                    @if (auth()->id() !== $user->id && ! $user->hasRole('root'))
                        <form action="{{ route('admin.users.impersonate', $user) }}" method="POST">
                            @csrf
                            <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm">Suplantar</button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat label="Perdidas" :value="$lostPets->count()" icon="search" tone="warning" />
        <x-dashboard.stat label="Encontradas" :value="$foundPets->count()" icon="heart" tone="success" />
        <x-dashboard.stat label="Avistadas" :value="$seenPets->count()" icon="eye" tone="info" />
        <x-dashboard.stat label="Formularios" :value="$formSubmissions->count()" icon="inbox" tone="secondary" />
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-dashboard.panel title="Mascotas perdidas" :subtitle="$lostPets->count().' publicaciones'">
            @forelse ($lostPets as $lostPet)
                <x-dashboard.row
                    :title="$lostPet->petable?->name ?: 'Sin nombre'"
                    :meta="($lostPet->petable?->breed ?: 'Sin raza').' · '.$lostPet->created_at?->format('d/m/Y')"
                    :href="$lostPet->petable ? route('pet.profile', $lostPet->petable) : null"
                    :thumb="$lostPet->getThumbnailURL()"
                    icon="paw">
                    <x-ui.post-status-badge :status="$lostPet->status" />
                </x-dashboard.row>
            @empty
                <x-dashboard.empty icon="paw" title="Sin mascotas perdidas" />
            @endforelse
        </x-dashboard.panel>

        <x-dashboard.panel title="Mascotas encontradas" :subtitle="$foundPets->count().' publicaciones'">
            @forelse ($foundPets as $foundPet)
                <x-dashboard.row
                    :title="$foundPet->petable?->name ?: 'Sin nombre'"
                    :meta="($foundPet->petable?->breed ?: 'Sin raza').' · '.$foundPet->created_at?->format('d/m/Y')"
                    :href="$foundPet->petable ? route('pet.profile', $foundPet->petable) : null"
                    :thumb="$foundPet->getThumbnailURL()"
                    icon="heart">
                    <x-ui.post-status-badge :status="$foundPet->status" />
                </x-dashboard.row>
            @empty
                <x-dashboard.empty icon="heart" title="Sin mascotas encontradas" />
            @endforelse
        </x-dashboard.panel>

        <x-dashboard.panel title="Mascotas avistadas" :subtitle="$seenPets->count().' publicaciones'">
            @forelse ($seenPets as $seenPet)
                <x-dashboard.row
                    :title="$seenPet->petable?->name ?: 'Sin nombre'"
                    :meta="($seenPet->petable?->breed ?: 'Sin raza').' · '.$seenPet->created_at?->format('d/m/Y')"
                    :href="$seenPet->petable ? route('pet.profile', $seenPet->petable) : null"
                    :thumb="$seenPet->getThumbnailURL()"
                    icon="eye">
                    <x-ui.post-status-badge :status="$seenPet->status" />
                </x-dashboard.row>
            @empty
                <x-dashboard.empty icon="eye" title="Sin mascotas avistadas" />
            @endforelse
        </x-dashboard.panel>

        <x-dashboard.panel title="Formularios enviados" :subtitle="$formSubmissions->count().' envíos'">
            @forelse ($formSubmissions as $submission)
                <x-dashboard.row
                    :title="'#'.$submission->id"
                    :meta="$submission->typeLabel().' · '.$submission->created_at?->format('d/m/Y H:i')"
                    :badge="$submission->isProcessed() ? 'Procesado' : 'Pendiente'"
                    :badge-tone="$submission->isProcessed() ? 'success' : 'warning'"
                    icon="inbox" />
            @empty
                <x-dashboard.empty icon="inbox" title="Sin formularios enviados" />
            @endforelse
        </x-dashboard.panel>
    </div>

    <x-dashboard.panel title="Registro de actividad" :subtitle="$activities->count().' eventos recientes'">
        @if ($activities->isEmpty())
            <x-dashboard.empty icon="pulse" title="Sin actividad registrada" />
        @else
            <div class="overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr>
                            <th>Momento</th>
                            <th>Evento</th>
                            <th class="hidden md:table-cell">Sujeto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activities as $activity)
                            <tr @class([
                                'bg-error/5' => $activity->getProperty('type') === 'error',
                                'bg-warning/5' => $activity->getProperty('type') === 'warn',
                            ])>
                                <td class="whitespace-nowrap text-xs text-base-content/50">
                                    <time title="{{ $activity->created_at }}">{{ $activity->created_at->diffForHumans() }}</time>
                                </td>
                                <td class="text-sm">{{ $activity->description }}</td>
                                <td class="hidden md:table-cell">
                                    @if ($activity->subject)
                                        <code class="text-xs text-base-content/50">{{ Str::limit(json_encode($activity->subject), 90) }}</code>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-dashboard.panel>
@endsection
