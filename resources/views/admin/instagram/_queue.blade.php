<div id="programadas" class="scroll-mt-4">
    <x-dashboard.panel title="Programadas" subtitle="Los casos en cola salen solos en su horario, uno por vez y con al menos {{ $schedule->minGapMinutes }} minutos entre publicaciones.">
        <x-slot:action>
            @if (! $schedule->enabled)
                <span class="dui-badge dui-badge-ghost" data-instagram-queue-state>Apagada</span>
            @elseif ($schedule->paused)
                <span class="dui-badge dui-badge-warning" data-instagram-queue-state>Pausada</span>
            @else
                <span class="dui-badge dui-badge-success" data-instagram-queue-state>Funcionando</span>
            @endif
        </x-slot:action>

        <div class="flex flex-col gap-4">
            <details class="rounded-lg border border-base-300 p-3" @if (! $schedule->enabled || $errors->has('slots') || $errors->has('slot_list')) open @endif>
                <summary class="cursor-pointer text-sm font-semibold">Horarios y switches</summary>
                <form action="{{ route('admin.instagram.schedule.settings') }}" method="POST" class="mt-3 flex flex-col gap-3" data-instagram-queue-settings>
                    @csrf
                    <x-dashboard.checkbox name="enabled" label="Publicar los programados" hint="Apagada, los casos se pueden programar pero no sale ninguno." :checked="$schedule->enabled" submitFalse />
                    <x-dashboard.checkbox name="paused" :label="'Pausar'" :hint="$schedule->pauseReason ?: 'La cola también se pausa sola después de varias fallas seguidas.'" :checked="$schedule->paused" submitFalse />
                    <div class="flex flex-wrap gap-3">
                        <x-dashboard.input name="slots" label="Horarios" class="w-64" :value="implode(', ', $slots)" hint="HH:MM separados por comas, hora de Argentina." required />
                        <x-dashboard.input name="daily_cap" type="number" min="1" max="20" label="Por día" class="w-24" :value="$schedule->dailyCap" required />
                        <x-dashboard.input name="min_gap_minutes" type="number" min="0" max="720" label="Minutos entre publicaciones" class="w-32" :value="$schedule->minGapMinutes" required />
                    </div>
                    <x-dashboard.checkbox name="auto_queue_found" label="Programar solos los encontrados" hint="Cuando el caso está listo, sale a su propia hora (pasada la espera desde que se publicó) y antes que el resto." :checked="$schedule->autoQueueFound" submitFalse />
                    <x-dashboard.checkbox name="auto_queue_lost" label="Programar solos los perdidos" hint="Cuando el caso está listo y la familia prendió una velita o alguien dio apoyo solidario, va al final de la cola." :checked="$schedule->autoQueueLost" submitFalse />
                    <div class="flex flex-wrap gap-3">
                        <x-dashboard.input name="found_delay_minutes" type="number" min="0" max="1440" label="Espera para encontrados (min)" class="w-40" :value="$schedule->foundDelayMinutes" required />
                        <x-dashboard.input name="found_daily_cap" type="number" min="1" max="20" label="Encontrados por día" class="w-32" :value="$schedule->foundDailyCap" required />
                    </div>
                    <div>
                        <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar</button>
                    </div>
                </form>
            </details>

            @if ($queue->isEmpty())
                <x-dashboard.empty title="No hay casos programados" />
            @else
                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <form action="{{ route('admin.instagram.schedule.repack') }}" method="POST">
                        @csrf
                        <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">Reacomodar en los horarios actuales</button>
                    </form>
                    <span class="text-xs text-base-content/60">Los de hora fijada no se mueven.</span>
                </div>

                <div class="flex flex-col gap-4" data-instagram-queue>
                    @foreach ($queue as $day => $rows)
                        <div class="flex flex-col gap-2">
                            <p class="text-sm font-semibold capitalize">{{ $rows->first()->scheduled_for?->translatedFormat('l j \d\e F') }}</p>
                            <ul class="flex flex-col divide-y divide-base-300 rounded-lg border border-base-300">
                                @foreach ($rows as $row)
                                    <li class="flex flex-col gap-2 p-3 sm:flex-row sm:items-start sm:justify-between" data-instagram-queue-row="{{ $row->id }}">
                                        <div class="flex min-w-0 gap-3">
                                            <div class="w-14 shrink-0 text-sm font-semibold">
                                                {{ $row->scheduled_for?->format('H:i') }}
                                                @if ($row->schedule_pinned)
                                                    <span class="block text-xs font-normal text-base-content/60">fijada</span>
                                                @endif
                                            </div>
                                            @if ($queueDetails[$row->id]['thumbnail'] ?? null)
                                                <img src="{{ $queueDetails[$row->id]['thumbnail'] }}" alt="" class="h-12 w-12 shrink-0 rounded object-cover">
                                            @endif
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.instagram.index', ['referencia' => $row->pet->reference(), 'programada' => $row->id]) }}" class="dui-link font-semibold">{{ $row->pet->reference() }}</a>
                                                @if ($row->forced)
                                                    <span class="dui-badge dui-badge-ghost dui-badge-sm">forzado</span>
                                                @endif
                                                @if ($row->schedule_origin)
                                                    <span class="dui-badge dui-badge-info dui-badge-sm" data-instagram-queue-origin="{{ $row->schedule_origin->value }}">{{ $row->schedule_origin->label() }}</span>
                                                @endif
                                                <p class="line-clamp-2 text-xs text-base-content/70">{{ $row->caption }}</p>
                                                @foreach ($queueDetails[$row->id]['notes'] ?? [] as $note)
                                                    <span class="dui-badge dui-badge-warning dui-badge-sm mt-1">{{ $note }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="flex shrink-0 flex-wrap items-center gap-1">
                                            @unless ($row->schedule_pinned)
                                                <form action="{{ route('admin.instagram.schedule.move', $row) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="direction" value="up">
                                                    <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs" aria-label="Antes">↑</button>
                                                </form>
                                                <form action="{{ route('admin.instagram.schedule.move', $row) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="direction" value="down">
                                                    <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs" aria-label="Después">↓</button>
                                                </form>
                                            @else
                                                <form action="{{ route('admin.instagram.schedule.unpin', $row) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">Soltar hora</button>
                                                </form>
                                            @endunless
                                            <details class="relative">
                                                <summary class="dui-btn dui-btn-ghost dui-btn-xs">Fijar hora</summary>
                                                <form action="{{ route('admin.instagram.schedule.pin', $row) }}" method="POST" class="absolute right-0 z-10 mt-1 flex items-end gap-2 rounded-lg border border-base-300 bg-base-100 p-2 shadow">
                                                    @csrf
                                                    <input type="datetime-local" name="scheduled_at" required class="dui-input dui-input-bordered dui-input-sm" value="{{ $row->scheduled_for?->format('Y-m-d\TH:i') }}" aria-label="Día y hora">
                                                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-xs">Fijar</button>
                                                </form>
                                            </details>
                                            <a href="{{ route('admin.instagram.index', ['referencia' => $row->pet->reference(), 'programada' => $row->id]) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Editar</a>
                                            <form action="{{ route('admin.instagram.schedule.now', $row) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="dui-btn dui-btn-outline dui-btn-xs">Publicar ahora</button>
                                            </form>
                                            <form action="{{ route('admin.instagram.schedule.destroy', $row) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs text-error">Sacar</button>
                                            </form>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($nextSlot)
                <p class="text-xs text-base-content/60">Próximo horario libre: {{ $nextSlot->translatedFormat('l j/m H:i') }}.</p>
            @endif
        </div>
    </x-dashboard.panel>
</div>
