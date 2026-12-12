<div
    x-data="petFloating({
        isAuth: {{ auth()->check() ? 'true' : 'false' }},
        supported: {{ (auth()->check() && $postModel->isSupportedBy(auth()->user())) ? 'true' : 'false' }},
        supports: {{ (int) ($postModel->supports_count ?? 0) }},
        postType: @js($postType),
        postId: {{ $postModel->id }},
        toggleUrl: @js(route('pet.support.toggle')),
        loginUrl: @js(route('login')),
        csrf: @js(csrf_token()),
    })"
    @pet-support-updated.window="if ($event.detail.postId === postId && $event.detail.postType === postType) { supported = $event.detail.isSupported; supports = $event.detail.supportsCount; }"
    @scroll.window.throttle.100ms="show = window.pageYOffset > 300"
    x-cloak
    x-show="show"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 translate-y-2"
    x-transition:enter-end="opacity-100 translate-y-0"
    class="fixed bottom-24 right-4 z-40 flex flex-col items-center gap-3 lg:bottom-6"
>
    {{-- Support (heart) FAB --}}
    <button
        type="button"
        @click="toggleSupport()"
        :disabled="busy"
        :aria-pressed="supported.toString()"
        aria-label="Apoyar esta búsqueda"
        :class="supported ? 'bg-pink-500 hover:bg-pink-600' : 'bg-base-100 text-base-content hover:bg-base-200'"
        class="relative flex h-12 w-12 items-center justify-center rounded-full shadow-md ring-1 ring-base-300 transition hover:scale-110 active:scale-95 disabled:opacity-60"
    >
        <svg class="h-6 w-6 transition-colors" :class="supported ? 'text-white' : ''"
             :fill="supported ? 'currentColor' : 'none'" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
        </svg>
        <span x-show="supports > 0" x-text="supports"
              class="absolute -right-1 -top-1 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-base-100 px-1 text-[11px] font-bold text-pink-500 ring-1 ring-base-300"></span>
    </button>

    {{-- Back to top FAB --}}
    <button
        type="button"
        @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
        aria-label="Volver arriba"
        class="flex h-12 w-12 items-center justify-center rounded-full bg-secondary text-secondary-content shadow-md transition hover:scale-110 hover:brightness-110 active:scale-95"
    >
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" /></svg>
    </button>
</div>

@once
    @push('scripts')
        <script @cspNonce>
            function petFloating(config) {
                return {
                    show: false,
                    isAuth: config.isAuth,
                    supported: config.supported,
                    supports: config.supports,
                    postType: config.postType,
                    postId: config.postId,
                    busy: false,
                    async toggleSupport() {
                        if (!this.isAuth) {
                            window.location.href = config.loginUrl;
                            return;
                        }
                        if (this.busy) {
                            return;
                        }
                        this.busy = true;
                        const prevSupported = this.supported;
                        const prevSupports = this.supports;
                        this.supported = !this.supported;
                        this.supports += this.supported ? 1 : -1;
                        try {
                            const res = await fetch(config.toggleUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': config.csrf,
                                    'Accept': 'application/json',
                                },
                                body: JSON.stringify({ post_type: this.postType, post_id: this.postId }),
                            });
                            const data = await res.json();
                            if (data.success) {
                                this.supported = data.is_supporting;
                                this.supports = data.supports_count;
                                window.dispatchEvent(new CustomEvent('pet-support-updated', {
                                    detail: {
                                        postType: this.postType,
                                        postId: this.postId,
                                        supportsCount: this.supports,
                                        isSupported: this.supported,
                                    },
                                }));
                            } else {
                                this.supported = prevSupported;
                                this.supports = prevSupports;
                            }
                        } catch (e) {
                            console.error('Error toggling support:', e);
                            this.supported = prevSupported;
                            this.supports = prevSupports;
                        } finally {
                            this.busy = false;
                        }
                    },
                };
            }
        </script>
    @endpush
@endonce
