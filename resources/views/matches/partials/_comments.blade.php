{{-- Un voto sólo dice sí o no. Acá va el motivo: la cicatriz, el collar, la
     cuadra donde lo vieron. El equipo lo lee antes de abrir el caso. --}}
<section class="dui-card border border-base-300 bg-base-100 shadow-sm" id="comentarios"
    x-data="comparisonComments({
        count: {{ $comments->count() }},
        endpoint: @js(route('pet.matches.comment', $petComparison)),
        csrf: @js(csrf_token()),
        currentUserId: {{ auth()->id() ?? 'null' }},
        currentUserName: @js(auth()->user()->name ?? ''),
    })"
>
    <header class="border-b border-base-300 px-4 py-3">
        <h2 class="font-semibold">
            Comentarios
            <span class="text-base-content/50" x-text="count ? '(' + count + ')' : ''"></span>
        </h2>
        <p class="text-sm text-base-content/60">
            Contá qué te hizo decidir: una mancha, el collar, la zona. Eso ayuda más que el voto solo.
        </p>
    </header>

    <ul role="list" class="flex flex-col gap-4 px-4 py-4" data-comments-list>
        @foreach ($comments as $comment)
            <li
                x-data="commentItem({{ $comment->id }}, {{ json_encode($comment->comment) }}, {{ $comment->user_id ?? 'null' }}, {{ auth()->id() ?? 'null' }}, {{ ($comment->edited_at instanceof \Carbon\Carbon) ? json_encode($comment->edited_at->diffForHumans()) : 'null' }})"
                data-comment-id="{{ $comment->id }}"
                class="flex gap-2.5"
            >
                <x-user-avatar :user="$comment->commentator" :size="32" iconOnly />

                <div class="min-w-0 flex-1">
                    <div x-show="!editing">
                        <p class="break-words text-sm leading-snug text-base-content/80">
                            <span class="font-semibold text-base-content">{{ $comment->commentator?->name ?? 'Alguien' }}</span>
                            <x-reputation.badge :user="$comment->commentator" />
                            <span x-text="commentText"></span>
                        </p>
                        <div class="mt-0.5 flex items-center gap-3 text-xs text-base-content/50">
                            <span class="comment-timestamp">
                                <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->diffForHumans() }}</time>
                                @if ($comment->edited_at instanceof \Carbon\Carbon)
                                    <span class="italic">(editado)</span>
                                @endif
                            </span>
                            @auth
                                @if ($comment->user_id === auth()->id())
                                    @can('update', $comment)
                                        <button type="button" @click="startEdit()" class="font-medium text-base-content/60 hover:text-base-content">Editar</button>
                                    @endcan
                                    @can('delete', $comment)
                                        <button type="button" @click="deleteComment()" class="font-medium text-base-content/60 hover:text-error">Eliminar</button>
                                    @endcan
                                @endif
                            @endauth
                        </div>
                    </div>

                    <div x-show="editing" x-cloak>
                        <textarea x-model="editedText" rows="2" class="dui-textarea dui-textarea-bordered block w-full text-sm"></textarea>
                        <div class="mt-1.5 flex justify-end gap-3 text-xs">
                            <button type="button" @click="cancelEdit()" class="font-medium text-base-content/60 hover:text-base-content">Cancelar</button>
                            <button type="button" @click="saveEdit()" class="font-semibold text-primary hover:brightness-110">Guardar</button>
                        </div>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>

    <p class="px-4 pb-4 text-sm text-base-content/50" x-show="count === 0" @if($comments->count()) x-cloak @endif>
        Todavía nadie comentó esta comparativa. Podés ser la primera persona en aportar algo.
    </p>

    @auth
        <div class="flex items-start gap-2.5 border-t border-base-300 px-4 py-3">
            <x-user-avatar :user="auth()->user()" :size="32" iconOnly />
            <div class="flex flex-1 items-end gap-2">
                <textarea
                    id="comparison-comment"
                    x-model="text"
                    x-ref="input"
                    rows="1"
                    @input="autoGrow($el)"
                    @keydown.enter.prevent="submit()"
                    maxlength="2000"
                    placeholder="Agregá un comentario…"
                    class="max-h-32 flex-1 resize-none border-0 bg-transparent p-0 text-sm text-base-content placeholder-base-content/40 focus:outline-none focus:ring-0"
                ></textarea>
                <button
                    type="button"
                    @click="submit()"
                    :disabled="!text.trim() || busy"
                    class="flex flex-shrink-0 items-center gap-1 text-sm font-semibold text-primary transition-colors hover:brightness-110 disabled:cursor-not-allowed disabled:text-base-content/30"
                >
                    <span x-text="busy ? 'Enviando…' : 'Publicar'"></span>
                </button>
            </div>
        </div>
        <p class="px-4 pb-4 pl-[58px] text-[11px] leading-tight text-base-content/50">
            No dejes datos sensibles (teléfono, email): esta página es pública. El equipo lee los comentarios.
        </p>
    @endauth

    @guest
        <p class="border-t border-base-300 px-4 py-3 text-sm text-base-content/60">
            Para comentar necesitás <a href="{{ route('login') }}" class="dui-link">iniciar sesión</a>.
        </p>
    @endguest
