@extends('layouts.landing')

@section('title', "Difusión de {$pet->name}")

@section('content')

@include('landing.header')

<div class="bg-base-100 py-6">
    <div class="mx-auto flex max-w-4xl flex-col gap-6 px-4 lg:px-8">

        <div class="text-center">
            <p class="text-sm uppercase tracking-wide text-base-content/60">Caso MMN {{ $pet->id }}</p>
            <h1 class="flex items-center justify-center gap-2 text-3xl font-bold text-base-content">
                <x-social-group.icon class="h-8 w-8 shrink-0 text-base-content/70" />
                Grupos para difundir a {{ $pet->name ?? 'S/N' }}
            </h1>
            <p class="mt-2 text-base-content/70">
                Publicá el caso en cada grupo de la lista y marcalo acá, así sabés en cuáles ya difundiste.
            </p>
        </div>

        @if (session('success'))
            <div class="dui-alert dui-alert-success"><span>{{ session('success') }}</span></div>
        @endif
        @if (session('error'))
            <div class="dui-alert dui-alert-error"><span>{{ session('error') }}</span></div>
        @endif
        @if ($errors->any())
            <div class="dui-alert dui-alert-error">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div x-data="outreachPlan({
            published: {{ $plan->publishedCount() }},
            pending: {{ $plan->pendingCount() }},
            total: {{ $targets->count() }},
        })" class="flex flex-col gap-4">

            <div class="dui-stats dui-stats-vertical sm:dui-stats-horizontal w-full border border-base-300">
                <div class="dui-stat">
                    <div class="dui-stat-title">Publicados</div>
                    <div class="dui-stat-value text-success" x-text="published">{{ $plan->publishedCount() }}</div>
                </div>
                <div class="dui-stat">
                    <div class="dui-stat-title">Pendientes</div>
                    <div class="dui-stat-value" x-text="pending">{{ $plan->pendingCount() }}</div>
                </div>
                <div class="dui-stat">
                    <div class="dui-stat-title">Grupos en la lista</div>
                    <div class="dui-stat-value">{{ $targets->count() }}</div>
                </div>
            </div>

            <div class="dui-card border border-warning/40 bg-warning/10 p-4">
                <h2 class="text-base font-bold text-base-content">Importante: sumá el número MMN a cada publicación</h2>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <span class="rounded-lg border border-warning/50 bg-base-100 px-3 py-1 text-lg font-bold tracking-wide">
                        MMN {{ $pet->id }}
                    </span>
                    <p class="min-w-0 flex-1 text-sm text-base-content/70">
                        Escribilo en el texto que publiques en cada grupo: con ese número cualquier persona puede
                        consultar la ficha completa de {{ $pet->name ?? 'la mascota' }} en Misión Mascota.
                    </p>
                </div>
                <a href="{{ route('pet.profile', $pet) }}" target="_blank" rel="noopener"
                    class="mt-2 block break-all text-sm text-base-content/60 hover:underline">
                    {{ route('pet.profile', $pet) }}
                </a>
            </div>

            <div class="dui-alert" x-show="flash" x-cloak x-transition
                x-bind:class="flashType === 'error' ? 'dui-alert-error' : 'dui-alert-success'">
                <span x-text="flash"></span>
            </div>

            @if ($canManage)
                <div class="dui-card border border-base-300 bg-base-200/50 p-4">
                    <h2 class="text-lg font-bold text-base-content">Moderación</h2>
                    <p class="mb-3 text-sm text-base-content/60">
                        Solo vos ves esta sección. La familia ve la lista y las marcas de publicado.
                    </p>

                    <div class="flex flex-wrap items-end gap-2">
                        <form method="POST" action="{{ route('pet.outreach.refresh', $pet) }}">
                            @csrf
                            <button type="submit" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                                Buscar grupos de la zona
                            </button>
                        </form>

                        <form method="POST" action="{{ route('pet.outreach.attach', $pet) }}" class="flex items-end gap-2">
                            @csrf
                            <label class="dui-form-control">
                                <span class="dui-label-text mb-1">Agregar un grupo del directorio</span>
                                <select name="social_group_id" required
                                    class="dui-select dui-select-bordered dui-select-sm w-72 bg-base-100 leading-none">
                                    <option value="">Elegí un grupo</option>
                                    @foreach ($addableGroups as $group)
                                        <option value="{{ $group->id }}">
                                            {{ $group->name }}@if ($group->area_label) — {{ $group->area_label }}@endif
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm">Agregar</button>
                        </form>

                        <form method="POST" action="{{ route('pet.outreach.notify', $pet) }}">
                            @csrf
                            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">
                                {{ $plan->wasNotified() ? 'Reenviar la lista por email' : 'Enviar la lista por email' }}
                            </button>
                        </form>
                    </div>

                    @if ($plan->wasNotified())
                        <p class="mt-2 text-xs text-base-content/60">
                            Enviada a {{ $plan->notified_email }} el {{ $plan->notified_at->format('d/m/Y H:i') }}.
                        </p>
                    @endif
                </div>
            @endif

            <div class="flex flex-col gap-3">
                @forelse ($targets as $target)
                    <div class="dui-card border border-base-300 bg-base-100 p-4"
                        x-data="outreachTarget('{{ $target->status->value }}')">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ $target->socialGroup->url }}" target="_blank" rel="noopener noreferrer"
                                    class="block truncate font-semibold text-base-content hover:underline">
                                    {{ $target->socialGroup->name }}
                                </a>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $target->socialGroup->platform->label() }}</span>
                                    @if ($target->socialGroup->area_label)
                                        <span class="text-xs text-base-content/60">{{ $target->socialGroup->area_label }}</span>
                                    @endif
                                    <x-social-group.rating :rating="$target->socialGroup->rating" />
                                    <span class="dui-badge dui-badge-sm"
                                        x-bind:class="status === 'D' ? 'dui-badge-success' : (status === 'S' ? 'dui-badge-ghost' : 'dui-badge-warning')"
                                        x-text="statusLabel">{{ $target->status->label() }}</span>
                                </div>
                                @if ($target->socialGroup->description)
                                    <p class="mt-1 line-clamp-2 text-sm text-base-content/70">{{ $target->socialGroup->description }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" class="dui-btn dui-btn-success dui-btn-sm"
                                    x-show="status !== 'D'" x-bind:disabled="loading"
                                    x-on:click="mark('{{ route('pet.outreach.targets.status', [$pet, $target]) }}', 'D')">
                                    Ya publiqué acá
                                </button>
                                <button type="button" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm"
                                    x-show="status !== 'P'" x-bind:disabled="loading" x-cloak
                                    x-on:click="mark('{{ route('pet.outreach.targets.status', [$pet, $target]) }}', 'P')">
                                    Marcar pendiente
                                </button>
                                <button type="button" class="dui-btn dui-btn-ghost dui-btn-sm"
                                    x-show="status !== 'S'" x-bind:disabled="loading"
                                    x-on:click="mark('{{ route('pet.outreach.targets.status', [$pet, $target]) }}', 'S')">
                                    No aplica
                                </button>

                                @if ($canManage)
                                    <form method="POST" action="{{ route('pet.outreach.targets.destroy', [$pet, $target]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dui-btn dui-btn-error dui-btn-outline dui-btn-sm">Quitar</button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <p class="mt-2 text-xs text-error" x-show="error" x-cloak x-text="error"></p>
                    </div>
                @empty
                    <div class="dui-card border border-base-300 bg-base-100 p-8 text-center text-base-content/60">
                        Todavía no hay grupos en esta lista.
                    </div>
                @endforelse
            </div>

            <p class="text-xs text-base-content/50">
                Son grupos de terceros: no los administramos ni respondemos por su contenido.
            </p>
        </div>

        <div class="text-center">
            <a href="{{ route('pet.profile', $pet) }}" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                Volver al aviso
            </a>
        </div>
    </div>
</div>

<script @cspNonce>
    function outreachPlan(config) {
        return {
            published: config.published ?? 0,
            pending: config.pending ?? 0,
            total: config.total ?? 0,
            flash: '',
            flashType: 'success',
            applyStatus(data) {
                this.published = data.published_count ?? this.published;
                this.pending = data.pending_count ?? this.pending;
                this.flash = data.message ?? '';
                this.flashType = 'success';
            },
        };
    }

    function outreachTarget(initialStatus) {
        return {
            status: initialStatus,
            statusLabel: { P: 'Pendiente', D: 'Publicado', S: 'No aplica' }[initialStatus],
            loading: false,
            error: '',
            async mark(url, status) {
                if (this.loading) {
                    return;
                }

                this.loading = true;
                this.error = '';

                try {
                    const body = new FormData();
                    body.append('status', status);
                    body.append('_token', '{{ csrf_token() }}');

                    const response = await fetch(url, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body,
                    });
                    const data = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        this.error = data.message ?? 'No se pudo guardar el cambio.';

                        return;
                    }

                    this.status = data.status;
                    this.statusLabel = data.status_label;
                    this.applyStatus(data);
                } catch (error) {
                    this.error = 'No se pudo guardar el cambio.';
                } finally {
                    this.loading = false;
                }
            },
        };
    }
</script>
@endsection
