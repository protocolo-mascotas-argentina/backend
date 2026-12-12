@extends('layouts.landing')

@section('content')

@include('landing.header')

{{-- Encabezado sobre la misma superficie que el resto del sitio. El listado, más abajo,
     va sobre un fondo más oscuro: esa es la única separación entre tarjetas. --}}
<div class="bg-base-100">
    <div class="mx-auto max-w-6xl px-4 pb-10 pt-10 sm:pb-12 sm:pt-14">

        {{-- Listas de revisión abiertas que esperan votos de la comunidad --}}
        @if ($openReviewLists->isNotEmpty())
            <div class="mx-auto mb-8 max-w-3xl text-center">
                <p class="text-xs font-semibold uppercase tracking-wide text-base-content/60">{{ __('review_lists.open_lists_heading') }}</p>
                <div class="mt-3 flex flex-wrap justify-center gap-2">
                    @foreach ($openReviewLists as $openReviewList)
                        <a href="{{ $openReviewList->guestUrl() }}" class="dui-badge dui-badge-secondary dui-badge-outline dui-badge-lg gap-1.5 hover:bg-secondary hover:text-secondary-content">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                            </svg>
                            {{ trans_choice('review_lists.open_list_chip', $openReviewList->entries_count, ['name' => $openReviewList->focusPetName() ?? $openReviewList->title, 'count' => $openReviewList->entries_count]) }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Encabezado --}}
        <div class="mx-auto max-w-3xl text-center">
            <div class="dui-badge dui-badge-primary dui-badge-outline gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                Motor de coincidencias
            </div>

            <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">Posibles Coincidencias</h1>

            <p class="mt-4 text-base leading-7 text-base-content/70">
                Ayudá a encontrar mascotas perdidas en Argentina. Revisá posibles coincidencias entre mascotas
                perdidas, encontradas y avistadas, compará sus fotos y características, y votá para confirmar o
                descartar cada caso.
            </p>

            <div class="dui-stats max-sm:dui-stats-vertical mt-8 w-full bg-base-200 dark:bg-base-300 max-sm:-mx-4 max-sm:w-auto max-sm:rounded-none">
                <div class="dui-stat place-items-center">
                    <div class="dui-stat-title">Coincidencias</div>
                    <div class="dui-stat-value text-primary">{{ number_format($totalComparisons, 0, ',', '.') }}</div>
                    <div class="dui-stat-desc">Detectadas y esperando revisión</div>
                </div>
                <div class="dui-stat place-items-center">
                    <div class="dui-stat-title">Casos abiertos</div>
                    <div class="dui-stat-value text-secondary">{{ number_format($openCases, 0, ',', '.') }}</div>
                    <div class="dui-stat-desc">En contacto con las familias</div>
                </div>
            </div>

            {{-- Instrucciones, plegadas por defecto --}}
            <details class="dui-collapse dui-collapse-arrow mt-6 bg-base-200 text-left dark:bg-base-300 max-sm:-mx-4 max-sm:rounded-none">
                <summary class="dui-collapse-title list-none text-sm font-semibold [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2.5">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-5 w-5 shrink-0 text-primary">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                        </svg>
                        ¿Cómo ayudo desde acá?
                    </span>
                </summary>
                <div class="dui-collapse-content">
                    <h2 class="mb-4 text-xl font-bold">Cómo avanza una coincidencia</h2>

                    <ol class="space-y-4 text-sm leading-6 text-base-content/80">
                        <li class="flex gap-3">
                            <span class="dui-badge dui-badge-primary shrink-0 font-bold">1</span>
                            <span>
                                <strong class="font-semibold text-base-content">Revisá la coincidencia.</strong>
                                El motor de Misión Mascota cruza mascotas perdidas, encontradas y avistadas por raza,
                                tamaño, colores, zona y fechas. Lo que ves acá es una sugerencia automática, todavía
                                sin confirmar.
                            </span>
                        </li>
                        <li class="flex gap-3">
                            <span class="dui-badge dui-badge-primary shrink-0 font-bold">2</span>
                            <span>
                                <strong class="font-semibold text-base-content">Compará las fotos y características.</strong>
                                Entrá al informe de cada par para ver las dos publicaciones lado a lado, rasgo por
                                rasgo, con la distancia entre los lugares y los días transcurridos.
                            </span>
                        </li>
                        <li class="flex gap-3">
                            <span class="dui-badge dui-badge-primary shrink-0 font-bold">3</span>
                            <span>
                                <strong class="font-semibold text-base-content">Votá.</strong>
                                Si te parece la misma mascota, votá a favor; si son distintas, votá en contra. Los
                                votos ordenan la lista y ayudan al equipo a priorizar los casos que se revisan a mano.
                            </span>
                        </li>
                        <li class="flex gap-3">
                            <span class="dui-badge dui-badge-primary shrink-0 font-bold">4</span>
                            <span>
                                <strong class="font-semibold text-base-content">El equipo se pone en contacto.</strong>
                                Cuando una coincidencia suma varios votos a favor, escribimos a la familia que busca
                                y a quien tiene la mascota para ver si es un posible reencuentro.
                            </span>
                        </li>
                    </ol>

                    <p class="mt-6 text-sm leading-6 text-base-content/70">
                        Para votar necesitás iniciar sesión. Ningún reencuentro se coordina de manera automática:
                        cada caso lo verifica el equipo de Misión Mascota antes de poner en contacto a las personas.
                    </p>

                    <div class="mt-6 flex flex-col gap-3 rounded-xl bg-base-100 p-4 dark:bg-base-200 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm leading-6 text-base-content/80">
                            <strong class="font-semibold text-base-content">También podés sumarte como voluntario.</strong>
                            El equipo que revisa coincidencias, acompaña a las familias y ordena la información es
                            chico y todo el tiempo hace falta una mano más.
                        </p>
                        <a href="{{ route('community.index') }}" class="dui-btn dui-btn-sm dui-btn-primary shrink-0">
                            Quiero ser voluntario
                        </a>
                    </div>
                </div>
            </details>
        </div>

        @guest
            <div class="dui-alert mx-auto mt-6 max-w-3xl border-none bg-info/15 text-base-content max-sm:-mx-4 max-sm:w-auto max-sm:rounded-none">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-6 w-6 shrink-0">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span>Tu voto solo cuenta si estás registrado. Sumate como colaborador y ayudanos a confirmar o descartar cada coincidencia.</span>
                <a href="{{ route('login') }}" class="dui-btn dui-btn-sm dui-btn-primary">Ingresar</a>
            </div>
        @endguest
    </div>
