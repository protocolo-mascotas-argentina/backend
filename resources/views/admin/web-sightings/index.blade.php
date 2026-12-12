@extends('layouts.dashboard')

@section('title', 'Búsqueda web - Misión Mascota')

@section('heading', 'Búsqueda web')
@section('subheading', 'Candidatos encontrados en la web pública, para revisión manual')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-dashboard.stat
            label="Pendientes"
            :value="number_format($stats['pending'], 0, ',', '.')"
            hint="Esperando revisión"
            icon="clock"
            :tone="$stats['pending'] > 0 ? 'warning' : 'success'" />

        <x-dashboard.stat
            label="Confirmados"
            :value="number_format($stats['confirmed'], 0, ',', '.')"
            hint="Se validaron como reales"
            icon="check"
            tone="success" />

        <x-dashboard.stat
            label="Descartados"
            :value="number_format($stats['rejected'], 0, ',', '.')"
            hint="No correspondían"
            icon="warning"
            tone="secondary" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-col gap-4 p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2">
                    @foreach (['pending' => 'Pendientes', 'confirmed' => 'Confirmados', 'rejected' => 'Descartados'] as $value => $label)
                        <a href="{{ route('admin.web-sightings.index', array_filter(['status' => $value, 'intent' => $intent?->value, 'per_page' => $perPage])) }}"
                           @class([
                               'dui-btn dui-btn-xs',
                               'dui-btn-primary' => $status->value === $value,
                               'dui-btn-ghost' => $status->value !== $value,
                           ])>
                            {{ $label }}
                            <span class="opacity-70">({{ number_format($stats[$value]) }})</span>
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('admin.web-sightings.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="status" value="{{ $status->value }}">
                    <input type="hidden" name="intent" value="{{ $intent?->value }}">
                    <select name="per_page" data-autosubmit
                            class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} por página</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.web-sightings.index', ['status' => $status->value]) }}"
                   @class(['dui-btn dui-btn-xs', 'dui-btn-secondary' => $intent === null, 'dui-btn-ghost' => $intent !== null])>
                    Todos
                </a>

                @foreach ($intents as $case)
                    <a href="{{ route('admin.web-sightings.index', ['status' => $status->value, 'intent' => $case->value]) }}"
                       @class(['dui-btn dui-btn-xs', 'dui-btn-secondary' => $intent === $case, 'dui-btn-ghost' => $intent !== $case])>
                        {{ $case->shortLabel() }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <p class="text-sm text-base-content/60">{{ number_format($items->total(), 0, ',', '.') }} candidatos</p>

    <div class="flex flex-col gap-4">
        @forelse ($items as $item)
            <section class="dui-card flex flex-col gap-4 border border-base-300 bg-base-100 p-4 shadow-sm sm:flex-row sm:p-5">
                @if ($item->pet && $item->thumbnail_url)
                    <a href="{{ route('pet.profile', $item->pet->id) }}" class="shrink-0">
                        <img src="{{ $item->thumbnail_url }}" alt="Mascota MMN{{ $item->pet->id }}" loading="lazy"
                             class="h-24 w-24 rounded-lg border border-base-300 object-cover">
                    </a>
                @endif

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($item->pet)
                            <a href="{{ route('pet.profile', $item->pet->id) }}" class="font-semibold hover:text-primary">
                                {{ $item->pet->name ?: 'Sin nombre' }} — MMN{{ $item->pet->id }}
                            </a>
                            <span class="text-sm text-base-content/60">{{ $item->pet->breed }}</span>
                        @endif

                        <span class="dui-badge dui-badge-info dui-badge-sm">{{ $item->intent->shortLabel() }}</span>

                        <span @class([
                            'dui-badge dui-badge-sm ml-auto',
                            'dui-badge-success' => $item->confidenceTone() === 'success',
                            'dui-badge-warning' => $item->confidenceTone() === 'warning',
                            'dui-badge-error' => $item->confidenceTone() === 'error',
                        ])>Confianza {{ $item->confidence }}%</span>
                    </div>

                    <a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer"
                       class="mt-1 block truncate text-sm font-medium text-primary hover:underline">
                        {{ $item->title ?: $item->url }}
                    </a>

                    @if ($item->snippet)
                        <p class="mt-1 text-sm text-base-content/70">{{ $item->snippet }}</p>
                    @endif

                    @if ($item->hasExtractedDetails())
                        <dl class="mt-2 grid grid-cols-1 gap-x-4 gap-y-1 rounded-lg bg-success/10 p-2 text-xs sm:grid-cols-2">
                            @if ($item->extracted_name)
                                <div><dt class="inline font-semibold">Mascota:</dt> <dd class="inline">{{ $item->extracted_name }}</dd></div>
                            @endif
                            @if ($item->extracted_owner)
                                <div><dt class="inline font-semibold">Dueño:</dt> <dd class="inline">{{ $item->extracted_owner }}</dd></div>
                            @endif
                            @if ($item->extracted_contact)
                                <div><dt class="inline font-semibold">Contacto:</dt> <dd class="inline">{{ $item->extracted_contact }}</dd></div>
                            @endif
                            @if ($item->extracted_reward)
                                <div><dt class="inline font-semibold">Recompensa:</dt> <dd class="inline">{{ $item->extracted_reward }}</dd></div>
                            @endif
                        </dl>
                    @endif

                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        @if ($item->source)
                            <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ ucfirst($item->source) }}</span>
                        @endif

                        @foreach ($item->matched ?? [] as $tag)
                            <span class="dui-badge dui-badge-warning dui-badge-sm">{{ $tag }}</span>
                        @endforeach

                        <span class="text-xs text-base-content/40">{{ $item->created_at->diffForHumans() }}</span>
                    </div>
                </div>

                <div class="flex shrink-0 gap-2 sm:flex-col">
                    @if ($status === \App\Enums\WebSightingStatus::Pending)
                        <form method="POST" action="{{ route('admin.web-sightings.confirm', $item) }}" class="flex-1">
                            @csrf
                            <button type="submit" class="dui-btn dui-btn-success dui-btn-sm w-full">Confirmar</button>
                        </form>
                        <form method="POST" action="{{ route('admin.web-sightings.reject', $item) }}" class="flex-1">
                            @csrf
                            <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm w-full">Descartar</button>
                        </form>
                    @else
                        <div class="self-center text-center">
                            <x-ui.web-sighting-status-badge :status="$item->status" />
                            @if ($item->reviewed_at)
                                <p class="mt-1 text-xs text-base-content/40">{{ $item->reviewed_at->format('Y-m-d H:i') }}</p>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        @empty
            <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
                <x-dashboard.empty
                    icon="search"
                    title="Sin candidatos"
                    :description="'No hay candidatos '.mb_strtolower($status->label()).' con este filtro.'" />
            </div>
        @endforelse
    </div>

    @if ($items->hasPages())
        <div>
            {{ $items->links() }}
        </div>
    @endif
@endsection
