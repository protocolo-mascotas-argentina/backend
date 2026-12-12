{{-- Only "Hay Recompensa" is published; the amount and note stay with the family and the team. --}}
<div
    x-data="rewardOffer({
        url: '{{ route('pet.reward.update', $pet) }}',
        csrf: '{{ csrf_token() }}',
        offersReward: {{ $offersReward ? 'true' : 'false' }},
        amount: @js($rewardAmount ?? ''),
        note: @js($rewardText ?? ''),
    })"
>
    <div class="rounded-md bg-gray-50 dark:bg-gray-700 p-4">
        <p class="text-sm text-gray-700 dark:text-gray-300">
            En la publicación sólo mostramos <strong>"Hay Recompensa"</strong>. El monto y la nota los ven únicamente vos y el equipo de Misión Mascota.
        </p>
    </div>

    <div class="mt-4 flex items-start justify-between gap-3 rounded-xl border border-base-300 p-3">
        <div class="min-w-0">
            <p class="font-semibold text-base-content">Ofrezco una recompensa</p>
            <p class="mt-1 text-xs text-base-content/60">Podés activarla o retirarla cuando quieras.</p>
        </div>
        <input
            type="checkbox"
            class="dui-toggle dui-toggle-error shrink-0"
            x-model="offersReward"
            :disabled="saving"
            aria-label="Ofrezco una recompensa"
        >
    </div>

    <div x-show="offersReward" x-cloak class="mt-4 space-y-3">
        <div>
            <label for="reward_amount" class="mb-1 block text-sm font-semibold text-base-content">Monto en pesos (opcional)</label>
            <input
                id="reward_amount"
                type="number"
                min="1"
                step="1"
                inputmode="numeric"
                x-model="amount"
                placeholder="50000"
                class="block w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 p-3 text-sm text-gray-900 dark:text-gray-100 shadow-sm">
        </div>

        <div>
            <label for="reward_text" class="mb-1 block text-sm font-semibold text-base-content">Nota para el equipo (opcional)</label>
            <textarea
                id="reward_text"
                x-model="note"
                rows="2"
                maxlength="255"
                class="block w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 p-3 text-sm text-gray-900 dark:text-gray-100 shadow-sm"
                placeholder="Condiciones o cómo preferís coordinarla..."></textarea>
        </div>

        <x-safety-warning>
            ofrecer una recompensa puede atraer estafadores. Nunca pagues por adelantado ni a quien no pueda mostrarte a tu mascota; ante cualquier duda, escribinos por WhatsApp.
        </x-safety-warning>
    </div>

    <button type="button" class="dui-btn dui-btn-primary dui-btn-sm mt-4" :disabled="saving" @click="save()">
        <span x-show="saving" x-cloak class="dui-loading dui-loading-spinner dui-loading-xs"></span>
        Guardar
    </button>
</div>

@once
    @push('scripts')
    <script @cspNonce type="text/javascript">
        function rewardOffer(config) {
            return {
                offersReward: config.offersReward,
                amount: config.amount,
                note: config.note,
                saving: false,
                save() {
                    if (this.saving) {
                        return;
                    }

                    this.saving = true;

                    fetch(config.url, {
                        method: 'POST',
                        cache: 'no-cache',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': config.csrf,
                        },
                        body: JSON.stringify({
                            offers_reward: this.offersReward,
                            reward_amount: this.offersReward && this.amount !== '' ? this.amount : null,
                            reward_text: this.offersReward ? this.note : null,
                        }),
                    })
                        .then((response) => response.json().then((data) => ({ ok: response.ok, data })))
                        .then(({ ok, data }) => {
                            if (!ok) {
                                const firstError = data.errors ? Object.values(data.errors)[0][0] : null;
                                throw new Error(firstError || data.msg || data.message || 'No pudimos guardar el cambio.');
                            }

                            window.Swal.fire({ icon: 'success', title: 'Recompensa', text: data.msg, timer: 2000, showConfirmButton: false })
                                .then(() => window.location.reload());
                        })
                        .catch((err) => {
                            window.Swal.fire('Error', err.message, 'error');
                        })
                        .finally(() => {
                            this.saving = false;
                        });
                },
            };
        }
    </script>
    @endpush
@endonce
