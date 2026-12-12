{{-- Instagram-style inline comments: preview, expandable full list and an always-visible composer. --}}
<div
    id="comentarios"
    data-nav="Comentarios"
    class="mt-3"
    x-data="petComments({
        count: {{ $commentsCount }},
        endpoint: @js(route('pet.comment.execute', $pet)),
        csrf: @js(csrf_token()),
        currentUserId: {{ auth()->id() ?? 'null' }},
        currentUserName: @js(auth()->user()->name ?? ''),
    })"
>
    {{-- "Ver los N comentarios" toggle --}}
    <button
        type="button"
        x-show="!showAll && count > previewCount"
        @click="showAll = true"
        class="text-sm text-base-content/60 hover:underline"
        x-text="'Ver los ' + count + (count === 1 ? ' comentario' : ' comentarios')"
    ></button>

    {{-- Preview: last comments, shown while collapsed --}}
    <div x-show="!showAll" class="mt-1 space-y-1" data-comments-preview>
        @foreach($previewComments as $preview)
            <p class="text-sm leading-snug text-base-content/80 break-words">
                <span class="font-semibold text-base-content">{{ $preview->commentator->name }}</span>
                {{ \Illuminate\Support\Str::limit($preview->comment, 120) }}
                <time
                    data-time="{{ $preview->created_at->toIso8601String() }}"
                    class="ml-1 whitespace-nowrap text-[11px] text-base-content/50"
                >{{ $preview->created_at->diffForHumans(['short' => true, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 1]) }}</time>
            </p>
        @endforeach
    </div>

    {{-- Full list, revealed on demand --}}
    <div x-show="showAll" x-cloak class="mt-2">
        <ul role="list" class="space-y-3" data-comments-list>
            @foreach($pet->comments->sortByDesc(fn ($c) => [$c->created_at->timestamp, $c->id]) as $comment)
                <li
                    x-data="commentItem({{ $comment->id }}, {{ json_encode($comment->comment) }}, {{ $comment->user_id }}, {{ auth()->id() ?? 'null' }}, {{ ($comment->edited_at instanceof \Carbon\Carbon) ? json_encode($comment->edited_at->diffForHumans()) : 'null' }})"
                    data-comment-id="{{ $comment->id }}"
                    class="flex gap-2.5"
                >
                    <x-user-avatar :user="$comment->commentator" :size="32" iconOnly />

                    <div class="min-w-0 flex-1">
                        {{-- View mode --}}
                        <div x-show="!editing">
                            <p class="text-sm leading-snug text-base-content/80 break-words">
                                <span class="font-semibold text-base-content">{{ $comment->commentator->name }}</span>
                                <x-reputation.badge :user="$comment->commentator" />
                                <span x-text="commentText"></span>
                            </p>
                            <div class="mt-0.5 flex items-center gap-3 text-xs text-base-content/50">
                                <span class="comment-timestamp">
                                    <time data-time="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->diffForHumans(['short' => true, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 1]) }}</time>
                                    @if($comment->edited_at instanceof \Carbon\Carbon)
                                        <span class="italic">(editado)</span>
                                    @endif
                                </span>
                                @auth
                                    @if($comment->user_id === auth()->id())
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

                        {{-- Edit mode --}}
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

        <button type="button" @click="showAll = false" class="mt-3 text-xs text-base-content/50 hover:underline">Ocultar comentarios</button>
    </div>

    {{-- Composer --}}
    @auth
        <div class="mt-3 flex items-start gap-2.5 border-t border-base-300 pt-3">
            <x-user-avatar :user="auth()->user()" :size="32" iconOnly />
            <div class="flex flex-1 items-end gap-2">
                <textarea
                    id="comment"
                    x-model="text"
                    x-ref="input"
                    rows="1"
                    @input="autoGrow($el)"
                    @keydown.enter.prevent="submit()"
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
                    <svg x-show="!busy" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0-6.5 6.5M12 5l6.5 6.5" />
                    </svg>
                </button>
            </div>
        </div>
        <p class="mt-1.5 pl-[42px] text-[11px] leading-tight text-base-content/50">
            Contanos si tenés novedades. No dejes datos sensibles (teléfono, email); tu comentario notifica al equipo y a la comunidad.
        </p>
    @endauth

    @guest
        <a href="{{ route('login') }}" class="mt-3 flex items-center gap-2 border-t border-base-300 pt-3 text-sm text-base-content/60 hover:text-base-content">
            <svg class="h-5 w-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
            </svg>
            <span>Iniciá sesión para comentar y ayudar {{ $pet->name ? 'a '.$pet->name : 'a esta mascota' }}.</span>
        </a>
    @endguest
