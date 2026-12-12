{{-- One-click poster generator (classic + AI). Expects $pet and $aiPosterEnabled in scope. --}}
<div class="max-w-md mx-auto mt-8"
     x-data="{
        status: 'idle',
        message: '',
        blockedUrl: null,
        posters: [],
        submission: null,
        timer: null,
        progress: 0,
        progressTimer: null,
        startProgress(estimateMs) {
            this.progress = 0;
            const startedAt = Date.now();
            clearInterval(this.progressTimer);
            this.progressTimer = setInterval(() => {
                const elapsed = Date.now() - startedAt;
                this.progress = Math.min(95, Math.round((elapsed / estimateMs) * 100));
            }, 300);
        },
        stopProgress(final) {
            clearInterval(this.progressTimer);
            this.progress = final;
        },
        async generate(url, estimateMs) {
            this.status = 'pending';
            this.message = '';
            this.blockedUrl = null;
            this.posters = [];
            this.startProgress(estimateMs);
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json().catch(() => ({}));
                if (res.status === 202 && data.submission_uuid) {
                    this.submission = data.submission_uuid;
                    this.poll();
                    return;
                }
                this.stopProgress(0);
                this.status = 'error';
                this.message = data.message || 'No pudimos generar el cartel. Probá de nuevo en unos minutos.';
                this.blockedUrl = data.blocked ? data.url : null;
            } catch (e) {
                this.stopProgress(0);
                this.status = 'error';
                this.message = 'No pudimos generar el cartel. Probá de nuevo en unos minutos.';
            }
        },
        poll(attempt = 0) {
            if (attempt > 40) {
                this.stopProgress(0);
                this.status = 'error';
                this.message = 'La generación está demorando más de lo esperado. Volvé a intentar en unos minutos.';
                return;
            }
            this.timer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ route('pet.poster.status', $pet->id) }}?submission=' + encodeURIComponent(this.submission), {
                        headers: { 'Accept': 'application/json' },
                    });
                    const data = await res.json().catch(() => ({}));
                    if (data.status === 'ready' && (data.posters || []).length) {
                        this.posters = data.posters;
                        this.stopProgress(100);
                        this.status = 'ready';
                        return;
                    }
                    this.poll(attempt + 1);
                } catch (e) {
                    this.poll(attempt + 1);
                }
            }, 3000);
        },
     }">
    <h1 class="text-base font-bold text-indigo-600">Generá tu cartel con un clic</h1>
    <p class="mt-2 text-base text-gray-600">Creamos un cartel listo para compartir en redes con la foto y los datos de tu publicación.</p>

    <div class="mt-6 text-center">
        <div x-show="status !== 'ready'" class="flex flex-col gap-3">
            <button type="button"
                    :disabled="status === 'pending'"
                    @click="generate('{{ route('pet.poster.generate', $pet->id) }}', 20000)"
                    class="w-full rounded-md bg-indigo-600 px-3.5 py-3 text-xl font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-60 disabled:cursor-not-allowed focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                <span x-show="status !== 'pending'">Generar cartel clásico</span>
                <span x-show="status === 'pending'">Generando tu cartel…</span>
            </button>

            @if($aiPosterEnabled ?? false)
            <button type="button"
                    :disabled="status === 'pending'"
                    @click="generate('{{ route('pet.poster.generate-ai', $pet->id) }}', 95000)"
                    class="w-full rounded-md bg-gradient-to-r from-fuchsia-600 to-indigo-600 px-3.5 py-3 text-xl font-semibold text-white shadow-sm hover:from-fuchsia-500 hover:to-indigo-500 disabled:opacity-60 disabled:cursor-not-allowed focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fuchsia-600">
                <span x-show="status !== 'pending'">✨ Generar cartel con IA (beta)</span>
                <span x-show="status === 'pending'">Generando tu cartel…</span>
            </button>
            @endif
        </div>

        <div x-show="status === 'pending'" class="mt-4">
            <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                <div class="h-full rounded-full bg-gradient-to-r from-fuchsia-500 to-indigo-600 transition-all duration-300 ease-out"
                     :style="`width: ${progress}%`"></div>
            </div>
            <p class="mt-2 text-sm text-gray-500" x-text="`Creando tu cartel… ${progress}% · no cierres esta página`"></p>
        </div>

        <p x-show="status === 'error'" x-text="message" class="mt-3 text-base text-red-600"></p>
        <a x-show="status === 'error' && blockedUrl" x-cloak :href="blockedUrl" class="mt-1 inline-block text-base font-semibold text-indigo-600 underline hover:text-indigo-800 dark:text-indigo-400">Ver mis créditos</a>

        <div x-show="status === 'ready'" class="mt-4">
            <p class="text-base font-semibold text-green-600">¡Tu cartel está listo!</p>
            <template x-for="poster in posters" :key="poster.id">
                <div class="mt-4 flex flex-col items-center gap-3">
                    <img :src="poster.square_url" alt="Cartel cuadrado" class="w-64 rounded-lg shadow">
                    <div class="flex flex-wrap justify-center gap-3">
                        <a :href="poster.square_url" download
                           class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Descargar cuadrado</a>
                        <a :href="poster.vertical_url" download
                           class="rounded-md bg-indigo-500 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-400">Descargar historia</a>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
