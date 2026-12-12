@extends('layouts.dashboard')

@section('title', 'Avisos de Reencuentro - Misión Mascota')

@section('heading', 'Avisos de Reencuentro')
@section('subheading', 'Reencuentros reportados sin sesión iniciada, pendientes de verificación')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-dashboard.stat
            label="Pendientes de aceptar"
            :value="$pendingCount"
            hint="Requieren verificación manual"
            icon="heart"
            tone="secondary" />

        <x-dashboard.stat
            label="Reencuentros aceptados"
            :value="$acceptedCount"
            hint="Formularios ya procesados"
            icon="sparkles"
            tone="success" />
    </div>

    <x-dashboard.panel
        title="Cómo funciona"
        subtitle="Antes de aceptar, confirmá que el reencuentro sea legítimo: contactá a la familia o revisá el relato. Al aceptar se cierran los avisos vinculados y se publica la historia.">
        <p class="text-sm text-base-content/70">
            Quedan en esta lista los casos reportados sin iniciar sesión. Los reportes de usuarios registrados se procesan solos.
        </p>
    </x-dashboard.panel>

    @forelse ($formSubmissions as $formSubmission)
        @if ($loop->first)
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-3">
        @endif

        <div class="dui-card border border-base-300 bg-base-100 shadow-sm" data-submission="{{ $formSubmission->id }}">
            <div class="flex flex-col gap-3 p-4 sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-base font-semibold leading-tight">
                            {{ $formSubmission->fromPayload('pet_name') ?? 'Sin nombre' }}
                        </p>
                        <p class="text-xs text-base-content/50">
                            {{ $formSubmission->created_at->diffForHumans() }} · {{ $formSubmission->created_at->toFormattedDateString() }}
                        </p>
                    </div>

                    <span class="dui-badge dui-badge-secondary dui-badge-sm">{{ $formSubmission->typeLabel() }}</span>
                </div>

                <dl class="flex flex-col gap-2 text-sm">
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-base-content/40">Código</dt>
                        <dd><code class="rounded bg-base-200 px-1.5 py-0.5 text-xs">{{ $formSubmission->event_id }}</code></dd>
                    </div>

                    <div>
                        <dt class="text-xs uppercase tracking-wide text-base-content/40">Publicación afectada</dt>
                        <dd>
                            @if ($formSubmission->fromPayload('lost_token') ?? $formSubmission->fromPayload('found_token') ?? $formSubmission->fromPayload('seen_token'))
                                <code class="rounded bg-base-200 px-1.5 py-0.5 text-xs">
                                    {{ $formSubmission->fromPayload('lost_token') ?? $formSubmission->fromPayload('found_token') ?? $formSubmission->fromPayload('seen_token') }}
                                </code>
                            @else
                                <span class="text-base-content/40">Sin vincular</span>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs uppercase tracking-wide text-base-content/40">Contacto</dt>
                        <dd>{{ trim($formSubmission->fromPayload('contact_name').' '.$formSubmission->fromPayload('contact_phone')) ?: 'S/D' }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs uppercase tracking-wide text-base-content/40">Usuario</dt>
                        <dd class="font-medium">{{ $formSubmission->user?->name ?? 'Invitado' }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs uppercase tracking-wide text-base-content/40">Relato</dt>
                        <dd class="text-base-content/80">
                            @if (filled(trim((string) $formSubmission->fromPayload('story'))))
                                {{ $formSubmission->fromPayload('story') }}
                            @else
                                <span class="dui-badge dui-badge-warning dui-badge-sm">Falta el relato</span>
                            @endif
                        </dd>
                    </div>
                </dl>

                <div class="flex flex-wrap items-center gap-2 border-t border-base-300 pt-3">
                    @can('accept reunited')
                        <button type="button"
                                class="dui-btn dui-btn-primary dui-btn-sm js-accept-reunion"
                                data-url="{{ route('admin.reunited.process', $formSubmission) }}"
                                data-pet="{{ $formSubmission->fromPayload('pet_name') ?? 'la mascota' }}">
                            <span class="dui-loading dui-loading-spinner dui-loading-xs hidden"></span>
                            Aceptar reencuentro
                        </button>
                    @endcan

                    @can('manage posts')
                        <a href="{{ route('admin.submissions.destroy-form', $formSubmission) }}"
                           class="dui-btn dui-btn-ghost dui-btn-sm text-error">
                            Descartar
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        @if ($loop->last)
            </div>
        @endif
    @empty
        <x-dashboard.empty
            icon="heart"
            title="No hay reencuentros pendientes"
            description="Cuando alguien reporte un reencuentro sin iniciar sesión, va a aparecer acá para que lo verifiques." />
    @endforelse

    @if ($formSubmissions->hasPages())
        <div>{{ $formSubmissions->links() }}</div>
    @endif
@endsection

@push('scripts')
    <script @cspNonce>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.js-accept-reunion').forEach(function (button) {
                button.addEventListener('click', function () {
                    const url = button.dataset.url;
                    const petName = button.dataset.pet;
                    const spinner = button.querySelector('.dui-loading');

                    window.Swal.fire({
                        title: '¿Aceptar reencuentro?',
                        text: `Se van a cerrar los avisos de ${petName} y se va a publicar la historia. Asegurate de haber hecho las averiguaciones correspondientes.`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, aceptar',
                        cancelButtonText: 'Cancelar',
                    }).then(function (result) {
                        if (! result.isConfirmed) {
                            return;
                        }

                        button.disabled = true;
                        spinner.classList.remove('hidden');

                        fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                            },
                        })
                            .then(function (response) {
                                return response.json().catch(function () {
                                    return { success: false, msg: `Error ${response.status}` };
                                });
                            })
                            .then(function (data) {
                                if (data.success) {
                                    window.Swal.fire('¡Aceptado!', 'El reencuentro fue procesado.', 'success')
                                        .then(function () {
                                            window.location.reload();
                                        });

                                    return;
                                }

                                button.disabled = false;
                                spinner.classList.add('hidden');
                                window.Swal.fire('No se pudo procesar', data.msg ?? 'Ocurrió un problema.', 'error');
                            })
                            .catch(function () {
                                button.disabled = false;
                                spinner.classList.add('hidden');
                                window.Swal.fire('Error', 'Ocurrió un problema con la solicitud.', 'error');
                            });
                    });
                });
            });
        });
    </script>
@endpush
