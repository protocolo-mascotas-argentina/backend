@extends('layouts.landing')

@section('content')

@include('landing.header')
<div class="bg-white dark:bg-gray-900 py-8 sm:py-12">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-10">
            <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-gray-100 sm:text-4xl">Seguimiento de Avistajes</h2>
            <p class="mt-3 text-lg leading-8 text-gray-600 dark:text-gray-300">Mascotas perdidas comparadas con avistajes reportados por la comunidad.</p>
            <div class="mt-4 flex justify-center gap-3">
                <a href="{{ route('pet.matches.index') }}" class="inline-flex items-center gap-1.5 rounded-full px-4 py-1.5 text-sm font-medium text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors duration-150">
                    Perdidos vs Encontrados
                </a>
                <span class="inline-flex items-center gap-1.5 rounded-full px-4 py-1.5 text-sm font-medium text-orange-700 dark:text-orange-300 bg-orange-100 dark:bg-orange-900/30">
                    Perdidos vs Avistados
                </span>
            </div>
        </div>

        @if($petSightseeings->isEmpty())
        <div class="text-center py-16">
            <svg class="mx-auto h-16 w-16 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
            </svg>
            <h3 class="mt-4 text-lg font-medium text-gray-900 dark:text-gray-100">No hay coincidencias</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Aún no se detectaron similitudes entre mascotas perdidas y avistajes.</p>
        </div>
        @else
        <div class="space-y-6">
            @foreach($petSightseeings as $petSightseeing)
            <x-pet-sightseeing-article :petSightseeing="$petSightseeing"></x-pet-sightseeing-article>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $petSightseeings->links() }}
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
@auth
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.vote-button').forEach(button => {
        button.addEventListener('click', function() {
            const petSightseeingId = this.getAttribute('data-pet-sightseeing-id');
            const voteType = this.getAttribute('data-vote-type');
            const route = (voteType === 'upvote' ? `{{ route('pet.sightseeings.upvote', ['petSightseeing' => '__ID__']) }}` : `{{ route('pet.sightseeings.downvote', ['petSightseeing' => '__ID__']) }}`).replace('__ID__', petSightseeingId);

            this.disabled = true;
            this.classList.add('opacity-50');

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
                if(data.status == 'OK') {
                    this.innerHTML = voteType === 'upvote'
                        ? '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Votado'
                        : '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Desestimado';
                    this.classList.remove('opacity-50');
                    this.classList.add('bg-gray-400', 'dark:bg-gray-600', 'cursor-default');
                } else {
                    this.disabled = false;
                    this.classList.remove('opacity-50');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.disabled = false;
                this.classList.remove('opacity-50');
            });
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
