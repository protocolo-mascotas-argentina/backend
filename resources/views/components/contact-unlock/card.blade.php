<div {{ $attributes->merge(['class' => 'rounded-xl border border-success/40 bg-success/5 p-4']) }} data-contact-unlock="{{ $verdict->value }}"
     x-data="{
        loading: false,
        failed: false,
        contact: null,
        async reveal() {
            this.loading = true;
            this.failed = false;
            try {
                const response = await fetch(@js(route('api.pet.contact.details', $unlockPair->targetPost->petable)), {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token()),
                    },
                    body: JSON.stringify({}),
                });
                const data = await response.json();
                if (data.success) {
                    this.contact = data;
                } else {
                    this.failed = true;
                }
            } catch (error) {
                this.failed = true;
            } finally {
                this.loading = false;
            }
        },
     }">
    <div class="flex items-start gap-3">
        <span class="text-2xl leading-none" aria-hidden="true">🤝</span>
        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <h3 class="font-bold">Tenés una coincidencia con este aviso</h3>
            <p class="text-sm text-base-content/70">
                Se parece a tu aviso
                <a href="{{ route('pet.profile', $unlockPair->viewerPost->petable) }}" class="dui-link font-mono">{{ $unlockPair->viewerPost->petable->reference() }}</a>.
                <a href="{{ $pairUrl() }}" class="dui-link">Ver la comparación</a>
            </p>
            @if ($vouchedBySighter)
                <p class="text-sm font-semibold text-success">Quien la vio dice que es tu mascota y compartió su contacto con vos.</p>
            @endif
        </div>
    </div>

    @switch($verdict->value)
        @case('unlockable')
            <div class="mt-3" x-show="!contact">
                <button type="button" class="dui-btn dui-btn-success w-full" @click="reveal()" :disabled="loading">
                    <span x-show="loading" class="dui-loading dui-loading-spinner dui-loading-sm" x-cloak></span>
                    {{ $alreadyUnlocked ? 'Volver a ver sus datos de contacto' : 'Ver sus datos de contacto' }}
                </button>
                <p class="mt-2 text-center text-xs text-base-content/60">
                    @if ($unlockPair->isMutual())
                        Le avisamos a la otra familia que viste sus datos, y ella también puede ver los tuyos.
                    @else
                        Le avisamos a quien la vio que viste sus datos.
                    @endif
                </p>
                <p class="mt-2 text-center text-sm text-error" x-show="failed" x-cloak>No pudimos mostrar los datos. Escribile por mensajes.</p>
            </div>

            <dl class="mt-3 grid gap-2 text-sm" x-show="contact" x-cloak>
                <div class="rounded-lg bg-base-100 px-3 py-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-base-content/60">Nombre</dt>
                    <dd class="break-words font-bold" x-text="contact?.firstname || 'Sin nombre'"></dd>
                </div>
                <div class="rounded-lg bg-base-100 px-3 py-2" x-show="contact?.mobile">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-base-content/60">Teléfono</dt>
                    <dd class="flex flex-wrap items-center gap-2">
                        <a class="dui-link break-all font-bold" :href="'tel:' + contact?.mobile" x-text="contact?.mobile"></a>
                        <a class="dui-btn dui-btn-success dui-btn-xs" :href="contact?.whatsapp_url" target="_blank" rel="noopener noreferrer" x-show="contact?.whatsapp_url">WhatsApp</a>
                    </dd>
                </div>
                <div class="rounded-lg bg-base-100 px-3 py-2" x-show="contact?.email">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-base-content/60">Email</dt>
                    <dd><a class="dui-link break-all font-bold" :href="'mailto:' + contact?.email" x-text="contact?.email"></a></dd>
                </div>
                <div class="rounded-lg bg-base-100 px-3 py-2" x-show="contact?.instagram">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-base-content/60">Instagram</dt>
                    <dd><a class="dui-link break-all font-bold" :href="contact?.instagram_url" target="_blank" rel="noopener noreferrer" x-text="'@' + contact?.instagram"></a></dd>
                </div>
                <p class="text-xs text-base-content/60">Usalos solo para reunir a la mascota con su familia.</p>
            </dl>
            @break

        @case('awaiting_votes')
            <p class="mt-3 rounded-lg bg-base-200 px-3 py-2 text-sm text-base-content/70">
                Cuando alguien de la comunidad confirme el parecido, vas a poder ver sus datos de contacto desde acá.
                Mientras tanto, podés escribirle por mensajes.
            </p>
            @break

        @case('cap_reached')
            <p class="mt-3 rounded-lg bg-base-200 px-3 py-2 text-sm text-base-content/70">
                Llegaste al límite de datos de contacto que podés ver por ahora.
                <a href="{{ route('inbox.compose', $unlockPair->targetPost->petable) }}" class="dui-link">Escribile por mensajes</a>: le llega igual.
            </p>
            @break
    @endswitch
</div>
