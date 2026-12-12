@extends('layouts.landing')

@section('title', 'Redes Locales')

@section('content')
@include('landing.header')

<section class="bg-gray-50 py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-5xl overflow-hidden rounded-3xl bg-gradient-to-br from-green-700 via-green-600 to-emerald-500 text-white shadow-2xl">
            <div class="grid gap-8 px-6 py-10 sm:px-10 lg:grid-cols-[1.3fr_0.7fr] lg:px-12 lg:py-14">
                <div>
                    <span class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-[0.2em] text-green-50">
                        Colaboración barrial moderada
                    </span>
                    <h1 class="mt-4 text-4xl font-extrabold tracking-tight sm:text-5xl">Redes Locales</h1>
                    <p class="mt-4 max-w-3xl text-lg text-green-50/95">
                        Son grupos temporales de familias, personas de tránsito y colaboradores de una misma zona que se organizan con apoyo de Misión Mascota para ayudar en casos concretos de mascotas perdidas, encontradas o en tránsito.
                    </p>
                    <div class="mt-6 flex flex-wrap gap-3 text-sm font-medium text-green-950">
                        <span class="rounded-full bg-white px-4 py-2">Participación voluntaria</span>
                        <span class="rounded-full bg-white px-4 py-2">Ingreso por invitación</span>
                        <span class="rounded-full bg-white px-4 py-2">Moderación activa</span>
                    </div>
                </div>

                <div class="grid gap-3 self-start rounded-2xl bg-white/10 p-5 backdrop-blur-sm">
                    <div class="rounded-2xl bg-white/90 p-4 text-green-950 shadow-lg">
                        <div class="text-xs font-semibold uppercase tracking-wide text-green-700">Para qué sirven</div>
                        <p class="mt-2 text-sm">Convierten la buena voluntad vecinal en ayuda concreta, segura y coordinada.</p>
                    </div>
                    <div class="rounded-2xl bg-white/90 p-4 text-green-950 shadow-lg">
                        <div class="text-xs font-semibold uppercase tracking-wide text-green-700">Cuándo existen</div>
                        <p class="mt-2 text-sm">Mientras haya propósito real, participación mínima y condiciones de seguridad.</p>
                    </div>
                    <div class="rounded-2xl bg-white/90 p-4 text-green-950 shadow-lg">
                        <div class="text-xs font-semibold uppercase tracking-wide text-green-700">Cómo se cuidan</div>
                        <p class="mt-2 text-sm">Con reglas de tamaño, revisión periódica y posibilidad de pausa o suspensión.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-10 grid gap-6 lg:grid-cols-[1.05fr_0.95fr]">
            <x-local-network.about />

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-gray-900">Cómo funciona una Red Local</h2>
                <ol class="mt-4 grid gap-3 text-sm text-gray-600">
                    <li class="rounded-xl bg-gray-50 p-4"><strong class="text-gray-900">1.</strong> Misión Mascota detecta una zona y un propósito concreto de colaboración.</li>
                    <li class="rounded-xl bg-gray-50 p-4"><strong class="text-gray-900">2.</strong> Se invita en privado a personas vinculadas con casos cercanos o con capacidad real de ayudar.</li>
                    <li class="rounded-xl bg-gray-50 p-4"><strong class="text-gray-900">3.</strong> Cada integrante acepta de forma voluntaria y puede retirarse cuando quiera.</li>
                    <li class="rounded-xl bg-gray-50 p-4"><strong class="text-gray-900">4.</strong> La red coordina acciones concretas: rastrillajes (<a href="{{ route('search-walks.index') }}" class="underline">caminatas solidarias de búsqueda conjunta</a>), carteles, difusión, revisión de cámaras o logística.</li>
                    <li class="rounded-xl bg-gray-50 p-4"><strong class="text-gray-900">5.</strong> La continuidad de la red se revisa periódicamente para asegurar que siga siendo útil y segura.</li>
                </ol>
            </div>
        </div>

        <x-local-network.survival-rules class="mt-10" />

        <x-local-network.join-interest class="mt-10" />

        <div class="mt-10 flex items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Redes Locales activas</h2>
                <p class="mt-1 text-sm text-gray-600">Estas son las redes públicas que hoy están activas y disponibles para consulta.</p>
            </div>
            <div class="rounded-full bg-white px-4 py-2 text-sm font-medium text-gray-600 shadow-sm">
                {{ $networks->total() }} red(es) activa(s)
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($networks as $network)
                <a href="{{ route('local-network.show', $network) }}"
                    class="flex h-full flex-col justify-between rounded-2xl bg-white p-6 shadow-lg transition-all duration-300 hover:scale-105 hover:shadow-2xl">
                    <div>
                        <div class="text-xl font-semibold text-gray-800">{{ $network->name }}</div>
                        @if ($network->area_label)
                            <div class="mt-1 text-sm text-gray-500">📍 {{ $network->area_label }}</div>
                        @endif
                        @if ($network->description)
                            <p class="mt-3 text-sm text-gray-600 line-clamp-3">{{ $network->description }}</p>
                        @endif
                    </div>
                    <div class="mt-4 flex items-center gap-4 text-sm text-gray-500">
                        <span>Radio {{ $network->radius_km }} km</span>
                        <span>·</span>
                        <span>{{ $network->members_count }} integrante(s)</span>
                    </div>
                </a>
            @empty
                <div class="col-span-full text-center text-gray-500 py-12">
                    Todavía no hay Redes Locales activas.
                </div>
            @endforelse
        </div>

        <div class="mt-10">
            {{ $networks->links() }}
        </div>
    </div>
</section>
@endsection