</div>

@push('scripts')
<script @cspNonce>
    function petComments(config) {
        return {
            count: config.count,
            previewCount: {{ $previewComments->count() }},
            showAll: false,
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
                        throw new Error('Server Error');
                    }
                    const data = await res.json();
                    this.text = '';
                    if (this.$refs.input) {
                        this.$refs.input.style.height = 'auto';
                    }
                    this.showAll = true;
                    this.$nextTick(() => this.prependComment(data.comment));
                    this.count += 1;
                    window.dispatchEvent(new CustomEvent('comment-added', { detail: { comment: data.comment } }));
                } catch (e) {
                    window.Swal
                        ? Swal.fire('Error', 'No pudimos agregar el comentario.', 'error')
                        : alert('No pudimos agregar el comentario.');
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
                            <p class="text-sm leading-snug text-base-content/80 break-words">
                                <span class="font-semibold text-base-content">${c.user?.name ?? config.currentUserName}</span>
                                <span x-text="commentText"></span>
                            </p>
                            <div class="mt-0.5 flex items-center gap-3 text-xs text-base-content/50">
                                <span class="comment-timestamp"><time data-time="${c.created_at_iso ?? ''}">${window.shortTimeAgo(c.created_at_iso) || c.created_at}</time></span>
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
                this.refreshTimes();
            },

            refreshTimes() {
                this.$el.querySelectorAll('time[data-time]').forEach((el) => {
                    const iso = el.getAttribute('data-time');
                    const label = window.shortTimeAgo(iso);
                    if (label) {
                        el.textContent = label;
                        const abs = new Date(iso);
                        if (!isNaN(abs)) {
                            el.setAttribute('title', abs.toLocaleString());
                        }
                    }
                });
            },

            init() {
                this.refreshTimes();
                this._timeTimer = setInterval(() => this.refreshTimes(), 60000);
                window.addEventListener('comment-deleted', () => {
                    if (this.count > 0) {
                        this.count -= 1;
                    }
                });
            },
        };
    }

    // Instagram-style compact relative time: "ahora", "5 min", "2 h", "3 d", "2 sem", "4 meses", "1 a".
    window.shortTimeAgo = function (iso) {
        if (!iso) {
            return '';
        }
        const then = new Date(iso);
        if (isNaN(then)) {
            return '';
        }
        const s = Math.max(0, Math.floor((Date.now() - then.getTime()) / 1000));
        if (s < 45) {
            return 'ahora';
        }
        const m = Math.floor(s / 60);
        if (m < 60) {
            return m + ' min';
        }
        const h = Math.floor(m / 60);
        if (h < 24) {
            return h + ' h';
        }
        const d = Math.floor(h / 24);
        if (d < 7) {
            return d + ' d';
        }
        const w = Math.floor(d / 7);
        if (w < 5) {
            return w + ' sem';
        }
        const mo = Math.floor(d / 30);
        if (mo < 12) {
            return mo + (mo > 1 ? ' meses' : ' mes');
        }
        const y = Math.floor(d / 365);
        return y + ' a';
    };

    window.focusPetComment = function () {
        const el = document.getElementById('comment');
        if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            el.focus({ preventScroll: true });
        }
    };
</script>
@endpush
