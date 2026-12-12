@props(['pet', 'color' => 'amber'])

<form action="{{ route('pets.repair-media', $pet) }}" method="POST" data-confirm-repair-media>
    @csrf
    <x-pet.action-button
        type="button"
        :color="$color"
        label="Reparar Imágenes"
        icon='<path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z" />' />
</form>

@once
    @push('scripts')
        <script @cspNonce>
            document.addEventListener('submit', function (event) {
                const form = event.target.closest('[data-confirm-repair-media]');

                if (!form || form.dataset.confirmed === 'true') {
                    return;
                }

                event.preventDefault();

                Swal.fire({
                    title: '¿Reparar las imágenes?',
                    text: 'Se importarán las fotos originales que falten y se regenerarán las miniaturas faltantes. No se elimina ninguna imagen.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, reparar',
                    cancelButtonText: 'Cancelar',
                }).then((result) => {
                    if (!result.isConfirmed) {
                        return;
                    }

                    form.dataset.confirmed = 'true';
                    form.submit();
                });
            });
        </script>
    @endpush
@endonce
