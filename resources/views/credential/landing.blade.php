@extends('layouts.landing')

@section('title', 'IDM — Identificación de Mascota')

@section('content')

@include('landing.header')

<div class="bg-white dark:bg-gray-900">

    {{-- Hero --}}
    <div class="bg-gradient-to-b from-indigo-50 to-white px-4 py-16 dark:from-gray-800 dark:to-gray-900">
        <div class="mx-auto max-w-3xl text-center">
            <img src="{{ asset('/img/icons/tarjeta-de-identificacion.png') }}"
                 alt=""
                 width="96"
                 height="96"
                 class="mx-auto mb-5 h-20 w-20 sm:h-24 sm:w-24"
                 aria-hidden="true">

            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-600 dark:text-indigo-300">Documento extraoficial</p>
            <h1 class="mt-3 text-4xl font-extrabold tracking-tight text-gray-900 dark:text-white sm:text-5xl">
                IDM · Identificación de Mascota
            </h1>
            <p class="mt-5 text-lg text-gray-600 dark:text-gray-300">
                Un documento digital con todo lo que hace única a tu mascota: sus señas, sus datos de salud
                y su historia, guardados en un solo lugar. Trae una ficha con QR que cualquiera puede escanear
                para avisarte, una credencial imprimible con su número, y el aviso de extravío listo por si
                alguna vez hace falta. Cuanto mejor la describas hoy, más fácil va a ser reconocerla mañana.
            </p>

            <div class="mx-auto mt-8 flex max-w-md flex-col gap-3 sm:flex-row sm:justify-center">
                <a href="{{ route('credential-dogs.create') }}" class="dui-btn dui-btn-primary dui-btn-lg flex-1 sm:w-56 sm:flex-none">🐶 IDM para mi perro</a>
                <a href="{{ route('credential-cats.create') }}" class="dui-btn dui-btn-primary dui-btn-lg flex-1 sm:w-56 sm:flex-none">🐱 IDM para mi gato</a>
            </div>

            <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
                El IDM no reemplaza ningún registro estatal. Es un servicio gratuito de Misión Mascota.
            </p>
        </div>
    </div>

    {{-- Para qué sirve: el valor, antes del detalle de lo que se entrega. --}}
    <div class="px-4 py-14">
        <div class="mx-auto max-w-5xl">
            <h2 class="text-center text-2xl font-bold text-gray-900 dark:text-white">Para qué te sirve</h2>

            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach([
                    ['familia-mascota', 'Tu declaración, con fecha cierta', 'Un documento a tu nombre, con fecha de emisión, donde declarás que esa mascota es de tu familia y cómo es. Queda registrado el día que lo emitiste.'],
                    ['foto-mascota', 'Sus fotos, guardadas', 'Las fotos que importan quedan registradas en la ficha: de frente, de perfil y las de sus señas particulares.'],
                    ['datos-mascota', 'Datos que sirven para compararla', 'Sus características quedan cargadas con el detalle que necesita el sistema para reconocerla entre cientos de mascotas.'],
                    ['alerta-mascota', 'Alerta inmediata si se pierde', 'Publicás el aviso de extravío en un clic, con todos los datos ya cargados, y la red se entera en el momento.'],
                    ['contacto-protegido', 'Tus datos de contacto, bajo control', 'Vos decidís quién los ve y podés cambiarlo cuando quieras. Quien la encuentre siempre puede avisarte, aunque estén ocultos.'],
                    ['mejoras', 'Las mejoras que vengan', 'Todo lo que sumemos a la identificación y el rastreo digital llega a las mascotas ya registradas.'],
                ] as [$icon, $title, $text])
                    <div class="rounded-2xl border border-gray-200 p-6 text-center dark:border-gray-700">
                        <img src="{{ asset('/img/icons/'.$icon.'.png') }}"
                             alt=""
                             width="80"
                             height="80"
                             loading="lazy"
                             class="mx-auto h-16 w-16 sm:h-20 sm:w-20"
                             aria-hidden="true">
                        <h3 class="mt-4 text-lg font-bold text-gray-900 dark:text-white">{{ $title }}</h3>
                        <p class="mt-2 text-gray-600 dark:text-gray-300">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Qué incluye --}}
    <div class="px-4 py-14">
        <div class="mx-auto max-w-4xl">
            <h2 class="text-center text-2xl font-bold text-gray-900 dark:text-white">Qué incluye</h2>

            <div class="mt-8 grid gap-6 sm:grid-cols-2">
                @foreach([
                    ['qr', 'Ficha con QR', 'Poné el QR en su chapita: quien la encuentre lo escanea con el celular, llega a su ficha y te pide tus datos con un botón. Vos te enterás en el momento.'],
                    ['carnet-impreso-mascota', 'Credencial imprimible', 'Un PDF tamaño tarjeta, frente y dorso, con foto, número de IDM, microchip y QR. Se imprime en cualquier kiosco.'],
                    ['escudo-de-seguridad', 'Vos elegís cuánto se ve', 'Pública, sólo para la comunidad, o apagada (nadie ve tus datos: sólo pueden dejarte un mensaje). Se cambia cuando quieras, gratis.'],
                    ['peligro', 'Aviso de extravío en un clic', 'Si algún día se pierde, la publicación sale con todos los datos ya cargados. Sin llenar nada de nuevo.'],
                ] as [$icon, $title, $text])
                    <div class="rounded-2xl border border-gray-200 p-6 text-center dark:border-gray-700">
                        <img src="{{ asset('/img/icons/'.$icon.'.png') }}"
                             alt=""
                             width="80"
                             height="80"
                             loading="lazy"
                             class="mx-auto h-16 w-16 sm:h-20 sm:w-20"
                             aria-hidden="true">
                        <h3 class="mt-4 text-lg font-bold text-gray-900 dark:text-white">{{ $title }}</h3>
                        <p class="mt-2 text-gray-600 dark:text-gray-300">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Vigencia --}}
    <div class="bg-gray-50 px-4 py-14 dark:bg-gray-800">
        <div class="mx-auto max-w-3xl">
            <h2 class="text-center text-2xl font-bold text-gray-900 dark:text-white">Vigencia</h2>

            <div class="mx-auto mt-8 max-w-md rounded-2xl bg-white p-6 text-center shadow dark:bg-gray-900">
                <p class="text-3xl font-extrabold text-gray-900 dark:text-white">Gratis</p>
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">
                    El IDM vale por un año. Renovarlo y corregir sus datos también es gratis.
                </p>
            </div>
        </div>
    </div>

    {{-- Mis IDM --}}
    @auth
        @if($credentials->isNotEmpty())
            <div class="px-4 py-14">
                <div class="mx-auto max-w-3xl text-center">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Tus IDM</h2>
                    <p class="mt-2 text-gray-600 dark:text-gray-300">Ya tenés {{ $credentials->count() }} documento(s) emitido(s).</p>
                    <a href="{{ route('pets.mine') }}" class="dui-btn dui-btn-outline mt-6">Ver mis mascotas</a>
                </div>
            </div>
        @endif
    @endauth
</div>
@endsection
