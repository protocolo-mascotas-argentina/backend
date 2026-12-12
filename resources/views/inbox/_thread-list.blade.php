<ul class="divide-y divide-base-300 lg:max-h-[40rem] lg:overflow-y-auto" data-thread-list>
    @forelse ($threads as $thread)
        <li>
            <a href="{{ $thread->url }}"
               @class([
                   'flex gap-3 px-4 py-3 transition hover:bg-base-200',
                   'bg-base-200' => $active?->conversation->is($thread->conversation),
                   'bg-orange-50/60 dark:bg-orange-950/20' => $thread->unread && ! $active?->conversation->is($thread->conversation),
               ])>
                @if ($thread->thumbnail)
                    <img src="{{ $thread->thumbnail }}" alt="" class="h-11 w-11 shrink-0 rounded-full object-cover" loading="lazy">
                @else
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-orange-100 text-lg dark:bg-orange-900/40">🐾</span>
                @endif

                <span class="min-w-0 flex-1">
                    <span class="flex items-baseline justify-between gap-2">
                        <span @class(['truncate text-sm text-base-content', 'font-bold' => $thread->unread, 'font-medium' => ! $thread->unread])>{{ $thread->title }}</span>
                        @if ($thread->lastAt)
                            <span class="shrink-0 text-[11px] text-base-content/50">{{ $thread->lastAt->diffForHumans(short: true) }}</span>
                        @endif
                    </span>
                    @if ($thread->context)
                        <span class="block truncate text-xs text-base-content/60">{{ $thread->context }}</span>
                    @endif
                    <span class="mt-0.5 flex items-center gap-2">
                        <span @class(['block flex-1 truncate text-xs', 'text-base-content' => $thread->unread, 'text-base-content/60' => ! $thread->unread])>{{ $thread->snippet }}</span>
                        @if ($thread->unread)
                            <span class="h-2 w-2 shrink-0 rounded-full bg-red-500" aria-label="Sin leer"></span>
                        @endif
                    </span>
                </span>
            </a>
        </li>
    @empty
        <li class="px-4 py-12 text-center text-sm text-base-content/60">
            @if ($showingArchived)
                No tenés conversaciones archivadas.
            @else
                Todavía no recibiste mensajes.
                <span class="mt-2 block text-xs">Cuando alguien te escriba por una publicación, o vos le escribas a alguien, la conversación aparece acá.</span>
            @endif
        </li>
    @endforelse
</ul>
