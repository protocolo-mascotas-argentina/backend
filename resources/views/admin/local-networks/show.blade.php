@extends('layouts.admin')

@section('title', 'Red Local: ' . $network->name)

@section('content')
    <div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <a href="{{ route('admin.local-networks.index') }}"
                class="text-sm text-gray-500 dark:text-gray-400 hover:underline">&larr; Volver a Redes Locales</a>
            <h1 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ $network->name }}</h1>
            <p class="mt-1 text-gray-600 dark:text-gray-300">
                {{ $network->area_label ?? 'Sin zona definida' }} · Radio {{ $network->radius_km }} km ·
                Estado: {{ $network->status->label() }}
            </p>
            @if ($network->description)
                <p class="mt-3 text-gray-700 dark:text-gray-200">{{ $network->description }}</p>
            @endif
        </div>

        @if (session('success'))
            <div class="mb-6 rounded-lg bg-green-100 dark:bg-green-900 px-4 py-3 text-green-800 dark:text-green-100">
                {{ session('success') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-6 rounded-lg bg-red-100 dark:bg-red-900 px-4 py-3 text-red-800 dark:text-red-100">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mb-8 flex flex-wrap items-center gap-3">
            @if ($network->isForming())
                <form method="POST" action="{{ route('admin.local-networks.approve', $network) }}">
                    @csrf
                    <button type="submit" class="dui-btn dui-btn-success dui-btn-sm">Aprobar red</button>
                </form>
            @endif
            @if ($network->isJoinable())
                <form method="POST" action="{{ route('admin.local-networks.close', $network) }}">
                    @csrf
                    <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm">Cerrar red</button>
                </form>
                <a href="{{ route('local-network.show', $network) }}" class="dui-btn dui-btn-ghost dui-btn-sm">Ver página pública</a>
            @endif
            @if ($network->origin)
                <span class="text-sm text-gray-500 dark:text-gray-400">Origen: {{ $network->origin->label() }}</span>
            @endif
        </div>

        {{-- Health --}}
        <div class="mb-8 grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="rounded-lg bg-white dark:bg-gray-800 shadow p-4">
                <p class="text-xs uppercase text-gray-500 dark:text-gray-400">Integrantes activos</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $health['active_members'] }}</p>
            </div>
            <div class="rounded-lg bg-white dark:bg-gray-800 shadow p-4">
                <p class="text-xs uppercase text-gray-500 dark:text-gray-400">Sin verificar email</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $health['pending_members'] }}</p>
            </div>
            <div class="rounded-lg bg-white dark:bg-gray-800 shadow p-4">
                <p class="text-xs uppercase text-gray-500 dark:text-gray-400">Activos últimos {{ config('biz.local_network.active_window_days') }} días</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                    {{ $health['active_ratio'] === null ? '—' : $health['active_ratio'] . '%' }}
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $health['acting_members'] }} con al menos una misión</p>
            </div>
            <div class="rounded-lg bg-white dark:bg-gray-800 shadow p-4">
                <p class="text-xs uppercase text-gray-500 dark:text-gray-400">Misiones hechas</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $health['checkins'] }}</p>
            </div>
        </div>

        {{-- Cases and missions --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Casos y misiones</h2>
            @forelse ($network->cases as $case)
                <div class="py-3 border-b border-gray-100 dark:border-gray-700 last:border-0">
                    <a href="{{ route('pet.profile', $case->pet) }}" class="font-medium text-gray-900 dark:text-white hover:underline">
                        {{ $case->pet->reference() }} · {{ $case->pet->name ?? 'Sin nombre' }}
                    </a>
                    <ul class="mt-2 space-y-1">
                        @foreach ($network->missions->where('pet_id', $case->pet_id) as $mission)
                            <li class="flex items-center justify-between gap-3 text-sm">
                                <span class="text-gray-700 dark:text-gray-300">{{ $mission->title }}</span>
                                <span class="shrink-0 text-gray-500 dark:text-gray-400">{{ $mission->checkins_count }} hecho(s) · {{ $mission->status->label() }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">Esta red todavía no tiene casos. Creala desde un MMN para sumar el primero.</p>
            @endforelse
        </div>

        {{-- Suggested participants --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Sugeridos</h2>
            <p class="mt-1 mb-4 text-sm text-gray-600 dark:text-gray-300">
                Familias reencontradas y autores de avistamientos de la zona, y familias que buscan ahora.
                Ya excluimos integrantes, personas invitadas en los últimos {{ config('biz.local_network.invite_cooldown_days') }} días, quienes dijeron que no y quienes pidieron no recibir más invitaciones.
            </p>
            @if ($suggestions['helpers']->isEmpty() && $suggestions['beneficiaries']->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">No hay personas para sugerir en este radio ahora.</p>
            @else
                <form method="POST" action="{{ route('admin.local-networks.invites.store', $network) }}">
                    @csrf
                    @foreach (['helpers' => 'Pueden ayudar', 'beneficiaries' => 'Están buscando ahora'] as $group => $label)
                        @if ($suggestions[$group]->isNotEmpty())
                            <h3 class="mt-4 mb-2 text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $label }} ({{ $suggestions[$group]->count() }})</h3>
                            <div class="space-y-1 max-h-72 overflow-y-auto">
                                @foreach ($suggestions[$group] as $person)
                                    <label class="flex items-start gap-3 rounded-md p-2 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                        <input type="checkbox" name="user_ids[]" value="{{ $person['user_id'] }}" checked class="mt-1 rounded border-gray-300 dark:border-gray-600">
                                        <span class="text-sm">
                                            <span class="font-medium text-gray-900 dark:text-white">{{ $person['name'] ?? $person['email'] }}</span>
                                            <span class="text-gray-500 dark:text-gray-400">{{ $person['email'] }}</span>
                                            <span class="block text-xs text-gray-500 dark:text-gray-400">
                                                {{ $person['area'] ?? 'Zona sin nombre' }} · {{ $person['distance_km'] }} km
                                                @if ($person['reunited']) · reencontrada @endif
                                                @if ($person['wants_search_walks']) · <span class="font-semibold text-emerald-700 dark:text-emerald-300">🚶 quiere caminatas</span> @endif
                                                @if ($person['sightings'] > 0) · {{ $person['sightings'] }} avistamiento(s) @endif
                                                @if ($person['votes'] > 0) · {{ $person['votes'] }} voto(s) @endif
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    @endforeach
                    <button type="submit" class="mt-4 dui-btn dui-btn-success dui-btn-sm">Invitar a los seleccionados</button>
                </form>
            @endif
        </div>

        {{-- Invite candidates --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-8"
            x-data="localNetworkInvites({
                candidatesUrl: '{{ route('admin.local-networks.candidates') }}',
                lat: {{ $network->center_lat }},
                lng: {{ $network->center_lng }},
                radius: {{ $network->radius_km }},
            })" x-init="fetchCandidates()">

            <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Invitar integrantes</h2>

            <form method="POST" action="{{ route('admin.local-networks.invites.store', $network) }}" @submit="prepare($event)">
                @csrf

                <div class="mb-4">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-200">
                            Vecinos con casos activos dentro del radio
                        </p>
                        <button type="button" @click="fetchCandidates()"
                            class="text-sm text-green-600 hover:text-green-700">Actualizar</button>
                    </div>

                    <template x-if="loading">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Buscando candidatos…</p>
                    </template>

                    <template x-if="!loading && candidates.length === 0">
                        <p class="text-sm text-gray-500 dark:text-gray-400">No se encontraron vecinos con casos activos en la zona.</p>
                    </template>

                    <label class="mb-2 flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200" x-show="!loading && candidates.length > 0">
                        <input type="checkbox" x-model="onlySearchWalks" class="rounded border-gray-300 text-green-600">
                        Sólo quienes quieren caminatas solidarias
                        (<span x-text="candidates.filter(c => c.wants_search_walks).length"></span>)
                    </label>

                    <div class="space-y-2 max-h-80 overflow-y-auto" x-show="!loading && candidates.length > 0">
                        <template x-for="candidate in visibleCandidates" :key="candidate.user_id">
                            <label class="flex items-start gap-3 p-3 rounded-md border border-gray-200 dark:border-gray-700">
                                <input type="checkbox" name="user_ids[]" :value="candidate.user_id"
                                    class="mt-1 rounded border-gray-300 text-green-600">
                                <span class="text-sm">
                                    <span class="font-medium text-gray-900 dark:text-white" x-text="candidate.name || candidate.email"></span>
                                    <span x-show="candidate.wants_search_walks" class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200">🚶 quiere caminatas</span>
                                    <span class="block text-gray-500 dark:text-gray-400" x-text="candidate.email"></span>
                                    <span class="block text-gray-500 dark:text-gray-400"
                                        x-text="candidate.posts.length + ' caso(s) · más cercano ' + nearest(candidate) + ' km'"></span>
                                </span>
                            </label>
                        </template>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                        Emails adicionales (uno por línea)
                    </label>
                    <textarea x-model="emailsRaw" rows="3"
                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm"
                        placeholder="persona@ejemplo.com"></textarea>
                </div>

                <template x-for="email in emailList" :key="email">
                    <input type="hidden" name="emails[]" :value="email">
                </template>

                <button type="submit"
                    class="dui-btn dui-btn-success dui-btn-sm">
                    Enviar invitaciones
                </button>
            </form>
        </div>

        {{-- Members --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">
                Integrantes ({{ $network->members->count() }})
            </h2>
            @forelse ($network->members as $member)
                <div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-700 last:border-0">
                    <span class="text-gray-900 dark:text-white">{{ $member->user->name }}</span>
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $member->role->label() }} · {{ $member->status?->label() }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">Todavía no hay integrantes confirmados.</p>
            @endforelse
        </div>

        {{-- Invites --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">
                Invitaciones ({{ $network->invites->count() }})
            </h2>
            @forelse ($network->invites as $invite)
                <div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-700 last:border-0">
                    <span class="text-gray-900 dark:text-white">{{ $invite->name ?? $invite->email }}</span>
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $invite->status->label() }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">Todavía no se enviaron invitaciones.</p>
            @endforelse
        </div>
    </div>

    <script @cspNonce>
        function localNetworkInvites(config) {
            return {
                loading: false,
                candidates: [],
                onlySearchWalks: false,
                emailsRaw: '',
                get visibleCandidates() {
                    return this.onlySearchWalks
                        ? this.candidates.filter(c => c.wants_search_walks)
                        : this.candidates;
                },
                get emailList() {
                    return this.emailsRaw
                        .split(/[\n,;]+/)
                        .map(e => e.trim())
                        .filter(e => e.length > 0);
                },
                nearest(candidate) {
                    return Math.min(...candidate.posts.map(p => p.distance_km));
                },
                async fetchCandidates() {
                    this.loading = true;
                    try {
                        const url = new URL(config.candidatesUrl, window.location.origin);
                        url.searchParams.set('lat', config.lat);
                        url.searchParams.set('lng', config.lng);
                        url.searchParams.set('radius_km', config.radius);
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        this.candidates = data.candidates || [];
                    } catch (e) {
                        this.candidates = [];
                    } finally {
                        this.loading = false;
                    }
                },
                prepare() {
                    // hidden email inputs are rendered reactively from emailList
                },
            };
        }
    </script>
@endsection
