<section id="ficha" data-nav="Ficha" class="post-card dui-card overflow-hidden border border-base-300 bg-base-100">
    <div
        x-data="{ i: 0, count: {{ max($gallery->count(), 1) }} }"
        class="relative"
    >
        <div class="relative aspect-square bg-base-300">
            @forelse($gallery as $index => $url)
                <img
                    src="{{ $url }}"
                    alt="Foto de {{ $pet->name }}"
                    x-show="i === {{ $index }}"
                    x-cloak
                    class="absolute inset-0 h-full w-full object-cover"
                    loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                >
            @empty
                <div class="absolute inset-0 flex items-center justify-center text-base-content/40">Sin foto</div>
            @endforelse

            <span class="dui-badge dui-badge-lg absolute top-3 left-3 border-0 font-bold {{ $statusClasses }}">
                {{ $statusLabel }}
            </span>

            @if($offersReward)
                <span class="dui-badge dui-badge-lg absolute top-12 left-3 border-0 bg-red-600 font-bold text-white">
                    Hay Recompensa
                </span>
            @endif

            <span class="dui-badge absolute top-3 right-3 border-0 bg-black/50 text-[11px] font-semibold text-white backdrop-blur">
                Caso MMN{{ $pet->id }}
            </span>

            @if($gallery->count() > 1)
                <button
                    @click="i = (i - 1 + count) % count"
                    class="dui-btn dui-btn-circle dui-btn-sm absolute left-2 top-1/2 -translate-y-1/2 border-0 bg-black/40 text-white backdrop-blur hover:bg-black/60"
                    aria-label="Anterior"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                </button>
                <button
                    @click="i = (i + 1) % count"
                    class="dui-btn dui-btn-circle dui-btn-sm absolute right-2 top-1/2 -translate-y-1/2 border-0 bg-black/40 text-white backdrop-blur hover:bg-black/60"
                    aria-label="Siguiente"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                </button>

                <div class="absolute bottom-3 left-0 right-0 flex justify-center gap-1.5">
                    @foreach($gallery as $index => $url)
                        <span
                            class="h-1.5 rounded-full transition-all"
                            :class="i === {{ $index }} ? 'w-4 bg-white' : 'w-1.5 bg-white/50'"
                        ></span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div
        class="p-4"
        x-data="heroActions({
            isAuth: {{ $isAuth ? 'true' : 'false' }},
            supported: {{ $isSupported ? 'true' : 'false' }},
            supports: {{ $supportsCount }},
            postType: '{{ $postType }}',
            postId: {{ $postModel->id }},
            toggleUrl: '{{ route('pet.support.toggle') }}',
            loginUrl: '{{ route('login') }}',
            csrf: '{{ csrf_token() }}',
            shareUrl: @js($shareUrl),
            shareTitle: @js($title),
            shareText: @js($shareText),
        })"
        @pet-support-updated.window="if ($event.detail.postId === postId && $event.detail.postType === postType) { supported = $event.detail.isSupported; supports = $event.detail.supportsCount; }"
    >
        <x-pet.reunion-cta :pet="$pet" variant="inline" class="mb-4" />

        {{-- Instagram-style action row --}}
        <div class="flex items-center gap-4">
            <button type="button" @click="toggleSupport()" :aria-pressed="supported.toString()" aria-label="Apoyar esta búsqueda"
                    class="transition-transform active:scale-90">
                <svg class="h-7 w-7 transition-colors" :class="supported ? 'text-pink-500' : 'text-base-content'"
                     :fill="supported ? 'currentColor' : 'none'" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                </svg>
            </button>

            <button type="button" @click="commentOrLogin()" aria-label="Comentar" class="transition-transform active:scale-90 text-base-content">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                </svg>
            </button>

            <span aria-label="Republicar (no disponible)" title="No disponible" aria-disabled="true"
                  class="cursor-not-allowed text-base-content/25">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 0 0-3.7-3.7 48.678 48.678 0 0 0-7.324 0 4.006 4.006 0 0 0-3.7 3.7c-.017.22-.032.441-.046.662M19.5 12l3-3m-3 3-3-3m-12 3c0 1.232.046 2.453.138 3.662a4.006 4.006 0 0 0 3.7 3.7 48.656 48.656 0 0 0 7.324 0 4.006 4.006 0 0 0 3.7-3.7c.017-.22.032-.441.046-.662M4.5 12l3 3m-3-3-3 3" />
                </svg>
            </span>

            <button type="button" @click="share()" aria-label="Compartir" class="ml-auto transition-transform active:scale-90 text-base-content">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                </svg>
            </button>
        </div>

        {{-- Support count (likes) --}}
        <p class="mt-3 text-sm font-semibold text-base-content">
            <span x-text="supports"></span> <span x-text="supports === 1 ? 'apoyo solidario' : 'apoyos solidarios'"></span>
        </p>

        {{-- Name + location (caption) --}}
        <div class="mt-1 flex items-center gap-2">
            <span class="text-2xl leading-none">{{ $pet->getPetEmoji() }}</span>
            <h1 class="text-xl font-bold text-base-content">{{ $pet->name }}</h1>
            <span class="text-lg">{{ $pet->getGenderEmoji() }}</span>
        </div>
        @if($pet->isExternal())
            <div class="mt-1">
                @include('pets.partials._external-source-badge', ['pet' => $pet])
            </div>
        @endif
        @if($postModel->location?->friendly_area)
            <p class="mt-1 flex items-center gap-1 text-sm text-base-content/60">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                {{ $postModel->location->friendly_area }}
            </p>
        @endif

        {{-- Comments: Instagram-style inline preview + composer --}}
        @include('pets.v2.partials._comments')
    </div>
</section>

@once
    @push('scripts')
        <script @cspNonce>
            function heroActions(config) {
                return {
                    isAuth: config.isAuth,
                    supported: config.supported,
                    supports: config.supports,
                    postType: config.postType,
                    postId: config.postId,
                    busy: false,
                    commentOrLogin() {
                        if (!this.isAuth) {
                            window.location.href = config.loginUrl;
                            return;
                        }
                        if (typeof window.focusPetComment === 'function') {
                            window.focusPetComment();
                        }
                    },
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
                    share() {
                        if (navigator.share) {
                            navigator.share({ title: config.shareTitle, text: config.shareText, url: config.shareUrl }).catch(() => {});
                        } else {
                            navigator.clipboard.writeText(config.shareUrl);
                            window.Swal
                                ? window.Swal.fire({ icon: 'success', title: 'Enlace copiado', timer: 1500, showConfirmButton: false })
                                : alert('Enlace copiado');
                        }
                    },
                };
            }
        </script>
    @endpush
@endonce
