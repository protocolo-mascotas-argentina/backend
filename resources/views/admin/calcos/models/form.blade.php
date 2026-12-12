@extends('layouts.dashboard')

@section('title', ($model->exists ? $model->name : 'Nuevo modelo').' - Calcos - Misión Mascota')

@section('heading', $model->exists ? $model->name : 'Nuevo modelo de calco')
@section('subheading', 'Ficha técnica y archivo maestro')

@section('content')
    @include('admin._flash')
    @include('admin.calcos._tabs')

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ $model->exists ? route('admin.calcos.models.update', $model) : route('admin.calcos.models.store') }}"
              class="flex flex-col gap-4 rounded-xl border border-base-300 bg-base-100 p-5 lg:col-span-2">
            @csrf
            @if($model->exists)
                @method('PUT')
            @endif

            <h2 class="font-semibold">Ficha técnica</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="dui-form-control">
                    <span class="dui-label-text">Nombre</span>
                    <input type="text" name="name" required maxlength="255" value="{{ old('name', $model->name) }}" class="dui-input dui-input-bordered dui-input-sm">
                </label>
                <label class="dui-form-control">
                    <span class="dui-label-text">Identificador (URL)</span>
                    <input type="text" name="slug" required maxlength="80" value="{{ old('slug', $model->slug) }}" class="dui-input dui-input-bordered dui-input-sm font-mono">
                </label>
            </div>

            <label class="dui-form-control">
                <span class="dui-label-text">Descripción pública</span>
                <textarea name="description" rows="2" maxlength="2000" class="dui-textarea dui-textarea-bordered dui-textarea-sm">{{ old('description', $model->description) }}</textarea>
            </label>

            <div class="grid gap-4 sm:grid-cols-4">
                <label class="dui-form-control sm:col-span-2">
                    <span class="dui-label-text">Forma</span>
                    <select name="shape" class="dui-select dui-select-bordered dui-select-sm">
                        @foreach($shapes as $option)
                            <option value="{{ $option->value }}" @selected(old('shape', $model->shape?->value) === $option->value)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="dui-form-control">
                    <span class="dui-label-text">Ancho (mm)</span>
                    <input type="number" name="width_mm" required step="0.01" min="5" value="{{ old('width_mm', $model->width_mm) }}" class="dui-input dui-input-bordered dui-input-sm">
                </label>
                <label class="dui-form-control">
                    <span class="dui-label-text">Alto (mm)</span>
                    <input type="number" name="height_mm" required step="0.01" min="5" value="{{ old('height_mm', $model->height_mm) }}" class="dui-input dui-input-bordered dui-input-sm">
                </label>
                <label class="dui-form-control">
                    <span class="dui-label-text">Radio esquinas (mm)</span>
                    <input type="number" name="corner_radius_mm" step="0.01" min="0" value="{{ old('corner_radius_mm', $model->corner_radius_mm) }}" class="dui-input dui-input-bordered dui-input-sm">
                </label>
                <label class="dui-form-control">
                    <span class="dui-label-text">Sangrado (mm)</span>
                    <input type="number" name="bleed_mm" required step="0.01" min="0" value="{{ old('bleed_mm', $model->bleed_mm) }}" class="dui-input dui-input-bordered dui-input-sm">
                </label>
                <label class="dui-form-control">
                    <span class="dui-label-text">Zona segura (mm)</span>
                    <input type="number" name="safe_zone_mm" required step="0.01" min="0" value="{{ old('safe_zone_mm', $model->safe_zone_mm) }}" class="dui-input dui-input-bordered dui-input-sm">
                </label>
                <label class="dui-form-control">
                    <span class="dui-label-text">Resolución mínima (dpi)</span>
                    <input type="number" name="min_dpi" required min="72" max="1200" value="{{ old('min_dpi', $model->min_dpi) }}" class="dui-input dui-input-bordered dui-input-sm">
                </label>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                @foreach([['material', 'Material', $materials], ['adhesive', 'Adhesivo', $adhesives], ['lamination', 'Acabado', $laminations], ['cut', 'Corte', $cuts], ['orientation', 'Orientación', $orientations]] as [$field, $label, $options])
                    <label class="dui-form-control">
                        <span class="dui-label-text">{{ $label }}</span>
                        <select name="{{ $field }}" class="dui-select dui-select-bordered dui-select-sm">
                            @foreach($options as $option)
                                <option value="{{ $option->value }}" @selected(old($field, $model->{$field}?->value) === $option->value)>{{ $option->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                @endforeach
                <label class="dui-form-control">
                    <span class="dui-label-text">Perfil de color</span>
                    <input type="text" name="color_profile" required maxlength="40" value="{{ old('color_profile', $model->color_profile) }}" class="dui-input dui-input-bordered dui-input-sm">
                </label>
            </div>

            <div class="grid gap-4 sm:grid-cols-4">
                <label class="dui-form-control sm:col-span-3">
                    <span class="dui-label-text">Notas para la imprenta</span>
                    <textarea name="notes" rows="2" maxlength="2000" class="dui-textarea dui-textarea-bordered dui-textarea-sm">{{ old('notes', $model->notes) }}</textarea>
                </label>
                <label class="dui-form-control">
                    <span class="dui-label-text">Orden</span>
                    <input type="number" name="sort_order" required min="0" value="{{ old('sort_order', $model->sort_order) }}" class="dui-input dui-input-bordered dui-input-sm">
                </label>
            </div>

            @if($model->exists && $model->versions->isNotEmpty())
                <p class="text-xs text-base-content/60">Si cambiás medidas o sangrado, el maestro tiene que acompañarlas: subí uno nuevo. Si el vigente deja de cumplir, el modelo sale de la página pública.</p>
            @endif

            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm self-start">{{ $model->exists ? 'Guardar ficha' : 'Crear modelo' }}</button>
        </form>

        @if($model->exists)
            <div class="flex flex-col gap-4">
                <div class="rounded-xl border border-base-300 bg-base-100 p-5">
                    <h2 class="font-semibold">Página pública</h2>
                    @if($model->isPublished())
                        <p class="mt-2 text-sm"><span class="dui-badge dui-badge-success">Publicado</span> desde el {{ $model->published_at->format('d/m/Y') }}</p>
                        <form method="POST" action="{{ route('admin.calcos.models.unpublish', $model) }}" class="mt-3">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm">Despublicar</button>
                        </form>
                    @else
                        @if($model->printabilityIssue())
                            <p class="mt-2 text-sm text-warning">{{ $model->printabilityIssue() }}</p>
                        @endif
                        <form method="POST" action="{{ route('admin.calcos.models.publish', $model) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="dui-btn dui-btn-success dui-btn-sm" @disabled($model->printabilityIssue() !== null)>Publicar</button>
                        </form>
                    @endif
                </div>

                <form method="POST" action="{{ route('admin.calcos.models.upload', $model) }}" enctype="multipart/form-data" class="flex flex-col gap-3 rounded-xl border border-base-300 bg-base-100 p-5">
                    @csrf
                    <h2 class="font-semibold">Subir maestro</h2>
                    <p class="text-xs text-base-content/60">
                        PNG de {{ \App\Models\CalcoModel::formatMm($model->canvasWidthMm()) }} × {{ \App\Models\CalcoModel::formatMm($model->canvasHeightMm()) }} mm (con sangrado):
                        al menos {{ $model->requiredWidthPx() }} × {{ $model->requiredHeightPx() }} px para {{ $model->min_dpi }} dpi. Se guarda tal cual, sin recomprimir.
                    </p>
                    <input type="file" name="master" accept="image/png" required class="dui-file-input dui-file-input-bordered dui-file-input-sm">
                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm self-start">Subir como nueva versión</button>
                </form>

                <div class="rounded-xl border border-base-300 bg-base-100 p-5">
                    <h2 class="font-semibold">Versiones</h2>
                    <ul class="mt-2 flex flex-col gap-3 text-sm">
                        @forelse($model->versions as $version)
                            <li>
                                <p>
                                    <span class="font-semibold">{{ $version->label() }}</span>
                                    @if($model->currentVersion?->is($version))
                                        <span class="dui-badge dui-badge-sm dui-badge-info">vigente</span>
                                    @endif
                                    · {{ $version->width_px }} × {{ $version->height_px }} px · {{ $version->created_at->format('d/m/Y') }}
                                    @if($version->uploader) · {{ $version->uploader->name }} @endif
                                </p>
                                <p class="break-all font-mono text-[11px] text-base-content/60">{{ $version->sha256 }}</p>
                            </li>
                        @empty
                            <li class="text-base-content/60">Todavía no hay maestro.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endif
    </div>
@endsection
