<div x-data="pushOptIn(@js($persistent()))" x-show="visible" x-cloak
     {{ $attributes->merge(['class' => 'rounded-lg border border-orange-200 bg-orange-50 p-4 dark:border-orange-900/50 dark:bg-orange-950/30']) }}
     data-push-opt-in="{{ $context }}">
    <div class="flex items-start gap-3">
        <span class="text-2xl leading-none" aria-hidden="true">🔔</span>
        <div class="flex min-w-0 flex-1 flex-col gap-3">
            <div>
                <p class="font-medium text-gray-900 dark:text-gray-100">¿Te avisamos al instante cuando haya una posible similitud para revisar?</p>
                <p class="text-sm text-gray-600 dark:text-gray-400">Te llega al celular o a la compu aunque no tengas Misión Mascota abierto. Elegís qué avisos recibir en tus preferencias.</p>
            </div>

            <template x-if="state === 'default'">
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" x-on:click="enable()" x-bind:disabled="working"
                            class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-orange-700 disabled:opacity-60">
                        <span x-show="!working">Sí, avisame</span>
                        <span x-show="working">Activando…</span>
                    </button>
                    <button type="button" x-show="!persistent" x-on:click="later()"
                            class="text-sm text-gray-600 underline-offset-2 hover:underline dark:text-gray-400">
                        Ahora no
                    </button>
                </div>
            </template>

            <template x-if="state === 'subscribed'">
                <div class="flex flex-wrap items-center gap-3">
                    <p class="text-sm font-medium text-green-700 dark:text-green-400">✓ Avisos activados en este dispositivo.</p>
                    <button type="button" x-show="persistent" x-on:click="disable()" x-bind:disabled="working"
                            class="text-sm text-gray-600 underline-offset-2 hover:underline disabled:opacity-60 dark:text-gray-400">
                        Desactivar en este dispositivo
                    </button>
                </div>
            </template>

            <template x-if="state === 'denied'">
                <p class="text-sm text-gray-700 dark:text-gray-300">Este navegador tiene los avisos bloqueados para Misión Mascota. Para activarlos, habilitá las notificaciones desde la configuración del sitio (el candado junto a la dirección) y volvé a esta página.</p>
            </template>

            <template x-if="state === 'ios-install'">
                <div class="flex flex-col gap-2">
                    <p class="text-sm text-gray-700 dark:text-gray-300">En iPhone los avisos funcionan desde la app instalada: tocá <strong>Compartir</strong> → <strong>Agregar a inicio</strong>, abrí Misión Mascota desde el ícono y activalos desde ahí.</p>
                    <button type="button" x-show="!persistent" x-on:click="later()"
                            class="self-start text-sm text-gray-600 underline-offset-2 hover:underline dark:text-gray-400">
                        Ahora no
                    </button>
                </div>
            </template>

            <template x-if="state === 'unsupported'">
                <p class="text-sm text-gray-700 dark:text-gray-300">Este navegador no permite avisos al celular. La campanita y los emails siguen funcionando.</p>
            </template>

            <template x-if="state === 'snoozed'">
                <p class="text-sm text-gray-700 dark:text-gray-300">Listo, no te volvemos a preguntar por un tiempo. Podés activarlos cuando quieras desde tus preferencias.</p>
            </template>

            <p x-show="failed" class="text-sm text-red-600 dark:text-red-400">No pudimos activar los avisos. Probá de nuevo en un rato.</p>
        </div>
    </div>
</div>
