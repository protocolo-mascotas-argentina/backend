@extends('layouts.dashboard')

@section('title', 'Consola de búsqueda web - Misión Mascota')

@section('heading', 'Consola de búsqueda web')
@section('subheading', 'Ejecutá y seguí las búsquedas de los agentes de IA para publicaciones perdidas y encontradas')

@section('content')
    @include('admin._flash')

    @unless ($enabled)
        <div class="dui-alert dui-alert-warning">
            <span>
                La búsqueda web está deshabilitada globalmente
                (<code class="rounded bg-base-200 px-1">biz.web_search.enabled=false</code>). Las ejecuciones no se encolarán.
            </span>
        </div>
    @endunless

    <div x-data="webSearchConsole(@js(['due' => $stats['due'], 'enabled' => $enabled, 'runUrl' => route('admin.web-search-console.run')]))"
         class="flex flex-col gap-6">

        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
            <x-dashboard.stat
                label="Publicaciones activas"
                :value="number_format($stats['active_posts'])"
                hint="Perdidas y encontradas"
                icon="paw"
                tone="primary" />

            <x-dashboard.stat
                label="Búsquedas activadas"
                :value="number_format($stats['enabled'])"
                hint="Programaciones encendidas"
                icon="check"
                tone="info" />

            <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
                <div class="flex items-start gap-4 p-4 sm:p-5">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-warning/10 text-warning">
                        <x-dashboard.icon name="clock" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-2xl font-bold leading-tight tracking-tight" x-text="due">{{ number_format($stats['due']) }}</p>
                        <p class="text-sm font-medium text-base-content/80">Pendientes de ejecutar</p>
                        <p class="mt-0.5 truncate text-xs text-base-content/50">Programaciones vencidas</p>
                    </div>
                </div>
            </div>

            <x-dashboard.stat
                label="Candidatos por revisar"
                :value="number_format($stats['pending'])"
                hint="Esperando moderación"
                icon="eye"
                :tone="$stats['pending'] > 0 ? 'warning' : 'success'" />

            <x-dashboard.stat
                label="Ejecuciones hoy"
                :value="number_format($stats['runs_today'])"
                hint="Desde la medianoche"
                icon="sparkles"
                tone="secondary" />
        </div>

        <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
            <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <div class="flex flex-wrap gap-2">
                    @foreach (['lost' => 'Perdidas', 'found' => 'Encontradas'] as $value => $label)
                        <a href="{{ route('admin.web-search-console.index', ['type' => $value]) }}"
                           @class(['dui-btn dui-btn-sm', 'dui-btn-primary' => $type === $value, 'dui-btn-ghost' => $type !== $value])>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <form method="GET" action="{{ route('admin.web-search-console.index') }}" class="flex items-center gap-2">
                        <input type="hidden" name="type" value="{{ $type }}">
                        <label class="dui-input dui-input-bordered dui-input-sm flex items-center gap-2">
                            <x-dashboard.icon name="search" class="h-4 w-4 opacity-50" />
                            <input type="search" name="q" value="{{ $query }}" placeholder="Nombre o MMN"
                                   class="grow border-0 bg-transparent focus:outline-none">
                        </label>
                        <button type="submit" class="dui-btn dui-btn-ghost dui-btn-sm">Buscar</button>
                    </form>

                    <form method="POST" action="{{ route('admin.web-search-console.run') }}" @submit.prevent="runDue">
                        @csrf
                        <button type="submit" x-bind:disabled="busy || ! enabled || due === 0" class="dui-btn dui-btn-primary dui-btn-sm">
                            <span x-show="! busy">Ejecutar pendientes (<span x-text="due"></span>)</span>
                            <span x-show="busy" x-cloak>Encolando…</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="flex flex-col gap-4">
            @forelse ($rows as $row)
                <section class="dui-card border border-base-300 bg-base-100 p-4 shadow-sm sm:p-5">
                    <div>
                        @if ($row['profileUrl'])
                            <a href="{{ $row['profileUrl'] }}" class="font-semibold text-primary hover:underline">{{ $row['title'] }}</a>
                        @else
                            <span class="text-base-content/40">{{ $row['title'] }}</span>
                        @endif

                        @if ($row['meta'])
                            <p class="text-xs text-base-content/50">{{ $row['meta'] }}</p>
                        @endif
                    </div>

                    <div class="mt-4 grid gap-3 md:grid-cols-2">
                        @foreach ($row['intents'] as $entry)
                            <div class="rounded-lg border border-base-300 p-3"
                                 @if ($entry['config']) x-data="webSearchIntent(@js($entry['config']))" @endif>
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-semibold">{{ $entry['intent']->shortLabel() }}</p>
                                        <p class="text-xs text-base-content/50">{{ $entry['intent']->label() }}</p>
                                    </div>

                                    @if ($entry['config'])
                                        <span x-show="enabled" class="dui-badge dui-badge-success dui-badge-sm">Activada</span>
                                        <span x-show="! enabled" class="dui-badge dui-badge-ghost dui-badge-sm">Desactivada</span>
                                    @endif
                                </div>

                                <dl class="mt-3 flex flex-col gap-1 text-xs">
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-base-content/50">Frecuencia</dt>
                                        <dd>{{ $entry['schedule']->frequency->label() }}</dd>
                                    </div>

                                    <div class="flex justify-between gap-2">
                                        <dt class="text-base-content/50">Última búsqueda</dt>
                                        <dd title="{{ $entry['schedule']->last_run_at?->format('Y-m-d H:i') }}">
                                            {{ $entry['schedule']->last_run_at?->diffForHumans() ?? 'Nunca' }}
                                        </dd>
                                    </div>

                                    @if ($entry['run'])
                                        <div class="flex justify-between gap-2">
                                            <dt class="text-base-content/50">Última ejecución</dt>
                                            <dd class="flex flex-wrap items-center gap-1">
                                                <x-ui.web-search-run-status-badge :status="$entry['run']->status" />
                                                <span class="text-base-content/50">· {{ $entry['run']->candidates_found }} cand.</span>
                                                @if ($entry['run']->usage_cost !== null)
                                                    <span class="text-base-content/40">
                                                        · {{ config('ai_pricing.currency', 'USD') }} {{ number_format((float) $entry['run']->usage_cost, 4) }}
                                                    </span>
                                                @endif
                                            </dd>
                                        </div>
                                    @endif

                                    <div class="flex justify-between gap-2">
                                        <dt class="text-base-content/50">Candidatos pendientes</dt>
                                        <dd>
                                            @if ($entry['pending'] > 0)
                                                <a href="{{ $entry['candidatesUrl'] }}" class="font-semibold text-primary hover:underline">
                                                    {{ $entry['pending'] }}
                                                </a>
                                            @else
                                                <span class="text-base-content/30">0</span>
                                            @endif
                                        </dd>
                                    </div>
                                </dl>

                                @if ($entry['config'])
                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ $entry['config']['urls']['trigger'] }}" @submit.prevent="trigger">
                                            @csrf
                                            <button type="submit" x-bind:disabled="busy || ! canRun" class="dui-btn dui-btn-primary dui-btn-xs">
                                                <span x-show="! busy">Buscar ahora</span>
                                                <span x-show="busy" x-cloak>…</span>
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ $entry['config']['urls']['toggle'] }}" @submit.prevent="toggle">
                                            @csrf
                                            <button type="submit" x-bind:disabled="busy"
                                                    x-bind:class="enabled ? 'dui-btn-warning' : 'dui-btn-success'"
                                                    class="dui-btn dui-btn-xs">
                                                <span x-text="enabled ? 'Desactivar' : 'Activar'">{{ $entry['schedule']->enabled ? 'Desactivar' : 'Activar' }}</span>
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ $entry['config']['urls']['frequency'] }}"
                                              class="inline-flex items-center gap-1" @submit.prevent="saveFrequency">
                                            @csrf
                                            <select name="web_search_frequency" x-model="frequency" @change="saveFrequency"
                                                    x-bind:disabled="busy"
                                                    class="dui-select dui-select-bordered dui-select-xs bg-base-100 leading-none">
                                                @foreach (\App\Enums\WebSearchFrequency::options() as $value => $label)
                                                    <option value="{{ $value }}" @selected($entry['schedule']->frequency->value === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <noscript><button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">Ok</button></noscript>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
                    <x-dashboard.empty
                        icon="search"
                        title="Sin publicaciones"
                        description="No hay publicaciones activas que coincidan con la búsqueda." />
                </div>
            @endforelse
        </div>

        @if ($posts->hasPages())
            <div>
                {{ $posts->links() }}
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script @cspNonce>
        document.addEventListener('alpine:init', () => {
            const toast = (icon, title) => {
                if (window.Swal) {
                    window.Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon,
                        title,
                        showConfirmButton: false,
                        timer: 3500,
                        timerProgressBar: true,
                    });
                }
            };

            const post = async (url, body = null) => {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        ...(body ? { 'Content-Type': 'application/json' } : {}),
                    },
                    body: body ? JSON.stringify(body) : null,
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(data.message || 'Ocurrió un error.');
                }

                return data;
            };

            Alpine.data('webSearchConsole', (config) => ({
                due: config.due,
                enabled: config.enabled,
                busy: false,

                async runDue() {
                    if (this.busy || !this.enabled || this.due === 0) {
                        return;
                    }

                    this.busy = true;

                    try {
                        const data = await post(config.runUrl);
                        this.due = 0;
                        toast('success', data.message);
                    } catch (error) {
                        toast('error', error.message);
                    } finally {
                        this.busy = false;
                    }
                },
            }));

            Alpine.data('webSearchIntent', (config) => ({
                enabled: config.enabled,
                frequency: config.frequency,
                canRun: config.canRun,
                busy: false,

                async trigger() {
                    await this.call(config.urls.trigger);
                },

                async toggle() {
                    await this.call(config.urls.toggle, null, (data) => this.enabled = data.enabled);
                },

                async saveFrequency() {
                    await this.call(config.urls.frequency, { web_search_frequency: this.frequency });
                },

                async call(url, body = null, onSuccess = null) {
                    if (this.busy || (url === config.urls.trigger && !this.canRun)) {
                        return;
                    }

                    this.busy = true;

                    try {
                        const data = await post(url, body);
                        if (onSuccess) {
                            onSuccess(data);
                        }
                        toast('success', data.message);
                    } catch (error) {
                        toast('error', error.message);
                    } finally {
                        this.busy = false;
                    }
                },
            }));
        });
    </script>
@endpush
