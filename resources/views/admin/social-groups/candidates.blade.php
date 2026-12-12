@extends('layouts.dashboard')

@section('title', 'Cola de revisión de grupos')
@section('heading', 'Cola de revisión de grupos')
@section('subheading', 'Grupos sugeridos por la búsqueda con IA: lo rechazado o descartado no vuelve a aparecer')

@section('content')
    <div class="flex flex-col gap-6">

        <div class="flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('admin.social-groups.index') }}" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                Ver directorio
            </a>
        </div>

        @include('admin.social-groups._flash')

        @if ($canDiscover)
            <form method="POST" action="{{ route('admin.social-groups.candidates.discover') }}"
                class="dui-card border border-base-300 bg-base-100 p-4"
                x-data="socialGroupSearchForm({
                    caseUrl: '{{ route('admin.social-groups.candidates.case-scope', ['pet' => '__MMN__']) }}',
                    state: @js(old('state')),
                    city: @js(old('city')),
                    neighborhood: @js(old('neighborhood')),
                    species: @js(old('species')),
                    mmn: @js(old('mmn')),
                })">
                @csrf
                <h2 class="text-lg font-bold text-base-content">Importar grupos con IA</h2>
                <p class="mb-3 text-sm text-base-content/60">
                    Elegí la zona a rastrear. Cuanto más específico el barrio, más locales son los grupos que trae.
                    La búsqueda corre en segundo plano.
                </p>

                <div class="mb-3 flex flex-wrap items-end gap-2 rounded-lg border border-base-300 bg-base-200/60 p-3">
                    <label class="dui-form-control w-40">
                        <span class="dui-label-text mb-1">Desde un caso (MMN)</span>
                        <input type="number" min="1" name="mmn" x-model="mmn" placeholder="12345"
                            class="dui-input dui-input-bordered dui-input-sm w-full">
                    </label>
                    <button type="button" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm"
                        x-bind:disabled="loading || ! mmn" x-on:click="loadCase()">
                        <span x-show="! loading">Cargar zona del caso</span>
                        <span x-show="loading" x-cloak>Cargando…</span>
                    </button>
                    <p class="text-xs text-base-content/60" x-show="caseLabel" x-cloak>
                        Zona cargada: <span class="font-medium" x-text="caseLabel"></span>. Podés ajustarla antes de buscar.
                    </p>
                    <p class="text-xs text-error" x-show="caseError" x-cloak x-text="caseError"></p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <label class="dui-form-control w-full">
                        <span class="dui-label-text mb-1">Provincia</span>
                        <select name="state" required x-model="state"
                            class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100 leading-none">
                            <option value="">Elegí una provincia</option>
                            @foreach ($states as $state)
                                <option value="{{ $state }}">{{ $state }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="dui-form-control w-full">
                        <span class="dui-label-text mb-1">Localidad</span>
                        <input type="text" name="city" maxlength="255" placeholder="Rosario" x-model="city"
                            class="dui-input dui-input-bordered dui-input-sm w-full">
                    </label>

                    <label class="dui-form-control w-full">
                        <span class="dui-label-text mb-1">Barrio</span>
                        <input type="text" name="neighborhood" maxlength="255" placeholder="Pichincha" x-model="neighborhood"
                            class="dui-input dui-input-bordered dui-input-sm w-full">
                    </label>

                    <label class="dui-form-control w-full">
                        <span class="dui-label-text mb-1">Especie</span>
                        <select name="species" x-model="species"
                            class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100 leading-none">
                            <option value="">Perros y gatos</option>
                            @foreach ($speciesOptions as $species)
                                @if ($species !== \App\Utils\Enums\Species::ANY)
                                    <option value="{{ $species->value }}">
                                        {{ $species === \App\Utils\Enums\Species::DOG ? 'Solo perros' : 'Solo gatos' }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </label>

                    <input type="text" name="instructions" maxlength="500"
                        placeholder="Indicaciones extra (opcional): por ejemplo, priorizar grupos de WhatsApp"
                        value="{{ old('instructions') }}"
                        class="dui-input dui-input-bordered dui-input-sm w-full sm:col-span-2 lg:col-span-3">

                    <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm self-end">Buscar e importar</button>
                </div>

                <p class="mt-2 text-xs text-base-content/60">
                    Se descartan solos los grupos ya cargados y los que fueron rechazados o descartados antes.
                </p>
            </form>

            @include('admin.social-groups._searches')
        @endif

        <div x-data="socialGroupCandidateQueue({
            counts: @js($counts),
            remaining: {{ $candidates->count() }},
        })" class="flex flex-col gap-6">

            <div role="tablist" class="dui-tabs dui-tabs-boxed w-fit">
                @foreach ($statuses as $tab)
                    <a role="tab" href="{{ route('admin.social-groups.candidates.index', ['status' => $tab->value]) }}"
                        class="dui-tab {{ $status === $tab ? 'dui-tab-active' : '' }}">
                        {{ $tab->label() }}
                        <span class="ml-2 text-xs opacity-70" x-text="counts['{{ $tab->value }}'] ?? 0">{{ $counts[$tab->value] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>

            <div class="dui-alert" x-show="flash" x-cloak x-transition
                x-bind:class="flashType === 'error' ? 'dui-alert-error' : 'dui-alert-success'">
                <span x-text="flash"></span>
            </div>

            <div class="flex flex-col gap-4">
            @forelse ($candidates as $candidate)
                <div class="dui-card border border-base-300 bg-base-100 p-4"
                    x-data="socialGroupCandidateCard({{ $candidate->id }})" x-show="! removed" x-transition>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="text-lg font-bold text-base-content">{{ $candidate->name }}</h3>
                            <a href="{{ $candidate->url }}" target="_blank" rel="noopener noreferrer"
                                class="block max-w-xl truncate text-sm text-info hover:underline">{{ $candidate->url }}</a>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $candidate->platform->label() }}</span>
                                <x-social-group.species-badge :species="$candidate->species" />
                                <span class="dui-badge dui-badge-sm {{ $candidate->confidence >= 75 ? 'dui-badge-success' : 'dui-badge-warning' }}">
                                    confianza {{ $candidate->confidence }}
                                </span>
                                @if ($candidate->area_label)
                                    <span class="text-xs text-base-content/60">{{ $candidate->area_label }}</span>
                                @endif
                            </div>
                            @if ($candidate->description)
                                <p class="mt-2 max-w-3xl text-sm text-base-content/70">{{ $candidate->description }}</p>
                            @endif
                        </div>

                        @if (! $candidate->isPending())
                            <div class="text-right text-xs text-base-content/60">
                                <div>{{ $candidate->status->label() }}</div>
                                <div>{{ $candidate->reviewer?->name }}</div>
                                <div>{{ $candidate->reviewed_at?->format('d/m/Y H:i') }}</div>
                                @if ($candidate->socialGroup)
                                    <a href="{{ route('admin.social-groups.edit', $candidate->socialGroup) }}"
                                        class="text-info hover:underline">Ver en el directorio</a>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($candidate->isPending())
                        <form method="POST" action="{{ route('admin.social-groups.candidates.approve', $candidate) }}"
                            class="mt-4 border-t border-base-300 pt-4"
                            x-on:submit.prevent="send($event.target.action, $event.target)">
                            @csrf
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                                <input type="text" name="name" value="{{ $candidate->name }}" maxlength="255"
                                    class="dui-input dui-input-bordered dui-input-sm w-full lg:col-span-2" aria-label="Nombre">

                                <select name="species" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100 leading-none" aria-label="Especie">
                                    @foreach ($speciesOptions as $species)
                                        <option value="{{ $species->value }}" @selected($candidate->species === $species)>
                                            {{ $species === \App\Utils\Enums\Species::DOG ? 'Perros' : ($species === \App\Utils\Enums\Species::CAT ? 'Gatos' : 'Ambas') }}
                                        </option>
                                    @endforeach
                                </select>

                                <select name="rating" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100 leading-none" aria-label="Calificación">
                                    <option value="">Sin calificar</option>
                                    @for ($star = 1; $star <= 5; $star++)
                                        <option value="{{ $star }}">{{ str_repeat('★', $star) }} ({{ $star }})</option>
                                    @endfor
                                </select>

                                <input type="number" step="any" name="center_lat" value="{{ $candidate->center_lat }}"
                                    placeholder="Lat" class="dui-input dui-input-bordered dui-input-sm w-full" aria-label="Latitud">
                                <input type="number" step="any" name="center_lng" value="{{ $candidate->center_lng }}"
                                    placeholder="Lng" class="dui-input dui-input-bordered dui-input-sm w-full" aria-label="Longitud">

                                <input type="text" name="area_label" value="{{ $candidate->area_label }}" maxlength="255"
                                    placeholder="Zona" class="dui-input dui-input-bordered dui-input-sm w-full lg:col-span-2" aria-label="Zona">
                                <input type="number" min="1" max="500" name="radius_km" value="{{ $candidate->radius_km }}"
                                    placeholder="Radio km" class="dui-input dui-input-bordered dui-input-sm w-full" aria-label="Radio en km">
                            </div>

                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <button type="submit" class="dui-btn dui-btn-success dui-btn-sm" x-bind:disabled="loading">
                                    <span class="dui-loading dui-loading-spinner dui-loading-xs" x-show="loading" x-cloak></span>
                                    Aprobar
                                </button>
                                <button type="submit" class="dui-btn dui-btn-error dui-btn-outline dui-btn-sm"
                                    formaction="{{ route('admin.social-groups.candidates.reject', $candidate) }}"
                                    formnovalidate x-bind:disabled="loading"
                                    x-on:click.prevent="send('{{ route('admin.social-groups.candidates.reject', $candidate) }}', $el.form)">Rechazar</button>
                                <button type="submit" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm"
                                    formaction="{{ route('admin.social-groups.candidates.skip', $candidate) }}"
                                    formnovalidate x-bind:disabled="loading"
                                    x-on:click.prevent="send('{{ route('admin.social-groups.candidates.skip', $candidate) }}', $el.form)">Descartar</button>
                                <span class="text-xs text-error" x-show="error" x-cloak x-text="error"></span>
                            </div>
                        </form>
                    @endif
                </div>
            @empty
            @endforelse

            <div class="dui-card border border-base-300 bg-base-100 p-8 text-center text-base-content/60"
                x-show="remaining === 0" x-cloak>
                No hay candidatos en este estado.
            </div>
            </div>

            <div>
                {{ $candidates->links() }}
            </div>
        </div>
    </div>

    <script @cspNonce>
        function socialGroupCandidateQueue(config) {
            return {
                counts: config.counts ?? {},
                remaining: config.remaining ?? 0,
                flash: '',
                flashType: 'success',
                applyReview(data, type) {
                    if (data.counts) {
                        this.counts = data.counts;
                    }

                    this.remaining = Math.max(0, this.remaining - 1);
                    this.flash = data.message ?? '';
                    this.flashType = type;
                },
            };
        }

        function socialGroupCandidateCard(id) {
            return {
                id,
                loading: false,
                removed: false,
                error: '',
                async send(url, form) {
                    if (this.loading) {
                        return;
                    }

                    this.loading = true;
                    this.error = '';

                    try {
                        const response = await fetch(url, {
                            method: 'POST',
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: new FormData(form),
                        });
                        const data = await response.json().catch(() => ({}));

                        if (response.status === 422) {
                            this.error = Object.values(data.errors ?? {}).flat().join(' ')
                                || (data.message ?? 'Revisá los datos cargados.');

                            return;
                        }

                        if (!response.ok && response.status !== 409) {
                            this.error = data.message ?? 'No se pudo completar la acción.';

                            return;
                        }

                        this.removed = true;
                        this.applyReview(data, response.ok ? 'success' : 'error');
                    } catch (error) {
                        this.error = 'No se pudo completar la acción.';
                    } finally {
                        this.loading = false;
                    }
                },
            };
        }

        function socialGroupSearchForm(config) {
            return {
                mmn: config.mmn ?? '',
                state: config.state ?? '',
                city: config.city ?? '',
                neighborhood: config.neighborhood ?? '',
                species: config.species ?? '',
                caseLabel: '',
                caseError: '',
                loading: false,
                async loadCase() {
                    if (!this.mmn) {
                        return;
                    }

                    this.loading = true;
                    this.caseError = '';
                    this.caseLabel = '';

                    try {
                        const response = await fetch(config.caseUrl.replace('__MMN__', this.mmn), {
                            headers: { Accept: 'application/json' },
                        });
                        const data = await response.json();

                        if (!response.ok) {
                            this.caseError = data.message ?? 'No se pudo cargar el caso.';

                            return;
                        }

                        this.state = data.state ?? '';
                        this.city = data.city ?? '';
                        this.neighborhood = data.neighborhood ?? '';
                        this.species = data.species ?? '';
                        this.caseLabel = data.label;
                    } catch (error) {
                        this.caseError = 'No se pudo cargar el caso.';
                    } finally {
                        this.loading = false;
                    }
                },
            };
        }
    </script>
@endsection
