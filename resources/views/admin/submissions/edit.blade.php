@extends('layouts.dashboard')

@section('title', 'Editar formulario - Misión Mascota')

@section('heading', 'Editar formulario')
@section('subheading', 'Corregí los datos del envío y volvé a procesarlo')

@section('content')
    @include('admin._flash')

    <x-dashboard.panel>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.form-type-badge :type="$formSubmission->type" />
                    @if ($formSubmission->isProcessed())
                        <span class="dui-badge dui-badge-success dui-badge-sm">Publicado</span>
                    @else
                        <span class="dui-badge dui-badge-warning dui-badge-sm">Pendiente</span>
                    @endif
                    <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $formSubmission->process_count }} procesos</span>
                </div>

                <p class="font-medium">{{ $formSubmission->fromPayload('pet_name') ?: 'Sin nombre' }}</p>

                <code class="rounded bg-base-200 px-1.5 py-0.5 text-xs text-base-content/60">
                    {{ $formSubmission->event_id }}
                </code>

                <p class="text-xs text-base-content/50">
                    Recibido {{ $formSubmission->created_at->diffForHumans() }}
                    @if ($formSubmission->user)
                        · {{ $formSubmission->user->name }} ({{ $formSubmission->user->email }})
                    @else
                        · Invitado
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($formSubmission->isStructured())
                    <a href="{{ route('pet.profile', $formSubmission->getPetId()) }}"
                       target="_blank" rel="noopener"
                       class="dui-btn dui-btn-ghost dui-btn-sm">
                        <x-dashboard.icon name="eye" class="h-4 w-4" />
                        Ver publicación
                    </a>
                @endif

                <form method="POST" action="{{ route('admin.submissions.reprocess', $formSubmission) }}"
                      data-confirm="¿Volver a procesar este formulario?">
                    @csrf
                    <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm">
                        <x-dashboard.icon name="refresh" class="h-4 w-4" />
                        Reprocesar
                    </button>
                </form>

                <a href="{{ route('admin.submissions.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Volver</a>
            </div>
        </div>
    </x-dashboard.panel>

    <div class="dui-alert dui-alert-warning items-start">
        <x-dashboard.icon name="warning" class="h-5 w-5" />
        <div class="text-sm">
            <p class="font-semibold">Los cambios pisan el envío original.</p>
            <ul class="mt-1 list-inside list-disc space-y-0.5">
                <li>El payload es la fuente de verdad para reprocesar: no se guarda copia previa.</li>
                @if ($formSubmission->isProcessed())
                    <li>
                        Este formulario <strong>ya generó una publicación</strong>. Reprocesar completa lo que falte
                        (ficha, fotos, enlaces) pero <strong>no reescribe</strong> la mascota, el contacto ni el lugar
                        ya creados: esos se corrigen desde la publicación.
                    </li>
                @else
                    <li>Todavía no generó publicación, así que reprocesar la va a crear con estos datos.</li>
                @endif
            </ul>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.submissions.update', $formSubmission) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="mode" value="fields">

        @foreach ($groups as $groupLabel => $fields)
            <x-dashboard.panel :title="$groupLabel">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($fields as $field)
                        <div @class(['sm:col-span-2 lg:col-span-3' => $field['type'] === 'textarea'])>
                            @if ($field['type'] === 'select')
                                <x-dashboard.select
                                    :name="'fields[' . $field['key'] . ']'"
                                    :label="$field['label']"
                                    :selected="$field['value']"
                                    :options="$field['options']"
                                    :hint="$field['hint']"
                                    placeholder="—" />
                            @elseif ($field['type'] === 'textarea')
                                <x-dashboard.textarea
                                    :name="'fields[' . $field['key'] . ']'"
                                    :label="$field['label']"
                                    :value="$field['value']"
                                    :hint="$field['hint']"
                                    rows="3" />
                            @else
                                <x-dashboard.input
                                    :name="'fields[' . $field['key'] . ']'"
                                    :label="$field['label']"
                                    :value="$field['value']"
                                    :type="$field['type'] === 'color' ? 'text' : $field['type']"
                                    :hint="$field['hint']" />
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-dashboard.panel>
        @endforeach

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.submissions.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Cancelar</a>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar cambios</button>
        </div>
    </form>

    <details class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <summary class="cursor-pointer px-4 py-3 text-sm font-semibold sm:px-5">
            Ver JSON completo (avanzado)
        </summary>

        <div class="space-y-4 border-t border-base-300 p-4 sm:p-5">
            @if (count($extraKeys) > 0)
                <p class="text-xs text-base-content/60">
                    Claves fuera del editor por campos, editables solo acá:
                    <code class="rounded bg-base-200 px-1.5 py-0.5">{{ implode(', ', $extraKeys) }}</code>
                </p>
            @endif

            <form method="POST" action="{{ route('admin.submissions.update', $formSubmission) }}" class="space-y-3"
                  data-confirm="El JSON reemplaza el payload completo. ¿Continuar?">
                @csrf
                @method('PUT')
                <input type="hidden" name="mode" value="json">

                <x-dashboard.textarea
                    name="payload"
                    label="Payload"
                    :value="$rawPayload"
                    rows="24"
                    class="font-mono text-xs"
                    hint="Reemplaza el payload entero. Tiene que ser un objeto JSON válido." />

                <div class="flex justify-end">
                    <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm">Guardar JSON</button>
                </div>
            </form>
        </div>
    </details>
@endsection
