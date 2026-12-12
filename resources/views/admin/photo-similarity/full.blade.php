@extends('layouts.admin')

@section('title', 'Búsqueda completa por foto')

@section('content')
    <div class="container mx-auto p-6">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Búsqueda completa por foto</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Compara las fotos de una mascota contra todas las fotos indexadas, sin filtrar por especie, sexo, zona ni fechas. Sirve para encontrar coincidencias que el motor no vio por datos mal cargados.
                </p>
            </div>
            <a href="{{ route('admin.photo-similarity.index') }}" class="text-sm text-orange-600 dark:text-orange-400 hover:underline">← Similitud de fotos</a>
        </div>

        <div class="mb-6">
            @include('admin._flash')
        </div>

        @unless($enabled)
            <div class="mb-6 rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800 dark:border-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300">
                La similitud de fotos está deshabilitada (<code class="font-mono">PHOTO_SIMILARITY_ENABLED</code>). Se muestran los resultados ya calculados.
            </div>
        @endunless

        <form method="POST" action="{{ route('admin.photo-similarity.full.trigger') }}" class="mb-4 flex flex-wrap items-end gap-4 bg-white dark:bg-gray-800 rounded-lg shadow p-4">
            @csrf
            <label class="flex flex-col gap-1 text-sm text-gray-700 dark:text-gray-300">
                Mascota (MMN)
                <input type="text" name="pet" required placeholder="MMN 1559" value="{{ old('pet', $seed['pet_id'] ?? $reference) }}"
                       class="w-40 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm">
            </label>
            <button type="submit" @disabled(! $enabled)
                    class="px-4 py-2 rounded-md bg-orange-600 text-white text-sm font-medium hover:bg-orange-700 disabled:cursor-not-allowed disabled:opacity-50">
                {{ $run ? 'Recalcular búsqueda' : 'Buscar en todas las fotos' }}
            </button>
            <p class="w-full text-xs text-gray-500 dark:text-gray-400">
                Hay {{ number_format($unindexed) }} publicaciones activas sin fotos indexadas: la búsqueda no las ve. Se suman con <code class="font-mono">app:backfill-photo-embeddings</code>.
            </p>
        </form>

        @if($seed)
            <div class="mb-6 bg-white dark:bg-gray-800 rounded-lg shadow p-4 text-sm">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                    <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $seed['name'] }}</span>
                    <span class="text-gray-600 dark:text-gray-400">{{ $seed['kind_label'] }} · MMN {{ $seed['pet_id'] }}</span>
                    <span class="text-gray-600 dark:text-gray-400">{{ $seed['species_label'] }} · {{ $seed['gender_label'] }}</span>
                    <span class="text-gray-600 dark:text-gray-400">{{ $seed['zone'] }}@if($seed['date']) · {{ $seed['date'] }}@endif</span>
                    <span class="text-gray-600 dark:text-gray-400">{{ $seed['status_label'] }}</span>
                    @if($seed['edit_url'])
                        <a href="{{ $seed['edit_url'] }}" class="text-orange-600 dark:text-orange-400 hover:underline">Corregir datos</a>
                    @endif
                    @can('view private pet details')
                        <a href="{{ route('admin.pet-features.show', ['pet' => $seed['pet_id'], 'parecidas' => 1]) }}" class="text-orange-600 dark:text-orange-400 hover:underline">Señas parecidas</a>
                    @endcan
                </div>
            </div>
        @endif

        @if($run && ! $run->status->isFinished())
            <div class="mb-6 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800 dark:border-blue-800 dark:bg-blue-900/20 dark:text-blue-300"
                 x-data="{
                    status: @js($run->status->value),
                    label: @js($run->status->label()),
                    stalled: false,
                    startedAt: Date.now(),
                    init() {
                        const timer = setInterval(async () => {
                            try {
                                const response = await fetch(@js(route('admin.photo-similarity.full.status', $run)), { headers: { Accept: 'application/json' } });
                                const data = await response.json();
                                this.status = data.status;
                                this.label = data.label;
                                if (data.finished) {
                                    clearInterval(timer);
                                    window.location.reload();
                                }
                            } catch (error) {
                                console.error(error);
                            }
                            this.stalled = this.status === 'queued' && Date.now() - this.startedAt > 120000;
                        }, 5000);
                    },
                 }">
                <span class="font-medium" x-text="label">{{ $run->status->label() }}</span> · la página se actualiza sola cuando termine.
                <div x-show="stalled" x-cloak class="mt-1 text-red-700 dark:text-red-300">
                    {{ $stalledHint }}
                </div>
            </div>
        @elseif($run)
            <div class="mb-4 text-sm text-gray-600 dark:text-gray-400">
                <span title="{{ $run->status->hint() }}">{{ $run->status->label() }}</span>
                · {{ $run->finished_at?->diffForHumans() ?? $run->created_at?->diffForHumans() }}
                @if($run->triggeredBy) · {{ $run->triggeredBy->name }}@endif
                · {{ count($rows) }} resultados desde {{ $minScore }}%
                @if($run->error)
                    <div class="mt-1 text-xs text-red-700 dark:text-red-300 font-mono break-all">{{ $run->error }}</div>
                @endif
            </div>
        @endif

        @if($seed && $run && $run->status->isFinished())
            @if($rows === [])
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    No hay fotos parecidas desde {{ $minScore }}%. {{ $run->status->hint() }}
                </div>
            @else
                <div x-data="{
                        seedSpecies: @js($seed['species']),
                        seedGender: @js($seed['gender']),
                        species: @js($seed['species'] ?? 'all'),
                        gender: 'all',
                        sameSide: false,
                        showInactive: true,
                        hideKnown: true,
                        visited: [],
                        copied: false,
                        storageKey: @js('full-photo-search:visited:'.$seed['pet_id']),
                        init() {
                            try {
                                this.visited = JSON.parse(localStorage.getItem(this.storageKey) ?? '[]');
                            } catch (e) {
                                this.visited = [];
                            }
                        },
                        save() {
                            try {
                                localStorage.setItem(this.storageKey, JSON.stringify(this.visited));
                            } catch (e) {}
                        },
                        remember(pet) {
                            this.visited = [pet, ...this.visited.filter((item) => item.id !== pet.id)];
                            this.save();
                        },
                        forget(id) {
                            this.visited = this.visited.filter((item) => item.id !== id);
                            this.save();
                        },
                        clearVisited() {
                            this.visited = [];
                            this.save();
                        },
                        wasVisited(id) {
                            return this.visited.some((item) => item.id === id);
                        },
                        async copyVisited() {
                            try {
                                await navigator.clipboard.writeText(this.visited.map((item) => 'MMN ' + item.id).join('\n'));
                                this.copied = true;
                                setTimeout(() => this.copied = false, 1500);
                            } catch (e) {}
                        },
                        visible(row) {
                            if (this.species !== 'all' && row.species !== this.species) return false;
                            if (this.gender === 'same' && row.gender !== this.seedGender) return false;
                            if (this.gender === 'compatible' && ! this.compatible(row.gender)) return false;
                            if (! this.sameSide && row.sameSide) return false;
                            if (! this.showInactive && ! row.active) return false;
                            if (this.hideKnown && row.known) return false;
                            return true;
                        },
                        compatible(gender) {
                            const open = [null, 'U'];
                            return open.includes(gender) || open.includes(this.seedGender) || gender === this.seedGender;
                        },
                     }">
                    <div class="mb-4 flex flex-wrap items-end gap-4 bg-white dark:bg-gray-800 rounded-lg shadow p-4 text-sm text-gray-700 dark:text-gray-300">
                        <label class="flex flex-col gap-1">
                            Especie
                            <select x-model="species" class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm">
                                <option value="all">Todas</option>
                                <option value="D">Perro</option>
                                <option value="C">Gato</option>
                            </select>
                        </label>
                        <label class="flex flex-col gap-1">
                            Sexo
                            <select x-model="gender" class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm">
                                <option value="all">Todos</option>
                                <option value="compatible">Compatible</option>
                                <option value="same">Mismo</option>
                            </select>
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="checkbox" x-model="sameSide" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                            Mismo tipo (posibles duplicados)
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="checkbox" x-model="showInactive" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                            Incluir no activas
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="checkbox" x-model="hideKnown" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                            Ocultar ya conocidos
                        </label>
                    </div>

                    {{-- Results opened from this page, newest first, kept per searched pet in this browser --}}
                    <div x-show="visited.length > 0" x-cloak class="sticky top-2 z-10 mb-4 bg-white dark:bg-gray-800 rounded-lg shadow p-3 text-sm text-gray-700 dark:text-gray-300">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-gray-900 dark:text-gray-100">Revisadas (<span x-text="visited.length"></span>)</span>
                            <div class="flex gap-3 text-xs">
                                <button type="button" @click="copyVisited()" class="text-orange-600 dark:text-orange-400 hover:underline" x-text="copied ? 'Copiado' : 'Copiar MMNs'"></button>
                                <button type="button" @click="clearVisited()" class="text-gray-500 dark:text-gray-400 hover:underline">Vaciar</button>
                            </div>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <template x-for="item in visited" :key="item.id">
                                <div class="flex items-center gap-1.5 rounded-full bg-gray-100 dark:bg-gray-900 py-0.5 pl-0.5 pr-2">
                                    <template x-if="item.photo">
                                        <img :src="item.photo" alt="" class="h-7 w-7 rounded-full object-cover">
                                    </template>
                                    <a :href="item.url" target="_blank" class="text-xs font-semibold text-gray-900 dark:text-gray-100 hover:text-orange-600 dark:hover:text-orange-400" :title="item.name" x-text="'MMN ' + item.id"></a>
                                    <button type="button" @click="forget(item.id)" class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200" aria-label="Quitar">&times;</button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="flex flex-col gap-4">
                        @foreach($rows as $row)
                            <div x-data="{ pet: @js(['id' => $row['pet_id'], 'name' => $row['name'], 'photo' => $row['photo_url'], 'url' => $row['profile_url']]) }"
                                 x-show="visible(@js(['species' => $row['species'], 'gender' => $row['gender'], 'sameSide' => $row['same_side'], 'active' => $row['active'], 'known' => $row['known'] !== null]))"
                                 class="bg-white dark:bg-gray-800 rounded-lg shadow p-4 flex flex-col gap-4 md:flex-row md:items-center"
                                 :class="wasVisited(pet.id) && 'ring-2 ring-orange-300 dark:ring-orange-700'">
                                <div class="flex gap-2 md:w-2/5">
                                    @if($row['seed_photo_url'])
                                        <img src="{{ $row['seed_photo_url'] }}" alt="Foto de {{ $seed['name'] }}" loading="lazy"
                                             class="h-28 w-28 flex-none rounded-md object-cover bg-gray-100 dark:bg-gray-900">
                                    @else
                                        <div class="h-28 w-28 flex-none rounded-md bg-gray-100 dark:bg-gray-900 flex items-center justify-center text-center text-xs text-gray-400 dark:text-gray-500 p-2">
                                            Foto no disponible
                                        </div>
                                    @endif
                                    @if($row['photo_url'] && $row['profile_url'])
                                        <a href="{{ $row['profile_url'] }}" target="_blank" @click="remember(pet)" @auxclick="remember(pet)" class="relative flex-none">
                                            <img src="{{ $row['photo_url'] }}" alt="Foto de {{ $row['name'] }}" loading="lazy"
                                                 class="h-28 w-28 rounded-md object-cover bg-gray-100 dark:bg-gray-900 hover:opacity-90">
                                            <span x-show="wasVisited(pet.id)" x-cloak class="absolute left-1 top-1 rounded bg-orange-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">Revisada</span>
                                        </a>
                                    @elseif($row['photo_url'])
                                        <img src="{{ $row['photo_url'] }}" alt="Foto de {{ $row['name'] }}" loading="lazy"
                                             class="h-28 w-28 flex-none rounded-md object-cover bg-gray-100 dark:bg-gray-900">
                                    @else
                                        <div class="h-28 w-28 flex-none rounded-md bg-gray-100 dark:bg-gray-900 flex items-center justify-center text-center text-xs text-gray-400 dark:text-gray-500 p-2">
                                            Foto no disponible
                                        </div>
                                    @endif
                                </div>

                                <div class="md:w-1/6 flex flex-col items-center gap-1 text-center">
                                    <span @class([
                                        'inline-flex items-center rounded-full px-3 py-1 text-lg font-bold',
                                        'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' => $row['tone'] === 'high',
                                        'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300' => $row['tone'] === 'medium',
                                        'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300' => $row['tone'] === 'low',
                                    ])>{{ $row['score'] }}%</span>
                                    @if($row['known'])
                                        @if($row['known']['url'])
                                            <a href="{{ $row['known']['url'] }}" class="text-xs text-orange-600 dark:text-orange-400 hover:underline">{{ $row['known']['label'] }}</a>
                                        @else
                                            <span class="text-xs text-gray-500 dark:text-gray-400">{{ $row['known']['label'] }}</span>
                                        @endif
                                    @endif
                                    @if($row['same_side'])
                                        <span class="text-xs text-gray-500 dark:text-gray-400">Mismo tipo</span>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1 text-sm">
                                    @if($row['profile_url'])
                                        <a href="{{ $row['profile_url'] }}" target="_blank" @click="remember(pet)" @auxclick="remember(pet)" class="font-semibold text-gray-900 dark:text-gray-100 hover:text-orange-600 dark:hover:text-orange-400">{{ $row['name'] }}</a>
                                    @else
                                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $row['name'] }}</span>
                                    @endif
                                    <div class="text-gray-500 dark:text-gray-400">{{ $row['kind_label'] }} · MMN {{ $row['pet_id'] }}</div>
                                    <div class="text-gray-500 dark:text-gray-400">
                                        <span @class(['font-medium text-red-700 dark:text-red-300' => $row['species'] !== $seed['species']])>{{ $row['species_label'] }}</span>
                                        · <span @class(['font-medium text-red-700 dark:text-red-300' => $row['gender'] !== $seed['gender']])>{{ $row['gender_label'] }}</span>
                                    </div>
                                    <div class="text-gray-500 dark:text-gray-400">{{ $row['zone'] }}@if($row['date']) · {{ $row['date'] }}@endif</div>
                                    <div class="text-gray-500 dark:text-gray-400">{{ $row['status_label'] }}</div>
                                </div>

                                <div class="flex flex-col items-start gap-2 md:items-end text-sm">
                                    @if($row['action'] && ! $row['known'])
                                        <form method="POST" action="{{ route('admin.photo-similarity.full.link') }}">
                                            @csrf
                                            <input type="hidden" name="seed" value="{{ $seed['pet_id'] }}">
                                            <input type="hidden" name="match" value="{{ $row['pet_id'] }}">
                                            <button type="submit" class="px-3 py-1.5 rounded-md bg-orange-600 text-white text-xs font-medium hover:bg-orange-700">
                                                {{ $row['action'] === 'comparison' ? 'Crear coincidencia' : 'Crear avistaje' }}
                                            </button>
                                        </form>
                                        @if($row['action'] === 'comparison' && (! $row['active'] || ! $seed['active']))
                                            <span class="text-xs text-gray-500 dark:text-gray-400">Publicación no activa: reactivala para abrir un caso.</span>
                                        @endif
                                    @endif
                                    @if($row['profile_url'])
                                        <a href="{{ $row['profile_url'] }}" target="_blank" @click="remember(pet)" @auxclick="remember(pet)" class="text-xs text-orange-600 dark:text-orange-400 hover:underline">Ver ficha</a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @elseif(! $seed)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                Ingresá el número de una mascota para buscar en todas las fotos.
            </div>
        @elseif(! $run)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                Todavía no se hizo una búsqueda completa para esta mascota.
            </div>
        @endif
    </div>
@endsection
