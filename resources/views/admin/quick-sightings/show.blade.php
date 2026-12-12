@extends('layouts.dashboard')

@section('title', 'Detalle del avistamiento - Misión Mascota')

@section('heading', 'Detalle del avistamiento rápido')
@section('subheading', 'Todo lo que llegó en el reporte, y las acciones de moderación disponibles')

@section('content')
    @include('admin._flash')

    @if($formSubmission->quickSightseeing?->is_injured || $formSubmission->quickSightseeing?->can_hold_soon)
        <div class="flex flex-wrap gap-2">
            @if($formSubmission->quickSightseeing->is_injured)
                <span class="dui-badge dui-badge-error">Está herida</span>
            @endif
            @if($formSubmission->quickSightseeing->can_hold_soon)
                <span class="dui-badge dui-badge-warning">Puede retenerla 10 minutos si aparece su familia</span>
                @if($formSubmission->quickSightseeing->holder_phone)
                    <span class="text-sm">{{ $formSubmission->quickSightseeing->holder_name }} · <a href="tel:{{ $formSubmission->quickSightseeing->holder_phone }}" class="dui-link">{{ $formSubmission->quickSightseeing->holder_phone }}</a></span>
                @endif
            @endif
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.quick-sightings.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver a la lista
        </a>
        <code class="rounded bg-base-200 px-2 py-1 text-xs text-base-content/60">{{ $formSubmission->event_id }}</code>
    </div>

    @if ($formSubmission->trashed())
        <div class="dui-alert dui-alert-error">
            <span>Este avistamiento fue eliminado el {{ $formSubmission->deleted_at->format('d/m/Y H:i') }}.</span>
        </div>
    @endif

    @can('manage posts')
        <x-dashboard.panel title="Gestión" subtitle="Publicación, visibilidad y vínculo con una publicación">
            <div class="flex flex-wrap items-center gap-3">
                @if ($formSubmission->quickSightseeing && ! $formSubmission->trashed())
                    <a href="{{ route('quick-sightseeings.show', $formSubmission->quickSightseeing) }}"
                       target="_blank" rel="noopener"
                       class="dui-btn dui-btn-success dui-btn-sm gap-2">
                        <x-dashboard.icon name="eye" class="h-4 w-4" />
                        Ver página pública
                    </a>
                @endif

                @if ($formSubmission->quickSightseeing)
                    <form method="POST" action="{{ route('admin.quick-sightings.visibility.update', $formSubmission) }}"
                          class="inline-flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <label for="visibility" class="whitespace-nowrap text-sm text-base-content/70">Visibilidad</label>
                        <select name="visibility" id="visibility" data-autosubmit
                                class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                            @foreach ($visibilityOptions as $option)
                                <option value="{{ $option->value }}" @selected($formSubmission->quickSightseeing->visibility === $option)>
                                    {{ $option->label() }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                @if ($formSubmission->quickSightseeing?->isLinked())
                    <span class="dui-badge dui-badge-primary dui-badge-sm">🔗 Vinculado</span>
                    <form method="POST" action="{{ route('admin.quick-sightings.link.destroy', $formSubmission) }}"
                          data-confirm="¿Seguro que querés desvincular este avistamiento?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm">Desvincular</button>
                    </form>
                @else
                    <a href="{{ route('admin.quick-sightings.link.create', $formSubmission) }}"
                       class="dui-btn dui-btn-secondary dui-btn-sm gap-2">
                        <x-dashboard.icon name="link" class="h-4 w-4" />
                        Vincular
                    </a>
                @endif

                @if (! $formSubmission->trashed())
                    <a href="#delete-section" class="dui-btn dui-btn-outline dui-btn-sm text-error">Eliminar</a>
                @endif
            </div>
        </x-dashboard.panel>
    @endcan

    @if ($review)
        @can('manage posts')
            <x-dashboard.panel title="Revisión del avistaje de la app"
                               :subtitle="$reviewPending
                                   ? 'Llegó desde la app y solo lo ve el equipo. Aprobado, lo ven los usuarios registrados; rechazado, sigue oculto. Si nadie lo revisa, se aprueba solo al pasar el plazo.'
                                   : null">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="dui-badge {{ $review->badgeClass() }}">{{ $review->label() }}</span>

                    @if ($reviewPending)
                        <form method="POST" action="{{ route('admin.quick-sightings.review.approve', $formSubmission) }}">
                            @csrf
                            <button type="submit" class="dui-btn dui-btn-success dui-btn-sm">Aprobar</button>
                        </form>
                    @endif

                    @if ($reviewTrusted)
                        <span class="text-sm text-base-content/70">De la cuenta de {{ $formSubmission->quickSightseeing->user?->name ?? '—' }}: se publicó sin revisión. Rechazarlo lo oculta y por 30 días los próximos de esa cuenta pasan por la revisión.</span>
                    @endif

                    @if ($reviewPending || $reviewTrusted)
                        <form method="POST" action="{{ route('admin.quick-sightings.review.reject', $formSubmission) }}"
                              class="inline-flex items-center gap-2">
                            @csrf
                            <select name="reason" required aria-label="Motivo del rechazo"
                                    class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                                @foreach ($reviewReasons as $reason)
                                    <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="dui-btn dui-btn-error dui-btn-outline dui-btn-sm">Rechazar</button>
                        </form>
                    @else
                        <span class="text-sm text-base-content/70">
                            {{ $formSubmission->quickSightseeing->reviewed_at?->format('d/m/Y H:i') }}
                            · {{ $formSubmission->quickSightseeing->reviewedByUser?->name ?? 'solo, al pasar el plazo' }}
                            @if ($reviewReason)
                                · {{ $reviewReason }}
                            @endif
                        </span>
                    @endif
                </div>
            </x-dashboard.panel>
        @endcan
    @endif

    <x-dashboard.panel title="Compartir por WhatsApp" subtitle="Difundí este avistamiento con un clic">
        <div x-data="quickSightingShare" class="flex flex-col gap-4">
            <div class="flex flex-wrap gap-2">
                <a href="https://api.whatsapp.com/send?text={{ urlencode($shareMessage) }}"
                   target="_blank" rel="noopener"
                   class="dui-btn dui-btn-success dui-btn-sm">
                    Compartir en WhatsApp
                </a>

                <button type="button" class="dui-btn dui-btn-outline dui-btn-sm" @click="copy()">
                    <span x-show="! copied">Copiar mensaje</span>
                    <span x-show="copied" x-cloak>✅ Copiado</span>
                </button>

                @if (count($photos) > 0)
                    <a href="{{ $photos[0]['url'] }}" target="_blank" rel="noopener" download
                       class="dui-btn dui-btn-outline dui-btn-sm">
                        Ver/descargar foto
                    </a>
                @endif
            </div>

            <details>
                <summary class="cursor-pointer text-sm text-base-content/60 hover:text-base-content">
                    Ver vista previa del mensaje
                </summary>
                <div class="mt-3 whitespace-pre-wrap rounded-lg border border-base-300 bg-base-200 p-4 font-mono text-sm">{{ $shareMessage }}</div>
            </details>

            <textarea x-ref="message" class="sr-only" readonly>{{ $shareMessage }}</textarea>
        </div>
    </x-dashboard.panel>

    @if ($linked)
        <x-dashboard.panel :title="'Vinculado con '.$linked['kind']"
                           :subtitle="$linked['linkedAt'] ? 'Vinculado el '.$linked['linkedAt'].($linked['linkedBy'] ? ' por '.$linked['linkedBy'] : '') : null">
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-lg font-semibold">{{ $linked['name'] }}</h3>
                        <span class="dui-badge dui-badge-sm">{{ $linked['species'] }}</span>
                    </div>

                    <dl class="mt-2 flex flex-col gap-1 text-sm text-base-content/70">
                        <div><span class="font-medium">ID:</span> #{{ $linked['id'] }}</div>
                        <div><span class="font-medium">{{ $linked['dateLabel'] }}:</span> {{ $linked['date'] }}</div>
                        @if ($linked['area'])
                            <div><span class="font-medium">Ubicación:</span> {{ $linked['area'] }}</div>
                        @endif
                    </dl>

                    <a href="{{ $linked['profileUrl'] }}" target="_blank" rel="noopener"
                       class="mt-3 inline-block text-sm text-primary hover:underline">
                        Ver publicación completa →
                    </a>
                </div>

                @if ($linked['thumbnail'])
                    <img src="{{ $linked['thumbnail'] }}" alt="{{ $linked['name'] }}" loading="lazy"
                         class="h-24 w-24 shrink-0 rounded-lg object-cover">
                @endif
            </div>
        </x-dashboard.panel>
    @endif

    @if($reunionCandidates->isNotEmpty())
        <x-dashboard.panel title="¿Llevó a un reencuentro?" subtitle="Estas mascotas parecidas ya volvieron a casa. Confirmá sólo si fue gracias a este avistaje: quien lo reportó recibe la huella y los créditos.">
            @if($reunionCredited)
                <p class="text-sm text-success">✓ Este avistaje ya figura en un reencuentro.</p>
            @else
                <ul class="flex flex-col gap-3 text-sm">
                    @foreach($reunionCandidates as $candidate)
                        <li class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('pet.sightseeings.show', $candidate) }}" class="dui-link font-semibold">{{ $candidate->lostPet->pet_name ?: 'Mascota #'.$candidate->lost_pet_id }}</a>
                            <span class="text-base-content/70">{{ $candidate->match }}% · {{ $candidate->distance }} km</span>
                            @if($sighterVerdicts->contains(fn ($verdict) => $verdict->pet_sightseeing_id === $candidate->id && $verdict->isThisIsIt()))
                                <span class="dui-badge dui-badge-success">Dijo ¡es este!</span>
                            @endif
                            @can('manage posts')
                                <form method="POST" action="{{ route('admin.quick-sightings.reunion', [$formSubmission, $candidate]) }}">
                                    @csrf
                                    <button type="submit" class="dui-btn dui-btn-success dui-btn-xs">Este avistaje llevó al reencuentro</button>
                                </form>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-dashboard.panel>
    @endif

    @if($sighterVerdicts->isNotEmpty())
        <x-dashboard.panel title="Lo que dijo quien lo vio" subtitle="Respuestas sobre los parecidos. Con tope alcanzado no se avisó a nadie.">
            <ul class="flex flex-col gap-2 text-sm">
                @foreach($sighterVerdicts as $verdict)
                    <li class="flex flex-wrap items-center gap-2">
                        <span class="dui-badge {{ $verdict->isThisIsIt() ? 'dui-badge-success' : 'dui-badge-ghost' }}">{{ $verdict->isThisIsIt() ? '¡Es este!' : 'No es' }}</span>
                        <a href="{{ route('pet.sightseeings.show', $verdict->pet_sightseeing_id) }}" class="dui-link">
                            {{ $verdict->petSightseeing?->lostPet?->pet_name ?? 'Parecido #'.$verdict->pet_sightseeing_id }}
                        </a>
                        @if($verdict->still_there)
                            <span class="text-base-content/70">{{ $verdict->still_there->label() }}</span>
                        @endif
                        @if($verdict->can_hold)
                            <span class="dui-badge dui-badge-warning">Puede retenerla</span>
                        @endif
                        @if($verdict->shares_contact)
                            <span class="dui-badge dui-badge-info">Compartió su contacto</span>
                        @endif
                        @if($verdict->capped_at)
                            <span class="dui-badge dui-badge-error">Tope alcanzado</span>
                        @endif
                        <span class="text-xs text-base-content/60">{{ $verdict->created_at?->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </x-dashboard.panel>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-dashboard.panel :title="'Fotos ('.count($photos).')'">
            @if (count($photos) > 0)
                <div class="flex flex-col gap-4">
                    @foreach ($photos as $photo)
                        <figure class="overflow-hidden rounded-lg border border-base-300">
                            <img src="{{ $photo['url'] }}" alt="{{ $photo['filename'] }}" loading="lazy" class="h-auto w-full">
                            <figcaption class="bg-base-200 p-2 text-xs text-base-content/60">{{ $photo['filename'] }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            @else
                <x-dashboard.empty icon="eye" title="Sin fotos" description="El reporte no incluyó imágenes." />
            @endif
        </x-dashboard.panel>

        <div class="flex flex-col gap-6">
            <x-dashboard.panel title="Datos de envío">
                <dl class="flex flex-col gap-3 text-sm">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Fecha y hora</dt>
                        <dd>{{ $formSubmission->created_at->format('d/m/Y H:i:s') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Usuario</dt>
                        <dd>{{ $formSubmission->user?->name ?? 'Invitado (sin cuenta)' }}</dd>
                    </div>
                    @if ($formSubmission->user)
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Email</dt>
                            <dd>{{ $formSubmission->user->email }}</dd>
                        </div>
                    @endif
                    @if ($formSubmission->ip_address)
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">IP</dt>
                            <dd class="font-mono text-xs">{{ $formSubmission->ip_address }}</dd>
                        </div>
                    @endif
                    @if ($device)
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Dispositivo</dt>
                            <dd>
                                {{ $device['name'] }} ({{ $device['platform'] }} / {{ $device['browser'] }})
                                <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $device['kind'] }}</span>
                            </dd>
                        </div>
                    @endif
                </dl>
            </x-dashboard.panel>

            <x-dashboard.panel title="🐾 Detalles de la mascota">
                <dl class="flex flex-col gap-3 text-sm">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Especie</dt>
                        <dd>{{ $pet['species'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Sexo</dt>
                        <dd>{{ $pet['gender'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Descripción</dt>
                        <dd class="whitespace-pre-wrap">{{ $pet['description'] }}</dd>
                    </div>
                </dl>
            </x-dashboard.panel>

            @if ($formSubmission->quickSightseeing)
                @can('system')
                    <x-dashboard.panel title="Huellar" subtitle="Reconocimiento de la mascota a partir de las fotos">
                        <div x-data="quickSightingHuellar(@js($huellarJson))" class="flex flex-col gap-3">
                            @if ($huellarJson)
                                <div>
                                    <p class="mb-1 text-xs text-base-content/50">Datos obtenidos de Huellar:</p>
                                    <pre class="overflow-x-auto rounded border border-base-300 bg-base-200 p-2 text-xs">{{ $huellarJson }}</pre>
                                </div>
                            @else
                                <p class="text-sm text-base-content/60">No se consultaron detalles en Huellar todavía.</p>
                            @endif

                            <button type="button"
                                    :disabled="fetching"
                                    class="dui-btn dui-btn-secondary dui-btn-sm w-full"
                                    @click="fetchDetails('{{ route('admin.quick-sightings.huellar.fetch', $formSubmission) }}', {{ $huellarJson ? 'true' : 'false' }})">
                                <span x-show="! fetching">{{ $huellarJson ? 'Actualizar Huellar' : 'Consultar Huellar' }}</span>
                                <span x-show="fetching" x-cloak>Consultando...</span>
                            </button>

                            @if ($huellarJson)
                                <div>
                                    <button type="button" @click="editing = ! editing" class="text-sm text-primary hover:underline">
                                        <span x-show="! editing">Editar JSON manualmente</span>
                                        <span x-show="editing" x-cloak>Cancelar edición</span>
                                    </button>

                                    <div x-show="editing" x-cloak class="mt-2 flex flex-col gap-2">
                                        <textarea x-model="jsonText" rows="10"
                                                  class="dui-textarea dui-textarea-bordered w-full font-mono text-xs"></textarea>

                                        <button type="button"
                                                :disabled="saving"
                                                class="dui-btn dui-btn-warning dui-btn-sm w-full"
                                                @click="save('{{ route('admin.quick-sightings.huellar.update', $formSubmission) }}')">
                                            <span x-show="! saving">Guardar cambios</span>
                                            <span x-show="saving" x-cloak>Guardando...</span>
                                        </button>
                                    </div>
                                </div>

                                @if (! $formSubmission->quickSightseeing->isLinked())
                                    <div class="border-t border-base-300 pt-3">
                                        <p class="mb-2 text-xs text-base-content/60">
                                            Convertir este avistamiento rápido en una publicación de Avistado usando los datos de Huellar.
                                        </p>
                                        <form method="POST" action="{{ route('admin.quick-sightings.process', $formSubmission) }}"
                                              data-confirm="¿Procesar este avistamiento como publicación Avistado? Se crearán los registros de mascota, ubicación y publicación.">
                                            @csrf
                                            <button type="submit" class="dui-btn dui-btn-success dui-btn-sm w-full">
                                                Procesar como Avistado
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <p class="border-t border-base-300 pt-3 text-xs font-medium text-success">
                                        ✓ Ya procesado — este avistamiento está vinculado a una publicación.
                                    </p>
                                @endif
                            @endif
                        </div>
                    </x-dashboard.panel>

                    @push('scripts')
                        <script @cspNonce>
                            document.addEventListener('alpine:init', () => {
                                Alpine.data('quickSightingHuellar', (initialJson) => ({
                                    fetching: false,
                                    saving: false,
                                    editing: false,
                                    jsonText: initialJson || '',

                                    fetchDetails(url, hasDetails) {
                                        Swal.fire({
                                            title: hasDetails ? '¿Actualizar datos de Huellar?' : '¿Consultar Huellar?',
                                            text: hasDetails
                                                ? 'Los datos anteriores serán reemplazados.'
                                                : 'Se enviarán las fotos del avistamiento a Huellar para su análisis.',
                                            icon: 'question',
                                            showCancelButton: true,
                                            confirmButtonText: 'Sí, consultar',
                                            cancelButtonText: 'Cancelar',
                                        }).then((result) => {
                                            if (!result.isConfirmed) {
                                                return;
                                            }

                                            this.fetching = true;

                                            fetch(url, {
                                                method: 'POST',
                                                headers: {
                                                    'Content-Type': 'application/json',
                                                    'Accept': 'application/json',
                                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                                },
                                            })
                                                .then((response) => response.json())
                                                .then((data) => {
                                                    this.fetching = false;

                                                    if (data.status === 'success') {
                                                        Swal.fire('Listo', data.msg, 'success').then(() => location.reload());
                                                    } else {
                                                        Swal.fire('Error', data.msg, 'error');
                                                    }
                                                })
                                                .catch((error) => {
                                                    this.fetching = false;
                                                    Swal.fire('Error', 'Ocurrió un problema al consultar Huellar.', 'error');
                                                    console.error(error);
                                                });
                                        });
                                    },

                                    save(url) {
                                        Swal.fire({
                                            title: '¿Guardar cambios en Huellar?',
                                            text: 'Se reemplazarán los datos actuales con el JSON editado.',
                                            icon: 'warning',
                                            showCancelButton: true,
                                            confirmButtonText: 'Sí, guardar',
                                            cancelButtonText: 'Cancelar',
                                        }).then((result) => {
                                            if (!result.isConfirmed) {
                                                return;
                                            }

                                            this.saving = true;

                                            fetch(url, {
                                                method: 'PUT',
                                                headers: {
                                                    'Content-Type': 'application/json',
                                                    'Accept': 'application/json',
                                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                                },
                                                body: JSON.stringify({ huellar_details: this.jsonText }),
                                            })
                                                .then((response) => response.json().then((data) => ({ ok: response.ok, data })))
                                                .then(({ ok, data }) => {
                                                    this.saving = false;

                                                    if (ok && data.status === 'success') {
                                                        Swal.fire('Guardado', data.msg, 'success').then(() => location.reload());
                                                    } else {
                                                        Swal.fire('Error', data.msg || 'Error al guardar', 'error');
                                                    }
                                                })
                                                .catch((error) => {
                                                    this.saving = false;
                                                    Swal.fire('Error', 'Ocurrió un problema al guardar.', 'error');
                                                    console.error(error);
                                                });
                                        });
                                    },
                                }));
                            });
                        </script>
                    @endpush
                @endcan
            @else
                @can('system')
                    <x-dashboard.panel title="Registro de avistamiento">
                        <p class="mb-3 text-sm text-base-content/70">
                            Este formulario no tiene un registro de QuickSightseeing asociado. Podés generarlo a partir de
                            los datos del formulario.
                        </p>
                        <form method="POST" action="{{ route('admin.quick-sightings.generate', $formSubmission) }}"
                              data-confirm="¿Generar el registro de QuickSightseeing?">
                            @csrf
                            <button type="submit" class="dui-btn dui-btn-warning dui-btn-sm w-full">
                                Generar QuickSightseeing
                            </button>
                        </form>
                    </x-dashboard.panel>
                @endcan
            @endif

            <x-dashboard.panel title="📍 Ubicación">
                <dl class="flex flex-col gap-3 text-sm">
                    @if (isset($payload['gps_latitude'], $payload['gps_longitude']))
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Coordenadas GPS</dt>
                            <dd class="font-mono text-xs">{{ $payload['gps_latitude'] }}, {{ $payload['gps_longitude'] }}</dd>
                            @isset($payload['gps_accuracy'])
                                <dd class="text-xs text-base-content/50">Precisión: {{ round($payload['gps_accuracy']) }}m</dd>
                            @endisset
                            <dd class="mt-1">
                                <a href="https://www.google.com/maps?q={{ $payload['gps_latitude'] }},{{ $payload['gps_longitude'] }}"
                                   target="_blank" rel="noopener" class="text-xs text-primary hover:underline">
                                    Ver en Google Maps →
                                </a>
                            </dd>
                        </div>
                    @endif

                    @isset($payload['manual_location'])
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Ubicación manual</dt>
                            <dd class="whitespace-pre-wrap">{{ $payload['manual_location'] }}</dd>
                        </div>
                    @endisset

                    @if (! isset($payload['gps_latitude']) && ! isset($payload['manual_location']))
                        <p class="text-sm text-base-content/40">No se proporcionó ubicación.</p>
                    @endif
                </dl>

                @can('system')
                    @if ($formSubmission->quickSightseeing && ! $formSubmission->quickSightseeing->isLinked())
                        <form method="POST" action="{{ route('admin.quick-sightings.location.update', $formSubmission) }}"
                              class="mt-4 flex flex-col gap-2 border-t border-base-300 pt-3">
                            @csrf
                            @method('PATCH')
                            <label for="manual_location" class="text-xs font-medium uppercase tracking-wide text-base-content/50">
                                Ubicación a procesar
                            </label>
                            @if ($formSubmission->quickSightseeing->hasOversizedManualLocation())
                                <p class="text-xs text-error">
                                    Supera los {{ \App\Models\QuickSightseeing::MANUAL_LOCATION_MAX_LENGTH }} caracteres y el procesamiento va a fallar.
                                    Dejá solo la dirección o la zona.
                                </p>
                            @endif
                            <input type="text" name="manual_location" id="manual_location"
                                   value="{{ old('manual_location', $formSubmission->quickSightseeing->manual_location) }}"
                                   maxlength="{{ \App\Models\QuickSightseeing::MANUAL_LOCATION_MAX_LENGTH }}"
                                   placeholder="Ej.: Av. Argentina y Mario Bravo, Merlo"
                                   class="dui-input dui-input-bordered dui-input-sm w-full bg-base-100">
                            <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm self-end">Guardar ubicación</button>
                        </form>
                    @endif
                @endcan
            </x-dashboard.panel>

            <x-dashboard.panel title="🕐 Cuándo lo vio">
                @if ($seenAtData)
                    <dl class="flex flex-col gap-3 text-sm">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Fecha y hora del avistamiento</dt>
                            <dd>{{ $seenAtData['formatted'] }} <span class="text-xs text-base-content/50">({{ $seenAtData['timezone'] }})</span></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Antigüedad al reportar</dt>
                            <dd class="flex flex-wrap items-center gap-2">
                                {{ $seenAtData['diffForHumans'] }}
                                <span @class([
                                    'dui-badge dui-badge-sm',
                                    'dui-badge-success' => $seenAtData['tone'] === 'success',
                                    'dui-badge-warning' => $seenAtData['tone'] === 'warning',
                                    'dui-badge-error' => $seenAtData['tone'] === 'error',
                                ])>{{ $seenAtData['label'] }}</span>
                            </dd>
                        </div>
                    </dl>
                @else
                    <p class="text-sm text-base-content/40">No especificado (se asume el momento del reporte).</p>
                @endif
            </x-dashboard.panel>

            @if (isset($payload['contact_info']) && trim($payload['contact_info']) !== '')
                <x-dashboard.panel title="📱 Contacto proporcionado" subtitle="Datos dejados por un usuario invitado">
                    <p class="whitespace-pre-wrap text-sm">{{ $payload['contact_info'] }}</p>
                </x-dashboard.panel>
            @endif

            @if ($completionTimeData)
                <x-dashboard.panel title="⚡ Estadísticas del formulario">
                    <dl class="text-sm">
                        <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Tiempo de completado</dt>
                        <dd class="flex flex-wrap items-center gap-2">
                            {{ $completionTimeData['human'] }}
                            <span @class([
                                'dui-badge dui-badge-sm',
                                'dui-badge-success' => $completionTimeData['tone'] === 'success',
                                'dui-badge-ghost' => $completionTimeData['tone'] === 'ghost',
                            ])>{{ $completionTimeData['label'] }}</span>
                        </dd>
                    </dl>
                </x-dashboard.panel>
            @endif

            @if ($exifData)
                <x-dashboard.panel title="📸 Metadatos EXIF de las fotos">
                    @if (is_array($exifData))
                        <div class="flex flex-col gap-3">
                            @foreach ($exifData as $index => $exif)
                                <details class="rounded-lg border border-base-300 p-3">
                                    <summary class="flex cursor-pointer items-center justify-between gap-2 text-sm font-medium">
                                        <span>Foto {{ $index + 1 }}: {{ $exif['fileName'] ?? 'Sin nombre' }}</span>
                                        @if (isset($exif['gps']['latitudeDecimal'], $exif['gps']['longitudeDecimal']))
                                            <span class="text-xs text-success">📍 GPS disponible</span>
                                        @else
                                            <span class="text-xs text-base-content/40">Sin GPS</span>
                                        @endif
                                    </summary>

                                    <dl class="mt-3 flex flex-col gap-2 text-sm">
                                        <div>
                                            <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Tamaño original</dt>
                                            <dd>{{ isset($exif['fileSize']) ? number_format($exif['fileSize'] / 1024 / 1024, 2).' MB' : 'N/A' }}</dd>
                                        </div>

                                        @if (isset($exif['make']) || isset($exif['model']))
                                            <div>
                                                <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Cámara</dt>
                                                <dd>{{ $exif['make'] ?? '' }} {{ $exif['model'] ?? 'N/A' }}</dd>
                                            </div>
                                        @endif

                                        @isset($exif['dateTimeOriginal'])
                                            <div>
                                                <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Fecha original</dt>
                                                <dd>{{ $exif['dateTimeOriginal'] }}</dd>
                                            </div>
                                        @endisset

                                        @if (isset($exif['gps']['latitudeDecimal'], $exif['gps']['longitudeDecimal']))
                                            <div class="rounded border border-success/30 bg-success/10 p-2">
                                                <dt class="mb-1 text-xs font-medium uppercase tracking-wide text-base-content/50">Coordenadas GPS de la foto</dt>
                                                <dd class="font-mono text-xs">
                                                    Lat: {{ number_format($exif['gps']['latitudeDecimal'], 6) }},
                                                    Lng: {{ number_format($exif['gps']['longitudeDecimal'], 6) }}
                                                </dd>
                                                <a href="https://www.google.com/maps?q={{ $exif['gps']['latitudeDecimal'] }},{{ $exif['gps']['longitudeDecimal'] }}"
                                                   target="_blank" rel="noopener"
                                                   class="mt-1 inline-block text-xs text-primary hover:underline">
                                                    Ver en Google Maps →
                                                </a>
                                            </div>
                                        @endif

                                        @isset($exif['orientation'])
                                            <div>
                                                <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Orientación</dt>
                                                <dd>{{ $exif['orientation'] }}</dd>
                                            </div>
                                        @endisset
                                    </dl>
                                </details>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-base-content/40">No hay datos EXIF disponibles.</p>
                    @endif
                </x-dashboard.panel>
            @endif

            @if (! $formSubmission->trashed())
                <x-dashboard.panel id="delete-section" title="⚠️ Eliminar avistamiento"
                                   subtitle="Queda registrado en la actividad junto al motivo">
                    <form method="POST" action="{{ route('admin.quick-sightings.destroy', $formSubmission) }}"
                          data-confirm="¿Seguro que querés eliminar este avistamiento? Esta acción no se puede deshacer."
                          class="flex flex-col gap-4">
                        @csrf
                        @method('DELETE')

                        <label class="dui-form-control">
                            <span class="dui-label-text mb-1 block text-sm font-medium">
                                Motivo de eliminación <span class="text-error">*</span>
                            </span>
                            <textarea id="reason" name="reason" rows="3" required
                                      placeholder="Ej: contenido inapropiado, duplicado, spam"
                                      class="dui-textarea dui-textarea-bordered w-full"></textarea>
                        </label>

                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="delete_photos" value="1" class="dui-checkbox dui-checkbox-sm">
                            <span>También eliminar las fotos del servidor</span>
                        </label>

                        <div>
                            <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">Eliminar avistamiento</button>
                        </div>
                    </form>
                </x-dashboard.panel>
            @endif
        </div>
    </div>

    <x-dashboard.panel title="🔍 Payload completo" subtitle="Los datos crudos del formulario, tal como se guardaron">
        <details>
            <summary class="cursor-pointer text-sm text-base-content/60 hover:text-base-content">Ver payload</summary>
            <pre class="mt-3 overflow-x-auto rounded border border-base-300 bg-base-200 p-4 text-xs">{{ $payloadJson }}</pre>
        </details>
    </x-dashboard.panel>
@endsection

@push('scripts')
    <script @cspNonce>
        document.addEventListener('alpine:init', () => {
            Alpine.data('quickSightingShare', () => ({
                copied: false,

                copy() {
                    this.$refs.message.classList.remove('sr-only');
                    this.$refs.message.select();
                    document.execCommand('copy');
                    this.$refs.message.classList.add('sr-only');

                    this.copied = true;
                    setTimeout(() => this.copied = false, 2000);
                },
            }));

        });
    </script>
@endpush