</div>

{{-- Fondo más oscuro que las tarjetas: la separación entre una coincidencia y la
     siguiente la da el contraste de superficies, sin bordes ni sombras. --}}
<div class="bg-base-300 dark:bg-base-200">
    <div class="mx-auto max-w-6xl px-4 py-8 sm:py-12">

        {{-- Listado de coincidencias --}}
        @if ($petComparisons->isEmpty())
            <div class="dui-card mx-auto max-w-xl bg-base-100 max-sm:-mx-4 max-sm:rounded-none sm:rounded-2xl">
                <div class="dui-card-body items-center text-center">
                    <h2 class="dui-card-title">Por ahora no hay coincidencias</h2>
                    <p class="text-base-content/70">
                        El motor vuelve a cruzar las publicaciones todos los días. Volvé a mirar más tarde o revisá
                        los listados de mascotas perdidas y encontradas.
                    </p>
                    <div class="dui-card-actions mt-2">
                        <a href="{{ route('listing.lost.index') }}" class="dui-btn dui-btn-sm dui-btn-outline">Perdidas</a>
                        <a href="{{ route('listing.found.index') }}" class="dui-btn dui-btn-sm dui-btn-outline">Encontradas</a>
                    </div>
                </div>
            </div>
        @else
            @if ($awaitingVotes->isNotEmpty())
                <section class="mx-auto mb-10 flex max-w-3xl flex-col gap-4 max-sm:-mx-4" data-awaiting-votes>
                    <div class="text-center max-sm:px-4">
                        <h2 class="text-xl font-bold">Esperan tu voto</h2>
                        <p class="mt-1 text-sm text-base-content/70">
                            Nadie las revisó todavía. Con un voto que confirme el parecido, las dos familias pueden ver sus datos de contacto y hablar directo.
                        </p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:gap-6">
                        @foreach ($awaitingVotes as $petComparison)
                            <x-pet-comparison-article :petComparison="$petComparison" />
                        @endforeach
                    </div>
                </section>
            @endif

            <div class="mx-auto grid max-w-3xl grid-cols-1 gap-4 max-sm:-mx-4 sm:gap-6">
                @foreach ($petComparisons as $petComparison)
                    <x-pet-comparison-article :petComparison="$petComparison" />
                @endforeach
            </div>

            @if ($petComparisons->hasPages())
                <div class="mx-auto mt-10 max-w-3xl">
                    {{ $petComparisons->links() }}
                </div>
            @endif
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
            const petComparisonId = this.getAttribute('data-pet-comparison-id');
            const voteType = this.getAttribute('data-vote-type');
            const route = (voteType === 'upvote'
                ? `{{ route('pet.matches.upvote', ['petComparison' => 'PET_COMPARISON_ID']) }}`
                : `{{ route('pet.matches.downvote', ['petComparison' => 'PET_COMPARISON_ID']) }}`).replace('PET_COMPARISON_ID', petComparisonId);

            fetch(route, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id: petComparisonId })
            })
            .then(response => response.json())
            .then(data => {
                if(data.status == 'OK') {
                    this.disabled = true;
                    this.classList.add('dui-btn-disabled');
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
