{{-- Vote handling shared by the lost/found and the sighting decks. --}}
@once
    @push('head')
        <style @cspNonce>
            .no-scrollbar::-webkit-scrollbar { display: none; }
            .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        </style>
    @endpush
    @push('scripts')
        <script @cspNonce>
            function matchDeck(config) {
                return {
                    isAuth: config.isAuth,
                    csrf: config.csrf,
                    voted: config.voted,
                    async vote(id, type, url) {
                        if (!this.isAuth) {
                            if (window.Swal) {
                                Swal.fire({
                                    title: '¡También podés ayudar!',
                                    text: 'Registrate como colaborador y ayudanos a confirmar o descartar coincidencias. ¡Tu voto puede hacer la diferencia!',
                                    icon: 'warning',
                                    confirmButtonText: 'Ok',
                                });
                            }
                            return;
                        }
                        const prev = this.voted[id] ?? null;
                        this.voted[id] = type;
                        try {
                            const res = await fetch(url, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': this.csrf,
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                },
                                body: JSON.stringify({ id }),
                            });
                            const data = await res.json();
                            if (data.status !== 'OK') {
                                this.voted[id] = prev;
                            }
                        } catch (e) {
                            console.error('Error voting match:', e);
                            this.voted[id] = prev;
                        }
                    },
                };
            }
        </script>
    @endpush
@endonce
