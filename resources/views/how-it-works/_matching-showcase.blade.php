{{--
    "Así buscamos": a frozen replay of how one real lost case was narrowed down (see ShowcaseBuilder).
    With $ownerReport the same board replays the owner's own case (SearchReport), without the public pitch.
--}}
<section id="asi-buscamos" class="bg-white py-16 dark:bg-gray-900 sm:py-24" x-data="matchingShowcase(@js($matchingShowcases))">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        @unless($ownerReport ?? false)
        <div class="mx-auto max-w-3xl text-center">
            <div class="mb-4 inline-flex items-center gap-2 rounded-full bg-indigo-100 px-3 py-1 text-sm font-semibold text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300">
                Así buscamos · un caso real
            </div>
            <h2 class="mb-4 text-3xl font-bold text-gray-900 dark:text-white sm:text-4xl">
                De miles de publicaciones a unas pocas fotos parecidas
            </h2>
            <p class="text-lg text-gray-600 dark:text-gray-300">
                Cada caso se cruza con todas las mascotas encontradas y vistas. Mirá cómo el motor fue descartando, filtro por filtro, hasta quedarse con las que más se parecen.
            </p>
        </div>
        @endunless

        <div class="mt-10 flex items-center justify-center gap-3">
            <img :src="current.lost.photo" alt="" class="h-12 w-12 rounded-full object-cover ring-4 ring-orange-400">
            <div class="text-left text-sm text-gray-700 dark:text-gray-300">
                <template x-if="current.lost.url">
                    <a :href="current.lost.url" class="font-bold text-gray-900 hover:underline dark:text-white" x-text="'Buscando a ' + current.lost.name"></a>
                </template>
                <template x-if="! current.lost.url">
                    <span class="font-bold text-gray-900 dark:text-white" x-text="'Buscando a ' + current.lost.name"></span>
                </template>
                <div x-text="(current.lost.female ? 'Perdida' : 'Perdido') + ' el ' + current.lost.lost_on"></div>
            </div>
        </div>

        {{-- Animated board --}}
        <div x-show="! reduced" class="mt-6">
            <div class="-mx-4 mb-3 flex gap-2 overflow-x-auto px-4 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:justify-center sm:overflow-visible sm:px-0 [&::-webkit-scrollbar]:hidden" aria-hidden="true">
                <template x-for="stage in current.stages" :key="stage.key">
                    <span class="shrink-0 whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold transition-colors duration-500"
                          :class="stageKey === stage.key ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'"
                          x-text="stage.label"></span>
                </template>
                <span class="shrink-0 whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold transition-colors duration-500"
                      :class="stageKey === 'final' ? 'bg-emerald-600 text-white' : (stageKey === 'searching' ? 'animate-pulse bg-orange-500 text-white' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400')"
                      x-text="current.finalists.length === 0 && current.searching ? 'Buscando' : 'Parecidas'"></span>
            </div>

            <div class="relative">
            <div x-ref="board"
                 @click="if ($event.target === $refs.board) unpin()"
                 @keydown.escape.window="unpin()"
                 class="relative aspect-[3/4] w-full overflow-hidden rounded-3xl border border-gray-200 bg-gray-50 bg-[radial-gradient(circle,_rgba(0,0,0,0.07)_1px,_transparent_1px)] bg-[length:22px_22px] shadow-inner dark:border-gray-700 dark:bg-gray-950 dark:bg-[radial-gradient(circle,_rgba(255,255,255,0.07)_1px,_transparent_1px)] sm:aspect-[16/10]">

                <div class="pointer-events-none absolute left-4 top-4 z-20 rounded-xl bg-white/90 px-3 py-2 shadow dark:bg-gray-900/90">
                    <div class="text-2xl font-extrabold tabular-nums text-gray-900 dark:text-white sm:text-3xl" x-text="format(counter)">0</div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">casos en juego</div>
                    <div x-show="hasArrivals" class="mt-1.5 flex flex-col gap-0.5 border-t border-gray-200 pt-1.5 text-xs tabular-nums text-gray-600 dark:border-gray-700 dark:text-gray-300">
                        <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-slate-400"></span><span x-text="format(counter - counterAfter) + ' ya publicadas'"></span></span>
                        <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-orange-500"></span><span x-text="format(counterAfter) + ' llegaron después'"></span></span>
                    </div>
                </div>

                <div class="pointer-events-none absolute right-4 top-4 z-20 flex flex-col items-end gap-1.5">
                    <div x-show="dayLabel" x-transition.opacity
                         class="rounded-xl bg-orange-500 px-3 py-2 text-sm font-bold tabular-nums text-white shadow"
                         x-text="dayLabel"></div>
                    <div x-show="paused && playing" x-transition.opacity
                         class="flex items-center gap-1.5 rounded-full bg-gray-900/80 px-2.5 py-1 text-xs font-semibold text-white shadow dark:bg-white/90 dark:text-gray-900">
                        <svg class="h-3 w-3" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><rect x="2" y="1.5" width="3" height="9" rx="1"/><rect x="7" y="1.5" width="3" height="9" rx="1"/></svg>
                        En pausa
                    </div>
                </div>

                {{-- The timeline holds on the loss, the publication and each look-alike's arrival --}}
                <div x-show="eventLabel" x-transition.opacity.duration.300ms
                     class="pointer-events-none absolute bottom-3 left-1/2 z-20 -translate-x-1/2 whitespace-nowrap rounded-full sm:bottom-auto sm:top-4 px-4 py-1.5 text-sm font-bold text-white shadow-lg"
                     :class="{ 'bg-red-600': eventTone === 'loss', 'bg-orange-600': eventTone === 'published', 'bg-emerald-600': eventTone === 'finalist' }"
                     x-text="eventLabel"></div>

                {{-- Search area and the lost pet at its centre --}}
                <div class="pointer-events-none absolute left-1/2 top-1/2 z-0 rounded-2xl border-2 border-dashed border-orange-400/70 bg-orange-100/30 transition-all duration-700 dark:bg-orange-900/10"
                     :class="showArea && stageKey !== 'final' && ! searching ? 'opacity-100 scale-100' : 'opacity-0 scale-75'"
                     :style="`width:${radiusPx * 2}px;height:${radiusPx * 2}px;margin-left:${-radiusPx}px;margin-top:${-radiusPx}px`">
                    <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-orange-500 px-2 py-0.5 text-xs font-bold text-white" x-text="'~' + format(current.radius_km) + ' km'"></span>
                </div>

                {{-- Ongoing search: a radar sweep while the case is still open and nothing looks alike yet --}}
                <div x-show="searching" x-transition.opacity.duration.700ms
                     class="pointer-events-none absolute left-1/2 top-1/2 z-0 overflow-hidden rounded-full"
                     :style="`width:${radiusPx * 2}px;height:${radiusPx * 2}px;margin-left:${-radiusPx}px;margin-top:${-radiusPx}px`">
                    <div class="absolute inset-0 animate-[spin_4s_linear_infinite] rounded-full bg-[conic-gradient(from_0deg,_rgba(249,115,22,0.35),_rgba(249,115,22,0)_28%)]"></div>
                    <div class="absolute inset-[30%] animate-ping rounded-full border-2 border-orange-400/50"></div>
                </div>

                <div class="pointer-events-none absolute left-1/2 top-1/2 z-10 -translate-x-1/2 -translate-y-1/2 transition-all duration-700"
                     :class="showArea || stageKey === 'final' || searching ? 'opacity-100 scale-100' : 'opacity-0 scale-50'">
                    <img :src="current.lost.photo" alt="" class="h-16 w-16 rounded-full object-cover shadow-xl ring-4 ring-orange-500 sm:h-20 sm:w-20">
                </div>

                <template x-for="tile in tiles" :key="run + '-' + tile.id">
                    <div class="absolute left-1/2 top-1/2 cursor-pointer rounded-lg shadow-sm transition-[transform,opacity] duration-700 ease-out sm:shadow-md"
                         :class="{
                             'pointer-events-none opacity-0': tile.state === 'hidden' || tile.state === 'out',
                             'opacity-100': tile.state === 'shown' || tile.state === 'final' || tile.state === 'rejecting',
                             'grayscale ring-2 ring-red-400': tile.state === 'rejecting',
                             'grayscale': tile.state === 'out',
                             'z-10 ring-4 ring-emerald-400 shadow-2xl': tile.state === 'final' || tile.spot,
                             'animate-pulse': tile.spot,
                             'z-10 ring-4 ring-amber-400 shadow-xl': tile.glow && tile.state === 'shown',
                             'z-20 ring-4 ring-indigo-500': detail?.id === tile.id,
                         }"
                         :style="tileStyle(tile)"
                         @mouseenter="hover(tile)"
                         @mouseleave="unhover(tile)"
                         @click.stop="pin(tile)">
                        <div class="relative h-full w-full overflow-hidden rounded-lg bg-gray-200 dark:bg-gray-800">
                            <img x-show="tile.p" :src="armed && tile.load && tile.p ? tile.p : ''" alt="" class="h-full w-full object-cover" decoding="async" draggable="false">
                            <span x-show="tile.k === 'seen'" class="absolute right-0.5 top-0.5 h-2 w-2 rounded-full bg-sky-400 ring-1 ring-white"></span>
                            <span x-show="tile.a || tile.probe" class="absolute left-0.5 top-0.5 h-2.5 w-2.5 rounded-full bg-orange-500 ring-2 ring-white"></span>
                            <span x-show="tile.meter" class="absolute inset-x-0 bottom-0 h-1.5 overflow-hidden rounded-b-lg bg-black/45" aria-hidden="true">
                                <span class="block h-full transition-[width] duration-1000 ease-out"
                                      :class="tile.meter === 'pass' ? 'bg-emerald-400' : 'bg-red-500'"
                                      :style="`width:${tile.meterFill}%`"></span>
                            </span>
                        </div>
                        {{-- Community votes on this post's comparison, as the timeline reaches them --}}
                        <template x-for="fx in tile.fx" :key="fx.id">
                            <span class="pointer-events-none absolute left-1/2 text-base leading-none drop-shadow"
                                  :class="fx.up ? 'top-0 text-emerald-500 animate-[showcase-vote-up_1.6s_ease-out_forwards]' : 'bottom-0 text-red-500 animate-[showcase-vote-down_1.6s_ease-out_forwards]'"
                                  :style="`margin-left:${fx.dx}px`"
                                  aria-hidden="true"
                                  x-text="fx.up ? '▲' : '▼'"></span>
                        </template>
                    </div>
                </template>

                {{-- A post's card: hovering pauses the replay, clicking pins the card --}}
                <template x-if="detail">
                    <div class="fixed inset-x-0 bottom-0 z-50 max-h-[70vh] overflow-y-auto rounded-t-2xl border border-gray-200 bg-white p-4 pb-[max(1rem,env(safe-area-inset-bottom))] text-left text-sm text-gray-700 shadow-2xl dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 sm:absolute sm:inset-x-auto sm:bottom-auto sm:z-30 sm:max-h-none sm:rounded-2xl sm:p-3 sm:text-xs"
                         :style="cardStyle" @click.stop>
                        <div class="flex items-start gap-2.5">
                            <img :src="detail.p" alt="" class="h-14 w-14 flex-none rounded-lg object-cover">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap gap-1">
                                    <span class="rounded-full px-2 py-0.5 font-semibold"
                                          :class="detail.k === 'seen' ? 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-200' : 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200'"
                                          x-text="detail.k === 'seen' ? 'Avistado' : 'Encontrado'"></span>
                                    <span x-show="hasArrivals" class="rounded-full px-2 py-0.5 font-semibold"
                                          :class="detail.a ? 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-200' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200'"
                                          x-text="detail.a ? 'Llegó después' : 'Ya estaba'"></span>
                                </div>
                                <div class="mt-1 font-semibold text-gray-900 dark:text-white" x-text="outcome(detail)"></div>
                            </div>
                            <button type="button" x-show="pinned" @click="unpin()" class="-mr-1 -mt-1 rounded p-1 text-gray-400 hover:text-gray-700 dark:hover:text-gray-200" aria-label="Cerrar">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
                            </button>
                        </div>

                        <dl class="mt-2.5 grid grid-cols-2 gap-x-2 gap-y-1">
                            <dt class="text-gray-400">Publicada</dt><dd class="text-right font-semibold" x-text="dayDate(detail.d)"></dd>
                            <dt class="text-gray-400">Distancia</dt><dd class="text-right font-semibold" x-text="distanceLabel(detail)"></dd>
                        </dl>

                        <div class="mt-2.5 flex flex-col gap-1.5">
                            <template x-if="(detail.s ?? detail.v) !== null && (detail.s ?? detail.v) !== undefined">
                                <div>
                                    <div class="mb-0.5 text-gray-400">Parecido en foto</div>
                                    <div class="h-1.5 rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-1.5 rounded-full bg-emerald-500" :style="`width:${Math.max(4, detail.s ?? detail.v)}%`"></div></div>
                                </div>
                            </template>
                            <template x-if="detail.t !== null && detail.t !== undefined">
                                <div>
                                    <div class="mb-0.5 text-gray-400">Rasgos</div>
                                    <div class="h-1.5 rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-1.5 rounded-full bg-indigo-500" :style="`width:${Math.max(4, detail.t)}%`"></div></div>
                                </div>
                            </template>
                        </div>

                        <div x-show="detail.u.length > 0" class="mt-2.5 flex items-center gap-3 border-t border-gray-100 pt-2 font-semibold tabular-nums dark:border-gray-800">
                            <span class="text-gray-400">Votos de la comunidad</span>
                            <span class="text-emerald-600 dark:text-emerald-400" x-text="'▲ ' + detail.up"></span>
                            <span class="text-red-600 dark:text-red-400" x-text="'▼ ' + detail.down"></span>
                        </div>

                        <template x-if="detailUrl(detail)">
                            <a :href="detailUrl(detail)" class="mt-2.5 block text-center font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Ver la comparación</a>
                        </template>
                        <p x-show="! pinned" class="mt-2 text-center text-[10px] text-gray-400">Hacé clic para fijar la ficha</p>
                    </div>
                </template>
            </div>

                {{-- Timeline: a playhead sweeps the window while each day's posts land on the board.
                     Over the board's foot on wider screens, under it on phones. --}}
                <div x-show="timelineOn" x-transition.opacity.duration.500ms aria-hidden="true"
                     class="pointer-events-none z-20 mt-3 rounded-xl bg-white/90 px-3 pb-2 pt-5 shadow dark:bg-gray-900/90 sm:absolute sm:inset-x-4 sm:bottom-4 sm:mt-0">
                    <div class="relative h-10">
                        <div class="absolute inset-0 flex items-end gap-px">
                            <template x-for="(count, i) in current.per_day" :key="i">
                                <div class="flex flex-1 flex-col overflow-hidden rounded-t-sm transition-colors duration-150"
                                     :class="i + current.window.start_day <= dayCursor ? 'bg-slate-400 dark:bg-slate-500' : 'bg-gray-200 dark:bg-gray-700'"
                                     :style="`height:${dayBarHeight(count)}`">
                                    <div class="transition-colors duration-150"
                                         :class="i + current.window.start_day <= dayCursor ? 'bg-orange-500' : 'bg-orange-200 dark:bg-orange-900/50'"
                                         :style="`height:${dayAfterShare(i)}`"></div>
                                </div>
                            </template>
                        </div>

                        <template x-for="tick in timelineTicks" :key="tick.day">
                            <div class="absolute bottom-0 top-0 border-l border-dashed border-gray-300 dark:border-gray-600" :style="`left:${timelinePct(tick.day)}`">
                                <span class="absolute -top-4 left-0 -translate-x-1/2 whitespace-nowrap text-[10px] font-semibold text-gray-400" x-text="tick.label"></span>
                            </div>
                        </template>

                        <template x-if="publishedDay !== null && publishedDay <= current.window.end_day + 1">
                            <div>
                                <div class="absolute bottom-0 right-0 top-0 rounded-sm bg-orange-100/60 dark:bg-orange-900/20" :style="`left:${timelinePct(publishedDay)}`"></div>
                                <div class="absolute bottom-0 top-0 w-0.5 bg-orange-600" :style="`left:${timelinePct(publishedDay)}`">
                                    <span x-show="! publishedNearLoss" class="absolute -top-4 left-0 -translate-x-1/2 whitespace-nowrap text-[10px] font-bold text-orange-600 dark:text-orange-400">Se publicó</span>
                                </div>
                            </div>
                        </template>

                        <div class="absolute bottom-0 top-0 w-0.5 bg-red-500" :style="`left:${timelinePct(0)}`">
                            <span class="absolute -top-4 left-0 -translate-x-1/2 whitespace-nowrap text-[10px] font-bold text-red-600 dark:text-red-400" x-text="publishedNearLoss ? 'Se perdió y se publicó' : 'Se perdió'"></span>
                        </div>

                        <div class="absolute -bottom-1 -top-1 w-0.5 -translate-x-1/2 bg-indigo-600 shadow-[0_0_8px_2px_rgba(79,70,229,0.55)] dark:bg-indigo-400" :style="`left:${timelinePct(clock)}`">
                            <span class="absolute -top-1 left-1/2 h-2.5 w-2.5 -translate-x-1/2 animate-ping rounded-full bg-indigo-500/70"></span>
                            <span class="absolute -top-1 left-1/2 h-2.5 w-2.5 -translate-x-1/2 rounded-full bg-indigo-600 ring-2 ring-white dark:bg-indigo-400 dark:ring-gray-900"></span>
                        </div>
                    </div>
                    <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                        <div class="h-1 rounded-full bg-gradient-to-r from-orange-400 to-indigo-600" :style="`width:${timelinePct(clock)}`"></div>
                    </div>
                    <div x-show="hasArrivals" class="mt-1 flex flex-wrap justify-center gap-x-4 gap-y-0.5 text-[10px] font-semibold text-gray-500 dark:text-gray-400">
                        <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-sm bg-slate-400"></span>ya estaban al publicarse: se cruzaron de una vez</span>
                        <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-sm bg-orange-500"></span>llegaron después: se cruzan apenas aparecen</span>
                    </div>
                </div>
            </div>

            <p x-show="playing && ! paused" class="mt-2 text-center text-xs text-gray-400 dark:text-gray-500">Tocá o pasá el mouse sobre una foto para pausar y ver su ficha</p>

            <div x-show="hasArrivals" class="mt-3 flex flex-wrap justify-center gap-x-5 gap-y-1 text-xs text-gray-500 dark:text-gray-400" aria-hidden="true">
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-orange-500 ring-2 ring-white dark:ring-gray-900"></span>llegó después de publicarse el caso</span>
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full border border-gray-300 dark:border-gray-600"></span>sin marca: ya estaba publicada</span>
                <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-sky-400 ring-1 ring-white dark:ring-gray-900"></span>avistamiento</span>
            </div>

            <p class="mx-auto mt-4 min-h-[3.5rem] max-w-2xl text-center text-base font-medium text-gray-800 dark:text-gray-200" aria-live="polite" x-text="caption"></p>

            <div class="mt-2 flex justify-center gap-3">
                <button type="button" x-show="done" @click="replay()" class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-800 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">Ver de nuevo</button>
                <button type="button" x-show="done && showcases.length > 1" @click="next()" class="rounded-lg bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-900/30 dark:text-indigo-300">Ver otro caso</button>
            </div>
        </div>

        {{-- Still version for people who prefer less motion --}}
        <div x-show="reduced" x-cloak class="mt-8 flex flex-col items-center gap-1 text-center">
            <button type="button" @click="playAnyway()" class="rounded-lg bg-indigo-600 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-700">Ver la animación</button>
            <p class="text-xs text-gray-500 dark:text-gray-400">Tu dispositivo pide menos movimiento, por eso la mostramos quieta.</p>
        </div>
        <div x-show="reduced" x-cloak class="mt-8 grid gap-8 md:grid-cols-2">
            <div>
                <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Publicaciones por día</h3>
                <div class="flex h-32 items-end gap-0.5 rounded-xl bg-gray-50 p-3 dark:bg-gray-800">
                    <template x-for="(count, day) in current.per_day" :key="day">
                        <div class="flex flex-1 flex-col overflow-hidden rounded-t bg-slate-400" :style="`height:${dayBarHeight(count)}`">
                            <div class="bg-orange-500" :style="`height:${dayAfterShare(day)}`"></div>
                        </div>
                    </template>
                </div>
                <div x-show="hasArrivals" class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                    <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-slate-400"></span>ya estaban al publicarse el caso</span>
                    <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-orange-500"></span>llegaron después</span>
                </div>
                <p x-show="current.arrival_captions" class="mt-3 text-sm text-gray-700 dark:text-gray-300" x-text="current.arrival_captions?.summary"></p>
            </div>
            <div>
                <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Filtro por filtro</h3>
                <ol class="flex flex-col gap-2">
                    <template x-for="stage in current.stages" :key="stage.key">
                        <li>
                            <div class="flex justify-between text-sm text-gray-700 dark:text-gray-300">
                                <span x-text="stage.label"></span>
                                <span class="font-bold tabular-nums" x-text="format(stage.survivors)"></span>
                            </div>
                            <div class="mt-1 h-2 rounded-full bg-gray-100 dark:bg-gray-800">
                                <div class="h-2 rounded-full bg-indigo-500" :style="`width:${stageWidth(stage)}`"></div>
                            </div>
                            <p x-show="hasArrivals" class="mt-0.5 text-xs tabular-nums text-gray-500 dark:text-gray-400" x-text="format(stage.survivors - stageAfter(stage)) + ' ya publicadas · ' + format(stageAfter(stage)) + ' llegaron después'"></p>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400" x-text="stage.caption"></p>
                        </li>
                    </template>
                </ol>
            </div>
        </div>

        {{-- The look-alikes --}}
        <div x-show="done || reduced" x-cloak x-transition.opacity.duration.700ms class="mt-10">
            <div x-show="current.finalists.length === 0" class="mx-auto mb-8 max-w-2xl rounded-2xl border border-orange-200 bg-orange-50 p-6 text-center dark:border-orange-900 dark:bg-orange-950/30">
                <template x-if="current.searching">
                    <div>
                        <p class="flex items-center justify-center gap-2 text-lg font-bold text-gray-900 dark:text-white">
                            <span class="relative flex h-3 w-3"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-orange-400 opacity-75"></span><span class="relative inline-flex h-3 w-3 rounded-full bg-orange-500"></span></span>
                            <span x-text="'La búsqueda de ' + current.lost.name + ' sigue activa'"></span>
                        </p>
                        <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">Todavía no apareció una foto parecida. Cada publicación nueva se cruza automáticamente con el caso, todos los días.</p>
                    </div>
                </template>
                <template x-if="! current.searching">
                    <p class="text-sm text-gray-700 dark:text-gray-300">En este caso ninguna foto llegó a parecerse lo suficiente.</p>
                </template>
            </div>

            <p x-show="current.arrival_captions && ! reduced" class="mx-auto mb-6 max-w-2xl text-center text-sm text-gray-600 dark:text-gray-300" x-text="current.arrival_captions?.summary"></p>

            <h3 x-show="current.finalists.length > 0" class="mb-4 text-center text-xl font-bold text-gray-900 dark:text-white" x-text="current.finalists.length === 1 ? 'La más parecida' : 'Las más parecidas'"></h3>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <template x-for="(finalist, i) in current.finalists" :key="i">
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="flex items-center gap-2">
                            <img :src="current.lost.photo" alt="" class="aspect-square w-1/2 rounded-xl object-cover">
                            <template x-if="finalist.photo">
                                <img :src="finalist.photo" alt="" class="aspect-square w-1/2 rounded-xl object-cover">
                            </template>
                            <template x-if="! finalist.photo">
                                <div class="flex aspect-square w-1/2 items-center justify-center rounded-xl bg-gray-100 text-xs text-gray-500 dark:bg-gray-700 dark:text-gray-400">Foto reservada</div>
                            </template>
                        </div>
                        <div class="mt-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                  :class="finalist.kind === 'seen' ? 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-200' : 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200'"
                                  x-text="finalist.kind === 'seen' ? 'Avistado' : 'Encontrado'"></span>
                            <template x-if="finalist.arrived_after !== undefined">
                                <span class="ml-1 rounded-full px-2 py-0.5 text-xs font-semibold"
                                      :class="finalist.arrived_after ? 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-200' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200'"
                                      x-text="finalist.arrived_after ? 'Llegó después de publicarse' : 'Ya estaba publicada'"></span>
                            </template>
                        </div>
                        <div class="mt-3 flex flex-col gap-2 text-xs text-gray-600 dark:text-gray-300">
                            <div>
                                <div class="mb-1 font-semibold">Parecido en foto</div>
                                <div class="h-2.5 rounded-full bg-gray-100 dark:bg-gray-700" role="img" aria-label="Parecido en foto">
                                    <div class="h-2.5 rounded-full bg-gradient-to-r from-emerald-300 to-emerald-600 transition-[width] duration-1000 ease-out" :style="`width:${done || reduced ? finalist.photo_score : 0}%`"></div>
                                </div>
                            </div>
                            <div>
                                <div class="mb-1 font-semibold">Rasgos (tamaño, pelaje, colores, edad)</div>
                                <div class="h-2.5 rounded-full bg-gray-100 dark:bg-gray-700" role="img" aria-label="Parecido en rasgos">
                                    <div class="h-2.5 rounded-full bg-gradient-to-r from-indigo-300 to-indigo-600 transition-[width] duration-1000 ease-out delay-200" :style="`width:${done || reduced ? finalist.trait_score : 0}%`"></div>
                                </div>
                            </div>
                        </div>
                        <dl class="mt-3 grid grid-cols-2 gap-1 text-center text-xs text-gray-600 dark:text-gray-300">
                            <div><dt class="text-gray-400">Distancia</dt><dd class="font-semibold" x-text="finalist.distance_km === null ? '—' : '~' + format(finalist.distance_km) + ' km'"></dd></div>
                            <div><dt class="text-gray-400">Apareció</dt><dd class="font-semibold" x-text="finalist.days_after === null ? '—' : (finalist.days_after === 0 ? 'el mismo día' : finalist.days_after + (finalist.days_after === 1 ? ' día después' : ' días después'))"></dd></div>
                        </dl>
                        <template x-if="finalist.url">
                            <a :href="finalist.url" class="mt-3 block text-center text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Ver la comparación</a>
                        </template>
                    </div>
                </template>
            </div>
            <p x-show="current.finalists.length > 0" class="mx-auto mt-4 max-w-2xl text-center text-xs text-gray-500 dark:text-gray-400">
                Un parecido no confirma nada: lo revisan la familia, la comunidad y nuestro equipo. Las barras muestran lo que midieron el motor y la comparación de fotos al momento de armar {{ ($ownerReport ?? false) ? 'este informe' : 'este ejemplo' }}.
            </p>

            @unless($ownerReport ?? false)
            <div class="mt-8 rounded-2xl bg-gradient-to-br from-orange-50 to-amber-50 p-6 text-center dark:from-gray-800 dark:to-gray-800">
                <p class="text-lg font-bold text-gray-900 dark:text-white">Para que el motor pueda buscar, tu caso tiene que estar publicado</p>
                <div class="mt-4 flex flex-col justify-center gap-3 sm:flex-row">
                    <a href="{{ route('lost-dogs.create', ['ref' => 'como-funciona']) }}" class="rounded-lg bg-red-600 px-5 py-3 text-sm font-bold text-white hover:bg-red-700">Perdí a mi mascota</a>
                    <a href="{{ route('found-dogs.create', ['ref' => 'como-funciona']) }}" class="rounded-lg bg-green-600 px-5 py-3 text-sm font-bold text-white hover:bg-green-700">Encontré una mascota</a>
                    <a href="{{ route('seen-dogs.create', ['ref' => 'como-funciona']) }}" class="rounded-lg bg-sky-600 px-5 py-3 text-sm font-bold text-white hover:bg-sky-700">Vi una mascota</a>
                </div>
                @if (config('biz.photo_similarity.enabled'))
                <a href="{{ route('photo-lookup.create', ['ref' => 'como-funciona']) }}" class="mt-4 inline-block text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">o buscá por foto (beta)</a>
                @endif
            </div>
            @endunless
        </div>
    </div>
</section>
