@extends('layouts.landing')

@section('title', "Seguimiento de {$pet->name}")

@section('content')

@include('landing.header')
<div class="bg-white py-0 sm:py-2">
<div class="text-4xl text-center py-3 mb-6 border-2 border-indigo-600 rounded-lg mx-4 text-indigo-600 bg-indigo-50 shadow-lg">
    Caso <span class="font-bold text-gray-600 tracking-wide">MMN {{ $pet->id }}</span>
</div>
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="mx-auto max-w-2xl lg:max-w-none">
            <div class="text-center">
                <div class="flex flex-col items-center">
                    @if($pet->lostPet)
                    <img src="{{ $pet->lostPet->getThumbnailURL() }}" class="w-64 h-64 bg-gray-300 rounded-full mb-4 shrink-0">
                    @endif
                    @if($pet->foundPet)
                    <img src="{{ $pet->foundPet->getThumbnailURL() }}" class="w-64 h-64 bg-gray-300 rounded-full mb-4 shrink-0">
                    @endif
                    @if($pet->seenPet)
                    <img src="{{ $pet->seenPet->getThumbnailURL() }}" class="w-64 h-64 bg-gray-300 rounded-full mb-4 shrink-0">
                    @endif
                </div>
                <h2 class="text-balance text-3xl font-semibold tracking-tight text-gray-900 sm:text-4xl">Seguimiento de {{ $pet->name ?? 'S/N' }}</h2>
                <p class="my-4 text-lg/8 text-gray-600">Desde este panel podés enterarte de las últimas novedades en torno a este aviso.</p>
                @if($pet->foundPet)
                <div class="w-full bg-green-50 text-4xl font-bold uppercase text-center py-3 text-green-600">
                    BUSCA A SU FAMILIA
                </div>
                @endif
                @if($pet->lostPet)
                <div class="w-full bg-red-50 text-4xl font-bold uppercase text-center py-3 text-red-600">
                    Se Busca
                </div>
                @endif
                @if($pet->seenPet)
                <div class="w-full bg-blue-50 text-4xl font-bold uppercase text-center py-3 text-blue-600">
                    Avistado
                </div>
                @endif
            </div>
            <dl class="mt-0 grid grid-cols-1 gap-0.5 overflow-hidden rounded-t rounded-2xl text-center sm:grid-cols-2 lg:grid-cols-4">
                <div class="flex flex-col bg-gray-400/5 p-8">
                    <dt class="text-sm/6 font-semibold text-gray-600">Visitas al aviso</dt>
                    <dd class="order-first text-3xl font-semibold tracking-tight text-gray-900">{{ $hitsCount ?? 0 }}</dd>
                </div>
                <div class="flex flex-col bg-gray-400/5 p-8">
                    <dt class="text-sm/6 font-semibold text-gray-600">Comparaciones con otras mascotas</dt>
                    <dd class="order-first text-3xl font-semibold tracking-tight text-gray-900">{{ $comparisonsCount ?? 0 }}</dd>
                </div>
                <div class="flex flex-col bg-gray-400/5 p-8">
                    <dt class="text-sm/6 font-semibold text-gray-600">Mensajes Recibidos</dt>
                    <dd class="order-first text-3xl font-semibold tracking-tight text-gray-900">{{ $messagesCount ?? 0 }}</dd>
                </div>
                <div class="flex flex-col bg-gray-400/5 p-8">
                    <dt class="text-sm/6 font-semibold text-gray-600">Última novedad</dt>
                    <dd class="order-first text-3xl font-semibold tracking-tight text-gray-900">{{ $lastNews ?? '' }}</dd>
                </div>
            </dl>
        </div>
    </div>

    @if ($journey ?? false)
    <div class="max-w-md mx-auto mt-8 rounded-lg border border-violet-200 bg-violet-50 p-4">
        <h2 class="text-center text-base font-bold text-violet-700">Tu recorrido</h2>
        <p class="mt-2 text-center text-sm text-gray-600">
            Los pasos concretos que más ayudan a encontrarla, en el orden que conviene hacerlos.
        </p>

        <div class="mt-4">
            <div class="flex items-baseline justify-between text-sm text-gray-600">
                <span>{{ $journey['done'] }} de {{ $journey['total'] }} pasos</span>
                <span class="font-bold text-violet-700">{{ $journey['percent'] }}%</span>
            </div>
            <div class="mt-1 h-3 w-full overflow-hidden rounded-full bg-violet-200">
                <div class="h-3 rounded-full bg-violet-600" style="width: {{ $journey['percent'] }}%"></div>
            </div>
        </div>

        @if ($journey['nextStep'])
        <div class="mt-4 rounded-lg bg-white p-3">
            <p class="text-xs uppercase tracking-wide text-gray-500">El paso que sigue</p>
            <p class="mt-1 font-bold text-gray-800">{{ $journey['nextStep']['title'] }}</p>
        </div>
        @endif

        <a href="{{ route('pet.journey.show', $pet) }}"
            class="mt-4 block rounded-lg bg-violet-600 px-6 py-2 text-center font-bold text-white hover:bg-violet-700">
            Ver mi recorrido
        </a>
    </div>
    @endif

    @if ($outreachPlan ?? false)
    <div class="max-w-md mx-auto mt-8 rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-center">
        <h2 class="flex items-center justify-center gap-2 text-base font-bold text-indigo-700">
            <x-social-group.icon class="h-5 w-5 shrink-0" />
            Grupos para difundir
        </h2>
        <p class="mt-2 text-sm text-gray-600">
            Preparamos una lista de grupos comunitarios de tu zona donde conviene publicar el caso.
            Podés ir marcando en cuáles ya publicaste.
        </p>
        <a href="{{ route('pet.outreach.show', $pet) }}"
            class="mt-4 inline-block rounded-lg bg-indigo-600 px-6 py-2 font-bold text-white hover:bg-indigo-700">
            Ver mi lista de difusión
        </a>
    </div>
    @endif

    @if($whatsAppLink ?? false)
    <div class="max-w-md mx-auto mt-8">
        <div>
            <h1 class="text-base font-bold text-red-600">Importante: Guardá nuestro WhatsApp</h1>
            <p class="mt-2 text-base text-gray-600">Si todavía no nos escribiste, mandanos un mensaje para agendar nuestro WhatsApp. Así podremos contactarte más rápido y de forma segura cuando haya novedades. También vas a recibir instrucciones adicionales para el seguimiento de tu caso. Puede que demoremos en responder, pero revisamos todos los mensajes y ninguno queda sin leer.</p>
        </div>
        <div class="flex items-center justify-between text-center group">
            <a href="{{ $whatsAppLink }}" class="w-full bg-emerald-500 text-white font-bold py-2 px-4 border-b-4 border-emerald-800 hover:bg-emerald-600 hover:text-emerald-100 hover:border-emerald-900 rounded-lg py-2 px-6 inline-flex items-center mt-8 mb-4 w-auto h-24 dark:border-emerald-600 dark:hover:bg-blue-700 dark:hover:border-emerald-800">
                <span class="uppercase m-auto text-2xl dark:text-gray-100">Agendar WhatsApp</span>
                <svg class="h-10 w-10 group-hover:text-white dark:group-hover:text-gray-200" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/>
                </svg>
            </a>
        </div>
    </div>
    @endif

    <x-widgets.whatsapp-channel heading="Canal de Encontrados y Avistados" text="Ver en WhatsApp" />

    @if($canGeneratePoster ?? false)
        @include('pets.partials._poster-generator')
    @endif

    <div class="my-4 sm:my-4 text-center">
        <a href="{{ route('pet.profile', $pet->id) }}" class="w-full text-center rounded-md bg-indigo-600 px-3.5 py-3 text-xl font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Volver a la Publicación</a>
    </div>

    <x-donate-cta />
</div>
@endsection
