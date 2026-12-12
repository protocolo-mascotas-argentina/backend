@extends('layouts.dashboard')

@section('title', 'Editar instructivo - Misión Mascota')

@section('heading', $set->label())
@section('subheading', 'Revisión '.$set->revision.($set->enabled ? ' · activo' : ' · inactivo'))

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.pet-instructions.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver a instructivos
        </a>
    </div>

    <form action="{{ route('admin.pet-instructions.update', $set) }}" method="POST" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <x-dashboard.panel title="Encabezado" subtitle="Lo primero que se lee al abrir el formulario">
            <div class="flex flex-col gap-6">
                <x-dashboard.input
                    name="headline"
                    label="Título"
                    required
                    :value="$set->headline" />

                <x-dashboard.input
                    name="subheadline"
                    label="Bajada"
                    :value="$set->subheadline" />

                <x-dashboard.input
                    name="acceptance_label"
                    label="Texto de la casilla"
                    required
                    :value="$set->acceptance_label" />

                <x-dashboard.checkbox
                    name="enabled"
                    label="Activo"
                    submit-false
                    :checked="$set->enabled"
                    hint="Si está inactivo, el formulario abre sin el paso de instructivo." />
            </div>
        </x-dashboard.panel>

        <x-dashboard.panel title="Indicaciones" subtitle="Se muestran como tarjetas numeradas, en este orden">
            <div class="flex flex-col gap-4"
                 x-data="petInstructionItems(@js(old('items', $set->items->map(fn ($item) => [
                     'id' => $item->id,
                     'icon' => $item->iconName(),
                     'title' => $item->title,
                     'body' => $item->body,
                     'position' => $item->position,
                 ])->values())))">
                <template x-for="(row, index) in rows" :key="row.key">
                    <div class="rounded-xl border border-base-300 bg-base-100 p-4">
                        <div class="flex items-start gap-3">
                            <div class="flex flex-col items-center gap-1 pt-1">
                                <button type="button" class="dui-btn dui-btn-ghost dui-btn-xs" @click="move(index, -1)" :disabled="index === 0">↑</button>
                                <span class="text-xs font-bold tabular-nums text-base-content/50" x-text="index + 1"></span>
                                <button type="button" class="dui-btn dui-btn-ghost dui-btn-xs" @click="move(index, 1)" :disabled="index === rows.length - 1">↓</button>
                            </div>

                            <div class="min-w-0 flex-1 flex flex-col gap-3">
                                <input type="hidden" :name="'items[' + row.key + '][id]'" :value="row.id || ''">
                                <input type="hidden" :name="'items[' + row.key + '][position]'" :value="index + 1">

                                <div class="flex gap-3">
                                    <select class="dui-select dui-select-bordered dui-select-sm w-36"
                                            :name="'items[' + row.key + '][icon]'"
                                            x-model="row.icon"
                                            aria-label="Ícono">
                                        @foreach (\App\Models\PetInstructionItem::ICONS as $iconName => $iconLabel)
                                            <option value="{{ $iconName }}">{{ $iconLabel }}</option>
                                        @endforeach
                                    </select>

                                    <input type="text"
                                           class="dui-input dui-input-bordered dui-input-sm flex-1"
                                           :name="'items[' + row.key + '][title]'"
                                           x-model="row.title"
                                           maxlength="255"
                                           placeholder="Título de la indicación"
                                           aria-label="Título">
                                </div>

                                <textarea class="dui-textarea dui-textarea-bordered w-full text-sm"
                                          rows="3"
                                          :name="'items[' + row.key + '][body]'"
                                          x-model="row.body"
                                          placeholder="Qué tiene que saber o hacer la familia."
                                          aria-label="Texto"></textarea>
                            </div>

                            <button type="button" class="dui-btn dui-btn-ghost dui-btn-xs text-error" @click="remove(index)">Quitar</button>
                        </div>
                    </div>
                </template>

                <p x-show="rows.length === 0" class="text-sm text-base-content/60">
                    Todavía no hay indicaciones. Sin al menos una, el paso no se muestra.
                </p>

                <div>
                    <button type="button" class="dui-btn dui-btn-ghost dui-btn-sm" @click="add()">+ Agregar indicación</button>
                </div>

                <p class="text-xs text-base-content/60">
                    Una indicación sin título o sin texto se descarta al guardar: así se elimina una tarjeta.
                </p>
            </div>
        </x-dashboard.panel>

        <x-dashboard.panel title="Volver a pedir la lectura" subtitle="Sólo si el cambio amerita que todos lo lean de nuevo">
            <x-dashboard.checkbox
                name="bump_revision"
                label="Subir la revisión al guardar"
                hint="Quienes ya aceptaron vuelven a ver el paso la próxima vez que publiquen. Una corrección de typo no lo necesita." />
        </x-dashboard.panel>

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.pet-instructions.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Cancelar</a>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar cambios</button>
        </div>
    </form>

    <x-dashboard.panel title="Eliminar" subtitle="El formulario deja de mostrar este instructivo de inmediato">
        <form action="{{ route('admin.pet-instructions.destroy', $set) }}" method="POST"
              data-confirm="¿Seguro que querés eliminar este instructivo y sus indicaciones?">
            @csrf
            @method('DELETE')
            <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">Eliminar instructivo</button>
        </form>
    </x-dashboard.panel>
@endsection

@push('scripts')
    <script @cspNonce>
        document.addEventListener('alpine:init', () => {
            Alpine.data('petInstructionItems', (initial) => ({
                rows: (initial || []).map((row, index) => ({
                    key: row.id ? String(row.id) : 'new-' + index,
                    id: row.id || null,
                    icon: row.icon || '',
                    title: row.title || '',
                    body: row.body || '',
                })),
                sequence: 0,

                add() {
                    this.sequence++;
                    this.rows.push({ key: 'new-' + Date.now() + '-' + this.sequence, id: null, icon: 'paw', title: '', body: '' });
                },

                remove(index) {
                    this.rows.splice(index, 1);
                },

                move(index, offset) {
                    const target = index + offset;
                    if (target < 0 || target >= this.rows.length) { return; }
                    const [row] = this.rows.splice(index, 1);
                    this.rows.splice(target, 0, row);
                },
            }));
        });
    </script>
@endpush
