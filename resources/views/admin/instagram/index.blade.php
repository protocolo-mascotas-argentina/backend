@extends('layouts.dashboard')

@section('title', 'Publicar en Instagram - Misión Mascota')

@section('heading', 'Publicar en Instagram')
@section('subheading', 'Elegí un caso sugerido o buscalo por su MMN, revisá el texto y las fotos, y publicalo o programalo')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.dashboard') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver al panel</a>
    </div>

    @if ($dryRun)
        <div class="dui-alert dui-alert-info">Modo de prueba (INSTAGRAM_PUBLISHING_DRY_RUN): se registra todo, pero no se publica nada en Instagram.</div>
    @endif

    @if ($schedule->enabled && $schedule->paused)
        <div class="dui-alert dui-alert-warning" data-instagram-queue-paused>La cola de Instagram está pausada{{ $schedule->pauseReason ? ': '.$schedule->pauseReason : '.' }} Los casos programados esperan hasta que la reanudes.</div>
    @endif

    @if ($held->isNotEmpty())
        <div class="dui-alert dui-alert-warning" data-instagram-queue-held>{{ $held->count() }} {{ $held->count() === 1 ? 'caso programado pasó' : 'casos programados pasaron' }} su horario hace más de {{ $holdHours }} horas y no van a salir solos. Usá «Reacomodar» o publicalos a mano.</div>
    @endif

    @if ($removals->isNotEmpty())
        <x-dashboard.panel title="Para borrar de Instagram" subtitle="La familia pidió no publicar el caso después de que salió. La API no puede borrarlo: hacelo desde la app y marcalo acá.">
            <ul class="flex flex-col gap-2" data-instagram-removals>
                @foreach ($removals as $removal)
                    <li class="flex flex-wrap items-center gap-3 text-sm">
                        <span class="font-semibold">{{ $removal->pet->reference() }}</span>
                        @if ($removal->permalink)
                            <a href="{{ $removal->permalink }}" target="_blank" rel="noopener" class="dui-link">Abrir en Instagram</a>
                        @endif
                        <form action="{{ route('admin.instagram.removed', $removal) }}" method="POST">
                            @csrf
                            <button type="submit" class="dui-btn dui-btn-xs dui-btn-outline">Ya lo borré</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </x-dashboard.panel>
    @endif

    <x-dashboard.panel title="Buscar caso">
        <form action="{{ route('admin.instagram.index') }}" method="GET" class="flex flex-wrap items-end gap-3">
            <x-dashboard.input name="referencia" label="Referencia" placeholder="MMN 1234" required class="w-48" :value="$reference" />
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Previsualizar</button>
        </form>
    </x-dashboard.panel>

    @if ($reference === '')
        <x-dashboard.panel title="Sugeridos" subtitle="Casos activos que la familia permite difundir, con fotos y datos suficientes y alguien que responde. Nada se publica sin que lo confirmes.">
            <x-slot:action>
                <a href="{{ route('admin.instagram.index', ['refrescar' => 1]) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Actualizar</a>
            </x-slot:action>
            @if ($suggestions->isEmpty())
                <x-dashboard.empty title="No hay casos para sugerir ahora" />
            @else
                <form id="instagram-batch-pick" action="{{ route('admin.instagram.index') }}" method="GET"></form>
                <div class="overflow-x-auto">
                    <table class="dui-table dui-table-sm" data-instagram-suggestions>
                        <thead>
                            <tr>
                                <th><span class="sr-only">Elegir</span></th>
                                <th>Caso</th>
                                <th>Zona</th>
                                <th>Puntaje</th>
                                <th>Notas</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($suggestions as $suggestion)
                                <tr>
                                    <td>
                                        <input type="checkbox" name="lote[]" value="{{ $suggestion->post->petable->reference() }}" form="instagram-batch-pick" class="dui-checkbox dui-checkbox-sm" aria-label="Elegir {{ $suggestion->post->petable->reference() }}">
                                    </td>
                                    <td>
                                        <span class="font-semibold">{{ $suggestion->post->petable->reference() }}</span>
                                        <p class="text-xs text-base-content/60">{{ $suggestion->post->kind()->label() }}{{ $suggestion->post->petable->name ? ' · '.$suggestion->post->petable->name : '' }}</p>
                                    </td>
                                    <td class="text-sm">{{ $suggestion->post->location->zone ?: $suggestion->post->location->city }}</td>
                                    <td><span class="dui-badge dui-badge-sm">{{ $suggestion->score }}</span></td>
                                    <td class="text-xs text-base-content/70">{{ $suggestion->photos }} {{ $suggestion->photos === 1 ? 'foto' : 'fotos' }}@foreach ($suggestion->notes as $note) · {{ $note }}@endforeach</td>
                                    <td class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('admin.instagram.index', ['referencia' => $suggestion->post->petable->reference()]) }}" class="dui-btn dui-btn-primary dui-btn-xs">Revisar</a>
                                        <form action="{{ route('admin.instagram.dismiss') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="reference" value="{{ $suggestion->post->petable->reference() }}">
                                            <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">Descartar</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div>
                    <button type="submit" form="instagram-batch-pick" class="dui-btn dui-btn-outline dui-btn-sm">Programar los elegidos</button>
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel title="Programar varios" subtitle="Pegá las referencias en el orden en que querés que salgan, una por línea o separadas por comas. Antes de programarlas vas a ver cuáles pueden salir.">
            <form action="{{ route('admin.instagram.index') }}" method="GET" class="flex flex-col gap-3">
                <x-dashboard.textarea name="lote" label="Referencias" rows="4" placeholder="MMN 1234&#10;MMN 1240" />
                <div>
                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Revisar</button>
                </div>
            </form>
        </x-dashboard.panel>
    @endif

    @if ($batch !== [])
        @include('admin.instagram._batch-review')
    @endif

    @if ($reference !== '' && $post === null)
        <div class="dui-alert dui-alert-warning">No encontramos un aviso perdido, encontrado o avistado con la referencia «{{ $reference }}».</div>
    @endif

    @if ($post !== null)
        <x-dashboard.panel :title="$post->petable->reference()" :subtitle="$post->kind()->label()">
            <div class="flex flex-col gap-4">
                <div class="flex flex-wrap gap-2 text-sm">
                    <a href="{{ route('pet.profile', $post->petable) }}" target="_blank" class="dui-link">Ver la ficha</a>
                </div>

                @if ($readiness !== null)
                    <div class="rounded-lg border border-base-300 p-3 text-sm" data-instagram-readiness>
                        <p class="font-semibold">
                            {{ $readiness->ready ? 'Cumple para sugerirse' : 'No cumple para sugerirse' }} · puntaje {{ $readiness->score }}
                        </p>
                        @if ($readiness->problems !== [])
                            <ul class="mt-1 list-disc pl-5 text-base-content/70">
                                @foreach ($readiness->problems as $problem)
                                    <li>{{ $problem }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($readiness->notes !== [])
                            <p class="mt-1 text-xs text-base-content/60">{{ implode(' · ', $readiness->notes) }}</p>
                        @endif
                        <p class="mt-1 text-xs text-base-content/60">
                            {{ $post->allowsInstagramMention() ? 'La familia autorizó mencionar su cuenta.' : 'La familia no autorizó mencionar su cuenta.' }}
                        </p>
                    </div>
                @endif

                @foreach ($blockers as $blocker)
                    <div class="dui-alert dui-alert-error">{{ $blocker }}</div>
                @endforeach

                @foreach ($warnings as $warning)
                    <div class="dui-alert dui-alert-warning">{{ $warning }}</div>
                @endforeach

                @if ($preview !== null)
                    @if ($editing !== null)
                        <div class="dui-alert dui-alert-info">Editando la publicación programada para el {{ $editing->scheduled_for?->format('d/m/Y H:i') }}.</div>
                    @endif
                    <form action="{{ $editing === null ? route('admin.instagram.store') : route('admin.instagram.schedule.update', $editing) }}" method="POST" class="flex flex-col gap-4"
                          x-data="{
                              caption: @js($caption),
                              photos: @js($photoItems['kept']),
                              removed: @js($photoItems['removed']),
                              dragging: null,
                              frameUrl: @js(route('admin.instagram.photo')),
                              reference: @js($post->petable->reference()),
                              init() {
                                  const pending = [...this.photos, ...this.removed].filter((photo) => ! photo.url);
                                  const next = async () => {
                                      const photo = pending.shift();
                                      if (! photo) return;
                                      await this.frame(photo);
                                      return next();
                                  };
                                  next();
                                  next();
                              },
                              async frame(photo) {
                                  try {
                                      const query = new URLSearchParams({ referencia: this.reference, key: photo.key });
                                      const response = await fetch(this.frameUrl + '?' + query, { headers: { Accept: 'application/json' } });
                                      const data = await response.json();
                                      if (! response.ok) throw new Error(data.message);
                                      this.find(photo.key).url = data.url;
                                  } catch (error) {
                                      this.find(photo.key).failed = true;
                                  }
                              },
                              find(key) {
                                  return [...this.photos, ...this.removed].find((photo) => photo.key === key) ?? {};
                              },
                              get framing() {
                                  return this.photos.some((photo) => ! photo.url && ! photo.failed);
                              },
                              move(index, step) {
                                  const target = index + step;
                                  if (target < 0 || target >= this.photos.length) return;
                                  const [photo] = this.photos.splice(index, 1);
                                  this.photos.splice(target, 0, photo);
                              },
                              drop(index) {
                                  if (this.dragging === null || this.dragging === index) return;
                                  const [photo] = this.photos.splice(this.dragging, 1);
                                  this.photos.splice(index, 0, photo);
                                  this.dragging = null;
                              },
                              remove(index) {
                                  if (this.photos.length === 1) return;
                                  this.removed.push(...this.photos.splice(index, 1));
                              },
                              restore(index) {
                                  this.photos.push(...this.removed.splice(index, 1));
                              },
                          }">
                        @csrf
                        <input type="hidden" name="reference" value="{{ $post->petable->reference() }}">

                        <div class="flex flex-col gap-2" data-instagram-photo-picker>
                            <p class="text-sm font-medium">Fotos <span class="font-normal text-base-content/60">· arrastrá o usá las flechas para ordenarlas. La primera es la portada y la que lleva la etiqueta.</span></p>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-5">
                                <template x-for="(photo, index) in photos" :key="photo.key">
                                    <div class="relative cursor-move" draggable="true"
                                         @dragstart="dragging = index" @dragend="dragging = null"
                                         @dragover.prevent @drop.prevent="drop(index)"
                                         :class="{ 'opacity-50': dragging === index }">
                                        <img :src="photo.url || photo.thumbnail" :alt="'Foto ' + (index + 1)" class="aspect-[4/5] w-full rounded-lg object-cover" :class="{ 'opacity-60': ! photo.url }" draggable="false">
                                        <div x-show="! photo.url" class="absolute inset-0 flex flex-col items-center justify-center gap-1 rounded-lg text-xs font-medium">
                                            <span x-show="! photo.failed" class="dui-loading dui-loading-spinner dui-loading-md"></span>
                                            <span x-show="! photo.failed" class="rounded bg-base-100/80 px-1.5">Preparando…</span>
                                            <span x-show="photo.failed" class="rounded bg-error px-1.5 text-error-content">No se pudo preparar</span>
                                        </div>
                                        <span class="dui-badge dui-badge-neutral dui-badge-sm absolute left-1.5 top-1.5" x-text="index === 0 ? 'Portada' : index + 1"></span>
                                        <div class="absolute inset-x-1.5 bottom-1.5 flex justify-between">
                                            <div class="flex gap-1">
                                                <button type="button" class="dui-btn dui-btn-circle dui-btn-xs" @click="move(index, -1)" :disabled="index === 0" aria-label="Mover antes">←</button>
                                                <button type="button" class="dui-btn dui-btn-circle dui-btn-xs" @click="move(index, 1)" :disabled="index === photos.length - 1" aria-label="Mover después">→</button>
                                            </div>
                                            <button type="button" class="dui-btn dui-btn-circle dui-btn-error dui-btn-xs" @click="remove(index)" :disabled="photos.length === 1" aria-label="Quitar foto">✕</button>
                                        </div>
                                        <input type="hidden" name="photos[]" :value="photo.key">
                                    </div>
                                </template>
                            </div>
                            <template x-if="removed.length > 0">
                                <div class="flex flex-col gap-2 rounded-lg border border-dashed border-base-300 p-3">
                                    <p class="text-xs text-base-content/60">Quitadas, no se publican:</p>
                                    <div class="flex flex-wrap gap-2">
                                        <template x-for="(photo, index) in removed" :key="photo.key">
                                            <button type="button" class="group relative w-16" @click="restore(index)" title="Volver a agregar">
                                                <img :src="photo.url || photo.thumbnail" alt="Foto quitada" class="aspect-[4/5] w-full rounded object-cover opacity-50 group-hover:opacity-100">
                                                <span class="absolute inset-0 flex items-center justify-center text-lg font-bold">+</span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                            @error('photos')
                                <p class="text-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <x-dashboard.textarea name="caption" label="Texto de la publicación" rows="16" required
                                              x-model="caption" maxlength="2200"
                                              hint="Podés editarlo antes de publicar. No incluyas teléfonos ni direcciones." />
                        <p class="text-xs text-base-content/60"><span x-text="caption.length"></span> / 2200 caracteres</p>

                        <div class="flex flex-col gap-3 rounded-lg border border-base-300 p-4">
                            <x-dashboard.input name="instagram_handle" label="Instagram del contacto" placeholder="usuario" class="w-64"
                                               :value="$handle"
                                               hint="Se completa solo si la familia autorizó mencionar su cuenta. Podés escribir otra cuenta, por ejemplo un refugio." />
                            <x-dashboard.checkbox name="tag_on_photo" label="Etiquetar en la foto" hint="En un carrusel, en la primera foto." :checked="$editing?->photo_tag !== null" />
                            <x-dashboard.checkbox name="invite_collaborator" label="Invitar como colaborador" hint="La publicación aparece también en su perfil cuando acepta. La cuenta tiene que ser pública." :checked="$editing?->collaborator !== null" />
                        </div>

                        <div class="flex flex-col gap-3 rounded-lg border border-base-300 p-4" data-instagram-gatherings
                             x-data="{
                                 options: @js($gatheringPicker['options']),
                                 selected: @js($gatheringPicker['selected']),
                                 adding: '',
                                 max: @js($gatheringPicker['max']),
                                 get chosen() { return this.selected.map((id) => this.options.find((option) => option.id === id)).filter(Boolean); },
                                 get addable() { return this.options.filter((option) => !this.selected.includes(option.id)); },
                                 add() { const id = Number(this.adding); if (id && this.selected.length < this.max && !this.selected.includes(id)) { this.selected.push(id); } this.adding = ''; },
                                 remove(id) { this.selected = this.selected.filter((value) => value !== id); },
                             }">
                            <div>
                                <p class="text-sm font-semibold">Agrupaciones colaboradoras</p>
                                <p class="text-xs text-base-content/60">Reciben la invitación con el post y la aceptan desde Instagram. Hasta <span x-text="max"></span>, además de la cuenta de la familia.</p>
                            </div>
                            <template x-for="gathering in chosen" :key="gathering.id">
                                <div class="flex flex-wrap items-center gap-2">
                                    <input type="hidden" name="gatherings[]" :value="gathering.id">
                                    <span class="dui-badge dui-badge-primary dui-badge-outline gap-1">
                                        <span x-text="gathering.name"></span>
                                        <span class="text-base-content/60" x-text="'@' + gathering.handle"></span>
                                    </span>
                                    <span class="text-xs text-base-content/60" x-text="gathering.label + ' · acepta ' + gathering.accept_rate + '%'"></span>
                                    <span x-show="gathering.capped" class="text-xs text-warning">ya recibió invitaciones hace poco</span>
                                    <button type="button" class="dui-btn dui-btn-ghost dui-btn-xs" @click="remove(gathering.id)" aria-label="Quitar">✕</button>
                                </div>
                            </template>
                            <p x-show="chosen.length === 0" class="text-xs text-base-content/60">Ninguna agrupación invitada.</p>
                            <div x-show="addable.length > 0 && selected.length < max" class="flex items-center gap-2">
                                <select x-model="adding" class="dui-select dui-select-bordered dui-select-sm" aria-label="Agregar una agrupación">
                                    <option value="">Agregar una agrupación…</option>
                                    <template x-for="option in addable" :key="option.id">
                                        <option :value="option.id" x-text="option.name + ' (' + option.label + ')'"></option>
                                    </template>
                                </select>
                                <button type="button" class="dui-btn dui-btn-ghost dui-btn-sm" @click="add()">Agregar</button>
                            </div>
                            @error('gatherings')
                                <p class="text-sm text-error">{{ $message }}</p>
                            @enderror
                            <x-dashboard.checkbox name="gatherings_auto" label="Si se programa, elegirlas al momento de publicar" hint="Se eligen las mejores según los topes de ese día. Destildalo para que vayan las de arriba." :checked="$gatheringsAuto" />
                        </div>

                        @if ($warnings !== [])
                            <x-dashboard.checkbox name="force" label="Publicar igual" hint="Marcalo para publicar aunque el aviso esté cerrado o el caso ya se haya publicado." />
                        @endif

                        <div class="flex flex-col gap-3">
                            <p x-show="framing" x-cloak class="text-xs text-base-content/60">Preparando las fotos en el formato de Instagram. Podés editar el texto mientras tanto.</p>
                            @if ($editing !== null)
                                <div class="flex flex-wrap gap-2">
                                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm" :disabled="framing">Guardar cambios</button>
                                    <a href="{{ route('admin.instagram.index') }}#programadas" class="dui-btn dui-btn-ghost dui-btn-sm">Volver a la cola</a>
                                </div>
                            @else
                                <div class="flex flex-wrap items-end gap-3 rounded-lg border border-base-300 p-4" data-instagram-schedule-one>
                                    <x-dashboard.input name="scheduled_at" type="datetime-local" label="Programar para" class="w-56"
                                                       hint="{{ $nextSlot ? 'Vacío: el próximo horario libre, '.$nextSlot->format('d/m H:i').'.' : 'Vacío: el próximo horario libre.' }}" />
                                    <button type="submit" name="schedule" value="1" class="dui-btn dui-btn-outline dui-btn-sm" :disabled="framing">Programar</button>
                                </div>
                                <div>
                                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm" :disabled="framing">
                                        Publicar en Instagram (<span x-text="photos.length + (photos.length === 1 ? ' foto' : ' fotos')">{{ count($photoItems['kept']) }} {{ count($photoItems['kept']) === 1 ? 'foto' : 'fotos' }}</span>)
                                    </button>
                                </div>
                            @endif
                        </div>
                    </form>

                    @if ($warnings === [] && $editing === null)
                        <form action="{{ route('admin.instagram.dismiss') }}" method="POST">
                            @csrf
                            <input type="hidden" name="reference" value="{{ $post->petable->reference() }}">
                            <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">No publicar este caso (descartar)</button>
                        </form>
                    @endif
                @endif
            </div>
        </x-dashboard.panel>
    @endif

    @include('admin.instagram._queue')

    <x-dashboard.panel title="Historial" subtitle="Las últimas 30 publicaciones, con su enlace cuando Instagram lo devuelve.">
        @if ($history->isEmpty())
            <x-dashboard.empty title="Todavía no se publicó ningún caso" />
        @else
            <div class="overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr>
                            <th>Caso</th>
                            <th>Estado</th>
                            <th>Enlace</th>
                            <th>Quién</th>
                            <th>Cuándo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($history as $item)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.instagram.index', ['referencia' => $item->pet->reference()]) }}" class="dui-link">{{ $item->pet->reference() }}</a>
                                    @if ($item->forced)
                                        <span class="dui-badge dui-badge-ghost dui-badge-sm">forzado</span>
                                    @endif
                                    @if ($item->photo_tag)
                                        <p class="text-xs text-base-content/60">Etiqueta: {{ '@'.$item->photo_tag }}</p>
                                    @endif
                                    @if ($item->collaborator)
                                        <p class="text-xs text-base-content/60">Colaborador: {{ '@'.$item->collaborator }}</p>
                                    @endif
                                    @foreach ($item->collaborators as $invite)
                                        <p class="text-xs text-base-content/60" data-gathering-collaborator>
                                            {{ $invite->gathering?->name ?? '@'.$invite->username }}:
                                            <span class="dui-badge dui-badge-xs {{ $invite->status->badgeClass() }}">{{ $invite->status->label() }}</span>
                                        </p>
                                    @endforeach
                                </td>
                                <td>
                                    <span class="dui-badge dui-badge-sm {{ $item->status->badgeClass() }}">{{ $item->status->label() }}</span>
                                    @if ($item->error)
                                        <p class="mt-1 max-w-xs text-xs text-error">{{ $item->error }}</p>
                                    @endif
                                    @if ($item->removed_at)
                                        <p class="mt-1 text-xs text-base-content/60">Borrado de Instagram el {{ $item->removed_at->format('d/m/Y') }}</p>
                                    @endif
                                    @if ($item->canBeRescheduled())
                                        <form action="{{ route('admin.instagram.schedule.retry', $item) }}" method="POST" class="mt-1">
                                            @csrf
                                            <button type="submit" class="dui-btn dui-btn-outline dui-btn-xs">Reprogramar</button>
                                        </form>
                                    @endif
                                    @if ($item->reunion_commented_at)
                                        <p class="mt-1 text-xs text-success" data-reunion-comment>Reencuentro comentado el {{ $item->reunion_commented_at->format('d/m/Y') }}</p>
                                    @elseif ($item->reunion_comment_error)
                                        <p class="mt-1 max-w-xs text-xs text-error" data-reunion-comment>No se pudo comentar el reencuentro: {{ $item->reunion_comment_error }}</p>
                                    @elseif ($item->reunion_comment_queued_at)
                                        <p class="mt-1 text-xs text-base-content/60" data-reunion-comment>Comentario de reencuentro en cola</p>
                                    @endif
                                </td>
                                <td>
                                    @if ($item->permalink)
                                        <a href="{{ $item->permalink }}" target="_blank" rel="noopener" class="dui-link">Ver en Instagram</a>
                                    @elseif ($item->media_id)
                                        <span class="text-xs text-base-content/60">id {{ $item->media_id }}</span>
                                    @endif
                                </td>
                                <td>{{ $item->user?->name ?? 'Consola' }}</td>
                                <td>
                                    {{ ($item->published_at ?? $item->created_at)->format('d/m/Y H:i') }}
                                    @if ($item->scheduled_for)
                                        <p class="text-xs text-base-content/60">programado para {{ $item->scheduled_for->format('d/m H:i') }}</p>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-dashboard.panel>
@endsection
