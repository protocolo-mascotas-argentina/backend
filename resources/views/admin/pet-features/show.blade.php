@extends('layouts.dashboard')

@section('title', 'Señas de '.$pet->reference().' - Misión Mascota')

@section('heading', 'Señas particulares · '.$pet->reference())
@section('subheading', 'Solo para el equipo. Nunca se muestran en el aviso ni a la familia: sirven para verificar.')

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.pets.edit', $pet) }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Ficha de la mascota</a>
        <a href="{{ route('pet.profile', $pet) }}" target="_blank" class="dui-btn dui-btn-ghost dui-btn-sm">Ver aviso</a>
        <a href="{{ route('admin.pet-features.search') }}" class="dui-btn dui-btn-outline dui-btn-sm">Buscar por señas</a>
    </div>

    @if (! $enabled)
        <div class="dui-alert dui-alert-warning">
            <span>Las señas particulares están apagadas: se puede revisar lo guardado, pero no extraer señas nuevas.</span>
        </div>
    @endif

    @if ($stale)
        <div class="dui-alert dui-alert-warning">
            <span>Las fotos o la descripción cambiaron desde la última extracción. Las señas de fotos que ya no son públicas quedan ocultas en las búsquedas.</span>
        </div>
    @endif

    <x-dashboard.panel title="Señas" :subtitle="$pet->features_extracted_at ? 'Última extracción: '.$pet->features_extracted_at->format('d/m/Y H:i') : 'Todavía no se extrajeron señas de este caso.'">
        @can('manage pet features')
            <x-slot:action>
                <form action="{{ route('admin.pet-features.extract', $pet) }}" method="POST" class="flex gap-2">
                    @csrf
                    @if ($pet->features_extracted_at)
                        <input type="hidden" name="force" value="1">
                        <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm" @disabled(! $enabled)>Volver a extraer</button>
                    @else
                        <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm" @disabled(! $enabled)>Extraer con IA</button>
                    @endif
                </form>
            </x-slot:action>
        @endcan

        @if ($features->isEmpty())
            <x-dashboard.empty icon="sparkles" title="Sin señas" description="Extraelas con IA o agregá una a mano." />
        @else
            <ul class="flex flex-col divide-y divide-base-300">
                @foreach ($features as $feature)
                    <li @class(['flex flex-col gap-2 py-3 sm:flex-row sm:items-start', 'opacity-60' => $feature->status === \App\Enums\PetFeatureStatus::Rejected])>
                        <div class="h-14 w-14 shrink-0 overflow-hidden rounded-lg bg-base-200">
                            @if ($feature->media_id && isset($photos[$feature->media_id]))
                                <img src="{{ $photos[$feature->media_id] }}" alt="Foto de donde salió la seña" class="h-full w-full object-cover" loading="lazy">
                            @endif
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <p class="font-medium">{{ $feature->text }}</p>
                            <div class="flex flex-wrap gap-1 text-xs">
                                <span class="dui-badge dui-badge-sm dui-badge-outline">{{ $feature->region->label() }}@if ($feature->side) · {{ mb_strtolower($feature->side->label()) }}@endif</span>
                                <span class="dui-badge dui-badge-sm dui-badge-ghost">{{ $feature->source->label() }}</span>
                                <span @class([
                                    'dui-badge dui-badge-sm',
                                    'dui-badge-info' => $feature->status === \App\Enums\PetFeatureStatus::Suggested,
                                    'dui-badge-success' => $feature->status === \App\Enums\PetFeatureStatus::Confirmed,
                                    'dui-badge-error' => $feature->status === \App\Enums\PetFeatureStatus::Rejected,
                                ])>{{ $feature->status->label() }}</span>
                                @if ($feature->confidence)
                                    <span class="dui-badge dui-badge-sm dui-badge-ghost">confianza {{ $feature->confidence }}/10</span>
                                @endif
                                @if (isset($orphaned[$feature->id]))
                                    <span class="dui-badge dui-badge-sm dui-badge-warning">foto ya no pública · oculta en búsquedas</span>
                                @endif
                            </div>
                            @if ($feature->reviewer)
                                <p class="text-xs text-base-content/50">Revisada por {{ $feature->reviewer->name }} el {{ $feature->reviewed_at?->format('d/m/Y') }}</p>
                            @endif

                            @can('manage pet features')
                                <details class="mt-1">
                                    <summary class="cursor-pointer text-xs text-orange-600 dark:text-orange-400">Revisar</summary>
                                    <form action="{{ route('admin.pet-features.update', $feature) }}" method="POST" class="mt-2 grid gap-2 sm:grid-cols-[8rem_8rem_1fr]">
                                        @csrf
                                        @method('PATCH')
                                        <select name="region" class="dui-select dui-select-bordered dui-select-sm bg-base-100" aria-label="Zona">
                                            @foreach ($regions as $region)
                                                <option value="{{ $region->value }}" @selected($feature->region === $region)>{{ $region->label() }}</option>
                                            @endforeach
                                        </select>
                                        <select name="side" class="dui-select dui-select-bordered dui-select-sm bg-base-100" aria-label="Lado">
                                            <option value="">Sin lado</option>
                                            @foreach ($sides as $side)
                                                <option value="{{ $side->value }}" @selected($feature->side === $side)>{{ $side->label() }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="text" value="{{ $feature->text }}" maxlength="160" required class="dui-input dui-input-bordered dui-input-sm bg-base-100" aria-label="Seña">
                                        <div class="flex gap-2 sm:col-span-3">
                                            <button type="submit" name="status" value="{{ \App\Enums\PetFeatureStatus::Confirmed->value }}" class="dui-btn dui-btn-success dui-btn-xs">Confirmar</button>
                                            <button type="submit" name="status" value="{{ \App\Enums\PetFeatureStatus::Rejected->value }}" class="dui-btn dui-btn-error dui-btn-outline dui-btn-xs">Descartar</button>
                                        </div>
                                    </form>
                                </details>
                            @endcan
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-dashboard.panel>

    @can('manage pet features')
        <x-dashboard.panel title="Agregar una seña" subtitle="Izquierda y derecha, siempre del animal.">
            <form action="{{ route('admin.pet-features.store', $pet) }}" method="POST" class="grid gap-3 sm:grid-cols-[10rem_10rem_1fr_auto] sm:items-end">
                @csrf
                <x-dashboard.select name="region" label="Zona" required :selected="old('region')" :options="$regionOptions" />
                <x-dashboard.select name="side" label="Lado" placeholder="Sin lado" :selected="old('side')" :options="$sideOptions" />
                <x-dashboard.input name="text" label="Seña" required maxlength="160" :value="old('text')" placeholder="mancha marrón alrededor del ojo izquierdo" />
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Agregar</button>
            </form>
        </x-dashboard.panel>
    @endcan

    <x-dashboard.panel title="Casos con señas parecidas" subtitle="Compara las señas de este caso con las del otro lado (perdidos con encontrados y avistados), de la misma especie.">
        <form action="{{ route('admin.pet-features.show', $pet) }}" method="GET" class="flex flex-wrap items-center gap-4">
            <input type="hidden" name="parecidas" value="1">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="todas" value="1" class="dui-checkbox dui-checkbox-sm" @checked(request()->boolean('todas'))>
                Sin filtro de zona ni fecha
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="duplicados" value="1" class="dui-checkbox dui-checkbox-sm" @checked(request()->boolean('duplicados'))>
                Incluir el mismo lado (duplicados)
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="cerrados" value="1" class="dui-checkbox dui-checkbox-sm" @checked(request()->boolean('cerrados'))>
                Incluir cerrados
            </label>
            <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm">Buscar</button>
        </form>

        @if ($similar !== null)
            <div class="mt-4 flex flex-col gap-2">
                <p class="text-xs text-base-content/60">
                    Se compararon {{ $similar['candidates'] }} casos con señas.
                    @if ($similar['capped'])
                        Se llegó al máximo de casos por búsqueda: puede haber más, acotá con zona o fecha.
                    @endif
                </p>
                @include('admin.pet-features._results', ['rows' => $similar['rows']])
            </div>
        @endif
    </x-dashboard.panel>
@endsection