</section>

@push('scripts')
<script @cspNonce>
    function comparisonComments(config) {
        return {
            count: config.count,
            text: '',
            busy: false,

            autoGrow(el) {
                el.style.height = 'auto';
                el.style.height = Math.min(el.scrollHeight, 128) + 'px';
            },

            async submit() {
                const body = this.text.trim();
                if (!body || this.busy) {
                    return;
                }
                this.busy = true;
                try {
                    const res = await fetch(config.endpoint, {
                        method: 'POST',
                        cache: 'no-cache',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': config.csrf,
                        },
                        body: JSON.stringify({ _token: config.csrf, comment: body }),
                    });
                    if (!res.ok) {
                        const payload = await res.json().catch(() => ({}));
                        throw new Error(payload.message || 'Server Error');
                    }
                    const data = await res.json();
                    this.text = '';
                    if (this.$refs.input) {
                        this.$refs.input.style.height = 'auto';
                    }
                    this.$nextTick(() => this.prependComment(data.comment));
                    this.count += 1;
                } catch (e) {
                    window.Swal
                        ? Swal.fire('Error', e.message || 'No pudimos agregar el comentario.', 'error')
                        : alert(e.message || 'No pudimos agregar el comentario.');
                } finally {
                    this.busy = false;
                }
            },

            prependComment(c) {
                const list = this.$el.querySelector('[data-comments-list]');
                if (!list) {
                    return;
                }
                const li = document.createElement('li');
                li.setAttribute('x-data', `commentItem(${c.id}, ${JSON.stringify(c.comment)}, ${c.user_id}, ${config.currentUserId})`);
                li.setAttribute('data-comment-id', c.id);
                li.className = 'flex gap-2.5';

                const avatar = (c.user && c.user.avatar_url)
                    ? `<img src="${c.user.avatar_url}" alt="" class="h-8 w-8 flex-shrink-0 rounded-full object-cover">`
                    : `<span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-base-300 text-xs font-medium text-base-content">${(c.user?.name || '?').substring(0, 2).toUpperCase()}</span>`;

                li.innerHTML = `
                    ${avatar}
                    <div class="min-w-0 flex-1">
                        <div x-show="!editing">
                            <p class="break-words text-sm leading-snug text-base-content/80">
                                <span class="font-semibold text-base-content">${c.user?.name ?? config.currentUserName}</span>
                                <span x-text="commentText"></span>
                            </p>
                            <div class="mt-0.5 flex items-center gap-3 text-xs text-base-content/50">
                                <span class="comment-timestamp"><time datetime="${c.created_at_iso ?? ''}">${c.created_at}</time></span>
                                <button type="button" @click="startEdit()" class="font-medium text-base-content/60 hover:text-base-content">Editar</button>
                                <button type="button" @click="deleteComment()" class="font-medium text-base-content/60 hover:text-error">Eliminar</button>
                            </div>
                        </div>
                        <div x-show="editing" x-cloak>
                            <textarea x-model="editedText" rows="2" class="dui-textarea dui-textarea-bordered block w-full text-sm"></textarea>
                            <div class="mt-1.5 flex justify-end gap-3 text-xs">
                                <button type="button" @click="cancelEdit()" class="font-medium text-base-content/60 hover:text-base-content">Cancelar</button>
                                <button type="button" @click="saveEdit()" class="font-semibold text-primary hover:brightness-110">Guardar</button>
                            </div>
                        </div>
                    </div>
                `;

                list.insertBefore(li, list.firstChild);
                if (window.Alpine) {
                    window.Alpine.initTree(li);
                }
            },

            init() {
                window.addEventListener('comment-deleted', () => {
                    if (this.count > 0) {
                        this.count -= 1;
                    }
                });
            },
        };
    }
</script>
@endpush
