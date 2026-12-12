<div class="rounded-md bg-gray-50 dark:bg-gray-700 p-4">
    <p class="text-sm text-gray-700 dark:text-gray-300">
        Contale a la comunidad qué necesita esta mascota mientras está en tránsito. La búsqueda de su familia sigue activa.
    </p>
</div>

<div class="mt-4 space-y-4">
    @foreach($careFlags as $careFlag)
        <div
            class="rounded-xl border border-base-300 p-3"
            x-data="careFlagToggle({
                url: '{{ route('pet.care-flag.update', $pet) }}',
                csrf: '{{ csrf_token() }}',
                flag: '{{ $careFlag['value'] }}',
                label: @js($careFlag['label']),
                raised: {{ $careFlag['raised'] ? 'true' : 'false' }},
                reason: @js($careFlag['reason'] ?? ''),
            })"
        >
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-semibold text-base-content">{{ $careFlag['label'] }}</p>
                    <p class="mt-1 text-xs text-base-content/60">{{ $careFlag['helper'] }}</p>
                </div>
                <input
                    type="checkbox"
                    class="dui-toggle dui-toggle-success shrink-0"
                    :checked="raised"
                    :disabled="saving"
                    @change="submit($event)"
                    aria-label="{{ $careFlag['label'] }}"
                >
            </div>

            @if($careFlag['takesReason'])
                <div class="mt-3">
                    <label for="care_flag_reason_{{ $careFlag['value'] }}" class="sr-only">Motivo</label>
                    <textarea
                        id="care_flag_reason_{{ $careFlag['value'] }}"
                        x-model="reason"
                        rows="2"
                        maxlength="500"
                        class="block w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 p-3 text-sm text-gray-900 dark:text-gray-100 shadow-sm"
                        placeholder="Motivo (opcional): mudanza, otra mascota, salud..."></textarea>
                </div>
            @endif
        </div>
    @endforeach
</div>

@once
    @push('scripts')
    <script @cspNonce type="text/javascript">
        function careFlagToggle(config) {
            return {
                raised: config.raised,
                reason: config.reason,
                saving: false,
                submit(event) {
                    const nextState = event.target.checked;

                    if (this.saving) {
                        event.target.checked = this.raised;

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
                            _token: config.csrf,
                            flag: config.flag,
                            raised: nextState,
                            reason: this.reason,
                        }),
                    })
                        .then((response) => response.json().then((data) => ({ ok: response.ok, data })))
                        .then(({ ok, data }) => {
                            if (!ok) {
                                throw new Error(data.msg || 'No pudimos guardar el cambio.');
                            }

                            this.raised = nextState;
                            window.Swal.fire({ icon: 'success', title: config.label, text: data.msg, timer: 2000, showConfirmButton: false });
                        })
                        .catch((err) => {
                            event.target.checked = this.raised;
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
