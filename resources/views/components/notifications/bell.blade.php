@auth
<div
    class="static shrink-0 sm:relative"
    @click.away="open = false"
    @keydown.escape.window="open = false"
    x-data="{
        feedUrl: '{{ route('notifications.feed') }}',
        readAllUrl: '{{ route('notifications.read-all') }}',
        indexUrl: '{{ route('notifications.index') }}',
        items: [],
        unread: 0,
        loading: true,
        open: false,
        async load() {
            try {
                const response = await fetch(this.feedUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });

                if (! response.ok) return;

                this.apply(await response.json());
            } finally {
                this.loading = false;
            }
        },
        apply(payload) {
            this.items = payload.items ?? [];
            this.unread = payload.unread_count ?? 0;
            window.dispatchEvent(new CustomEvent('inbox-unread', { detail: payload.unread_threads ?? 0 }));
        },
        async post(url) {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '',
                },
                credentials: 'same-origin',
            });

            if (response.ok) this.apply(await response.json());
        },
        markRead(item) {
            if (item.is_read) return;
            item.is_read = true;
            this.unread = Math.max(0, this.unread - 1);
            this.post(item.read_url);
        },
        markAllRead() {
            this.items = this.items.map(item => ({ ...item, is_read: true }));
            this.unread = 0;
            this.post(this.readAllUrl);
        },
    }"
    x-init="
        load();
        setInterval(() => load(), 45000);
        document.addEventListener('visibilitychange', () => { if (! document.hidden) load(); });
    "
>
    <button
        type="button"
        tabindex="0"
        @click="open = ! open; if (open) load()"
        class="relative inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-base-content/70 transition hover:bg-base-200 hover:text-base-content focus:outline-none focus:ring-2 focus:ring-orange-500"
        :aria-label="unread > 0 ? `Avisos, ${unread} sin leer` : 'Avisos'"
    >
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9" />
        </svg>

        <span
            x-cloak
            x-show="unread > 0"
            class="absolute right-1.5 top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-base-100"
            x-text="unread > 9 ? '9+' : unread"
        ></span>
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition.opacity
        class="absolute inset-x-3 top-full z-50 mt-2 w-auto overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xl sm:inset-x-auto sm:right-0 sm:w-96"
        style="display: none;"
    >
        <div class="flex items-center justify-between gap-2 border-b border-base-300 px-4 py-3">
            <span class="text-sm font-semibold text-base-content">Avisos</span>
            <button
                type="button"
                class="dui-btn dui-btn-ghost dui-btn-xs"
                x-show="unread > 0"
                @click="markAllRead()"
            >
                Marcar todo leído
            </button>
        </div>

        <ul class="max-h-96 overflow-y-auto">
            <template x-for="item in items" :key="item.id">
                <li class="border-b border-base-200 last:border-b-0">
                    <a
                        :href="item.url ? item.open_url : indexUrl"
                        @click="markRead(item)"
                        class="flex gap-3 px-4 py-3 transition hover:bg-base-200"
                        :class="item.is_read ? 'opacity-70' : 'bg-orange-50/60 dark:bg-orange-950/20'"
                    >
                        <span class="text-lg leading-none" x-text="item.icon"></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium text-base-content" x-text="item.title"></span>
                            <span class="block text-xs text-base-content/70 line-clamp-2" x-text="item.body"></span>
                            <span class="mt-1 block text-[11px] text-base-content/50" x-text="item.created_for_humans"></span>
                        </span>
                        <span
                            x-show="! item.is_read"
                            class="mt-1 h-2 w-2 flex-shrink-0 rounded-full bg-red-500"
                        ></span>
                    </a>
                </li>
            </template>

            <li x-show="! loading && items.length === 0" class="px-4 py-8 text-center text-sm text-base-content/60">
                No tenés avisos por ahora.
            </li>

            <li x-show="loading" class="px-4 py-8 text-center text-sm text-base-content/60">
                Cargando avisos…
            </li>
        </ul>

        <div class="flex items-center justify-between gap-2 border-t border-base-300 px-4 py-2">
            <a href="{{ route('notifications.index') }}" class="text-xs font-medium text-orange-600 hover:underline dark:text-orange-400">
                Ver todos
            </a>
            <a href="{{ route('profile.edit') }}#notifications" class="text-xs text-base-content/60 hover:underline">
                Configurar
            </a>
        </div>
    </div>
</div>
@endauth
