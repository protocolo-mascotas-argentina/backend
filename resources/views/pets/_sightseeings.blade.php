<div class="bg-white dark:bg-gray-800 py-4 sm:py-10">
    <div class="mx-auto lg:px-2">
        <div class="mx-auto text-center py-12">
            <h2 class="text-3xl py-4 font-bold tracking-tight text-gray-900 dark:text-gray-100 sm:text-4xl">Posibles Coincidencias</h2>
            <p class="mt-2 text-lg leading-8 text-gray-600 dark:text-gray-300">Aquí se listan las mascotas perdidas y encontradas que el motor de MisiónMascota.org identificó con posibles similitudes.</p>
        </div>

        @if(count($petSightseeings) > 0)
        <div class="mx-auto max-w-2xl lg:max-w-4xl">
            <div class="mt-6 space-y-20 lg:mt-20 lg:space-y-20">
                @foreach($petSightseeings as $petSightseeing)
                <x-pet-sightseeing-article :petSightseeing="$petSightseeing"></x-pet-sightseeing-article>
                @endforeach
            </div>
        </div>
        @else
        <div class="relative block w-full rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-600 p-12 text-center hover:border-gray-400 dark:hover:border-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
          <img class="w-64 h-64 mx-auto text-center" src="{{ asset('/img/radar.gif') }}">
          <span class="mt-2 block text-md font-semibold text-gray-900 dark:text-gray-100">Estamos buscando animales similares.</span>
          <span class="mt-2 block text-sm font-medium text-gray-900 dark:text-gray-300">En caso de detectar algún caso similar, lo listaremos aquí.</span>
        </div>
        @endif
    </div>
</div>

@push('scripts')
@auth
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.vote-button').forEach(button => {
        button.addEventListener('click', function() {
            const petSightseeingId = this.getAttribute('data-pet-sightseeing-id');
            const voteType = this.getAttribute('data-vote-type');
            const route = (voteType === 'upvote' ? `{{ route('pet.sightseeings.upvote', ['petSightseeing' => '__ID__']) }}` : `{{ route('pet.sightseeings.downvote', ['petSightseeing' => '__ID__']) }}`).replace('__ID__', petSightseeingId);

            fetch(route, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id: petSightseeingId })
            })
            .then(response => response.json())
            .then(data => {
                console.log(data); // Process the response data as needed
                if(data.status == 'OK') {
                    this.disabled = true;
                    this.innerHTML = voteType === 'upvote' ? '<span>Votado</span>' : '<span>Desestimado</span>';
                }
            })
            .catch(error => console.error('Error:', error));
        });
    });
});
</script>
@else
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.vote-button').forEach(button => {
        button.addEventListener('click', function() {
            Swal.fire({
              title: '¡También podés ayudar!',
              text: '¡Tu opinión es crucial! Registrate como colaborador y ayudanos a confirmar o descartar casos de similitudes entre animales. Hacete parte de nuestra comunidad y participá activamente en las comparativas de animales perdidos y encontrados. ¡Tu voto puede hacer la diferencia!',
              icon: 'warning',
              confirmButtonText: 'Ok'
            });
        });
    });
});
</script>
@endauth
@endpush

