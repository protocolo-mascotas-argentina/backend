@props(['step' => null, 'personas', 'phases', 'speciesOptions', 'actionKeys'])

@csrf

<div x-data="{ actionKey: @js(old('action_key', $step?->action_key ?? '')) }">
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <label class="dui-form-control">
        <span class="dui-label-text">Recorrido</span>
        <select name="persona" class="dui-select dui-select-bordered w-full" required>
            @foreach ($personas as $persona)
                <option value="{{ $persona->value }}" @selected(old('persona', $step?->persona) == $persona->value)>{{ $persona->label() }}</option>
            @endforeach
        </select>
    </label>

    <label class="dui-form-control">
        <span class="dui-label-text">Especie</span>
        <select name="species" class="dui-select dui-select-bordered w-full" required>
            @foreach ($speciesOptions as $option)
                <option value="{{ $option->value }}" @selected(old('species', $step?->species?->value) == $option->value)>
                    {{ $option->value === 'A' ? 'Todas' : ($option->value === 'D' ? 'Perros' : 'Gatos') }}
                </option>
            @endforeach
        </select>
    </label>

    <label class="dui-form-control">
        <span class="dui-label-text">Fase</span>
        <select name="phase" class="dui-select dui-select-bordered w-full" required>
            @foreach ($phases as $phase)
                <option value="{{ $phase->value }}" @selected(old('phase', $step?->phase?->value) == $phase->value)>{{ $phase->label() }}</option>
            @endforeach
        </select>
    </label>

    <label class="dui-form-control">
        <span class="dui-label-text">Acción con manejador (opcional)</span>
        <select name="action_key" x-model="actionKey" class="dui-select dui-select-bordered w-full">
            <option value="">Sin acción — se marca a mano</option>
            @foreach ($actionKeys as $key)
                <option value="{{ $key }}" @selected(old('action_key', $step?->action_key) == $key)>{{ $key }}</option>
            @endforeach
        </select>
    </label>

    <label class="dui-form-control">
        <span class="dui-label-text">Día del caso</span>
        <input type="number" name="day_offset" min="0" max="365" required
               value="{{ old('day_offset', $step?->day_offset ?? 0) }}"
               class="dui-input dui-input-bordered w-full">
        <span class="dui-label-text-alt">Se cuenta desde que la mascota se perdió o fue encontrada, no desde la publicación.</span>
    </label>

    <label class="dui-form-control">
        <span class="dui-label-text">Orden dentro del día</span>
        <input type="number" name="position" min="0" max="999" required
               value="{{ old('position', $step?->position ?? 0) }}"
               class="dui-input dui-input-bordered w-full">
    </label>
</div>

<label class="dui-form-control mt-4" x-cloak x-show="actionKey === 'watch_video'">
    <span class="dui-label-text">Enlace del video</span>
    <input type="url" name="video" maxlength="255"
           placeholder="https://youtu.be/..."
           value="{{ old('video', $step?->actionConfig('video')) }}"
           class="dui-input dui-input-bordered w-full">
    <span class="dui-label-text-alt">
        Pegá el link para compartir, el de la barra del navegador o el de un Short.
        Guardamos sólo el identificador del video y lo mostramos incrustado en el recorrido.
    </span>
</label>

<label class="dui-form-control mt-4">
    <span class="dui-label-text">Título</span>
    <input type="text" name="title" maxlength="255" required
           value="{{ old('title', $step?->title) }}"
           class="dui-input dui-input-bordered w-full">
</label>

<label class="dui-form-control mt-4">
    <span class="dui-label-text">Texto del paso</span>
    <textarea name="body" rows="4" maxlength="2000" required
              class="dui-textarea dui-textarea-bordered w-full">{{ old('body', $step?->body) }}</textarea>
    <span class="dui-label-text-alt">Se muestra tal cual en el sitio y en el correo. Escribilo en segunda persona y concreto.</span>
</label>

<label class="dui-form-control mt-4">
    <span class="dui-label-text">Texto del botón (opcional)</span>
    <input type="text" name="cta_label" maxlength="60"
           value="{{ old('cta_label', $step?->cta_label) }}"
           class="dui-input dui-input-bordered w-full">
</label>

<label class="dui-label mt-4 cursor-pointer justify-start gap-3">
    <input type="checkbox" name="is_active" value="1" class="dui-checkbox"
           @checked(old('is_active', $step?->is_active ?? true))>
    <span class="dui-label-text">Activo</span>
</label>
</div>
