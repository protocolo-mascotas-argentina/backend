@extends('layouts.dashboard')

@section('title', 'Editar testimonio #'.$testimonial->id.' - Misión Mascota')

@section('heading', 'Testimonio #'.$testimonial->id)
@section('subheading', 'Creado el '.$testimonial->created_at->format('d/m/Y H:i').' · actualizado el '.$testimonial->updated_at->format('d/m/Y H:i'))

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.testimonials.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver a testimonios
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @if ($testimonial->approved)
                <span class="dui-badge dui-badge-success dui-badge-sm">Aprobado</span>
            @else
                <span class="dui-badge dui-badge-warning dui-badge-sm">Pendiente</span>
            @endif

            @if ($testimonial->consent)
                <span class="dui-badge dui-badge-success dui-badge-sm">Con consentimiento</span>
            @else
                <span class="dui-badge dui-badge-error dui-badge-sm">Sin consentimiento</span>
            @endif
        </div>
    </div>

    <x-dashboard.panel title="Moderación" subtitle="Sólo los testimonios aprobados se muestran en el sitio">
        <div class="flex flex-wrap gap-2">
            @can('approve testimonial')
                @if ($testimonial->approved)
                    <form method="POST" action="{{ route('admin.testimonials.reject', $testimonial) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="dui-btn dui-btn-warning dui-btn-sm">Rechazar testimonio</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.testimonials.approve', $testimonial) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="dui-btn dui-btn-success dui-btn-sm">Aprobar testimonio</button>
                    </form>
                @endif
            @endcan

            @can('edit pet')
                <form method="POST" action="{{ route('admin.testimonials.destroy', $testimonial) }}"
                      data-confirm="¿Seguro que querés eliminar este testimonio?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">Eliminar</button>
                </form>
            @endcan
        </div>
    </x-dashboard.panel>

    <x-dashboard.panel title="Contenido del testimonio">
        <form method="POST" action="{{ route('admin.testimonials.update', $testimonial) }}" class="flex flex-col gap-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-dashboard.input name="person_name" label="Nombre de la persona" required :value="$testimonial->person_name" />

                <x-dashboard.input name="pet_name" label="Nombre de la mascota" required :value="$testimonial->pet_name" />

                <x-dashboard.input name="case_number" label="Número de caso" required :value="$testimonial->case_number" />

                <x-dashboard.select name="rating" label="Rating" required :selected="$testimonial->rating"
                                    :options="[1 => '★ (1)', 2 => '★★ (2)', 3 => '★★★ (3)', 4 => '★★★★ (4)', 5 => '★★★★★ (5)']" />

                <x-dashboard.input name="priority" label="Prioridad" type="number" min="1" max="10" required
                                   hint="1 aparece primero, 10 último."
                                   :value="$testimonial->priority" />
            </div>

            <x-dashboard.textarea name="public_message" label="Mensaje público" required rows="6"
                                  hint="Es el texto que se muestra en el sitio."
                                  :value="$testimonial->public_message" />

            <x-dashboard.textarea name="private_message" label="Mensaje privado" rows="4"
                                  hint="Uso interno: no se publica."
                                  :value="$testimonial->private_message" />

            <div class="flex flex-col gap-3 border-t border-base-300 pt-4">
                <x-dashboard.checkbox
                    name="consent"
                    label="La persona autoriza publicar su testimonio"
                    submit-false
                    :checked="$testimonial->consent" />

                <x-dashboard.checkbox
                    name="approved"
                    label="Aprobado para mostrarse en el sitio"
                    submit-false
                    :checked="$testimonial->approved" />
            </div>

            <div class="flex justify-end gap-2 border-t border-base-300 pt-4">
                <a href="{{ route('admin.testimonials.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Cancelar</a>
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar cambios</button>
            </div>
        </form>
    </x-dashboard.panel>
@endsection
