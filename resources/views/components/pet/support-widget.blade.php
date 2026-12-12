@props([
    'postType',
    'postId',
    'supportsCount' => 0,
    'isSupported' => false,
    'supporterFaces' => collect(),
])

<div x-data="petSupportWidget({
    postType: '{{ $postType }}',
    postId: {{ $postId }},
    initialCount: {{ $supportsCount }},
    initialIsSupported: {{ $isSupported ? 'true' : 'false' }},
    isAuthenticated: {{ auth()->check() ? 'true' : 'false' }}
})"
@pet-support-updated.window="if ($event.detail.postId === postId && $event.detail.postType === postType) { isSupported = $event.detail.isSupported; supportsCount = $event.detail.supportsCount; }"
class="bg-white dark:bg-gray-800 rounded-xl shadow-md p-4 border border-gray-200 dark:border-gray-700">

    <button
        @click="toggleSupport()"
        :disabled="isLoading || !isAuthenticated"
        :class="isSupported ?
            'bg-pink-500 hover:bg-pink-600 text-white' :
            'bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300'"
        class="w-full flex items-center justify-center gap-2 py-3 px-4 rounded-lg font-semibold transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed">

        <svg class="w-6 h-6" :class="isSupported ? 'animate-pulse' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
        </svg>

        <span x-text="isSupported ? 'Apoyando Solidariamente' : 'Apoyar Solidariamente'"></span>

        <svg x-show="isLoading" class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
    </button>

    @guest
    <p class="text-xs text-gray-500 dark:text-gray-400 text-center mt-2">
        <a href="{{ route('login') }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">
            Inicia sesión
        </a> para dar tu apoyo solidario
    </p>
    @endguest

    <div class="flex flex-wrap items-center justify-center gap-2 mt-3 pt-3 border-t border-gray-200 dark:border-gray-700" data-supporters>
        <x-avatar-stack :faces="$supporterFaces" :total="max(0, $supportsCount - ($isSupported ? 1 : 0))" x-show="supportsCount > 0">
            @auth
                <x-slot:before>
                    <span x-show="isSupported" x-cloak class="rounded-full ring-2 ring-base-100" data-viewer-face>
                        <x-user-avatar :user="auth()->user()" :size="28" :icon-only="true" />
                    </span>
                </x-slot:before>
            @endauth
        </x-avatar-stack>
        <span class="text-sm text-gray-600 dark:text-gray-300" x-text="supportersLabel()"></span>
    </div>

    @auth
        @unless (auth()->user()->hasOwnPicture())
            <p x-show="isSupported" x-cloak class="text-xs text-gray-500 dark:text-gray-400 text-center mt-2">
                <a href="{{ route('user.profile.edit') }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">Sumá tu foto</a>
                para que la familia vea quién la acompaña.
            </p>
        @endunless
    @endauth

    <div x-show="supportsCount > 0" class="mt-3">
        <button @click="loadSupporters()"
                x-show="!showingSupporters"
                class="w-full text-sm text-indigo-600 dark:text-indigo-400 hover:underline">
            Ver quiénes dan su apoyo solidario
        </button>

        <div x-show="showingSupporters" x-collapse class="space-y-2 mt-2">
            <div class="flex items-center justify-between mb-2">
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                    Apoyan solidariamente esta publicación
                </h4>
                <button @click="showingSupporters = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <template x-for="supporter in supporters" :key="supporter.id">
                <div class="flex items-start gap-3 p-2 rounded-lg bg-gray-50 dark:bg-gray-700/50">
                    <img :src="supporter.avatar_url"
                         :alt="supporter.name"
                         class="w-10 h-10 rounded-full object-cover flex-shrink-0">

                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate"
                           x-text="supporter.name"></p>
                        <p class="text-xs text-gray-500 dark:text-gray-400"
                           x-text="supporter.supported_at"></p>
                        <p x-show="supporter.message"
                           class="text-xs text-gray-600 dark:text-gray-300 mt-1 italic"
                           x-text="supporter.message"></p>
                    </div>
                </div>
            </template>

            <p x-show="loadingSupporters" class="text-sm text-gray-500 dark:text-gray-400 text-center py-2">
                Cargando...
            </p>
        </div>
    </div>
</div>

@once('pet-support-widget-script')
@push('scripts')
<script @cspNonce>
function petSupportWidget(config) {
    return {
        postType: config.postType,
        postId: config.postId,
        supportsCount: config.initialCount,
        isSupported: config.initialIsSupported,
        isAuthenticated: config.isAuthenticated,
        isLoading: false,
        showingSupporters: false,
        loadingSupporters: false,
        supporters: [],

        supportersLabel() {
            if (this.supportsCount === 0) {
                return 'Sé la primera persona en apoyar';
            }

            if (this.isSupported) {
                return this.supportsCount === 1 ? 'Vos apoyás esta búsqueda' : `Vos y ${this.supportsCount - 1} más la apoyan`;
            }

            return this.supportsCount === 1 ? '1 persona apoya esta búsqueda' : `${this.supportsCount} personas la apoyan`;
        },

        async toggleSupport() {
            if (!this.isAuthenticated) {
                window.location.href = '{{ route("login") }}';
                return;
            }

            this.isLoading = true;

            try {
                const response = await fetch('{{ route("pet.support.toggle") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        post_type: this.postType,
                        post_id: this.postId,
                    }),
                });

                const data = await response.json();

                if (data.success) {
                    this.isSupported = data.is_supporting;
                    this.supportsCount = data.supports_count;

                    if (window.Swal) {
                        Swal.fire({
                            icon: 'success',
                            title: data.is_supporting ? '¡Apoyo Solidario Sumado!' : 'Apoyo Solidario Removido',
                            text: data.is_supporting
                                ? 'Tu apoyo solidario ayuda a dar visibilidad a esta publicación'
                                : 'Tu apoyo solidario fue removido',
                            timer: 2000,
                            showConfirmButton: false,
                        });
                    }

                    if (this.showingSupporters) {
                        this.loadSupporters();
                    }

                    window.dispatchEvent(new CustomEvent('pet-support-updated', {
                        detail: {
                            postType: this.postType,
                            postId: this.postId,
                            supportsCount: this.supportsCount,
                            isSupported: this.isSupported,
                        }
                    }));
                } else if (response.status === 403) {
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'error',
                            title: 'No permitido',
                            text: 'No puedes apoyar tu propia publicación',
                        });
                    }
                }
            } catch (error) {
                console.error('Error toggling support:', error);
                if (window.Swal) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo procesar tu solicitud. Intenta nuevamente.',
                    });
                }
            } finally {
                this.isLoading = false;
            }
        },

        async loadSupporters() {
            if (this.supporters.length > 0) {
                this.showingSupporters = true;
                return;
            }

            this.loadingSupporters = true;
            this.showingSupporters = true;

            try {
                const response = await fetch(
                    `{{ route("pet.support.list") }}?post_type=${this.postType}&post_id=${this.postId}`,
                    {
                        headers: {
                            'Accept': 'application/json',
                        },
                    }
                );

                const data = await response.json();

                if (data.success) {
                    this.supporters = data.supporters;
                }
            } catch (error) {
                console.error('Error loading supporters:', error);
            } finally {
                this.loadingSupporters = false;
            }
        },
    };
}
</script>
@endpush
@endonce
