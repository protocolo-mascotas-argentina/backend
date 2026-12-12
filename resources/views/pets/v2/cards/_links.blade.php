@if($links->isNotEmpty() || $pendingLinks->isNotEmpty() || $canManageLinks || $canRepairLinks)
    <section id="enlaces" data-nav="Enlaces" class="post-card dui-card border border-base-300 bg-base-100 p-4">
        <x-pet.v2.heading
            title="Enlaces externos"
            subtitle="Otras publicaciones del caso (Facebook, Instagram, etc). Salís de Misión Mascota." />

        @if(session('links_status'))
            <div class="mt-3 rounded-lg border border-success/40 bg-success/10 p-3 text-sm text-base-content">
                {{ session('links_status') }}
            </div>
        @endif

        @if(session('links_error') || $errors->any())
            <div class="mt-3 rounded-lg border border-error/40 bg-error/10 p-3 text-sm text-base-content">
                {{ session('links_error') ?? $errors->first() }}
            </div>
        @endif

        <div id="links-list" class="mt-4 flex flex-col gap-3 empty:mt-0">
            @foreach($links as $link)
                <div class="flex items-stretch gap-2" data-link-row="{{ $link->id }}">
                    <a href="{{ route('links.out', $link) }}"
                       rel="nofollow"
                       class="flex flex-1 items-center gap-3 rounded-lg border border-base-300 p-3 transition hover:border-primary hover:bg-base-200">
                        <x-link.icon :platform="$link->platform" class="h-6 w-6 shrink-0 text-base-content/70" />

                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium text-base-content">{{ $link->displayName() }}</span>
                            <span class="mt-1 flex flex-wrap items-center gap-2">
                                <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $link->platformLabel() }}</span>
                                <span class="truncate text-xs text-base-content/60">{{ $link->destinationHost() }}</span>
                            </span>
                        </span>

                        <svg class="h-5 w-5 shrink-0 text-base-content/40" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                        </svg>
                    </a>

                    @if($canManageLinks)
                        <button type="button"
                            class="dui-btn dui-btn-ghost dui-btn-sm h-full text-base-content/50 hover:text-error"
                            data-delete-link="{{ route('pets.links.destroy', [$pet, $link]) }}"
                            data-link-name="{{ $link->destinationHost() }}"
                            aria-label="Quitar enlace">✕</button>
                    @endif
                </div>
            @endforeach

            @if($pendingLinks->isNotEmpty())
                <p class="text-xs font-semibold uppercase tracking-wide text-base-content/50">Pendientes de verificación</p>

                @foreach($pendingLinks as $link)
                    <div class="flex items-stretch gap-2" data-link-row="{{ $link->id }}">
                        <div class="flex flex-1 items-start gap-3 rounded-lg border border-warning/40 bg-warning/10 p-3 text-sm">
                            <x-link.icon :platform="$link->platform" class="mt-0.5 h-6 w-6 shrink-0 text-base-content/60" />

                            <span class="min-w-0 flex-1">
                                <span class="block font-medium text-base-content">{{ $link->displayName() }}</span>
                                <span class="mt-1 block break-all text-xs text-base-content/70">{{ $link->url }}</span>
                                <span class="mt-2 flex flex-wrap items-center gap-2">
                                    <span class="dui-badge dui-badge-sm {{ $link->status->badgeClass() }}">{{ $link->status->label() }}</span>
                                    <span class="text-xs text-base-content/60">Solo vos y el equipo ven este enlace.</span>
                                </span>
                            </span>
                        </div>

                        @if($canManageLinks)
                            <button type="button"
                                class="dui-btn dui-btn-ghost dui-btn-sm h-full text-base-content/50 hover:text-error"
                                data-delete-link="{{ route('pets.links.destroy', [$pet, $link]) }}"
                                data-link-name="{{ $link->destinationHost() }}"
                                aria-label="Quitar enlace">✕</button>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>

        @if($canManageLinks)
            <form id="link-form" method="POST" action="{{ route('pets.links.store', $pet) }}"
                class="mt-4 flex flex-col gap-2 border-t border-base-300 pt-4">
                @csrf

                <label for="link-url" class="text-sm font-medium text-base-content">Agregar un enlace</label>

                <input id="link-url" type="url" name="url" required placeholder="https://www.facebook.com/..."
                    value="{{ old('url') }}"
                    class="dui-input dui-input-bordered dui-input-sm w-full">

                <input id="link-name" type="text" name="name" maxlength="80" placeholder="Nombre (opcional): ej. Publicación del grupo"
                    value="{{ old('name') }}"
                    class="dui-input dui-input-bordered dui-input-sm w-full">

                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Agregar enlace</button>

                <p class="text-xs text-base-content/50">
                    Hasta {{ $maxLinks }} enlaces por aviso. Los de Facebook, Instagram y otras redes conocidas se publican al instante;
                    el resto queda oculto hasta que el equipo lo revise. No aceptamos acortadores.
                </p>
            </form>
        @endif

        @if($canRepairLinks)
            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-base-300 pt-4">
                <button type="button" id="links-repair"
                    data-repair-url="{{ route('pets.links.repair', $pet) }}"
                    class="dui-btn dui-btn-outline dui-btn-xs">
                    Reparar enlaces
                </button>
                <span class="text-xs text-base-content/50">
                    Normaliza urls, completa plataformas, re-evalúa estados y fusiona duplicados.
                </span>
            </div>
        @endif
    </section>

    @if($canManageLinks || $canRepairLinks)
        @push('scripts')
        <script @cspNonce>
            (function () {
                const section = document.getElementById('enlaces');
                if (!section) {
                    return;
                }

                const token = '{{ csrf_token() }}';

                const send = (url, method, body) => fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': token,
                    },
                    body: body ? JSON.stringify(body) : undefined,
                }).then(async (response) => {
                    // A redirect to the login page means the session expired.
                    if (response.redirected || response.status === 401 || response.status === 419) {
                        throw { kind: 'auth' };
                    }

                    const payload = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        const validation = payload.errors ? Object.values(payload.errors)[0][0] : null;
                        throw {
                            kind: response.status === 403 ? 'forbidden' : 'error',
                            message: validation || payload.message,
                        };
                    }

                    return payload;
                });

                const fail = (error) => {
                    if (error && error.kind === 'auth') {
                        Swal.fire('Sesión expirada', 'Volvé a iniciar sesión para administrar los enlaces.', 'warning')
                            .then(() => window.location.reload());
                        return;
                    }

                    if (error && error.kind === 'forbidden') {
                        Swal.fire('Sin permiso', 'No podés administrar los enlaces de este aviso.', 'error');
                        return;
                    }

                    Swal.fire('Error', (error && error.message) || 'Hubo un error al procesar la solicitud.', 'error');
                };

                const form = document.getElementById('link-form');

                if (form) {
                    form.addEventListener('submit', function (event) {
                        event.preventDefault();

                        const url = document.getElementById('link-url').value.trim();
                        const name = document.getElementById('link-name').value.trim();

                        if (url === '') {
                            return;
                        }

                        const button = form.querySelector('button[type="submit"]');
                        button.disabled = true;

                        send(form.action, 'POST', { url: url, name: name })
                            .then((payload) => {
                                Swal.fire(
                                    payload.published ? 'Enlace publicado' : 'Enlace agregado',
                                    payload.message,
                                    payload.published ? 'success' : 'info'
                                ).then(() => window.location.reload());
                            })
                            .catch(fail)
                            .finally(() => {
                                button.disabled = false;
                            });
                    });
                }

                const repair = document.getElementById('links-repair');

                if (repair) {
                    repair.addEventListener('click', function () {
                        Swal.fire({
                            title: '¿Reparar los enlaces del aviso?',
                            html: 'Se normalizan las urls, se completan las plataformas, se re-evalúan los estados y se fusionan los duplicados.'
                                + '<br><br>Los enlaces ya revisados por el equipo conservan su estado.',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonText: 'Reparar',
                            cancelButtonText: 'Cancelar',
                        }).then((result) => {
                            if (!result.isConfirmed) {
                                return;
                            }

                            repair.disabled = true;

                            send(repair.dataset.repairUrl, 'POST', {})
                                .then((payload) => {
                                    const detail = (payload.changes || []).map((change) =>
                                        '<li class="text-left"><code>' + change.url + '</code> — ' + change.actions.join(', ') + '</li>'
                                    ).join('');

                                    Swal.fire({
                                        title: 'Enlaces reparados',
                                        html: payload.message + (detail ? '<ul class="mt-3 text-sm">' + detail + '</ul>' : ''),
                                        icon: 'success',
                                    }).then(() => {
                                        if ((payload.changes || []).length > 0) {
                                            window.location.reload();
                                        }
                                    });
                                })
                                .catch(fail)
                                .finally(() => {
                                    repair.disabled = false;
                                });
                        });
                    });
                }

                section.addEventListener('click', function (event) {
                    const button = event.target.closest('[data-delete-link]');

                    if (!button) {
                        return;
                    }

                    event.preventDefault();

                    Swal.fire({
                        title: '¿Quitar este enlace?',
                        text: 'Se quitará el enlace a ' + button.dataset.linkName + ' de la ficha.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, quitar',
                        cancelButtonText: 'Cancelar',
                        confirmButtonColor: '#dc2626',
                    }).then((result) => {
                        if (!result.isConfirmed) {
                            return;
                        }

                        button.disabled = true;

                        send(button.dataset.deleteLink, 'DELETE')
                            .then((payload) => {
                                button.closest('[data-link-row]').remove();
                                Swal.fire('Eliminado', payload.message, 'success');
                            })
                            .catch((error) => {
                                button.disabled = false;
                                fail(error);
                            });
                    });
                });
            })();
        </script>
        @endpush
    @endif
@endif
