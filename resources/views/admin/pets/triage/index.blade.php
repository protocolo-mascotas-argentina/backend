@extends('layouts.dashboard')

@section('title', 'Triage de mascotas - Misión Mascota')

@section('heading', 'Triage de datos')
@section('subheading', 'Completá los campos que le faltan a cada caso para que el motor de comparación pueda usarlos')

@push('scripts')
<script @cspNonce>
document.addEventListener('alpine:init', () => {
    Alpine.data('petTriageRow', (config) => ({
        petId: config.petId,
        patchUrl: config.patchUrl,
        completeUrl: config.completeUrl,
        missingChecks: config.missingChecks,
        aiFilled: config.aiFilled,
        isCompleting: false,
        coat_color_1: config.coat_color_1,
        coat_color_2: config.coat_color_2,
        coat_color_3: config.coat_color_3,
        size: config.size,
        coat_length: config.coat_length,
        isSaving: false,

        async saveAndNext() {
            if (this.isSaving) {
                return;
            }

            this.isSaving = true;

            try {
                for (const check of [...this.missingChecks]) {
                    const response = await fetch(this.patchUrl, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            check,
                            data: this.payloadFor(check),
                        }),
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        const errorMessage = this.resolveErrorMessage(data);
                        throw new Error(errorMessage);
                    }

                    this.missingChecks = data.pending_checks;
                }

                window.Swal.fire({
                    icon: 'success',
                    title: 'Caso actualizado',
                    text: 'Se guardaron los datos del caso.',
                    timer: 1200,
                    showConfirmButton: false,
                });

                this.$el.remove();
            } catch (error) {
                window.Swal.fire({
                    icon: 'error',
                    title: 'No se pudo guardar',
                    text: error.message || 'Revisá los datos e intentá nuevamente.',
                });
            } finally {
                this.isSaving = false;
            }
        },

        async completeWithAi() {
            if (this.isCompleting || this.isSaving) {
                return;
            }

            this.isCompleting = true;

            try {
                const response = await fetch(this.completeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(this.resolveErrorMessage(data));
                }

                for (const [field, change] of Object.entries(data.changes ?? {})) {
                    this[field] = change.new;
                    this.aiFilled[field] = true;
                }

                this.missingChecks = data.pending_checks;

                const filled = Object.keys(data.changes ?? {}).length;
                const skipped = Object.values(data.skipped ?? {});

                window.Swal.fire({
                    icon: filled > 0 ? 'success' : 'info',
                    title: filled > 0 ? 'Datos completados con IA' : 'La IA no pudo completar',
                    text: filled > 0
                        ? `Se completaron ${filled} campo(s). Revisá los valores antes de continuar.`
                        : (skipped[0] ?? 'No hubo estimaciones con confianza suficiente.'),
                });

                if (data.is_complete) {
                    this.$el.remove();
                }
            } catch (error) {
                window.Swal.fire({
                    icon: 'error',
                    title: 'No se pudo completar con IA',
                    text: error.message || 'Intentá nuevamente en unos minutos.',
                });
            } finally {
                this.isCompleting = false;
            }
        },

        payloadFor(check) {
            if (check === 'coat_colors') {
                return {
                    coat_color_1: this.coat_color_1,
                    coat_color_2: this.coat_color_2,
                    coat_color_3: this.coat_color_3,
                };
            }

            if (check === 'size') {
                return {
                    size: this.size,
                };
            }

            if (check === 'coat_length') {
                return {
                    coat_length: this.coat_length,
                };
            }

            return {};
        },

        resolveErrorMessage(data) {
            if (data?.message) {
                return data.message;
            }

            if (data?.errors) {
                const firstError = Object.values(data.errors)[0];

                if (Array.isArray(firstError) && firstError.length > 0) {
                    return firstError[0];
                }
            }

            return 'Revisá los datos e intentá nuevamente.';
        },
    }));
});
</script>
@endpush

