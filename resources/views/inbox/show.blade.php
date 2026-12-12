@extends('inbox._shell')

@section('thread')
    <header class="flex items-center gap-3 border-b border-base-300 px-4 py-3">
        <a href="{{ route('inbox.index', $showingArchived ? ['archivadas' => 1] : []) }}" class="dui-btn dui-btn-ghost dui-btn-sm dui-btn-circle lg:hidden" aria-label="Volver a la bandeja">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
            </svg>
        </a>

        @if ($active->thumbnail)
            <img src="{{ $active->thumbnail }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover">
        @endif

        <div class="min-w-0 flex-1">
            <h2 class="truncate text-sm font-semibold text-base-content">{{ $active->title }}</h2>
            @if ($conversation->pet())
                <a href="{{ route('pet.profile', $conversation->pet()) }}" class="block truncate text-xs text-base-content/60 hover:underline">{{ $active->context }}</a>
            @elseif ($active->context)
                <p class="truncate text-xs text-base-content/60">{{ $active->context }}</p>
            @endif
        </div>

        <div class="dui-dropdown dui-dropdown-end">
            <label tabindex="0" class="dui-btn dui-btn-ghost dui-btn-sm dui-btn-circle" aria-label="Opciones de la conversación">
                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 6.75a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Zm0 6.75a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Zm0 6.75a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Z" /></svg>
            </label>
            <ul tabindex="0" class="dui-menu dui-dropdown-content z-20 mt-2 w-56 rounded-box border border-base-300 bg-base-100 p-2 shadow-lg">
                <li>
                    @if ($active->archived)
                        <form method="POST" action="{{ route('inbox.unarchive', $conversation) }}">
                            @csrf
                            <button type="submit" class="w-full text-left">Volver a la bandeja</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('inbox.archive', $conversation) }}">
                            @csrf
                            <button type="submit" class="w-full text-left">Archivar</button>
                        </form>
                    @endif
                </li>
                @if ($counterpart)
                    <li>
                        @if ($hasBlockedCounterpart)
                            <form method="POST" action="{{ route('inbox.unblock', $conversation) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full text-left">Desbloquear a {{ $counterpart->name }}</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('inbox.block', $conversation) }}">
                                @csrf
                                <button type="submit" class="w-full text-left text-error">Bloquear a {{ $counterpart->name }}</button>
                            </form>
                        @endif
                    </li>
                @endif
            </ul>
        </div>
    </header>

    <div class="flex min-h-0 flex-1 flex-col"
         x-data="{
             lastId: {{ $lastMessageId }},
             pollUrl: '{{ route('inbox.poll', $conversation) }}',
             body: '',
             sending: false,
             error: '',
             scroll() { this.$refs.list.scrollTop = this.$refs.list.scrollHeight; },
             append(html) {
                 const template = document.createElement('template');
                 template.innerHTML = html;
                 template.content.querySelectorAll('[data-message-id]').forEach((node) => {
                     if (! this.$refs.list.querySelector(`[data-message-id='${node.dataset.messageId}']`)) {
                         this.$refs.list.appendChild(node);
                     }
                 });
                 this.scroll();
             },
             async poll() {
                 const response = await fetch(`${this.pollUrl}?after=${this.lastId}`, {
                     headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                     credentials: 'same-origin',
                 });
                 if (! response.ok) return;
                 const payload = await response.json();
                 this.lastId = Math.max(this.lastId, payload.last_id);
                 if (payload.html.trim() !== '') this.append(payload.html);
             },
             async send(form) {
                 if (this.body.trim() === '' || this.sending) return;
                 this.sending = true;
                 this.error = '';
                 try {
                     const response = await fetch(form.action, {
                         method: 'POST',
                         headers: {
                             'Accept': 'application/json',
                             'Content-Type': 'application/json',
                             'X-Requested-With': 'XMLHttpRequest',
                             'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '',
                         },
                         credentials: 'same-origin',
                         body: JSON.stringify({ body: this.body }),
                     });
                     const payload = await response.json().catch(() => ({}));
                     if (! response.ok) {
                         this.error = response.status === 429
                             ? 'Estás enviando muchos mensajes seguidos. Esperá un momento.'
                             : (payload.message ?? 'No pudimos enviar el mensaje. Probá de nuevo.');
                         return;
                     }
                     this.body = '';
                     this.lastId = Math.max(this.lastId, payload.last_id);
                     this.append(payload.html);
                 } catch (e) {
                     this.error = 'No pudimos enviar el mensaje. Revisá tu conexión.';
                 } finally {
                     this.sending = false;
                 }
             },
         }"
         x-init="
             scroll();
             setInterval(() => { if (! document.hidden) poll(); }, 15000);
         ">
        <div x-ref="list" class="flex flex-1 flex-col gap-4 overflow-y-auto px-4 py-4 lg:max-h-[32rem]" data-message-list>
            @if ($conversation->isPostThread() && ! $conversation->postOwner())
                <p class="rounded-lg bg-base-200 px-3 py-2 text-center text-xs text-base-content/60">
                    La familia todavía no tiene cuenta en Misión Mascota. El equipo ve tu mensaje y la conversación le llega en cuanto la publicación quede asociada a su cuenta.
                </p>
            @endif

            @include('inbox._messages', ['messages' => $messages, 'viewer' => auth()->user()])
        </div>
        <span id="ultimo"></span>

        @if ($replyBlocker)
            <p class="border-t border-base-300 px-4 py-4 text-center text-sm text-base-content/60" data-reply-blocker>{{ $replyBlocker }}</p>
        @else
            <form method="POST" action="{{ route('inbox.reply', $conversation) }}"
                  @submit.prevent="send($el)"
                  class="flex items-end gap-2 border-t border-base-300 p-3">
                @csrf
                <div class="flex-1">
                    <label for="inbox-reply" class="sr-only">Tu respuesta</label>
                    <textarea id="inbox-reply" name="body" rows="2" maxlength="{{ \App\Http\Requests\SendInboxMessageRequest::MAX_LENGTH }}" required
                              x-model="body"
                              @keydown.ctrl.enter.prevent="send($el.form)"
                              @keydown.meta.enter.prevent="send($el.form)"
                              placeholder="Escribí tu respuesta…"
                              class="dui-textarea dui-textarea-bordered w-full resize-none text-sm"></textarea>
                    <p x-show="error" x-text="error" class="mt-1 text-xs text-error" style="display: none;"></p>
                </div>
                <button type="submit" class="dui-btn dui-btn-primary" :disabled="sending || body.trim() === ''">
                    <span x-show="! sending">Enviar</span>
                    <span x-show="sending" style="display: none;">Enviando…</span>
                </button>
            </form>
        @endif
    </div>
@endsection
