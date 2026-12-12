@extends('layouts.landing')

@section('title', '¡Reencuentro registrado!')

@section('content')

@include('landing.header')

<div class="min-h-screen bg-gradient-to-b from-pink-50 via-white to-indigo-50/40 dark:from-gray-900 dark:via-gray-900 dark:to-gray-950 py-12 px-4">
    <div class="max-w-3xl mx-auto">

        {{-- Encabezado --}}
        <div class="text-center mb-10">
            <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-pink-100 dark:bg-pink-900/30 mb-5 text-5xl">
                🏡
            </div>
            <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900 dark:text-gray-100 mb-3">
                @if($isPending)
                    Recibimos el aviso de reencuentro de {{ $pet->name }}
                @else
                    ¡{{ $pet->name }} volvió a casa! 💜
                @endif
            </h1>
            <p class="text-lg text-gray-600 dark:text-gray-400">
                @if($isPending)
                    Nuestro equipo lo valida y cierra la publicación en las próximas horas.
                @else
                    Gracias por avisarnos. Cerramos el caso con final feliz.
                @endif
            </p>
        </div>

        {{-- Estado de la publicación --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden mb-8">
            <div class="px-6 py-4 {{ $isPending ? 'bg-gradient-to-r from-amber-500 to-orange-500' : 'bg-gradient-to-r from-emerald-500 to-teal-600' }}">
                <h2 class="text-xl font-bold text-white">
                    {{ $isPending ? 'Qué pasa ahora' : 'La publicación quedó cerrada' }}
                </h2>
            </div>

            <div class="p-6 space-y-5">
                @if($isPending)
                    <div class="flex items-start gap-4">
                        <span class="text-2xl">⏳</span>
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-gray-100">Pendiente de validación</h3>
                            <p class="text-gray-600 dark:text-gray-400">
                                Como el aviso llegó sin una cuenta asociada, un moderador lo revisa antes de cerrar la
                                publicación de {{ $pet->name }}. Mientras tanto sigue visible.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <span class="text-2xl">🔐</span>
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-gray-100">Al cerrarse, se protegen los datos</h3>
                            <p class="text-gray-600 dark:text-gray-400">
                                Cuando la publicación pase a <strong>Reencontrada</strong>, el teléfono y el correo de
                                contacto dejan de mostrarse en el sitio.
                            </p>
                        </div>
                    </div>
                    @guest
                        <div class="rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-4">
                            <p class="text-sm text-amber-900 dark:text-amber-200">
                                ¿Querés que se cierre al instante la próxima vez?
                                <a href="{{ route('register') }}" class="font-semibold underline">Creá tu cuenta</a>
                                o <a href="{{ route('login') }}" class="font-semibold underline">iniciá sesión</a>.
                            </p>
                        </div>
                    @endguest
                @else
                    <div class="flex items-start gap-4">
                        <span class="text-2xl">✅</span>
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-gray-100">Marcada como Reencontrada</h3>
                            <p class="text-gray-600 dark:text-gray-400">
                                La búsqueda de {{ $pet->name }} ya no aparece entre los casos abiertos ni genera nuevas
                                coincidencias.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <span class="text-2xl">🔐</span>
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-gray-100">Datos de contacto protegidos</h3>
                            <p class="text-gray-600 dark:text-gray-400">
                                Tu teléfono y tu correo dejaron de mostrarse en la ficha. Nadie más puede verlos desde el sitio.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <span class="text-2xl">📖</span>
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-gray-100">La ficha sigue online</h3>
                            <p class="text-gray-600 dark:text-gray-400">
                                Queda como historia de reencuentro, para que otras familias vean que se puede.
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Muro de reencuentros --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 mb-8 text-center" data-reunions-wall>
            <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                💜 La historia de {{ $pet->name }} se suma a {{ number_format($reunionsTotal, 0, ',', '.') }} reencuentros que nos contaron
            </p>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                {{ $isPending ? 'Cuando el equipo lo confirme, va' : 'Va' }} a aparecer en el muro de reencuentros de la comunidad,
                sin datos de contacto ni dirección. Si preferís que no aparezca, podés ocultarlo desde la ficha de {{ $pet->name }}.
            </p>
            @auth
                <a href="{{ route('reunions.index') }}"
                   class="mt-4 inline-flex items-center justify-center px-5 py-2.5 border-2 border-pink-600 text-pink-700 dark:text-pink-300 hover:bg-pink-50 dark:hover:bg-gray-700 font-semibold rounded-xl transition">
                    Ver el muro de reencuentros
                </a>
            @endauth
        </div>

        {{-- CTA principales --}}
        <h2 class="text-center text-lg font-semibold text-gray-700 dark:text-gray-300 mb-4">
            ¿Nos dás una mano para que siga pasando?
        </h2>

        <div class="grid gap-5 sm:grid-cols-2 mb-8">

            {{-- Donación --}}
            @if (filled($donationUrl))
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 flex flex-col">
                <div class="text-4xl mb-3">☕</div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-2">Bancá el próximo reencuentro</h3>
                <p class="text-gray-600 dark:text-gray-400 mb-5 flex-1">
                    Misión Mascota es gratuita para las familias que buscan. Con lo que puedas aportar mantenemos los
                    servidores, los mapas y las alertas funcionando.
                </p>
                <a href="{{ $donationUrl }}" target="_blank" rel="noopener"
                   class="inline-flex items-center justify-center px-5 py-3 bg-pink-600 hover:bg-pink-700 text-white font-semibold rounded-xl shadow transition">
                    Donar ahora
                </a>
            </div>
            @endif

            {{-- Testimonio --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 flex flex-col">
                <div class="text-4xl mb-3">💬</div>
                @if($hasTestimonial)
                    <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-2">Tu testimonio quedó registrado</h3>
                    <figure class="border-l-4 border-pink-500 pl-4 mb-5 flex-1">
                        <blockquote class="italic text-gray-700 dark:text-gray-300">“{{ $testimonial }}”</blockquote>
                        <figcaption class="mt-3">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400">
                                ⏳ Pendiente de aprobación
                            </span>
                        </figcaption>
                    </figure>
                    <a href="{{ route('testimonials.index') }}"
                       class="inline-flex items-center justify-center px-5 py-3 bg-white dark:bg-gray-700 border-2 border-pink-600 text-pink-700 dark:text-pink-300 hover:bg-pink-50 dark:hover:bg-gray-600 font-semibold rounded-xl transition">
                        Ver otras historias
                    </a>
                @else
                    <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-2">Contá cómo fue</h3>
                    <p class="text-gray-600 dark:text-gray-400 mb-5 flex-1">
                        Tu historia le da fuerza a las familias que hoy están donde vos estabas ayer. Son dos minutos y
                        se publica en nuestra galería de reencuentros.
                    </p>
                    <a href="{{ route('testimonials.create') }}"
                       class="inline-flex items-center justify-center px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl shadow transition">
                        Dejar mi testimonio
                    </a>
                @endif
            </div>
        </div>

        {{-- IDM: se ofrece acá, nunca antes de confirmar el reencuentro --}}
        @if($showCredentialOffer)
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 mb-8">
                <div class="flex flex-wrap items-start gap-4">
                    <div class="text-4xl">🪪</div>
                    <div class="min-w-[14rem] flex-1">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-2">¿Y si no vuelve a pasar?</h3>
                        <p class="text-gray-600 dark:text-gray-400">
                            El IDM deja a {{ $pet->name }} identificada: una ficha con QR para que quien la encuentre
                            te avise en el momento, una credencial imprimible, y el aviso de extravío ya cargado por si
                            alguna vez hace falta. Ya tenemos todos sus datos, así que es cuestión de confirmarlos.
                        </p>
                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                            Documento extraoficial y arancelado de Misión Mascota.
                        </p>
                    </div>
                    <a href="{{ $credentialUrl }}"
                       class="inline-flex items-center justify-center px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl shadow transition">
                        Ver el IDM de {{ $pet->name }}
                    </a>
                </div>
            </div>
        @endif

        <x-store.calcos-offer context="reencuentro" class="mb-8" />

        {{-- Acciones secundarias --}}
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('pet.profile', $pet) }}"
               class="inline-flex items-center justify-center px-5 py-3 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-800 dark:text-gray-200 font-semibold rounded-xl transition">
                Ver la ficha de {{ $pet->name }}
            </a>
            <a href="{{ url('/') }}"
               class="inline-flex items-center justify-center px-5 py-3 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-800 dark:text-gray-200 font-semibold rounded-xl transition">
                Volver al inicio
            </a>
        </div>

        <p class="mt-10 text-center text-sm text-gray-500 dark:text-gray-400">
            Caso {{ $pet->reference() }} · Aviso {{ $formSubmission->event_id }}
        </p>
    </div>
</div>
@endsection