@section('content')
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            label="Casos en cola"
            :value="number_format($pets->total(), 0, ',', '.')"
            :hint="$currentCheck ? 'Filtrando por '.$checks[$currentCheck]->label() : 'Con al menos un dato faltante'"
            icon="paw"
            :tone="$pets->total() > 0 ? 'warning' : 'success'" />

        @foreach ($checks as $key => $check)
            <x-dashboard.stat
                :label="$check->label()"
                :value="number_format($pendingByCheck[$key], 0, ',', '.')"
                hint="Casos sin este dato"
                icon="warning"
                :tone="$pendingByCheck[$key] > 0 ? 'info' : 'success'" />
        @endforeach
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center gap-2 p-4 sm:p-5">
            <span class="text-sm text-base-content/60">Trabajar sobre:</span>

            <a href="{{ route('admin.pets.triage.index') }}"
               @class([
                   'dui-btn dui-btn-xs',
                   'dui-btn-primary' => ! $currentCheck,
                   'dui-btn-ghost' => (bool) $currentCheck,
               ])>Todos los faltantes</a>

            @foreach ($checks as $key => $check)
                <a href="{{ route('admin.pets.triage.index', ['check' => $key]) }}"
                   @class([
                       'dui-btn dui-btn-xs',
                       'dui-btn-primary' => $currentCheck === $key,
                       'dui-btn-ghost' => $currentCheck !== $key,
                   ])>{{ $check->label() }}</a>
            @endforeach
        </div>
    </div>

    @if ($pets->isEmpty())
        <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
            <x-dashboard.empty
                icon="check"
                title="No hay casos pendientes"
                description="Todas las publicaciones tienen sus datos de triage completos." />
        </div>
    @else
        <div class="flex flex-col gap-4">
            @foreach ($pets as $pet)
                <div
                    x-data="petTriageRow({
                        petId: {{ $pet->id }},
                        patchUrl: '{{ route('admin.pets.triage.patch', $pet) }}',
                        completeUrl: '{{ route('admin.pets.triage.complete', $pet) }}',
                        aiFilled: @js($petAiFields[$pet->id] ?? []),
                        missingChecks: @js($petMissingChecks[$pet->id] ?? []),
                        coat_color_1: @js($pet->coat_color_1),
                        coat_color_2: @js($pet->coat_color_2),
                        coat_color_3: @js($pet->coat_color_3),
                        size: @js($pet->size),
                        coat_length: @js($pet->coat_length),
                    })"
                    class="dui-card border border-base-300 bg-base-100 p-4 shadow-sm sm:p-5"
                >
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs text-base-content/50">Caso #{{ $pet->id }}</p>
                            <p class="truncate text-lg font-semibold">{{ $pet->name ?? 'Sin nombre' }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-ui.case-type-badge :case-type="$petCaseTypes[$pet->id] ?? null" />
                            @if ($pet->ai_attributes_at)
                                <span class="dui-badge dui-badge-info dui-badge-sm" title="Algunos datos de este caso fueron estimados por IA el {{ $pet->ai_attributes_at->format('d/m/Y H:i') }}">IA</span>
                            @endif
                            <a href="{{ route('admin.pets.edit', $pet) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Abrir ficha</a>
                            @can('view private pet details')
                                <a href="{{ route('admin.pet-features.show', $pet) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Señas</a>
                            @endcan
                            @can('manage posts')
                                <a href="{{ route('admin.photo-similarity.full', ['pet' => $pet->id]) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Buscar por foto (completa)</a>
                            @endcan
                        </div>
                    </div>

                    <div class="mb-4">
                        <p class="mb-2 text-sm font-semibold">Fotos del caso</p>
                        @if (count($petPhotos[$pet->id] ?? []) > 0)
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                @foreach ($petPhotos[$pet->id] as $photo)
                                    <a href="{{ $photo['full'] }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-lg border border-base-300 bg-base-200">
                                        <img src="{{ $photo['thumb'] }}" alt="Foto del caso {{ $pet->id }}" loading="lazy" class="h-28 w-full object-cover">
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <p class="rounded-lg border border-dashed border-base-300 px-3 py-4 text-sm text-base-content/50">Sin fotos disponibles.</p>
                        @endif
                    </div>

                    <div class="mb-4 flex flex-wrap gap-2">
                        @foreach ($petMissingChecks[$pet->id] ?? [] as $missingCheck)
                            <span class="dui-badge dui-badge-warning dui-badge-sm">Falta: {{ $checks[$missingCheck]->label() }}</span>
                        @endforeach
                    </div>

                    <div class="grid gap-4 md:grid-cols-3">
                        @if (in_array('coat_colors', $petMissingChecks[$pet->id] ?? [], true))
                            <div class="rounded-lg border border-base-300 p-3 md:col-span-3">
                                <p class="mb-2 text-sm font-semibold">Colores de pelaje</p>
                                <div class="grid gap-3 sm:grid-cols-3">
                                    <select x-model="coat_color_1" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100">
                                        <option value="">Color principal</option>
                                        @foreach ($coatColors as $color)
                                            <option value="{{ $color }}">{{ $coatColorLabels[$color] ?? $color }}</option>
                                        @endforeach
                                    </select>
                                    <select x-model="coat_color_2" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100">
                                        <option value="">Color secundario</option>
                                        @foreach ($coatColors as $color)
                                            <option value="{{ $color }}">{{ $coatColorLabels[$color] ?? $color }}</option>
                                        @endforeach
                                    </select>
                                    <select x-model="coat_color_3" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100">
                                        <option value="">Color terciario</option>
                                        @foreach ($coatColors as $color)
                                            <option value="{{ $color }}">{{ $coatColorLabels[$color] ?? $color }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif

                        @if (in_array('size', $petMissingChecks[$pet->id] ?? [], true))
                            <div class="rounded-lg border border-base-300 p-3">
                                <p class="mb-2 text-sm font-semibold">Tamaño</p>
                                <select x-model="size" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100">
                                    <option value="">Seleccionar</option>
                                    @foreach ($sizeOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        @if (in_array('coat_length', $petMissingChecks[$pet->id] ?? [], true))
                            <div class="rounded-lg border border-base-300 p-3">
                                <p class="mb-2 text-sm font-semibold">Largo del pelaje</p>
                                <select x-model="coat_length" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100">
                                    <option value="">Seleccionar</option>
                                    @foreach ($coatLengthOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 flex items-center justify-end gap-3">
                        <span x-show="Object.keys(aiFilled).length > 0" x-cloak class="mr-auto text-xs text-info">Los campos marcados por la IA quedaron guardados: revisalos.</span>
                        <button
                            type="button"
                            @click="completeWithAi()"
                            :disabled="isCompleting || isSaving"
                            class="dui-btn dui-btn-outline dui-btn-sm"
                        >
                            <span x-show="!isCompleting">Completar con IA</span>
                            <span x-show="isCompleting">Consultando...</span>
                        </button>
                        <button
                            type="button"
                            @click="saveAndNext()"
                            :disabled="isSaving"
                            class="dui-btn dui-btn-primary dui-btn-sm"
                        >
                            <span x-show="!isSaving">Guardar y siguiente</span>
                            <span x-show="isSaving">Guardando...</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($pets->hasPages())
            <div class="dui-card border border-base-300 bg-base-100 px-4 py-3 shadow-sm sm:px-5">
                {{ $pets->links() }}
            </div>
        @endif
    @endif
@endsection
